// resources/js/your-path/tabs/work_flow.js
export default async function ({ $alpine, axios, Swal, tenant }) {
  const http = axios || window.axios;
  const tn = tenant?.tenant_name || window.tenant?.tenant_name;

  // ---------------------------------------------------------------------------
  // UI state (from x-data)
  // ---------------------------------------------------------------------------
  $alpine.query ??= '';
  $alpine.sortKey ??= 'name'; // 'name' | 'initial' | 'updated'
  $alpine.sortAsc ??= true;
  $alpine.activeIndex ??= -1;
  $alpine.isLoading ??= false; // used by template
  $alpine.isWorkflowLoading ??= false; // internal alias (keep both in sync)

  // ---------------------------------------------------------------------------
  // Base state
  // ---------------------------------------------------------------------------
  $alpine.availableWorkflows ??= [];
  $alpine.statusRegular ??= [];
  $alpine.statusProduct ??= [];

  // ステータス
  // NOTE: availableStatuses is a map: { [status_id]: status_name }
  $alpine.availableStatuses ??= {};
  $alpine.statuses ??= []; // raw list if you need it
  $alpine.workflowStatuses ??= []; // [{id, name}] for selects
  $alpine.filteredWorkflows ??= [];
  $alpine.notificationPatterns ??= [];
  // 権限タイプ
  $alpine.permissionTypes ??= [
    { value: 'crew', label: window.langs('lang.label_7db5295d') },
    { value: 'store_manager', label: window.langs('lang.label_5fbaab05') },
    { value: 'hq_manager', label: window.langs('lang.label_fee910e2') },
    { value: 'supplier', label: window.langs('lang.supplier') },
  ];

  // ステップタイプ
  $alpine.stepTypes ??= [
    { value: 'approval', label: window.langs('lang.label_2634413c') },
    { value: 'delivery', label: window.langs('lang.label_897af12b') },
  ];

  // ---------------------------------------------------------------------------
  // Modal state
  // ---------------------------------------------------------------------------
  $alpine.isWorkflowDialogOpen ??= false;
  $alpine.isWorkflowModalOpen ??= false;
  $alpine.isWorkflowEditing ??= false;
  $alpine.isWorkflowFormLoading ??= false;
  // 🔹 モーダル再マウント用 key
  $alpine.workflowDialogKey ??= 0;

  $alpine.workflowForm ??= {
    id: null,
    name: '',
    description: '',
    initial_status_id: '',
    steps: [],
    workflows_type: '',
    notification_pattern_id: '',
  };

  // field => string message
  $alpine.workflowFormErrors ??= {};

  // ---------------------------------------------------------------------------
  // Helpers
  // ---------------------------------------------------------------------------

  function statusLabelFromId(id) {
    const map = $alpine.availableStatuses || {};
    if (id == null || id === '') return '';

    const key = String(id); // 🔹必ず文字列に
    return map[key] || '';
  }
  $alpine.statusLabel = statusLabelFromId;

  function permissionLabelFromValue(v) {
    const list = $alpine.permissionTypes || [];
    const hit = list.find((p) => p.value === v);
    return hit ? hit.label : v || '';
  }

  // ---------------------------------------------------------------------------
  // ステータス API から取得
  // ---------------------------------------------------------------------------
  async function loadStatuses() {
    try {
      const tenantName = tenant.tenant_name;
      const res = await window.axios.get(`/api/backend/${tenantName}/statuses`, {
        params: { per_page: 'all' },
      });

      const rawData = res.data?.data ?? [];

      // raw list
      $alpine.statuses = rawData.map((status) => ({
        status_id: String(status.status_id),
        status: status.status || '',
        status_type: status.status_type || '',
      }));

      // for selects
      $alpine.workflowStatuses = rawData.map((status) => ({
        id: String(status.status_id),
        name: status.status || '',
        status_type: status.status_type || '',
      }));

      // id → name map
      $alpine.availableStatuses = rawData.reduce((acc, status) => {
        acc[String(status.status_id)] = status.status || '';
        return acc;
      }, {});

      // -----------------------------------------------------------
      // ⭐ STATUS TYPES CACHED
      // -----------------------------------------------------------
      // 発注全体ステータスなどに使う通常ステータス
      $alpine.statusRegular = $alpine.workflowStatuses.filter(
        (s) => s.status_type === window.langs('lang.label_e8e5b702'),
      );

      // 商品ステータス（もし他の場所で使うなら）
      $alpine.statusProduct = $alpine.workflowStatuses.filter(
        (s) => s.status_type === window.langs('lang.label_cd4bf9f5'),
      );
    } catch (error) {
      console.error(window.langs('lang.label_22800464'), error);
      $alpine.statuses = [];
      $alpine.availableStatuses = {};
      $alpine.workflowStatuses = [];
      $alpine.statusRegular = [];
      $alpine.statusProduct = [];
    }
  }
  // ---------------------------------------------------------------------------
  // ステータス API から取得
  // ---------------------------------------------------------------------------
  async function loadNotificationPatterns() {
    try {
      const tenantName = tenant.tenant_name;
      const res = await window.axios.get(`/api/backend/${tenantName}/tenants/${tenantName}/notification-patterns`, {
        params: { per_page: 'all' },
      });

      const rawData = res.data?.data ?? [];
      $alpine.notificationPatterns = rawData;
    } catch (error) {
      console.error(window.langs('lang.label_22800464'), error);
      $alpine.notificationPatterns = [];
    }
  }

  // ---------------------------------------------------------------------------
  // Step normalization
  // ---------------------------------------------------------------------------
  function normalizeStep(step) {
    if (!step) return;

    step.id ??= Date.now() + Math.random();
    step.name ??= '';
    step.step_type ??= '';

    // 🔹 permission_type → string + trim
    if (step.permission_type == null) {
      step.permission_type = '';
    } else {
      step.permission_type = String(step.permission_type).trim();
    }

    step.description ??= '';

    // approve
    step.approve ??= {};
    step.approve.mode ??= 'status';

    // ★ 追加: ステップフィールド値 (承認/却下/一部承認)
    step.approve.field_value_approve ??= '';
    step.approve.field_value_reject ??= '';
    step.approve.field_value_partial ??= '';

    // ★ 追加: 発注全体ステータス名 (A/B/C)
    step.approve.order_status_blank ??= ''; // A. 1件以上空白がある場合
    step.approve.order_status_any_approved ??= ''; // B. 1件以上承認がある場合
    step.approve.order_status_all_rejected ??= ''; // C. 全件却下する場合

    // ★ 旧ロジック互換：next_status_id はあっても良いので文字列に正規化
    if (step.approve.next_status_id == null || step.approve.next_status_id === '') {
      step.approve.next_status_id = '';
    } else {
      step.approve.next_status_id = String(step.approve.next_status_id);
    }

    // reject
    step.reject ??= {};
    step.reject.mode ??= 'status';
    if (step.reject.next_status_id == null || step.reject.next_status_id === '') {
      step.reject.next_status_id = '';
    } else {
      step.reject.next_status_id = String(step.reject.next_status_id);
    }
  }

  function newStep() {
    const s = {
      id: Date.now() + Math.random(),
      name: '',
      step_type: '',
      permission_type: '',
      description: '',
      approve: {
        mode: 'status',
        next_status_id: '', // 旧ロジック互換用（必要なら使用）

        // ★ 新フィールド群
        field_value_approve: '', // ステップフィールド値（承認）
        field_value_reject: '', // ステップフィールド値（却下）
        field_value_partial: '', // ステップフィールド値（一部承認/出荷一部承認）
        order_status_blank: '', // A. 1件以上空白がある場合
        order_status_any_approved: '', // B. 1件以上承認がある場合
        order_status_all_rejected: '', // C. 全件却下する場合
      },
      reject: {
        mode: 'status',
        next_status_id: '',
      },
    };
    normalizeStep(s);
    return s;
  }

  function normalizeForm() {
    const f = $alpine.workflowForm || {};
    f.steps = Array.isArray(f.steps) ? f.steps : [];
    f.steps.forEach(normalizeStep);
    $alpine.workflowForm = f;
  }

  // ---------------------------------------------------------------------------
  // API: load workflows
  // ---------------------------------------------------------------------------
  async function loadWorkflows() {
    $alpine.isWorkflowLoading = true;
    $alpine.isLoading = true;
    try {
      const { data } = await http.get(`/api/backend/${tn}/workflows`);
      const payload = data?.data || data || [];

      // Normalize to plain array (paginate or non-paginate)
      const rawList = Array.isArray(payload) ? payload : payload.data || [];

      // ★ initial_status_name をフロントで埋める
      const enriched = rawList.map((wf) => {
        const id = wf.initial_status_id ?? null;
        return {
          ...wf,
          initial_status_name: wf.initial_status_name || statusLabelFromId(id) || null,
        };
      });

      $alpine.availableWorkflows = enriched;
      recomputeFilteredWorkflows();
    } catch (e) {
      console.error('Failed to load workflows', e);
      await Swal.fire(window.langs('lang.error_title'), window.langs('lang.label_a6ec3f61'), 'error');
    } finally {
      $alpine.isWorkflowLoading = false;
      $alpine.isLoading = false;
    }
  }

  // ---------------------------------------------------------------------------
  // Modal helpers
  // ---------------------------------------------------------------------------
  function resetWorkflowForm() {
    $alpine.workflowFormErrors = {};
    $alpine.workflowForm = {
      id: null,
      name: '',
      description: '',
      initial_status_id: '',
      steps: [],
      workflows_type: '',
      notification_pattern_id: '', // ★ 追加
    };
  }

  function openCreateWorkflow() {
    resetWorkflowForm();
    normalizeForm();
    $alpine.workflowDialogKey++;
    $alpine.isWorkflowEditing = false;
    $alpine.isWorkflowDialogOpen = true;
    $alpine.isWorkflowModalOpen = true;

    queueMicrotask(() => {
      renderWorkflowMermaid();
    });
  }

  // ---------------------------------------------------------------------------
  // Load a single workflow by ID and open the modal
  // ---------------------------------------------------------------------------
  async function startEditWorkflowById(id) {
    if (!id) return;

    $alpine.isWorkflowFormLoading = true;
    $alpine.workflowFormErrors = {};

    try {
      // make sure statuses are loaded (if user clicked very fast)
      if (!$alpine.workflowStatuses || !$alpine.workflowStatuses.length) {
        await loadStatuses();
      }

      const { data } = await http.get(`/api/backend/${tn}/workflows/${id}`);
      const wf = data?.data || data;

      const steps = Array.isArray(wf.steps)
        ? wf.steps.map((step) => {
            const s = JSON.parse(JSON.stringify(step));
            normalizeStep(s);
            return s;
          })
        : [];

      $alpine.workflowForm = {
        id: wf.id ?? null,
        name: wf.name || '',
        description: wf.description || '',
        initial_status_id:
          wf.initial_status_id == null || wf.initial_status_id === '' ? '' : String(wf.initial_status_id),
        steps,
        workflows_type: wf.workflows_type || '',
        notification_pattern_id: wf.notification_pattern_id || '',
      };

      normalizeForm();

      $alpine.isWorkflowEditing = true;
      $alpine.isWorkflowDialogOpen = true;
      $alpine.isWorkflowModalOpen = true;

      $alpine.$nextTick(() => {
        renderWorkflowMermaid();
      });
    } catch (e) {
      console.error(e);
      await Swal.fire(window.langs('lang.error_title'), window.langs('lang.label_a83a1264'), 'error');
    } finally {
      $alpine.isWorkflowFormLoading = false;
    }
  }

  // Called from the table row: @click="startEditWorkflow(wf)"
  function startEditWorkflow(wf) {
    if (!wf) return;
    return startEditWorkflowById(wf.id);
  }

  $alpine.startEditWorkflowById = startEditWorkflowById;

  function cloneWorkflow(wf) {
    if (!wf) return;

    const raw = JSON.parse(JSON.stringify(wf));
    const clonedName = (raw.name || '') + window.langs('lang.label_19be7ec6');

    const clonedSteps = Array.isArray(raw.steps)
      ? raw.steps.map((step) => {
          const s = { ...step };
          delete s.id;
          return s;
        })
      : [];

    $alpine.workflowFormErrors = {};
    $alpine.isWorkflowEditing = false;
    $alpine.workflowForm = {
      id: null,
      name: clonedName,
      description: raw.description || '',
      initial_status_id:
        raw.initial_status_id == null || raw.initial_status_id === '' ? '' : String(raw.initial_status_id),
      steps: clonedSteps,
      workflows_type: raw.workflows_type || '',
      notification_pattern_id: raw.notification_pattern_id,
    };

    normalizeForm();

    $alpine.workflowDialogKey++;
    $alpine.isWorkflowDialogOpen = true;
    $alpine.isWorkflowModalOpen = true;

    queueMicrotask(() => {
      renderWorkflowMermaid();
    });
  }

  function closeWorkflowDialog() {
    $alpine.isWorkflowDialogOpen = false;
    $alpine.isWorkflowModalOpen = false;
    $alpine.isWorkflowFormLoading = false; // 念のためリセット
  }

  // ---------------------------------------------------------------------------
  // Save / delete
  // ---------------------------------------------------------------------------
  async function saveWorkflow() {
    $alpine.workflowFormErrors = {};
    normalizeForm();

    // ★ ここで initial_status_name を算出
    const initName = statusLabelFromId($alpine.workflowForm.initial_status_id);

    const payload = {
      name: $alpine.workflowForm.name,
      description: $alpine.workflowForm.description,
      initial_status_id: $alpine.workflowForm.initial_status_id,
      initial_status_name: initName || null,
      steps: $alpine.workflowForm.steps,
      workflows_type: $alpine.workflowForm.workflows_type,
      notification_pattern_id: $alpine.workflowForm.notification_pattern_id,
    };

    // console.log('[workflow payload]', payload);

    try {
      let res;
      if ($alpine.isWorkflowEditing && $alpine.workflowForm.id) {
        res = await http.put(`/api/backend/${tn}/workflows/${$alpine.workflowForm.id}`, payload);
      } else {
        res = await http.post(`/api/backend/${tn}/workflows`, payload);
      }

      const saved = res?.data?.data || null;
      if (saved) {
        saved.initial_status_name =
          saved.initial_status_name || statusLabelFromId(saved.initial_status_id ?? payload.initial_status_id) || null;
      }

      await loadWorkflows();
      closeWorkflowDialog();

      await Swal.fire(
        window.langs('lang.label_481f26dd'),
        $alpine.isWorkflowEditing ? window.langs('lang.label_af804632') : window.langs('lang.label_2084a00b'),
        'success',
      );
    } catch (err) {
      if (err?.response?.status === 422) {
        const rawErrors = err.response.data?.formattedErrors || err.response.data?.errors || {};
        const flatErrors = {};

        Object.entries(rawErrors).forEach(([field, value]) => {
          if (!value) return;
          if (typeof value === 'string') {
            flatErrors[field] = value;
          } else if (Array.isArray(value)) {
            flatErrors[field] = String(value[0] ?? '');
          } else if (typeof value === 'object' && value.message) {
            flatErrors[field] = String(value.message);
          } else {
            flatErrors[field] = String(value);
          }
        });

        $alpine.workflowFormErrors = flatErrors;

        const html = Object.values(flatErrors)
          .map((msg) => String(msg))
          .join('<br>');

        await Swal.fire({
          icon: 'error',
          title: window.langs('lang.input_error'),
          html,
        });

        $alpine.isWorkflowDialogOpen = true;
        $alpine.isWorkflowModalOpen = true;
      } else {
        console.error(err);
        const msg = err?.response?.data?.message || window.langs('lang.label_208ee793');
        await Swal.fire(window.langs('lang.error_title'), msg, 'error');
      }
    } finally {
      renderWorkflowMermaid();
    }
  }

  async function deleteWorkflow(id) {
    if (!id) return;
    const r = await Swal.fire({
      title: window.langs('lang.label_1f7282ec'),
      text: window.langs('lang.action_cannot_be_undone'),
      icon: 'warning',
      showCancelButton: true,
      customClass: {
        confirmButton: window.Theme?.btnDanger || 'bg-red-600 text-white px-4 py-2 rounded-md',
      },
      confirmButtonText: window.langs('lang.label_ac196b19'),
      cancelButtonText: window.langs('lang.cancel'),
    });
    if (!r.isConfirmed) return;

    try {
      await http.delete(`/api/backend/${tn}/workflows/${id}`);
      $alpine.availableWorkflows = ($alpine.availableWorkflows || []).filter((w) => w.id !== id);
      await loadWorkflows();
      closeWorkflowDialog();
      await Swal.fire(window.langs('lang.label_30830320'), window.langs('lang.label_6e641a4c'), 'success');
    } catch (e) {
      console.error(e);
      await Swal.fire(window.langs('lang.error_title'), window.langs('lang.label_abccc58f'), 'error');
    }
  }

  // ---------------------------------------------------------------------------
  // Step operations
  // ---------------------------------------------------------------------------
  function addWorkflowStep() {
    $alpine.workflowForm.steps ??= [];
    $alpine.workflowForm.steps.push(newStep());
    renderWorkflowMermaid();
  }

  function removeWorkflowStep(index) {
    const steps = $alpine.workflowForm.steps;
    if (!Array.isArray(steps)) return;
    steps.splice(index, 1);
    renderWorkflowMermaid();
  }

  function moveWorkflowStep(index, delta) {
    const steps = $alpine.workflowForm.steps;
    if (!Array.isArray(steps)) return;
    const ni = index + delta;
    if (ni < 0 || ni >= steps.length) return;
    const tmp = steps[index];
    steps[index] = steps[ni];
    steps[ni] = tmp;
    renderWorkflowMermaid();
  }

  // ---------------------------------------------------------------------------
  // filteredWorkflows: computed getter (ARRAY)
  // ---------------------------------------------------------------------------
  function recomputeFilteredWorkflows() {
    // Base list
    const list = Array.isArray($alpine.availableWorkflows) ? $alpine.availableWorkflows.slice() : [];

    // Search keyword
    const rawQuery = $alpine.query ?? '';
    const q = String(rawQuery).trim().toLowerCase();

    let filtered = list;

    // Filter
    if (q.length > 0) {
      filtered = list.filter((w) => {
        const name = (w?.name ?? '').toLowerCase();

        let initName = (w?.initial_status_name ?? '').toLowerCase();
        if (!initName && typeof $alpine.statusLabel === 'function') {
          initName = String($alpine.statusLabel(w.initial_status_id) ?? '').toLowerCase();
        }

        const typeLabel = String(w.workflows_type || '').toLowerCase(); // ★ 追加

        return (
          name.includes(q) || initName.includes(q) || typeLabel.includes(q) // ★ ここで「定番」「販促物」もヒット
        );
      });
    }

    // Sort
    const k = $alpine.sortKey;
    const asc = !!$alpine.sortAsc;

    filtered.sort((a, b) => {
      let av = '';
      let bv = '';

      if (k === 'name') {
        av = (a?.name ?? '').toLowerCase();
        bv = (b?.name ?? '').toLowerCase();
      } else if (k === 'initial') {
        const aInit =
          a?.initial_status_name ??
          (typeof $alpine.statusLabel === 'function' ? $alpine.statusLabel(a.initial_status_id) : '') ??
          '';
        const bInit =
          b?.initial_status_name ??
          (typeof $alpine.statusLabel === 'function' ? $alpine.statusLabel(b.initial_status_id) : '') ??
          '';

        av = String(aInit).toLowerCase();
        bv = String(bInit).toLowerCase();
      } else {
        // updated_at (string "YYYY-MM-DD HH:MM:SS")
        av = a?.updated_at ?? '';
        bv = b?.updated_at ?? '';
      }

      if (av < bv) return asc ? -1 : 1;
      if (av > bv) return asc ? 1 : -1;
      return 0;
    });

    $alpine.filteredWorkflows = filtered;

    console.log('[recomputeFilteredWorkflows] available=', list.length, 'filtered=', filtered.length, 'q=', q);
  }

  $alpine.recomputeFilteredWorkflows = recomputeFilteredWorkflows;

  // ▼ 既存の esc を上書き
  function esc(text) {
    return String(text ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, "'")
      .replace(/\[/g, '(')
      .replace(/\]/g, ')')
      .replace(/→/g, '&rarr;'); // ★ Mermaid が壊れないように全角矢印をエスケープ
  }

  // ---------------------------------------------------------------------------
  // Mermaid text generator (simple, A/B/C 表示)
  // ---------------------------------------------------------------------------
  $alpine.mermaidTextForCurrentWorkflow = function () {
    const wf = $alpine.workflowForm || {};
    const steps = wf.steps || [];

    const lines = ['graph LR'];

    // ローカライズ済みラベルを組み込む（Mermaid 内で JS 呼び出ししない）
    const startLabel = esc(window.langs('lang.label_b91e64cf'));
    const emptyLabel = esc(window.langs('lang.label_47ca645f'));
    const labelA = esc(window.langs('lang.label_809ce667'));
    const labelB = esc(window.langs('lang.label_da6eb00b'));
    const labelC = esc(window.langs('lang.label_2b554854'));

    // Start ノード
    lines.push(`Start(["${startLabel}"])`);

    // ステップが 0 件の場合でも有効な Mermaid を返す
    if (!steps.length) {
      lines.push(`Start --> Empty[\"${emptyLabel}\"]`);
      return lines.join('\n');
    }

    steps.forEach((step, idx) => {
      const stepId = `S${idx + 1}`;
      const stepName = esc(step.name || `ステップ${idx + 1}`);
      const permLabel = permissionLabelFromValue(step.permission_type || '');
      const permEsc = esc(permLabel);

      const titleLabel = permEsc ? `${idx + 1}. ${stepName} (${permEsc})` : `${idx + 1}. ${stepName}`;

      // ステップノード
      lines.push(`${stepId}["${titleLabel}"]`);

      // 前のステップからの矢印
      if (idx === 0) {
        lines.push(`Start --> ${stepId}`);
      } else {
        const prevId = `S${idx}`;
        lines.push(`${prevId} --> ${stepId}`);
      }

      const app = step.approve || {};

      // A/B/C 用の最終ステータス名（未設定時も有効な文字列に）
      const blankName = esc(statusLabelFromId(app.order_status_blank) || window.langs('lang.label_bfcd5e5c'));
      const anyApprovedName = esc(
        statusLabelFromId(app.order_status_any_approved) || window.langs('lang.label_bfcd5e5c'),
      );
      const allRejectedName = esc(
        statusLabelFromId(app.order_status_all_rejected) || window.langs('lang.label_bfcd5e5c'),
      );

      const nodeBlank = `BL${idx + 1}`;
      const nodeAny = `AP${idx + 1}`;
      const nodeAll = `RJ${idx + 1}`;

      // A: 1件以上空白
      lines.push(`${stepId} --> ${nodeBlank}["${labelA}: ${blankName}"]`);

      // B: 1件以上承認
      lines.push(`${stepId} --> ${nodeAny}["${labelB}: ${anyApprovedName}"]`);

      // C: 全件却下
      lines.push(`${stepId} --> ${nodeAll}["${labelC}: ${allRejectedName}"]`);
    });

    return lines.join('\n');
  };

  // ---------------------------------------------------------------------------
  // Mermaid rendering
  // ---------------------------------------------------------------------------
  async function renderWorkflowMermaid() {
    const box = $alpine.$refs?.workflowMermaidBox;
    const raw = $alpine.$refs?.workflowMermaidRaw;

    if (!box || !window.mermaid) return;

    try {
      const text = $alpine.mermaidTextForCurrentWorkflow();

      if (raw) {
        raw.textContent = text;
      }

      const graphId = 'workflow-graph-' + Date.now();

      const res = await window.mermaid.render(graphId, text);
      const svg = res.svg || res;

      box.innerHTML = svg;
    } catch (e) {
      console.error('Workflow Mermaid render error', e);
      box.innerHTML =
        '<div class="text-[11px] text-gray-500 px-2 py-1 rounded bg-gray-50 border border-dashed border-gray-200">' +
        'プレビューを表示できません。設定内容をご確認ください。' +
        '</div>';
    }
  }
  function workflowsTypeLabel(code) {
    const v = String(code || '').trim();

    switch (v) {
      case 'teiban_shouhin':
        return window.langs('lang.label_e8e5b702');
      case 'hansoku_butsu':
        return window.langs('lang.promotional_materials');
      default:
        // 予期しない値はそのまま表示 or 空文字にしたければ '' に変更
        return v;
    }
  }

  $alpine.workflowsTypeLabel = workflowsTypeLabel;

  // ---------------------------------------------------------------------------
  // Accessibility live region helper
  // ---------------------------------------------------------------------------
  $alpine.announce = function (msg) {
    if (!this.$refs.live) return;
    this.$refs.live.textContent = '';
    setTimeout(() => {
      if (this.$refs.live) {
        this.$refs.live.textContent = msg;
      }
    }, 10);
  };

  // ---------------------------------------------------------------------------
  // Expose
  // ---------------------------------------------------------------------------
  $alpine.loadWorkflows = loadWorkflows;
  $alpine.openCreateWorkflow = openCreateWorkflow;
  $alpine.startEditWorkflow = startEditWorkflow;
  $alpine.saveWorkflow = saveWorkflow;
  $alpine.deleteWorkflow = deleteWorkflow;
  $alpine.addWorkflowStep = addWorkflowStep;
  $alpine.removeWorkflowStep = removeWorkflowStep;
  $alpine.moveWorkflowStep = moveWorkflowStep;
  $alpine.closeWorkflowDialog = closeWorkflowDialog;
  $alpine.renderWorkflowMermaid = renderWorkflowMermaid;
  $alpine.cloneWorkflow = cloneWorkflow;
  $alpine.startEditWorkflowById = startEditWorkflowById;

  // ---------------------------------------------------------------------------
  // Live updates
  // ---------------------------------------------------------------------------
  $alpine.$nextTick?.(() => {
    renderWorkflowMermaid();
  });

  $alpine.$watch?.('workflowForm.initial_status_id', () => {
    renderWorkflowMermaid();
  });

  $alpine.$watch?.('workflowForm.steps', () => {
    renderWorkflowMermaid();
  });

  $alpine.$watch?.('query', () => {
    recomputeFilteredWorkflows();
  });

  $alpine.$watch?.('sortKey', () => {
    recomputeFilteredWorkflows();
  });

  $alpine.$watch?.('sortAsc', () => {
    recomputeFilteredWorkflows();
  });

  // ---------------------------------------------------------------------------
  // Initial load
  // ---------------------------------------------------------------------------
  await loadStatuses(); // 先にステータス
  await loadWorkflows(); // 次にワークフロー
  await loadNotificationPatterns();
}
