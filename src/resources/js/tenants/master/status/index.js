// resources/js/tenant/back/master_statuses_index.js
import '../../bootstrap'; // ← relative to index.js location
export function init() {
  // your initialization logic
}
export default function master_statuses_index() {
  return {
    activeModal: 'global_loading',
    isAddDialogOpen: false,
    isEditDialogOpen: false,

    // filters
    searchKeyword: '',
    selectedCategory: 'all',

    // list & paging
    statuses: [], // ← initialized
    last_page: 1,
    last_page_paginate: 1,
    per_page: 0,
    current_page: 1,
    loading: false,

    // caption metrics
    totalCount: 0,
    pageSize: 0,
    get showingNow() {
      return Array.isArray(this.statuses) ? this.statuses.length : 0;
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

    // (kept for compatibility even if unused)
    categories: [],
    availableCategories: [],

    // form
    formErrors: [],
    form: {
      status: '',
      status_type: '',
    },

    // CSV
    isCsvImportOpen: false,
    csvImportFile: null,
    csvImportLoading: false,
    csvImportMessage: '',
    csvImportSuccess: false,
    csvImportSummary: null,
    csvExportLoading: false,

    // ---------- helpers ----------
    normalizeListResponse(res) {
      const body = res?.data;

      let items = [];
      if (Array.isArray(body)) items = body;
      else if (Array.isArray(body?.data)) items = body.data;
      else if (Array.isArray(body?.data?.data)) items = body.data.data;

      const meta =
        body?.data && !Array.isArray(body.data)
          ? body.data
          : typeof body?.meta === 'object'
            ? body.meta
            : typeof body === 'object'
              ? body
              : {};

      const current_page = Number(meta?.current_page) || 1;
      const last_page = Number(meta?.last_page) || 1;
      const per_page = Number(meta?.per_page) || (Array.isArray(items) ? items.length : 0);
      const total = Number(meta?.total ?? (Array.isArray(items) ? items.length : 0));
      return { items, current_page, last_page, per_page, total };
    },

    // ---------- lifecycle ----------
    async init() {
      this.loading = true;
      this.loadingMessage = window.langs('lang.label_c3abcf6c');
      this.showProgress = true;
      this.loadingProgress = 0;

      this.activeModal = 'global_loading';
      this.loadingStartTime = Date.now();
      this.loadingTimer = setInterval(() => {
        this.loadingTime = Math.floor((Date.now() - this.loadingStartTime) / 1000);
      }, 1000);

      try {
        this.loadingProgress = 20;
        const results = await Promise.allSettled([
          this.loadStatuses().then(() => {
            this.loadingProgress = 80;
          }),
        ]);

        const allSucceeded = results.every((r) => r.status === 'fulfilled');

        const elapsedTime = Date.now() - (this.loadingStartTime || Date.now());
        const remainingTime = Math.max(0, 500 - elapsedTime);
        if (remainingTime > 0) await new Promise((resolve) => setTimeout(resolve, remainingTime));

        this.loadingProgress = 100;
        this.loadingMessage = window.langs('lang.label_4d6fb3c7');
        await new Promise((r) => setTimeout(r, 200));

        this.activeModal = allSucceeded ? null : 'global_error';
      } catch (error) {
        console.error(window.langs('lang.label_5b9e9263'), error);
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

    // ---------- API ----------
    async loadStatuses(page = 1) {
      this.loading = true;
      this.statuses = [];
      const params = { page, keyword: this.searchKeyword };

      const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/statuses?page=${page}`, { params });

      const { items, current_page, last_page, per_page, total } = this.normalizeListResponse(response);

      this.statuses = (items || []).map((status) => ({
        status_id: status?.status_id,
        status: status?.status || '',
        status_type: status?.status_type || '',
      }));

      this.current_page = current_page || page;
      this.last_page_paginate = last_page || 1;
      this.per_page = per_page || 0;

      // for caption/progress
      this.pageSize = per_page || this.statuses.length;
      this.totalCount = total ?? this.statuses.length;

      this.loading = false;
    },

    get pageNumbers() {
      return Array.from({ length: this.last_page_paginate }, (_, i) => i + 1);
    },

    // ---------- CRUD ----------
    async addStatus() {
      try {
        const cleanForm = { ...this.form };
        await window.axios.post(`/api/backend/${tenant.tenant_name}/statuses`, cleanForm);
        await window.Swal.fire(window.langs('lang.label_0efa980a'), window.langs('lang.label_b5822487'), 'success');

        this.isAddDialogOpen = false;
        this.resetForm();
        this.totalCount += 1;
        await this.loadStatuses(this.current_page || 1);
      } catch (error) {
        if (error?.response?.status === 422) {
          this.formErrors = { status: null, status_type: null };
          const errors = error.response.data.formattedErrors || {};
          for (const key in errors) if (key in this.formErrors) this.formErrors[key] = errors[key].message;

          window.Swal.fire({
            icon: 'error',
            title: window.Lang.input_error,
            html: Object.values(errors)
              .map((e) => e.message)
              .join('<br>'),
            confirmButtonText: window.Lang.ok,
          }).then(() => setTimeout(() => (this.isAddDialogOpen = true), 50));
        } else {
          const errorMsg = error?.response?.data?.message || window.Lang.unexpected_error;
          window.Swal.fire({
            icon: 'error',
            title: window.Lang.error_title,
            text: errorMsg,
            confirmButtonText: window.Lang.ok,
          }).then(() => setTimeout(() => (this.isAddDialogOpen = true), 50));
          console.error('Error details:', error);
        }
      }
    },

    async editStatus(statusId) {
      try {
        this.resetForm();
        this.formErrors = {};

        const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/statuses/${statusId}`);
        const status = response?.data?.data;

        this.form = {
          status: status?.status || '',
          status_type: status?.status_type || '',
        };

        this.selectedStatus = status;
        this.isEditDialogOpen = true;
      } catch (error) {
        console.error(window.langs('lang.label_cacd29ee'), error);
        window.Swal.fire(
          window.Lang.error_title,
          window.Lang.fetch_failed.replace(':name', window.langs('lang.label_35b66482')),
          'error',
        );
      }
    },

    async updateStatus() {
      try {
        const cleanForm = { ...this.form };
        await window.axios.put(
          `/api/backend/${tenant.tenant_name}/statuses/${this.selectedStatus.status_id}`,
          cleanForm,
        );

        await window.Swal.fire(window.langs('lang.label_5cd7afcf'), window.langs('lang.label_f7e67ce5'), 'success');

        this.isEditDialogOpen = false;
        this.resetForm();
        this.loadStatuses(this.current_page || 1);
      } catch (error) {
        if (error?.response?.status === 422) {
          this.formErrors = {};
          const errors = error.response.data.formattedErrors || {};
          for (const key in errors) this.formErrors[key] = errors[key].message;

          window.Swal.fire({
            icon: 'error',
            title: window.Lang.input_error,
            html: Object.values(errors)
              .map((e) => e.message)
              .join('<br>'),
          }).then(() => setTimeout(() => (this.isEditDialogOpen = true), 50));
        } else {
          window.Swal.fire({
            icon: 'error',
            title: window.Lang.update_error,
            text: error?.response?.data?.message || window.Lang.unexpected_error,
          });
          console.error(window.langs('lang.label_bbbc2bf1'), error);
        }
      }
    },

    async deleteStatus(statusId) {
      const result = await window.Swal.fire({
        title: window.Lang.delete_question2,
        text: window.Lang.action_cannot_be_undone,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: window.Theme?.btnDanger || '#dc2626',
        confirmButtonText: window.Lang.yes_delete,
        cancelButtonText: window.Lang.cancel,
      });
      if (!result.isConfirmed) return;

      try {
        await window.axios.post(`/api/backend/${tenant.tenant_name}/statuses/${statusId}`, { _method: 'DELETE' });
        this.statuses = this.statuses.filter((u) => u.status_id !== statusId);
        // Update total and, if page is now empty, go back a page
        this.totalCount = Math.max(0, this.totalCount - 1);

        if (this.showingNow === 0 && this.current_page > 1) {
          // current page became empty — step back a page and reload
          await this.loadStatuses(this.current_page - 1);
        } else {
          // Otherwise, reload the same page to fill the gap from the next record
          await this.loadStatuses(this.current_page);
        }
        await window.Swal.fire(window.langs('lang.label_30830320'), window.langs('lang.label_68122049'), 'success');
      } catch (error) {
        console.error(window.langs('lang.label_c27fbeaf'), error);
        window.Swal.fire(
          window.Lang.error_title,
          window.Lang.delete_failed.replace(':name', window.langs('lang.col_status')),
          'error',
        );
      }
    },

    // ---------- CSV ----------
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

        const response = await window.axios.post(`/api/backend/${tenant.tenant_name}/status/import`, formData, {
          headers: { 'Content-Type': 'multipart/form-data' },
        });

        this.csvImportMessage = window.Lang.import_completed;
        this.csvImportSuccess = true;
        this.csvImportSummary = response?.data?.data?.summary || null;
        this.csvImportFile = null;
        await this.loadStatuses(this.current_page || 1);
      } catch (error) {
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
      } finally {
        this.csvImportLoading = false;
      }
    },

    async downloadCsv() {
      try {
        this.csvExportLoading = true;
        const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/status/export-csv`, {
          responseType: 'blob',
          timeout: 180000,
        });

        const blob = new Blob([response.data], { type: 'text/csv;charset=shift_jis' });
        const url = window.URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        const disposition = response.headers['content-disposition'] || '';

        // 1) Try ASCII filename=
        let matches = /filename="?([^;"']+)"?/.exec(disposition);
        let filename = matches?.[1];

        // 2) Otherwise try RFC5987 filename*=
        if (!filename) {
          matches = /filename\*\s*=\s*UTF-8''([^;]+)/.exec(disposition);
          if (matches) filename = decodeURIComponent(matches[1]);
        }

        link.setAttribute('download', filename || 'export.csv');
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        window.URL.revokeObjectURL(url);
      } catch (error) {
        console.error(window.langs('lang.label_ce2b70a2'), error);
        if (error?.code === 'ECONNABORTED' || error?.message?.includes('timeout')) {
          window.Swal.fire(window.langs('lang.error_title') || 'Error', window.langs('export.text_060'), 'error');
        } else {
          window.Swal.fire(window.Lang.error_title, window.Lang.export_failed.replace(':name', 'CSV'), 'error');
        }
      } finally {
        this.csvExportLoading = false;
      }
    },

    // ---------- UI helpers ----------
    resetForm() {
      this.form = { status: '', status_type: '' };
      this.formErrors = { status: null, status_type: null };
    },
    changePage(page) {
      if (page > 0 && page <= this.last_page_paginate) this.loadStatuses(page);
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
      this.csvImportSuccess = false;
      this.csvImportSummary = null;
      this.csvImportErrors = {};
      this.csvImportLoading = false;
      this.isCsvImportOpen = false;
    },
    onEnterHotkey(e) {
      const isKw = e.target === this.$refs.kw;
      const hasMods = e.ctrlKey || e.metaKey || e.altKey || e.shiftKey;
      if (!isKw || hasMods || e.isComposing) return;
      e.preventDefault();
      this.loadStatuses(1);
    },
    onEscapeHotkey(e) {
      if (e.isComposing) return;
      this.searchKeyword = '';
      this.loadStatuses(1);
    },
    onSlashHotkey(e) {
      if (e.key !== '/' || e.ctrlKey || e.metaKey || e.altKey || e.isComposing) return;
      const tag = e.target?.tagName || '';
      const isFormField = ['INPUT', 'TEXTAREA', 'SELECT'].includes(tag) || e.target?.isContentEditable === true;
      if (isFormField) return;
      e.preventDefault();
      this.$refs.kw?.focus?.();
    },
    clear() {
      this.searchKeyword = '';
      this.selectedCategory = 'all';
      this.current_page = 1;

      this.formErrors = {};
      this.csvImportMessage = '';
      this.csvImportSuccess = false;
      this.csvImportSummary = null;
      this.csvImportFile = null;

      this.loadStatuses(1);
      this.$nextTick(() => this.$refs?.kw?.focus?.());
    },
  };
}
