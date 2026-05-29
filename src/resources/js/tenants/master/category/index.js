import '../../bootstrap'; // ← relative to index.js location

export function init() {
  // your initialization logic (if any)
}

export default function master_categories_index() {
  return {
    // ─── UI state ───────────────────────────────────────────────────────────
    activeModal: 'global_loading',
    isAddDialogOpen: false,
    isEditDialogOpen: false,
    isCsvImportOpen: false,
    isCsvConfirmOpen: false,
    isBlockingClose: false,
    __apiSuccess: false,
    loading: false,

    // global loader for this page
    loadingMessage: '',
    showProgress: false,
    loadingProgress: 0,
    loadingStartTime: null,
    loadingTimer: null,
    loadingTime: 0,

    // ─── Data / filters ─────────────────────────────────────────────────────
    searchKeyword: '',
    selectedCategory: 'all',
    categories: [],
    availableCategories: [],
    availableMainCategories: [],
    totalCat: [],

    // ─── Pagination ─────────────────────────────────────────────────────────
    current_page: 1,
    last_page: 1,
    last_page_paginate: 1,
    per_page: 0,

    // ─── Forms / errors ─────────────────────────────────────────────────────
    formErrors: {},
    form: {
      category_name: '',
      category_cd: '',
      parent_cat_id: '',
      child_cat_id: '',
      category_type: '',
      note: '',
      product_main_category_id: '', // ★ メインカテゴリ
      visibility_flag: 'all',
      display_order: 0,
    },

    // ─── CSV ────────────────────────────────────────────────────────────────
    csvImportFile: null,
    csvImportLoading: false,
    csvImportMessage: '',
    csvImportSuccess: false,
    csvImportSummary: null,
    csvImportErrors: {},
    csvExportLoading: false,

    // preview payload + details
    csvPreview: null, // { preview, requires_confirm, overwrite_details, summary, skipped_details }
    overwriteDetails: [], // rows that would overwrite in preview

    // 件数UI
    totalCount: 0, // APIの total（無ければ items.length）
    pageSize: 0, // APIの per_page（無ければ items.length）
    get showingNow() {
      return Array.isArray(this.categories) ? this.categories.length : 0;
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

    // ─── Helpers ────────────────────────────────────────────────────────────
    getParentTypeName(pid) {
      if (!pid) return null;
      const parent = (this.totalCat || []).find((c) => String(c.category_id) === String(pid));
      if (!parent) return null;

      // If already NAME
      if (parent.category_type && window.categoryTypes?.[parent.category_type]) return parent.category_type;

      // LABEL → NAME
      if (parent.category_type) {
        const found = Object.entries(window.categoryTypes || {}).find(([, label]) => label === parent.category_type);
        if (found) return found[0];
      }
      return null;
    },

    normalizeListResponse(res) {
      const body = res?.data;
      // items
      let items = [];
      if (Array.isArray(body)) items = body;
      else if (Array.isArray(body?.data)) items = body.data;
      else if (Array.isArray(body?.data?.data)) items = body.data.data;
      else items = [];

      // meta-ish
      const metaCandidate =
        body?.data && !Array.isArray(body.data)
          ? body.data
          : body?.meta && typeof body.meta === 'object'
            ? body.meta
            : body && typeof body === 'object' && !Array.isArray(body)
              ? body
              : {};

      const current_page = Number(metaCandidate?.current_page) || 1;
      const last_page = Number(metaCandidate?.last_page) || 1;
      const per_page = Number(metaCandidate?.per_page) || (Array.isArray(items) ? items.length : 0);
      const total = Number(metaCandidate?.total) || (Array.isArray(items) ? items.length : 0);

      return { items, current_page, last_page, per_page, total };
    },

    toEnumName(value) {
      if (!value) return '';
      if (window.categoryTypes?.[value]) return value; // already NAME
      const entry = Object.entries(window.categoryTypes || {}).find(([, label]) => label === value);
      return entry ? entry[0] : value;
    },

    getInheritedTypeNameFromRelations(category) {
      const rels = Array.isArray(category?.relations) ? category.relations : [];
      for (const r of rels) {
        const p = r?.parent;
        if (p?.category_type) {
          const name = this.toEnumName(p.category_type);
          if (name) return name;
        }
      }
      return '';
    },

    toCategoryRow(category) {
      const parents = [];
      const children = [];

      if (Array.isArray(category?.relations)) {
        for (const r of category.relations) {
          if (r?.parent) parents.push(r.parent);
          if (r?.child) children.push(r.child);
        }
      }

      let typeName = this.toEnumName(category?.category_type ?? '');
      if (!typeName) typeName = this.getInheritedTypeNameFromRelations(category);

      return {
        category_cd: category?.category_cd ?? '',
        category_id: category?.category_id,
        category_name: category?.category_name ?? '',
        note: category?.note ?? '',
        category_type: typeName,
        category_type_label: window.categoryTypes?.[typeName] ?? '',
        relations: category?.relations ?? [],
        parents,
        children,
        main_category_name: category?.main_category?.name ?? '',
        visibility_flag: category?.visibility ?? 'all',
        display_order: category?.display_order ?? 0,
      };
    },

    // ─── Lifecycle ──────────────────────────────────────────────────────────
    async init() {
      this.setupModalWatchers();

      // Loader (cosmetic)
      this.loading = true;
      this.loadingMessage = window.langs('lang.label_d9416732');
      this.showProgress = true;
      this.loadingProgress = 0;

      const loaderTimeout = setTimeout(() => {
        this.activeModal = 'global_loading';
        this.loadingStartTime = Date.now();
        this.loadingTimer = setInterval(() => {
          this.loadingTime = Math.floor((Date.now() - this.loadingStartTime) / 1000);
        }, 1000);
      }, 300);

      try {
        const results = await Promise.allSettled([
          this.loadMainCategory().then(() => {
            this.loadingMessage = window.langs('lang.label_b3f72834');
            this.loadingProgress = 40;
          }),
          this.fetchAllCategories().then(() => {
            this.loadingMessage = window.langs('lang.label_0096d61f');
            this.loadingProgress = 50;
          }),
          this.loadCategories(1).then(() => {
            this.loadingProgress = 90;
          }),
        ]);

        results.forEach((r, i) => {
          if (r.status === 'rejected') console.error(`タスク ${i} が失敗しました:`, r.reason);
        });

        const allSucceeded = results.every((r) => r.status === 'fulfilled');
        const elapsedTime = Date.now() - (this.loadingStartTime || Date.now());
        const remainingTime = Math.max(0, 500 - elapsedTime);
        if (remainingTime > 0) await new Promise((resolve) => setTimeout(resolve, remainingTime));

        this.loadingProgress = 100;
        this.loadingMessage = window.langs('lang.label_44002f29');
        await new Promise((resolve) => setTimeout(resolve, 200));
        this.activeModal = allSucceeded ? null : 'global_error';
      } catch (error) {
        console.error(window.langs('lang.label_365ba15c'), error);
        this.activeModal = 'global_error';
      } finally {
        clearTimeout(loaderTimeout);
        clearInterval(this.loadingTimer);
        this.loading = false;
        this.loadingTime = 0;
        setTimeout(() => {
          this.showProgress = false;
          this.loadingProgress = 0;
        }, 300);
      }
    },

    // ─── Loaders ───────────────────────────────────────────────────────────
    async fetchAllCategories() {
      try {
        const res = await window.axios.get(`/api/backend/${tenant.tenant_name}/categories`, {
          params: { per_page: 'all', sort_by: 'category_id', sort_order: 'asc' },
        });
        const { items } = this.normalizeListResponse(res);
        this.totalCat = items.map(this.toCategoryRow, this);
      } catch (e) {
        console.error('fetchAllCategories failed:', e);
        this.totalCat = [];
      }
    },

    async loadCategories(page = 1) {
      this.loading = true;
      this.categories = [];
      try {
        const res = await window.axios.get(`/api/backend/${tenant.tenant_name}/categories`, {
          params: { page, keyword: this.searchKeyword },
        });
        const { items, current_page, last_page, per_page, total } = this.normalizeListResponse(res);
        this.availableCategories = items.map((c) => this.toCategoryRow(c));
        this.categories = items.map(this.toCategoryRow, this);
        this.current_page = current_page || page;
        this.last_page_paginate = last_page || 1;
        this.per_page = per_page || (this.categories?.length ?? 0);
        this.pageSize = this.per_page;
        this.totalCount = Number(total) || (this.categories?.length ?? 0);
      } catch (e) {
        console.error('loadCategories failed:', e);
        this.current_page = 1;
        this.last_page = 1;
        this.per_page = 0;
      } finally {
        this.loading = false;
      }
    },

    // ─── Computeds ─────────────────────────────────────────────────────────
    get pageNumbers() {
      return Array.from({ length: this.last_page_paginate }, (_, i) => i + 1);
    },

    // ─── CRUD ──────────────────────────────────────────────────────────────
    async addCategory() {
      try {
        const inheritedName = this.getParentTypeName(this.form.parent_cat_id);
        const category_type_name = inheritedName ?? (this.form.category_type || '');
        const cleanForm = {
          ...this.form,
          parent_cat_id: this.form.parent_cat_id ? Number(this.form.parent_cat_id) : null,
          child_cat_id: this.form.child_cat_id ? Number(this.form.child_cat_id) : null,
          category_type: category_type_name,
          product_main_category_id: this.form.product_main_category_id
            ? Number(this.form.product_main_category_id)
            : null,
          visibility_flag: this.form.visibility_flag || 'all',
        };

        await window.axios.post(`/api/backend/${tenant.tenant_name}/categories`, cleanForm);

        this.__apiSuccess = true;
        await window.Swal.fire(window.langs('lang.label_0efa980a'), window.langs('lang.label_4b39b3c0'), 'success');
        this.isAddDialogOpen = false;
        this.resetForm();
        this.totalCount += 1;
        await this.loadCategories(this.current_page);
      } catch (error) {
        this.__apiSuccess = false;
        const fire = (opts) => {
          this.isBlockingClose = true;
          return window.Swal.fire({
            allowEscapeKey: false,
            allowOutsideClick: false,
            returnFocus: false,
            ...opts,
            didClose: () => {
              setTimeout(() => {
                this.isBlockingClose = false;
              }, 0);
              if (!this.isAddDialogOpen && !this.__apiSuccess) this.__reopenModal('isAddDialogOpen');
              if (!this.isEditDialogOpen && !this.__apiSuccess && this.selectedCategory)
                this.__reopenModal('isEditDialogOpen');
            },
          }).finally(() => {
            this.isBlockingClose = false;
          });
        };

        if (error.response?.status === 422) {
          this.formErrors = { category_name: null, category_cd: null, parent_cat_id: null, child_cat_id: null };
          const errors = error.response.data.formattedErrors || {};
          for (const key in errors) if (key in this.formErrors) this.formErrors[key] = errors[key].message;
          await fire({
            icon: 'error',
            title: window.Lang.input_error,
            html: Object.values(errors)
              .map((e) => e.message)
              .join('<br>'),
            confirmButtonText: 'はい',
          });
        } else {
          const errorMsg = error.response?.data?.message || window.Lang.unexpected_error;
          await fire({
            icon: 'error',
            title: window.Lang.error_title,
            text: errorMsg,
            confirmButtonText: window.Lang.yes,
          });
          console.error('Error details:', error);
        }
      }
    },

    async editCategory(catId) {
      try {
        this.resetForm();
        this.formErrors = {};

        const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/categories/${catId}`);
        const category = response.data?.data ?? response.data;

        const parents = [];
        const children = [];
        if (Array.isArray(category?.relations)) {
          for (const r of category.relations) {
            if (r.parent) parents.push(r.parent);
            if (r.child) children.push(r.child);
          }
        }

        this.form = {
          category_name: category?.category_name ?? '',
          category_cd: category?.category_cd ?? '',
          parent_cat_id: parents[0]?.category_id ?? '',
          child_cat_id: children[0]?.category_id ?? '',
          note: category?.note ?? '',
          category_type: (() => {
            const t = category?.category_type ?? '';
            if (t && window.categoryTypes?.[t]) return t;
            const rev = Object.entries(window.categoryTypes || {}).find(([, label]) => label === t);
            return rev ? rev[0] : '';
          })(),
          // 編集時も親があればサーバで上書きされるので、ここはそのままセットだけしておく
          product_main_category_id: category?.product_main_category_id ?? '',
          visibility_flag: category?.visibility ?? 'all',
          display_order: category?.display_order ?? 0,
        };

        this.selectedCategory = category;
        this.isEditDialogOpen = true;
      } catch (error) {
        console.error(window.langs('lang.label_485bde52'), error);
        window.Swal.fire(
          window.Lang.error_title,
          window.Lang.fetch_failed.replace(':name', window.langs('lang.label_3a61e8f0')),
          'error',
        );
      }
    },

    async updateCategory() {
      try {
        const cleanForm = {
          ...this.form,
          parent_cat_id: this.form.parent_cat_id ? Number(this.form.parent_cat_id) : null,
          child_cat_id: this.form.child_cat_id ? Number(this.form.child_cat_id) : null,
          product_main_category_id: this.form.product_main_category_id
            ? Number(this.form.product_main_category_id)
            : null,
          visibility_flag: this.form.visibility_flag || 'all',
        };

        await window.axios.put(
          `/api/backend/${tenant.tenant_name}/categories/${this.selectedCategory.category_id}`,
          cleanForm,
        );

        this.__apiSuccess = true;
        await window.Swal.fire(window.langs('lang.label_5cd7afcf'), window.langs('lang.label_f3012f5d'), 'success');
        this.isEditDialogOpen = false;
        this.resetForm();
        this.loadCategories(this.current_page);
      } catch (error) {
        this.__apiSuccess = false;

        const fire = (opts) => {
          this.isBlockingClose = true;
          return window.Swal.fire({
            allowEscapeKey: false,
            allowOutsideClick: false,
            returnFocus: false,
            ...opts,
            didClose: () => {
              setTimeout(() => {
                this.isBlockingClose = false;
              }, 0);
              if (!this.isAddDialogOpen && !this.__apiSuccess) this.__reopenModal('isAddDialogOpen');
              if (!this.isEditDialogOpen && !this.__apiSuccess && this.selectedCategory)
                this.__reopenModal('isEditDialogOpen');
            },
          }).finally(() => {
            this.isBlockingClose = false;
          });
        };

        if (error.response?.status === 422) {
          this.formErrors = {};
          const errors = error.response.data.formattedErrors || {};
          for (const key in errors) this.formErrors[key] = errors[key].message;
          await fire({
            icon: 'error',
            title: window.Lang.input_error,
            html: Object.values(errors)
              .map((e) => e.message)
              .join('<br>'),
            confirmButtonText: 'はい',
          });
        } else {
          await fire({
            icon: 'error',
            title: window.Lang.update_error,
            text: error.response?.data?.message || window.Lang.unexpected_error,
          });
          console.error(window.langs('lang.label_bbbc2bf1'), error);
        }
      }
    },

    async deleteCategory(catId) {
      const result = await window.Swal.fire({
        title: window.Lang.delete_question2,
        text: window.Lang.action_cannot_be_undone,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: window.Theme?.btnDanger || '#dc2626',
        confirmButtonText: window.Lang.yes_delete,
        cancelButtonText: window.Lang.cancel,
      });

      if (result.isConfirmed) {
        try {
          await window.axios.post(`/api/backend/${tenant.tenant_name}/categories/${catId}`, { _method: 'DELETE' });
          this.categories = this.categories.filter((u) => u.category_id !== catId);
          this.totalCount = Math.max(0, this.totalCount - 1);

          if (this.showingNow === 0 && this.current_page > 1) {
            await this.loadCategories(this.current_page - 1);
          } else {
            await this.loadCategories(this.current_page);
          }

          await window.Swal.fire(window.langs('lang.label_30830320'), window.langs('lang.label_ca8c7963'), 'success');
        } catch (error) {
          console.error(window.langs('lang.label_6ea76400'), error);
          window.Swal.fire(
            window.Lang.error_title,
            window.Lang.delete_failed.replace(':name', window.langs('lang.categories')),
            'error',
          );
        }
      }
    },

    // ─── CSV Import (Preview → Confirm → Commit) ───────────────────────────
    async submitCsvImport() {
      this.csvImportLoading = true;
      this.csvImportMessage = '';
      this.csvImportErrors = {};
      this.csvImportSuccess = null;

      if (!this.csvImportFile) {
        this.csvImportMessage = window.Lang.select_file;
        this.csvImportSuccess = 'validation_error';
        this.csvImportLoading = false;
        return;
      }

      try {
        const formData = new FormData();
        formData.append('import', this.csvImportFile, this.csvImportFile.name);

        // (1) PREVIEW
        const previewRes = await window.axios.post(
          `/api/backend/${tenant.tenant_name}/category/import_category`,
          formData,
          { params: { preview: 1 }, headers: { 'Content-Type': 'multipart/form-data' } },
        );

        const previewBody = previewRes?.data?.data;

        if (!previewBody || previewBody.preview !== true) {
          this.csvImportLoading = false;
          await window.Swal.fire(window.Lang.error_title, 'Preview response invalid. Import cancelled.', 'error');
          this.resetCsvModal();
          return;
        }

        this.csvPreview = previewBody;
        this.overwriteDetails = previewBody.overwrite_details || [];
        const overwroteCount = previewBody?.summary?.overwrote || 0;

        if (overwroteCount === 0) {
          await this._finalizeCsvImport(formData);
          this.resetCsvModal();
          return;
        }

        this.isCsvConfirmOpen = true;
      } catch (error) {
        this._handleCsvImportError(error);
      } finally {
        this.csvImportLoading = false;
      }
    },

    async confirmCsvImport() {
      if (!this.csvImportFile) return;
      this.csvImportLoading = true;
      try {
        const formData = new FormData();
        formData.append('import', this.csvImportFile, this.csvImportFile.name);

        await this._finalizeCsvImport(formData);
        this.isCsvConfirmOpen = false;
      } catch (error) {
        this._handleCsvImportError(error);
      } finally {
        this.csvImportLoading = false;
      }
    },

    async _finalizeCsvImport(formData) {
      try {
        const res = await window.axios.post(`/api/backend/${tenant.tenant_name}/category/import_category`, formData, {
          headers: { 'Content-Type': 'multipart/form-data' },
        });

        this.csvImportMessage = window.Lang.import_success;
        this.csvImportSuccess = true;
        this.csvImportSummary = res?.data?.data?.summary || res?.data?.summary || null;
        await this.loadCategories(this.current_page);

        await window.Swal.fire(window.langs('lang.label_6b2dfe06'), window.langs('lang.label_f00ec0a3'), 'success');
        this.resetCsvModal();
      } catch (error) {
        this._handleCsvImportError(error);
      } finally {
        this.csvImportLoading = false;
      }
    },

    _handleCsvImportError(error) {
      const status = error?.response?.status;
      if (status === 422) {
        const payload = error?.response?.data;
        const core = payload?.data ?? {};
        const rawTop = payload?.formattedErrors ?? payload?.errors ?? null;
        const rawData = core?.formattedErrors ?? core?.errors ?? null;
        const raw = rawTop || rawData || {};
        const normalized = Object.entries(raw).reduce((acc, [field, v]) => {
          if (Array.isArray(v)) acc[field] = v;
          else if (v && typeof v === 'object') {
            if ('message' in v && v.message) acc[field] = [String(v.message)];
            else acc[field] = Object.values(v).map(String).filter(Boolean);
            if (!acc[field].length) acc[field] = [window.langs('lang.label_9e7b8af2')];
          } else if (typeof v === 'string') acc[field] = [v];
          else if (v != null) acc[field] = [String(v)];
          else acc[field] = [window.langs('lang.label_9e7b8af2')];
          return acc;
        }, {});
        const firstField = Object.keys(normalized)[0];
        const firstMsg = firstField ? normalized[firstField][0] : null;
        const headline =
          payload?.message ||
          core?.message ||
          firstMsg ||
          window.Lang?.input_error ||
          window.langs('lang.label_f2eefea3');

        this.csvImportMessage = headline;
        this.csvImportErrors = normalized;
        this.csvImportSuccess = 'validation_error';
      } else {
        this.csvImportMessage = window.Lang.import_failed;
        this.csvImportSuccess = false;
      }
    },

    async downloadCsv() {
      try {
        this.csvExportLoading = true;
        const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/category/export-csv`, {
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
        if (error.code === 'ECONNABORTED' || error.message?.includes('timeout')) {
          window.Swal.fire(window.Lang.error_title, window.langs('export.text_060'), 'error');
        } else {
          console.error(window.Lang.export_failed.replace(':name', 'CSV'), error);
          window.Swal.fire(window.Lang.error_title, window.Lang.export_failed.replace(':name', 'CSV'), 'error');
        }
      } finally {
        this.csvExportLoading = false;
      }
    },

    // ─── Modal helpers/watchers ────────────────────────────────────────────
    resetForm() {
      this.form = {
        category_name: '',
        category_cd: '',
        parent_cat_id: '',
        child_cat_id: '',
        category_type: '',
        note: '',
        product_main_category_id: '',
        visibility_flag: 'all',
        display_order: 0,
      };
      this.formErrors = {
        category_name: null,
        category_cd: null,
        parent_cat_id: null,
        child_cat_id: null,
        category_type: null,
        note: null,
        product_main_category_id: null,
      };
    },

    openAddModal() {
      this._resetAllModals();
      this.resetForm();
      this.selectedCategory = null;
      this.isAddDialogOpen = true;
      this.$nextTick(() => this.$refs?.firstAddField?.focus?.());
    },

    openEditModal(catId) {
      this._resetAllModals();
      this.resetForm();
      this.formErrors = {};
      this.editCategory(catId);
    },

    closeAddModal() {
      if (this.isBlockingClose) return;
      this.isAddDialogOpen = false;
      this._clearTransientState();
    },

    closeEditModal() {
      if (this.isBlockingClose) return;
      this.isEditDialogOpen = false;
      this._clearTransientState();
    },

    __reopenModal(modalKey) {
      const reopen = () => {
        this[modalKey] = true;
      };
      this.$nextTick(() => {
        requestAnimationFrame(() => {
          reopen();
          setTimeout(reopen, 0);
        });
      });
    },

    _resetAllModals() {
      this.isAddDialogOpen = false;
      this.isEditDialogOpen = false;
      this.isCsvImportOpen = false;
      this.isCsvConfirmOpen = false;
      this.formErrors = {};
    },

    _clearTransientState() {
      this.formErrors = {};
      this.selectedCategory = null;
      this.activeModal = null;
    },

    setupModalWatchers() {
      this.$watch('isAddDialogOpen', (open) => {
        if (!open && this.isBlockingClose) {
          this.isAddDialogOpen = true;
          return;
        }
        if (!open) {
          if (this.__apiSuccess) {
            this.resetForm();
            this.formErrors = {};
          }
          this.__apiSuccess = false;
        } else {
          this.$nextTick(() => this.$refs?.firstAddField?.focus?.());
        }
      });

      this.$watch('isEditDialogOpen', (open) => {
        if (!open && this.isBlockingClose) {
          this.isEditDialogOpen = true;
          return;
        }
        if (!open) {
          if (this.__apiSuccess) {
            this.resetForm();
            this.formErrors = {};
            this.selectedCategory = null;
          }
          this.__apiSuccess = false;
        } else {
          this.$nextTick(() => this.$refs?.firstEditField?.focus?.());
        }
      });
      this.$watch('form.parent_cat_id', (pid) => {
        if (!pid) return;

        const parent = (this.totalCat || []).find((c) => String(c.category_id) === String(pid));
        if (parent?.visibility) {
          this.form.visibility_flag = parent.visibility; // ✅ inherit immediately on UI
        }
      });
    },

    clear() {
      this.searchKeyword = '';
      this.selectedCategory = 'all';
      this.current_page = 1;

      this.formErrors = {};
      this.csvImportMessage = '';
      this.csvImportSuccess = false;
      this.csvImportErrors = {};
      this.csvImportSummary = null;
      this.isCsvConfirmOpen = false;

      this.loadCategories(1);
    },

    // style helpers
    getRoleClass(role) {
      return (
        {
          管理者: 'bg-purple-100 text-purple-800',
          サプライヤー: 'bg-blue-100 text-blue-800',
          店長: 'bg-gray-100 text-gray-800',
        }[role] || 'bg-gray-100 text-gray-800'
      );
    },

    getPermissionClass(permission) {
      return (
        {
          管理者: 'bg-purple-100 text-purple-800',
          サプライヤー: 'bg-red-100 text-red-800',
          店長: 'bg-blue-100 text-blue-800',
          マスター: 'bg-gray-100 text-gray-800',
        }[permission] || 'bg-gray-100 text-gray-800'
      );
    },

    changePage(page) {
      if (page > 0 && page <= this.last_page_paginate) this.loadCategories(page);
    },

    handleCsvFileChange(event) {
      const file = event.target.files[0];
      this.csvImportFile = null;
      this.csvImportMessage = '';
      this.csvImportSuccess = false;

      if (!file) return;

      const sizeMB = file.size / (1024 * 1024);
      if (sizeMB >= 300) {
        const msg = window.langs('lang.label_d799d3a7');
        window.Swal.fire({
          icon: 'error',
          title: window.langs('lang.label_4ee4b54e'),
          html: msg,
          confirmButtonText: 'はい',
        });
        event.target.value = '';
        return;
      }

      this.csvImportFile = file;
    },

    resetCsvModal() {
      this.csvImportFile = null;
      this.csvImportMessage = '';
      this.csvImportSuccess = false;
      this.csvImportSummary = null;
      this.csvImportErrors = {};
      this.csvImportLoading = false;
      this.isCsvImportOpen = false;
    },

    async loadMainCategory(page = 1) {
      this.loading = true;
      this.showProgress = true;
      this.loadingProgress = 10;

      try {
        const tenantName = window.tenant?.tenant_name;

        const res = await window.axios.get(`/api/backend/${tenantName}/product-main-categories`, {
          params: {
            page: 1,
            per_page: 'all',
            search: this.searchKeyword || '',
          },
        });

        const items = res?.data?.data || [];
        this.totalCount = Number(res.data?.totalCount ?? res.data?.total_count ?? 0);
        this.availableMainCategories = items;
      } catch (e) {
        console.error('Failed to load product main categories:', e);
        window.Swal?.fire(window.langs('lang.error_title'), window.langs('lang.label_d9b3542d'), 'error');
      } finally {
        this.loading = false;
        setTimeout(() => {
          this.showProgress = false;
          this.loadingProgress = 0;
        }, 300);
      }
    },
  };
}
