// resources/js/your-path/tabs/carts.js
export default async function ({ $alpine, axios, Swal, tenant, sleep, progress }) {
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

  // ---------- ensure reactive fields exist ----------
  $alpine.availableCart ??= {};
  $alpine.availableCartVisibility ??= {};

  $alpine.categories ??= {}; // { [category_id]: category_name }
  $alpine.categoryFormulas ??= {}; // { category_id_123: { subtotal: '...', ... } }
  $alpine.formulaLabels ??= {
    // UI labels (safe defaults)
    subtotal: window.langs('lang.label_8799153c'),
    total_amount: window.langs('lang.label_cc1fd642'),
    tax: window.langs('lang.label_551c9b4e'),
    total_payment: window.langs('lang.label_4bc07c78'),
  };

  $alpine.selectedCategoryId ??= '';
  $alpine.jsonCarts ??= '';
  $alpine.jsonCategoryFormulas ??= '';
  $alpine.showJson ??= false;

  $alpine.formErrors ??= {};
  $alpine.isLoading ??= false;

  // ---------- helpers ----------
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

  function refreshJsonView(formulas, cart) {
    try {
      $alpine.jsonCarts = JSON.stringify(cart ?? {}, null, 2);
    } catch {
      $alpine.jsonCarts = String(cart ?? '');
    }
    try {
      $alpine.jsonCategoryFormulas = JSON.stringify(formulas ?? {}, null, 2);
    } catch {
      $alpine.jsonCategoryFormulas = String(formulas ?? '');
    }
  }

  const defaultFormulas = {
    subtotal: 'items.reduce((sum, cart) => sum + (cart.product.default_price * cart.quantity), 0)',
    total_amount: 'items.reduce((sum, cart) => sum + (cart.product.default_price * cart.quantity), 0)',
    // Use alpine-tax for tax calculation (supports tax_type, rounding_mode, rounding_unit)
    tax: `items.reduce((sum, cart) => {
      const subtotal = cart.product.default_price * cart.quantity;
      const taxObj = cart.tax || { tax_percentage: cart.tax_percentage || 10, tax_type: 'exclusive', rounding_mode: 'round', rounding_unit: 1 };
      return sum + $tax.calcTaxAmount(subtotal, taxObj);
    }, 0)`,
    total_payment: `items.reduce((sum, cart) => {
      const subtotal = cart.product.default_price * cart.quantity;
      const taxObj = cart.tax || { tax_percentage: cart.tax_percentage || 10, tax_type: 'exclusive', rounding_mode: 'round', rounding_unit: 1 };
      const breakdown = $tax.calc(subtotal, taxObj);
      return sum + breakdown.total;
    }, 0)`,
  };

  // ---------- API: Cart defines (labels + visibility) ----------
  async function loadCartDefines() {
    $alpine.isLoading = true;
    try {
      const { data } = await http.get(`/api/backend/${tn}/tenant/1/langs`);
      const defines = data?.data || {};
      const rawSection = defines?.cart || {};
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

      $alpine.availableCart = labels;
      $alpine.availableCartVisibility = visibility;
    } finally {
      $alpine.isLoading = false;
    }
  }

  async function updateDefines(
    section = 'cart',
    obj = $alpine.availableCart,
    visibility = $alpine.availableCartVisibility,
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
      await Swal.fire(window.langs('lang.label_5cd7afcf'), window.langs('lang.label_dc2193e9'), 'success');
      await loadCartDefines();
    } catch (err) {
      handle422(err, window.langs('lang.label_26fdd561'));
    } finally {
      $alpine.isLoading = false;
    }
  }

  // ---------- API: Categories & formulas ----------
  async function fetchAllCategories() {
    $alpine.isLoading = true;
    try {
      const all = [];
      let page = 1,
        last = 1;
      do {
        const { data } = await http.get(`/api/backend/${tn}/categories`, {
          params: { page, per_page: 100, visibility_flag: true },
        });
        const payload = data?.data || {};
        const rows = Array.isArray(payload) ? payload : payload.data || []; // tolerate both shapes
        if (page === 1) last = payload?.last_page ?? 1;
        all.push(...rows);
        page++;
      } while (page <= last);

      $alpine.categories = (all || []).reduce((acc, cat) => {
        acc[cat.category_id] = cat.category_name;
        return acc;
      }, {});
    } finally {
      $alpine.isLoading = false;
    }
  }

  function ensureCategoryFormulaKey(catId) {
    const key = `category_id_${catId}`;
    if (!$alpine.categoryFormulas[key]) {
      // deep copy defaults so edits don't mutate the template
      $alpine.categoryFormulas[key] = JSON.parse(JSON.stringify(defaultFormulas));
    } else {
      // ensure all expected keys exist
      for (const k of Object.keys(defaultFormulas)) {
        if (!Object.prototype.hasOwnProperty.call($alpine.categoryFormulas[key], k)) {
          $alpine.categoryFormulas[key][k] = defaultFormulas[k];
        }
      }
    }
    return key;
  }

  async function initCategoryFormulas() {
    // Prefer server-provided boot value when available
    const boot = window.cart_calculations;
    if (boot) {
      try {
        $alpine.categoryFormulas = typeof boot === 'string' ? JSON.parse(boot) : JSON.parse(JSON.stringify(boot));
      } catch {
        $alpine.categoryFormulas = {};
      }
    }
    // make sure each known category has an entry
    Object.keys($alpine.categories || {}).forEach((catId) => ensureCategoryFormulaKey(catId));
    // if nothing selected yet, select the first category
    if (!$alpine.selectedCategoryId) {
      $alpine.selectedCategoryId = Object.keys($alpine.categories || {})[0] || '';
    }
  }

  async function updateCategoryFormulas(categoryId, formulas) {
    if (!categoryId) {
      Swal.fire(window.langs('lang.label_c5d5959a'), window.langs('lang.label_e3e62a05'), 'info');
      return;
    }
    $alpine.isLoading = true;
    try {
      await http.post(`/api/backend/${tn}/tenants/${tn}/formulas/category`, {
        category_id: Number(categoryId),
        formulas,
      });
      await Swal.fire(window.langs('lang.label_5cd7afcf'), window.langs('lang.label_f07394fb'), 'success');
    } catch (err) {
      handle422(err, window.langs('lang.label_26fdd561'));
    } finally {
      $alpine.isLoading = false;
    }
  }

  async function getDummyCartDataAndFormulas() {
    $alpine.isLoading = true;
    try {
      const { data } = await http.get(`/api/backend/${tn}/tenants/${tn}/formulas`);
      const payload = data?.data || {};
      refreshJsonView(payload.formulas, payload.cart);
    } catch (err) {
      handle422(err, window.langs('lang.label_a861e1da'));
    } finally {
      $alpine.isLoading = false;
    }
  }

  // ---------- expose to Alpine / Blade ----------
  $alpine.loadCartDefines = loadCartDefines;
  $alpine.updateDefines = updateDefines; // Blade calls: updateDefines('cart', availableCart, availableCartVisibility)

  $alpine.fetchAllCategories = fetchAllCategories;
  $alpine.updateCategoryFormulas = updateCategoryFormulas;
  $alpine.getDummyCartDataAndFormulas = getDummyCartDataAndFormulas;

  // ---------- first load (parallel for faster tab load; formulas need categories) ----------
  $alpine.isLoading = true;
  try {
    await Promise.all([loadCartDefines(), fetchAllCategories()]);
    await initCategoryFormulas();
  } finally {
    $alpine.isLoading = false;
  }

  // keep JSON panes fresh when toggled on
  $alpine.$watch?.('showJson', (on) => {
    if (on) getDummyCartDataAndFormulas();
  });

  // keep formulas object in sync if category changes
  $alpine.$watch?.('selectedCategoryId', (id) => {
    if (!id) return;
    ensureCategoryFormulaKey(id);
  });
}
