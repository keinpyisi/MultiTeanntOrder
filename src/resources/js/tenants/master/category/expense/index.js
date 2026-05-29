import '../../../bootstrap'; // ← relative to index.js location
export function init() {
  // your initialization logic
}
export default function master_expense_categories_index() {
  return {
    activeModal: 'global_loading',
    isAddDialogOpen: false,
    isEditDialogOpen: false,
    searchKeyword: '',
    selectedExpenseCategory: 'all',
    categories: [],
    last_page: 1,
    last_page_paginate: 1,
    per_page: 0,
    current_page: 1,
    availableExpenseCategories: [],
    loading: false,
    formErrors: [],
    form: {
      expenses_category_name: '',
      category_name: '',
      note: '',
    },
    isCsvImportOpen: false,
    csvImportFile: null,
    csvImportLoading: false,
    csvImportMessage: '',
    csvImportSuccess: false,
    csvImportSummary: null,
    csvExportLoading: false,
    // --- caption metrics ---
    totalCount: 0,
    pageSize: 0,
    _fromMeta: 0,
    _toMeta: 0,
    get showingFrom() {
      if (Number.isFinite(this._fromMeta) && this._fromMeta > 0) return this._fromMeta;
      const size = this.pageSize || (Array.isArray(this.expenseCategories) ? this.expenseCategories.length : 0);
      const total = this.totalCount || (Array.isArray(this.expenseCategories) ? this.expenseCategories.length : 0);
      if (!total || !size) return 0;
      const now = Array.isArray(this.expenseCategories) ? this.expenseCategories.length : 0;
      return (this.current_page - 1) * size + (now ? 1 : 0);
    },
    get showingTo() {
      if (Number.isFinite(this._toMeta) && this._toMeta > 0) return this._toMeta;
      const size = this.pageSize || (Array.isArray(this.expenseCategories) ? this.expenseCategories.length : 0);
      const total = this.totalCount || (Array.isArray(this.expenseCategories) ? this.expenseCategories.length : 0);
      if (!total || !size) return 0;
      return Math.min(this.current_page * size, total);
    },
    get percentShownSoFar() {
      return this.totalCount ? Math.round((this.showingTo / this.totalCount) * 100) : 0;
    },

    async init() {
      // ローディング状態の初期化
      this.loading = true;
      this.loadingMessage = window.langs('lang.label_41fd097f');
      this.showProgress = true;
      this.loadingProgress = 0;

      // ローダーを少し遅延させて表示（高速操作の場合のちらつき防止）
      const loaderTimeout = setTimeout(() => {
        this.activeModal = 'global_loading';
        this.loadingStartTime = Date.now();
        this.loadingTimer = setInterval(() => {
          this.loadingTime = Math.floor((Date.now() - this.loadingStartTime) / 1000);
        }, 1000);
      }, 300);

      try {
        // 経費カテゴリの読み込み開始
        const results = await Promise.allSettled([
          this.loadExpenseCategories().then(() => {
            this.loadingProgress = 100; // 単一タスクなので完了時に100%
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

        // 完了メッセージを表示
        if (allSucceeded) {
          this.loadingMessage = window.langs('lang.label_01bd3a4d');
          // 少し遅延を入れて完了メッセージを表示
          await new Promise((resolve) => setTimeout(resolve, 200));
        }

        // モーダルの状態を更新
        this.activeModal = allSucceeded ? null : 'global_error';
      } catch (error) {
        console.error(window.langs('lang.label_bc690ecf'), error);
        this.activeModal = 'global_error';
      } finally {
        // クリーンアップ
        clearTimeout(loaderTimeout);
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

    async loadExpenseCategories(page = 1) {
      this.loading = true; //  Start loading
      this.expenseCategories = [];
      const params = {
        page: page,
        keyword: this.searchKeyword,
      };
      const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/expense_category?page=${page}`, {
        params,
      });

      this.expenseCategories = (response.data.data.data || []).map((category) => {
        return {
          expenses_category_name: category?.expenses_category_name,
          expense_category_id: category?.expense_category_id,
          note: category?.note || '',
        };
      });
      // existing assignments...
      this.current_page = response.data.data.current_page || 1;
      this.last_page_paginate = response.data.data.last_page || 1;
      this.per_page = response.data.data.per_page || 0;

      // NEW: caption meta (prefer server; fallback to current page length)
      const meta = response?.data?.data ?? {};
      this.pageSize = Number(meta.per_page) || (this.expenseCategories?.length ?? 0);
      this.totalCount = Number(meta.total) || (this.expenseCategories?.length ?? 0);
      this._fromMeta = Number(meta.from) > 0 ? Number(meta.from) : 0;
      this._toMeta = Number(meta.to) > 0 ? Number(meta.to) : 0;

      this.loading = false; //  End loading
    },

    get pageNumbers() {
      return Array.from({ length: this.last_page_paginate }, (_, i) => i + 1);
    },

    async addExpenseCategory() {
      try {
        const cleanForm = {
          ...this.form,
        };
        await window.axios.post(`/api/backend/${tenant.tenant_name}/expense_category`, cleanForm);
        await window.Swal.fire(window.langs('lang.label_0efa980a'), window.langs('lang.label_7b190ac0'), 'success');

        //  Only close modal after success
        this.isAddDialogOpen = false;
        this.resetForm();
        // Optionally reset form
        this.form = {
          expenses_category_name: '',
          note: '',
          category_name: '',
        };
        this.totalCount += 1;
        await this.loadExpenseCategories();
      } catch (error) {
        if (error.response && error.response.status === 422) {
          // Clear previous errors
          this.formErrors = {
            expenses_category_name: null,
            note: null,
            category_name: null,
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
            confirmButtonText: window.Lang.yes,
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
            confirmButtonText: window.Lang.yes,
          }).then(() => {
            setTimeout(() => {
              this.isAddDialogOpen = true;
            }, 50);
          });
          console.error('Error details:', error);
        }
      }
    },
    async editExpenseCategory(catId) {
      try {
        this.resetForm();
        this.formErrors = {};

        const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/expense_category/${catId}`);
        const category = response.data.data;

        this.form = {
          expense_category_id: category?.expense_category_id,
          category_name: category.expenses_category_name || '',
          note: category.note || '',
        };

        this.selectedExpenseCategory = category;
        this.isEditDialogOpen = true;
      } catch (error) {
        console.error(window.langs('lang.label_e602c320'), error);
        window.Swal.fire(
          window.langs('lang.error_title'),
          window.Lang.fetch_failed.replace(':name', window.langs('lang.label_f528efdb')),
          'error',
        );
      }
    },
    async updateExpenseCategory() {
      try {
        const cleanForm = {
          ...this.form,
        };

        await window.axios.put(
          `/api/backend/${tenant.tenant_name}/expense_category/${this.selectedExpenseCategory.expense_category_id}`,
          cleanForm,
        );

        await window.Swal.fire(window.langs('lang.label_5cd7afcf'), window.langs('lang.label_169bb61a'), 'success');

        this.isEditDialogOpen = false;
        this.resetForm();
        this.loadExpenseCategories();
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

    async deleteExpenseCategory(catId) {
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
          await window.axios.post(`/api/backend/${tenant.tenant_name}/expense_category/${catId}`, {
            _method: 'DELETE',
          });

          this.expenseCategories = this.expenseCategories.filter((u) => u.expense_category_id !== catId);
          // Update total and, if page is now empty, go back a page
          this.totalCount = Math.max(0, this.totalCount - 1);

          if (this.showingNow === 0 && this.current_page > 1) {
            // current page became empty — step back a page and reload
            await this.loadExpenseCategories(this.current_page - 1);
          } else {
            // Otherwise, reload the same page to fill the gap from the next record
            await this.loadExpenseCategories(this.current_page);
          }

          await window.Swal.fire(window.langs('lang.label_30830320'), window.langs('lang.label_9b9a0fe5'), 'success');
        } catch (error) {
          console.error(window.langs('lang.label_aa5cfeaf'), error);
          window.Swal.fire(window.Lang.error_title, window.Lang.unexpected_error, 'error');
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

        const response = await window.axios.post(
          `/api/backend/${tenant.tenant_name}/expense_categories/import_category`,
          formData,
          {
            headers: { 'Content-Type': 'multipart/form-data' },
          },
        );

        this.csvImportMessage = window.Lang.import_completed;
        this.csvImportSuccess = true;
        this.csvImportSummary = response.data.data?.summary || null;
        this.csvImportFile = null;
        await this.loadExpenseCategories();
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
        const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/expense_categories/export-csv`, {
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
          console.error(window.Lang.export_failed.replace(':name', 'CSV'), error);
          window.Swal.fire(window.Lang.error_title, window.Lang.export_failed.replace(':name', 'CSV'), 'error');
        }
      } finally {
        this.csvExportLoading = false;
      }
    },

    resetForm() {
      this.form = {
        expenses_category_name: '',
        note: '',
      };

      this.formErrors = {
        expenses_category_name: null,
        note: null,
      };
    },

    changePage(page) {
      if (page > 0 && page <= this.last_page_paginate) {
        this.loadExpenseCategories(page);
      }
    },
    handleCsvFileChange(event) {
      this.csvImportFile = event.target.files[0];
      this.csvImportMessage = '';
      this.csvImportSuccess = false;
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
      // 1) Filters
      this.searchKeyword = '';
      this.selectedExpenseCategory = 'all';

      // 2) Pagination
      this.current_page = 1;

      // 3) Form / errors
      this.formErrors = {};

      // 4) CSV modal state
      this.csvImportMessage = '';
      this.csvImportSuccess = false; // or null if you use tri-state
      this.csvImportSummary = null;
      this.csvImportErrors = {};
      this.csvImportLoading = false;
      this.csvImportFile = null; // ← uncomment if you also want to clear the chosen file
      this.isCsvImportOpen = false; // ← uncomment if you want to close the CSV modal too

      // 5) Refresh list
      this.loadExpenseCategories(1);

      // 6) Optional: focus the search box
      // this.$nextTick(() => this.$refs?.kw?.focus?.());
    },
  };
}
