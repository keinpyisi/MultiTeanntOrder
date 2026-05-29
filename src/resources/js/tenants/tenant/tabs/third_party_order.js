// resources/js/your-path/tabs/third_party_order.js
export default async function ({ $alpine, axios, Swal, tenant, progress }) {
  const http = axios || window.axios;
  const tn = tenant?.tenant_name || window.tenant?.tenant_name;

  // Helper: normalize value to bilingual object
  const toBilingual = (v) => {
    if (typeof v === 'object' && v !== null && ('ja' in v || 'en' in v)) {
      return { ja: v.ja || '', en: v.en || '' };
    }
    // Legacy string format - treat as Japanese
    return { ja: String(v || ''), en: '' };
  };

  // ---- ensure reactive fields exist ----
  $alpine.form ??= {};
  $alpine.formErrors ??= {};
  $alpine.availableThirdPartyOrder ??= {};
  $alpine.availableThirdPartyOrderVisibility ??= {};
  $alpine.thirdTableList ??= {};
  $alpine.form.calculated_third_table_list = 3; //total_cost index

  // ===== 共通: 422 helper =====
  function handle422(err, fallback = window.langs('lang.label_253171c8')) {
    const res = err?.response;

    if (res?.status === 422) {
      const data = res.data || {};

      // Excel header mismatch pattern
      const headerError = data?.data?.errors;
      if (headerError && Array.isArray(headerError.errors)) {
        const baseMessage = headerError.message || data.message || window.langs('lang.label_2543bcfd');

        const listHtml = headerError.errors
          .map((e) => {
            const col = e.col_index ?? '-';
            const expected = e.expected_label ?? '';
            const actual = e.actual_label ?? '';
            const actualLabel = actual === '' ? window.langs('lang.label_437df2b5') : actual;
            return `列 ${col} : 実際のヘッダー「${actualLabel}」 → 期待値「${expected}」`;
          })
          .join('<br>');

        Swal?.fire({
          icon: 'error',
          title: window.Lang?.input_error || window.langs('lang.input_error'),
          html: `${baseMessage}<hr>${listHtml}`,
        });

        return;
      }

      // normal 422
      const errors = data.formattedErrors || data.errors || {};
      $alpine.formErrors = errors;

      const html = Object.values(errors)
        .flat()
        .map((e) => (e?.message ? e.message : String(e)))
        .join('<br>');

      Swal?.fire({
        icon: 'error',
        title: window.Lang?.input_error || window.langs('lang.input_error'),
        html: html || data.message || fallback,
      });
    } else {
      const msg = err?.response?.data?.message || fallback;
      Swal?.fire({
        icon: 'error',
        title: window.Lang?.error_title || window.langs('lang.error_title'),
        text: msg,
      });
    }
  }

  // =========================================================
  // 1. 外部連携発注の表示項目定義 (ラベル + 表示/非表示)
  // =========================================================
  async function loadThirdPartyOrderDefines() {
    try {
      const { data } = await http.get(`/api/backend/${tn}/tenant/1/langs`);
      const defines = data?.data || {};
      const rawSection = defines?.third_party_order || {};
      const section = Object.fromEntries(Object.entries(rawSection).filter(([k]) => k.startsWith('item_')));

      const labels = {};
      const visibility = {};

      Object.entries(section).forEach(([k, v]) => {
        if (k.endsWith('_visible')) {
          const key = k.replace(/_visible$/, '');
          visibility[key] = v === true || v === 'true' || v === 1 || v === '1';
        } else {
          labels[k] = toBilingual(v);
        }
      });

      $alpine.availableThirdPartyOrder = labels;
      $alpine.availableThirdPartyOrderVisibility = visibility;
    } catch (e) {
      console.error('loadThirdPartyOrderDefines failed', e);
      Swal?.fire({
        icon: 'error',
        title: window.Lang?.error_title || window.langs('lang.error_title'),
        text: window.langs('lang.label_e3f80aa1'),
      });
    }
  }

  async function updateDefines(
    section = 'third_party_order',
    obj = $alpine.availableThirdPartyOrder,
    visibility = $alpine.availableThirdPartyOrderVisibility,
  ) {
    try {
      const updates = {};
      Object.entries(obj || {}).forEach(([key, val]) => {
        // Handle bilingual objects
        if (typeof val === 'object' && val !== null) {
          updates[`${section}.${key}.ja`] = val.ja || '';
          updates[`${section}.${key}.en`] = val.en || '';
        } else {
          // Legacy fallback: treat as Japanese
          updates[`${section}.${key}.ja`] = String(val || '');
          updates[`${section}.${key}.en`] = '';
        }
        updates[`${section}.${key}.visible`] = !!visibility?.[key];
      });

      const fd = new FormData();
      fd.append('_method', 'PUT');
      Object.entries(updates).forEach(([k, v]) => fd.append(`update[${k}]`, v));

      await http.post(`/api/backend/${tn}/tenant/1/langs`, fd);

      await Swal?.fire(
        window.Lang?.update_success2 || window.langs('lang.label_5cd7afcf'),
        (window.Lang?.updated || window.langs('lang.label_21fa0bf9')).replace(
          ':attribute',
          window.langs('lang.label_f1ae5c17'),
        ),
        'success',
      );

      await loadThirdPartyOrderDefines();
    } catch (err) {
      handle422(err, window.langs('lang.label_26fdd561'));
    }
  }

  // =========================================================
  // 2. 経理集計リストテーブル定義
  // =========================================================
  async function loadThirdTableDefs() {
    try {
      progress?.(28, window.langs('lang.label_3372b2e3'));
      const { data } = await http.get(`/api/backend/${tn}/tenants/${tn}/expense_status`);
      const cur = data?.data || {};

      const toIdxMap = (arr = []) =>
        arr.reduce((acc, label, idx) => {
          acc[idx] = label;
          return acc;
        }, {});

      $alpine.thirdTableList = toIdxMap(cur.expense_table_list || []);
      $alpine.form.third_table_list = Object.keys(cur.expense_table_list_defined || {}).map(Number);
      $alpine.form.calculated_third_table_list = 3;
      progress?.(40, window.langs('lang.label_1948f1ba'));
    } catch (e) {
      console.error('loadThirdTableDefs failed', e);
      Swal.fire({
        icon: 'error',
        title: window.Lang?.error_title || window.langs('lang.error_title'),
        text: window.langs('lang.label_68efd447'),
      });
    }
  }

  async function updateTableWithSelection() {
    const p = {
      expense_table_list: Array.isArray($alpine.form.third_table_list) ? $alpine.form.third_table_list : null,
      calculated_expense_table: $alpine.form.calculated_third_table_list ?? 3, //total_cost index
    };

    try {
      await http.post(`/api/backend/${tn}/tenants/${tn}/expense_status`, p);
      await Swal.fire(window.langs('lang.label_5cd7afcf'), window.langs('lang.label_c56fbfdc'), 'success');
    } catch (err) {
      handle422(err, window.langs('lang.label_26fdd561'));
    }
  }

  // =========================================================
  // 3. 経理インポートパターン定義（product.js と同じ構造・別 API）
  // =========================================================

  // ---- state ----
  $alpine.expensePatternList ??= [];
  $alpine.expensePatternForm ??= {};
  $alpine.expensePatternErrors ??= {};
  $alpine.isExpensePatternModalOpen ??= false;
  $alpine.isExpensePatternSaving ??= false;
  $alpine._expensePatternDragIndex = null;
  $alpine.expenseAvailablePatterns ??= [];
  $alpine.expenseImportableFields ??= [];

  function inferExpenseKindFromName(name) {
    if (!name) return 'simple';
    if (name === 'tax_percentage') return 'tax';
    if (name.startsWith('category_name[')) return 'category';
    if (name.startsWith('store[')) return 'store';
    if (name.startsWith('items[')) return 'free';
    return 'simple';
  }

  // 共通: 次のインデックス名
  $alpine.expenseNextIndexedName = function (base) {
    const regex = new RegExp(`^${base}\\[(\\d+)]$`);
    const indexes = (this.expensePatternForm.cols || [])
      .map((c) => {
        const m = c.name && c.name.match(regex);
        return m ? Number(m[1]) : null;
      })
      .filter((n) => Number.isFinite(n));
    const next = indexes.length ? Math.max(...indexes) + 1 : 0;
    return `${base}[${next}]`;
  };

  // ---- GET: /expense-import-pattern ----
  async function loadExpenseImportPattern() {
    try {
      const { data } = await http.get(`/api/backend/${tn}/expense-import-pattern`);
      const payload = data?.data || {};
      const patterns = payload.patterns || {};
      $alpine.expenseImportableFields = Array.isArray(payload.importable_fields) ? payload.importable_fields : [];

      const normalizeCols = (conf, pattern_id) => {
        if (!conf || !conf.col) return [];
        const entries = Array.isArray(conf.col) ? conf.col.map((c, i) => [i, c]) : Object.entries(conf.col);

        return entries.map(([idx, col]) => ({
          uid: `${pattern_id}_${idx}_${col.name ?? 'col'}`,
          index: Number(idx),
          name: col.name || '',
          jp_name: col.jp_name || '',
          validation: col.validation || '',
          kind: inferExpenseKindFromName(col.name || ''),
        }));
      };

      $alpine.expensePatternList = Object.entries(patterns).map(([pattern_id, conf]) => ({
        pattern_id,
        name: conf.name || pattern_id,
        sheet: conf.sheet || window.langs('lang.label_3b9c75c9'),
        sample_file: conf.sample_file || '',
        sample_file_name: conf.sample_file_name || '',
        start_row: conf.start_row ?? 2,
        max_colnumber: conf.max_colnumber ?? 10,
        header_rows: Array.isArray(conf.header_rows) ? conf.header_rows : (conf.header_rows ?? []),
        cols: normalizeCols(conf, pattern_id),
      }));

      $alpine.expenseAvailablePatterns = $alpine.expensePatternList.map((p) => ({
        idx: p.pattern_id,
        name: p.name,
      }));

      $alpine.form ??= {};
      $alpine.form.pattern_name = payload.selected ?? '';
    } catch (e) {
      console.error('loadExpenseImportPattern failed', e);
      Swal?.fire({
        icon: 'error',
        title: window.Lang?.error_title || window.langs('lang.error_title'),
        text: window.langs('lang.label_de499fda'),
      });
    }
  }

  // ---- PATCH: 選択パターン変更 ----
  async function updateExpensePattern() {
    try {
      const p = {
        pattern_name: $alpine.form.expense_pattern_name || null,
      };
      await http.post(`/api/backend/${tn}/expense-import-pattern`, p);
      await Swal.fire(window.langs('lang.label_5cd7afcf'), window.langs('lang.label_4df3c98b'), 'success');
      await loadExpenseImportPattern();
      await loadExpenseExportPattern();
    } catch (err) {
      console.error('updateExpensePattern failed', err);
      handle422(err, window.langs('lang.label_26fdd561'));
    }
  }

  async function loadExpenseExportPattern() {
    try {
      const { data } = await http.get(`/api/backend/${tn}/expense-export-pattern`);
      const payload = data?.data || {};
      const patterns = payload.patterns || {};

      const normalizeCols = (conf, pattern_id) => {
        if (!conf || !conf.col) return [];
        const entries = Array.isArray(conf.col) ? conf.col.map((c, i) => [i, c]) : Object.entries(conf.col);

        return entries.map(([idx, col]) => ({
          uid: `${pattern_id}_${idx}_${col.name ?? 'col'}`,
          index: Number(idx),
          name: col.name || '',
          jp_name: col.jp_name || '',
          validation: col.validation || '',
          kind: inferExpenseKindFromName(col.name || ''),
        }));
      };

      $alpine.expensePatternList = Object.entries(patterns).map(([pattern_id, conf]) => ({
        pattern_id,
        name: conf.name || pattern_id,
        sheet: conf.sheet || window.langs('lang.label_3b9c75c9'),
        sample_file: conf.sample_file || '',
        sample_file_name: conf.sample_file_name || '',
        start_row: conf.start_row ?? 2,
        max_colnumber: conf.max_colnumber ?? 10,
        header_rows: Array.isArray(conf.header_rows) ? conf.header_rows : (conf.header_rows ?? []),
        cols: normalizeCols(conf, pattern_id),
      }));

      $alpine.expenseAvailablePatterns = $alpine.expensePatternList.map((p) => ({
        idx: p.pattern_id,
        name: p.name,
      }));

      $alpine.form ??= {};
      $alpine.form.export_pattern_name = payload.selected ?? '';
    } catch (e) {
      console.error('loadExpenseImportPattern failed', e);
      Swal?.fire({
        icon: 'error',
        title: window.Lang?.error_title || window.langs('lang.error_title'),
        text: window.langs('lang.label_de499fda'),
      });
    }
  }

  // ---- PATCH: 選択パターン変更 ----
  async function updateExportExpensePattern() {
    try {
      const p = {
        pattern_name: $alpine.form.export_pattern_name || null,
      };
      await http.post(`/api/backend/${tn}/expense-export-pattern`, p);
      await Swal.fire(window.langs('lang.label_5cd7afcf'), window.langs('lang.label_59eed5bf'), 'success');
      await loadExpenseExportPattern();
    } catch (err) {
      console.error('updateExpensePattern failed', err);
      handle422(err, window.langs('lang.label_26fdd561'));
    }
  }

  // ---- Modal open/close/reset ----
  $alpine.resetExpensePatternModal = function () {
    this.expensePatternErrors = {};
    this.expensePatternForm = {
      id: null,
      pattern_id: '',
      name: '',
      sheet: window.langs('lang.label_3b9c75c9'),
      sample_file: null, // File オブジェクト
      sample_file_name: window.langs('lang.label_4de4c72e'),
      start_row: 2,
      max_colnumber: 10,
      header_rows: '1', // string for UI
      cols: [],
    };
    if (this.$refs && this.$refs.expenseSampleFile) {
      this.$refs.expenseSampleFile.value = '';
    }
  };

  $alpine.openExpensePatternCreate = function () {
    this.resetExpensePatternModal();
    this.expensePatternErrors = {};
    // デフォルト列 (0〜9) を一括設定
    this.addExpenseDefaultCols();
    this.isExpensePatternModalOpen = true;
  };

  $alpine.openExpensePatternEdit = function (pattern) {
    this.resetExpensePatternModal();
    this.expensePatternErrors = {};

    this.expensePatternForm = {
      id: pattern.id ?? null,
      pattern_id: pattern.pattern_id,
      name: pattern.name,
      sheet: pattern.sheet,
      sample_file: null, // 既存ファイルパスは backend 側で保持
      sample_file_name: pattern.sample_file_name || window.langs('lang.label_4de4c72e'),
      start_row: pattern.start_row,
      max_colnumber: pattern.max_colnumber,
      header_rows: Array.isArray(pattern.header_rows)
        ? pattern.header_rows.join(',')
        : String(pattern.header_rows || ''),
      cols: (pattern.cols || []).map((c) => ({
        ...c,
        uid: c.uid || `${pattern.pattern_id}_${c.name || 'col'}_${Math.random().toString(36).slice(2)}`,
      })),
    };

    this.isExpensePatternModalOpen = true;
  };

  $alpine.duplicateExpensePattern = function (pattern) {
    this.resetExpensePatternModal();
    this.openExpensePatternEdit(pattern);
    this.expensePatternForm.id = null;
    this.expensePatternForm.pattern_id = `${pattern.pattern_id}_copy`;
    this.expensePatternForm.name = `${pattern.name} コピー`;
  };

  $alpine.closeExpensePatternModal = function () {
    this.resetExpensePatternModal();
    this.isExpensePatternModalOpen = false;
  };

  // ---- Column helpers ----
  $alpine.addExpenseDefaultCols = function () {
    const now = Date.now();
    let counter = 0;
    const uid = (prefix) => `${prefix}_${now}_${counter++}`;

    this.expensePatternForm.cols = [
      {
        uid: uid('col'),
        name: 'import_key',
        jp_name: 'No',
        validation: 'required|numeric',
        kind: 'simple',
      },
      {
        uid: uid('col'),
        name: 'order_no',
        jp_name: window.langs('lang.label_bba7a9ca'),
        validation: 'required|string',
        kind: 'simple',
      },
      {
        uid: uid('col'),
        name: 'order_date',
        jp_name: window.langs('lang.label_51d32c70'),
        validation: 'required|string',
        kind: 'simple',
      },
      {
        uid: uid('col'),
        name: 'title',
        jp_name: window.langs('lang.label_77d0d6a0'),
        validation: 'nullable|string',
        kind: 'simple',
      },
      {
        uid: uid('col'),
        name: 'total_cost',
        jp_name: window.langs('lang.label_63554120'),
        validation: 'required|integer',
        kind: 'simple',
      },
      {
        uid: uid('col'),
        name: 'tax_percentage',
        jp_name: window.langs('lang.label_2a79a737'),
        validation: 'required|integer|exists:tax,tax_percentage,del_flag,0',
        kind: 'tax',
      },
      {
        uid: uid('col'),
        name: 'category_name[0]',
        jp_name: window.langs('lang.label_5166121a'),
        validation:
          'bail|required|string|row_distinct:category_name|exists:expense_category,expenses_category_name,del_flag,0',
        kind: 'category',
      },
      {
        uid: uid('col'),
        name: 'store[0]',
        jp_name: window.langs('lang.label_a2bbd8d0'),
        validation: 'bail|required|string|row_distinct:store|exists:store,store_name,del_flag,0',
        kind: 'store',
      },
      {
        uid: uid('col'),
        name: 'items[0]',
        jp_name: window.langs('lang.label_d19c0fed'),
        validation: 'nullable|string',
        kind: 'free',
      },
      {
        uid: uid('col'),
        name: 'items[1]',
        jp_name: window.langs('lang.label_e43db49f'),
        validation: 'nullable|string',
        kind: 'free',
      },
    ];
  };

  $alpine.addExpenseSimpleCol = function (name, jp_name, validation) {
    if (!Array.isArray(this.expensePatternForm.cols)) {
      this.expensePatternForm.cols = [];
    }
    this.expensePatternForm.cols.push({
      uid: `exp_col_${Date.now()}_${Math.random().toString(36).slice(2)}`,
      name,
      jp_name,
      validation,
      kind: inferExpenseKindFromName(name),
    });
  };

  $alpine.addExpenseCategoryCol = function () {
    if (!Array.isArray(this.expensePatternForm.cols)) this.expensePatternForm.cols = [];
    const name = this.expenseNextIndexedName('category_name');
    const idx = Number(name.match(/\[(\d+)]$/)?.[1] || 0) + 1;

    this.expensePatternForm.cols.push({
      uid: `exp_cat_${Date.now()}`,
      name,
      jp_name: `経理カテゴリー${idx}`,
      validation:
        'bail|nullable|string|row_distinct:category_name|exists:expense_category,expenses_category_name,del_flag,0',
      kind: 'category',
    });
  };

  $alpine.addExpenseStoreCol = function () {
    if (!Array.isArray(this.expensePatternForm.cols)) this.expensePatternForm.cols = [];
    const name = this.expenseNextIndexedName('store');
    const idx = Number(name.match(/\[(\d+)]$/)?.[1] || 0) + 1;

    this.expensePatternForm.cols.push({
      uid: `exp_store_${Date.now()}`,
      name,
      jp_name: `店舗名${idx}`,
      validation: 'bail|nullable|string|row_distinct:store|exists:store,store_name,del_flag,0',
      kind: 'store',
    });
  };

  $alpine.addExpenseFreeItemCol = function () {
    if (!Array.isArray(this.expensePatternForm.cols)) this.expensePatternForm.cols = [];
    const name = this.expenseNextIndexedName('items');
    const idx = Number(name.match(/\[(\d+)]$/)?.[1] || 0) + 1;

    this.expensePatternForm.cols.push({
      uid: `exp_items_${Date.now()}`,
      name,
      jp_name: `フリー${idx}`,
      validation: 'nullable|string',
      kind: 'free',
    });
  };

  $alpine.removeExpensePatternCol = function (idx) {
    this.expensePatternForm.cols.splice(idx, 1);
  };

  // ---- Drag & drop ----
  $alpine.expensePatternDragStart = function (e, idx) {
    this._expensePatternDragIndex = idx;
    try {
      e?.dataTransfer?.setData('text/plain', String(idx));
      if (e?.dataTransfer) e.dataTransfer.effectAllowed = 'move';
    } catch {
      /* noop */
    }
  };

  $alpine.expensePatternDragOver = function (idx) {
    const from = this._expensePatternDragIndex;
    if (from === null || from === idx) return;
    const list = this.expensePatternForm.cols;
    const moved = list.splice(from, 1)[0];
    list.splice(idx, 0, moved);
    this._expensePatternDragIndex = idx;
  };

  $alpine.expensePatternDragEnd = function () {
    this._expensePatternDragIndex = null;
  };

  // ---- Save (create / update) with FormData (file upload) ----
  $alpine.saveExpensePattern = async function () {
    this.isExpensePatternSaving = true;
    this.expensePatternErrors = {};

    let headerRows = [];
    if (this.expensePatternForm.header_rows) {
      headerRows = String(this.expensePatternForm.header_rows)
        .split(',')
        .map((s) => Number(s.trim()))
        .filter((n) => Number.isFinite(n));
    }

    const colsPayload = {};
    (this.expensePatternForm.cols || []).forEach((c, idx) => {
      const colPayload = {
        name: c.name,
        jp_name: c.jp_name,
        validation: c.validation,
        kind: c.kind,
      };
      colsPayload[idx] = colPayload;
    });

    const fd = new FormData();
    fd.append('pattern_id', this.expensePatternForm.pattern_id || '');
    fd.append('name', this.expensePatternForm.name || '');
    fd.append('sheet', this.expensePatternForm.sheet || window.langs('lang.label_3b9c75c9'));
    fd.append('start_row', Number(this.expensePatternForm.start_row) || 2);
    fd.append('max_colnumber', Number(this.expensePatternForm.max_colnumber) || 10);
    fd.append('header_rows', JSON.stringify(headerRows));
    fd.append('cols', JSON.stringify(colsPayload));
    fd.append('id', this.expensePatternForm.id);

    if (this.expensePatternForm.sample_file instanceof File) {
      fd.append('sample_file', this.expensePatternForm.sample_file);
    }
    if (this.expensePatternForm.sample_file_name) {
      fd.append('sample_file_name', this.expensePatternForm.sample_file_name);
    }

    try {
      let url = `/api/backend/${tn}/expense-import-pattern/save`;
      await http.post(url, fd, {
        headers: { 'Content-Type': 'multipart/form-data' },
      });

      await Swal.fire(window.langs('lang.label_481f26dd'), window.langs('lang.label_efd6121d'), 'success');
      this.isExpensePatternModalOpen = false;
      await loadExpenseImportPattern();
      await loadExpenseExportPattern();
    } catch (err) {
      console.error('saveExpensePattern failed', err);
      if (err?.response?.status === 422) {
        const errors = err.response.data?.formattedErrors || err.response.data?.errors || {};
        this.expensePatternErrors = errors;
      }
      handle422(err, window.langs('lang.label_208ee793'));
    } finally {
      this.isExpensePatternSaving = false;
    }
  };

  // ---- Delete ----
  $alpine.confirmDeleteExpensePattern = function (pattern) {
    Swal.fire({
      icon: 'warning',
      title: window.langs('lang.label_7b758815'),
      text: `「${pattern.name}」パターンを削除しますか？`,
      showCancelButton: true,
      confirmButtonText: window.langs('lang.delete'),
      cancelButtonText: window.langs('lang.cancel'),
    }).then((result) => {
      if (result.isConfirmed) {
        this.deleteExpensePattern(pattern);
      }
    });
  };

  $alpine.deleteExpensePattern = async function (pattern) {
    try {
      const payload = { pattern_id: pattern.pattern_id };
      await http.post(`/api/backend/${tn}/expense-import-pattern/delete`, payload);
      await Swal.fire(window.langs('lang.label_30830320'), window.langs('lang.label_ba358330'), 'success');
      await loadExpenseImportPattern();
      await loadExpenseExportPattern();
    } catch (err) {
      console.error('deleteExpensePattern failed', err);
      handle422(err, window.langs('lang.label_abccc58f'));
    }
  };
  // ==============================
  // サンプルファイル DL (経理)
  // ==============================
  async function downloadExpenseSampleFile(pattern) {
    if (!pattern || !pattern.sample_file) {
      await Swal?.fire({
        icon: 'info',
        title: window.langs('lang.label_65c31055'),
        text: window.langs('lang.label_4b065125'),
      });
      return;
    }

    // product 側は API 経由で blob を返しているので、
    // 経理も同じパターンで API を切りたければ /expense-import-pattern/... などに合わせて変更
    const patternId = encodeURIComponent(pattern.pattern_id);
    const url = `/api/backend/${tn}/expense-import-pattern/${patternId}/dl`;

    let progressSwal = null;
    let lastPercent = 0;

    try {
      progressSwal = Swal.fire({
        title: window.langs('lang.label_a0c820af'),
        html: '<div id="expense-download-progress" class="mt-2 text-sm text-gray-700">0%</div>',
        allowOutsideClick: false,
        allowEscapeKey: false,
        didOpen: () => Swal.showLoading(),
      });

      const response = await axios.get(url, {
        responseType: 'blob',
        onDownloadProgress: (event) => {
          if (!event.lengthComputable) return;
          const percent = Math.round((event.loaded * 100) / event.total);
          if (percent !== lastPercent) {
            lastPercent = percent;
            const el = document.getElementById('expense-download-progress');
            if (el) el.textContent = `${percent}%`;
          }
        },
      });

      const blob = response.data;
      const downloadUrl = window.URL.createObjectURL(blob);

      const a = document.createElement('a');
      a.href = downloadUrl;
      a.download = pattern.sample_file_name || 'expense_sample.xlsx';
      document.body.appendChild(a);
      a.click();
      a.remove();

      window.URL.revokeObjectURL(downloadUrl);

      if (progressSwal) Swal.close();

      await Swal.fire({
        icon: 'success',
        title: window.langs('lang.label_c2e00707'),
        text: window.langs('lang.label_1e5aa5f6'),
        timer: 1500,
        showConfirmButton: false,
      });
    } catch (error) {
      console.error('downloadExpenseSampleFile failed', error);
      if (progressSwal) Swal.close();
      const msg = error?.response?.data?.message || window.langs('lang.label_4eabf773');
      await Swal.fire({ icon: 'error', title: window.langs('lang.error_title'), text: msg });
    }
  }
  async function updatePattern() {
    try {
      const p = {
        pattern_name: $alpine.form.pattern_name || null,
      };

      await http.post(`/api/backend/${tn}/expense-import-pattern`, p);

      await Swal.fire(window.langs('lang.label_5cd7afcf'), window.langs('lang.label_4e1aade6'), 'success');
      await loadExpenseImportPattern(); // 最新に
      await loadExpenseExportPattern();
    } catch (err) {
      console.error('updatePattern failed', err);
      handle422(err, window.langs('lang.label_26fdd561'));
    }
  }

  // ---- expose to Alpine / Blade ----
  $alpine.loadThirdPartyOrderDefines = loadThirdPartyOrderDefines;
  $alpine.updateThirdPartyOrderDefines = updateDefines;
  $alpine.updateDefines = $alpine.updateDefines || updateDefines;
  $alpine.downloadExpenseSampleFile = downloadExpenseSampleFile;

  $alpine.loadThirdTableDefs = loadThirdTableDefs;
  $alpine.updateTableWithSelection = updateTableWithSelection;

  $alpine.loadExpenseImportPattern = loadExpenseImportPattern;
  $alpine.updateExpensePattern = updateExpensePattern;
  $alpine.updatePattern = updatePattern;
  $alpine.loadExpenseExportPattern = loadExpenseExportPattern;
  $alpine.updateExportExpensePattern = updateExportExpensePattern;

  // ---- first load (parallel where safe; import/export patterns sequential - they share expensePatternList) ----
  progress?.(10, window.langs('lang.label_f04ac4c2'));
  const patternChain = loadExpenseImportPattern().then(() => loadExpenseExportPattern());
  await Promise.all([loadThirdPartyOrderDefines(), loadThirdTableDefs(), patternChain]);
  progress?.(46, window.langs('lang.label_afe489f6'));
}
