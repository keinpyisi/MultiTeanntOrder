import '../../bootstrap'; // ← relative to index.js location
export function init() {
  // your initialization logic
}
export default function master_deliveries_index() {
  const dbg = (...args) => {
    console.log('[delivery/edit]', ...args);
  };

  return {
    activeModal: 'global_loading',
    isAddDialogOpen: false,
    isEditDialogOpen: false,
    isApiTestOpen: false,
    viewMode: 'json',
    apiTestResponse: '',
    searchKeyword: '',
    selectedDept: 'all',
    deliveries: [],
    selectedDelivery: null,
    last_page: 1,
    last_page_paginate: 1,
    per_page: 0,
    current_page: 1,
    availableDelivery: [],
    loading: false,
    formErrors: {
      service_name: null,
      description: null,
      api: null,
      request_key: null,
      param: null,
    },
    form: {
      service_name: '',
      description: '',
      api: '',
      request_key: '',
      method: 'GET',
    },
    paramEntries: [],
    isCsvImportOpen: false,
    csvImportFile: null,
    csvImportLoading: false,
    csvImportMessage: '',
    csvImportSuccess: false,
    csvImportSummary: null,
    csvExportLoading: false,
    // async fetchAllDelivery() {
    //   const allDepts = [];
    //   let page = 1;
    //   let lastPage = 1;

    //   do {
    //     const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/depts`, {
    //       params: { page },
    //     });

    //     const data = response.data.data;

    //     allDepts.push(...(data.data || [])); // data.data is the actual items
    //     lastPage = data.last_page;
    //     page++;
    //   } while (page <= lastPage);

    //   this.availableDepts = allDepts;
    // },
    // ▼ 追加：一覧APIの正規化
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

    // ▼ 追加：メトリクス state / getter
    totalCount: 0,
    pageSize: 0,
    get showingNow() {
      return Array.isArray(this.deliveries) ? this.deliveries.length : 0;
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

    // --- メソッド ---
    addParam() {
      this.paramEntries.push({ key: '', value: '' });
    },
    removeParam(index) {
      this.paramEntries.splice(index, 1);
    },
    // JSON を整形（2スペースインデント）
    formatJSON(str) {
      try {
        const obj = typeof str === 'string' ? JSON.parse(str) : str;
        return JSON.stringify(obj, null, 1);
      } catch {
        return str; // パースできなかったらそのまま
      }
    },

    // HTML を簡易整形（タグ同士の間に改行を挿入）
    formatHTML(str) {
      return str
        .replace(/>\s*</g, '>\n<') // タグの切れ目で改行
        .split('\n')
        .map((line) => line.trim()) // 各行トリム
        .map((line) => '  ' + line) // インデント（お好みで調整）
        .join('\n');
    },

    async init() {
      // ローディング状態の初期化
      this.loading = true;
      this.loadingMessage = window.langs('lang.label_3aff27b8');
      this.showProgress = true;
      this.loadingProgress = 0;

      // ローダーを表示
      this.activeModal = 'global_loading';
      this.loadingStartTime = Date.now();
      this.loadingTimer = setInterval(() => {
        this.loadingTime = Math.floor((Date.now() - this.loadingStartTime) / 1000);
      }, 1000);

      try {
        // 非同期タスクの実行
        const results = await Promise.allSettled([
          this.loadDelivery().then(() => {
            this.loadingMessage = window.langs('lang.label_318ab2b2');
            this.loadingProgress = 90;
          }),
          // this.fetchAllDepts().then(() => {
          //   this.loadingMessage = window.langs('lang.label_c4e864c5');
          //   this.loadingProgress = 80;
          // }),
        ]);

        // デバッグ用のログ記録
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
        this.loadingMessage = window.langs('lang.label_46f58c04');

        // 少し遅延を入れて100%の表示を見せる
        await new Promise((resolve) => setTimeout(resolve, 200));

        // モーダルの状態を更新
        this.activeModal = allSucceeded ? null : 'global_error';
      } catch (error) {
        console.error(window.langs('lang.label_bc690ecf'), error);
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
    async loadDelivery(page = 1) {
      this.loading = true; // Start loading
      this.deliveries = [];
      const params = {
        page: page,
        keyword: this.searchKeyword,
      };
      const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/deliveries?page=${page}`, {
        params,
      });
      const { items, current_page, last_page, per_page, total } = this.normalizeListResponse(response);

      this.deliveries = (response.data.data.data || []).map((delivery) => {
        return {
          delivery_id: delivery?.delivery_id,
          service_name: delivery?.service_name || '',
          description: delivery?.description || '',
          api: delivery?.api || '',
          request_key: delivery?.request_key || '',
          param: delivery?.param || [],
          method: delivery?.method || '',
        };
      });
      this.current_page = response.data.data.current_page || 1;
      this.last_page_paginate = response.data.data.last_page || 1;
      this.per_page = response.data.data.per_page || 0;
      this.pageSize = per_page || (this.deliveries?.length ?? 0);
      this.totalCount = total || (this.deliveries?.length ?? 0);
      this.loading = false; // End loading
    },

    get pageNumbers() {
      return Array.from({ length: this.last_page_paginate }, (_, i) => i + 1);
    },

    async addDelivery() {
      try {
        // 送信前にオブジェクト化
        const paramObj = Object.fromEntries(
          this.paramEntries.map((e) => [
            e.key,
            (() => {
              try {
                return JSON.parse(e.value);
              } catch {
                return e.value;
              }
            })(),
          ]),
        );

        const cleanForm = {
          service_name: this.form.service_name,
          description: this.form.description,
          api: this.form.api,
          request_key: this.form.request_key,
          param: paramObj,
          method: this.form.method,
        };
        await window.axios.post(`/api/backend/${tenant.tenant_name}/deliveries`, cleanForm);
        await window.Swal.fire(window.langs('lang.label_0efa980a'), window.langs('lang.label_5abc8d99'), 'success');

        //  Only close modal after success
        this.isAddDialogOpen = false;
        this.resetForm();
        // Optionally reset form
        this.form = {
          service_name: '',
          description: '',
          api: '',
          request_key: '',
          param: '',
        };
        this.totalCount += 1;
        await this.loadDelivery();
      } catch (error) {
        if (error.response && error.response.status === 422) {
          // Clear previous errors
          this.formErrors = {
            service_name: null,
            description: null,
            api: null,
            request_key: null,
            param: null,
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
    async editDelivery(deliveryId) {
      try {
        //dbg('click', { deliveryId });
        // Rebuild edit state atomically to avoid stale array growth across re-renders.
        this.formErrors = {};
        this.paramEntries = [];
        this.isApiTestOpen = false;
        this.activeModal = null;

        //dbg('before fetch', `/api/backend/${tenant.tenant_name}/deliveries/${deliveryId}`);
        const { data } = await window.axios.get(`/api/backend/${tenant.tenant_name}/deliveries/${deliveryId}`);
        //dbg('fetch success', data);
        const delivery = data.data;
        if (!delivery) {
          //dbg('no delivery payload', data);
          throw new Error('Delivery payload is empty');
        }

        // 基本フィールド設定
        this.form = {
          service_name: delivery.service_name || '',
          description: delivery.description || '',
          api: delivery.api || '',
          request_key: delivery.request_key || '',
          method: delivery.method || 'GET',
        };

        // paramEntries をオブジェクト→配列に変換（replace, not append）
        this.paramEntries = Object.entries(delivery.param || {}).map(([k, v]) => ({
          key: k,
          value: typeof v === 'string' ? v : JSON.stringify(v),
        }));
        this.selectedDelivery = delivery;
        // Keep this synchronous and Alpine-version-safe.
        this.isEditDialogOpen = true;
        // dbg('modal open set', {
        //   isEditDialogOpen: this.isEditDialogOpen,
        //   selectedDeliveryId: this.selectedDelivery?.delivery_id,
        //   paramEntries: this.paramEntries.length,
        // });
      } catch (error) {
        console.error('[delivery/edit] failed', {
          message: error?.message,
          responseStatus: error?.response?.status,
          responseData: error?.response?.data,
          stack: error?.stack,
        });
        window.Swal.fire(
          window.Lang.error_title,
          window.Lang.fetch_failed.replace(':name', window.langs('lang.label_927751ff')),
          'error',
        );
      }
    },
    async updateDelivery() {
      try {
        const paramObj = Object.fromEntries(
          this.paramEntries.map(({ key, value }) => {
            try {
              return [key, JSON.parse(value)];
            } catch {
              return [key, value];
            }
          }),
        );

        const payload = {
          service_name: this.form.service_name,
          description: this.form.description,
          api: this.form.api,
          request_key: this.form.request_key,
          method: this.form.method,
          param: paramObj,
        };

        await window.axios.put(
          `/api/backend/${tenant.tenant_name}/deliveries/${this.selectedDelivery.delivery_id}`,
          payload,
        );

        await window.Swal.fire(window.langs('lang.label_5cd7afcf'), window.langs('lang.label_68489934'), 'success');

        this.isEditDialogOpen = false;
        this.resetForm();
        this.loadDelivery();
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

    async deleteDelivery(deliveryId) {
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
          await window.axios.post(`/api/backend/${tenant.tenant_name}/deliveries/${deliveryId}`, {
            _method: 'DELETE',
          });

          this.deliveries = this.deliveries.filter((u) => u.delivery_id !== deliveryId);
          this.totalCount = Math.max(0, this.totalCount - 1);

          if (this.showingNow === 0 && this.current_page > 1) {
            // current page became empty — step back a page and reload
            await this.loadDelivery(this.current_page - 1);
          } else {
            // Otherwise, reload the same page to fill the gap from the next record
            await this.loadDelivery(this.current_page);
          }
          await window.Swal.fire(window.langs('lang.label_30830320'), window.langs('lang.label_e4309e68'), 'success');
        } catch (error) {
          console.error(window.langs('lang.label_267b6d53'), error);
          window.Swal.fire(
            window.Lang.error_title,
            window.Lang.delete_failed.replace(':name', window.langs('lang.label_1b286507')),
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

        const response = await window.axios.post(
          `/api/backend/${tenant.tenant_name}/delivery/import_delivery`,
          formData,
          {
            headers: { 'Content-Type': 'multipart/form-data' },
          },
        );

        this.csvImportMessage = window.Lang.import_success;
        this.csvImportSuccess = true;
        this.csvImportSummary = response.data.data?.summary || null;
        this.csvImportFile = null;
        await this.loadDelivery();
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
        const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/delivery/export-csv`, {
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
    // “Create 用” のテストメソッド
    async testApi() {
      // 既存のモーダルを閉じておく
      this.isEditDialogOpen = false;
      this.isAddDialogOpen = false;

      try {
        // paramEntries→オブジェクト
        const payload = Object.fromEntries(
          this.paramEntries.map(({ key, value }) => {
            try {
              return [key, JSON.parse(value)];
            } catch {
              return [key, value];
            }
          }),
        );

        const response = await window.axios.post(`/api/backend/${tenant.tenant_name}/delivery/test_connection`, {
          api: this.form.api,
          method: this.form.method,
          request_key: this.form.request_key,
          param: payload, // payload is already an object from above
        });

        // backend returns { status, data: { raw, parsed } or string }
        this.apiTestResponse = response.data.data;
      } catch (e) {
        console.error(e);
        this.apiTestResponse = `Error: ${e.response?.status || ''} ${e.message}`;
      } finally {
        this.isApiTestOpen = true;
      }
    },
    async testDeliveryApi(deliveryId) {
      try {
        // 編集モーダルが開いていれば閉じる
        this.isEditDialogOpen = false;
        this.isAddDialogOpen = false;

        // Laravel 側で API 呼び出しを行い JSON を返す
        const { data } = await window.axios.get(`/api/backend/${tenant.tenant_name}/delivery/test_api/${deliveryId}`);
        // data.data がオブジェクト or HTML文字列 (or {raw, parsed})
        this.apiTestResponse = data.data;
      } catch (e) {
        console.error(e);
        this.apiTestResponse = `Error: ${e.response?.status || ''} ${e.message}`;
      } finally {
        this.isApiTestOpen = true;
      }
    },

    resetForm() {
      this.form = {
        service_name: '',
        description: '',
        api: '',
        request_key: '',
        param: '',
      };

      this.formErrors = {
        service_name: null,
        description: null,
        api: null,
        request_key: null,
        param: null,
      };
      this.paramEntries = [];
    },
    changePage(page) {
      if (page > 0 && page <= this.last_page_paginate) {
        this.loadDelivery(page);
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
      this.selectedDept = 'all'; // if unused, harmless

      // 2) Reset pagination
      this.current_page = 1;

      // 3) Clear transient UI states/messages
      this.formErrors = {};
      this.csvImportMessage = '';
      this.csvImportSuccess = false; // use null if you prefer tri-state
      this.csvImportSummary = null;
      this.isCsvImportOpen = false;

      // API test preview panel cleanup
      this.apiTestResponse = '';
      this.isApiTestOpen = false;

      // 4) Reload list with a clean query
      this.loadDelivery(1);

      // 5) (Optional) focus back to the search box
      this.$nextTick(() => this.$refs.searchInput?.focus?.());
    },
  };
}
