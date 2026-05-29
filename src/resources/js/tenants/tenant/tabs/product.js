// resources/js/your-path/tabs/product.js
export default async function ({ $alpine, axios, Swal, tenant, toNullOrInt, progress }) {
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

  // ---------- ensure reactive fields exist ----------
  $alpine.form ??= {};
  Object.assign($alpine.form, {
    product_table_list: Array.isArray($alpine.form.product_table_list) ? $alpine.form.product_table_list : [],
  });

  $alpine.formErrors ??= {};
  $alpine.availableProduct ??= {};
  $alpine.availableProductVisibility ??= {};
  $alpine.productTableList ??= {};

  // 商品インポートパターン定義
  $alpine.productPatterns ??= []; // [{ idx, name }, ... ]

  // 商品インポートパターン定義 (full list + CRUD)
  $alpine.patternList ??= []; // [{ pattern_id, name, sheet, ... , header_rows:[], cols:[] }]
  $alpine.patternForm ??= {};
  $alpine.patternErrors ??= {};
  $alpine.isPatternModalOpen ??= false;
  $alpine.isPatternSaving ??= false;
  $alpine._patternDragIndex = null;
  if (!Array.isArray($alpine.patternForm.cols)) {
    $alpine.patternForm.cols = [];
  }
  $alpine.classOptions ??= {}; // { StoreGroup: "App\\Models\\Tenant\\Back\\StoreGroup", ... }
  $alpine.extraSheetOptions ??= []; // for current pattern: [{ uid, class_key, title, header_row, show_db_hints }]

  // patternList を配列に正規化
  $alpine.patternList = Array.isArray($alpine.patternList) ? $alpine.patternList : [];
  $alpine.availablePatterns = [];
  function resolveClassKey(classOptions, fqcn) {
    if (!fqcn) return '';
    return Object.entries(classOptions || {}).find(([key, val]) => val === fqcn)?.[0] || '';
  }

  // ---------- API: product defines (labels + visibilities) ----------
  async function loadProductDefines() {
    try {
      progress?.(12, window.langs('lang.label_ecaa86fe'));
      const { data } = await http.get(`/api/backend/${tn}/tenant/1/langs`);
      const defines = data?.data || {};
      const rawSection = defines?.product || {};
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

      $alpine.availableProduct = labels;
      $alpine.availableProductVisibility = visibility;
      progress?.(22, window.langs('lang.label_b02e0adf'));
    } catch (e) {
      console.error('loadProductDefines failed', e);
      Swal.fire({
        icon: 'error',
        title: window.Lang?.error_title || window.langs('lang.error_title'),
        text: window.langs('lang.label_23858a0d'),
      });
    }
  }

  async function updateDefines(
    section = 'product',
    obj = $alpine.availableProduct,
    visibility = $alpine.availableProductVisibility,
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
      await Swal.fire(
        window.Lang?.update_success2 || window.langs('lang.label_5cd7afcf'),
        (window.Lang?.updated || window.langs('lang.label_21fa0bf9')).replace(
          ':attribute',
          window.langs('lang.label_f1ae5c17'),
        ),
        'success',
      );
      await loadProductDefines();
    } catch (err) {
      handle422(err, window.langs('lang.label_26fdd561'));
    }
  }

  // ---------- API: product table columns ----------
  async function loadProductTableDefs() {
    try {
      progress?.(28, window.langs('lang.label_c81b1aa2'));
      const { data } = await http.get(`/api/backend/${tn}/tenants/${tn}/order_status`);
      const cur = data?.data || {};

      const toIdxMap = (arr = []) => arr.reduce((acc, label, idx) => ((acc[idx] = label), acc), {});
      $alpine.productTableList = toIdxMap(cur.product_table_list || []);
      if (Array.isArray(cur.product_table_list_defined)) {
        $alpine.form.product_table_list = cur.product_table_list_defined.map((x) =>
          typeof x === 'object' && x !== null ? Number(x.id) : Number(x),
        );
      } else {
        $alpine.form.product_table_list = Object.keys(cur.product_table_list_defined || {}).map(Number);
      }

      progress?.(40, window.langs('lang.label_28a6d917'));
    } catch (e) {
      console.error('loadProductTableDefs failed', e);
      Swal.fire({
        icon: 'error',
        title: window.Lang?.error_title || window.langs('lang.error_title'),
        text: window.langs('lang.label_65bf682c'),
      });
    }
  }

  async function updateStatusWithSelection() {
    const p = {
      product_table_list: Array.isArray($alpine.form.product_table_list) ? $alpine.form.product_table_list : null,
    };

    try {
      await http.post(`/api/backend/${tn}/tenants/${tn}/order_status/status`, p);
      await Swal.fire(window.langs('lang.label_5cd7afcf'), window.langs('lang.label_c56fbfdc'), 'success');
    } catch (err) {
      handle422(err, window.langs('lang.label_26fdd561'));
    }
  }

  // ---------- error helper ----------
  function handle422(err, fallback = window.langs('lang.label_253171c8')) {
    const res = err?.response;

    if (res?.status === 422) {
      const data = res.data || {};

      // ===========================
      // 1) Excel ヘッダー不一致パターン
      // ===========================
      const headerError = data?.data?.errors;
      if (headerError && Array.isArray(headerError.errors)) {
        // backend から: { message, errors: [{ col_index, expected_label, actual_label }, ...] }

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

        Swal.fire({
          icon: 'error',
          title: window.Lang?.input_error || window.langs('lang.input_error'),
          html: `${baseMessage}<hr>${listHtml}`,
        });

        // 必要ならここで patternErrors にも格納
        if ($alpine && typeof $alpine === 'object') {
          $alpine.patternErrors = headerError.errors;
        }

        return;
      }

      // ===========================
      // 2) 通常の Laravel 422 (field => messages)
      // ===========================
      const errors = data.formattedErrors || data.errors || {};
      $alpine.formErrors = errors;

      const html = Object.values(errors)
        .flat()
        .map((e) => (e?.message ? e.message : String(e)))
        .join('<br>');

      Swal.fire({
        icon: 'error',
        title: window.Lang?.input_error || window.langs('lang.input_error'),
        html: html || data.message || fallback,
      });
    } else {
      const msg = err?.response?.data?.message || fallback;
      Swal.fire({
        icon: 'error',
        title: window.Lang?.error_title || window.langs('lang.error_title'),
        text: msg,
      });
    }
  }

  // =========================================================
  // 3. 商品インポートパターン定義
  //    GET: パターン一覧 + 現在の選択
  //    POST: 選択パターンを更新
  // =========================================================
  // =========================================================
  // 3. 商品インポートパターン定義
  //    GET: パターン一覧 + 現在の選択
  //    POST: 選択パターンを更新
  // =========================================================
  async function loadProductImportPattern() {
    try {
      progress?.(50, window.langs('lang.label_ee3fdf35'));

      const { data } = await http.get(`/api/backend/${tn}/product-import-pattern`);

      const payload = data?.data || {};
      const patterns = payload.patterns || {}; // { key => patternConfig }

      // ★ class_options を保存
      $alpine.classOptions = payload.class_options || {};

      // ★ col が「配列 or オブジェクト」どちらでも正しく扱うヘルパー
      const normalizeCols = (conf, pattern_id) => {
        if (!conf || !conf.col) return [];

        const entries = Array.isArray(conf.col)
          ? conf.col.map((c, i) => [i, c]) // 配列 → [index, col]
          : Object.entries(conf.col); // 連想配列 → [index, col]

        return entries.map(([idx, col]) => {
          const rawExtra = col.extra_sheet_from_modal;

          return {
            uid: `${pattern_id}_${idx}_${col.name ?? 'col'}`,
            index: Number(idx),
            name: col.name || '',
            jp_name: col.jp_name || '',
            validation: col.validation || '',
            kind: inferKindFromName(col.name || ''),
            extra_sheet_from_modal: rawExtra
              ? {
                  class_key: resolveClassKey(payload.class_options || {}, rawExtra.class || ''),
                  title: rawExtra.title || '',
                  header_row: rawExtra.header_row ?? 1,
                  show_db_hints:
                    rawExtra.show_db_hints === true || rawExtra.show_db_hints === 1 || rawExtra.show_db_hints === '1',
                }
              : null,
          };
        });
      };

      // patternList に整形
      $alpine.patternList = Object.entries(patterns).map(([pattern_id, conf]) => ({
        pattern_id,
        name: conf.name || pattern_id,
        sheet: conf.sheet || window.langs('lang.label_0e1ee883'),
        sample_file: conf.sample_file || '',
        sample_file_name: conf.sample_file_name || '',
        start_row: conf.start_row ?? 2,
        max_colnumber: conf.max_colnumber ?? 80,
        header_rows: Array.isArray(conf.header_rows) ? conf.header_rows : (conf.header_rows ?? []),
        cols: normalizeCols(conf, pattern_id),
      }));

      // テンプレート名選択用
      $alpine.availablePatterns = $alpine.patternList.map((p) => ({
        idx: p.pattern_id,
        name: p.name,
      }));

      // 現在の選択
      $alpine.form.import_pattern_id = payload.import_pattern_id ?? '';
      $alpine.form.export_pattern_id = payload.export_pattern_id ?? '';

      progress?.(60, window.langs('lang.label_8523aaa7'));
    } catch (e) {
      console.error('loadProductImportPattern failed', e);
      Swal.fire({
        icon: 'error',
        title: window.Lang?.error_title || window.langs('lang.error_title'),
        text: window.langs('lang.label_e89ce085'),
      });
    }
  }

  function inferKindFromName(name) {
    if (!name) return 'simple';
    if (name.startsWith('dept[')) return 'dept';
    if (name.startsWith('supplier_store_group[')) return 'supplier_store_group';
    if (name.startsWith('store_group[')) return 'store_group';
    if (name.startsWith('paper_name[')) return 'paper';
    if (name.startsWith('image[')) return 'image';
    if (name.startsWith('price_type[')) return 'price_type';
    if (name.startsWith('price[')) return 'price';
    if (name.startsWith('max_day[')) return 'max_day';
    if (name.startsWith('items[')) return 'free';

    // Fuji specific interleaved
    if (name.startsWith('item_') && name.includes('[')) return 'simple';
    if (name.startsWith('import_size[')) return 'simple';

    if (name === 'supplier') return 'supplier';
    if (name === 'product_status') return 'product_status';
    if (name.startsWith('category_name')) return 'category';
    if (name === 'dl_file') return 'dl_file';
    return 'simple';
  }

  async function updatePattern() {
    try {
      const p = {
        import_pattern_id: $alpine.form.import_pattern_id || null,
        export_pattern_id: $alpine.form.export_pattern_id || null,
      };

      await http.post(`/api/backend/${tn}/product-import-pattern`, p);

      await Swal.fire(window.langs('lang.label_5cd7afcf'), window.langs('lang.label_4e1aade6'), 'success');
      await loadProductImportPattern(); // 最新に
    } catch (err) {
      console.error('updatePattern failed', err);
      handle422(err, window.langs('lang.label_26fdd561'));
    }
  }

  // ==== Modal open/close ====
  $alpine.openCreatePattern = function () {
    this.resetPatternModal();
    this.patternErrors = {};
    this.patternForm = {
      id: null,
      pattern_id: '',
      name: '',
      sheet: window.langs('lang.label_0e1ee883'),
      sample_file: '/product/product_import.xlsx',
      sample_file_name: '',
      start_row: 2,
      max_colnumber: 80,
      header_rows: '2,3', // 表示用: string
      cols: [],
      extra_sheet_from_modal: [], // ★ NEW
    };
    this.isPatternModalOpen = true;
  };
  $alpine.openEditPattern = function (pattern) {
    this.resetPatternModal();
    this.patternErrors = {};

    this.patternForm = {
      id: pattern.id ?? null, // 既存なら何か入っていればOK
      pattern_id: pattern.pattern_id,
      name: pattern.name,
      sheet: pattern.sheet,
      sample_file: pattern.sample_file,
      sample_file_name: pattern.sample_file_name,
      start_row: pattern.start_row,
      max_colnumber: pattern.max_colnumber,
      header_rows: Array.isArray(pattern.header_rows)
        ? pattern.header_rows.join(',')
        : String(pattern.header_rows || ''),
      cols: (pattern.cols || []).map((c) => {
        const extra = c.extra_sheet_from_modal;

        let extraClient = null;
        if (extra) {
          extraClient = {
            class: extra.class || '',
            class_key: extra.class_key || resolveClassKey(this.classOptions || {}, extra.class || ''),
            title: extra.title || '',
            header_row: extra.header_row ?? 1,
            show_db_hints: !!extra.show_db_hints,
          };
        }

        return {
          ...c,
          uid: c.uid || `${pattern.pattern_id}_${c.name || 'col'}_${Math.random().toString(36).slice(2)}`,
          extra_sheet_from_modal: extraClient,
        };
      }),
    };

    this.isPatternModalOpen = true;
  };

  $alpine.closePatternModal = function () {
    this.resetPatternModal();
    this.isPatternModalOpen = false;
  };

  $alpine.saveNewPattern = async function () {
    this.isPatternSaving = true;

    const fd = new FormData();

    fd.append('pattern_id', this.patternForm.pattern_id);
    fd.append('name', this.patternForm.name);
    fd.append('sheet', this.patternForm.sheet);
    fd.append('start_row', this.patternForm.start_row);
    fd.append('max_colnumber', this.patternForm.max_colnumber);
    fd.append('header_rows', JSON.stringify(this.patternForm.header_rows));

    // file (optional)
    if (this.patternForm.sample_file instanceof File) {
      fd.append('sample_file', this.patternForm.sample_file);
    }

    // cols full JSON
    fd.append('cols', JSON.stringify(this.patternForm.cols));

    try {
      let { data } = await axios.post(`/api/backend/${tn}/product-import-pattern/save`, fd, {
        headers: { 'Content-Type': 'multipart/form-data' },
      });

      // success
      this.isPatternSaving = false;
      this.closePatternModal();
      this.loadProductImportPattern();
    } catch (err) {
      this.isPatternSaving = false;
      console.error(err);
      handle422(err, window.langs('lang.label_26fdd561'));
    }
  };

  // ==== Column helpers (dynamic dept[], etc.) ====
  $alpine.nextIndexedName = function (base) {
    const regex = new RegExp(`^${base}\\[(\\d+)]$`);
    const indexes = (this.patternForm.cols || [])
      .map((c) => {
        const m = c.name && c.name.match(regex);
        return m ? Number(m[1]) : null;
      })
      .filter((n) => Number.isFinite(n));
    const next = indexes.length ? Math.max(...indexes) + 1 : 0;
    return `${base}[${next}]`;
  };

  $alpine.addSimpleCol = function (name, jp_name, validation) {
    if (!Array.isArray($alpine.patternForm.cols)) {
      $alpine.patternForm.cols = [];
    }
    $alpine.patternForm.cols.push({
      uid: `col_${Date.now()}_${Math.random().toString(36).slice(2)}`,
      name,
      jp_name,
      validation,
      kind: 'simple',
    });
  };

  $alpine.addFujiSizeItemPair = function () {
    if (!Array.isArray($alpine.patternForm.cols)) {
      $alpine.patternForm.cols = [];
    }

    // import_size[n]
    const sizeName = this.nextIndexedName('import_size');
    const idxMatch = sizeName.match(/\[(\d+)\]$/);
    const idx = idxMatch ? Number(idxMatch[1]) : 0;

    // Default to item_1[n]
    const itemName = `item_1[${idx}]`;

    $alpine.patternForm.cols.push(
      {
        uid: `import_size_${Date.now()}_${idx}`,
        name: sizeName,
        jp_name: `サイズ${idx + 1}`,
        validation: 'nullable|string|row_distinct:import_size',
        kind: 'simple',
      },
      {
        uid: `item_1_${Date.now()}_${idx}`,
        name: itemName,
        jp_name: `サプライヤー管理コード${idx + 1}`,
        validation: 'nullable|string',
        kind: 'simple',
      },
    );
  };

  $alpine.addSupplierCol = function () {
    if (!Array.isArray($alpine.patternForm.cols)) {
      $alpine.patternForm.cols = [];
    }
    $alpine.patternForm.cols.push({
      uid: `supplier_${Date.now()}`,
      name: 'supplier',
      jp_name: window.langs('lang.label_a7e7d59d'),
      validation: 'bail|required|string|exists:supplier,supplier_name,del_flag,0',
      kind: 'supplier',
    });
  };

  $alpine.addCategoryCol = function () {
    if (!Array.isArray($alpine.patternForm.cols)) {
      $alpine.patternForm.cols = [];
    }
    $alpine.patternForm.cols.push({
      uid: `category_${Date.now()}`,
      name: 'category_name[0]',
      jp_name: window.langs('lang.categories'),
      validation: 'bail|required|string|row_distinct:category_name|exists:category,category_name,del_flag,0',
      kind: 'category',
    });
  };

  $alpine.addStoreGroupCols = function (count = 1) {
    if (!Array.isArray($alpine.patternForm.cols)) {
      $alpine.patternForm.cols = [];
    }
    for (let i = 0; i < count; i++) {
      const name = this.nextIndexedName('store_group');
      const idx = Number(name.match(/\[(\d+)]$/)[1] || 0) + 1;
      $alpine.patternForm.cols.push({
        uid: `store_group_${Date.now()}_${i}`,
        name,
        jp_name: `${window.langs('tab_product.store_group_name_suffix')}${idx}`,
        validation:
          idx === 1
            ? 'bail|required|string|row_distinct:store_group|exists:store_group,group_name,del_flag,0'
            : 'bail|nullable|string|row_distinct:store_group|exists:store_group,group_name,del_flag,0',
        kind: 'store_group',
      });
    }
  };

  $alpine.addSupplierStoreGroupCols = function (count = 1) {
    if (!Array.isArray($alpine.patternForm.cols)) {
      $alpine.patternForm.cols = [];
    }
    for (let i = 0; i < count; i++) {
      const name = this.nextIndexedName('supplier_store_group');
      const idx = Number(name.match(/\[(\d+)]$/)[1] || 0) + 1;
      $alpine.patternForm.cols.push({
        uid: `supplier_store_group_${Date.now()}_${i}`,
        name,
        jp_name: `${window.langs('lang.supplier_store_group_label') !== 'lang.supplier_store_group_label' ? window.langs('lang.supplier_store_group_label') : 'サプライヤーストアグループ'}${idx}`,
        validation:
          idx === 1
            ? 'bail|nullable|string|row_distinct:supplier_store_group|exists:supplier_store_group,group_name,del_flag,0'
            : 'bail|nullable|string|row_distinct:supplier_store_group|exists:supplier_store_group,group_name,del_flag,0',
        kind: 'supplier_store_group',
      });
    }
  };

  // 部門列 追加 (dept[n])
  $alpine.addDeptCols = function (count = 1) {
    if (!Array.isArray($alpine.patternForm.cols)) {
      $alpine.patternForm.cols = [];
    }

    for (let i = 0; i < count; i++) {
      const name = this.nextIndexedName('dept'); // dept[n]
      const idx = Number(name.match(/\[(\d+)]$/)[1] || 0) + 1;

      $alpine.patternForm.cols.push({
        uid: `dept_${Date.now()}_${i}`,
        name,
        jp_name: `${window.langs('tab_product.dept_name_suffix')}${idx}`,
        validation:
          idx === 1
            ? 'bail|required|string|row_distinct:dept|exists:dept,dept_name,del_flag,0'
            : 'bail|nullable|string|row_distinct:dept|exists:dept,dept_name,del_flag,0',
        kind: 'dept',
      });
    }
  };

  // 用紙列 追加 (paper_name[n])
  $alpine.addPaperCols = function (count = 1) {
    if (!Array.isArray($alpine.patternForm.cols)) {
      $alpine.patternForm.cols = [];
    }

    for (let i = 0; i < count; i++) {
      const name = this.nextIndexedName('paper_name'); // paper_name[n]
      const idx = Number(name.match(/\[(\d+)]$/)[1] || 0) + 1;

      $alpine.patternForm.cols.push({
        uid: `paper_${Date.now()}_${i}`,
        name,
        jp_name: `${window.langs('tab_product.paper_name_suffix')}${idx}`,
        validation: 'bail|nullable|string|row_distinct:paper_name|exists:paper,paper_name,del_flag,0',
        kind: 'paper',
      });
    }
  };

  // 画像列 追加 (image[n])
  $alpine.addImageCol = function () {
    if (!Array.isArray($alpine.patternForm.cols)) {
      $alpine.patternForm.cols = [];
    }

    const name = this.nextIndexedName('image'); // image[n]
    const idx = Number(name.match(/\[(\d+)]$/)[1] || 0) + 1;

    $alpine.patternForm.cols.push({
      uid: `image_${Date.now()}`,
      name,
      jp_name: `${window.langs('tab_product.image_name_suffix')}${idx}`,
      validation: 'bail|nullable|string|ends_with:.jpg,.JPG,.jpeg,.JPEG,.png,.PNG',
      kind: 'image',
    });
  };

  // 価格 + レンタル期間ペア (price[n], max_day[n])
  $alpine.addPriceMaxDayPair = function () {
    if (!Array.isArray($alpine.patternForm.cols)) {
      $alpine.patternForm.cols = [];
    }

    const priceName = this.nextIndexedName('price'); // price[n]
    const i = Number(priceName.match(/\[(\d+)]$/)[1] || 0) + 1;
    const maxDayName = this.nextIndexedName('max_day'); // max_day[n]

    $alpine.patternForm.cols.push(
      {
        uid: `price_${Date.now()}`,
        name: priceName,
        jp_name: `${window.langs('tab_product.price_name_suffix')}${i}`,
        validation: i === 1 ? 'required|numeric' : 'nullable|numeric',
        kind: 'price',
      },
      {
        uid: `max_day_${Date.now()}_${i}`,
        name: maxDayName,
        jp_name: `${window.langs('tab_product.max_day_name_suffix')}${i}`,
        validation: i === 1 ? 'required|numeric' : 'nullable|numeric',
        kind: 'max_day',
      },
    );
  };

  // フリー項目列 追加 (items[n])
  $alpine.addFreeItemCol = function () {
    if (!Array.isArray($alpine.patternForm.cols)) {
      $alpine.patternForm.cols = [];
    }

    const name = this.nextIndexedName('items'); // items[n]
    const idx = Number(name.match(/\[(\d+)]$/)[1] || 0) + 1;

    $alpine.patternForm.cols.push({
      uid: `items_${Date.now()}`,
      name,
      jp_name: `${window.langs('tab_product.free_name_suffix')}${idx}`,
      validation: 'nullable|string',
      kind: 'free',
    });
  };
  // ==== Extra Sheet from Modal ====
  $alpine.addExtraSheet = function () {
    if (!Array.isArray(this.patternForm.extra_sheet_from_modal)) {
      this.patternForm.extra_sheet_from_modal = [];
    }
    this.patternForm.extra_sheet_from_modal.push({
      uid: `extra_${Date.now()}_${Math.random().toString(36).slice(2)}`,
      class_key: '',
      title: '',
      header_row: 1,
      show_db_hints: true,
    });
  };

  $alpine.removeExtraSheet = function (idx) {
    if (!Array.isArray(this.patternForm.extra_sheet_from_modal)) return;
    this.patternForm.extra_sheet_from_modal.splice(idx, 1);
  };

  $alpine.removePatternCol = function (idx) {
    this.patternForm.cols.splice(idx, 1);
  };

  // ==== Drag & drop ====
  $alpine.patternDragStart = function (e, idx) {
    this._patternDragIndex = idx;
    try {
      e?.dataTransfer?.setData('text/plain', String(idx));
      if (e?.dataTransfer) e.dataTransfer.effectAllowed = 'move';
    } catch {
      /* noop */
    }
  };

  $alpine.patternDragOver = function (idx) {
    const from = this._patternDragIndex;
    if (from === null || from === idx) return;
    const list = this.patternForm.cols;
    const moved = list.splice(from, 1)[0];
    list.splice(idx, 0, moved);
    this._patternDragIndex = idx;
  };

  $alpine.patternDragEnd = function () {
    this._patternDragIndex = null;
  };

  // ==== Save pattern ====
  $alpine.savePattern = async function () {
    this.isPatternSaving = true;
    this.patternErrors = {};

    // header_rows string -> array<int>
    let headerRows = [];
    if (this.patternForm.header_rows) {
      headerRows = String(this.patternForm.header_rows)
        .split(',')
        .map((s) => Number(s.trim()))
        .filter((n) => Number.isFinite(n));
    }

    const colsPayload = {};
    (this.patternForm.cols || []).forEach((c, idx) => {
      // 1) 基本項目
      const colPayload = {
        name: c.name,
        jp_name: c.jp_name,
        validation: c.validation,
        kind: c.kind,
      };

      // 2) extra_sheet_from_modal を付与
      const extra = c.extra_sheet_from_modal;
      if (extra && (extra.class_key || extra.class)) {
        const fqcn = this.classOptions?.[extra.class_key] || extra.class || '';

        colPayload.extra_sheet_from_modal = {
          class: fqcn,
          title: extra.title || '',
          header_row: Number(extra.header_row) || 1,
          show_db_hints: !!extra.show_db_hints,
        };
      }

      colsPayload[idx] = colPayload;
    });

    const payload = {
      pattern_id: this.patternForm.pattern_id,
      name: this.patternForm.name,
      sheet: this.patternForm.sheet,
      sample_file: this.patternForm.sample_file,
      sample_file_name: this.patternForm.sample_file_name,
      start_row: Number(this.patternForm.start_row),
      max_colnumber: Number(this.patternForm.max_colnumber),
      header_rows: headerRows,
      col: colsPayload,
    };

    try {
      if (this.patternForm.id) {
        // UPDATE
        await http.put(`/api/backend/${tn}/product-import-pattern/${this.patternForm.pattern_id}`, payload);
      } else {
        // CREATE
        await http.post(`/api/backend/${tn}/product-import-pattern`, payload);
      }

      await Swal.fire(window.langs('lang.label_481f26dd'), window.langs('lang.label_4f1d2089'), 'success');
      this.isPatternModalOpen = false;
      await loadProductImportPattern();
    } catch (err) {
      console.error('savePattern failed', err);
      handle422(err, window.langs('lang.label_208ee793'));
    } finally {
      this.isPatternSaving = false;
    }
  };

  // ==== Delete pattern ====
  $alpine.confirmDeletePattern = function (pattern) {
    Swal.fire({
      icon: 'warning',
      title: window.langs('lang.label_7b758815'),
      text: window.langs('tab_product.confirm_delete_pattern').replace(':name', pattern.name),
      showCancelButton: true,
      confirmButtonText: window.langs('lang.delete'),
      cancelButtonText: window.langs('lang.cancel'),
    }).then((result) => {
      if (result.isConfirmed) {
        this.deletePattern(pattern);
      }
    });
  };

  $alpine.deletePattern = async function (pattern) {
    try {
      const payload = { pattern_id: pattern.pattern_id };
      await http.post(`/api/backend/${tn}/product-import-pattern/delete`, payload);
      await Swal.fire(window.langs('lang.label_30830320'), window.langs('lang.label_84208412'), 'success');
      await loadProductImportPattern();
    } catch (err) {
      console.error('deletePattern failed', err);
      handle422(err, window.langs('lang.label_abccc58f'));
    }
  };

  // ==== Add ALL default product import columns (0–78) ====
  $alpine.addAllProductCols = () => {
    if (!Array.isArray($alpine.patternForm.cols)) {
      $alpine.patternForm.cols = [];
    }

    const now = Date.now();
    let counter = 0;
    const uid = (prefix) => `${prefix}_${now}_${counter++}`;

    $alpine.patternForm.cols = [
      // 0
      {
        uid: uid('col'),
        name: 'import_key',
        jp_name: 'No',
        validation: 'required|numeric',
        kind: 'simple',
      },
      // 1
      {
        uid: uid('col'),
        name: 'product_name',
        jp_name: window.langs('lang.col_product_name'),
        validation: 'required|string',
        kind: 'simple',
      },
      // 2
      {
        uid: uid('col'),
        name: 'import_size',
        jp_name: window.langs('lang.size'),
        validation: 'nullable|string',
        kind: 'simple',
      },
      // 3
      {
        uid: uid('col'),
        name: 'inventory',
        jp_name: window.langs('lang.inventory'),
        validation: 'required|numeric',
        kind: 'simple',
      },
      // 4
      {
        uid: uid('col'),
        name: 'safety_inventory',
        jp_name: window.langs('lang.safety_inventory'),
        validation: 'required|integer',
        kind: 'simple',
      },
      // 5
      {
        uid: uid('col'),
        name: 'product_cd',
        jp_name: window.langs('lang.product_cd'),
        validation: 'required|string',
        kind: 'simple',
      },
      // 6
      {
        uid: uid('col'),
        name: 'material',
        jp_name: window.langs('lang.material'),
        validation: 'nullable|string',
        kind: 'simple',
      },
      // 7
      {
        uid: uid('col'),
        name: 'lots',
        jp_name: window.langs('lang.col_lots'),
        validation: 'required|integer',
        kind: 'simple',
      },
      // 8
      {
        uid: uid('col'),
        name: 'shipping_days',
        jp_name: window.langs('lang.shipping_days'),
        validation: 'nullable|numeric',
        kind: 'simple',
      },
      // 9
      {
        uid: uid('col'),
        name: 'chirashi_id',
        jp_name: window.langs('lang.chirashi_id'),
        validation: 'nullable|numeric',
        kind: 'simple',
      },
      // 10
      {
        uid: uid('col'),
        name: 'chirashi_thumbnail',
        jp_name: window.langs('lang.label_85ea3fd2'),
        validation: 'nullable|string',
        kind: 'simple',
      },
      // 11
      {
        uid: uid('col'),
        name: 'description',
        jp_name: window.langs('lang.product_description'),
        validation: 'nullable|string',
        kind: 'simple',
      },
      // 12
      {
        uid: uid('col'),
        name: 'note',
        jp_name: window.langs('lang.col_note'),
        validation: 'nullable|string',
        kind: 'simple',
      },
      // 13 supplier
      {
        uid: uid('supplier'),
        name: 'supplier',
        jp_name: window.langs('lang.label_a7e7d59d'),
        validation: 'bail|required|string|exists:supplier,supplier_name,del_flag,0',
        kind: 'supplier',
      },
      // 14 category_name[0]
      {
        uid: uid('category'),
        name: 'category_name[0]',
        jp_name: window.langs('lang.categories'),
        validation: 'bail|required|string|row_distinct:category_name|exists:category,category_name,del_flag,0',
        kind: 'category',
      },
      // 21 store_group[0]
      {
        uid: uid('store_group'),
        name: 'store_group[0]',
        jp_name: window.langs('lang.label_9f7d6bfb'),
        validation: 'bail|required|string|row_distinct:store_group|exists:store_group,group_name,del_flag,0',
        kind: 'store_group',
        extra_sheet_from_modal: {
          class_key: 'StoreGroup',
          title: window.langs('lang.store_group_master'),
          header_row: 1,
          show_db_hints: true,
        },
      },
      // billing_closing_day
      {
        uid: uid('col'),
        name: 'billing_closing_day[0]',
        jp_name: '締日',
        validation: 'nullable|integer',
        kind: 'simple',
      },
      // billing_rule_month_offset
      {
        uid: uid('col'),
        name: 'billing_rule_month_offset[0]',
        jp_name: '請求月(0=当月,1=翌月)',
        validation: 'nullable|integer',
        kind: 'simple',
      },
      // billing_rule_day
      {
        uid: uid('col'),
        name: 'billing_rule_day[0]',
        jp_name: '請求日(1-31,99=月末)',
        validation: 'nullable|integer',
        kind: 'simple',
      },
      // rental_lead_time
      {
        uid: uid('col'),
        name: 'rental_lead_time',
        jp_name: window.langs('lang.table_rental_lead_time'),
        validation: 'nullable|string|json_exists:lead_time_rules,name',
        kind: 'simple',
      },
      // 22 supplier_store_group[0]
      {
        uid: uid('supplier_store_group'),
        name: 'supplier_store_group[0]',
        jp_name:
          window.langs('lang.supplier_store_group_label') !== 'lang.supplier_store_group_label'
            ? window.langs('lang.supplier_store_group_label')
            : 'サプライヤーストアグループ',
        validation:
          'bail|nullable|string|row_distinct:supplier_store_group|exists:supplier_store_group,group_name,del_flag,0',
        kind: 'supplier_store_group',
        extra_sheet_from_modal: {
          class_key: 'SupplierStoreGroup',
          title:
            window.langs('lang.supplier_store_group_label') !== 'lang.supplier_store_group_label'
              ? window.langs('lang.supplier_store_group_label')
              : 'サプライヤーストアグループ',
          header_row: 1,
          show_db_hints: true,
        },
      },
      // TODO: 残りの 0〜78 列も同じフォーマットでここに追加
    ];
  };

  // 既存パターンを複製して新規作成モードで開く
  $alpine.duplicatePattern = function (pattern) {
    this.resetPatternModal();
    // まずは既存の編集ロジックをそのまま使ってフォームを埋める
    this.openEditPattern(pattern);

    // ここから「新規」として扱うための上書き
    this.patternForm.id = null; // UPDATE ではなく CREATE 扱いにする

    // pattern_id / name を分かりやすく変更（必要なら好みで調整）
    this.patternForm.pattern_id = `${pattern.pattern_id}_copy`;
    this.patternForm.name = `${pattern.name} コピー`;
  };

  // ==== Sample file download ====
  // ==== Sample file download (with progress) ====
  $alpine.downloadSampleFile = async function (pattern) {
    if (!pattern || !pattern.sample_file) {
      await Swal.fire({
        icon: 'info',
        title: window.langs('lang.label_65c31055'),
        text: window.langs('lang.label_4b065125'),
      });
      return;
    }

    const patternId = encodeURIComponent(pattern.pattern_id);
    const url = `/api/backend/${tn}/product-import-pattern/${patternId}/dl`;

    let progressSwal = null;
    let lastPercent = 0;

    try {
      // 簡易の進捗ダイアログ
      progressSwal = Swal.fire({
        title: window.langs('lang.label_a0c820af'),
        html: '<div id="download-progress" class="mt-2 text-sm text-gray-700">0%</div>',
        allowOutsideClick: false,
        allowEscapeKey: false,
        didOpen: () => {
          Swal.showLoading();
        },
      });

      const response = await axios.get(url, {
        responseType: 'blob',
        onDownloadProgress: (event) => {
          if (!event.lengthComputable) return;

          const percent = Math.round((event.loaded * 100) / event.total);
          if (percent !== lastPercent) {
            lastPercent = percent;
            const el = document.getElementById('download-progress');
            if (el) {
              el.textContent = `${percent}%`;
            }
          }
        },
      });

      // Blob → 一時URL → 擬似リンクでダウンロード
      const blob = response.data;
      const downloadUrl = window.URL.createObjectURL(blob);

      const a = document.createElement('a');
      a.href = downloadUrl;
      a.download = pattern.sample_file_name || 'sample.xlsx';
      document.body.appendChild(a);
      a.click();
      a.remove();

      window.URL.revokeObjectURL(downloadUrl);

      if (progressSwal) {
        Swal.close();
        progressSwal = null;
      }

      await Swal.fire({
        icon: 'success',
        title: window.langs('lang.label_c2e00707'),
        text: window.langs('lang.label_1e5aa5f6'),
        timer: 1500,
        showConfirmButton: false,
      });
    } catch (error) {
      console.error('downloadSampleFile failed', error);

      if (progressSwal) {
        Swal.close();
        progressSwal = null;
      }

      const msg = error?.response?.data?.message || window.langs('lang.label_4eabf773');

      await Swal.fire({
        icon: 'error',
        title: window.langs('lang.error_title'),
        text: msg,
      });
    }
  };

  $alpine.resetPatternModal = function () {
    // エラークリア
    this.patternErrors = {};

    // フォーム初期値
    this.patternForm = {
      id: null,
      pattern_id: '',
      name: '',
      sheet: window.langs('lang.label_0e1ee883'),
      // ← 新規作成では File オブジェクトになるので null でスタート
      sample_file: null,
      sample_file_name: '',
      start_row: 2,
      max_colnumber: 80,
      header_rows: '2,3', // 表示用 string
      cols: [],
      extra_sheet_from_modal: [],
    };

    // file input をリセットしたい場合（Blade 側に x-ref を付けておく）
    if (this.$refs && this.$refs.patternSampleFile) {
      this.$refs.patternSampleFile.value = '';
    }
  };

  $alpine.duplicatePattern = $alpine.duplicatePattern;
  // ---------- expose to Alpine / Blade ----------
  $alpine.loadProductDefines = loadProductDefines;
  $alpine.updateProductDefines = updateDefines;
  $alpine.updateDefines = updateDefines;

  $alpine.loadProductTableDefs = loadProductTableDefs;
  $alpine.updateProductTableSelection = updateStatusWithSelection;
  $alpine.updateStatusWithSelection = updateStatusWithSelection;
  $alpine.loadProductImportPattern = loadProductImportPattern;
  $alpine.updatePattern = updatePattern;

  $alpine.openCreatePattern = $alpine.openCreatePattern;
  $alpine.openEditPattern = $alpine.openEditPattern;
  $alpine.closePatternModal = $alpine.closePatternModal;
  $alpine.savePattern = $alpine.savePattern;
  $alpine.confirmDeletePattern = $alpine.confirmDeletePattern;

  // ---------- first load (parallel for faster tab load) ----------
  progress?.(10, window.langs('lang.label_f9034b64'));
  await Promise.all([loadProductDefines(), loadProductTableDefs(), loadProductImportPattern()]);
  progress?.(46, window.langs('lang.label_afe489f6'));
}
