// ...imports stay the same...
import '../bootstrap.js';

const sleep = (ms) => new Promise((r) => setTimeout(r, ms));
const toNullOrInt = (v) => {
  if (v === '' || v == null) return null;
  if (typeof v === 'string' && v.toLowerCase() === 'null') return null;
  const n = Number(v);
  return Number.isNaN(n) ? null : parseInt(n, 10);
};

export default function master_tenants_index() {
  const _tabLoads = new Map();
  const once = (name, loader) => {
    if (_tabLoads.has(name)) return _tabLoads.get(name);
    const p = loader().then((m) => m);
    _tabLoads.set(name, p);
    return p;
  };

  return {
    currentTab: 'tenant',
    loading: false,
    tabLabels: {},

    // Guard to avoid hashchange feedback loops
    _updatingHash: false,
    tenant: false,
    defines: false,
    taxes: false,
    savingNotificationRules: false,
    isWorkflowFormLoading: false,
    workflowDialogKey: 0,
    client_file: false,
    loading: false,
    tenant: {},
    order: {},
    product: {},
    store: {},
    statuses: {},
    statusRegular: [],
    statusProduct: [],
    workflowStatuses: {},
    notificationPatterns: [],
    availableWorkflows: [],
    filteredWorkflows: [],
    third_party_order: {},
    availableOrder: {}, // ← add this
    availableOrderVisibility: {},
    availableOrderCustomized: {}, // ← add this
    availableOrderCustomizedVisibility: {},
    availableCart: {},
    availableCartVisibility: {},
    availableProduct: {},
    availableProductVisibility: {},
    availableStore: {},
    availableStoreVisibility: {},
    availableThirdPartyOrder: {},
    availableThirdPartyOrderVisibility: {},
    availableTaxes: [],
    availableCities: [],
    availablePrefectures: [],
    availablePatterns: [],
    availableStatuses: [],
    previewUrl: '',
    newPrefName: '', // 追加用モデル
    newCityName: '',
    newCityPrefId: null,
    formErrors: {},
    isAddTaxOpen: false,
    isEditTaxOpen: false,
    selectedColor: null,
    orderTableList: [],
    orderProductTableList: [],
    productTableList: [],
    orderExportList: [],
    storeTableList: [],
    orderWidgetList: [],
    // Glossary (Terminology Master)
    glossary: {
      isOpen: false,
      loading: false,
      saving: false,
      search: '',
      rawGroups: {},
      files: [],
      selectedFile: null,
      items: [], // flattened items
      hasChanges: false,
    },
    // Placeholders to prevent ReferenceError before glossary.js loads
    getFilteredGlossaryItems() {
      return [];
    },
    openGlossary() {},
    closeGlossary() {},
    fetchGlossary() {},
    saveGlossary() {},
    markGlossaryChanged() {},
    // ▼ HolidaySettings root-level placeholder (safe until tabs/holiday_settings.js loads)
    holidaySettings: {
      ui: {
        loading: false,
        saving: false,
        dirty: false,
        q: '',
        type: '',
        sort: 'date_asc',
        modalOpen: false,
        importOpen: false,
      },
      meta: { country: 'JP', year: 2026, timezone: 'Asia/Tokyo', date_format: 'YYYY-MM-DD', notes: [] },
      holidays: {},
      issues: { invalidDates: 0, duplicateDates: 0 },
      weekdays: [
        window.langs('lang.label_3edddd85'),
        window.langs('lang.label_e42b99d5'),
        window.langs('lang.label_df3bbd52'),
        window.langs('lang.label_eab619fb'),
        window.langs('lang.label_e0a5e08a'),
        window.langs('lang.label_9c418985'),
        window.langs('lang.label_06da773f'),
      ],
      cal: { y: new Date().getFullYear(), m: new Date().getMonth() + 1 },

      // safe no-ops
      markDirty() {},
      count() {
        return 0;
      },
      calLabel() {
        return '';
      },
      calendarCells() {
        return [];
      },
      calCellClass() {
        return '';
      },
      calPrev() {},
      calNext() {},
      calToday() {},
      onCalClick() {},
      filteredRows() {
        return [];
      },
      typePillClass() {
        return '';
      },
      clearQuery() {},
      openAdd() {},
      openEdit() {},
      closeModal() {},
      submitModal() {},
      remove() {},
      previewJson() {
        return '';
      },
      openImport() {},
      closeImport() {},
      applyImport() {},
      exportJson() {},
      resetToNationalJP2026() {},
      load() {},
      save() {},
    },
    rentalSettings: {
      settings: {
        enable_rental_system: true,
        rental_lead_time_default: 3,
        rental_lead_time_buffer: 2,
        rental_delivery_days: [1, 2, 3, 4, 5],
        rental_hq_order_weekdays: [],
        lead_time_rules: [],
        default_lead_time_rule: null,
      },
      loading: false,
      translations: {},
      saveRentalSettings() {},
      addRule() {},
      removeRule() {},
      addRange() {},
      removeRange() {},
      setDefaultRule() {},
    },

    productMainCategories: {
      // UI state
      loading: false,
      activeModal: null, // 'add' | 'edit'
      isAddDialogOpen: false,
      isEditDialogOpen: false,
      isBlockingClose: false,
      __apiSuccess: false,

      // progress / loading
      loadingMessage: window.langs('lang.label_5f25c02f'),
      showProgress: false,
      loadingProgress: 0,

      // List / Filters / Pagination
      searchKeyword: '',
      items: [],
      selectedItem: null,
      availableWorkflows: [],

      current_page: 1,
      last_page: 1,
      per_page: 0,
      totalCount: 0,

      // フォーム
      form: {
        id: null,
        name: '',
        code: '',
        description: '',
        sort_order: 0,
        is_active: true,
        workflow_id: null,
        type_data: null,
      },

      formErrors: {},

      // ここにメソッドのダミーを入れておくと、タブ JS ロード前にクリックしてもエラーにならない
      loadList() {},
      changePage() {},
      clear() {},
      openAddModal() {},
      openEditModal() {},
      closeAddModal() {},
      closeEditModal() {},
      createItem() {},
      updateItem() {},
      deleteItem() {},
    },
    formMainCategories: {
      // UI state
      loading: false,
      activeModal: null, // 'add' | 'edit'
      isAddDialogOpen: false,
      isEditDialogOpen: false,
      isBlockingClose: false,
      __apiSuccess: false,

      // progress / loading
      loadingMessage: window.langs('lang.label_5f25c02f'),
      showProgress: false,
      loadingProgress: 0,

      // List / Filters / Pagination
      searchKeyword: '',
      items: [],
      selectedItem: null,
      availableWorkflows: [],

      current_page: 1,
      last_page: 1,
      per_page: 0,
      totalCount: 0,

      // フォーム
      form: {
        id: null,
        name: '',
        code: '',
        description: '',
        sort_order: 0,
        is_active: true,
        workflow_id: null,
        type_data: null,
      },

      formErrors: {},

      // ▼ タブ JS 読み込み前のダミー（no-op）
      loadList() {},
      changePage() {},
      clear() {},
      openAddModal() {},
      openEditModal() {},
      closeAddModal() {},
      closeEditModal() {},
      createItem() {},
      updateItem() {},
      deleteItem() {},
    },

    zoom: {
      mermaid: { scale: 2, x: 0, y: 0, dragging: false, startX: 0, startY: 0 },
      gqMermaid: { scale: 2, x: 0, y: 0, dragging: false, startX: 0, startY: 0 },
    },
    form: {
      selected_template_index: null, // right-side select (single template)
      selected_category_ids: [], // checked category ids
      id: null,
      tax_name: '',
      tax_percentage: '',
      front_site: false,
      back_site: false,
      maintenance: 'off',
      maintenance_term: '',
      allow_ip: '',
      front_main_message: '',
      back_main_message: '',
      template_name: [],
      category_id: [],
      status_id: null, // Use status_id for order status
      request_start_status_id: null,
      request_list_status_id: [],
      store_table_list: [],
      order_table_list: [],
      order_product_table_list: [],
      order_widget_list: [],
      home_widget_list: [],
      home_chart_list: [],
      invoice_template: null,
      notification_rules: {
        store_scope: 'assigned',
        supplier_scope: 'assigned',
        kinds: {
          order_placed: { enabled: false, message: '' },
          hq_approved: { enabled: false, message: '' },
          hq_rejected: { enabled: false, message: '' },
          supplier_approved: { enabled: false, message: '' },
          supplier_rejected: { enabled: false, message: '' },
          force_rejected: { enabled: false, message: '' },
          shipped: { enabled: false, message: '' },
        },
      },
      // ★★ new workflow config ★★
      workflow: {
        initial_status_id: null,
        steps: [],
      },

      calculated_third_table_list: 3,
    },
    isWorkflowDialogOpen: false,
    isWorkflowModalOpen: false,
    isWorkflowEditing: false,

    workflowForm: {
      id: null,
      name: '',
      description: '',
      initial_status_id: '',
      steps: [],
    },

    workflowFormErrors: {},
    isWorkflowLoading: false,

    notifRows: [], //  used by x-for / x-if
    pagination: {
      //  used by pagination template
      current_page: 1,
      per_page: 20,
      total: 0,
      from: 0,
      to: 0,
      next_page_url: null,
      prev_page_url: null,
    },
    changePage: () => {},
    maintenanceOptions: {
      on: 'ON',
      scheduled: window.langs('lang.label_0f02daf1'),
      off: 'OFF',
      form: { front_site: false, back_site: false },
    },
    categories: [],
    metrics: [],
    originalMetrics: [],
    query: '',
    sortKey: '',
    isLoading: false,
    categoryQuery: '', // x-model on the search box
    categoriesList: [], // list shown on the left ([{id,name,path,depth}])
    templates: [],
    availableCart: {
      // example data
      subtotal: '',
      total_amount: '',
      tax: '',
      total_payment: '',
    },
    categoryFormulas: {},
    formulaLabels: {
      subtotal: window.langs('lang.label_8799153c'),
      total_amount: window.langs('lang.label_cc1fd642'),
      tax: window.langs('lang.label_551c9b4e'),
      total_payment: window.langs('lang.label_4bc07c78'),
    },
    selectedCategoryId: '',
    jsonCarts: '',
    jsonCategoryFormulas: '',
    showJson: false,
    mermaidText: '',
    mermaidRendering: false,
    // ▼ Basic Auth
    basic_auth_enabled: false,
    basic_auth_username: '',
    basic_auth_password: '', // 送信用（取得はしない）
    ui: {
      basic_auth_show: false,
      basic_auth_strength: 0,
      basic_auth_strengthLabel: '',
      basic_auth_strengthClass: 'bg-red-400',
      basic_auth_strengthTextClass: 'text-red-600',
      basic_auth_lastSavedAt: '',
      basic_auth_dirty: false,
      mode: 'list',
      editor_dirty: false,
    },
    basicAuthSaving: false,
    _basicAuthSnapshot: null, // 元の値保持
    defaultTaxId: window.defaultTaxId,
    zoomSaving: false,
    // overlay state
    activeModal: null,
    loadingMessage: '',
    showProgress: false,
    loadingProgress: 0,
    loadingTimer: null,
    loadingStartTime: 0,
    tabLabels: {},
    isPatternSaving: false,
    isPatternModalOpen: false,
    _patternDragIndex: null,
    patternErrors: {},
    patternList: [],
    patternForm: {
      pattern_id: '',
      name: '',
      sheet: window.langs('lang.label_0e1ee883'),
      sample_file: '',
      sample_file_name: '',
      start_row: 2,
      max_colnumber: 80,
      header_rows: '2,3',
      cols: [],
    },
    classOptions: {},
    //3. 経理インポートパターン定義（product.js と同じ構造・別 API）
    expensePatternList: [],
    expensePatternForm: {
      pattern_id: '',
      name: '',
      sheet: window.langs('lang.label_3b9c75c9'),
      sample_file: '',
      sample_file_name: '',
      start_row: 2,
      max_colnumber: 80,
      header_rows: '2,3',
      cols: [],
    },
    expensePatternErrors: {},
    isExpensePatternSaving: false,
    isExpensePatternModalOpen: false,
    _expensePatternDragIndex: null,
    expenseClassOptions: {},
    expenseAvailablePatterns: [],

    queueLogs: {
      ui: { loading: false, usersLoading: false },
      rows: [],
      filters: { keyword: '', from_date: '', to_date: '', user_ids: [] },
      pagination: {
        current_page: 1,
        last_page: 1,
        per_page: 20,
        total: 0,
        from: 0,
        to: 0,
        sort_by: 'created_at',
        sort_order: 'desc',
      },

      // --- optional safe helpers (no-ops until real tab replaces them) ---
      fmt(dt) {
        if (!dt) return '-';
        const d = new Date(dt);
        const z = (n) => String(n).padStart(2, '0');
        return `${d.getFullYear()}-${z(d.getMonth() + 1)}-${z(d.getDate())} ${z(d.getHours())}:${z(d.getMinutes())}:${z(d.getSeconds())}`;
      },
      sortIcon(field) {
        if (this.pagination.sort_by !== field) return 'fas fa-sort text-gray-400';
        return this.pagination.sort_order === 'asc' ? 'fas fa-sort-up' : 'fas fa-sort-down';
      },
      canPrev() {
        return (this.pagination.current_page || 1) > 1;
      },
      canNext() {
        return (this.pagination.current_page || 1) < (this.pagination.last_page || 1);
      },
      refresh() {}, // no-op placeholder
      refreshHard() {}, // no-op placeholder
      resetFilters() {
        this.filters = { keyword: '', from_date: '', to_date: '', user_ids: [] };
      },
      sort(field) {
        if (this.pagination.sort_by === field) {
          this.pagination.sort_order = this.pagination.sort_order === 'asc' ? 'desc' : 'asc';
        } else {
          this.pagination.sort_by = field;
          this.pagination.sort_order = 'asc';
        }
      },
      prev() {
        if (this.canPrev()) this.pagination.current_page--;
      },
      next() {
        if (this.canNext()) this.pagination.current_page++;
      },
      goToFirst() {
        this.pagination.current_page = 1;
      },
      goToLast() {
        this.pagination.current_page = this.pagination.last_page || 1;
      },
      exportCsv() {}, // no-op placeholder
    },

    // ▼ LoginHistory root-level placeholder (safe until tabs/login_history.js loads)
    loginHistory: {
      ui: { loading: false },
      rows: [],
      filters: { user_keyword: '', keyword: '', from_date: '', to_date: '' },
      pagination: {
        current_page: 1,
        last_page: 1,
        per_page: 20,
        total: 0,
        from: 0,
        to: 0,
        sort_by: 'logged_in_at',
        sort_order: 'desc',
      },

      // helpers (safe defaults; real ones will replace these in tabs/*.js)
      fmt(dt) {
        if (!dt) return '-';
        const d = new Date(dt);
        const z = (n) => String(n).padStart(2, '0');
        return `${d.getFullYear()}-${z(d.getMonth() + 1)}-${z(d.getDate())} ${z(d.getHours())}:${z(d.getMinutes())}:${z(d.getSeconds())}`;
      },
      sortIcon(field) {
        if (this.pagination.sort_by !== field) return 'fas fa-sort text-gray-400';
        return this.pagination.sort_order === 'asc' ? 'fas fa-sort-up' : 'fas fa-sort-down';
      },

      // navigation guards
      canPrev() {
        return (this.pagination.current_page || 1) > 1;
      },
      canNext() {
        return (this.pagination.current_page || 1) < (this.pagination.last_page || 1);
      },

      // safe no-ops (UI won’t break before real impl arrives)
      refresh() {},
      refreshHard() {},
      resetFilters() {
        this.filters = { user_keyword: '', keyword: '', from_date: '', to_date: '' };
      },
      sort(field) {
        if (this.pagination.sort_by === field) {
          this.pagination.sort_order = this.pagination.sort_order === 'asc' ? 'desc' : 'asc';
        } else {
          this.pagination.sort_by = field;
          this.pagination.sort_order = 'asc';
        }
      },
      prev() {
        if (this.canPrev()) this.pagination.current_page--;
      },
      next() {
        if (this.canNext()) this.pagination.current_page++;
      },
      goToFirst() {
        this.pagination.current_page = 1;
      },
      goToLast() {
        this.pagination.current_page = this.pagination.last_page || 1;
      },
      copy() {},
      toggleAgent() {},
      exportCsv() {},
    },

    // ▼ BatchLogs root-level placeholder (safe until tabs/batch_logs.js loads)
    batchLogs: {
      ui: { loading: false, usersLoading: false, userOpen: false },
      rows: [],
      userOptions: [],
      userSearch: '',
      filters: { log_type: 'all', keyword: '', from_date: '', to_date: '', user_ids: [] },
      pagination: {
        current_page: 1,
        last_page: 1,
        per_page: 20,
        total: 0,
        from: 0,
        to: 0,
        sort_by: 'created_at',
        sort_order: 'desc',
      },

      // helpers (safe defaults; real ones will replace these in tabs/batch_logs.js)
      fmt(dt) {
        if (!dt) return '-';
        const d = new Date(dt);
        const z = (n) => String(n).padStart(2, '0');
        return `${d.getFullYear()}-${z(d.getMonth() + 1)}-${z(d.getDate())} ${z(d.getHours())}:${z(d.getMinutes())}:${z(d.getSeconds())}`;
      },
      sortIcon(field) {
        if (this.pagination.sort_by !== field) return 'fas fa-sort text-gray-400';
        return this.pagination.sort_order === 'asc' ? 'fas fa-sort-up' : 'fas fa-sort-down';
      },
      canPrev() {
        return (this.pagination.current_page || 1) > 1;
      },
      canNext() {
        return (this.pagination.current_page || 1) < (this.pagination.last_page || 1);
      },

      // safe no-ops
      refresh() {},
      refreshHard() {},
      resetFilters() {
        this.filters = { log_type: 'all', keyword: '', from_date: '', to_date: '', user_ids: [] };
      },
      sort(field) {
        if (this.pagination.sort_by === field) {
          this.pagination.sort_order = this.pagination.sort_order === 'asc' ? 'desc' : 'asc';
        } else {
          this.pagination.sort_by = field;
          this.pagination.sort_order = 'asc';
        }
      },
      prev() {
        if (this.canPrev()) this.pagination.current_page--;
      },
      next() {
        if (this.canNext()) this.pagination.current_page++;
      },
      goToFirst() {
        this.pagination.current_page = 1;
      },
      goToLast() {
        this.pagination.current_page = this.pagination.last_page || 1;
      },

      exportCsv() {},
      ensureUsersLoaded() {},
      loadUsers() {},
      clearUsers() {
        this.filters.user_ids = [];
      },
      userLabel(id) {
        return `ID:${id}`;
      },
      toggleUser() {},
      removeUser() {},
    },
    startTimer() {
      if (this.loadingTimer) return;
      this.loadingStartTime = Date.now();
      this.loadingTimer = setInterval(() => {
        if (this.showProgress && this.loadingProgress < 90) this.loadingProgress += 1;
      }, 250);
    },
    stopTimer() {
      if (this.loadingTimer) {
        clearInterval(this.loadingTimer);
        this.loadingTimer = null;
      }
    },
    panels: {},
    hasLoaded: {},

    // Resolve which names are valid (use asyncModules keys)
    get validTabs() {
      return Object.keys(this.asyncModules || {});
    },

    // --- hash helpers ---
    getTabFromHash() {
      const raw = (window.location.hash || '').replace(/^#/, '').trim();
      if (!raw) return null;
      try {
        const name = decodeURIComponent(raw);
        return this.validTabs.includes(name) ? name : null;
      } catch {
        return null;
      }
    },
    setHash(name, replace = false) {
      const hash = `#${encodeURIComponent(name)}`;
      this._updatingHash = true;
      try {
        if (replace) {
          // avoid adding extra history entry on first load
          history.replaceState(null, '', hash);
        } else {
          // setting location.hash is fine; will fire hashchange
          if (window.location.hash !== hash) window.location.hash = hash;
        }
      } finally {
        // small async tick so our own hashchange (if any) gets ignored
        queueMicrotask(() => (this._updatingHash = false));
      }
    },

    renderWorkflowMermaid() {
      //Overwrite
    },
    mermaidTextForCurrentWorkflow() {
      //overwrite
    },
    // --- Templates tab: safe placeholders so Alpine never errors ---
    q: '',
    sort: 'name',
    dir: 'asc',
    pageSize: 25,
    page: 1,
    total: 0,
    start: 0,
    end: 0,
    paged: [],
    loading: false,

    // editor placeholders (match new-template starter data)
    name: '',
    nameError: '',
    currentEditor: 'list',
    editorContent: '<!-- Write your HTML here -->\n',
    editorError: '',
    saving: false,

    // no-op handlers (tab module will replace these)
    resetPage() {},
    editTemplate() {},
    deleteTemplate() {},
    submitManualTemplates() {},
    setEditor() {},
    resetEditorForm() {},
    toCreate() {
      this.ui.mode = 'edit';
      if (typeof this.resetEditorForm === 'function') this.resetEditorForm();
    },
    // ... your existing state, asyncModules, etc ...

    asyncModules: {
      tenant: () => once('tenant', () => import('./tabs/tenant.js')),
      maintenance_mode: () => once('maintenance_mode', () => import('./tabs/maintenance_mode.js')),
      tenant_colors: () => once('tenant_colors', () => import('./tabs/tenant_colors.js')),
      homes: () => once('homes', () => import('./tabs/homes.js')),
      taxes: () => once('taxes', () => import('./tabs/taxes.js')),
      work_flow: () => once('work_flow', () => import('./tabs/work_flow.js')),
      // parent asyncModules
      templates: () => once('templates', () => import('./tabs/templates.js')),
      orders: () => once('orders', () => import('./tabs/orders.js')),
      carts: () => once('carts', () => import('./tabs/carts.js')),
      product: () => once('product', () => import('./tabs/product.js')),
      stores: () => once('stores', () => import('./tabs/stores.js')),
      third_party_order: () => once('third_party_order', () => import('./tabs/third_party_order.js')),
      prefectures: () => once('prefectures', () => import('./tabs/prefectures.js')),
      cities: () => once('cities', () => import('./tabs/cities.js')),
      login_history: () => once('login_history', () => import('./tabs/login_history.js')),
      batch_logs: () => once('batch_logs', () => import('./tabs/batch_logs.js')),
      queue_logs: () => once('queue_logs', () => import('./tabs/queue_logs.js')),
      notification_pattern: () => once('notification_pattern', () => import('./tabs/notification_pattern.js')),
      orders_request: () => once('orders_request', () => import('./tabs/orders_request.js')),
      orders_product: () => once('orders_product', () => import('./tabs/order_product.js')),
      product_main_categories: () => once('product_main_categories', () => import('./tabs/product_main_categories.js')),
      holiday_settings: () => once('holiday_settings', () => import('./tabs/holiday_settings.js')),
      glossary: () => once('glossary', () => import('./tabs/glossary.js')),
      rental_settings: () => once('rental_settings', () => import('./tabs/rental_settings.js')),
    },

    init() {
      // labels from Blade
      try {
        const raw = this.$root.getAttribute('data-tab-labels');
        this.tabLabels = raw ? JSON.parse(raw) : {};
      } catch {
        this.tabLabels = {};
      }

      // 1) pick initial tab from hash if present/valid
      const fromHash = this.getTabFromHash();
      if (fromHash) this.currentTab = fromHash;

      // 2) sync the URL to the chosen tab without pushing history
      this.setHash(this.currentTab, /*replace=*/ true);

      // 3) listen for external hash changes (back/forward, manual edits)
      window.addEventListener('hashchange', () => {
        if (this._updatingHash) return; // ignore our own updates
        const target = this.getTabFromHash();
        if (target && target !== this.currentTab) {
          this.showTab(target); // will lazy-load as needed
        }
      });

      // 4) preload initial tab chunk immediately so it starts loading in parallel with any other setup
      const initialTab = this.currentTab;
      if (initialTab && this.asyncModules[initialTab]) {
        this.asyncModules[initialTab]().catch(() => {});
      }

      // kick off initial load
      queueMicrotask(() => this.showTab(this.currentTab));
    },

    async runTab(name) {
      const importer = this.asyncModules[name];
      if (!importer) throw new Error(`Unknown tab: ${name}`);
      var axios = window.axios;
      const mod = await importer();
      const ctx = {
        $alpine: this,
        root: this.$root.querySelector(`[data-tab="${name}"]`) || this.$root,
        axios,
        sleep,
        toNullOrInt,
        tenant: window.tenant,
        Swal: window.Swal,
        progress: (pct, msg) => this._reportProgress(name, pct, msg),
      };

      if (typeof mod.default === 'function') {
        await mod.default(ctx);
      } else if (typeof mod.init === 'function') {
        await mod.init(ctx);
      }
    },

    async showTab(name) {
      if (!this.validTabs.includes(name)) return;
      this.currentTab = name;
      this.setHash(name);

      // If already loaded (subsequent switches), just reset the tab immediately
      if (this.hasLoaded[name]) {
        if (name === 'notification_pattern' && typeof this.resetNotificationPatternView === 'function') {
          this.resetNotificationPatternView(); //  reset to list
        }
        return;
      }

      const displayName = this.tabLabels?.[name] ?? name;
      this.activeModal = 'global_loading';
      this.loadingMessage = window.langs('lang.loading_tab').replace(':name', displayName);
      this.showProgress = true;
      this.loadingProgress = 10;
      this.loading = true;
      this._reportProgress(name, 10);

      try {
        this.panels[name] = true;
        await this.$nextTick();
        await this.runTab(name);
        this.hasLoaded[name] = true;
        this.loadingProgress = 95;

        // After first load, also reset if it's the notification pattern tab
        if (name === 'notification_pattern' && typeof this.resetNotificationPatternView === 'function') {
          this.resetNotificationPatternView(); //  reset to list after initial load
        }
      } catch (e) {
        console.error(`[tab:${name}] load failed`, e);
        delete this.hasLoaded[name];
        window?.Swal?.fire('Error', window.langs('lang.load_failed_tab').replace(':name', displayName), 'error');
      } finally {
        this.loading = false;
        this.loadingProgress = 100;
        setTimeout(() => {
          this.activeModal = null;
          this.showProgress = false;
          this.loadingProgress = 0;
        }, 200);
      }
    },

    // --- NEW: generic progress reporter the tabs can call ---
    _reportProgress(name, pct, msg) {
      const safePct = Math.max(0, Math.min(100, Math.floor(pct)));
      this.loadingProgress = safePct;
      // fall back to a pretty label from PHP
      const label = this.tabLabels?.[name] || name;
      this.loadingMessage = msg ?? window.langs('lang.loading_tab').replace(':name', label);
    },
    // (Optional) If you keep parent-level editor helpers, keep them minimal & version-safe:
    initEditor() {
      const el = this.$refs?.editor;
      if (!el || !document.body.contains(el)) return;

      if (this.editorView) {
        try {
          this.editorView.destroy();
        } catch {}
      }
      el.textContent = '';

      const exts = [];
      if (window.basicSetup) exts.push(window.basicSetup);
      if (typeof window.codemirror_html === 'function') exts.push(window.codemirror_html());
      if (window.cobalt2) exts.push(window.cobalt2);

      this.editorView = new window.EditorView({
        state: window.EditorState.create({ doc: '', extensions: exts }),
        parent: el,
      });
    },

    applyCurrentToEditor() {
      if (!this.editorView) return;
      const content = this[this.getContentKey?.(this.currentEditor) || 'editorContent'] ?? '';

      const exts = [];
      if (window.basicSetup) exts.push(window.basicSetup);
      if (typeof window.codemirror_html === 'function') exts.push(window.codemirror_html());
      if (window.cobalt2) exts.push(window.cobalt2);

      const newState = window.EditorState.create({ doc: content, extensions: exts });
      this.editorView.setState(newState);

      this.editorContent = content;
      if (typeof this.getErrorKey === 'function') {
        this.editorError = this[this.getErrorKey(this.currentEditor)] || '';
      }
    },
    // --- NEW: stub helpers so Blade never errors before the tab module loads ---
    templatesAsArray() {
      const t = this.templates || {};
      return Object.keys(t).map((k) => ({ idx: Number(k), name: t[k] }));
    },
    filteredCategories() {
      const q = (this.categoryQuery || '').toLowerCase();
      const list = Array.isArray(this.categoriesList) ? this.categoriesList : [];
      if (!q) return list;
      return list.filter((c) => {
        const n = (c.name || '').toLowerCase();
        const p = (c.path || '').toLowerCase();
        return n.includes(q) || p.includes(q);
      });
    },
    toggleCategorySelect(id, on) {
      const set = new Set(this.form?.selected_category_ids || []);
      if (on === undefined) {
        set.has(id) ? set.delete(id) : set.add(id);
      } else {
        on ? set.add(id) : set.delete(id);
      }
      this.form.selected_category_ids = [...set];
    },
    selectAllFilteredCategories() {
      const set = new Set(this.form?.selected_category_ids || []);
      (this.filteredCategories() || []).forEach((c) => set.add(c.id));
      this.form.selected_category_ids = [...set];
    },
    clearAllSelectedCategories() {
      this.form.selected_category_ids = [];
    },
  };
}
