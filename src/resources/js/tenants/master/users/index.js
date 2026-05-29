import '../../bootstrap'; // ← relative to index.js location

export function init() {}

export default function master_users_index() {
  return {
    activeModal: 'global_loading',
    isAddDialogOpen: false,
    isEditDialogOpen: false,
    selectedUser: null,
    submitting: false,

    // filters
    searchKeyword: '',
    selectedRole: '', // was 'all'
    selectedPermission: '', // was 'all'
    selectedStore: '', // was 'all'
    selectedSupplier: '',
    selectedDept: '',
    selectedMainCategory: '',
    selectedMainForm: '',
    showZoomToken: false,
    // data
    users: [],
    last_page: 1,
    last_page_paginate: 1,
    per_page: 0,
    current_page: 1,

    // option lists
    availableRoles: [],
    availablePermissions: [],
    availableStores: [],
    multiStores: [],
    availableSuppliers: [],
    availableDepartments: [],
    //availablePatterns: [],

    multiDepartments: [],
    availableMainCategory: [],
    availableMainForm: [],
    allMainCategoryLabels: {},

    // loading states
    loading: false,
    showProgress: false,
    loadingProgress: 0,
    loadingMessage: '',
    loadingStartTime: 0,
    loadingTime: 0,
    loadingTimer: null,

    // option fetch loading (for modal open)
    optLoading: {
      roles: false,
      stores: false,
      permissions: false,
      suppliers: false,
      depts: false,
    },
    _activeScope() {
      if (this.isEditDialogOpen) return 'edit';
      if (this.isAddDialogOpen) return 'create';
      return null;
    },
    _getEl(scope, id) {
      return document.getElementById(`${scope}-${id}`);
    },

    get anyOptLoading() {
      const l = this.optLoading;
      return l.roles || l.stores || l.permissions || l.suppliers || l.depts;
    },
    totalCount: 0, //  APIの total
    pageSize: 0, //  APIの per_page

    // 表示中件数（現在のページの配列長）
    get showingNow() {
      return Array.isArray(this.users) ? this.users.length : 0;
    },
    get showingFrom() {
      return this.totalCount ? (this.current_page - 1) * this.pageSize + (this.showingNow ? 1 : 0) : 0;
    },
    get showingTo() {
      return this.totalCount ? Math.min(this.current_page * this.pageSize, this.totalCount) : 0;
    },

    /** Sorted options for メインカテゴリ filter (catalog only; excludes dynamic_form). */
    get mainCategoryOptions() {
      const o = this.availableMainCategory || {};
      return Object.entries(o)
        .map(([id, name]) => ({ id: String(id), name: String(name ?? id) }))
        .sort((a, b) => a.name.localeCompare(b.name, 'ja'));
    },

    /** Sorted options for 販促物部署 / dynamic form main category filter. */
    get mainFormOptions() {
      const raw = this.availableMainForm;
      const list = Array.isArray(raw) ? raw : [];
      return list
        .map((item) => {
          if (!item) return null;
          const id = item.id ?? item.product_main_category_id ?? null;
          if (id == null) return null;
          const name = item.name ?? item.code ?? String(id);
          return { id: String(id), name: String(name) };
        })
        .filter(Boolean)
        .sort((a, b) => a.name.localeCompare(b.name, 'ja'));
    },

    get selectedMainCategoryLabel() {
      const id = this.selectedMainCategory;
      if (id === '' || id == null) return '';
      return this.availableMainCategory?.[id] ?? this.allMainCategoryLabels?.[id] ?? '';
    },

    get selectedMainFormLabel() {
      const id = this.selectedMainForm;
      if (id === '' || id == null) return '';
      const o = this.mainFormOptions.find((x) => x.id === String(id));
      return o?.name ?? this.allMainCategoryLabels?.[id] ?? '';
    },

    // 進捗%（先頭からどれだけ見終わったかの目安）
    get percentShownSoFar() {
      if (!this.totalCount) return 0;
      return Math.round((this.showingTo / this.totalCount) * 100);
    },

    // form
    // in data()
    form: {
      user_login_id: '',
      user_name: '',
      password: '',
      email: '',
      note: '',
      supplier_id: null,
      role_id: null,
      store_id: [],
      dept_id: [],

      //  NEW
      teams_guid: '',
      teams_channel_id: '',
      zooms_webhook_url: '',
      zooms_token_code: '', // masked in UI; send only if user enters a new value
      product_main_category_id: [],
      dynamic_form_main_category_id: [],
    },

    formErrors: {
      user_login_id: null,
      user_name: null,
      email: null,
      password: null,
      role: null,
      store: null,
      department: null,
      supplier_id: null,
      store_id: null,
      dept_id: null,

      //  NEW
      teams_guid: null,
      teams_channel_id: null,
      zooms_webhook_url: null,
      zooms_token_code: null,
    },
    notificationHas: { teams_guid: false, teams_channel_id: false, zooms_token_code: false },
    // add in methods section
    toNullIfBlank(v) {
      if (v === undefined || v === null) return null;
      const s = String(v).trim();
      return s === '' ? null : s;
    },

    // csv modal
    isCsvImportOpen: false,
    csvImportFile: null,
    csvImportLoading: false,
    csvImportExecuting: false, // true only when running dry_run=0
    csvImportMessage: '',
    csvImportSuccess: null,
    csvImportSummary: null,
    csvImportCacheKey: null, // プレビュー時にサーバーから受け取る cache_key
    csvImportProgress: 0,
    csvImportTotal: 0,
    csvImportProcessed: 0,
    csvImportRows: [],
    csvImportWarnings: [],
    csvImportErrors: {},
    csvExportLoading: false,
    async fetchRolesRobust() {
      const tryOnce = async (path) => {
        const list = await this._fetchAllPaginated(`/api/backend/${tenant.tenant_name}${path}`);
        // normalize to { id, name }
        return (list || [])
          .map((r) => {
            const id = r.id ?? r.role_id ?? r.guard_id ?? r.slug ?? r.value ?? null;
            const name = r.name ?? r.role_name ?? r.display_name ?? r.label ?? String(id ?? '');
            return { id, name };
          })
          .filter((x) => x.id != null);
      };

      // Try the guards endpoint only ('/roles' does not exist as an API route)
      const attempts = ['/guards'];
      for (const p of attempts) {
        try {
          const data = await tryOnce(p);
          if (Array.isArray(data) && data.length) return data;
        } catch (_) {
          /* next */
        }
      }
      return []; // nothing found
    },

    // ========= 共通: ページネーション対応の堅牢フェッチャ =========
    async _fetchAllPaginated(url, extraParams = {}) {
      const all = [];
      let page = 1;
      let lastPage = 1;
      let safety = 0;

      do {
        const res = await window.axios.get(url, {
          params: { page, per_page: 'all', ...extraParams },
        });

        const root = res?.data ?? {};
        const node = root.data ?? root;

        const items =
          (Array.isArray(node?.data) && node.data) || // Laravel paginator {data:{data:[]}}
          (Array.isArray(node) && node) || // plain array at root.data
          (Array.isArray(node?.items) && node.items) || // {items:[]}
          [];

        all.push(...items);

        lastPage =
          Number(node?.last_page) ||
          Number(root?.meta?.last_page) ||
          Number(root?.last_page) ||
          Number(node?.pagination?.last_page) ||
          1;

        page += 1;
        safety += 1;
        if (safety > 200) break; // guard
      } while (page <= lastPage);

      return all;
    },

    // ========= モーダル用: 候補一覧を一括ロード =========
    async loadAllOptionLists() {
      const set = (k, v) => (this[k] = Array.isArray(v) ? v : (v ?? []));

      // ON
      this.optLoading.roles = true;
      this.optLoading.stores = true;
      this.optLoading.permissions = true;
      this.optLoading.suppliers = true;
      this.optLoading.depts = true;
      //this.optLoading.notification_patterns = true;

      try {
        const tenantName = window.tenant?.tenant_name || window.location.pathname.split('/')[2];
        const [roles, stores, perms, suppliers, depts] = await Promise.all([
          this.fetchRolesRobust(tenantName).finally(() => (this.optLoading.roles = false)),
          this._fetchAllPaginated(`/api/backend/${tenantName}/stores`).finally(() => (this.optLoading.stores = false)),
          this._fetchAllPaginated(`/api/backend/${tenantName}/guard/permissions`).finally(
            () => (this.optLoading.permissions = false),
          ),
          this._fetchAllPaginated(`/api/backend/${tenantName}/suppliers`).finally(
            () => (this.optLoading.suppliers = false),
          ),
          this._fetchAllPaginated(`/api/backend/${tenantName}/depts`).finally(() => (this.optLoading.depts = false)),
        ]);

        set('availableRoles', roles);
        set('availableStores', stores);
        set('availablePermissions', perms);
        set('availableSuppliers', suppliers);
        set('availableDepartments', depts);
        //set('availablePatterns', notification_patterns);

        this.multiStores = (this.availableStores || []).reduce((acc, s) => {
          if (s && s.store_id != null) acc[s.store_id] = s.store_name ?? '';
          return acc;
        }, {});
        this.multiDepartments = (this.availableDepartments || []).reduce((acc, d) => {
          if (d && d.dept_id != null) acc[d.dept_id] = d.dept_name ?? '';
          return acc;
        }, {});
      } catch (e) {
        console.error(window.langs('lang.label_5b616b6d'), e);
      } finally {
        // safety OFF
        this.optLoading.roles = false;
        this.optLoading.stores = false;
        this.optLoading.permissions = false;
        this.optLoading.suppliers = false;
        this.optLoading.depts = false;
        this.optLoading.notification_patterns = false;
      }
    },

    // ========= 初期化（一覧のみ） =========
    async init() {
      // ローダー準備
      this.loading = true;
      this.loadingMessage = window.langs('lang.label_38ac4fa6');
      this.showProgress = true;
      this.loadingProgress = 0;

      this.activeModal = 'global_loading';
      this.loadingStartTime = Date.now();
      this.loadingTimer = setInterval(() => {
        this.loadingTime = Math.floor((Date.now() - this.loadingStartTime) / 1000);
      }, 1000);

      this.resetForm();
      try {
        const tenantName = window.tenant?.tenant_name || window.location.pathname.split('/')[2];
        // Parallel load of initialization data
        await Promise.all([
          this.loadAllOptionLists(),
          this.loadProductCategoryFormList(),
          this.loadDynamicFormList(),
          this.loadUsers(),
        ]);
        this.loadingProgress = 100;
        this.loadingMessage = window.langs('lang.label_46f58c04');
        await new Promise((r) => setTimeout(r, 200));
        this.activeModal = null;

        this.$watch('isAddDialogOpen', (open) => {
          if (open) this.$nextTick(() => this._scheduleMermaidRender(0, 'create'));
        });
        this.$watch('isEditDialogOpen', (open) => {
          if (open) this.$nextTick(() => this._scheduleMermaidRender(0, 'edit'));
        });

        // when the selection changes, render into whichever modal is open

        this.$nextTick(() => {
          const btnCreate = document.getElementById('create-pattern-render');
          if (btnCreate) btnCreate.onclick = () => this._renderMermaidNow('create');

          const btnEdit = document.getElementById('edit-pattern-render');
          if (btnEdit) btnEdit.onclick = () => this._renderMermaidNow('edit');
        });
      } catch (error) {
        console.error(window.langs('lang.label_10b54849'), error);
        this.activeModal = 'global_error';
      } finally {
        clearInterval(this.loadingTimer);
        this.loading = false;
        this.loadingTime = 0;
        setTimeout(() => {
          this.showProgress = false;
          this.loadingProgress = 0;
        }, 300);
      }
    },

    // ========= Users (一覧) =========
    async loadUsers(page = 1) {
      this.loading = true;
      this.users = [];

      const params = {
        page,
        keyword: this.searchKeyword,
        role: this.selectedRole,
        permission: this.selectedPermission,
        store: this.selectedStore,
        supplier_id: this.selectedSupplier,
        dept_id: this.selectedDept,
        main_category_id: this.selectedMainCategory,
        main_form_id: this.selectedMainForm,
      };

      const tenantName = window.tenant?.tenant_name || window.location.pathname.split('/')[2];
      const response = await window.axios.get(`/api/backend/${tenantName}/users?page=${page}`, { params });

      const payload = response?.data?.data ?? {};
      const rows = Array.isArray(payload?.data) ? payload.data : [];

      this.users = rows.map((user) => {
        const roles = Array.isArray(user?.roles) ? user.roles : [];
        const perms = Array.isArray(user?.permissions) ? user.permissions : [];
        const stores = Array.isArray(user?.stores) ? user.stores : [];
        const depts = Array.isArray(user?.depts) ? user.depts : [];

        let suppliers = [];
        if (Array.isArray(user?.supplier)) {
          suppliers = user.supplier.map((s) => s?.supplier?.supplier_name || '');
        } else if (user?.supplier?.supplier_name) {
          suppliers = ['[' + (user.supplier.supplier_key ?? '') + '] ' + user.supplier.supplier_name];
        }

        return {
          id: user?.id,
          login_id: user?.login_id || '',
          name: user?.user_name || '',
          email: '',
          roles: [...new Set(roles.map((r) => r?.name || ''))],
          permissions: [...new Set(perms.map((r) => r?.name || ''))],
          stores: stores.map((s) => s?.store?.store_name || ''),
          suppliers,
          department: depts.map((d) => d?.dept?.dept_name || ''),
          sso_token_hash: user?.sso_token_hash,
          note: user?.note,
        };
      });

      this.current_page = Number(payload?.current_page) || 1;
      this.last_page_paginate = Number(payload?.last_page) || 1;
      this.per_page = Number(payload?.per_page) || 0;
      this.pageSize = payload?.per_page || rows.length;
      this.totalCount = Number(payload?.total) || rows.length;

      this.loading = false;
    },

    get pageNumbers() {
      return Array.from({ length: this.last_page_paginate }, (_, i) => i + 1);
    },
    // ========= Clone (open Create modal with copied data) =========
    async cloneUser(userId) {
      try {
        // まずは create として開く前提で初期化
        this.resetForm();
        this.formErrors = {};
        this.selectedUser = null;

        // UI先行でモーダルを開く（体感が良い）
        this.isEditDialogOpen = false;
        this.isAddDialogOpen = true;

        // 候補一覧ロードとユーザー取得を並列に
        const [userRes] = await Promise.all([
          window.axios.get(`/api/backend/${tenant.tenant_name}/users/${userId}`),
          this.loadAllOptionLists(),
        ]);

        const user = userRes?.data?.data ?? {};
        const notif = this.getNotif(user);

        // ここが「複製ポリシー」：ID/ログインID/トークン類は基本コピーしない
        // ログインIDは必須なら、UI側で「要入力」にしたいので空にするのがおすすめ
        this.form = {
          user_login_id: '', // ← 複製先は新規なので空（または `${user.login_id}_copy` でもOK）
          user_name: user.user_name || '',
          email: user.email || '', // 取得できるなら
          password: '', // ← 当然空
          note: user.note || '',
          supplier_id: user.supplier_supplier_id !== null ? Number(user.supplier_supplier_id) : null,
          role_id: user?.roles?.[0]?.id ?? '',
          store_id: Array.isArray(user?.stores) ? user.stores.map((s) => Number(s.store_store_id)) : [],
          dept_id: Array.isArray(user?.depts) ? user.depts.map((d) => Number(d.dept_id)) : [],

          // Teams/Zoom などは「コピーしたい/したくない」が分かれるので、まずは空推奨
          teams_guid: '',
          teams_channel_id: '',
          zooms_webhook_url: '',
          zooms_token_code: '',

          // SSO は参照のみだし複製で事故りやすいので空推奨
          sso_token_hash: '',

          product_main_category_id: [],
          dynamic_form_main_category_id: [],
        };

        // Normalize category IDs by type (avoid showing raw IDs in product main category selector)
        const productCats = Array.isArray(user?.product_main_categories) ? user.product_main_categories : [];
        const dynamicCats = Array.isArray(user?.dynamic_form_main_categories) ? user.dynamic_form_main_categories : [];
        const productSet = new Set();
        const dynamicSet = new Set();

        productCats.forEach((cat) => {
          const id = Number(cat?.id);
          if (!Number.isFinite(id)) return;
          if (cat?.type === 'dynamic_form') dynamicSet.add(id);
          else productSet.add(id);
        });
        dynamicCats.forEach((cat) => {
          const id = Number(cat?.id);
          if (!Number.isFinite(id)) return;
          dynamicSet.add(id);
        });

        this.form.product_main_category_id = Array.from(new Set([...productSet, ...dynamicSet]));
        this.form.dynamic_form_main_category_id = Array.from(dynamicSet);

        // dirty 管理（create はお好み。最低限 false にしたいなら）
        this.$nextTick(() => {
          this._resetEditDirty();
          this._setupDirtyWatcherOnce();
        });

        // フォーカス
        this.$nextTick(() => this.$refs.add_login?.focus?.());

        // （任意）通知もコピーしたいならここを有効化
        // this.form.teams_guid = notif?.teams_guid || '';
        // this.form.teams_channel_id = notif?.teams_channel_id || '';
        // this.form.zooms_webhook_url = notif?.zooms_webhook_url || '';
      } catch (error) {
        console.error(window.langs('lang.label_6165b97b'), error);
        window.Swal?.fire(window.Lang.error_title, window.Lang.fetch_failed, 'error');
        this.isAddDialogOpen = false;
      }
    },

    // ========= Create =========
    async openCreate() {
      // hard reset
      this.resetForm();
      this.formErrors = {
        user_login_id: null,
        user_name: null,
        email: null,
        password: null,
        role: null,
        store: null,
        department: null,
        supplier_id: null,
        store_id: null,
        dept_id: null,
      };
      this.selectedUser = null;
      this.isEditDialogOpen = false;

      // 1) モーダルを開く（UI先行）
      this.isAddDialogOpen = true;

      // 2) 候補一覧をロード（表示後に非同期で最新化）
      await this.loadAllOptionLists();

      // 3) フォーカス
      this.$nextTick(() => this.$refs.add_login?.focus());
      this.$nextTick(() => {
        this._resetEditDirty();
        this._setupDirtyWatcherOnce();
      });

      if (this.$refs.add_avatar) this.$refs.add_avatar.value = '';
    },

    async addUser() {
      try {
        const cleanForm = {
          ...this.form,
          supplier_id:
            this.form.supplier_id !== null && this.form.supplier_id !== '' ? Number(this.form.supplier_id) : null,
          role_id: this.form.role_id !== null && this.form.role_id !== '' ? Number(this.form.role_id) : null,
          store_id: this.toNumArray(this.form.store_id),
          dept_id: this.toNumArray(this.form.dept_id),
          teams_guid: this.toNullIfBlank(this.form.teams_guid),
          teams_channel_id: this.toNullIfBlank(this.form.teams_channel_id),
          zooms_webhook_url: this.toNullIfBlank(this.form.zooms_webhook_url),
          zooms_token_code: this.toNullIfBlank(this.form.zooms_token_code),

          product_main_category_id: this.toNumArray(this.form.product_main_category_id),
          dynamic_form_main_category_id: this.toNumArray(this.form.dynamic_form_main_category_id),
        };

        await window.axios.post(`/api/backend/${tenant.tenant_name}/users`, cleanForm);
        await window.Swal.fire(window.langs('lang.label_0efa980a'), window.langs('lang.label_c7c29927'), 'success');

        this.isAddDialogOpen = false;
        this.resetForm();

        this.totalCount += 1;
        await this.loadUsers();
      } catch (error) {
        if (error.response && error.response.status === 422) {
          this.formErrors = {
            user_login_id: null,
            user_name: null,
            email: null,
            password: null,
            role: null,
            store: null,
            department: null,
            supplier_id: null,
            store_id: null,
            dept_id: null,
          };

          const errors = error.response.data.formattedErrors || {};
          for (const key in errors) {
            if (Object.prototype.hasOwnProperty.call(this.formErrors, key)) {
              this.formErrors[key] = errors[key].message;
            }
          }

          window.Swal.fire({
            icon: 'error',
            title: window.Lang.error_title,
            html: Object.values(errors)
              .map((e) => e.message)
              .join('<br>'),
            confirmButtonText: window.Lang.ok,
          }).then(() => {
            setTimeout(() => {
              this.isAddDialogOpen = true;
            }, 50);
          });
        } else {
          const errorMsg = error.response?.data?.message || window.Lang.unexpected_error;
          window.Swal.fire({
            icon: 'error',
            title: window.Lang.error_title,
            text: errorMsg,
            confirmButtonText: window.Lang.ok,
          }).then(() => {
            setTimeout(() => {
              this.isAddDialogOpen = true;
            }, 50);
          });
          console.error('Error details:', error);
        }
      }
    },

    // ========= Edit =========
    async editUser(userId) {
      try {
        this.resetForm();
        this.formErrors = {};

        // open modal early
        this.isEditDialogOpen = true;

        // load all options (patterns etc.)
        const [userRes] = await Promise.all([
          window.axios.get(`/api/backend/${tenant.tenant_name}/users/${userId}`),
          this.loadAllOptionLists(),
        ]);

        const user = userRes?.data?.data ?? {};
        const notif = this.getNotif(user);

        // populate fields
        this.form = {
          user_login_id: user.login_id || '',
          user_name: user.user_name || '',
          email: '',
          password: '',
          note: user.note || '',
          supplier_id: user.supplier_supplier_id !== null ? Number(user.supplier_supplier_id) : null,
          role_id: user?.roles?.[0]?.id ?? '',
          store_id: Array.isArray(user?.stores) ? user.stores.map((s) => Number(s.store_store_id)) : [],
          dept_id: Array.isArray(user?.depts) ? user.depts.map((d) => Number(d.dept_id)) : [],
          teams_guid: notif?.teams_guid || '',
          teams_channel_id: notif?.teams_channel_id || '',
          zooms_webhook_url: notif?.zooms_webhook_url || '',
          zooms_token_code: '',

          sso_token_hash: user?.sso_token_hash || '',
          product_main_category_id: [],
          dynamic_form_main_category_id: [],
        };

        // Normalize IDs by type so dynamic_form IDs never appear in product main category selector.
        const productCats = Array.isArray(user?.product_main_categories) ? user.product_main_categories : [];
        const dynamicCats = Array.isArray(user?.dynamic_form_main_categories) ? user.dynamic_form_main_categories : [];
        const productSet = new Set();
        const dynamicSet = new Set();

        productCats.forEach((cat) => {
          const id = Number(cat?.id);
          if (!Number.isFinite(id)) return;
          if (cat?.type === 'dynamic_form') dynamicSet.add(id);
          else productSet.add(id);
        });
        dynamicCats.forEach((cat) => {
          const id = Number(cat?.id);
          if (!Number.isFinite(id)) return;
          dynamicSet.add(id);
        });

        this.form.product_main_category_id = Array.from(new Set([...productSet, ...dynamicSet]));
        this.form.dynamic_form_main_category_id = Array.from(dynamicSet);

        this.notificationHas = {
          teams_guid: !!notif?.teams_guid,
          teams_channel_id: !!notif?.teams_channel_id,
          zooms_webhook_url: !!notif?.zooms_webhook_url,
          zooms_token_code: !!notif?.zooms_token_code,
        };
        this.$nextTick(() => this._scheduleMermaidRender(0, 'edit'));
        this.$nextTick(() => {
          this._resetEditDirty();
          this._setupDirtyWatcherOnce();
        });

        this.selectedUser = user;
      } catch (error) {
        console.error(window.langs('lang.label_373149e1'), error);
        window.Swal.fire(window.Lang.error_title, window.Lang.fetch_failed, 'error');
        this.isEditDialogOpen = false;
      }
    },
    getNotif(user) {
      // supports both snake_case and camelCase payloads
      return user?.notification_api ?? user?.notificationApi ?? null;
    },

    // helper
    toNumArray(v) {
      if (!Array.isArray(v)) return [];
      return v.map((x) => Number(x)).filter((n) => Number.isFinite(n));
    },

    async updateUser() {
      try {
        const cleanForm = {
          ...this.form,
          supplier_id:
            this.form.supplier_id !== null && this.form.supplier_id !== '' ? Number(this.form.supplier_id) : null,
          role_id: this.form.role_id !== null && this.form.role_id !== '' ? Number(this.form.role_id) : null,
          store_id: this.toNumArray(this.form.store_id),
          dept_id: this.toNumArray(this.form.dept_id),
          //  NEW (send nulls for clears; token only sent if user typed one)
          teams_guid: this.toNullIfBlank(this.form.teams_guid),
          teams_channel_id: this.toNullIfBlank(this.form.teams_channel_id),
          zooms_webhook_url: this.toNullIfBlank(this.form.zooms_webhook_url),
          zooms_token_code: this.toNullIfBlank(this.form.zooms_token_code),

          product_main_category_id: this.toNumArray(this.form.product_main_category_id),
          dynamic_form_main_category_id: this.toNumArray(this.form.dynamic_form_main_category_id),
        };

        await window.axios.put(`/api/backend/${tenant.tenant_name}/users/${this.selectedUser.id}`, cleanForm);

        await window.Swal.fire(window.langs('lang.label_5cd7afcf'), window.langs('lang.label_66b8779c'), 'success');
        this.isEditDialogOpen = false;
        this.resetForm();
        this._resetEditDirty();
        this.loadUsers();
      } catch (error) {
        if (error.response && error.response.status === 422) {
          this.formErrors = {};
          const errors = error.response.data.formattedErrors || {};
          for (const key in errors) {
            this.formErrors[key] = errors[key].message;
          }

          window.Swal.fire({
            icon: 'error',
            title: window.Lang.error_title,
            html: Object.values(errors)
              .map((e) => e.message)
              .join('<br>'),
          }).then(() => {
            setTimeout(() => {
              this.isEditDialogOpen = true;
            }, 50);
          });
        } else {
          window.Swal.fire({
            icon: 'error',
            title: window.Lang.error_title,
            text: error.response?.data?.message || window.Lang.unexpected_error,
          });
          console.error(window.langs('lang.label_bbbc2bf1'), error);
        }
      }
    },

    // ========= Delete =========
    async deleteUser(userId) {
      const result = await window.Swal.fire({
        title: window.Lang.delete_question2,
        text: window.Lang.action_cannot_be_undone,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: window.Lang?.yes_delete || window.langs('lang.yes_delete'),
        cancelButtonText: window.Lang.cancel,
      });

      if (result.isConfirmed) {
        try {
          await window.axios.post(`/api/backend/${tenant.tenant_name}/users/${userId}`, { _method: 'DELETE' });
          this.users = this.users.filter((u) => u.id !== userId);
          // Update total and, if page is now empty, go back a page
          this.totalCount = Math.max(0, this.totalCount - 1);

          if (this.showingNow === 0 && this.current_page > 1) {
            // current page became empty — step back a page and reload
            await this.loadUsers(this.current_page - 1);
          } else {
            // Otherwise, reload the same page to fill the gap from the next record
            await this.loadUsers(this.current_page);
          }
          await window.Swal.fire(window.langs('lang.label_30830320'), window.langs('lang.label_c83c800c'), 'success');
        } catch (error) {
          console.error(window.langs('lang.label_a0b51f65'), error);
          window.Swal.fire(window.Lang.error_title, window.Lang.fetch_failed, 'error');
        }
      }
    },

    // ========= CSV =========
    // Step 1: dry_run=1 (preview). Step 2: user clicks "OK to Import" → dry_run=0 (execute).
    async submitCsvImport(executeNow = false) {
      if (typeof executeNow !== 'boolean') executeNow = false;
      if (this.csvImportLoading) return;
      this.csvImportLoading = true;
      this.csvImportExecuting = executeNow;
      this.csvImportMessage = '';
      this.csvImportErrors = {};
      this.csvImportProgress = 0;
      this.csvImportTotal = 0;
      this.csvImportProcessed = 0;
      this.csvImportWarnings = [];
      this.csvImportErrors = {};

      if (!executeNow) this.csvImportSuccess = null;

      const fileToSend = this.csvImportFile;

      if (!fileToSend && !executeNow) {
        this.csvImportMessage = window.Lang.no_input.replace(':data', window.langs('lang.label_1abe2ef1'));
        this.csvImportSuccess = 'validation_error';
        this.csvImportLoading = false;
        return;
      }
      if (executeNow && !fileToSend && !this.csvImportCacheKey) {
        const dataLabel = window.langs('lang.csv_import') || 'CSV';
        this.csvImportMessage =
          (window.Lang?.no_input || ':data を選択してください。').replace(':data', dataLabel) +
          '（先にプレビューを実行してください）';
        this.csvImportSuccess = 'validation_error';
        this.csvImportLoading = false;
        return;
      }

      try {
        const formData = new FormData();
        if (fileToSend) {
          formData.append('import', fileToSend, fileToSend.name);
        }
        formData.append('dry_run', executeNow ? '0' : '1');
        formData.append('step', '1');
        if (this.csvImportCacheKey) {
          formData.append('cache_key', this.csvImportCacheKey);
        }

        const resp = await window.axios.post(`/api/backend/${tenant.tenant_name}/user/import`, formData, {
          headers: { 'Content-Type': 'multipart/form-data' },
        });

        const body = resp?.data ?? {};
        const d = body?.data ?? body;

        if (d.step === 1 && d.upload_key) {
          this.csvImportTotal = d.total || 0;
          this.csvImportProcessed = d.processed || 0;
          this.csvImportProgress =
            this.csvImportTotal > 0 ? Math.round((this.csvImportProcessed / this.csvImportTotal) * 100) : 0;
          this.csvImportCacheKey = d.upload_key;

          if (d.done) {
            // Processing finished in Step 1 (small file)
            this.csvImportProgress = 100;
            this.csvImportSuccess = executeNow ? true : 'preview';
            const result = d.result || {};
            const summary = result.summary || {};

            this.csvImportRows = result.rows || [];
            this.csvImportWarnings = result.warnings || [];
            this.csvImportSummary = {
              total: d.total || 0,
              to_create: summary.to_create || 0,
              to_update: summary.to_update || 0,
              skipped: summary.skipped || 0,
              inserted: summary.to_create || 0, // for blade fallback
              updated: summary.to_update || 0, // for blade fallback
            };
            this.csvImportErrors = result.errors || {};

            if (executeNow) {
              await this.loadUsers();
              this.csvImportFile = null;
              this.csvImportCacheKey = null;
            }
          } else {
            // Start chunk processing for the remaining
            await this.processUserImportChunks(
              d.upload_key,
              d.total,
              executeNow ? 0 : 1,
              d.offset || this.csvImportProcessed,
              d.result,
            );
          }
        } else {
          // Unexpected response format for step 1
          throw new Error('Invalid response from server (Step 1)');
        }
      } catch (error) {
        this.handleUserImportError(error);
      } finally {
        this.csvImportLoading = false;
        this.csvImportExecuting = false;
        this.$nextTick(() => {
          if (this.$refs?.csvInput) this.$refs.csvInput.value = '';
        });
      }
    },

    async processUserImportChunks(uploadKey, total, dryRun, startOffset = 0, initialResult = null) {
      let isDone = false;
      let offset = startOffset;
      let totalSuccess = initialResult?.summary?.to_create || 0;
      let totalUpdate = initialResult?.summary?.to_update || 0;
      let totalSkip = initialResult?.summary?.skipped || 0;
      let totalFailed =
        initialResult?.summary?.errors || (initialResult?.errors ? Object.keys(initialResult.errors).length : 0);
      let allErrors = initialResult?.errors ? { ...initialResult.errors } : {};
      this.csvImportRows = initialResult?.rows ? [...initialResult.rows] : [];
      this.csvImportWarnings = initialResult?.warnings ? [...initialResult.warnings] : [];

      while (!isDone) {
        try {
          const resp = await window.axios.post(`/api/backend/${tenant.tenant_name}/user/import`, {
            upload_key: uploadKey,
            dry_run: dryRun,
            offset: offset,
            step: 2,
          });

          const body = resp?.data ?? {};
          const d = body?.data ?? body;

          if (body.status === 'success' || body.status === 'preview') {
            const result = d.result || {};
            const summary = result.summary || {};
            totalSuccess += summary.to_create || 0;
            totalUpdate += summary.to_update || 0;
            totalSkip += summary.skipped || 0;
            totalFailed += summary.errors || (result.errors ? Object.keys(result.errors).length : 0);

            // Merge rows
            if (Array.isArray(result.rows)) {
              this.csvImportRows.push(...result.rows);
            }

            // Merge errors if any
            if (result.errors) {
              Object.assign(allErrors, result.errors);
            }

            // Merge warnings
            if (Array.isArray(result.warnings)) {
              this.csvImportWarnings.push(...result.warnings);
            }

            // Sync offsets and counts from the server response
            offset = d.offset || offset + (d.processed || 0);
            this.csvImportProcessed = offset;
            this.csvImportProgress =
              total > 0 ? Math.min(100, Math.round((this.csvImportProcessed / total) * 100)) : 100;

            if (d.done) {
              isDone = true;
              this.csvImportProgress = 100;
              this.csvImportSuccess = dryRun === 1 ? 'preview' : true;
              this.csvImportMessage = body.message || (dryRun === 1 ? 'プレビュー完了' : 'インポート完了');
              this.csvImportSummary = {
                total: total,
                to_create: totalSuccess,
                to_update: totalUpdate,
                skipped: totalSkip,
                failed: totalFailed,
                inserted: totalSuccess, // fallback for success blade
                updated: totalUpdate, // fallback for success blade
              };
              this.csvImportErrors = allErrors;

              if (dryRun === 0) {
                await this.loadUsers();
                this.csvImportFile = null;
                this.csvImportCacheKey = null;
              }
            }
          } else {
            throw new Error(body.message || 'Error during chunk processing');
          }
        } catch (error) {
          isDone = true;
          this.handleUserImportError(error);
        }
      }
    },

    handleUserImportError(error) {
      const status = error?.response?.status;
      if (status === 422) {
        const payload = error.response.data || {};
        const core = payload.data ?? {};
        const raw = payload.formattedErrors ?? payload.errors ?? core.formattedErrors ?? core.errors ?? {};

        const normalized = Object.entries(raw).reduce((acc, [field, v]) => {
          if (Array.isArray(v)) acc[field] = v;
          else if (v && typeof v === 'object') {
            if ('message' in v && v.message) acc[field] = [String(v.message)];
            else acc[field] = Object.values(v).map(String).filter(Boolean);
          } else if (typeof v === 'string') acc[field] = [v];
          else if (v != null) acc[field] = [String(v)];
          return acc;
        }, {});

        this.csvImportMessage = payload.message || core.message || '入力エラーが発生しました。';
        this.csvImportErrors = normalized;
        this.csvImportSuccess = 'validation_error';
      } else {
        const fallback = error?.response?.data?.message || error?.message || 'インポート中にエラーが発生しました。';
        this.csvImportMessage = fallback;
        this.csvImportErrors = { file: [fallback] };
        this.csvImportSuccess = 'validation_error';
      }
    },
    async downloadCsv() {
      try {
        this.csvExportLoading = true;
        const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/user/export-csv`, {
          responseType: 'blob',
          timeout: 180000,
        });

        const blob = new Blob([response.data], { type: 'text/csv;charset=shift_jis' });
        const url = window.URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;

        const disposition = response.headers['content-disposition'] || '';
        let matches = /filename="?([^;"']+)"?/.exec(disposition);
        let filename = matches?.[1];

        if (!filename) {
          matches = /filename\*\s*=\s*UTF-8''([^;]+)/.exec(disposition);
          if (matches) filename = decodeURIComponent(matches[1]);
        }
        filename = filename || 'export.csv';

        link.setAttribute('download', filename);
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        window.URL.revokeObjectURL(url);
      } catch (error) {
        console.error(window.langs('lang.label_ce2b70a2'), error);
        if (error?.code === 'ECONNABORTED' || error?.message?.includes('timeout')) {
          window.Swal.fire(window.langs('lang.error_title') || 'Error', window.langs('export.text_060'), 'error');
        } else {
          window.Swal.fire(window.langs('lang.error_title') || 'Error', window.langs('lang.label_781a878b'), 'error');
        }
      } finally {
        this.csvExportLoading = false;
      }
    },

    // ========= その他 =========
    changePage(page) {
      if (page > 0 && page <= this.last_page_paginate) {
        this.loadUsers(page);
      }
    },

    handleCsvFileChange(event) {
      const file = event.target.files[0];
      this.csvImportFile = null;
      this.csvImportMessage = '';
      this.csvImportSuccess = null;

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
      this.csvImportFile = null;
      this.csvImportMessage = '';
      this.csvImportSuccess = null;
      this.csvImportSummary = null;
      this.csvImportErrors = {};
      this.csvImportRows = [];
      this.csvImportLoading = false;
      this.csvImportCacheKey = null;
      this.isCsvImportOpen = false;
    },

    resetForm() {
      this.form = {
        user_login_id: '',
        user_name: '',
        password: '',
        email: '',
        note: '',
        supplier_id: '',
        role_id: '',
        store_id: [],
        dept_id: [],
        dynamic_form_main_category_id: [],
        product_main_category_id: [],
        //  NEW
        teams_guid: '',
        teams_channel_id: '',
        zooms_webhook_url: '',
        zooms_token_code: '',
      };

      this.formErrors = {
        user_login_id: null,
        user_name: null,
        email: null,
        password: null,
        role: null,
        store: null,
        department: null,
        supplier_id: null,
        store_id: null,
        dept_id: null,

        //  NEW
        teams_guid: null,
        teams_channel_id: null,
        zooms_webhook_url: null,
        zooms_token_code: null,
      };
    },

    getRoleClass(role) {
      return (
        {
          管理者: 'bg-purple-100 text-purple-800',
          サプライヤー: 'bg-blue-100 text-blue-800',
          USER: 'bg-gray-100 text-gray-800',
        }[role] || 'bg-gray-100 text-gray-800'
      );
    },

    getPermissionClass(permission) {
      return (
        {
          管理者: 'bg-purple-100 text-purple-800',
          サプライヤー: 'bg-red-100 text-red-800',
          USER: 'bg-blue-100 text-blue-800',
          マスター: 'bg-gray-100 text-gray-800',
        }[permission] || 'bg-gray-100 text-gray-800'
      );
    },
    clear() {
      // normalize to "no filter" = '' (empty string)
      this.searchKeyword = '';
      this.selectedRole = '';
      this.selectedPermission = '';
      this.selectedStore = '';
      this.selectedSupplier = '';
      this.selectedMainCategory = '';
      this.selectedMainForm = '';

      // reset paging and reload
      this.current_page = 1;
      this.loadUsers(1);
    },

    // — internal state for debounce
    _mermaidTimer: null,

    // map kind -> node id (must match server graph)
    _notifNodeMap: {
      order_placed: 'A',
      hq_approved: 'B',
      hq_rejected: 'C',
      supplier_approved: 'D',
      supplier_rejected: 'E',
      shipped: 'F',
      force_rejected: 'G',
    },

    // util
    _esc(s) {
      return String(s ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;');
    },
    _short(s, n = 42) {
      const t = String(s || '').trim();
      return t.length > n ? `${t.slice(0, n)}…` : t;
    },
    _injectStatusNames(src) {
      const names = {
        ':orderDefault': window.langs('lang.label_bdac2a0f'),
        ':rejectedStatus': window.langs('lang.label_3f88e724'),
        ':supplierApproved': window.langs('lang.label_00544786'),
        ':supplierRejected': window.langs('lang.label_aab63c13'),
        ':supplierDelivered': window.langs('lang.label_748b8c03'),
        ':supplierForcedRejected': window.langs('lang.label_82802f6d'),
        ':approvedStatus': window.langs('lang.label_55d6757b'),
      };
      return String(src).replace(
        /:(orderDefault|rejectedStatus|supplierApproved|supplierRejected|supplierDelivered|supplierForcedRejected|approvedStatus)\b/g,
        (_, k) => this._esc(names[`:${k}`] || ''),
      );
    },

    // pick selected pattern object by name (value of <option>)

    // normalize rules shape coming from API (same semantics as tenant.notification-rules.js)
    _normalizeRules(raw = {}) {
      const base = {
        name: '',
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
      };

      // accept pattern.notification_rules or pattern.rules or pattern.config as source
      const src = raw?.notification_rules || raw?.rules || raw?.config || raw;

      const merged = {
        ...base,
        ...src,
        kinds: { ...base.kinds, ...(src?.kinds || {}) },
      };

      // coerce
      const toBool = (v) => v === true || v === 'true' || v === 1 || v === '1';
      Object.keys(merged.kinds).forEach((k) => {
        const it = merged.kinds[k] || {};
        it.enabled = toBool(it.enabled);
        it.message = String(it.message ?? '');
        merged.kinds[k] = it;
      });

      if (!['assigned', 'all'].includes(merged.store_scope)) merged.store_scope = 'assigned';
      if (!['assigned', 'all'].includes(merged.supplier_scope)) merged.supplier_scope = 'assigned';
      return merged;
    },

    // build mermaid text from a pattern object
    _buildMermaidFromPattern(pattern) {
      const baseGraph = this._injectStatusNames(window.mermaidNotiGraph);

      const rules = this._normalizeRules(pattern?.notification_rules || pattern);

      // highlight enabled nodes
      const enabled = Object.entries(rules.kinds || {}).filter(([, v]) => v && v.enabled);
      const classLines = enabled
        .map(([k]) => this._notifNodeMap[k])
        .filter(Boolean)
        .map((id) => `class ${id} notif;`)
        .join('\n');

      // message note boxes
      const msgLines = enabled
        .map(([k, v]) => {
          const node = this._notifNodeMap[k];
          if (!node) return '';
          const msgId = `${node}_MSG`;
          const label = this._short(v.message || window.langs('lang.label_39be91b7'));
          return `${msgId}[window.langs('lang.label_f5a24c63')]:::note\n${node}-.->${msgId}`;
        })
        .filter(Boolean)
        .join('\n');

      // scope box
      const scopeHuman = (x) =>
        x === 'all' ? window.langs('lang.label_1e5142e8') : window.langs('lang.label_7ac79fd4');
      const scopeBox = `SCOPE[window.langs('lang.label_540a4a46')]:::scope`;

      // classDefs
      const classDefNotif = `classDef notif fill:#FEF3C7,stroke:#D97706,color:#7C2D12,stroke-width:2px;`;
      const classDefNote = `classDef note  fill:#FFF7ED,stroke:#FDBA74,color:#7C2D12,stroke-dasharray: 4 3;`;
      const classDefScope = `classDef scope fill:#EEF2FF,stroke:#6366F1,color:#1E3A8A;`;

      return `${baseGraph}

${scopeBox}
${msgLines}
${classLines}
${classDefNotif}
${classDefNote}
${classDefScope}
`;
    },

    _scheduleMermaidRender(delay = 120, scope = this._activeScope()) {
      if (!scope) return;
      if (this._mermaidTimer) clearTimeout(this._mermaidTimer);
      this._mermaidTimer = setTimeout(() => this._renderMermaidNow(scope), delay);
    },

    _setMermaidUi(scope, { loading = false, error = '' } = {}) {
      const empty = null; // not used here, keep if you have one
      const load = this._getEl(scope, 'mermaid-loading');
      const err = this._getEl(scope, 'mermaid-error');
      const status = this._getEl(scope, 'mermaid-status');
      const show = (el, on) => el && el.classList.toggle('hidden', !on);
      show(load, !!loading);
      show(err, !!error);
      if (err) err.textContent = error || '';
      if (status)
        status.textContent = loading
          ? window.langs('lang.label_5311488c')
          : error
            ? window.langs('lang.error_title')
            : window.langs('lang.label_46f58c04');
    },

    async _renderMermaidNow(scope = this._activeScope()) {
      if (!scope) return;

      const target = this._getEl(scope, 'mermaid-target');
      const badge = this._getEl(scope, 'pattern-badge');
      const summary = this._getEl(scope, 'pattern-summary');
      const stepsEl = this._getEl(scope, 'pattern-steps');
      const rulesEl = this._getEl(scope, 'pattern-rules');
      if (!target) return;

      target.innerHTML = '';
      const Mermaid = window.mermaid;
      if (!Mermaid || typeof Mermaid.render !== 'function') {
        this._setMermaidUi(scope, { loading: false, error: window.langs('lang.label_4a5c4fc1') });
        return;
      }

      const pattern = this._getSelectedPattern();
      if (!pattern) {
        this._setMermaidUi(scope, { loading: false, error: '' });
        if (badge) {
          badge.classList.add('hidden');
          badge.textContent = window.langs('lang.label_a07af6b9');
        }
        if (summary) summary.classList.add('hidden');
        return;
      }

      if (badge) {
        badge.classList.remove('hidden');
        badge.textContent = `選択中: ${pattern?.name ?? pattern?.id ?? window.langs('lang.label_089c17a7')}`;
      }
      if (summary) {
        const rules = this._normalizeRules(pattern?.notification_rules || pattern);
        const enabledCount = Object.values(rules.kinds || {}).filter((v) => v && v.enabled).length;
        if (stepsEl) stepsEl.textContent = String(enabledCount || 0);
        if (rulesEl) rulesEl.textContent = String((rules && Object.keys(rules.kinds || {}).length) || 0);
        summary.classList.toggle('hidden', false);
      }

      this._setMermaidUi(scope, { loading: true, error: '' });
      try {
        const graphText = this._buildMermaidFromPattern(pattern);
        const out = await Mermaid.render(`users-pattern-${Date.now()}`, String(graphText));
        const svg = typeof out === 'string' ? out : out?.svg;
        target.innerHTML = svg || '<!-- empty -->';
        this._setMermaidUi(scope, { loading: false, error: '' });
      } catch (e) {
        console.error('[users] mermaid render failed:', e);
        this._setMermaidUi(scope, { loading: false, error: window.langs('lang.label_c26da2b0') });
      }
    },

    /* ====== TEST BUTTON STATE ====== */
    testLoading: { teams: false, zoom: false },

    /* ====== HELPERS FOR TEST ====== */
    _safeJSON(x) {
      try {
        return JSON.stringify(x, null, 2);
      } catch {
        return String(x);
      }
    },
    _requireFields(list) {
      const missing = list.filter(({ value }) => {
        const v = value == null ? '' : String(value).trim();
        return v.length === 0;
      });
      if (missing.length) {
        const msg = missing.map((m) => `・${m.label}`).join('<br>');
        window.Swal?.fire?.({
          icon: 'warning',
          title: window.langs('lang.label_db19d1a8'),
          html: `${msg}<br>を入力してください。`,
          confirmButtonColor: '#f59e0b',
        });
        return false;
      }
      return true;
    },

    /* ====== Create/Edit モード & Dirty 管理 ====== */
    editInitialHash: '', // 編集開始時のスナップショット
    editDirty: false, // 編集中に変更が入ったら true

    get formMode() {
      // モーダルの開閉状態から現在のモードを判定
      if (this.isEditDialogOpen) return 'edit';
      if (this.isAddDialogOpen) return 'create';
      return '';
    },

    _snapshotForm() {
      // パスワード/トークンなど未入力は比較対象から外して「不要な dirty」を避ける
      const f = JSON.parse(JSON.stringify(this.form || {}));
      if (!f?.password) delete f.password;
      if (!f?.zooms_token_code) delete f.zooms_token_code;
      // 並びを固定して安定化
      const ordered = Object.keys(f)
        .sort()
        .reduce((o, k) => {
          o[k] = f[k];
          return o;
        }, {});
      return JSON.stringify(ordered);
    },

    _resetEditDirty() {
      this.editInitialHash = this._snapshotForm();
      this.editDirty = false;
    },

    _setupDirtyWatcherOnce() {
      if (this._dirtyUnsub) return; // 多重設定ガード
      this._dirtyUnsub = this.$watch(
        () => this._snapshotForm(),
        (nowHash) => {
          this.editDirty = nowHash !== this.editInitialHash;
        },
      );
    },
    /* ---- modal shield to prevent click.away / ESC while Swal is open ---- */
    _startModalShield() {
      if (this._shieldActive) return;
      this._shieldActive = true;

      const isInsideSwal = (e) => !!(e.target && e.target.closest && e.target.closest('.swal2-container'));

      this._shieldClickStopper = (e) => {
        // Let SweetAlert2 handle its own clicks
        if (isInsideSwal(e)) return;
        // Block clicks/pointerdowns from reaching Alpine's @click.away
        e.stopPropagation();
      };

      document.addEventListener('pointerdown', this._shieldClickStopper, true);
      document.addEventListener('mousedown', this._shieldClickStopper, true);
      document.addEventListener('click', this._shieldClickStopper, true);
      document.addEventListener('touchstart', this._shieldClickStopper, true);

      this._shieldKeyStopper = (e) => {
        // Allow keys inside Swal; block ESC outside so Alpine doesn't see it
        if (isInsideSwal(e)) return;
        if (e.key === 'Escape') e.stopPropagation();
      };
      document.addEventListener('keydown', this._shieldKeyStopper, true);
    },

    _endModalShield() {
      if (!this._shieldActive) return;
      this._shieldActive = false;

      document.removeEventListener('pointerdown', this._shieldClickStopper, true);
      document.removeEventListener('mousedown', this._shieldClickStopper, true);
      document.removeEventListener('click', this._shieldClickStopper, true);
      document.removeEventListener('touchstart', this._shieldClickStopper, true);
      document.removeEventListener('keydown', this._shieldKeyStopper, true);

      this._shieldClickStopper = null;
      this._shieldKeyStopper = null;
    },

    async _swalKeepModalOpen(opts) {
      const wasCreate = this.isAddDialogOpen;
      const wasEdit = this.isEditDialogOpen;

      this._startModalShield();
      try {
        window.__swalOpenCount = (window.__swalOpenCount || 0) + 1;
        const res = await window.Swal.fire({
          allowOutsideClick: false,
          allowEscapeKey: false,
          ...opts,
          willOpen: () => {
            window.__swalOpenCount++;
          },
          didClose: () => {
            window.__swalOpenCount = Math.max(0, (window.__swalOpenCount || 1) - 1);
          },
        });
        return res;
      } finally {
        window.__swalOpenCount = Math.max(0, (window.__swalOpenCount || 1) - 1);
        this._endModalShield();
        this.$nextTick(() => {
          if (wasCreate) this.isAddDialogOpen = true;
          if (wasEdit) this.isEditDialogOpen = true;
        });
      }
    },

    /* ====== TEAMS: 実行テスト ====== */
    async testTeams() {
      try {
        this.testLoading.teams = true;
        if (
          !this._requireFields([
            { label: window.langs('lang.label_7d794f7f'), value: this.form?.teams_guid },
            { label: window.langs('lang.label_5171a7e8'), value: this.form?.teams_channel_id },
          ])
        )
          return;

        const patternId = this._resolvePatternId();
        const res = await window.axios.post(`/api/backend/${tenant.tenant_name}/notifications/test/teams`, {
          teams_guid: (this.form?.teams_guid || '').trim(),
          teams_channel_id: (this.form?.teams_channel_id || '').trim(),

          form_mode: this.formMode,
        });

        await this._swalKeepModalOpen({
          icon: 'success',
          title: window.langs('lang.label_a8275f65'),
          html: `<pre class="text-left whitespace-pre-wrap text-xs">${this._safeJSON(res.data)}</pre>`,
          confirmButtonColor: '#10b981',
        });
      } catch (e) {
        console.error(e);
        await this._swalKeepModalOpen({
          icon: 'error',
          title: window.langs('lang.label_447054bc'),
          html: `<pre class="text-left whitespace-pre-wrap text-xs">${this._safeJSON(e?.response?.data || e?.message)}</pre>`,
          confirmButtonColor: '#ef4444',
        });
      } finally {
        this.testLoading.teams = false;
      }
    },

    /* ====== ZOOM: 実行テスト ====== */
    async testZoom() {
      try {
        this.testLoading.zoom = true;
        if (
          !this._requireFields([
            { label: 'Zoom Webhook URL', value: this.form?.zooms_webhook_url },
            { label: window.langs('lang.label_35cc0945'), value: this.form?.zooms_token_code },
          ])
        )
          return;

        const res = await window.axios.post(`/api/backend/${tenant.tenant_name}/notifications/test/zoom`, {
          zooms_webhook_url: (this.form?.zooms_webhook_url || '').trim(),
          zooms_token_code: this.toNullIfBlank(this.form?.zooms_token_code),

          form_mode: this.formMode,
        });

        await this._swalKeepModalOpen({
          icon: 'success',
          title: window.langs('lang.label_bb2fa15d'),
          html: `<pre class="text-left whitespace-pre-wrap text-xs">${this._safeJSON(res.data)}</pre>`,
          confirmButtonColor: '#10b981',
        });
      } catch (e) {
        console.error(e);
        await this._swalKeepModalOpen({
          icon: 'error',
          title: window.langs('lang.label_04bf3181'),
          html: `<pre class="text-left whitespace-pre-wrap text-xs">${this._safeJSON(e?.response?.data || e?.message)}</pre>`,
          confirmButtonColor: '#ef4444',
        });
      } finally {
        this.testLoading.zoom = false;
      }
    },
    async loadProductCategoryFormList() {
      try {
        const tenantName = window.tenant?.tenant_name || window.location.pathname.split('/')[2];
        const list = await window.axios.get(`/api/backend/${tenantName}/product-main-categories?per_page=all`);
        // Extract array values and ignore the "version" key
        const rawData = list.data?.data || [];
        const itemsArray = Array.isArray(rawData)
          ? rawData
          : Object.values(rawData).filter((v) => typeof v === 'object' && v !== null);

        // Full label map (all types) to avoid showing raw IDs in UI fallbacks.
        this.allMainCategoryLabels = itemsArray.reduce((acc, item) => {
          if (!item) return acc;
          const id = item.id ?? item.product_main_category_id ?? item.productMainCategoryId ?? item.value ?? null;
          if (id == null) return acc;
          acc[id] = item.name ?? item.label ?? item.code ?? '';
          return acc;
        }, {});

        // Normalize to id => label map for <x-back::select-multi> (merged: product + dynamic_form)
        this.availableMainCategory = itemsArray.reduce((acc, item) => {
          if (!item) return acc;
          const id = item.id ?? item.product_main_category_id ?? item.productMainCategoryId ?? item.value ?? null;
          if (id == null) return acc;

          const label = item.name ?? item.label ?? item.code ?? String(id);

          acc[id] = label;
          return acc;
        }, {});
      } catch (e) {
        console.error('Failed to load product categories:', e);
      }
    },

    async loadDynamicFormList() {
      try {
        const tenantName = window.tenant?.tenant_name || window.location.pathname.split('/')[2];
        const res = await window.axios.get(`/api/backend/${tenantName}/product-main-categories?per_page=all`);
        const rawData = res.data?.data || [];
        const itemsArray = Array.isArray(rawData)
          ? rawData
          : Object.values(rawData).filter((v) => typeof v === 'object' && v !== null);
        this.availableMainForm = itemsArray.filter((item) => item && item.type === 'dynamic_form');
      } catch (e) {
        console.error('Failed to load dynamic forms:', e);
      }
    },

    get isUserLoad() {
      return window.UserPermissions?.some((p) => p.includes('(ユーザーマスタ)読み書き')) || false;
    },
  };
}
