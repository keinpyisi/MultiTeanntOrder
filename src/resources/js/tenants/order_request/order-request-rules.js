// ------------------------------
// Factory for order list rules
// ------------------------------
export default function createOrderListRules(config = {}) {
  // ---------------------------------------------------------------------------
  // Config injected by Blade into window.*
  // (see OrderController@index -> $header_js_variables)
  // ---------------------------------------------------------------------------
  const cfg = {
    // Super roles (ADMIN or SUPPLIER) bypass all gate checks
    isSuperRole: !!window.isSuperRole,

    // Invoice linking
    invoiceUrlTemplate: window.invoiceUrlTemplate,

    // Statuses / gates (still used by deliverGateVisible / invoiceVisible)
    rejectStatusIds: window.rejectStatusIds, // number[]
    hqApprovedStatusId: window.hqApprovedStatusId, // number
    supplierApprovedStatusId: window.supplierApprovedStatusId, // number

    // User / scope / limits
    supplierIds: window.supplierIds, // number[] suppliers the user can act on
    currentUserId: window.currentUserId, // number
    maxSupplierApprovals: window.maxSupplierApprovals, // number
    maxHqApprovals: window.maxHqApprovals, // number
    hqStoreScopeIds: window.hqStoreScopeIds, // number[] stores in HQ / store-manager scope
  };

  // ------------------------------
  // Generic helpers
  // ------------------------------
  const toArr = (x) => {
    if (!x) return [];
    if (Array.isArray(x)) return x;
    if (typeof x === 'object') return Object.values(x);
    return [x];
  };

  const num = (v) => Number(v ?? NaN);

  const isOrderRejected = (record) => {
    if (!record) return false;
    const approvals = toArr(record.approvals);
    return approvals.some((a) => a?.rejected === true);
  };

  // ------------------------------
  // Approval helpers (used by rules)
  // ------------------------------
  const getApprovals = (r) => toArr(r?.approvals);

  /**
   * For “is I already do?”
   * Try to match current user to approval record.
   * Adjust fields (user_user_id / user_id) to your actual structure.
   */
  const hasMyApproval = (approvals) => {
    const myId = num(cfg.currentUserId);
    if (!Number.isFinite(myId)) return false;

    return approvals.some((u) => {
      const uid = num(u?.user_id ?? u?.id);
      return uid === myId;
    });
  };

  // ---------------------------------------------------------------------------
  // WORKFLOW STEPS + step_type
  // ---------------------------------------------------------------------------
  /**
   * Get all workflow steps for the order, sorted by position.
   * (main_category.workflow preferred, fallback to record.workflow)
   */
  function getWorkflowSteps(record) {
    const wf = record?.workflow;
    const steps = toArr(wf?.steps).slice();
    steps.sort((a, b) => {
      const pa = Number(a.id ?? 0);
      const pb = Number(b.id ?? 0);
      if (pa !== pb) return pa - pb;
      return Number(a.id ?? 0) - Number(b.id ?? 0);
    });

    return steps;
  }
  function getNextStep(steps, currentId) {
    // Normalize & sort by position or id
    const sorted = [...steps].sort((a, b) => Number(a.position) - Number(b.position));

    // If currentId is null → return first step
    if (currentId == null) {
      return sorted[0] ?? null;
    }

    // Find index of the current step
    const idx = sorted.findIndex((s) => Number(s.id) === Number(currentId));

    // If NOT found → fallback to first step
    if (idx === -1) {
      return sorted[0] ?? null;
    }

    // If found but last one → return null (or stay same)
    if (idx === sorted.length - 1) {
      return null; // or return sorted[idx]
    }

    // Otherwise return NEXT step
    return sorted[idx + 1];
  }

  /**
   * Can this user_type (permission_type) act on an APPROVAL step
   * based on workflow steps & approvals?
   *
   * Uses only steps where step_type === 'approval'.
   *
   * RULE:
   *  - Filter steps: step_type === 'approval' && permission_type === user_type.
   *  - If there is NO approval for this user_type yet:
   *      -> If there is at least one such step, return true.
   *  - If there ARE approvals for this user_type:
   *      -> Find the max(position) among those workflow_steps.
   *      -> If there exists another approval step for this permission_type with
   *         position > that, return true.
   *  - Otherwise return false.
   */
  function canActByStep(record, user_type) {
    const steps = getWorkflowSteps(record);
    if (!steps.length) return false;

    // All approval steps for this role
    const roleSteps = steps.filter((s) => s.step_type === 'approval' && s.permission_type === user_type);
    if (!roleSteps.length) return false;

    const approvalStep = steps.filter((s) => s.step_type === 'approval');
    const approvals = toArr(record?.approvals);

    // All approval steps for this role

    // ---- latestPos: 最大の承認済みステップ position/id ----
    let latestStepId = null;

    approvals.forEach((a) => {
      const st = a?.workflow_step;
      if (!st) return;

      if (st.step_type !== 'approval') return;

      const stepId = Number(st.id);
      if (!Number.isFinite(stepId)) return;

      if (latestStepId === null || stepId > latestStepId) {
        latestStepId = stepId;
      }
    });
    //console.log('latestStepId: ', latestStepId);
    // const next_step = getNextStep(approvalStep, latestStepId);
    // ////console.log("NEXT STEP",next_step);
    // if (!next_step?.permission_type) {
    //   return false;
    // }
    //////console.log(next_step.permission_type);
    let latestApprovedId = latestStepId;
    const currentStep = approvalStep.find((s) => {
      const idNum = Number(s.id);
      if (!Number.isFinite(idNum)) return false;
      return latestApprovedId === null || idNum >= latestApprovedId;
    });
    //console.log('currentStep: ', currentStep);
    if (!currentStep) {
      // No next approval step -> no one can act
      return false;
    }
    // Check user permission type
    if (user_type !== currentStep.permission_type) {
      return false;
    }

    // ---- 商品側の「未処理フラグ」チェック ----
    const products = record;
    let hasPendingConfirm = false;
    if (user_type === 'supplier') {
      // supplier_confirmed が false / 0 / null / undefined の商品が1件でもある？
      hasPendingConfirm = products.supplier_confirmed;
    } else if (user_type === 'store_manager') {
      hasPendingConfirm = products.store_manager_confirmed;
    } else if (user_type === 'hq_manager') {
      hasPendingConfirm = products.hq_confirmed;
    } else if (user_type === 'deliver') {
      hasPendingConfirm = products.deliver_confirmed;
    }
    // 全商品が処理済みならボタンは出さない
    return !hasPendingConfirm;
  }

  function canDeliverByStep(record, user_type) {
    if (!record) return false;
    const steps = getWorkflowSteps(record);
    if (!steps.length) return false;

    // All approval steps for this role
    const roleSteps = steps.filter((s) => s.step_type === 'delivery' && s.permission_type === user_type);
    if (!roleSteps.length) return false;

    const approvalStep = steps.filter((s) => s.step_type === 'delivery');
    const approvals = toArr(record?.approvals);

    // All approval steps for this role

    // ---- latestPos: 最大の承認済みステップ position/id ----
    let latestStepId = null;

    approvals.forEach((a) => {
      const st = a?.workflow_step;
      if (!st) return;

      if (st.step_type !== 'delivery') return;

      const stepId = Number(st.id);
      if (!Number.isFinite(stepId)) return;

      if (latestStepId === null || stepId >= latestStepId) {
        latestStepId = stepId;
      }
    });
    let latestApprovedId = latestStepId;
    const currentStep = approvalStep.find((s) => {
      const idNum = Number(s.id);
      if (!Number.isFinite(idNum)) return false;
      return latestApprovedId === null || idNum >= latestApprovedId;
    });
    if (!currentStep) {
      // No next approval step -> no one can act
      return false;
    }
    // Check user permission type
    if (user_type !== currentStep.permission_type) {
      return false;
    }

    // ---- 商品側の「未処理フラグ」チェック ----
    const products = record;

    var hasSupplierApproval = products.supplier_confirmed; // true / false
    var hasDeliverConfirm = products.deliver_confirmed; // true / false

    // want: supplier_confirmed = true AND deliver_confirmed = false
    return hasSupplierApproval && !hasDeliverConfirm;
  }

  // ------------------------------
  // VISIBILITY RULES (with step_type restrictions)
  // ------------------------------

  /**
   * 1) Supplier Approve / Reject Buttons
   *
   * Uses step_type === 'approval'.
   *
   * RULE:
   *   - super role → always show
   *   - else:
   *       canTouchProducts(record) is true
   *       AND order is in my store scope (jsStoreCheck)
   *       AND I have not approved yet
   *       AND approval-step-based permission allows 'supplier' to act now
   */
  function supplierBtnVisible(record) {
    if (!record) return false;
    // 1) オーダー自体が完全却下ならボタン非表示
    if (isOrderRejected(record)) return false;

    // 2) スーパー権限（管理者 / 本部など）は常に表示
    if (cfg.isSuperRole) return true;

    // 3) 自分の担当サプライヤーかどうかチェック
    //    record 側に supplier_id がどこに入ってくるかは環境に合わせて調整
    const supplierId = record?.supplier_supplier_id ?? record?.supplier?.supplier_id ?? null;

    // supplier 情報がそもそもなければ表示しない
    if (!supplierId) return false;

    // supplierIds が配列の場合、自分の担当に含まれているか確認
    if (Array.isArray(supplierIds)) {
      const isMySupplier = supplierIds.includes(supplierId);
      if (!isMySupplier) return false;
    } else if (supplierIds != null) {
      // 万が一 supplierIds が単一 ID だった場合の保険
      if (supplierId !== supplierIds) return false;
    }

    // 4) 承認済みか、ステップ的にアクション可能かチェック
    const approvals = getApprovals(record);
    const already = hasMyApproval(approvals);
    const stepOk = canActByStep(record, 'supplier');
    ////console.log("Supplier: ", stepOk);
    return !already && stepOk;
  }

  /**
   * 2) Store Manager Approve / Reject Buttons
   *
   * Uses step_type === 'approval'.
   *
   * RULE:
   *   - super role → always show
   *   - else:
   *       order is in my store scope
   *       AND I have not approved yet
   *       AND approval-step-based permission allows 'store_manager' to act now
   */
  function storeManagerBtnVisible(record) {
    if (!record) return false;
    if (cfg.isSuperRole) return true;

    // ✨ Rejected orders cannot be approved again
    if (isOrderRejected(record)) return false;
    const approvals = getApprovals(record);
    //const inStoreScope = jsStoreCheck(record);
    const already = hasMyApproval(approvals);
    const stepOk = canActByStep(record, 'store_manager');
    return !already && stepOk;
  }

  /**
   * 3) HQ Approve / Reject Buttons
   *
   * Uses step_type === 'approval'.
   *
   * RULE:
   *   - super role → always show
   *   - else:
   *       order is in my HQ scope (same jsStoreCheck)
   *       AND I have not approved yet
   *       AND approval-step-based permission allows 'hq_manager' to act now
   */
  function hqBtnVisible(record) {
    if (!record) return false;
    if (cfg.isSuperRole) return true;

    // ✨ Rejected orders cannot be approved again
    if (isOrderRejected(record)) return false;

    const approvals = getApprovals(record);
    //const inStoreScope = jsStoreCheck(record);
    const already = hasMyApproval(approvals);
    const stepOk = canActByStep(record, 'hq_manager');
    //console.log('HONBU: ', already);
    //console.log('HONBU: ', stepOk);
    return !already && stepOk;
  }

  function rejectConfirmVisiable(record) {
    if (!record) return false;
    const myId = Number(cfg.currentUserId);
    if (record?.rejected_confirm) {
      return false;
    }
    return myId === record.user_id && isOrderRejected(record) === true;
  }

  /**
   * 4) Deliver / Force-Reject gate:
   *
   * For deliver, use step_type === 'delivery'.
   *
   * RULE:
   *  - Must have at least one delivery step in the workflow (step_type === 'delivery').
   *  - super role bypass, not rejected
   *  - HQ has approved at least once (ever)
   *  - Supplier is currently approved (active) OR approval recorded
   *
   * (So we combine your status/approval rules + workflow step_type === 'delivery'.)
   */
  function deliverGateVisible(record) {
    if (!record) return false;
    // 2) Order is fully rejected → cannot show
    if (isOrderRejected(record)) return false;
    //   // 3) Super role can always see
    if (cfg.isSuperRole) return true;
    // 3) 自分の担当サプライヤーかどうかチェック
    //    record 側に supplier_id がどこに入ってくるかは環境に合わせて調整
    const supplierId = record?.supplier_supplier_id ?? record?.supplier?.supplier_id ?? null;

    // supplier 情報がそもそもなければ表示しない
    if (!supplierId) return false;

    // supplierIds が配列の場合、自分の担当に含まれているか確認
    if (Array.isArray(supplierIds)) {
      const isMySupplier = supplierIds.includes(supplierId);
      if (!isMySupplier) return false;
    } else if (supplierIds != null) {
      // 万が一 supplierIds が単一 ID だった場合の保険
      if (supplierId !== supplierIds) return false;
    }

    const approvals = getApprovals(record);
    //const inStoreScope = jsStoreCheck(record);
    const already = hasMyApproval(approvals);
    const stepOk = canDeliverByStep(record, 'supplier');
    ////console.log("Deliver: ", stepOk);

    return already && stepOk;
  }

  // ---------------------------------------------------------------------------
  // Expose for Blade (used by showIf strings)
  // ---------------------------------------------------------------------------
  return {
    cfg,
    isOrderRejected,
    getWorkflowSteps,
    getNextStep,
    canActByStep,
    canDeliverByStep,
    supplierBtnVisible,
    storeManagerBtnVisible,
    hqBtnVisible,
    deliverGateVisible,
    rejectConfirmVisiable,
  };
}
