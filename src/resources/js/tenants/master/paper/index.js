import '../../bootstrap'; // ← relative to index.js location
export function init() {
  // your initialization logic
}
export default function master_papers_index() {
  return {
    activeModal: 'global_loading',
    isAddDialogOpen: false,
    isEditDialogOpen: false,

    // filters & data
    searchKeyword: '',
    selectedPaper: null,
    papers: [],
    loading: false,

    // pagination
    current_page: 1,
    last_page: 1,
    last_page_paginate: 1,
    per_page: 0,
    totalCount: 0,
    pageSize: 0,

    // (kept for parity; remove if unused)
    last_page_paginate: 1,

    // form errors
    formErrors: {
      paper_name: null,
      paper_type: null,
      paper_size: null,
      printing_color_front: null,
      printing_color_back: null,
      printing_machine: null,
      printing_unit_price: null,
    },

    // form model
    form: {
      paper_name: '',
      paper_type: '',
      paper_size: '',
      printing_color_front: '',
      printing_color_back: '',
      printing_machine: '',
      printing_unit_price: '',
    },

    // CSV
    isCsvImportOpen: false,
    csvImportFile: null,
    csvImportLoading: false,
    csvImportMessage: '',
    csvImportSuccess: false,
    csvImportSummary: null,
    csvExportLoading: false,

    // caption helpers
    get showingNow() {
      return Array.isArray(this.papers) ? this.papers.length : 0;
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

    // normalize API list response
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
      const total = Number(meta?.total) || (Array.isArray(items) ? items.length : 0);

      return { items, current_page, last_page, per_page, total };
    },

    async init() {
      this.loading = true;
      this.activeModal = 'global_loading';
      this.loadingStartTime = Date.now();
      this.loadingTimer = setInterval(() => {
        this.loadingTime = Math.floor((Date.now() - this.loadingStartTime) / 1000);
      }, 1000);

      try {
        const results = await Promise.allSettled([this.loadPapers()]);
        const allSucceeded = results.every((r) => r.status === 'fulfilled');
        const elapsed = Date.now() - (this.loadingStartTime || Date.now());
        const remaining = Math.max(0, 500 - elapsed);
        if (remaining > 0) await new Promise((r) => setTimeout(r, remaining));
        this.activeModal = allSucceeded ? null : 'global_error';
      } catch (error) {
        console.error(window.langs('lang.label_c65da8fd'), error);
        this.activeModal = 'global_error';
      } finally {
        clearInterval(this.loadingTimer);
        this.loading = false;
        this.loadingTime = 0;
      }
    },

    async loadPapers(page = 1) {
      this.loading = true;
      this.papers = [];
      try {
        const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/papers`, {
          params: { page, keyword: this.searchKeyword },
        });

        const { items, current_page, last_page, per_page, total } = this.normalizeListResponse(response);

        this.papers = items.map((paper) => ({
          paper_id: paper?.paper_id,
          paper_name: paper?.paper_name,
          paper_type: paper?.paper_type,
          paper_size: paper?.paper_size,
          printing_color_front: paper?.printing_color_front,
          printing_color_back: paper?.printing_color_back,
          printing_machine: paper?.printing_machine,
          printing_unit_price: paper?.printing_unit_price,
        }));

        this.current_page = current_page || page;
        this.last_page = last_page || 1;
        this.last_page_paginate = this.last_page; // keep both in sync if your table uses last_page_paginate
        this.per_page = per_page || this.papers.length;
        this.pageSize = this.per_page;
        this.totalCount = total || this.papers.length;
      } catch (e) {
        console.error('loadPapers failed:', e);
        this.current_page = 1;
        this.last_page = 1;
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

    async addPaper() {
      try {
        const cleanForm = {
          ...this.form,
          printing_unit_price: this.form.printing_unit_price ? Number(this.form.printing_unit_price) : null,
          paper_type: this.form.paper_type || null,
          paper_size: this.form.paper_size || null,
          printing_color_front: this.form.printing_color_front || null,
          printing_color_back: this.form.printing_color_back || null,
          printing_machine: this.form.printing_machine || null,
          paper_name: this.form.paper_name || null,
        };
        await window.axios.post(`/api/backend/${tenant.tenant_name}/papers`, cleanForm);
        await window.Swal.fire(window.langs('lang.label_0efa980a'), window.langs('lang.label_52073252'), 'success');
        this.isAddDialogOpen = false;
        this.resetForm();
        this.totalCount += 1;
        await this.loadPapers(1);
      } catch (error) {
        if (error.response && error.response.status === 422) {
          this.formErrors = {
            paper_name: null,
            paper_type: null,
            paper_size: null,
            printing_color_front: null,
            printing_color_back: null,
            printing_machine: null,
            printing_unit_price: null,
          };
          const errors = error.response.data.formattedErrors || {};
          for (const key in errors) {
            if (this.formErrors.hasOwnProperty(key)) this.formErrors[key] = errors[key].message;
          }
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

    async editPaper(paperId) {
      try {
        this.resetForm();
        this.formErrors = {};
        const { data } = await window.axios.get(`/api/backend/${tenant.tenant_name}/papers/${paperId}`);
        const paper = data.data;
        this.form = {
          paper_name: paper.paper_name || '',
          paper_type: paper.paper_type || '',
          paper_size: paper.paper_size || '',
          printing_color_front: paper.printing_color_front || '',
          printing_color_back: paper.printing_color_back || '',
          printing_machine: paper.printing_machine || '',
          printing_unit_price: paper.printing_unit_price || '',
        };
        this.selectedPaper = paper;
        this.isEditDialogOpen = true;
      } catch (error) {
        console.error(window.langs('lang.label_31f0265f'), error);
        window.Swal.fire(
          window.Lang.error_title,
          window.Lang.fetch_failed.replace(':name', window.langs('lang.papers')),
          'error',
        );
      }
    },

    async updatePaper() {
      try {
        const cleanForm = {
          ...this.form,
          printing_unit_price: this.form.printing_unit_price ? Number(this.form.printing_unit_price) : null,
        };
        await window.axios.put(`/api/backend/${tenant.tenant_name}/papers/${this.selectedPaper.paper_id}`, cleanForm);
        await window.Swal.fire(window.langs('lang.label_5cd7afcf'), window.langs('lang.label_493b5e45'), 'success');
        this.isEditDialogOpen = false;
        this.resetForm();
        await this.loadPapers(this.current_page);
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

    async deletePaper(paperId) {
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
        await window.axios.post(`/api/backend/${tenant.tenant_name}/papers/${paperId}`, { _method: 'DELETE' });
        this.papers = this.papers.filter((u) => u.paper_id !== paperId);
        // Update total and, if page is now empty, go back a page
        this.totalCount = Math.max(0, this.totalCount - 1);

        if (this.showingNow === 0 && this.current_page > 1) {
          // current page became empty — step back a page and reload
          await this.loadPapers(this.current_page - 1);
        } else {
          // Otherwise, reload the same page to fill the gap from the next record
          await this.loadPapers(this.current_page);
        }
        await window.Swal.fire(window.langs('lang.label_30830320'), window.langs('lang.label_b5710407'), 'success');
      } catch (error) {
        console.error(window.langs('lang.label_f0745c7c'), error);
        window.Swal.fire(
          window.Lang.error_title,
          window.Lang.delete_failed.replace(':name', window.langs('lang.papers')),
          'error',
        );
      }
    },

    // CSV handlers unchanged from your version
    async submitCsvImport() {
      this.csvImportLoading = true;
      this.csvImportMessage = '';
      this.csvImportErrors = {}; // reset error map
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

        const response = await window.axios.post(`/api/backend/${tenant.tenant_name}/paper/import_paper`, formData, {
          headers: { 'Content-Type': 'multipart/form-data' },
        });

        this.csvImportMessage = window.Lang.import_completed;
        this.csvImportSuccess = true;
        this.csvImportSummary = response.data.data?.summary || null;
        this.csvImportFile = null;
        await this.loadPapers();
      } catch (error) {
        const status = error.response?.status;
        if (status === 422) {
          const payload = error?.response?.data;
          const core = payload?.data ?? {};

          const rawTop = payload?.formattedErrors ?? payload?.errors ?? null;
          const rawData = core?.formattedErrors ?? core?.errors ?? null;
          const raw = rawTop || rawData || {};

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
        const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/paper/export-csv`, {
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
          if (matches) {
            filename = decodeURIComponent(matches[1]);
          }
        }

        // 3) Fallback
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
          console.error(window.langs('lang.label_ce2b70a2'), error);
          window.Swal.fire(window.Lang.error_title, window.Lang.export_failed.replace(':name', 'CSV'), 'error');
        }
      } finally {
        this.csvExportLoading = false;
      }
    },

    resetForm() {
      this.form = {
        paper_name: '',
        paper_type: '',
        paper_size: '',
        printing_color_front: '',
        printing_color_back: '',
        printing_machine: '',
        printing_unit_price: '',
      };
      this.formErrors = {
        paper_name: null,
        paper_type: null,
        paper_size: null,
        printing_color_front: null,
        printing_color_back: null,
        printing_machine: null,
        printing_unit_price: null,
      };
    },

    changePage(page) {
      if (page > 0 && page <= this.last_page_paginate) this.loadPapers(page);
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
      this.selectedPaper = 'all';
      this.current_page = 1;

      this.formErrors = {};
      this.csvImportMessage = '';
      this.csvImportSuccess = false;
      this.csvImportSummary = null;
      this.isCsvImportOpen = false;

      this.loadPapers(1);
    },
  };
}
