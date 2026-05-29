import '../../bootstrap'; // ← relative to index.js location
export function init() {
  // your initialization logic
}
export default function master_product_statuses_index() {
  return {
    activeModal: 'global_loading',
    isAddDialogOpen: false,
    isEditDialogOpen: false,
    searchKeyword: '',
    selectedCategory: 'all',
    categories: [],
    last_page: 1,
    last_page_paginate: 1,
    per_page: 0,
    current_page: 1,
    product_statuses: [],
    selectedStatus: null,
    availableCategories: [],
    loading: false,
    formErrors: [],
    form: {
      product_status: '',
      type: '', // ← サーバへ送る実体（hiddenに入れるならなくてもOK）
      typeFlags: { PUBLIC: true, ORDERABLE: true, DOWNLOADABLE: true }, // ← これを使う
    },
    isCsvImportOpen: false,
    csvImportFile: null,
    csvImportLoading: false,
    csvImportMessage: '',
    csvImportSuccess: false,
    csvImportSummary: null,
    csvImportErrors: {}, // ← 足りてないので追加
    csvInputKey: 0, // ← <input :key="csvInputKey"> を生かす

    // 進捗バー用（0〜100）
    uploadProgress: 0,
    importProgress: 0,
    // caption metrics
    totalCount: 0,
    pageSize: 0,
    _fromMeta: 0,
    _toMeta: 0,
    get showingFrom() {
      if (Number.isFinite(this._fromMeta) && this._fromMeta > 0) return this._fromMeta;
      const size = this.pageSize || (Array.isArray(this.product_statuses) ? this.product_statuses.length : 0);
      const total = this.totalCount || (Array.isArray(this.product_statuses) ? this.product_statuses.length : 0);
      if (!total || !size) return 0;
      const now = Array.isArray(this.product_statuses) ? this.product_statuses.length : 0;
      return (this.current_page - 1) * size + (now ? 1 : 0);
    },
    get showingTo() {
      if (Number.isFinite(this._toMeta) && this._toMeta > 0) return this._toMeta;
      const size = this.pageSize || (Array.isArray(this.product_statuses) ? this.product_statuses.length : 0);
      const total = this.totalCount || (Array.isArray(this.product_statuses) ? this.product_statuses.length : 0);
      if (!total || !size) return 0;
      return Math.min(this.current_page * size, total);
    },
    get percentShownSoFar() {
      return this.totalCount ? Math.round((this.showingTo / this.totalCount) * 100) : 0;
    },

    get totalProgress() {
      // アップロード50% + インポート50% の簡易合算
      return Math.min(100, this.uploadProgress * 0.5 + this.importProgress * 0.5);
    },
    csvExportLoading: false,

    async init() {
      // ローディング状態の初期化
      this.loading = true;
      this.loadingMessage = window.langs('lang.label_5a7f0a7b');
      this.showProgress = true;
      this.loadingProgress = 0;

      // グローバルローダーを表示
      this.activeModal = 'global_loading';
      this.loadingStartTime = Date.now();
      this.loadingTimer = setInterval(() => {
        this.loadingTime = Math.floor((Date.now() - this.loadingStartTime) / 1000);
      }, 1000);

      try {
        // 非同期タスクの実行（単一タスク）
        this.loadingProgress = 15; // 開始時に少し進捗を表示

        const results = await Promise.allSettled([
          this.loadProductStatuses().then(() => {
            this.loadingProgress = 75;
          }),
        ]);

        // デバッグ用のエラーログ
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
        this.loadingMessage = window.langs('lang.label_7db1acfb');

        // 少し遅延を入れて100%の表示を見せる
        await new Promise((resolve) => setTimeout(resolve, 200));

        // モーダルの状態を更新
        this.activeModal = allSucceeded ? null : 'global_error';
      } catch (error) {
        console.error(window.langs('lang.label_6be127fc'), error);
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

    async loadProductStatuses(page = 1) {
      this.loading = true;
      this.product_statuses = [];
      const params = { page, keyword: this.searchKeyword };

      const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/product_status?page=${page}`, {
        params,
      });

      this.product_statuses = (response.data.data.data || []).map((status) => {
        const type = status?.type || { PUBLIC: true, ORDERABLE: true, DOWNLOADABLE: true };

        // Determine readable product type based on boolean flags
        const product_type = [];

        if (type.PUBLIC) {
          product_type.push({ key: 'PUBLIC', value: window.langs('lang.label_59af8864') });
        } else {
          product_type.push({ key: 'PRIVATE', value: window.langs('lang.label_383c1329') });
        }

        if (type.PUBLIC) {
          // only add these if public
          product_type.push(
            type.ORDERABLE
              ? { key: 'ORDERABLE', value: window.langs('lang.label_bb9137f2') }
              : { key: 'NOT_ORDERABLE', value: window.langs('lang.label_f50cde59') },
          );
          product_type.push(
            type.DOWNLOADABLE
              ? { key: 'DOWNLOADABLE', value: window.langs('lang.label_e945d583') }
              : { key: 'NOT_DOWNLOADABLE', value: window.langs('lang.label_4359e2af') },
          );
        }

        return {
          product_status_id: status?.product_status_id,
          product_status: status?.product_status || '',
          type,
          product_type, //  new key added
        };
      });

      const meta = response?.data?.data ?? {};
      this.pageSize = Number(meta.per_page) || (this.product_statuses?.length ?? 0);
      this.totalCount = Number(meta.total) || (this.product_statuses?.length ?? 0);
      this._fromMeta = Number(meta.from) > 0 ? Number(meta.from) : 0;
      this._toMeta = Number(meta.to) > 0 ? Number(meta.to) : 0;

      this.loading = false;
    },
    badgeClass(item) {
      const key = item && item.key ? item.key : String(item);
      switch (key) {
        case 'PUBLIC':
          return 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100';
        case 'PRIVATE':
          return 'bg-gray-100 text-gray-700 ring-1 ring-gray-200';
        case 'ORDERABLE':
          return 'bg-sky-50 text-sky-700 ring-1 ring-sky-100';
        case 'NOT_ORDERABLE':
          return 'bg-amber-50 text-amber-800 ring-1 ring-amber-100';
        case 'DOWNLOADABLE':
          return 'bg-indigo-50 text-indigo-700 ring-1 ring-indigo-100';
        case 'NOT_DOWNLOADABLE':
          return 'bg-rose-50 text-rose-700 ring-1 ring-rose-100';
        default:
          return 'bg-gray-50 text-gray-700 ring-1 ring-gray-100';
      }
    },

    get pageNumbers() {
      return Array.from({ length: this.last_page_paginate }, (_, i) => i + 1);
    },

    async addProductStatus() {
      try {
        const cleanForm = {
          ...this.form,
          type: this.form.typeFlags, // ← send JSON flags
        };
        await window.axios.post(`/api/backend/${tenant.tenant_name}/product_status`, cleanForm);
        await window.Swal.fire(window.langs('lang.label_0efa980a'), window.langs('lang.label_f26188f8'), 'success');

        //  Only close modal after success
        this.isAddDialogOpen = false;
        this.resetForm();
        // Optionally reset form
        this.form = {
          product_status: '',
          type: '', // ← サーバへ送る実体（hiddenに入れるならなくてもOK）
          typeFlags: { PUBLIC: true, ORDERABLE: true, DOWNLOADABLE: true }, // ← これを使う
        };
        this.totalCount += 1;
        await this.loadProductStatuses();
      } catch (error) {
        if (error.response && error.response.status === 422) {
          // Clear previous errors
          this.formErrors = {
            product_status: null,
            product_status_type: null,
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
    async editProductStatus(statusId) {
      try {
        this.resetForm();
        this.formErrors = {};

        const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/product_status/${statusId}`);
        const status = response.data.data;

        //  define t from the response
        const t = status?.type || {};

        this.form = {
          product_status_id: status?.product_status_id ?? null,
          product_status: status?.product_status || '',
          // optional legacy field if you still use select-based UI
          product_status_type: status?.type || (window?.product_status_type ?? 'PUBLIC'),

          //  now use t safely
          typeFlags: {
            PUBLIC: !!t.PUBLIC,
            ORDERABLE: !!t.ORDERABLE,
            DOWNLOADABLE: !!t.DOWNLOADABLE,
          },
        };

        this.selectedStatus = status;
        this.isEditDialogOpen = true;
      } catch (error) {
        console.error('Failed to load status:', error);
        window.Swal.fire(window.Lang.error_title, 'Failed to load product status', 'error');
      }
    },
    async updateProductStatus() {
      try {
        const cleanForm = {
          ...this.form,
          type: this.form.typeFlags,
        };

        await window.axios.put(
          `/api/backend/${tenant.tenant_name}/product_status/${this.selectedStatus.product_status_id}`,
          cleanForm,
        );

        await window.Swal.fire(window.langs('lang.label_5cd7afcf'), window.langs('lang.label_bdc2f7b7'), 'success');

        this.isEditDialogOpen = false;
        this.resetForm();
        this.loadProductStatuses();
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

    async deleteProductStatus(statusId) {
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
          await window.axios.post(`/api/backend/${tenant.tenant_name}/product_status/${statusId}`, {
            _method: 'DELETE',
          });

          this.product_statuses = this.product_statuses.filter((u) => u.product_status_id !== statusId);
          // Update total and, if page is now empty, go back a page
          this.totalCount = Math.max(0, this.totalCount - 1);

          if (this.showingNow === 0 && this.current_page > 1) {
            // current page became empty — step back a page and reload
            await this.loadProductStatuses(this.current_page - 1);
          } else {
            // Otherwise, reload the same page to fill the gap from the next record
            await this.loadProductStatuses(this.current_page);
          }
          await window.Swal.fire(window.langs('lang.label_30830320'), window.langs('lang.label_f152f465'), 'success');
        } catch (error) {
          console.error(window.langs('lang.label_c27fbeaf'), error);
          window.Swal.fire(
            window.Lang.error_title,
            window.Lang.delete_failed.replace(':name', window.langs('lang.col_status')),
            'error',
          );
        }
      }
    },
    async submitCsvImport() {
      this.csvImportLoading = true;
      this.csvImportMessage = '';
      this.csvImportErrors = {};
      this.csvImportSuccess = null;
      this.uploadProgress = 0;
      this.importProgress = 0;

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
          `/api/backend/${tenant.tenant_name}/product_statuses/import`,
          formData,
          {
            headers: { 'Content-Type': 'multipart/form-data' },
            onUploadProgress: (e) => {
              if (e && e.total) {
                this.uploadProgress = Math.round((e.loaded * 100) / e.total);
              }
            },
          },
        );

        // インポート側はレスポンス到着時点で 100 とする（SSE 等があれば差し替え）
        this.importProgress = 100;

        // 取り出し：top-level or data.data の両対応
        const payload = response?.data ?? {};
        const summary = payload?.data?.summary ?? payload?.summary ?? null;

        this.csvImportSummary = summary;

        //  ここで確実に "updated" を文面へ反映
        if (summary) {
          const { total = 0, inserted = 0, updated = 0, skipped = 0, relations_created = 0 } = summary;
          this.csvImportMessage =
            `インポートが完了しました。` +
            `\n総数: ${total} 件` +
            `\n新規: ${inserted} 件` +
            `\n更新: ${updated} 件` + // ← 重要
            `\nスキップ: ${skipped} 件` +
            `\n関連作成: ${relations_created} 件`;
        } else {
          this.csvImportMessage = window.Lang.import_completed;
        }

        this.csvImportSuccess = true;
        this.csvImportFile = null;

        await this.loadProductStatuses();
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
        const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/product_statuses/export-csv`, {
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

    resetForm() {
      this.form = {
        status: '',
        type: '', // ← サーバへ送る実体（hiddenに入れるならなくてもOK）
        typeFlags: { PUBLIC: true, ORDERABLE: true, DOWNLOADABLE: true }, // ← これを使う
        product_status: '',
      };

      this.formErrors = {
        status: null,
        status_type: null,
        supplier_id: null,
        store_id: null,
        department_id: null,
        product_status: null,
      };
    },
    openAddModal() {
      this.resetForm(); // ensure clean form
      this.isEditDialogOpen = false;
      this.isAddDialogOpen = true;
    },

    closeAddModal() {
      this.isAddDialogOpen = false;
      this.resetForm();
    },

    openEditModal(status) {
      this.resetForm(); // start from clean state
      this.selectedStatus = status;

      const t = status?.type || {};
      this.form = {
        product_status_id: status?.product_status_id ?? null,
        product_status: status?.product_status || '',
        status: status?.product_status || '',
        type: '',
        typeFlags: {
          PUBLIC: !!t.PUBLIC,
          ORDERABLE: !!t.ORDERABLE,
          DOWNLOADABLE: !!t.DOWNLOADABLE,
        },
      };

      this.isAddDialogOpen = false;
      this.isEditDialogOpen = true;
    },

    closeEditModal() {
      this.isEditDialogOpen = false;
      this.resetForm();
    },
    resetCsvImportState() {
      this.csvImportFile = null;
      this.csvImportMessage = '';
      this.csvImportSuccess = false;
      this.csvImportSummary = null;
      this.csvImportErrors = {};
      this.csvImportLoading = false;
      this.uploadProgress = 0;
      this.importProgress = 0;
      this.csvInputKey++; // 同じファイルでも <input> をリセット
      this.isCsvImportOpen = false;
    },
    changePage(page) {
      if (page > 0 && page <= this.last_page_paginate) {
        this.loadProductStatuses(page);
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
    onEnterHotkey(e) {
      const isKw = e.target === this.$refs.kw;
      const hasMods = e.ctrlKey || e.metaKey || e.altKey || e.shiftKey;
      if (!isKw || hasMods || e.isComposing) return;
      e.preventDefault();
      this.loadProductStatuses(1);
    },
    onEscapeHotkey(e) {
      if (e.isComposing) return;
      this.searchKeyword = '';
      this.loadProductStatuses(1);
    },
    onSlashHotkey(e) {
      if (e.key !== '/' || e.ctrlKey || e.metaKey || e.altKey || e.isComposing) return;
      const tag = e.target && e.target.tagName ? e.target.tagName : '';
      const isFormField =
        ['INPUT', 'TEXTAREA', 'SELECT'].includes(tag) || (e.target && e.target.isContentEditable === true);
      if (isFormField) return;
      e.preventDefault();
      if (this.$refs.kw) this.$refs.kw.focus();
    },
    clear() {
      // 1) Reset filters
      this.searchKeyword = '';
      this.selectedCategory = 'all';

      // 2) Reset pagination
      this.current_page = 1;

      // 3) Clear transient UI/import state
      this.formErrors = {};
      this.csvImportMessage = '';
      this.csvImportSuccess = false; // or null if you prefer tri-state
      this.csvImportSummary = null;
      this.csvImportErrors = {};
      this.uploadProgress = 0;
      this.importProgress = 0;
      this.csvImportFile = null; // ← uncomment if you also want to drop the selected file
      // this.csvInputKey++;           // ← if your <input :key="csvInputKey"> needs a hard reset

      // 4) Reload fresh list
      this.loadProductStatuses(1);

      // 5) Optional: re-focus the search box
      // this.$nextTick(() => this.$refs?.kw?.focus?.());
    },
  };
}
