export default async function ({ $alpine, axios, Swal, tenant, sleep, toNullOrInt, progress }) {
  const http = axios || window.axios;
  const tn = tenant?.tenant_name || window.tenant?.tenant_name;

  // ---------- ensure reactive fields exist ----------
  $alpine.form ??= {};
  Object.assign($alpine.form, {
    request_start_status_id: $alpine.form.request_start_status_id ?? null,
    request_list_status_id: Array.isArray($alpine.form.request_list_status_id)
      ? $alpine.form.request_list_status_id
      : [],
  });

  $alpine.formErrors ??= {};
  $alpine.statuses ??= [];
  $alpine.availableStatuses ??= {};

  $alpine.availableOrderRequestTable ??= {};
  $alpine.form.order_request_table_list ??= [];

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

  // ---------- API: statuses & current selection ----------
  async function loadProductStatuses() {
    $alpine.isLoading = true;
    try {
      progress?.(28, window.langs('lang.label_abc05857'));

      // Run statuses (paginated) and order_request_status in parallel for faster load
      const [all, orderRequestRes] = await Promise.all([
        (async () => {
          const all = [];
          let page = 1,
            last = 1;
          do {
            const { data } = await http.get(`/api/backend/${tn}/statuses`, {
              params: { page, status_type: window.langs('lang.promotional_materials') },
            });
            const payload = data?.data || {};
            const rows = payload?.data || [];
            if (page === 1) last = payload?.last_page ?? 1;
            all.push(...rows);
            const pct = 28 + Math.min(20, (page / Math.max(1, last)) * 20);
            progress?.(pct, `ステータス一覧 ${page}/${last} を取得中...`);
            page++;
          } while (page <= last);
          return all;
        })(),
        http.get(`/api/backend/${tn}/tenants/${tn}/order_request_status`),
      ]);

      $alpine.statuses = all.map((s) => ({ status_id: Number(s?.status_id), status: s?.status || '' }));
      $alpine.availableStatuses = all.reduce((acc, s) => {
        acc[Number(s.status_id)] = s.status || '';
        return acc;
      }, {});
      progress?.(50, `${window.langs('lang.entity_statuses')} ${all.length} ${window.langs('lang.loaded_items')}`);

      const cur = orderRequestRes?.data?.data || {};

      ['request_start_status_id', 'request_list_status_id'].forEach((k) => {
        if (cur[k] != null) $alpine.form[k] = parseInt(cur[k], 10);
      });
      $alpine.form.request_list_status_id = Array.isArray(cur.request_list_status_id) ? cur.request_list_status_id : [];

      const toIdxMap = (arr = []) => arr.reduce((acc, label, idx) => ((acc[idx] = label), acc), {});
      $alpine.availableOrderRequestTable = toIdxMap(cur.order_request_table_list || []);

      if (Array.isArray(cur.order_request_table_list_defined)) {
        $alpine.form.order_request_table_list = cur.order_request_table_list_defined.map((x) =>
          typeof x === 'object' && x !== null ? Number(x.id) : Number(x),
        );
      } else {
        $alpine.form.order_request_table_list = Object.keys(cur.order_request_table_list_defined || {}).map(Number);
      }

      progress?.(60, window.langs('lang.label_ef35cd51'));
      // Mermaid is rendered once in $nextTick below
    } catch (err) {
      console.error('loadProductStatuses failed', err);
      $alpine.statuses = [];
    } finally {
      $alpine.isLoading = false;
    }
  }

  async function updateStatusWithSelection() {
    const p = {
      request_start_status_id: toNullOrInt($alpine.form.request_start_status_id),
      request_list_status_id: Array.isArray($alpine.form.request_list_status_id)
        ? $alpine.form.request_list_status_id
        : [],
      order_request_table_list: Array.isArray($alpine.form.order_request_table_list)
        ? $alpine.form.order_request_table_list
        : [],
    };

    try {
      await http.post(`/api/backend/${tn}/tenants/${tn}/order_request_status/status`, p);
      await Swal.fire(window.langs('lang.label_5cd7afcf'), window.langs('lang.label_907074e0'), 'success');
      queueMicrotask(renderMermaid);
    } catch (err) {
      handle422(err, window.langs('lang.label_26fdd561'));
    }
  }

  // ---------- API: categories & templates ----------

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

  // ---------- expose to Alpine / Blade ----------

  $alpine.loadProductStatuses = loadProductStatuses;
  $alpine.updateStatusWithSelection = updateStatusWithSelection;

  $alpine.renderMermaid = renderMermaid;
  $alpine.renderMermaidGq = renderMermaidGq;

  // ---------- first load (sequential with progress) ----------
  progress?.(15, window.langs('lang.label_9d854b39'));
  await loadProductStatuses();
  progress?.(96, window.langs('lang.label_c789907f'));

  // draw Mermaid once DOM is ready
  $alpine.$nextTick?.(() => {
    renderMermaid();
    // NEW: also render the second diagram if a template exists
    if (window.mermaidNotiSpecGraph) renderMermaidGq();
  });

  // live update Mermaid on changes (both graphs)
  const _watchKeys = ['form.request_start_status_id'];
  _watchKeys.forEach((k) => {
    $alpine.$watch?.(k, () => {
      renderMermaid();
      if (window.mermaidNotiSpecGraph) renderMermaidGq();
    });
  });

  // live update Mermaid on changes
  $alpine.$watch?.('form.request_start_status_id', renderMermaid);
}
