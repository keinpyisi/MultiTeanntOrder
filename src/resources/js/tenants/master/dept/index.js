import '../../bootstrap'; // ← relative to index.js location
export function init() {
  // your initialization logic
}
export default function master_depts_index() {
  return {
    activeModal: 'global_loading',
    isAddDialogOpen: false,
    isEditDialogOpen: false,
    searchKeyword: '',
    selectedDept: 'all',
    depts: [],
    last_page: 1,
    last_page_paginate: 1,
    per_page: 0,
    current_page: 1,
    availableDepts: [],
    loading: false,
    formErrors: {
      dept_name: null,
      dept_cd: null,
    },

    form: {
      dept_name: '',
      dept_cd: '',
      note: '',
    },
    isCsvImportOpen: false,
    csvImportFile: null,
    csvImportLoading: false,
    csvImportMessage: '',
    csvImportSuccess: false,
    csvImportSummary: null,
    csvExportLoading: false,
    // ===== Metrics (counts) =====
    totalCount: 0,
    pageSize: 0,
    get showingNow() {
      return Array.isArray(this.depts) ? this.depts.length : 0;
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

    async init() {
      // ローディング状態の初期化
      this.loading = true;
      this.loadingMessage = window.langs('lang.label_95d2b2f9');
      this.showProgress = true;
      this.loadingProgress = 0;

      // ローダーを表示
      this.activeModal = 'global_loading';
      this.loadingStartTime = Date.now();
      this.loadingTimer = setInterval(() => {
        this.loadingTime = Math.floor((Date.now() - this.loadingStartTime) / 1000);
      }, 1000);

      try {
        // 非同期タスクの実行（単一タスク）
        const results = await Promise.allSettled([
          this.loadDepts().then(() => {
            this.loadingProgress = 80;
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

        // ちらつき防止のためのローダーの最小表示時間を確保
        const elapsedTime = Date.now() - (this.loadingStartTime || Date.now());
        const remainingTime = Math.max(0, 500 - elapsedTime);

        if (remainingTime > 0) {
          await new Promise((resolve) => setTimeout(resolve, remainingTime));
        }

        // 完了アニメーション
        this.loadingProgress = 100;
        this.loadingMessage = window.langs('lang.label_265a7d5e');

        // 少し遅延を入れて100%の表示を見せる
        await new Promise((resolve) => setTimeout(resolve, 200));

        // モーダルの状態を更新
        this.activeModal = allSucceeded ? null : 'global_error';
      } catch (error) {
        console.error(window.langs('lang.label_bc18cb57'), error);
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

    async loadDepts(page = 1) {
      this.loading = true; // Start loading
      this.depts = [];
      const params = {
        page: page,
        keyword: this.searchKeyword,
      };
      const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/depts?page=${page}`, {
        params,
      });
      const { items, current_page, last_page, per_page, total } = this.normalizeListResponse(response);

      this.depts = (response.data.data.data || []).map((dept) => {
        return {
          dept_cd: dept?.dept_cd,
          dept_id: dept?.dept_id,
          dept_name: dept?.dept_name || '',
          note: dept?.note || '',
        };
      });
      this.current_page = current_page || page;
      this.last_page_paginate = last_page || 1;
      this.per_page = per_page || 0;

      // ▼ メトリクス
      this.pageSize = per_page || (this.depts?.length ?? 0);
      this.totalCount = total || (this.depts?.length ?? 0);
      this.loading = false; // End loading
    },

    get pageNumbers() {
      return Array.from({ length: this.last_page_paginate }, (_, i) => i + 1);
    },

    async addDept() {
      try {
        const cleanForm = {
          ...this.form,
        };
        await window.axios.post(`/api/backend/${tenant.tenant_name}/depts`, cleanForm);
        await window.Swal.fire(window.langs('lang.label_0efa980a'), window.langs('lang.label_737f1c15'), 'success');

        //  Only close modal after success
        this.isAddDialogOpen = false;
        this.resetForm();
        // Optionally reset form
        this.form = {
          dept_name: '',
          dept_cd: '',
          note: '',
        };
        this.totalCount += 1;
        await this.loadDepts();
      } catch (error) {
        if (error.response && error.response.status === 422) {
          // Clear previous errors
          this.formErrors = {
            dept_name: null,
            dept_cd: null,
          };

          // Laravel validation messages
          const errors = error.response.data.formattedErrors;

          // Assign messages to each field
          for (const key in errors) {
            if (this.formErrors.hasOwnProperty(key)) {
              this.formErrors[key] = errors[key].message;
            }
          }

          // Show SweetAlert
          window.Swal.fire({
            icon: 'error',
            title: window.Lang.input_error,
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
          // Handle 500 or any other error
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
    async editDept(deptId) {
      try {
        this.resetForm();
        this.formErrors = {};

        const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/depts/${deptId}`);
        const dept = response.data.data;

        this.form = {
          dept_name: dept.dept_name || '',
          dept_cd: dept.dept_cd || '',
          note: dept?.note || '',
        };

        this.selectedDept = dept;
        this.isEditDialogOpen = true;
      } catch (error) {
        console.error(window.langs('lang.label_d5bd4782'), error);
        window.Swal.fire(
          window.Lang.error_title,
          window.Lang.fetch_failed.replace(':name', window.langs('lang.department')),
          'error',
        );
      }
    },
    async updateDept() {
      try {
        const cleanForm = {
          ...this.form,
        };

        await window.axios.put(`/api/backend/${tenant.tenant_name}/depts/${this.selectedDept.dept_id}`, cleanForm);

        await window.Swal.fire(window.langs('lang.label_5cd7afcf'), window.langs('lang.label_d48b0577'), 'success');

        this.isEditDialogOpen = false;
        this.resetForm();
        this.loadDepts();
      } catch (error) {
        if (error.response && error.response.status === 422) {
          this.formErrors = {};

          const errors = error.response.data.formattedErrors || {};
          for (const key in errors) {
            this.formErrors[key] = errors[key].message;
          }

          window.Swal.fire({
            icon: 'error',
            title: window.Lang.input_error,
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
            title: window.Lang.update_error,
            text: error.response?.data?.message || window.Lang.unexpected_error,
          });

          console.error(window.langs('lang.label_bbbc2bf1'), error);
        }
      }
    },

    async deleteDept(deptId) {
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
          await window.axios.post(`/api/backend/${tenant.tenant_name}/depts/${deptId}`, {
            _method: 'DELETE',
          });

          this.depts = this.depts.filter((u) => u.dept_id !== deptId);
          // Update total and, if page is now empty, go back a page
          this.totalCount = Math.max(0, this.totalCount - 1);

          if (this.showingNow === 0 && this.current_page > 1) {
            // current page became empty — step back a page and reload
            await this.loadDepts(this.current_page - 1);
          } else {
            // Otherwise, reload the same page to fill the gap from the next record
            await this.loadDepts(this.current_page);
          }

          await window.Swal.fire(window.langs('lang.label_30830320'), window.langs('lang.label_b0dceade'), 'success');
        } catch (error) {
          console.error(window.langs('lang.label_e5e56c7c'), error);
          window.Swal.fire(
            window.Lang.error_title,
            window.Lang.delete_failed.replace(':name', window.langs('lang.department')),
            'error',
          );
        }
      }
    },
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

        const response = await window.axios.post(`/api/backend/${tenant.tenant_name}/dept/import_dept`, formData, {
          headers: { 'Content-Type': 'multipart/form-data' },
        });

        this.csvImportMessage = window.Lang.import_completed;
        this.csvImportSuccess = true;
        this.csvImportSummary = response.data.data?.summary || null;
        this.csvImportFile = null;
        await this.loadDepts();
      } catch (error) {
        const status = error.response?.status;
        if (status === 422) {
          const payload = error?.response?.data;
          // Some APIs put errors at top-level, others under .data — handle both.
          const core = payload?.data ?? {}; // keep .data only for fallback fields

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
      } finally {
        this.csvImportLoading = false;
      }
    },
    async downloadCsv() {
      try {
        this.csvExportLoading = true;
        const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/dept/export-csv`, {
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
        dept_name: '',
        dept_cd: '',
        note: '',
      };

      this.formErrors = {
        dept_name: null,
        dept_cd: null,
        note: null,
      };
    },
    changePage(page) {
      if (page > 0 && page <= this.last_page_paginate) {
        this.loadDepts(page);
      }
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
      // 1) Reset filters (keep strings; avoid null)
      this.searchKeyword = '';
      this.selectedDept = 'all';

      // 2) Reset pagination to first page
      this.current_page = 1;

      // 3) Clear transient messages/errors
      this.formErrors = {};
      this.csvImportMessage = '';
      this.csvImportSuccess = false; // or null, if you prefer tri-state
      this.csvImportSummary = null;
      this.isCsvImportOpen = false;

      // 4) Reload list with a clean query
      this.loadDepts(1);

      // 5) (Optional) focus back to the search input
      // this.$nextTick(() => this.$refs.searchInput?.focus?.());
    },
  };
}
