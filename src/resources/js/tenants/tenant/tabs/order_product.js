export default async function ({ $alpine, axios, Swal, tenant, sleep, toNullOrInt, progress }) {
  const http = axios || window.axios;
  const tn = tenant?.tenant_name || window.tenant?.tenant_name;

  // ---------- ensure reactive fields exist ----------
  $alpine.form ??= {};
  Object.assign($alpine.form, {
    order_product_table_list: Array.isArray($alpine.form.order_product_table_list)
      ? $alpine.form.order_product_table_list
      : [],
  });

  $alpine.formErrors ??= {};
  $alpine.availableOrderVisibility ??= {};
  $alpine.availableOrderCustomizedVisibility ??= {};

  $alpine.isLoading ??= false;

  // ---------- API: order defines (labels + visibilities) ----------
  // Helper: normalize value to bilingual object
  const toBilingual = (v) => {
    if (typeof v === 'object' && v !== null && ('ja' in v || 'en' in v)) {
      return { ja: v.ja || '', en: v.en || '' };
    }
    // Legacy string format - treat as Japanese
    return { ja: String(v || ''), en: '' };
  };

  async function loadOrderDefines() {
    $alpine.isLoading = true;
    try {
      progress?.(18, window.langs('lang.label_bf9eafed'));
      const { data } = await http.get(`/api/backend/${tn}/tenant/1/langs`);
      const defines = data?.data || {};
      const rawSection = defines?.order_product || {};
      const section = Object.fromEntries(Object.entries(rawSection).filter(([k]) => k.startsWith('item_')));
      const customized = defines?.order_product_customized || {};

      const labels = {};
      const visibility = {};
      const customized_labels = {};
      const customized_visibility = {};

      Object.entries(section).forEach(([k, v]) => {
        if (k.endsWith('_visible')) {
          const key = k.replace(/_visible$/, '');
          visibility[key] = v === true || v === 'true' || v === 1 || v === '1';
        } else {
          labels[k] = toBilingual(v);
        }
      });
      Object.entries(customized).forEach(([k, v]) => {
        if (k.endsWith('_visible')) {
          const key = k.replace(/_visible$/, '');
          customized_visibility[key] = v === true || v === 'true' || v === 1 || v === '1';
        } else {
          customized_labels[k] = toBilingual(v);
        }
      });

      $alpine.availableOrder = labels;
      $alpine.availableOrderVisibility = visibility;
      $alpine.availableOrderCustomized = customized_labels;
      $alpine.availableOrderCustomizedVisibility = customized_visibility;

      progress?.(24, window.langs('lang.label_9b190bb3'));
    } finally {
      $alpine.isLoading = false;
    }
  }
  async function updateDefines(
    section = 'order_product',
    obj = $alpine.availableOrder,
    visibility = $alpine.availableOrderVisibility,
  ) {
    $alpine.isLoading = true;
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
      await Swal.fire(window.langs('lang.label_5cd7afcf'), window.langs('lang.label_291efa41'), 'success');
      await loadOrderDefines();
    } catch (err) {
      handle422(err, window.langs('lang.label_26fdd561'));
    } finally {
      $alpine.isLoading = false;
    }
  }

  async function updateStatusWithSelection() {
    const p = {
      order_table_list: Array.isArray($alpine.form.order_table_list) ? $alpine.form.order_table_list : null,
      order_product_table_list: Array.isArray($alpine.form.order_product_table_list)
        ? $alpine.form.order_product_table_list
        : null,
    };

    try {
      await http.post(`/api/backend/${tn}/tenants/${tn}/order_status/status`, p);
      await Swal.fire(window.langs('lang.label_5cd7afcf'), window.langs('lang.label_907074e0'), 'success');
    } catch (err) {
      handle422(err, window.langs('lang.label_26fdd561'));
    }
  }

  async function loadProductStatuses() {
    $alpine.isLoading = true;
    try {
      progress?.(28, window.langs('lang.label_abc05857'));
      // 1) list of statuses (paged)
      const all = [];
      progress?.(50, `${window.langs('lang.entity_statuses')} ${all.length} ${window.langs('lang.loaded_items')}`);

      // 2) current settings
      progress?.(54, window.langs('lang.label_edc468fe'));
      const { data } = await http.get(`/api/backend/${tn}/tenants/${tn}/order_status`);
      const cur = data?.data || {};
      // table label maps (index -> label)
      const toMap = (val) => {
        if (Array.isArray(val)) return val.reduce((acc, label, idx) => ((acc[idx] = label), acc), {});
        return val || {};
      };
      $alpine.orderProductTableList = toMap(cur.order_product_table_list);
      $alpine.productTableList = toMap(cur.product_table_list);

      // Helper to remap IDs by label if index shifted
      const remap = (defined, currentMap) => {
        if (!Array.isArray(defined)) return [];
        return defined.map((item) => {
          const id = typeof item === 'object' && item !== null ? Number(item.id) : Number(item);
          const label = typeof item === 'object' && item !== null ? item.label : null;

          // If current index matches label, or no label to match, keep ID
          if (!label || currentMap[id] === label) return id;

          // Search for correct index by label
          const found = Object.entries(currentMap).find(([_, l]) => l === label);
          if (found) {
            console.warn(`Remapped ${label} from index ${id} to ${found[0]}`);
            return Number(found[0]);
          }
          return id;
        });
      };

      // selected index arrays
      $alpine.form.order_product_table_list = remap(
        cur.order_product_table_list_defined,
        $alpine.orderProductTableList,
      );
      $alpine.form.product_table_list = remap(cur.product_table_list_defined, $alpine.productTableList);

      progress?.(60, window.langs('lang.label_ef35cd51'));
    } catch (err) {
      console.error('loadProductStatuses failed', err);
      $alpine.statuses = [];
    } finally {
      $alpine.isLoading = false;
    }
  }

  // ---------- error helper ----------
  function handle422(err, fallback = window.langs('lang.label_253171c8')) {
    if (err?.response?.status === 422) {
      const errors = err.response.data?.formattedErrors || err.response.data?.errors || {};
      $alpine.formErrors = errors;
      const html = Object.values(errors)
        .flat()
        .map((e) => (e?.message ? e.message : String(e)))
        .join('<br>');
      Swal.fire({ icon: 'error', title: window.Lang?.input_error || window.langs('lang.input_error'), html });
    } else {
      const msg = err?.response?.data?.message || fallback;
      Swal.fire({ icon: 'error', title: window.Lang?.error_title || window.langs('lang.error_title'), text: msg });
    }
  }

  // ---------- expose to Alpine / Blade ----------
  $alpine.loadOrderDefines = loadOrderDefines;
  $alpine.updateStatusWithSelection = updateStatusWithSelection;
  $alpine.updateDefines = updateDefines;
  $alpine.loadProductStatuses = loadProductStatuses;

  // ---------- first load (parallel for faster tab load) ----------
  progress?.(15, window.langs('lang.label_9d854b39'));
  $alpine.isLoading = true;
  try {
    await Promise.all([loadOrderDefines(), loadProductStatuses()]);
  } finally {
    $alpine.isLoading = false;
  }
}
