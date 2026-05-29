// resources/js/tenant/back/master_posting_index.js
import '../../bootstrap'; // keep your axios/SweetAlert bootstrap

export function init() {
  // optional place for global boot logic
}

const toInt = (v) => (v === '' || v == null ? null : Number.parseInt(v, 10));
const toFloat = (v) => (v === '' || v == null ? null : Number.parseFloat(v));

export default function master_posting_index() {
  return {
    activeModal: 'global_loading',
    // UI state
    isAddDialogOpen: false,
    isEditDialogOpen: false,
    isCsvImportOpen: false,

    // listing & filters
    searchKeyword: '',
    selectedArea: 'all',
    areas: [],
    loading: false,
    last_page: 1,
    per_page: 0,
    current_page: 1,
    last_page_paginate: 1,

    // totals for caption chips/progress
    totalCount: 0,
    pageSize: 0,
    get showingNow() {
      return Array.isArray(this.areas) ? this.areas.length : 0;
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

    // reference data
    availableAreas: [],
    availablePrefectures: [],
    availableCities: [],

    // forms
    formErrors: {},
    form: {
      posting_area_id: null,
      prefecture_id: null,
      prefecture_name: '',
      city_id: null,
      city_name: '',
      area_name: '',
      household_count: '',
      latitude: '',
      longitude: '',
      posting_unit_price: '',
    },

    // CSV import/export
    csvImportFile: null,
    csvImportLoading: false,
    csvImportMessage: '',
    csvImportSuccess: false,
    csvImportSummary: null,
    csvExportLoading: false,

    // -------- normalize list responses (robust to different shapes) --------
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

    async init() {
      // ローディング状態の初期化
      this.loading = true;
      this.loadingMessage = window.langs('lang.label_5ec86123');
      this.showProgress = true;
      this.loadingProgress = 0;

      // ローダーを表示
      this.activeModal = 'global_loading';
      this.loadingStartTime = Date.now();
      this.loadingTimer = setInterval(() => {
        this.loadingTime = Math.floor((Date.now() - this.loadingStartTime) / 1000);
      }, 1000);

      try {
        // 非同期タスクの実行（3つのタスク）
        const results = await Promise.allSettled([
          this.loadAreas().then(() => {
            this.loadingMessage = window.langs('lang.label_e3fdd99f');
            this.loadingProgress = 30;
          }),
          this.loadPrefectures().then(() => {
            this.loadingMessage = window.langs('lang.label_130af009');
            this.loadingProgress = 60;
          }),
          this.loadCities().then(() => {
            this.loadingMessage = window.langs('lang.label_d2e48367');
            this.loadingProgress = 90;
          }),
        ]);

        results.forEach((r, i) => {
          if (r.status === 'rejected') {
            console.error(`タスク ${i} が失敗しました:`, r.reason);
          }
        });

        const allSucceeded = results.every((r) => r.status === 'fulfilled');

        const elapsedTime = Date.now() - (this.loadingStartTime || Date.now());
        const remainingTime = Math.max(0, 500 - elapsedTime);
        if (remainingTime > 0) await new Promise((resolve) => setTimeout(resolve, remainingTime));

        this.loadingProgress = 100;
        this.loadingMessage = window.langs('lang.label_df66936e');
        await new Promise((resolve) => setTimeout(resolve, 200));

        this.activeModal = allSucceeded ? null : 'global_error';
      } catch (error) {
        console.error(window.langs('lang.label_bad39f47'), error);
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

    // ------- Reference data -------
    async loadPrefectures() {
      const all = [];
      let page = 1,
        last = 1;
      do {
        const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/prefectures`, {
          params: { page, per_page: 100 },
        });
        const data = response?.data?.data;
        all.push(...(data?.data || []));
        last = data?.last_page ?? 1;
        page++;
      } while (page <= last);
      this.availablePrefectures = all;
    },

    async loadCities() {
      const all = [];
      let page = 1,
        last = 1;
      do {
        const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/cities`, {
          params: { page, per_page: 100 },
        });
        const data = response?.data?.data;
        all.push(...(data?.data || []));
        last = data?.last_page ?? 1;
        page++;
      } while (page <= last);
      this.availableCities = all;
    },

    // ------- Listing -------
    async loadAreas(page = 1) {
      this.loading = true;
      this.areas = [];

      const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/posting_areas`, {
        params: { page, keyword: this.searchKeyword },
      });

      const { items, current_page, last_page, per_page, total } = this.normalizeListResponse(response);

      this.areas = (items || []).map((area) => ({
        posting_area_id: area?.posting_area_id,
        // try multiple shapes for city_id
        city_id: area?.city_id ?? area?.city_city_id ?? area?.city?.city_id ?? null,
        area_name: area?.area_name || '',
        city_name: area?.city_name ?? area?.city?.city_name ?? '',
        household_count: area?.household_count || 0,
        latitude: area?.latitude ?? '',
        longitude: area?.longitude ?? '',
        posting_unit_price: area?.posting_unit_price || 0,
      }));

      this.current_page = current_page || page;
      this.last_page_paginate = last_page || 1;
      this.per_page = per_page || 0;

      // for caption
      this.pageSize = per_page || this.areas.length;
      this.totalCount = total ?? this.areas.length;

      this.loading = false;
    },

    get pageNumbers() {
      return Array.from({ length: this.last_page_paginate }, (_, i) => i + 1);
    },

    // ------- CRUD -------
    async addPostingArea() {
      try {
        this.formErrors = {};
        const clean = {
          posting_area_id: this.form.posting_area_id ?? null,
          prefecture_id: this.form.prefecture_id,
          city_id: this.form.city_id,
          area_name: (this.form.area_name || '').trim(),
          household_count: toInt(this.form.household_count),
          latitude: toFloat(this.form.latitude),
          longitude: toFloat(this.form.longitude),
          posting_unit_price: toInt(this.form.posting_unit_price),
        };

        await window.axios.post(`/api/backend/${tenant.tenant_name}/posting_areas`, clean);
        await window.Swal.fire(window.langs('lang.label_0efa980a'), window.langs('lang.label_8cd32e9b'), 'success');

        this.isAddDialogOpen = false;
        this.resetForm();
        this.totalCount += 1;
        await this.loadAreas();
      } catch (error) {
        this.handleFormError(error, () => {
          this.isAddDialogOpen = true;
        });
      }
    },

    async editArea(areaId) {
      try {
        this.resetForm();
        this.formErrors = {};
        const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/posting_areas/${areaId}`);
        const area = response?.data?.data;

        // populate IDs first (selects bind to IDs)
        this.form.prefecture_id = area?.city?.prefecture?.prefecture_id ?? null;
        this.form.prefecture_name = area?.city?.prefecture?.prefecture_name ?? '';
        this.form.city_id = area?.city?.city_id ?? null;
        this.form.city_name = area?.city?.city_name ?? '';

        // other fields
        this.form.posting_area_id = area?.posting_area_id ?? null;
        this.form.area_name = area?.area_name ?? '';
        this.form.household_count = area?.household_count ?? '';
        this.form.latitude = area?.latitude ?? '';
        this.form.longitude = area?.longitude ?? '';
        this.form.posting_unit_price = area?.posting_unit_price ?? '';

        this.selectedArea = area;
        this.isEditDialogOpen = true;
      } catch (error) {
        console.error(window.langs('lang.label_7251ee2d'), error);
        window.Swal.fire(
          window.Lang.error_title,
          window.Lang.fetch_failed.replace(':name', window.langs('lang.label_8656e8a8')),
          'error',
        );
      }
    },

    async updateArea() {
      try {
        this.formErrors = {};
        const clean = {
          prefecture_id: this.form.prefecture_id,
          city_id: this.form.city_id,
          area_name: (this.form.area_name || '').trim(),
          household_count: toInt(this.form.household_count),
          latitude: toFloat(this.form.latitude),
          longitude: toFloat(this.form.longitude),
          posting_unit_price: toInt(this.form.posting_unit_price),
        };

        const id = this.selectedArea?.posting_area_id ?? this.form.posting_area_id;
        await window.axios.put(`/api/backend/${tenant.tenant_name}/posting_areas/${id}`, clean);
        // Update total and, if page is now empty, go back a page
        this.totalCount = Math.max(0, this.totalCount - 1);

        if (this.showingNow === 0 && this.current_page > 1) {
          // current page became empty — step back a page and reload
          await this.loadAreas(this.current_page - 1);
        } else {
          // Otherwise, reload the same page to fill the gap from the next record
          await this.loadAreas(this.current_page);
        }
        await window.Swal.fire(window.langs('lang.label_5cd7afcf'), window.langs('lang.label_bf743a8b'), 'success');
        this.isEditDialogOpen = false;
        this.resetForm();
      } catch (error) {
        this.handleFormError(error, () => {
          this.isEditDialogOpen = true;
        });
      }
    },

    async deleteArea(areaId) {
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
        await window.axios.post(`/api/backend/${tenant.tenant_name}/posting_areas/${areaId}`, { _method: 'DELETE' });
        this.areas = this.areas.filter((u) => u.posting_area_id !== areaId);
        await window.Swal.fire(window.langs('lang.label_30830320'), window.langs('lang.label_d951f739'), 'success');
      } catch (error) {
        console.error(window.langs('lang.label_05d10b77'), error);
        window.Swal.fire(
          window.Lang.error_title,
          window.Lang.delete_failed.replace(':name', window.langs('lang.label_ed4508b7')),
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
          `/api/backend/${tenant.tenant_name}/posting_area/import_area`,
          formData,
          { headers: { 'Content-Type': 'multipart/form-data' } },
        );

        this.csvImportMessage = window.Lang.import_completed;
        this.csvImportSuccess = true;
        this.csvImportSummary = response?.data?.data?.summary || null;
        this.csvImportFile = null;
        await this.loadAreas();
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
        const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/posting_area/export-csv`, {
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
        link.setAttribute('download', filename || 'export.csv');
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        window.URL.revokeObjectURL(url);
      } catch (error) {
        if (error.code === 'ECONNABORTED' || error.message?.includes('timeout')) {
          window.Swal.fire(window.Lang.error_title, window.langs('export.text_060'), 'error');
        } else {
          console.error(window.langs('lang.label_ce2b70a2'), error);
          window.Swal.fire(window.Lang.error_title, window.Lang.export_failed.replace(':name', 'CSV'), 'error');
        }
      } finally {
        this.csvExportLoading = false;
      }
    },

    // ------- Helpers -------
    resetForm() {
      this.form = {
        posting_area_id: null,
        prefecture_id: null,
        prefecture_name: '',
        city_id: null,
        city_name: '',
        area_name: '',
        household_count: '',
        latitude: '',
        longitude: '',
        posting_unit_price: '',
      };
      this.formErrors = {};
    },

    changePage(page) {
      if (page > 0 && page <= this.last_page_paginate) this.loadAreas(page);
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

    handleFormError(error, reopen) {
      if (error?.response?.status === 422) {
        this.formErrors = {};
        const errors = error?.response?.data?.formattedErrors || {};
        for (const key in errors) this.formErrors[key] = errors[key].message;

        window.Swal.fire({
          icon: 'error',
          title: window.Lang.input_error,
          html: Object.values(errors)
            .map((e) => e.message)
            .join('<br>'),
          confirmButtonText: window.Lang.ok,
        }).then(() => setTimeout(() => reopen && reopen(), 50));
      } else {
        const msg = error?.response?.data?.message || window.Lang.unexpected_error;
        window.Swal.fire({
          icon: 'error',
          title: window.Lang.error_title,
          text: msg,
          confirmButtonText: window.Lang.ok,
        }).then(() => setTimeout(() => reopen && reopen(), 50));
        console.error('Error details:', error);
      }
    },

    toNum(v) {
      if (v === '' || v == null) return null;
      const n = Number(v);
      return Number.isFinite(n) ? n : null;
    },

    // --- Computed list for city options (coerce both sides) ---
    get filteredCities() {
      const pid = this.toNum(this.form.prefecture_id);
      if (pid == null) return [];
      // Some APIs use `prefecture_prefecture_id`, others `prefecture_id`
      return (this.availableCities || []).filter((c) => {
        const fk = this.toNum(c.prefecture_prefecture_id ?? c.prefecture_id);
        return fk === pid;
      });
    },

    clear() {
      // 1) Reset filters (keep empty string, not null)
      this.searchKeyword = '';
      this.selectedArea = 'all';

      // 2) Reset pagination
      this.current_page = 1;

      // 3) Clear transient states/messages
      this.formErrors = {};
      this.csvImportMessage = '';
      this.csvImportSuccess = false;
      this.csvImportSummary = null;

      // 4) Reload list with clean query
      this.loadAreas(1);
    },
  };
}
