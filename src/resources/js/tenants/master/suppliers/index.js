// resources/js/tenant/back/master_suppliers_index.js
import '../../bootstrap';

export function init() {
  // reserved for later
}

// 便利関数
const addDefaults = () => ({
  supplier_name: '',
  note: '',
  /** 区分: UI はラジオ（API は category_types に変換） */
  category_kind: 'honbu',
  linked_honbu_supplier_ids: [],
  // === Billing ===
  billing_closing_day: '', // '' = 未設定
  billing_rule_month_offset: '1', // default: 翌月
  billing_rule_day: '', // '' = 未設定
});
const editDefaults = () => ({
  supplier_key: '',
  supplier_id: '',
  supplier_name: '',
  note: '',
  category_kind: 'honbu',
  linked_honbu_supplier_ids: [],
  // === Billing ===
  billing_closing_day: '',
  billing_rule_month_offset: '1',
  billing_rule_day: '',
});

export default function master_suppliers_index() {
  return {
    activeModal: 'global_loading',
    // ===== UI flags =====
    isAddDialogOpen: false,
    isEditDialogOpen: false,
    isCsvImportOpen: false,
    csvInputKey: 0,
    // ===== List/Paging/Search =====
    searchKeyword: '',
    suppliers: [],
    last_page: 1,
    per_page: 0,
    current_page: 1,
    last_page_paginate: 1,
    loading: false,

    // ===== Forms (分離) =====
    formAdd: addDefaults(),
    formEdit: editDefaults(),
    formErrorsAdd: {},
    formErrorsEdit: {},

    // ===== CSV =====
    csvImportFile: null,
    csvImportLoading: false,
    csvImportMessage: '',
    csvImportSuccess: null,
    csvImportSummary: null,
    csvImportErrors: {},
    csvExportLoading: false,

    /** 本部のみのサプライヤー（営業部時のマルチセレクト候補） */
    honbuParentOptions: [],

    /** select-multi 用 { [supplier_id]: name } */
    honbuParentOptionsById: {},

    // NEW
    totalCount: 0,
    pageSize: 0,

    get showingNow() {
      return Array.isArray(this.suppliers) ? this.suppliers.length : 0;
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

    formatCategoryDisplay(types) {
      const t = Array.isArray(types) && types.length ? types : ['honbu'];
      const parts = [];
      if (t.includes('honbu')) parts.push('本部');
      if (t.includes('eigyoubu')) parts.push('営業部');
      return parts.join('・');
    },

    // ===== Lifecycle =====
    async init() {
      // ローディング状態の初期化
      this.loading = true;
      this.loadingMessage = window.langs('lang.label_4e797f9d');
      this.showProgress = true;
      this.loadingProgress = 0;

      // グローバルローディングオーバーレイを表示
      this.activeModal = 'global_loading';
      this.loadingStartTime = Date.now();
      this.loadingTimer = setInterval(() => {
        this.loadingTime = Math.floor((Date.now() - this.loadingStartTime) / 1000);
      }, 1000);

      try {
        // 非同期タスクの実行（単一タスク）
        this.loadingProgress = 20; // 開始時に少し進捗を表示

        const results = await Promise.allSettled([
          this.loadSuppliers(1).then(() => {
            this.loadingProgress = 70;
          }),
        ]);

        // 成功または失敗を判断
        const allSucceeded = results.every((r) => r.status === 'fulfilled');

        // デバッグ用：失敗したタスクのログ記録
        results.forEach((r, i) => {
          if (r.status === 'rejected') {
            console.error(`タスク ${i} が失敗しました:`, r.reason);
          }
        });

        // UIの初期化
        this.loadingMessage = window.langs('lang.label_7ddef8fc');
        this.loadingProgress = 85;

        // モーダル開閉のたびにセーフ初期化
        this.$watch('isAddDialogOpen', (v) => {
          if (v) {
            this.formAdd = addDefaults();
            this.formErrorsAdd = {};
            this.loadHonbuParentOptions(null);
          }
        });
        this.$watch('isEditDialogOpen', (v) => {
          if (!v) {
            this.formEdit = editDefaults();
            this.formErrorsEdit = {};
          }
        });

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
        console.error(window.langs('lang.label_181038ff'), error);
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

    // ===== API: List =====
    async loadSuppliers(page = 1) {
      this.loading = true;
      try {
        const params = {
          page,
          keyword: this.searchKeyword || '',
          _t: Date.now(), // ← キャッシュ回避
        };
        const url = `/api/backend/${tenant.tenant_name}/suppliers`;
        const res = await window.axios.get(url, { params });

        const p = res?.data?.data || {};
        const rows = p?.data || [];

        this.suppliers = rows.map((s) => {
          const categoryTypes =
            Array.isArray(s?.category_types) && s.category_types.length ? s.category_types : ['honbu'];
          const linkedLabel =
            s?.linked_honbu_display != null && String(s.linked_honbu_display).trim() !== ''
              ? String(s.linked_honbu_display)
              : '—';
          return {
            supplier_key: s?.supplier_key ?? '',
            supplier_id: s?.supplier_id,
            supplier_name: s?.supplier_name ?? '',
            note: s?.note ?? '',
            category_types: categoryTypes,
            category_display: this.formatCategoryDisplay(categoryTypes),
            linked_honbu_display: linkedLabel,
          };
        });

        this.current_page = Number(p?.current_page ?? 1);
        this.last_page_paginate = Number(p?.last_page ?? 1);
        this.per_page = Number(p?.per_page ?? 0);

        // NEW  robust fallback if API doesn't return total/per_page
        this.pageSize = this.per_page || rows.length;
        this.totalCount = Number(p?.total ?? 0) || rows.length;
      } finally {
        this.loading = false;
      }
    },

    get pageNumbers() {
      return Array.from({ length: this.last_page_paginate }, (_, i) => i + 1);
    },

    changePage(page) {
      if (page > 0 && page <= this.last_page_paginate) {
        this.loadSuppliers(page);
      }
    },

    async loadHonbuParentOptions(excludeSupplierId) {
      try {
        const params = {};
        if (excludeSupplierId != null && excludeSupplierId !== '') {
          params.exclude_id = excludeSupplierId;
        }
        const res = await window.axios.get(`/api/backend/${tenant.tenant_name}/suppliers/honbu-parents`, {
          params,
        });
        this.honbuParentOptions = Array.isArray(res?.data?.data) ? res.data.data : [];
        this.honbuParentOptionsById = Object.fromEntries(
          this.honbuParentOptions.map((o) => [Number(o.supplier_id), o.supplier_name]).filter(([id]) => id > 0),
        );
      } catch (e) {
        console.error(e);
        this.honbuParentOptions = [];
        this.honbuParentOptionsById = {};
      }
    },

    onCategoryKindChange(which) {
      const form = which === 'add' ? this.formAdd : this.formEdit;
      if (form.category_kind !== 'eigyoubu') {
        form.linked_honbu_supplier_ids = [];
      } else {
        const ex = which === 'edit' && form.supplier_id ? Number(form.supplier_id) : null;
        this.loadHonbuParentOptions(ex);
      }
    },

    /** @returns {('honbu'|'eigyoubu')[]} */
    categoryTypesFromKind(kind) {
      return kind === 'eigyoubu' ? ['eigyoubu'] : ['honbu'];
    },

    // ===== Add =====
    openAdd() {
      this.formAdd = addDefaults();
      this.formErrorsAdd = {};
      this.isAddDialogOpen = true;
    },

    async addSupplier() {
      this.formErrorsAdd = {};

      const name = (this.formAdd?.supplier_name || '').trim();
      if (!name) return;

      const types = this.categoryTypesFromKind(this.formAdd.category_kind);
      const linkedRaw = this.formAdd.linked_honbu_supplier_ids || [];
      const linked = linkedRaw
        .map((id) => (typeof id === 'number' ? id : parseInt(id, 10)))
        .filter((n) => !Number.isNaN(n) && n > 0);
      if (this.formAdd.category_kind === 'eigyoubu' && linked.length === 0) {
        await window.Swal.fire(
          window.langs('lang.error_title') || 'Error',
          '営業部を選んだ場合は、本部のサプライヤーを1件以上選択してください。',
          'warning',
        );
        return;
      }

      const closingDay = this.formAdd.billing_closing_day !== '' ? Number(this.formAdd.billing_closing_day) : null;
      const ruleDay = this.formAdd.billing_rule_day !== '' ? Number(this.formAdd.billing_rule_day) : null;

      const payload = {
        supplier_name: name,
        note: (this.formAdd?.note || '').trim(),
        category_types: types,
        linked_honbu_supplier_ids: this.formAdd.category_kind === 'eigyoubu' ? linked : [],
        billing_closing_day: closingDay,
        billing_rule: ruleDay
          ? {
              type: 'month_day',
              month_offset: Number(this.formAdd.billing_rule_month_offset ?? 1),
              day: ruleDay,
            }
          : null,
      };

      console.log('POST suppliers payload:', payload);

      const res = await window.axios.post(`/api/backend/${tenant.tenant_name}/suppliers`, payload);

      await window.Swal.fire(window.langs('lang.label_0efa980a'), window.langs('lang.label_b6bf9068'), 'success');
      this.isAddDialogOpen = false;
      this.formAdd = addDefaults();
      await this.loadSuppliers(1);

      return res;
    },

    async openEdit(supplierId) {
      this.formErrorsEdit = {};
      const res = await window.axios.get(`/api/backend/${tenant.tenant_name}/suppliers/${supplierId}`);
      const s = res?.data?.data || {};

      // billing_rule could be object or JSON string
      let rule = s?.billing_rule ?? null;
      if (typeof rule === 'string') {
        try {
          rule = JSON.parse(rule);
        } catch {
          rule = null;
        }
      }

      const categoryTypes =
        Array.isArray(s?.category_types) && s.category_types.length ? [...s.category_types] : ['honbu'];
      const category_kind = categoryTypes.includes('eigyoubu') ? 'eigyoubu' : 'honbu';
      const linkedIds = Array.isArray(s?.linked_honbu_supplier_ids)
        ? s.linked_honbu_supplier_ids.map((id) => Number(id)).filter((n) => n > 0)
        : [];

      this.formEdit = {
        supplier_key: s?.supplier_key ?? '',
        supplier_id: s?.supplier_id ?? '',
        supplier_name: s?.supplier_name ?? '',
        note: s?.note ?? '',
        category_kind,
        linked_honbu_supplier_ids: linkedIds,

        billing_closing_day: s?.billing_closing_day == null ? '' : String(s.billing_closing_day),

        billing_rule_month_offset: rule?.month_offset != null ? String(rule.month_offset) : '1',
        billing_rule_day: rule?.day != null ? String(rule.day) : '',
      };

      await this.loadHonbuParentOptions(s?.supplier_id ?? null);
      this.isEditDialogOpen = true;
    },

    async updateSupplier() {
      this.formErrorsEdit = {};

      const id = this.formEdit?.supplier_id;
      if (!id) return;

      const name = (this.formEdit?.supplier_name || '').trim();
      if (!name) return;

      const types = this.categoryTypesFromKind(this.formEdit.category_kind);
      const linkedRaw = this.formEdit.linked_honbu_supplier_ids || [];
      const linked = linkedRaw
        .map((id) => (typeof id === 'number' ? id : parseInt(id, 10)))
        .filter((n) => !Number.isNaN(n) && n > 0);
      if (this.formEdit.category_kind === 'eigyoubu' && linked.length === 0) {
        await window.Swal.fire(
          window.langs('lang.error_title') || 'Error',
          '営業部を選んだ場合は、本部のサプライヤーを1件以上選択してください。',
          'warning',
        );
        return;
      }

      const closingDay = this.formEdit.billing_closing_day !== '' ? Number(this.formEdit.billing_closing_day) : null;
      const ruleDay = this.formEdit.billing_rule_day !== '' ? Number(this.formEdit.billing_rule_day) : null;

      const payload = {
        supplier_key: this.formEdit?.supplier_key ?? '',
        supplier_name: name,
        note: (this.formEdit?.note || '').trim(),
        category_types: types,
        linked_honbu_supplier_ids: this.formEdit.category_kind === 'eigyoubu' ? linked : [],
        billing_closing_day: closingDay,
        billing_rule: ruleDay
          ? {
              type: 'month_day',
              month_offset: Number(this.formEdit.billing_rule_month_offset ?? 1),
              day: ruleDay,
            }
          : null,
      };

      console.log('PUT suppliers payload:', payload);

      await window.axios.put(`/api/backend/${tenant.tenant_name}/suppliers/${id}`, payload);

      await window.Swal.fire(window.langs('lang.label_5cd7afcf'), window.langs('lang.label_da5314f4'), 'success');
      this.isEditDialogOpen = false;
      this.formEdit = editDefaults();
      await this.loadSuppliers(this.current_page);
    },

    // ===== Delete =====
    async deleteSupplier(supplierId) {
      const result = await window.Swal.fire({
        title: window.Lang?.delete_question2 || window.langs('lang.label_1f7282ec'),
        text: window.Lang?.action_cannot_be_undone || window.langs('lang.action_cannot_be_undone'),
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: window.Theme?.btnDanger || '#dc2626',
        confirmButtonText: window.Lang?.yes_delete || window.langs('lang.label_ac196b19'),
        cancelButtonText: window.Lang?.cancel || window.langs('lang.cancel'),
      });

      if (!result.isConfirmed) return;

      try {
        await window.axios.post(`/api/backend/${tenant.tenant_name}/suppliers/${supplierId}`, { _method: 'DELETE' });
        this.suppliers = this.suppliers.filter((u) => u.supplier_id !== supplierId);
        // Update total and, if page is now empty, go back a page
        this.totalCount = Math.max(0, this.totalCount - 1);

        if (this.showingNow === 0 && this.current_page > 1) {
          // current page became empty — step back a page and reload
          await this.loadSuppliers(this.current_page - 1);
        } else {
          // Otherwise, reload the same page to fill the gap from the next record
          await this.loadSuppliers(this.current_page);
        }
        await window.Swal.fire(
          window.Lang?.delete_success || window.langs('lang.label_ed28e457'),
          window.langs('lang.label_ddbff695'),
          'success',
        );
      } catch (error) {
        console.error(window.langs('lang.label_fb92377f'), error);
        window.Swal.fire(
          window.Lang?.error_title || window.langs('lang.error_title'),
          (window.Lang?.fetch_failed || window.langs('lang.label_bfb124ed')).replace(
            ':name',
            window.langs('lang.label_89154f6b'),
          ),
          'error',
        );
      }
    },

    // ===== CSV Import =====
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
      this.csvImportSuccess = null;
      this.csvImportSummary = null;
      this.csvImportErrors = {};
      this.csvImportLoading = false;
      this.isCsvImportOpen = false;
      this.csvInputKey++; // ✅ remount input
      this.$nextTick?.(() => {
        if (this.$refs?.csvInput) this.$refs.csvInput.value = '';
      });
    },

    async submitCsvImport() {
      this.csvImportLoading = true;
      this.csvImportMessage = '';
      this.csvImportErrors = {};
      this.csvImportSuccess = null;

      if (!this.csvImportFile) {
        this.csvImportMessage = (window.Lang?.required_filled || window.langs('lang.label_55c98844')).replace(
          ':attribute',
          window.langs('lang.label_1abe2ef1'),
        );
        this.csvImportSuccess = 'validation_error';
        this.csvImportLoading = false;
        return;
      }

      try {
        const fd = new FormData();
        fd.append('import_supplier', this.csvImportFile, this.csvImportFile.name);

        const res = await window.axios.post(`/api/backend/${tenant.tenant_name}/supplier/import_supplier`, fd, {
          headers: { 'Content-Type': 'multipart/form-data' },
        });

        this.csvImportSuccess = res?.data?.data?.status ?? true;
        this.csvImportSummary = res?.data?.data?.summary || null;
        this.csvImportFile = null;
        await this.loadSuppliers(this.current_page);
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

    // ===== CSV Export =====
    async downloadCsv() {
      try {
        this.csvExportLoading = true;
        const res = await window.axios.get(`/api/backend/${tenant.tenant_name}/supplier/export-csv`, {
          responseType: 'blob',
          timeout: 180000,
        });

        const blob = new Blob([res.data], { type: 'text/csv;charset=shift_jis' });
        const url = window.URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;

        const disp = res.headers['content-disposition'] || '';
        let m = /filename="?([^;"']+)"?/.exec(disp);
        let filename = m?.[1];
        if (!filename) {
          m = /filename\*\s*=\s*UTF-8''([^;]+)/.exec(disp);
          if (m) filename = decodeURIComponent(m[1]);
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
          window.Swal.fire(
            window.Lang?.error_title || window.langs('lang.error_title'),
            window.Lang?.import_failed || window.langs('lang.label_63315b0e'),
            'error',
          );
        }
      } finally {
        this.csvExportLoading = false;
      }
    },
    clear() {
      // Reset search string (avoid null)
      this.searchKeyword = '';

      // Reset paging to first page
      this.current_page = 1;

      // Clear any visible validation errors (optional but handy)
      this.formErrorsAdd = {};
      this.formErrorsEdit = {};

      // Reload list with clean query on page 1
      this.loadSuppliers(1);

      // Optional: focus the search input if you add a ref
      // this.$nextTick(() => this.$refs.searchInput?.focus());
    },
  };
}
