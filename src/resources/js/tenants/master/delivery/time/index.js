import '../../../bootstrap'; // ← relative to index.js location
export function init() {
  // your initialization logic
}
export default function master_deliveries_time_index() {
  return {
    activeModal: 'global_loading',
    isAddDialogOpen: false,
    isEditDialogOpen: false,

    // ── list & filters
    searchKeyword: '',
    selectedTime: 'all',
    delivery_times: [],
    loading: false,

    // ── pagination
    current_page: 1,
    last_page: 1,
    last_page_paginate: 1,
    per_page: 0,
    totalCount: 0,
    pageSize: 0,

    // ── dropdown data
    availableTimes: [],
    availableDeliveries: [],

    // ── form
    formErrors: {
      delivery_id: null,
      delivery_time: null,
      delivery_time_cost: null,
    },
    form: {
      delivery_id: '',
      delivery_time: '',
      delivery_time_cost: '',
    },

    // ── CSV
    isCsvImportOpen: false,
    csvImportFile: null,
    csvImportLoading: false,
    csvImportMessage: '',
    csvImportSuccess: false,
    csvImportSummary: null,
    csvExportLoading: false,

    // ── caption helpers
    get showingNow() {
      return Array.isArray(this.delivery_times) ? this.delivery_times.length : 0;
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

    // ── normalize list envelope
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
      const total = Number(metaCandidate?.total) || (Array.isArray(items) ? items.length : 0);

      return { items, current_page, last_page, per_page, total };
    },

    // ── lifecycle
    async init() {
      this.loading = true;
      this.loadingMessage = window.langs('lang.label_3aff27b8');
      this.showProgress = true;
      this.loadingProgress = 0;

      this.activeModal = 'global_loading';
      this.loadingStartTime = Date.now();
      this.loadingTimer = setInterval(() => {
        this.loadingTime = Math.floor((Date.now() - this.loadingStartTime) / 1000);
      }, 1000);

      try {
        const results = await Promise.allSettled([
          this.loadDeliveryTimes().then(() => {
            this.loadingMessage = window.langs('lang.label_38e2e852');
            this.loadingProgress = 50;
          }),
          this.fetchAllDelivery().then(() => {
            this.loadingMessage = window.langs('lang.label_318ab2b2');
            this.loadingProgress = 90;
          }),
        ]);

        results.forEach((r, i) => {
          if (r.status === 'rejected') console.error(`タスク ${i} が失敗しました:`, r.reason);
        });

        const allSucceeded = results.every((r) => r.status === 'fulfilled');
        const elapsed = Date.now() - (this.loadingStartTime || Date.now());
        const remaining = Math.max(0, 500 - elapsed);
        if (remaining > 0) await new Promise((r) => setTimeout(r, remaining));

        this.loadingProgress = 100;
        this.loadingMessage = window.langs('lang.label_46f58c04');
        await new Promise((r) => setTimeout(r, 200));
        this.activeModal = allSucceeded ? null : 'global_error';
      } catch (e) {
        console.error(window.langs('lang.label_32e3b7fe'), e);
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

    // ── data fetchers
    async fetchAllDelivery() {
      const all = [];
      let page = 1;
      let lastPage = 1;
      do {
        const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/deliveries`, {
          params: { page, per_page: 100 },
        });
        const data = response?.data?.data || {};
        all.push(...(data.data || []));
        lastPage = data.last_page || 1;
        page++;
      } while (page <= lastPage);
      this.availableDeliveries = all;
    },

    async loadDeliveryTimes(page = 1) {
      this.loading = true;
      this.delivery_times = [];
      try {
        const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/deliveries_time`, {
          params: { page, keyword: this.searchKeyword, _t: Date.now() },
        });

        const { items, current_page, last_page, per_page, total } = this.normalizeListResponse(response);

        this.delivery_times = items.map((t) => ({
          delivery_time_id: t?.delivery_time_id,
          delivery_time: t?.delivery_time || '',
          delivery_time_cost: t?.delivery_time_cost ?? '',
          service_name: t?.delivery?.service_name || '',
        }));

        this.current_page = current_page || page;
        this.last_page_paginate = last_page || 1;
        this.per_page = per_page || (this.delivery_times?.length ?? 0);
        this.pageSize = this.per_page;
        this.totalCount = total || (this.delivery_times?.length ?? 0);
      } catch (e) {
        console.error('loadDeliveryTimes failed:', e);
        this.current_page = 1;
        this.last_page_paginate = 1;
        this.per_page = 0;
        this.pageSize = 0;
        this.totalCount = 0;
      } finally {
        this.loading = false;
      }
    },

    get pageNumbers() {
      return Array.from({ length: this.last_page_paginate }, (_, i) => i + 1);
    },

    // ── CRUD
    async addDeliveryTime() {
      try {
        if (!this.form.delivery_id) {
          await window.Swal.fire(window.Lang.error_title, window.langs('lang.label_8a336f3d'), 'error');
          return;
        }
        const cleanForm = {
          ...this.form,
          // optional numeric coerce
          delivery_time_cost: this.form.delivery_time_cost === '' ? null : Number(this.form.delivery_time_cost),
        };
        await window.axios.post(
          `/api/backend/${tenant.tenant_name}/deliveries_time/${this.form.delivery_id}`,
          cleanForm,
        );
        await window.Swal.fire(window.langs('lang.label_0efa980a'), window.langs('lang.label_71766fa4'), 'success');

        this.isAddDialogOpen = false;
        this.resetForm();
        this.totalCount += 1;
        await this.loadDeliveryTimes(1);
      } catch (error) {
        if (error.response && error.response.status === 422) {
          // keep keys consistent
          this.formErrors = { delivery_id: null, delivery_time: null, delivery_time_cost: null };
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
          const msg = error.response?.data?.message || window.Lang.unexpected_error;
          window.Swal.fire({
            icon: 'error',
            title: window.Lang.error_title,
            text: msg,
            confirmButtonText: window.Lang.ok,
          }).then(() => setTimeout(() => (this.isAddDialogOpen = true), 50));
          console.error('Error details:', error);
        }
      }
    },

    async editDeliveryTime(timeId) {
      try {
        if (!timeId) {
          await window.Swal.fire(window.Lang.error_title, window.langs('lang.label_8a336f3d'), 'error');
          return;
        }
        this.resetForm();
        this.formErrors = { delivery_id: null, delivery_time: null, delivery_time_cost: null };

        const res = await window.axios.get(`/api/backend/${tenant.tenant_name}/deliveries_time/${timeId}`);
        const time = res?.data?.data;

        this.form = {
          delivery_time_id: time?.delivery_time_id || '',
          delivery_time: time?.delivery_time || '',
          delivery_time_cost: time?.delivery_time_cost ?? '',
          service_name: time?.delivery?.service_name || '',
          delivery_id: time?.delivery?.delivery_id || '',
        };

        this.selectedTime = time;
        this.isEditDialogOpen = true;
      } catch (error) {
        console.error(window.langs('lang.label_fd71c8b6'), error);
        window.Swal.fire(
          window.Lang.error_title,
          window.Lang.fetch_failed.replace(':name', window.langs('lang.label_55d5e717')),
          'error',
        );
      }
    },

    async updateDeliveryTimes() {
      try {
        const cleanForm = {
          ...this.form,
          delivery_id: this.form.delivery_id,
          delivery_time_cost: this.form.delivery_time_cost === '' ? null : Number(this.form.delivery_time_cost),
        };

        await window.axios.put(
          `/api/backend/${tenant.tenant_name}/deliveries_time/${this.selectedTime.delivery_time_id}`,
          cleanForm,
        );

        await window.Swal.fire(window.langs('lang.label_5cd7afcf'), window.langs('lang.label_28ecc9ae'), 'success');

        this.isEditDialogOpen = false;
        this.resetForm();
        await this.loadDeliveryTimes(this.current_page);
      } catch (error) {
        if (error.response && error.response.status === 422) {
          this.formErrors = { delivery_id: null, delivery_time: null, delivery_time_cost: null };
          const errors = error.response.data.formattedErrors || {};
          for (const key in errors) if (key in this.formErrors) this.formErrors[key] = errors[key].message;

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

    async deleteDeliveryTime(timeId) {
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
        await window.axios.post(`/api/backend/${tenant.tenant_name}/deliveries_time/${timeId}`, { _method: 'DELETE' });
        this.delivery_times = this.delivery_times.filter((u) => u.delivery_time_id !== timeId);
        this.totalCount = Math.max(0, this.totalCount - 1);

        if (this.showingNow === 0 && this.current_page > 1) {
          // current page became empty — step back a page and reload
          await this.loadDeliveryTimes(this.current_page - 1);
        } else {
          // Otherwise, reload the same page to fill the gap from the next record
          await this.loadDeliveryTimes(this.current_page);
        }
        await window.Swal.fire(window.langs('lang.label_30830320'), window.langs('lang.label_785ebc34'), 'success');
      } catch (error) {
        console.error(window.langs('lang.label_2ec6e3c5'), error);
        window.Swal.fire(
          window.Lang.error_title,
          window.Lang.delete_failed.replace(':name', window.langs('lang.label_55d5e717')),
          'error',
        );
      }
    },

    // ── CSV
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
          `/api/backend/${tenant.tenant_name}/delivery_time/import_time`,
          formData,
          { headers: { 'Content-Type': 'multipart/form-data' } },
        );

        this.csvImportMessage = window.Lang.import_success;
        this.csvImportSuccess = true;
        this.csvImportSummary = response.data?.data?.summary || null;
        this.csvImportFile = null;
        await this.loadDeliveryTimes(this.current_page);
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
            else if (v && typeof v === 'object')
              acc[field] = 'message' in v ? [String(v.message)] : Object.values(v).map(String).filter(Boolean);
            else if (typeof v === 'string') acc[field] = [v];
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
        const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/delivery_time/export-csv`, {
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

    // ── misc
    resetForm() {
      this.form = { delivery_id: '', delivery_time: '', delivery_time_cost: '' };
      this.formErrors = { delivery_id: null, delivery_time: null, delivery_time_cost: null };
    },
    changePage(page) {
      if (page > 0 && page <= this.last_page_paginate) this.loadDeliveryTimes(page);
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
    clear() {
      this.searchKeyword = '';
      this.selectedTime = 'all';
      this.current_page = 1;

      this.formErrors = { delivery_id: null, delivery_time: null, delivery_time_cost: null };
      this.csvImportMessage = '';
      this.csvImportSuccess = false;
      this.csvImportSummary = null;
      this.isCsvImportOpen = false;

      this.loadDeliveryTimes(1);
    },
  };
}
