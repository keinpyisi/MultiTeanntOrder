// resources/js/tenants/tabs/product_main_categories.js
export default async function ({ $alpine, axios, Swal, tenant, sleep, toNullOrInt, progress }) {
  const http = axios || window.axios;
  const tn = tenant?.tenant_name || window.tenant?.tenant_name;
  const swal = Swal || window.Swal;

  if (!http || !tn) {
    console.error('[product_main_categories] axios or tenant name not available');
    return;
  }

  // ---------- ensure reactive namespace ----------
  if (typeof $alpine.productMainCategories !== 'object' || $alpine.productMainCategories === null) {
    $alpine.productMainCategories = {};
  }
  const s = $alpine.productMainCategories;

  // ---------- base state (from original component) ----------
  Object.assign(s, {
    // UI state
    loading: s.loading ?? false,
    activeModal: s.activeModal ?? null, // 'add' | 'edit'
    isAddDialogOpen: s.isAddDialogOpen ?? false,
    isEditDialogOpen: s.isEditDialogOpen ?? false,
    isBlockingClose: s.isBlockingClose ?? false,
    __apiSuccess: s.__apiSuccess ?? false,

    // local loading props (for this tab)
    loadingMessage: s.loadingMessage ?? window.langs('lang.label_5f25c02f'),
    showProgress: s.showProgress ?? false,
    loadingProgress: s.loadingProgress ?? 0,

    // List / Filters / Pagination
    searchKeyword: s.searchKeyword ?? '',
    items: Array.isArray(s.items) ? s.items : [],
    selectedItem: s.selectedItem ?? null,
    availableWorkflows: Array.isArray(s.availableWorkflows) ? s.availableWorkflows : [],

    current_page: s.current_page ?? 1,
    last_page: s.last_page ?? 1,
    per_page: s.per_page ?? 0,
    totalCount: s.totalCount ?? 0,

    // ★ 追加: 表示範囲とパーセンテージを「素の数値」として保持
    showingFromValue: s.showingFromValue ?? 0,
    showingToValue: s.showingToValue ?? 0,
    percentShownValue: s.percentShownValue ?? 0,
    current_page_paginate: s.current_page_paginate ?? 1,
    last_page_paginate: s.last_page_paginate ?? 1,
    pageNumbers: Array.isArray(s.pageNumbers) ? s.pageNumbers : [],

    // Form
    form: {
      id: s.form?.id ?? null,
      name: s.form?.name ?? '',
      code: s.form?.code ?? '',
      description: s.form?.description ?? '',
      sort_order: Number(s.form?.sort_order ?? 0),
      is_active: s.form?.is_active ?? true,
      workflow_id: s.form?.workflow_id ?? null,
      import_to_expense: s.form?.import_to_expense ?? true,
    },

    formErrors: s.formErrors ?? {},
  });

  // ---------- computed-style getters ----------
  // (guard so we don't redefine if HMR / double init)
  const computedDefs = {};

  if (!Object.getOwnPropertyDescriptor(s, 'showingNow')) {
    computedDefs.showingNow = {
      get() {
        return Array.isArray(this.items) ? this.items.length : 0;
      },
    };
  }
  if (!Object.getOwnPropertyDescriptor(s, 'showingFrom')) {
    computedDefs.showingFrom = {
      get() {
        if (!this.totalCount || !this.per_page) return 0;
        return (this.current_page - 1) * this.per_page + (this.showingNow ? 1 : 0);
      },
    };
  }
  if (!Object.getOwnPropertyDescriptor(s, 'showingTo')) {
    computedDefs.showingTo = {
      get() {
        if (!this.totalCount || !this.per_page) return 0;
        return Math.min(this.current_page * this.per_page, this.totalCount);
      },
    };
  }
  if (!Object.getOwnPropertyDescriptor(s, 'percentShownSoFar')) {
    computedDefs.percentShownSoFar = {
      get() {
        if (!this.totalCount || !this.showingTo) return 0;
        const raw = (this.showingTo / this.totalCount) * 100;
        return Math.round(Math.min(Math.max(raw, 0), 100));
      },
    };
  }
  if (!Object.getOwnPropertyDescriptor(s, 'last_page_paginate')) {
    computedDefs.last_page_paginate = {
      get() {
        return this.last_page || 1;
      },
    };
  }
  if (!Object.getOwnPropertyDescriptor(s, 'current_page_paginate')) {
    computedDefs.current_page_paginate = {
      get() {
        return this.current_page || 1;
      },
    };
  }
  if (!Object.getOwnPropertyDescriptor(s, 'pageNumbers')) {
    computedDefs.pageNumbers = {
      get() {
        return Array.from({ length: this.last_page || 1 }, (_, i) => i + 1);
      },
    };
  }

  if (Object.keys(computedDefs).length > 0) {
    Object.defineProperties(s, computedDefs);
  }

  // ---------- helpers (from original) ----------
  function normalizeListResponse(res) {
    const body = res?.data || {};

    let items = [];

    // 1) Raw array
    if (Array.isArray(body)) {
      items = body;

      // 2) { data: [...] }
    } else if (Array.isArray(body.data)) {
      items = body.data;

      // 3) { data: { data: [...] } }
    } else if (Array.isArray(body?.data?.data)) {
      items = body.data.data;

      // 4) { data: { data: { "0": {...}, "1": {...}, ..., "version": 123 } } }
    } else if (body?.data?.data && typeof body.data.data === 'object') {
      const obj = body.data.data;
      items = Object.values(obj).filter(
        (v) => v && typeof v === 'object' && 'id' in v, // skip "version" etc
      );

      // 5) Fallback: { data: { "0": {...}, "1": {...}, ... } }
    } else if (body?.data && typeof body.data === 'object') {
      const obj = body.data;
      items = Object.values(obj).filter((v) => v && typeof v === 'object' && 'id' in v);
    }

    // ---- meta (current_page, last_page, etc.) ----
    const metaCandidate =
      body?.data && !Array.isArray(body.data)
        ? body.data
        : body?.meta && typeof body.meta === 'object'
          ? body.meta
          : body && typeof body === 'object' && !Array.isArray(body)
            ? body
            : {};

    const current_page = Number(metaCandidate?.current_page ?? metaCandidate?.page) || 1;
    const last_page = Number(metaCandidate?.last_page) || 1;
    const per_page = Number(metaCandidate?.per_page) || (Array.isArray(items) ? items.length : 0);
    const total = Number(metaCandidate?.total) || (Array.isArray(items) ? items.length : 0);

    return { items, current_page, last_page, per_page, total };
  }

  function toRow(raw) {
    if (!raw) return {};
    return {
      id: raw.id,
      name: raw.name ?? '',
      code: raw.code ?? '',
      description: raw.description ?? '',
      sort_order: Number(raw.sort_order ?? 0),
      is_active: Boolean(raw.is_active ?? true),
      created_at: raw.created_at ?? null,
      updated_at: raw.updated_at ?? null,
      workflow_id: raw.workflow_id ?? 0,
      workflow_name: raw?.workflow?.name ?? null,

      // ★ NEW: type + label for badge
      type: raw.type ?? null,
      type_label:
        raw.type === 'product'
          ? window.langs('lang.label_e8e5b702')
          : raw.type === 'dynamic_form'
            ? window.langs('lang.promotional_materials')
            : raw.type || '',

      // ★ Import to expense flag
      import_to_expense: Boolean(raw.import_to_expense ?? true),
    };
  }

  // ---------- form helpers ----------
  s.resetForm = function resetForm() {
    this.form = {
      id: null,
      name: '',
      code: '',
      description: '',
      sort_order: 0,
      is_active: true,
      workflow_id: null,
      type: 'product',
      import_to_expense: true,
    };
    this.formErrors = {};
  };

  s.fillFormFromRow = function fillFormFromRow(row) {
    //console.log('[PMC] fillFormFromRow - row.import_to_expense:', row.import_to_expense);
    this.form = {
      id: row.id,
      name: row.name ?? '',
      code: row.code ?? '',
      description: row.description ?? '',
      sort_order: Number(row.sort_order ?? 0),
      is_active: Boolean(row.is_active ?? true),
      workflow_id: Number(row.workflow_id ?? 0),
      type: row.type ?? 'product',
      import_to_expense: Boolean(row.import_to_expense ?? true),
    };
    //console.log('[PMC] fillFormFromRow - this.form.import_to_expense:', this.form.import_to_expense);
    this.formErrors = {};
  };

  // ---------- modal helpers ----------
  s._resetAllModals = function _resetAllModals() {
    this.isAddDialogOpen = false;
    this.isEditDialogOpen = false;
    this.formErrors = {};
    this.activeModal = null;
  };

  s._clearTransientState = function _clearTransientState() {
    this.formErrors = {};
    this.selectedItem = null;
    this.__apiSuccess = false;
    this.isBlockingClose = false;
  };

  s.__reopenModal = function __reopenModal(modalKey) {
    const reopen = () => {
      this[modalKey] = true;
    };
    $alpine.$nextTick?.(() => {
      requestAnimationFrame(() => {
        reopen();
        setTimeout(reopen, 0);
      });
    });
  };

  function setupModalWatchers() {
    // Add dialog
    $alpine.$watch?.('productMainCategories.isAddDialogOpen', (open) => {
      if (!open && s.isBlockingClose) {
        s.isAddDialogOpen = true;
        return;
      }
      if (!open) {
        if (s.__apiSuccess) {
          s.resetForm();
          s.formErrors = {};
        }
        s.__apiSuccess = false;
      } else {
        $alpine.$nextTick?.(() => $alpine.$refs?.firstAddField?.focus?.());
      }
    });

    // Edit dialog
    $alpine.$watch?.('productMainCategories.isEditDialogOpen', (open) => {
      if (!open && s.isBlockingClose) {
        s.isEditDialogOpen = true;
        return;
      }
      if (!open) {
        if (s.__apiSuccess) {
          s.resetForm();
          s.formErrors = {};
          s.selectedItem = null;
        }
        s.__apiSuccess = false;
      } else {
        $alpine.$nextTick?.(() => $alpine.$refs?.firstEditField?.focus?.());
      }
    });
  }

  // ---------- CRUD: list ----------
  s.loadList = async function loadList(page = 1) {
    this.loading = true;
    this.showProgress = true;
    this.loadingProgress = 10;

    try {
      const res = await http.get(`/api/backend/${tn}/product-main-categories`, {
        params: {
          page,
          search: this.searchKeyword || '',
        },
      });

      const { items, current_page, last_page, per_page, total } = normalizeListResponse(res);
      //console.log('[PMC] loadList - first raw item:', items?.[0]);
      this.items = (items || []).map(toRow);
      //console.log('[PMC] loadList - first mapped row:', this.items?.[0]);
      this.current_page = current_page || page;
      this.last_page = last_page || 1;
      this.per_page = per_page || (this.items?.length ?? 0);
      this.totalCount = total || (this.items?.length ?? 0);

      this.current_page_paginate = this.current_page;
      this.last_page_paginate = this.last_page;
      this.pageNumbers = Array.from({ length: this.last_page }, (_, i) => i + 1);

      this.loadingProgress = 100;
    } catch (e) {
      console.error('Failed to load product main categories:', e);
      await swal?.fire(window.langs('lang.error_title'), window.langs('lang.label_d9b3542d'), 'error');
    } finally {
      this.loading = false;
      setTimeout(() => {
        this.showProgress = false;
        this.loadingProgress = 0;
      }, 300);
    }
  };

  s.changePage = function changePage(page) {
    const target = Number(page) || 1;
    const max = this.last_page || 1;
    const safe = Math.min(Math.max(target, 1), max);

    if (safe === this.current_page) return;

    this.current_page = safe;
    this.current_page_paginate = safe;

    this.loadList(safe);
  };

  s.clear = async function clear() {
    this.searchKeyword = '';
    this.current_page = 1;
    await this.loadList(1);
  };

  // ---------- CRUD: fetch one ----------
  s.fetchItem = async function fetchItem(id) {
    if (!id) return;
    try {
      const res = await http.get(`/api/backend/${tn}/product-main-categories/${id}`);
      const data = res?.data?.data ?? res?.data ?? null;
      if (!data) {
        throw new Error('Empty response');
      }
      const row = toRow(data);
      this.selectedItem = row;
      this.fillFormFromRow(row);
      this.isEditDialogOpen = true;
      this.activeModal = 'edit';
    } catch (error) {
      console.error(window.langs('lang.label_3b479f3d'), error);
      await swal?.fire(window.langs('lang.error_title'), window.langs('lang.label_ddfa9c27'), 'error');
    }
  };

  // ---------- CRUD: create ----------
  s.createItem = async function createItem() {
    this.__apiSuccess = false;
    this.formErrors = {};

    try {
      const payload = {
        name: this.form.name,
        code: this.form.code || null,
        description: this.form.description || null,
        sort_order: Number(this.form.sort_order ?? 0),
        is_active: !!this.form.is_active,
        workflow_id: this.form.workflow_id ?? null,
        type: this.form.type_data ?? 'product',
        import_to_expense: !!this.form.import_to_expense,
      };
      //console.log('[PMC] createItem - payload:', payload);

      await http.post(`/api/backend/${tn}/product-main-categories`, payload);

      // sidebar cache clear
      localStorage.clear();

      this.__apiSuccess = true;
      await swal?.fire(window.langs('lang.label_0efa980a'), window.langs('lang.label_36fad5f5'), 'success');
      this.isAddDialogOpen = false;
      await this.loadList(this.current_page);
    } catch (error) {
      await this._handleCrudError(error, 'add');
    }
  };

  // ---------- CRUD: update ----------
  s.updateItem = async function updateItem() {
    if (!this.selectedItem?.id) return;

    this.__apiSuccess = false;
    this.formErrors = {};

    try {
      const payload = {
        name: this.form.name,
        code: this.form.code || null,
        description: this.form.description || null,
        sort_order: Number(this.form.sort_order ?? 0),
        is_active: !!this.form.is_active,
        workflow_id: this.form.workflow_id ?? null,
        type: this.form.type_data ?? 'product',
        import_to_expense: !!this.form.import_to_expense,
      };
      //console.log('[PMC] updateItem - payload:', payload);

      await http.put(`/api/backend/${tn}/product-main-categories/${this.selectedItem.id}`, payload);

      localStorage.clear();

      if (this.showingNow === 1 && this.current_page > 1) {
        await this.loadList(this.current_page - 1);
      } else {
        await this.loadList(this.current_page);
      }

      this.__apiSuccess = true;
      await swal?.fire(window.langs('lang.label_5cd7afcf'), window.langs('lang.label_d3a2fe4e'), 'success');
      this.isEditDialogOpen = false;
    } catch (error) {
      await this._handleCrudError(error, 'edit');
    }
  };

  // ---------- CRUD: delete ----------
  s.deleteItem = async function deleteItem(id) {
    if (!id) return;

    const result = await swal?.fire({
      title: window.langs('lang.label_1f7282ec'),
      text: window.langs('lang.action_cannot_be_undone'),
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: window.langs('lang.label_ac196b19'),
      cancelButtonText: window.langs('lang.cancel'),
      customClass: {
        confirmButton: window.Theme?.btnDanger || 'bg-red-600 text-white px-4 py-2 rounded-md',
        cancelButton: window.Theme?.btnGhost || '',
      },
    });

    if (!result?.isConfirmed) return;

    try {
      await http.delete(`/api/backend/${tn}/product-main-categories/${id}`);

      await swal?.fire(window.langs('lang.label_30830320'), window.langs('lang.label_45b292de'), 'success');

      const cacheKey = `sidebar:main_categories:${tn || ''}`;
      if (localStorage.getItem(cacheKey)) {
        localStorage.removeItem(cacheKey);
      }

      if (this.showingNow === 1 && this.current_page > 1) {
        await this.loadList(this.current_page - 1);
      } else {
        await this.loadList(this.current_page);
      }
    } catch (error) {
      console.error(window.langs('lang.label_ffec6770'), error);
      await swal?.fire(window.langs('lang.error_title'), window.langs('lang.label_acd6fc68'), 'error');
    }
  };

  // ---------- common CRUD error handler ----------
  s._handleCrudError = async function _handleCrudError(error, mode) {
    this.__apiSuccess = false;

    const fire = (opts) => {
      this.isBlockingClose = true;
      return swal
        ?.fire({
          allowEscapeKey: false,
          allowOutsideClick: false,
          returnFocus: false,
          ...opts,
          didClose: () => {
            setTimeout(() => {
              this.isBlockingClose = false;
            }, 0);

            if (!this.isAddDialogOpen && !this.__apiSuccess && mode === 'add') {
              this.__reopenModal('isAddDialogOpen');
            }
            if (!this.isEditDialogOpen && !this.__apiSuccess && mode === 'edit' && this.selectedItem) {
              this.__reopenModal('isEditDialogOpen');
            }
          },
        })
        .finally(() => {
          this.isBlockingClose = false;
        });
    };

    if (error?.response?.status === 422) {
      this.formErrors = {};
      const errs = error.response.data?.formattedErrors || error.response.data?.errors || {};
      for (const key in errs) {
        const val = errs[key];
        if (typeof val === 'string') this.formErrors[key] = val;
        else if (Array.isArray(val)) this.formErrors[key] = val[0] ?? '';
        else if (val && typeof val === 'object' && val.message) this.formErrors[key] = String(val.message);
      }

      const html = Object.values(this.formErrors)
        .map((m) => String(m))
        .join('<br>');

      await fire({
        icon: 'error',
        title: window.langs('lang.input_error'),
        html,
        confirmButtonText: 'はい',
      });
    } else {
      const msg = error?.response?.data?.message || window.langs('lang.label_a8c02f2d');
      console.error('CRUD error:', error);
      await fire({
        icon: 'error',
        title: window.langs('lang.error_title'),
        text: msg,
      });
    }
  };

  // ---------- modal open/close (for Blade x-on) ----------
  s.openAddModal = function openAddModal() {
    this._resetAllModals();
    this.resetForm();
    this.selectedItem = null;
    this.isAddDialogOpen = true;
    this.activeModal = 'add';
    $alpine.$nextTick?.(() => $alpine.$refs?.firstAddField?.focus?.());
  };

  s.openEditModal = async function openEditModal(id) {
    this._resetAllModals();
    this.resetForm();
    this.formErrors = {};
    await this.fetchItem(id);
  };

  s.closeAddModal = function closeAddModal() {
    if (this.isBlockingClose) return;
    this.isAddDialogOpen = false;
    this.activeModal = null;
    this._clearTransientState();
  };

  s.closeEditModal = function closeEditModal() {
    if (this.isBlockingClose) return;
    this.isEditDialogOpen = false;
    this.activeModal = null;
    this._clearTransientState();
  };

  // ---------- workflows ----------
  s.loadWorkflows = async function loadWorkflows() {
    try {
      const { data } = await http.get(`/api/backend/${tn}/workflows`);
      const payload = data?.data || data || [];
      const rawList = Array.isArray(payload) ? payload : payload.data || [];
      this.availableWorkflows = rawList.map((wf) => ({ ...wf }));
    } catch (e) {
      console.error('Failed to load workflows', e);
      await swal?.fire(window.langs('lang.error_title'), window.langs('lang.label_a6ec3f61'), 'error');
    }
  };

  // ---------- expose root-level aliases ----------
  // This avoids Alpine errors when Blade / partials still
  // reference bare names like "searchKeyword", "totalCount" etc.
  // （Blade を productMainCategories.xxx に全部直したら、この alias 部分は削除してもOK）
  const aliasMap = {
    // list / filter
    searchKeyword: 'searchKeyword',
    items: 'items',
    loading: 'loading',

    // metrics
    totalCount: 'totalCount',
    showingFrom: 'showingFrom',
    showingTo: 'showingTo',
    percentShownSoFar: 'percentShownSoFar',

    // pagination
    current_page: 'current_page',
    last_page_paginate: 'last_page_paginate',
    current_page_paginate: 'current_page_paginate',

    // modals
    isAddDialogOpen: 'isAddDialogOpen',
    isEditDialogOpen: 'isEditDialogOpen',

    // methods
    changePage: 'changePage',
    clear: 'clear',
    openAddModal: 'openAddModal',
    openEditModal: 'openEditModal',
    closeAddModal: 'closeAddModal',
    closeEditModal: 'closeEditModal',
  };

  Object.entries(aliasMap).forEach(([rootKey, sKey]) => {
    if (!Object.prototype.hasOwnProperty.call($alpine, rootKey)) {
      Object.defineProperty($alpine, rootKey, {
        get() {
          return s[sKey];
        },
        set(v) {
          // don't try to write to pure computed props
          if (Object.getOwnPropertyDescriptor(s, sKey)?.get && !Object.getOwnPropertyDescriptor(s, sKey)?.set) {
            return;
          }
          s[sKey] = v;
        },
        configurable: true,
        enumerable: true,
      });
    }
  });

  // ---------- wire watchers ----------
  setupModalWatchers();

  // ---------- initial load for tab (parallel for faster load) ----------
  progress?.(10, window.langs('lang.label_3259cc4c'));
  await Promise.all([s.loadWorkflows(), s.loadList(1)]);
  progress?.(60, window.langs('lang.label_8ebf7298'));
}
