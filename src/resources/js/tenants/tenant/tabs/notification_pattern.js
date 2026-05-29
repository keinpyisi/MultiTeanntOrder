// resources/js/your-path/tabs/tenant.notification-rules.js
export default async function ({ $alpine, root, axios, Swal, tenant }) {
  const Mermaid = window.mermaid;
  if (!Mermaid || typeof Mermaid.render !== 'function') {
    console.warn('[notification-rules] Mermaid global not available');
  }

  // 1) Keys must mirror the PHP $notifKinds order
  const notifKindKeys = [
    'order_placed',
    'store_manager_approved',
    'store_manager_rejected',
    'hq_approved',
    'hq_rejected',
    'supplier_approved',
    'supplier_rejected',
    'force_rejected',
    'shipped',
    'shipped_rejected',
    'hq_partial_reject',
    'store_manager_partial_reject',
    'supplier_partial_reject',
  ];

  const fmtNow = () => {
    const d = new Date();
    const z = (n) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${z(d.getMonth() + 1)}-${z(d.getDate())} ${z(d.getHours())}:${z(d.getMinutes())}`;
  };
  const toBool = (v) => v === true || v === 'true' || v === 1 || v === '1';

  const defaultRules = () => ({
    name: '',
    store_scope: 'none',
    supplier_scope: 'none',
    hq_scope: 'none',
    kinds: {
      order_placed: { enabled: false, message: '' },
      store_manager_approved: { enabled: false, message: '' },
      store_manager_rejected: { enabled: false, message: '' },
      hq_approved: { enabled: false, message: '' },
      hq_rejected: { enabled: false, message: '' },
      supplier_approved: { enabled: false, message: '' },
      supplier_rejected: { enabled: false, message: '' },
      force_rejected: { enabled: false, message: '' },
      shipped: { enabled: false, message: '' },
      shipped_rejected: { enabled: false, message: '' },
      hq_partial_reject: { enabled: false, message: '' },
      store_manager_partial_reject: { enabled: false, message: '' },
      supplier_partial_reject: { enabled: false, message: '' },
    },
  });

  const stableSnapshot = (obj) => JSON.stringify(obj ?? {});
  const normalizeRules = (raw = {}) => {
    const base = defaultRules();
    const merged = { ...base, ...raw, kinds: { ...base.kinds, ...(raw.kinds || {}) } };
    Object.keys(merged.kinds).forEach((k) => {
      const item = merged.kinds[k] || {};
      item.enabled = toBool(item.enabled);
      item.message = String(item.message ?? '');
      merged.kinds[k] = item;
    });
    const ok = (v) => ['assigned', 'all', 'none'].includes(v);
    if (!ok(merged.store_scope)) merged.store_scope = 'none';
    if (!ok(merged.supplier_scope)) merged.supplier_scope = 'none';
    if (!ok(merged.hq_scope)) merged.hq_scope = 'none';
    return merged;
  };

  // ── state
  const state = {
    notifRows: [],
    pagination: {
      current_page: 1,
      per_page: 20,
      total: 0,
      from: 0,
      to: 0,
      next_page_url: null,
      prev_page_url: null,
    },
    editingId: null,
    formErrors: {},
    savingNotificationRules: false,
    form: { notification_rules: defaultRules() },
    ui: {
      notif_mode: 'list',
      notification_rules_dirty: false,
      notification_rules_lastSavedAt: '',
      mermaidRendering: false,
      mermaidListPreviewing: false,
    },
    _notifRulesSnapshot: '',
    _mermaidEl: null,
    _mermaidListOnceEl: null,
    _listPreviewRendered: false,
    _renderWanted: 0,
    _renderTimer: null,
  };

  // kind -> node id (must match NOTI_MERMAID graph node IDs in App\Enums\Mermaid.php)
  // Graph: A=発注, B=本部承認(OK), C=本部却下, D=業者承認(OK), E=業者却下,
  //        F=出荷確認(Deliver Gate), G=出荷完了, H=強制却下, I=却下確認済み
  const notifNodeMap = {
    order_placed: 'A',
    hq_approved: 'B',
    hq_rejected: 'C',
    supplier_approved: 'D',
    supplier_rejected: 'E',
    shipped: 'G', // 出荷完了 (was F before deliver-gate was added)
    force_rejected: 'H', // 強制却下
    shipped_rejected: 'H', // also maps to force-reject node
    store_manager_approved: 'B', // store_manager approval feeds into HQ approval node
    store_manager_rejected: 'C', // store_manager rejection feeds into rejection node
    hq_partial_reject: 'C', // partial reject → rejection node
    store_manager_partial_reject: 'C',
    supplier_partial_reject: 'E',
  };

  // base graph from server — key is 'mermaidNotiGraph' as set by TenantController
  const baseMermaidFromServer = window.mermaidNotiGraph;
  // Specification/flow graph
  const mermaidNotiSpecGraph = window.mermaidNotiSpecGraph;

  const esc = (s) =>
    String(s ?? '')
      .replaceAll('&', '&amp;')
      .replaceAll('<', '&lt;')
      .replaceAll('>', '&gt;')
      .replaceAll('"', '&quot;');

  const short = (s, n = 42) => {
    const t = String(s || '').trim();
    return t.length > n ? `${t.slice(0, n)}…` : t;
  };

  const injectStatusNames = (src) => {
    const names = {
      ':orderDefault': window.langs('lang.label_bdac2a0f'),
      ':rejectedStatus': window.langs('lang.label_3f88e724'),
      ':supplierApproved': window.langs('lang.label_00544786'),
      ':supplierRejected': window.langs('lang.label_aab63c13'),
      ':supplierDelivered': window.langs('lang.label_748b8c03'),
      ':supplierForcedRejected': window.langs('lang.label_82802f6d'),
      ':supplierShippedRejected': window.langs('lang.label_65ef9499'),
      ':approvedStatus': window.langs('lang.label_55d6757b'),
    };
    return String(src).replace(
      /:(orderDefault|rejectedStatus|supplierApproved|supplierRejected|supplierDelivered|supplierForcedRejected|approvedStatus)\b/g,
      (_, k) => esc(names[`:${k}`] || ''),
    );
  };

  // Build final Mermaid graph
  const buildMermaid = () => {
    const kinds = state.form?.notification_rules?.kinds || {};
    const enabled = Object.entries(kinds).filter(([, v]) => v && !!v.enabled);

    // highlights
    const classLines = enabled
      .map(([k]) => notifNodeMap[k])
      .filter(Boolean)
      .map((id) => `class ${id} notif;`)
      .join('\n');

    // message notes
    const msgLines = enabled
      .map(([k, v]) => {
        const node = notifNodeMap[k];
        if (!node) return '';
        const msgId = `${node}_MSG`;
        const label = short(v.message || window.langs('lang.label_39be91b7'));
        return `${msgId}[window.langs('lang.label_fa8edbc7')]:::note\n${node}-.->${msgId}`;
      })
      .filter(Boolean)
      .join('\n');

    // scope summary
    const scopeHuman = (x) =>
      x === 'all'
        ? window.langs('lang.label_1e5142e8')
        : x === 'assigned'
          ? window.langs('lang.label_7ac79fd4')
          : window.langs('lang.label_3609f958');
    const scopeBox = `SCOPE["<div style='text-align:left'><strong>対象範囲</strong><br/>店舗：${esc(
      scopeHuman(state.form.notification_rules.store_scope),
    )}<br/>本部：${esc(scopeHuman(state.form.notification_rules.hq_scope))}<br/>業者：${esc(
      scopeHuman(state.form.notification_rules.supplier_scope),
    )}</div>"]:::scope`;

    const classDefNotif = `classDef notif fill:#FEF3C7,stroke:#D97706,color:#7C2D12,stroke-width:2px;`;
    const classDefNote = `classDef note fill:#FFF7ED,stroke:#FDBA74,color:#7C2D12,stroke-dasharray: 4 3;`;
    const classDefScope = `classDef scope fill:#EEF2FF,stroke:#6366F1,color:#1E3A8A;`;

    const base = injectStatusNames(baseMermaidFromServer);
    return `${base}

${scopeBox}
${msgLines}
${classLines}
${classDefNotif}
${classDefNote}
${classDefScope}
`;
  };

  // debounced render scheduler (version-aware)
  const scheduleRender = (delay = 120) => {
    if (state.ui.notif_mode !== 'edit' || !Mermaid) return;
    state._renderWanted++;
    if (state._renderTimer) clearTimeout(state._renderTimer);
    state._renderTimer = setTimeout(() => {
      state._renderTimer = null;
      renderMermaid(state._renderWanted);
    }, delay);
  };

  const renderMermaid = async (version) => {
    if (!Mermaid) return;
    state._mermaidEl = root.querySelector('[x-ref="mermaid"]') || state._mermaidEl;
    if (!state._mermaidEl) return;

    const graph = buildMermaid();
    const isLatest = () => version === state._renderWanted;

    try {
      if (isLatest()) {
        state.ui.mermaidRendering = true;
        syncToAlpine();
      }
      const out = await Mermaid.render(`notif-graph-${Date.now()}`, graph);
      const svg = typeof out === 'string' ? out : out?.svg;
      if (isLatest()) {
        state._mermaidEl.innerHTML = svg || '<!-- empty svg -->';
      }
    } catch (e) {
      console.error('[mermaid] render failed', e);
      if (isLatest()) {
        state._mermaidEl.innerHTML = `<pre class="text-xs text-red-600 whitespace-pre-wrap">Mermaid error:\n${String(e)}</pre>`;
      }
    } finally {
      if (isLatest()) {
        state.ui.mermaidRendering = false;
        syncToAlpine();
      }
    }
  };

  const recomputeDirty = () => {
    state.ui.notification_rules_dirty = stableSnapshot(state.form.notification_rules) !== state._notifRulesSnapshot;
    syncToAlpine();
  };

  const syncToAlpine = () => {
    $alpine.pagination = state.pagination;
    $alpine.form = $alpine.form || {};
    $alpine.form.notification_rules = state.form.notification_rules;

    $alpine.ui = $alpine.ui || {};
    $alpine.ui.notif_mode = state.ui.notif_mode;
    $alpine.ui.notification_rules_dirty = state.ui.notification_rules_dirty;
    $alpine.ui.notification_rules_lastSavedAt = state.ui.notification_rules_lastSavedAt;
    $alpine.ui.mermaidRendering = state.ui.mermaidRendering;
    $alpine.ui.mermaidListPreviewing = state.ui.mermaidListPreviewing;

    $alpine.formErrors = { ...($alpine.formErrors || {}), ...state.formErrors };
    $alpine.savingNotificationRules = state.savingNotificationRules;
    $alpine.notifRows = state.notifRows;
  };

  // ── API helpers
  const listEndpoint = (page = 1) =>
    `/api/backend/${tenant.tenant_name}/tenants/${tenant.tenant_name}/notification-patterns?page=${page}`;
  const itemEndpoint = (id) =>
    `/api/backend/${tenant.tenant_name}/tenants/${tenant.tenant_name}/notification-patterns/${id}`;

  const loadList = async (page = 1) => {
    try {
      const { data: res } = await axios.get(listEndpoint(page));
      const pg = res?.data;
      state.notifRows = (Array.isArray(pg?.data) && pg.data) || (Array.isArray(res?.data) && res.data) || [];
      state.pagination = {
        current_page: pg?.current_page ?? 1,
        per_page: pg?.per_page ?? 20,
        total: pg?.total ?? 0,
        from: pg?.from ?? 0,
        to: pg?.to ?? 0,
        next_page_url: pg?.next_page_url,
        prev_page_url: pg?.prev_page_url,
      };
    } catch (err) {
      console.error('[notification-rules] list failed', err);
      state.notifRows = [];
    }
    syncToAlpine();
  };

  const changePage = async (page) => {
    if (page < 1 || page === state.pagination.current_page) return;
    await loadList(page);
  };

  const loadNotificationRules = async (id = null) => {
    try {
      const { data } = await axios.get(id ? itemEndpoint(id) : listEndpoint());
      const rules = data?.data || defaultRules();
      state.form.notification_rules = normalizeRules(rules);
    } catch (e) {
      console.error('[notification-rules] load failed', e);
      state.form.notification_rules = defaultRules();
    } finally {
      state._notifRulesSnapshot = stableSnapshot(state.form.notification_rules);
      state.ui.notification_rules_dirty = false;
      syncToAlpine();
      $alpine.$nextTick?.(() => scheduleRender());
    }
  };

  const saveNotificationRules = async () => {
    state.formErrors = {};
    state.savingNotificationRules = true;
    syncToAlpine();

    try {
      const payload = state.form.notification_rules;

      if (state.editingId) {
        await axios.put(itemEndpoint(state.editingId), payload);
        await Swal?.fire(window.langs('lang.label_5cd7afcf'), window.langs('lang.label_beeed5fb'), 'success');
      } else {
        await axios.post(listEndpoint(), payload);
        await Swal?.fire(window.langs('lang.label_6899c86d'), window.langs('lang.label_0ac8ce7a'), 'success');
      }

      state._notifRulesSnapshot = stableSnapshot(state.form.notification_rules);
      state.ui.notification_rules_dirty = false;
      state.ui.notification_rules_lastSavedAt = fmtNow();

      state.ui.notif_mode = 'list';
      await loadList();

      // ✅ LISTへ戻ったら仕様プレビューを再描画
      state._listPreviewRendered = false;
      syncToAlpine();
      $alpine.$nextTick?.(() => renderListPreviewOnce());
    } catch (error) {
      if (error?.response?.status === 422) {
        state.formErrors = error.response.data.errors || {};
        const html = Object.values(state.formErrors).flat().join('<br>');
        await Swal?.fire({ icon: 'error', title: window.langs('lang.input_error'), html });
      } else {
        console.error(error);
        await Swal?.fire(window.langs('lang.error_title'), window.langs('lang.label_208ee793'), 'error');
      }
    } finally {
      state.savingNotificationRules = false;
      syncToAlpine();
    }
  };

  const deleteNotificationRule = async (row) => {
    if (!row?.id) return;
    const confirm = await Swal?.fire({
      icon: 'warning',
      title: window.langs('lang.label_8303abbe'),
      html: `
      <p>「<strong>${row.name || window.langs('lang.label_1af169be')}</strong>」を削除しますか？</p>
      <p class="mt-2 text-red-600 font-semibold">
        この通知パターンを削除すると、ユーザーに紐づいている通知設定が無効になります。<br>
        通知が送信されなくなる可能性があります。<br>
        本当に削除してもよろしいですか？
      </p>`,
      showCancelButton: true,
      confirmButtonText: window.langs('lang.label_ac196b19'),
      cancelButtonText: window.langs('lang.cancel'),
      customClass: {
        confirmButton: window.Theme?.btnDanger || 'bg-red-600 text-white px-4 py-2 rounded-md',
        cancelButton: window.Theme?.btnGhost || '',
      },
      focusCancel: true,
    });
    if (!confirm?.isConfirmed) return;

    try {
      await axios.delete(itemEndpoint(row.id));
      await Swal?.fire(window.langs('lang.label_30830320'), window.langs('lang.label_88825886'), 'success');
      await loadList();
      // LIST なので必要なら再描画（行入替でDOMが再生成される場合に備え）
      state._listPreviewRendered = false;
      $alpine.$nextTick?.(() => renderListPreviewOnce());
    } catch (err) {
      console.error('[notification-rules] delete failed', err);
      await Swal?.fire(window.langs('lang.error_title'), window.langs('lang.label_abccc58f'), 'error');
    }
  };

  const startCreate = () => {
    state.editingId = null;
    state.form.notification_rules = defaultRules();
    state._notifRulesSnapshot = stableSnapshot(state.form.notification_rules);
    state.ui.notification_rules_dirty = false;
    state.ui.notif_mode = 'edit';
    syncToAlpine();
    $alpine.$nextTick?.(() => scheduleRender());
  };

  const startEdit = async (row) => {
    state.editingId = row?.id ?? null;
    state.ui.notif_mode = 'edit';
    syncToAlpine();
    await loadNotificationRules(state.editingId);
  };

  const cancelEdit = () => {
    state.ui.notif_mode = 'list';
    syncToAlpine();
    // ✅ LISTへ戻ったら仕様プレビューを再描画
    state._listPreviewRendered = false;
    $alpine.$nextTick?.(() => renderListPreviewOnce());
  };

  // input listeners (for re-render)
  root.addEventListener('input', (e) => {
    const el = e.target;
    if (!el?.getAttribute) return;
    const xm = el.getAttribute('x-model') || el.getAttribute('x-model.trim') || '';

    const coerceScope = (val) => (val === 'all' ? 'all' : val === 'none' ? 'none' : 'assigned');

    if (xm.endsWith('form.notification_rules.store_scope')) {
      state.form.notification_rules.store_scope = coerceScope(el.value);
      recomputeDirty();
      scheduleRender();
      return;
    }
    if (xm.endsWith('form.notification_rules.supplier_scope')) {
      state.form.notification_rules.supplier_scope = coerceScope(el.value);
      recomputeDirty();
      scheduleRender();
      return;
    }
    if (xm.endsWith('form.notification_rules.hq_scope')) {
      state.form.notification_rules.hq_scope = coerceScope(el.value);
      recomputeDirty();
      scheduleRender();
      return;
    }

    const enabledMatch = xm.match(/form\.notification_rules\.kinds\.(\w+)\.enabled$/);
    if (enabledMatch) {
      const key = enabledMatch[1];
      state.form.notification_rules.kinds[key] ??= { enabled: false, message: '' };
      state.form.notification_rules.kinds[key].enabled = !!el.checked;
      recomputeDirty();
      scheduleRender();
      return;
    }

    const msgMatch = xm.match(/form\.notification_rules\.kinds\.(\w+)\.message$/);
    if (msgMatch) {
      const key = msgMatch[1];
      state.form.notification_rules.kinds[key] ??= { enabled: false, message: '' };
      state.form.notification_rules.kinds[key].message = el.value ?? '';
      recomputeDirty();
      scheduleRender();
      return;
    }
  });

  const resetNotificationPatternView = () => {
    state.editingId = null;
    state.ui.notif_mode = 'list';
    state.form.notification_rules = defaultRules();
    state._notifRulesSnapshot = stableSnapshot(state.form.notification_rules);
    state.ui.notification_rules_dirty = false;
    syncToAlpine();
    // LIST 初期化時も再描画
    state._listPreviewRendered = false;
    $alpine.$nextTick?.(() => renderListPreviewOnce());
  };

  // ==== render under LIST (render-once per live DOM) ====
  const renderListPreviewOnce = async () => {
    // ① mount 取り直し（x-if で DOM が再生成されるため）
    state._mermaidListOnceEl = root.querySelector('[x-ref="mermaid_list_once"]') || state._mermaidListOnceEl;
    if (!state._mermaidListOnceEl) return;

    // ② すでにSVGがあれば何もしない（DOMが空なら再描画を許可）
    const hasSvg = !!state._mermaidListOnceEl.querySelector('svg');
    if (state._listPreviewRendered && hasSvg) return;

    if (!Mermaid || typeof Mermaid.render !== 'function') return;
    if (!mermaidNotiSpecGraph) return;

    state.ui.mermaidListPreviewing = true;
    syncToAlpine();

    try {
      const out = await Mermaid.render(`notif-list-once-${Date.now()}`, mermaidNotiSpecGraph);
      const svg = typeof out === 'string' ? out : out?.svg;
      state._mermaidListOnceEl.innerHTML = svg || '<!-- empty svg -->';
      state._listPreviewRendered = true; // この「一度だけ」は“いまのDOM”に対して
    } catch (e) {
      console.error('[mermaid list once] render failed', e);
      state._mermaidListOnceEl.innerHTML = `<pre class="text-xs text-red-600 whitespace-pre-wrap">Mermaid error:\n${String(e)}</pre>`;
    } finally {
      state.ui.mermaidListPreviewing = false;
      syncToAlpine();
    }
  };

  // boot
  await loadList();
  state._mermaidEl = root.querySelector('[x-ref="mermaid"]') || null;
  syncToAlpine();

  // 初回 LIST 表示なら 1 回描画
  if (state.ui.notif_mode === 'list') {
    await renderListPreviewOnce();
  }

  // 3) Alpine watchers
  if (typeof $alpine.$watch === 'function') {
    for (const key of notifKindKeys) {
      $alpine.$watch(`form.notification_rules.kinds.${key}.enabled`, () => {
        state.form.notification_rules.kinds[key] ??= { enabled: false, message: '' };
        state.form.notification_rules.kinds[key].enabled = !!state.form.notification_rules.kinds[key].enabled;
        state.ui.notification_rules_dirty = true;
        scheduleRender();
      });
      $alpine.$watch(`form.notification_rules.kinds.${key}.message`, () => {
        state.form.notification_rules.kinds[key] ??= { enabled: false, message: '' };
        state.form.notification_rules.kinds[key].message = String(
          state.form.notification_rules.kinds[key].message ?? '',
        );
        state.ui.notification_rules_dirty = true;
        scheduleRender();
      });
    }

    const coerceScope = (v) => (v === 'all' ? 'all' : v === 'none' ? 'none' : 'assigned');

    // scopes
    $alpine.$watch('form.notification_rules.store_scope', () => {
      state.form.notification_rules.store_scope = coerceScope(state.form.notification_rules.store_scope);
      state.ui.notification_rules_dirty = true;
      scheduleRender();
    });
    $alpine.$watch('form.notification_rules.supplier_scope', () => {
      state.form.notification_rules.supplier_scope = coerceScope(state.form.notification_rules.supplier_scope);
      state.ui.notification_rules_dirty = true;
      scheduleRender();
    });
    // ✅ HQ scope watcher
    $alpine.$watch('form.notification_rules.hq_scope', () => {
      state.form.notification_rules.hq_scope = coerceScope(state.form.notification_rules.hq_scope);
      state.ui.notification_rules_dirty = true;
      scheduleRender();
    });

    // ✅ モードが list に戻ったら再描画（ド安定）
    $alpine.$watch('ui.notif_mode', (v) => {
      if (v === 'list') {
        state._listPreviewRendered = false;
        $alpine.$nextTick?.(() => renderListPreviewOnce());
      }
    });
  }

  // expose to Alpine
  $alpine.startCreate = startCreate;
  $alpine.startEdit = startEdit;
  $alpine.cancelEdit = cancelEdit;
  $alpine.saveNotificationRules = saveNotificationRules;
  $alpine.deleteNotificationRule = deleteNotificationRule;
  $alpine.changePage = changePage;
  $alpine.resetNotificationPatternView = resetNotificationPatternView;
  $alpine.renderNotificationGraph = () => scheduleRender();
}
