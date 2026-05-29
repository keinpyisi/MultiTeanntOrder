// resources/js/your-path/tabs/stores.js
export default async function ({ $alpine, axios, Swal, tenant, progress }) {
  const http = axios || window.axios;
  const tn = tenant?.tenant_name || window.tenant?.tenant_name;

  // Helper: normalize value to bilingual object
  const toBilingual = (v) => {
    if (typeof v === 'object' && v !== null && ('ja' in v || 'en' in v)) {
      return { ja: v.ja || '', en: v.en || '' };
    }
    // Legacy string format - treat as Japanese
    return { ja: String(v || ''), en: '' };
  };

  // ensure reactive fields exist
  $alpine.formErrors ??= {};
  $alpine.availableStore ??= {};
  $alpine.availableStoreVisibility ??= {};
  $alpine.storeTableList ??= {};

  // ---- load store defines (labels + visibility) ----
  async function loadStoreDefines() {
    try {
      const { data } = await http.get(`/api/backend/${tn}/tenant/1/langs`);
      const defines = data?.data || {};
      const rawSection = defines?.store || {};
      const section = Object.fromEntries(Object.entries(rawSection).filter(([k]) => k.startsWith('item_')));

      const labels = {};
      const visibility = {};

      Object.entries(section).forEach(([k, v]) => {
        if (k.endsWith('_visible')) {
          const key = k.replace(/_visible$/, '');
          visibility[key] = v === true || v === 'true' || v === 1 || v === '1';
        } else {
          labels[k] = toBilingual(v);
        }
      });

      $alpine.availableStore = labels;
      $alpine.availableStoreVisibility = visibility;
    } catch (e) {
      console.error('loadStoreDefines failed', e);
      Swal?.fire({
        icon: 'error',
        title: window.Lang?.error_title || window.langs('lang.error_title'),
        text: window.langs('lang.label_066ccdd8'),
      });
    }
  }

  // ---- update store defines ----
  async function updateStoreDefines(
    section = 'store',
    obj = $alpine.availableStore,
    visibility = $alpine.availableStoreVisibility,
  ) {
    try {
      const updates = {};
      Object.entries(obj || {}).forEach(([key, val]) => {
        // Handle bilingual objects
        if (typeof val === 'object' && val !== null) {
          updates[`${section}.${key}.ja`] = val.ja || '';
          updates[`${section}.${key}.en`] = val.en || '';
        } else {
          // Legacy fallback: treat as Japanese
          updates[`${section}.${key}.ja`] = String(val || '');
          updates[`${section}.${key}.en`] = '';
        }
        updates[`${section}.${key}.visible`] = !!visibility?.[key];
      });

      const fd = new FormData();
      fd.append('_method', 'PUT');
      Object.entries(updates).forEach(([k, v]) => fd.append(`update[${k}]`, v));

      await http.post(`/api/backend/${tn}/tenant/1/langs`, fd);

      await Swal?.fire(
        window.Lang?.update_success2 || window.langs('lang.label_5cd7afcf'),
        (window.Lang?.updated || window.langs('lang.label_21fa0bf9')).replace(
          ':attribute',
          window.langs('lang.label_f1ae5c17'),
        ),
        'success',
      );

      // refresh just this section
      await loadStoreDefines();
    } catch (err) {
      handle422(err, window.langs('lang.label_26fdd561'));
    }
  }

  // ---- error helper ----
  function handle422(err, fallback = window.langs('lang.label_253171c8')) {
    if (err?.response?.status === 422) {
      const errors = err.response.data?.formattedErrors || err.response.data?.errors || {};
      $alpine.formErrors = errors;
      const html = Object.values(errors)
        .flat()
        .map((e) => (e?.message ? e.message : String(e)))
        .join('<br>');
      Swal?.fire({ icon: 'error', title: window.Lang?.input_error || window.langs('lang.input_error'), html });
    } else {
      const msg = err?.response?.data?.message || fallback;
      Swal?.fire({ icon: 'error', title: window.Lang?.error_title || window.langs('lang.error_title'), text: msg });
    }
  }

  // ---------- API: product table columns ----------
  async function loadStoreTableDefs() {
    try {
      progress?.(28, window.langs('lang.label_c81b1aa2'));
      const { data } = await http.get(`/api/backend/${tn}/tenants/${tn}/store_status`);
      const cur = data?.data || {};

      const toIdxMap = (arr = []) => arr.reduce((acc, label, idx) => ((acc[idx] = label), acc), {});
      $alpine.storeTableList = toIdxMap(cur.store_table_list || []);
      $alpine.form.store_table_list = Object.keys(cur.store_table_list_defined || {}).map(Number);

      progress?.(40, window.langs('lang.label_f054e4d1'));
    } catch (e) {
      console.error('loadStoreTableDefs failed', e);
      Swal.fire({
        icon: 'error',
        title: window.Lang?.error_title || window.langs('lang.error_title'),
        text: window.langs('lang.label_58f077c0'),
      });
    }
  }

  async function updateStatusWithSelection() {
    const p = {
      store_table_list: Array.isArray($alpine.form.store_table_list) ? $alpine.form.store_table_list : null,
    };

    try {
      await http.post(`/api/backend/${tn}/tenants/${tn}/store_status/status`, p);
      await Swal.fire(window.langs('lang.label_5cd7afcf'), window.langs('lang.label_c60e7b08'), 'success');
    } catch (err) {
      handle422(err, window.langs('lang.label_26fdd561'));
    }
  }

  // ---------- error helper ----------
  function handle422(err, fallback = window.langs('lang.label_253171c8')) {
    const res = err?.response;

    if (res?.status === 422) {
      const data = res.data || {};

      // ===========================
      // 1) Excel ヘッダー不一致パターン
      // ===========================
      const headerError = data?.data?.errors;
      if (headerError && Array.isArray(headerError.errors)) {
        // backend から: { message, errors: [{ col_index, expected_label, actual_label }, ...] }

        const baseMessage = headerError.message || data.message || window.langs('lang.label_2543bcfd');

        const listHtml = headerError.errors
          .map((e) => {
            const col = e.col_index ?? '-';
            const expected = e.expected_label ?? '';
            const actual = e.actual_label ?? '';

            const actualLabel = actual === '' ? window.langs('lang.label_437df2b5') : actual;

            return `列 ${col} : 実際のヘッダー「${actualLabel}」 → 期待値「${expected}」`;
          })
          .join('<br>');

        Swal.fire({
          icon: 'error',
          title: window.Lang?.input_error || window.langs('lang.input_error'),
          html: `${baseMessage}<hr>${listHtml}`,
        });

        // 必要ならここで patternErrors にも格納
        if ($alpine && typeof $alpine === 'object') {
          $alpine.patternErrors = headerError.errors;
        }

        return;
      }

      // ===========================
      // 2) 通常の Laravel 422 (field => messages)
      // ===========================
      const errors = data.formattedErrors || data.errors || {};
      $alpine.formErrors = errors;

      const html = Object.values(errors)
        .flat()
        .map((e) => (e?.message ? e.message : String(e)))
        .join('<br>');

      Swal.fire({
        icon: 'error',
        title: window.Lang?.input_error || window.langs('lang.input_error'),
        html: html || data.message || fallback,
      });
    } else {
      const msg = err?.response?.data?.message || fallback;
      Swal.fire({
        icon: 'error',
        title: window.Lang?.error_title || window.langs('lang.error_title'),
        text: msg,
      });
    }
  }

  // expose to Alpine / Blade
  $alpine.loadStoreDefines = loadStoreDefines;
  $alpine.updateStoreDefines = updateStoreDefines;
  $alpine.loadStoreTableDefs = loadStoreTableDefs;
  $alpine.updateStatusWithSelection = updateStatusWithSelection;

  // initial load (parallel for faster tab load)
  await Promise.all([loadStoreDefines(), loadStoreTableDefs()]);
}
