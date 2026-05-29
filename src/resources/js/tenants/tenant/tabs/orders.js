export default async function ({ $alpine, axios, Swal, tenant, sleep, toNullOrInt, progress }) {
  const http = axios || window.axios;
  const tn = tenant?.tenant_name || window.tenant?.tenant_name;

  // ---------- ensure reactive fields exist ----------
  $alpine.form ??= {};
  Object.assign($alpine.form, {
    status_id: $alpine.form.status_id ?? null,

    order_table_list: Array.isArray($alpine.form.order_table_list) ? $alpine.form.order_table_list : [],
    product_table_list: Array.isArray($alpine.form.product_table_list) ? $alpine.form.product_table_list : [],

    invoice_template: $alpine.form.invoice_template ?? null,

    category_id: Array.isArray($alpine.form.category_id) ? $alpine.form.category_id : [],
    template_name: Array.isArray($alpine.form.template_name) ? $alpine.form.template_name : [],

    // --- 新UI：1雛形⇄多カテゴリ
    selected_template_index: $alpine.form.selected_template_index ?? null, // $alpine.templates のキー
    selected_category_ids: Array.isArray($alpine.form.selected_category_ids) ? $alpine.form.selected_category_ids : [],
    data_register_end_days: $alpine.form.data_register_end_days ?? 7,
    final_approval_days: $alpine.form.final_approval_days ?? 14,

    // Default Sidebar Open
    default_sidebar_open: !!$alpine.form.default_sidebar_open,
  });

  $alpine.formErrors ??= {};
  $alpine.statuses ??= [];
  $alpine.availableStatuses ??= {};
  $alpine.availableOrder ??= {};
  $alpine.availableOrderVisibility ??= {};

  $alpine.orderWidgetList ??= {};
  $alpine.form.order_widget_list ??= [];
  $alpine.form.home_widget_list ??= [];
  $alpine.metrics ??= {};
  $alpine.originalMetrics ??= [];
  $alpine.form.home_chart_list ??= [];

  $alpine.templates ??= {}; // id -> name (for invoice / category-template pairing)
  $alpine.categories ??= {}; // id -> name (for template/category)
  $alpine.categoriesList ??= []; // [{id, name, path, depth}] 新UIリスト用
  $alpine.categoryQuery ??= '';
  $alpine.isLoading ??= false;
  $alpine.mermaidRendering ??= false;
  $alpine.gqMermaidRendering ??= false;

  // ---------- helpers ----------
  const statusName = (id) => {
    if (id == null || id === '') return window.langs('lang.label_c5d5959a');
    const hit = Array.isArray($alpine.statuses)
      ? $alpine.statuses.find((s) => Number(s.status_id) === Number(id))
      : null;
    return hit?.status ?? `ID:${id}`;
  };

  function buildMermaidTextFrom(templateSrc) {
    const esc = (s) =>
      String(s ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;');

    const replacements = {
      ':orderDefault': statusName($alpine.form?.status_id),
    };

    const pattern = /:(orderDefault)\b/g;

    const src = String(templateSrc || '').replace(pattern, (_, k) => esc(replacements[':' + k] ?? ''));
    return src;
  }
  // === zoom/pan state ===
  $alpine.zoom ??= {
    mermaid: { scale: 1, x: 0, y: 0, dragging: false, startX: 0, startY: 0 },
    gqMermaid: { scale: 1, x: 0, y: 0, dragging: false, startX: 0, startY: 0 },
  };

  // 現在のズーム値を svg に反映
  function applyTransform(key) {
    const host = $alpine.$refs?.[key];
    if (!host) return;
    const svg = host.querySelector('svg');
    if (!svg) return;

    const z = $alpine.zoom[key] ?? { scale: 1, x: 0, y: 0 };
    // Mermaid既定の width/height を除去して CSS で伸縮
    svg.removeAttribute('width');
    svg.removeAttribute('height');
    svg.style.width = '100%';
    svg.style.height = 'auto';
    svg.style.transformOrigin = '0 0';
    svg.style.transform = `translate(${z.x}px, ${z.y}px) scale(${z.scale})`;
    // カーソル表示
    svg.style.cursor = z.dragging ? 'grabbing' : 'grab';
  }

  // フィット計算（コンテナサイズと viewBox から算出）
  function computeFitScale(key) {
    const container =
      key === 'mermaid'
        ? $alpine.$refs.mermaidContainer
        : $alpine.$refs.gqMermaidContainer || $alpine.$refs.mermaidContainer;

    const host = $alpine.$refs?.[key];
    const svg = host?.querySelector('svg');
    if (!container || !svg) return 1;

    // viewBox 取得（無ければ bbox 推定）
    let vb = svg.getAttribute('viewBox');
    let w, h;
    if (vb) {
      const [, , vbw, vbh] = vb.split(/\s+/).map(Number);
      w = vbw;
      h = vbh;
    } else {
      const box = svg.getBBox?.();
      w = box?.width || 1200;
      h = box?.height || 600;
    }

    const pad = 0.92; // 余白
    const scaleX = container.clientWidth / w;
    const scaleY = container.clientHeight / h;
    return Math.max(0.2, Math.min(4, Math.min(scaleX, scaleY) * pad));
  }

  // API: 操作関数
  $alpine.zoomIn = (key) => {
    const z = $alpine.zoom[key];
    if (!z) return;
    z.scale = Math.min(4, z.scale * 1.2);
    applyTransform(key);
  };
  $alpine.zoomOut = (key) => {
    const z = $alpine.zoom[key];
    if (!z) return;
    z.scale = Math.max(0.2, z.scale / 1.2);
    applyTransform(key);
  };
  $alpine.zoomReset = (key) => {
    const z = $alpine.zoom[key];
    if (!z) return;
    z.scale = 1;
    z.x = 0;
    z.y = 0;
    applyTransform(key);
  };
  $alpine.zoomFit = (key) => {
    const z = $alpine.zoom[key];
    if (!z) return;
    z.scale = computeFitScale(key);
    z.x = 0;
    z.y = 0;
    applyTransform(key);
  };

  // ホイールズーム（マウス位置を基準に寄せる簡易版）
  $alpine.onWheel = (key, e) => {
    e.preventDefault();
    const z = $alpine.zoom[key];
    if (!z) return;
    const delta = -e.deltaY; // 上で拡大
    const factor = delta > 0 ? 1.1 : 0.9;
    const prev = z.scale;
    z.scale = Math.min(4, Math.max(0.2, z.scale * factor));

    // マウス点をできるだけ維持するように平行移動
    const host = $alpine.$refs?.[key];
    const rect = host?.getBoundingClientRect();
    if (rect) {
      const mx = e.clientX - rect.left - z.x;
      const my = e.clientY - rect.top - z.y;
      const k = z.scale / prev - 1;
      z.x -= mx * k;
      z.y -= my * k;
    }
    applyTransform(key);
  };

  // ドラッグでパン
  $alpine.onPointerDown = (key, e) => {
    const z = $alpine.zoom[key];
    if (!z) return;
    const host = $alpine.$refs?.[key];
    const svg = host?.querySelector('svg');
    if (!svg) return;

    z.dragging = true;
    z.startX = e.clientX - z.x;
    z.startY = e.clientY - z.y;
    svg.setPointerCapture?.(e.pointerId);

    const move = (ev) => {
      if (!z.dragging) return;
      z.x = ev.clientX - z.startX;
      z.y = ev.clientY - z.startY;
      applyTransform(key);
    };
    const up = (ev) => {
      z.dragging = false;
      svg.releasePointerCapture?.(e.pointerId);
      window.removeEventListener('pointermove', move);
      window.removeEventListener('pointerup', up);
      applyTransform(key);
    };
    window.addEventListener('pointermove', move);
    window.addEventListener('pointerup', up);
  };

  // ★ Mermaid描画後にフィット＆反映（既存の renderMermaidTo を少し拡張）
  async function renderMermaidTo(refKey, templateSrc, id = 'status-graph', flagKey = 'mermaidRendering') {
    if (!$alpine.$refs?.[refKey] || !window.mermaid || !templateSrc) return;
    $alpine[flagKey] = true;
    try {
      const svg = await window.mermaid.render(id, buildMermaidTextFrom(templateSrc));
      if ($alpine.$refs[refKey]) {
        $alpine.$refs[refKey].innerHTML = svg.svg || svg;

        const z = $alpine.zoom[refKey];
        // 🟢 First render: use the predefined zoom (e.g., scale 2 = 200%)
        if (z && !z._inited) {
          applyTransform(refKey);
          z._inited = true;
        } else {
          applyTransform(refKey);
        }
      }
    } catch (e) {
      console.error(e);
      if ($alpine.$refs[refKey]) $alpine.$refs[refKey].textContent = 'Mermaid rendering failed.';
    } finally {
      $alpine[flagKey] = false;
    }
  }

  // UPDATED: keep backward-compatible function name for the first graph
  // window.mermaidNotiGraph is set by TenantController via header_js_variables
  async function renderMermaid() {
    return renderMermaidTo('mermaid', window.mermaidNotiGraph, 'status-graph', 'mermaidRendering');
  }

  // Second graph (spec/flow) uses window.mermaidNotiSpecGraph
  async function renderMermaidGq() {
    return renderMermaidTo('gqMermaid', window.mermaidNotiSpecGraph, 'gq-graph', 'gqMermaidRendering');
  }

  // ---------- API: order defines (labels + visibilities) ----------
  // Helper: normalize value to bilingual object
  const toBilingual = (v) => {
    if (typeof v === 'object' && v !== null && ('ja' in v || 'en' in v)) {
      return { ja: v.ja || '', en: v.en || '' };
    }
    // Legacy string format - treat as Japanese
    return { ja: String(v || ''), en: '' };
  };

  async function loadOrderDefines() {
    $alpine.isLoading = true;
    try {
      progress?.(18, window.langs('lang.label_bf9eafed'));
      const { data } = await http.get(`/api/backend/${tn}/tenant/1/langs`);
      const defines = data?.data || {};
      const rawSection = defines?.order || {};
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

      $alpine.availableOrder = labels;
      $alpine.availableOrderVisibility = visibility;
      progress?.(24, window.langs('lang.label_9b190bb3'));
    } finally {
      $alpine.isLoading = false;
    }
  }

  async function updateDefines(
    section = 'order',
    obj = $alpine.availableOrder,
    visibility = $alpine.availableOrderVisibility,
  ) {
    $alpine.isLoading = true;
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
      await Swal.fire(window.langs('lang.label_5cd7afcf'), window.langs('lang.label_291efa41'), 'success');
      await loadOrderDefines();
    } catch (err) {
      handle422(err, window.langs('lang.label_26fdd561'));
    } finally {
      $alpine.isLoading = false;
    }
  }

  // ---------- API: statuses & current selection ----------
  async function loadProductStatuses() {
    $alpine.isLoading = true;
    try {
      progress?.(28, window.langs('lang.label_abc05857'));
      // 1) list of statuses (paged)
      const all = [];
      let page = 1,
        last = 1;
      do {
        const { data } = await http.get(`/api/backend/${tn}/statuses`, {
          params: { page, status_type: window.langs('lang.label_e8e5b702') },
        });
        const payload = data?.data || {};
        const rows = payload?.data || [];
        if (page === 1) last = payload?.last_page ?? 1;
        all.push(...rows);

        // Smooth progress across pages: 28% → 48%
        const pct = 28 + Math.min(20, (page / Math.max(1, last)) * 20);
        progress?.(
          pct,
          window.langs('tab_order.fetching_status_list').replace(':current', page).replace(':total', last),
        );
        page++;
      } while (page <= last);

      $alpine.statuses = all.map((s) => ({ status_id: Number(s?.status_id), status: s?.status || '' }));
      $alpine.availableStatuses = all.reduce((acc, s) => {
        acc[Number(s.status_id)] = s.status || '';
        return acc;
      }, {});
      progress?.(50, `${window.langs('lang.entity_statuses')} ${all.length} ${window.langs('lang.loaded_items')}`);

      // 2) current settings
      progress?.(54, window.langs('lang.label_edc468fe'));
      const { data } = await http.get(`/api/backend/${tn}/tenants/${tn}/order_status`);
      const cur = data?.data || {};

      // table label maps (index -> label)
      const toMap = (val) => {
        if (Array.isArray(val)) return val.reduce((acc, label, idx) => ((acc[idx] = label), acc), {});
        return val || {};
      };
      $alpine.orderTableList = toMap(cur.order_table_list);
      $alpine.orderProductTableList = toMap(cur.order_product_table_list);
      $alpine.productTableList = toMap(cur.product_table_list);
      $alpine.orderExportList = toMap(cur.order_export_list);

      // Helper to remap IDs by label if index shifted
      const remap = (defined, currentMap) => {
        if (!Array.isArray(defined)) return [];
        return defined.map((item) => {
          const id = typeof item === 'object' && item !== null ? Number(item.id) : Number(item);
          const label = typeof item === 'object' && item !== null ? item.label : null;

          // If current index matches label, or no label to match, keep ID
          if (!label || currentMap[id] === label) return id;

          // Search for correct index by label
          const found = Object.entries(currentMap).find(([_, l]) => l === label);
          if (found) {
            console.warn(`Remapped ${label} from index ${id} to ${found[0]}`);
            return Number(found[0]);
          }
          return id;
        });
      };

      // selected index arrays
      $alpine.form.order_table_list = remap(cur.order_table_list_defined, $alpine.orderTableList);
      $alpine.form.order_export_list = remap(cur.order_export_list_defined, $alpine.orderExportList);
      $alpine.form.order_product_table_list = remap(
        cur.order_product_table_list_defined,
        $alpine.orderProductTableList,
      );
      $alpine.form.product_table_list = remap(cur.product_table_list_defined, $alpine.productTableList);

      $alpine.form.invoice_template = cur.invoice_template_id ?? null;

      progress?.(60, window.langs('lang.label_ef35cd51'));
      // Mermaid is rendered once after all init completes (see $nextTick below)
    } catch (err) {
      console.error('loadProductStatuses failed', err);
      $alpine.statuses = [];
    } finally {
      $alpine.isLoading = false;
    }
  }

  async function updateStatusWithSelection() {
    const p = {
      // --- NEW: ongoing states ---

      order_table_list: Array.isArray($alpine.form.order_table_list) ? $alpine.form.order_table_list : null,
      order_product_table_list: Array.isArray($alpine.form.order_product_table_list)
        ? $alpine.form.order_product_table_list
        : null,
      product_table_list: Array.isArray($alpine.form.product_table_list) ? $alpine.form.product_table_list : null,
      order_export_list: Array.isArray($alpine.form.order_export_list) ? $alpine.form.order_export_list : null,

      invoice_template: $alpine.form.invoice_template,
    };

    try {
      await http.post(`/api/backend/${tn}/tenants/${tn}/order_status/status`, p);
      await Swal.fire(window.langs('lang.label_5cd7afcf'), window.langs('lang.label_907074e0'), 'success');
      queueMicrotask(renderMermaid);
    } catch (err) {
      handle422(err, window.langs('lang.label_26fdd561'));
    }
  }

  // ---------- API: widgets ----------
  async function getWidgetDatas() {
    try {
      progress?.(62, window.langs('lang.label_fa7a1dee'));
      const { data } = await http.get(`/api/backend/${tn}/widgets`);
      const list = data?.data || [];
      $alpine.orderWidgetList = list.reduce((acc, item, idx) => ((acc[idx] = item.label), acc), {});
      progress?.(66, window.langs('lang.label_01970b76'));
      await getSelectedWidget('ORDER');
      await getSelectedWidget('HOME');
      progress?.(68, window.langs('lang.label_087a361d'));
    } catch (err) {
      console.error('getWidgetDatas failed', err);
    }
  }

  async function getSelectedWidget(type) {
    try {
      const { data } = await http.get(`/api/backend/${tn}/widget`, { params: { widget_type: type } });
      const selectedLabels = data?.data || [];
      const idxs = Object.entries($alpine.orderWidgetList)
        .filter(([, label]) => selectedLabels.includes(label))
        .map(([idx]) => Number(idx));
      if (type === 'ORDER') $alpine.form.order_widget_list = idxs;
      if (type === 'HOME') $alpine.form.home_widget_list = idxs;
    } catch (err) {
      console.error('getSelectedWidget failed', err);
    }
  }

  async function updateWidget(widget_type) {
    try {
      const fd = new FormData();
      fd.append('_method', 'PUT');
      fd.append('widget_type', widget_type);

      const selected = widget_type === 'ORDER' ? $alpine.form.order_widget_list : $alpine.form.home_widget_list;
      (selected || []).map((i) => $alpine.orderWidgetList[i]).forEach((label) => fd.append('widget_name[]', label));

      await http.post(`/api/backend/${tn}/widgets/1`, fd);
      await Swal.fire(window.langs('lang.label_5cd7afcf'), window.langs('lang.label_3a2bf37a'), 'success');
    } catch (err) {
      handle422(err, window.langs('lang.label_f8b79833'));
    }
  }

  // ---------- API: charts/metrics (HOME) ----------
  async function getMetrics() {
    try {
      progress?.(70, window.langs('lang.label_529d9612'));
      const { data } = await http.get(`/api/backend/${tn}/tenants/${tn}/metrics`);
      const arr = data?.data || [];
      $alpine.originalMetrics = arr;
      $alpine.metrics = arr.reduce((acc, item, idx) => ((acc[idx] = item.label), acc), {});
      progress?.(73, window.langs('lang.label_71eab708'));
    } catch (e) {
      console.error('getMetrics failed', e);
    }
  }

  async function getSelectedMetrics() {
    try {
      const { data } = await http.get(`/api/backend/${tn}/tenants/${tn}/selected_metric`);
      const selected = data?.data || [];
      $alpine.form.home_chart_list = selected.map((sel) =>
        $alpine.originalMetrics.findIndex((m) => m.keys === sel.keys),
      );
      progress?.(76, window.langs('lang.label_5ea7cf1e'));
    } catch (e) {
      console.error('getSelectedMetrics failed', e);
    }
  }

  async function updateChart() {
    try {
      const fd = new FormData();
      fd.append('_method', 'PUT');
      ($alpine.form.home_chart_list || [])
        .map((i) => $alpine.metrics[i])
        .forEach((label) => fd.append('chart_name[]', label));

      await http.post(`/api/backend/${tn}/tenants/${tn}/metrics`, fd);
      await Swal.fire(window.langs('lang.label_5cd7afcf'), window.langs('lang.label_d55bcefd'), 'success');
    } catch (err) {
      handle422(err, window.langs('lang.label_195da7ec'));
    }
  }

  // ---------- API: categories & templates ----------
  // Assumes normalizeListResponse(res) is in scope (yours above)

  async function fetchAllCategories() {
    $alpine.isLoading = true;

    // You can swap these defaults if your env names differ
    const client = typeof http !== 'undefined' ? http : (window.axios ?? null);
    if (!client) {
      console.error('fetchAllCategories: no HTTP client found (expected `http` or `window.axios`).');
      $alpine.isLoading = false;
      return;
    }
    if (typeof tn === 'undefined' || !tn) {
      console.error('fetchAllCategories: tenant name `tn` is missing.');
      $alpine.isLoading = false;
      return;
    }

    try {
      progress?.(78, window.langs('lang.label_52e794fc'));

      const perPage = 'all'; // server-friendly chunk size
      let page = 1;
      let last = 1;
      const all = [];

      // First page (sets pagination baseline)
      {
        const res = await client.get(`/api/backend/${tn}/categories`, {
          params: { page, per_page: perPage, sort_by: 'category_id', sort_order: 'asc', visibility_flag: true },
        });
        const { items, last_page } = normalizeListResponse(res);
        all.push(...(items || []));
        last = Number(last_page || 1);
      }

      // Remaining pages (if any)
      // while (++page <= last) {
      //   const res = await client.get(`/api/backend/${tn}/categories`, {
      //     params: { page, per_page: perPage, sort_by: 'category_id', sort_order: 'asc' },
      //   });
      //   const { items } = normalizeListResponse(res);
      //   all.push(...(items || []));
      //   // Optional: mid-progress nudge
      //   if (last > 1) {
      //     const pct = 78 + Math.min(3 + Math.floor((page / last) * 10), 10); // 78→88 range-ish
      //     progress?.(pct, window.langs('tab_order.collecting_categories').replace(':count', all.length));
      //   }
      // }

      // Keep only categories without any relations (no parent, no child, no relations)
      // const noRelations = (all || []).filter((cat) => {
      //   const hasParent =
      //     (Array.isArray(cat.parent) && cat.parent.length > 0) ||
      //     Boolean(cat.parent_id); // tolerate either shape
      //   const hasChild = Array.isArray(cat.child) && cat.child.length > 0;
      //   const hasRelations = Array.isArray(cat.relations) && cat.relations.length > 0;
      //   return !(hasParent || hasChild || hasRelations);
      // });

      // old UI map
      $alpine.categories = (all || []).reduce((acc, cat) => {
        const id = cat?.category_id;
        const name = cat?.category_name ?? '';
        if (id != null) acc[id] = name;
        return acc;
      }, {});

      // new UI array
      $alpine.categoriesList = (all || [])
        .map((cat) => ({
          id: cat?.category_id,
          name: cat?.category_name ?? '',
          path: cat?.path ?? cat?.full_path ?? cat?.category_path ?? cat?.category_name ?? '',
          depth: cat?.depth ?? 0,
        }))
        .filter((c) => c.id != null);

      progress?.(82, `${window.langs('lang.entity_categories')} ${all.length} ${window.langs('lang.loaded_items')}`);
    } catch (e) {
      console.error('fetchAllCategories failed:', e);
      // Keep a predictable state
      $alpine.categories = {};
    } finally {
      $alpine.isLoading = false;
    }
  }
  function normalizeListResponse(res) {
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
  }

  async function loadTemplates() {
    $alpine.isLoading = true;
    try {
      progress?.(84, window.langs('lang.label_374f2be9'));
      const { data } = await http.get(`/api/backend/${tn}/tenants/${tn}/templates`);
      // API returns: { data: { list: [...] or {..} } }
      const list = data?.data?.list;

      if (Array.isArray(list)) {
        $alpine.templates = list.reduce((acc, item, idx) => {
          acc[idx] = item.name;
          return acc;
        }, {});
      } else if (list && typeof list === 'object') {
        $alpine.templates = Object.values(list).reduce((acc, item, idx) => {
          acc[idx] = item.name;
          return acc;
        }, {});
      } else {
        $alpine.templates = {};
      }
      progress?.(88, window.langs('lang.label_990c07c2'));
    } catch (e) {
      console.error('loadTemplates failed', e);
      $alpine.templates = {};
    } finally {
      $alpine.isLoading = false;
    }
  }

  // ---------- API: template/category pairing ----------
  async function loadCategoryTemplate() {
    try {
      progress?.(90, window.langs('lang.label_341db0d9'));
      const { data } = await http.get(`/api/backend/${tn}/tenants/${tn}/template/category`);
      const arr = data?.data || [];
      // 旧UI互換（行ごとの対応：category_id[] と template_name[] に詰める）
      $alpine.form.category_id = arr.map((x) => x.category_id);
      $alpine.form.template_name = arr.map((x) => x.template_index);
      $alpine.templateToCategories = arr.reduce((acc, x) => {
        const key = String(x.template_index);
        (acc[key] ??= []).push(Number(x.category_id));
        return acc;
      }, {});
      progress?.(93, window.langs('lang.label_fcb6c0d1'));
    } catch (e) {
      console.error('loadCategoryTemplate failed', e);
    }
  }

  async function updateDefinesWithSelection() {
    const idx = $alpine.form.selected_template_index;
    const cats = $alpine.form.selected_category_ids;

    // 新UI：1雛形 + 複数カテゴリ
    if (idx != null && Array.isArray(cats) && cats.length > 0) {
      try {
        const fd = new FormData();
        cats.forEach((cid) => fd.append('category_id[]', cid));
        // API は category_id[] と template_name[] の 1:1 を期待するため、同じ idx を個数分だけ送る
        cats.forEach(() => fd.append('template_name[]', idx));
        await http.post(`/api/backend/${tn}/tenants/${tn}/template/category`, fd, {
          headers: { 'Content-Type': 'multipart/form-data' },
        });
        await Swal.fire(window.langs('lang.label_0efa980a'), window.langs('lang.label_e6ca5de3'), 'success');
        await loadCategoryTemplate();
        if ($alpine.form.selected_template_index != null) {
          $alpine.applyCategoriesForTemplate($alpine.form.selected_template_index, { merge: false });
        }
        // (optional) if your category tree itself might change on save:
        // await fetchAllCategories();
        return;
      } catch (err) {
        return handle422(err, window.langs('lang.label_6bad0675'));
      }
    }

    // 旧UI：配列ペア（数が一致していないと警告）
    const catsOld = $alpine.form.category_id;
    const tempsOld = $alpine.form.template_name;
    if (!Array.isArray(catsOld) || !Array.isArray(tempsOld) || catsOld.length !== tempsOld.length) {
      return Swal.fire(window.langs('lang.label_356a830c'), window.langs('lang.label_e3d7a18b'), 'warning');
    }
    try {
      const fd = new FormData();
      catsOld.forEach((id) => fd.append('category_id[]', id));
      tempsOld.forEach((name) => fd.append('template_name[]', name));
      await http.post(`/api/backend/${tn}/tenants/${tn}/template/category`, fd, {
        headers: { 'Content-Type': 'multipart/form-data' },
      });
      await Swal.fire(window.langs('lang.label_0efa980a'), window.langs('lang.label_b2d3b4ab'), 'success');
      // 🔄 refresh mapping & UI selection
      await loadCategoryTemplate();
      if ($alpine.form.selected_template_index != null) {
        $alpine.applyCategoriesForTemplate($alpine.form.selected_template_index, { merge: false });
      }
      // (optional) await fetchAllCategories();
    } catch (err) {
      handle422(err, window.langs('lang.label_6bad0675'));
    }
  }

  // ---------- error helper ----------
  function handle422(err, fallback = window.langs('lang.label_253171c8')) {
    if (err?.response?.status === 422) {
      const errors = err.response.data?.formattedErrors || err.response.data?.errors || {};
      $alpine.formErrors = errors;
      const html = Object.values(errors)
        .flat()
        .map((e) => (e?.message ? e.message : String(e)))
        .join('<br>');
      Swal.fire({ icon: 'error', title: window.Lang?.input_error || window.langs('lang.input_error'), html });
    } else {
      const msg = err?.response?.data?.message || fallback;
      Swal.fire({ icon: 'error', title: window.Lang?.error_title || window.langs('lang.error_title'), text: msg });
    }
  }

  async function updateOrderSettings() {
    try {
      const payload = {};
      // 「存在するキーのみ」送信（null/undefinedは落とし、booleanへ正規化）
      [
        'supplier_delivery_slip',
        'supplier_delivery_service',
        'supplier_delivery_time',
        'hq_delivery_slip',
        'hq_delivery_service',
        'hq_delivery_time',
        'default_sidebar_open',
      ].forEach((k) => {
        const v = $alpine.form?.[k];
        if (v !== undefined && v !== null) payload[k] = !!v;
      });

      // String fields (not boolean)
      const policy = $alpine.form?.order_price_policy;
      if (policy) payload.order_price_policy = policy;

      if (Object.keys(payload).length === 0) {
        return; // 送るものがない
      }

      // CSRF（必要なら一度だけどこかの初期化で設定するのがベター）
      const token = document.querySelector('meta[name="csrf-token"]')?.content;
      const headers = token ? { 'X-CSRF-TOKEN': token } : undefined;

      // Axios: res.ok / res.json は存在しないので使わない
      await http.post(`/api/backend/${tn}/tenants/${tn}/orders/toggle-settings`, payload, { headers });

      await Swal.fire(window.langs('lang.label_5cd7afcf'), window.langs('lang.label_9c7fa989'), 'success');
    } catch (e) {
      console.error(e);
      handle422(e, window.langs('lang.label_6bad0675'));
    }
  }

  async function getOrderSettings() {
    try {
      // Axios: res.ok / res.json は存在しないので使わない
      const { data } = await http.get(`/api/backend/${tn}/tenants/${tn}/orders/toggle-settings`);
      const arr = data?.data || [];
      $alpine.form.supplier_delivery_slip = arr.supplier_delivery_slip;
      $alpine.form.supplier_delivery_service = arr.supplier_delivery_service;
      $alpine.form.supplier_delivery_time = arr.supplier_delivery_time;

      $alpine.form.hq_delivery_slip = arr.hq_delivery_slip;
      $alpine.form.hq_delivery_service = arr.hq_delivery_service;
      $alpine.form.hq_delivery_time = arr.hq_delivery_time;
      $alpine.form.default_sidebar_open = !!arr.default_sidebar_open;
      $alpine.form.order_price_policy = arr.order_price_policy ?? 'fixed_at_cart';
      progress?.(95, window.langs('lang.label_e3b7f168'));
    } catch (e) {
      console.error(e);
      handle422(e, window.langs('lang.label_6bad0675'));
    }
  }

  // keep these as you already have them:
  $alpine.templatesAsArray = () =>
    Object.keys($alpine.templates || {}).map((k) => ({ idx: Number(k), name: $alpine.templates[k] }));

  $alpine.filteredCategories = () => {
    const q = ($alpine.categoryQuery || '').toLowerCase();
    if (!q) return $alpine.categoriesList;
    return ($alpine.categoriesList || []).filter((c) => {
      const n = (c.name || '').toLowerCase();
      const p = (c.path || '').toLowerCase();
      return n.includes(q) || p.includes(q);
    });
  };

  $alpine.toggleCategorySelect = (id, on) => {
    const set = new Set($alpine.form.selected_category_ids);
    if (on === undefined) set.has(id) ? set.delete(id) : set.add(id);
    else on ? set.add(id) : set.delete(id);
    $alpine.form.selected_category_ids = [...set];
  };
  $alpine.selectAllFilteredCategories = () => {
    const set = new Set($alpine.form?.selected_category_ids || []);
    ($alpine.filteredCategories() || []).forEach((c) => set.add(c.id));
    $alpine.form.selected_category_ids = [...set];
  };

  $alpine.clearAllSelectedCategories = () => {
    $alpine.form.selected_category_ids = [];
  };
  $alpine.applyCategoriesForTemplate = (templateIdx, { merge = false } = {}) => {
    const key = String(templateIdx);
    const ids = ($alpine.templateToCategories?.[key] || []).map(Number);
    if (merge) {
      const set = new Set([...($alpine.form?.selected_category_ids || []), ...ids]);
      $alpine.form.selected_category_ids = [...set];
    } else {
      $alpine.form.selected_category_ids = [...ids];
    }
  };

  async function updateOrderTimeSettings() {
    try {
      const payload = {};

      // 数値として扱う（null/undefinedは送らない）
      const r = $alpine.form?.data_register_end_days;
      const f = $alpine.form?.final_approval_days;

      if (r !== undefined && r !== null && r !== '') {
        payload.data_register_end_days = Number(r);
      }
      if (f !== undefined && f !== null && f !== '') {
        payload.final_approval_days = Number(f);
      }

      if (Object.keys(payload).length === 0) {
        return; // 送るものがない
      }

      const token = document.querySelector('meta[name="csrf-token"]')?.content;
      const headers = token ? { 'X-CSRF-TOKEN': token } : undefined;

      // ルート例: POST /api/backend/{tn}/tenants/{tn}/orders/time-settings
      await http.post(`/api/backend/${tn}/tenants/${tn}/orders/time-settings`, payload, { headers });

      await Swal.fire(window.langs('lang.label_5cd7afcf'), window.langs('lang.label_e3643dfe'), 'success');
    } catch (e) {
      console.error(e);
      handle422(e, window.langs('lang.label_6bad0675'));
    }
  }

  async function getOrderTimeSettings() {
    try {
      // GET /api/backend/{tn}/tenants/{tn}/orders/time-settings
      const { data } = await http.get(`/api/backend/${tn}/tenants/${tn}/orders/time-settings`);
      const obj = data?.data || {};

      if (obj.data_register_end_days !== undefined && obj.data_register_end_days !== null) {
        $alpine.form.data_register_end_days = Number(obj.data_register_end_days);
      }
      if (obj.final_approval_days !== undefined && obj.final_approval_days !== null) {
        $alpine.form.final_approval_days = Number(obj.final_approval_days);
      }
      progress?.(97, window.langs('lang.label_fbe32a8b'));
    } catch (e) {
      console.error(e);
      // 422 でなければ「設定がまだ無い」だけかもしれないので、エラーは控えめに
      if (e?.response?.status === 422) {
        handle422(e, window.langs('lang.label_196644bc'));
      }
    }
  }

  // ---------- Pattern Management ----------
  $alpine.patternList ??= [];
  $alpine.patternForm ??= {
    pattern_id: '',
    name: '',
    sheet: '',
    start_row: 5,
    max_colnumber: null,
    header_rows: '2,3',
    cols: [],
    sample_file: null,
  };
  $alpine.isPatternModalOpen ??= false;
  $alpine.patternErrors ??= {};
  $alpine.classOptions ??= {};

  // Load patterns from API
  async function loadPatterns() {
    try {
      const { data } = await http.get(`/api/backend/${tn}/order-export-pattern`);
      const patterns = data?.data?.patterns || {};
      $alpine.patternList = Object.values(patterns);
      $alpine.classOptions = data?.data?.class_options || {};
    } catch (e) {
      console.error('loadPatterns failed', e);
      $alpine.patternList = [];
    }
  }

  // Download sample file
  $alpine.downloadSampleFile = async (pattern) => {
    try {
      const url = `/api/backend/${tn}/order-export-pattern/${pattern.pattern_id}/dl`;
      window.location.href = url;
    } catch (e) {
      console.error('downloadSampleFile failed', e);
      Swal.fire(window.langs('lang.error_title'), window.langs('lang.label_4eabf773'), 'error');
    }
  };

  // Open create pattern modal
  $alpine.openCreatePattern = () => {
    $alpine.patternForm = {
      pattern_id: '',
      name: '',
      sheet: '',
      start_row: 5,
      max_colnumber: null,
      header_rows: '2,3',
      cols: [],
      sample_file: null,
    };
    $alpine.patternErrors = {};
    $alpine.isPatternModalOpen = true;
  };

  // Open edit pattern modal
  $alpine.openEditPattern = (pattern) => {
    $alpine.patternForm = {
      pattern_id: pattern.pattern_id,
      name: pattern.name,
      sheet: pattern.sheet || '',
      start_row: pattern.start_row || 5,
      max_colnumber: pattern.max_colnumber || null,
      header_rows: Array.isArray(pattern.header_rows)
        ? pattern.header_rows.join(',')
        : String(pattern.header_rows || '2,3'),
      cols: pattern.col
        ? Object.values(pattern.col).map((c, i) => ({
            uid: Date.now() + i,
            name: c.name || '',
            jp_name: c.jp_name || '',
            validation: c.validation || '',
            kind: c.kind || 'simple',
            extra_sheet_from_modal: c.extra_sheet_from_modal || null,
          }))
        : [],
      sample_file: null,
      _existing_sample_file: pattern.sample_file,
      _existing_sample_file_name: pattern.sample_file_name,
    };
    $alpine.patternErrors = {};
    $alpine.isPatternModalOpen = true;
  };

  // Duplicate pattern
  $alpine.duplicatePattern = (pattern) => {
    $alpine.patternForm = {
      pattern_id: pattern.pattern_id + '_copy',
      name: pattern.name + window.langs('lang.label_4aa6d935'),
      sheet: pattern.sheet || '',
      start_row: pattern.start_row || 5,
      max_colnumber: pattern.max_colnumber || null,
      header_rows: Array.isArray(pattern.header_rows)
        ? pattern.header_rows.join(',')
        : String(pattern.header_rows || '2,3'),
      cols: pattern.col
        ? Object.values(pattern.col).map((c, i) => ({
            uid: Date.now() + i,
            name: c.name || '',
            jp_name: c.jp_name || '',
            validation: c.validation || '',
            kind: c.kind || 'simple',
            extra_sheet_from_modal: c.extra_sheet_from_modal || null,
          }))
        : [],
      sample_file: null,
    };
    $alpine.patternErrors = {};
    $alpine.isPatternModalOpen = true;
  };

  // Confirm delete pattern
  $alpine.confirmDeletePattern = async (pattern) => {
    const result = await Swal.fire({
      title: window.langs('lang.label_7b758815'),
      text: `パターン「${pattern.name}」を削除しますか?`,
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: window.langs('lang.delete'),
      cancelButtonText: window.langs('lang.cancel'),
    });

    if (result.isConfirmed) {
      try {
        await http.post(`/api/backend/${tn}/order-export-pattern/delete`, {
          pattern_id: pattern.pattern_id,
        });
        await Swal.fire(window.langs('lang.label_30830320'), window.langs('lang.label_a9c29582'), 'success');
        await loadPatterns();
      } catch (e) {
        console.error('deletePattern failed', e);
        handle422(e, window.langs('lang.label_aaf1f205'));
      }
    }
  };

  // Close pattern modal
  $alpine.closePatternModal = () => {
    $alpine.isPatternModalOpen = false;
    $alpine.patternForm = {
      pattern_id: '',
      name: '',
      sheet: '',
      start_row: 5,
      max_colnumber: null,
      header_rows: '2,3',
      cols: [],
      sample_file: null,
    };
    $alpine.patternErrors = {};
  };

  // Column Management
  $alpine.addOrderColumn = (field, label) => {
    $alpine.patternForm.cols.push({
      uid: Date.now() + Math.random(),
      name: field || '',
      jp_name: label || '',
      validation: '',
      kind: 'simple',
      extra_sheet_from_modal: null,
    });
  };

  $alpine.addAllOrderCols = () => {
    let list = window.orderAllTableList || [];

    // Fallback: try to read from hidden script tag
    if (!list.length) {
      const script = document.getElementById('order-all-table-list-data');
      if (script && script.textContent) {
        try {
          list = JSON.parse(script.textContent);
        } catch (e) {
          console.error('Failed to parse orderAllTableList', e);
        }
      }
    }

    if (!list.length) {
      Swal.fire(window.langs('lang.label_e45f66e0'), window.langs('lang.label_dfef1160'), 'info');
      return;
    }

    // Ask for confirmation if adding many columns
    if ($alpine.patternForm.cols.length > 0) {
      if (!confirm(window.langs('lang.label_aad993fd'))) return;
    }

    // Bulk create to ensure reactivity and performance
    const newCols = list.map((item, index) => ({
      uid: Date.now() + index + Math.random(), // Ensure unique UID
      name: item.field || '',
      jp_name: item.label || '',
      validation: '',
      kind: 'simple',
      extra_sheet_from_modal: null,
    }));

    $alpine.patternForm.cols = [...$alpine.patternForm.cols, ...newCols];
  };

  $alpine.removePatternCol = (idx) => {
    $alpine.patternForm.cols.splice(idx, 1);
  };

  // Drag and Drop for Columns
  let dragSrcIndex = null;

  $alpine.patternDragStart = (e, idx) => {
    dragSrcIndex = idx;
    try {
      e?.dataTransfer?.setData('text/plain', String(idx));
      if (e?.dataTransfer) e.dataTransfer.effectAllowed = 'move';
    } catch {
      /* noop */
    }
  };

  $alpine.patternDragOver = (idx) => {
    if (dragSrcIndex === null || dragSrcIndex === idx) return;

    // Simple swap visualization by moving array item
    // Note: Reordering array in dragOver can be jumpy,
    // but works well enough for simple lists in Alpine
    const cols = $alpine.patternForm.cols;
    const item = cols[dragSrcIndex];

    // Move item
    cols.splice(dragSrcIndex, 1);
    cols.splice(idx, 0, item);

    // Update index
    dragSrcIndex = idx;
  };

  $alpine.patternDragEnd = () => {
    dragSrcIndex = null;
  };

  // Save new/edit pattern
  $alpine.saveNewPattern = async () => {
    try {
      $alpine.patternErrors = {};
      const fd = new FormData();

      fd.append('pattern_id', $alpine.patternForm.pattern_id || '');
      fd.append('name', $alpine.patternForm.name || '');
      fd.append('sheet', $alpine.patternForm.sheet || '');
      fd.append('start_row', $alpine.patternForm.start_row || 5);
      fd.append('max_colnumber', $alpine.patternForm.max_colnumber || '');
      fd.append('header_rows', $alpine.patternForm.header_rows || '2,3');

      // cols as JSON
      const colsArray = ($alpine.patternForm.cols || []).map((c) => ({
        name: c.name || '',
        jp_name: c.jp_name || '',
        validation: c.validation || '',
        kind: c.kind || 'simple',
        extra_sheet_from_modal: c.extra_sheet_from_modal || undefined,
      }));
      fd.append('cols', JSON.stringify(colsArray));

      if ($alpine.patternForm.sample_file) {
        fd.append('sample_file', $alpine.patternForm.sample_file);
      }

      await http.post(`/api/backend/${tn}/order-export-pattern/save`, fd);

      await Swal.fire(window.langs('lang.label_481f26dd'), window.langs('lang.label_447e7660'), 'success');
      $alpine.closePatternModal();
      await loadPatterns();
    } catch (e) {
      console.error('saveNewPattern failed', e);
      // Detailed error handling for header mismatch (422)
      if (
        e.response &&
        e.response.status === 422 &&
        e.response.data &&
        e.response.data.data &&
        e.response.data.data.errors &&
        e.response.data.data.errors.errors
      ) {
        const errorDetails = e.response.data.data.errors.errors; // Array of specific errors
        if (Array.isArray(errorDetails)) {
          let errorHtml = window.langs('lang.label_d86d7a2d');
          errorDetails.forEach((err) => {
            errorHtml += `<li>
                   <span class="font-semibold">Col ${err.col_index}:</span> 
                   Expected "<span class="font-mono bg-gray-100 px-1 rounded">${err.expected_label}</span>", 
                   Found "<span class="font-mono bg-red-50 px-1 rounded text-red-600">${err.actual_label || '(empty)'}</span>"
                 </li>`;
          });
          errorHtml += '</ul></div>';

          Swal.fire({
            icon: 'error',
            title: window.langs('lang.label_9834821f'),
            html: errorHtml,
            width: '600px',
          });
          return;
        }
      }

      handle422(e, window.langs('lang.label_eaa9cb91'));
    }
  };

  // ---------- Expert Pattern Management ----------
  $alpine.expertPatternList ??= [];
  $alpine.expertPatternForm ??= {
    pattern_id: '',
    name: '',
    sheet: '',
    start_row: 5,
    max_colnumber: null,
    header_rows: '2,3',
    cols: [],
    sample_file: null,
  };
  $alpine.isExpertPatternModalOpen ??= false;
  $alpine.expertPatternErrors ??= {};

  // Load expert patterns
  async function loadExpertPatterns() {
    try {
      const { data } = await http.get(`/api/backend/${tn}/order-expert-pattern`);
      const patterns = data?.data?.patterns || {};
      $alpine.expertPatternList = Object.values(patterns);
      // reusing classOptions from standard patterns if shared, or fetch if needed
      // standard loadPatterns fetches classOptions, so they should be available in $alpine.classOptions
      if (data?.data?.selected) {
        $alpine.form.expert_pattern_name = data.data.selected;
      }
    } catch (e) {
      console.error('loadExpertPatterns failed', e);
      $alpine.expertPatternList = [];
    }
  }

  // Download expert sample file
  $alpine.downloadExpertSampleFile = async (pattern) => {
    try {
      const url = `/api/backend/${tn}/order-expert-pattern/${pattern.pattern_id}/dl`;
      window.location.href = url;
    } catch (e) {
      console.error('downloadExpertSampleFile failed', e);
      Swal.fire(window.langs('lang.error_title'), window.langs('lang.label_4eabf773'), 'error');
    }
  };

  // Open create expert pattern modal
  $alpine.openCreateExpertPattern = () => {
    $alpine.expertPatternForm = {
      pattern_id: '',
      name: '',
      sheet: '',
      start_row: 5,
      max_colnumber: null,
      header_rows: '2,3',
      cols: [],
      sample_file: null,
    };
    $alpine.expertPatternErrors = {};
    $alpine.isExpertPatternModalOpen = true;
  };

  // Open edit expert pattern modal
  $alpine.openEditExpertPattern = (pattern) => {
    $alpine.expertPatternForm = {
      pattern_id: pattern.pattern_id,
      name: pattern.name,
      sheet: pattern.sheet || '',
      start_row: pattern.start_row || 5,
      max_colnumber: pattern.max_colnumber || null,
      header_rows: Array.isArray(pattern.header_rows)
        ? pattern.header_rows.join(',')
        : String(pattern.header_rows || '2,3'),
      cols: pattern.col
        ? Object.values(pattern.col).map((c, i) => ({
            uid: Date.now() + i,
            name: c.name || '',
            jp_name: c.jp_name || '',
            validation: c.validation || '',
            kind: c.kind || 'simple',
            extra_sheet_from_modal: c.extra_sheet_from_modal || null,
          }))
        : [],
      sample_file: null,
      _existing_sample_file: pattern.sample_file,
      _existing_sample_file_name: pattern.sample_file_name,
    };
    $alpine.expertPatternErrors = {};
    $alpine.isExpertPatternModalOpen = true;
  };

  // Duplicate expert pattern
  $alpine.duplicateExpertPattern = (pattern) => {
    $alpine.expertPatternForm = {
      pattern_id: pattern.pattern_id + '_copy',
      name: pattern.name + window.langs('lang.label_4aa6d935'),
      sheet: pattern.sheet || '',
      start_row: pattern.start_row || 5,
      max_colnumber: pattern.max_colnumber || null,
      header_rows: Array.isArray(pattern.header_rows)
        ? pattern.header_rows.join(',')
        : String(pattern.header_rows || '2,3'),
      cols: pattern.col
        ? Object.values(pattern.col).map((c, i) => ({
            uid: Date.now() + i,
            name: c.name || '',
            jp_name: c.jp_name || '',
            validation: c.validation || '',
            kind: c.kind || 'simple',
            extra_sheet_from_modal: c.extra_sheet_from_modal || null,
          }))
        : [],
      sample_file: null,
    };
    $alpine.expertPatternErrors = {};
    $alpine.isExpertPatternModalOpen = true;
  };

  // Confirm delete expert pattern
  $alpine.confirmDeleteExpertPattern = async (pattern) => {
    const result = await Swal.fire({
      title: window.langs('lang.label_7b758815'),
      text: `パターン「${pattern.name}」を削除しますか?`,
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: window.langs('lang.delete'),
      cancelButtonText: window.langs('lang.cancel'),
    });

    if (result.isConfirmed) {
      try {
        await http.post(`/api/backend/${tn}/order-expert-pattern/delete`, {
          pattern_id: pattern.pattern_id,
        });
        await Swal.fire(window.langs('lang.label_30830320'), window.langs('lang.label_a9c29582'), 'success');
        await loadExpertPatterns();
      } catch (e) {
        console.error('deleteExpertPattern failed', e);
        handle422(e, window.langs('lang.label_aaf1f205'));
      }
    }
  };

  // Close expert pattern modal
  $alpine.closeExpertPatternModal = () => {
    $alpine.isExpertPatternModalOpen = false;
    $alpine.expertPatternForm = {
      pattern_id: '',
      name: '',
      sheet: '',
      start_row: 5,
      max_colnumber: null,
      header_rows: '2,3',
      cols: [],
      sample_file: null,
    };
    $alpine.expertPatternErrors = {};
  };

  // Column helpers for expert
  $alpine.addExpertOrderColumn = (field, label) => {
    $alpine.expertPatternForm.cols.push({
      uid: Date.now() + Math.random(),
      name: field || '',
      jp_name: label || '',
      validation: '',
      kind: 'simple',
      extra_sheet_from_modal: null,
    });
  };

  $alpine.addAllExpertOrderCols = () => {
    let list = window.orderAllTableList || [];
    if (!list.length) {
      const script = document.getElementById('order-all-table-list-data');
      if (script && script.textContent) {
        try {
          list = JSON.parse(script.textContent);
        } catch (e) {}
      }
    }
    if (!list.length) {
      Swal.fire(window.langs('lang.label_e45f66e0'), window.langs('lang.label_dfef1160'), 'info');
      return;
    }
    if ($alpine.expertPatternForm.cols.length > 0) {
      if (!confirm(window.langs('lang.label_aad993fd'))) return;
    }
    const newCols = list.map((item, index) => ({
      uid: Date.now() + index + Math.random(),
      name: item.field || '',
      jp_name: item.label || '',
      validation: '',
      kind: 'simple',
      extra_sheet_from_modal: null,
    }));
    $alpine.expertPatternForm.cols = [...$alpine.expertPatternForm.cols, ...newCols];
  };

  $alpine.removeExpertPatternCol = (idx) => {
    $alpine.expertPatternForm.cols.splice(idx, 1);
  };

  // Drag and Drop for Expert Columns
  let expertDragSrcIndex = null;
  $alpine.expertPatternDragStart = (idx) => {
    expertDragSrcIndex = idx;
  };
  $alpine.expertPatternDragOver = (idx) => {
    if (expertDragSrcIndex === null || expertDragSrcIndex === idx) return;
    const cols = $alpine.expertPatternForm.cols;
    const item = cols[expertDragSrcIndex];
    cols.splice(expertDragSrcIndex, 1);
    cols.splice(idx, 0, item);
    expertDragSrcIndex = idx;
  };
  $alpine.expertPatternDragEnd = () => {
    expertDragSrcIndex = null;
  };

  // Save new/edit expert pattern
  $alpine.saveNewExpertPattern = async () => {
    try {
      $alpine.expertPatternErrors = {};
      const fd = new FormData();

      fd.append('pattern_id', $alpine.expertPatternForm.pattern_id || '');
      fd.append('name', $alpine.expertPatternForm.name || '');
      fd.append('sheet', $alpine.expertPatternForm.sheet || '');
      fd.append('start_row', $alpine.expertPatternForm.start_row || 5);
      fd.append('max_colnumber', $alpine.expertPatternForm.max_colnumber || '');
      fd.append('header_rows', $alpine.expertPatternForm.header_rows || '2,3');

      const colsArray = ($alpine.expertPatternForm.cols || []).map((c) => ({
        name: c.name || '',
        jp_name: c.jp_name || '',
        validation: c.validation || '',
        kind: c.kind || 'simple',
        extra_sheet_from_modal: c.extra_sheet_from_modal || undefined,
      }));
      fd.append('cols', JSON.stringify(colsArray));

      if ($alpine.expertPatternForm.sample_file) {
        fd.append('sample_file', $alpine.expertPatternForm.sample_file);
      }

      await http.post(`/api/backend/${tn}/order-expert-pattern/save`, fd);

      await Swal.fire(window.langs('lang.label_481f26dd'), window.langs('lang.label_447e7660'), 'success');
      $alpine.closeExpertPatternModal();
      await loadExpertPatterns();
    } catch (e) {
      console.error('saveNewExpertPattern failed', e);
      if (
        e.response &&
        e.response.status === 422 &&
        e.response.data &&
        e.response.data.data &&
        e.response.data.data.errors &&
        e.response.data.data.errors.errors
      ) {
        const errorDetails = e.response.data.data.errors.errors;
        if (Array.isArray(errorDetails)) {
          let errorHtml = window.langs('lang.label_d86d7a2d');
          errorDetails.forEach((err) => {
            errorHtml += `<li>
                   <span class="font-semibold">Col ${err.col_index}:</span> 
                   Expected "<span class="font-mono bg-gray-100 px-1 rounded">${err.expected_label}</span>", 
                   Found "<span class="font-mono bg-red-50 px-1 rounded text-red-600">${err.actual_label || '(empty)'}</span>"
                 </li>`;
          });
          errorHtml += '</ul></div>';

          Swal.fire({
            icon: 'error',
            title: window.langs('lang.label_9834821f'),
            html: errorHtml,
            width: '600px',
          });
          return;
        }
      }
      handle422(e, window.langs('lang.label_eaa9cb91'));
    }
  };

  // Update selected expert pattern
  $alpine.updateExpertPattern = async () => {
    try {
      if (!$alpine.form.expert_pattern_name) {
        await Swal.fire(window.langs('lang.error_title'), window.langs('lang.label_f1ee2779'), 'warning');
        return;
      }
      await http.post(`/api/backend/${tn}/order-expert-pattern`, {
        pattern_name: $alpine.form.expert_pattern_name,
      });
      await Swal.fire(window.langs('lang.label_481f26dd'), window.langs('lang.label_10a6244f'), 'success');
    } catch (e) {
      console.error('updateExpertPattern failed', e);
      handle422(e, window.langs('lang.label_58cb76fa'));
    }
  };

  // ---------- expose to Alpine / Blade ----------
  $alpine.loadOrderDefines = loadOrderDefines;
  $alpine.updateDefines = updateDefines;

  $alpine.loadProductStatuses = loadProductStatuses;
  $alpine.updateStatusWithSelection = updateStatusWithSelection;

  $alpine.getWidgetDatas = getWidgetDatas;
  $alpine.getSelectedWidget = getSelectedWidget;
  $alpine.updateWidget = updateWidget;

  $alpine.getMetrics = getMetrics;
  $alpine.getSelectedMetrics = getSelectedMetrics;
  $alpine.updateChart = updateChart;

  $alpine.fetchAllCategories = fetchAllCategories;
  $alpine.loadTemplates = loadTemplates;
  $alpine.loadCategoryTemplate = loadCategoryTemplate;
  $alpine.updateDefinesWithSelection = updateDefinesWithSelection;

  $alpine.renderMermaid = renderMermaid;
  $alpine.renderMermaidGq = renderMermaidGq;
  $alpine.updateOrderSettings = updateOrderSettings;
  $alpine.updateOrderTimeSettings = updateOrderTimeSettings;
  $alpine.getOrderTimeSettings = getOrderTimeSettings;
  $alpine.loadPatterns = loadPatterns;
  $alpine.addOrderColumn = $alpine.addOrderColumn;
  $alpine.addAllOrderCols = $alpine.addAllOrderCols;
  $alpine.removePatternCol = $alpine.removePatternCol;
  $alpine.patternDragStart = $alpine.patternDragStart;
  $alpine.patternDragOver = $alpine.patternDragOver;
  $alpine.patternDragEnd = $alpine.patternDragEnd;

  $alpine.patternDragEnd = $alpine.patternDragEnd;

  $alpine.loadExpertPatterns = loadExpertPatterns;
  $alpine.updateExpertPattern = $alpine.updateExpertPattern;

  // ---------- first load (parallel where possible for faster tab load) ----------
  progress?.(15, window.langs('lang.label_9d854b39'));
  $alpine.isLoading = true;

  const widgetChain = getWidgetDatas(); // already calls getSelectedWidget('ORDER') and getSelectedWidget('HOME') internally
  const metricsChain = getMetrics().then(() => getSelectedMetrics());

  try {
    await Promise.all([
      loadOrderDefines(),
      loadProductStatuses(),
      widgetChain,
      metricsChain,
      fetchAllCategories(),
      loadTemplates(),
      loadCategoryTemplate(),
      getOrderSettings(),
      getOrderTimeSettings(),
      loadPatterns(),
      loadExpertPatterns(),
    ]);

    if ($alpine.form.selected_template_index != null) {
      $alpine.applyCategoriesForTemplate($alpine.form.selected_template_index);
    }
    progress?.(96, window.langs('lang.label_c789907f'));
  } finally {
    $alpine.isLoading = false;
  }

  // draw Mermaid once DOM is ready
  // draw Mermaid once DOM is ready
  $alpine.$nextTick?.(() => {
    renderMermaid();
    // NEW: also render the second diagram if a template exists
    if (window.mermaidNotiSpecGraph) renderMermaidGq();
  });

  // live update Mermaid on changes (both graphs)
  const _watchKeys = [
    'form.status_id',
    // NEW
  ];

  _watchKeys.forEach((k) => {
    $alpine.$watch?.(k, () => {
      renderMermaid();
      if (window.mermaidNotiSpecGraph) renderMermaidGq();
    });
  });

  // live update Mermaid on changes
  $alpine.$watch?.('form.status_id', renderMermaid);
  // NEW: when a template is chosen, auto-select its categories
  $alpine.$watch?.('form.selected_template_index', (idx) => {
    // replace current selection; use {merge:true} if you prefer additive behavior
    $alpine.applyCategoriesForTemplate(idx, { merge: false });
  });
}
