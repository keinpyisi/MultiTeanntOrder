import '../bootstrap';
import { Japanese } from 'flatpickr/dist/l10n/ja.js';
import monthSelectPlugin from 'flatpickr/dist/plugins/monthSelect/index';
export function init() {}

// ---- Color palette (20 colors) ----
const colorPalette = [
  'rgb(31,119,180)', // 1: 青
  'rgb(255,127,14)', // 2: オレンジ
  'rgb(44,160,44)', // 3: 緑
  'rgb(214,39,40)', // 4: 赤
  'rgb(148,103,189)', // 5: 紫
  'rgb(140,86,75)', // 6: 茶
  'rgb(227,119,194)', // 7: ピンク
  'rgb(127,127,127)', // 8: グレー
  'rgb(188,189,34)', // 9: 黄緑
  'rgb(23,190,207)', // 10: シアン
  'rgb(174,199,232)', // 11: ライトブルー
  'rgb(255,187,120)', // 12: ライトオレンジ
  'rgb(152,223,138)', // 13: ライトグリーン
  'rgb(255,152,150)', // 14: ライトレッド
  'rgb(197,176,213)', // 15: ラベンダー
  'rgb(196,156,148)', // 16: ベージュ
  'rgb(247,182,210)', // 17: ライトピンク
  'rgb(199,199,199)', // 18: ライトグレー
  'rgb(219,219,141)', // 19: ライトイエロー
  'rgb(158,218,229)', // 20: ライトシアン
];

const usedColors = new Set();
const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

/**
 * Assign colors based on data size ranking.
 * Biggest value gets color 1, smallest gets highest rank.
 * If more than 20 items, cycles back to color 1.
 * @param {number[]} values - Array of numeric values to rank
 * @returns {string[]} Array of rgb colors
 */
function getColorsByRank(values) {
  if (!Array.isArray(values) || values.length === 0) {
    return [];
  }

  // Create array of [index, value] and sort by value descending
  const indexed = values.map((v, i) => [i, Number(v) || 0]);
  const sorted = [...indexed].sort((a, b) => b[1] - a[1]);

  // Map original index to rank (biggest=1, smallest=highest)
  const rankMap = {};
  sorted.forEach((pair, rank) => {
    rankMap[pair[0]] = (rank % 20) + 1; // 1-20, cycle back to 1 after 20
  });

  // Assign colors based on rank
  return values.map((v, i) => {
    const rank = rankMap[i];
    return colorPalette[rank - 1]; // rank 1 -> index 0
  });
}

function randomPastelColor() {
  // pick an unused palette color first, then reuse deterministically
  for (const c of colorPalette) {
    if (!usedColors.has(c)) {
      usedColors.add(c);
      return c;
    }
  }
  const c = colorPalette[usedColors.size % colorPalette.length];
  usedColors.add(c);
  return c;
}

export default function expense_dashboard(props = {}) {
  const visibility = props.visibility || {};
  const langs = props.langs || {};
  const initialTabs = Array.isArray(props.summaryTabs) ? props.summaryTabs : null;
  const defaultChartTab = props.defaultChartTab || 'summary';
  const defaultAccountingMonth = props.defaultAccountingMonth || '';
  const cutoffDay = props.cutoffDay || 20;
  return {
    visibility,
    langs,
    // ===== Global loading overlay =====
    activeModal: null,
    loadingMessage: '',
    loadingProgress: 0,
    showProgress: false,
    detailShowRaw: false,
    availableStatuses: {},
    viewColumns: [], // <- if you want to override columns
    productColumns: [], // <- fallback columns
    colWidths: [],
    products: [],
    monthpickerReady: false,
    availableFileNames: [],
    _swalOpen: false,
    _ignoreAwayUntil: 0,

    // ===== CHART instances =====
    trendChart: null,
    trendMode: 'main',
    chartTab: defaultChartTab,
    summaryChart: null,
    // cache per mode (so toggle is instant after first load)
    trendCache: {
      main: { labels: [], series: [] },
      parent_category: { labels: [], series: [] },
      category: { labels: [], series: [] },
    },
    // ===== Trend data =====
    visibleCategoryNodes: [],
    // ===== Trend rendering progress (local) =====
    trendLoading: false,
    trendLoadingProgress: 0,
    trendLoadingMessage: '',
    trendLoadingPhase: '',

    hasTrendData: false,
    // internal
    _trendRO: null, // ResizeObserver
    _trendRenderTimer: null, // safety retry timer
    applyFiltersDebounced: null,
    // ===== Filters =====
    filters: {
      accounting_target_month: defaultAccountingMonth,
      category: '',
      store: '',
      store_group: '',
      area: '',
      category_ids: [],
    },
    // Backup of current filter state for export modal initialization
    currentFilters: {},
    // ===== Category Tree =====
    categoryTreeOpen: false,
    categoryTreeLoading: false,
    _categoryTreeLoadPromise: null,
    categoryTree: [], // raw tree from API
    categoryNodesFlat: [], // flattened nodes with depth + parentId
    expandedCategoryKeys: new Set(),
    selectedCategoryLabel: '',
    // ===== Category filter UX =====
    categoryFilterMode: 'product', // 'product' | 'expense'
    selectedProductCategoryToken: '',
    selectedExpenseCategoryToken: '',
    expenseCategoryLoading: false,
    expenseCategoryOptions: [], // [{id, name, token}]
    expenseCategorySearch: '',
    get filteredExpenseCategoryOptions() {
      const q = String(this.expenseCategorySearch || '')
        .trim()
        .toLowerCase();
      const list = Array.isArray(this.expenseCategoryOptions) ? this.expenseCategoryOptions : [];
      if (!q) return list;
      return list.filter((x) =>
        String(x?.name || '')
          .toLowerCase()
          .includes(q),
      );
    },
    // -----------------------------
    // Parent category prefix helpers
    // -----------------------------
    MAIN_PREFIX: 'MAIN_P_',
    PARENT_PREFIX: 'P_',
    EXPENSE_CATEGORY_PREFIX: 'EC_',

    isMainValue(v) {
      return typeof v === 'string' && v.startsWith(this.MAIN_PREFIX);
    },
    isParentValue(v) {
      return typeof v === 'string' && v.startsWith(this.PARENT_PREFIX);
    },

    stripParentPrefix(v) {
      const s = String(v ?? '');
      return s.startsWith(this.PARENT_PREFIX) ? s.slice(this.PARENT_PREFIX.length) : s;
    },
    stripAnyPrefix(v) {
      const s = String(v ?? '');
      if (s.startsWith(this.MAIN_PREFIX)) return s.slice(this.MAIN_PREFIX.length);
      if (s.startsWith(this.PARENT_PREFIX)) return s.slice(this.PARENT_PREFIX.length);
      if (s.startsWith(this.EXPENSE_CATEGORY_PREFIX)) return s.slice(this.EXPENSE_CATEGORY_PREFIX.length);
      return s;
    },
    makeValue(id, kind) {
      const sid = String(id ?? '');
      if (kind === 'main') return `${this.MAIN_PREFIX}${sid}`;
      if (kind === 'parent') return `${this.PARENT_PREFIX}${sid}`;
      return sid; // child
    },

    selectedStatusId: null,
    // dummy select options (replace with API later if needed)
    categoryOptions: [
      { value: 'it', label: 'IT' },
      { value: 'office', label: window.langs('lang.label_ed2bb5fa') },
      { value: 'tel', label: window.langs('lang.label_170e705c') },
      { value: 'other', label: window.langs('lang.label_02e915b7') },
    ],
    storeOptions: [
      { value: 'tokyo', label: window.langs('lang.label_a7b75ad3') },
      { value: 'osaka', label: window.langs('lang.label_de6ddb3b') },
      { value: 'nagoya', label: window.langs('lang.label_d873287e') },
    ],
    // ===== Flat renderer (no expand) =====
    // =============================
    // 除外したいキー（全階層）
    // =============================
    flatExcludeLeafKeys: new Set([
      'del_flag',
      'deleted_at',
      'steps',
      'workflow',
      'notification pattern',
      'main_category',
      'expense_has_status',
      // 必要なら
      // 'created_at',
      // 'updated_at',
    ]),

    // パスごと除外（必要ならピンポイントで）
    // 例: tax.del_flag / user.del_flag / expense_has_status[].del_flag などもまとめて消したいなら
    flatExcludePathRegex: [
      /(^|\.|\[\d+\])del_flag$/i, // 末尾 del_flag
      /(^|\.|\[\d+\])deleted_at$/i, // 末尾 deleted_at
      // A) expense_has_stores / expense_has_stores_delivery 直下 tenant_define.item_xx
      /^expense_has_stores(?:_delivery)?(?:\[\d+\]|\[\])\.tenant_define\.item_(?:[1-9]\d?|100)$/i,

      // B) expense_has_stores / expense_has_stores_delivery の store.tenant_define.item_xx  ← 今これ
      /^expense_has_stores(?:_delivery)?(?:\[\d+\]|\[\])\.store\.tenant_define\.item_(?:[1-9]\d?|100)$/i,
    ],
    flatExcludeTopKeys: new Set(['products', 'tenant_product_define']),

    // =============================
    // “id 系” を全て除外するか
    // =============================
    excludeAllIds: true,

    isIdKey(key) {
      const k = String(key || '').toLowerCase();
      // id / xxx_id / ..._ids も（必要なら）
      return k === 'id' || k.endsWith('_id') || k.endsWith('_ids');
    },

    isIdPath(path) {
      const p = String(path || '');
      // 配列添字を消して最後のキーだけ見る
      const leaf =
        p
          .replace(/\[\d+\]/g, '[]')
          .split('.')
          .pop() || '';
      return this.isIdKey(leaf);
    },
    // =============================
    // 日本語ラベル辞書（ここは増やしていく）
    // =============================
    // =============================
    // グループタイトル専用（上位キー）日本語マップ
    // =============================
    jpGroupTitleMap: {
      root: window.langs('lang.basic_info'),
      expense_has_status: window.langs('lang.col_status'),
      expense_has_stores: window.langs('lang.label_f1a66984'),
      expense_has_stores_delivery: window.langs('lang.label_05ec2146'),
      user: window.langs('lang.label_cbd98e2d'),
      tax: window.langs('lang.label_9dfad812'),
      main_category: window.langs('lang.label_872b3e9e'),
      categories: window.langs('lang.label_c465e6e7'),
      tenant_define: window.langs('lang.label_ecfaba85'),
      products: window.langs('lang.products'),
      tenant_product_define: window.langs('lang.label_fa15e60a'),
      expense_category: window.langs('lang.label_c465e6e7'),
      category_group: window.langs('lang.label_c465e6e7'),
      expense_has_stores: window.langs('lang.label_f1a66984'),
      expense_has_stores_delivery: window.langs('lang.label_05ec2146'),
      'expense_has_stores[]': window.langs('lang.label_f1a66984'),
      'expense_has_stores_delivery[]': window.langs('lang.label_05ec2146'),
      'categories[]': window.langs('lang.categories'),
      'tenant_product_define[]': window.langs('lang.label_fa15e60a'),
      categories_derived: window.langs('lang.label_b8013094'),
      'categories_derived[]': window.langs('lang.label_b8013094'),
    },

    jpLabelMap: {
      // ---- expense root ----
      expense_id: window.langs('lang.label_80c36402'),
      expense_no: window.langs('lang.label_572d5a6e'),
      expense_date: window.langs('lang.label_8d4770a1'),
      title: window.langs('lang.label_77d0d6a0'),
      remarks: window.langs('lang.col_note'),
      total_cost: window.langs('lang.label_cc1fd642'),
      total_tax: window.langs('lang.label_551c9b4e'),
      total_product_cost: window.langs('lang.label_ecebdb70'),
      estimate_product_cost: window.langs('lang.label_df0694e5'),
      data_register_end_date: window.langs('lang.label_e629eee7'),
      first_time_approval_date: window.langs('lang.label_5b019720'),
      final_approval_date: window.langs('lang.label_ff81d834'),
      over_budget: window.langs('lang.label_4c888959'),
      limit_budget: window.langs('lang.label_d099af5c'),
      del_flag: window.langs('lang.label_1533ecf6'),
      created_at: window.langs('lang.label_7a8daba0'),
      updated_at: window.langs('lang.label_c49a8f5b'),

      // ---- posting / chirashi ----
      chirashi_sale_start_date: window.langs('lang.label_3f50080a'),
      chirashi_sale_end_date: window.langs('lang.label_a5b148f3'),
      will_do_posting: window.langs('lang.label_6fe176fe'),
      posting_delivery_start_date: window.langs('lang.label_0f8bda6f'),
      posting_delivery_end_date: window.langs('lang.label_a312176f'),
      store_total_unit: window.langs('lang.label_8fd9b5ae'),
      store_delivery_date: window.langs('lang.label_ea1eff35'),
      delivery_time_id: window.langs('lang.label_13284672'),
      estimate_posting_cost: window.langs('lang.label_753e539c'),
      estimate_printing_cost: window.langs('lang.label_9c7d63c7'),
      estimate_delivery_cost: window.langs('lang.label_0fe021af'),
      total_estimate_cost: window.langs('lang.label_6657b0af'),
      posting_cost: window.langs('lang.label_dae8802d'),
      printing_cost: window.langs('lang.label_2345359e'),
      delivery_cost: window.langs('lang.label_903532ac'),
      address: window.langs('lang.col_address'),

      // ---- tax ----
      'tax.tax_id': window.langs('lang.label_ed871f80'),
      'tax.tax_name': window.langs('lang.label_ede959b0'),
      'tax.tax_percentage': window.langs('lang.label_2a79a737'),
      'tax.del_flag': window.langs('lang.label_b90c81f6'),

      // ---- user ----
      'user.id': window.langs('lang.label_c97c6efb'),
      'user.login_id': window.langs('lang.login_id'),
      'user.tenant_id': window.langs('lang.label_7d993a1d'),
      'user.supplier_supplier_id': window.langs('lang.label_53f4dfc4'),
      'user.del_flag': window.langs('lang.label_6185692e'),
      'user.user_name': window.langs('lang.label_cbd98e2d'),

      // ---- status ----
      'expense_has_status[].expense_expense_id': window.langs('lang.label_80c36402'),
      'expense_has_status[].status_status_id': window.langs('lang.label_2df07866'),
      'expense_has_status[].del_flag': window.langs('lang.label_1533ecf6'),
      'expense_has_status[].created_at': window.langs('lang.label_7a8daba0'),
      'expense_has_status[].updated_at': window.langs('lang.label_c49a8f5b'),
      'expense_has_status[].status.status_id': window.langs('lang.label_2df07866'),
      'expense_has_status[].status.status': window.langs('lang.col_status'),
      'expense_has_status[].status.status_type': window.langs('lang.label_a9402366'),

      // ---- stores (発注) ----
      'expense_has_stores[].expense_expense_id': window.langs('lang.label_80c36402'),
      'expense_has_stores[].store_store_id': window.langs('lang.label_57003b64'),
      'expense_has_stores[].address': window.langs('lang.label_de9a8f82'),
      'expense_has_stores[].store_delivery': window.langs('lang.label_ac2e4289'),
      'expense_has_stores[].del_flag': window.langs('lang.label_1533ecf6'),
      'expense_has_stores[].store.store_id': window.langs('lang.label_57003b64'),
      'expense_has_stores[].store.store_cd': window.langs('lang.label_397d1ba0'),
      'expense_has_stores[].store.store_name': window.langs('lang.label_727c62a3'),
      'expense_has_stores[].store.store_official_name': window.langs('lang.label_3a8dd7bf'),
      'expense_has_stores[].store.store_hours': window.langs('lang.store_hours'),
      'expense_has_stores[].store.monthly_price': window.langs('lang.label_4767cc1f'),
      'expense_has_stores[].store.postal_code': window.langs('lang.field_post_code'),
      'expense_has_stores[].store.address': window.langs('lang.col_address'),
      'expense_has_stores[].store.latitude': window.langs('lang.col_latitude'),
      'expense_has_stores[].store.longitude': window.langs('lang.col_longitude'),
      'expense_has_stores[].store.phone_no': window.langs('lang.col_phone_no'),
      'expense_has_stores[].store.store_delivery_price': window.langs('lang.label_4c3317ff'),
      'expense_has_stores[].store.store_group_store_group_id': window.langs('lang.label_2068275a'),
      'expense_has_stores[].store.prefecture.prefecture_name': window.langs('lang.col_prefecture'),
      'expense_has_stores[].store.city.city_name': window.langs('lang.col_city_name'),
      'expense_has_stores[].store.store_area.store_area_name': window.langs('lang.label_ed4508b7'),
      'expense_has_stores_delivery[].store.address': window.langs('lang.col_address'),
      'expense_has_stores[].store.address': window.langs('lang.col_address'),

      // ---- stores (納品先) ----
      'expense_has_stores_delivery[].store.store_cd': window.langs('lang.label_d6ea1498'),
      'expense_has_stores_delivery[].store.store_name': window.langs('lang.label_e4c70b27'),

      // ---- categories ----
      'categories[].category.category_name': window.langs('lang.label_79af249b'),
      'categories[].category.parent_category_name': window.langs('lang.label_b4364059'),

      // ---- main category ----
      'main_category.name': window.langs('lang.label_fac83fa1'),
      'main_category.code': window.langs('lang.label_5b823510'),
      'expense_has_stores[].store.monthly_price': window.langs('lang.label_4767cc1f'),
      'expense_has_stores[].store.store_hours': window.langs('lang.store_hours'),
      'expense_has_stores[].store.store_official_name': window.langs('lang.label_3a8dd7bf'),

      'expense_has_stores_delivery[].store.monthly_price': window.langs('lang.label_4767cc1f'),
      'expense_has_stores_delivery[].store.store_hours': window.langs('lang.store_hours'),
      'expense_has_stores_delivery[].store.store_official_name': window.langs('lang.label_3a8dd7bf'),
      // ===== 商品カテゴリー（親）=====
      'products[].category1.parent_category_name': window.langs('lang.label_97755238'),
      'products[].category2.parent_category_name': window.langs('lang.label_d00ea672'),
      'products[].category3.parent_category_name': window.langs('lang.label_d8f3b89f'),
      'products[].category4.parent_category_name': window.langs('lang.label_ede2963c'),
      'products[].category5.parent_category_name': window.langs('lang.label_10eb2f21'),

      // （任意）子カテゴリー名も揃えるなら
      'products[].category1.category_name': window.langs('lang.label_e43682b3'),
      'products[].category2.category_name': window.langs('lang.label_d64c14b3'),
      'products[].category3.category_name': window.langs('lang.label_116c8dec'),
      'products[].category4.category_name': window.langs('lang.label_2f26b44a'),
      'products[].category5.category_name': window.langs('lang.label_11f503a5'),
    },

    // =============================
    // 表示値フォーマット
    // =============================
    formatScalar(v) {
      if (v === null || v === undefined) return '-';
      if (typeof v === 'boolean') return v ? window.langs('lang.yes') : window.langs('lang.no');
      if (typeof v === 'number') return Number.isFinite(v) ? String(v) : '-';
      if (typeof v === 'string') return v === '' ? '-' : v;
      return '-';
    },

    // =============================
    // item_1〜100 は “英語のまま” に固定
    // =============================
    isItemKeyPath(path) {
      // tenant_define.item_1 / store.tenant_define.item_88 / tenant_product_define[0].item_2 etc.
      return /(^|\.)(item_(?:[1-9]\d?|100))$/.test(String(path));
    },

    // =============================
    // snake_case → 日本語風の自動変換（辞書に無いとき用）
    // =============================
    autoJaLabelFromKey(key) {
      // よく出るものだけ最低限日本語化（足りなければ追加）
      const dict = {
        id: 'ID',
        no: window.langs('lang.label_d04d5b3e'),
        date: window.langs('lang.label_46db7bb9'),
        name: window.langs('lang.label_d7ec2d3f'),
        title: window.langs('lang.label_77d0d6a0'),
        remarks: window.langs('lang.col_note'),
        cost: window.langs('lang.label_63554120'),
        total: window.langs('lang.label_d1009d09'),
        tax: window.langs('lang.col_tax'),
        percentage: window.langs('lang.col_tax_percentage'),
        flag: window.langs('lang.label_80dd1755'),
        created: window.langs('lang.label_4f8c0ad4'),
        updated: window.langs('lang.update'),
        start: window.langs('lang.label_74d863c4'),
        end: window.langs('lang.label_65be3387'),
        delivery: window.langs('lang.label_1d2e5a19'),
        expense: window.langs('lang.label_50f9b141'),
        posting: window.langs('lang.label_3229f767'),
        store: window.langs('lang.label_5fbaab05'),
        user: window.langs('lang.user'),
        category: window.langs('lang.categories'),
        categories: window.langs('lang.categories'),
        prefecture: window.langs('lang.col_prefecture'),
        city: window.langs('lang.col_city_name'),
        area: window.langs('lang.label_ed4508b7'),
        areas: window.langs('lang.label_ed4508b7'),
        postal: window.langs('lang.label_d3ed68e9'),
        phone: window.langs('lang.label_f7e4f10d'),
        latitude: window.langs('lang.col_latitude'),
        longitude: window.langs('lang.col_longitude'),
        price: window.langs('lang.label_b8af0122'),
        'monthly price': window.langs('lang.label_51cbf1b4'),
        code: window.langs('lang.label_d04d5b3e'),
        'tenant define': window.langs('lang.label_1cbe6d96'),
        tenant_define: window.langs('lang.label_1cbe6d96'),
        // ✅ 追加（ここが不足してた）
        monthly: window.langs('lang.label_51cbf1b4'),
        hours: window.langs('lang.store_hours'),
        official: window.langs('lang.label_3c07bbc4'),
        cd: window.langs('lang.label_bd279168'),
        Address: window.langs('lang.col_address'),
        address_line: window.langs('lang.col_address'),
        address1: window.langs('lang.col_address'),
        address_1: window.langs('lang.col_address'),
      };

      const parts = String(key).split('_').filter(Boolean);
      // item_XX は変換しない
      if (/^item_(?:[1-9]\d?|100)$/.test(key)) return key;

      const out = parts.map((p) => dict[p] ?? p).join(' ');
      return out || key;
    },

    // =============================
    // path → 日本語ラベル化
    // - 辞書優先
    // - item_1〜100 は必ず item_XX
    // - 辞書が無ければ自動変換
    // =============================
    getJpLabel(path) {
      const p = String(path || '');
      if (!p) return '';

      // normalize array indices
      const normalized = p.replace(/\[\d+\]/g, '[]');

      // =====================================================
      // 1) tenant_define.item_XX → table_cols.field
      // =====================================================
      {
        const m = normalized.match(/(^|\.)(tenant_define)\.(item_(?:[1-9]\d?|100))$/i);
        if (m) {
          const itemKey = m[3]; // item_XX

          const col = (window.table_cols || []).find((c) => String(c?.field || '') === `tenantDefine.${itemKey}`);

          if (col?.label) {
            return this.t ? this.t(col.label, col.label) : col.label;
          }

          return itemKey; // fallback
        }
      }

      // =====================================================
      // 2) tenant_product_define[].item_XX → table_cols.textKey
      // =====================================================
      {
        const m = normalized.match(/(^|\.)(tenant_product_define)\[\]\.(item_(?:[1-9]\d?|100))$/i);
        if (m) {
          const itemKey = m[3]; // item_XX

          const col = (window.table_cols || []).find(
            (c) => String(c?.field || '') === 'tenant_product_define' && String(c?.textKey || '') === itemKey,
          );

          if (col?.label) {
            return this.t ? this.t(col.label, col.label) : col.label;
          }

          return itemKey; // fallback
        }
      }

      // =====================================================
      // 3) generic item_XX → keep English (your rule)
      // =====================================================
      if (this.isItemKeyPath(p)) {
        const m = p.match(/(item_(?:[1-9]\d?|100))$/);
        return m ? m[1] : p;
      }

      // =====================================================
      // 4) dictionary lookup
      // =====================================================
      if (this.jpLabelMap[p]) return this.jpLabelMap[p];
      if (this.jpLabelMap[normalized]) return this.jpLabelMap[normalized];

      // =====================================================
      // 5) fallback auto label
      // =====================================================
      const last = p.split('.').pop() || p;
      return this.autoJaLabelFromKey(last);
    },

    // =============================
    // 配列パスの見た目を「（1）」形式にする（[0] を出さない）
    // =============================
    beautifyArrayIndexLabel(label, path) {
      // "...[0].xxx" のとき、(1) を付ける
      const m = String(path).match(/\[(\d+)\]/);
      if (!m) return label;
      const idx = Number(m[1]) + 1;

      // 既に item_XX のときは触らない
      if (this.isItemKeyPath(path)) return label;

      return `${label}（${idx}）`;
    },

    // =============================
    // 全データをフラット化（展開UIなし）
    // =============================
    flattenAll(src) {
      const rows = [];
      const walk = (node, basePath = '') => {
        if (node === null || node === undefined) {
          if (basePath) {
            let label = this.getJpLabel(basePath);
            label = this.beautifyArrayIndexLabel(label, basePath);
            rows.push({ path: basePath, label, value: '-' });
          }
          return;
        }

        const t = typeof node;

        // scalar
        if (t === 'string' || t === 'number' || t === 'boolean') {
          if (basePath) {
            let label = this.getJpLabel(basePath);
            label = this.beautifyArrayIndexLabel(label, basePath);
            rows.push({ path: basePath, label, value: this.formatScalar(node) });
          }
          return;
        }

        // array
        if (Array.isArray(node)) {
          if (node.length === 0) {
            if (basePath) {
              let label = this.getJpLabel(basePath);
              label = this.beautifyArrayIndexLabel(label, basePath);
              rows.push({ path: basePath, label, value: window.langs('lang.label_27c4e28d') });
            }
            return;
          }
          node.forEach((item, idx) => {
            const itemPath = `${basePath}[${idx}]`;
            walk(item, itemPath);
          });
          return;
        }

        // object
        if (t === 'object') {
          const keys = Object.keys(node);
          if (keys.length === 0) {
            if (basePath) {
              let label = this.getJpLabel(basePath);
              label = this.beautifyArrayIndexLabel(label, basePath);
              rows.push({ path: basePath, label, value: window.langs('lang.label_27c4e28d') });
            }
            return;
          }

          keys.forEach((k) => {
            // top-level exclude
            if (!basePath && this.flatExcludeTopKeys.has(k)) return;

            // ✅ 全階層：leaf key 除外（del_flag など）
            if (this.flatExcludeLeafKeys?.has(k)) return;

            const nextPath = basePath ? `${basePath}.${k}` : k;

            // ===============================
            // tenantDefine.item_xx を table_cols で制御
            // payload側は tenant_define だけど、table_cols は tenantDefine.item_xx なので両対応
            // ===============================
            {
              // nextPath が tenant_define.item_12 の形になるので item を抜く
              const m = String(nextPath).match(/^tenant_define\.(item_(?:[1-9]\d?|100))$/);
              if (m) {
                const itemKey = m[1];
                // allowed が空 = “制御しない” にしたいなら条件変えてOK
                if (
                  this.allowedExpenseTenantDefineItems.size > 0 &&
                  !this.allowedExpenseTenantDefineItems.has(itemKey)
                ) {
                  return; // skip
                }
              }
            }

            // ===============================
            // tenant_product_define.item_xx を table_cols(textKey) で制御
            // payload側のパスは tenant_product_define[0].item_1 みたいになるので正規化して判定
            // ===============================
            {
              const norm = String(nextPath).replace(/\[\d+\]/g, '[]');
              const m2 = norm.match(/^tenant_product_define\[\]\.(item_(?:[1-9]\d?|100))$/);
              if (m2) {
                const itemKey = m2[1];
                if (
                  this.allowedTenantProductDefineItems.size > 0 &&
                  !this.allowedTenantProductDefineItems.has(itemKey)
                ) {
                  return; // skip
                }
              }
            }

            // ✅ ID を全て除外
            if (this.excludeAllIds && this.isIdKey(k)) return;
            if (this.excludeAllIds && this.isIdPath(nextPath)) return;

            // ✅ 全階層：path regex 除外（末尾 del_flag など）
            if (Array.isArray(this.flatExcludePathRegex) && this.flatExcludePathRegex.some((re) => re.test(nextPath))) {
              return;
            }

            walk(node[k], nextPath);
          });
        }
      };

      walk(src, '');
      return rows.filter((r) => r.path && r.path !== '');
    },
    isTenantDefineItemPath(path) {
      const norm = String(path || '').replace(/\[\d+\]/g, '[]');
      // matches "...tenant_define.item_1" at ANY depth
      return /(^|\.)(tenant_define)\.(item_(?:[1-9]\d?|100))$/i.test(norm);
    },

    shouldSkipTenantDefineItemPath(path) {
      if (!this.isTenantDefineItemPath(path)) return false;

      const norm = String(path || '').replace(/\[\d+\]/g, '[]');
      const m = norm.match(/(^|\.)(tenant_define)\.(item_(?:[1-9]\d?|100))$/i);
      const itemKey = m ? m[3] : null;
      if (!itemKey) return false;

      // if allowed set is non-empty, only show allowed
      return this.allowedExpenseTenantDefineItems?.size > 0 && !this.allowedExpenseTenantDefineItems.has(itemKey);
    },
    isTenantProductDefineItemPath(path) {
      const norm = String(path || '').replace(/\[\d+\]/g, '[]');
      return /(^|\.)(tenant_product_define)\[\]\.(item_(?:[1-9]\d?|100))$/i.test(norm);
    },

    shouldSkipTenantProductDefineItemPath(path) {
      const norm = String(path || '').replace(/\[\d+\]/g, '[]');
      const m = norm.match(/(^|\.)(tenant_product_define)\[\]\.(item_(?:[1-9]\d?|100))$/i);
      const itemKey = m ? m[3] : null;
      if (!itemKey) return false;

      // if allowed set is non-empty, only show allowed
      return this.allowedTenantProductDefineItems?.size > 0 && !this.allowedTenantProductDefineItems.has(itemKey);
    },

    // =============================
    // Grouped renderer (Alpine-safe)
    // =============================
    flattenGrouped(src) {
      const groups = new Map(); // groupKey -> { key, title, rows: [] }

      const normalizeIdx = (p) => String(p || '').replace(/\[\d+\]/g, '[]');

      const isScalar = (v) => v === null || v === undefined || ['string', 'number', 'boolean'].includes(typeof v);

      const computeGroupKey = (path) => {
        const p = String(path || '');
        if (!p) return 'root';

        // -----------------------------------------
        // 0) normalize indices
        // -----------------------------------------
        const norm = p.replace(/\[\d+\]/g, '[]');
        const top = norm.split('.')[0] || '';

        // -----------------------------------------
        // 1) ★ Force all category-ish paths into ONE group
        // -----------------------------------------
        const categoryTopKeys = new Set(['categories', 'expense_category', 'category']);
        if (categoryTopKeys.has(top)) {
          return 'category_group';
        }

        // -----------------------------------------
        // 2) default grouping
        //    BUT: if inside an array item, collapse to the array-item root
        //    ex:
        //      expense_has_status[].created_at          -> expense_has_status[]
        //      expense_has_status[].status.status       -> expense_has_status[]  (same group!)
        // -----------------------------------------
        if (!norm.includes('.')) return 'root';

        // remove leaf
        const parts = norm.split('.');
        parts.pop();
        const parent = parts.join('.'); // e.g. "expense_has_status[].status"

        // collapse to first segment that contains "[]"
        const segs = parent.split('.');
        const idx = segs.findIndex((s) => s.includes('[]'));
        if (idx !== -1) {
          return segs.slice(0, idx + 1).join('.'); // "expense_has_status[]"
        }

        return parent;
      };

      const groupTitleFromKey = (groupKey) => {
        const k = String(groupKey || '');
        if (k === 'root') return this.jpGroupTitleMap?.root ?? window.langs('lang.basic_info');

        // foo[0].store -> foo（1）/ store
        const m = k.match(/^(.*)\[(\d+)\](?:\.(.*))?$/);
        if (m) {
          const base = m[1]; // foo
          const idx = Number(m[2]) + 1;
          const rest = (m[3] || '').trim(); // store

          // ✅ base が辞書にあればそれを優先
          const baseKey = String(base).split('.').pop(); // 念のため末尾だけ
          const baseLabel = this.jpGroupTitleMap?.[baseKey] ?? this.jpLabelMap?.[base] ?? this.getJpLabel(base);

          // ✅ rest も辞書優先（無ければ既存）
          const restKey = String(rest).split('.').pop();
          const restLabel =
            this.jpGroupTitleMap?.[restKey] ?? this.jpLabelMap?.[rest] ?? (rest ? this.getJpLabel(rest) : '');

          // ✅ 「ステータス（1）」みたいにしたいなら / を使わずシンプルに
          return rest ? `${baseLabel}（${idx}） / ${restLabel}` : `${baseLabel}（${idx}）`;
        }

        // ✅ 配列 index 無しの普通の groupKey: "expense_has_status" など
        const lastKey = k.split('.').pop();
        if (this.jpGroupTitleMap?.[k]) return this.jpGroupTitleMap[k];
        if (this.jpGroupTitleMap?.[lastKey]) return this.jpGroupTitleMap[lastKey];

        return this.getJpLabel(k);
      };

      const ensureGroup = (groupKey) => {
        if (!groups.has(groupKey)) {
          groups.set(groupKey, { key: groupKey, title: groupTitleFromKey(groupKey), rows: [] });
        }
        return groups.get(groupKey);
      };

      const shouldSkipKey = (k) => {
        if (!k) return false;
        if (this.flatExcludeLeafKeys?.has?.(k)) return true;
        if (this.excludeAllIds && this.isIdKey(k)) return true;
        return false;
      };

      const shouldSkipPath = (path) => {
        const p = String(path || '');
        if (this.shouldSkipTenantDefineItemPath(p)) return true;
        if (this.shouldSkipTenantProductDefineItemPath(p)) return true;

        // top-level exclude (products)
        if (!p.includes('.') && this.flatExcludeTopKeys?.has?.(p)) return true;

        // path regex exclude
        if (Array.isArray(this.flatExcludePathRegex) && this.flatExcludePathRegex.some((re) => re.test(p))) return true;

        // id path exclude
        if (this.excludeAllIds && this.isIdPath(p)) return true;

        return false;
      };

      const pushRow = (path, value) => {
        const groupKey = computeGroupKey(path);
        const grp = ensureGroup(groupKey);

        let label = this.getJpLabel(path);
        label = this.beautifyArrayIndexLabel(label, path);

        grp.rows.push({
          path,
          label,
          value: this.formatScalar(value),
        });
      };

      const walk = (node, basePath = '') => {
        if (basePath && shouldSkipPath(basePath)) return;

        if (isScalar(node)) {
          if (basePath) pushRow(basePath, node);
          return;
        }

        if (Array.isArray(node)) {
          if (node.length === 0) {
            if (basePath) pushRow(basePath, window.langs('lang.label_27c4e28d'));
            return;
          }
          node.forEach((item, idx) => walk(item, `${basePath}[${idx}]`));
          return;
        }

        if (typeof node === 'object') {
          const keys = Object.keys(node || {});
          if (!keys.length) {
            if (basePath) pushRow(basePath, window.langs('lang.label_27c4e28d'));
            return;
          }

          keys.forEach((k) => {
            if (!basePath && this.flatExcludeTopKeys?.has?.(k)) return;
            if (shouldSkipKey(k)) return;

            const nextPath = basePath ? `${basePath}.${k}` : k;
            if (shouldSkipPath(nextPath)) return;

            walk(node[k], nextPath);
          });
        }
      };

      walk(src, '');

      // build output
      const out = Array.from(groups.values())
        .map((g) => ({
          ...g,
          rows: (g.rows || []).sort((a, b) => a.label.localeCompare(b.label, 'ja', { numeric: true })),
        }))
        .sort((a, b) => {
          if (a.key === 'root') return -1;
          if (b.key === 'root') return 1;
          return a.title.localeCompare(b.title, 'ja', { numeric: true });
        });

      return out;
    },
    buildParentCategoryAgg() {
      const src = Array.isArray(this.summaryPayload?.category) ? this.summaryPayload.category : [];
      const map = new Map();

      const clean = (s) => String(s ?? '').trim();

      for (const r of src) {
        // 1) try true parent name
        const parentRaw = r.parent_category_name ?? r.parent_name ?? r.parent ?? null;
        const parent = clean(parentRaw);

        // 2) if parent is null/empty, use the category label itself (treat as top-level)
        //    this prevents everything collapsing into window.langs('lang.label_15bfc5e0')
        const selfLabel =
          clean(r.label) ||
          clean(r.category_name) ||
          clean(r.name) ||
          (r.category_id != null ? `カテゴリID: ${r.category_id}` : '');

        // 3) final bucket key
        const bucket = parent || selfLabel || window.langs('lang.label_15bfc5e0');

        const amount = Number(r.amount ?? r.total_amount ?? r.total_cost ?? 0) || 0;
        map.set(bucket, (map.get(bucket) || 0) + amount);
      }

      const sorted = Array.from(map.entries())
        .filter(([, total]) => Number(total) !== 0)
        .sort((a, b) => b[1] - a[1]);

      return {
        labels: sorted.map(([name]) => name),
        series: sorted.map(([, total]) => total),
      };
    },

    get groupedExpense() {
      return this.flattenGrouped(this.detailExpense || {});
    },

    get flatExpenseRows() {
      return this.flattenAll(this.detailExpense || {});
    },

    // ===== Summary tabs =====
    summaryTabs:
      initialTabs && initialTabs.length
        ? initialTabs
        : [
            { key: 'main_category', label: window.langs('lang.main_category') || 'メインカテゴリ' },
            { key: 'parent_category', label: window.langs('lang.label_f28a4ad5') },
            { key: 'category', label: window.langs('lang.label_c6b807c4') },
            { key: 'store', label: window.langs('lang.label_e3e1b27b') },
            { key: 'area', label: window.langs('lang.label_35702734') },
          ],
    activeSummaryTab:
      initialTabs && initialTabs.length
        ? initialTabs.find((t) => t.key === 'main_category')
          ? 'main_category'
          : initialTabs[0]?.key
        : 'main_category',

    // ===== Summary & Trend table data =====
    categoryRows: [],
    storeRows: [],
    areaRows: [],
    loadingSummary: false,
    // Keep summary drill token separate from search filter selection.
    summaryCategoryToken: '',

    // ===== API-driven Trend / Summary Data =====
    trendLabels: [],
    trendSeries: [],
    summaryPayload: {
      category: [],
      store: [],
      area: [],
    },

    // “全体のサマリカード”用（Blade が summary.xxx を参照していても落ちないように）
    summary: {
      product_count: 0,
      active_product_count: 0,
      total_amount: 0,
    },

    // 「データあり／なし」フラグ
    hasSummaryData: false,

    // ===== CSV Import / Export 共通 =====
    isCsvImportOpen: false,
    isCsvExportOpen: false,

    // --- Import state ---
    csvImportFile: null,
    csvImportLoading: false,
    csvImportMessage: '',
    csvImportSuccess: false, // true | false | 'validation_error'
    csvImportSummary: null,
    csvImportErrors: {},

    uploadProgress: 0,
    importProgress: 0,
    totalRows: 0,
    processedRows: 0,
    uploadKey: null,
    importStep: 1,
    csvInputKey: 0, // <input> 再マウント用キー

    existingProductUploadKey: null,
    existingProductCodes: [],
    existingProductDialogOpen: false,

    _thumbTimers: new Map(),
    thumbIntervalMs: 2000,
    _initVisHandlerAttached: false,
    pollingIntervalMs: 30000,
    _pollingTimer: null,
    _pollingTickRunning: false,
    _onVisibilityChangeForPolling: null,

    // --- Export state (top-level, not inside form) ---
    csvExportLoading: false,
    csvExportSuccess: false, // true | false
    csvExportMessage: '',

    csvExportParams: {
      from: '',
      to: '',
      category_id: '',
      store_id: '',
      store_group_id: null,
      area_id: '',
    },

    exportPercent: 0,
    exportStatus: '', // 'initializing' | 'running' | 'store' | 'extras' | 'sanitize' | 'finalizing' | 'downloading' | 'done' | 'error'
    exportProgressKey: null,
    exportFilename: '',
    exportUploadKey: null,
    exportCancelable: true,
    exportPhaseIndex: 0, // 0=preparing, 1=creating sheets, 2=finalizing, 3=downloading
    exportTimeRemaining: 0, // seconds
    exportStartTime: 0, // timestamp
    exportProcessedRows: 0,
    exportTotalRows: 0,
    exportFileSize: 0,
    showExportCancelConfirm: false,

    _debouncedApply: null,
    _exportCancelSource: null, // axios cancel token or AbortController
    _exportPhaseMap: {
      initializing: 0,
      running: 0,
      sanitize: 0,
      store: 1,
      extras: 2,
      save: 2,
      finalizing: 3,
      downloading: 3,
      done: 3,
      error: -1,
    },
    _exportStartTime: 0,
    _exportUpdateTimer: null,
    detailShowAll: true,
    expandedKeys: new Set(),

    toggleExpand(k) {
      if (this.expandedKeys.has(k)) this.expandedKeys.delete(k);
      else this.expandedKeys.add(k);
    },

    isExpandable(v) {
      if (v === null || v === undefined) return false;
      if (Array.isArray(v)) return true;
      return typeof v === 'object';
    },

    safeStringify(v) {
      try {
        return JSON.stringify(v, null, 2);
      } catch (e) {
        return String(v);
      }
    },

    summarize(v) {
      if (v === null) return 'null';
      if (v === undefined) return 'undefined';
      if (Array.isArray(v)) return `Array(${v.length})`;
      if (typeof v === 'object') return `Object(${Object.keys(v).length} keys)`;
      return String(v);
    },

    // optional translator helper
    t(key, fallback) {
      return window.Lang?.[key] ?? fallback ?? key;
    },

    // small helper since you used `_nextTick` in code
    _nextTick(cb) {
      return this.$nextTick(cb);
    },
    current_page: 1,
    last_page_paginate: 1,
    last_page: 1,
    per_page: 1,
    pageSize: 1,
    totalCount: 1,
    availableExpenses: [],
    loading: false,

    // ===== Detail modal state =====
    isDetailOpen: false,
    detailLoading: false,
    detailError: null,
    detailExpense: null, // API payload
    record: null, // shallow copy of row from list (fallback / header用)
    _didInit: false,
    // columns for dynamic_product
    get allColumns() {
      this.prepareColumns();
      const data =
        Array.isArray(this.viewColumns) && this.viewColumns.length
          ? this.viewColumns
          : Array.isArray(this.productColumns)
            ? this.productColumns
            : [];
      return data;
    },

    get tableLoading() {
      return !!this.detailLoading;
    },

    prepareColumns() {
      // If already prepared, do nothing
      if (Array.isArray(this.viewColumns) && this.viewColumns.length) return;

      const raw = Array.isArray(window.productColumns) ? window.productColumns : [];

      // fallback if backend didn't pass table_cols
      if (!raw.length) {
        const cols = [
          { field: 'product_cd', label: window.langs('lang.label_9f92622b') },
          { field: 'product_name', label: window.langs('lang.col_product_name') },
          { field: 'supplier_name', label: window.langs('lang.label_4785757b') },
          { field: 'quantity', label: window.langs('lang.label_0bf60b32'), _alignRight: true, type: 'number' },
          { field: 'price', label: window.langs('lang.label_6e6bee74'), _alignRight: true, type: 'yen' },
          { field: 'delivery_date', label: window.langs('lang.label_b9a3d134'), type: 'date' },
          { field: 'status_name', label: window.langs('lang.label_c70d256f') },
        ];

        this.viewColumns = cols;
        this.colWidths = this.viewColumns.map((c) => this._guessWidth(c));
        return;
      }

      // ---- Normalize backend table cols -> UI cols expected by dynamic_product ----
      const normalized = raw
        .map((c) => {
          const label = String(c?.label ?? '').trim();
          let field = String(c?.field ?? '').trim();
          const type = String(c?.type ?? 'text').trim();
          const empty = c?.empty ?? '-';

          // ignore invalid
          if (!label || !field) return null;

          // ✅ normalize naming mismatches
          // backend may output tenant_product_define but UI wants tenantProductDefine (your relationship)
          if (field === 'tenant_product_define') field = 'tenantProductDefine';
          if (field.startsWith('tenant_product_define.'))
            field = field.replace(/^tenant_product_define\./, 'tenantProductDefine.');

          // ✅ normalize defined relation if needed (keep as-is if correct)
          // field like "defined.item_53" is OK

          // ✅ keep product.xxx (your getCell already handles product.xxx)
          // field like "product.updated_at" is OK

          // build final column object
          return {
            label,
            field,
            type: type || 'text',
            empty,
            // keep optional properties
            textKey: c?.textKey,
            matchKey: c?.matchKey,
            valueKey: c?.valueKey,
            sortKey: c?.sortKey,
            enum: c?.enum,
            format: c?.format, // if your backend uses "format"
            dedupe: c?.dedupe,
            index: c?.index,
            srcKey: c?.srcKey,
            textKeys: c?.textKeys,
            uniqueKey: c?.uniqueKey,
            _alignRight: !!c?._alignRight || ['yen', 'currency', 'number', 'int', 'float'].includes(type),
          };
        })
        .filter(Boolean);

      // OPTIONAL: If you want to ensure "basic columns" are always shown first
      // even if backend doesn't include them:
      const mustHave = [
        { field: 'product_cd', label: window.langs('lang.label_9f92622b') },
        { field: 'product_name', label: window.langs('lang.col_product_name') },
        { field: 'category_path', label: window.langs('lang.category'), type: 'text', empty: '-' },
        { field: 'supplier_name', label: window.langs('lang.label_4785757b') },
        { field: 'quantity', label: window.langs('lang.label_0bf60b32'), type: 'number', _alignRight: true },
        { field: 'price', label: window.langs('lang.label_6e6bee74'), type: 'yen', _alignRight: true },
      ];

      const byField = new Set(normalized.map((c) => c.field));
      const finalCols = [...mustHave.filter((c) => !byField.has(c.field)), ...normalized];

      this.viewColumns = finalCols;

      // widths
      this.colWidths = this.viewColumns.map((c) => this._guessWidth(c));
    },

    _guessWidth(col) {
      const f = String(col?.field || '');
      const t = String(col?.type || '');

      if (f === 'product_name') return 420;
      if (f === 'product_cd') return 140;
      if (f === 'supplier_name') return 160;

      // product.* wider a bit
      if (f.startsWith('product.')) return 220;

      // dynamic items
      if (/(\.|^)item_(?:[1-9]\d?|100)$/.test(f)) return 220;

      // numeric
      if (['yen', 'currency', 'number', 'int', 'float'].includes(t) || col?._alignRight) return 120;

      // datetime
      if (t === 'datetime') return 180;
      if (t === 'date') return 140;

      return 160;
    },
    toArray(x) {
      return Array.isArray(x) ? x : x == null ? [] : [x];
    },
    toArr(x) {
      return Array.isArray(x) ? x : x == null ? [] : [x];
    },
    chunk(arr, size) {
      const a = Array.isArray(arr) ? arr : [];
      const n = Number(size) || 0;
      if (n <= 0) return [a];
      const out = [];
      for (let i = 0; i < a.length; i += n) out.push(a.slice(i, i + n));
      return out;
    },
    fmtBool(v) {
      return v ? window.langs('lang.yes') : window.langs('lang.no');
    },
    fmtDateTime(v) {
      if (!v) return '';
      // tolerate 'YYYY-MM-DD HH:mm:ss'
      const d = new Date(String(v).replace(' ', 'T'));
      return isNaN(d.getTime()) ? String(v) : d.toLocaleString('ja-JP');
    },
    fmtCurrency(v) {
      return window.fmtCurrency(v, true);
    },
    fmtYen(v) {
      return window.formatYen(v);
    },
    fmtDate(v) {
      return v ? String(v).replace(' 00:00:00', '') : '';
    },
    // =============================
    // PRODUCT CATEGORY DERIVERS
    // =============================
    categoryObjsFromProductRow(row) {
      const cats = [row?.category1, row?.category2, row?.category3, row?.category4, row?.category5].filter(Boolean);

      // Normalize object shape just in case
      return cats
        .map((c) => ({
          id: c.category_id ?? c.id ?? null,
          cd: c.category_cd ?? c.code ?? null,
          name: c.category_name ?? c.name ?? null,
        }))
        .filter((c) => c.name || c.cd || c.id);
    },

    categoryPathFromProductRow(row, sep = ' > ') {
      const cats = this.categoryObjsFromProductRow(row);
      const names = cats.map((c) => c.name).filter(Boolean);
      return names.length ? names.join(sep) : (row?.category_name ?? row?.category ?? '');
    },

    decorateProductsWithCategories(products) {
      const list = Array.isArray(products) ? products : [];

      return list.map((p) => {
        const cats = this.categoryObjsFromProductRow(p);
        const names = cats.map((c) => c.name).filter(Boolean);

        return {
          ...p,
          // For table columns
          category_names: names, // [window.langs('lang.label_f2717537'), ...]
          category_path: names.join(' > '), // window.langs('lang.label_b75f4a8c')
          category_primary: names[0] || '', // window.langs('lang.label_f2717537')
          categories_obj: cats, // [{id,cd,name}, ...]
        };
      });
    },

    deriveExpenseCategoriesFromProducts(products) {
      const list = Array.isArray(products) ? products : [];
      const seen = new Set();
      const out = [];

      for (const p of list) {
        for (const c of this.categoryObjsFromProductRow(p)) {
          const key = String(c.id ?? c.cd ?? c.name ?? '');
          if (!key || seen.has(key)) continue;
          seen.add(key);
          out.push(c);
        }
      }
      // optional sort
      out.sort((a, b) => String(a.name || '').localeCompare(String(b.name || ''), 'ja'));
      return out;
    },

    // ---- display helpers ----
    formatDisplayValue(v, empty = '—') {
      // show null explicitly if you want
      if (v === null) return 'null';
      if (v === undefined) return '—';

      // keep 0 / false visible
      if (typeof v === 'number') return Number.isFinite(v) ? v.toLocaleString('ja-JP') : String(v);
      if (typeof v === 'boolean') return v ? 'true' : 'false';

      // strings
      if (typeof v === 'string') {
        const s = v.trim();
        return s === '' ? empty : v;
      }

      // arrays / objects
      try {
        if (Array.isArray(v)) return v.length ? JSON.stringify(v) : '[]';
        if (typeof v === 'object') return Object.keys(v).length ? JSON.stringify(v) : '{}';
      } catch (_) {}

      return String(v);
    },
    formatValue(fmt, v, empty = '—') {
      switch ((fmt || '').toLowerCase()) {
        case 'currency':
          return this.fmtCurrency(v);
        case 'yen':
          return this.fmtYen(v);
        case 'date':
          return this.fmtDate(v);
        case 'datetime':
          return this.fmtDateTime(v);
        case 'bool':
        case 'boolean':
          return this.fmtBool(!!v);
        case 'number':
          return Number(v ?? 0);
        default:
          // fallback = your new formatter
          return this.formatDisplayValue(v, empty);
      }
    },
    unproxy(v) {
      try {
        if (window.Alpine?.raw) return Alpine.raw(v);
      } catch (_) {}
      return v;
    },
    getByPath(obj, path) {
      if (obj == null || path == null) return undefined;

      // direct key
      if (!path.includes('.')) return obj[path];

      return path.split('.').reduce((o, k) => (o ? o[k] : undefined), obj);
    },

    getCell(col, row) {
      // unwrap
      col = this.unproxy(col);
      row = this.unproxy(row);

      if (!col) return '';
      const type = col.type || 'text';
      const empty = col.empty ?? '-';

      //  Guard: row might be undefined during initial render
      if (!row) return empty;

      const pick = (obj, path) => this.getByPath(obj, path);

      // read base safely
      let base = undefined;
      try {
        base = col.field ? pick(row, col.field) : undefined;
      } catch (_) {
        base = undefined;
      }

      const field = String(col.field || '').trim();
      const hasOwn = (o, k) => o && Object.prototype.hasOwnProperty.call(o, k);

      // 1️⃣ Direct key fallback (product_cd, supplier_name, etc.)
      if ((base === undefined || base === null || base === '') && field && !field.includes('.')) {
        if (hasOwn(row, field)) base = row[field];
      }

      // 2️⃣ product.xxx → try 3-step lookup: Expense → Order → Product Master
      if ((base === undefined || base === null || base === '') && field.startsWith('product.')) {
        const stripped = field.slice('product.'.length);

        // Step 1: Check expense_has_product snapshot (row root level)
        if (hasOwn(row, stripped)) {
          base = row[stripped];
        }

        // Step 2: Check row.product (Order table relation)
        if ((base === undefined || base === null || base === '') && hasOwn(row?.product, stripped)) {
          base = row.product[stripped];
        }

        // Step 3: Check row.product as Product Master (if available via relations)
        // (This already happens via step 2 if row.product is available)
      }

      // 3️⃣ product_defined.xxx → try 3-step lookup: Expense → Order → Product Master
      if ((base === undefined || base === null || base === '') && field.startsWith('product_defined.')) {
        const stripped = field.slice('product_defined.'.length);

        // Step 1: Check expense_has_product_defined snapshot (row root level)
        if (hasOwn(row, stripped)) {
          base = row[stripped];
        }

        // Step 2: Check row.defined (Order table relation)
        if ((base === undefined || base === null || base === '') && hasOwn(row?.defined, stripped)) {
          base = row.defined[stripped];
        }

        // Step 3: Check row.product as Product Master (if available via relations)
        if ((base === undefined || base === null || base === '') && hasOwn(row?.product, stripped)) {
          base = row.product[stripped];
        }
      }

      // 4️⃣ product_customized_defined.xxx → try 3-step lookup: Expense → Order → Product Master
      if ((base === undefined || base === null || base === '') && field.startsWith('product_customized_defined.')) {
        const stripped = field.slice('product_customized_defined.'.length);

        // Step 1: Check expense_has_product_customized_defined snapshot (row root level)
        if (hasOwn(row, stripped)) {
          base = row[stripped];
        }

        // Step 2: Check row.tenantProductDefine (Order table relation)
        if ((base === undefined || base === null || base === '') && hasOwn(row?.tenantProductDefine, stripped)) {
          base = row.tenantProductDefine[stripped];
        }

        // Step 3: Check row.product as Product Master (if available via relations)
        if ((base === undefined || base === null || base === '') && hasOwn(row?.product, stripped)) {
          base = row.product[stripped];
        }
      }

      // === your existing handlers below, unchanged ===
      if (type === 'count') {
        return this.toArr(base);
      }

      if (type === 'image') {
        const v = base;
        if (v == null || v === '') return null;
        let url = String(v);
        if (!/^https?:\/\//i.test(url)) url = url.startsWith('/tenant/') ? url : `/tenant/${url}`;
        if (!/[?&]dt=/.test(url)) url += (url.includes('?') ? '&' : '?') + 'dt=' + Date.now();
        return url;
      }

      if (type === 'latest') {
        return this.toArr(base);
      }

      if (type === 'latest-by') {
        const arr = this.toArr(base);
        if (!arr.length) return empty;
        const sortKey = col.sortKey;
        const sorted = sortKey
          ? [...arr].sort((a, b) => {
              const av = pick(a, sortKey);
              const bv = pick(b, sortKey);
              return (av ?? 0) - (bv ?? 0);
            })
          : arr;
        const last = sorted[sorted.length - 1];
        const out = col.textKey ? pick(last, col.textKey) : last;
        return out == null || out === '' ? (col.empty ?? '') : String(out);
      }

      if (type === 'list') {
        const arr = this.toArr(base);
        if (!arr.length) return [];
        if (col.dedupe === false) return arr;
        if (!col.textKey && !col.uniqueKey) return arr;
        const keyPath = col.uniqueKey || col.textKey || 'id';
        const seen = new Set();
        const out = [];
        for (const item of arr) {
          const k = this.getByPath(item, keyPath);
          if (k == null) continue;
          const sk = String(k);
          if (!seen.has(sk)) {
            seen.add(sk);
            out.push(item);
          }
        }
        return out;
      }

      if (type === 'list-multi') {
        const arr = this.toArr(base);
        const keys = col.textKeys || [];
        const out = [];
        for (const it of arr) {
          for (const k of keys) {
            const v = pick(it, k);
            if (v != null && v !== '') out.push(String(v));
          }
        }
        return out.length ? out.join(', ') : (col.empty ?? '');
      }

      if (type === 'image-list') {
        const arr = this.toArr(base);
        const key = col.srcKey || col.textKey;
        return arr.map((x) => (key ? pick(x, key) : x)).filter(Boolean);
      }

      if (type === 'image-at') {
        const arr = this.toArr(base);
        const at = col.index ?? 0;
        const item = arr[at];
        const key = col.srcKey || col.textKey;
        return item ? (key ? pick(item, key) : item) : null;
      }

      if (type === 'image-latest') {
        const arr = this.toArr(base);
        const item = arr.at(-1);
        const key = col.srcKey || col.textKey;
        return item ? (key ? pick(item, key) : item) : null;
      }
      // --- pull one value from order.products by matching current row's product_id
      if (type === 'first-match-by-id') {
        const empty = col.empty ?? '-';
        const pick = (obj, path) => this.getByPath(obj, path);

        // Current row product id (robust)
        const currentId = Number(
          this.getByPath(row, 'product.product_id') ?? this.getByPath(row, 'product_id') ?? row?.id,
        );
        if (!currentId) return empty;

        const matchKey = col.matchKey || 'product.product_id';
        const valueKey = col.valueKey || col.textKey || 'price';
        // ----------------------------------------------------
        // ① Special case: order.invoices  ✅追加
        //    base = row.order.invoices (already read above)
        // ----------------------------------------------------
        if (col.field === 'order.invoices') {
          const list = Array.isArray(base) ? base : [];
          if (!list.length) return empty;

          const mk = col.matchKey || 'product_product_id'; // ✅ invoices の実形に合わせたデフォルト
          const vk = col.valueKey || col.textKey || 'accounting_date';

          const match = list.find((ln) => Number(pick(ln, mk)) === currentId);
          if (!match) return empty;

          let v = pick(match, vk);

          if (col.enum) v = this.enumLabel(col.enum, v);
          if (col.format) v = this.formatValue(col.format, v);

          // billing_rule みたいに object が来た時の保険
          if (v && typeof v === 'object') {
            // label系があるならそれを優先（任意）
            const lbl = pick(match, 'billing_rule_label');
            if (lbl) return String(lbl);
            const acclbl = pick(match, 'accounting_rule_label');
            if (acclbl) return String(acclbl);
            try {
              return JSON.stringify(v);
            } catch {
              return empty;
            }
          }

          return v == null || v === '' ? empty : String(v);
        }

        // ----------------------------------------------------
        // ① Special case: order.tenant_product_define
        //    base = row.order.tenant_product_define (already read above)
        // ----------------------------------------------------
        if (col.field === 'order.tenant_product_define') {
          const list = Array.isArray(base) ? base : [];
          if (!list.length) return empty;

          const match = list.find((ln) => {
            const rowId = pick(ln, matchKey) ?? ln[matchKey];
            return Number(rowId) === currentId;
          });
          if (!match) return empty;

          let v = pick(match, valueKey) ?? match[valueKey];

          if (col.enum) v = this.enumLabel(col.enum, v);
          if (col.format) v = this.formatValue(col.format, v);

          if (v && typeof v === 'object') {
            if (col.textKey) {
              const t = pick(v, col.textKey);
              return t == null || t === '' ? empty : String(t);
            }
            try {
              return JSON.stringify(v);
            } catch {
              return empty;
            }
          }
          return v == null || v === '' ? empty : String(v);
        }

        // ----------------------------------------------------
        // ② Default behavior: use order lines (order.products)
        // ----------------------------------------------------
        const lines = this.getOrderLines?.() || [];
        if (!Array.isArray(lines)) return empty;

        const match = lines.find((ln) => Number(pick(ln, matchKey)) === currentId);
        if (!match) return empty;

        let v = pick(match, valueKey);

        if (col.enum) v = this.enumLabel(col.enum, v);
        if (col.format) v = this.formatValue(col.format, v);

        if (v && typeof v === 'object') {
          if (col.textKey) {
            const t = pick(v, col.textKey);
            return t == null || t === '' ? empty : String(t);
          }
          try {
            return JSON.stringify(v);
          } catch {
            return empty;
          }
        }
        return v == null || v === '' ? empty : String(v);
      }

      if (type === 'date') {
        return this.fmtDate(base);
      }

      if (type === 'datetime') {
        return this.fmtDateTime(base);
      }

      if (type === 'time') {
        if (!base) return '';
        // Extract time from datetime string (e.g., "2024-01-01 14:30:00" -> "14:30:00")
        const str = String(base);
        const timeMatch = str.match(/(\d{2}:\d{2}(?::\d{2})?)/);
        return timeMatch ? timeMatch[1] : str;
      }

      // --- calculate subtotal = quantity × price on the matched line
      if (type === 'first-match-by-id:calc-subtotal') {
        const lines = this.getOrderLines?.() || [];
        const matchKey = col.matchKey || 'product.product_id';
        const qtyKey = col.qtyKey || 'quantity';
        const priceKey = col.priceKey || 'price';

        const currentId = Number(
          this.getByPath(row, 'product.product_id') ?? this.getByPath(row, 'product_id') ?? row?.id,
        );

        if (!currentId || !Array.isArray(lines)) return this.fmtCurrency(0);

        const match = lines.find((ln) => Number(this.getByPath(ln, matchKey)) === currentId);
        if (!match) return this.fmtCurrency(0);

        const q = Number(this.getByPath(match, qtyKey) ?? 0);
        const p = Number(this.getByPath(match, priceKey) ?? 0);
        const subtotal = q * p;

        // Optional format switch; default currency
        const fmt = col.format || 'currency';
        return this.formatValue(fmt, subtotal);
      }

      // --- subtotal with tax using alpine-tax
      if (type === 'first-match-by-id:calc-subtotal-with-tax') {
        const lines = this.getOrderLines?.() || [];
        const matchKey = col.matchKey || 'product.product_id';
        const qtyKey = col.qtyKey || 'quantity';
        const priceKey = col.priceKey || 'price';

        // find the current row's product id
        const currentId = Number(
          this.getByPath(row, 'product.product_id') ?? this.getByPath(row, 'product_id') ?? row?.id,
        );
        if (!currentId || !Array.isArray(lines)) {
          const zero = col.format || 'currency';
          return this.formatValue(zero, 0);
        }

        // match the order line
        const match = lines.find((ln) => Number(this.getByPath(ln, matchKey)) === currentId);
        if (!match) {
          const zero = col.format || 'currency';
          return this.formatValue(zero, 0);
        }

        // base values
        const q = Number(this.getByPath(match, qtyKey) ?? 0);
        const p = Number(this.getByPath(match, priceKey) ?? 0);
        const net = q * p;

        // Get tax object from match, order, or default
        let taxObj = null;
        if (col.taxRate != null) {
          // Use literal tax rate from column config
          taxObj = {
            tax_percentage: Number(col.taxRate) >= 1.5 ? Number(col.taxRate) : Number(col.taxRate) * 100,
            tax_type: col.taxType || 'exclusive',
            rounding_mode: col.round || 'round',
            rounding_unit: col.roundingUnit ?? 1,
          };
        } else if (col.taxKey) {
          // Get tax from match or order
          const vLine = this.getByPath(match, col.taxKey);
          const vOrder = this.getByPath(this.detailOrder || {}, col.taxKey);
          const taxData = vLine ?? vOrder;
          if (taxData && typeof taxData === 'object') {
            taxObj = taxData;
          } else if (taxData != null) {
            // Just a percentage
            taxObj = {
              tax_percentage: Number(taxData) >= 1.5 ? Number(taxData) : Number(taxData) * 100,
              tax_type: 'exclusive',
              rounding_mode: col.round || 'round',
              rounding_unit: col.roundingUnit ?? 1,
            };
          }
        }

        // Fallback to default tax or simple calculation
        if (!taxObj) {
          taxObj = {
            tax_percentage: 10,
            tax_type: 'exclusive',
            rounding_mode: col.round || 'round',
            rounding_unit: col.roundingUnit ?? 1,
          };
        }

        // Use alpine-tax for calculation
        const breakdown = $tax.calc(net, taxObj);
        const gross = breakdown.total;

        const fmt = col.format || 'currency';
        return this.formatValue(fmt, gross);
      }

      if (['list-currency', 'list-day', 'list-filtered', 'badge'].includes(type)) {
        return this.toArr(base);
      }

      // DEFAULT
      let raw = base;
      if (col.enum && col.field) raw = this.enumLabel(col.enum, raw);

      if (raw && typeof raw === 'object') {
        if (col.textKey) {
          const v = pick(raw, col.textKey);
          return v == null || v === '' ? (col.empty ?? '') : String(v);
        }
        try {
          return JSON.stringify(raw);
        } catch {
          return col.empty ?? '';
        }
      }

      return raw == null || raw === '' ? (col.empty ?? '') : String(raw);
    },

    get detailKeys() {
      const obj = this.detailExpense ?? {};
      return Object.keys(obj).filter((k) => k !== 'products'); // skip products
    },
    isPlainObject(v) {
      return v !== null && typeof v === 'object' && !Array.isArray(v);
    },

    /**
     * tenant_define の中から「全キー」を返す（null でも空文字でも出す）
     * ただし "item_" 以外も全部出したいなら startsWith を外してOK
     */
    tenantDefineListAll() {
      const td = this.detailExpense?.tenant_define || {};

      // show keys even when empty, and even when visibility is missing
      return Object.keys(td)
        .sort((a, b) => a.localeCompare(b, 'en', { numeric: true }))
        .map((key) => ({
          key,
          value: td[key],
          label: this.langs?.[key] || key,
          visibleFlag: this.visibility?.[key], // maybe undefined
        }));
    },

    // dummy product reloader used after import
    async loadExpenses(page = 1) {
      this.loading = true;
      this.availableExpenses = [];

      try {
        const params = {
          accounting_target_month: this.filters.accounting_target_month || null,
          category_id: this.filters.category ? [this.filters.category] : null,
          store_id: this.filters.store || null,
          store_group_id: this.filters.store_group || null,
          area_id: this.filters.area || null,
          page,
          keyword: this.searchKeyword,
        };
        const res = await window.axios.get(`/api/backend/${tenant.tenant_name}/orders_third`, {
          params,
        });
        const { items, current_page, last_page, per_page } = this.normalizeListResponse(res);
        this.availableExpenses = items;
        this.current_page = current_page || page;
        this.last_page_paginate = last_page || 1;
        this.last_page = last_page || 1;
        this.per_page = per_page || (this.availableExpenses?.length ?? 0);
        this.pageSize = per_page || (this.availableExpenses?.length ?? 0);
        this.totalCount = Number(this.normalizeListResponse(res).total) || (this.availableExpenses?.length ?? 0);
      } catch (e) {
        console.error('loadExpenses failed:', e);
        this.current_page = 1;
        this.last_page = 1;
        this.per_page = 0;
      } finally {
        this.loading = false;
      }
    },
    async loadExpensesFiles() {
      this.loading = true;
      this.availableFileNames = [];
      try {
        const res = await window.axios.get(`/api/backend/${tenant.tenant_name}/expense-imported-files`);
        const files = res?.data?.data?.file_names || [];
        this.availableFileNames = Array.isArray(files) ? files : [];
        this.autoSelectFirstValidFile();
      } catch (e) {
        console.error('loadExpensesFiles failed:', e);
        this.availableFileNames = [];
      } finally {
        this.loading = false;
      }
    },
    normalizeListResponse(res) {
      const body = res?.data;
      // items
      let items = [];
      if (Array.isArray(body)) items = body;
      else if (Array.isArray(body?.data)) items = body.data;
      else if (Array.isArray(body?.data?.data)) items = body.data.data;
      else items = [];

      // meta-ish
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
    allowedTenantProductDefineItems: new Set(),
    allowedExpenseTenantDefineItems: new Set(), // tenantDefine.item_xx 用
    monthPicker: null,

    initMonthPicker() {
      if (this.monthpickerReady) return;

      const el = this.$refs.accountingMonth;
      if (!el) return;

      this.monthpickerReady = true;

      // ✅ destroy if somehow exists
      try {
        this.monthPicker?.destroy?.();
      } catch (_) {}
      this.monthPicker = null;

      const modalHost =
        typeof el.closest === 'function' ? el.closest('[role="dialog"]') || el.closest('[aria-modal="true"]') : null;
      this.monthPicker = flatpickr(el, {
        disableMobile: true,
        allowInput: false,
        locale: Japanese,
        defaultDate: defaultAccountingMonth || null,
        ...(modalHost ? { appendTo: modalHost } : {}),
        plugins: [
          new monthSelectPlugin({
            shorthand: true,
            dateFormat: 'Y-m',
            altFormat: window.langs('lang.label_4381f704'),
            theme: 'light',
          }),
        ],
        onChange: (_selectedDates, dateStr) => {
          this.filters.accounting_target_month = dateStr;
        },
      });
    },
    destroy() {
      this.stopAutoRefreshPolling();
      try {
        this.monthPicker?.destroy?.();
      } catch (_) {}
      this.monthPicker = null;
      this.monthpickerReady = false;
    },

    // ========================================================
    //                     INIT
    // ========================================================
    async init() {
      this.ensureCategoryTreeLoaded(); // Load FIRST as requested
      if (this._didInit) return; // ✅ prevent double init
      this._didInit = true;
      // activeSummaryTab が存在しないキーだった場合にフォールバック
      if (!this.summaryTabs.some((t) => t.key === this.activeSummaryTab)) {
        this.activeSummaryTab =
          this.summaryTabs.find((t) => t.key === 'main_category')?.key || this.summaryTabs[0]?.key || 'main_category';
      }
      if (!this.allowedTenantProductDefineItems) this.allowedTenantProductDefineItems = new Set();
      if (!this.allowedExpenseTenantDefineItems) this.allowedExpenseTenantDefineItems = new Set();
      const cols = window.table_cols || [];

      // helper: item_1..item_100 抽出
      const pickItemKey = (s) => {
        const m = String(s || '').match(/(item_(?:[1-9]\d?|100))$/);
        return m ? m[1] : null;
      };
      cols.forEach((c) => {
        const field = String(c?.field || '');
        const textKey = String(c?.textKey || '');

        // -------------------------------
        // A) tenantDefine.item_XX（field 側に入る）
        // 例: field="tenantDefine.item_1"
        // -------------------------------
        if (/^tenantDefine\.item_(?:[1-9]\d?|100)$/.test(field)) {
          const item = pickItemKey(field);
          if (item) this.allowedExpenseTenantDefineItems.add(item);
        }

        // -------------------------------
        // B) tenant_product_define（field は固定 + textKey が item_XX）
        // 例: field="tenant_product_define", textKey="item_91"
        // -------------------------------
        if (field === 'tenant_product_define' && /^item_(?:[1-9]\d?|100)$/.test(textKey)) {
          this.allowedTenantProductDefineItems.add(textKey);
        }
      });

      this.startLoading(window.langs('lang.label_8049085d'));
      this.setProgress(10);

      try {
        this.$nextTick(() => this.initMonthPicker());

        // keep label in sync if filters.category changes elsewhere
        this.$watch('filters.category', () => this.syncSelectedCategoryLabel());
        // SUMMARY
        await this.fetchSummary();
        this.buildSummaryRows();
        await this.$nextTick();
        this.setProgress(40);

        // TREND

        // always attempt (render fn will no-op if ref missing)
        // default tab is "main"
        this.trendMode = 'main';
        await this.$nextTick();
        await this.fetchTrend('main');
        //this.renderMainTrendChart();
        this.ensureSummaryRendered();
        this.$watch('isCsvImportOpen', (open) => {
          if (open) {
            this.resetCsvImportFields();
          }
        });
        this.setProgress(60);
        await this.loadExpenses(1);
        await this.loadExpensesFiles();
        this.$watch('trendMode', async () => {
          await this.$nextTick();
          setTimeout(() => this.trendChart?.resize?.(), 0);
        });
        this.applyFiltersDebounced = this.debounce(() => this.applyFilters(), 250);
        this.setProgress(100);
        this.renderSummaryChart();
        this.startAutoRefreshPolling();
      } catch (e) {
        console.error('dashboard init failed', e);
      } finally {
        setTimeout(() => this.finishLoading(), 250);
      }
    },

    // ========================================================
    //                   CSV IMPORT
    // ========================================================
    retryCsvImportInline() {
      this.resetCsvImportFields();
      this.isCsvImportOpen = true;
      this._nextTick(() => this.$refs.csvInput?.focus());
    },

    handleCsvFileChange(event) {
      const file = event.target.files[0];
      // Clear any previous error UI
      this.csvImportMessage = '';
      this.csvImportSuccess = false;
      this.csvImportErrors = {};
      this.csvImportSummary = null;

      this.csvImportFile = null;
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

    async submitCsvImport() {
      if (!this.csvImportFile) {
        this.csvImportMessage = window.Lang?.select_file ?? window.langs('lang.select_file');
        this.csvImportSuccess = 'validation_error';
        return;
      }

      this.csvImportLoading = true;
      this.csvImportMessage = '';
      this.csvImportErrors = {};
      this.csvImportSummary = null; // ← ここ大事：前回結果クリア

      this.uploadProgress = 0;
      this.importProgress = 0;
      this.totalRows = 0;
      this.processedRows = 0;
      this.importStep = 1;
      this.uploadKey = null;
      this.csvImportSuccess = null;

      try {
        const formData = new FormData();
        formData.append('import', this.csvImportFile, this.csvImportFile.name);

        const response = await window.axios.post(
          `/api/backend/${tenant.tenant_name}/third_order/import?step=1`,
          formData,
          {
            onUploadProgress: (e) => {
              if (!e.total) return;
              this.uploadProgress = Math.round((e.loaded * 100) / e.total);
            },
          },
        );

        const data = response.data.data;
        this.uploadKey = data.upload_key;
        this.totalRows = data.total_rows;
        this.processedRows = data.processed_rows;

        await this.processImportChunks();
      } catch (error) {
        this.handleImportError(error);
      } finally {
        this.csvImportLoading = false;
      }
    },

    handleImportError(error) {
      const status = error.response?.status;
      const res = error?.response;
      const fallback404 = window.langs('lang.label_e46ece27');
      const fallbackGeneral = this.t('import_failed', window.langs('lang.label_502addf3'));

      if (status === 404 || status === 500) {
        const msg = res?.data?.message || fallback404;
        this.csvImportErrors.general = msg;
        this.csvImportMessage = msg;
        this.csvImportSuccess = false;
        return;
      }

      if (status === 422) {
        const payload = error?.response?.data;
        const core = payload ?? {};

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
        this.csvImportMessage = window.Lang?.import_failed ?? fallbackGeneral;
        this.csvImportSuccess = false;
      }
    },

    async processImportChunks() {
      if (!this.uploadKey) {
        this.csvImportMessage = window.langs('lang.label_ce80306c');
        this.csvImportSuccess = false;
        return;
      }

      this.csvImportLoading = true;
      this.importStep = 2;

      while (true) {
        try {
          const response = await window.axios.post(`/api/backend/${tenant.tenant_name}/third_order/import`, {
            upload_key: this.uploadKey,
            step: this.importStep,
          });

          const data = response?.data?.data || response?.data || {};
          this.totalRows = data.total_rows ?? this.totalRows ?? 0;
          this.processedRows = data.processed_rows ?? this.processedRows ?? 0;
          this.importProgress = this.totalRows > 0 ? (this.processedRows / this.totalRows) * 100 : 0;

          this.csvImportMessage = `インポート進捗: ${this.processedRows} / ${this.totalRows} 行`;

          if (data.done) {
            // ★ サマリーが返ってきていれば保存する（SUCCESS テーブル用）
            if (data.summary) {
              this.csvImportSummary = data.summary;
            }

            this.csvImportSuccess = true;
            this.csvImportMessage = window.langs('lang.import_completed');

            this.csvImportLoading = false;
            this.uploadKey = null;
            this.importStep = 1;

            // ★ ここで全データを再読込
            //await this.refreshAfterImport();

            // OK ボタンを押すまでモーダルは開いたまま
            break;
          }

          this.importStep = data.next_step ?? this.importStep + 1;
          await sleep(200);
        } catch (error) {
          this.handleImportError(error);
          console.error('Chunked import failed:', error);
          this.csvImportSuccess = false;
          this.csvImportMessage = window.Lang?.import_error ?? window.langs('lang.label_2d784b05');
          this.csvImportLoading = false;
          break;
        }
      }
    },

    async confirmOverwriteImport() {
      if (!this.existingProductUploadKey) return;

      this.csvImportLoading = true;
      try {
        const response = await window.axios.post(`/api/backend/${tenant.tenant_name}/product/import`, {
          upload_key: this.existingProductUploadKey,
        });

        this.existingProductDialogOpen = false;

        this.openCsvImportModal();

        this.csvImportMessage = window.Lang?.import_success ?? window.langs('lang.label_972c090d');
        this.csvImportSuccess = true;
        this.csvImportSummary = response.data.data?.summary || null;
        this.csvImportFile = null;
        this.existingProductUploadKey = null;
        this.existingProductCodes = [];

        await this.loadProducts();
      } catch (error) {
        this.csvImportMessage = window.Lang?.import_error ?? window.langs('lang.label_2d784b05');
        this.csvImportSuccess = false;
        this.openCsvImportModal();
      } finally {
        this.csvImportLoading = false;
      }
    },

    async resetCsvModal() {
      await this.refreshAfterImport();
      this.resetCsvImportState();
    },

    resetCsvImportFields() {
      this.csvImportLoading = false;
      this.csvImportSuccess = false;
      this.csvImportMessage = '';
      this.csvImportErrors = {};
      this.csvImportSummary = null;

      this.uploadProgress = 0;
      this.importProgress = 0;
      this.totalRows = 0;
      this.processedRows = 0;

      this.uploadKey = null;
      this.importStep = 1;

      this.csvImportFile = null;

      this.csvInputKey++;
      this._nextTick(() => {
        if (this.$refs.csvInput) this.$refs.csvInput.value = '';
      });

      this.existingProductUploadKey = null;
      this.existingProductCodes = [];
    },

    resetCsvImportState() {
      this.resetCsvImportFields();
      this.isCsvImportOpen = false;
    },

    openCsvImportModal() {
      this.resetCsvImportFields();
      this.isCsvImportOpen = true;
    },

    get totalProgress() {
      const uploadWeight = 0.3;
      const importWeight = 0.7;
      const uploadPct = this.uploadProgress || 0;
      const importPct = this.importProgress || 0;
      return Math.min(100, uploadPct * uploadWeight + importPct * importWeight);
    },

    // ========================================================
    //                   CSV EXPORT
    // ========================================================
    async submitCsvExport() {
      this.csvExportLoading = true;
      this.csvExportSuccess = false;
      this.csvExportMessage = '';
      this.exportPercent = 0;
      this.exportStatus = 'initializing';
      this.exportFilename = '';
      this.exportUploadKey = null;
      this.exportCancelable = true;
      this.exportPhaseIndex = 0;
      this.exportProcessedRows = 0;
      this.exportTotalRows = 0;
      this.exportFileSize = 0;
      this.showExportCancelConfirm = false;
      this._exportCancelSource = window.axios?.CancelToken?.source?.() || new AbortController();
      this.startExportTimeTracking();

      let lastPhase = null;
      let lastPhasePercent = 0;
      const clamp = (v, lo, hi) => Math.max(lo, Math.min(hi, v | 0));

      const applyProgress = (data, fallbackTotal = 0) => {
        // Backend phases (in order): sanitize → store → extras → save
        let phase = data.phase || (data.done ? 'save' : 'running');

        const pStep = Number.isFinite(+data.phase_step) ? +data.phase_step : null;
        const pTotal = Number.isFinite(+data.phase_total) ? +data.phase_total : null;
        let pcent = Number.isFinite(+data.phase_percent) ? +data.phase_percent : null;

        // Track processed/total rows
        if (Number.isFinite(+data.processed_rows)) this.exportProcessedRows = +data.processed_rows;
        if (Number.isFinite(+data.total_rows)) this.exportTotalRows = +data.total_rows;

        // Build detailed progress message
        if (data.message) {
          this.csvExportMessage = data.message;
        } else if (phase === 'sanitize') {
          const sanitizeMsg = window.langs ? window.langs('export.finalizing') : 'Optimizing...';
          this.csvExportMessage = `${sanitizeMsg} ${pcent != null ? clamp(pcent, 0, 100) : 0}%`;
        } else if (phase === 'store') {
          if (pStep != null && pTotal != null && pTotal > 0) {
            this.csvExportMessage = `店舗 ${pStep.toLocaleString()} / ${pTotal.toLocaleString()} 行を書き出し中…`;
          } else if (this.exportProcessedRows > 0 && this.exportTotalRows > 0) {
            const pct = clamp(Math.round((this.exportProcessedRows / this.exportTotalRows) * 100), 0, 100);
            this.csvExportMessage = `${this.exportProcessedRows.toLocaleString()} / ${this.exportTotalRows.toLocaleString()} 行を書き出し中… (${pct}%)`;
          } else {
            this.csvExportMessage = window.langs('lang.label_dc768aea');
          }
        } else if (phase === 'extras') {
          this.csvExportMessage =
            pcent != null ? `補助シート作成中… ${clamp(pcent, 0, 100)}%` : window.langs('lang.label_3f7274d0');
        } else if (phase === 'save') {
          const saveMsg = window.langs ? window.langs('export.finalizing') : 'Saving...';
          this.csvExportMessage = `${saveMsg}…`;
        } else if (fallbackTotal > 0 && Number.isFinite(+data.processed_rows)) {
          const pct = clamp(Math.round((+data.processed_rows / fallbackTotal) * 100), 0, 100);
          this.csvExportMessage = `エクスポート中… ${pct}%`;
          pcent = pct;
        } else {
          this.csvExportMessage = window.langs('lang.label_2183ab21');
        }

        // Keep main bar < 100 until we actually download
        // Map phases to progress ranges for better visual feedback
        const phaseProgressMap = {
          initializing: 10,
          running: 15,
          sanitize: 25,
          store: 50,
          extras: 75,
          save: 90,
        };

        let uiPercent;
        if (pcent != null) {
          // If we have phase_percent, use it with phase-based offset
          const baseProgress = phaseProgressMap[phase] || 50;
          const phaseRange = phase === 'store' ? 20 : 10; // store phase gets wider range
          uiPercent = baseProgress + Math.floor((clamp(pcent, 0, 100) / 100) * phaseRange);
        } else if (phase === 'store' && pStep != null && pTotal != null && pTotal > 0) {
          // Store phase: progress based on steps
          uiPercent = 50 + Math.floor((pStep / pTotal) * 20);
        } else if (fallbackTotal > 0 && Number.isFinite(+data.processed_rows)) {
          // Fallback: use processed rows percentage (45-65 range for store phase)
          const rowPercent = Math.round((+data.processed_rows / fallbackTotal) * 100);
          uiPercent = 45 + Math.floor((rowPercent / 100) * 20);
        } else {
          // Use current progress or phase-based default
          uiPercent = phaseProgressMap[phase] || this.exportPercent;
        }

        uiPercent = clamp(uiPercent, 0, 99);
        this.exportPercent = Math.max(this.exportPercent, uiPercent);

        if (phase !== lastPhase || (pcent != null && pcent > lastPhasePercent)) {
          this.exportStatus = phase;
          this.updateExportPhaseIndex();
          lastPhase = phase;
          if (pcent != null) lastPhasePercent = pcent;
        }
      };

      try {
        const tn = window.tenant?.tenant_name || (typeof tenant !== 'undefined' ? tenant.tenant_name : '');
        // ★★ EXPENSE 用エンドポイントに変更 ★★
        const baseUrl = `/api/backend/${tn}/third_order/export`;

        // STEP 1
        const step1 = await window.axios.get(baseUrl, {
          params: {
            ...this.csvExportParams, // from, to, category_id, store_id
            step: 1,
          },
          timeout: 180000,
          cancelToken: this._exportCancelSource.token,
        });

        if (this._isBlobResponse(step1)) {
          this.exportStatus = 'downloading';
          this.exportPercent = 100;
          await this._downloadFromResponse(step1);
          this.csvExportSuccess = true;
          this.csvExportMessage = window.langs('lang.label_8d4877ac');
          this.exportStatus = 'done';
          return;
        }

        const first = step1?.data?.data || step1?.data || {};

        if (first.done) {
          this.csvExportSuccess = true;
          this.csvExportMessage = first.message || window.langs('lang.label_8d4877ac');
          this.exportStatus = 'done';
          return;
        }

        const uploadKey = first.upload_key;
        if (!uploadKey) throw new Error(window.langs('lang.label_64b8b264'));
        this.exportUploadKey = uploadKey;

        let total = first.total_rows ?? 0;
        applyProgress(first, total);

        this.exportStatus = 'running';
        let step = first.next_step || 2;
        let wantDownload = false;

        for (let guard = 0; guard < 600; guard++) {
          const params = { upload_key: uploadKey, step };

          const res = await window.axios.get(baseUrl, {
            params,
            timeout: 180000,
            cancelToken: this._exportCancelSource.token,
          });

          const data = (res && res.data && (res.data.data || res.data)) || {};
          total = data.total_rows ?? total ?? 0;
          applyProgress(data, total);

          // When export is done, make final request with download=1 to get the file
          if (data.done === true) {
            this.exportStatus = 'downloading';
            this.exportPercent = 100;

            // Make final download request
            const downloadParams = { upload_key: uploadKey, step, download: 1 };
            const downloadRes = await window.axios.get(baseUrl, {
              params: downloadParams,
              responseType: 'blob',
              timeout: 180000,
              cancelToken: this._exportCancelSource.token,
            });

            if (this._isBlobResponse(downloadRes)) {
              await this._downloadFromResponse(downloadRes);
            }

            this.csvExportSuccess = true;
            this.csvExportMessage = window.langs('lang.label_8d4877ac');
            this.exportStatus = 'done';
            this.exportPercent = 100;
            break;
          }

          step = data.next_step ?? step + 1;
          await sleep(250);
        }

        // ✅ Auto-close modal after 2 seconds on success
        if (this.csvExportSuccess === true) {
          this.updateExportPhaseIndex();
          setTimeout(() => {
            this.resetCsvExportModal();
          }, 2000);
        }
      } catch (err) {
        const status = err?.response?.status;
        if (
          (window.axios?.isCancel && window.axios.isCancel(err)) ||
          err?.name === 'CanceledError' ||
          err?.name === 'AbortError'
        ) {
          this.csvExportMessage = 'エクスポートがキャンセルされました';
          this.exportStatus = 'cancelled';
        } else if (err?.code === 'ECONNABORTED' || err?.message?.includes('timeout')) {
          this.csvExportSuccess = false;
          this.exportStatus = 'error';
          this.csvExportMessage = window.langs ? window.langs('export.export_error_timeout') : 'Export timeout';
          await window.Swal?.fire?.({
            icon: 'error',
            title: window.langs ? window.langs('export.export_completed') : 'Export Error',
            html: window.langs ? window.langs('export.export_error_timeout') : 'The export process timed out.',
            confirmButtonText: window.langs ? window.langs('lang.ok') : 'OK',
            confirmButtonColor: '#10b981',
          });
        } else {
          // ✅ 404 = no data to export (UX friendly)
          if (status === 404) {
            const msg = window.langs ? window.langs('export.export_error_no_data') : 'No data found to export.';

            this.csvExportSuccess = false;
            this.exportStatus = 'error';
            this.csvExportMessage = msg;

            this._swalOpen = true;
            this._ignoreAwayUntil = Date.now() + 800;

            await window.Swal?.fire?.({
              icon: 'info',
              title: window.langs ? window.langs('export.export_completed') : 'No Data',
              html: msg,
              confirmButtonText: window.langs ? window.langs('lang.ok') : 'OK',
              confirmButtonColor: '#10b981',
              allowOutsideClick: false,
              allowEscapeKey: false,
            });

            this._ignoreAwayUntil = Date.now() + 800;
            this._swalOpen = false;

            return; // modal stays open
          }

          // Generic error with retry option
          console.error('Export error:', err);
          this.csvExportSuccess = false;
          this.exportStatus = 'error';
          this.csvExportMessage = window.langs ? window.langs('export.export_error_generic') : 'Export failed.';

          await window.Swal?.fire?.({
            icon: 'error',
            title: window.langs ? window.langs('export.export_completed') : 'Export Error',
            html: window.langs ? window.langs('export.export_error_generic') : 'An error occurred during export.',
            confirmButtonText: window.langs ? window.langs('lang.ok') : 'OK',
            confirmButtonColor: '#10b981',
            showCancelButton: true,
            cancelButtonText: window.langs ? window.langs('export.retry') : 'Retry',
            cancelButtonColor: '#6b7280',
          }).then((result) => {
            if (result.dismiss === window.Swal.DismissReason.cancelButton) {
              // User clicked retry
              this.submitCsvExport();
            }
          });
        }
        this.csvExportSuccess = false;
      } finally {
        this.csvExportLoading = false;
        this.exportCancelable = false;
        this._exportCancelSource = null;
        this.stopExportTimeTracking();
      }
    },

    cancelExport() {
      if (this._exportCancelSource) {
        if (this._exportCancelSource.cancel) {
          this._exportCancelSource.cancel('user_cancel');
        } else if (this._exportCancelSource.abort) {
          this._exportCancelSource.abort();
        }
      }
    },

    async _downloadFromResponse(res) {
      const ctype = String(res.headers?.['content-type'] || '').toLowerCase();
      if (ctype.includes('json')) {
        try {
          const text = await (res.data?.text?.() ?? Promise.resolve(''));
          const payload = text ? JSON.parse(text) : {};
          const msg = payload?.message || window.langs('lang.label_17768e07');
          this.csvExportMessage = msg;
          throw new Error('Server responded with JSON instead of a file: ' + msg);
        } catch {
          this.csvExportMessage = window.langs('lang.label_17768e07');
          throw new Error('JSON blob received; aborting download.');
        }
      }

      let filename = 'export.xlsx';
      const dispo = res.headers?.['content-disposition'];
      if (dispo) {
        const m = dispo.match(/filename\*?=(?:UTF-8'')?"?([^";]+)"?/i);
        if (m && m[1]) filename = decodeURIComponent(m[1]);
      }
      const type = res.headers?.['content-type'] || 'application/octet-stream';
      const blob = res.data instanceof Blob ? res.data : new Blob([res.data], { type });

      const url = URL.createObjectURL(blob);
      const a = document.createElement('a');
      a.href = url;
      a.download = filename;
      document.body.appendChild(a);
      a.click();
      a.remove();
      URL.revokeObjectURL(url);
    },

    _isBlobResponse(res) {
      const ctype = String(res?.headers?.['content-type'] || '').toLowerCase();
      const dispo = String(res?.headers?.['content-disposition'] || '').toLowerCase();

      if (dispo.includes('attachment')) return true;

      if (
        ctype.includes('application/json') ||
        ctype.includes('text/json') ||
        ctype.includes('application/problem+json')
      ) {
        return false;
      }

      if (
        ctype.includes('spreadsheet') ||
        ctype.includes('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet') ||
        ctype.includes('octet-stream')
      ) {
        return true;
      }

      return res?.data instanceof Blob && ctype && !ctype.includes('json');
    },

    // ========================================================
    //                   GLOBAL LOADING HELPERS
    // ========================================================
    startLoading(msg = window.langs('lang.label_58e89ead')) {
      this.loadingMessage = msg;
      this.activeModal = 'global_loading';
      this.showProgress = true;
      this.loadingProgress = 0;
    },

    setProgress(p) {
      this.loadingProgress = Math.min(Math.max(Number(p) || 0, 0), 100);
    },

    // ========================================================
    //                   EXPORT HELPERS
    // ========================================================
    formatTimeRemaining(seconds) {
      if (seconds <= 0) return '---';
      const hrs = Math.floor(seconds / 3600);
      const mins = Math.floor((seconds % 3600) / 60);
      const secs = seconds % 60;
      if (hrs > 0) return `${hrs}時間 ${mins}分`;
      if (mins > 0) return `${mins}分 ${secs}秒`;
      return `${secs}秒`;
    },

    calculateTimeRemaining(progress) {
      if (progress <= 0 || progress >= 100) return 0;
      const elapsed = (Date.now() - this._exportStartTime) / 1000;
      if (elapsed <= 0) return 0;
      const rate = progress / elapsed;
      const remaining = (100 - progress) / rate;
      return Math.max(0, Math.ceil(remaining));
    },

    updateExportPhaseIndex() {
      const phaseIndex = this._exportPhaseMap[this.exportStatus] ?? -1;
      if (phaseIndex >= 0) {
        this.exportPhaseIndex = Math.max(this.exportPhaseIndex, phaseIndex);
      }
    },

    startExportTimeTracking() {
      this._exportStartTime = Date.now();
      if (this._exportUpdateTimer) clearInterval(this._exportUpdateTimer);
      this._exportUpdateTimer = setInterval(() => {
        this.exportTimeRemaining = this.calculateTimeRemaining(this.exportPercent);
      }, 500);
    },

    stopExportTimeTracking() {
      if (this._exportUpdateTimer) {
        clearInterval(this._exportUpdateTimer);
        this._exportUpdateTimer = null;
      }
      this.exportTimeRemaining = 0;
    },

    finishLoading() {
      this.loadingProgress = 100;
      this.activeModal = null;
      setTimeout(() => {
        this.loadingMessage = '';
        this.loadingProgress = 0;
        this.showProgress = false;
      }, 200);
    },

    // ========================================================
    //                   API CALL: MONTHLY TREND
    // ========================================================
    // ---- ONE fetch for both modes ----
    async fetchTrend(mode) {
      const http = window.axios || axios;
      const tn = window.tenant?.tenant_name || (typeof tenant !== 'undefined' ? tenant.tenant_name : '');

      const m = mode === 'category' ? 'category' : mode === 'parent_category' ? 'parent_category' : 'main';
      let url;
      if (m === 'main') {
        url = `/api/backend/${tn}/expense/main_monthly_trends`;
      } else if (m === 'parent_category') {
        url = `/api/backend/${tn}/expense/monthly_trends?mode=parent_category`;
      } else {
        url = `/api/backend/${tn}/expense/monthly_trends?mode=category`;
      }

      this.startTrendLoading(m === 'main' ? window.langs('lang.label_c736431b') : window.langs('lang.label_b1e26c0b'));
      this.setTrendProgress(15);

      try {
        const params = {
          accounting_target_month: this.filters.accounting_target_month || null,
          category_ids: this.filters.category ? [this.filters.category] : null,
          store_ids: this.filters.store || null,
          store_group_id: this.filters.store_group || null,
          area_id: this.filters.area || null,
        };
        const res = await http.get(url, { params });
        this.setTrendProgress(45);

        if (res?.data?.status !== 200) throw new Error(res?.data?.message || 'Trend API error');

        const normalized = this.normalizeTrendFromApi(res.data?.data || {});
        this.trendCache[m] = normalized;

        this.setTrendProgress(75);

        await this.$nextTick();
        await this.renderOrUpdateTrend(); // ✅ always update the ONE chart

        this.setTrendProgress(95);
      } catch (e) {
        console.error('[trend] fetch failed:', e);

        // clear this mode cache
        this.trendCache[m] = { labels: [], series: [] };

        await this.$nextTick();
        await this.renderOrUpdateTrend();
      } finally {
        this.finishTrendLoading();
      }
    },
    // ---- ensure chart container has width (avoid x-show width=0 issues) ----
    async _waitForTrendVisible(el, tries = 25) {
      for (let i = 0; i < tries; i++) {
        const w = el?.offsetWidth || 0;
        if (w > 10) return true;
        await new Promise((r) => setTimeout(r, 40));
      }
      return false;
    },
    _buildTrendOptions(labels, series, colors) {
      return {
        chart: {
          type: 'line',
          height: 300,
          toolbar: { show: false },
          animations: { enabled: true },
        },
        series,
        colors,
        stroke: { width: 3, curve: 'smooth' },
        xaxis: { categories: labels },
        yaxis: {
          labels: { formatter: (v) => `¥${Number(v).toLocaleString()}` },
        },
        tooltip: {
          y: { formatter: (v) => `¥${Number(v).toLocaleString()}` },
        },
        legend: { position: 'bottom' },
        noData: { text: window.langs('lang.label_fb650381') },
      };
    },
    async renderOrUpdateTrend() {
      const el = this.$refs.trendChart;
      if (!el) return;

      // current mode data
      const m =
        this.trendMode === 'category' ? 'category' : this.trendMode === 'parent_category' ? 'parent_category' : 'main';
      const labels = this.trendCache[m]?.labels || [];
      const series = this.trendCache[m]?.series || [];

      const hasData =
        labels.length > 0 &&
        Array.isArray(series) &&
        series.length > 0 &&
        series.some((s) => Array.isArray(s.data) && s.data.some((v) => Number(v) !== 0));

      this.hasTrendData = !!hasData;

      // If hidden / width 0, wait and retry (prevents blank)
      const ok = await this._waitForTrendVisible(el);
      if (!ok) return;

      // colors (stable-ish per render)
      usedColors.clear();
      const colors = (series || []).map(() => randomPastelColor());

      const opts = this._buildTrendOptions(labels, series, colors);

      if (!this.trendChart) {
        // create once
        this.trendChart = new ApexCharts(el, opts);
        await this.trendChart.render();

        // attach ResizeObserver once
        if (!this._trendRO && window.ResizeObserver) {
          this._trendRO = new ResizeObserver(() => {
            try {
              this.trendChart?.resize?.();
            } catch (_) {}
          });
          this._trendRO.observe(el);
        }

        // extra safety resize after paint
        setTimeout(() => this.trendChart?.resize?.(), 0);
        return;
      }

      // update existing chart (fast + avoids destroy/recreate flicker)
      try {
        await this.trendChart.updateOptions(
          {
            xaxis: opts.xaxis,
            yaxis: opts.yaxis,
            colors: opts.colors,
          },
          false,
          true,
        );
        await this.trendChart.updateSeries(opts.series, true);
        setTimeout(() => this.trendChart?.resize?.(), 0);
      } catch (e) {
        console.warn('[trend] update failed, recreating chart', e);
        try {
          this.trendChart.destroy();
        } catch (_) {}
        this.trendChart = null;
        return this.renderOrUpdateTrend();
      }
    },

    normalizeTrendFromApi(payload) {
      // expected: { months: [...], series: [{name, data:[...]}] }
      if (payload && Array.isArray(payload.months) && Array.isArray(payload.series)) {
        return { labels: payload.months, series: payload.series };
      }

      // fallback: array rows
      if (Array.isArray(payload)) {
        const byMonth = new Map();
        const names = new Set();

        payload.forEach((r) => {
          const ym = String(r.year_month || '').trim();
          const name = String(
            r.category_name || r.main_category_name || r.name || window.langs('lang.label_15bfc5e0'),
          ).trim();
          const cost = Number(r.total_cost || r.amount || 0) || 0;
          if (!ym) return;

          if (!byMonth.has(ym)) byMonth.set(ym, new Map());
          byMonth.get(ym).set(name, (byMonth.get(ym).get(name) || 0) + cost);
          names.add(name);
        });

        const labels = Array.from(byMonth.keys()).sort();
        const list = Array.from(names).sort((a, b) => a.localeCompare(b, 'ja'));

        const series = list.map((n) => ({
          name: n,
          data: labels.map((ym) => byMonth.get(ym)?.get(n) || 0),
        }));

        return { labels, series };
      }

      return { labels: [], series: [] };
    },
    // ---- toggle mode (only one chart) ----
    async changeTrendMode(mode) {
      const m = mode === 'category' ? 'category' : mode === 'parent_category' ? 'parent_category' : 'main';
      if (this.trendMode === m) return;

      this.trendMode = m;
      await this.$nextTick();

      // if already cached, just update
      const cached = this.trendCache[m];
      if (cached?.labels?.length) {
        await this.renderOrUpdateTrend();
        return;
      }

      // else fetch then render
      await this.fetchTrend(m);
    },

    // ---- cleanup (optional but good) ----
    destroyTrendChart() {
      try {
        this._trendRO?.disconnect?.();
      } catch (_) {}
      this._trendRO = null;

      try {
        this.trendChart?.destroy?.();
      } catch (_) {}
      this.trendChart = null;
    },
    // ========================================================
    //                   SUMMARY ACTIONS
    // ========================================================
    applyFilters() {
      // Save current filters for export modal to use
      this.currentFilters = { ...this.filters };

      this.startLoading(window.langs('lang.label_23460043'));
      this.loadingSummary = true;
      this.setProgress(20);

      setTimeout(async () => {
        try {
          await this.fetchSummary();
          await this.loadExpenses(1);
          await this.fetchTrend('main');
          await this.fetchTrend('parent_category');
          await this.fetchTrend('category');
          this.buildSummaryRows();
          this.renderSummaryChart();
          this.setProgress(50);
        } catch (e) {
          console.error('applyFilters failed:', e);
        } finally {
          this.loadingSummary = false;
          this.finishLoading();
        }
      }, 300);
    },

    async changeSummaryTab(tabKey) {
      if (!this.summaryTabs.some((t) => t.key === tabKey)) return; // 権限外のキーは無視

      if (tabKey === 'category') {
        const filterToken = String(this.filters.category || '').trim();
        if (filterToken) {
          const token = await this.resolveCategoryTokenForChildView();
          this.summaryCategoryToken = token || '';
        } else {
          // No explicit category filter: keep token empty so fetchSummary()
          // can aggregate all P_* children.
          this.summaryCategoryToken = '';
        }
      } else {
        this.summaryCategoryToken = '';
      }

      this.activeSummaryTab = tabKey;

      this.startLoading(window.langs('lang.label_cb5850ec'));
      this.loadingSummary = true;
      this.setProgress(20);

      try {
        await this.fetchSummary();
        this.buildSummaryRows();
        this.renderSummaryChart();
        this.setProgress(100);
      } catch (e) {
        console.error('changeSummaryTab failed:', e);
      } finally {
        this.loadingSummary = false;
        this.finishLoading();
      }
    },

    async resolveCategoryTokenForChildView() {
      const currentToken = String(this.filters.category || '').trim();
      if (currentToken.startsWith('P_')) {
        return currentToken;
      }

      const http = window.axios || axios;
      const tn = window.tenant?.tenant_name || (typeof tenant !== 'undefined' ? tenant.tenant_name : '');

      const fetchCategorySummary = async ({ mode, categoryToken = null }) => {
        const params = {
          accounting_target_month: this.filters.accounting_target_month || null,
          category_ids: categoryToken ? [categoryToken] : null,
          store_ids: this.filters.store || null,
          store_group_id: this.filters.store_group || null,
          area_id: this.filters.area || null,
          type: 'category',
          mode,
        };

        const res = await http.get(`/api/backend/${tn}/expense/summary`, { params });
        if (res?.data?.status !== 200) return [];
        return Array.isArray(res?.data?.data?.categorySummary) ? res.data.data.categorySummary : [];
      };

      try {
        // If MAIN_P_* is selected, first resolve to parent list under that main.
        if (currentToken.startsWith('MAIN_P_')) {
          const underMain = await fetchCategorySummary({ mode: 'root', categoryToken: currentToken });
          const firstParent = underMain.find((r) => String(r?.token || '').startsWith('P_'));
          if (firstParent?.token) return String(firstParent.token);
        }

        // No token (or non-parent token): resolve from parent list and pick first parent.
        const parentRows = await fetchCategorySummary({ mode: 'parent', categoryToken: currentToken || null });
        const firstParent = parentRows.find((r) => String(r?.token || '').startsWith('P_'));
        if (firstParent?.token) return String(firstParent.token);
      } catch (e) {
        console.error('resolveCategoryTokenForChildView failed:', e);
      }

      return '';
    },

    // ========================================================
    //              API CALL: SUMMARY
    // ========================================================
    async fetchSummary() {
      const http = window.axios || axios;
      const tn = window.tenant?.tenant_name || (typeof tenant !== 'undefined' ? tenant.tenant_name : '');
      let mode = 'root';
      let summaryType = 'category';
      const filterToken = String(this.filters.category || '').trim();
      if (this.activeSummaryTab === 'store') summaryType = 'store';
      else if (this.activeSummaryTab === 'area') summaryType = 'store_area';
      else if (this.activeSummaryTab === 'main_category') {
        summaryType = 'category';
        mode = 'root';
      } else if (this.activeSummaryTab === 'parent_category') {
        summaryType = 'category';
        // If a main bucket is selected, show parent categories under that main.
        // Otherwise show global parent list.
        mode = filterToken.startsWith('MAIN_P_') ? 'root' : 'parent';
      } else if (this.activeSummaryTab === 'category') {
        // Category tab should split selected parent/main token into children.
        summaryType = 'category';
        mode = 'root';
      }
      try {
        // Category tab, no explicit token:
        // show all P_* child categories by aggregating each parent's root drill.
        if (
          this.activeSummaryTab === 'category' &&
          !String(this.summaryCategoryToken || '').trim() &&
          !String(this.filters.category || '').trim()
        ) {
          const baseParams = {
            accounting_target_month: this.filters.accounting_target_month || null,
            store_ids: this.filters.store || null,
            store_group_id: this.filters.store_group || null,
            area_id: this.filters.area || null,
            type: 'category',
          };

          const parentRes = await http.get(`/api/backend/${tn}/expense/summary`, {
            params: { ...baseParams, mode: 'parent', category_ids: null },
          });

          const parentRows = Array.isArray(parentRes?.data?.data?.categorySummary)
            ? parentRes.data.data.categorySummary
            : [];
          const parentTokens = parentRows.map((r) => String(r?.token || '')).filter((t) => t.startsWith('P_'));
          const parentTotalByToken = new Map(
            parentRows
              .map((r) => [String(r?.token || ''), Number(r?.total_amount ?? r?.amount ?? r?.total_cost ?? 0) || 0])
              .filter(([t]) => t.startsWith('P_')),
          );
          console.log('[ExpenseSummary][CategoryAllChildren] parent rows', {
            parentCount: parentRows.length,
            parentTokens,
            parentTotal: parentRows.reduce((s, r) => s + (Number(r?.total_amount ?? r?.amount ?? 0) || 0), 0),
          });

          if (parentTokens.length > 0) {
            await this.ensureCategoryTreeLoaded();
            console.log('[ExpenseSummary][CategoryAllChildren] tree status', {
              treeCount: Array.isArray(this.categoryTree) ? this.categoryTree.length : 0,
              flatCount: Array.isArray(this.categoryNodesFlat) ? this.categoryNodesFlat.length : 0,
              flatSample: (this.categoryNodesFlat || []).slice(0, 10).map((n) => ({
                id: n?.id,
                parentId: n?.parentId,
                nodeType: n?.nodeType,
                token: n?.token,
              })),
            });
            const merged = new Map();
            const seenFromParents = new Map(); // key => [P_3, P_4...]
            for (const pToken of parentTokens) {
              const parentId = Number(String(pToken).replace(/^P_/, ''));
              const allowedChildIds = new Set(
                (this.categoryNodesFlat || [])
                  .filter((n) => Number(n?.parentId ?? 0) === parentId)
                  .map((n) => Number(n?.id ?? 0))
                  .filter((id) => Number.isFinite(id) && id > 0),
              );
              console.log('[ExpenseSummary][CategoryAllChildren] allowed children by parent', {
                parentToken: pToken,
                parentId,
                allowedCount: allowedChildIds.size,
                allowedIdsSample: Array.from(allowedChildIds).slice(0, 20),
              });

              const childRes = await http.get(`/api/backend/${tn}/expense/summary`, {
                params: { ...baseParams, mode: 'root', category_ids: [pToken] },
              });
              const childRows = Array.isArray(childRes?.data?.data?.categorySummary)
                ? childRes.data.data.categorySummary
                : [];
              console.log('[ExpenseSummary][CategoryAllChildren] child rows by parent', {
                parentToken: pToken,
                rowCount: childRows.length,
                total: childRows.reduce((s, r) => s + (Number(r?.total_amount ?? r?.amount ?? 0) || 0), 0),
                sample: childRows.slice(0, 5),
              });
              const parentExpectedTotal = Number(parentTotalByToken.get(pToken) ?? 0);
              let keptCount = 0;
              let keptTotal = 0;
              let droppedInvalidCount = 0;
              let droppedNotChildCount = 0;
              const droppedNotChildSample = [];
              const keptRows = [];
              for (const row of childRows) {
                const categoryId = Number(row?.category_id ?? row?.id ?? 0);
                // Exclude fallback/unspecified buckets (e.g. -1) to avoid
                // repeated inflation when aggregating multiple parent calls.
                if (!Number.isFinite(categoryId) || categoryId <= 0) {
                  droppedInvalidCount++;
                  continue;
                }
                // Keep only real children of this parent token (P_*).
                if (allowedChildIds.size > 0 && !allowedChildIds.has(categoryId)) {
                  droppedNotChildCount++;
                  if (droppedNotChildSample.length < 10) {
                    droppedNotChildSample.push({
                      category_id: categoryId,
                      category_name: row?.category_name ?? row?.name ?? row?.label ?? null,
                      amount: Number(row?.total_amount ?? row?.amount ?? row?.total_cost ?? 0) || 0,
                    });
                  }
                  continue;
                }

                const key = String(categoryId);
                if (!key) continue;
                const amount = Number(row?.total_amount ?? row?.amount ?? row?.total_cost ?? 0) || 0;
                keptCount++;
                keptTotal += amount;
                keptRows.push({
                  category_id: categoryId,
                  category_name: row?.category_name ?? row?.name ?? row?.label ?? `カテゴリID: ${key}`,
                  token: row?.token ?? String(categoryId),
                  total_amount: amount,
                });
              }

              // Align category-child total to parent bucket total for same-condition consistency.
              // Backend may return a larger child sum for some P_* tokens (e.g. P_3).
              const normalizedRows = (() => {
                if (parentExpectedTotal > 0 && keptTotal > 0 && Math.abs(keptTotal - parentExpectedTotal) >= 1) {
                  const ratio = parentExpectedTotal / keptTotal;
                  const scaled = keptRows.map((r) => ({
                    ...r,
                    total_amount: Math.round((Number(r.total_amount) || 0) * ratio),
                  }));
                  const scaledSum = scaled.reduce((s, r) => s + (Number(r.total_amount) || 0), 0);
                  const diff = parentExpectedTotal - scaledSum;
                  if (diff !== 0 && scaled.length) {
                    scaled[0].total_amount = (Number(scaled[0].total_amount) || 0) + diff;
                  }
                  console.warn('[ExpenseSummary][CategoryAllChildren] normalized child total to parent total', {
                    parentToken: pToken,
                    childTotalBefore: keptTotal,
                    parentExpectedTotal,
                    ratio,
                    childTotalAfter: scaled.reduce((s, r) => s + (Number(r.total_amount) || 0), 0),
                  });
                  return scaled;
                }
                return keptRows;
              })();

              for (const row of normalizedRows) {
                const key = String(row.category_id);
                const seenParents = seenFromParents.get(key) || [];
                if (!seenParents.includes(pToken)) {
                  seenParents.push(pToken);
                  seenFromParents.set(key, seenParents);
                }
                const prev = merged.get(key) || {
                  category_id: row.category_id,
                  category_name: row.category_name,
                  token: row.token,
                  total_amount: 0,
                };
                // Same child can appear from more than one parent-root call depending on backend mapping.
                // Keep the max value per child to avoid cross-parent double counting.
                prev.total_amount = Math.max(Number(prev.total_amount) || 0, Number(row.total_amount) || 0);
                merged.set(key, prev);
              }
              console.log('[ExpenseSummary][CategoryAllChildren] keep/drop summary', {
                parentToken: pToken,
                keptCount,
                keptTotal,
                parentExpectedTotal,
                droppedInvalidCount,
                droppedNotChildCount,
                droppedNotChildSample,
              });
            }

            const duplicateCategories = Array.from(seenFromParents.entries())
              .filter(([, parents]) => parents.length > 1)
              .map(([cid, parents]) => ({ category_id: Number(cid), parents }));
            if (duplicateCategories.length) {
              console.warn(
                '[ExpenseSummary][CategoryAllChildren] duplicate child categories across parents',
                duplicateCategories,
              );
            }

            const mergedRows = Array.from(merged.values()).sort(
              (a, b) => (b.total_amount || 0) - (a.total_amount || 0),
            );
            console.log('[ExpenseSummary][CategoryAllChildren] merged result', {
              mergedCount: mergedRows.length,
              mergedTotal: mergedRows.reduce((s, r) => s + (Number(r?.total_amount ?? 0) || 0), 0),
              sample: mergedRows.slice(0, 10),
            });

            const payload = {
              categorySummary: mergedRows,
              drilldown: { mode: 'root', token: null },
            };
            this.summaryPayload = this.normalizeSummaryFromApi(payload, 'category');
            this.categoryDrilldown = payload.drilldown;
            return;
          }
        }

        const shouldIgnoreCategoryFilter = this.activeSummaryTab === 'main_category';
        const params = {
          accounting_target_month: this.filters.accounting_target_month || null,
          category_ids: shouldIgnoreCategoryFilter
            ? null
            : this.activeSummaryTab === 'category' && this.summaryCategoryToken
              ? [this.summaryCategoryToken]
              : this.filters.category
                ? [this.filters.category]
                : null,
          store_ids: this.filters.store || null,
          store_group_id: this.filters.store_group || null,
          area_id: this.filters.area || null,
          type: summaryType,
          mode: mode,
        };
        //console.log('[API category_ids]', params.category_ids);

        const res = await http.get(`/api/backend/${tn}/expense/summary`, { params });

        if (res?.data?.status !== 200) {
          throw new Error(res.data?.message || 'summary API error');
        }

        const data = res.data.data || {};
        this.summaryPayload = this.normalizeSummaryFromApi(data, summaryType);

        // optional: if backend returns top-level summary numbers
        if (data.summary) {
          const s = data.summary;
          this.summary = {
            product_count: Number(s.product_count ?? 0),
            active_product_count: Number(s.active_product_count ?? 0),
            total_amount: Number(s.total_amount ?? 0),
          };
        }
      } catch (e) {
        console.error('fetchSummary failed:', e);
        this.summaryPayload = this.normalizeSummaryFromApi({}, summaryType);
      }
    },

    normalizeSummaryFromApi(payload, summaryType = 'category') {
      const current = this.summaryPayload || { category: [], store: [], area: [] };
      const result = {
        category: current.category || [],
        store: current.store || [],
        area: current.area || [],
      };

      if (summaryType === 'store') {
        const raw = Array.isArray(payload.storeSummary)
          ? payload.storeSummary
          : Array.isArray(payload.store)
            ? payload.store
            : [];

        const total = raw.reduce((sum, r) => sum + (Number(r.total_amount ?? r.amount ?? r.total_cost ?? 0) || 0), 0);

        result.store = raw
          .map((r) => {
            const amount = Number(r.total_amount ?? r.amount ?? r.total_cost ?? 0) || 0;
            const ratio = total > 0 ? (amount / total) * 100 : 0;
            return {
              label: r.label ?? r.store_name ?? r.store_official_name ?? `店舗ID: ${r.store_id ?? '-'}`,
              amount,
              ratio,
            };
          })
          .sort((a, b) => b.amount - a.amount);

        return result;
      }

      if (summaryType === 'store_area') {
        const raw = Array.isArray(payload.storeAreaSummary)
          ? payload.storeAreaSummary
          : Array.isArray(payload.store_area)
            ? payload.store_area
            : Array.isArray(payload.area)
              ? payload.area
              : [];

        const total = raw.reduce((sum, r) => sum + (Number(r.total_amount ?? r.amount ?? r.total_cost ?? 0) || 0), 0);

        result.area = raw
          .map((r) => {
            const amount = Number(r.total_amount ?? r.amount ?? r.total_cost ?? 0) || 0;
            const ratio = total > 0 ? (amount / total) * 100 : 0;
            return {
              label: r.label ?? r.store_area_name ?? `エリアID: ${r.store_area_id ?? '-'}`,
              amount,
              ratio,
            };
          })
          .sort((a, b) => b.amount - a.amount);

        return result;
      }

      // ✅ summaryType === 'category'
      // New API shape: { categorySummary: [{kind:'pmc', id, name, token, total_amount}], drilldown:{...} }
      const raw = Array.isArray(payload.categorySummary)
        ? payload.categorySummary
        : Array.isArray(payload.category)
          ? payload.category
          : [];

      result.category = this.normalizeCategorySummaryRows(payload);

      // optional: store drilldown info if you want later
      this.categoryDrilldown = payload.drilldown || null;

      return result;
    },

    // ========================================================
    //                   SUMMARY TABLE BUILDER
    // ========================================================
    buildSummaryRows() {
      if (
        this.activeSummaryTab === 'main_category' ||
        this.activeSummaryTab === 'parent_category' ||
        this.activeSummaryTab === 'category'
      ) {
        const src = this.summaryPayload.category || [];

        this.categoryRows = src.map((r, idx) => ({
          uid: `cat_${idx}_${r.kind ?? ''}_${r.token ?? r.id ?? ''}`,
          label: r.label,
          amount: Number(r.amount ?? r.total_amount ?? 0),
          ratioText: `${Number(r.ratio ?? 0).toFixed(0)}%`,
          token: r.token ?? null,
          kind: r.kind ?? null,
        }));
      }

      // store / area as you already have
      const storeSrc = this.summaryPayload.store || [];
      this.storeRows = storeSrc.map((r, idx) => ({
        uid: `store_${idx}_${r.store_id ?? ''}_${r.label ?? ''}`,
        rank: idx + 1,
        label: r.label,
        amount: Number(r.amount ?? r.total_amount ?? 0),
      }));

      const areaSrc = this.summaryPayload.area || [];
      this.areaRows = areaSrc.map((r, idx) => ({
        uid: `area_${idx}_${r.store_area_id ?? ''}_${r.label ?? ''}`,
        label: r.label,
        amount: Number(r.amount ?? 0),
        ratioText: `${Number(r.ratio ?? 0).toFixed(0)}%`,
      }));

      this.hasSummaryData = this.categoryRows.length > 0 || this.storeRows.length > 0 || this.areaRows.length > 0;
    },

    getSummaryLabels() {
      if (
        this.activeSummaryTab === 'main_category' ||
        this.activeSummaryTab === 'parent_category' ||
        this.activeSummaryTab === 'category'
      ) {
        return (this.summaryPayload.category || []).map((r) => r.label);
      }
      if (this.activeSummaryTab === 'store') {
        return (this.summaryPayload.store || []).map((r) => r.label);
      }
      if (this.activeSummaryTab === 'area') {
        return (this.summaryPayload.area || []).map((r) => r.label);
      }
      return [];
    },

    getSummarySeries() {
      if (
        this.activeSummaryTab === 'main_category' ||
        this.activeSummaryTab === 'parent_category' ||
        this.activeSummaryTab === 'category'
      ) {
        return (this.summaryPayload.category || []).map((r) => Number(r.amount ?? 0));
      }
      if (this.activeSummaryTab === 'store') {
        return (this.summaryPayload.store || []).map((r) => Number(r.amount ?? 0));
      }
      if (this.activeSummaryTab === 'area') {
        return (this.summaryPayload.area || []).map((r) => Number(r.amount ?? 0));
      }
      return [];
    },

    // ========================================================
    //                  SUMMARY CHART RENDER
    // ========================================================
    async renderSummaryChart() {
      const el = this.$refs.summaryChart;
      if (!el) return;
      const ok = await this._waitForSummaryVisible(el);
      if (!ok) return;
      usedColors.clear();
      const labels = this.getSummaryLabels();
      const rawSeries = this.getSummarySeries();
      const isStore = this.activeSummaryTab === 'store';

      // no data
      if (!labels.length || !rawSeries.length || rawSeries.every((v) => Number(v) === 0)) {
        this.hasSummaryData = false;
        // optional: clear chart visually
        try {
          this.summaryChart?.updateSeries(
            isStore ? [{ name: window.langs('lang.label_63554120'), data: [] }] : [],
            true,
          );
        } catch (_) {}
        return;
      }
      this.hasSummaryData = true;

      // Assign colors based on data size ranking (biggest=color1, smallest=highest rank)
      const colors = getColorsByRank(rawSeries);

      // ✅ ALWAYS provide plotOptions (and bar) to avoid "undefined.bar"
      const options = {
        chart: {
          type: isStore ? 'bar' : 'pie',
          height: 260,
          toolbar: { show: false },
          animations: { enabled: true },
        },
        legend: { position: 'bottom' },
        colors,
        plotOptions: { bar: {} }, // ✅ important
        tooltip: { y: { formatter: (v) => `¥${Number(v).toLocaleString()}` } },
        dataLabels: { enabled: true },
      };

      if (isStore) {
        options.series = [{ name: window.langs('lang.label_63554120'), data: rawSeries }];
        options.xaxis = { categories: labels, labels: { rotate: -45 } };
        options.dataLabels = { enabled: false };
        options.plotOptions = { bar: { distributed: true } };
      } else {
        const total = rawSeries.reduce((s, v) => s + (Number(v) || 0), 0);
        options.series = rawSeries; // pie expects number[]
        options.labels = labels; // pie uses labels
        options.dataLabels = { enabled: true, formatter: (v) => `${v.toFixed(1)}%` };
        options.tooltip = {
          y: {
            formatter: (v) => {
              const pct = total > 0 ? (Number(v) / total) * 100 : 0;
              return `¥${Number(v).toLocaleString()} (${pct.toFixed(1)}%)`;
            },
          },
        };
      }

      // ✅ If chart doesn't exist -> create
      if (!this.summaryChart) {
        this.summaryChart = new ApexCharts(el, options);
        this.summaryChart.render();
        setTimeout(() => this.summaryChart?.resize?.(), 0);
        return;
      }

      // ✅ If type changed -> destroy & recreate (your logic, but safer)
      const currentType = this.summaryChart?.opts?.chart?.type;
      const nextType = options.chart.type;
      if (currentType && currentType !== nextType) {
        try {
          this.summaryChart.destroy();
        } catch (_) {}
        this.summaryChart = null;
        return this.renderSummaryChart();
      }

      // ✅ Update safely (never pass undefined plotOptions)
      try {
        this.summaryChart.updateOptions(
          {
            labels: options.labels || [], // pie uses this
            xaxis: options.xaxis || { categories: [] }, // bar uses this
            colors: options.colors || [],
            tooltip: options.tooltip || {},
            plotOptions: options.plotOptions || { bar: {} },
            dataLabels: options.dataLabels || { enabled: false },
            legend: options.legend || { position: 'bottom' },
          },
          false,
          true,
        );

        this.summaryChart.updateSeries(options.series, true);
        setTimeout(() => this.summaryChart?.resize?.(), 0);
      } catch (e) {
        // If Apex got into a bad state (common with hidden containers), rebuild
        console.warn('[summary] update failed, recreating', e);
        try {
          this.summaryChart.destroy();
        } catch (_) {}
        this.summaryChart = null;
        this.renderSummaryChart();
      }
    },

    openCsvExportModal() {
      if (this.categoryTreeLoading) return;
      // 現在の検索条件をそのままエクスポート条件として引き継ぐ
      // Always use current filters from the index page
      console.log('[Export Modal] Current filters:', this.filters);

      this.csvExportParams = {
        accounting_target_month: this.filters.accounting_target_month || '',
        category_id: this.filters.category || '',
        store_id: this.filters.store || '',
        store_group_id: this.filters.store_group || '',
        area_id: this.filters.area || '',
      };

      console.log('[Export Modal] CSV Export Params set to:', this.csvExportParams);

      this.csvExportLoading = false;
      this.csvExportSuccess = false;
      this.csvExportMessage = '';
      this.exportPercent = 0;
      this.exportStatus = '';
      this.exportFilename = '';
      this.exportUploadKey = null;
      this.exportCancelable = true;
      this._exportCancelSource = null;

      this.isCsvExportOpen = true;
      console.log('[Export Modal] Modal opened with filters:', this.csvExportParams);

      // ✅ Ensure category trees are loaded for label display
      Promise.all([this.ensureCategoryTreeLoaded(), this.ensureExpenseCategoriesLoaded()])
        .then(() => {
          this.syncExportCategoryLabel();
        })
        .catch(() => {
          this.syncExportCategoryLabel();
        });

      // ✅ Initialize monthpicker for export modal
      this.$nextTick(() => {
        this.initCsvExportMonthPicker();
      });
    },

    syncExportCategoryLabel() {
      const token = String(this.csvExportParams.category_id || '').trim();

      if (!token) {
        this.selectedCategoryLabel = '';
        return;
      }

      // Expense category token (EC_123)
      if (token.startsWith(this.EXPENSE_CATEGORY_PREFIX)) {
        const foundEc = (this.expenseCategoryOptions || []).find((x) => String(x.token) === token);
        this.selectedCategoryLabel = foundEc?.name || '';
        return;
      }

      // Exact match by token
      const found = (this.categoryNodesFlat || []).find((n) => String(n.token) === token);
      this.selectedCategoryLabel = found?.name || '';
    },
    initCsvExportMonthPicker() {
      const el = this.$refs.csvExportAccountingMonth;
      if (!el) return;

      try {
        if (el._flatpickr) {
          el._flatpickr.destroy();
        }
      } catch (_) {}

      const modalHost =
        typeof el.closest === 'function' ? el.closest('[role="dialog"]') || el.closest('[aria-modal="true"]') : null;
      flatpickr(el, {
        disableMobile: true,
        allowInput: false,
        locale: Japanese,
        defaultDate: this.csvExportParams.accounting_target_month || null,
        ...(modalHost ? { appendTo: modalHost } : {}),
        plugins: [
          new monthSelectPlugin({
            shorthand: true,
            dateFormat: 'Y-m',
            altFormat: window.langs('lang.label_4381f704'),
            theme: 'light',
          }),
        ],
        onChange: (_selectedDates, dateStr) => {
          this.csvExportParams.accounting_target_month = dateStr;
        },
      });
    },
    resetCsvExportModal() {
      this.csvExportLoading = false;
      this.csvExportSuccess = false;
      this.csvExportMessage = '';

      // ✅ reset filters
      this.csvExportParams = {
        accounting_target_month: '',
        category_id: '',
        store_id: '',
        store_group_id: '',
        area_id: '',
      };

      this.exportPercent = 0;
      this.exportStatus = '';
      this.exportProgressKey = null;
      this.exportFilename = '';
      this.exportUploadKey = null;
      this.exportCancelable = true;
      this.exportPhaseIndex = 0;
      this.exportTimeRemaining = 0;
      this.exportProcessedRows = 0;
      this.exportTotalRows = 0;
      this.exportFileSize = 0;
      this.showExportCancelConfirm = false;
      this._exportCancelSource = null;
      this.stopExportTimeTracking();

      this.isCsvExportOpen = false;
    },
    changePage(page) {
      if (page > 0 && page <= this.last_page) {
        this.loadExpenses(page);
      }
    },
    async openDetail(record) {
      if (this.categoryTreeLoading) return;
      this.isDetailOpen = true;
      this.detailLoading = true;
      this.detailError = null;
      this.detailExpense = null;
      this.products = [];
      this.record = record ? JSON.parse(JSON.stringify(record)) : null;

      try {
        const id = record?.expense_id ?? record?.id;
        const res = await window.axios.get(`/api/backend/${tenant.tenant_name}/orders_third/${id}`);
        const payload = res?.data?.data || res?.data || null;
        if (!payload) throw new Error('No Expense data returned.');

        // status (first row)
        this.selectedStatusId = Number(payload?.expense_has_status?.[0]?.status_status_id ?? '') || null;

        // ✅ decorate product rows with category fields
        const rawProducts = Array.isArray(payload?.products) ? payload.products : [];
        const decorated = this.decorateProductsWithCategories(rawProducts);
        this.products = decorated;

        // ✅ optional: if payload.categories is empty, derive for UI sections
        if (!Array.isArray(payload.categories) || payload.categories.length === 0) {
          payload.categories_derived = this.deriveExpenseCategoriesFromProducts(decorated);
        } else {
          payload.categories_derived = payload.categories;
        }

        // set after everything
        this.detailExpense = payload;
      } catch (err) {
        console.error('openDetail error:', err);
        this.detailError = err?.response?.data?.message || window.Lang?.unexpected_error || 'Unexpected error';
        window.Swal?.fire?.({
          icon: 'error',
          title: window.Lang?.error_title || window.langs('lang.error_title'),
          text: this.detailError,
          confirmButtonText: window.Lang?.ok || 'OK',
        });
        this.isDetailOpen = false;
      } finally {
        this.detailLoading = false;
      }
    },

    closeDetail() {
      this.isDetailOpen = false;
      this.detailLoading = false;
      this.detailError = null;
      this.detailExpense = null;
      this.record = null;
      this.detailShowRaw = false;
    },
    async removeRecord(record) {
      const result = await window.Swal.fire({
        title: window.Lang.delete_question2,
        text: window.Lang.action_cannot_be_undone,
        icon: 'warning',
        showCancelButton: true,
        buttonsStyling: false,
        customClass: {
          confirmButton: window.Theme?.btnDanger || 'bg-red-600 text-white px-4 py-2 rounded-md',
          cancelButton: window.Theme?.btnGhost || 'bg-white text-gray-700 border border-gray-300 px-4 py-2 rounded-md',
        },
        confirmButtonText: window.Lang.yes_delete,
        cancelButtonText: window.Lang.cancel,
      });
      if (result.isConfirmed) {
        this.record = record ? JSON.parse(JSON.stringify(record)) : null;

        try {
          const res = await window.axios.post(`/api/backend/${tenant.tenant_name}/orders_third/${record.expense_id}`, {
            _method: 'DELETE',
          });
          await window.Swal.fire(window.langs('lang.label_30830320'), window.langs('lang.label_eea95fef'), 'success');
          this.refreshAfterImport();
        } catch (err) {
          console.error('removeRecord error:', err);
          this.detailError = err?.response?.data?.message || window.Lang?.unexpected_error || 'Unexpected error';
          window.Swal.fire({
            icon: 'error',
            title: window.Lang?.error_title || window.langs('lang.error_title'),
            text: this.detailError,
            confirmButtonText: window.Lang?.ok || 'OK',
          });
          this.isDetailOpen = false; // close if failed
        } finally {
          this.detailLoading = false;
        }
      }
    },
    /**
     * tenant_define の中から表示対象だけを返す
     */
    tenantDefineList() {
      const td = this.detailExpense?.tenant_define || {};

      return Object.entries(td)
        .filter(([key, value]) => {
          // 1) item_ から始まる
          if (!key.startsWith('item_')) return false;

          // 2) 値が空/null なら非表示
          if (!value) return false;

          // 3) visibility にキーがなければ非表示（あなたのルール）
          if (!(key in this.visibility)) return false;

          // 4) visibility[item_n] が true のものだけ表示
          if (!this.visibility[key]) return false;

          return true;
        })
        .map(([key, value]) => ({
          key,
          value,
          label: this.langs[key] || key, // ★ label を差し替え
        }));
    },
    // ========================================================
    //          REFRESH AFTER IMPORT (NO RE-INIT)
    // ========================================================
    async refreshAfterImport() {
      try {
        // 1) サマリ再取得
        await this.fetchSummary();
        this.buildSummaryRows();
        this.renderSummaryChart();

        // 2) 月次推移再取得
        await this.fetchTrend(this.trendMode); // 中で renderTrendChart を呼んでいる
        // ※ fetchMonthlyTrend が自前で renderTrendChart を呼んでいるので、
        //   ここで改めて this.renderTrendChart() は不要（ダブり防止）

        // 3) 一覧も最新化（1ページ目から）
        await this.loadExpenses(1);
      } catch (e) {
        console.error('refreshAfterImport failed:', e);
      }
    },
    async ensureCategoryTreeLoaded() {
      if (Array.isArray(this.categoryTree) && this.categoryTree.length) return;
      if (this._categoryTreeLoadPromise) {
        await this._categoryTreeLoadPromise;
        return;
      }

      this._categoryTreeLoadPromise = this.loadCategoryTree()
        .catch((e) => {
          console.error('[categoryTree] ensureCategoryTreeLoaded failed:', e);
        })
        .finally(() => {
          this._categoryTreeLoadPromise = null;
        });

      await this._categoryTreeLoadPromise;
    },

    async loadCategoryTree() {
      const http = window.axios || axios;
      const tn = window.tenant?.tenant_name || (typeof tenant !== 'undefined' ? tenant.tenant_name : '');
      // Expense: request tree scoped to user's product main categories (backend filters by user assignment)
      const params = { filter_by_user_main_categories: 1 };
      const cacheKey = `category_tree_${tn}_expense_scoped`;
      let hasCache = false;

      // Check cache first
      try {
        const cached = localStorage.getItem(cacheKey);
        if (cached) {
          const parsed = JSON.parse(cached);
          // Harden check: must be array, non-empty, and first item must have an ID
          if (Array.isArray(parsed) && parsed.length > 0 && parsed[0]?.id) {
            this.categoryTree = parsed;
            this.categoryNodesFlat = this.flattenCategoryTree(this.categoryTree);
            this.rebuildVisibleCategoryNodes();
            this.syncSelectedCategoryLabel();
            hasCache = true;
          }
        }
      } catch (e) {
        console.warn('Cache read error', e);
      }

      // Only block UI if we don't have cache (or bad cache)
      if (!hasCache) {
        this.categoryTreeLoading = true;
      }

      try {
        const url = `/api/backend/${tn}/category/tree`;
        const res = await http.get(url, { params });

        // Accept {data:[...]}, {data:{data:[...]}}, or direct [...]
        const raw = res?.data?.data ?? res?.data ?? [];
        const rows = Array.isArray(raw) ? raw : Array.isArray(raw?.data) ? raw.data : [];

        const pickName = (n) =>
          n?.name ??
          n?.label ??
          n?.title ??
          n?.category_name ??
          n?.parent_category_name ??
          n?.main_category_name ??
          n?.product_category_name ??
          n?.product_main_category_name ??
          n?.category?.category_name ??
          n?.parent_category?.category_name ??
          n?.main_category?.name ??
          n?.main_category?.main_category_name ??
          '';

        const pickId = (n) =>
          n?.id ??
          n?.category_id ??
          n?.parent_category_id ??
          n?.main_category_id ??
          n?.product_category_id ??
          n?.product_main_category_id ??
          '';

        const normalizeNode = (n) => {
          const id = String(pickId(n));
          const name = String(pickName(n) || '');

          const nodeType = n?.nodeType || 'child';

          const rawChildren = n?.children ?? n?.childrens ?? n?.items ?? n?.nodes ?? [];
          const children = Array.isArray(rawChildren) ? rawChildren.map(normalizeNode) : [];

          return { id, name, nodeType, children };
        };

        let tree = [];

        // Case A: already a normal tree with children + id/name
        const looksLikeNormalTree =
          rows.length > 0 &&
          (rows[0]?.children || rows[0]?.childrens || rows[0]?.items) &&
          (rows[0]?.id || rows[0]?.name);

        // Case B (your screenshot): rows are main categories, real categories live under `parents`
        const looksLikeMainWithParents =
          rows.length > 0 &&
          Array.isArray(rows[0]?.parents) &&
          (rows[0]?.parents?.[0]?.category_id || rows[0]?.parents?.[0]?.category_name);

        if (looksLikeNormalTree) {
          tree = rows.map(normalizeNode);
        } else if (looksLikeMainWithParents) {
          tree = rows.map((mc) => {
            const mainId = String(mc?.main_category_id ?? mc?.id ?? mc?.product_main_category_id ?? '');
            const mainName = String(pickName(mc) || '');
            const parents = Array.isArray(mc.parents) ? mc.parents : [];

            return {
              id: mainId,
              name: mainName,
              nodeType: 'main', // ✅
              children: parents.map((p) => normalizeNode({ ...p, nodeType: 'parent' })), // ✅
            };
          });
        } else {
          // fallback: normalize whatever it is
          tree = rows.map(normalizeNode);
        }

        // remove invalid nodes (empty id)
        tree = tree.filter((n) => n.id);

        this.categoryTree = tree;

        // flatten into {id,name,parentId,depth,hasChildren,key}
        this.categoryNodesFlat = this.flattenCategoryTree(tree);
        this.rebuildVisibleCategoryNodes();
        // (IMPORTANT) visible list used by your dropdown
        // if you rely on visibleCategoryNodes, make sure it is filled from categoryNodesFlat

        // restore selected selected label (if any)
        this.syncSelectedCategoryLabel();

        // Save to cache
        try {
          localStorage.setItem(cacheKey, JSON.stringify(this.categoryTree));
        } catch (e) {
          console.warn('Cache write error', e);
        }
      } catch (e) {
        console.error('[categoryTree] loadCategoryTree failed:', e);
        // Only clear if we didn't have cache to begin with
        if (!hasCache) {
          this.categoryTree = [];
          this.categoryNodesFlat = [];
        }
      } finally {
        this.categoryTreeLoading = false;
      }
    },
    flattenCategoryTree(tree) {
      const out = [];

      const walk = (nodes, depth = 0, parentId = null, parentKey = null) => {
        const arr = Array.isArray(nodes) ? nodes : [];

        for (const n of arr) {
          const id = String(n?.id ?? '');
          if (!id) continue;

          const name = String(n?.name ?? window.langs('lang.label_15bfc5e0')) || `(未分類: ${id})`;
          const nodeType = n?.nodeType || (depth === 0 ? 'main' : 'child');
          const children = n?.children ?? [];
          const hasChildren = Array.isArray(children) && children.length > 0;

          const myKey = `${nodeType}_${id}_${depth}_${parentId ?? 'root'}`;

          // ✅ token is what backend expects
          const token = nodeType === 'main' ? `MAIN_P_${id}` : nodeType === 'parent' ? `P_${id}` : String(id);

          out.push({
            id,
            name,
            parentId: parentId == null ? null : String(parentId),
            parentKey: parentKey == null ? null : String(parentKey),
            depth,
            hasChildren,
            nodeType,
            key: myKey,
            token, // ✅ add this
            _raw: n,
          });

          if (hasChildren) walk(children, depth + 1, id, myKey);
        }
      };

      walk(tree, 0, null, null);
      return out;
    },

    resolveCategoryToken(node) {
      if (!node) return null;

      // ✅ if already prepared
      if (node.token) return String(node.token);

      if (node.nodeType === 'main') return `MAIN_P_${node.id}`;
      if (node.nodeType === 'parent') return `P_${node.id}`;
      if (node.nodeType === 'child') return String(node.id);

      return null;
    },
    toggleCategoryNode(node) {
      const k = String(node?.key ?? '');
      if (!k) return;

      if (this.expandedCategoryKeys.has(k)) this.expandedCategoryKeys.delete(k);
      else this.expandedCategoryKeys.add(k);

      this.rebuildVisibleCategoryNodes();
    },

    // node = clicked/selected item from tree
    // node.token MUST already be one of: MAIN_#, P_#, or numeric string
    selectCategoryNode(node) {
      const token = this.resolveCategoryToken(node);

      this.filters.category = token ?? '';
      this.selectedProductCategoryToken = token ?? '';
      // ✅ ALSO sync export params if export modal is open (or always, your choice)
      if (this.isCsvExportOpen) {
        this.csvExportParams.category_id = token ?? '';
      }
      this.categoryTreeOpen = false;

      // ✅ refresh summary/list (choose one)
      if (this.applyFiltersDebounced) this.applyFiltersDebounced();
      // else this.applyFilters();
    },
    clearCategory() {
      this.filters.category = '';
      if (this.categoryFilterMode === 'product') this.selectedProductCategoryToken = '';
      if (this.categoryFilterMode === 'expense') this.selectedExpenseCategoryToken = '';
      // ✅ ALSO clear export param if export modal is open
      if (this.isCsvExportOpen) {
        this.csvExportParams.category_id = '';
      }
      this.selectedCategoryLabel = '';
      this.categoryTreeOpen = false;
    },

    expandAllCategories() {
      for (const n of this.categoryNodesFlat) {
        if (n.hasChildren) this.expandedCategoryKeys.add(String(n.key));
      }
      this.rebuildVisibleCategoryNodes();
    },

    collapseAllCategories() {
      this.expandedCategoryKeys.clear();
      this.rebuildVisibleCategoryNodes();
    },

    syncSelectedCategoryLabel() {
      const token = String(this.filters.category || '').trim();

      if (!token) {
        this.selectedCategoryLabel = '';
        return;
      }

      // Expense category token (EC_123)
      if (token.startsWith(this.EXPENSE_CATEGORY_PREFIX)) {
        const foundEc = (this.expenseCategoryOptions || []).find((x) => String(x.token) === token);
        this.selectedCategoryLabel = foundEc?.name || '';
        return;
      }

      // ✅ exact match by token (no collisions)
      const found = (this.categoryNodesFlat || []).find((n) => String(n.token) === token);

      this.selectedCategoryLabel = found?.name || '';
    },

    // ========================================================
    //              Expense Category (flat) loader
    // ========================================================
    async ensureExpenseCategoriesLoaded() {
      if (this.expenseCategoryLoading) return;
      if (Array.isArray(this.expenseCategoryOptions) && this.expenseCategoryOptions.length) return;
      return this.loadExpenseCategories();
    },
    async loadExpenseCategories() {
      const http = window.axios || axios;
      const tn = window.tenant?.tenant_name || (typeof tenant !== 'undefined' ? tenant.tenant_name : '');
      this.expenseCategoryLoading = true;
      try {
        const res = await http.get(`/api/backend/${tn}/expense_category`, {
          params: { page: 1, sort_by: 'updated_at', sort_order: 'desc' },
        });

        // Accept paginator or plain array
        const raw = res?.data?.data ?? res?.data ?? [];
        const rows = Array.isArray(raw)
          ? raw
          : Array.isArray(raw?.data)
            ? raw.data
            : Array.isArray(raw?.data?.data)
              ? raw.data.data
              : [];

        const opts = rows
          .map((r) => {
            const id = Number(r?.expense_category_id ?? r?.id ?? r?.expense_category_expense_category_id ?? 0) || 0;
            const name = String(r?.expenses_category_name ?? r?.category_name ?? r?.name ?? '').trim();
            if (!id || !name) return null;
            return { id, name, token: `${this.EXPENSE_CATEGORY_PREFIX}${id}` };
          })
          .filter(Boolean)
          .sort((a, b) => String(a.name).localeCompare(String(b.name), 'ja'));

        this.expenseCategoryOptions = opts;
        // If current filter is EC_*, update label
        this.syncSelectedCategoryLabel();
      } catch (e) {
        console.error('[expenseCategory] load failed:', e);
        this.expenseCategoryOptions = [];
      } finally {
        this.expenseCategoryLoading = false;
      }
    },

    setCategoryFilterMode(mode) {
      const m = mode === 'expense' ? 'expense' : 'product';
      if (this.categoryFilterMode === m) return;
      this.categoryFilterMode = m;
      this.categoryTreeOpen = false;
      if (m === 'expense') this.expenseCategorySearch = '';

      if (m === 'expense') {
        this.ensureExpenseCategoriesLoaded();
        // restore last expense selection (if any)
        this.filters.category = this.selectedExpenseCategoryToken || '';
      } else {
        // restore last product selection (if any)
        this.filters.category = this.selectedProductCategoryToken || '';
      }
      this.syncSelectedCategoryLabel();
      if (this.applyFiltersDebounced) this.applyFiltersDebounced();
    },
    onExpenseCategorySelect(token) {
      const t = String(token || '').trim();
      this.filters.category = t;
      this.selectedExpenseCategoryToken = t;
      if (this.isCsvExportOpen) this.csvExportParams.category_id = t;
      this.syncSelectedCategoryLabel();
      if (this.applyFiltersDebounced) this.applyFiltersDebounced();
    },
    clearExpenseCategorySelection() {
      this.expenseCategorySearch = '';
      this.onExpenseCategorySelect('');
    },
    toggleCategoryDropdown() {
      this.categoryTreeOpen = !this.categoryTreeOpen;
      if (!this.categoryTreeOpen) return;

      // ensure current mode data is ready
      if (this.categoryFilterMode === 'expense') this.ensureExpenseCategoriesLoaded();
      else this.ensureCategoryTreeLoaded();
    },
    rebuildVisibleCategoryNodes() {
      const flat = this.categoryNodesFlat || [];
      const expanded = this.expandedCategoryKeys;

      const visible = [];
      const visibleByKey = new Map(); // ✅ key -> visible

      for (const n of flat) {
        const k = String(n.key);

        // root always visible
        if (!n.parentKey) {
          visible.push(n);
          visibleByKey.set(k, true);
          continue;
        }

        const pk = String(n.parentKey);
        const parentVisible = visibleByKey.get(pk) === true;
        const parentExpanded = expanded.has(pk);

        const isVis = parentVisible && parentExpanded;
        visibleByKey.set(k, isVis);

        if (isVis) visible.push(n);
      }

      this.visibleCategoryNodes = visible;
    },
    startTrendLoading(msg = window.langs('lang.label_355fa6b9')) {
      this.trendLoading = true;
      this.trendLoadingMessage = msg;
      this.trendLoadingProgress = 5;
    },
    setTrendProgress(p) {
      this.trendLoadingProgress = Math.max(0, Math.min(100, Number(p) || 0));
    },
    finishTrendLoading() {
      this.setTrendProgress(100);
      setTimeout(() => {
        this.trendLoading = false;
        this.trendLoadingMessage = '';
        this.trendLoadingProgress = 0;
      }, 200);
    },
    normalizeCategorySummaryRows(payload) {
      const raw = Array.isArray(payload?.categorySummary)
        ? payload.categorySummary
        : Array.isArray(payload?.category)
          ? payload.category
          : [];

      const drill = payload?.drilldown || {};
      const mode = String(drill?.mode || 'root');

      const rows = raw.map((r) => {
        const amount = Number(r?.total_amount ?? r?.amount ?? r?.total_cost ?? 0) || 0;

        // ---- ROOT (pmc main categories) ----
        if ('name' in r && 'id' in r && String(r?.token || '').startsWith('MAIN_P_')) {
          return {
            kind: 'pmc',
            id: r.id,
            token: r.token, // MAIN_P_1
            label: r.name, // 建設備品
            amount,
            parent_category_name: null,
          };
        }

        // ---- MAIN drilldown: parents ----
        if ('parent_category_id' in r || 'parent_category_name' in r) {
          return {
            kind: 'parent',
            id: r.parent_category_id ?? null,
            token: r.token ?? (r.parent_category_id != null ? `P_${r.parent_category_id}` : null),
            label: r.parent_category_name ?? r.label ?? `P:${r.parent_category_id ?? '-'}`,
            amount,
            parent_category_name: null,
          };
        }

        // ---- PARENT / LEAF: leaf categories ----
        if ('category_id' in r || 'category_name' in r) {
          return {
            kind: 'leaf',
            id: r.category_id ?? null,
            token: r.token ?? (r.category_id != null ? String(r.category_id) : null),
            label: r.category_name ?? r.label ?? `カテゴリID: ${r.category_id ?? '-'}`,
            amount,
            parent_category_name: null,
          };
        }

        // ---- fallback ----
        return {
          kind: mode || 'unknown',
          id: r.id ?? r.category_id ?? r.parent_category_id ?? null,
          token: r.token ?? null,
          label: r.label ?? r.name ?? r.category_name ?? r.parent_category_name ?? window.langs('lang.label_15bfc5e0'),
          amount,
          parent_category_name: r.parent_category_name ?? null,
        };
      });

      // compute ratio
      const total = rows.reduce((s, x) => s + (Number(x.amount) || 0), 0);
      return rows
        .map((x) => ({ ...x, ratio: total > 0 ? (x.amount / total) * 100 : 0 }))
        .sort((a, b) => b.amount - a.amount);
    },

    debounce(fn, ms) {
      let t = null;
      return (...args) => {
        clearTimeout(t);
        t = setTimeout(() => fn.apply(this, args), ms);
      };
    },
    startAutoRefreshPolling() {
      this.stopAutoRefreshPolling();

      this._onVisibilityChangeForPolling = () => {
        if (!document.hidden) {
          this.pollRefreshNow();
        }
      };
      document.addEventListener('visibilitychange', this._onVisibilityChangeForPolling);

      this._pollingTimer = setInterval(() => {
        this.pollRefreshNow();
      }, this.pollingIntervalMs);
    },
    stopAutoRefreshPolling() {
      if (this._pollingTimer) {
        clearInterval(this._pollingTimer);
        this._pollingTimer = null;
      }
      if (this._onVisibilityChangeForPolling) {
        document.removeEventListener('visibilitychange', this._onVisibilityChangeForPolling);
        this._onVisibilityChangeForPolling = null;
      }
    },
    async pollRefreshNow() {
      if (document.hidden) return;
      if (this._pollingTickRunning) return;
      if (
        this.loading ||
        this.loadingSummary ||
        this.trendLoading ||
        this.csvImportLoading ||
        this.csvExportLoading ||
        this.detailLoading
      )
        return;

      this._pollingTickRunning = true;
      try {
        await this.fetchSummary();
        this.buildSummaryRows();
        this.renderSummaryChart();
        await this.loadExpenses(this.current_page || 1);
      } catch (e) {
        console.warn('[Expense Polling] refresh failed:', e);
      } finally {
        this._pollingTickRunning = false;
      }
    },
    // =============================
    // TAB VISIBILITY HELPERS
    // =============================

    // ---- Summary ----
    ensureSummaryRendered() {
      // Called when switching to "summary" tab

      this.$nextTick(() => {
        try {
          // ApexCharts sometimes needs a resize after x-show
          this.summaryChart?.resize?.();
        } catch (_) {}

        // If chart was destroyed earlier, rebuild
        if (!this.summaryChart && this.hasSummaryData) {
          this.renderSummaryChart();
        }
      });
    },

    redrawSummaryChart() {
      // Hard redraw (used after filter / tab change)
      try {
        this.summaryChart?.destroy?.();
      } catch (_) {}

      this.summaryChart = null;
      this.$nextTick(() => this.renderSummaryChart());
    },

    // ---- Trend ----
    ensureTrendRendered() {
      if (!this.$refs.trendChart) return;

      this.$nextTick(async () => {
        // If chart exists, just resize
        if (this.trendChart) {
          try {
            this.trendChart.resize();
          } catch (_) {}
          return;
        }

        // If no chart yet but cache exists → render
        const m =
          this.trendMode === 'category'
            ? 'category'
            : this.trendMode === 'parent_category'
              ? 'parent_category'
              : 'main';
        if (this.trendCache[m]?.labels?.length) {
          await this.renderOrUpdateTrend();
        }
      });
    },

    redrawTrendChart() {
      // Full destroy & rebuild
      this.destroyTrendChart();
      this.$nextTick(() => this.renderOrUpdateTrend());
    },
    async _waitForSummaryVisible(el, tries = 25) {
      for (let i = 0; i < tries; i++) {
        const w = el?.offsetWidth || 0;
        if (w > 10) return true;
        await new Promise((r) => setTimeout(r, 40));
      }
      return false;
    },
    get summaryTotalAmount() {
      let rows = [];

      if (
        this.activeSummaryTab === 'main_category' ||
        this.activeSummaryTab === 'category' ||
        this.activeSummaryTab === 'parent_category'
      )
        rows = this.categoryRows;
      else if (this.activeSummaryTab === 'store') rows = this.storeRows;
      else if (this.activeSummaryTab === 'area') rows = this.areaRows;

      return rows.reduce((sum, r) => sum + (Number(r.amount) || 0), 0);
    },
    get summaryTotalAmountFormatted() {
      try {
        return `¥${this.summaryTotalAmount.toLocaleString('ja-JP')}`;
      } catch {
        return '¥0';
      }
    },
    deleteBtnVisible(record) {
      if (!record) return false;

      const expenseNo = String(record.expense_no ?? '').trim();

      return !expenseNo || !/^(ORD[-_]|R_ORD)/i.test(expenseNo);
    },

    // ========================================================
    //               BULK DELETE (IMPORTED FILE)
    // ========================================================
    isBulkDeleteOpen: false,

    bulkDelete: {
      loading: false,
      previewLoading: false,
      message: '',
      error: '',
      selectedMask: '',
      selectedFull: '',
      recordCount: null, // number | null (unknown)
      selectedMask: '',
      selectedFull: '',
    },
    isNonEmptyString(v) {
      return typeof v === 'string' && v.trim().length > 0;
    },

    findFileByMask(mask) {
      return (this.availableFileNames || []).find((f) => f?.mask === mask) || null;
    },
    autoSelectFirstValidFile() {
      const files = Array.isArray(this.availableFileNames) ? this.availableFileNames : [];

      // find first with usable full name
      const firstValid = files.find((f) => this.isNonEmptyString(f?.full) && this.isNonEmptyString(f?.mask));

      if (!firstValid) {
        // nothing to auto-select
        this.bulkDelete.selectedMask = '';
        this.bulkDelete.selectedFull = '';
        this.bulkDelete.recordCount = null;
        this.bulkDelete.message = window.langs('lang.label_c8646278');
        return;
      }

      // set selection
      this.bulkDelete.selectedMask = firstValid.mask;
      this.bulkDelete.selectedFull = firstValid.full;

      // trigger preview
      this.previewBulkDeleteCountByFull(firstValid.full);
    },

    openBulkDeleteModal() {
      // reset
      this.bulkDelete.loading = false;
      this.bulkDelete.previewLoading = false;
      this.bulkDelete.message = '';
      this.bulkDelete.error = '';
      this.bulkDelete.selectedMask = '';
      this.bulkDelete.selectedFull = '';
      this.bulkDelete.recordCount = null;

      // fetch file list (mask/full)
      this.loadExpensesFiles();

      this.isBulkDeleteOpen = true;

      this.$nextTick(() => {
        try {
          this.$refs.bulkDeleteSelect?.focus?.();
        } catch (_) {}
      });
    },

    closeBulkDeleteModal() {
      this.isBulkDeleteOpen = false;
    },

    // mask -> full resolver
    _resolveFullNameFromMask(mask) {
      const m = String(mask ?? '');
      const hit = (this.availableFileNames || []).find((x) => String(x?.mask ?? '') === m);
      return hit?.full ? String(hit.full) : '';
    },

    async onBulkDeleteSelect(mask) {
      this.bulkDelete.error = '';
      this.bulkDelete.message = '';
      this.bulkDelete.recordCount = null;

      const file = this.findFileByMask(mask);

      // if user cleared selection
      if (!this.isNonEmptyString(mask) || !file) {
        this.bulkDelete.selectedMask = '';
        this.bulkDelete.selectedFull = '';
        this.bulkDelete.message = window.langs('lang.select_file');
        return;
      }

      // full might be empty; skip
      if (!this.isNonEmptyString(file.full)) {
        this.bulkDelete.selectedFull = '';
        this.bulkDelete.message = window.langs('lang.label_a693a6d3');
        return;
      }

      this.bulkDelete.selectedFull = file.full;
      await this.previewBulkDeleteCountByFull(file.full);
    },

    async previewBulkDeleteCountByFull(fullName) {
      this.bulkDelete.previewLoading = true;
      this.bulkDelete.error = '';
      this.bulkDelete.message = window.langs('lang.label_8a144749');
      this.bulkDelete.recordCount = null;

      try {
        // call your existing loader but with a param (add this to backend if not yet)
        const params = {
          import_file_name: fullName, // ✅ add support in API
        };

        const res = await window.axios.get(`/api/backend/${tenant.tenant_name}/expense-bulk-delete/preview`, {
          params,
        });
        const total = Number(res.data.data) || 0;

        this.bulkDelete.recordCount = total;
        this.bulkDelete.message = total > 0 ? window.langs('lang.label_bea717f5') : window.langs('lang.label_feaaf90e');
      } catch (e) {
        console.error('previewBulkDeleteCountByFull failed:', e);
        this.bulkDelete.error = window.langs('lang.label_ca5c62f7');
      } finally {
        this.bulkDelete.previewLoading = false;
      }
    },

    async submitBulkDelete() {
      const tn = window.tenant?.tenant_name || (typeof tenant !== 'undefined' ? tenant.tenant_name : '');
      const full = String(this.bulkDelete.selectedFull || '');
      if (!tn || !full) return;

      // extra confirm via Swal
      const countText =
        this.bulkDelete.recordCount != null
          ? `${this.bulkDelete.recordCount.toLocaleString('ja-JP')} 件`
          : window.langs('lang.label_b861b3b3');

      const ok = await window.Swal?.fire?.({
        icon: 'warning',
        title: window.langs('lang.label_4064b969'),
        html: `
      <div style="text-align:left">
        <div><b>対象ファイル</b></div>
        <div style="font-family:ui-monospace, SFMono-Regular, Menlo, monospace; word-break:break-all;">
          ${this._escapeHtml(full)}
        </div>
        <hr/>
        <div><b>フィルタリング中の: ${this._escapeHtml(countText)}のレコードを削除しますか？ </b></div>
        <div style="margin-top:8px;color:#b91c1c;">
          この操作は取り消せません。
        </div>
      </div>
    `,
        showCancelButton: true,
        buttonsStyling: false,
        customClass: {
          confirmButton: window.Theme?.btnDanger || 'bg-red-600 text-white px-4 py-2 rounded-md',
          cancelButton: window.Theme?.btnGhost || 'bg-white text-gray-700 border border-gray-300 px-4 py-2 rounded-md',
        },
        confirmButtonText: window.langs('lang.label_41b30d31'),
        cancelButtonText: window.langs('lang.cancel'),
      });

      if (!ok?.isConfirmed) return;

      this.bulkDelete.loading = true;
      this.bulkDelete.error = '';
      this.bulkDelete.message = window.langs('lang.label_aaeb4393');

      try {
        // ✅ Suggested: POST /api/backend/{tenant}/expense/bulk-delete
        // body: { file_name: FULL }
        const res = await window.axios.post(`/api/backend/${tn}/expense-bulk-delete`, {
          import_file_name: full,
        });

        const msg = res?.data?.message || window.langs('lang.label_2759c102');
        this.bulkDelete.message = msg;

        await window.Swal?.fire?.({
          icon: 'success',
          title: window.langs('lang.label_30830320'),
          text: msg,
          confirmButtonText: 'はい',
        });

        // refresh UI
        await this.refreshAfterImport();
        await this.loadExpensesFiles();

        this.closeBulkDeleteModal();
      } catch (e) {
        console.error('[bulkDelete] submit failed:', e);
        this.bulkDelete.error = e?.response?.data?.message || window.langs('lang.label_21c8888b');
        this.bulkDelete.message = '';
      } finally {
        this.bulkDelete.loading = false;
      }
    },

    // small helper for Swal html safety
    _escapeHtml(s) {
      return String(s ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
    },
  };
}
