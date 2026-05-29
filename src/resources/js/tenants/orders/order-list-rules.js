// resources/js/tenants/orders/order-list-rules.js

// ------------------------------
// Factory for order list rules
// ------------------------------
export default function createOrderListRulesOrder(config = {}) {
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
    hqStoreScopeIds: config.hqStoreScopeIds ?? window.hqStoreScopeIds, // number[] stores in HQ / store-manager scope
    categoriesWithRequestForm: config.categoriesWithRequestForm ?? window.categoriesWithRequestForm, // number[] categories that have an order form template
    categoriesWithInvoice: config.categoriesWithInvoice ?? window.categoriesWithInvoice, // number[] categories that have an invoice template
  };
  /**
   * Collect all "rejected" status IDs from:
   *  - global cfg.rejectStatusIds
   *  - workflow.reject_status_id / workflow.reject_status_ids
   *  - each step.reject_status_id (and related fields)
   */
  function collectRejectStatusIds(record) {
    const set = new Set();
    const add = (v) => {
      const n = num(v);
      if (Number.isFinite(n)) set.add(n);
    };

    // 1) Global from Blade (legacy / fallback)
    (cfg.rejectStatusIds ?? []).forEach(add);

    // 3) From each workflow step (per-step reject mapping)
    const steps = getWorkflowSteps(record);
    steps.forEach((s) => {
      add(s.reject_status_id);
      add(s.order_status_all_rejected_id);
      add(s.order_status_any_rejected_id);
      add(s.order_status_reject_id);
    });

    return Array.from(set);
  }

  // ------------------------------
  // Generic helpers
  // ------------------------------
  const toArr = (x) => (Array.isArray(x) ? x : x ? [x] : []);
  const num = (v) => Number(v ?? NaN);

  const pickStatus = (r) =>
    num(
      r?.status_status_id ??
        r?.status?.status_id ??
        r?.status?.id ??
        r?.order_status?.order_status_id ??
        r?.order_status?.id ??
        r?.order_status_id ??
        r?.status_id,
    );

  // Treat del_flag truthily as “inactive”; falsy/empty as “active”
  const isActive = (s) => {
    const v = s?.del_flag;
    return v === false || v === 0 || v === '0' || v == null || v === 'f' || v === 'false';
  };

  /**
   * Current order status:
   * 1) Prefer flattened fields on the record
   * 2) Else take the last active item from order_has_status / order_has_statuses
   */
  const currentOrderStatus = (record) => {
    const top = num(
      record?.status_status_id ??
        record?.status?.status_id ??
        record?.status?.id ??
        record?.order_status?.order_status_id ??
        record?.order_status?.id ??
        record?.order_status_id ??
        record?.status_id,
    );
    if (Number.isFinite(top)) return top;

    const a = toArr(record?.order_has_status).filter(isActive);
    if (a.length) return pickStatus(a.at(-1));

    const b = toArr(record?.order_has_statuses).filter(isActive);
    if (b.length) return pickStatus(b.at(-1));

    return NaN;
  };

  const isOrderRejected = (record) => {
    // 1) Gather all reject-status IDs from workflow + cfg fallback
    const rej = collectRejectStatusIds(record);
    if (!rej.length) {
      // if no reject IDs are defined anywhere, treat as "not rejected"
      return false;
    }

    // 2) Check the "current" order status first
    const cur = currentOrderStatus(record);
    if (rej.includes(cur)) return true;

    // 3) Fallback: scan all active timeline statuses
    const hasRejectIn = (collection) =>
      toArr(collection)
        .filter(isActive)
        .some((s) => rej.includes(pickStatus(s)));

    const inA = hasRejectIn(record?.order_has_status);
    const inB = hasRejectIn(record?.order_has_statuses);

    return inA || inB;
  };

  // Timeline / approvals convenience
  const timelineAny = (record, id) =>
    toArr(record?.order_has_status).some((s) => pickStatus(s) === id) ||
    toArr(record?.order_has_statuses).some((s) => pickStatus(s) === id);

  const approvalsAny = (record, id) =>
    toArr(record?.approval_users).some((a) => {
      const sid = num(a?.status_status_id ?? a?.status?.status_id ?? a?.status?.id);
      return sid === id;
    });

  // ------------------------------
  // Approval helpers (used by rules)
  // ------------------------------
  const getApprovals = (r) => toArr(r?.approval_users);

  /**
   * “Any supplier approval exists” – kept for deliverGateVisible, etc.
   */
  const hasAnySupplierApproval = (approvals) =>
    approvals.some((u) => {
      const sid = u?.supplier_supplier_id;
      return sid === 0 || sid === '0' || (sid != null && sid !== '' && Number(sid) >= 0);
    });

  const hasAnyHqApproval = (approvals) => approvals.some((u) => u?.supplier_supplier_id == null);

  /**
   * For “is I already do?”
   * Try to match current user to approval record.
   * Adjust fields (user_user_id / user_id) to your actual structure.
   */
  const hasMyApproval = (approvals) => {
    const myId = num(cfg.currentUserId);
    if (!Number.isFinite(myId)) return false;

    return approvals.some((u) => {
      const uid = num(u?.user_user_id ?? u?.user_id ?? u?.id);
      return uid === myId;
    });
  };
  const hasMyApprovalDelivery = (approvals, record) => {
    const myId = Number(cfg.currentUserId);
    if (!Number.isFinite(myId)) return false;

    const products = Array.isArray(record?.products) ? record.products : [];

    return approvals.some((u) => {
      const uid = Number(u?.user_user_id ?? u?.user_id ?? u?.id);
      if (uid !== myId) return false;

      // User found → now check product delivery status
      return products.some((p) => p?.deliver_confirmed === true || p?.deliver_confirmed === 1);
    });
  };
  const hasMyApprovalSupplier = (approvals, record) => {
    const myId = Number(cfg.currentUserId);
    if (!Number.isFinite(myId)) return false;

    const mySupplierIds = toArr(cfg.supplierIds)
      .map((v) => Number(v))
      .filter((v) => Number.isFinite(v));

    const products = Array.isArray(record?.products) ? record.products : [];
    const myProducts = products.filter((p) => {
      const sid = Number(p?.supplier_supplier_id ?? p?.product?.supplier_supplier_id);
      return mySupplierIds.includes(sid);
    });

    const approvedByMeInSupplierLane = approvals.some((u) => {
      const uid = Number(u?.user_user_id ?? u?.user_id ?? u?.id);
      if (uid !== myId) return false;

      const laneSupplierId = Number(u?.supplier_supplier_id);
      if (Number.isFinite(laneSupplierId) && laneSupplierId > 0) {
        return mySupplierIds.includes(laneSupplierId);
      }
      return false;
    });

    // Supplier is considered "already approved" only when their own items are fully confirmed.
    const allMyProductsConfirmed =
      myProducts.length > 0 && myProducts.every((p) => p?.supplier_confirmed === true || p?.supplier_confirmed === 1);

    return approvedByMeInSupplierLane || allMyProductsConfirmed;
  };

  /**
   * For supplier: can I touch these products?
   */
  const canTouchProducts = (record) => {
    const mySupplierIds = cfg.supplierIds ?? [];
    return toArr(record?.products).some((p) => mySupplierIds.includes(num(p?.product?.supplier_supplier_id)));
  };

  /**
   * For store manager / HQ: is this order in my store scope?
   */
  const jsStoreCheck = (record) => {
    const scope = cfg.hqStoreScopeIds ?? [];
    return toArr(record?.order_has_stores).some((s) => scope.includes(num(s?.store_store_id)));
  };

  // ---------------------------------------------------------------------------
  // WORKFLOW STEPS + step_type
  // ---------------------------------------------------------------------------
  /**
   * Get all workflow steps for the order, sorted by position.
   * (main_category.workflow preferred, fallback to record.workflow)
   */
  function getWorkflowSteps(record) {
    const wf = record?.main_category?.workflow || record?.workflow;
    const steps = toArr(wf?.steps).slice();

    steps.sort((a, b) => {
      const pa = Number(a.position ?? 0);
      const pb = Number(b.position ?? 0);
      if (pa !== pb) return pa - pb;
      return Number(a.id ?? 0) - Number(b.id ?? 0);
    });

    return steps;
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

    const approvals = toArr(record?.approval_users);

    // All approval steps for this role
    const roleSteps = steps.filter((s) => s.step_type === 'approval' && s.permission_type === user_type);
    if (!roleSteps.length) return false;

    // ---- latestPos: 最大の承認済みステップ position/id ----
    let latestId = null;

    approvals.forEach((a) => {
      if (!isRealApprovalAction(a)) return; // ✅ ignore crew seed record

      const st = a?.workflow_step;
      if (!st || st.step_type !== 'approval') return;

      const id = Number(st.id ?? 0);
      if (!Number.isFinite(id) || id <= 0) return;

      if (latestId === null || id > latestId) latestId = id;
    });
    // ✅ LOG: current / prev / next (overall approval lane)
    const lane = getPrevCurrentNextStepById(steps, latestId);

    // Optional: also compute role-specific "next step for this user_type"
    const roleLane = getPrevCurrentNextStepById(
      steps.filter((s) => s.step_type === 'approval' && s.permission_type === user_type),
      latestId,
    );

    if (!!window.APP_DEBUG) {
      console.log('[Workflow Debug]', {
        user_type,
        latestId,
        prev: lane.prev,
        current: lane.current,
        next: lane.next,
        // handy
        allApprovalIds: lane.approvalSteps.map((s) => s.id),
        roleApprovalIds: roleLane.approvalSteps.map((s) => s.id),
        roleNext: roleLane.next,
      });
    }

    // ✅ HARD RULE:
    // allow ONLY if current step belongs to this role
    if (!lane.current || lane.current.permission_type !== user_type) {
      return false;
    }

    // ---- 商品側の「未処理フラグ」チェック ----
    const products = Array.isArray(record.products) ? record.products : [];
    let hasPendingConfirm = false;

    if (user_type === 'supplier') {
      // supplier_confirmed が false / 0 / null / undefined の商品が1件でもある？
      hasPendingConfirm = products.some((p) => !p?.supplier_confirmed);
    } else if (user_type === 'store_manager') {
      hasPendingConfirm = products.some((p) => !p?.store_manager_confirmed);
    } else if (user_type === 'hq_manager') {
      hasPendingConfirm = products.some((p) => !p?.hq_confirmed);
    } else if (user_type === 'deliver') {
      hasPendingConfirm = products.some((p) => !p?.deliver_confirmed);
    }

    // 全商品が処理済みならボタンは出す
    if (!hasPendingConfirm) {
      return true;
    }
    // ---- CASE 1: まだ承認が1つもない → 一番最初の承認ステップのロールだけ実行可 ----
    if (latestId === null) {
      const firstApprovalStep = steps.find((s) => s.step_type === 'approval');
      if (!firstApprovalStep) return false;
      // その最初の承認ステップのロール && 未処理商品あり のときだけ true
      return firstApprovalStep.permission_type === user_type && hasPendingConfirm;
    }

    // ---- CASE 2: すでに何かしら承認がある ----
    // このロールが「最新承認ステップより後のステップ」を持っているか？
    const canActLater = roleSteps.some((s) => {
      const pos = Number(s.id ?? 0);
      return Number.isFinite(pos) && pos >= latestId;
    });

    // ★ ここを修正：ステップ順条件 + 未処理商品あり の両方を満たしたら実行可
    return canActLater;
  }
  function isRealApprovalAction(a) {
    // only count approvals that actually did something
    if (
      a?.store_manager_confirmed === true ||
      a?.store_manager_confirmed === 1 ||
      a?.hq_confirmed === true ||
      a?.hq_confirmed === 1 ||
      a?.delivery_confirm === true ||
      a?.delivery_confirm === 1
    ) {
      return true;
    }
    // Supplier approvals record workflow_steps_id + workflow_step (no *_confirmed on order_has_approve)
    const st = a?.workflow_step;
    const wid = num(a?.workflow_steps_id);
    if (st && st.step_type === 'approval' && st.permission_type === 'supplier' && Number.isFinite(wid) && wid > 0) {
      return true;
    }
    return false;
  }

  function getPrevCurrentNextStep(steps, latestPos) {
    // Only approval steps, sorted by numeric id (your code uses id as "pos")
    const approvalSteps = (Array.isArray(steps) ? steps : [])
      .filter((s) => s && s.step_type === 'approval')
      .slice()
      .sort((a, b) => Number(a?.id ?? 0) - Number(b?.id ?? 0));

    if (!approvalSteps.length) {
      return { prev: null, current: null, next: null, approvalSteps };
    }

    // No approvals yet → "next" is the first approval step
    if (latestPos == null) {
      return { prev: null, current: null, next: approvalSteps[0] ?? null, approvalSteps };
    }

    // Find the latest approved step in the sorted list
    const idx = approvalSteps.findIndex((s) => Number(s?.id ?? NaN) === Number(latestPos));

    // If we can't find exact match, approximate:
    // current = last step whose id <= latestPos, next = first step whose id > latestPos
    if (idx === -1) {
      let current = null;
      for (const s of approvalSteps) {
        if (Number(s?.id ?? 0) <= Number(latestPos)) current = s;
      }
      const currentIdx = current ? approvalSteps.indexOf(current) : -1;
      return {
        prev: currentIdx > 0 ? approvalSteps[currentIdx - 1] : null,
        current: current,
        next: approvalSteps.find((s) => Number(s?.id ?? 0) > Number(latestPos)) ?? null,
        approvalSteps,
      };
    }

    return {
      prev: idx > 0 ? approvalSteps[idx - 1] : null,
      current: approvalSteps[idx] ?? null,
      next: approvalSteps[idx + 1] ?? null,
      approvalSteps,
    };
  }
  function getPrevCurrentNextStepById(allSteps, latestApprovedStepId) {
    const approvalSteps = (Array.isArray(allSteps) ? allSteps : [])
      .filter((s) => s?.step_type === 'approval')
      .slice()
      .sort((a, b) => Number(a.id ?? 0) - Number(b.id ?? 0));

    if (!approvalSteps.length) {
      return { prev: null, current: null, next: null, approvalSteps };
    }

    // If nothing approved yet, current is the first approval step
    if (latestApprovedStepId == null) {
      return {
        prev: null,
        current: approvalSteps[0],
        next: approvalSteps[1] ?? null,
        approvalSteps,
      };
    }

    const idx = approvalSteps.findIndex((s) => Number(s.id) === Number(latestApprovedStepId));

    // If we can't find it (data mismatch), safest: start from first
    if (idx === -1) {
      return {
        prev: null,
        current: approvalSteps[0],
        next: approvalSteps[1] ?? null,
        approvalSteps,
      };
    }

    // After a step is approved, the *next* step becomes current
    return {
      prev: approvalSteps[idx] ?? null,
      current: approvalSteps[idx + 1] ?? null,
      next: approvalSteps[idx + 2] ?? null,
      approvalSteps,
    };
  }

  function canDeliverByStep(record, user_type) {
    const products = Array.isArray(record.products) ? record.products : [];

    // 1. Check if ALL deliver_confirmed == true
    const allDeliverConfirmed = products.length > 0 && products.every((p) => p?.deliver_confirmed === true);
    // 2. Check user-specific confirmations
    let allUserConfirmed = false;

    if (user_type === 'supplier') {
      allUserConfirmed = products.length > 0 && products.every((p) => Boolean(p?.supplier_confirmed) === true);
    }

    if (user_type === 'hq_manager') {
      allUserConfirmed = products.length > 0 && products.every((p) => Boolean(p?.hq_confirmed));
    }

    if (user_type === 'store_manager') {
      allUserConfirmed = products.length > 0 && products.every((p) => Boolean(p?.store_manager_confirmed));
    }

    // 3. BOTH must be true:
    //    - allUserConfirmed == true
    //    - allDeliverConfirmed == false
    return allUserConfirmed && !allDeliverConfirmed;
  }

  /**
   * Delivery-related: only check steps where step_type === 'delivery'.
   * This is used to gate deliver button visibility.
   */
  function hasDeliveryStep(record) {
    const steps = getWorkflowSteps(record);
    return steps.some((s) => s.step_type === 'delivery');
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
    // 2) Order is fully rejected → cannot show
    if (isOrderRejected(record)) return false;

    // 3) Super role can always see
    if (cfg.isSuperRole) return true;

    const stepOkSupplier = canActByStep(record, 'supplier');
    const products = Array.isArray(record.products) ? record.products : [];
    const mySupplierIds = toArr(cfg.supplierIds)
      .map((v) => Number(v))
      .filter((v) => Number.isFinite(v));
    const myProducts = products.filter((p) => {
      const sid = Number(p?.supplier_supplier_id ?? p?.product?.supplier_supplier_id);
      return mySupplierIds.includes(sid);
    });

    // Show button only when this supplier still has unconfirmed own items.
    const hasPendingMyConfirm = myProducts.some((p) => {
      const v = p?.supplier_confirmed;
      return v === 0 || v === false || v === null || v === undefined;
    });

    const approvals = getApprovals(record);
    const already = hasMyApprovalSupplier(approvals, record);
    // Supplier can proceed only after HQ has actually approved (not just "HQ is current step").
    const hqApproved = approvals.some((a) => {
      if (!isRealApprovalAction(a)) return false;
      const st = a?.workflow_step;
      if (st?.step_type === 'approval' && st?.permission_type === 'hq_manager') return true;
      return a?.hq_confirmed === true || a?.hq_confirmed === 1;
    });
    // Keep supplier lane open for remaining suppliers after HQ approval.
    const stepOk = stepOkSupplier || hqApproved;
    const visible = hasPendingMyConfirm && stepOk && !already;

    if (window.APP_DEBUG) {
      console.log('[supplierBtnVisible]', {
        orderId: record?.id ?? record?.order_id,
        currentUserId: cfg.currentUserId,
        supplierIds: mySupplierIds,
        stepOkSupplier,
        hqApproved,
        stepOk,
        hasPendingMyConfirm,
        already,
        visible,
        myProducts: myProducts.map((p) => ({
          productOrderId: p?.product_order_id,
          productId: p?.product_product_id ?? p?.product?.product_id,
          supplierId: p?.supplier_supplier_id ?? p?.product?.supplier_supplier_id,
          supplierConfirmed: p?.supplier_confirmed,
        })),
        approvals: (approvals || []).map((a) => ({
          orderApproveId: a?.order_approve_id,
          userId: a?.user_id ?? a?.user_user_id ?? a?.id,
          supplierId: a?.supplier_supplier_id,
          workflowStepId: a?.workflow_steps_id ?? a?.workflow_step?.id,
          permissionType: a?.workflow_step?.permission_type,
          stepType: a?.workflow_step?.step_type,
          statusName: a?.status_name,
          hqConfirmed: a?.hq_confirmed,
        })),
      });
    }

    return visible;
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
    const inStoreScope = jsStoreCheck(record);
    const already = hasMyApproval(approvals);
    const stepOk = canActByStep(record, 'store_manager');
    // -------- supplier_confirmed チェック --------
    const products = Array.isArray(record.products) ? record.products : [];

    // store_manager_confirmed が 0 / false / null / undefined の商品が1つでもあるか？
    const hasPendingConfirm = products.some((p) => {
      const v = p?.store_manager_confirmed;
      return v === 0 || v === false || v === null || v === undefined;
    });
    if (window.APP_DEBUG) {
      console.log('[storeManagerBtnVisible]', {
        orderId: record?.id,
        inStoreScope,
        already,
        stepOk,
        hasPendingConfirm,
        currentUserId: cfg.currentUserId,
        approvalUserIds: (approvals || []).map((a) => a?.user_id ?? a?.user_user_id ?? a?.id),
        productFlags: (products || []).map((p) => p?.store_manager_confirmed),
      });
    }

    return inStoreScope && !already && stepOk && hasPendingConfirm;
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
    // console.log(stepOk);
    // // console.log(inStoreScope);
    // console.log(already);
    // console.log(approvals);
    const products = Array.isArray(record.products) ? record.products : [];
    // store_manager_confirmed が 0 / false / null / undefined の商品が1つでもあるか？
    const hasPendingConfirm = products.some((p) => {
      const v = p?.hq_confirmed;
      return v === 0 || v === false || v === null || v === undefined;
    });

    return !already && stepOk && hasPendingConfirm;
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
    const approvals = getApprovals(record);

    // 1) No delivery step in workflow → never show
    if (!hasDeliveryStep(record)) return false;

    // 2) Order is fully rejected → cannot show
    if (isOrderRejected(record)) return false;

    // 3) Super role can always see
    if (cfg.isSuperRole) return true;

    // 4) Can this user act by step?
    const supplier_ok = canDeliverByStep(record, 'supplier');
    const hq_manager_ok = canDeliverByStep(record, 'hq_manager');
    const store_manager_ok = canDeliverByStep(record, 'store_manager');
    const already = hasMyApprovalDelivery(approvals, record);

    const products = Array.isArray(record.products) ? record.products : [];

    // store_manager_confirmed が 0 / false / null / undefined の商品が1つでもあるか？
    const isConfirming = products.some((p) => {
      const v = p?.deliver_confirmed;
      return v === 1 || v === true;
    });
    //console.log(supplier_ok);
    // 5) Show only if:
    //    - some role step is available for this user
    //    - AND I have not already done delivery-confirm
    //const anyRoleCanDeliver = supplier_ok || hq_manager_ok || store_manager_ok;
    // console.log(hq_manager_ok);
    // console.log(store_manager_ok);
    return supplier_ok && !isConfirming && !already;
  }

  /**
   * 5) Invoice visible only AFTER supplier approval.
   * Super role bypasses as usual.
   */
  function invoiceVisible(record) {
    if (!record) return false;

    const mainCategoryId = num(record.product_main_category_id);
    // console.log('Invoice - Main Cat ID:', mainCategoryId);
    // console.log('categoriesWithInvoice:', cfg.categoriesWithInvoice);

    // Must have a template defined for this category
    // (We check this even for super roles to ensure the button is hidden if the template is empty)
    if (!toArr(cfg.categoriesWithInvoice).map(num).includes(mainCategoryId)) {
      return false;
    }

    if (cfg.isSuperRole) return true;

    // If order has rejections and reached the last step, it's rejected. Hide invoice.
    const products = toArr(record?.products);
    const hasRejected = products.some((p) => p?.rejected === true || p?.product?.rejected === true);
    const totalSteps = num(record?.total_workflow_steps);
    const lastStepApproved = toArr(record?.approval_users).some((a) => {
      const stepPos = num(a?.workflow_step?.position);
      return stepPos > 0 && stepPos === totalSteps;
    });

    if (hasRejected && lastStepApproved) return false;

    // Default legacy logic
    const supId = cfg.supplierApprovedStatusId;
    return timelineAny(record, supId) || approvalsAny(record, supId);
  }

  /**
   * 6) Order Form (発注書) visible after order is created.
   * Super role bypasses as usual.
   *
   * Logic:
   * - Super role bypass
   * - Must not be rejected
   * - Must have a template setting (categoriesWithRequestForm)
   */
  function requestFormVisible(record) {
    if (!record) return false;

    const mainCategoryId = num(record.product_main_category_id);
    // console.log('Request Form Check - Main Cat ID:', mainCategoryId);
    // console.log('categoriesWithRequestForm:', cfg.categoriesWithRequestForm);

    // Must have a template defined for this category
    // (We now check this even for super roles to ensure the button is hidden if the template is empty)
    if (!toArr(cfg.categoriesWithRequestForm).map(num).includes(mainCategoryId)) {
      return false;
    }

    if (cfg.isSuperRole) return true;

    // Show request form for all non-rejected orders
    return !isOrderRejected(record);
  }

  /**
   * "要確認" (Confirm) button visibility
   *
   * RULE:
   * 1. Order is in a rejected state (order-level)
   * 2. At least one product is rejected AND not yet confirmed (line-level)
   * 3. Current user is the order creator (user_id)
   *
   * NOTE:
   * Previously this also required "last workflow step reached", which caused the
   * confirm icon to disappear for the ordering user when a store manager or
   * supplier rejected earlier in the workflow. That constraint has been removed
   * so the ordering user always sees the confirm icon whenever there is an
   * unconfirmed rejection.
   */
  function rejectConfirmVisiable(record) {
    if (!record) return false;

    // 1. Check if the order has been rejected (Order-level check)
    if (!isOrderRejected(record)) return false;

    // 2. Line-level: all items are rejected, and at least one is not yet confirmed
    const products = toArr(record?.products);
    if (!products.length) return false;

    const isLineRejected = (p) => p?.rejected === true || p?.product?.rejected === true;

    const allRejected = products.every(isLineRejected);
    if (!allRejected) return false;

    const hasUnconfirmedReject = products.some((p) => isLineRejected(p) && p?.rejected_confirm === false);
    if (!hasUnconfirmedReject) return false;

    // 3. User Authority Check (ordering user only)
    const myId = num(cfg.currentUserId);
    const isCreator = num(record?.user_id) === myId;
    return isCreator;
  }

  // ---------------------------------------------------------------------------
  // Expose for Blade (used by showIf strings)
  // ---------------------------------------------------------------------------
  return {
    cfg,
    isOrderRejected,
    getWorkflowSteps,
    canActByStep,
    canDeliverByStep,
    supplierBtnVisible,
    storeManagerBtnVisible,
    hqBtnVisible,
    deliverGateVisible,
    rejectConfirmVisiable,
    invoiceVisible,
    requestFormVisible,
  };
}
