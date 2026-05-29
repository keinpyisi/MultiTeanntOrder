import '../bootstrap';
import createOrderListRulesOrder from './order-list-rules';
export function init() {
  // Your initialization logic if needed
}
function toJPY(v) {
  const n = Number(v ?? 0);
  try {
    return n.toLocaleString('ja-JP', {
      style: 'currency',
      currency: 'JPY',
      minimumFractionDigits: 2,
      maximumFractionDigits: 2,
    });
  } catch {
    return '¥0.00';
  }
}

const FIELD_ALIASES = {
  // product status (商品ステータス)
  product_status: ['product.status.product_status', 'product_status.product_status'],
  // order line status (発注ステータス)
  order_status: [
    'status.status',
    'status_status_id', // fallback to id if label missing
  ],
};

export default function order_list() {
  // Config from Blade (same idea – adjust if your dynamic_form view uses different globals)
  const cfg = {
    isSuperRole: !!window.isSuperRole,
    invoiceUrlTemplate: window.invoiceUrlTemplate,
    rejectStatusIds: window.rejectStatusIds,
    hqApprovedStatusId: window.hqApprovedStatusId,
    supplierApprovedStatusId: window.supplierApprovedStatusId,
    supplierIds: window.supplierIds,
    currentUserId: window.currentUserId,
    maxSupplierApprovals: window.maxSupplierApprovals,
    maxHqApprovals: window.maxHqApprovals,
    hqStoreScopeIds: window.hqStoreScopeIds,
  };

  const orderRules = createOrderListRulesOrder(cfg);
  return {
    activeModal: 'global_loading',
    searchKeyword: '',
    loading: true,
    last_page: 1,
    last_page_paginate: 1,
    per_page: 0,
    current_page: 1,
    orders: [],
    showOrderTenantFields: false,
    activeTab: (() => {
      const v = window.order_selected_status_id;
      if (Array.isArray(v)) return v.map(Number).filter(Number.isFinite);
      const n = Number(v);
      return Number.isFinite(n) ? [n] : [];
    })(),

    bulkDecision: '', // 'approve' | 'reject' (optional helper)
    bulkShippingDecision: '',
    bulkApprovalDecision: null, // 'approve' | 'reject'
    _ordersAbort: null,
    _ordersReqId: 0,
    _statusesLoaded: false,
    _lastOrderRefresh: 0,
    _lastStatsRefresh: 0,
    _productStatusesLoaded: false,
    _ordersAutoRefreshTimer: null,
    _visibilityChangeHandler: null,
    _ordersAutoRefreshMs: 10 * 60 * 1000, // 10 minutes
    _statsAutoRefreshMs: 5 * 60 * 1000, // 5 minutes (optimized from 60 seconds)
    selectedProduct: null,
    debounce(fn, ms = 250) {
      let t;
      return (...args) => {
        clearTimeout(t);
        t = setTimeout(() => fn.apply(this, args), ms);
      };
    },

    // ---- Helpers ----
    normalizeISODate(v) {
      if (!v) return '';
      // expecting yyyy-mm-dd
      return String(v).slice(0, 10);
    },
    // Use your existing business-day helpers if you have them.
    // Fallback: just today + N days (calendar days).
    defaultConfirmedDateForRow(row) {
      // If you already have addBusinessDays/toISODate/holidays, use them:
      if (typeof this.addBusinessDays === 'function' && typeof this.toISODate === 'function') {
        // product shipping days if available
        const ship = Number(row?.shipping_days ?? row?.product?.shipping_days ?? 0) || 0;
        const minDays = 5 + ship;
        return this.toISODate(this.addBusinessDays(new Date(), minDays, this.holidays || []));
      }

      const d = new Date();
      d.setDate(d.getDate() + 5);
      return d.toISOString().slice(0, 10);
    },

    // =========================
    // Helper methods using shared rules
    // =========================
    supplierBtnVisible(record) {
      return orderRules.supplierBtnVisible(record);
    },
    storeManagerBtnVisible(record) {
      return orderRules.storeManagerBtnVisible(record);
    },
    hqBtnVisible(record) {
      return orderRules.hqBtnVisible(record);
    },
    deliverGateVisible(record) {
      return orderRules.deliverGateVisible(record);
    },
    rejectConfirmVisiable(record) {
      return orderRules.rejectConfirmVisiable(record);
    },
    invoiceVisible(record) {
      return orderRules.invoiceVisible(record);
    },
    requestFormVisible(record) {
      return orderRules.requestFormVisible(record);
    },
    form: {
      status_id: window.order_selected_status_id || [],
      area_ids: [], // ← model="form.area_ids"
      group_ids: [], // ← model="form.group_ids"
      store_ids: [], // ← model="form.store_ids"
      category_ids: [], // ← model="form.category_ids" (use if multi)
    },
    areas: {}, // { [id]: window.langs('lang.col_area_name') }
    groups: {}, // { [id]: window.langs('lang.col_group_name') }
    stores: {}, // { [id]: window.langs('lang.col_store_name') }
    categories: {}, // { [id]: window.langs('lang.label_79af249b') }
    dashboardStats: {},
    dashboardReady: false,
    isApproveDialogOpen: false,
    isRejectDialogOpen: false,
    isHeadquarterApproveDialogOpen: false,
    isHeadquarterRejectDialogOpen: false,
    dialogMode: null, // 'approve' or 'reject'
    selectedOrder: null,
    remark: '',
    isDetailOpen: false,
    record: null,
    detailLoading: false,
    detailOrder: null,
    detailTab: 'details',
    detailError: null,
    selectedRejectReasons: [],
    otherReasonText: '',
    rejectReasons: Object.freeze([
      window.langs('lang.label_4c888959'),
      window.langs('lang.label_669f54ff'),
      window.langs('lang.label_5f4cd5bd'),
      window.langs('lang.label_89371de0'),
      window.langs('lang.label_401dc667'),
      window.langs('lang.label_4fe8e91f'),
      window.langs('lang.label_02e915b7'),
    ]),
    statuses: [], // array of { status_id, status }
    product_select_fields: [],
    product_statuses: [],
    availableStatuses: {}, // { [id]: label } for multi-select
    availableProductStatuses: {},
    cloneLoading: false,
    selectedStatusId: null,
    supplierItems: [],
    exportLoading: false,
    ordersSheetName: window.langs('lang.label_3847e800'),
    summarySheetName: window.langs('lang.label_7f1b21a5'),
    productSheetName: window.langs('lang.label_bf80f697'),
    // ===== ここから追加：カラム定義駆動テーブル =====
    productColumns: window.productColumns || [],
    user_type: '',
    process_type: '',

    pickLabels: [],
    formErrors: {},
    filters: {
      dateField: '',
      dateFrom: '',
      dateTo: '',
      areaIds: [],
      groupIds: [],
      storeIds: [],
      categoryIds: [],
      keyword: '',
      statusId: [],
    },
    isFilterOpen: false, // For mobile filter toggle

    fmtDate(v) {
      if (!v) return '---';
      const d = new Date(v);
      return isNaN(d.getTime()) ? '---' : d.toLocaleDateString('ja-JP');
    },

    getLatestStatus(record) {
      const st = record.order_has_status || [];
      if (!st.length) return '---';
      const last = st[st.length - 1];
      return typeof last.status === 'object' ? last.status?.status || '---' : last.status || '---';
    },

    // 内部使用：加工済みカラム
    viewColumns: [],
    stepApproveValue: null,
    stepRejectValue: null,
    // ...既存...

    // ★ 追加：どこかの行で「却下ステータス」が選ばれているか
    get hasRejectSelection() {
      const rejectVal = this.stepRejectValue;
      if (!rejectVal) return false;
      return (this.supplierItems || []).some((r) => (r.status_name || '') === rejectVal);
    },

    _fp: null, // flatpickr instance
    _rangeSel: '.datepicker', // selector you’ll attach flatpickr to
    _rangeRootSel: '[data-range]', // wrapper (optional, for hidden inputs & clear button)
    _isoFmt: 'Y-m-d', // hidden/filters format (YYYY-MM-DD)
    deliveriesMap: null,

    // ===== 既存ロジック（抜粋：変更なし or 既存内微修正） =====
    finalRemark() {
      const base = (this.remark || '').trim();

      if (!this.hasAnyReject) return base;

      const reasons = (this.selectedRejectReasons || []).map((r) => {
        if (r === window.langs('lang.label_02e915b7') && this.otherReasonText && this.otherReasonText.trim()) {
          return `その他:${this.otherReasonText.trim()}`;
        }
        return r;
      });

      return [...reasons, base].filter(Boolean).join(' | ');
    },

    // =========================
    // NEW: order-level decision (for store_manager / hq_manager)
    // =========================
    orderDecision: null, // 'approve' | 'reject' | null

    setOrderDecision(decision) {
      this.orderDecision = decision;

      // Manager decision => apply to every product row
      if (this.isManagerRole()) {
        this.applyManagerDecisionToItems(decision);
      }
    },

    // =========================
    // REPLACE/UNIFY: reject detection
    // - manager/hq: orderDecision === 'reject'
    // - supplier: any row rejected OR matches reject label
    // =========================
    get hasAnyReject() {
      // manager/hq order-level
      if (this.isManagerRole() && this.orderDecision === 'reject') return true;

      // supplier item-level
      const rejectLabel = String(this.stepRejectValue ?? '');
      return (this.supplierItems || []).some((r) => {
        const status = String(r?.status_name ?? '');
        return r?.rejected === true || (rejectLabel && status === rejectLabel);
      });
    },

    // =========================
    // NEW: bulk input states (supplier)
    // =========================
    bulkConfirmedDate: '',
    bulkDeliveryId: '',
    bulkSlipId: '',

    // If you need time bulk, add: bulkDeliveryTimeId: ''
    // but only valid after delivery chosen.

    // Bulk helpers
    nonRejectedItems() {
      return (this.supplierItems || []).filter((r) => !r?.rejected);
    },

    // ---- Bulk: approve/reject (supplier item-level) ----
    bulkSetApproval(decision) {
      this.bulkApprovalDecision = decision;
      const isReject = decision === 'reject';

      const approveLabel = this.stepApproveValue || window.langs('lang.label_2634413c');
      const rejectLabel = this.stepRejectValue || window.langs('lang.label_6c2500c0');

      (this.supplierItems || []).forEach((row) => {
        if (!row) return;

        // if you want to allow "unreject", comment out next line
        if (row.rejected) return;

        row.status_name = isReject ? rejectLabel : approveLabel;

        // optional: auto-fill confirmed date on approve if empty
        if (!isReject && !row.confirmed_delivery_date) {
          row.confirmed_delivery_date = this.defaultConfirmedDateForRow(row);
        }
      });

      // if reject, open reject reason area (your blade uses hasAnyReject)
      this.orderDecision = isReject ? 'reject' : 'approve';

      if (window.toastr)
        toastr.success(isReject ? window.langs('lang.label_9f9587ea') : window.langs('lang.label_785ba0e2'));
    },
    // ---- Bulk: set date to default (optional button) ----
    bulkSetDefaultConfirmedDate() {
      const date = this.defaultConfirmedDateForRow({});
      this.bulkConfirmedDate = date;
      this.bulkApplyConfirmedDate();
    },
    // ---- Bulk: apply confirmed date ----
    bulkApplyConfirmedDate() {
      const date = this.normalizeISODate(this.bulkConfirmedDate);
      if (!date) {
        // optional: show toast
        if (window.toastr) toastr.warning(window.langs('lang.label_bcf09fe4'));
        return;
      }

      (this.supplierItems || []).forEach((row) => {
        if (row?.rejected) return; // skip rejected
        row.confirmed_delivery_date = date;
      });

      if (window.toastr) toastr.success(window.langs('lang.label_071c4369'));
    },
    isSupplierRole() {
      return String(this.user_type || '') === 'supplier';
    },

    ensureSupplierOnly() {
      if (!this.isSupplierRole()) return false;
      return true;
    },

    bulkApplyCarrier() {
      if (!this.ensureSupplierOnly()) return;
      const v = String(this.bulkDeliveryId || '').trim();
      this.nonRejectedItems().forEach((r) => {
        r.delivery_id = v || '';
        // Reset time if carrier changes
        r.delivery_time_id = '';
        if (typeof this.onCarrierChange === 'function') this.onCarrierChange(r);
      });
    },

    bulkApplySlipId() {
      if (!this.ensureSupplierOnly()) return;
      const v = String(this.bulkSlipId || '').trim();
      this.nonRejectedItems().forEach((r) => {
        r.delivery_slip_id = v || '';
      });
    },

    // =========================
    // NEW: bulk shipping status setter
    // IMPORTANT: You must map this to your real workflow/status values.
    // Option A (recommended): if shipping is represented by status_name labels, map here.
    // Option B: if shipping uses a separate field, set that field here.
    // =========================
    bulkSetShipping(mode) {
      this.bulkShippingDecision = mode;
      if (!this.ensureSupplierOnly()) return;

      // mode: 'shipped' | 'canceled'
      // TODO: map to real labels used in product_select_fields or your backend.
      // Example placeholders:
      const shippedLabel = this.stepApproveValue || window.langs('lang.label_748b8c03');
      const canceledLabel = this.stepRejectValue || window.langs('lang.label_fa8ed065');

      const label = mode === 'shipped' ? shippedLabel : canceledLabel;

      // Apply to non-rejected only (usually)
      this.nonRejectedItems().forEach((r) => {
        // If your backend expects status_name to carry shipping state:
        r.status_name = label;

        // If you instead have explicit flags, set them here:
        // r.deliver_confirmed = (mode === 'shipped');
        // r.shipping_canceled = (mode === 'canceled');
      });
    },
    countApprovalResult() {
      const approveLabel = this.stepApproveValue || window.langs('lang.label_2634413c');
      const rejectLabel = this.stepRejectValue || window.langs('lang.label_6c2500c0');

      let approve = 0;
      let reject = 0;

      (this.supplierItems || []).forEach((row) => {
        if (!row || row.rejected) return;

        if ((row.status_name || '') === rejectLabel) reject++;
        else if ((row.status_name || '') === approveLabel) approve++;
      });

      return { approve, reject };
    },

    fmtYen(v) {
      return window.formatYen(v);
    },
    fmtDate(v) {
      return v ? String(v).replace(' 00:00:00', '') : '';
    },
    colWidths: [],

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
    // --- enum helpers (reads from window.{EnumName}) ---
    enumMap(enumName) {
      const m = enumName && window?.[enumName];
      return m && typeof m === 'object' ? m : {};
    },
    enumLabel(enumName, value) {
      if (value == null || value === '') return value;
      const map = this.enumMap(enumName); // e.g. window.productStatuses
      if (Object.prototype.hasOwnProperty.call(map, value)) return map[value]; // NAME/ID -> LABEL
      return value; // already a label, or unknown
    },
    setByPath(obj, path, val) {
      if (!path) return;
      const keys = String(path).split('.');
      const last = keys.pop();
      let cur = obj;
      for (const k of keys) {
        if (cur[k] == null || typeof cur[k] !== 'object') cur[k] = {};
        cur = cur[k];
      }
      cur[last] = val;
    },

    getOrderStatusId() {
      var n = null;
      this.detailOrder?.order_has_status.forEach((s) => {
        if (!s.del_flag) n = Number(s.status_status_id);
      });
      return Number.isFinite(n) ? n : null;
    },
    imageUrl(path, dt = null) {
      if (!path) return '';

      let url = String(path);

      // Normalize to /tenant/...
      if (!/^https?:\/\//i.test(url) && !url.startsWith('/tenant/')) {
        url = `/tenant/${url}`;
      }

      const cache = dt ?? Date.now();
      const sep = url.includes('?') ? '&' : '?';
      return `${url}${sep}dt=${cache}`;
    },

    async init() {
      // ローディング状態の初期化
      this.loading = true;
      this.loadingMessage = window.langs('lang.label_13eed4cb');
      this.showProgress = true;
      this.loadingProgress = 0;

      // グローバルローディングオーバーレイを表示
      this.activeModal = 'global_loading';

      // window.globalLoadingState (Alpine Store) を同期するためのウォッチ
      this.$watch('activeModal', (val) => {
        Alpine.store('loading').active = val === 'global_loading';
      });
      this.$watch('loadingMessage', (val) => {
        Alpine.store('loading').message = val;
      });
      this.$watch('loadingProgress', (val) => {
        Alpine.store('loading').progress = val;
      });
      this.$watch('showProgress', (val) => {
        Alpine.store('loading').showProgress = !!val;
      });

      // 初期の同期
      Alpine.store('loading').active = true;
      Alpine.store('loading').message = this.loadingMessage;
      Alpine.store('loading').progress = this.loadingProgress;
      Alpine.store('loading').showProgress = this.showProgress;

      this.loadingStartTime = Date.now();
      this.loadingTimer = setInterval(() => {
        this.loadingTime = Math.floor((Date.now() - this.loadingStartTime) / 1000);
      }, 1000);

      try {
        // this.sanityCheckDecoder?.();

        // OPTIMIZATION: Sequential + Prioritized Loading
        // Load critical data first for faster perceived performance
        // タスク名の配列（デバッグとメッセージ表示用）
        const taskNames = [
          window.langs('lang.label_35b66482'), // Statuses (for tabs)
          window.langs('lang.label_5c9796de'), // Orders (main content)
          window.langs('lang.label_0ebc7950'), // Options (filters - can defer)
          window.langs('lang.label_a710f2ad'), // Dashboard stats (cards - can defer)
          window.langs('lang.label_b6e56083'), // Product statuses (filters - can defer)
        ];

        let completedTasks = 0;
        const totalTasks = taskNames.length;

        const updateProgress = (taskIndex) => {
          completedTasks++;
          this.loadingMessage = `${taskNames[taskIndex]}${window.langs('lang.loaded_progress')} (${completedTasks}/${totalTasks})`;
          // 0%〜70%の範囲で進行状況を更新
          this.loadingProgress = Math.floor((completedTasks / totalTasks) * 70);
        };

        // PRIORITY 1: Critical data needed for initial render (sequential)
        await this.loadStatuses().then(() => updateProgress(0));
        await this.loadOrders(1).then(() => updateProgress(1));

        // PRIORITY 2: Non-critical data can load in background (parallel)
        const deferredResults = Promise.allSettled([
          this.preloadOptions().then(() => updateProgress(2)),
          this.loadDashboardStats().then(() => updateProgress(3)),
          this.loadProductStatuses().then(() => updateProgress(4)),
        ]);

        // Don't block UI on deferred data
        deferredResults.catch(console.error);

        // Wait for deferred data to complete for final status check
        const results = await deferredResults;

        // エラーログ
        results.forEach((r, i) => {
          if (r.status === 'rejected') {
            console.error(`タスク ${i} (${taskNames[i]})が失敗しました:`, r.reason);
          }
        });

        // グローバルモーダルを閉じる（すべて成功した場合のみ）
        const allSucceeded = results.every((r) => r.status === 'fulfilled');

        // ---- カラム/UI準備 ----
        this.loadingMessage = window.langs('lang.label_7ddef8fc');
        this.loadingProgress = 75;

        // OPTIMIZATION: Separate debounce for keyword (slower) vs other filters (faster)
        this.loadOrdersDebounced = this.debounce((p) => this.loadOrders(p), 250);
        this.loadOrdersKeywordDebounced = this.debounce((p) => this.loadOrders(p), 500);

        // OPTIMIZATION: Single consolidated watcher for all filters (reduced from 7 individual watchers)
        // Uses deep comparison to detect changes in nested properties (arrays, objects)
        this.$watch(
          'filters',
          (newVal, oldVal) => {
            // Use keyword-specific debounce for keyword changes, standard for others
            if (newVal.keyword !== oldVal.keyword) {
              this.loadOrdersKeywordDebounced(1);
            } else {
              this.loadOrdersDebounced(1);
            }
          },
          { deep: true },
        );

        this.prepareColumns();

        // OPTIMIZATION: ダッシュボード統計を5分ごとに自動更新（60秒から最適化）
        this.loadingMessage = window.langs('lang.label_dfdcb0e8');
        this.loadingProgress = 80;

        this._statsInterval = setInterval(() => {
          // OPTIMIZATION: Skip refresh if page is hidden
          if (document.hidden) return;
          if (this.dashboardReady) {
            this.loadDashboardStats();
          }
        }, this._statsAutoRefreshMs);

        // 選択されたステータスIDを現在の詳細注文と同期
        this.$watch('detailOrder', () => {
          this.selectedStatusId = this.getOrderStatusId(); // ← order_status_idから取得
        });

        this.loadingMessage = window.langs('lang.label_0530967c');
        this.loadingProgress = 85;

        // DOMの準備後に日付範囲ピッカーをマウント
        this.$nextTick(() => {
          this.mountDateRangePicker();
          this._toggleRangePicker(!!this.filters.dateField); // 初期化時に表示/非表示
        });

        // フィールドが未設定の場合、ピッカーの可視性を切り替え + 値をクリア
        this.$watch('filters.dateField', (v) => {
          this._toggleRangePicker(!!v);
          if (!v) {
            this.filters.dateFrom = '';
            this.filters.dateTo = '';
            try {
              const input = document.querySelector(this._rangeSel);
              input?._flatpickr?.clear();
            } catch {}
          }
        });

        this.loadingMessage = window.langs('lang.label_3d401377');
        this.loadingProgress = 90;

        // OPTIMIZATION: Removed form mirror watchers - using filters directly in Blade template
        // Old code: this.$watch('form.area_ids', (v) => (this.filters.areaIds = ...))
        // This reduces unnecessary reactive chain: form.* -> filters.* -> API call
        // Now bindings use filters.* directly, eliminating 4 watchers

        this.ensureExportWatchers();

        // ちらつき防止のためのローダーの最小表示時間を確保
        const elapsedTime = Date.now() - (this.loadingStartTime || Date.now());
        const remainingTime = Math.max(0, 800 - elapsedTime); // 多数のタスクのため少し長めに

        if (remainingTime > 0) {
          await new Promise((resolve) => setTimeout(resolve, remainingTime));
        }

        const delivery = Object.fromEntries(
          (window.deliveries || []).map((d) => [String(d.delivery_id), Array.isArray(d.time) ? d.time : []]),
        );
        this.deliveriesMap = delivery;

        // 完了アニメーション
        this.loadingProgress = 100;
        this.loadingMessage = window.langs('lang.label_ed58f73f');

        // 少し遅延を入れて100%の表示を見せる
        await new Promise((resolve) => setTimeout(resolve, 200));

        // モーダルの状態を更新
        this.activeModal = allSucceeded ? null : 'global_error';
        // reset when modal closes (covers click outside, esc, and programmatic closes)
        this.$watch('isApproveDialogOpen', (v) => {
          if (v === false) this.resetApprovalModalState();
        });
        this.$watch('isRejectDialogOpen', (v) => {
          if (v === false) this.resetApprovalModalState();
        });
        this.$watch('isHeadquarterApproveDialogOpen', (v) => {
          if (v === false) this.resetApprovalModalState();
        });
        this.$watch('isHeadquarterRejectDialogOpen', (v) => {
          if (v === false) this.resetApprovalModalState();
        });
        // OPTIMIZATION: Auto-refresh orders every 10 minutes with visibility detection
        if (this._ordersAutoRefreshTimer) {
          clearInterval(this._ordersAutoRefreshTimer);
        }
        this._ordersAutoRefreshTimer = setInterval(() => {
          // OPTIMIZATION: Skip refresh if page is hidden
          if (document.hidden) return;

          // Do NOT reset page or filters
          // Just reload the current page with current filters
          this._lastOrderRefresh = Date.now();
          this.loadOrders(this.current_page);
        }, this._ordersAutoRefreshMs);

        // OPTIMIZATION: Refresh on page visibility change if data is stale
        if (this._visibilityChangeHandler) {
          document.removeEventListener('visibilitychange', this._visibilityChangeHandler);
        }
        this._visibilityChangeHandler = () => {
          if (!document.hidden) {
            // User returned to tab - refresh orders if stale
            const ordersElapsed = Date.now() - (this._lastOrderRefresh || 0);
            if (ordersElapsed > this._ordersAutoRefreshMs) {
              this._lastOrderRefresh = Date.now();
              this.loadOrders(this.current_page);
            }

            // Refresh stats if stale
            const statsElapsed = Date.now() - (this._lastStatsRefresh || 0);
            if (statsElapsed > this._statsAutoRefreshMs && this.dashboardReady) {
              this._lastStatsRefresh = Date.now();
              this.loadDashboardStats();
            }
          }
        };
        document.addEventListener('visibilitychange', this._visibilityChangeHandler);
      } catch (error) {
        console.error(window.langs('lang.label_4ee9ea45'), error);
        this.activeModal = 'global_error';
      } finally {
        // クリーンアップ
        clearInterval(this.loadingTimer);
        this.loading = false;
        this.loadingTime = 0;

        // プログレスバーをリセット（少し遅延させて）
        setTimeout(() => {
          this.showProgress = false;
          this.loadingProgress = 0;
        }, 300);
      }
    },
    // OPTIMIZATION: Enhanced cleanup to prevent memory leaks
    destroy() {
      // Clear all timers
      if (this._ordersAutoRefreshTimer) {
        clearInterval(this._ordersAutoRefreshTimer);
        this._ordersAutoRefreshTimer = null;
      }
      if (this._statsInterval) {
        clearInterval(this._statsInterval);
        this._statsInterval = null;
      }
      if (this.loadingTimer) {
        clearInterval(this.loadingTimer);
        this.loadingTimer = null;
      }
      if (this._visibilityChangeHandler) {
        document.removeEventListener('visibilitychange', this._visibilityChangeHandler);
        this._visibilityChangeHandler = null;
      }

      // Cancel in-flight requests
      if (this._ordersAbort) {
        this._ordersAbort.abort();
        this._ordersAbort = null;
      }

      // Note: visibilitychange listeners don't need cleanup as they're page-level
      // and will be cleaned up when page unloads
    },
    selectTab(id) {
      id = Number(id);
      if (!Number.isFinite(id)) return;

      // ----- TOGGLE LOGIC -----
      if (this.activeTab.includes(id)) {
        // Unselect the same id
        this.activeTab = this.activeTab.filter((x) => x !== id);

        // Unassign form + filters
        this.form.status_id = null;
        this.form.status_ids = [...this.activeTab];

        this.filters.statusId = null;
        this.filters.statusIds = [...this.activeTab];

        this.loadOrders(1);
        return;
      }

      // ----- SELECT LOGIC -----
      // (Same as your original code: single select)
      this.activeTab = [id];

      this.form.status_id = id;
      this.form.status_ids = [...this.activeTab];

      this.filters.statusId = id;
      this.filters.statusIds = [...this.activeTab];

      this.loadOrders(1);
    },

    async loadDashboardStats() {
      this.loading = true;
      try {
        const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/widgets/1?widget_type=ORDER`);

        setTimeout(() => {
          this.dashboardStats = response.data.data || {};
          this.dashboardReady = true;
        }, 100); // small delay to smooth transitions
      } catch (error) {
        if (error.response && error.response.status === 422) {
          // Laravel validation messages
          const errors = error.response.data.formattedErrors;
          this.formErrors = {}; // Reset form errors

          // Assign messages to each field
          for (const key in errors) {
            if (this.formErrors.hasOwnProperty(key)) {
              this.formErrors[key] = errors[key].message;
            }
          }

          // Show SweetAlert
          window.Swal.fire({
            icon: 'error',
            title: window.Lang.input_error,
            html: Object.values(errors)
              .map((e) => e.message)
              .join('<br>'),
            confirmButtonText: window.Lang.ok,
          }).then(() => {
            setTimeout(() => {
              this.isAddDialogOpen = true;
            }, 50);
          });
        } else {
          // Handle 500 or any other error
          // const errorMsg = error.response?.data?.message || window.Lang.unexpected_error;
          // window.Swal.fire({
          //   icon: 'error',
          //   title: window.Lang.error_title,
          //   text: errorMsg,
          //   confirmButtonText: window.Lang.ok,
          // }).then(() => {
          //   setTimeout(() => {
          //     this.isAddDialogOpen = true;
          //   }, 50);
          // });
          console.error('Error details:', error);
        }
      } finally {
        this.loading = false; //  End loading
      }
    },

    async getOrder(id) {
      try {
        this.order = null;

        const res = await window.axios.get(`/api/backend/${tenant.tenant_name}/orders/${id}`);
        // Many of your endpoints shape as { data: ... }, so tolerate both.
        const payload = res?.data?.data ?? res?.data ?? null;

        if (!payload) {
          throw new Error(window.langs('lang.label_9d1a648d'));
        }

        // Keep a reference if your UI uses it
        this.order = payload;
        return payload; // ← return the actual order object
      } catch (error) {
        if (error.response && error.response.status === 422) {
          const errors = error.response.data.formattedErrors || {};
          this.formErrors = {};
          for (const k in errors) this.formErrors[k] = errors[k].message;

          await window.Swal.fire({
            icon: 'error',
            title: window.Lang.input_error,
            html: Object.values(errors)
              .map((e) => e.message)
              .join('<br>'),
            confirmButtonText: window.Lang.ok,
          });
        } else {
          // const msg = error.response?.data?.message || window.Lang?.unexpected_error || window.langs('lang.label_1749cc80');
          // await window.Swal.fire({ icon: 'error', title: window.Lang?.error_title || window.langs('lang.error_title'), text: msg });
          console.error('getOrder error:', error);
        }
        throw error; // ← propagate so caller can handle
      }
    },
    // helpers (put once in your component)
    coerceInt(v) {
      const n = Number(v);
      return Number.isFinite(n) ? n : null;
    },
    toIntArray(v) {
      if (Array.isArray(v)) return v.map(this.coerceInt).filter((x) => x != null);
      const n = this.coerceInt(v);
      return n == null ? [] : [n];
    },
    parseStatusKeyParams() {
      const params = new URLSearchParams(window.location.search);
      const keys = [];

      // 1) Handle ?status_key=4 OR ?status_key=status_4
      const single = params.get('status_key');
      if (single) keys.push(single);

      // 2) Handle array forms: ?status_key[]=4 OR ?status_key[0]=4
      params.forEach((value, name) => {
        if (name.startsWith('status_key[')) {
          keys.push(value);
        }
      });

      return keys;
    },
    buildFilterPayload() {
      const f = this.filters ?? {};
      const clean = {};

      // --- Date range fields ---
      if (f.dateField) {
        clean.dateField = f.dateField;
        if (f.dateFrom) clean.dateFrom = f.dateFrom;
        if (f.dateTo) clean.dateTo = f.dateTo;
      }

      // --- Multi-select filters ---
      if (f.areaIds?.length) clean.areaIds = f.areaIds;
      if (f.groupIds?.length) clean.groupIds = f.groupIds;
      if (f.storeIds?.length) clean.storeIds = f.storeIds;
      if (f.categoryIds?.length) clean.categoryIds = f.categoryIds;

      // --- Status (single & multi) ---
      const formStatusIdScalar = Array.isArray(this.form?.status_id) ? this.form.status_id[0] : this.form?.status_id;

      // 1️⃣ Normalize single statusId
      const statusId = f.statusId != null ? this.coerceInt(f.statusId) : this.coerceInt(formStatusIdScalar);

      // 2️⃣ Merge arrays (filter + form)
      const baseIds = f.statusIds?.length
        ? this.toIntArray(f.statusIds)
        : [
            ...this.toIntArray(this.form?.status_ids),
            ...this.toIntArray(this.form?.status_id), // handles [1] or 1
          ];

      // Read ALL possible status_key formats
      const urlKeys = this.parseStatusKeyParams();

      for (const raw of urlKeys) {
        const match = String(raw).match(/^status_(\d+)$/i);
        const urlStatusId = match ? parseInt(match[1]) : parseInt(raw);

        if (Number.isFinite(urlStatusId)) {
          if (!baseIds.includes(urlStatusId)) baseIds.push(urlStatusId);
          if (!f.statusId) f.statusId = urlStatusId;
        }
      }

      const statusIds = Array.from(new Set(baseIds.filter((x) => x != null)));

      // ✅ Use the merged values
      if (statusId != null) clean.statusId = statusId;
      if (statusIds.length) clean.statusIds = statusIds;

      // --- Keyword ---
      if (f.keyword) clean.keyword = f.keyword;

      // Persist merged filter state
      this.filters = f;
      this.form.status_id = statusIds;
      // Debug (optional)
      // console.groupCollapsed('buildFilterPayload');
      // console.log('form:', JSON.parse(JSON.stringify(this.form)));
      // console.log('filters:', JSON.parse(JSON.stringify(this.filters)));
      // console.log('payload:', clean);
      // console.groupEnd();

      return clean;
    },

    async loadOrders(page = 1) {
      const tenantName = tenant.tenant_name;

      // cancel previous
      try {
        this._ordersAbort?.abort();
      } catch {}
      const ctrl = new AbortController();
      this._ordersAbort = ctrl;

      // request id to ignore out-of-order responses
      const reqId = ++this._ordersReqId;

      try {
        this.loading = true;
        const params = { page, filters: this.buildFilterPayload() };

        const res = await window.axios.get(`/api/backend/${tenantName}/orders`, {
          params,
          signal: ctrl.signal,
        });

        if (reqId !== this._ordersReqId) return; // ignore stale response

        const data = res.data?.data || {};
        this.orders = data.data || [];
        this.current_page = data.current_page ?? 1;
        this._lastOrderRefresh = Date.now();
        this.last_page = data.last_page ?? 1;
        this.last_page_paginate = data.last_page ?? 1;
        this.per_page = data.per_page ?? 0;

        this.pagination = {
          current_page: data.current_page,
          last_page_paginate: data.last_page,
          from: data.from,
          to: data.to,
          total: data.total,
        };
      } catch (e) {
        if (e?.name === 'CanceledError' || e?.code === 'ERR_CANCELED') return;
        console.error(e);
      } finally {
        this.loading = false;
      }
    },
    get pageNumbers() {
      const pages = [];
      const maxPagesToShow = 5;
      let startPage = Math.max(this.current_page - Math.floor(maxPagesToShow / 2), 1);
      let endPage = startPage + maxPagesToShow - 1;

      if (endPage > this.last_page_paginate) {
        endPage = this.last_page_paginate;
        startPage = Math.max(endPage - maxPagesToShow + 1, 1);
      }

      for (let i = startPage; i <= endPage; i++) {
        pages.push(i);
      }
      return pages;
    },
    changePage(page) {
      if (page > 0 && page <= this.last_page_paginate) {
        this.loadOrders(page);
      }
    },
    // ▼ Replace your empty openDetail with this
    async openDetail(record) {
      this.isDetailOpen = true;
      this.detailLoading = true;
      this.detailError = null;
      this.detailTab = 'details';
      this.detailOrder = null; // hold off rendering the rows
      this.supplierItems = []; // reset
      this.record = record ? JSON.parse(JSON.stringify(record)) : null;

      try {
        // Ensure status list exists first (prevents flicker/reset)
        if (!Object.keys(this.availableStatuses || {}).length) {
          await this.loadStatuses();
        }

        const res = await window.axios.get(`/api/backend/${tenant.tenant_name}/orders/${record.order_id}`);
        const payload = res?.data?.data || res?.data || null;
        if (!payload) throw new Error('No order data returned.');

        const rows = payload?.products?.length ? payload.products : payload?.items || [];
        this.supplierItems = rows.map((it) => ({
          key: it?.id ?? it?.order_product_id ?? it?.product?.product_id ?? it?.product_id,
          product_id: Number(it?.product?.product_id ?? it?.product_id ?? it?.id ?? null) || null,
          product_product_id: it?.product_product_id, // ✅ ADD: snapshot field
          // ここを product.status_id 最優先に
          supplier_status_id: (() => {
            const v = Number(it?.status_status_id) ?? Number(it?.status?.status_id) ?? Number(it?.status_status_id);
            return Number.isFinite(v) ? v : null;
          })(),
          confirmed_delivery_date: it?.confirmed_delivery_date ?? it?.confirmed_date ?? null,
          qty: Number(it?.qty ?? it?.quantity ?? 0) || 0,
          quantity: Number(it?.qty ?? it?.quantity ?? 0) || 0, // ✅ ADD: snapshot field
          product_status_id: (() => {
            const v = Number(it?.product?.status?.product_status_id) ?? 0;
            return Number.isFinite(v) ? v : null;
          })(),
          product: it?.product,
          order: payload,
          supplier_confirmed: it?.supplier_confirmed ?? null,
          status_name: it?.status_name ?? null,
          hq_confirmed: it?.hq_confirmed ?? null,
          deliver_confirmed: it?.deliver_confirmed ?? null,
          store_manager_confirmed: it?.store_manager_confirmed ?? null,
          rejected: it?.rejected ?? null,
          // ✅ ADD: OrderHasProduct snapshot fields
          product_name: it?.product_name,
          product_cd: it?.product_cd,
          supplier_name: it?.supplier_name,
          price: it?.price,
          delivery_date: it?.delivery_date,
          size: it?.size,
          lots: it?.lots,
          category_name: it?.category_name,
        }));
        //  テーブル用カラムを準備（サーバから受け取り済みの場合は no-op）
        this.productColumns = window.productColumns || this.productColumns || [];
        this.prepareColumns();
        // order-level select
        this.selectedStatusId = Number(payload?.order_status_id) || null; // ← from order_status_id
        this.detailOrder = payload; // render after everything is ready
      } catch (err) {
        console.error('openDetail error:', err);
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
    },
    findStatusId(obj) {
      const cands = [
        obj?.status_id,
        obj?.status?.status_id,
        obj?.status_status_id,
        obj?.order_status_id,
        obj?.order_product_status_id,
        obj?.product_status_id,
        obj?.supplier_status_id,
        obj?.product?.status_id,
        // order-level history: pick the last (most recent)
        obj?.order_has_status?.at?.(-1)?.status?.status_id,
      ];
      for (const v of cands) {
        const n = Number(v);
        if (Number.isFinite(n)) return n;
      }
      return null;
    },
    async invoiceView(arg) {
      // If called as @click="invoiceView" the first arg is a MouseEvent; ignore it
      const looksLikeEvent = arg && (arg.target || arg.currentTarget);
      const rec = looksLikeEvent ? null : arg;

      if (rec) {
        // store a plain copy to avoid proxy issues
        this.record = JSON.parse(JSON.stringify(rec));
      }

      // Resolve a source object that has order_no
      const src = rec || this.detailOrder || this.selectedOrder || this.record || null;

      const orderNo = String(src?.order_no ?? src?.order?.order_no ?? '').trim();

      if (!orderNo) {
        console.warn('invoiceView: order_no missing. src=', src);
        return (
          window.Swal?.fire?.({
            icon: 'warning',
            title: window.langs('lang.label_90f35bed'),
            text: window.langs('lang.label_4733c323'),
          }) || alert('order_no missing')
        );
      }

      const tmpl = String(window.invoiceUrlTemplate || '').replace(/^['"]+|['"]+$/g, '');
      const url = tmpl.replace('___ORDER_NO___', encodeURIComponent(orderNo));
      window.open(url, '_blank', 'noopener,noreferrer');
    },
    async requestFormView(arg) {
      // If called as @click="requestFormView" the first arg is a MouseEvent; ignore it
      const looksLikeEvent = arg && (arg.target || arg.currentTarget);
      const rec = looksLikeEvent ? null : arg;

      if (rec) {
        // store a plain copy to avoid proxy issues
        this.record = JSON.parse(JSON.stringify(rec));
      }

      // Resolve a source object that has order_no
      const src = rec || this.detailOrder || this.selectedOrder || this.record || null;

      const orderNo = String(src?.order_no ?? src?.order?.order_no ?? '').trim();

      if (!orderNo) {
        console.warn('requestFormView: order_no missing. src=', src);
        return (
          window.Swal?.fire?.({
            icon: 'warning',
            title: window.langs('lang.label_90f35bed'),
            text: window.langs('lang.label_4733c323'),
          }) || alert('order_no missing')
        );
      }

      const tmpl = String(window.requestFormUrlTemplate || '').replace(/^['"]+|['"]+$/g, '');
      const url = tmpl.replace('___ORDER_NO___', encodeURIComponent(orderNo));
      window.open(url, '_blank', 'noopener,noreferrer');
    },
    async reorder(arg) {
      // If called as @click="reorder" the first arg is a MouseEvent; ignore it
      const looksLikeEvent = arg && (arg.target || arg.currentTarget);
      const rec = looksLikeEvent ? null : arg;

      // Prefer the argument; fall back to detailOrder / selectedOrder / this.record
      const src = rec || this.detailOrder || this.selectedOrder || this.record || null;
      if (!src) {
        return (
          window.Swal?.fire?.({
            icon: 'warning',
            title: window.langs('lang.label_fb650381'),
            text: window.langs('lang.label_6d2f7c5a'),
          }) || alert('No source order to reorder.')
        );
      }

      // Always fetch full order detail to get tenantProductDefine (item_* per product)
      let lines = [];
      let tenantProductDefineMap = {}; // pid → { item_1, ..., item_100 }
      const orderId = src.order_id ?? src.id;
      if (orderId) {
        try {
          const res = await window.axios.get(`/api/backend/${tenant.tenant_name}/orders/${orderId}`);
          const payload = res?.data?.data || res?.data || {};
          lines =
            Array.isArray(payload.products) && payload.products.length
              ? payload.products
              : Array.isArray(payload.items) && payload.items.length
                ? payload.items
                : [];

          // Build per-product map from tenantProductDefine (OrderProductCustomizedDefine)
          // Structure: order.tenant_product_define[].{ product_product_id, item_1..item_100 }
          const tpd = Array.isArray(payload.tenant_product_define) ? payload.tenant_product_define : [];
          tpd.forEach((row) => {
            const pid = row?.product_product_id;
            if (pid) {
              const items = {};
              for (let i = 1; i <= 100; i++) {
                const k = `item_${i}`;
                if (row[k] !== undefined && row[k] !== null && row[k] !== '') {
                  items[k] = row[k];
                }
              }
              tenantProductDefineMap[pid] = items;
            }
          });
        } catch (e) {
          console.warn('Failed to refetch order detail for reorder:', e);
          // Fallback to src data
          lines =
            Array.isArray(src.products) && src.products.length
              ? src.products
              : Array.isArray(src.items) && src.items.length
                ? src.items
                : [];
        }
      } else {
        lines =
          Array.isArray(src.products) && src.products.length
            ? src.products
            : Array.isArray(src.items) && src.items.length
              ? src.items
              : [];
      }

      if (!lines.length) {
        return (
          window.Swal?.fire?.({
            icon: 'info',
            title: window.langs('lang.label_c09eba0b'),
            text: window.langs('lang.label_bae41284'),
          }) || alert('No items to reorder.')
        );
      }

      // Confirm
      const ok = await (window.Swal?.fire?.({
        title: window.langs('lang.label_f1e4bbd3'),
        text: window.langs('lang.label_a4fc8671'),
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: window.langs('lang.yes'),
        cancelButtonText: window.langs('lang.cancel'),
      }) || Promise.resolve({ isConfirmed: confirm(window.langs('lang.label_f1e4bbd3')) }));

      if (!ok.isConfirmed) return;
      const main_category = src.main_category?.code ?? src.mainCategory?.code ?? '';

      // Build per-line cart items preserving individual item_* metadata
      const cartItems = lines
        .map((p) => {
          const pid = p?.product_product_id ?? p?.product?.product_id ?? p?.product_id ?? p?.id;
          const qty = p?.quantity ?? p?.qty ?? 0;
          const product_id = Number(pid);
          const quantity = Number(qty);
          if (!Number.isFinite(product_id) || quantity <= 0) return null;

          // Priority: tenantProductDefine > inline customized_defined > inline defined
          let itemFields = {};
          if (tenantProductDefineMap[product_id] && Object.keys(tenantProductDefineMap[product_id]).length > 0) {
            itemFields = { ...tenantProductDefineMap[product_id] };
          } else if (p?.customized_defined) {
            for (let i = 1; i <= 100; i++) {
              const k = `item_${i}`;
              if (p.customized_defined[k] !== undefined && p.customized_defined[k] !== null && p.customized_defined[k] !== '') {
                itemFields[k] = p.customized_defined[k];
              }
            }
          } else if (p?.defined) {
            for (let i = 1; i <= 100; i++) {
              const k = `item_${i}`;
              if (p.defined[k] !== undefined && p.defined[k] !== null && p.defined[k] !== '') {
                itemFields[k] = p.defined[k];
              }
            }
          }

          // Size snapshot for cart isolation (Fuji uses item_7 as management/size code)
          const size = p?.size ?? p?.size_snapshot ?? null;

          return { product_id, quantity, size, itemFields };
        })
        .filter(Boolean);

      if (!cartItems.length) {
        return (
          window.Swal?.fire?.({
            icon: 'info',
            title: window.langs('lang.label_fd4ab0db'),
            text: window.langs('lang.label_31390a21'),
          }) || alert('No positive quantities.')
        );
      }

      try {
        // For Fuji rental each product line may have distinct item_* (start/end dates, size code).
        // Post each line individually so the backend stores correct metadata per cart entry.
        let successCount = 0;
        const lineErrors = [];

        for (const item of cartItems) {
          const fd = new FormData();
          fd.append('product_id[]', item.product_id);
          fd.append('quantity[]', item.quantity);
          if (item.size) {
            fd.append('size', item.size);
          }
          // Append all item_* rental metadata for this line
          Object.entries(item.itemFields).forEach(([k, v]) => {
            if (v !== null && v !== undefined) {
              fd.append(k, v);
            }
          });

          try {
            const resp = await window.axios.post(`/api/backend/${tenant.tenant_name}/orders_carts`, fd);
            if ([200, 201].includes(resp.status)) {
              successCount++;
            } else {
              lineErrors.push(`Product ${item.product_id}: unexpected status ${resp.status}`);
            }
          } catch (lineError) {
            const lineMsg =
              lineError?.response?.data?.message ||
              lineError?.message ||
              `Product ${item.product_id}: unknown error`;
            lineErrors.push(lineMsg);
          }
        }

        if (successCount > 0 && lineErrors.length === 0) {
          window.Swal?.fire?.({
            icon: 'success',
            title: window.langs('lang.label_787baf46'),
            text: `商品数: ${successCount}`,
          }) || alert('Added to cart');
          window.location.href = `/backend/${tenant.tenant_name}/order/standard/${main_category}`;
        } else if (successCount > 0 && lineErrors.length > 0) {
          const errText = lineErrors.slice(0, 3).join('\n') + (lineErrors.length > 3 ? `\n...他 ${lineErrors.length - 3} 件` : '');
          const partial = await (window.Swal?.fire?.({
            icon: 'warning',
            title: `${successCount}件追加済み（${lineErrors.length}件失敗）`,
            html: errText.replace(/\n/g, '<br>'),
            showCancelButton: true,
            confirmButtonText: 'カートを確認する',
            cancelButtonText: window.langs('lang.cancel'),
          }) || Promise.resolve({ isConfirmed: confirm(`${successCount}件追加済み。カートを確認しますか？`) }));
          if (partial.isConfirmed) {
            window.location.href = `/backend/${tenant.tenant_name}/order/standard/${main_category}`;
          }
        } else {
          const errText = lineErrors.slice(0, 5).join('\n');
          throw new Error(errText || 'すべての商品の追加に失敗しました。');
        }
      } catch (error) {
        const msg = error?.response?.data?.message || error?.message || window.langs('lang.label_31e00a53');
        window.Swal?.fire?.({ icon: 'error', title: window.langs('lang.error_title'), text: msg }) || alert(msg);
        console.error('reorder error:', error);
      }
    },

    closeDetail() {
      this.isDetailOpen = false;
      // (optional) keep last loaded order in memory, or reset:
      // this.detailOrder = null;
    },

    // (optional) open directly from a list row without a second fetch
    openDetailWithData(orderObject) {
      this.detailOrder = orderObject;
      this.detailTab = 'details';
      this.detailLoading = false;
      this.detailError = null;
      this.isDetailOpen = true;
      this.record = orderObject;
    },
    isManagerRole() {
      return ['store_manager', 'hq_manager'].includes(String(this.user_type || ''));
    },

    setRowDecision(row, decision) {
      // decision: 'approve' | 'reject'
      if (!row) return;

      if (decision === 'approve') {
        row.status_name = this.stepApproveValue ?? row.status_name;
        row.rejected = false;
      } else {
        row.status_name = this.stepRejectValue ?? row.status_name;
        row.rejected = true;

        // optional: when rejecting, disable confirmed date or clear it
        // row.confirmed_date = row.confirmed_date || '';
      }

      // If switching away from reject, optionally clear reject reasons
      if (!this.hasRejectSelection) {
        this.selectedRejectReasons = [];
        this.otherReasonText = '';
      }
    },

    async approval_reject(record, user_type, process_type) {
      this.dialogMode = 'approve';
      this.selectedOrder = record;
      this.user_type = user_type;
      this.process_type = process_type;
      this.selectedRejectReasons = [];

      // ★ ここを await 付きにする
      const fields = await this.getApproveFieldValueByProcessType(
        record?.main_category?.workflow,
        user_type,
        process_type,
      );
      // fields = [approveLabel, rejectLabel] 想定
      this.product_select_fields = fields.filter((v) => v != null);

      this.stepApproveValue = fields?.[0] ?? null;
      this.stepRejectValue = fields?.[1] ?? null;

      this.remark = '';
      this.isApproveDialogOpen = true;
    },
    async rejected_confirm(record) {
      this.selectedOrder = record;

      const url = `/api/backend/${tenant.tenant_name}/orders/${this.selectedOrder.order_id}/rejected_confirmed`;
      try {
        const response = await window.axios.post(url);
        // Optionally show success
        // window.Swal.fire({
        //   icon: 'info',
        //   title: window.langs('lang.label_ce990c04'),
        //   text: response.data?.message || '',
        // });
      } catch (error) {
        if (error.response && error.response.status === 422) {
          // Laravel validation messages
          const errors = error.response.data.formattedErrors;
          this.formErrors = {}; // Reset form errors

          // Assign messages to each field
          for (const key in errors) {
            if (this.formErrors.hasOwnProperty(key)) {
              this.formErrors[key] = errors[key].message;
            }
          }

          // Show SweetAlert
          window.Swal.fire({
            icon: 'error',
            title: window.Lang.input_error,
            html: Object.values(errors)
              .map((e) => e.message)
              .join('<br>'),
            confirmButtonText: window.Lang.ok,
          }).then(() => {
            setTimeout(() => {
              this.isAddDialogOpen = true;
            }, 50);
          });
        } else {
          // Handle 500 or any other error
          const errorMsg = error.response?.data?.message || window.Lang.unexpected_error;
          window.Swal.fire({
            icon: 'error',
            title: window.Lang.error_title,
            text: errorMsg,
            confirmButtonText: window.Lang.ok,
          }).then(() => {
            setTimeout(() => {
              this.isAddDialogOpen = true;
            }, 50);
          });
          console.error('Error details:', error);
        }
      } finally {
        this.loadOrders(this.current_page);
        this.openDetail(record);
      }
    },

    async getApproveFieldValueByProcessType(workflowJson, user_type, process_type, opts = {}) {
      const steps = workflowJson?.steps;
      if (!Array.isArray(steps) || steps.length === 0) return [];

      const ut = (user_type ?? '').toString().trim();
      const pt = (process_type ?? '').toString().trim(); // 'approval' | 'delivery' | ''

      // sorting helper (stable + deterministic)
      const sortSteps = (arr) =>
        arr.slice().sort((a, b) => {
          const ap = Number(a?.position ?? 0);
          const bp = Number(b?.position ?? 0);
          if (ap !== bp) return ap - bp;
          return Number(a?.id ?? 0) - Number(b?.id ?? 0);
        });

      // optional: allow caller to choose which delivery step to pick
      // opts.pick = 'first' | 'last' | number(position) | (step)=>boolean
      const pickFrom = (arr) => {
        const sorted = sortSteps(arr);
        const pick = opts.pick ?? 'first';

        if (typeof pick === 'function') {
          const found = sorted.find(pick);
          return found ?? sorted[0] ?? null;
        }

        if (typeof pick === 'number') {
          return sorted.find((s) => Number(s?.position) === pick) ?? sorted[0] ?? null;
        }

        if (pick === 'last') return sorted[sorted.length - 1] ?? null;

        // default 'first'
        return sorted[0] ?? null;
      };

      // ------------------------------------------------------------
      // 1) If process_type is provided, ALWAYS prioritize step_type
      // ------------------------------------------------------------
      if (pt) {
        // a) best: step_type + permission_type
        let candidates = steps.filter((s) => s && s.step_type === pt && (!ut || s.permission_type === ut));
        if (candidates.length) {
          const step = pickFrom(candidates);
          return [step?.step_field_value_approve ?? null, step?.step_field_value_reject ?? null];
        }

        // b) fallback: step_type only
        candidates = steps.filter((s) => s && s.step_type === pt);
        if (candidates.length) {
          const step = pickFrom(candidates);
          return [step?.step_field_value_approve ?? null, step?.step_field_value_reject ?? null];
        }
      }

      // ------------------------------------------------------------
      // 2) Fallback (no process_type): match by user_type (old behavior)
      // ------------------------------------------------------------
      if (ut) {
        const candidates = steps.filter((s) => s && s.permission_type === ut);
        if (candidates.length) {
          const step = pickFrom(candidates);
          return [step?.step_field_value_approve ?? null, step?.step_field_value_reject ?? null];
        }
      }

      return [];
    },

    applyManagerDecisionToItems(decision) {
      const next = decision === 'approve' ? (this.stepApproveValue ?? '') : (this.stepRejectValue ?? '');

      (this.supplierItems || []).forEach((row) => {
        // If you want to keep already-rejected rows unchanged, skip them:
        // if (row.rejected) return;

        row.status_name = next;
        // Optional: also flip rejected flag to match decision
        row.rejected = decision === 'reject';
      });
    },

    async submitApprovalRejectAction() {
      const payloadRemark = this.finalRemark();
      // Require remark when rejecting (either order-level or any item)
      if (this.hasAnyReject && !payloadRemark.trim()) {
        await window.Swal.fire({
          icon: 'warning',
          title: window.langs('lang.label_90189559'),
          text: window.langs('lang.label_16c96284'),
          confirmButtonText: 'はい',
        });
        return;
      }

      // Determine action label
      const isReject = this.hasAnyReject;

      // Manager/HQ must choose orderDecision explicitly
      if (this.isManagerRole()) {
        if (!this.orderDecision) {
          await window.Swal.fire({
            icon: 'warning',
            title: window.langs('lang.label_c5d5959a'),
            text: window.langs('lang.label_68c562bd'),
            confirmButtonText: 'はい',
          });
          return;
        }
      }
      // ★ 承認状況(status_name) 必須チェック
      const rows = this.supplierItems || [];
      // ★ status_name 未設定チェック（null / undefined / 空文字 / 空白）
      const hasEmptyStatus = rows.some((r) => !String(r?.status_name ?? '').trim());
      if (hasEmptyStatus) {
        await window.Swal.fire({
          icon: 'warning',
          title: window.langs('lang.label_86843347'),
          text: window.langs('lang.label_919393e4'),
          confirmButtonText: 'はい',
        });

        return;
      }

      const confirmMessage = isReject ? window.langs('lang.label_e99a2b6a') : window.langs('lang.label_3413fe7d');

      const result = await window.Swal.fire({
        icon: 'question',
        title: window.langs('lang.confirm'),
        text: confirmMessage,
        showCancelButton: true,
        confirmButtonText: window.langs('lang.yes'),
        cancelButtonText: window.langs('lang.cancel'),
      });

      if (!result.isConfirmed) return;

      const orderId = this.selectedOrder?.order_id;
      const url = `/api/backend/${tenant.tenant_name}/orders/${orderId}/approve`;

      try {
        window.Swal.fire({
          title: window.langs('lang.label_1629bb74'),
          html: `
    <div style="display:flex;align-items:center;justify-content:center;gap:14px;margin-top:8px;">
      <!-- Package Upload Animation -->
      <svg class="${(window.Theme?.text && window.Theme.text['600']) || 'text-emerald-600'}" width="48" height="48" viewBox="0 0 64 64" aria-hidden="true">
        <style>
          .box { fill:none; stroke:currentColor; stroke-width:2; stroke-linejoin:round; }
          .tape { fill:currentColor; opacity:.18; }
          .arrow { fill:currentColor; transform-origin:50% 50%; animation:arrowMove 1.1s ease-in-out infinite; }
          .dot { fill:currentColor; opacity:0; animation:dotUp 1.4s ease-in-out infinite; }
          .d2 { animation-delay:.25s; }
          .d3 { animation-delay:.5s; }

          @keyframes arrowMove {
            0%,100% { transform: translateY(0); }
            50%     { transform: translateY(-5px); }
          }
          @keyframes dotUp {
            0%   { opacity:0; transform: translateY(8px); }
            30%  { opacity:.75; }
            70%  { opacity:.75; transform: translateY(-10px); }
            100% { opacity:0; transform: translateY(-16px); }
          }
        </style>

        <!-- box -->
        <path class="box" d="M18 26 32 18 46 26 32 34 18 26Z"/>
        <path class="box" d="M18 26v20l14 8 14-8V26"/>
        <path class="box" d="M32 34v20"/>
        <!-- tape -->
        <path class="tape" d="M30 18h4v36h-4z"/>

        <!-- dots rising -->
        <circle class="dot d1" cx="32" cy="16" r="2"/>
        <circle class="dot d2" cx="32" cy="16" r="2"/>
        <circle class="dot d3" cx="32" cy="16" r="2"/>

        <!-- arrow up -->
        <path class="arrow" d="M32 10l6 6h-4v10h-4V16h-4l6-6z"/>
      </svg>

      <div style="text-align:left;line-height:1.25;">
        <div style="font-weight:700;">送信中…</div>
        <div style="opacity:.8;font-size:13px;">${window.langs('lang.processing_data')}</div>
      </div>
    </div>`,
          allowOutsideClick: false,
          allowEscapeKey: false,
          showConfirmButton: false,
          // didOpen: () => {
          //   window.Swal.showLoading();
          // },
        });
        // Build items (supplier flow only)
        const items = (this.supplierItems || []).map((r) => ({
          product_id: r.product_id ?? r.key,
          supplier_status_id: Number(r.supplier_status_id) || null,
          confirmed_delivery_date: r.confirmed_delivery_date || null,
          qty: Number(r.qty ?? 0),
          product_status_id: Number(r.product_status_id) || null,
          delivery_slip_id: r.delivery_slip_id || null,
          delivery_id: r.delivery_id || null,
          delivery_time_id: r.delivery_time_id || null,
          status_name: r.status_name || '',
          rejected: !!r.rejected,
        }));

        // Payload differs by role
        const body = {
          remarks: payloadRemark,
          user_type: this.user_type,
          process_type: this.process_type,
        };

        if (this.isManagerRole()) {
          // ORDER-level decision only
          body.order_decision = this.orderDecision; // 'approve' | 'reject'
          // optional: you may still send items if backend requires for auditing,
          // but UI intent is order-level:
          body.items = items;
        } else {
          // Supplier keeps item-level + bulk applied results
          body.items = items;
        }

        const response = await window.axios.post(url, body);
        window.Swal.close();
        // after success...
        if (this.process_type === 'delivery') {
          const { approve, reject } = this.countApprovalResult();

          await Swal.fire({
            icon: 'success',
            title: window.langs('lang.label_bead635c'),
            html: `出荷完了：${approve}件／出荷中止：${reject}件`,
            confirmButtonText: 'はい',
          });
        } else if (this.user_type === 'supplier') {
          const { approve, reject } = this.countApprovalResult();

          await Swal.fire({
            icon: 'success',
            title: isReject ? window.langs('lang.label_a6b60626') : window.langs('lang.label_b14d13e2'),
            html: `承認：${approve}件／却下：${reject}件`,
            confirmButtonText: 'はい',
          });
        } else {
          await window.Swal.fire({
            icon: 'success',
            title: isReject ? window.langs('lang.label_a6b60626') : window.langs('lang.label_b14d13e2'),
            text: response.data?.message || '',
          });
        }
        this.closeApprovalModal();

        await this.loadOrders(this.current_page);
      } catch (error) {
        window.Swal.close();
        const errorMsg =
          error?.response?.data?.message || window.Lang?.unexpected_error || window.langs('lang.label_253171c8');
        await window.Swal.fire({
          icon: 'error',
          title: window.Lang?.error_title || window.langs('lang.error_title'),
          text: errorMsg,
          confirmButtonText: window.Lang?.ok || 'OK',
        });
        console.error('submitApprovalRejectAction error:', error);
      } finally {
        // ✅ リセット（UI状態を戻す）
        this.bulkApprovalDecision = null; // or '' / 'none' (あなたの実装に合わせて)
        this.orderDecision = null; // or ''

        // reset
        this.closeApprovalModal();
      }
    },

    async cloneOrder() {
      try {
        if (this.cloneLoading) return;
        const id = this.detailOrder?.order_id ?? this.detailOrder?.id ?? this.detailOrder?.order?.id;
        if (!id) {
          alert(window.langs('lang.label_d5f31a65'));
          return;
        }

        this.cloneLoading = true;
        const cleanForm = { order_id: id };

        const response = await window.axios.put(`/api/backend/${tenant.tenant_name}/order/clone`, cleanForm);

        if (response.status === 200) {
          this.isDetailOpen = false;
          // Show Swal first (above all)
          await window.Swal.fire({
            title: window.Lang.update_success2,
            text: window.Lang.update_success.replace(':attribute', window.langs('lang.label_6fd0e8f0')),
            icon: 'success',
            allowOutsideClick: false,
            allowEscapeKey: false,
          });

          // Then close detail + reset loading
          this.isDetailOpen = false;
          this.cloneLoading = false;

          // Reload orders after confirmation
          this.loadOrders(this.current_page);
        }
      } catch (error) {
        this.isDetailOpen = false;
        if (error.response?.status === 422) {
          this.formErrors = {};
          const errors = error.response.data.formattedErrors || {};
          for (const key in errors) this.formErrors[key] = errors[key].message;

          window.Swal.fire({
            icon: 'error',
            title: window.Lang.input_error,
            html: Object.values(errors)
              .map((e) => e.message)
              .join('<br>'),
          }).then(() => setTimeout(() => (this.isEditDialogOpen = true), 50));
        } else {
          window.Swal.fire({
            icon: 'error',
            title: window.Lang.update_error,
            text: error.response?.data?.message || window.Lang.unexpected_error,
          });
          console.error(window.langs('lang.label_bbbc2bf1'), error);
        }
      } finally {
        // only reset cloneLoading if still stuck true
        this.cloneLoading = false;
      }
    },

    async forceStatusChange(newId) {
      const result = await window.Swal.fire({
        icon: 'question',
        title: window.langs('lang.confirm'),
        text: window.langs('lang.label_3a972884'),
        showCancelButton: true,
        confirmButtonText: window.langs('lang.yes'),
        cancelButtonText: window.langs('lang.cancel'),
      });
      if (!result.isConfirmed) return;
      try {
        const toNum = (v) => {
          if (v === '' || v == null) return null;
          const n = Number(v);
          return Number.isFinite(n) ? n : null;
        };

        // ← both “these two” now originate from order_status_id
        const statusIdRaw = newId ?? this.selectedStatusId ?? this.getOrderStatusId();
        const statusId = this.toNum(statusIdRaw);

        if (statusId == null) {
          await window.Swal.fire({
            icon: 'warning',
            title: window.langs('lang.label_2209ebb0'),
            text: window.langs('lang.label_10c6b13a'),
          });
          return;
        }

        const orderId = this.detailOrder?.order_id ?? this.detailOrder?.id;
        if (!orderId) {
          await window.Swal.fire({
            icon: 'error',
            title: window.langs('lang.label_fb650381'),
            text: window.langs('lang.label_69ec5d34'),
          });
          return;
        }

        const items = (this.supplierItems || []).map((r) => ({
          product_id: r.product_id ?? r.key,
          supplier_status_id: this.toNum(r.supplier_status_id),
          confirmed_delivery_date: r.confirmed_delivery_date || null,
          status_name: r.status_name || null,
          qty: Number(r.qty ?? 0),
          product_status_id: Number(r.product_status_id) || null,
        }));

        const url = `/api/backend/${tenant.tenant_name}/orders/${orderId}/force_status`;
        const resp = await window.axios.post(url, { status_id: statusId, items });
        await window.Swal.fire({
          icon: 'success',
          title: window.langs('lang.label_f6ce3e86'),
          text: resp.data?.message || '',
        });
        this.loadOrders(this.current_page);
      } catch (error) {
        this.isDetailOpen = false;
        if (error.response?.status === 422) {
          this.formErrors = {};
          const errors = error.response.data.formattedErrors || {};
          for (const key in errors) this.formErrors[key] = errors[key].message;

          window.Swal.fire({
            icon: 'error',
            title: window.Lang.input_error,
            html: Object.values(errors)
              .map((e) => e.message)
              .join('<br>'),
          }).then(() => setTimeout(() => (this.isEditDialogOpen = true), 50));
        } else {
          window.Swal.fire({
            icon: 'error',
            title: window.Lang.update_error,
            text: error.response?.data?.message || window.Lang.unexpected_error,
          });
          console.error(window.langs('lang.label_bbbc2bf1'), error);
        }
      }
    },
    async forceProductStatusChange(idx) {
      const result = await window.Swal.fire({
        icon: 'question',
        title: window.langs('lang.confirm'),
        text: window.langs('lang.label_9f42b334'),
        showCancelButton: true,
        confirmButtonText: window.langs('lang.yes'),
        cancelButtonText: window.langs('lang.cancel'),
      });
      if (!result.isConfirmed) return;
      try {
        const row = this.supplierItems?.[idx];
        if (!row) return;

        const orderId = this.detailOrder?.order_id ?? this.detailOrder?.id;
        if (!orderId) {
          await window.Swal.fire({
            icon: 'error',
            title: window.langs('lang.error_title'),
            text: window.langs('lang.label_69ec5d34'),
          });
          return;
        }

        const product_id = Number(row.product_id ?? row.key);
        const product_status_id = Number(row.product_status_id);
        // allow clearing (null) as well
        const payloadItem = {
          product_id: product_id,
          product_status_id: Number.isFinite(product_status_id) ? product_status_id : null,
        };

        // adjust the endpoint if your backend differs
        const url = `/api/backend/${tenant.tenant_name}/products/${product_id}/status/${product_status_id}`;
        const resp = await window.axios.post(url, payloadItem);

        await window.Swal.fire({
          icon: 'success',
          title: window.langs('lang.label_34336549'),
          text: resp?.data?.message || '',
        });

        // (optional) refresh list/detail if you need server truth
        await this.loadOrders(this.current_page);
      } catch (error) {
        this.isDetailOpen = false;
        if (error.response?.status === 422) {
          this.formErrors = {};
          const errors = error.response.data.formattedErrors || {};
          for (const key in errors) this.formErrors[key] = errors[key].message;

          window.Swal.fire({
            icon: 'error',
            title: window.Lang.input_error,
            html: Object.values(errors)
              .map((e) => e.message)
              .join('<br>'),
          }).then(() => setTimeout(() => (this.isEditDialogOpen = true), 50));
        } else {
          window.Swal.fire({
            icon: 'error',
            title: window.Lang.update_error,
            text: error.response?.data?.message || window.Lang.unexpected_error,
          });
          console.error(window.langs('lang.label_bbbc2bf1'), error);
        }
      }
    },

    async loadStatuses(force = false) {
      if (this._statusesLoaded && !force) return;
      try {
        const tenantName = tenant.tenant_name;
        let currentPage = 1;
        let lastPage = 1;

        const res = await window.axios.get(`/api/backend/${tenantName}/statuses?page=${currentPage}`, {
          params: { per_page: 'all' },
        });

        const rawData = res.data?.data ?? [];

        this.statuses = rawData.map((status) => {
          return {
            status_id: parseInt(status?.status_id, 10),
            status: status?.status || '',
          };
        });
        //For Multi Select Dropdown
        this.availableStatuses = rawData.reduce((acc, status) => {
          acc[Number(status.status_id)] = status.status || '';
          return acc;
        }, {});
        this._statusesLoaded = true;
      } catch (error) {
        console.error(window.langs('lang.label_22800464'), error);
        this.statuses = [];
        this.isDetailOpen = false;
        if (error.response?.status === 422) {
          this.formErrors = {};
          const errors = error.response.data.formattedErrors || {};
          for (const key in errors) this.formErrors[key] = errors[key].message;

          window.Swal.fire({
            icon: 'error',
            title: window.Lang.input_error,
            html: Object.values(errors)
              .map((e) => e.message)
              .join('<br>'),
          }).then(() => setTimeout(() => (this.isEditDialogOpen = true), 50));
        } else {
          // window.Swal.fire({
          //   icon: 'error',
          //   title: window.Lang.update_error,
          //   text: error.response?.data?.message || window.Lang.unexpected_error,
          // });
          console.error(window.langs('lang.label_bbbc2bf1'), error);
        }
      }
    },
    async loadProductStatuses(force = false) {
      if (this._productStatusesLoaded && !force) return;
      try {
        const tenantName = tenant.tenant_name;
        let currentPage = 1;
        let lastPage = 1;

        const res = await window.axios.get(`/api/backend/${tenantName}/product_status?page=${currentPage}`, {
          params: { per_page: 'all' },
        });

        const rawData = res.data?.data ?? {};

        this.product_statuses = rawData.map((status) => {
          return {
            product_status_id: parseInt(status?.product_status_id, 10),
            product_status: status?.product_status || '',
          };
        });
        //For Multi Select Dropdown
        this.availableProductStatuses = this.product_statuses.reduce((acc, status) => {
          acc[Number(status.product_status_id)] = status.product_status || '';
          return acc;
        }, {});

        this._productStatusesLoaded = true;
      } catch (error) {
        console.error(window.langs('lang.label_22800464'), error);
        this.product_statuses = [];
        this.current_page = 1;
        this.last_page = 1;
        this.per_page = 0;
        this.isDetailOpen = false;
        if (error.response?.status === 422) {
          this.formErrors = {};
          const errors = error.response.data.formattedErrors || {};
          for (const key in errors) this.formErrors[key] = errors[key].message;

          window.Swal.fire({
            icon: 'error',
            title: window.Lang.input_error,
            html: Object.values(errors)
              .map((e) => e.message)
              .join('<br>'),
          }).then(() => setTimeout(() => (this.isEditDialogOpen = true), 50));
        } else {
          // window.Swal.fire({
          //   icon: 'error',
          //   title: window.Lang.update_error,
          //   text: error.response?.data?.message || window.Lang.unexpected_error,
          // });
          console.error(window.langs('lang.label_bbbc2bf1'), error);
        }
      }
    },
    // default filter values
    defaultFilters() {
      return {
        dateField: 'created_at',
        dateFrom: '',
        dateTo: '',
        areaIds: [],
        groupIds: [],
        storeIds: [],
        categoryIds: [],
        keyword: '',
        statusId: '',
        statusIds: [],
      };
    },

    // カラム配列から今回表示分だけ抽出＆装飾
    prepareColumns() {
      const source = this.productColumns || [];
      const picked = this.pickLabels?.length
        ? this.pickLabels.map((l) => source.find((c) => c?.label === l)).filter(Boolean)
        : source;
      this.viewColumns = picked.map((col, i) => {
        const c = { ...col };
        // --- classify first ---
        // if (c.label === window.langs('lang.label_ab0d3104')) {
        //   c._kind = 'supplier_status'; // ← always set
        //   //if (!c.field) c.field = 'order_status'; //   give a default path if missing
        // }

        if (c.label === window.langs('lang.col_status')) {
          c._kind = 'product_status';

          // normalize to the real data path so getCell works everywhere
          //if (!c.field || c.field === 'product_status') c.field = 'product.status.product_status';
        }

        // --- common computed props ---
        c._field = String(c.field || c.textKey || c.label || `col_${i}`);
        c._key = `${i}:${c._field}:${c.type || 'text'}`;
        c._rowKeyPrefix = `${c._key}:cell:`;
        c._alignRight = [
          window.langs('lang.label_0bf60b32'),
          window.langs('lang.label_ebd78d42'),
          window.langs('lang.label_0206f6de'),
        ].includes(c.label);

        if (c.label === window.langs('lang.label_0b941d44')) c._kind = 'confirmed_delivery';

        return c;
      });
    },
    // ---- Utils ----
    normalizePath(p) {
      // known aliases & gentle camel→snake on the first segment
      let s = String(p || '');
      s = s.replace(/^tenantDefine\./, 'tenant_define.');
      s = s.replace(/^deliveryTime\./, 'delivery_time.');
      s = s.replace(/^[a-z][A-Za-z0-9]*/, (m) => m.replace(/([a-z0-9])([A-Z])/g, '$1_$2').toLowerCase());
      return s;
    },

    getByPath(obj, path) {
      if (!path) return obj;
      obj = this.unproxy(obj);
      const tokens = String(path)
        .replace(/\[(\w+)\]/g, '.$1') // [0] -> .0
        .replace(/^\./, '')
        .split('.');
      let cur = obj;
      for (const t of tokens) {
        if (cur == null) return undefined;
        cur = this.unproxy(cur)[t];
      }
      return cur;
    },
    getByPathWithProduct(row, path) {
      if (!row || !path) return undefined;
      const aliases = FIELD_ALIASES[path];
      if (aliases?.length) {
        for (const p of aliases) {
          const v = this.getByPath(row, p);
          if (v != null) return v;
        }
      }
      const direct = this.getByPath(row, path);
      if (direct != null) return direct;
      const prefixed = path.startsWith('product.') ? path : `product.${path}`;
      return this.getByPath(row, prefixed);
    },
    toArray(x) {
      return Array.isArray(x) ? x : x == null ? [] : [x];
    },
    last(arr) {
      return Array.isArray(arr) && arr.length ? arr[arr.length - 1] : undefined;
    },
    sortBy(arr, path) {
      const a = Array.isArray(arr) ? [...arr] : [];
      const get = (o) => this.getByPath(o, path);
      a.sort((x, y) => {
        const vx = get(x),
          vy = get(y);
        const dx = vx && !isNaN(+new Date(vx)) ? +new Date(vx) : vx;
        const dy = vy && !isNaN(+new Date(vy)) ? +new Date(vy) : vy;
        if (dx === dy) return 0;
        return dx > dy ? 1 : -1;
      });
      return a;
    },

    // ====== テーブル評価ロジック ======
    getOrderLines() {
      return this.detailOrder?.products?.length ? this.detailOrder.products : this.detailOrder?.items || [];
    },
    // 現在行の product_id と一致する order.products の行を返す
    findFirstMatchByProductId(lines, matchKey, currentRow) {
      const currentId = Number(this.getByPath(currentRow, 'product.product_id') ?? currentRow?.product_id);
      if (!currentId || !Array.isArray(lines)) return undefined;
      for (const ln of lines) {
        const val = this.getByPath(ln, matchKey);
        if (Number(val) === currentId) return ln;
      }
      return undefined;
    },
    // 型ごとの値評価
    evalTyped(col, currentRow) {
      if (col && typeof col.get === 'function') {
        try {
          const v = col.get(currentRow);
          return v ?? col.empty ?? '-';
        } catch {
          return col.empty ?? '-';
        }
      }
      const { type, field, textKey, textKeys, sortKey, matchKey, valueKey, qtyKey, priceKey } = col;
      const lines = this.getOrderLines();

      if (!type || type === 'text') {
        let v = this.getByPathWithProduct(currentRow, field);
        if (col.enum) v = this.enumLabel(col.enum, v);
        return v ?? col.empty ?? '-';
      }

      if (type === 'count') {
        const arr = this.getByPathWithProduct(currentRow, field);
        return Array.isArray(arr) ? String(arr.length) : (col.empty ?? '0');
      }
      if (type === 'list') {
        const arr = this.getByPathWithProduct(currentRow, field);
        if (!Array.isArray(arr) || !textKey) return col.empty ?? '-';
        const parts = arr
          .map((it) => {
            const raw = this.getByPath(it, textKey);
            return col.enum ? this.enumLabel(col.enum, raw) : raw;
          })
          .filter(Boolean);
        return parts.length ? parts.join('、') : (col.empty ?? '-');
      }

      if (type === 'list-multi') {
        const arr = this.getByPathWithProduct(currentRow, field);
        if (!Array.isArray(arr) || !Array.isArray(textKeys) || !textKeys.length) return col.empty ?? '-';
        const parts = arr
          .map((it) => {
            const inner = textKeys.map((k) => this.getByPath(it, k)).filter(Boolean);
            return inner.join(' / ');
          })
          .filter(Boolean);
        return parts.length ? parts.join('、') : (col.empty ?? '-');
      }
      if (type === 'latest') {
        const arr = this.getByPathWithProduct(currentRow, field);
        if (!Array.isArray(arr) || !arr.length) return col.empty ?? '-';
        const last = arr[arr.length - 1];
        let out = textKey ? this.getByPath(last, textKey) : last;
        if (col.enum) out = this.enumLabel(col.enum, out);
        return out ?? col.empty ?? '-';
      }

      if (type === 'latest-by') {
        const arr = this.getByPathWithProduct(currentRow, field);
        const list = Array.isArray(arr) ? arr : [];

        if (!list.length) return col.empty ?? '';

        const normDate = (v) => {
          if (v instanceof Date) return +v;
          if (typeof v === 'number') return v;
          if (typeof v === 'string') return +new Date(v.replace(' ', 'T'));
          return +new Date(v);
        };

        const sorted = sortKey
          ? [...list].sort((a, b) => {
              const av = this.getByPath(a, sortKey);
              const bv = this.getByPath(b, sortKey);
              const da = normDate(av);
              const db = normDate(bv);
              const _da = Number.isFinite(da) ? da : -Infinity;
              const _db = Number.isFinite(db) ? db : -Infinity;
              return _da - _db;
            })
          : list;

        const last = sorted[sorted.length - 1];
        let out = textKey ? this.getByPath(last, textKey) : last;

        if (col.enum) out = this.enumLabel(col.enum, out);
        return out == null || out === '' ? (col.empty ?? '') : String(out);
      }

      if (type === 'first-match-by-id') {
        const match = this.findFirstMatchByProductId(lines, matchKey, currentRow);
        if (!match) return col.empty ?? '-';
        let v = this.getByPath(match, valueKey);
        if (
          (v === undefined || v === null || v === '') &&
          valueKey === 'supplier.supplier_name' &&
          match?.supplier_name != null &&
          match.supplier_name !== ''
        ) {
          v = match.supplier_name;
        }

        // ← NEW: apply display formatting if requested
        if (col.display) {
          v = this.formatValueByDisplay(v, col.display, {
            fmtDate: this.fmtDate.bind(this),
            fmtDateTime: this.fmtDateTime.bind(this),
            fmtBool: this.fmtBool.bind(this),
            fmtCurrency: this.fmtCurrency.bind(this),
          });
        }

        return v ?? col.empty ?? '-';
      }

      if (type === 'date') {
        const val = this.getByPathWithProduct(currentRow, field);
        return this.fmtDate(val);
      }

      if (type === 'datetime') {
        const val = this.getByPathWithProduct(currentRow, field);
        return this.fmtDateTime(val);
      }

      if (type === 'time') {
        const val = this.getByPathWithProduct(currentRow, field);
        if (!val) return '';
        const str = String(val);
        const timeMatch = str.match(/(\d{2}:\d{2}(?::\d{2})?)/);
        return timeMatch ? timeMatch[1] : str;
      }

      if (type === 'first-match-by-id:calc-subtotal') {
        const match = this.findFirstMatchByProductId(lines, matchKey, currentRow);
        if (!match) return col.empty ?? '¥0';
        const q = Number(this.getByPath(match, qtyKey) ?? 0);
        const p = Number(this.getByPath(match, priceKey) ?? 0);
        let v = q * p;

        if (col.display) {
          v = this.formatValueByDisplay(v, col.display, {
            fmtDate: this.fmtDate.bind(this),
            fmtDateTime: this.fmtDateTime.bind(this),
            fmtBool: this.fmtBool.bind(this),
            fmtCurrency: this.fmtCurrency.bind(this),
          });
        } else {
          v = this.fmtCurrency(v); // sensible default for subtotals
        }

        return v;
      }

      if (type === 'image-list') {
        const arr = this.getByPath(currentRow, field);
        if (!Array.isArray(arr) || (!col.srcKey && !col.textKey)) return [];
        // 画像として使える候補キー（優先順）
        const keyCandidates = [
          col.srcKey, // 推奨: 'image.thumbnail_path'
          col.textKey, // 互換: 既存の textKey を流用したい場合
          'image.thumbnail_path',
          'image.main_img',
          'image.dl_file',
          'image.image_filename',
        ].filter(Boolean);

        const paths = arr
          .map((it) => {
            for (const k of keyCandidates) {
              const v = this.getByPath(it, k);
              if (v) return String(v);
            }
            return null;
          })
          .filter(Boolean);

        return paths; // Blade 側で <img> or <a> に分岐して表示
      }
      if (type === 'image-latest') {
        const arr = this.getByPath(currentRow, field);
        if (!Array.isArray(arr) || arr.length === 0) return null;
        const pick = arr[arr.length - 1]; // 末尾
        const keyCandidates = [
          col.srcKey,
          col.textKey,
          'image.thumbnail_path',
          'image.main_img',
          'image.dl_file',
          'image.image_filename',
        ].filter(Boolean);
        for (const k of keyCandidates) {
          const v = this.getByPath(pick, k);
          if (v) return String(v);
        }
        return null;
      }
      if (type === 'latest-by') {
        const arr = this.toArr(base);
        if (!arr.length) return col.empty ?? '';

        const normDate = (v) => {
          // 数値 or Date ならそのまま、文字列は ' ' を 'T' に置換して Date 化
          if (v instanceof Date) return +v;
          if (typeof v === 'number') return v;
          if (typeof v === 'string') return +new Date(v.replace(' ', 'T'));
          return +new Date(v);
        };

        const sorted = col.sortKey
          ? [...arr].sort((a, b) => {
              const av = this.getByPath(a, col.sortKey);
              const bv = this.getByPath(b, col.sortKey);
              const da = normDate(av);
              const db = normDate(bv);
              // 安全側：NaN は最小扱い
              const _da = Number.isFinite(da) ? da : -Infinity;
              const _db = Number.isFinite(db) ? db : -Infinity;
              return _da - _db; // 昇順 → 後ろが最新
            })
          : arr;

        const last = sorted[sorted.length - 1];
        const out = col.textKey ? this.getByPath(last, col.textKey) : last;

        return out == null || out === '' ? (col.empty ?? '') : String(out);
      }

      if (type === 'image-at') {
        const arr = this.getByPath(currentRow, field);
        if (!Array.isArray(arr) || arr.length === 0) return col.empty ?? null;

        const idx = Number(col.index ?? 0);
        const pick = arr[idx];
        if (!pick) return col.empty ?? null;

        const keyCandidates = [
          col.srcKey,
          col.textKey,
          'image.thumbnail_path',
          'image.main_img',
          'image.dl_file',
          'image.image_filename',
        ].filter(Boolean);

        for (const k of keyCandidates) {
          const v = this.getByPath(pick, k);
          if (v) return String(v);
        }
        return col.empty ?? null;
      }

      const v = this.getByPathWithProduct(currentRow, field);
      return v ?? col.empty ?? '-';
    },
    // 表示整形（単価JPYなど）
    formatCell(col, raw, row) {
      if (col.label === window.langs('lang.label_6e6bee74')) {
        // first-match が存在すればそちらを優先
        const match = this.findFirstMatchByProductId(this.getOrderLines(), 'product.product_id', row);
        const price = this.getByPath(match || row, 'product.default_price') ?? raw;
        return toJPY(price);
      }
      return raw;
    },
    async updateApprovalUserStatus(ap, side /* 'hq' | 'vendor' */) {
      try {
        // guard + typing
        const toNum = (v) => {
          if (v === '' || v == null) return null;
          const n = Number(v);
          return Number.isFinite(n) ? n : null;
        };

        const orderId = this.detailOrder?.order_id ?? this.detailOrder?.id;
        const approveId = ap?.order_approve_id;
        const statusId = this.toNum(ap?.status_status_id ?? ap?.status?.status_id);

        if (!orderId || !approveId) {
          window.Swal.fire({
            icon: 'error',
            title: window.langs('lang.label_7caad6c0'),
            text: window.langs('lang.label_cc3501b9'),
          });
          return;
        }

        // optimistic UI lock
        ap._busy = true;
        const prev = (ap._prevStatusId = statusId);

        // ====== choose your endpoint ======
        // A) dedicated per-approval endpoint (recommended)
        //    Adjust to your actual route if different
        const url = `/api/backend/${tenant.tenant_name}/orders/${orderId}/approvals/${approveId}/status`;

        // Payload: keep it minimal; add fields your backend expects
        const payload = { status_id: statusId, side, order_approve_id: approveId };

        const resp = await window.axios.post(url, payload);
        await window.Swal.fire({
          icon: 'success',
          title: window.langs('lang.label_10d8084b'),
          text: resp.data?.message || '',
        });

        // success: optionally sync label object if backend returns it
        const newLabel = this.availableStatuses?.[statusId] ?? null;
        if (ap.status) {
          ap.status.status_id = statusId;
          if (newLabel) ap.status.status = newLabel;
        } else if (statusId != null) {
          ap.status = { status_id: statusId, status: newLabel ?? String(statusId) };
        } else {
          ap.status = null;
        }
      } catch (error) {
        console.error('updateApprovalUserStatus failed:', error);
        // revert UI on failure
        const fallback = ap._prevStatusId ?? null;
        ap.status_status_id = fallback;
        // show error
        const msg =
          error?.response?.data?.message || window.Lang?.unexpected_error || window.langs('lang.label_26fdd561');
        window.Swal.fire({
          icon: 'error',
          title: window.Lang?.error_title || window.langs('lang.error_title'),
          text: msg,
        });
      } finally {
        ap._busy = false;
      }
    },
    //Barcode Codes
    triggerBarcodePicker() {
      this.$refs.barcodePicker?.click();
    },

    async onBarcodeFileChange(ev) {
      const file = ev.target?.files?.[0];
      if (!file) return;

      try {
        this.openLoading(window.langs('lang.label_1e848c16'));

        const code = await this.decodeBarcodeFromFile(file); // <-- use this.
        this.closeLoading();
        if (!code) {
          await window.Swal.fire({
            icon: 'warning',
            title: window.langs('lang.label_fe0d0943'),
            text: window.langs('lang.label_55eb8f20'),
          });
          return;
        }
        const tenantName = window.tenant?.tenant_name || '';
        const submitUrl = (
          window.barcodeSubmitUrl || `/api/backend/${tenantName}/invoices/${code}/orders/verify`
        ).replace(/\/+$/, '');
        const resp = await window.axios.post(submitUrl, { code });
        var payload = resp?.data?.data?.payload;
        var order_id = payload?.order_id;
        if (order_id) {
          const order = await this.getOrder(order_id);
          // Prefer your no-refetch path if available
          if (order) {
            this.openDetail(order);
          } else {
            throw new Error();
          }
        } else {
          throw new Error();
        }
      } catch (e) {
        this.closeLoading();
        const msg = e?.response?.data?.message || e?.message || window.langs('lang.label_c86b4893');
        await window.Swal.fire({ icon: 'error', title: window.langs('lang.error_title'), text: msg });
      } finally {
        this.closeLoading();
        if (ev?.target) ev.target.value = ''; // allow re-pick same file
      }
    },

    async fileToArrayBuffer(file) {
      return await file.arrayBuffer();
    },

    async renderPdfPageToCanvas(file, pageNumber = 1, scale = 2.4) {
      const ab = await this.fileToArrayBuffer(file); // <-- this.
      const pdf = await pdfjsLib.getDocument({ data: ab }).promise;
      const safePage = Math.max(1, Math.min(pageNumber, pdf.numPages));
      const page = await pdf.getPage(safePage);

      const viewport = page.getViewport({ scale });
      const canvas = document.createElement('canvas');
      const ctx = canvas.getContext('2d', { willReadFrequently: true });
      canvas.width = viewport.width;
      canvas.height = viewport.height;
      await page.render({ canvasContext: ctx, viewport }).promise;

      return { canvas, pageCount: pdf.numPages };
    },

    // --- keep window.ZXReader & NotFoundException imports/config as before ---
    breathe() {
      return new Promise((resolve) => setTimeout(resolve, 0));
    },
    async tryDecodeFromCanvas(canvas) {
      const rotations = [0, 90, 180, 270];
      let ops = 0;
      for (const tier of [1, 2, 3]) {
        // call the method with this., but it's synchronous now so no await
        const variantList = [canvas, ...this.preprocessVariants(canvas, tier)];

        for (const deg of rotations) {
          // yield occasionally to keep UI responsive
          if (++ops % 8 === 0) await this.breathe();
          for (const v of variantList) {
            const tmp = document.createElement('canvas');
            const tctx = tmp.getContext('2d', { willReadFrequently: true });

            if (deg % 180 === 0) {
              tmp.width = v.width;
              tmp.height = v.height;
            } else {
              tmp.width = v.height;
              tmp.height = v.width;
            }

            tctx.translate(tmp.width / 2, tmp.height / 2);
            tctx.rotate((deg * Math.PI) / 180);
            tctx.imageSmoothingEnabled = false;
            tctx.drawImage(v, -v.width / 2, -v.height / 2);
            tctx.setTransform(1, 0, 0, 1, 0, 0);

            try {
              const r = await window.ZXReader.decodeFromCanvas(tmp);
              const text = r?.text ?? (typeof r?.getText === 'function' ? r.getText() : r);
              if (text) return String(text).trim();
            } catch (e) {
              // console.log(e);
              if (!(e instanceof window.NotFoundException)) {
                // non-NotFound → keep trying
                throw new Error(window.langs('lang.label_c1bf763f'));
              }
            }
          }
        }
      }

      throw new Error(window.langs('lang.label_c1bf763f'));
    },

    async decodeBarcodeFromFile(file) {
      const isPdf = file.type === 'application/pdf' || /\.pdf$/i.test(file.name);

      if (isPdf) {
        // Try page 1, then a few more pages if needed
        const first = await this.renderPdfPageToCanvas(file, 1, 2.6);
        this.updateLoading(`PDFを解析中… (1/${first.pageCount})`);
        try {
          return await this.tryDecodeFromCanvas(first.canvas); // <-- this.
        } catch {
          const maxPages = Math.min(first.pageCount, 8); // cap for performance
          for (let p = 2; p <= maxPages; p++) {
            if (p % 2 === 0) await this.breathe();
            this.updateLoading(`PDFを解析中… (${p}/${maxPages})`);
            const { canvas } = await this.renderPdfPageToCanvas(file, p, 2.4);
            try {
              const limited = this.limitCanvas(canvas);
              return await this.tryDecodeFromCanvas(limited);
            } catch {}
          }
          return '';
        }
      }
      this.updateLoading(window.langs('lang.label_2904e5ff'));
      // Image flow
      const url = URL.createObjectURL(file);
      try {
        const img = document.createElement('img');
        img.decoding = 'async';
        await new Promise((res, rej) => {
          img.onload = res;
          img.onerror = rej;
          img.src = url;
        });

        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d', { willReadFrequently: true });
        canvas.width = img.naturalWidth;
        canvas.height = img.naturalHeight;
        ctx.drawImage(img, 0, 0);
        const limited = this.limitCanvas(canvas);
        return await this.tryDecodeFromCanvas(limited);
      } finally {
        URL.revokeObjectURL(url);
      }
    },
    cloneCanvas(src) {
      const c = document.createElement('canvas');
      c.width = src.width;
      c.height = src.height;
      c.getContext('2d', { willReadFrequently: true }).drawImage(src, 0, 0);
      return c;
    },
    toImageData(canvas) {
      const ctx = canvas.getContext('2d', { willReadFrequently: true });
      return ctx.getImageData(0, 0, canvas.width, canvas.height);
    },
    putImageData(canvas, imgData) {
      const ctx = canvas.getContext('2d', { willReadFrequently: true });
      ctx.putImageData(imgData, 0, 0);
    },
    grayscale(img) {
      const d = img.data;
      for (let i = 0; i < d.length; i += 4) {
        const r = d[i],
          g = d[i + 1],
          b = d[i + 2];
        const y = (0.2126 * r + 0.7152 * g + 0.0722 * b) | 0;
        d[i] = d[i + 1] = d[i + 2] = y;
      }
      return img;
    },
    threshold(img, t = 160) {
      const d = img.data;
      for (let i = 0; i < d.length; i += 4) {
        const v = d[i] > t ? 255 : 0;
        d[i] = d[i + 1] = d[i + 2] = v;
      }
      return img;
    },
    invert(img) {
      const d = img.data;
      for (let i = 0; i < d.length; i += 4) {
        d[i] = 255 - d[i];
        d[i + 1] = 255 - d[i + 1];
        d[i + 2] = 255 - d[i + 2];
      }
      return img;
    },
    unsharp(canvas, amount = 0.6) {
      const w = canvas.width,
        h = canvas.height;
      const ctx = canvas.getContext('2d', { willReadFrequently: true });
      const src = ctx.getImageData(0, 0, w, h);
      const blur = ctx.createImageData(w, h);
      const S = src.data,
        B = blur.data;

      const idx = (x, y) => (y * w + x) << 2;
      for (let y = 1; y < h - 1; y++) {
        for (let x = 1; x < w - 1; x++) {
          let sum = 0;
          for (let dy = -1; dy <= 1; dy++) {
            for (let dx = -1; dx <= 1; dx++) sum += S[idx(x + dx, y + dy)];
          }
          const v = (sum / 9) | 0;
          const i = idx(x, y);
          B[i] = B[i + 1] = B[i + 2] = v;
          B[i + 3] = 255;
        }
      }
      for (let i = 0; i < S.length; i += 4) {
        const sharp = Math.max(0, Math.min(255, S[i] + amount * (S[i] - B[i])));
        S[i] = S[i + 1] = S[i + 2] = sharp;
      }
      ctx.putImageData(src, 0, 0);
      return canvas;
    },
    scaleCanvas(src, factor = 2) {
      const c = document.createElement('canvas');
      c.width = Math.max(1, (src.width * factor) | 0);
      c.height = Math.max(1, (src.height * factor) | 0);
      const ctx = c.getContext('2d', { willReadFrequently: true });
      ctx.imageSmoothingEnabled = false;
      ctx.drawImage(src, 0, 0, c.width, c.height);
      return c;
    },
    preprocessVariants(baseCanvas, tier = 1) {
      const base = this.limitCanvas(baseCanvas, 2200);
      const variants = [];

      // Tier 1: cheap & usually enough
      const c1 = this.cloneCanvas(base);
      const g1 = this.toImageData(c1);
      this.putImageData(c1, this.grayscale(g1));
      this.unsharp(c1, 0.7);
      variants.push(c1);

      const c2 = this.cloneCanvas(base);
      const g2 = this.toImageData(c2);
      this.putImageData(c2, this.threshold(this.grayscale(g2), 160));
      variants.push(c2);

      if (tier >= 2) {
        // add extra thresholds + scales
        const scales = [1.5, 2.0];
        const thresholds = [140, 180];
        for (const s of scales) {
          const cs = this.scaleCanvas(base, s);
          for (const t of thresholds) {
            const c = this.cloneCanvas(cs);
            const g = this.toImageData(c);
            this.putImageData(c, this.threshold(this.grayscale(g), t));
            variants.push(c);
          }
        }
      }
      if (tier >= 3) {
        // invert branch
        for (const t of [128, 200]) {
          const c = this.cloneCanvas(base);
          const g = this.toImageData(c);
          this.putImageData(c, this.invert(this.grayscale(g)));
          const d = this.toImageData(c);
          this.putImageData(c, this.threshold(d, t));
          variants.push(c);
        }
      }
      return variants;
    },

    limitCanvas(src, max = 2200) {
      const long = Math.max(src.width, src.height);
      if (long <= max) return src;
      const f = max / long;
      const c = document.createElement('canvas');
      c.width = Math.round(src.width * f);
      c.height = Math.round(src.height * f);
      const ctx = c.getContext('2d', { willReadFrequently: true });
      ctx.imageSmoothingEnabled = false;
      ctx.drawImage(src, 0, 0, c.width, c.height);
      return c;
    },
    // async sanityCheckDecoder() {
    //   const cvs = document.createElement('canvas');
    //   // CODE128 test image (no text under bars)
    //   window.JsBarcode(cvs, 'TEST-12345', { format: 'CODE128', displayValue: false, height: 80 });
    //   try {
    //     const r = await window.ZXReader.decodeFromCanvas(cvs);
    //     console.log('ZXing OK:', r?.text || r?.getText?.());
    //   } catch (e) {
    //     console.error('ZXing failed on generated barcode:', e);
    //   }
    // },
    openLoading(message = window.langs('lang.label_7f25932f')) {
      try {
        window.Swal.fire({
          title: window.langs('lang.label_cd4ca7a3'),
          html: `
        <div class="flex flex-col items-center space-y-4">
          <!-- Barcode animation -->
          <div class="relative w-40 h-12 overflow-hidden">
            <div class="absolute inset-0 flex space-x-1 animate-pulse">
              <div class="w-1 bg-black"></div>
              <div class="w-0.5 bg-black"></div>
              <div class="w-1 bg-black"></div>
              <div class="w-0.5 bg-black"></div>
              <div class="w-1 bg-black"></div>
              <div class="w-0.5 bg-black"></div>
              <div class="w-1 bg-black"></div>
              <div class="w-0.5 bg-black"></div>
              <div class="w-1 bg-black"></div>
              <div class="w-0.5 bg-black"></div>
              <div class="w-1 bg-black"></div>
            </div>
            <!-- scanning line -->
            <div class="absolute top-0 left-0 w-full h-0.5 bg-red-500 animate-scan"></div>
          </div>

          <!-- Message -->
          <div class="mt-2 text-sm text-gray-600">${message}</div>
        </div>
      `,
          allowOutsideClick: false,
          allowEscapeKey: false,
          showConfirmButton: false,
          customClass: {
            popup: 'rounded-xl shadow-lg p-6',
          },
          didOpen: () => {},
        });
      } catch (_) {}
    },

    updateLoading(message) {
      try {
        window.Swal.update({
          html: `
        <div class="flex flex-col items-center space-y-4">
          <div class="relative w-40 h-12 overflow-hidden">
            <div class="absolute inset-0 flex space-x-1 animate-pulse">
              <div class="w-1 bg-black"></div>
              <div class="w-0.5 bg-black"></div>
              <div class="w-1 bg-black"></div>
              <div class="w-0.5 bg-black"></div>
              <div class="w-1 bg-black"></div>
              <div class="w-0.5 bg-black"></div>
              <div class="w-1 bg-black"></div>
            </div>
            <div class="absolute top-0 left-0 w-full h-0.5 bg-red-500 animate-scan"></div>
          </div>
          <div class="mt-2 text-sm text-gray-600">${message}</div>
        </div>
      `,
        });
      } catch (_) {}
    },

    closeLoading() {
      try {
        window.Swal.close();
      } catch (_) {}
    },

    //To Here Barcode Codes
    // =========================
    // Date range (flatpickr)
    // =========================
    mountDateRangePicker() {
      const input = document.querySelector(this._rangeSel);
      if (!input || !window.flatpickr) return;

      const root = input.closest(this._rangeRootSel) || document;
      const fromEl = root.querySelector('input[name="date_from"]');
      const toEl = root.querySelector('input[name="date_to"]');
      const clearEl = root.querySelector('[data-clear-range]');

      const opts = {
        mode: 'range',
        static: true,
        allowInput: false,
        disableMobile: true,
        altInput: true,
        altFormat: 'Y/m/d',
        dateFormat: 'Y-m-d',
        // onReady removed - causes race condition, sync happens on line 2813 instead
        onChange: () => this._applyPickerToFilters(fromEl, toEl),
      };

      const ja = window.flatpickr?.l10ns?.ja;
      if (ja) opts.locale = ja;

      this._fp = window.flatpickr(input, opts);

      this._syncPickerFromFilters();

      // 初期の有効/無効状態を反映
      this._toggleRangePicker(!!this.filters.dateField);

      clearEl?.addEventListener('click', () => {
        this._fp?.clear();
        this._applyPickerToFilters(fromEl, toEl);
      });
    },

    // ▼ 追加：ピッカーの有効/無効を切り替えるユーティリティ
    _toggleRangePicker(enabled) {
      const input = document.querySelector(this._rangeSel);
      // flatpickrインスタンスが無い場合も考慮
      if (!input) return;

      // 物理的に入力不可に
      //input.disabled = !enabled;

      // 視覚的にもグレーアウト（任意）
      // input.classList.toggle('opacity-50', !enabled);
      // input.classList.toggle('cursor-not-allowed', !enabled);
    },

    _applyPickerToFilters(fromEl, toEl) {
      if (!this._fp) return;
      const dates = this._fp.selectedDates || [];
      const from = dates[0] ? window.flatpickr.formatDate(dates[0], this._isoFmt) : '';
      const to = dates[1] ? window.flatpickr.formatDate(dates[1], this._isoFmt) : '';

      // 1) mirror into global filters
      this.filters.dateFrom = from;
      this.filters.dateTo = to;

      // 2) mirror into hidden inputs (if you have them)
      const setVal = (el, v) => {
        if (!el) return;
        el.value = v || '';
        el.dispatchEvent(new Event('input', { bubbles: true }));
        el.dispatchEvent(new Event('change', { bubbles: true }));
      };
      setVal(fromEl, from);
      setVal(toEl, to);
    },

    _syncPickerFromFilters() {
      if (!this._fp) return;

      // prefer hidden inputs if they exist; else use window.$filters
      const root = document.querySelector(this._rangeRootSel) || document;
      const fromEl = root.querySelector('input[name="date_from"]');
      const toEl = root.querySelector('input[name="date_to"]');

      const from = (fromEl?.value || this.filters.dateFrom || '').trim();
      const to = (toEl?.value || this.filters.dateTo || '').trim();

      const ds = [];
      if (from) ds.push(new Date(from));
      if (to) ds.push(new Date(to));

      if (ds.length) {
        this._fp.setDate(ds, true); // updates UI and triggers onChange
      } else {
        // make sure filters/hidden reflect empty selection too
        this._applyPickerToFilters(fromEl, toEl);
      }
    },

    // --- fast option fetching (areas / groups / stores / categories) ---
    OPTION_ENDPOINTS: {
      areas: (t) => `/api/backend/${t}/store_areas`,
      groups: (t) => `/api/backend/${t}/stores_group`,
      stores: (t) => `/api/backend/${t}/stores`,
      categories: (t) => `/api/backend/${t}/categories`, // adjust if needed
    },
    _optCache: {}, // { kind: { map: {}, loaded: bool, at: ts } }
    _optAbort: {}, // { kind: AbortController }
    optLoading: { areas: false, groups: false, stores: false, categories: false },

    // call this in init() early for snappy UX
    async preloadOptions() {
      // fetch small page first for instant UI, then finish in background
      await Promise.allSettled([
        this.ensureOptionMap('areas', { pageSize: 100 }),
        this.ensureOptionMap('groups', { pageSize: 100 }),
        this.ensureOptionMap('stores', { pageSize: 100 }),
        this.ensureOptionMap('categories', { pageSize: 100 }),
      ]);

      // bind maps to the selects right away
      this.areas = this._optCache?.areas?.map || {};
      this.groups = this._optCache?.groups?.map || {};
      this.stores = this._optCache?.stores?.map || {};
      this.categories = this._optCache?.categories?.map || {};
      // finish fetching the rest without blocking
      this.finishAllOptionsInBackground();
    },

    // --- in finishAllOptionsInBackground(): safer logging with Proxies ---
    async finishAllOptionsInBackground() {
      ['areas', 'groups', 'stores', 'categories'].forEach((k) => {
        // Skip full pagination for categories if your API is flat
        const wantsFull = k !== 'categories';

        this.ensureOptionMap(k, { pageSize: 'all', completeAllPages: wantsFull, useLoader: false })
          .then(() => {
            // refresh live maps
            const map = { ...(this._optCache[k]?.map || {}) };
            if (k === 'areas') this.areas = map;
            if (k === 'groups') this.groups = map;
            if (k === 'stores') this.stores = map;
            if (k === 'categories') this.categories = map;

            // readable debug (avoid Proxy noise)
            // console.log('areas', { ...this.areas });
            // console.log('groups', { ...this.groups });
            // console.log('stores', { ...this.stores });
            // console.log('categories', { ...this.categories });
          })
          .catch(() => {});
      });
    },

    // 1) Key maps per kind
    ID_KEYS: {
      areas: ['store_area_id', 'area_id', 'id', 'value'],
      groups: ['store_group_id', 'stores_group_id', 'group_id', 'id', 'value'],
      stores: ['store_id', 'id', 'value'],
      categories: ['category_id', 'id', 'value'],
    },
    NAME_KEYS: {
      areas: ['store_area_name', 'area_name', 'name', 'label'],
      groups: ['group_name', 'store_group_name', 'stores_group_name', 'name', 'label'],
      stores: ['store_name', 'name', 'label'],
      categories: ['category_name', 'name', 'label'],
    },

    // 2) Utility to pick first existing key
    pickFirst(obj, keys) {
      for (const k of keys) {
        if (obj != null && obj[k] != null) return obj[k];
      }
      return undefined;
    },

    // 3) Robust rows extractor (handles paginated and flat)
    extractRows(kind, resData) {
      // common Laravel Resource shapes:
      // A) { status, data: { current_page, data: [...] } }
      // B) { status, data: [...] }
      // C) plain array or object
      let raw = resData?.data ?? resData;

      // if paginated: { current_page, data: [...] }
      if (raw && typeof raw === 'object' && Array.isArray(raw.data)) {
        return { rows: raw.data, last: raw.last_page ?? raw.meta?.last_page ?? 1 };
      }

      // if flat array
      if (Array.isArray(raw)) {
        return { rows: raw, last: 1 };
      }

      // if wrapped again: { data: { data: [...] } } (some APIs double-wrap)
      if (raw?.data && Array.isArray(raw.data?.data)) {
        return { rows: raw.data.data, last: raw.data.last_page ?? raw.data.meta?.last_page ?? 1 };
      }

      // final fallback
      return { rows: [], last: 1 };
    },

    /**
     * Ensure an option map is populated quickly.
     * - returns cached result if fresh
     * - first request grabs a small page
     * - optional full pagination via completeAllPages
     */
    // --- fix method/property scoping in ensureOptionMap() ---
    async ensureOptionMap(kind, { pageSize = 'all', completeAllPages = false, useLoader = true } = {}) {
      const tenantName = tenant.tenant_name;
      const urlFn = this.OPTION_ENDPOINTS[kind];
      if (!urlFn) return {};
      const url = urlFn(tenantName);

      const freshMs = 5 * 60 * 1000;
      const now = Date.now();
      if (this._optCache[kind]?.loaded && now - (this._optCache[kind].at || 0) < freshMs) {
        return this._optCache[kind].map;
      }

      try {
        this._optAbort[kind]?.abort();
      } catch {}
      const ctrl = new AbortController();
      this._optAbort[kind] = ctrl;
      if (useLoader) this.optLoading[kind] = true;

      try {
        let page = 1;
        let last = 1;
        const map = this._optCache[kind]?.map ? { ...this._optCache[kind].map } : {};

        const fetchPage = async (p) => {
          const res = await window.axios.get(url, {
            params: { page: p, per_page: pageSize },
            signal: ctrl.signal,
          });

          const extracted = this.extractRows(kind, res?.data);
          const rawRows = extracted.rows || [];
          last = extracted.last || 1;

          //  Top Level Categories
          const filteredRows =
            kind === 'categories'
              ? rawRows
                  .filter((r) => this.isTopLevelCategory(r))
                  .sort((a, b) => {
                    const aCd = a.category_cd;
                    const bCd = b.category_cd;

                    const aNum = Number(aCd);
                    const bNum = Number(bCd);

                    // Both numeric → compare as numbers
                    if (!isNaN(aNum) && !isNaN(bNum)) return aNum - bNum;

                    // Otherwise fallback to string comparison
                    return String(aCd).localeCompare(String(bCd), 'en', { numeric: true });
                  })
              : rawRows;

          for (const r of filteredRows) {
            const id = this.pickFirst(r, this.ID_KEYS[kind] || []);
            const nameVal = this.pickFirst(r, this.NAME_KEYS[kind] || []);
            const name = nameVal != null ? String(nameVal) : '';
            if (id != null && name) {
              map[id] = name;
            }
          }
        };

        await fetchPage(page);

        // save partial for snappy UI
        this._optCache[kind] = { map, loaded: true, at: now };

        // only paginate when it makes sense (skip for categories)
        const wantsPagination = kind !== 'categories' && completeAllPages;
        if (wantsPagination && last > 1) {
          const tasks = [];
          for (let p = 2; p <= last; p++) tasks.push(fetchPage(p));
          await Promise.allSettled(tasks);
          this._optCache[kind] = { map, loaded: true, at: Date.now() };
        }

        return this._optCache[kind].map;
      } catch (e) {
        if (e?.name !== 'CanceledError' && e?.message !== 'canceled') {
          console.error(`Failed to load ${kind}:`, e);
        }
        return this._optCache[kind]?.map || {};
      } finally {
        if (useLoader) this.optLoading[kind] = false;
      }
    },

    /* === Export modal: isolated state & helpers === */
    isExportModalOpen: false,
    exportLoading: false, // you can reuse your existing exportLoading if you prefer
    exportForm: {
      status_ids: [],
      area_ids: [],
      group_ids: [],
      store_ids: [],
      category_ids: [],
    },
    exportFilters: {
      dateField: '',
      dateFrom: '',
      dateTo: '',
      areaIds: [],
      groupIds: [],
      storeIds: [],
      categoryIds: [],
      keyword: '',
      statusId: '',
      statusIds: [],
    },

    exportRangeSel: '.datepicker-export',
    exportRangeRootSel: '[data-range-export]',
    exportIsoFmt: 'Y-m-d',
    _exportFp: null,
    defaultExportFilters() {
      return {
        dateField: 'created_at',
        dateFrom: '',
        dateTo: '',
        areaIds: [],
        groupIds: [],
        storeIds: [],
        categoryIds: [],
        keyword: '',
        statusId: '',
        statusIds: [],
      };
    },

    initialExportState: '',

    get hasExportFiltersChanged() {
      if (!this.isExportModalOpen) return false;
      const currentState = JSON.stringify({ f: this.exportFilters, m: this.exportForm });
      return this.initialExportState && currentState !== this.initialExportState;
    },

    openExportModal() {
      // Copy active filters from the main list
      this.exportFilters = JSON.parse(JSON.stringify(this.filters));

      // Copy active form multi-select fields (list search uses filters for area/group/store/category)
      this.exportForm = {
        status_ids: Array.isArray(this.form.status_id)
          ? [...this.form.status_id]
          : this.form.status_id
            ? [this.form.status_id]
            : [],
        area_ids: Array.isArray(this.filters.areaIds) ? [...this.filters.areaIds] : [],
        group_ids: Array.isArray(this.filters.groupIds) ? [...this.filters.groupIds] : [],
        store_ids: Array.isArray(this.filters.storeIds) ? [...this.filters.storeIds] : [],
        category_ids: Array.isArray(this.filters.categoryIds) ? [...this.filters.categoryIds] : [],
      };

      // Set exportFilters.statusIds from exportForm.status_ids to perfectly match what the watcher will do
      this.exportFilters.statusIds = [...this.exportForm.status_ids];
      this.exportFilters.statusId = this.exportFilters.statusIds.length ? this.exportFilters.statusIds[0] : '';

      this.initialExportState = JSON.stringify({ f: this.exportFilters, m: this.exportForm });

      this.isExportModalOpen = true;
      this.$nextTick(() => {
        this.mountExportDateRangePicker();
        // Force the datepicker inputs to update visually if dates exist
        if (this._exportFp && (this.exportFilters.dateFrom || this.exportFilters.dateTo)) {
          this._syncExportPickerFromFilters();
        }
      });
    },

    resetExportModal() {
      this.isExportModalOpen = false;
      this.exportFilters = this.defaultExportFilters();
      this.exportForm = { status_ids: [], area_ids: [], group_ids: [], store_ids: [], category_ids: [] };
      try {
        document.querySelectorAll(this.exportRangeSel).forEach((el) => el._flatpickr?.clear());
      } catch {}
    },

    buildExportPayload() {
      const f = this.exportFilters;
      const clean = {};
      if (f.dateField) {
        clean.dateField = f.dateField;
        if (f.dateFrom) clean.dateFrom = f.dateFrom;
        if (f.dateTo) clean.dateTo = f.dateTo;
      }
      if (f.areaIds?.length) clean.areaIds = f.areaIds;
      if (f.groupIds?.length) clean.groupIds = f.groupIds;
      if (f.storeIds?.length) clean.storeIds = f.storeIds;
      if (f.categoryIds?.length) clean.categoryIds = f.categoryIds;
      if (f.statusId) clean.statusId = f.statusId;
      if (f.statusIds?.length) clean.statusIds = f.statusIds;
      if (f.keyword) clean.keyword = f.keyword;
      return clean;
    },
    appendFiltersToParams(params, rootKey, obj) {
      Object.entries(obj || {}).forEach(([key, val]) => {
        const base = `${rootKey}[${key}]`;
        if (Array.isArray(val)) {
          val.forEach((v) => params.append(`${base}[]`, v));
        } else if (val != null && typeof val === 'object') {
          // (optional) support deeper nesting: filters[a][b]=...
          Object.entries(val).forEach(([k2, v2]) => {
            if (Array.isArray(v2)) {
              v2.forEach((x) => params.append(`${base}[${k2}][]`, x));
            } else if (v2 != null && typeof v2 === 'object') {
              // add recursion if you actually have deeper structures
              params.append(`${base}[${k2}]`, JSON.stringify(v2));
            } else if (v2 !== '' && v2 != null) {
              params.append(`${base}[${k2}]`, v2);
            }
          });
        } else if (val !== '' && val != null) {
          params.append(base, val);
        }
      });
    },

    async confirmExport() {
      try {
        if (this.exportLoading) return;

        // Check if all rejected status is selected
        const rejectedIds = window.order_status_all_rejected_ids || [];
        const statusIds = this.exportFilters?.statusIds || [];
        const singleStatusId = this.exportFilters?.statusId;

        const isRejectedSelected =
          (singleStatusId && rejectedIds.includes(Number(singleStatusId))) ||
          statusIds.some((id) => rejectedIds.includes(Number(id)));

        if (isRejectedSelected) {
          window.Swal?.fire?.({
            icon: 'warning',
            title: window.Lang?.error_title || window.langs?.('lang.error_title') || 'エラー',
            text:
              window.langs?.('lang.export_not_allowed_for_rejected') ||
              '全却下のステータスが選択されているためエクスポートできません。',
          });
          return;
        }

        this.exportLoading = true;

        const tenantName = tenant.tenant_name;

        // Build your query (include export filters if your API supports them)
        const params = new URLSearchParams({
          orders_sheet: this.ordersSheetName || window.langs('lang.label_3847e800'),
          summary_sheet: this.summarySheetName || window.langs('lang.label_7f1b21a5'),
          // backend expects productSheetName (camelCase); keep product_sheet for backward compatibility
          productSheetName: this.productSheetName || window.langs('lang.label_bf80f697'),
          product_sheet: this.productSheetName || window.langs('lang.label_bf80f697'),
        });

        // If your backend accepts a JSON "filters" param, add it here:
        const exportFilters = this.buildExportPayload();
        if (exportFilters && Object.keys(exportFilters).length) {
          this.appendFiltersToParams(params, 'filters', exportFilters);
        }

        const url = `/api/backend/${tenantName}/order/export?` + params.toString();
        const res = await window.axios.get(url, {
          responseType: 'blob',
          timeout: 180000,
        });

        const header = res.headers['content-disposition'] || '';
        const match = /filename\*=UTF-8''([^;]+)|filename="?([^"]+)"?/i.exec(header);
        const rawName = decodeURIComponent(
          match?.[1] || match?.[2] || `orders_${tenantName}_${new Date().toISOString().replace(/[:.]/g, '-')}.xlsx`,
        );

        const blob = new Blob([res.data], {
          type: 'application/vnd.ms-excel.sheet.macroEnabled.12',
        });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = rawName;
        document.body.appendChild(link);
        link.click();
        URL.revokeObjectURL(link.href);
        link.remove();

        // close & reset modal after success
        this.resetExportModal();
      } catch (error) {
        const msg =
          error?.response?.data?.message ||
          error?.message ||
          window.Lang?.unexpected_error ||
          window.langs('lang.label_17768e07');
        let finalMsg = msg;
        if (error?.code === 'ECONNABORTED' || error?.message?.includes('timeout')) {
          finalMsg = window.langs('export.text_060');
        }
        window.Swal?.fire?.({
          icon: 'error',
          title: window.Lang?.error_title || window.langs('lang.error_title'),
          text: finalMsg,
        });
        console.error('Export error:', error);
      } finally {
        this.exportLoading = false;
      }
    },

    /* ---------- Export datepicker (isolated) ---------- */
    mountExportDateRangePicker() {
      const input = document.querySelector(this.exportRangeSel);
      if (!input || !window.flatpickr) return;

      const root = input.closest(this.exportRangeRootSel) || document;
      const fromEl = root.querySelector('input[name="export_date_from"]');
      const toEl = root.querySelector('input[name="export_date_to"]');

      // Reuse existing flatpickr to avoid recreating it
      if (input._flatpickr) {
        this._exportFp = input._flatpickr;
        this._syncExportPickerFromFilters();
        this._toggleExportRangePicker(!!this.exportFilters.dateField);
        return;
      }

      const opts = {
        mode: 'range',
        static: true,
        allowInput: false,
        disableMobile: true,
        altInput: true,
        altFormat: 'Y/m/d',
        dateFormat: 'Y-m-d',
        onReady: () => this._syncExportPickerFromFilters(),
        onChange: () => this._applyExportPickerToFilters(fromEl, toEl),
      };

      const ja = window.flatpickr?.l10ns?.ja;
      if (ja) opts.locale = ja;

      this._exportFp = window.flatpickr(input, opts);
      this._syncExportPickerFromFilters();
      this._toggleExportRangePicker(!!this.exportFilters.dateField);
    },

    _toggleExportRangePicker(enabled) {
      const input = document.querySelector(this.exportRangeSel);
      if (!input) return;
      // You can visually disable if you want:
      // input.classList.toggle('opacity-50', !enabled);
      // input.classList.toggle('cursor-not-allowed', !enabled);
    },

    _applyExportPickerToFilters(fromEl, toEl) {
      if (!this._exportFp) return;
      const dates = this._exportFp.selectedDates || [];
      const from = dates[0] ? window.flatpickr.formatDate(dates[0], this.exportIsoFmt) : '';
      const to = dates[1] ? window.flatpickr.formatDate(dates[1], this.exportIsoFmt) : '';
      this.exportFilters.dateFrom = from;
      this.exportFilters.dateTo = to;

      const setVal = (el, v) => {
        if (!el) return;
        el.value = v || '';
        el.dispatchEvent(new Event('input', { bubbles: true }));
        el.dispatchEvent(new Event('change', { bubbles: true }));
      };
      setVal(fromEl, from);
      setVal(toEl, to);
    },

    _syncExportPickerFromFilters() {
      if (!this._exportFp) return;

      const root = document.querySelector(this.exportRangeRootSel) || document;
      // We explicitly read this.exportFilters since fromEl.value may be stale depending on Alpine DOM sync
      const from = (this.exportFilters.dateFrom || '').trim();
      const to = (this.exportFilters.dateTo || '').trim();

      const fromEl = root.querySelector('input[name="export_date_from"]');
      const toEl = root.querySelector('input[name="export_date_to"]');

      const ds = [];
      if (from) ds.push(from);
      if (to) ds.push(to);

      if (ds.length) {
        this._exportFp.setDate(ds, true);
      } else {
        // Clear picker visually
        this._exportFp.clear();
      }
    },

    /* watchers only for export modal */
    initExportWatchersOnce: false,
    ensureExportWatchers() {
      if (this.initExportWatchersOnce) return;
      this.initExportWatchersOnce = true;

      this.$watch('exportFilters.dateField', (v) => {
        this._toggleExportRangePicker(!!v);
        if (!v) {
          this.exportFilters.dateFrom = '';
          this.exportFilters.dateTo = '';
          try {
            const input = document.querySelector(this.exportRangeSel);
            input?._flatpickr?.clear();
          } catch {}
        }
      });
      this.$watch('exportForm.area_ids', (v) => (this.exportFilters.areaIds = Array.isArray(v) ? v : []));
      this.$watch('exportForm.group_ids', (v) => (this.exportFilters.groupIds = Array.isArray(v) ? v : []));
      this.$watch('exportForm.store_ids', (v) => (this.exportFilters.storeIds = Array.isArray(v) ? v : []));
      this.$watch('exportForm.category_ids', (v) => (this.exportFilters.categoryIds = Array.isArray(v) ? v : []));
      this.$watch('exportForm.status_ids', (v) => {
        const ids = Array.isArray(v) ? v : [];
        this.exportFilters.statusIds = ids;
        // keep single statusId in sync (backend supports both)
        this.exportFilters.statusId = ids.length ? ids[0] : '';
      });
    },
    // 大カテゴリ判定（親が無いものを true）
    // ※ いくつかの親キーに対応して安全側で判定します
    // Treat value as empty when null/undefined/''/0
    isEmpty(v) {
      return v == null || v === '' || v === 0 || v === '0';
    },
    toNum(v) {
      const n = Number(v);
      return Number.isFinite(n) ? n : null;
    },
    isTopLevelCategory(row) {
      if (!row || typeof row !== 'object') return false;

      const selfId = this.toNum(row.category_id ?? row.id);

      // 1) If the row itself declares a parent, it's NOT top-level.
      if (!this.isEmpty(row.parent_category_id)) return false;

      // 2) If relations exist, check for any active relation that gives us a parent.
      const rels = Array.isArray(row.relations) ? row.relations : [];
      for (const rel of rels) {
        if (rel?.del_flag) continue;

        // Two common shapes:
        // A) { category_id: <this>, parent_category_id: <P>, child_category_id: null }
        if (this.toNum(rel.category_id) === selfId && !this.isEmpty(rel.parent_category_id)) {
          return false;
        }
        // B) { child_category_id: <this>, parent_category_id: <P> }  (some APIs link child explicitly)
        if (this.toNum(rel.child_category_id) === selfId && !this.isEmpty(rel.parent_category_id)) {
          return false;
        }
      }

      // If we never found a parent, it's top-level.
      return true;
    },
    // --- ADD: dynamic_product compatibility aliases ---
    // rows for dynamic_product
    get products() {
      var data = Array.isArray(this.supplierItems) ? this.supplierItems : [];
      return data;
    },

    // columns for dynamic_product
    get allColumns() {
      //this.prepareColumns();
      var data =
        Array.isArray(this.viewColumns) && this.viewColumns.length
          ? this.viewColumns
          : Array.isArray(this.productColumns)
            ? this.productColumns
            : [];
      // prefer prepared columns; fallback to raw productColumns
      return data;
    },
    get tableLoading() {
      // dynamic_product expects "tableLoading"; reuse your detail spinner
      return !!this.detailLoading;
    },
    // --- ADD: cell helpers borrowed from your product table logic ---
    unproxy(v) {
      try {
        if (window.Alpine?.raw) return Alpine.raw(v);
      } catch (_) {}
      return v;
    },

    toArr(v) {
      v = this.unproxy(v);
      if (Array.isArray(v)) return v;
      if (v == null) return [];
      return [v];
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

      // Step 1: Check OrderHasProduct snapshot fields first (e.g., product_name, supplier_name)
      // Step 2: If not found, fall back to product relation (e.g., product.product_name)
      // This implements the 2-step lookup pattern for product-related fields
      const pick = (obj, path) => {
        // For snapshot fields (no dots), try direct access
        if (!path || !path.includes('.')) {
          const direct = this.getByPath(obj, path);
          if (direct != null) return direct;
        }

        // For "product.*" patterns, first try snapshot field (Step 1)
        if (path && path.startsWith('product.')) {
          const snapshotField = path.substring('product.'.length);
          const snapshot = this.getByPath(obj, snapshotField);
          if (snapshot != null) return snapshot;
        }

        // Fall back to the full path via relation (Step 2)
        return this.getByPath(obj, path);
      };

      // read base safely
      let base = undefined;
      try {
        base = col.field ? pick(row, col.field) : undefined;
      } catch (_) {
        base = undefined;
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
        if (
          (v === undefined || v === null || v === '') &&
          valueKey === 'supplier.supplier_name' &&
          match?.supplier_name != null &&
          match.supplier_name !== ''
        ) {
          v = match.supplier_name;
        }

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

      // --- calculate subtotal = quantity × price on the matched line
      if (type === 'first-match-by-id:calc-subtotal' || type === 'calc-subtotal-with-tax') {
        const lines = this.getOrderLines?.() || [];
        const qtyKey = col.qtyField || col.qtyKey || 'quantity';
        const priceKey = col.priceField || col.priceKey || 'price';

        // Use pick() for snapshot field priority
        const currentId = Number(
          pick(row, 'product_product_id') ?? pick(row, 'product.product_id') ?? pick(row, 'product_id') ?? row?.id,
        );

        if (!currentId || !Array.isArray(lines)) {
          const fmt = col.format || 'currency';
          return this.formatValue(fmt, 0);
        }

        const match = lines.find(
          (ln) => Number(pick(ln, 'product_product_id') ?? pick(ln, 'product.product_id')) === currentId,
        );
        if (!match) {
          const fmt = col.format || 'currency';
          return this.formatValue(fmt, 0);
        }

        const q = Number(pick(match, qtyKey) ?? 0);
        const p = Number(pick(match, priceKey) ?? 0);
        const subtotal = q * p;

        // Optional format switch; default currency
        const fmt = col.format || 'currency';
        return this.formatValue(fmt, subtotal);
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

    formatValue(fmt, v) {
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
          return v == null ? '' : String(v);
      }
    },
    // --- helpers ---
    timesFor(deliveryId) {
      return this.deliveriesMap?.[String(deliveryId)] ?? [];
    },
    costFor(deliveryId, timeId) {
      const t = this.timesFor(deliveryId).find((x) => String(x.delivery_time_id) === String(timeId));
      return t ? t.delivery_time_cost : null;
    },
    // Reset the selected time when carrier changes (per row object)
    onCarrierChange(row) {
      row.delivery_time_id = '';
    },
    calcTotalWithDelivery() {
      const base = Number(this.selectedOrder?.filtered_amount ?? 0);

      // Sum all selected delivery time costs
      let deliveryCost = 0;
      (this.supplierItems || []).forEach((row) => {
        const times = this.timesFor?.(row.delivery_id) || [];
        const t = times.find((tt) => String(tt.delivery_time_id) === String(row.delivery_time_id));
        if (t) deliveryCost += Number(t.delivery_time_cost || 0);
      });

      return base + deliveryCost;
    },
    // =========================
    // Approval modal: close + reset
    // =========================
    resetApprovalModalState() {
      // core
      this.dialogMode = null;
      this.selectedOrder = null;
      this.user_type = '';
      this.process_type = '';

      // remark + reject reasons
      this.remark = '';
      this.selectedRejectReasons = [];
      this.otherReasonText = '';

      // manager/hq order decision
      this.orderDecision = null;

      // supplier / item-level
      this.supplierItems = [];
      this.product_select_fields = [];
      this.stepApproveValue = null;
      this.stepRejectValue = null;

      // bulk fields
      this.bulkConfirmedDate = '';
      this.bulkDeliveryId = '';
      this.bulkSlipId = '';

      // (optional) if you also want to reset these when closing approval modal:
      // this.hasRejectSelection = false; // (getter, so ignore)
    },

    closeApprovalModal() {
      // close flags first
      this.isApproveDialogOpen = false;
      this.isRejectDialogOpen = false;
      this.isHeadquarterApproveDialogOpen = false;
      this.isHeadquarterRejectDialogOpen = false;

      // then reset state
      this.resetApprovalModalState();
    },
  };
}
