import '../../../bootstrap'; // ← relative to index.js location
export function init() {
  // your initialization logic
}
export default function master_store_areas_index() {
  return {
    activeModal: 'global_loading',
    isAddDialogOpen: false,
    isEditDialogOpen: false,
    selectedArea: null,
    searchKeyword: '',
    store_areas: [],
    last_page: 1,
    last_page_paginate: 1,
    per_page: 0,
    current_page: 1,
    availableAreas: [],
    loading: false,

    // form + errors
    formErrors: { store_area_name: null, note: null },
    form: { store_area_name: '', note: '' },

    // CSV
    isCsvImportOpen: false,
    csvImportFile: null,
    csvImportLoading: false,
    csvImportMessage: '',
    csvImportSuccess: false,
    csvImportSummary: null,
    csvExportLoading: false,

    // UI state
    submitting: false,
    closeAndReset(whichFlag /* 'isAddDialogOpen' | 'isEditDialogOpen' | 'isCsvImportOpen' */) {
      this.submitting = false;
      this.formErrors = { store_area_name: null, note: null };
      this.form = { store_area_name: '', note: '' };
      this.selectedArea = null;
      this[whichFlag] = false;
    },

    // ------- caption metrics -------
    totalCount: 0,
    pageSize: 0,
    get showingNow() {
      return Array.isArray(this.store_areas) ? this.store_areas.length : 0;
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

    // ------- normalize API list responses -------
    normalizeListResponse(res) {
      const body = res?.data;

      let items = [];
      if (Array.isArray(body)) items = body;
      else if (Array.isArray(body?.data)) items = body.data;
      else if (Array.isArray(body?.data?.data)) items = body.data.data;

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
      const total = Number(metaCandidate?.total) ?? (Array.isArray(items) ? items.length : 0);

      return { items, current_page, last_page, per_page, total };
    },

    // ------- lifecycle -------
    async init() {
      this.loading = true;
      this.loadingMessage = window.langs('lang.label_977086af');
      this.showProgress = true;
      this.loadingProgress = 0;

      this.activeModal = 'global_loading';
      this.loadingStartTime = Date.now();
      this.loadingTimer = setInterval(() => {
        this.loadingTime = Math.floor((Date.now() - this.loadingStartTime) / 1000);
      }, 1000);

      try {
        this.loadingProgress = 20;

        const results = await Promise.allSettled([this.loadStoreAreas().then(() => (this.loadingProgress = 80))]);

        results.forEach((r, i) => {
          if (r.status === 'rejected') console.error(`タスク ${i} が失敗しました:`, r.reason);
        });

        const allSucceeded = results.every((r) => r.status === 'fulfilled');

        const elapsedTime = Date.now() - (this.loadingStartTime || Date.now());
        const remainingTime = Math.max(0, 500 - elapsedTime);
        if (remainingTime > 0) await new Promise((resolve) => setTimeout(resolve, remainingTime));

        this.loadingProgress = 100;
        this.loadingMessage = window.langs('lang.label_9030d908');
        await new Promise((r) => setTimeout(r, 200));

        this.activeModal = allSucceeded ? null : 'global_error';
      } catch (error) {
        console.error(window.langs('lang.label_92151976'), error);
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

    // ------- CRUD/list -------
    async loadStoreAreas(page = 1) {
      this.loading = true;
      this.store_areas = [];

      const params = { page, keyword: this.searchKeyword };
      const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/store_areas?page=${page}`, {
        params,
      });

      const { items, current_page, last_page, per_page, total } = this.normalizeListResponse(response);

      this.store_areas = (items || []).map((store_area) => ({
        store_area_id: store_area?.store_area_id,
        store_area_name: store_area?.store_area_name || '',
        note: store_area?.note || '',
      }));

      this.current_page = current_page || page;
      this.last_page_paginate = last_page || 1;
      this.per_page = per_page || 0;
      this.pageSize = per_page || this.store_areas.length;
      this.totalCount = total ?? this.store_areas.length;

      this.loading = false;
    },

    get pageNumbers() {
      return Array.from({ length: this.last_page_paginate }, (_, i) => i + 1);
    },

    async addStoreArea() {
      try {
        const cleanForm = { ...this.form };
        await window.axios.post(`/api/backend/${tenant.tenant_name}/store_areas`, cleanForm);
        await window.Swal.fire(window.langs('lang.label_0efa980a'), window.langs('lang.label_54dc90bb'), 'success');

        this.isAddDialogOpen = false;
        this.resetForm();
        this.totalCount += 1;
        await this.loadStoreAreas();
      } catch (error) {
        if (error.response && error.response.status === 422) {
          this.formErrors = { store_area_name: null };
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
          const errorMsg = error.response?.data?.message || window.Lang.unexpected_error;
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

    async editStoreArea(areaId) {
      try {
        this.submitting = false;
        this.resetForm();
        this.formErrors = {};

        const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/store_areas/${areaId}`);
        const area = response.data.data;

        this.form = { store_area_name: area.store_area_name || '', note: area?.note || '' };
        this.selectedArea = area;
        this.isEditDialogOpen = true;
      } catch (error) {
        console.error(window.langs('lang.label_93b25799'), error);
        window.Swal.fire(
          window.Lang.error_title,
          window.Lang.fetch_failed.replace(':name', window.langs('lang.label_e2703727')),
          'error',
        );
      }
    },

    async updateStoreArea() {
      try {
        const cleanForm = { ...this.form };
        await window.axios.put(
          `/api/backend/${tenant.tenant_name}/store_areas/${this.selectedArea.store_area_id}`,
          cleanForm,
        );

        await window.Swal.fire(window.langs('lang.label_5cd7afcf'), window.langs('lang.label_adbc610f'), 'success');
        this.isEditDialogOpen = false;
        this.resetForm();
        this.loadStoreAreas();
      } catch (error) {
        if (error.response && error.response.status === 422) {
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
            text: error.response?.data?.message || window.Lang.unexpected_error,
          });
          console.error(window.langs('lang.label_bbbc2bf1'), error);
        }
      }
    },

    async deleteStoreArea(store_area_id) {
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
        await window.axios.post(`/api/backend/${tenant.tenant_name}/store_areas/${store_area_id}`, {
          _method: 'DELETE',
        });
        this.store_areas = this.store_areas.filter((u) => u.store_area_id !== store_area_id);
        // Update total and, if page is now empty, go back a page
        this.totalCount = Math.max(0, this.totalCount - 1);

        if (this.showingNow === 0 && this.current_page > 1) {
          // current page became empty — step back a page and reload
          await this.loadStoreAreas(this.current_page - 1);
        } else {
          // Otherwise, reload the same page to fill the gap from the next record
          await this.loadStoreAreas(this.current_page);
        }
        await window.Swal.fire(window.langs('lang.label_30830320'), window.langs('lang.label_f072671c'), 'success');
      } catch (error) {
        console.error(window.langs('lang.label_b2a88108'), error);
        window.Swal.fire(
          window.Lang.error_title,
          window.Lang.delete_failed.replace(':name', window.langs('lang.label_b32bb40a')),
          'error',
        );
      }
    },

    // ------- CSV -------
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

        const response = await window.axios.post(
          `/api/backend/${tenant.tenant_name}/store_area/import_area`,
          formData,
          { headers: { 'Content-Type': 'multipart/form-data' } },
        );

        this.csvImportMessage = window.Lang.import_completed;
        this.csvImportSuccess = true;
        this.csvImportSummary = response.data.data?.summary || null;
        this.csvImportFile = null;
        await this.loadStoreAreas();
      } catch (error) {
        const status = error.response?.status;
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
        const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/store_area/export-csv`, {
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
          window.Swal.fire(window.Lang.error_title, window.Lang.export_failed.replace(':name', 'CSV'), 'error');
        }
      } finally {
        this.csvExportLoading = false;
      }
    },

    // ------- helpers -------
    resetForm() {
      this.form = { store_area_name: '', note: '' };
      this.formErrors = { store_area_name: null, note: null };
      this.submitting = false;
    },

    changePage(page) {
      if (page > 0 && page <= this.last_page_paginate) this.loadStoreAreas(page);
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
      this.submitting = false;
    },

    clear() {
      this.searchKeyword = '';
      this.selectedArea = null;
      this.current_page = 1;

      this.formErrors = {};
      this.csvImportMessage = '';
      this.csvImportSuccess = false;
      this.csvImportSummary = null;
      this.isCsvImportOpen = false;
      this.submitting = false;

      this.loadStoreAreas(1);
    },
  };
}
