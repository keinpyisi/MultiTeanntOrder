// resources/js/your-path/master_tenants_index.js
import '../../bootstrap'; // ← relative to index.js location

export function init() {}
// promise-based delay
function sleep(ms) {
  return new Promise((resolve) => setTimeout(resolve, ms));
}
function debounce(fn, wait = 300) {
  let t;
  return (...args) => {
    clearTimeout(t);
    t = setTimeout(() => fn(...args), wait);
  };
}

export default function master_products_index() {
  return {
    activeModal: 'global_loading',
    isAddDialogOpen: false,
    isEditDialogOpen: false,
    searchKeyword: '',
    currentTab: { id: 'all', name: 'all' },
    csvImportErrors: {},
    colWidths: [],
    resizing: false,
    colIndex: null,
    startX: 0,
    startWidth: 0,
    client_file: false,
    loading: false,
    loadingMessage: '', // 集中管理用のメッセージ
    add_loading: false,
    categories: {},
    isCsvExportOpen: false,
    csvExportLoading: false,
    csvInputKey: 0,
    categoryTreeOpen: false,
    categoryTreeLoading: false,
    categoryTree: [],
    categoryNodesFlat: [],
    expandedCategoryKeys: new Set(),
    visibleCategoryNodes: [],
    selectedCategoryLabel: '',
    formCategoryTreeOpen: false,
    selectedFormCategoryLabel: '',
    paper_data: {},
    status: {},
    store_groups: {},
    suppliers: [],
    depts: [],
    availableProduct: {},
    selectedTab: 'all',
    searchQuery: '',
    previewUrl: '',
    newPrefName: '', // 追加用モデル
    newCityName: '',
    newCityPrefId: null,
    isDetailOpen: false,
    selectedProduct: null,
    formErrors: {},

    isAddTaxOpen: false,
    isEditTaxOpen: false,
    selectedColor: null,
    isCsvImportOpen: false,
    csvImportFile: null,
    csvImportLoading: false,
    csvImportMessage: '',
    csvImportSuccess: false,
    csvImportSummary: null,
    last_page: 1,
    last_page_paginate: 1,
    per_page: 0,
    current_page: 1,
    existingProductDialogOpen: false,
    existingProductCodes: [],
    existingProductUploadKey: null,
    previewImageIndex: 0,
    loadingImage: true,
    imageNonce: 0,
    _imageLoadTimeout: null,
    loadingStates: {},
    tableLoading: true,
    uiImages: [],
    existingChirashiThumbnail: null,
    uploadProgress: 0, // % of file upload
    importProgress: 0, // % of import processing (chunked)
    totalRows: 0,
    processedRows: 0,
    uploadKey: null,
    importStep: 1,
    _thumbTimers: new Map(),
    thumbIntervalMs: 2000,
    _initVisHandlerAttached: false,
    // CSV Export (top-level, not inside form)
    exportPercent: 0,
    exportStatus: '', // 'initializing' | 'running' | 'finalizing' | 'downloading' | 'done' | 'error'
    exportProgressKey: null,
    exportFilename: '',
    exportUploadKey: null,
    exportCancelable: true,
    updateImages: true,
    isFuji: window.isFuji || false,

    // Product CSV Export Modal
    isProductCsvExportOpen: false,
    productCsvExportLoading: false,
    productCsvExportSuccess: false,
    productCsvExportMessage: '',
    productExportPercent: 0,
    productExportPhaseIndex: 0,
    productExportTimeRemaining: 0,
    productExportCancelable: true,
    showProductExportCancelConfirm: false,
    productExportCategoryTreeOpen: false,
    productExportSelectedCategoryLabel: '',
    productExportParams: {
      product_cd: '',
      product_name: '',
      size: '',
      supplier_id: '',
      dept_id: '',
      category_id: '',
      store_group_id: '',
      supplier_store_group_id: '',
    },
    _productExportCancelSource: null,

    ft: {
      product_cd: '',
      product_name: '',
      size: '',
    },
    filters: {
      supplier_id: '',
      dept_id: '',
      category_id: '',
      store_group_id: '',
      supplier_store_group_id: '',
    },

    // === 追加: 直近の入力監視用（デバウンス） ===
    _debouncedApply: null,

    _exportCancelSource: null, // axios cancel token
    form: {
      product_name: '',
      product_cd: '',
      lots: 1,
      safety_inventory: 0,
      shipping_days: 1,
      sizes: [{ value: '' }],
      material: '',
      description: '',
      chirashi_thumbnail: null,
      dl_file: null,
      product_images: [],
      delete_image_ids: [],
      category_id: [],
      paper_id: [],
      product_status_id: '',
      store_group_id: [],
      supplier_store_group: [],
      supplier_supplier_id: '',
      posting_area_array: [],
      store_user_array: [],
      user_id_array: [],
      dept_id: [],
      prices: [{ price: null, max_day: 1, price_type: 'sale' }],
      exportPercent: 0,
      exportStatus: '',
      exportProgressKey: null,
      exportFilename: '',
      billing_closing_day: '', // '' means null/unset (safe for <select>)
      billing_rule_month_offset: '1', // default 翌月
      billing_rule_day: '', // unset
      note: '',
      reservations: [], // Price Reservations
      priceHistories: [], // Price History (Read-only)
      // dynamically added items
      ...Object.fromEntries([...Array(10)].map((_, i) => [`item_${i + 1}`, ''])),
    },
    supplier_store_groups: {},
    ensureFirstPriceTier(forceMaxDay1 = false) {
      if (!this.form) this.form = {};
      if (!Array.isArray(this.form.prices)) this.form.prices = [];

      if (this.form.prices.length === 0) {
        this.form.prices = [this.withRowKey({ price: null, max_day: forceMaxDay1 ? 1 : null }, 0)];
      } else if (forceMaxDay1 && this.form.prices[0]?.price_type !== 'sale') {
        // single-tier path can pin to 1 if you want (else-branch UI)
        this.form.prices[0].max_day = 1;
      }
    },

    allColumns: window.productColumns || [], // ← 全列
    products: [], // ← 念のため初期化
    userResized: [], // ← ユーザーが手でリサイズした列フラグ
    minColWidth: 80,
    maxColWidth: 520,
    // 件数UI用
    totalCount: 0, // APIの total（無ければ rows.length）
    pageSize: 0, // APIの per_page（無ければ rows.length）
    get showingNow() {
      return Array.isArray(this.products) ? this.products.length : 0;
    },
    get showingFrom() {
      if (!this.totalCount || !this.pageSize) return 0;
      return (this.current_page - 1) * this.pageSize + (this.showingNow ? 1 : 0);
    },
    get showingTo() {
      if (!this.totalCount || !this.pageSize) return 0;
      return Math.min(this.current_page * this.pageSize, this.totalCount);
    },
    get percentShownSoFar() {
      if (!this.totalCount) return 0;
      return Math.round((this.showingTo / this.totalCount) * 100);
    },

    fmtBool(v) {
      return v === true || v === 1 || v === '1'
        ? window.langs('lang.yes')
        : v === false || v === 0 || v === '0'
          ? window.langs('lang.no')
          : '-';
    },
    fmtDay(v) {
      if (v === null || v === undefined || v === '') return '-';
      const n = Number(v);
      if (!Number.isFinite(n)) return String(v);
      return `${n}日`;
    },

    fmtDate(v) {
      if (!v) return '-';
      const d = new Date(v);
      return isNaN(+d) ? '-' : d.toLocaleDateString('ja-JP');
    },
    fmtDateTime(v) {
      if (!v) return '-';
      const d = new Date(v);
      return isNaN(+d) ? '-' : d.toLocaleString('ja-JP');
    },
    fmtCurrency(v) {
      const out = window.fmtCurrency(v, true);
      return out === '' ? '-' : out;
    },
    chunk(arr, size) {
      const a = Array.isArray(arr) ? arr : arr ? [arr] : [];
      const n = Number(size || 0);
      if (!n) return [a];
      const out = [];
      for (let i = 0; i < a.length; i += n) out.push(a.slice(i, i + n));
      return out;
    },
    generateKey() {
      return crypto?.randomUUID?.() || `${Date.now()}-${Math.random().toString(16).slice(2)}`;
    },
    withRowKey(row, i = 0) {
      return {
        price: row?.price ?? null,
        max_day: row?.max_day ?? null,
        price_type: row?.price_type ?? 'flat',
        __key: row?.__key || this.generateKey() + '-' + i,
        errors: {}, // always present for the UI
      };
    },

    addPriceTier() {
      if (!Array.isArray(this.form.prices)) this.form.prices = []; //  セーフガード
      this.form.prices = [
        ...this.form.prices,
        { price: null, max_day: null, price_type: 'sale', __key: this.generateKey(), errors: {} },
      ];
    },

    duplicatePriceTier(idx) {
      if (!Array.isArray(this.form.prices)) this.form.prices = []; //
      const src = this.form.prices[idx] || {};
      const isSale = src.price_type === 'sale';
      this.form.prices.splice(idx + 1, 0, {
        price: src.price ?? null,
        max_day: isSale ? 0 : (src.max_day ?? null),
        price_type: src.price_type ?? 'flat',
        __key: this.generateKey(),
        errors: {},
      });
    },

    removePriceTier(idx) {
      this.form.prices.splice(idx, 1);
    },

    moveUp(idx) {
      if (idx <= 0) return;
      const [row] = this.form.prices.splice(idx, 1);
      this.form.prices.splice(idx - 1, 0, row);
    },

    moveDown(idx) {
      if (idx >= this.form.prices.length - 1) return;
      const [row] = this.form.prices.splice(idx, 1);
      this.form.prices.splice(idx + 1, 0, row);
    },

    // === Size Management Methods ===
    addSizeInput() {
      if (!Array.isArray(this.form.sizes)) this.form.sizes = [];
      this.form.sizes.push({ value: '' });
      if (this.isFuji) {
        if (!Array.isArray(this.form.item_1)) this.form.item_1 = [];
        this.form.item_1.push('');
      }
    },

    removeSizeInput(idx) {
      if (this.form.sizes.length <= 1) return; // Keep at least one
      this.form.sizes.splice(idx, 1);
      if (this.isFuji && Array.isArray(this.form.item_1)) {
        this.form.item_1.splice(idx, 1);
      }
    },

    ensureFirstSize() {
      if (!this.form) this.form = {};
      if (!Array.isArray(this.form.sizes)) this.form.sizes = [];
      if (this.form.sizes.length === 0) {
        this.form.sizes = [{ value: '' }];
      }
    },

    getSizesString() {
      if (!Array.isArray(this.form.sizes)) return '';
      return this.form.sizes
        .map((s) => (s.value || '').trim())
        .filter(Boolean)
        .join(', ');
    },

    normalizePrice(v) {
      if (v === '' || v === null || v === undefined) return null;
      const s = String(v).replace(/,/g, '').trim();
      if (s === '' || s === '.') return null;
      const n = Number(s);
      if (!Number.isFinite(n)) return null;
      return Math.round(Math.max(0, n) * 100) / 100;
    },

    /** Price tier inputs: allow up to 2 decimal places; keep trailing "." while typing. */
    onPriceTierInput(ev, row) {
      let s = ev.target.value.replace(/[^0-9.]/g, '');
      const fd = s.indexOf('.');
      if (fd !== -1) {
        s = s.slice(0, fd + 1) + s.slice(fd + 1).replace(/\./g, '');
      }
      const parts = s.split('.');
      if (parts[1] && parts[1].length > 2) {
        s = `${parts[0]}.${parts[1].slice(0, 2)}`;
      }
      ev.target.value = s;
      if (s === '' || s === '.') {
        row.price = null;
        return;
      }
      if (s.endsWith('.')) {
        row.price = s;
        return;
      }
      const n = Number(s);
      row.price = Number.isFinite(n) ? n : null;
    },

    /**
     * レンタル期間（max_day）。販売商品は常に 0 のみ（入力不可・サーバにも 0 を送る）。
     * @param {unknown} v
     * @param {{ price_type?: string }|null} row
     */
    normalizeDay(v, row = null) {
      if (row && row.price_type === 'sale') {
        return 0;
      }
      if (v === '' || v === null || Number.isNaN(Number(v))) return null;
      return Math.max(1, Math.floor(Number(v)));
    },

    /** 料金種別変更時：販売なら max_day=0、それ以外へ戻すときは 0/null なら 1 に戻す */
    onProductPriceTypeChange(row) {
      if (!row) return;
      if (row.price_type === 'sale') {
        row.max_day = 0;
      } else if (row.max_day === 0 || row.max_day === null || row.max_day === '') {
        row.max_day = 1;
      }
    },

    sortPriceTiers() {
      this.form.prices.sort((a, b) => (a.max_day ?? Infinity) - (b.max_day ?? Infinity));
    },

    buildPricingRulesPayload() {
      const defaultAllowed = ['flat', 'monthly', 'daily', 'sale'];
      const defaultPriority = ['flat', 'monthly', 'daily', 'sale'];
      const rows = Array.isArray(this.form?.prices) ? this.form.prices : [];
      const usedTypes = Array.from(
        new Set(rows.map((r) => r?.price_type || 'flat').filter((t) => defaultAllowed.includes(t))),
      );
      const allowedTypes = usedTypes.length ? usedTypes : defaultAllowed;
      const priority = defaultPriority.filter((t) => allowedTypes.includes(t));

      return {
        store_groups: {
          default: {
            allowed_types: allowedTypes,
            priority: priority.length ? priority : defaultPriority,
          },
        },
      };
    },

    validatePriceTiers() {
      let ok = true;
      // reset errors
      for (const r of this.form.prices) r.errors = {};

      // 空行を除去（price/max_day 両方が null/空なら削除）
      this.form.prices = this.form.prices.filter((r) => r.price !== null || r.max_day !== null);
      //console.log(this.form.prices);
      // 値チェック
      for (const r of this.form.prices) {
        if (r.price != null && r.price !== '') {
          r.price = this.normalizePrice(r.price);
        }
        const p = r.price;
        if (p === null || p === '' || Number(p) < 0 || !Number.isFinite(Number(p))) {
          r.errors.price = window.langs('lang.label_c12eb349');
          ok = false;
        }
        const isSale = r.price_type === 'sale';
        if (isSale) {
          r.max_day = 0;
        } else if (r.max_day === null || r.max_day < 1) {
          r.errors.max_day = window.langs('lang.label_a89caa77');
          ok = false;
        }
      }

      // 料金種別 + レンタル期間の組み合わせ重複チェック
      const seen = new Set();
      for (const r of this.form.prices) {
        const priceType = r.price_type || 'flat';
        const maxDay = priceType === 'sale' ? 0 : r.max_day;
        const key = `${priceType}\0${maxDay}`;
        if (seen.has(key)) {
          r.errors.max_day = window.langs('lang.label_f3efeb8f');
          ok = false;
        }
        seen.add(key);
      }

      return ok;
    },

    // --- Price Reservation Methods ---
    addReservationTier(reservation) {
      if (!Array.isArray(reservation.tiers)) reservation.tiers = [];
      reservation.tiers.push({
        price: null,
        max_day: null,
        __key: this.generateKey(),
        errors: {},
      });
    },

    removeReservationTier(reservation, idx) {
      reservation.tiers.splice(idx, 1);
    },

    withReservationKey(res) {
      return {
        ...res,
        __key: this.generateKey(),
        tiers: (res.tiers || res.prices || []).map((t, i) => ({
          ...t,
          __key: this.generateKey() + '-t-' + i,
          errors: {},
        })),
      };
    },

    addPriceReservation() {
      if (!Array.isArray(this.form.reservations)) this.form.reservations = [];
      this.form.reservations.push(
        this.withReservationKey({
          apply_start_date: '',
          tiers: [{ price: null, max_day: 1 }],
        }),
      );
    },

    removePriceReservation(index) {
      this.form.reservations.splice(index, 1);
    },

    addTierToReservation(resIdx) {
      this.form.reservations[resIdx].tiers.push({
        price: null,
        max_day: null,
        __key: this.generateKey(),
        errors: {},
      });
    },

    removeTierFromReservation(resIdx, tierIdx) {
      this.form.reservations[resIdx].tiers.splice(tierIdx, 1);
    },

    async deleteReservation(id, index) {
      const result = await window.Swal.fire({
        title: window.langs('lang.label_30830320'),
        text: window.langs('lang.label_a4f81ff3'),
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: window.langs('lang.label_5cd7afcf'),
        cancelButtonText: window.langs('lang.label_ed8d752c'),
      });

      if (result.isConfirmed) {
        if (id) {
          try {
            await window.axios.delete(`/api/backend/${tenant.tenant_name}/product-price-reservations/${id}`);
          } catch (error) {
            console.error('Failed to delete reservation:', error);
            window.Swal.fire(window.langs('lang.error_title'), 'Failed to delete reservation', 'error');
            return;
          }
        }
        this.form.reservations.splice(index, 1);
        window.Swal.fire(window.langs('lang.label_30830320'), 'Reservation removed', 'success');
      }
    },

    async loadProductExtras(productId) {
      try {
        const [resv, hist] = await Promise.all([
          window.axios.get(`/api/backend/${tenant.tenant_name}/product-price-reservations?product_id=${productId}`),
          window.axios.get(`/api/backend/${tenant.tenant_name}/product-price-histories?product_id=${productId}`),
        ]);
        this.form.reservations = (resv.data?.data || []).map((r) => this.withReservationKey(r));
        this.form.priceHistories = hist.data?.data || [];
      } catch (error) {
        console.error('Failed to load product extras:', error);
      }
    },

    // Open product export modal and copy current filters
    confirmCsvExport() {
      // Copy current search filters to export params
      this.productExportParams = {
        product_cd: this.ft.product_cd || '',
        product_name: this.ft.product_name || '',
        size: this.ft.size || '',
        supplier_id: this.filters.supplier_id || '',
        dept_id: this.filters.dept_id || '',
        category_id: this.filters.category_id || '',
        store_group_id: this.filters.store_group_id || '',
      };
      this.productExportSelectedCategoryLabel = this.selectedCategoryLabel || '';
      this.isProductCsvExportOpen = true;
    },

    // Reset product export modal
    resetProductCsvExportModal() {
      this.isProductCsvExportOpen = false;
      this.productCsvExportLoading = false;
      this.productCsvExportSuccess = false;
      this.productCsvExportMessage = '';
      this.productExportPercent = 0;
      this.productExportPhaseIndex = 0;
      this.productExportTimeRemaining = 0;
      this.productExportCancelable = true;
      this.showProductExportCancelConfirm = false;
      this.productExportCategoryTreeOpen = false;
    },

    // Select category for product export
    selectProductExportCategoryNode(node) {
      if (!node) return;
      this.productExportParams.category_id = node.token;
      this.productExportSelectedCategoryLabel = node.name;
      this.productExportCategoryTreeOpen = false;
    },

    clearChirashiImage() {
      this.form.chirashi_thumbnail = null;
      this.existingChirashiThumbnail = null;
      this.$refs.chirashiInput.value = '';
    },
    clearDlFile() {
      this.form.dl_file = null;
      this.$refs.dlInput.value = '';
    },

    async fetchAllCategories() {
      try {
        const all = [];
        let page = 1;
        let lastPage = 1;

        do {
          const res = await window.axios.get(`/api/backend/${tenant.tenant_name}/categories`, {
            params: { page, per_page: 100, visibility_flag: true },
          });

          // pagination object lives at res.data.data
          const payload = res?.data?.data ?? {};
          const items = payload?.data ?? [];

          all.push(...items);
          lastPage = payload?.last_page ?? 1;
          page++;
        } while (page <= lastPage);

        // Map: id -> name (works with x-for="(name, id) in categories")
        this.categories = all.reduce((acc, cat) => {
          if (cat?.category_id != null) acc[cat.category_id] = cat.category_name ?? '';
          return acc;
        }, {});

        // (Optional) If your select expects an array:
        this.availableCategories = all.map((c) => ({ id: c.category_id, name: c.category_name }));
      } catch (e) {
        console.error(window.langs('lang.label_9dc4f59c'), e);
        // window.Swal.fire(window.langs('lang.label_d00346ed'), window.langs('lang.label_20645a3a'), 'error');
      }
    },

    async fetchAllDepts() {
      try {
        const allDepts = [];
        let page = 1;
        let lastPage = 1;

        do {
          const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/depts`, {
            params: {
              page,
              per_page: 100,
            },
          });

          const responseData = response.data.data;
          const items = responseData.data || [];

          allDepts.push(...items);
          lastPage = responseData.last_page || 1;
          page++;
        } while (page <= lastPage);

        // Save categories as a dictionary for x-for in <select>
        this.depts = allDepts.reduce((acc, cat) => {
          acc[cat.dept_id] = cat.dept_name;
          return acc;
        }, {});
      } catch (error) {
        console.error(window.langs('lang.label_7ff2f17c'), error);
        //window.Swal.fire(window.langs('lang.label_d00346ed'), window.langs('lang.label_89c81d77'), 'error');
      }
    },
    async fetchAllPapers() {
      try {
        const allPapers = [];
        let page = 1;
        let lastPage = 1;

        do {
          const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/papers`, {
            params: {
              page,
              per_page: 100,
            },
          });

          const responseData = response.data.data;
          const items = responseData.data || [];

          allPapers.push(...items);
          lastPage = responseData.last_page || 1;
          page++;
        } while (page <= lastPage);

        // Save categories as a dictionary for x-for in <select>
        this.paper_data = allPapers.reduce((acc, cat) => {
          acc[cat.paper_id] = cat.paper_name;
          return acc;
        }, {});
      } catch (error) {
        console.error(window.langs('lang.label_fccde21d'), error);
        //window.Swal.fire(window.langs('lang.label_d00346ed'), window.langs('lang.label_e42f1ff8'), 'error');
      }
    },
    async fetchAllStoreGroups() {
      try {
        const allGroups = [];
        let page = 1;
        let lastPage = 1;

        do {
          const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/stores_group`, {
            params: {
              page,
              per_page: 100,
            },
          });

          const responseData = response.data.data;
          const items = responseData.data || [];

          allGroups.push(...items);
          lastPage = responseData.last_page || 1;
          page++;
        } while (page <= lastPage);

        // Save categories as a dictionary for x-for in <select>
        this.store_groups = allGroups.reduce((acc, cat) => {
          acc[cat.store_group_id] = cat.group_name;
          return acc;
        }, {});
      } catch (error) {
        console.error(window.langs('lang.label_29b36fe0'), error);
        //window.Swal.fire(window.langs('lang.label_d00346ed'), window.langs('lang.label_39bef15f'), 'error');
      }
    },
    async fetchAllSupplierStoreGroups() {
      try {
        const allGroups = [];
        let page = 1;
        let lastPage = 1;

        do {
          const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/supplier-store-groups`, {
            params: {
              page,
              per_page: 100,
            },
          });

          const responseData = response.data.data;
          const items = responseData.data || [];

          allGroups.push(...items);
          lastPage = responseData.last_page || 1;
          page++;
        } while (page <= lastPage);

        // Save groups as a dictionary for x-for in <select>
        this.supplier_store_groups = allGroups.reduce((acc, cat) => {
          acc[cat.supplier_store_group_id] = cat.group_name;
          return acc;
        }, {});
      } catch (error) {
        console.error('Failed to fetch supplier store groups', error);
      }
    },
    async fetchAllStatuses() {
      try {
        const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/product_status`);
        const items = response.data?.data?.data || [];

        //console.log(window.langs('lang.label_5ff6b3d7'), items); //  debug

        this.status = items.reduce((acc, item) => {
          acc[item.product_status_id] = item.product_status;
          return acc;
        }, {});
      } catch (error) {
        console.error(window.langs('lang.label_22800464'), error);
        //window.Swal.fire(window.langs('lang.label_d00346ed'), window.langs('lang.label_1ab85124'), 'error');
      }
    },
    async fetchAllSuppliers() {
      try {
        const allSuppliers = [];
        let page = 1;
        let lastPage = 1;

        do {
          const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/suppliers`, {
            params: {
              page,
              per_page: 100,
            },
          });

          const responseData = response.data.data;
          const items = responseData.data || [];

          allSuppliers.push(...items);
          lastPage = responseData.last_page || 1;
          page++;
        } while (page <= lastPage);

        // Save categories as a dictionary for x-for in <select>
        this.suppliers = allSuppliers.reduce((acc, cat) => {
          acc[cat.supplier_id] = cat.supplier_name;
          return acc;
        }, {});
      } catch (error) {
        console.error(window.langs('lang.label_8a44988c'), error);
        //window.Swal.fire(window.langs('lang.label_d00346ed'), window.langs('lang.label_28698f89'), 'error');
      }
    },

    // 汎用のタブ切り替えメソッド
    async showTab(id, name) {
      this.currentTab = { id, name };
      await this.loadProducts(1);
    },
    handleImageUpload(e) {
      this.form.product_images = [...e.target.files];
      this.previewImageIndex = 0;
    },
    handleDropImages(e) {
      this.dragging = false;
      this.form.product_images = [...e.dataTransfer.files];
      this.previewImageIndex = 0;
      this.$refs.productImagesInput.files = e.dataTransfer.files;
    },

    // unified resize handlers
    startResize(e, i) {
      this.resizing = true;
      this.colIndex = i;
      this.startX = e.pageX;
      this.startWidth = this.colWidths[i] ?? this.minColWidth;

      // bind once so removeEventListener removes the same reference
      this._boundOnResizeMove ??= (evt) => this.onResizeMove(evt);
      this._boundStopResize ??= () => this.stopResize();

      window.addEventListener('mousemove', this._boundOnResizeMove);
      window.addEventListener('mouseup', this._boundStopResize);
    },
    // put inside the returned object (same level as methods)
    _nextTick(cb) {
      // If callback provided → behave like Alpine.nextTick(cb)
      if (typeof cb === 'function') {
        if (window.Alpine?.nextTick) return window.Alpine.nextTick(cb);
        if (typeof queueMicrotask === 'function') return queueMicrotask(cb);
        return requestAnimationFrame(cb);
      }

      // If no callback → return Promise so you can `await this._nextTick()`
      return new Promise((resolve) => {
        if (window.Alpine?.nextTick) return window.Alpine.nextTick(resolve);
        if (typeof queueMicrotask === 'function') return queueMicrotask(resolve);
        requestAnimationFrame(resolve);
      });
    },

    onResizeMove(evt) {
      if (!this.resizing) return;
      const dx = evt.pageX - this.startX;
      const newW = Math.max(this.minColWidth, Math.min(this.maxColWidth, this.startWidth + dx));
      this._nextTick(() => {
        this.colWidths[this.colIndex] = newW;
        this.userResized[this.colIndex] = true;
      });
    },
    stopResize() {
      if (!this.resizing) return;
      this.resizing = false;
      window.removeEventListener('mousemove', this._boundOnResizeMove);
      window.removeEventListener('mouseup', this._boundStopResize);
    },
    // first render: auto-measure non-resized columns
    autoMeasureOnce() {
      this._nextTick(() => {
        const ths = this.$root.querySelectorAll('thead th[data-col-idx]');
        if (!ths.length) return;
        ths.forEach((th) => {
          const i = Number(th.getAttribute('data-col-idx'));
          if (this.userResized[i]) return;
          const w = Math.ceil(th.getBoundingClientRect().width);
          this.colWidths[i] = Math.max(this.minColWidth, Math.min(this.maxColWidth, w));
        });
      });
    },
    handleNewFiles(event) {
      const files = Array.from(event.target.files);
      if (!files.length) return;

      // Validate file types: only jpg, jpeg, png are allowed
      const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png'];
      const invalidFiles = files.filter((file) => !allowedTypes.includes(file.type));
      if (invalidFiles.length > 0) {
        this.formErrors['product_images.*'] = '商品画像はJPEG・PNG形式のみアップロードできます。';
        event.target.value = '';
        return;
      }

      // Clear any previous image errors
      delete this.formErrors['product_images.*'];
      delete this.formErrors['product_images'];

      // Append to uiImages
      files.forEach((file) => {
        this.uiImages.push({
          type: 'new',
          file: file, // Keep the file object
          path: URL.createObjectURL(file), // Preview URL
          display_order: this.uiImages.length + 1,
        });
      });

      // Clear input so same file can be selected again if needed
      event.target.value = '';
    },

    removeUnifiedImage(index) {
      const image = this.uiImages[index];
      if (image.type === 'existing' && image.image_image_id) {
        this.form.delete_image_ids.push(image.image_image_id);
      }
      this.uiImages.splice(index, 1);

      // Re-calculate display orders visually
      this.uiImages.forEach((img, i) => (img.display_order = i + 1));
    },

    moveUnifiedImage(index, direction) {
      if (index < 0 || index >= this.uiImages.length) return;
      const newIndex = index + direction;
      if (newIndex < 0 || newIndex >= this.uiImages.length) return;

      // Swap in array
      const temp = this.uiImages[index];
      this.uiImages[index] = this.uiImages[newIndex];
      this.uiImages[newIndex] = temp;

      this.uiImages.forEach((img, i) => {
        img.display_order = i + 1;
      });
    },

    // getCell: add "latest-by" and keep your existing logic
    getByPath(obj, path) {
      if (!path) return obj;
      obj = this.unproxy(obj);
      const tokens = String(path)
        .replace(/\[(\w+)\]/g, '.$1') // [0] -> .0
        .replace(/^\./, '')
        .split('.');
      let cur = obj;
      for (const t of tokens) {
        if (cur == null) return undefined;
        cur = this.unproxy(cur)[t];
      }
      return cur;
    },
    unproxy(v) {
      try {
        if (window.Alpine?.raw) return Alpine.raw(v);
      } catch (_) {}
      return v;
    },

    // true if v is an Array (after unproxy)
    isArr(v) {
      return Array.isArray(this.unproxy(v));
    },

    // normalize to Array (null/undefined -> [])
    toArr(v) {
      v = this.unproxy(v);
      if (Array.isArray(v)) return v;
      if (v == null) return [];
      return [v];
    },
    // --- enum helpers (use existing window.{EnumName}) ---
    enumMap(enumName) {
      const m = enumName && window?.[enumName];
      return m && typeof m === 'object' ? m : {};
    },
    enumLabel(enumName, value) {
      if (value == null || value === '') return value;
      const map = this.enumMap(enumName); // e.g. { RETAIL:window.langs('lang.label_4a8dc371'), WHOLESALE:window.langs('lang.label_c3ee3f9f') }
      // value might be a NAME or a LABEL; prefer NAME→LABEL
      if (Object.prototype.hasOwnProperty.call(map, value)) return map[value];
      // if value is already a label, keep it
      return value;
    },
    setByPath(obj, path, val) {
      if (!path) return;
      const keys = String(path).split('.');
      const last = keys.pop();
      let cur = obj;
      for (const k of keys) {
        if (cur[k] == null || typeof cur[k] !== 'object') cur[k] = {};
        cur = cur[k];
      }
      cur[last] = val;
    },

    getCell(col, row) {
      // unwrap proxies up front
      col = this.unproxy(col);
      row = this.unproxy(row);
      //console.log('▶ list data for inside getCell', col, row);
      if (!col) return '';
      if (col.field === '__actions') return null;

      const type = col.type || 'text';
      const empty = col.empty ?? '-';
      const pick = (obj, path) => this.getByPath(obj, path);
      const base = pick(row, col.field);

      if (type === 'json') {
        return base;
      }

      // LATEST-BY: pick last after sorting by sortKey; return display value
      if (type === 'latest-by') {
        const arr = this.toArr(base);
        if (!arr.length) return empty;
        const sortKey = col.sortKey;
        const sorted = sortKey
          ? [...arr].sort((a, b) => {
              const av = pick(a, sortKey);
              const bv = pick(b, sortKey);
              return (av ?? 0) - (bv ?? 0);
            })
          : arr;
        const last = sorted[sorted.length - 1];
        const out = col.textKey ? pick(last, col.textKey) : last;
        return out == null || out === '' ? (col.empty ?? '') : String(out);
      }

      // COUNT: array length; scalar -> 1, null/undefined -> 0
      if (type === 'count') {
        return this.toArr(base);
      }
      // inside getCell(col, row)
      if (type === 'image') {
        const v = pick(row, col.field);
        if (v == null || v === '') return null;

        let url = String(v);

        // If it's not absolute, normalize to /tenant/...
        if (!/^https?:\/\//i.test(url)) {
          url = url.startsWith('/tenant/') ? url : `/tenant/${url}`;
        }

        // Where to read updated_at from (default: row.updated_at)
        const updatedKey = col.updatedAtKey || 'updated_at';
        const updatedAt = this.getByPath(row, updatedKey);
        const dt = this.getDt(updatedAt);

        // Avoid double cache-buster; only append if none present
        if (!/[?&]dt=/.test(url)) {
          const sep = url.includes('?') ? '&' : '?';
          url = `${url}${sep}dt=${dt}`;
        }

        return url;
      }

      // LATEST: return the *array* so your template can .at(-1)
      // If you prefer to return just the last value, see comment below.
      if (type === 'latest') {
        return this.toArr(base);
        // If you'd rather return the *value*:
        // const item = toArr(base).at(-1);
        // return col.textKey ? (pick(item, col.textKey) ?? empty) : (item ?? empty);
      }

      // LIST: return an array (template can x-for/chunk)
      if (type === 'list') {
        const arr = this.toArr(base);
        if (!arr.length) return [];

        // ← 重複を残したい列は dedupe:false を付ける
        if (col.dedupe === false) return arr;

        // 既定: textKey/uniqueKey で重複排除
        if (!col.textKey && !col.uniqueKey) return arr;
        const keyPath = col.uniqueKey || col.textKey || 'id';
        const seen = new Set();
        const out = [];
        for (const item of arr) {
          const k = this.getByPath(item, keyPath);
          if (k == null) continue;
          const sk = String(k);
          if (!seen.has(sk)) {
            seen.add(sk);
            out.push(item); // オブジェクトのまま返す
          }
        }
        if (col.enum && col.textKey) {
          return out.map((it) => {
            const cloned = { ...it };
            const raw = this.getByPath(cloned, col.textKey);
            const label = this.enumLabel(col.enum, raw);
            this.setByPath(cloned, col.textKey, label ?? raw);
            return cloned;
          });
        }
        return out;
      }
      // LIST-CURRENCY: return an array of formatted currency strings
      if (type === 'list-currency') {
        // normalize to array
        const arr = this.toArr(base);
        if (!arr.length) return [];
        const key = col.textKey || col.valueKey || 'price'; // default to 'price'
        const out = [];
        for (const it of arr) {
          const raw = typeof it === 'object' ? this.getByPath(it, key) : it;
          out.push(this.fmtCurrency(raw));
        }
        return out;
      }

      // LIST-DAY: return an array of window.langs('lang.label_2c2b25a2') strings
      if (type === 'list-day') {
        const arr = this.toArr(base);
        if (!arr.length) return [];
        const key = col.textKey || col.valueKey || 'max_day'; // default to 'max_day'
        const out = [];
        for (const it of arr) {
          const raw = typeof it === 'object' ? this.getByPath(it, key) : it;
          out.push(this.fmtDay(raw));
        }
        return out;
      }

      // LIST-MULTI: collect multiple keys per item and join as string
      if (type === 'list-multi') {
        const arr = this.toArr(base);
        const keys = col.textKeys || [];
        const out = [];
        for (const it of arr) {
          for (const k of keys) {
            const v = pick(it, k);
            if (v != null && v !== '') out.push(String(v));
          }
        }
        return out.length ? out.join(', ') : (col.empty ?? '');
      }

      // IMAGE-* utilities (return URLs/values)
      // IMAGE LIST: return [{ path, updated_at, dt }]
      if (type === 'image-list') {
        const arr = this.toArr(base);
        const key = col.srcKey || col.textKey; // e.g. 'image.thumbnail_path'
        const updatedKey = col.updatedAtKey || 'image.updated_at';

        return arr
          .map((x) => {
            const path = key ? pick(x, key) : x;
            if (!path) return null;

            const updatedAt = this.getByPath(x, updatedKey);
            return {
              path,
              updated_at: updatedAt ?? null,
              dt: this.getDt(updatedAt),
            };
          })
          .filter(Boolean);
      }

      // IMAGE-AT: item at fixed index
      // default → string URL (old behavior)
      // if col.returnObject === true → { path, updated_at, dt }
      if (type === 'image-at') {
        const arr = this.toArr(base);
        const at = col.index ?? 0;
        const item = arr[at];
        if (!item) return null;

        const key = col.srcKey || col.textKey;
        const path = key ? pick(item, key) : item;

        if (!col.returnObject) {
          // backward-compatible: just return URL / value
          return path;
        }

        const updatedKey = col.updatedAtKey || 'image.updated_at';
        const updatedAt = this.getByPath(item, updatedKey);

        return {
          path,
          updated_at: updatedAt ?? null,
          dt: this.getDt(updatedAt),
        };
      }

      // IMAGE LATEST: last item; default → string URL
      // If col.returnObject === true → { path, updated_at, dt }
      if (type === 'image-latest') {
        const arr = this.toArr(base);
        if (!arr.length) return null;

        const item = arr.at(-1);
        const key = col.srcKey || col.textKey;
        const path = key ? pick(item, key) : item;

        if (!col.returnObject) {
          // old behavior: string URL
          return path;
        }

        const updatedKey = col.updatedAtKey || 'image.updated_at';
        const updatedAt = this.getByPath(item, updatedKey);

        return {
          path,
          updated_at: updatedAt ?? null,
          dt: this.getDt(updatedAt),
        };
      }

      // DEFAULT / VALUE
      let raw = base;
      if (col.enum) raw = this.enumLabel(col.enum, raw);
      return raw == null || raw === '' ? (col.empty ?? '') : String(raw);
    },
    imageUrl(path, dt = null) {
      if (!path) return '';

      let url = String(path);

      // Normalize to /tenant/...
      if (!/^https?:\/\//i.test(url) && !url.startsWith('/tenant/')) {
        url = `/tenant/${url}`;
      }

      const cache = dt ?? Date.now();
      const sep = url.includes('?') ? '&' : '?';
      return `${url}${sep}dt=${cache}`;
    },

    async init() {
      // 外部ヘルパー用にコンポーネントを公開
      window.masterComponent = this;

      // ローディング状態の初期化
      this.loading = true;
      this.loadingMessage = window.langs('lang.label_9686d78f');
      this.showProgress = true;
      this.loadingProgress = 0;

      // グローバルローディングオーバーレイを表示
      this.activeModal = 'global_loading';
      this.loadingStartTime = Date.now();
      this.loadingTimer = setInterval(() => {
        this.loadingTime = Math.floor((Date.now() - this.loadingStartTime) / 1000);
      }, 1000);

      try {
        // 全タスク数を計算（進行状況計算用）
        const totalTasks = 7;
        let completedTasks = 0;

        const updateProgress = () => {
          completedTasks++;
          this.loadingProgress = Math.floor((completedTasks / totalTasks) * 90); // 90%まで（残り10%はUI初期化用）
        };

        // 非同期タスクの実行（7つのタスク）
        const results = await Promise.allSettled([
          this.loadCategoryTree().then(() => {
            //this.loadingMessage = window.langs('lang.label_35bb00c9');
            updateProgress();
          }),
          this.loadProducts().then(() => {
            this.loadingMessage = window.langs('lang.label_35bb00c9');
            updateProgress();
          }),
          this.fetchAllSuppliers().then(() => {
            this.loadingMessage = window.langs('lang.label_53bd4f9a');
            updateProgress();
          }),
          this.fetchAllSupplierStoreGroups(),
          this.fetchAllCategories().then(() => {
            this.loadingMessage = window.langs('lang.label_b111d217');
            updateProgress();
          }),
          this.fetchAllPapers().then(() => {
            this.loadingMessage = window.langs('lang.label_dfcdbc51');
            updateProgress();
          }),
          this.fetchAllStatuses().then(() => {
            this.loadingMessage = window.langs('lang.label_7470c0fe');
            updateProgress();
          }),
          this.fetchAllStoreGroups().then(() => {
            this.loadingMessage = window.langs('lang.label_88167417');
            updateProgress();
          }),
          this.fetchAllDepts().then(() => {
            this.loadingMessage = window.langs('lang.label_09a96069');
            updateProgress();
          }),
          this._attachVisibilityHandlerIfNeeded().then(() => {
            //this.loadingMessage = window.langs('lang.label_09a96069');
            updateProgress();
          }),
        ]);

        // デバッグ用：失敗したタスクのログ記録
        results.forEach((r, i) => {
          if (r.status === 'rejected') {
            console.error(`タスク ${i} が失敗しました:`, r.reason);
          }
        });

        // 成功または失敗を判断
        const allSucceeded = results.every((r) => r.status === 'fulfilled');

        // UI初期化の開始
        this.loadingMessage = window.langs('lang.label_7ddef8fc');
        this.loadingProgress = 92;

        // -------- UI初期化（元のコードと同じ） --------
        this.$watch('isDetailOpen', (open) => {
          if (open) this.loadingImage = true;
        });

        if (this.$refs.exportDateRange) {
          flatpickr(this.$refs.exportDateRange, {
            mode: 'range',
            dateFormat: 'Y-m-d',
            onChange: (selectedDates) => {
              if (selectedDates.length === 2) {
                this.csvExportParams.date_from = flatpickr.formatDate(selectedDates[0], 'Y-m-d');
                this.csvExportParams.date_to = flatpickr.formatDate(selectedDates[1], 'Y-m-d');
              } else {
                this.csvExportParams.date_from = '';
                this.csvExportParams.date_to = '';
              }
            },
          });
        }

        this.loadingProgress = 95;

        // カラム幅の初期化
        const n = this.allColumns.length;
        if (!Array.isArray(this.colWidths) || this.colWidths.length !== n) {
          this.colWidths = Array.from({ length: n }, () => undefined);
          this.userResized = Array.from({ length: n }, () => false);
        }

        // 初期自動測定 + レスポンシブ再測定
        this.autoMeasureOnce();
        window.addEventListener('resize', () => this.autoMeasureOnce());

        this.loadingProgress = 98;

        // 少なくとも1つの価格帯を確保
        this.ensureFirstPriceTier();
        this.$watch('form.prices', () => this.ensureFirstPriceTier());

        // ちらつき防止のためのローダーの最小表示時間を確保
        const elapsedTime = Date.now() - (this.loadingStartTime || Date.now());
        const remainingTime = Math.max(0, 800 - elapsedTime); // 多数のタスクのため少し長めに

        if (remainingTime > 0) {
          await new Promise((resolve) => setTimeout(resolve, remainingTime));
        }

        // 完了アニメーション
        this.loadingProgress = 100;
        this.loadingMessage = window.langs('lang.label_46f58c04');

        // 少し遅延を入れて100%の表示を見せる
        await new Promise((resolve) => setTimeout(resolve, 300));

        // モーダルの状態を更新
        this.activeModal = allSucceeded ? null : 'global_error';

        // デバウンスした検索適用を用意
        this._debouncedApply = debounce(() => this.applySearch(), 300);

        // 入力監視（テキスト3項目）
        this.$watch('ft.product_cd', () => this._debouncedApply());
        this.$watch('ft.product_name', () => this._debouncedApply());
        this.$watch('ft.size', () => this._debouncedApply());

        // セレクト4項目（変更即時反映）
        this.$watch('filters.supplier_id', () => this.applySearch());
        this.$watch('filters.dept_id', () => this.applySearch());
        this.$watch('filters.category_id', () => this.applySearch());
        this.$watch('filters.store_group_id', () => this.applySearch());

        this.$watch('isCsvImportOpen', (open) => {
          if (open) {
            // ensure a fresh form whenever the modal becomes visible
            this.resetCsvImportFields();
          }
        });
      } catch (error) {
        console.error(window.langs('lang.label_bc690ecf'), error);
        this.activeModal = 'global_error';
      } finally {
        // クリーンアップ
        clearInterval(this.loadingTimer);
        this.loading = false;
        this.loadingTime = 0;

        // プログレスバーをリセット（少し遅延させて）
        setTimeout(() => {
          this.showProgress = false;
          this.loadingProgress = 0;
        }, 300);
      }
    },
    retryCsvImportInline() {
      // keep modal open, just reset the fields/errors/progress
      this.resetCsvImportFields();
      this.isCsvImportOpen = true; // ensure it's still visible
      this._nextTick(() => this.$refs.csvInput?.focus());
    },
    // === 追加: 検索パラメータを構築（AND） ===
    buildSearchParams(page = 1) {
      const params = { page, product_master_context: 0 };

      // フリーワード（空は送らない）
      if (this.ft.product_cd?.trim()) params.product_cd = this.ft.product_cd.trim();
      if (this.ft.product_name?.trim()) params.product_name = this.ft.product_name.trim();
      if (this.ft.size?.trim()) params.size = this.ft.size.trim();

      // プルダウン（空は送らない）
      if (this.filters.supplier_id) params.supplier_id = this.filters.supplier_id;
      if (this.filters.dept_id) params.dept_id = this.filters.dept_id;
      if (this.filters.category_id) params.category_id = this.resolveCategoryToken(this.filters.category_id);
      if (this.filters.store_group_id) params.store_group_id = this.filters.store_group_id;

      // タブ連動（既存を尊重）
      if (this.currentTab.id && !['all', 'ALL'].includes(this.currentTab.id) && !params.category_id) {
        params.category_id = this.resolveCategoryToken(this.currentTab.id);
      }
      return params;
    },

    resolveCategoryToken(token) {
      console.log(token);
      if (!token) return '';
      const str = String(token);
      if (str.startsWith('MAIN_')) {
        const stripped = str.substring(5);
        if (stripped.startsWith('P_')) {
          return stripped;
        }
        return 'P_' + stripped;
      }
      // Keep P_ prefix for the backend to recognize it as a main category
      return str;
    },

    // === 追加: 検索実行（1ページ目） ===
    async applySearch() {
      await this.loadProducts(1);
    },

    // === 追加: クリア ===
    clear() {
      this.ft.product_cd = '';
      this.ft.product_name = '';
      this.ft.size = '';
      this.filters.supplier_id = '';
      this.filters.dept_id = '';
      this.filters.category_id = '';
      this.selectedCategoryLabel = '';
      this.filters.store_group_id = '';
      // 検索入力も初期化（既存）
      this.searchKeyword = '';
      this.applySearch();
    },

    syncMultiSelectFields() {
      if (Array.isArray(this.form.category_id)) {
        this.form.category_id = [...this.form.category_id];
      }

      if (Array.isArray(this.form.paper_id)) {
        this.form.paper_id = [...this.form.paper_id];
      }

      if (Array.isArray(this.form.store_group_id)) {
        this.form.store_group_id = [...this.form.store_group_id];
      }

      if (Array.isArray(this.form.dept_id)) {
        this.form.dept_id = [...this.form.dept_id];
      }

      // console.log(' Resynced multi-select fields:', {
      //   category_id: this.form.category_id,
      //   paper_id: this.form.paper_id,
      //   store_group_id: this.form.store_group_id,
      //   dept_id: this.form.dept_id,
      // });
    },
    openAdd() {
      if (this.categoryTreeLoading) return;
      this.resetForm();
      this.formErrors = {};
      if (this.isFuji) {
        this.form.item_1 = [''];
      }
      this.isAddDialogOpen = true;
      this.activeModal = 'add';
      this._nextTick(() => this.$refs?.firstField?.focus?.());
    },

    async openEdit(id = null) {
      if (this.categoryTreeLoading) return;
      this.resetForm();
      const targetId = id ?? this.selectedProduct?.product_id;
      if (!targetId) return;

      this.isDetailOpen = false;
      this.activeModal = 'global_loading';
      this.loadingMessage = window.langs('lang.label_9686d78f'); // データを取得中...

      await this.showProductDetail(targetId, true);

      // ensure rows have keys
      const arr = Array.isArray(this.form.prices) ? this.form.prices : [];
      this.form.prices = arr.map((r, i) => this.withRowKey(r, i));
      this._nextTick(() => {
        this.activeModal = 'edit';
        this.isEditDialogOpen = true;
      });
    },
    async openDetail(id = null) {
      if (this.categoryTreeLoading) return;
      const targetId = id ?? this.selectedProduct?.product_id;
      if (!targetId) return;

      this.isDetailOpen = true;
      this.activeModal = 'global_loading';
      this.loadingMessage = window.langs('lang.label_9686d78f'); // データを取得中...

      await this.showProductDetail(targetId, false);

      // ensure rows have keys
      const arr = Array.isArray(this.form.prices) ? this.form.prices : [];
      this.form.prices = arr.map((r, i) => this.withRowKey(r, i));
      this._nextTick(() => {
        this.previewImageIndex = 0;
        this.activeModal = 'detail';
      });
    },
    closeModal() {
      this.activeModal = null;
      this.isAddDialogOpen = false;
      this.isEditDialogOpen = false;
      this.isDetailOpen = false;
      this.selectedProduct = null;
    },
    getBillingParts(p) {
      const r = p?.billing_rule || p?.effective_billing_rule || null;
      return {
        billing_closing_day: p?.billing_closing_day ?? p?.effective_billing_closing_day ?? '',
        billing_rule_month_offset: r?.month_offset != null ? String(r.month_offset) : '1',
        billing_rule_day: r?.day != null ? String(r.day) : '',
      };
    },

    getCategoryIds(pc) {
      const out = [];
      for (let i = 1; i <= 5; i++) {
        const v = pc?.[`category_id_${i}`];
        if (v != null && v !== '') out.push(Number(v));
      }
      return out;
    },
    formatYmd(d) {
      const y = d.getFullYear();
      const m = String(d.getMonth() + 1).padStart(2, '0');
      const day = String(d.getDate()).padStart(2, '0');
      return `${y}-${m}-${day}`;
    },
    formatYm(d) {
      const y = d.getFullYear();
      const m = String(d.getMonth() + 1).padStart(2, '0');
      return `${y}-${m}`;
    },
    addMonths(date, months) {
      const d = new Date(date);
      const day = d.getDate();
      d.setMonth(d.getMonth() + Number(months || 0), 1);
      const last = new Date(d.getFullYear(), d.getMonth() + 1, 0).getDate();
      d.setDate(Math.min(day, last));
      return d;
    },
    setDayClamped(date, day) {
      const d = new Date(date);
      const want = Number(day || 1);
      const last = new Date(d.getFullYear(), d.getMonth() + 1, 0).getDate();
      d.setDate(Math.min(Math.max(1, want), last));
      return d;
    },

    safeJson(str) {
      try {
        return JSON.parse(str);
      } catch (e) {
        return null;
      }
    },

    // ★ここが本体：closing_day と rule から「計上日 / 対象月」を推定（表示用）
    computeBillingDisplay(p, baseDate = new Date()) {
      const closingDay = Number(p?.billing_closing_day ?? p?.effective_billing_closing_day ?? NaN);
      const ruleRaw = p?.billing_rule ?? p?.effective_billing_rule ?? null;
      const rule = typeof ruleRaw === 'string' ? (this.safeJson?.(ruleRaw) ?? null) : ruleRaw;

      if (!Number.isFinite(closingDay)) {
        return { billing_date: null, billing_target_month: null, billing_rule: rule ?? null };
      }

      const monthOffset = Number(rule?.month_offset ?? 0);
      const billDay = Number(rule?.day ?? closingDay);

      // 「直近で確定した締め日」を決める（今日が締め日を過ぎていれば今月、まだなら先月）
      const today = new Date(baseDate);
      const close = new Date(today.getFullYear(), today.getMonth(), 1);
      if (today.getDate() > closingDay) {
        // 今月締め
        close.setDate(closingDay);
      } else {
        // 先月締め
        close.setMonth(close.getMonth() - 1);
        close.setDate(closingDay);
      }

      // 計上対象月：締め日が属する月（YYYY-MM）
      const billing_target_month = this.formatYm(close);

      // 計上日：締め月に month_offset を足した月の billDay（存在しない日は月末に丸め）
      const billMonth = this.addMonths(close, monthOffset);
      const billDate = this.setDayClamped(billMonth, billDay);
      const billing_date = this.formatYmd(billDate);

      return {
        billing_date,
        billing_target_month,
        billing_rule: rule ?? ruleRaw ?? null,
      };
    },

    clearImageLoadTimeout() {
      if (this._imageLoadTimeout) {
        clearTimeout(this._imageLoadTimeout);
        this._imageLoadTimeout = null;
      }
    },

    selectPreview(i) {
      if (this.previewImageIndex === i) {
        this.loadingImage = false;
        this.clearImageLoadTimeout();
        return;
      }
      this.loadingImage = true;
      this.previewImageIndex = i;
      this.imageNonce = Date.now();

      this.clearImageLoadTimeout();
      this._imageLoadTimeout = setTimeout(() => {
        this.loadingImage = false;
      }, 60000);
    },

    async showProductDetail(product_id, forEdit = false) {
      const id = product_id ?? this.selectedProduct?.product_id;
      if (!id) return;

      this.loading = true;
      this.previewImageIndex = 0;

      try {
        const res = await window.axios.get(`/api/backend/${tenant.tenant_name}/products/${id}`, {
          params: { product_master_context: 0 },
          timeout: 60000,
        });
        const product = res.data?.data;

        const pc = product?.product_categories || {};
        const categoryIds = this.getCategoryIds(pc);

        const paperIds = (product?.papers || []).map((p) => Number(p?.paper_paper_id)).filter(Boolean);

        const storeGroupIds = (pc?.store_groups || [])
          .map((sg) => Number(sg?.store_group_store_group_id))
          .filter(Boolean);

        const supplierStoreGroupIds = (product?.supplier_store_groups || [])
          .map((sg) => Number(sg?.supplier_store_group_id))
          .filter(Boolean);

        const deptIds = (product?.depts || []).map((d) => Number(d?.dept_id)).filter(Boolean);

        const { billing_closing_day, billing_rule_month_offset, billing_rule_day } = this.getBillingParts(product);

        // normalize billing for detail UI
        const rule = product?.billing_rule
          ? typeof product.billing_rule === 'string'
            ? this.safeJson(product.billing_rule)
            : product.billing_rule
          : (product?.effective_billing_rule ?? null);

        // ★追加：表示用 billing を計算
        const computed = this.computeBillingDisplay(
          { ...product, billing_rule: rule },
          new Date(), // ← “今日基準”でよければこれでOK
        );

        this.selectedProduct = {
          ...product,

          billing_closing_day: product?.billing_closing_day ?? product?.effective_billing_closing_day ?? null,

          // ルールは「オブジェクト」で持つ（表示時に stringify できる）
          billing_rule: computed.billing_rule,

          // API が null なら計算値を採用（APIがあるならそれを優先）
          accounting_date: product?.billing_date ?? product?.effective_billing_date ?? computed.billing_date ?? null,
          billing_target_month:
            product?.billing_target_month ??
            product?.effective_billing_target_month ??
            computed.billing_target_month ??
            null,
        };

        if (forEdit) {
          // Initialize unified images list
          this.uiImages = (product?.images || []).map((img) => ({
            type: 'existing',
            path: img?.image?.thumbnail_path ? `/tenant/${img.image.thumbnail_path}` : '/tenant/404.jpg',
            product_image_id: img?.product_image_id,
            image_image_id: img?.image_image_id,
            display_order: img?.display_order,
          }));

          // Sort by display_order
          this.uiImages.sort((a, b) => (a.display_order ?? 0) - (b.display_order ?? 0));

          this.existingChirashiThumbnail = product?.chirashi_thumbnail ? `/tenant/${product.chirashi_thumbnail}` : null;

          // フォームに「必要なフィールドだけ」確実にセット
          this.form = {
            ...this.form, // resetForm() の初期形を維持したい場合
            product_id: product.product_id,
            product_name: product.product_name || '',
            product_cd: product.product_cd || '',
            sizes:
              Array.isArray(product.sizes) && product.sizes.length > 0
                ? product.sizes.map((s) => ({ value: s.size || '' }))
                : [{ value: '' }],
            supplier_supplier_id: product.supplier_supplier_id || '',
            shipping_days: product.shipping_days ?? null,
            rental_lead_time: product.rental_lead_time ?? null,
            lots: product.lots ?? null,
            inventory: product.inventory != null && product.inventory !== 0 ? product.inventory : 1,
            safety_inventory: product.safety_inventory ?? null,
            material: product.material || '',
            description: product.description || '',
            product_status_id: product.product_status_product_status_id || '',
            note: product?.note || '',

            // multi
            category_id: categoryIds,
            paper_id: paperIds,
            store_group_id: storeGroupIds,
            supplier_store_group: supplierStoreGroupIds,
            dept_id: deptIds,

            // billing
            billing_closing_day,
            billing_rule_month_offset,
            billing_rule_day,

            // files reset
            chirashi_thumbnail: null,
            dl_file: null,
            product_images: [],
            delete_image_ids: [],
          };

          // tenant_define (item_1..item_100): auto-set from API so edit modal shows existing values
          const td = product?.tenant_define || {};
          for (let i = 1; i <= 100; i++) {
            const key = `item_${i}`;
            if (i === 1 && this.isFuji) {
              const raw = td[key];
              if (Array.isArray(raw)) {
                const sizeLen = this.form.sizes.length;
                const padded = [...raw];
                while (padded.length < sizeLen) padded.push('');
                this.form[key] = padded.slice(0, sizeLen);
              } else {
                this.form[key] = this.form.sizes.map(() => '');
              }
            } else {
              this.form[key] = td[key] ?? '';
            }
          }

          // prices
          const rawTiers = product?.prices ?? product?.price_tiers ?? [];
          this.form.prices = Array.isArray(rawTiers) ? rawTiers.map((r, i) => this.withRowKey(r, i)) : [];
          this.ensureFirstPriceTier();

          // Load price reservations and history
          this.form.reservations = (product.reservations || []).map((r) =>
            this.withReservationKey({
              ...r,
              apply_start_date: r.target_date ? r.target_date.substring(0, 10) : '',
            }),
          );
          this.form.priceHistories = product.price_histories || product.priceHistories || [];

          this.formErrors = {};

          this._nextTick(() => {
            if (this.$refs.chirashiInput) this.$refs.chirashiInput.value = '';
            if (this.$refs.productImagesInput) this.$refs.productImagesInput.value = '';
            if (this.$refs.dlInput) this.$refs.dlInput.value = '';
          });

          // ✅ モーダルを開くのは最後
          this.syncSelectedFormCategoryLabel(true);
          this.activeModal = 'edit';
          this.isEditDialogOpen = true; // 使わないなら消してOK
          return;
        }

        // detail
        this.activeModal = 'detail';
        this.isDetailOpen = true;
      } catch (e) {
        console.error(e);
        this.activeModal = null;
        this.isEditDialogOpen = false;
        this.isDetailOpen = false;
        window.Swal?.fire(window.langs('lang.label_d00346ed'), window.langs('lang.label_d36eda0b'), 'error');
      } finally {
        this.loading = false;
        this.add_loading = false;
        this.loadingImage = false;
      }
    },

    get subCategories() {
      const pc = this.selectedProduct?.product_categories || {};
      return [pc.category1, pc.category2, pc.category3, pc.category4, pc.category5].filter(
        (cat) => cat && cat.category_name,
      ); // only non-null with names
    },
    get papers() {
      const pc = this.selectedProduct?.papers || {};
      return pc;
    },
    get allImages() {
      const chirashi = this.selectedProduct?.chirashi_thumbnail
        ? [
            {
              type: 'chirashi',
              path: this.selectedProduct.chirashi_thumbnail,
              dt: this.getDt(this.selectedProduct?.updated_at),
            },
          ]
        : [];

      const dl_file_item = this.selectedProduct?.dl_file
        ? [{ type: 'dl_file', path: this.selectedProduct.dl_file }]
        : [];

      const productImages = (this.selectedProduct?.images || [])
        .slice()
        .sort((a, b) => {
          const aOrder = a.display_order ?? 9999;
          const bOrder = b.display_order ?? 9999;
          return aOrder - bOrder;
        })
        .filter((img) => {
          const fileExt = img.image?.image_fileext?.toLowerCase();
          if (fileExt) {
            return ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'].includes(fileExt);
          }

          const fileName = img.image?.image_filename || img.image?.main_img || '';
          const parts = fileName.split('.');
          if (parts.length > 1) {
            const ext = parts.pop().toLowerCase();
            return ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'].includes(ext);
          }
          return true; // fallback
        })
        .map((img) => {
          const file = img?.image;
          const updatedAt = img.image?.updated_at;
          if (file?.thumbnail_path && !file?.dl_file) {
            return { type: 'product', path: file.thumbnail_path, dt: this.getDt(updatedAt) };
          }
        })
        .filter(Boolean);

      // Merge all image arrays
      const images = [...chirashi, ...productImages];

      // ✅ Add default “no image” if empty
      if (images.length === 0) {
        images.push({
          type: 'default',
          path: '/tenant/no-image.png',
        });
      }

      return images;
    },
    get safeDepts() {
      const arr = this.selectedProduct?.depts;
      return Array.isArray(arr) ? arr : [];
    },

    // Deduplicate by a stable id
    get uniqueDepts() {
      const seen = new Set();
      const out = [];
      for (const item of this.safeDepts) {
        const id =
          item?.dept?.dept_id ??
          item?.dept_id ??
          item?.pivot_id ?? // if you have a pivot key
          null;

        // If no id, keep one instance per object reference to avoid dropping data
        const key = id ?? `noid-${out.length}`;
        if (!seen.has(key)) {
          seen.add(key);
          out.push(item);
        }
      }
      return out;
    },
    getDt(raw) {
      if (!raw) return Date.now();

      let normalized = raw;

      // Normalize "2025-11-27 10:30:00" → "2025-11-27T10:30:00Z"
      if (raw.includes(' ') && !raw.includes('T')) {
        normalized = raw.replace(' ', 'T') + 'Z';
      }

      const t = new Date(normalized).getTime();
      return isNaN(t) ? Date.now() : t;
    },

    async loadProducts(page = 1) {
      this.tableLoading = true;
      this.loading = true; //  Start loading
      this.products = [];
      const params = this.buildSearchParams(page);
      const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/products?page=${page}`, {
        params,
      });

      this.products = (response.data.data.data || []).map((p) => {
        const thumbs = [];

        if (p.chirashi_thumbnail) {
          const raw = p?.updated_at;
          const dt = this.getDt(raw);
          thumbs.push(`/tenant/${p.chirashi_thumbnail}?dt=${dt}`);
        }

        const sortedImgs = (p?.images || [])
          .slice()
          .sort((a, b) => (a.display_order ?? 9999) - (b.display_order ?? 9999));

        for (const img of sortedImgs) {
          const path = img?.image?.thumbnail_path;
          const updated = img?.image?.updated_at;

          if (!path) continue;

          const dt = this.getDt(updated);

          thumbs.push(`/tenant/${path}?dt=${dt}`);
        }
        if (!thumbs.length) thumbs.push('/tenant/404.jpg');

        return {
          // keep everything where columns expect it
          ...p,

          // add parallel, non-destructive helpers
          dl_files: (p?.images || []).filter((img) => img.image?.dl_file),
          image_thumbs: (p?.images || []).filter((img) => img.image?.thumbnail_path),
          category_1_name: p?.product_categories?.category1?.category_name ?? '',
          category_2_name: p?.product_categories?.category2?.category_name ?? '',
          category_3_name: p?.product_categories?.category3?.category_name ?? '',
          category_4_name: p?.product_categories?.category4?.category_name ?? '',
          category_5_name: p?.product_categories?.category5?.category_name ?? '',
          product_status_name: p?.status?.product_status ?? '',
          supplier_name: p?.supplier?.supplier_name ?? '',
          note: p?.note || '',

          // rotating
          _thumbs: thumbs,
          _thumb_current: thumbs[0],
          depts: (() => {
            const seen = new Set();
            const out = [];
            for (const d of p.depts || []) {
              const key = d.dept?.dept_id ?? d.dept_id ?? d.dept?.dept_name;
              if (key == null || seen.has(key)) continue;
              seen.add(key);
              out.push(d);
            }
            return out;
          })(),
        };
      });

      // after mapping: start rotation for rows that have 2+ images
      this._setupThumbRotation();
      this._attachVisibilityHandlerIfNeeded();

      this.current_page = response.data.data.current_page || 1;
      this.last_page_paginate = response.data.data.last_page || 1;
      this.per_page = response.data.data.per_page || 0;
      this.pageSize = this.per_page || this.products.length;
      this.totalCount = Number(response.data?.data?.total ?? 0) || this.products.length;

      this.loading = false; //  End loading
      this.tableLoading = false;
    },

    // ===== Category Tree Methods (Ported from Expense Dashboard) =====
    async ensureCategoryTreeLoaded() {
      if (this.categoryTreeLoading) {
        // Wait if loading is in progress
        while (this.categoryTreeLoading) {
          await sleep(100);
        }
        return;
      }
      if (Array.isArray(this.categoryTree) && this.categoryTree.length) return;
      return await this.loadCategoryTree();
    },

    async loadCategoryTree() {
      const tn = window.tenant?.tenant_name || (typeof tenant !== 'undefined' ? tenant.tenant_name : '');
      const cacheKey = `category_tree_${tn}`;
      let hasCache = false;

      // Check cache first
      try {
        const cached = localStorage.getItem(cacheKey);
        if (cached) {
          const parsed = JSON.parse(cached);
          if (Array.isArray(parsed) && parsed.length > 0) {
            this.categoryTree = parsed;
            this.categoryNodesFlat = this.flattenCategoryTree(this.categoryTree);
            this.rebuildVisibleCategoryNodes();
            this.syncSelectedCategoryLabel();
            hasCache = true;
          }
        }
      } catch (e) {
        console.warn('Cache read error', e);
      }

      // If no cache, we must show loading state.
      // If we have cache, we show cache immediately, but STILL fetch in background (SWR).
      if (!hasCache) {
        this.categoryTreeLoading = true;
      }

      try {
        const url = `/api/backend/${tn}/category/tree`;
        const res = await window.axios.get(url);
        const raw = res?.data?.data ?? res?.data ?? [];
        const rows = Array.isArray(raw) ? raw : Array.isArray(raw?.data) ? raw.data : [];

        const pickName = (n) =>
          n?.name ??
          n?.label ??
          n?.title ??
          n?.category_name ??
          n?.parent_category_name ??
          n?.main_category_name ??
          n?.product_main_category_name ??
          n?.product_category_name ??
          '';
        const pickId = (n) =>
          n?.id ??
          n?.category_id ??
          n?.parent_category_id ??
          n?.main_category_id ??
          n?.product_main_category_id ??
          n?.product_category_id ??
          '';

        const normalizeNode = (n) => {
          const id = String(pickId(n));
          const name = String(pickName(n) || '');
          const nodeType = n?.nodeType || 'child';
          const rawChildren = n?.children ?? n?.childrens ?? n?.items ?? n?.nodes ?? [];
          const children = Array.isArray(rawChildren) ? rawChildren.map(normalizeNode) : [];
          return { id, name, nodeType, children };
        };

        const looksLikeMainWithParents = rows.length > 0 && Array.isArray(rows[0]?.parents);

        let tree = [];
        if (looksLikeMainWithParents) {
          tree = rows.map((mc) => ({
            id: String(pickId(mc)),
            name: String(pickName(mc) || ''),
            nodeType: 'main',
            children: (mc.parents || []).map((p) => normalizeNode({ ...p, nodeType: 'parent' })),
          }));
        } else {
          tree = rows.map(normalizeNode);
        }

        const newTree = tree.filter((n) => n.id);

        // Update state with fresh data
        this.categoryTree = newTree;
        this.categoryNodesFlat = this.flattenCategoryTree(this.categoryTree);
        this.rebuildVisibleCategoryNodes();
        this.syncSelectedCategoryLabel();

        // Save to cache
        try {
          localStorage.setItem(cacheKey, JSON.stringify(this.categoryTree));
        } catch (e) {
          console.warn('Cache write error', e);
        }
      } catch (e) {
        console.error('[categoryTree] loadCategoryTree failed:', e);
      } finally {
        this.categoryTreeLoading = false;
      }
    },

    flattenCategoryTree(tree) {
      const out = [];
      const walk = (nodes, depth = 0, parentId = null, parentKey = null) => {
        for (const n of nodes) {
          const rawId = String(n.id);
          const id = rawId.replace(/^(MAIN|P)_/, '');
          const name = n.name || `(ID: ${id})`;
          const nodeType = n.nodeType || (depth === 0 ? 'main' : 'child');
          const myKey = `${nodeType}_${id}_${depth}_${parentId ?? 'root'}`;
          const token = nodeType === 'main' ? `P_${id}` : id;

          out.push({
            id,
            name,
            parentId,
            parentKey,
            depth,
            hasChildren: n.children && n.children.length > 0,
            nodeType,
            key: myKey,
            token,
          });

          if (n.children && n.children.length > 0) {
            walk(n.children, depth + 1, id, myKey);
          }
        }
      };
      walk(tree);
      return out;
    },

    toggleCategoryNode(node) {
      const k = String(node?.key);
      if (this.expandedCategoryKeys.has(k)) this.expandedCategoryKeys.delete(k);
      else this.expandedCategoryKeys.add(k);
      this.rebuildVisibleCategoryNodes();
    },

    selectCategoryNode(node, isForm = false) {
      if (isForm) {
        this.form.category_id = [node.id];
        this.selectedFormCategoryLabel = node.name;
        this.formCategoryTreeOpen = false;
      } else {
        const token = node.token;
        this.filters.category_id = token;
        this.categoryTreeOpen = false;
        this.syncSelectedCategoryLabel();
        this.applySearch();
      }
    },

    syncSelectedFormCategoryLabel(isEdit = false) {
      if (isEdit) {
        const cid = Array.isArray(this.form.category_id) ? this.form.category_id[0] : this.form.category_id;
        if (!cid) {
          this.selectedFormCategoryLabel = '';
          return;
        }

        // ✅ FIX: First try to get category name from selectedProduct.product_categories (API data)
        const pc = this.selectedProduct?.product_categories;
        if (pc && pc.category1 && Number(pc.category_id_1) === Number(cid)) {
          this.selectedFormCategoryLabel = pc.category1.category_name || '';
          return;
        }

        // Fallback: Load from category tree
        this.ensureCategoryTreeLoaded().then(() => {
          const found = this.categoryNodesFlat.find((n) => String(n.id) === String(cid));
          this.selectedFormCategoryLabel = found ? found.name : '';
        });
      } else {
        this.selectedFormCategoryLabel = '';
      }
    },

    syncSelectedCategoryLabel() {
      const token = String(this.filters.category_id || '');
      if (!token || token === 'すべて') {
        this.selectedCategoryLabel = '';
        return;
      }
      this.ensureCategoryTreeLoaded().then(() => {
        const found = this.categoryNodesFlat.find((n) => String(n.token) === token);
        this.selectedCategoryLabel = found ? found.name : '';
      });
    },

    rebuildVisibleCategoryNodes() {
      const visible = [];
      const visibleByKey = new Map();
      for (const n of this.categoryNodesFlat) {
        if (!n.parentKey) {
          visible.push(n);
          visibleByKey.set(n.key, true);
        } else {
          const isVis = visibleByKey.get(n.parentKey) && this.expandedCategoryKeys.has(n.parentKey);
          visibleByKey.set(n.key, isVis);
          if (isVis) visible.push(n);
        }
      }
      this.visibleCategoryNodes = visible;
    },

    clearCategoryFilter() {
      this.filters.category_id = '';
      this.selectedCategoryLabel = '';
      this.applySearch();
    },

    get pageNumbers() {
      return Array.from({ length: this.last_page_paginate }, (_, i) => i + 1);
    },
    async addProduct() {
      this.ensureFirstPriceTier();
      this.loading = true;
      this.add_loading = true;
      this.loadingMessage = window.langs('lang.saving');
      try {
        //console.log(' paper_id before FormData:', JSON.stringify(this.form.paper_id));
        // this.form.category_id = this.form.category_id.filter((v) => v);
        this.form.paper_id = this.form.paper_id.filter((v) => v);
        this.form.store_group_id = this.form.store_group_id.filter((v) => v);
        this.form.supplier_store_group = this.form.supplier_store_group.filter((v) => v);
        const monthOffset = this.form.billing_rule_month_offset;
        const day = this.form.billing_rule_day;

        this.form.billing_rule = day
          ? JSON.stringify({
              type: 'month_day',
              month_offset: Number(monthOffset ?? 1),
              day: Number(day),
            })
          : null;

        // Ensure inventory is at least 1
        if (this.form.inventory == null || this.form.inventory === 0 || this.form.inventory === '') {
          this.form.inventory = 1;
        }

        const formData = new FormData();

        const SKIP_KEYS = new Set(['chirashi_thumbnail', 'dl_file', 'product_images', 'sizes']);

        for (const [key, value] of Object.entries(this.form)) {
          if (SKIP_KEYS.has(key)) continue;

          if (Array.isArray(value)) {
            if (this.isFuji && key === 'item_1') {
              value.forEach((v) => formData.append(`${key}[]`, v ?? ''));
            } else {
              value.filter((v) => v !== null && v !== '').forEach((v) => formData.append(`${key}[]`, v));
            }
          } else {
            formData.append(key, value ?? '');
          }
        }

        // Add sizes separately after the loop
        if (Array.isArray(this.form.sizes)) {
          this.form.sizes.forEach((sizeObj) => {
            const sizeValue = (sizeObj?.value || '').trim();
            if (sizeValue) {
              formData.append('sizes[]', sizeValue);
            }
          });
        }

        if (this.form.chirashi_thumbnail instanceof File) {
          formData.append('chirashi_thumbnail', this.form.chirashi_thumbnail);
        }
        if (this.form.dl_file instanceof File) {
          formData.append('dl_file', this.form.dl_file);
        }

        // Process images from unified list
        const newFiles = this.uiImages.filter((img) => img.type === 'new').map((img) => img.file);

        newFiles.forEach((file, i) => {
          formData.append(`product_images[${i}]`, file);
        });

        // Append order information
        this.uiImages.forEach((img, index) => {
          const order = index + 1;
          if (img.type === 'existing') {
            formData.append(`existing_image_orders[${img.image_image_id}]`, order);
          } else if (img.type === 'new') {
            const fileIndex = newFiles.indexOf(img.file);
            if (fileIndex !== -1) {
              formData.append(`new_image_orders[${fileIndex}]`, order);
            }
          }
        });

        if (this.form.delete_image_ids?.length) {
          this.form.delete_image_ids.forEach((id) => {
            formData.append('delete_image_ids[]', id);
          });
        }
        // console.log(' FormData debug output:');
        // for (const [key, value] of formData.entries()) {
        //   if (value instanceof File) {
        //     console.log(`${key}: [File] ${value.name}, ${value.size} bytes`);
        //   } else {
        //     console.log(`${key}:`, value);
        //   }
        // }
        if (!Array.isArray(this.form.prices) || !this.form.prices.length) {
          this.form.prices = [this.withRowKey({ price: null, max_day: 1 }, 0)];
        } else if (this.form.prices[0].max_day == null && this.form.prices[0].price_type !== 'sale') {
          this.form.prices[0].max_day = 1;
        }
        // prices
        const safePrices = Array.isArray(this.form.prices) ? this.form.prices : [];
        formData.append(
          'prices_json',
          JSON.stringify(
            safePrices
              .filter((r) => r && (r.price != null || r.max_day != null))
              .map((r, idx) => ({
                price: this.normalizePrice(r.price),
                max_day: r.price_type === 'sale' ? 0 : r.max_day,
                price_type: r.price_type || 'flat',
                sort_order: idx,
              })),
          ),
        );
        formData.append('pricing_rules', JSON.stringify(this.buildPricingRulesPayload()));

        // Price Reservations
        const reservations = Array.isArray(this.form.reservations) ? this.form.reservations : [];
        if (reservations.length > 0) {
          formData.append(
            'reservations_json',
            JSON.stringify(
              reservations.map((r) => ({
                apply_start_date: r.apply_start_date,
                tiers: (r.tiers || []).map((t) => ({
                  price: this.normalizePrice(t.price),
                  max_day: t.max_day,
                })),
              })),
            ),
          );
        }
        const response = await window.axios.post(`/api/backend/${tenant.tenant_name}/products`, formData, {
          headers: { 'Content-Type': 'multipart/form-data' },
        });

        this.loading = false;
        this.add_loading = false;

        if ([200, 201].includes(response.status)) {
          this.resetForm();
          this.activeModal = '';
          this.totalCount += 1;
          this.loadingMessage = window.langs('lang.label_9686d78f');
          await this.loadProducts();
          this.formErrors = {};
          window.Swal.fire(window.langs('lang.label_0efa980a'), window.langs('lang.label_28580ed5'), 'success');
        }
      } catch (error) {
        this.loading = false;
        this.add_loading = false;
        //this.resetForm();
        if (error.response?.status === 422) {
          const errors = error.response.data.formattedErrors || {};
          this.formErrors = {};
          const lines = [];
          for (const key in errors) {
            const info = errors[key] || {};
            const msg = info.message || info[0] || window.langs('lang.label_2d20c4a3');
            const detail = info.detail || '';
            // Normalize wildcard array keys (e.g. product_images.0 → product_images.*)
            const normalizedKey = key.replace(/^(product_images|chirashi_thumbnail)\.(\d+)$/, '$1.*');
            this.formErrors[normalizedKey] = msg;
            lines.push(detail ? `${msg}<br><span class="text-xs text-gray-500">${detail}</span>` : msg);
          }
          window.Swal?.fire({
            icon: 'error',
            title: window.Lang?.input_error || window.langs('lang.input_error'),
            html: lines.join('<br>') || window.Lang?.validation_failed || window.langs('lang.label_2d20c4a3'),
            returnFocus: false,
          });
        } else {
          console.error(window.langs('lang.label_b7fe8743'), error);
          window.Swal.fire(
            window.Lang.error_title,
            window.Lang.error.replace(':attribute', window.langs('lang.products')),
            'error',
          );
        }
      } finally {
        this.loading = false;
        this.add_loading = false;
        // this.resetForm();
      }
    },

    resetForm() {
      this.form = {
        product_name: '',
        product_cd: '',
        sizes: [this.withRowKey({ size: '' }, 0)],
        supplier_supplier_id: '',
        shipping_days: null,
        rental_lead_time: null,
        lots: null,
        inventory: 1,
        safety_inventory: null,
        material: '',
        description: '',
        product_status_id: '',
        category_id: [],
        paper_id: [],
        store_group_id: [],
        supplier_store_group: [],
        chirashi_thumbnail: null,
        dl_file: null,
        product_images: [],
        delete_image_ids: [],
        previewImageIndex: 0,
        posting_area_array: [],
        store_user_array: [],
        user_id_array: [],
        dept_id: [],
        note: '',
        billing_closing_day: '',
        billing_rule_month_offset: '1',
        billing_rule_day: '',
        billing_rule: null,
        prices: [this.withRowKey({ price: null, max_day: 1, price_type: 'flat' }, 0)], //  必ず持たせる
        // Add dynamic item fields if needed
        ...Object.fromEntries([...Array(10)].map((_, i) => [`item_${i + 1}`, ''])),
      };
      this.uiImages = [];
      this.existingChirashiThumbnail = null;
      this.activeModal = '';
      this.add_loading = false;

      // Category reset
      this.selectedFormCategoryLabel = '';
      this.expandedCategoryKeys.clear();
      this.formCategoryTreeOpen = false;
    },

    async submitCsvImport() {
      if (!this.csvImportFile) {
        this.csvImportMessage = window.Lang.select_file;
        this.csvImportSuccess = 'validation_error';
        return;
      }

      this.csvImportLoading = true;
      this.csvImportMessage = '';
      this.csvImportErrors = {};
      this.uploadProgress = 0;
      this.importProgress = 0;
      this.totalRows = 0;
      this.processedRows = 0;
      this.importStep = 1;
      this.uploadKey = null;
      this.csvImportSuccess = null;

      try {
        const formData = new FormData();
        formData.append('import', this.csvImportFile, this.csvImportFile.name);
        formData.append('update_images', this.updateImages ? 1 : 0);

        // Upload the ZIP file (step=1)
        const response = await window.axios.post(`/api/backend/${tenant.tenant_name}/product/import?step=1`, formData, {
          onUploadProgress: (e) => {
            if (!e.total) return; // some browsers don’t provide total
            this.uploadProgress = Math.round((e.loaded * 100) / e.total);
          },
          // withCredentials: true, // if your API requires cookies/CSRF (Sanctum)
        });

        // Extract upload_key and total rows from response
        const data = response.data.data;
        this.uploadKey = data.upload_key;
        this.totalRows = data.total_rows;
        this.processedRows = data.processed_rows;

        // Start processing chunks (step 2+)
        await this.processImportChunks();
      } catch (error) {
        this.handleImportError(error);
      } finally {
      }
    },
    handleImportError(error) {
      const status = error.response?.status;
      const res = error?.response;
      const fallback404 = window.langs('lang.label_e46ece27');
      const fallbackGeneral = this.t?.('import_failed') ?? 'An error occurred during import.';

      if (status === 404) {
        //  show server-provided message or our Japanese fallback
        const msg = res.data?.message || fallback404;
        this.csvImportErrors.general = msg;
        this.csvImportMessage = msg;
        this.csvImportSuccess = false;
        return;
      }
      if (status === 500) {
        //  show server-provided message or our Japanese fallback
        const msg = res.data?.message || fallback404;
        this.csvImportErrors.general = msg;
        this.csvImportMessage = msg;
        this.csvImportSuccess = false;
        return;
      }
      if (status === 422) {
        const payload = error?.response?.data;
        // Some APIs put errors at top-level, others under .data — handle both.
        const core = payload ?? {}; // keep .data only for fallback fields

        //  read from BOTH locations; top-level wins, then .data
        const rawTop = payload?.formattedErrors ?? payload?.errors ?? null;
        const rawData = core?.formattedErrors ?? core?.errors ?? null;
        const raw = rawTop || rawData || {};

        //  Normalize into: { field: [ 'message1', ... ] }
        const normalized = Object.entries(raw).reduce((acc, [field, v]) => {
          if (Array.isArray(v)) {
            acc[field] = v;
          } else if (v && typeof v === 'object') {
            if ('message' in v && v.message) acc[field] = [String(v.message)];
            else acc[field] = Object.values(v).map(String).filter(Boolean);
            if (!acc[field].length) acc[field] = [window.langs('lang.label_9e7b8af2')];
          } else if (typeof v === 'string') {
            acc[field] = [v];
          } else if (v != null) {
            acc[field] = [String(v)];
          } else {
            acc[field] = [window.langs('lang.label_9e7b8af2')];
          }
          return acc;
        }, {});

        // Headline preference: API message → first field message → fallback
        const firstField = Object.keys(normalized)[0];
        const firstMsg = firstField ? normalized[firstField][0] : null;
        const headline =
          payload?.message ||
          core?.message ||
          firstMsg ||
          window.Lang?.input_error ||
          window.langs('lang.label_f2eefea3');

        this.csvImportMessage = headline;
        this.csvImportErrors = normalized; // your x-for will render now
        this.csvImportSuccess = 'validation_error';
      } else {
        this.csvImportMessage = window.Lang.import_failed;
        this.csvImportSuccess = false;
      }
    },

    async processImportChunks() {
      if (!this.uploadKey) {
        this.csvImportMessage = window.langs('lang.label_ce80306c');
        this.csvImportSuccess = false;
        return;
      }

      this.csvImportLoading = true;
      this.importStep = 2; // start from step 2, step 1 = upload

      while (true) {
        try {
          const response = await window.axios.post(`/api/backend/${tenant.tenant_name}/product/import`, {
            upload_key: this.uploadKey,
            step: this.importStep,
          });

          const data = response.data.data;

          this.totalRows = data.total_rows;
          this.processedRows = data.processed_rows;
          this.importProgress = this.totalRows > 0 ? (this.processedRows / this.totalRows) * 100 : 0;

          this.csvImportMessage = `インポート進捗: ${this.processedRows} / ${this.totalRows} 行`;
          if (data.done) {
            // Import complete
            this.csvImportSuccess = true;
            this.csvImportMessage = window.langs('lang.import_completed');
            this.csvImportLoading = false;
            this.uploadKey = null;
            this.importStep = 1;
            await this.loadProducts(); // Reload product list if needed
            await this._nextTick();
            break;
          }

          // Proceed to next step
          this.importStep = data.next_step;

          // Optional: Wait a short delay before next chunk (prevent server overload)
          await new Promise((resolve) => setTimeout(resolve, 200)); // 200ms delay
        } catch (error) {
          this.handleImportError(error);
          console.error('Chunked import failed:', error);
          this.csvImportSuccess = false;
          this.csvImportMessage = window.Lang.import_error;
          this.csvImportLoading = false;
          break;
        }
      }
    },

    async confirmOverwriteImport() {
      if (!this.existingProductUploadKey) return;

      this.csvImportLoading = true;
      try {
        const response = await window.axios.post(`/api/backend/${tenant.tenant_name}/product/import`, {
          upload_key: this.existingProductUploadKey,
        });

        //  Close overwrite modal
        this.existingProductDialogOpen = false;

        //  Show CSV import modal again
        this.openCsvImportModal();

        //  Set success message and summary
        this.csvImportMessage = window.Lang.import_success;
        this.csvImportSuccess = true;
        this.csvImportSummary = response.data.data?.summary || null;
        this.csvImportFile = null;
        this.existingProductUploadKey = null;
        this.existingProductCodes = [];

        await this.loadProducts();
      } catch (error) {
        this.csvImportMessage = window.Lang.import_error;
        this.csvImportSuccess = false;
        this.openCsvImportModal(); // Show error inside modal
      } finally {
        this.csvImportLoading = false;
      }
    },
    async deleteProduct(product_id) {
      const result = await window.Swal.fire({
        icon: 'warning',
        title: window.Lang.delete_question2,
        text: window.Lang.action_cannot_be_undone,
        showCancelButton: true,
        confirmButtonText: window.Lang.yes_delete,
        cancelButtonText: window.Lang.cancel,
        customClass: {
          confirmButton: window.Theme?.btnDanger || 'bg-red-600 text-white px-4 py-2 rounded-md',
          cancelButton: window.Theme?.btnGhost || '',
        },
        focusCancel: true,
      });

      if (result.isConfirmed) {
        try {
          await window.axios.post(`/api/backend/${tenant.tenant_name}/products/${product_id}`, {
            _method: 'DELETE',
          });

          this.products = this.products.filter((u) => u.product_id !== product_id);
          // Update total and, if page is now empty, go back a page
          this.totalCount = Math.max(0, this.totalCount - 1);

          if (this.showingNow === 0 && this.current_page > 1) {
            // current page became empty — step back a page and reload
            await this.loadProducts(this.current_page - 1);
          } else {
            // Otherwise, reload the same page to fill the gap from the next record
            await this.loadProducts(this.current_page);
          }
          await window.Swal.fire(window.langs('lang.label_30830320'), window.langs('lang.label_a4f81ff3'), 'success');
        } catch (error) {
          console.error(window.langs('lang.label_ed8d752c'), error);
          window.Swal.fire(
            window.Lang.error_title,
            window.Lang.delete_failed.replace(':name', window.langs('lang.products')),
            'error',
          );
        }
      }
    },
    async updateProduct() {
      this.ensureFirstPriceTier();
      this.loading = true;
      this.add_loading = true;
      this.loadingMessage = window.langs('lang.updating_all');
      try {
        // Ensure inventory is at least 1
        if (this.form.inventory == null || this.form.inventory === 0 || this.form.inventory === '') {
          this.form.inventory = 1;
        }

        const formData = new FormData();
        formData.append('_method', 'PUT');

        const SKIP_KEYS = new Set(['chirashi_thumbnail', 'dl_file', 'product_images', 'sizes', 'delete_image_ids']);

        for (const [key, value] of Object.entries(this.form)) {
          if (SKIP_KEYS.has(key)) continue;

          if (Array.isArray(value)) {
            if (this.isFuji && key === 'item_1') {
              value.forEach((v) => formData.append(`${key}[]`, v ?? ''));
            } else {
              value.filter((v) => v !== null && v !== '').forEach((v) => formData.append(`${key}[]`, v));
            }
          } else {
            formData.append(key, value ?? '');
          }
        }

        // Add sizes separately after the loop
        if (Array.isArray(this.form.sizes)) {
          this.form.sizes.forEach((sizeObj) => {
            const sizeValue = (sizeObj?.value || '').trim();
            if (sizeValue) {
              formData.append('sizes[]', sizeValue);
            }
          });
        }

        if (this.form.chirashi_thumbnail instanceof File) {
          formData.append('chirashi_thumbnail', this.form.chirashi_thumbnail);
        }
        if (this.form.dl_file instanceof File) {
          formData.append('dl_file', this.form.dl_file);
        }

        // Process images from unified list
        const newFiles = this.uiImages.filter((img) => img.type === 'new').map((img) => img.file);

        newFiles.forEach((file, i) => {
          formData.append(`product_images[${i}]`, file);
        });

        // Append order information
        this.uiImages.forEach((img, index) => {
          const order = index + 1;
          if (img.type === 'existing') {
            formData.append(`existing_image_orders[${img.image_image_id}]`, order);
          } else if (img.type === 'new') {
            const fileIndex = newFiles.indexOf(img.file);
            if (fileIndex !== -1) {
              formData.append(`new_image_orders[${fileIndex}]`, order);
            }
          }
        });

        if (this.form.delete_image_ids?.length) {
          this.form.delete_image_ids.forEach((id) => formData.append('delete_image_ids[]', id));
        }
        //  send price tiers as JSON (same as create)
        const safePrices = Array.isArray(this.form.prices) ? this.form.prices : [];
        formData.append(
          'prices_json',
          JSON.stringify(
            safePrices
              .filter((r) => r && (r.price != null || r.max_day != null))
              .map((r, idx) => ({
                price: this.normalizePrice(r.price),
                max_day: r.price_type === 'sale' ? 0 : r.max_day,
                price_type: r.price_type || 'flat',
                sort_order: idx,
              })),
          ),
        );
        formData.append('pricing_rules', JSON.stringify(this.buildPricingRulesPayload()));

        // Send price reservations
        const reservations = Array.isArray(this.form.reservations) ? this.form.reservations : [];
        formData.append(
          'reservations_json',
          JSON.stringify(
            reservations.map((r) => ({
              product_price_reservation_id: r.product_price_reservation_id,
              apply_start_date: r.apply_start_date,
              tiers: (r.tiers || []).map((t) => ({
                price: this.normalizePrice(t.price),
                max_day: t.max_day,
              })),
            })),
          ),
        );
        // if (!this.validatePriceTiers()) {
        //   window.Swal?.fire(window.langs('lang.input_error'), window.langs('lang.label_0224fe43'), 'error');
        //   // return;
        // }
        const response = await window.axios.post(
          `/api/backend/${tenant.tenant_name}/products/${this.form.product_id}`,
          formData,
          { headers: { 'Content-Type': 'multipart/form-data' } },
        );
        this.add_loading = false;
        if ([200, 201].includes(response.status)) {
          this.isEditDialogOpen = false;
          this.activeModal = null;
          this.loadingMessage = window.langs('lang.label_9686d78f');
          await this.loadProducts();
          this.resetForm();
          this.formErrors = {};
          window.Swal.fire(window.langs('lang.label_5cd7afcf'), window.langs('lang.label_c7a7d657'), 'success');
        }
      } catch (error) {
        this.loading = false;
        this.add_loading = false;
        if (error.response?.status === 422) {
          const errors = error.response.data.formattedErrors || {};
          this.formErrors = {};
          const lines = [];
          for (const key in errors) {
            const info = errors[key] || {};
            const msg = info.message || info[0] || window.langs('lang.label_2d20c4a3');
            const detail = info.detail || '';
            // Normalize wildcard array keys (e.g. product_images.0 → product_images.*)
            const normalizedKey = key.replace(/^(product_images|chirashi_thumbnail)\.(\d+)$/, '$1.*');
            this.formErrors[normalizedKey] = msg;
            lines.push(detail ? `${msg}<br><span class="text-xs text-gray-500">${detail}</span>` : msg);
          }
          window.Swal?.fire({
            icon: 'error',
            title: window.Lang?.input_error || window.langs('lang.input_error'),
            html: lines.join('<br>') || window.Lang?.validation_failed || window.langs('lang.label_2d20c4a3'),
            returnFocus: false,
          });
        } else {
          console.error(window.langs('lang.label_a14f4048'), error);
          window.Swal.fire(
            window.Lang.error_title,
            window.Lang.error.replace(':attribute', window.langs('lang.products')),
            'error',
          );
        }
      }
    },
    getExportFilterSummary() {
      const t = (key, fallback) => (window.tenant_trans && window.tenant_trans(key)) || fallback;
      const parts = [];
      if (this.ft?.product_cd?.trim())
        parts.push({ label: t('index.text_135', '商品コード'), value: this.ft.product_cd.trim() });
      if (this.ft?.product_name?.trim())
        parts.push({ label: t('index.text_136', '商品名'), value: this.ft.product_name.trim() });
      if (this.ft?.size?.trim()) parts.push({ label: t('index.text_036', 'サイズ'), value: this.ft.size.trim() });
      if (this.filters?.supplier_id) {
        const name = this.suppliers?.[this.filters.supplier_id];
        parts.push({ label: t('index.supplier', 'サプライヤー'), value: name || this.filters.supplier_id });
      }
      if (this.filters?.dept_id) {
        const name = this.depts?.[this.filters.dept_id];
        parts.push({ label: t('index.text_138', '部門'), value: name || this.filters.dept_id });
      }
      if (this.filters?.category_id || (this.currentTab?.id && !['all', 'ALL'].includes(this.currentTab.id))) {
        const label = this.selectedCategoryLabel || this.filters?.category_id || this.currentTab?.name || '';
        if (label) parts.push({ label: t('index.text_139', '商品カテゴリ'), value: label });
      }
      if (this.filters?.store_group_id) {
        const name = this.store_groups?.[this.filters.store_group_id];
        parts.push({ label: t('index.store_group', '店舗グループ'), value: name || this.filters.store_group_id });
      }
      return parts;
    },

    // Export form submit (GET + step polling + final download)
    async submitCsvExport() {
      this.csvExportLoading = true;
      this.exportPercent = 0;
      this.exportStatus = 'initializing';
      this._exportCancelSource = window.axios?.CancelToken?.source?.() || new AbortController();

      let lastPhase = null;
      let lastPhasePercent = 0;
      const clamp = (v, lo, hi) => Math.max(lo, Math.min(hi, v | 0));

      const filterParts = this.getExportFilterSummary();
      const filterLabel = (window.tenant_trans && window.tenant_trans('index.filter_condition')) || '検索条件';
      const esc = (s) =>
        String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
      const filterHtml = filterParts.length
        ? filterParts
            .map(
              (p) =>
                `<span class="inline-block rounded bg-gray-100 px-2 py-0.5 text-xs text-gray-700"><strong>${esc(p.label)}:</strong> ${esc(p.value)}</span>`,
            )
            .join(' ')
        : `<span class="text-gray-500 text-xs">${esc((window.tenant_trans && window.tenant_trans('index.all')) || '条件なし（すべて）')}</span>`;

      const swalHtml = `
        <div class="space-y-4 text-left">
          <div class="rounded-md border border-gray-200 bg-gray-50/80 px-3 py-2">
            <p class="text-xs font-medium text-gray-500 mb-1.5">${filterLabel}</p>
            <div class="flex flex-wrap gap-1.5" id="swal-export-filters">${filterHtml}</div>
          </div>
          <div>
            <p class="text-sm text-gray-700 animate-pulse" id="swal-export-message">準備中...</p>
            <div class="swal-export-progress-wrap mt-2 w-full overflow-hidden rounded-full bg-gray-200 h-2.5">
              <div id="swal-export-progress" class="swal-export-bar h-2.5 rounded-full transition-all duration-300" style="width: 0%"></div>
            </div>
            <p class="text-xs text-gray-500 text-right mt-1" id="swal-export-status">状態: initializing</p>
          </div>
        </div>
      `;

      window.Swal.fire({
        title: window.langs('lang.csv_export') || 'CSVエクスポート',
        html: swalHtml,
        allowOutsideClick: false,
        allowEscapeKey: false,
        showConfirmButton: false,
        showCancelButton: true,
        cancelButtonText: window.Lang.cancel || 'キャンセル',
        didOpen: () => {
          // Hide ok button so only cancel shows during progress
        },
      }).then((result) => {
        if (result.dismiss === window.Swal.DismissReason.cancel) {
          this.cancelExport();
        }
      });

      const applyProgress = (data, fallbackTotal = 0) => {
        const phase = data.phase || (data.done ? 'finalizing' : 'running');
        const pStep = Number.isFinite(+data.phase_step) ? +data.phase_step : null;
        const pTotal = Number.isFinite(+data.phase_total) ? +data.phase_total : null;
        let pcent = Number.isFinite(+data.phase_percent) ? +data.phase_percent : null;
        let message = '';

        if (data.message) {
          message = data.message;
        } else if (phase === 'store') {
          if (pStep != null && pTotal != null && pTotal > 0) {
            message = `店舗 ${pStep.toLocaleString()} / ${pTotal.toLocaleString()} 行を書き出し中…`;
          } else {
            message = window.langs('lang.label_dc768aea');
          }
        } else if (phase === 'extras') {
          message = pcent != null ? `補助シート作成中… ${clamp(pcent, 0, 100)}%` : window.langs('lang.label_3f7274d0');
        } else if (phase === 'sanitize') {
          message = window.langs('lang.label_1678a8ee');
        } else if (fallbackTotal > 0 && Number.isFinite(+data.processed_rows)) {
          const pct = clamp(Math.round((+data.processed_rows / fallbackTotal) * 100), 0, 100);
          message = `エクスポート中… ${pct}%`;
          pcent = pct;
        } else {
          message = window.langs('lang.label_2183ab21');
        }

        // keep main bar < 100 until we actually download
        let uiPercent;
        if (pcent != null) {
          const bias = phase === 'store' || phase === 'extras' || phase === 'sanitize' || phase === 'finalizing';
          uiPercent = bias ? 95 + Math.floor(clamp(pcent, 0, 100) / 20) : pcent;
        } else {
          uiPercent =
            fallbackTotal > 0 && Number.isFinite(+data.processed_rows)
              ? Math.round((+data.processed_rows / fallbackTotal) * 100)
              : this.exportPercent;
        }
        uiPercent = clamp(uiPercent, 0, 99);
        this.exportPercent = Math.max(this.exportPercent, uiPercent);

        if (phase !== lastPhase || (pcent != null && pcent > lastPhasePercent)) {
          this.exportStatus = phase;
          lastPhase = phase;
          if (pcent != null) lastPhasePercent = pcent;
        }

        // Update Swal DOM
        const msgEl = document.getElementById('swal-export-message');
        const progEl = document.getElementById('swal-export-progress');
        const statusEl = document.getElementById('swal-export-status');

        if (msgEl) msgEl.textContent = message;
        if (progEl) progEl.style.width = this.exportPercent + '%';
        if (statusEl) {
          const phaseText =
            {
              sanitize: '命名範囲整理',
              extras: '補助シート',
              store: '店舗シート',
              save: '保存',
              downloading: 'ダウンロード中',
            }[this.exportStatus] || this.exportStatus;
          statusEl.textContent = `状態: ${phaseText}`;
        }
      };

      try {
        const baseUrl = `/api/backend/${tenant.tenant_name}/product/export-excel`;

        // Use current search filters instead of the modal form state
        const requestParams = { ...this.buildSearchParams(), step: 1 };
        // Clean out page parameter
        delete requestParams.page;

        // STEP 1
        const step1 = await window.axios.get(baseUrl, {
          params: requestParams,
          cancelToken: this._exportCancelSource.token,
          timeout: 180000,
        });

        if (this._isBlobResponse(step1)) {
          this.exportStatus = 'downloading';
          this.exportPercent = 100;
          applyProgress({ message: 'ダウンロードを開始しています...' });
          await this._downloadFromResponse(step1);
          window.Swal.fire({
            icon: 'success',
            title: '成功',
            text: window.langs('lang.label_8d4877ac'),
            confirmButtonText: 'はい',
            timer: 3000,
          });
          return;
        }

        const first = step1?.data?.data || step1?.data || {};

        if (first.done) {
          const noData = (first.total_rows ?? 0) === 0;
          window.Swal.fire({
            icon: noData ? 'info' : 'success',
            title: noData
              ? window.langs('lang.label_4fa5ebfc') || 'お知らせ'
              : window.tenant_trans('label_48d027e8') || '成功',
            text: first.message || window.langs('lang.label_8d4877ac'),
            confirmButtonText: 'はい',
            timer: noData ? undefined : 3000,
          });
          return;
        }

        const uploadKey = first.upload_key;
        if (!uploadKey) throw new Error(window.langs('lang.label_64b8b264'));

        let total = first.total_rows ?? 0;
        applyProgress(first, total);

        // STEPS 2+
        this.exportStatus = 'running';
        let step = first.next_step || 2;
        let wantDownload = false;

        for (let guard = 0; guard < 600; guard++) {
          const params = { upload_key: uploadKey, step };
          if (wantDownload) params.download = 1;

          const res = await window.axios.get(baseUrl, {
            params,
            responseType: wantDownload ? 'blob' : undefined,
            cancelToken: this._exportCancelSource.token,
            timeout: 180000,
          });

          if (this._isBlobResponse(res)) {
            this.exportStatus = 'downloading';
            this.exportPercent = 100;
            applyProgress({ message: 'ダウンロードを開始しています...' });
            await this._downloadFromResponse(res);
            window.Swal.fire({
              icon: 'success',
              title: '成功',
              text: window.langs('lang.label_8d4877ac'),
              confirmButtonText: 'はい',
              timer: 3000,
            });
            break;
          }

          const data = (res && res.data && (res.data.data || res.data)) || {};
          total = data.total_rows ?? total ?? 0;
          applyProgress(data, total);

          const chunksDone = total > 0 && Number.isFinite(+data.processed_rows) && +data.processed_rows >= total;
          const inFinalPhases = !!data.phase;

          if (!wantDownload && (chunksDone || inFinalPhases)) {
            wantDownload = true;
          }

          if (data.file || data.filename || data.done === true) {
            window.Swal.fire({
              icon: 'success',
              title: window.tenant_trans('label_48d027e8') || '成功',
              text: window.tenant_trans('label_8d4877ac') || 'エクスポートが完了しました。',
              confirmButtonText: 'はい',
              timer: 3000,
            });
            break;
          }

          step = data.next_step ?? step + 1;
          await sleep(250);
        }
      } catch (err) {
        if (
          (window.axios?.isCancel && window.axios.isCancel(err)) ||
          err?.name === 'CanceledError' ||
          err?.name === 'AbortError'
        ) {
          window.Swal.fire({
            icon: 'info',
            title: window.tenant_trans('label_2e77027c') || 'キャンセル',
            text: window.tenant_trans('label_2e77027c') || 'エクスポートがキャンセルされました。',
            confirmButtonText: 'はい',
          });
        } else if (err.code === 'ECONNABORTED' || err.message?.includes('timeout')) {
          window.Swal.fire({
            icon: 'error',
            title: window.langs('lang.error_title'),
            html: window.langs('export.text_060'),
            confirmButtonText: 'はい',
          });
        } else {
          console.error(window.tenant_trans('label_01bf5d68') || 'エクスポートエラー:', err);
          window.Swal.fire({
            icon: 'error',
            title: window.tenant_trans('label_17768e07') || 'エラー',
            html: window.tenant_trans('label_57c3d454') || 'エクスポートに失敗しました。',
            confirmButtonText: 'はい',
          });
        }
      } finally {
        this.csvExportLoading = false;
        this._exportCancelSource = null;
      }
    },

    cancelExport() {
      if (this._exportCancelSource) {
        this._exportCancelSource.cancel('user_cancel');
      }
    },

    // Product CSV Export - Form submission
    async submitProductCsvExport() {
      this.productCsvExportLoading = true;
      this.productExportPercent = 0;
      this.productExportPhaseIndex = 0;
      this.productExportTimeRemaining = 0;
      this._productExportCancelSource = window.axios?.CancelToken?.source?.() || new AbortController();
      const onProductExportSuccess = async () => {
        this.productCsvExportSuccess = true;
        this.productCsvExportMessage = '商品書き出し完了しました';
        this.isProductCsvExportOpen = false;
        if (window.Swal?.fire) {
          await window.Swal.fire({
            icon: 'success',
            title: window.langs('lang.success_title'),
            text: '商品書き出し完了しました',
          });
        }
      };

      let lastPhase = null;
      let lastPhasePercent = 0;
      const clamp = (v, lo, hi) => Math.max(lo, Math.min(hi, v | 0));

      const applyProgress = (data, fallbackTotal = 0) => {
        const phase = data.phase || (data.done ? 'finalizing' : 'running');
        const pStep = Number.isFinite(+data.phase_step) ? +data.phase_step : null;
        const pTotal = Number.isFinite(+data.phase_total) ? +data.phase_total : null;
        let pcent = Number.isFinite(+data.phase_percent) ? +data.phase_percent : null;
        let message = '';

        if (data.message) {
          message = data.message;
        } else if (phase === 'store') {
          if (pStep != null && pTotal != null && pTotal > 0) {
            message = `店舗 ${pStep.toLocaleString()} / ${pTotal.toLocaleString()} 行を書き出し中…`;
          } else {
            message = window.langs('lang.label_dc768aea') || '店舗シートを作成中...';
          }
        } else if (phase === 'extras') {
          message =
            pcent != null
              ? `補助シート作成中… ${clamp(pcent, 0, 100)}%`
              : window.langs('lang.label_3f7274d0') || '補助シートを作成中...';
        } else if (phase === 'sanitize') {
          message = window.langs('lang.label_1678a8ee') || '命名範囲を整理中...';
        } else if (fallbackTotal > 0 && Number.isFinite(+data.processed_rows)) {
          const pct = clamp(Math.round((+data.processed_rows / fallbackTotal) * 100), 0, 100);
          message = `エクスポート中… ${pct}%`;
          pcent = pct;
        } else {
          message = window.langs('lang.label_2183ab21') || 'エクスポート中...';
        }

        let uiPercent;
        if (pcent != null) {
          const bias = phase === 'store' || phase === 'extras' || phase === 'sanitize' || phase === 'finalizing';
          uiPercent = bias ? 95 + Math.floor(clamp(pcent, 0, 100) / 20) : pcent;
        } else {
          uiPercent =
            fallbackTotal > 0 && Number.isFinite(+data.processed_rows)
              ? Math.round((+data.processed_rows / fallbackTotal) * 100)
              : this.productExportPercent;
        }
        uiPercent = clamp(uiPercent, 0, 99);
        this.productExportPercent = Math.max(this.productExportPercent, uiPercent);

        if (phase !== lastPhase || (pcent != null && pcent > lastPhasePercent)) {
          this.productExportPhaseIndex =
            { sanitize: 0, store: 1, extras: 2, finalizing: 3, downloading: 3 }[phase] ?? 0;
          lastPhase = phase;
          if (pcent != null) lastPhasePercent = pcent;
        }

        this.productCsvExportMessage = message;
      };

      try {
        const baseUrl = `/api/backend/${tenant.tenant_name}/product/export-excel`;

        // Build request params from export filters
        const requestParams = {
          product_cd: this.productExportParams.product_cd || '',
          product_name: this.productExportParams.product_name || '',
          size: this.productExportParams.size || '',
          supplier_id: this.productExportParams.supplier_id || '',
          dept_id: this.productExportParams.dept_id || '',
          category_id: this.productExportParams.category_id || '',
          store_group_id: this.productExportParams.store_group_id || '',
          step: 1,
        };

        // STEP 1
        const step1 = await window.axios.get(baseUrl, {
          params: requestParams,
          cancelToken: this._productExportCancelSource.token,
          timeout: 180000,
        });

        if (this._isBlobResponse(step1)) {
          this.productExportPhaseIndex = 3;
          this.productExportPercent = 100;
          applyProgress({ message: 'ダウンロードを開始しています...' });
          await this._downloadFromResponse(step1);
          await onProductExportSuccess();
          return;
        }

        const first = step1?.data?.data || step1?.data || {};

        if (first.done) {
          const noData = (first.total_rows ?? 0) === 0;
          if (noData) {
            this.productCsvExportSuccess = false;
            this.productCsvExportMessage =
              first.message || window.tenant_trans('export.error_no_data') || 'エクスポートするデータがありません。';
          } else {
            await onProductExportSuccess();
          }
          return;
        }

        const uploadKey = first.upload_key;
        if (!uploadKey) throw new Error(window.langs('lang.label_64b8b264'));

        let total = first.total_rows ?? 0;
        applyProgress(first, total);

        // STEPS 2+
        let step = first.next_step || 2;
        let wantDownload = false;

        for (let guard = 0; guard < 600; guard++) {
          const params = { upload_key: uploadKey, step };
          if (wantDownload) params.download = 1;

          const res = await window.axios.get(baseUrl, {
            params,
            responseType: wantDownload ? 'blob' : undefined,
            cancelToken: this._productExportCancelSource.token,
            timeout: 180000,
          });

          if (this._isBlobResponse(res)) {
            this.productExportPhaseIndex = 3;
            this.productExportPercent = 100;
            applyProgress({ message: 'ダウンロードを開始しています...' });
            await this._downloadFromResponse(res);
            await onProductExportSuccess();
            break;
          }

          const data = res?.data?.data || res?.data || {};
          total = data.total_rows ?? total ?? 0;
          applyProgress(data, total);

          const chunksDone = total > 0 && Number.isFinite(+data.processed_rows) && +data.processed_rows >= total;
          const inFinalPhases = !!data.phase;

          if (!wantDownload && (chunksDone || inFinalPhases)) {
            wantDownload = true;
          }

          if (data.file || data.filename || data.done === true) {
            this.productExportPhaseIndex = 3;
            this.productExportPercent = 100;
            await onProductExportSuccess();
            break;
          }

          step = data.next_step ?? step + 1;
          await sleep(250);
        }
      } catch (err) {
        if (
          (window.axios?.isCancel && window.axios.isCancel(err)) ||
          err?.name === 'CanceledError' ||
          err?.name === 'AbortError'
        ) {
          this.productCsvExportSuccess = false;
          this.productCsvExportMessage =
            window.tenant_trans('export.cancel_export') || 'エクスポートがキャンセルされました。';
        } else if (err.code === 'ECONNABORTED' || err.message?.includes('timeout')) {
          this.productCsvExportSuccess = false;
          this.productCsvExportMessage = window.langs('export.text_060') || 'タイムアウトエラーが発生しました。';
        } else {
          console.error('Product export error:', err);
          this.productCsvExportSuccess = false;
          this.productCsvExportMessage = window.tenant_trans('label_57c3d454') || 'エクスポートに失敗しました。';
        }
      } finally {
        this.productCsvExportLoading = false;
        this._productExportCancelSource = null;
      }
    },

    cancelProductExport() {
      if (this._productExportCancelSource) {
        this._productExportCancelSource.cancel('user_cancel');
      }
    },

    formatTimeRemaining(seconds) {
      if (seconds <= 0) return '---';
      const hrs = Math.floor(seconds / 3600);
      const mins = Math.floor((seconds % 3600) / 60);
      const secs = seconds % 60;
      if (hrs > 0) return `${hrs}時間 ${mins}分`;
      if (mins > 0) return `${mins}分 ${secs}秒`;
      return `${secs}秒`;
    },

    async _downloadFromResponse(res) {
      const ctype = String(res.headers?.['content-type'] || '').toLowerCase();
      // If it’s JSON, read it and show the message instead of saving a bogus .xlsx
      if (ctype.includes('json')) {
        try {
          const text = await (res.data?.text?.() ?? Promise.resolve(''));
          const payload = text ? JSON.parse(text) : {};
          const msg = payload?.message || window.langs('lang.label_17768e07');
          this.csvExportMessage = msg;
          throw new Error('Server responded with JSON instead of a file: ' + msg);
        } catch {
          this.csvExportMessage = window.langs('lang.label_17768e07');
          throw new Error('JSON blob received; aborting download.');
        }
      }

      let filename = 'export.xlsx';
      const dispo = res.headers?.['content-disposition'];
      if (dispo) {
        const m = dispo.match(/filename\*?=(?:UTF-8'')?"?([^";]+)"?/i);
        if (m && m[1]) filename = decodeURIComponent(m[1]);
      }
      const type = res.headers?.['content-type'] || 'application/octet-stream';
      const blob = res.data instanceof Blob ? res.data : new Blob([res.data], { type });

      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = filename;
      document.body.appendChild(a);
      a.click();
      a.remove();
      URL.revokeObjectURL(url);
    },

    _isBlobResponse(res) {
      const ctype = String(res?.headers?.['content-type'] || '').toLowerCase();
      const dispo = String(res?.headers?.['content-disposition'] || '').toLowerCase();

      // If server says it's an attachment, it's a file.
      if (dispo.includes('attachment')) return true;

      // Never treat JSON as a file.
      if (
        ctype.includes('application/json') ||
        ctype.includes('text/json') ||
        ctype.includes('application/problem+json')
      ) {
        return false;
      }

      // Typical Excel / binary types
      if (
        ctype.includes('spreadsheet') ||
        ctype.includes('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet') ||
        ctype.includes('octet-stream')
      )
        return true;

      // As a last resort, require BOTH: a Blob AND a non-empty, non-json type
      return res?.data instanceof Blob && ctype && !ctype.includes('json');
    },

    changePage(page) {
      if (page > 0 && page <= this.last_page_paginate) {
        this.tableLoading = true;
        this._clearAllThumbTimers();
        this.loadProducts(page);
      }
    },
    handleCsvFileChange(event) {
      const file = event.target.files[0];
      // Clear any previous error UI
      this.csvImportMessage = '';
      this.csvImportSuccess = false;
      this.csvImportErrors = {};
      this.csvImportSummary = null;

      this.csvImportFile = null;
      if (!file) return;

      const sizeMB = file.size / (1024 * 1024);
      if (sizeMB >= 300) {
        const msg = window.langs('lang.label_d799d3a7');
        window.Swal.fire({
          icon: 'error',
          title: window.langs('lang.label_4ee4b54e'),
          html: msg, // ← use html instead of text to allow <br>
          confirmButtonText: 'はい',
        });
        event.target.value = ''; // reset input
        return;
      }
      this.csvImportFile = file;
    },
    resetCsvModal() {
      this.resetCsvImportState();
    },

    resetCsvImportFields() {
      // flags / messages
      this.csvImportLoading = false;
      this.csvImportSuccess = false;
      this.csvImportMessage = '';
      this.csvImportErrors = {};
      this.csvImportSummary = null;

      // progress
      this.uploadProgress = 0;
      this.importProgress = 0;
      this.totalRows = 0;
      this.processedRows = 0;

      // flow control
      this.uploadKey = null;
      this.importStep = 1;

      // file
      this.csvImportFile = null;

      //  Force-remount & clear the native input
      this.csvInputKey++; // remount <input>
      this._nextTick(() => {
        if (this.$refs.csvInput) this.$refs.csvInput.value = '';
      });

      // overwrite flow
      this.existingProductUploadKey = null;
      this.existingProductCodes = [];
    },

    // ⬇ Keep this as a “reset + close”
    resetCsvImportState() {
      this.resetCsvImportFields();
      this.isCsvImportOpen = false;
    },

    openCsvImportModal() {
      // always start fresh when opening
      this.resetCsvImportFields();
      this.isCsvImportOpen = true;
    },

    get totalProgress() {
      const uploadWeight = 0.3;
      const importWeight = 0.7;
      const uploadPct = this.uploadProgress || 0;
      const importPct = this.importProgress || 0;
      return Math.min(100, uploadPct * uploadWeight + importPct * importWeight);
    },
    _clearAllThumbTimers() {
      for (const t of this._thumbTimers.values()) clearInterval(t);
      this._thumbTimers.clear();
    },
    _attachVisibilityHandlerIfNeeded() {
      if (this._initVisHandlerAttached) return Promise.resolve();
      this._visHandler = () => {
        if (document.hidden) {
          this._clearAllThumbTimers();
        } else {
          this._setupThumbRotation();
        }
      };
      document.addEventListener('visibilitychange', this._visHandler);
      this._initVisHandlerAttached = true;
      return Promise.resolve();
    },
    _setupThumbRotation() {
      // stop previous timers
      this._clearAllThumbTimers();

      for (const p of this.products) {
        const arr = Array.isArray(p._thumbs) ? p._thumbs.filter(Boolean) : [];
        if (arr.length <= 1) continue;

        // start from what’s currently shown if possible
        let idx = Math.max(
          0,
          arr.findIndex((u) => u === p._thumb_current || u === p.chirashi_thumbnail),
        );
        if (idx === -1) idx = 0;

        const tick = () => {
          idx = (idx + 1) % arr.length;
          // update both a dedicated field and chirashi_thumbnail (most tables bind one of these)
          p._thumb_current = arr[idx];
          p.chirashi_thumbnail = arr[idx];
          // uncomment if your table needs a nudge:
          // this.products = [...this.products];
        };

        // ensure an initial value
        p._thumb_current = arr[idx];
        p.chirashi_thumbnail = arr[idx];

        const timer = setInterval(tick, this.thumbIntervalMs);
        this._thumbTimers.set(p.product_id ?? Math.random(), timer);
      }
    },
    hasFormError(field) {
      const fe = this.formErrors || {};
      return Object.keys(fe).some((k) => k === field || k.startsWith(field + '.'));
    },
    firstFormError(field) {
      const fe = this.formErrors || {};
      const key = Object.keys(fe).find((k) => k === field || k.startsWith(field + '.'));
      return key ? fe[key] : '';
    },
  };
}
