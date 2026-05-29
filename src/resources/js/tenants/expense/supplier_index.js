import '../bootstrap';
import { Japanese } from 'flatpickr/dist/l10n/ja.js';
import monthSelectPlugin from 'flatpickr/dist/plugins/monthSelect/index';

export function init() {}

// ---- Random pastel color generator (non repeating) ----
const usedColors = new Set();
function randomPastelColor() {
  let color;
  do {
    const h = Math.floor(Math.random() * 360);
    const s = 80;
    const l = 75;
    color = `hsl(${h}, ${s}%, ${l}%)`;
  } while (usedColors.has(color));
  usedColors.add(color);
  return color;
}

const sleep = (ms) => new Promise((resolve) => setTimeout(resolve, ms));

export default function product_expenses(props = {}) {
  const langs = props.langs || {};
  const visibility = props.visibility || {};
  const endpoints = props.endpoints || {};

  return {
    langs,
    visibility,
    topTab: 'list',

    // ----------------------------
    // Theme helpers used by Blade bindings
    // ----------------------------
    brandBg: props.brandBg || window?.theme?.bgClass || 'bg-emerald-600',
    brandText: props.brandText || window?.theme?.textOnBrand || 'text-white',

    // ----------------------------
    // State
    // ----------------------------
    _didInit: false,
    loading: false,
    error: '',

    metric: props.defaultMetric || 'total_with_tax',
    q: '',
    rows: [],

    meta: {
      page: 1,
      per_page: 20,
      total: 0,
      last_page: 1,
      from: null,
      to: null,
      sort_order: 'asc',
    },

    metrics: {
      all: { quantity: 0, lots: 0, accounted_total_price: 0, tax_amount: 0, total_with_tax: 0 },
      page: { quantity: 0, lots: 0, accounted_total_price: 0, tax_amount: 0, total_with_tax: 0 },
    },

    // Chart
    chart: null,
    _ro: null,
    _chartRecreateTimer: null,
    _chartRecreateTries: 0,

    // Filters
    filters: {
      from: props.from || '',
      to: props.to || '',
      category: props.category || '',
      sort_order: props.sort_order || 'asc',
    },
    top10Rows: [],
    top10Loading: false,
    top10Error: '',
    topN: 10,
    topNOptions: [10, 20, 50],
    // ✅ TopN pager (separate from list pager)
    topPage: 1,
    topPerPage: 10, // how many rows per TopN page
    topMeta: { page: 1, per_page: 10, total: 0, last_page: 1 },
    // ---- Slow network hints ----
    slow: false,
    top10Slow: false,
    _slowTimer: null,
    _topSlowTimer: null,
    topFetchVersion: 0, // increments to bust cache
    topCacheTab: 'list', // optional, for debugging

    // Pagination controls
    page: 1,
    perPageOptions: [10, 20, 50, 100, 'all'],
    perPage: props.per_page ?? 20,

    // ----------------------------
    // Category Tree
    // ----------------------------
    categoryTreeOpen: false,
    categoryTreeLoading: false,
    categoryTreeLoaded: false,
    categoryNodes: [],

    expandedCategoryKeys: new Set(),

    // cache
    _cache: new Map(),
    // Monthly trend (月次推移)
    monthly: {
      months: [], // ["2025-10","2025-11",...]
      series: [], // Apex series [{name:'123 ABC', data:[...]}]
    },
    monthlyChart: null,
    monthlyLoading: false,
    monthlyError: '',
    monthlySlow: false,
    _monthlySlowTimer: null,

    // ----------------------------
    // i18n
    // ----------------------------
    t(key, fallback) {
      return window.Lang?.[key] ?? langs?.[key] ?? fallback ?? key;
    },

    // ✅ called from Blade (ALL list only)
    async onPerPageChange() {
      // normalize perPage
      const v = this.perPage;
      this.perPage = String(v) === 'all' ? 'all' : Number(v) || 20;

      // reset list pager
      this.page = 1;

      // clear list cache (summary cache keys depend on page/per_page)
      this._cache.clear();

      // reload only ALL list
      await this.fetchSummary();

      // chart/rank not needed here
    },

    // ----------------------------
    // Helpers
    // ----------------------------
    _startSlow(kind = 'all') {
      const ms = 1200; // show slow hint after 1.2s
      if (kind === 'top') {
        this.top10Slow = false;
        if (this._topSlowTimer) clearTimeout(this._topSlowTimer);
        this._topSlowTimer = setTimeout(() => {
          if (this.top10Loading) this.top10Slow = true;
        }, ms);
        return;
      }

      this.slow = false;
      if (this._slowTimer) clearTimeout(this._slowTimer);
      this._slowTimer = setTimeout(() => {
        if (this.loading) this.slow = true;
      }, ms);
    },

    _stopSlow(kind = 'all') {
      if (kind === 'top') {
        if (this._topSlowTimer) clearTimeout(this._topSlowTimer);
        this._topSlowTimer = null;
        this.top10Slow = false;
        return;
      }

      if (this._slowTimer) clearTimeout(this._slowTimer);
      this._slowTimer = null;
      this.slow = false;
    },

    parseCategoryToken(token) {
      const s = String(token ?? '').trim();
      if (!s) return { type: 'none', id: '' };

      const mMain = s.match(/^MAIN_(\d+)$/i);
      if (mMain) return { type: 'main', id: mMain[1] };

      const mParent = s.match(/^P_(\d+)$/i);
      if (mParent) return { type: 'cat', id: mParent[1] };

      const mNum = s.match(/^(\d+)$/);
      if (mNum) return { type: 'cat', id: mNum[1] };

      // fallback: unknown
      return { type: 'unknown', id: s };
    },

    stripAnyPrefix(v) {
      const s = String(v ?? '').trim();
      if (!s) return '';
      const m = s.match(/^[A-Z]+_(\d+)$/i);
      if (m) return m[1];
      const n = s.match(/^(\d+)$/);
      return n ? n[1] : s;
    },

    money(v) {
      const n = Number(v ?? 0) || 0;
      if (this.metric === 'quantity' || this.metric === 'lots') return n.toLocaleString();
      return `¥${n.toLocaleString()}`;
    },

    get metricLabel() {
      switch (this.metric) {
        case 'total_with_tax':
          return window.langs('lang.label_d1009d09');
        case 'accounted_total_price':
          return window.langs('lang.label_63554120');
        case 'quantity':
          return window.langs('lang.label_0bf60b32');
        case 'lots':
          return window.langs('lang.label_fbfe696d');
        default:
          return '';
      }
    },

    get footerTotal() {
      const q = String(this.q || '').trim();
      if (q) return Number(this.filteredTotal || 0);

      // prefer page total, fallback to all total
      return Number(this.metrics?.page?.[this.metric] ?? this.metrics?.all?.[this.metric] ?? 0) || 0;
    },
    get footerAllTotal() {
      return Number(this.metrics?.all?.[this.metric] ?? 0) || 0;
    },

    get footerFilteredOrAllTotal() {
      const q = String(this.q || '').trim();
      return q ? Number(this.filteredTotal || 0) : this.footerAllTotal;
    },

    get top10FilteredRows() {
      const rows = Array.isArray(this.top10Rows) ? this.top10Rows : [];
      const q = String(this.q || '')
        .trim()
        .toLowerCase();
      if (!q) return rows;

      return rows.filter((r) => {
        const productId = String(r.product_product_id ?? '').toLowerCase();
        const productName = String(r.product_name ?? '').toLowerCase();
        const supplier = String(r.supplier_name ?? '').toLowerCase();
        const category = String(r.category_name_1 ?? '').toLowerCase();
        return productId.includes(q) || productName.includes(q) || supplier.includes(q) || category.includes(q);
      });
    },

    get top10Total() {
      const rows = Array.isArray(this.top10FilteredRows)
        ? this.top10FilteredRows
        : Array.isArray(this.top10Rows)
          ? this.top10Rows
          : [];

      const key = this.metric;
      let sum = 0;

      for (const r of rows) {
        sum += Number(r?.[key] ?? 0) || 0;
      }
      return sum;
    },

    get selectedCategoryLabel() {
      const tok = this.parseCategoryToken(this.filters.category);
      if (!tok.id) return '';

      const hit = (this.categoryNodes || []).find((n) => {
        if (tok.type === 'main') return n.type === 'main' && String(n.id) === String(tok.id);
        if (tok.type === 'cat') return n.type === 'cat' && String(n.id) === String(tok.id);
        return false;
      });

      return hit?.name || '';
    },

    get visibleCategoryNodes() {
      const nodes = Array.isArray(this.categoryNodes) ? this.categoryNodes : [];
      if (!nodes.length) return [];

      const out = [];
      const visible = new Set();

      for (const n of nodes) {
        if (!n?.key) continue;

        // root
        if (!n.parentKey) {
          out.push(n);
          visible.add(n.key);
          continue;
        }

        // show if parent is visible + expanded
        if (visible.has(n.parentKey) && this.expandedCategoryKeys.has(n.parentKey)) {
          out.push(n);
          visible.add(n.key);
        }
      }

      return out;
    },
    _recalcHasChildren(nodes) {
      const childCount = new Map();
      for (const n of nodes) {
        if (!n?.parentKey) continue;
        childCount.set(n.parentKey, (childCount.get(n.parentKey) || 0) + 1);
      }
      return nodes.map((n) => ({ ...n, hasChildren: (childCount.get(n.key) || 0) > 0 }));
    },

    // ----------------------------
    // Local search
    // ----------------------------
    get filteredRows() {
      const q = String(this.q || '')
        .trim()
        .toLowerCase();
      if (!q) return this.rows || [];

      return (this.rows || []).filter((r) => {
        const productId = String(r.product_product_id ?? '').toLowerCase();
        const productName = String(r.product_name ?? '').toLowerCase();
        const supplier = String(r.supplier_name ?? '').toLowerCase();
        const category = String(r.category_name_1 ?? '').toLowerCase();
        return productId.includes(q) || productName.includes(q) || supplier.includes(q) || category.includes(q);
      });
    },

    get filteredTotal() {
      const rows = this.filteredRows || [];
      const key = this.metric;

      let sum = 0;
      for (const r of rows) sum += Number(r?.[key] ?? 0) || 0;
      return sum;
    },

    // ----------------------------
    // Debounce
    // ----------------------------
    debounce(fn, ms) {
      let t = null;
      return (...args) => {
        clearTimeout(t);
        t = setTimeout(() => fn.apply(this, args), ms);
      };
    },

    // ----------------------------
    // Category tree (FIXED: unique keys for main vs category)
    // ----------------------------
    _extractCategoryPayload(res) {
      return res?.data?.data ?? res?.data ?? [];
    },

    _dedupeNodes(nodes) {
      const seen = new Set();
      const out = [];
      for (const n of nodes || []) {
        if (!n?.key) continue;
        if (seen.has(n.key)) continue;
        seen.add(n.key);
        out.push(n);
      }
      return out;
    },
    normalizeCategoryTree(payload) {
      const groups = Array.isArray(payload) ? payload : [];
      if (!groups.length) return [];

      const out = [];
      let seq = 0;

      const mainKeyOf = (id) => `main:${String(id)}`;
      const catKeyOf = (id) => `cat:${String(id)}`;

      const pushNode = ({
        id,
        name,
        depth,
        parentKey,
        hasChildren,
        selectable = true,
        type, // 'main' | 'cat'
        sort_order,
      }) => {
        if (id === undefined || id === null || id === '') return;

        out.push({
          id,
          name: String(name ?? ''),
          depth: Number(depth ?? 0),
          key: type === 'main' ? mainKeyOf(id) : catKeyOf(id),
          parentKey: parentKey ?? null,
          hasChildren: !!hasChildren,
          selectable: !!selectable,
          type,
          sort_order: sort_order ?? null,
          order: seq++, // preserve build order
        });
      };

      // accept multiple API shapes
      const getParents = (g) =>
        (Array.isArray(g?.parents) && g.parents) ||
        (Array.isArray(g?.parent) && g.parent) ||
        (Array.isArray(g?.relations?.parent) && g.relations.parent) ||
        [];

      const getChildren = (p) =>
        (Array.isArray(p?.children) && p.children) ||
        (Array.isArray(p?.child) && p.child) ||
        (Array.isArray(p?.relations?.child) && p.relations.child) ||
        (Array.isArray(p?.relations?.children) && p.relations.children) ||
        [];

      for (const g of groups) {
        const mainId = g?.product_main_category_id ?? null;
        const mainName = g?.product_main_category_name ?? null;
        const mainSort = g?.sort_order ?? null;

        // ✅ skip orphan groups entirely
        if (!mainId) continue;

        const parents = getParents(g);

        // main root
        pushNode({
          id: mainId,
          name: mainName,
          depth: 0,
          parentKey: null,
          hasChildren: parents.length > 0,
          selectable: true,
          type: 'main',
          sort_order: mainSort,
        });

        const mainKey = mainKeyOf(mainId);

        for (const p of parents) {
          const pid = p?.category_id;
          const pname = p?.category_name;
          const children = getChildren(p);

          pushNode({
            id: pid,
            name: pname,
            depth: 1,
            parentKey: mainKey,
            hasChildren: children.length > 0,
            selectable: true,
            type: 'cat',
          });

          const pKey = catKeyOf(pid);

          for (const c of children) {
            pushNode({
              id: c?.category_id,
              name: c?.category_name,
              depth: 2,
              parentKey: pKey,
              hasChildren: false,
              selectable: true,
              type: 'cat',
            });
          }
        }
      }

      return out;
    },

    makeCategoryToken(n) {
      if (!n?.selectable) return '';
      const id = String(n?.id ?? '').trim();
      if (!id) return '';

      // only numeric ids go to backend
      if (!/^\d+$/.test(id)) return '';

      // main root
      if (n.type === 'main') return `MAIN_${id}`;

      // category parent
      if (n.type === 'cat' && n.hasChildren) return `P_${id}`;

      return id;
    },

    selectCategoryNode(n) {
      const token = this.makeCategoryToken(n);
      if (!token) return;
      this.filters.category = token;
      this.categoryTreeOpen = false;
      this.page = 1;
      this.applyFiltersDebounced?.();
    },

    async ensureCategoryTreeLoaded() {
      if (this.categoryTreeLoaded || this.categoryTreeLoading) return;

      const http = window.axios || axios;

      this.categoryTreeLoading = true;
      this.error = '';

      try {
        const url = endpoints.categories;
        if (!url) throw new Error('categories endpoint missing');

        const res = await http.get(url);
        const payload = this._extractCategoryPayload(res);

        const nodes = this.normalizeCategoryTree(payload);
        const deduped = this._dedupeNodes(nodes);
        deduped.sort((a, b) => Number(a.order ?? 0) - Number(b.order ?? 0));

        const fixed = this._recalcHasChildren(deduped);
        this.categoryNodes = fixed;
        this.categoryTreeLoaded = true;

        // ✅ start collapsed, but auto-open only selected path (if any)
        this._openSelectedCategoryPath();
      } catch (e) {
        console.error('[product_expenses] category tree fetch failed:', e);
        this.error = e?.response?.data?.message || e?.message || this.t('unexpected_error', 'Unexpected error');
        this.categoryNodes = [];
        this.categoryTreeLoaded = false;
      } finally {
        this.categoryTreeLoading = false;
      }
    },
    _openSelectedCategoryPath() {
      const tok = this.parseCategoryToken(this.filters.category);

      // nothing selected -> keep collapsed
      if (!tok?.id) {
        this.expandedCategoryKeys = new Set();
        return;
      }

      // Build parent map: childKey -> parentKey
      const parentOf = new Map();
      for (const n of this.categoryNodes || []) {
        if (n?.key && n?.parentKey) parentOf.set(n.key, n.parentKey);
      }

      // Find the node key that corresponds to the selection
      let selectedKey = null;

      if (tok.type === 'main') {
        selectedKey = `main:${String(tok.id)}`;
      } else if (tok.type === 'cat') {
        // selected could be P_123 or leaf 456, both are "cat" nodes in the tree
        selectedKey = `cat:${String(tok.id)}`;
      }

      if (!selectedKey) {
        this.expandedCategoryKeys = new Set();
        return;
      }

      // Walk upward and expand all ancestors (so the selected is visible)
      const expand = new Set();
      let cur = selectedKey;

      // Expand parents, not necessarily the selected itself
      // (but expanding ancestors includes roots and category parents)
      while (parentOf.has(cur)) {
        const p = parentOf.get(cur);
        if (!p) break;
        expand.add(p);
        cur = p;
      }

      this.expandedCategoryKeys = expand;
    },

    toggleCategoryNode(n) {
      if (!n?.hasChildren) return;
      if (this.expandedCategoryKeys.has(n.key)) this.expandedCategoryKeys.delete(n.key);
      else this.expandedCategoryKeys.add(n.key);
      this.expandedCategoryKeys = new Set(this.expandedCategoryKeys);
    },

    expandAllCategories() {
      const keys = (this.categoryNodes || []).filter((n) => n.hasChildren).map((n) => n.key);
      this.expandedCategoryKeys = new Set(keys);
    },

    collapseAllCategories() {
      this.expandedCategoryKeys = new Set();
    },

    clearCategory() {
      this.filters.category = '';
      this.categoryTreeOpen = false;
      this.page = 1;
      this.applyFiltersDebounced?.();
    },

    // ----------------------------
    // Fetch summary
    // ----------------------------
    async fetchSummary() {
      const http = window.axios || axios;

      const cacheKey = JSON.stringify({
        from: this.filters.from || null,
        to: this.filters.to || null,
        category: this.filters.category || null,
        sort_order: this.filters.sort_order || 'asc',
        page: this.page,
        per_page: this.perPage,
      });

      if (this._cache.has(cacheKey)) {
        const cached = this._cache.get(cacheKey);
        this.rows = cached.rows || [];
        this.meta = cached.meta || this.meta;
        this.metrics = cached.metrics || this.metrics;
        return;
      }

      this.loading = true;
      this.error = '';
      this._startSlow('all');

      try {
        const url = endpoints.summary;
        if (!url) throw new Error('summary endpoint missing');
        const tok = this.parseCategoryToken(this.filters.category);
        const params = {
          from: this.filters.from || null,
          to: this.filters.to || null,
          category_type: tok.type === 'none' ? null : tok.type, // 'main' | 'cat'
          category_id: tok.id ? Number(tok.id) : null,
          category: this.filters.category || null, // optional debug
          sort_order: this.filters.sort_order || 'asc',
          page: this.page,
          per_page: this.perPage,
        };

        const res = await http.get(url, { params });

        const body = res?.data?.data ?? res?.data ?? {};
        const rows = Array.isArray(body?.rows) ? body.rows : [];
        const meta = body?.meta || {};
        const metrics = body?.metrics || {};

        const normRows = rows.map((r) => ({
          ...r,
          total_with_tax: Number(r?.total_with_tax ?? 0) || 0,
          accounted_total_price: Number(r?.accounted_total_price ?? 0) || 0,
          quantity: Number(r?.quantity ?? 0) || 0,
          lots: Number(r?.lots ?? 0) || 0,
          tax_amount: Number(r?.tax_amount ?? 0) || 0,
        }));

        this.rows = normRows;
        this.meta = { ...this.meta, ...meta };

        this.metrics = {
          all: { ...this.metrics.all, ...(metrics.all || {}) },
          page: { ...this.metrics.page, ...(metrics.page || {}) },
        };

        if (meta?.page != null) this.page = Number(meta.page) || 1;

        if (meta?.per_page != null && meta.per_page !== 'all') {
          this.perPage = Number(meta.per_page) || this.perPage;
        }
        if (meta?.per_page === 'all') this.perPage = 'all';

        this._cache.set(cacheKey, { rows: normRows, meta: this.meta, metrics: this.metrics });
      } catch (e) {
        console.error('[product_expenses] summary fetch failed:', e);
        this.error = e?.response?.data?.message || e?.message || this.t('unexpected_error', 'Unexpected error');
        this.rows = [];
        this.meta = { ...this.meta, total: 0, last_page: 1 };
        this.metrics = JSON.parse(JSON.stringify(this.metrics));
      } finally {
        this.loading = false;
        this._stopSlow('all');
      }
    },

    // ----------------------------
    // Pagination
    // ----------------------------
    canPrev() {
      return (Number(this.meta?.page ?? this.page) || 1) > 1;
    },

    canNext() {
      const p = Number(this.meta?.page ?? this.page) || 1;
      const lp = Number(this.meta?.last_page ?? 1) || 1;
      return p < lp;
    },

    async goToPage(p) {
      const lp = Number(this.meta?.last_page ?? 1) || 1;
      let next = Number(p) || 1;
      if (next < 1) next = 1;
      if (next > lp) next = lp;
      if (next === this.page) return;

      this.page = next;
      await this.applyFilters();
    },

    async nextPage() {
      if (!this.canNext()) return;
      await this.goToPage((Number(this.page) || 1) + 1);
    },

    async prevPage() {
      if (!this.canPrev()) return;
      await this.goToPage((Number(this.page) || 1) - 1);
    },

    async changePerPage(v) {
      const next = String(v) === 'all' ? 'all' : Number(v) || 20;
      this.perPage = next;
      this.page = 1;
      this._cache.clear();
      await this.applyFilters();
    },

    // ----------------------------
    // Chart
    // ----------------------------
    async _waitVisible(el, tries = 25) {
      for (let i = 0; i < tries; i++) {
        const w = el?.offsetWidth || 0;
        if (w > 10) return true;
        await sleep(40);
      }
      return false;
    },

    _buildBarOptions(categories, data, colors) {
      const isCount = this.metric === 'quantity' || this.metric === 'lots';

      return {
        chart: { type: 'bar', height: 320, toolbar: { show: false }, animations: { enabled: true } },
        series: [{ name: this.metricLabel, data }],
        colors,
        plotOptions: { bar: { horizontal: true, barHeight: '65%', borderRadius: 6 } },
        xaxis: {
          categories,
          labels: {
            formatter: (v) => {
              const n = Number(v) || 0;
              return isCount ? n.toLocaleString() : `¥${n.toLocaleString()}`;
            },
          },
        },
        tooltip: {
          y: {
            formatter: (v) => {
              const n = Number(v) || 0;
              return isCount ? n.toLocaleString() : `¥${n.toLocaleString()}`;
            },
          },
        },
        dataLabels: { enabled: false },
        grid: { strokeDashArray: 3 },
        noData: { text: this.t('no_data', window.langs('lang.label_fb650381')) },
      };
    },

    _scheduleChartRecreate() {
      this._chartRecreateTries = Number(this._chartRecreateTries || 0) + 1;
      if (this._chartRecreateTries > 3) return;

      if (this._chartRecreateTimer) clearTimeout(this._chartRecreateTimer);

      this._chartRecreateTimer = setTimeout(async () => {
        this._chartRecreateTimer = null;

        try {
          this.chart?.destroy?.();
        } catch (_) {}
        this.chart = null;

        await this.$nextTick();
        try {
          await this.renderOrUpdate();
        } catch (_) {}
      }, 80);
    },

    async renderOrUpdate() {
      const el = this.$refs.chart;
      if (!el) return;

      const ok = await this._waitVisible(el);
      if (!ok) return;

      const key = this.metric;
      const top = Array.isArray(this.top10Rows) ? this.top10Rows : [];
      const categories = top.map((r) => {
        const pid = r.product_product_id ?? '';
        const name = r.product_name ?? '';
        return name ? `${pid} ${name}` : String(pid);
      });

      const data = top.map((r) => Number(r?.[key] ?? 0) || 0);

      usedColors.clear();
      const colors = [randomPastelColor()];

      const hasData = data.some((v) => Number(v) !== 0);
      if (!hasData) {
        try {
          this.chart?.updateSeries?.([], true);
        } catch (_) {}
        return;
      }

      const opts = this._buildBarOptions(categories, data, colors);

      if (!this.chart) {
        this._chartRecreateTries = 0;
        this.chart = new ApexCharts(el, opts);
        await this.chart.render();

        if (!this._ro && window.ResizeObserver) {
          this._ro = new ResizeObserver(() => {
            try {
              this.chart?.resize?.();
            } catch (_) {}
          });
          this._ro.observe(el);
        }

        setTimeout(() => this.chart?.resize?.(), 0);
        return;
      }

      try {
        await this.chart.updateOptions(
          { xaxis: opts.xaxis, colors: opts.colors, tooltip: opts.tooltip, plotOptions: opts.plotOptions },
          false,
          true,
        );
        await this.chart.updateSeries(opts.series, true);
        setTimeout(() => this.chart?.resize?.(), 0);
      } catch (e) {
        console.warn('[product_expenses] update failed, scheduling recreate', e);
        this._scheduleChartRecreate();
      }
    },

    async redraw() {
      await this.$nextTick();
      await this.renderOrUpdate();
    },

    // ----------------------------
    // Actions used by Blade
    // ----------------------------
    async applyFilters() {
      // kick both requests, but keep each loading flag owned by its function
      const p1 = this.fetchSummary(); // controls this.loading
      const p2 = this.fetchTopN(); // controls this.top10Loading

      await Promise.allSettled([p1, p2]);

      // only render chart after Top data is ready
      await this.$nextTick();
      await this.renderOrUpdate();
    },

    resetFilters() {
      this.filters.from = '';
      this.filters.to = '';
      this.filters.category = '';
      this.filters.sort_order = 'asc';
      this.q = '';
      this.page = 1;
      this._cache.clear();
      this.applyFiltersDebounced?.();
    },

    // ----------------------------
    // Lifecycle
    // ----------------------------
    destroy() {
      if (this._chartRecreateTimer) clearTimeout(this._chartRecreateTimer);
      this._chartRecreateTimer = null;
      this._chartRecreateTries = 0;

      try {
        this._ro?.disconnect?.();
      } catch (_) {}
      this._ro = null;

      try {
        this.chart?.destroy?.();
      } catch (_) {}
      this.chart = null;
      try {
        this.monthlyChart?.destroy?.();
      } catch (_) {}
      this.monthlyChart = null;
    },

    async init() {
      if (this._didInit) return;
      this._didInit = true;

      this.applyFiltersDebounced = this.debounce(() => this.applyFilters(), 250);

      this.$watch('filters.from', () => {
        this.page = 1;
        this.applyFiltersDebounced?.();
      });
      this.$watch('filters.to', () => {
        this.page = 1;
        this.applyFiltersDebounced?.();
      });
      this.$watch('filters.sort_order', () => {
        this.page = 1;
        this._cache.clear();
        this.applyFiltersDebounced?.();
      });
      this.$watch('filters.category', () => {
        this.page = 1;
        // ✅ if tree already loaded, open only the selected chain
        if (this.categoryTreeLoaded) this._openSelectedCategoryPath();

        this.applyFiltersDebounced?.();
      });

      this.$watch('metric', async () => {
        // metric change affects ranking, so refetch top10
        this._cache.clear(); // optional: or only clear top10 keys if you prefer
        await this.fetchTopN();
        await this.$nextTick();
        await this.renderOrUpdate();
        // if monthly tab open, refresh monthly too
        if (this.topTab === 'monthly_graph') {
          await this.fetchMonthlyTrend({ force: true });
          await this.$nextTick();
          await this.renderMonthlyTrend();
        }
      });

      await this.ensureCategoryTreeLoaded();
      await this.applyFilters();
    },
    async fetchTopN({ tab = this.topTab, version = this.topFetchVersion, force = false } = {}) {
      const http = window.axios || axios;

      const topN = Number(this.topN) || 10;
      this.topPerPage = topN;

      const cacheKey = JSON.stringify({
        mode: 'topN',
        from: this.filters.from || null,
        to: this.filters.to || null,
        category: this.filters.category || null,
        metric: this.metric,
        top_n: topN,
        page: this.topPage,
        per_page: this.topPerPage,

        // ✅ include tab + version so graph click can refetch
        tab,
        version,
      });

      if (!force && this._cache.has(cacheKey)) {
        const cached = this._cache.get(cacheKey);
        this.top10Rows = cached.topRows || [];
        this.topMeta = cached.topMeta || this.topMeta;
        return;
      }

      this.top10Loading = true;
      this.top10Error = '';
      this._startSlow('top');

      try {
        const url = endpoints.summary;
        if (!url) throw new Error('summary endpoint missing');

        const tok = this.parseCategoryToken(this.filters.category);

        const params = {
          from: this.filters.from || null,
          to: this.filters.to || null,
          category_type: tok.type === 'none' ? null : tok.type,
          category_id: tok.id ? Number(tok.id) : null,

          top_n: topN,
          metric: this.metric,
          metric_order: 'desc',

          page: this.topPage,
          per_page: this.topPerPage,
        };

        const res = await http.get(url, { params });

        const body = res?.data?.data ?? res?.data ?? {};
        const rows = Array.isArray(body?.rows) ? body.rows : [];
        const meta = body?.meta || {};

        const normRows = rows.map((r) => ({
          ...r,
          total_with_tax: Number(r?.total_with_tax ?? 0) || 0,
          accounted_total_price: Number(r?.accounted_total_price ?? 0) || 0,
          quantity: Number(r?.quantity ?? 0) || 0,
          lots: Number(r?.lots ?? 0) || 0,
          tax_amount: Number(r?.tax_amount ?? 0) || 0,
        }));

        this.top10Rows = normRows;

        this.topMeta = {
          page: Number(meta.page ?? this.topPage) || 1,
          per_page: meta.per_page ?? this.topPerPage,
          total: Number(meta.total ?? 0) || 0,
          last_page: Number(meta.last_page ?? 1) || 1,
        };

        this.topPage = Number(this.topMeta.page) || 1;

        this._cache.set(cacheKey, { topRows: normRows, topMeta: this.topMeta });
      } catch (e) {
        console.error('[product_expenses] topN fetch failed:', e);
        this.top10Error = e?.response?.data?.message || e?.message || this.t('unexpected_error', 'Unexpected error');
        this.top10Rows = [];
        this.topMeta = { page: 1, per_page: this.topPerPage, total: 0, last_page: 1 };
        this.topPage = 1;
      } finally {
        this.top10Loading = false;
        this._stopSlow('top');
      }
    },
    async switchTopTab(tab) {
      this.topTab = tab;
      this.topPage = 1;

      if (tab === 'graph') {
        this.topFetchVersion++; // ✅ bust cache key
      }
      if (tab === 'monthly_graph') {
        await this.fetchMonthlyTrend({ force: true });
        await this.$nextTick();
        await this.renderMonthlyTrend();
        return;
      }

      await this.fetchTopN({ tab: this.topTab, version: this.topFetchVersion });
      await this.$nextTick();
      await this.renderOrUpdate();
    },

    async onTopNChange() {
      const n = Number(this.topN) || 10;
      this.topN = n;

      // ✅ reset Top pager only
      this.topPage = 1;
      this.topPerPage = n;
      this.topFetchVersion++; // ✅ force refresh (optional)

      // clear only top cache
      for (const k of this._cache.keys()) {
        try {
          const o = JSON.parse(k);
          if (o?.mode === 'topN') this._cache.delete(k);
        } catch (_) {}
      }

      await this.fetchTopN();
      await this.$nextTick();
      await this.renderOrUpdate();
    },

    async fetchTopN(tab, version) {
      const http = window.axios || axios;

      const topN = Number(this.topN) || 10;

      // ✅ keep TopN pager aligned (simple mode: per_page == topN)
      this.topPerPage = topN;

      const cacheKey = JSON.stringify({
        mode: 'topN',
        from: this.filters.from || null,
        to: this.filters.to || null,
        category: this.filters.category || null,
        metric: this.metric,
        top_n: topN,
        page: this.topPage,
        per_page: this.topPerPage,
        tab: tab,
        version: version,
      });

      if (this._cache.has(cacheKey)) {
        const cached = this._cache.get(cacheKey);
        this.top10Rows = cached.topRows || [];
        this.topMeta = cached.topMeta || this.topMeta;
        return;
      }

      this.top10Loading = true;
      this.top10Error = '';

      try {
        const url = endpoints.summary;
        if (!url) throw new Error('summary endpoint missing');

        const tok = this.parseCategoryToken(this.filters.category);

        const params = {
          from: this.filters.from || null,
          to: this.filters.to || null,
          category_type: tok.type === 'none' ? null : tok.type,
          category_id: tok.id ? Number(tok.id) : null,

          // ✅ Rank mode
          top_n: topN,
          metric: this.metric,
          metric_order: 'desc',

          // ✅ TopN paging (separate)
          page: this.topPage,
          per_page: this.topPerPage,
        };

        const res = await http.get(url, { params });

        const body = res?.data?.data ?? res?.data ?? {};
        const rows = Array.isArray(body?.rows) ? body.rows : [];
        const meta = body?.meta || {};

        const normRows = rows.map((r) => ({
          ...r,
          total_with_tax: Number(r?.total_with_tax ?? 0) || 0,
          accounted_total_price: Number(r?.accounted_total_price ?? 0) || 0,
          quantity: Number(r?.quantity ?? 0) || 0,
          lots: Number(r?.lots ?? 0) || 0,
          tax_amount: Number(r?.tax_amount ?? 0) || 0,
        }));

        this.top10Rows = normRows;

        // ✅ store Top meta (separate)
        this.topMeta = {
          page: Number(meta.page ?? this.topPage) || 1,
          per_page: meta.per_page ?? this.topPerPage,
          total: Number(meta.total ?? 0) || 0,
          last_page: Number(meta.last_page ?? 1) || 1,
        };

        // keep local sync
        this.topPage = Number(this.topMeta.page) || 1;

        this._cache.set(cacheKey, { topRows: normRows, topMeta: this.topMeta });
      } catch (e) {
        console.error('[product_expenses] topN fetch failed:', e);
        this.top10Error = e?.response?.data?.message || e?.message || this.t('unexpected_error', 'Unexpected error');
        this.top10Rows = [];
        this.topMeta = { page: 1, per_page: this.topPerPage, total: 0, last_page: 1 };
        this.topPage = 1;
      } finally {
        this.top10Loading = false;
      }
    },
    canTopPrev() {
      return (Number(this.topMeta?.page ?? this.topPage) || 1) > 1;
    },

    canTopNext() {
      const p = Number(this.topMeta?.page ?? this.topPage) || 1;
      const lp = Number(this.topMeta?.last_page ?? 1) || 1;
      return p < lp;
    },

    async goToTopPage(p) {
      const lp = Number(this.topMeta?.last_page ?? 1) || 1;
      let next = Number(p) || 1;
      if (next < 1) next = 1;
      if (next > lp) next = lp;
      if (next === this.topPage) return;

      this.topPage = next;
      await this.fetchTopN(); // only TopN
      await this.$nextTick();
      await this.renderOrUpdate();
    },

    async topNextPage() {
      if (!this.canTopNext()) return;
      await this.goToTopPage((Number(this.topPage) || 1) + 1);
    },

    async topPrevPage() {
      if (!this.canTopPrev()) return;
      await this.goToTopPage((Number(this.topPage) || 1) - 1);
    },
    async fetchMonthlyTrend({ force = false } = {}) {
      const http = window.axios || axios;

      const cacheKey = JSON.stringify({
        mode: 'monthly_trend',
        from: this.filters.from || null,
        to: this.filters.to || null,
        category: this.filters.category || null,
        metric: this.metric,
        version: this.topFetchVersion, // bust if needed
      });

      if (!force && this._cache.has(cacheKey)) {
        const cached = this._cache.get(cacheKey);
        this.monthly = cached.monthly || this.monthly;
        return;
      }

      this.monthlyLoading = true;
      this.monthlyError = '';

      // slow hint
      this.monthlySlow = false;
      if (this._monthlySlowTimer) clearTimeout(this._monthlySlowTimer);
      this._monthlySlowTimer = setTimeout(() => {
        if (this.monthlyLoading) this.monthlySlow = true;
      }, 1200);

      try {
        const url = this.endpoints?.monthly_trend || (this.endpoints?.monthly_trend ?? null);
        // NOTE: your endpoints object is inside props -> you already store `endpoints` in closure
        // so use `endpoints.monthly_trend` instead:
        const endpoint = typeof endpoints !== 'undefined' ? endpoints.monthly_trend : this.endpoints?.monthly_trend;

        if (!endpoint) throw new Error('monthly_trend endpoint missing');

        const tok = this.parseCategoryToken(this.filters.category);

        const params = {
          from: this.filters.from || null,
          to: this.filters.to || null,
          category_type: tok.type === 'none' ? null : tok.type,
          category_id: tok.id ? Number(tok.id) : null,

          metric: this.metric, // total_with_tax / accounted_total_price / quantity / lots / tax_amount
          // optional: top_n: 10, if your API supports limiting series count
          top_n: Number(this.topN) || 10,
        };

        const res = await http.get(endpoint, { params });

        // Expected shape example:
        // { months: ["2025-09","2025-10"], series: [{name:"123 AAA", data:[10,20]}] }
        const body = res?.data?.data ?? res?.data ?? {};
        const months = Array.isArray(body?.months) ? body.months : [];
        const rawSeries = Array.isArray(body?.series) ? body.series : [];

        const series = rawSeries.map((s, idx) => {
          const pid = s?.product_id ?? s?.productId ?? '';
          const pname = s?.product_name ?? s?.productName ?? '';
          const label = pname ? `${pid} ${pname}` : pid ? String(pid) : `series-${idx + 1}`;

          return {
            name: label,
            data: Array.isArray(s?.data) ? s.data.map((v) => Number(v ?? 0) || 0) : [],
          };
        });

        this.monthly = { months, series };

        this._cache.set(cacheKey, { monthly: this.monthly });
      } catch (e) {
        console.error('[product_expenses] monthly trend fetch failed:', e);
        this.monthlyError = e?.response?.data?.message || e?.message || this.t('unexpected_error', 'Unexpected error');
        this.monthly = { months: [], series: [] };
      } finally {
        this.monthlyLoading = false;
        if (this._monthlySlowTimer) clearTimeout(this._monthlySlowTimer);
        this._monthlySlowTimer = null;
        this.monthlySlow = false;
      }
    },

    _buildMonthlyLineOptions(months, series) {
      const isCount = this.metric === 'quantity' || this.metric === 'lots';

      return {
        chart: { type: 'line', height: 320, toolbar: { show: false }, animations: { enabled: true } },
        series,
        stroke: { width: 3, curve: 'smooth' },
        markers: { size: 2 },
        xaxis: { categories: months },
        yaxis: {
          labels: {
            formatter: (v) => {
              const n = Number(v) || 0;
              return isCount ? n.toLocaleString() : `¥${n.toLocaleString()}`;
            },
          },
        },
        tooltip: {
          y: {
            formatter: (v) => {
              const n = Number(v) || 0;
              return isCount ? n.toLocaleString() : `¥${n.toLocaleString()}`;
            },
          },
        },
        dataLabels: { enabled: false },
        grid: { strokeDashArray: 3 },
        noData: { text: this.t('no_data', window.langs('lang.label_fb650381')) },
      };
    },

    async renderMonthlyTrend() {
      const el = this.$refs.monthlyChart;
      if (!el) return;

      const ok = await this._waitVisible(el);
      if (!ok) return;

      const months = Array.isArray(this.monthly?.months) ? this.monthly.months : [];
      const series = Array.isArray(this.monthly?.series) ? this.monthly.series : [];

      const hasData =
        months.length &&
        series.length &&
        series.some((s) => Array.isArray(s?.data) && s.data.some((v) => Number(v) !== 0));

      if (!hasData) {
        try {
          this.monthlyChart?.updateSeries?.([], true);
        } catch (_) {}
        return;
      }

      const opts = this._buildMonthlyLineOptions(months, series);

      if (!this.monthlyChart) {
        this.monthlyChart = new ApexCharts(el, opts);
        await this.monthlyChart.render();

        if (!this._monthlyRo && window.ResizeObserver) {
          this._monthlyRo = new ResizeObserver(() => {
            try {
              this.monthlyChart?.resize?.();
            } catch (_) {}
          });
          this._monthlyRo.observe(el);
        }

        setTimeout(() => this.monthlyChart?.resize?.(), 0);
        return;
      }

      await this.monthlyChart.updateOptions(
        { xaxis: opts.xaxis, yaxis: opts.yaxis, tooltip: opts.tooltip },
        false,
        true,
      );
      await this.monthlyChart.updateSeries(series, true);
      setTimeout(() => this.monthlyChart?.resize?.(), 0);
    },
  };
}
