import '../bootstrap';
import createOrderListRules from './order-request-rules';
export function init() {
  // Your initialization logic if needed
}
// Config from Blade (same idea – adjust if your dynamic_form view uses different globals)

export default function dynamic_form_data_list() {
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
  const orderRules = createOrderListRules(cfg);
  return {
    // =========================
    // Base state
    // =========================
    activeModal: 'global_loading',
    searchKeyword: '',
    loading: true,
    last_page: 1,
    last_page_paginate: 1,
    per_page: 0,
    current_page: 1,
    form_orders: [],
    activeTab: Array.isArray(window.order_selected_status_id)
      ? window.order_selected_status_id
      : [window.order_selected_status_id ?? []],

    // 詳細モーダル
    isDetailOpen: false,
    detailLoading: false,
    detailError: null,
    detailRecord: null,
    detailInitial: null,
    detailTab: 'details',
    detailOrder: null,
    record: null,

    user_type: null,
    process_type: null,

    selectedOrder: null,
    selectedStatusId: null,

    // ステータス一覧
    statuses: [],
    availableStatuses: [],

    // Export 全体フラグ
    exportLoading: false,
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

    // 検索フィルタ
    filters: {
      dateField: 'order_date',
      dateFrom: '',
      dateTo: '',
      keyword: '',
      statusId: [],
      statusIds: [],
      requestNo: '',
      requester: '',
    },

    // 一覧フォーム用
    form: {
      status_id: [],
      status_ids: [],
      keyword: '',
      request_status_id: null,
      comment: '',
    },
    haveSupplierData: false,
    suppliers: [],
    isSupplier: false,
    real_delivery_date: null,

    // =========================
    // 承認／却下モーダル用の状態
    // =========================
    dialogMode: 'approve', // 'approve' or 'reject'
    isApproveDialogOpen: false,
    isRejectDialogOpen: false,
    stepApproveValue: null,
    stepRejectValue: null,

    // 商品テーブル用（DynamicForm では空配列のままでもOK）
    supplierItems: [],
    product_select_fields: [],

    // 却下理由リスト
    rejectReasons: [
      window.langs('lang.label_fab446a6'),
      window.langs('lang.label_cc0230e6'),
      window.langs('lang.label_b54808bd'),
      window.langs('lang.label_9cbe1811'),
      window.langs('lang.label_01bd91a3'),
      window.langs('lang.label_02e915b7'),
    ],
    selectedRejectReasons: [],
    supplier_id: '',
    otherReasonText: '',
    remark: '',
    status_name: '',
    // =========================
    // Date range (search)
    // =========================
    _fp: null, // flatpickr instance
    _rangeSel: '.datepicker',
    _rangeRootSel: '[data-range]',
    _isoFmt: 'Y-m-d',

    // =========================
    // Download modal
    // =========================
    isDownloadModalOpen: false,
    isDownloadListOpen: false,
    isDownloading: false,
    downloadProgress: 0,
    downloadLoadedBytes: 0,
    downloadTotalBytes: 0,
    downloadFilename: '',
    downloadUrl: '',
    downloadAbortController: null,

    // =========================
    // Export modal
    // =========================
    isExportModalOpen: false,
    exportFilters: {
      dateField: 'order_date',
      dateFrom: '',
      dateTo: '',
      keyword: '',
      statusId: '',
      statusIds: [],
      requestNo: '',
      requester: '',
    },
    exportForm: {
      status_ids: [],
      area_ids: [],
      group_ids: [],
      store_ids: [],
      category_ids: [],
    },
    exportRangeSel: '.datepicker-export',
    exportRangeRootSel: '[data-range-export]',
    exportIsoFmt: 'Y-m-d',
    _exportFp: null,
    initExportWatchersOnce: false,

    // =========================
    // Barcode reader state
    // =========================
    // (特別な state は不要。$refs.barcodePicker を参照)

    // =========================
    // Simple helpers
    // =========================
    fmtYen(v) {
      return window.formatYen(v);
    },
    fmtDate(v) {
      return v ? String(v).replace(' 00:00:00', '') : '';
    },
    fmtBool(v) {
      return v ? window.langs('lang.yes') : window.langs('lang.no');
    },
    fmtDateTime(v) {
      if (!v) return '';
      const d = new Date(String(v).replace(' ', 'T'));
      return isNaN(d.getTime()) ? String(v) : d.toLocaleString('ja-JP');
    },
    fmtCurrency(v) {
      return window.fmtCurrency(v, true);
    },
    isEmpty(v) {
      return v == null || v === '' || v === 0 || v === '0';
    },
    toNum(v) {
      const n = Number(v);
      return Number.isFinite(n) ? n : null;
    },
    unproxy(v) {
      // 必要ならここで Proxy 解除ロジックを入れる
      return v;
    },
    toArr(v) {
      v = this.unproxy(v);
      if (Array.isArray(v)) return v;
      if (v == null) return [];
      return [v];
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

    enumMap(enumName) {
      const m = enumName && window?.[enumName];
      return m && typeof m === 'object' ? m : {};
    },
    enumLabel(enumName, value) {
      if (value == null || value === '') return value;
      const map = this.enumMap(enumName);
      if (Object.prototype.hasOwnProperty.call(map, value)) return map[value];
      return value;
    },

    coerceInt(v) {
      const n = Number(v);
      return Number.isFinite(n) ? n : null;
    },
    toIntArray(v) {
      if (Array.isArray(v)) return v.map(this.coerceInt).filter((x) => x != null);
      const n = this.coerceInt(v);
      return n == null ? [] : [n];
    },

    todayIso() {
      const d = new Date();
      const y = d.getFullYear();
      const m = String(d.getMonth() + 1).padStart(2, '0');
      const day = String(d.getDate()).padStart(2, '0');
      return `${y}-${m}-${day}`;
    },

    defaultFilters() {
      return {
        dateField: 'order_date',
        dateFrom: '',
        dateTo: '',
        keyword: '',
        statusId: '',
        statusIds: [],
        requestNo: '',
        requester: '',
      };
    },
    defaultExportFilters() {
      return {
        dateField: 'order_date',
        dateFrom: '',
        dateTo: '',
        keyword: '',
        statusId: '',
        statusIds: [],
        requestNo: '',
        requester: '',
      };
    },
    _debTimer: null,
    debouncedLoadOrders(page = 1, wait = 300) {
      clearTimeout(this._debTimer);
      this._debTimer = setTimeout(() => {
        // always reset to first page when filters change
        this.loadOrders(page);
      }, wait);
    },
    _watchReady: false,
    _ignoreWatch: false,
    _inited: false,
    _sortNums(arr) {
      return (Array.isArray(arr) ? arr : [])
        .map((v) => Number(v))
        .filter((n) => Number.isFinite(n))
        .sort((a, b) => a - b);
    },

    _filtersSig() {
      const f = this.filters || {};
      return JSON.stringify({
        dateField: f.dateField || '',
        dateFrom: f.dateFrom || '',
        dateTo: f.dateTo || '',
        keyword: (f.keyword || '').trim(),
        requestNo: (f.requestNo || '').trim(),
        requester: (f.requester || '').trim(),
        statusId: f.statusId ?? '',
        statusIds: this._sortNums(f.statusIds), // ✅ stable
      });
    },
    // =========================
    // Auto refresh enhancements
    // =========================
    _visibilityHandler: null,

    _bindVisibilityWatcher() {
      this._unbindVisibilityWatcher();

      this._visibilityHandler = () => {
        // Pause when hidden to reduce noise
        if (document.hidden) {
          this._stopAutoRefresh();
          return;
        }
        this.loadOrders(this.current_page || 1, { silent: true, force: true });
        // Resume and do one immediate silent refresh when user comes back
        this._startAutoRefresh();
      };

      document.addEventListener('visibilitychange', this._visibilityHandler, { passive: true });
    },

    _unbindVisibilityWatcher() {
      if (this._visibilityHandler) {
        document.removeEventListener('visibilitychange', this._visibilityHandler);
        this._visibilityHandler = null;
      }
    },
    _isUserTyping() {
      const ae = document.activeElement;
      if (!ae) return false;
      const tag = ae.tagName;
      if (tag === 'INPUT' || tag === 'TEXTAREA') return true;
      if (ae.isContentEditable) return true;
      return false;
    },

    // =========================
    // Init
    // =========================
    async init() {
      // prevent double init
      if (this._inited) return;
      this._inited = true;
      this._syncTabStateFromFilters();
      this._watchReady = true;
      this.loading = true;
      this.loadingMessage = window.langs('lang.label_885e0e53');
      this.showProgress = true;
      this.loadingProgress = 0;

      this.activeModal = 'global_loading';
      this.loadingStartTime = Date.now();
      this.loadingTimer = setInterval(() => {
        this.loadingTime = Math.floor((Date.now() - this.loadingStartTime) / 1000);
      }, 1000);

      try {
        const urlKeys = this.parseStatusKeyParams();
        let ids = [];

        if (urlKeys.length) {
          ids = urlKeys
            .map((raw) => {
              const m = String(raw).match(/^status_(\d+)$/i);
              const n = m ? parseInt(m[1], 10) : parseInt(raw, 10);
              return Number.isFinite(n) ? n : null;
            })
            .filter((n) => n != null && n !== 0); // ← ignore 0 as “no filter”
        }

        // ---- apply result to state ----
        if (ids.length) {
          // scalar for backend
          this.filters.statusId = ids[0];

          // array for multi-select and tabs
          this.filters.statusIds = [...ids];
          this.activeTab = [...ids];
        } else {
          // no filter
          this.filters.statusId = '';
          this.filters.statusIds = [];
        }
        const taskNames = [
          window.langs('lang.label_5c9796de'),
          window.langs('lang.col_status'),
          window.langs('lang.label_4785757b'),
        ];
        const totalTasks = taskNames.length;
        let completedTasks = 0;

        const updateProgress = (taskIndex) => {
          completedTasks++;
          this.loadingMessage = `${taskNames[taskIndex]}${window.langs('lang.loaded_progress')} (${completedTasks}/${totalTasks})`;
          this.loadingProgress = Math.floor((completedTasks / totalTasks) * 70);
        };

        const results = await Promise.allSettled([
          this.loadOrders(1).then(() => updateProgress(0)),
          this.loadStatuses().then(() => updateProgress(1)),
          this.loadSuppliers().then(() => updateProgress(2)),
        ]);

        results.forEach((r, i) => {
          if (r.status === 'rejected') {
            console.error(`タスク ${i} (${taskNames[i]})が失敗しました:`, r.reason);
          }
        });

        const allSucceeded = results.every((r) => r.status === 'fulfilled');

        this.loadingMessage = window.langs('lang.label_7ddef8fc');
        this.loadingProgress = 75;

        this.loadingMessage = window.langs('lang.label_0530967c');
        this.loadingProgress = 85;

        this.$nextTick(() => {
          this.mountDateRangePicker();
          this._toggleRangePicker(!!this.filters.dateField);
        });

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

        this.ensureExportWatchers();

        const elapsedTime = Date.now() - (this.loadingStartTime || Date.now());
        const remainingTime = Math.max(0, 800 - elapsedTime);
        if (remainingTime > 0) {
          await new Promise((resolve) => setTimeout(resolve, remainingTime));
        }
        this._startAutoRefresh();
        this._bindVisibilityWatcher();
        this.$watch(
          () => this._filtersSig(),
          () => {
            if (!this._watchReady) return;
            if (this._ignoreWatch) return;
            this.debouncedLoadOrders(1, 350);
          },
        );

        this.loadingProgress = 100;
        this.loadingMessage = window.langs('lang.label_ed58f73f');
        await new Promise((resolve) => setTimeout(resolve, 200));

        this.activeModal = allSucceeded ? null : 'global_error';
      } catch (error) {
        console.error(window.langs('lang.label_4ee9ea45'), error);
        this.activeModal = 'global_error';
      } finally {
        clearInterval(this.loadingTimer);
        this.loading = false;
        this.loadingTime = 0;

        setTimeout(() => {
          this.showProgress = false;
          this.loadingProgress = 0;
        }, 300);
      }
    },

    // =========================
    // Tabs & filters
    // =========================
    selectTab(id) {
      id = Number(id);
      if (!Number.isFinite(id)) return;

      if (this.activeTab.includes(id)) {
        this.activeTab = this.activeTab.filter((x) => x !== id);

        this.form.status_id = null;
        this.form.status_ids = [...this.activeTab];

        this.filters.statusId = '';
        this.filters.statusIds = [...this.activeTab];

        this.loadOrders(1, { force: true });
        return;
      }

      this.activeTab = [id];

      this.form.status_id = id;
      this.form.status_ids = [id];

      this.filters.statusId = id;
      this.filters.statusIds = [id];

      this.loadOrders(1);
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

      // Date
      const df = f.dateField || 'order_date';
      if (f.dateFrom || f.dateTo) {
        clean.dateField = df;
        if (f.dateFrom) clean.dateFrom = f.dateFrom;
        if (f.dateTo) clean.dateTo = f.dateTo;
      }

      // Status
      const statusIds = this.toIntArray(f.statusIds);
      let statusId = null;

      if (f.statusId != null && f.statusId !== '') statusId = this.coerceInt(f.statusId);
      else if (statusIds.length) statusId = statusIds[0];

      if (statusId != null) clean.statusId = statusId;
      if (statusIds.length) clean.statusIds = statusIds;

      // Keyword etc
      if (f.keyword) clean.keyword = f.keyword;
      if (f.requestNo) clean.requestNo = f.requestNo;
      if (f.requester) clean.requester = f.requester;

      return clean;
    },
    _syncTabStateFromFilters() {
      const statusIds = this._sortNums(this.filters?.statusIds);
      this._ignoreWatch = true;
      try {
        this.activeTab = [...statusIds];
        this.form.status_id = statusIds[0] ?? null;
        this.form.status_ids = [...statusIds];
        this.filters.statusId = statusIds[0] ?? '';
      } finally {
        queueMicrotask(() => (this._ignoreWatch = false));
      }
    },

    // =========================
    // Load orders (FAST)
    // =========================
    _ordersAbort: null,
    _ordersReqId: 0,
    _lastOrdersKey: '',
    _autoRefreshTimer: null,
    _autoRefreshEveryMs: 10 * 60 * 1000, // 10 minutes

    ordersLoading: false, // separate from global loading if you want

    _buildOrdersKey(page, filters) {
      // stable key for "same request" detection
      return JSON.stringify({ page, filters });
    },

    // =========================
    // Global loading helpers (non-barcode)
    // =========================
    showGlobalLoading(messageKey = 'lang.label_885e0e53') {
      this.loadingMessage = window.langs(messageKey);
      this.activeModal = 'global_loading';
      this.loading = true;
      this.showProgress = false;
    },
    hideGlobalLoading() {
      // do not interfere if some other flow re-used global loading
      this.loading = false;
      this.activeModal = null;
      this.showProgress = false;
      this.loadingProgress = 0;
    },

    async searchWithLoading() {
      try {
        this.showGlobalLoading('lang.label_885e0e53'); // 検索中...
        // always start from first page when pressing search
        await this.loadOrders(1, { force: true });
      } finally {
        this.hideGlobalLoading();
      }
    },

    async loadOrders(page = 1, { silent = false, force = false } = {}) {
      const tenantName = tenant?.tenant_name;

      // build filters ONCE (it mutates some state)
      const filters = this.buildFilterPayload();
      const key = this._buildOrdersKey(page, filters);

      // if nothing changed, skip
      if (!force && key === this._lastOrdersKey) return;

      // abort previous request
      try {
        this._ordersAbort?.abort?.();
      } catch {}
      this._ordersAbort = new AbortController();

      const reqId = ++this._ordersReqId;
      this._lastOrdersKey = key;

      // avoid UI flicker: do NOT blank list
      if (!silent) {
        this.ordersLoading = true;
      }

      try {
        const params = { page, filters };

        const res = await window.axios.get(`/api/backend/${tenantName}/dynamic_form_request`, {
          params,
          signal: this._ordersAbort.signal,
        });

        // if a newer request finished first, ignore this response
        if (reqId !== this._ordersReqId) return;

        const d = res?.data?.data ?? {};
        const list = d?.data ?? [];

        this.form_orders = list;
        this.current_page = d.current_page ?? page;
        this.last_page = d.last_page ?? 1;
        this.last_page_paginate = d.last_page ?? 1;

        this.pagination = {
          current_page: d.current_page,
          last_page_paginate: d.last_page,
          from: d.from,
          to: d.to,
          total: d.total,
        };

        // keep URL clean (same as your logic)
        const url = new URL(window.location.href);
        url.searchParams.delete('status_key');
        window.history.replaceState({}, '', url.pathname);
      } catch (error) {
        // ignore abort errors
        if (error?.name === 'CanceledError' || error?.code === 'ERR_CANCELED') return;

        if (error?.response?.status === 422) {
          const errors = error.response.data.formattedErrors || {};
          this.formErrors = {};
          for (const key in errors) this.formErrors[key] = errors[key].message;

          window.Swal.fire({
            icon: 'error',
            title: window.Lang.input_error,
            html: Object.values(errors)
              .map((e) => e.message)
              .join('<br>'),
            confirmButtonText: window.Lang.ok,
          });
        } else {
          console.error('loadOrders error:', error);
        }
      } finally {
        if (!silent) this.ordersLoading = false;
        this.loading = false; // if you still use this.loading elsewhere
      }
    },

    _startAutoRefresh() {
      this._stopAutoRefresh();
      const ae = document.activeElement;
      if (ae && (ae.tagName === 'INPUT' || ae.tagName === 'TEXTAREA')) return;
      this._autoRefreshTimer = setInterval(() => {
        if (document.hidden) return;
        if (this._isUserTyping()) return;
        // don’t refresh while user is inside modals / downloading / already loading
        if (this.isDetailOpen || this.isApproveDialogOpen || this.isRejectDialogOpen) return;
        if (this.ordersLoading || this.loading) return;
        if (this.isDownloading || this.exportLoading) return;

        // refresh current page silently
        this.loadOrders(this.current_page || 1, { silent: true, force: true });
      }, this._autoRefreshEveryMs);
    },

    _stopAutoRefresh() {
      if (this._autoRefreshTimer) clearInterval(this._autoRefreshTimer);
      this._autoRefreshTimer = null;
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

    openInvoice(record) {
      if (record.dynamic_form_main_id === undefined) {
        record.dynamic_form_main_id = record.id;
      }

      const tenantName = window.tenant?.tenant_name || record.tenant || '';
      const id = record.dynamic_form_main_id;

      const url = `/backend/${tenantName}/order_request/${id}/invoice`;
      window.open(url, '_blank');
    },

    // =========================
    // Load statuses
    // =========================
    async loadStatuses() {
      try {
        const tenantName = tenant.tenant_name;

        const res = await window.axios.get(`/api/backend/${tenantName}/statuses`, {
          params: { per_page: 'all', keyword: this.searchKeyword },
        });

        const raw = res?.data?.data ?? {};
        const rows = raw?.data ?? raw ?? [];

        this.statuses = rows.map((s) => ({
          status_id: parseInt(s?.status_id, 10),
          status: s?.status || '',
        }));

        this.availableStatuses = rows.reduce((acc, s) => {
          acc[Number(s.status_id)] = s.status || '';
          return acc;
        }, {});
      } catch (e) {
        console.error('loadStatuses error:', e);
        this.statuses = [];
        this.availableStatuses = {};
      }
    },

    // =========================
    // Detail modal
    // =========================
    async openDetail(record) {
      if (record.dynamic_form_main_id === undefined) {
        record.dynamic_form_main_id = record.id;
      }
      const id = record?.dynamic_form_main_id;
      if (!id) return;

      this.detailLoading = true;
      this.detailError = null;
      this.isDetailOpen = true;

      const url = `/api/backend/${tenant.tenant_name}/dynamic_form_request/${id}`;

      try {
        const res = await window.axios.get(url);

        const payload = res?.data?.data ?? res?.data ?? null;
        if (!payload) throw new Error(window.langs('lang.label_13afc7a9'));

        this.detailRecord = payload;
        this.form.request_status_id = payload?.latest_status?.status_id;
        this.form.comment = payload?.raw_data?.comment;

        this.detailInitial = {
          request_status_id: this.form.request_status_id ?? null,
          comment: (this.form.comment ?? '').trim(),
        };
      } catch (error) {
        this.detailError = error;
        this.isDetailOpen = false;

        const msg =
          error?.response?.data?.message ||
          error?.message ||
          window.Lang?.unexpected_error ||
          window.langs('lang.label_52a4e1dc');

        await window.Swal.fire({
          icon: 'error',
          title: window.Lang?.error_title || window.langs('lang.error_title'),
          text: msg,
          confirmButtonText: window.Lang?.ok || 'OK',
        });

        console.error('openDetail error:', error);
      } finally {
        this.detailLoading = false;
      }
    },
    statusHistoryRemark(h) {
      if (!h) return '';

      const approvals = this.detailRecord?.approvals || [];
      if (!approvals.length) return '';

      // user_id
      const hit = approvals.find((a) => {
        // user_id が同じ
        if (a.user_id == h.user_id) return true;
      });

      return hit && hit.remarks ? hit.remarks : '';
    },

    hasDetailChanges() {
      const snap = this.detailInitial || { request_status_id: null, comment: '' };
      const currentStatus = this.form.request_status_id ?? null;
      const currentComment = (this.form.comment ?? '').trim();

      const snapStatus = snap.request_status_id ?? null;
      const snapComment = (snap.comment ?? '').trim();

      return currentStatus !== snapStatus || currentComment !== snapComment;
    },

    async closeDetail() {
      if (!this.hasDetailChanges()) {
        this.isDetailOpen = false;
        this.detailRecord = null;
        this.detailError = null;
        this.detailLoading = false;
        this.form.comment = '';
        return;
      }

      const result = await window.Swal.fire({
        title: window.langs('lang.label_9c7a39ea'),
        text: window.langs('lang.label_3f60f086'),
        icon: 'question',
        showCancelButton: true,
        showDenyButton: true,
        confirmButtonText: window.langs('lang.save_and_close'),
        denyButtonText: window.langs('lang.label_9e409db9'),
        cancelButtonText: window.langs('lang.cancel'),
      });

      if (result.isDismissed || result.isCanceled) return;

      if (result.isDenied) {
        this.isDetailOpen = false;
        this.detailRecord = null;
        this.detailError = null;
        this.detailLoading = false;
        this.form.comment = '';
        return;
      }

      if (result.isConfirmed) {
        const ok = await this.saveDetailChanges();
        if (!ok) return;

        this.isDetailOpen = false;
        this.detailRecord = null;
        this.detailError = null;
        this.detailLoading = false;
        this.form.comment = '';
      }
    },

    async saveDetailChanges() {
      const id = this.detailRecord?.dynamic_form_main_id;
      if (!id) return false;

      try {
        const tenantName = tenant.tenant_name;
        const url = `/api/backend/${tenantName}/dynamic_form_request/${id}/update`;

        const payload = {
          request_status_id: this.form.request_status_id ?? null,
          comment: this.form.comment ?? '',
        };

        const res = await window.axios.post(url, payload);

        this.detailInitial = {
          request_status_id: this.form.request_status_id ?? null,
          comment: (this.form.comment ?? '').trim(),
        };

        if (res?.data?.data) {
          this.detailRecord = res.data.data;
        }

        await window.Swal.fire({
          icon: 'success',
          title: window.langs('lang.label_e638a744'),
          timer: 1200,
          showConfirmButton: true,
        });
        await this.loadOrders(this.current_page, { force: true });

        return true;
      } catch (error) {
        console.error('saveDetailChanges error:', error);
        const msg =
          error?.response?.data?.message ||
          error?.message ||
          window.Lang?.unexpected_error ||
          window.langs('lang.label_208ee793');

        await window.Swal.fire({
          icon: 'error',
          title: window.Lang?.error_title || window.langs('lang.error_title'),
          text: msg,
        });

        return false;
      }
    },

    openDetailWithData(orderObject) {
      this.detailOrder = orderObject;
      this.detailTab = 'details';
      this.detailLoading = false;
      this.detailError = null;
      this.isDetailOpen = true;
      this.record = orderObject;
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
        obj?.order_has_status?.at?.(-1)?.status?.status_id,
      ];
      for (const v of cands) {
        const n = Number(v);
        if (Number.isFinite(n)) return n;
      }
      return null;
    },

    // =========================
    // 承認／却下ロジック
    // =========================
    async initFromDetail() {
      // Reset form fields
      this.remark = '';
      this.selectedRejectReasons = [];
      this.otherReasonText = '';

      // Ensure we have the selected order data
      if (!this.selectedOrder) {
        console.warn('initFromDetail: No selectedOrder available');
        return;
      }

      // Load suppliers if this is an HQ step that needs supplier selection
      const currentStep = this.resolveCurrentStep(this.selectedOrder);
      const isHqManagerStep = currentStep?.permission_type === 'hq_manager';

      if (isHqManagerStep && (!this.suppliers || this.suppliers.length === 0)) {
        try {
          await this.loadSuppliers();
        } catch (error) {
          console.error('Failed to load suppliers:', error);
        }
      }

      // Pre-populate supplier if available
      if (this.selectedOrder.supplier?.supplier_id) {
        this.supplier_id = this.selectedOrder.supplier.supplier_id;
        console.log('[initFromDetail] Pre-populated supplier_id:', this.supplier_id);
      }

      // Pre-populate real delivery date if available
      if (this.selectedOrder.real_delivery_date) {
        this.real_delivery_date = this.selectedOrder.real_delivery_date;
        console.log('[initFromDetail] Pre-populated real_delivery_date:', this.real_delivery_date);
      }

      // Set initial status based on dialog mode
      if (this.dialogMode === 'approve') {
        this.status_name = this.stepApproveValue;
      } else if (this.dialogMode === 'reject') {
        this.status_name = this.stepRejectValue;
      }
    },

    finalRemark() {
      const parts = [...(this.selectedRejectReasons || [])];

      if (parts.includes(window.langs('lang.label_02e915b7')) && this.otherReasonText?.trim()) {
        const idx = parts.indexOf(window.langs('lang.label_02e915b7'));
        parts[idx] = `その他：${this.otherReasonText.trim()}`;
      }

      const reasonText = parts.join('／');
      const commentText = (this.remark || '').trim();

      if (reasonText && commentText) return `${reasonText} ／ コメント：${commentText}`;
      if (reasonText) return reasonText;
      if (commentText) return `コメント：${commentText}`;
      return '';
    },
    get currentStep() {
      return this.resolveCurrentStep(this.detailRecord);
    },

    get isHqStep() {
      return this.currentStep?.permission_type === 'hq_manager';
    },

    get isSupplierStep() {
      return this.currentStep?.permission_type === 'supplier';
    },

    async approval_reject(record, user_type, process_type, mode = null) {
      this.supplier_id = null;
      this.real_delivery_date = null;
      // ---- モード / 基本情報セット ----
      this.dialogMode = mode === 'reject' ? 'reject' : 'approve';
      this.user_type = user_type;
      this.process_type = process_type;

      // 却下理由＆コメントのリセット
      this.selectedRejectReasons = [];
      this.otherReasonText = '';
      this.remark = '';
      this.status_name = '';

      // dynamic_form_main_id 補完
      if (record.dynamic_form_main_id === undefined) {
        record.dynamic_form_main_id = record.id;
      }
      const id = record?.dynamic_form_main_id;
      if (!id) return;
      // ---- 承認／却下モーダルを開く ----
      this.isApproveDialogOpen = true;
      this.isRejectDialogOpen = this.dialogMode === 'reject';

      this.detailLoading = true;
      this.detailError = null;

      const url = `/api/backend/${tenant.tenant_name}/dynamic_form_request/${id}`;

      try {
        const res = await window.axios.get(url);
        const payload = res?.data?.data ?? res?.data ?? null;
        if (!payload) {
          throw new Error(window.langs('lang.label_13afc7a9'));
        }

        // ---- detailRecord セット（承認モーダル & 詳細モーダル共通）----
        this.detailRecord = payload;
        this.selectedOrder = payload;
        this.form.request_status_id = payload?.latest_status?.status_id;
        this.form.comment = payload?.raw_data?.comment;

        this.detailInitial = {
          request_status_id: this.form.request_status_id ?? null,
          comment: (this.form.comment ?? '').trim(),
        };
        const currentStep = this.resolveCurrentStep(this.detailRecord);
        const isHqManagerStep = currentStep?.permission_type === 'hq_manager';
        const isDeliveryStep = currentStep?.step_type === 'delivery';
        this.haveSupplierData = false;
        if (isHqManagerStep) {
          this.haveSupplierData = true;
        }
        if (this.detailRecord.supplier && isDeliveryStep) {
          this.isSupplier = true;
        }
        // ---- ワークフローから approve/reject フィールド取得 ----
        const workflowJson = this.detailRecord?.main_category?.workflow || record?.main_category?.workflow || null;
        if (workflowJson) {
          const fields = await this.getApproveFieldValueByProcessType(workflowJson, user_type, process_type);
          // fields = [approveLabel, rejectLabel] 想定
          this.product_select_fields = (fields || []).filter((v) => v != null);
          this.stepApproveValue = fields?.[0] ?? null;
          this.stepRejectValue = fields?.[1] ?? null;
        } else {
          this.product_select_fields = [];
          this.stepApproveValue = null;
          this.stepRejectValue = null;
        }

        // ---- 承認モーダルフィールドを初期化 ----
        await this.initFromDetail();
      } catch (error) {
        this.detailError = error;

        const msg =
          error?.response?.data?.message ||
          error?.message ||
          window.Lang?.unexpected_error ||
          window.langs('lang.label_52a4e1dc');

        await window.Swal.fire({
          icon: 'error',
          title: window.Lang?.error_title || window.langs('lang.error_title'),
          text: msg,
          confirmButtonText: window.Lang?.ok || 'OK',
        });

        console.error('approval_reject error:', error);
      } finally {
        this.detailLoading = false;
      }
    },
    resolveCurrentStep(record) {
      const wf = record?.main_category?.workflow;
      const steps = wf?.steps || [];
      const latestStatusId = record?.latest_status?.status_id;

      if (!steps.length || !latestStatusId) return null;

      // 1) 「ブランク状態(id=order_status_blank_id)」に一致 → まさにこのステップの承認待ち
      let step = steps.find((s) => s.order_status_blank_id === latestStatusId);
      if (step) return step;

      // 2) 「いずれか承認済み(id=order_status_any_approved_id)」に一致する場合
      //    → 多くの場合「次のステップ」の処理になるので、次ステップを返す
      step = steps.find((s) => s.order_status_any_approved_id === latestStatusId);
      if (step) {
        const idx = steps.findIndex((t) => t.id === step.id);
        // 次があれば次ステップ、なければとりあえず自ステップ
        return steps[idx + 1] || step;
      }

      // 3) 「全却下(id=order_status_all_rejected_id)」 → そのステップで完結
      step = steps.find((s) => s.order_status_all_rejected_id === latestStatusId);
      if (step) return step;

      // 4) どれにもマッチしない場合（想定外）
      return null;
    },

    async loadSuppliers() {
      const params = {
        per_page: 'all',
      };
      const url = `/api/backend/${tenant.tenant_name}/suppliers`;
      const res = await window.axios.get(url, { params });

      const p = res?.data || {};
      const rows = p?.data || [];
      this.suppliers = rows.map((s) => ({
        supplier_key: s?.supplier_key ?? '',
        supplier_id: s?.supplier_id,
        supplier_name: s?.supplier_name ?? '',
        note: s?.note ?? '',
      }));
      this.haveSupplierData = true; // Set to true to show supplier field
    },
    async getApproveFieldValueByProcessType(workflowJson, user_type, process_type) {
      if (!workflowJson) return [];

      const steps = Array.isArray(workflowJson.steps)
        ? workflowJson.steps
        : Array.isArray(workflowJson?.data?.steps)
          ? workflowJson.data.steps
          : [];

      if (!steps.length) return [];

      let step = steps.find((s) => s && String(s.permission_type || '') === String(user_type || ''));

      if (!step && process_type) {
        step = steps.find((s) => s && String(s.step_type || '') === String(process_type || ''));
      }

      if (!step) return [];

      return [step.step_field_value_approve ?? null, step.step_field_value_reject ?? null];
    },
    get hasRejectSelection() {
      return Array.isArray(this.selectedRejectReasons) && this.selectedRejectReasons.length > 0;
    },

    // ★ 選択中のステータスが「承認用」かどうか
    get isApproveSelection() {
      return !!this.status_name && this.status_name === this.stepApproveValue;
    },

    // ★ 選択中のステータスが「却下用」かどうか
    get isRejectStatusSelection() {
      return !!this.status_name && this.status_name === this.stepRejectValue;
    },

    async submitApprovalRejectAction() {
      const payloadRemark = (this.finalRemark() || '').trim();

      const isApprove = this.isApproveSelection;
      const isReject = this.isRejectStatusSelection;

      // Must choose approve/reject option first
      if (!isApprove && !isReject) {
        await window.Swal.fire({
          icon: 'warning',
          title: window.langs('lang.label_fdb26c92'),
          text: window.langs('lang.label_d82f67f3'),
          confirmButtonText: 'はい',
        });
        return;
      }

      // -----------------------------
      // Reject validation (HQ/Supplier)
      // -----------------------------
      // Reject requires "reason + comment" => your finalRemark() already merges them
      if (isReject && !payloadRemark) {
        await window.Swal.fire({
          icon: 'warning',
          title: window.langs('lang.label_90189559'),
          text: window.langs('lang.label_bb7b0a0a'),
          confirmButtonText: 'はい',
        });
        return;
      }

      // -----------------------------
      // Approve validation (step-based)
      // -----------------------------
      if (isApprove) {
        // HQ approve => supplier required
        if (this.isHqStep) {
          const sid = this.supplier_id;

          // allow number 0 if you really use it, otherwise remove the "=== 0" case
          const empty = sid === null || sid === undefined || (typeof sid === 'string' && sid.trim() === '');

          if (empty) {
            await window.Swal.fire({
              icon: 'warning',
              title: window.langs('lang.label_c81a524e'),
              text: window.langs('lang.label_62cdf3e0'),
              confirmButtonText: 'はい',
            });
            return;
          }
        }

        // Supplier/Delivery approve => real delivery date required
        if (this.isSupplierStep) {
          const d = this.real_delivery_date;
          if (!d || (typeof d === 'string' && d.trim() === '')) {
            await window.Swal.fire({
              icon: 'warning',
              title: window.langs('lang.label_7de2f625'),
              text: window.langs('lang.label_0f850761'),
              confirmButtonText: 'はい',
            });
            return;
          }
        }
      }

      // Confirm message depends on action
      const confirmMessage = isReject ? window.langs('lang.label_3b385ca7') : window.langs('lang.label_5cdf0d7b');

      const result = await window.Swal.fire({
        icon: 'question',
        title: window.langs('lang.confirm'),
        text: confirmMessage,
        showCancelButton: true,
        confirmButtonText: window.langs('lang.yes'),
        cancelButtonText: window.langs('lang.cancel'),
      });

      if (!result.isConfirmed) return;

      const record = this.selectedOrder;
      const id = record?.dynamic_form_main_id;

      if (!id) {
        await window.Swal.fire({
          icon: 'error',
          title: window.langs('lang.error_title'),
          text: window.langs('lang.label_23523d64'),
        });
        return;
      }

      // endpoint stays same (your backend decides by status_name)
      const url = `/api/backend/${tenant.tenant_name}/dynamic_form_request/${id}/approve`;

      try {
        // show global loading while the approval/reject request is being processed
        this.showGlobalLoading('lang.label_7f25932f');
        // Send only what is needed.
        // For reject: remarks must exist.
        // For approve: remarks optional (you can send '' safely)
        const response = await window.axios.post(url, {
          remarks: isReject ? payloadRemark : payloadRemark || '', // approve: optional
          process_type: this.process_type,
          status_name: this.status_name,

          // HQ approve needs supplier_id, but harmless to include always
          supplier_id: this.supplier_id,

          // Supplier approve needs date, harmless to include always
          real_delivery_date: this.real_delivery_date,
        });

        await window.Swal.fire({
          icon: 'success',
          title: isReject ? window.langs('lang.label_a6b60626') : window.langs('lang.label_b14d13e2'),
          text: response.data?.message || '',
        });

        await this.loadOrders(this.current_page, { force: true });
      } catch (error) {
        console.error('submitApprovalRejectAction error:', error);

        const msg =
          error?.response?.data?.message ||
          error?.message ||
          window.Lang?.unexpected_error ||
          window.langs('lang.label_208ee793');

        await window.Swal.fire({
          icon: 'error',
          title: window.Lang?.error_title || window.langs('lang.error_title'),
          text: msg,
        });
      } finally {
        this.hideGlobalLoading();
        this.isApproveDialogOpen = false;
        this.isRejectDialogOpen = false;
        this.selectedOrder = null;
        this.remark = '';
        this.selectedRejectReasons = [];
        this.otherReasonText = '';
        this.supplier_id = '';
        this.real_delivery_date = null;
        this.supplierItems = [];
        this.status_name = '';
      }
    },

    // =========================
    // Date range (search) – flatpickr
    // =========================
    mountDateRangePicker() {
      const input = document.querySelector(this._rangeSel);
      if (!input || !window.flatpickr) return;

      const root = input.closest(this._rangeRootSel) || document;
      const fromEl = root.querySelector('input[name="date_from"]');
      const toEl = root.querySelector('input[name="date_to"]');

      const opts = {
        mode: 'range',
        static: true,
        allowInput: false,
        disableMobile: true,
        altInput: true,
        altFormat: 'Y/m/d',
        dateFormat: 'Y-m-d',
        rangeSeparator: ' ~ ',
        onReady: () => this._syncPickerFromFilters(),
        onChange: () => this._applyPickerToFilters(fromEl, toEl),
      };

      const ja = window.flatpickr?.l10ns?.ja;
      if (ja) {
        opts.locale = { ...ja, rangeSeparator: ' ~ ' };
      } else {
        opts.locale = { rangeSeparator: ' ~ ' };
      }

      this._fp = window.flatpickr(input, opts);

      const visibleInput = this._fp.altInput || input;
      const wrapper = visibleInput.parentElement || root;
      wrapper.classList.add('relative');
      visibleInput.classList.add('pl-10');

      const icon = document.createElement('i');
      icon.className = [
        'far',
        'fa-calendar-alt',
        'pointer-events-none',
        'absolute',
        'left-3',
        'top-1/2',
        '-translate-y-1/2',
        'text-gray-400',
      ].join(' ');
      wrapper.appendChild(icon);

      this._syncPickerFromFilters();
      this._toggleRangePicker(!!this.filters.dateField);

      const clearEl = root.querySelector('[data-clear-range]');
      clearEl?.addEventListener('click', () => {
        this._fp?.clear();
        this._applyPickerToFilters(fromEl, toEl);
      });
    },

    _toggleRangePicker(enabled) {
      const input = document.querySelector(this._rangeSel);
      if (!input) return;
      // 見た目を変えたい場合はここに class を追加
    },

    _applyPickerToFilters(fromEl, toEl) {
      if (!this._fp) return;
      const dates = this._fp.selectedDates || [];
      const from = dates[0] ? window.flatpickr.formatDate(dates[0], this._isoFmt) : '';
      const to = dates[1] ? window.flatpickr.formatDate(dates[1], this._isoFmt) : '';

      this.filters.dateFrom = from;
      this.filters.dateTo = to;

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

      const root = document.querySelector(this._rangeRootSel) || document;
      const fromEl = root.querySelector('input[name="date_from"]');
      const toEl = root.querySelector('input[name="date_to"]');

      const from = (fromEl?.value || this.filters.dateFrom || '').trim();
      const to = (toEl?.value || this.filters.dateTo || '').trim();

      const ds = [];
      if (from) ds.push(new Date(from));
      if (to) ds.push(new Date(to));

      if (ds.length) {
        this._fp.setDate(ds, true);
      } else {
        this._applyPickerToFilters(fromEl, toEl);
      }
    },

    // =========================
    // Export helpers
    // =========================
    appendFiltersToParams(params, rootKey, obj) {
      Object.entries(obj || {}).forEach(([key, val]) => {
        const base = `${rootKey}[${key}]`;
        if (Array.isArray(val)) {
          val.forEach((v) => params.append(`${base}[]`, v));
        } else if (val != null && typeof val === 'object') {
          Object.entries(val).forEach(([k2, v2]) => {
            if (Array.isArray(v2)) {
              v2.forEach((x) => params.append(`${base}[${k2}][]`, x));
            } else if (v2 != null && typeof v2 === 'object') {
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

    _toggleExportRangePicker(enabled) {
      const input = document.querySelector(this.exportRangeSel);
      if (!input) return;
      // 視覚的に無効にしたい場合はここでクラス制御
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
      const fromEl = root.querySelector('input[name="export_date_from"]');
      const toEl = root.querySelector('input[name="export_date_to"]');

      const from = (fromEl?.value || this.exportFilters.dateFrom || '').trim();
      const to = (toEl?.value || this.exportFilters.dateTo || '').trim();

      const ds = [];
      if (from) ds.push(new Date(from));
      if (to) ds.push(new Date(to));

      if (ds.length) {
        this._exportFp.setDate(ds, true);
      } else {
        this._applyExportPickerToFilters(fromEl, toEl);
      }
    },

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
    },

    initialExportState: '',

    get hasExportFiltersChanged() {
      if (!this.isExportModalOpen) return false;
      const currentState = JSON.stringify({ f: this.exportFilters, m: this.exportForm });
      return this.initialExportState && currentState !== this.initialExportState;
    },

    openExportModal() {
      // Copy active filters from the main list
      this.exportFilters = JSON.parse(JSON.stringify(this.filters || this.defaultExportFilters()));

      if (this.filters) {
        // List search stores multi-select statuses in `statusId`, export uses `statusIds`
        this.exportFilters.statusIds = Array.isArray(this.filters.statusId)
          ? [...this.filters.statusId]
          : this.filters.statusId
            ? [this.filters.statusId]
            : [];
        this.exportFilters.statusId = this.exportFilters.statusIds.length ? this.exportFilters.statusIds[0] : '';
      }

      // Copy active form multi-select fields (assuming this.form exists, default to empty arrays if not)
      this.exportForm = {
        status_ids:
          this.form && Array.isArray(this.form.status_id)
            ? [...this.form.status_id]
            : this.form?.status_id
              ? [this.form.status_id]
              : [],
        area_ids: this.form && Array.isArray(this.form.area_ids) ? [...this.form.area_ids] : [],
        group_ids: this.form && Array.isArray(this.form.group_ids) ? [...this.form.group_ids] : [],
        store_ids: this.form && Array.isArray(this.form.store_ids) ? [...this.form.store_ids] : [],
        category_ids: this.form && Array.isArray(this.form.category_ids) ? [...this.form.category_ids] : [],
      };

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
      this.exportForm = {
        status_ids: [],
        area_ids: [],
        group_ids: [],
        store_ids: [],
        category_ids: [],
      };
      try {
        document.querySelectorAll(this.exportRangeSel).forEach((el) => el._flatpickr?.clear());
      } catch {}
    },

    buildExportPayload() {
      const f = this.exportFilters;
      const clean = {};

      if (f.dateFrom || f.dateTo) {
        clean.dateField = f.dateField || 'order_date';
        if (f.dateFrom) clean.dateFrom = f.dateFrom;
        if (f.dateTo) clean.dateTo = f.dateTo;
      }

      if (f.statusId) clean.statusId = this.coerceInt(f.statusId);
      if (Array.isArray(f.statusIds) && f.statusIds.length) {
        clean.statusIds = this.toIntArray(f.statusIds);
      }

      if (f.keyword) clean.keyword = f.keyword;
      if (f.requestNo) clean.requestNo = f.requestNo;
      if (f.requester) clean.requester = f.requester;

      return clean;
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
        const params = new URLSearchParams();

        const exportFilters = this.buildExportPayload();
        if (exportFilters && Object.keys(exportFilters).length) {
          this.appendFiltersToParams(params, 'filters', exportFilters);
        }

        const url = `/api/backend/${tenantName}/dynamic_form_request/0/export?` + params.toString();

        const res = await window.axios.get(url, {
          responseType: 'blob',
          timeout: 180000,
        });

        const header = res.headers['content-disposition'] || '';
        const match = /filename\*=UTF-8''([^;]+)|filename="?([^"]+)"?/i.exec(header);
        const fallback = `dynamic_forms_${tenantName}_${new Date().toISOString().replace(/[:.]/g, '-')}.xlsx`;

        const rawName = decodeURIComponent(match?.[1] || match?.[2] || fallback);

        const blob = new Blob([res.data], {
          type: 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = rawName;
        document.body.appendChild(link);
        link.click();
        URL.revokeObjectURL(link.href);
        link.remove();

        this.resetExportModal();
      } catch (error) {
        let msg = window.Lang?.unexpected_error || window.langs('lang.label_17768e07');

        try {
          if (error?.response) {
            const res = error.response;
            if (res.data instanceof Blob) {
              const text = await res.data.text();
              try {
                const json = JSON.parse(text);
                msg = json.message || json.data?.message || json.data?.exceptions || msg;
              } catch {
                if (text) msg = text;
              }
            } else if (typeof res.data === 'object' && res.data !== null) {
              msg = res.data.message || res.data.data?.message || res.data.data?.exceptions || msg;
            }
          } else if (error?.message) {
            msg = error.message;
          }
        } catch (parseErr) {
          console.error('DynamicForm export error parse failed:', parseErr);
        }

        if (error?.code === 'ECONNABORTED' || error?.message?.includes('timeout')) {
          msg = window.langs('export.text_060');
        }

        window.Swal?.fire?.({
          icon: 'error',
          title: window.Lang?.error_title || window.langs('lang.error_title'),
          text: msg,
        });

        console.error('DynamicForm export error:', error);
      } finally {
        this.exportLoading = false;
      }
    },

    mountExportDateRangePicker() {
      const input = document.querySelector(this.exportRangeSel);
      if (!input || !window.flatpickr) return;

      const root = input.closest(this.exportRangeRootSel) || document;
      const fromEl = root.querySelector('input[name="export_date_from"]');
      const toEl = root.querySelector('input[name="export_date_to"]');

      const opts = {
        mode: 'range',
        static: true,
        allowInput: false,
        disableMobile: true,
        altInput: true,
        altFormat: 'Y/m/d',
        dateFormat: 'Y-m-d',
        rangeSeparator: ' ~ ',
        onReady: () => this._syncExportPickerFromFilters(),
        onChange: () => this._applyExportPickerToFilters(fromEl, toEl),
      };

      const ja = window.flatpickr?.l10ns?.ja;
      opts.locale = ja ? { ...ja, rangeSeparator: ' ~ ' } : { rangeSeparator: ' ~ ' };

      this._exportFp = window.flatpickr(input, opts);

      const visibleInput = this._exportFp.altInput || input;
      const wrapper = visibleInput.parentElement || root;
      wrapper.classList.add('relative');
      visibleInput.classList.add('pl-10');

      const icon = document.createElement('i');
      icon.className = [
        'far',
        'fa-calendar-alt',
        'pointer-events-none',
        'absolute',
        'left-3',
        'top-1/2',
        '-translate-y-1/2',
        'text-gray-400',
      ].join(' ');
      wrapper.appendChild(icon);

      this._syncExportPickerFromFilters();
      this._toggleExportRangePicker(!!this.exportFilters.dateField);
    },

    // =========================
    // Detail field helpers (DynamicForm)
    // =========================
    detailFieldObj(name) {
      const fields = this.detailRecord?.raw_data?.data?.fields || {};
      for (const key in fields) {
        if (!Object.prototype.hasOwnProperty.call(fields, key)) continue;
        if (fields[key].name === name) return fields[key];
      }
      return null;
    },
    detailFieldValue(name, fallback = '―') {
      const f = this.detailFieldObj(name);
      if (!f) return fallback;
      return f.valueLabel ?? f.value ?? fallback;
    },
    detailFieldList(name, fallback = '―') {
      const f = this.detailFieldObj(name);
      if (!f) return fallback;
      const labels = f.valueLabel || f.value;
      if (Array.isArray(labels)) return labels.join('、');
      return labels || fallback;
    },
    groupedNumberFields(record) {
      const rawFields = record?.raw_data?.data?.fields || {};
      const formFields = record?.fields || [];

      const formByKey = {};
      formFields.forEach((f) => {
        if (!f || !f.key) return;
        formByKey[f.key] = f;
      });

      const groups = {};

      Object.values(rawFields).forEach((rf) => {
        if (!rf || rf.type !== 'number') return;

        const name = rf.name || '';
        const m = name.match(/^(.+)_qty$/);
        const baseKey = m ? m[1] : name;

        const spec = formByKey[baseKey] || {};
        const meta = spec.meta || {};
        const source = (meta.source || window.langs('lang.label_02e915b7')).trim();

        let label = meta.pairWithLabel || null;

        if (!label || label === 'NULL') {
          if (spec.label && spec.label !== 'NULL') {
            label = spec.label;
          } else if (rf.label && rf.label !== 'NULL') {
            label = rf.label;
          } else {
            label = baseKey;
          }
        }

        const unit = meta.unit || '';

        if (!groups[source]) groups[source] = [];

        groups[source].push({
          name,
          value: rf.value,
          label,
          unit,
          meta,
        });
      });

      return groups;
    },
    groupTitle(sourceKey, record = null) {
      if (!sourceKey) return window.langs('lang.label_0bf60b32');

      const target = record || this.detailRecord || {};
      const fields = Array.isArray(target.fields) ? target.fields : [];

      const spec = fields.find((f) => f && f.key === sourceKey);

      if (spec && spec.label && spec.label !== 'NULL') {
        return spec.label;
      }
      if (sourceKey && sourceKey !== window.langs('lang.label_0bf60b32')) {
        return sourceKey;
      }
      return window.langs('lang.label_0bf60b32');
    },

    // =========================
    // File download
    // =========================
    async manualFileDownload(fieldOrFile, index = 0) {
      let file = null;

      if (fieldOrFile && Array.isArray(fieldOrFile.value)) {
        const arr = fieldOrFile.value;
        file = arr[index] || arr[0] || null;
      } else {
        file = fieldOrFile || null;
      }

      if (!file) {
        window.Swal?.fire?.(window.langs('lang.error_title'), window.langs('lang.label_cf111e3b'), 'error');
        return;
      }

      const path = file.path || file.full_path || file.value || null;

      if (!path) {
        window.Swal?.fire?.(window.langs('lang.error_title'), window.langs('lang.label_ce96f413'), 'error');
        return;
      }

      const filename = file.original_name || file.filename || file.name || 'download';

      try {
        this.isDownloadModalOpen = true;
        this.isDownloading = true;
        this.downloadProgress = 0;
        this.downloadLoadedBytes = 0;
        this.downloadTotalBytes = 0;

        this.downloadAbortController = new AbortController();

        const url = `/api/backend/${tenant.tenant_name}/dynamic_form_request/0/file-download`;

        const response = await window.axios.get(url, {
          params: { path, filename },
          responseType: 'blob',
          signal: this.downloadAbortController.signal,
          onDownloadProgress: (e) => {
            const loaded = e?.loaded ?? 0;
            const total = e && 'total' in e && e.total ? e.total : 0;

            this.downloadLoadedBytes = loaded;
            this.downloadTotalBytes = total;
            this.downloadProgress = total > 0 ? Math.floor((loaded / total) * 100) : 0;
          },
        });

        let saveName = filename;
        const cd = response?.headers?.['content-disposition'];
        if (cd) {
          const utf8 = cd.match(/filename\*=UTF-8''([^;]+)/i);
          const plain = cd.match(/filename="?([^"]+)"?/i);
          if (utf8?.[1]) saveName = decodeURIComponent(utf8[1]);
          else if (plain?.[1]) saveName = plain[1];
        }

        const blob = new Blob([response.data], {
          type: file.mime_type || response.data.type || 'application/octet-stream',
        });
        const blobUrl = window.URL.createObjectURL(blob);

        const a = document.createElement('a');
        a.href = blobUrl;
        a.setAttribute('download', saveName);
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        window.URL.revokeObjectURL(blobUrl);
      } catch (error) {
        if (error?.name === 'CanceledError' || error?.code === 'ERR_CANCELED') {
          window.Swal?.fire?.(window.langs('lang.cancel'), window.langs('lang.label_49365883'), 'info');
        } else {
          console.error(window.langs('lang.label_a8e5b71c'), error);
          window.Swal?.fire?.(window.langs('lang.error_title'), window.langs('lang.label_f0c97fa4'), 'error');
        }
      } finally {
        this.isDownloading = false;
        this.isDownloadModalOpen = false;
        this.downloadAbortController = null;
      }
    },
    cancelDownload() {
      if (this.downloadAbortController) {
        this.downloadAbortController.abort();
      }
      this.isDownloading = false;
      this.isDownloadModalOpen = false;
    },
    formatBytes(bytes) {
      const num = Number(bytes || 0);
      if (!num) return '0 B';
      const units = ['B', 'KB', 'MB', 'GB', 'TB'];
      let v = num;
      let i = 0;
      while (v >= 1024 && i < units.length - 1) {
        v /= 1024;
        i++;
      }
      return (i === 0 ? v.toFixed(0) : v.toFixed(1)) + ' ' + units[i];
    },

    // =========================
    // Barcode reader
    // =========================
    triggerBarcodePicker() {
      this.$refs.barcodePicker?.click();
    },

    async onBarcodeFileChange(ev) {
      const file = ev.target?.files?.[0];
      if (!file) return;

      try {
        this.openLoading(window.langs('lang.label_1e848c16'));

        const code = await this.decodeBarcodeFromFile(file);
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
        const payload = resp?.data?.data?.payload;
        const dynamic_form_main_id = payload?.dynamic_form_main_id;

        if (dynamic_form_main_id) {
          this.openDetail(payload);
        } else {
          throw new Error();
        }
      } catch (e) {
        this.closeLoading();
        const msg = e?.response?.data?.message || e?.message || window.langs('lang.label_c86b4893');
        await window.Swal.fire({ icon: 'error', title: window.langs('lang.error_title'), text: msg });
      } finally {
        this.closeLoading();
        if (ev?.target) ev.target.value = '';
      }
    },

    async fileToArrayBuffer(file) {
      return await file.arrayBuffer();
    },

    async renderPdfPageToCanvas(file, pageNumber = 1, scale = 2.4) {
      const ab = await this.fileToArrayBuffer(file);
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

    breathe() {
      return new Promise((resolve) => setTimeout(resolve, 0));
    },

    async tryDecodeFromCanvas(canvas) {
      const rotations = [0, 90, 180, 270];
      let ops = 0;

      for (const tier of [1, 2, 3]) {
        const variantList = [canvas, ...this.preprocessVariants(canvas, tier)];

        for (const deg of rotations) {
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
        const first = await this.renderPdfPageToCanvas(file, 1, 2.6);
        this.updateLoading(`PDFを解析中… (1/${first.pageCount})`);
        try {
          return await this.tryDecodeFromCanvas(first.canvas);
        } catch {
          const maxPages = Math.min(first.pageCount, 8);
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
        const r = d[i];
        const g = d[i + 1];
        const b = d[i + 2];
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
      const w = canvas.width;
      const h = canvas.height;
      const ctx = canvas.getContext('2d', { willReadFrequently: true });
      const src = ctx.getImageData(0, 0, w, h);
      const blur = ctx.createImageData(w, h);
      const S = src.data;
      const B = blur.data;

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

    // =========================
    // SweetAlert loading for barcode
    // =========================
    openLoading(message = window.langs('lang.label_7f25932f')) {
      try {
        window.Swal.fire({
          title: window.langs('lang.label_cd4ca7a3'),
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
          allowOutsideClick: false,
          allowEscapeKey: false,
          showConfirmButton: false,
          customClass: { popup: 'rounded-xl shadow-lg p-6' },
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
    async rejected_confirm(record) {
      this.selectedOrder = record;

      const url = `/api/backend/${tenant.tenant_name}/dynamic_form_request/${record.dynamic_form_main_id}/rejected_confirmed`;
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
        this.loadOrders(this.current_page || 1, { silent: true, force: true });
        this.openDetail(record);
      }
    },
    destroy() {
      this._inited = false;
      this._stopAutoRefresh();
      this._unbindVisibilityWatcher();
      try {
        this._ordersAbort?.abort?.();
      } catch {}
    },
  };
}
