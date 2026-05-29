// resources/js/your-path/tabs/taxes.js
// Fixes:
// - Add all tax rule fields (tax_type, rounding_mode, rounding_unit, apply_scope)
// - Prevent Alpine "dynamic property" warnings by initializing everything
// - Make delete use proper DELETE (fallback _method only if needed)
// - Fix default endpoint path typo (taxes vs tax) + make it configurable/fallback
// - Keep modal flags consistent (open/close)
// - Robust loadTaxes pagination + default id sync
// - Better 422 parsing + safe Swal usage

export default async function ({ $alpine, axios, Swal, tenant, progress }) {
  const http = axios || window.axios;
  const tn = tenant?.tenant_name || window.tenant?.tenant_name;

  if (!http) throw new Error('[taxes.js] axios instance not found');
  if (!tn) throw new Error('[taxes.js] tenant_name not found');

  // ----------------------------
  // Ensure reactive fields exist (avoid dynamic props)
  // ----------------------------
  $alpine.availableTaxes = Array.isArray($alpine.availableTaxes) ? $alpine.availableTaxes : [];
  $alpine.isLoading = !!$alpine.isLoading;

  $alpine.formErrors = $alpine.formErrors && typeof $alpine.formErrors === 'object' ? $alpine.formErrors : {};
  $alpine.isAddTaxOpen = !!$alpine.isAddTaxOpen;
  $alpine.isEditTaxOpen = !!$alpine.isEditTaxOpen;

  // Default id (used by Blade)
  $alpine.defaultTaxId = $alpine.defaultTaxId ?? window.defaultTaxId ?? null;

  // Tax form (ALL FIELDS)
  const emptyForm = () => ({
    tax_id: null,
    tax_name: '',
    tax_percentage: '',

    // NEW: tax rule fields
    tax_type: 'exclusive', // exclusive|inclusive
    rounding_mode: 'round', // round|ceil|floor|bankers
    rounding_unit: 1, // 1|10|100|1000
    apply_scope: 'total', // line|total
  });

  // Preserve existing form but fill missing keys
  $alpine.form = $alpine.form && typeof $alpine.form === 'object' ? $alpine.form : {};
  for (const [k, v] of Object.entries(emptyForm())) {
    if (typeof $alpine.form[k] === 'undefined') $alpine.form[k] = v;
  }

  // Optional: for select UI
  $alpine.taxTypeOptions ??= [
    { value: 'exclusive', label: window.langs('lang.label_e9eddc16') },
    { value: 'inclusive', label: window.langs('lang.label_daabf7b0') },
  ];
  $alpine.roundingModeOptions ??= [
    { value: 'round', label: window.langs('lang.label_3e67f983') },
    { value: 'ceil', label: window.langs('lang.label_f1df78ae') },
    { value: 'floor', label: window.langs('lang.label_ab74a5c2') },
    { value: 'bankers', label: window.langs('lang.label_dcaae8af') },
  ];
  $alpine.roundingUnitOptions ??= [
    { value: 1, label: window.langs('lang.label_d68f7f72') },
    { value: 10, label: window.langs('lang.label_a19ec34d') },
    { value: 100, label: window.langs('lang.label_ce241567') },
    { value: 1000, label: window.langs('lang.label_eaca14cc') },
  ];
  $alpine.applyScopeOptions ??= [
    { value: 'line', label: window.langs('lang.label_f0f776a4') },
    { value: 'total', label: window.langs('lang.label_6f7f07df') },
  ];

  // Helper: default checker (Blade uses this)
  $alpine.isDefault = (tax) => String($alpine.defaultTaxId ?? '') === String(tax?.tax_id ?? '');

  // Optional: rule summary
  $alpine.taxRuleSummary ??= (tax) => {
    const t = tax?.tax_type === 'inclusive' ? window.langs('lang.label_7d6cc3ab') : window.langs('lang.label_483d7b82');
    const rMap = {
      round: window.langs('lang.label_3e67f983'),
      ceil: window.langs('lang.label_545f3052'),
      floor: window.langs('lang.label_6f58aa89'),
      bankers: window.langs('lang.label_d1cf9566'),
    };
    const r = rMap[tax?.rounding_mode] || window.langs('lang.label_3e67f983');
    const u = `${Number(tax?.rounding_unit ?? 1)}円`;
    const s = tax?.apply_scope === 'line' ? window.langs('lang.label_dcdfb27d') : window.langs('lang.label_d1009d09');
    return `${t} / ${r}(${u}) / ${s}`;
  };

  // ----------------------------
  // Endpoints (centralize)
  // ----------------------------
  const base = `/api/backend/${tn}`;
  const endpoints = {
    index: `${base}/taxes`,
    store: `${base}/taxes`,
    update: (id) => `${base}/taxes/${id}`,
    destroy: (id) => `${base}/taxes/${id}`,

    // default endpoint in your code was inconsistent: `/tax/...` vs `/taxes/...`
    // Try the more likely first; fallback to the old one if 404.
    setDefaultPrimary: (id) => `${base}/taxes/${id}/default`,
    setDefaultFallback: (id) => `${base}/tax/${id}/default`,
  };

  // ----------------------------
  // API calls
  // ----------------------------
  async function loadTaxes() {
    $alpine.isLoading = true;
    try {
      const all = [];
      let page = 1;
      let last = 1;

      do {
        const { data } = await http.get(endpoints.index, { params: { page, per_page: 100 } });

        // supports either:
        // - { data: { data: [], last_page: N, ... } }
        // - { data: [] }
        const payload = data?.data ?? data ?? {};
        const rows = Array.isArray(payload?.data) ? payload.data : Array.isArray(payload) ? payload : [];
        all.push(...rows);

        last = Number(payload?.last_page ?? payload?.meta?.last_page ?? 1) || 1;
        page++;
      } while (page <= last);

      $alpine.availableTaxes = Array.isArray(all) ? all : [];

      // Sync default tax id
      const def = $alpine.availableTaxes.find((t) => Number(t?.is_default) === 1) || null;
      if (def?.tax_id != null) $alpine.defaultTaxId = def.tax_id;
    } catch (e) {
      console.error(e);
      await safeSwal(
        'error',
        window.Lang?.error_title || window.langs('lang.error_title'),
        window.langs('lang.label_a086ea03'),
      );
    } finally {
      $alpine.isLoading = false;
    }
  }

  function resetTaxForm() {
    $alpine.formErrors = {};
    $alpine.form = emptyForm();
  }

  function startEditTax(tax) {
    $alpine.formErrors = {};
    $alpine.form = {
      ...emptyForm(),
      tax_id: tax?.tax_id ?? null,
      tax_name: tax?.tax_name || '',
      tax_percentage: tax?.tax_percentage ?? '',

      tax_type: tax?.tax_type ?? 'exclusive',
      rounding_mode: tax?.rounding_mode ?? 'round',
      rounding_unit: Number(tax?.rounding_unit ?? 1),
      apply_scope: tax?.apply_scope ?? 'total',
    };
    $alpine.isAddTaxOpen = false;
    $alpine.isEditTaxOpen = true;
  }

  async function addTax() {
    $alpine.formErrors = {};
    try {
      await http.post(endpoints.store, toPayload($alpine.form));
      await loadTaxes();
      resetTaxForm();
      $alpine.isAddTaxOpen = false;
      $alpine.isEditTaxOpen = false;
      await safeSwal('success', window.langs('lang.label_0efa980a'), window.langs('lang.label_59068dcb'));
    } catch (err) {
      await handle422(err);
    }
  }

  async function updateTax() {
    $alpine.formErrors = {};
    try {
      const id = $alpine.form?.tax_id;
      if (!id) throw new Error('tax_id missing');

      await http.put(endpoints.update(id), toPayload($alpine.form));
      await loadTaxes();
      resetTaxForm();
      $alpine.isEditTaxOpen = false;
      await safeSwal('success', window.langs('lang.label_5cd7afcf'), window.langs('lang.label_782d86a5'));
    } catch (err) {
      await handle422(err, window.langs('lang.label_26fdd561'));
    }
  }

  async function deleteTax(id) {
    try {
      const r = await Swal.fire({
        title: window.Lang?.delete_question2 || window.langs('lang.label_1f7282ec'),
        text: window.Lang?.action_cannot_be_undone || window.langs('lang.label_9554905b'),
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: window.Lang?.yes_delete || window.langs('lang.label_ac196b19'),
        cancelButtonText: window.Lang?.cancel || window.langs('lang.cancel'),
        customClass: {
          confirmButton: window.Theme?.btnDanger || 'bg-red-600 text-white px-4 py-2 rounded-md',
          cancelButton: window.Theme?.btnGhost || '',
        },
      });
      if (!r.isConfirmed) return;

      // Prefer real DELETE; fallback to POST _method for legacy routes
      try {
        await http.delete(endpoints.destroy(id));
      } catch (e) {
        const status = e?.response?.status;
        if (status === 405 || status === 404) {
          await http.post(endpoints.destroy(id), { _method: 'DELETE' });
        } else {
          throw e;
        }
      }

      $alpine.availableTaxes = ($alpine.availableTaxes || []).filter((t) => String(t.tax_id) !== String(id));
      // If deleted tax was default, clear + reload to re-sync
      if (String($alpine.defaultTaxId ?? '') === String(id)) {
        $alpine.defaultTaxId = null;
        await loadTaxes();
      }

      await safeSwal('success', window.langs('lang.label_30830320'), window.langs('lang.label_71970389'));
    } catch (e) {
      console.error(e);
      await safeSwal(
        'error',
        window.Lang?.error_title || window.langs('lang.error_title'),
        window.langs('lang.label_abccc58f'),
      );
    }
  }

  async function setDefaultTax(tax) {
    const id = tax?.tax_id;
    if (!id) return;

    const prev = $alpine.defaultTaxId;
    $alpine.defaultTaxId = id; // optimistic

    try {
      // Try new route, fallback to your old route
      try {
        await http.put(endpoints.setDefaultPrimary(id), { id });
      } catch (e) {
        if (e?.response?.status === 404) {
          await http.put(endpoints.setDefaultFallback(id), { id });
        } else {
          throw e;
        }
      }

      await safeSwal('success', window.langs('lang.label_5cd7afcf'), window.langs('lang.label_a914b976'));
      await loadTaxes();
    } catch (e) {
      console.error(e);
      $alpine.defaultTaxId = prev; // rollback
      await safeSwal(
        'error',
        window.Lang?.error_title || window.langs('lang.error_title'),
        window.langs('lang.label_26fdd561'),
      );
    }
  }

  // ----------------------------
  // Error + utility helpers
  // ----------------------------
  function toPayload(form) {
    // keep only fields your backend expects
    return {
      tax_name: form.tax_name,
      tax_percentage: form.tax_percentage,

      // NEW: send rule fields
      tax_type: form.tax_type,
      rounding_mode: form.rounding_mode,
      rounding_unit: Number(form.rounding_unit ?? 1),
      apply_scope: form.apply_scope,
    };
  }

  async function safeSwal(icon, title, textOrHtml) {
    if (!Swal?.fire) return;
    // allow html if contains <br>
    const hasHtml = typeof textOrHtml === 'string' && textOrHtml.includes('<br>');
    return Swal.fire(hasHtml ? { icon, title, html: textOrHtml } : { icon, title, text: textOrHtml });
  }

  async function handle422(err, fallback = window.langs('lang.label_253171c8')) {
    if (err?.response?.status === 422) {
      const errors =
        err.response.data?.formattedErrors || err.response.data?.errors || err.response.data?.message?.errors || {};

      $alpine.formErrors = errors && typeof errors === 'object' ? errors : {};

      const html = Object.values($alpine.formErrors)
        .flat()
        .map((e) => (e?.message ? e.message : String(e)))
        .filter(Boolean)
        .join('<br>');

      await safeSwal(
        'error',
        window.Lang?.input_error || window.langs('lang.input_error'),
        html || window.langs('lang.label_6ca2e6e5'),
      );
      return;
    }

    const msg = err?.response?.data?.message || fallback;
    await safeSwal('error', window.Lang?.error_title || window.langs('lang.error_title'), msg);
  }

  // ----------------------------
  // Expose to Alpine / Blade
  // ----------------------------
  $alpine.loadTaxes = loadTaxes;
  $alpine.resetTaxForm = resetTaxForm;
  $alpine.startEditTax = startEditTax;
  $alpine.addTax = addTax;
  $alpine.updateTax = updateTax;
  $alpine.deleteTax = deleteTax;
  $alpine.setDefaultTax = setDefaultTax;

  // First load (idempotent)
  await loadTaxes();
}
