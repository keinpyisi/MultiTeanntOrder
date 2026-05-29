import '../bootstrap';
export default function order_details(props = {}) {
  return {
    // Get default_tax from props or fallback
    defaultTax: props?.defaultTax || {
      tax_id: 0,
      tax_name: 'default',
      tax_percentage: 10,
      tax_type: 'exclusive',
      rounding_mode: 'round',
      rounding_unit: 1,
      apply_scope: 'total',
    },
    activeModal: 'global_loading',
    loading: true,
    productLoading: true,
    isCalculatingTax: false,
    taxResults: {
      categories: {},
      grandTotal: { subtotal: 0, tax: 0, total: 0 },
    },
    map: new Map(),
    childToParents: new Map(),
    openNodes: new Set(),
    selectedNode: null,
    cloneIndex: 0,
    store_groups: {},
    formErrors: [],
    form: {},
    selectedPathNodes: new Set(),
    last_page: 1,
    last_page_paginate: 1,
    per_page: 0,
    current_page: 1,
    pagination: [],
    cartReloaded: false,
    isOrderConfirmModalOpen: false,
    imageNonce: 0,
    products: [],
    detailLoading: false,
    detailForm: (() => {
      const obj = { quantity: 1 };
      for (let i = 1; i <= 100; i++) obj[`item_${i}`] = '';
      return obj;
    })(),
    knownCartTypes: props.knownCartTypes || [],
    knownCartIds: props.knownCartIds || [],
    knownDetailTypes: props.knownDetailTypes || [],
    knownDetailIds: props.knownDetailIds || [],
    customTypeLayouts: props.customTypeLayouts || {},
    customDetailLayouts: props.customDetailLayouts || {},
    categoryLayouts: [],
    previewImageIndex: 0,
    loadingImage: false,

    carts: [],
    _rentalVersion: 0, // ticked in receiveTierUpdated to force summary getter re-evaluation
    _pendingRentalCalcs: 0, // counter: incremented on rental-calc-started, decremented on tier-updated
    _taxDebounceTimer: null, // fires refreshTaxCalculations once all pending reach 0
    layoutHtml: { type: {}, id: {}, default: {} },
    cartCalculations: {},
    confirmed: false,
    canConfirm: false,
    availableStores: [],
    allItems: [],
    default_tax: 0,
    orderStore: '',
    deliverStore: '',
    summaryBudgetInfo: null,
    confirming: false,
    redirectUrl: '',
    hasPriceChangedItems: false,
    pricesAccepted: false,
    priceChangedProducts: [],
    priceChangedReloadInProgress: false,
    lastPriceChangeProductIds: new Set(),
    selectedProduct: null,
    isDetailOpen: false,
    watchedProducts: new WeakSet(),
    isAddingToCart: false,
    editingCartId: null, // for edit-in-place path (optional)
    remarks: '',
    user_stores: window.userStores,
    /* ===== Tiered rental helpers (parent-level) ===== */
    // --- pricing helpers (same logic as child) ---
    itemMetrics: {}, // cart_id -> { days, tierPrice, subtotal, ts }

    handleCartMetrics(evt) {
      const { cart_id, days, tierPrice, subtotal } = evt.detail || {};
      if (!cart_id) return;
      this.itemMetrics = {
        ...this.itemMetrics,
        [cart_id]: {
          days: Number(days) || 0,
          tierPrice: Number(tierPrice) || 0,
          subtotal: Number(subtotal) || 0,
          ts: Date.now(),
        },
      };
    },

    receiveTierUpdated(evt) {
      // cart_detail_layout dispatches { item, rental_fee } — cart_id lives inside item
      const detail = evt.detail || {};
      const cart_id = detail.cart_id ?? detail.item?.cart_id;
      const rental_fee = detail.rental_fee;

      if (!cart_id) return;

      // Seed itemMetrics so perItemSubtotal() picks it up immediately.
      // DO NOT mutate this.carts here — replacing product object references causes
      // Alpine x-for to re-initialize rows, firing $watch on tenant_define.item_1/item_2
      // which re-triggers bootstrapInitialCalculation → infinite loop.
      if (rental_fee && Number.isFinite(Number(rental_fee.base_price))) {
        this.itemMetrics = {
          ...this.itemMetrics,
          [cart_id]: {
            days: Number(rental_fee.days) || 0,
            tierPrice: Number(rental_fee.base_price_per_unit ?? rental_fee.unit_price) || 0,
            subtotal: Number(rental_fee.base_price) || 0,
            ts: Date.now(),
          },
        };
        // Tick _rentalVersion so summary getters (totalSubtotalSum, totalPaymentSum, etc.)
        // re-evaluate. Alpine doesn't reliably track itemMetrics through deep getter chains,
        // but it DOES track a direct primitive read at the top of each getter.
        this._rentalVersion++;
      }

      // Decrement pending counter regardless of whether rental_fee is set or null.
      // (null means the API returned nothing or there were no dates — still "done".)
      const prevPending = this._pendingRentalCalcs || 0;
      this._pendingRentalCalcs = Math.max(0, prevPending - 1);
      console.log(`[rental-orchestrator] tier-updated cart_id=${cart_id} fee=${rental_fee?.base_price ?? 'null'} pending: ${prevPending} → ${this._pendingRentalCalcs}`);

      // Only schedule tax refresh when all known rental calcs have reported back.
      if (this._pendingRentalCalcs <= 0) {
        if (this._taxDebounceTimer) clearTimeout(this._taxDebounceTimer);
        console.log(`[rental-orchestrator] all done — scheduling refreshTaxCalculations (80ms)`);
        this._taxDebounceTimer = setTimeout(() => {
          this._taxDebounceTimer = null;
          this.refreshTaxCalculations();
        }, 80);
      }
    },

    /** Called when a child rental row begins a fetchRentalCalculation API call. */
    onRentalCalcStarted(evt) {
      const cart_id = evt.detail?.cart_id;
      if (!cart_id) return;
      // Cancel any pending tax refresh — more results are still incoming.
      if (this._taxDebounceTimer) { clearTimeout(this._taxDebounceTimer); this._taxDebounceTimer = null; }
      this._pendingRentalCalcs = (this._pendingRentalCalcs || 0) + 1;
      console.log(`[rental-orchestrator] rental-calc-started cart_id=${cart_id} → pending=${this._pendingRentalCalcs}`);
    },

    async syncAllRentalPrices() {
      //const // dbg = (...args) => // console.log('[orders/detail syncAllRentalPrices]', ...args);
      const tenantName = window.tenant?.tenant_name || 'default';
      const rentals = this.carts.flatMap((c) => c.products).filter((i) => this.isRental(i.product));

      if (rentals.length === 0) return;

      // dbg('syncAllRentalPrices starting for', rentals.length, 'items');

      const promises = rentals.map(async (item) => {
        const start = item?.tenant_define?.item_1 || item?.item_1;
        const end = item?.tenant_define?.item_2 || item?.item_2;

        if (!start || !end) return;

        try {
          const res = await window.axios.post(`/api/backend/${tenantName}/calculate-rental`, {
            product_id: item.product?.product_id || item.product_product_id,
            quantity: item.quantity,
            start_date: start,
            end_date: end,
          });
          const rf = res.data?.data?.calculated?.rental_fee;
          if (rf && Number.isFinite(Number(rf.base_price))) {
            this.itemMetrics = {
              ...this.itemMetrics,
              [item.cart_id]: {
                days: Number(rf.days) || 0,
                tierPrice: Number(rf.tier?.price) || rf.unit_price || 0,
                subtotal: Number(rf.base_price) || 0,
                ts: Date.now(),
              },
            };
            // dbg('synced rental price for item', item.cart_id, rf.base_price);
          }
        } catch (e) {
          console.warn('Failed to sync rental price:', item.cart_id, e);
        }
      });

      await Promise.all(promises);
      // Only call refreshTaxCalculations directly if child blade events are NOT already
      // managing it via the pending counter. If _pendingRentalCalcs > 0, child blades
      // dispatched rental-calc-started and will call refreshTaxCalculations themselves
      // once their counter reaches 0 — calling it here too would fire with stale/partial data.
      if ((this._pendingRentalCalcs || 0) <= 0) {
        console.log('[rental-orchestrator] syncAllRentalPrices done, no pending child calcs → refreshTaxCalculations');
        await this.refreshTaxCalculations();
      } else {
        console.log(`[rental-orchestrator] syncAllRentalPrices done, but ${this._pendingRentalCalcs} child calc(s) still pending → skipping direct tax call`);
      }
    },

    async refreshTaxCalculations() {
      //const // dbg = (...args) => // console.log('[orders/detail refreshTaxCalculations]', ...args);
      if (this.isCalculatingTax) return;
      const rentalItems = Object.keys(this.itemMetrics || {});
      console.log(`[rental-orchestrator] refreshTaxCalculations FIRED — ${rentalItems.length} rental metric(s), pending=${this._pendingRentalCalcs}`);

      const allProducts = this.carts.flatMap((cat) =>
        cat.products.map((p) => {
          const qty = Number(p.quantity) || 1;
          const totalAmount = this.perItemSubtotal(p, false);
          const unitPrice = totalAmount / qty; // Effective unit price including days

          return {
            amount: unitPrice,
            quantity: qty,
            category_id: cat.id,
            tax: {
              tax_percentage:
                Number(p?.tax_percentage) || Number(this.default_tax) || Number(this.defaultTax?.tax_percentage) || 0,
            },
          };
        }),
      );

      if (allProducts.length === 0) {
        this.taxResults = { categories: {}, grandTotal: { subtotal: 0, tax: 0, total: 0 } };
        return;
      }

      this.isCalculatingTax = true;
      try {
        const res = await window.TaxCalculator.calculateViaApi(
          allProducts,
          this.defaultTax,
          this.defaultTax?.apply_scope || 'total',
        );

        const catMap = {};
        (res.groups || []).forEach((g) => {
          catMap[String(g.key)] = {
            subtotal: g.base,
            tax: g.tax_amount,
            total: g.total,
          };
        });

        this.taxResults = {
          categories: catMap,
          grandTotal: {
            subtotal: res.base,
            tax: res.tax,
            total: res.total,
          },
        };
        // dbg('Tax calculations refreshed via API', this.taxResults);
      } catch (e) {
        console.error('Failed to refresh tax calculations:', e);
      } finally {
        this.isCalculatingTax = false;
      }
    },
    getDt(raw) {
      if (!raw) return Date.now();

      let normalized = raw;

      // Normalize "2025-11-27 10:30:00" → "2025-11-27T10:30:00Z"
      if (raw.includes(' ') && !raw.includes('T')) {
        normalized = raw.replace(' ', 'T') + 'Z';
      }

      const t = new Date(normalized).getTime();
      return isNaN(t) ? Date.now() : t;
    },

    // --- keep your helpers, but let perItemSubtotal read the cache first
    perItemSubtotal(it, round = true) {
      const cid = it?.cart_id;
      let subtotal = 0;
      if (cid && this.itemMetrics && typeof this.itemMetrics === 'object' && this.itemMetrics[cid]) {
        const m = this.itemMetrics[cid];
        subtotal = Number.isFinite(m?.subtotal) ? m.subtotal : 0;
      } else {
        // no child report yet → plain (non-rental) price
        const unit = Number(it?.unit_price_at_add ?? it?.product?.price ?? it?.product?.default_price) || 0;
        const qty = Math.max(1, Number(it?.quantity || 1));
        subtotal = unit * qty;
      }
      // Apply rounding to line subtotal (if scope is line or always for consistency with UI)
      return round ? this.roundByMode(subtotal) : subtotal;
    },
    priceTiers(p) {
      const list = Array.isArray(p?.prices) ? p.prices.slice() : [];
      let tiers = list
        .map((t) => ({ max_day: Number(t?.max_day) || 0, price: Number(t?.price) || 0 }))
        .filter((t) => t.max_day > 0);
      const dp = Number(p?.default_price);
      const dpm = Number(p?.default_price_max_day);
      if (Number.isFinite(dp) && Number.isFinite(dpm) && dpm > 0 && !tiers.some((t) => t.max_day === dpm)) {
        tiers.push({ max_day: dpm, price: dp });
      }
      return tiers.sort((a, b) => a.max_day - b.max_day);
    },
    pickTier(days, p) {
      const ts = this.priceTiers(p);
      if (!ts.length) return null;
      for (const t of ts) if (days <= t.max_day) return t;
      return ts[ts.length - 1];
    },

    /** Fallback-friendly number getter */
    num(v, fallback = 0) {
      const n = Number(v);
      return Number.isFinite(n) ? n : fallback;
    },

    isRental(p) {
      if (!p) return false;

      // 1) Fuji specific: if tenant_define has item_1 and item_2 labels/settings
      const fujiId = window.Laravel?.tenants?.FUJI;
      const isFuji = fujiId && (window.tenant?.tenant_name || '').toLowerCase() === fujiId;
      if (isFuji && p.tenant_define?.item_1 && p.tenant_define?.item_2) {
        return true;
      }

      // 2) Standard rental indicators (restored)
      if (p.is_rental === true || p.rental === true || p.rental_rule) return true;
      if (this.priceTiers(p).length > 0) return true;

      return false;
    },

    /* ----- date accessors & day calculation (inclusive) ----- */
    cartStart(it) {
      return it?.tenant_define?.item_1 ?? it?.item_1 ?? it?.cart?.item_1 ?? '';
    },
    cartEnd(it) {
      return it?.tenant_define?.item_2 ?? it?.item_2 ?? it?.cart?.item_2 ?? '';
    },
    calcDaysFromCart(it) {
      const s = new Date(this.cartStart(it));
      const e = new Date(this.cartEnd(it));
      if (Number.isNaN(s.getTime()) || Number.isNaN(e.getTime())) return 0;
      const diff = Math.ceil((e - s) / 86400000) + 1;
      return diff > 0 ? diff : 0;
    },

    /* ----- per-item unit price & subtotal using tiers ----- */
    itemUnitPrice(it) {
      const days = this.calcDaysFromCart(it);
      const tier = this.pickTier(days, it?.product);
      // if no tier or no dates, fall back to default_price
      return Number(tier?.price ?? it?.product?.default_price ?? 0) || 0;
    },
    itemSubtotal(it) {
      const qty = Math.max(1, Number(it?.quantity || 1));
      const days = this.calcDaysFromCart(it);
      const unit = this.itemUnitPrice(it);
      // if no valid days, treat as 0 (no rental period)
      return (days > 0 ? days : 0) * unit * qty;
    },
    // holidays must be 'YYYY-MM-DD' strings
    holidays: window.jp_holidays || [],

    toISODate(d) {
      const x = new Date(d);
      x.setHours(0, 0, 0, 0);
      const y = x.getFullYear();
      const m = String(x.getMonth() + 1).padStart(2, '0');
      const day = String(x.getDate()).padStart(2, '0');
      return `${y}-${m}-${day}`;
    },

    isBusinessDay(date, holidaySet) {
      const day = date.getDay(); // 0=Sun ... 6=Sat
      if (day === 0 || day === 6) return false;
      return !holidaySet.has(this.toISODate(date));
    },

    addBusinessDays(startDate, businessDays, holidays = []) {
      const holidaySet = new Set(holidays || []);
      const d = new Date(startDate);
      d.setHours(0, 0, 0, 0);

      let added = 0;
      while (added < (Number(businessDays) || 0)) {
        d.setDate(d.getDate() + 1);
        if (this.isBusinessDay(d, holidaySet)) added++;
      }
      return d;
    },
    productMinDeliveryISO(product) {
      // shipping days from product
      const shipDays =
        Number(
          product?.shipping_days ??
            product?.shipping_day ??
            product?.product?.shipping_days ??
            product?.product?.shipping_day ??
            product?.delivery_days ??
            0,
        ) || 0;

      // If your rule is “shipping days + 0 business day minimum”
      // (because your addBusinessDays does not count today)
      const totalBizDays = Math.max(0, shipDays + 0);

      const date = this.addBusinessDays(new Date(), totalBizDays, this.holidays);
      const iso = this.toISODate(date);
      return this.isBlockedISO(iso) ? this.nextBusinessDayISO(iso) : iso;
    },
    bulkMinDeliveryISO() {
      // gather all non-rental products (your UI says rental excluded)
      const rows = this.carts.flatMap((c) => c.products || []);

      if (!rows.length) {
        const today = this.toISODate(new Date());
        return this.isBlockedISO(today) ? this.nextBusinessDayISO(today) : today;
      }

      let maxIso = null;

      for (const row of rows) {
        const p = row?.product;

        // skip rentals
        if (this.isRental(p)) continue;

        const iso = this.productMinDeliveryISO(p);
        if (!maxIso || iso > maxIso) maxIso = iso;
      }

      if (!maxIso) {
        const today = this.toISODate(new Date());
        return this.isBlockedISO(today) ? this.nextBusinessDayISO(today) : today;
      }

      // also ensure bulk min itself isn’t a blocked day (extra safety)
      if (this.isBlockedISO(maxIso)) {
        return this.nextBusinessDayISO(maxIso);
      }

      return maxIso;
    },

    // --- deliveryDate validation helpers ---
    deliveryMinDateFor(product) {
      // // console.log('deliveryMinDateFor', product);
      // Earliest allowed date = default date (Today + 5 business days)
      return this.productMinDeliveryISO(product);
    },

    isISODate(s) {
      return typeof s === 'string' && /^\d{4}-\d{2}-\d{2}$/.test(s);
    },

    isoToTime(iso) {
      if (!this.isISODate(iso)) return NaN;
      const [y, m, d] = iso.split('-').map(Number);
      return new Date(y, m - 1, d, 0, 0, 0, 0).getTime();
    },
    productName(rowOrProduct) {
      const p = rowOrProduct?.product ?? rowOrProduct ?? {};
      return (
        p?.product_name ??
        p?.name ??
        p?.product?.product_name ??
        p?.product?.name ??
        `商品ID: ${p?.product_id ?? p?.id ?? 'unknown'}`
      );
    },

    async ensureBulkDeliveryValid(opts = {}) {
      const { silent = false, ask = true } = opts;

      const minIso = this.toISODate(this.addBusinessDays(new Date(), 0, this.holidays));
      const before = String(this.bulkDeliveryDate ?? '').trim();

      if (!this.isISODate(before)) {
        this.bulkDeliveryDate = minIso;
        return { changed: true, applied: true };
      }

      let after = before;

      if (after < minIso) after = minIso;
      if (this.isBlockedISO(after)) after = this.nextBusinessDayISO(after);

      if (after !== before) {
        // silent OR ask disabled -> apply without prompt
        if (silent || !ask) {
          this.bulkDeliveryDate = after;
          return { changed: true, applied: true };
        }

        // Ask user Yes/No
        const ok = await this.confirmAutoAdjust(
          `希望納期は祝日・土日を指定できないため、${after}（営業日）に自動調整しますか？`,
        );

        if (ok) {
          this.bulkDeliveryDate = after; // YES -> fix
          return { changed: true, applied: true };
        }

        // NO -> leave as-is
        return { changed: true, applied: false };
      }

      return { changed: false, applied: false };
    },

    async confirmAutoAdjust(message) {
      const res = await (window.Swal?.fire?.({
        icon: 'question',
        title: '日付の確認',
        text: message,
        showCancelButton: true,
        confirmButtonText: 'はい（自動調整する）',
        cancelButtonText: 'いいえ（このまま）',
        reverseButtons: true,
      }) || Promise.resolve({ isConfirmed: false }));

      return !!res?.isConfirmed;
    },

    async ensureDeliveryValid(row, opts = {}) {
      const { silent = false, ask = true } = opts;

      const minIso = this.deliveryMinDateFor(row?.product);
      const before = String(row?.deliveryDate ?? '').trim();

      if (!this.isISODate(before)) {
        row.deliveryDate = minIso;
        return { changed: true, applied: true };
      }

      let after = before;

      if (after < minIso) after = minIso;
      if (this.isBlockedISO(after)) after = this.nextBusinessDayISO(after);

      if (after !== before) {
        if (silent || !ask) {
          row.deliveryDate = after;
          return { changed: true, applied: true };
        }

        const ok = await this.confirmAutoAdjust(
          `希望納期は祝日・土日を指定できないため、${after}（営業日）に自動調整しますか？`,
        );

        if (ok) {
          const name = this.productName(row);
          row.deliveryDate = after; // YES -> fix

          await window.Swal?.fire?.({
            icon: 'success',
            title: '納期を自動調整しました',
            html: `
      <div style="text-align:left;line-height:1.7;font-size:14px;">
        <div><b>商品</b>：${name}</div>
        <div style="margin-top:6px;">
          <b>変更前</b>：<span style="color:#666;">${before || '(未入力)'}</span><br>
          <b>変更後</b>：<span style="font-weight:700;">${after}</span>（営業日）
        </div>
      </div>
    `,
            confirmButtonText: 'はい',
          });

          return { changed: true, applied: true };
        }

        return { changed: true, applied: false }; // NO -> keep
      }

      return { changed: false, applied: false };
    },

    holidaySet() {
      return new Set(Array.isArray(this.holidays) ? this.holidays : []);
    },

    isHolidayISO(iso) {
      return this.holidaySet().has(String(iso || '').trim());
    },

    isWeekendISO(iso) {
      if (!this.isISODate(iso)) return false;
      const [y, m, d] = iso.split('-').map(Number);
      const day = new Date(y, m - 1, d).getDay(); // 0=Sun..6=Sat
      return day === 0 || day === 6;
    },

    isBlockedISO(iso) {
      // block weekends + JP holidays
      return this.isWeekendISO(iso) || this.isHolidayISO(iso);
    },

    nextBusinessDayISO(fromIso) {
      // move forward until business day (skip weekends + holidays)
      let d;
      if (this.isISODate(fromIso)) {
        const [y, m, dd] = fromIso.split('-').map(Number);
        d = new Date(y, m - 1, dd);
      } else {
        d = new Date();
      }
      d.setHours(0, 0, 0, 0);

      const hs = this.holidaySet();
      while (true) {
        const day = d.getDay();
        const iso = this.toISODate(d);
        const isBiz = day !== 0 && day !== 6 && !hs.has(iso);
        if (isBiz) return iso;
        d.setDate(d.getDate() + 1);
      }
    },

    /**
     * Compute default delivery date:
     * Today + shipping business days (skip Sat/Sun/holidays)
     *
     * Reads shipping days from product (adjust field name as needed)
     */
    defaultDeliveryDateFor(product) {
      // Read shipping days from product (adjust keys to match your JSON)
      const shipDays =
        Number(
          product?.shipping_days ??
            product?.shipping_day ??
            product?.product?.shipping_days ??
            product?.product?.shipping_day ??
            product?.delivery_days ??
            0,
        ) || 0;

      // Today + (shipping days + 5) BUSINESS days
      const totalBizDays = Math.max(0, shipDays + 0);

      const result = this.addBusinessDays(new Date(), totalBizDays, this.holidays);
      const iso = this.toISODate(result);
      return this.isBlockedISO(iso) ? this.nextBusinessDayISO(iso) : iso;
    },

    bulkDeliveryDate: '',
    taxRounding: window.cart_tax_rounding || 'round',
    customDetailLayouts: {},
    customTypeLayouts: {},
    activeDetailLayout: null,
    // 値を丸めるユーティリティ
    roundByMode(value, mode = null, unit = null) {
      return window.TaxCalculator.roundByMode(
        value,
        mode || this.defaultTax?.rounding_mode,
        unit || this.defaultTax?.rounding_unit,
      );
    },
    async proceedToNext() {
      const closeLoading = () => {
        try {
          window.Swal?.close?.();
        } catch (_) {}
      };
      // 1) Show loading immediately
      window.Swal.fire({
        title: window.langs('lang.label_df39b851') || 'Preparing your cart…',
        html: `
        <div style="display:flex;align-items:center;justify-content:center;gap:12px;margin-top:8px;">
          <svg width="44" height="44" viewBox="0 0 24 24" aria-hidden="true" style="animation:spin 1s linear infinite;">
            <path fill="currentColor" d="M12 4a8 8 0 1 0 8 8h-2a6 6 0 1 1-6-6V4z"/>
          </svg>
          <div style="text-align:left;">
            <div style="font-weight:700;">${window.langs('lang.please_wait')}</div>
            <div style="opacity:.8;font-size:13px;">${window.langs('lang.label_97a61d90') || 'Syncing the latest cart data.'}</div>
          </div>
        </div>
        <style>
          @keyframes spin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }
        </style>
      `,
        allowOutsideClick: false,
        allowEscapeKey: false,
        showConfirmButton: false,
        didOpen: () => {
          // SweetAlert has built-in spinner too, but we use custom SVG above.
          // window.Swal.showLoading();
        },
      });
      // 最新状態を取得（サーバーと同期）
      try {
        await this.loadCart();
      } catch (e) {
        console.warn('カートの再取得に失敗:', e);
        window.Swal.fire('通信エラー', '最新のカート情報を取得できませんでした。', 'error');
        return;
      }
      // カートが空なら中断
      if (this.cartCount <= 0 || !Array.isArray(this.cart) || this.cart.length === 0) {
        window.Swal.fire('カートが空です', '商品を追加してから次へ進んでください。', 'info');
        return;
      }

      // 全アイテムのロット数 & 発注可否を確認
      for (const item of this.cart) {
        const product = item.product || {};
        const quantity = item.quantity ?? 1;

        // Lots ルール（validateQuantity 内で必要に応じて Swal 表示）
        const result = this.validateQuantity(product, quantity);
        if (!result.ok) return;

        // 発注不可（NOT_ORDERABLE）チェック
        const meta = this.statusMeta(product);
        if (meta?.key === 'NOT_ORDERABLE') {
          await (window.Swal?.fire?.({
            icon: 'info',
            title: `${meta.status_name ?? 'NOT_ORDERABLE'}`,
            text: `こちらの商品は発注できません。`,
            confirmButtonText: 'はい',
          }) || Promise.resolve());
          return;
        }
        if (product.del_flag === true) {
          await (window.Swal?.fire?.({
            icon: 'info',
            title: `発注不可`,
            text: `カート内に発注ができない商品が含まれています。`,
            confirmButtonText: 'はい',
          }) || Promise.resolve());
          return;
        }
      }
      closeLoading();
      // 3⃣ すべてOK → ページ遷移
      //window.location = window.nextRoute;
    },

    // Always an array
    get safeDepts() {
      const arr = this.selectedProduct?.depts;
      return Array.isArray(arr) ? arr : [];
    },

    // Deduplicate by a stable id
    get uniqueDepts() {
      const seen = new Set();
      const out = [];
      for (const item of this.safeDepts) {
        const id =
          item?.dept?.dept_id ??
          item?.dept_id ??
          item?.pivot_id ?? // if you have a pivot key
          null;

        // If no id, keep one instance per object reference to avoid dropping data
        const key = id ?? `noid-${out.length}`;
        if (!seen.has(key)) {
          seen.add(key);
          out.push(item);
        }
      }
      return out;
    },
    // --- Quantity validation against product.lots ---
    validateQuantity(productOrCartItem, quantity) {
      // Accept product object OR cart row (which has product nested)
      const lots = Number(productOrCartItem?.lots ?? productOrCartItem?.product?.lots ?? 0);
      const q = Number(quantity ?? 0);

      // No constraint if lots <= 0
      if (!Number.isFinite(lots) || lots <= 0) {
        this.canConfirm = true;
        return { ok: true };
      }

      // Quantity must be a multiple of lots (e.g., 2, 4, 6 ... if lots=2)
      if (q % lots !== 0) {
        this.canConfirm = false;
        window.Swal?.fire({
          icon: 'info',
          title: '注意',
          text: `発注数はロット数（${lots}）の倍数でお願いいたします。`,
          confirmButtonText: 'はい',
        });
        return { ok: false };
      }

      // OK
      this.canConfirm = true;
      return { ok: true };
    },

    formatYen(value, mode = this.taxRounding) {
      const num = this.roundByMode(value, mode);
      return window.formatNumber(num);
    },
    async fetchInitPayload() {
      try {
        const res = await axios.get(window.init_url, {
          headers: { 'X-Requested-With': 'XMLHttpRequest' },
        });
        const payload = res.data?.payload || null;

        if (payload) {
          // ✅ overwrite globals so your existing code keeps working
          window.cart_calculations = payload.cart_calculations || '{}';
          window.productStatusTypes = payload.productStatusTypes || [];
          window.jp_holidays = payload.jp_holidays || [];

          // If you want, also sync into component state immediately:
          try {
            this.cartCalculations = JSON.parse(window.cart_calculations || '{}');
          } catch {
            this.cartCalculations = {};
          }
          this.productStatusTypes = window.productStatusTypes;
          this.holidays = window.jp_holidays;
        }
        this.layoutHtml = res?.data?.layoutHtml || { type: {}, id: {}, default: {} };
        return res.data;
      } catch (e) {
        console.error('Failed to fetch init payload:', e);
        this.layoutHtml = { type: {}, id: {}, default: {} };
        return null;
      }
    },

    async init() {
      // ローディング状態の初期化
      this.loading = true;
      this.loadingMessage = 'カート情報を準備中...';
      this.showProgress = true;
      this.loadingProgress = 0;

      // Register rental-calc-started listener so the pending counter is driven by window events
      // (child blade components dispatch to window; Alpine $dispatch goes to window as well)
      window.addEventListener('rental-calc-started', (e) => this.onRentalCalcStarted(e));

      // Add listener for global price_changed_products notifications
      const tenantName =
        (typeof tenant !== 'undefined' && tenant?.tenant_name) ||
        window.tenant?.tenant_name ||
        (window.location.pathname.split('/')[2] ?? '');
      window.addEventListener('notify:update:' + tenantName, (e) => {
        const detail = e.detail;
        if (detail && Array.isArray(detail.price_changed_products) && detail.price_changed_products.length > 0) {
          const changedClientIds = new Set(detail.price_changed_products.map((p) => p.product_id));
          let foundMatches = false;

          Object.values(this.carts).forEach((cat) => {
            if (Array.isArray(cat.products)) {
              cat.products.forEach((p) => {
                if (p?.product?.product_id && changedClientIds.has(p.product.product_id)) {
                  foundMatches = true;
                  p.product.price_changed = true;
                }
              });
            }
          });

          if (foundMatches) {
            this.hasPriceChangedItems = true;
            this.priceChangedProducts = detail.price_changed_products;
            this.pricesAccepted = false;
            this.updateCanConfirm();

            // Check if we have new product IDs that we haven't reloaded for yet
            const currentProductIds = new Set(detail.price_changed_products.map((p) => p.product_id));
            const hasNewProductIds = Array.from(currentProductIds).some(
              (id) => !this.lastPriceChangeProductIds.has(id),
            );

            // Reload cart only once when new price changes are detected
            if (hasNewProductIds && !this.priceChangedReloadInProgress) {
              this.priceChangedReloadInProgress = true;
              this.lastPriceChangeProductIds = currentProductIds;
              this.loadCart().finally(() => {
                this.priceChangedReloadInProgress = false;
              });
            }
          }
        }
      });

      try {
        this.loadingMessage = '設定データを読み込み中...';
        this.loadingProgress = 5;

        // ✅ 1) fetch cached init payload first
        await this.fetchInitPayload();
        // 初期データの読み込みと解析
        this.loadingMessage = '設定データを読み込み中...';
        this.loadingProgress = 10;

        // リダイレクトURLの読み込み
        this.redirectUrl = document.getElementById('redirectUrl')?.value || '';

        // カテゴリレイアウトJSONをcustomDetailLayoutsに解析
        const layoutsJson = document.getElementById('categoryLayoutsJson')?.value;

        if (layoutsJson) {
          try {
            const layoutArray = JSON.parse(layoutsJson);
            if (Array.isArray(layoutArray)) {
              layoutArray.forEach((layout) => {
                const catId = layout.category_id;
                const catType = layout.category_type;
                const detailLayout = layout.detail_layout?.layout;
                if (detailLayout) {
                  if (catId) this.customDetailLayouts[catId] = detailLayout;
                  if (catType && !this.customTypeLayouts[catType]) this.customTypeLayouts[catType] = detailLayout;
                }
              });
            }
          } catch (e) {
            console.error('Invalid layout JSON:', e);
          }
        }

        this.loadingProgress = 20;

        // オプションのカート計算
        const cartCalculationsJson = window.cart_calculations;
        if (cartCalculationsJson) {
          try {
            this.cartCalculations = JSON.parse(cartCalculationsJson);
          } catch (e) {
            console.error('カート計算JSONの解析に失敗しました:', e);
            this.cartCalculations = {};
          }
        }

        this.loadingProgress = 30;

        // オプションのcategoryLayouts（customDetailLayoutsとは別）
        const categoryLayoutEl = document.getElementById('categoryLayoutsJson');
        if (categoryLayoutEl?.value) {
          try {
            this.categoryLayouts = JSON.parse(categoryLayoutEl.value);
          } catch {
            this.categoryLayouts = [];
          }
        }

        this.loadingProgress = 40;

        // グローバルローディングオーバーレイを表示
        this.activeModal = 'global_loading';
        this.loadingStartTime = Date.now();
        this.loadingTimer = setInterval(() => {
          this.loadingTime = Math.floor((Date.now() - this.loadingStartTime) / 1000);
        }, 1000);

        // 並列フェッチの実行
        this.loadingMessage = 'カートデータを読み込み中...';

        const results = await Promise.allSettled([
          this.loadCart().then(() => {
            this.loadingMessage = 'カートデータを読み込みました';
            this.loadingProgress = 70;
          }),
          this.fetchAllStores().then(() => {
            this.loadingMessage = '店舗情報を読み込みました';
            this.loadingProgress = 85;
          }),
        ]);

        // エラーログ
        results.forEach((r, i) => {
          if (r.status === 'rejected') {
            const taskName = i === 0 ? 'カートデータの読み込み' : '店舗情報の読み込み';
            console.error(`タスク ${i} (${taskName})が失敗しました:`, r.reason);
          }
        });

        // 自動更新の設定
        this.loadingMessage = '自動更新を設定中...';
        this.loadingProgress = 90;

        // 15分ごとに自動更新（現在読み込み中の場合はスキップ）
        this._cartRefreshInterval = setInterval(() => {
          if (!this.loading) this.syncCartPrices();
        }, 900000);

        // ちらつき防止のためのローダーの最小表示時間を確保
        const elapsedTime = Date.now() - (this.loadingStartTime || Date.now());
        const remainingTime = Math.max(0, 600 - elapsedTime);

        if (remainingTime > 0) {
          await new Promise((resolve) => setTimeout(resolve, remainingTime));
        }

        // 完了アニメーション
        this.loadingProgress = 100;
        this.loadingMessage = 'カートの準備が完了しました';

        // 少し遅延を入れて100%の表示を見せる
        await new Promise((resolve) => setTimeout(resolve, 200));

        // モーダルの状態を更新
        const allSucceeded = results.every((r) => r.status === 'fulfilled');
        this.activeModal = allSucceeded ? null : 'global_error';
      } catch (error) {
        console.error('カート初期化に失敗しました:', error);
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

        // コンポーネント破棄時のクリーンアップ（オプション）
        // window.addEventListener('beforeunload', () => clearInterval(this._cartRefreshInterval));
      }
    },

    attachQuantityWatchers() {
      this.$nextTick(() => {
        this.carts.forEach((cat) => {
          cat.products.forEach((p) => {
            if (p?.quantity) {
              if (this.watchedProducts.has(p)) return;
              this.watchedProducts.add(p);

              let init = false;
              let t = null;
              this.$watch(
                () => p.quantity,
                (val) => {
                  if (!init) {
                    init = true;
                    return;
                  }
                  if (val == null || isNaN(val) || val < 0) return;
                  if (!p.cart_id) return;
                  clearTimeout(t);
                  t = setTimeout(() => this.updateCart(p), 400);
                },
              );
            }
          });
        });
      });
      // this.$watch(
      //   () => p.quantity,
      //   (val, oldVal) => {
      //     if (val == null || isNaN(val) || val < 0) return;
      //     if (!p.cart_id) return;

      //     //  Prevent invalid quantities early
      //     const v = this.validateQuantity(p?.product ?? null, Number(val));
      //     if (!v.ok) {
      //       // revert to old value when invalid
      //       p.quantity = oldVal;
      //       return;
      //     }

      //     clearTimeout(t);
      //     t = setTimeout(() => this.updateCart(p), 400);
      //   },
      // );
    },

    async loadCart() {
      try {
        // Fetch pre-rendered layouts from server if not loaded yet
        if (this.init_url && (!this.layoutHtml || !this.layoutHtml.default)) {
          try {
            const initRes = await axios.get(this.init_url);
            this.layoutHtml = initRes.data?.layoutHtml || { type: {}, id: {}, default: {} };
          } catch (err) {
            console.warn('Failed to load layoutHtml from init endpoint:', err);
            this.layoutHtml = { type: {}, id: {}, default: {} };
          }
        }

        const tenantName = window.tenant?.tenant_name || window.location.pathname.split('/')[2] || 'default';

        this.loading = true;
        this.allItems = [];
        this.carts = [];

        // 同一商品が複数ページに跨る場合の重複排除用（product_id が無い場合は item の参照で受け入れ）
        const seen = new Set();

        const res = await axios.get(
          `/api/backend/${tenantName}/orders_carts?parent_main_category_id=${window.parent_main_category_id}`,
          {
            params: { per_page: 'all' },
          },
        );

        const rawData = res?.data?.data ?? {};
        const payload = rawData?.data ?? {};

        // tax: use API payload, else initial defaultTax from settings (e.g. 0%), never assume 10%
        const tax = payload?.tax;
        this.default_tax = Number(tax?.tax_percentage ?? this.defaultTax?.tax_percentage ?? 0);

        // tax 以外をアイテムに変換
        const pageItems = Object.entries(payload)
          .filter(([key, value]) => key !== 'tax' && typeof value === 'object' && !Array.isArray(value))
          .map(([, value]) => value);

        const fujiId = window.Laravel?.tenants?.FUJI;
        const isFuji = fujiId && (window.tenant?.tenant_name || '').toLowerCase() === fujiId;

        // 重複排除しながら蓄積
        for (const item of pageItems) {
          const pid = item?.product?.product_id ?? null;
          let key = pid != null ? `p:${pid}` : `r:${String(item)}`; // product_id 優先

          // For Fuji, item_7 (Management Code) is a discriminator for line-item uniqueness
          if (isFuji) {
            const item7 = item?.tenant_define?.item_7 ?? item?.item_7 ?? '';
            key += `_i7:${item7}`;
          }

          if (!seen.has(key)) {
            seen.add(key);
            this.allItems.push(item);
          }
        }

        // ===== 在庫・状態メタからメッセージ付与 =====
        const items = Array.isArray(this.allItems) ? this.allItems : [];
        for (const item of items) {
          const p = item?.product;
          if (!p) continue; // 念のため

          const meta = this.statusMeta(p);

          // 共通のメッセージビルダー（必要に応じて拡張）
          const msgFor = (m) => {
            const name = m?.status_name ?? m?.key ?? 'NOT_ORDERABLE';
            switch (m?.key) {
              case 'NOT_ORDERABLE':
                return `こちらの商品は発注できません。`;
              case 'PRIVATE':
                return `こちらの商品は発注できません。`;
              // case 'OUT_OF_STOCK':
              //   return `現在「${name}」です。カート追加・数量変更はできません。`;
              // case 'DISCONTINUED':
              //   return `「${name}」のため、表示のみ・発注不可です。`;
              // case 'DRAFT':
              //   return `「${name}」のため、管理用途のみ・発注不可です。`;
              // case 'PAUSED':
              //   return `「${name}」のため、一時的に発注できません。`;
              // case 'RESTRICTED':
              //   return `「${name}」のため、条件付きでのみ発注可能です（権限/店舗/期間等）。`;
              // case 'PREORDER':
              //   return `「${name}」です。納品は将来日付になります。`;
              default:
                return null; // 特に文言不要
            }
          };

          const m = msgFor(meta);
          if (m) {
            // フロント表示用のメッセージと、ロジック用のフラグをセット
            p.status_message = m;
            p.can_order = !['NOT_ORDERABLE', 'OUT_OF_STOCK', 'DISCONTINUED', 'DRAFT', 'PAUSED'].includes(meta?.key);
          } else {
            // 何も該当しない場合は通常扱い
            p.status_message = '';
            p.can_order = true;
          }
          if (p.del_flag === true) {
            p.status_message = `こちらの商品は、発注できません。`;
            p.can_order = false;
          }
        }

        // ===== カテゴリごとに集計 =====
        this.carts = this.groupByCategory(this.allItems);

        for (const cat of this.carts) {
          cat.layoutHtml = this.resolvedCartHtml(cat);
        }

        // 1) Decide a global bulk date if you want one:
        //    Option A: keep as "today + 7 business days" (independent of product)
        this.bulkDeliveryDate = this.bulkMinDeliveryISO();
        this.ensureBulkDeliveryValid({ silent: true });

        // 2) Default each item deliveryDate if empty (like your Blade x-init)
        for (const cat of this.carts) {
          for (const row of cat.products) {
            const def = this.defaultDeliveryDateFor(row?.product);

            // If empty -> default
            if (!row.deliveryDate || String(row.deliveryDate).trim() === '') {
              row.deliveryDate = def;
              continue;
            }

            // If earlier than default -> force to default (silent)
            this.ensureDeliveryValid(row, { silent: true });
          }
        }

        // 発注可否を更新（NOT_ORDERABLE 等が含まれる場合は false にする等）
        this.updateCanConfirm();

        // 価格変更チェック（latest_with_warning ポリシーのみ）
        this.detectPriceChanges();

        // 税金計算を最新化
        // If there are rental items: calculate_rental first, then tax (syncAllRentalPrices calls refreshTaxCalculations internally)
        // If no rental items: calculate tax directly
        const hasRentals = this.carts.flatMap((c) => c.products).some((i) => this.isRental(i.product));
        if (hasRentals) {
          await this.syncAllRentalPrices();
        } else {
          await this.refreshTaxCalculations();
        }
      } catch (error) {
        console.error('カート取得失敗:', error);
        this.carts = [];
        this.canConfirm = false;
      } finally {
        // 監視はデータが入ってからで十分
        if (this.allItems?.length) {
          this.attachQuantityWatchers();
        }
        this.loading = false;
      }
    },

    async fetchAllStores() {
      const tn = window.tenant?.tenant_name || window.location.pathname.split('/')[2] || 'default';
      const res = await window.axios.get(`/api/backend/${tn}/stores`, {
        params: { per_page: 'all' },
      });
      // The API returns { status: 200, data: [...] } for per_page=all
      this.availableStores = Array.isArray(res.data?.data) ? res.data.data : res.data?.data?.data || [];
    },

    /**
     * 価格変更チェック (latest_with_warning ポリシー専用)
     * カート内の unit_price_at_add と商品マスタ現在価格を比較する
     */
    detectPriceChanges() {
      const policy = window.orderPricePolicy ?? 'fixed_at_cart';
      if (policy !== 'latest_with_warning') {
        // fixed_at_cart: no check needed
        this.hasPriceChangedItems = false;
        this.priceChangedProducts = [];
        return;
      }

      const changed = [];

      for (const cat of this.carts || []) {
        for (const row of cat.products || []) {
          const snapshotPrice = row.unit_price_at_add != null ? parseFloat(row.unit_price_at_add) : null;
          const currentPrice = row.product?.default_price != null ? parseFloat(row.product.default_price) : null;

          if (snapshotPrice === null || currentPrice === null) continue;

          if (Math.abs(snapshotPrice - currentPrice) > 0.001) {
            changed.push({
              product_id: row.product?.product_id,
              product_name: row.product?.product_name,
              old_price: snapshotPrice,
              new_price: currentPrice,
            });
          }
        }
      }

      this.priceChangedProducts = changed;
      this.hasPriceChangedItems = changed.length > 0;

      // Reset acceptance whenever price data refreshes
      if (this.hasPriceChangedItems) {
        this.pricesAccepted = false;
      }
    },

    /**
     * ユーザーが価格変更を承認するアクション
     */
    async acceptNewPrices() {
      this.loading = true;
      try {
        const tenantName =
          (typeof tenant !== 'undefined' && tenant?.tenant_name) ||
          window.tenant?.tenant_name ||
          (window.location.pathname.split('/')[2] ?? '');
        // DB上の価格を最新の価格に更新して永続化する
        await window.axios.post(`/api/backend/${tenantName}/orders_carts/sync_prices`);
        // Force UI update
        this.updateCanConfirm();

        window.Swal?.fire({
          icon: 'success',
          title: '価格を確認しました',
          text: '新しい価格で発注を続けることができます。',
          timer: 1500,
          showConfirmButton: false,
        });
        // 再度カートを読み込んで最新状態にする
        await this.loadCart();

        this.pricesAccepted = true;
        this.hasPriceChangedItems = false;
        this.priceChangedProducts = [];
        this.lastPriceChangeProductIds.clear();
      } catch (err) {
        console.error('Failed to accept new prices', err);
        // エラー時でもフラグは立てておく
        this.pricesAccepted = true;
        this.hasPriceChangedItems = false;
        this.lastPriceChangeProductIds.clear();
      } finally {
        this.loading = false;
      }
    },

    /**
     * カートの価格を最新マスタに同期する（再読み込みボタン用）
     */
    async syncCartPrices() {
      this.loading = true;
      try {
        const tenantName =
          (typeof tenant !== 'undefined' && tenant?.tenant_name) ||
          window.tenant?.tenant_name ||
          (window.location.pathname.split('/')[2] ?? '');
        // 同期APIを呼び出し
        await window.axios.post(`/api/backend/${tenantName}/orders_carts/sync_prices`);

        // 再度カートを読み込む
        await this.loadCart();

        // 警告等リセット
        this.pricesAccepted = true;
        this.hasPriceChangedItems = false;
        this.priceChangedProducts = [];
      } catch (err) {
        console.error('Failed to sync cart prices', err);
        // エラーでもとりあえずloadCartしておく
        await this.loadCart();
      }
    },

    async refreshSummaryBudget() {
      try {
        const mainCategoryId = Number(window.parent_main_category_id || 0);
        if (!mainCategoryId) {
          this.summaryBudgetInfo = null;
          return;
        }
        if (!this.orderStore) {
          this.summaryBudgetInfo = null;
          return;
        }
        const tenantName =
          (typeof tenant !== 'undefined' && tenant?.tenant_name) ||
          window.tenant?.tenant_name ||
          (window.location.pathname.split('/')[2] ?? '');
        const params = { main_category_id: mainCategoryId, store_id: this.orderStore };
        const res = await window.axios.get(`/api/backend/${tenantName}/widget/main-category-usage`, { params });
        this.summaryBudgetInfo = res?.data?.data ?? res?.data ?? null;
      } catch (e) {
        console.error('Failed to load summary budget (残予算)', e);
        this.summaryBudgetInfo = null;
      }
    },

    get summaryRemainingBudget() {
      const info = this.summaryBudgetInfo;
      if (!info) return null;
      const budget = Number(info.budget ?? 0);
      const used = Number(info.this_month ?? 0);
      if (budget >= 999999999999) return null;
      const remaining = budget - used;
      return remaining >= 0 ? remaining : 0;
    },

    groupByCategory(items) {
      const map = new Map();
      items.forEach((item) => {
        const cat = item.product.product_categories?.category1;
        const catId = cat?.category_id ?? 0;
        if (!map.has(catId)) {
          map.set(catId, {
            id: catId,
            name: cat?.category_name ?? '未分類',
            type: cat?.category_type ?? null,
            products: [],
          });
        }
        map.get(catId).products.push(item);
      });
      return Array.from(map.values());
    },

    // Server-rendered cart HTML (for categories) -> moved to bottom or using existing resolvedCartHtml
    // (I will remove the redundant resolveCartHtml I added)

    evaluateFormula(formula, items) {
      try {
        return new Function('items', 'return ' + formula)(items);
      } catch (e) {
        // // console.log(e);
        window.Swal.fire({
          icon: 'error',
          title: window.langs('lang.error_evaluation') || 'Formula Evaluation Error',
          html: `<strong>${e.message}</strong><br><pre style="white-space: pre-wrap; text-align: left;">${e.stack}</pre>`,
          confirmButtonText: 'はい',
        });
        return 0;
      }
    },

    subtotal(categoryId, items) {
      const res = this.taxResults?.categories?.[String(categoryId)];
      if (res) return res.subtotal;

      const f = this.cartCalculations['category_id_' + categoryId]?.subtotal;
      const list = Array.isArray(items) ? items : [];
      if (!f || list.some((it) => this.isRental(it)))
        return list.reduce((s, it) => s + this.perItemSubtotal(it, false), 0);

      return this.evaluateFormula(
        f,
        // Passing round: false to ensure the formula works on raw high-precision values
        list.map((it) => ({ ...it, __subtotal__: this.perItemSubtotal(it, false) })),
      );
    },

    tax(categoryId, items) {
      const res = this.taxResults?.categories?.[String(categoryId)];
      if (res) return res.tax;

      const f = this.cartCalculations['category_id_' + categoryId]?.tax;
      const list = Array.isArray(items) ? items : [];

      if (!f || list.some((it) => this.isRental(it))) {
        const r = window.TaxCalculator.calculateMany(
          list,
          (it) => this.perItemSubtotal(it, false),
          (it) => {
            const pct =
              Number(it?.tax_percentage) || Number(this.default_tax) || Number(this.defaultTax?.tax_percentage) || 0;
            return {
              ...this.defaultTax,
              tax_percentage: pct,
            };
          },
          {
            defaultScope: this.defaultTax?.apply_scope || 'total',
            groupByCategory: () => categoryId,
          },
        );
        return Number(r.tax ?? r.totalTax ?? 0) || 0;
      }

      const dt = Number.isFinite(Number(this.default_tax))
        ? Number(this.default_tax)
        : (Number(this.defaultTax?.tax_percentage) ?? 0);
      const sane = list.map((it) => ({
        ...it,
        tax_percentage: Number(it?.tax_percentage) || dt,
        __subtotal__: this.perItemSubtotal(it, false),
      }));
      const resFormula = this.evaluateFormula(f, sane);
      return window.TaxCalculator.roundByMode(
        Number.isNaN(resFormula) ? 0 : resFormula,
        this.defaultTax?.rounding_mode || 'round',
        this.defaultTax?.rounding_unit || 1,
      );
    },

    totalPayment(categoryId, items) {
      const res = this.taxResults?.categories?.[String(categoryId)];
      if (res) return res.total;

      const f = this.cartCalculations['category_id_' + categoryId]?.total_payment;
      const list = Array.isArray(items) ? items : [];

      if (!f || list.some((it) => this.isRental(it))) {
        const r = window.TaxCalculator.calculateMany(
          list,
          (it) => this.perItemSubtotal(it, false),
          (it) => {
            const pct =
              Number(it?.tax_percentage) || Number(this.default_tax) || Number(this.defaultTax?.tax_percentage) || 0;
            return {
              ...this.defaultTax,
              tax_percentage: pct,
            };
          },
          {
            defaultScope: this.defaultTax?.apply_scope || 'total',
            groupByCategory: () => categoryId,
          },
        );
        return Number(r.total ?? r.total_payment ?? r.grandTotal ?? 0) || 0;
      }

      const dt = Number.isFinite(Number(this.default_tax))
        ? Number(this.default_tax)
        : (Number(this.defaultTax?.tax_percentage) ?? 0);
      const sane = list.map((it) => ({
        ...it,
        tax_percentage: Number(it?.tax_percentage) || dt,
        __subtotal__: this.perItemSubtotal(it, false),
      }));
      const resFormula = this.evaluateFormula(f, sane);
      return window.TaxCalculator.roundByMode(
        Number.isNaN(resFormula) ? 0 : resFormula,
        this.defaultTax?.rounding_mode || 'round',
        this.defaultTax?.rounding_unit || 1,
      );
    },

    normalizeItems(items, defaultTax) {
      //Debug tip (to catch the first bad item fast)
      // for (const c of items || []) {
      //   const default_price = Number(c?.product?.default_price);
      //   const qty  = Number(c?.quantity);
      //   const pct  = Number(c?.tax_percentage);
      //   const maybe = (Number.isFinite(lots) ? lots : 0) *
      //                 (Number.isFinite(qty)  ? qty  : 0) *
      //                 (1 + (Number.isFinite(pct) ? pct : Number(this.default_tax) || 10) / 100);
      //   if (Number.isNaN(maybe)) console.warn('Bad item:', c);
      // }
      return (items || []).map((cart) => {
        const default_price = Number(cart?.product?.default_price);
        const qty = Number(cart?.quantity);
        const pct = Number(cart?.tax_percentage);
        return {
          ...cart,
          quantity: Number.isFinite(qty) ? qty : 0,
          tax_percentage: Number.isFinite(pct) ? pct : defaultTax,
          product: {
            ...(cart?.product || {}),
            default_price: Number.isFinite(default_price) ? default_price : 0,
          },
        };
      });
    },

    get totalSubtotalSum() {
      return this.taxResults?.grandTotal?.subtotal || 0;
    },
    get totalTaxSum() {
      return this.taxResults?.grandTotal?.tax || 0;
    },
    get totalPaymentSum() {
      return this.taxResults?.grandTotal?.total || 0;
    },
    get totalItemCount() {
      return this.carts.reduce((sum, category) => {
        return sum + category.products.reduce((ps, p) => ps + (Number(p.quantity) || 0), 0);
      }, 0);
    },

    formatNumber(num) {
      return window.formatNumber(num);
    },

    async applyBulkDate() {
      if (!this.isISODate(this.bulkDeliveryDate)) {
        this.bulkDeliveryDate = this.bulkMinDeliveryISO();
      }

      const bulkRes = await this.ensureBulkDeliveryValid({ silent: false, ask: true });
      if (bulkRes?.changed && bulkRes?.applied === false) return; // user refused bulk fix

      const changes = []; // <-- collect per-product adjustments

      for (const category of this.carts) {
        for (const row of category.products) {
          const before = String(row.deliveryDate || '').trim();

          row.deliveryDate = this.bulkDeliveryDate;

          const res = await this.ensureDeliveryValid(row, { silent: false, ask: true });
          if (res?.changed && res?.applied === false) return; // user refused a product fix

          const after = String(row.deliveryDate || '').trim();
          if (before !== after) {
            const name =
              row?.product?.product_name ?? row?.product?.name ?? `商品ID: ${row?.product?.product_id ?? 'unknown'}`;
            changes.push({ name, before: before || '(未入力)', after });
          }
        }
      }

      // show once (only if there were changes)
      if (changes.length) {
        const html = changes
          .slice(0, 20)
          .map((c) => `• <b>${c.name}</b><br><span style="color:#666">${c.before}</span> → <b>${c.after}</b>（営業日）`)
          .join('<br><br>');

        await window.Swal?.fire?.({
          icon: 'success',
          title: '一括納期の調整結果',
          html: `
        <div style="text-align:left;line-height:1.6;font-size:13px;">
          ${html}
          ${changes.length > 20 ? `<div style="margin-top:10px;color:#666;">他 ${changes.length - 20} 件…</div>` : ''}
        </div>
      `,
          confirmButtonText: 'はい',
        });
      }
    },

    async removeProduct(cart_id) {
      if (!cart_id) return;
      try {
        const tn = window.tenant?.tenant_name || window.location.pathname.split('/')[2] || 'default';
        const response = await window.axios.delete(`/api/backend/${tn}/orders_carts/${cart_id}`);
        if ([200, 201].includes(response.status)) {
          this.carts = this.carts
            .map((category) => ({
              ...category,
              products: category.products.filter((p) => p.cart_id !== cart_id),
            }))
            .filter((category) => category.products.length > 0);
          this.updateCanConfirm();
        }
      } catch (error) {
        console.error('Failed to remove product:', error);
      }
    },

    updateCanConfirm() {
      this.canConfirm = this.carts.some((cart) => cart.products.length > 0);
    },
    get consumptionTaxPercent() {
      const dt = Number(this.default_tax);
      return Number.isFinite(dt) ? dt : 10; // fallback
    },
    get consumptionTaxAmount() {
      // 円単位の丸めを適用して合計税額を返却
      return this.roundByMode(this.totalTaxSum, this.taxRounding);
    },

    openBlockingSwalLoading(message = 'HQに送信中です…📡') {
      if (!window.Swal?.fire) return;

      window.Swal.fire({
        html: `
          <div style="display:flex; flex-direction:column; align-items:center; gap:12px;">
            
            <div class="hq-loader">
              <div class="dot"></div>
              <div class="dot"></div>
              <div class="dot"></div>
            </div>
    
            <div style="font-size:16px; font-weight:600;">
              ${message}
            </div>
    
            <div style="font-size:12px; color:#888;">
              少々お待ちください…
            </div>
          </div>
        `,
        allowOutsideClick: false,
        allowEscapeKey: false,
        allowEnterKey: false,
        showConfirmButton: false,
        background: '#fff',
        backdrop: 'rgba(0,0,0,0.4)',
        didOpen: () => {
          const style = document.createElement('style');
          style.innerHTML = `
            .hq-loader {
              display:flex;
              gap:8px;
            }
            .hq-loader .dot {
              width:10px;
              height:10px;
              background:#10b981; /* emerald */
              border-radius:50%;
              animation: bounce 1.2s infinite ease-in-out;
            }
            .hq-loader .dot:nth-child(2) { animation-delay: 0.2s; }
            .hq-loader .dot:nth-child(3) { animation-delay: 0.4s; }
    
            @keyframes bounce {
              0%, 80%, 100% { transform: scale(0); opacity:0.5; }
              40% { transform: scale(1); opacity:1; }
            }
          `;
          document.head.appendChild(style);
        },
      });
    },
    closeBlockingSwalLoading() {
      try {
        window.Swal?.close?.();
      } catch (_) {}
    },

    async confirmOrder() {
      //const // dbg = (...args) => // console.log('[order/details confirmOrder]', ...args);

      // Block if price changes are not acknowledged (latest_with_warning policy)
      if (this.hasPriceChangedItems && !this.pricesAccepted) {
        window.Swal?.fire?.({
          icon: 'warning',
          title: '価格変更の確認が必要です',
          text: 'カート内の商品の価格が変更されています。新しい価格を確認・承認してから発注してください。',
          confirmButtonText: '戻る',
        });
        return;
      }

      let hadAdjust = false;
      // Block reasons to check (strongest first)
      for (const cart of this.carts || []) {
        const products = Array.isArray(cart.products) ? cart.products : [];
        for (const product of products) {
          const p = product.product;
          if (this.isRental(p)) continue;

          //// console.log(product.product);
          const before = String(product.deliveryDate || '').trim();
          // ensureDeliveryValid will:
          // - set default if empty
          // - clamp to per-product min
          // - shift weekend/holiday to next biz day
          const res = await this.ensureDeliveryValid(product, {
            silent: false,
            ask: true,
          });

          // If date needed fixing but user said NO -> stop confirmation
          if (res?.changed && res?.applied === false) {
            return; // leave it as-is, user refused auto-fix
          }
          const after = String(product.deliveryDate || '').trim();
          if (before !== after) hadAdjust = true;

          const meta = this.statusMeta(product.product);
          //// console.log(meta);

          if (meta?.key === 'NOT_ORDERABLE') {
            window.Swal?.fire?.({
              icon: 'info',
              title: '発注不可',
              text: `カート内に発注ができない商品が含まれています。`,
              confirmButtonText: 'はい',
            });
            return;
          }
          if (product.product.del_flag === true) {
            await (window.Swal?.fire?.({
              icon: 'info',
              title: `発注不可`,
              text: `カート内に発注ができない商品が含まれています。`,
              confirmButtonText: 'はい',
            }) || Promise.resolve());
            return;
          }
        }
      }
      if (hadAdjust) {
        await window.Swal?.fire?.({
          icon: 'info',
          title: '納期の確認',
          text: '希望納期が商品ごとの最短納期・営業日に合うよう自動調整されました。内容をご確認ください。',
          confirmButtonText: 'はい',
        });
        return; // stop submit so user can review the adjusted dates
      }

      const storesArray = Array.isArray(this.user_stores) ? this.user_stores : (this.user_stores?.target ?? []); // fallback if it's Proxy-wrapped

      // Convert to keyed object
      const storeMap = {};
      for (const s of storesArray) {
        if (!s.store) continue;
        const store = s.store;
        const prices = Array.isArray(store.store_main_category_prices)
          ? store.store_main_category_prices
          : Array.isArray(store.storeMainCategoryPrices)
            ? store.storeMainCategoryPrices
            : [];
        const monthly_price = prices.length ? prices.reduce((sum, r) => sum + (Number(r.price) || 0), 0) : 0;
        const used_monthly_price = prices.length
          ? prices.reduce((sum, r) => sum + (Number(r.used_monthly_price) || 0), 0)
          : 0;
        storeMap[store.store_id] = {
          store_id: store.store_id,
          store_name: store.store_name,
          store_cd: store.store_cd,
          store_main_category_prices: prices,
          used_monthly_price: used_monthly_price,
          monthly_price: monthly_price,
        };
      }

      if (this.confirming) return;

      const result = await window.Swal.fire({
        title: window.Lang.confirmed,
        text: window.Lang.action_cannot_be_undone,
        icon: 'info',
        showCancelButton: true,
        confirmButtonColor: '#f59e0b',
        cancelButtonColor: '#3085d6',
        confirmButtonText: window.Lang.yes,
        cancelButtonText: window.Lang.cancel,
      });

      if (!result.isConfirmed) return;

      const tenantName = window.tenant?.tenant_name || window.location.pathname.split('/')[2] || 'default';

      if (!this.orderStore) {
        return window.Swal.fire({
          icon: 'warning',
          title: '入力エラー',
          html: '発注店舗を選択してください。',
          confirmButtonText: 'はい',
          confirmButtonColor: '#f59e0b',
        });
      }
      if (!this.deliverStore) {
        return window.Swal.fire({
          icon: 'warning',
          title: '入力エラー',
          html: '納品先の店舗を選択してください。',
          confirmButtonText: 'はい',
          confirmButtonColor: '#f59e0b',
        });
      }

      // ASCON and FUJI: order.item_1 and item_2 are required
      const tn = (tenant?.tenant_name ?? window.tenant?.tenant_name ?? '').toString().toLowerCase();
      if (tn === 'ascon' || tn === 'fuji') {
        const labels = window.orderFieldLabels || {};
        const label1 = labels.item_1 || '項目1';
        const label2 = labels.item_2 || '項目2';
        const v1 = String(this.form?.item_1 ?? '').trim();
        const v2 = String(this.form?.item_2 ?? '').trim();
        if (!v1 || !v2) {
          const missing = [];
          if (!v1) missing.push(label1);
          if (!v2) missing.push(label2);
          return window.Swal.fire({
            icon: 'warning',
            title: '入力エラー',
            html: `発注情報の必須項目が未入力です：${missing.join('・')}`,
            confirmButtonText: 'はい',
            confirmButtonColor: '#f59e0b',
          });
        }
      }

      const cartData = this.carts.flatMap((category) =>
        category.products.map((product) => ({
          cart_id: product.cart_id,
          deliveryDate: product.deliveryDate,
          isRental: this.isRental(product.product),
        })),
      );

      const missingDateItems = cartData.filter((item) => {
        if (item.isRental) return false;
        return !item.deliveryDate || item.deliveryDate.trim() === '';
      });

      if (missingDateItems.length > 0) {
        //  Debug log
        console.group('%c[Missing deliveryDate items]', 'color: red; font-weight: bold;');
        missingDateItems.forEach((item, i) => {
          // // console.log(`%c#${i + 1}`, 'color: orange; font-weight: bold;');
          // // console.log('cart_id:', item.cart_id);
          // // console.log('full item:', item);
          // // console.log('---------------------------------------');
        });
        console.groupEnd();

        window.Swal.fire({
          icon: 'warning',
          title: '入力エラー',
          html: `<p>納期希望日が入力されていない商品があります。すべて入力してください。</p>`,
          confirmButtonText: 'はい',
          confirmButtonColor: '#f59e0b',
        });
        return;
      }

      const cartIds = this.carts.flatMap((c) => c.products.map((p) => p.cart_id)).sort();
      const submissionKey = 'cart_lock_' + cartIds.join('_');
      const ten_man_flag = Number(this.totalSubtotalSum) >= 100000;
      // dbg('confirm start', {
      //   totalSubtotalSum: Number(this.totalSubtotalSum),
      //   ten_man_flag,
      //   orderStore: this.orderStore,
      //   parent_main_category_id: Number(window.parent_main_category_id || 0),
      // });

      if (ten_man_flag) {
        // dbg('10man warning trigger', { threshold: 100000, total: Number(this.totalSubtotalSum) });
        // 2nd confirmation dialog for big orders
        const confirmHighAmount = await window.Swal.fire({
          icon: 'warning',
          title: '金額確認',
          html: `
      <p>発注の合計金額が10万円を超えています。<br>発注確定してよろしいですか？</p>
      <div style="margin-top:.5rem;font-size:.9rem;opacity:.8">
        合計: ${window.formatNumber(Number(this.totalSubtotalSum))}円
      </div>
    `,
          showCancelButton: true,
          confirmButtonColor: '#f59e0b',
          cancelButtonColor: '#3085d6',
          confirmButtonText: 'はい',
          cancelButtonText: '中止',
          focusCancel: true,
        });
        // dbg('10man warning result', confirmHighAmount);

        if (!confirmHighAmount.isConfirmed) {
          // dbg('10man warning cancelled by user');
          return;
        }
      }

      const totalExTax = Number(this.totalSubtotalSum);
      const targetStore = storeMap?.[this.orderStore];
      const mainCategoryId = Number(window.parent_main_category_id || 0);

      let overBudget = false;

      // Budget check by selected main category:
      // used_monthly_price + current order amount >= category budget price
      if (targetStore) {
        const categoryBudgets = Array.isArray(targetStore.store_main_category_prices)
          ? targetStore.store_main_category_prices
          : [];
        const targetBudgetRow = categoryBudgets.find((row) => {
          const rowMainId = Number(
            row?.product_main_category_id ??
              row?.main_category_id ??
              row?.productMainCategoryId ??
              row?.mainCategoryId ??
              row?.product_main_category?.id ??
              row?.productMainCategory?.id ??
              0,
          );
          return rowMainId === mainCategoryId;
        });

        const limit = Number(targetBudgetRow?.price ?? 0);
        const used = Number(targetBudgetRow?.used_monthly_price ?? 0);
        const projected = used + totalExTax;
        // dbg('budget check values', {
        // store_id: Number(this.orderStore),
        //   mainCategoryId,
        //   limit,
        //   used,
        //   totalExTax,
        //   projected,
        //   rowFound: !!targetBudgetRow,
        //     categoryBudgetsCount: categoryBudgets.length,
        //       categoryBudgetMainIds: categoryBudgets.map((row) =>
        //         Number(
        //           row?.product_main_category_id ??
        //           row?.main_category_id ??
        //           row?.productMainCategoryId ??
        //           row?.mainCategoryId ??
        //           row?.product_main_category?.id ??
        //           row?.productMainCategory?.id ??
        //           0,
        //         ),
        //       ),
        // });

        if (projected >= limit) {
          overBudget = true;
          // dbg('budget warning trigger', { projected, limit });
          const confirmBudget = await window.Swal.fire({
            icon: 'warning',
            title: '予算確認',
            html: `
            <p>発注の合計金額が今月の予算（メインカテゴリ別）を超えます。<br>
            発注確定してよろしいですか？</p>
            <div style="margin-top:.5rem;font-size:.9rem;opacity:.8">
              今回金額　　　　: ${window.formatNumber(totalExTax)}円<br>
              既使用額　　　　: ${window.formatNumber(used)}円<br>
              使用後見込み額　: ${window.formatNumber(projected)}円<br>
              予算上限　　　　: ${window.formatNumber(limit)}円
            </div>
          `,
            showCancelButton: true,
            confirmButtonColor: '#f59e0b',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'はい',
            cancelButtonText: '中止',
            focusCancel: true,
          });
          // dbg('budget warning result', confirmBudget);

          if (!confirmBudget.isConfirmed) {
            // dbg('budget warning cancelled by user');
            return;
          }
        }
      }
      const payload = {
        submission_token: submissionKey,
        store_id: this.orderStore,
        deliver_store_id: this.deliverStore,
        remarks: this.remarks,
        free_items: this.form,
        parent_main_category_id: window.parent_main_category_id,
        carts: this.carts.map((category) => ({
          categoryId: category.id,
          products: category.products.map((p) => ({
            cartId: p.cart_id,
            deliveryDate: p.deliveryDate,
            quantity: p.quantity,
            cart_tenant_define: p.tenant_define,
          })),
        })),
        summary: {
          totalItemCount: this.totalItemCount,
          totalSubtotalSum: this.totalSubtotalSum,
          totalTaxSum: this.totalTaxSum,
          totalPaymentSum: this.totalPaymentSum,
        },
        consumptionTax: this.roundByMode(this.totalTaxSum, this.taxRounding), // 円丸め後の消費税額
        consumptionTaxRate: this.consumptionTaxPercent, // 例: 10

        total_tax: this.roundByMode(this.totalTaxSum, this.taxRounding),
        over_budget: overBudget,
        limit_budget: ten_man_flag,
      };

      try {
        this.confirming = true;
        this.openBlockingSwalLoading('発注を確定しています…');
        await axios.post(`/api/backend/${tenantName}/orders_to_order`, payload);
        this.closeBlockingSwalLoading();
        await window.Swal.fire(
          window.Lang.success_title,
          window.Lang.success2.replace(':attribute', '発注'),
          'success',
        );
        window.location.href = this.redirectUrl;
      } catch (error) {
        this.closeBlockingSwalLoading();
        this.confirming = false;
        if (error.response && error.response.status === 422) {
          const errors = error.response.data.formattedErrors;
          this.formErrors = {};
          for (const key in errors) {
            this.formErrors[key] = errors[key].message;
          }
          window.Swal.fire({
            icon: 'error',
            title: window.Lang.error_title,
            html: Object.values(errors)
              .map((e) => e.message)
              .join('<br>'),
            confirmButtonText: window.Lang.confirm,
          }).then(() => setTimeout(() => (this.isAddDialogOpen = true), 50));
        } else {
          const errorMsg = error.response?.data?.message || window.Lang.unexpected_error;
          window.Swal.fire({
            icon: 'error',
            title: window.Lang.error_title,
            text: errorMsg,
            confirmButtonText: window.Lang.confirm,
          }).then(() => setTimeout(() => (this.isAddDialogOpen = true), 50));
          console.error('Error details:', error);
        }
      } finally {
        // keep confirming true only while submitting (button remains disabled)
        this.confirming = false;
      }
    },

    openProductDetail(product) {},

    closeProductDetail() {
      this.isDetailOpen = false;
      this.selectedProduct = null;
      this.previewImageIndex = 0;
      this.loadingImage = false;

      this.detailForm = (() => {
        const obj = { quantity: 1 };
        for (let i = 1; i <= 100; i++) obj[`item_${i}`] = '';
        return obj;
      })();
    },

    // Computed getter only (no data property named allImages)
    get allImages() {
      const chirashi = this.selectedProduct?.chirashi_thumbnail
        ? [{ type: 'chirashi', path: this.selectedProduct.chirashi_thumbnail }]
        : [];

      const productImages = (this.selectedProduct?.images || [])
        .slice()
        .sort((a, b) => {
          const aOrder = a.display_order ?? 9999;
          const bOrder = b.display_order ?? 9999;
          return aOrder - bOrder;
        })
        .reverse()
        .map((img) => ({
          type: 'product',
          path: img.image?.thumbnail_path,
        }));

      return [...chirashi, ...productImages];
    },

    async addDetailToCart() {
      if (!this.selectedProduct) {
        console.error('No product selected.');
        return;
      }
      const meta = this.statusMeta(this.selectedProduct); // uses the helper above
      if (meta?.key === 'NOT_ORDERABLE') {
        await (window.Swal?.fire?.({
          icon: 'info',
          title: `${meta.status_name ?? 'NOT_ORDERABLE'}`,
          text: `こちらの商品は「${meta.status_name ?? 'NOT_ORDERABLE'}」のため、発注できません。`,
          confirmButtonText: 'はい',
        }) || Promise.resolve());

        product._busy = false; // early exit, no cart change
        return;
      }
      const q = Number(this.detailForm.quantity ?? 1);
      const v = this.validateQuantity(this.selectedProduct, q);
      if (!v.ok) return;
      this.isAddingToCart = true;

      try {
        // Edit-in-place path
        if (this.editingCartId) {
          const cartItem = this.carts.flatMap((c) => c.products).find((c) => c.cart_id === this.editingCartId);
          if (cartItem) {
            cartItem.quantity = this.detailForm.quantity;
            cartItem.tenant_define = { ...cartItem.tenant_define, ...this.detailForm };
            await this.updateCart(cartItem);
            await new Promise((r) => setTimeout(r, 300)); // short UX delay
            this.editingCartId = null;
            this.closeProductDetail();
            await this.loadCart();
            return;
          }
        }

        // New add
        await this.addToCart(this.selectedProduct, this.detailForm);
        await new Promise((r) => setTimeout(r, 300)); // short UX delay

        this.closeProductDetail();
        await this.loadCart();
        // ✅ Premium toast
        this._showCartAddedToast(this.selectedProduct);
      } catch (e) {
        console.error('Add to cart failed:', e);
      } finally {
        this.isAddingToCart = false;
      }
    },
    /**
     * Build status meta from product JSON flags (PUBLIC/ORDERABLE/DOWNLOADABLE)
     * and include legacy label from product.status.product_status as `status_name`.
     */
    statusMeta(product) {
      const master = this.productStatusTypes || window.productStatusTypes || [];

      // legacy/DB label like "販売中"
      const status_name =
        product?.status?.product_status ??
        product?.product_status ??
        product?.status?.label ??
        product?.status?.value ??
        null;

      // 0) Get flags from product.status.type (object or JSON string)
      const rawType = product?.status?.type ?? product?.type ?? product?.product_status_type ?? null;

      let flags = null;
      if (rawType && typeof rawType === 'string') {
        try {
          flags = JSON.parse(rawType);
        } catch (_) {}
      } else if (rawType && typeof rawType === 'object') {
        flags = rawType;
      }

      // Helper: map flags -> canonical key
      const deriveKeyFromFlags = (f) => {
        if (!f || typeof f !== 'object') return null;
        const isPublic = !!f.PUBLIC;
        const isOrderable = !!f.ORDERABLE;
        const isDownloadable = !!f.DOWNLOADABLE;

        // Block-priority: order > download > visibility
        if (!isOrderable) return 'NOT_ORDERABLE';
        if (!isDownloadable) return 'NOT_DOWNLOADABLE';
        if (!isPublic) return 'PRIVATE';
        return 'PUBLIC';
      };

      // 1) Prefer deriving from flags
      const keyFromFlags = deriveKeyFromFlags(flags);
      if (keyFromFlags) {
        const byKey = master.find((s) => s.key === keyFromFlags);
        if (byKey) return { ...byKey, status_name };

        // Fallback meta if not found in master
        const valueMap = {
          PUBLIC: '公開',
          PRIVATE: '非公開',
          ORDERABLE: '発注可',
          NOT_ORDERABLE: '発注不可',
          DOWNLOADABLE: 'DL可',
          NOT_DOWNLOADABLE: 'DL不可',
        };
        const descMap = {
          PUBLIC: '商品が利用者に公開されています（公開）',
          PRIVATE: '商品が利用者に非公開です（非公開）',
          ORDERABLE: 'この商品は発注可能です（発注可）',
          NOT_ORDERABLE: 'この商品は発注できません（発注不可）',
          DOWNLOADABLE: 'この商品はファイルをダウンロードできます（DL可）',
          NOT_DOWNLOADABLE: 'この商品はファイルをダウンロードできません（DL不可）',
        };
        return {
          key: keyFromFlags,
          value: valueMap[keyFromFlags] ?? keyFromFlags,
          desc: descMap[keyFromFlags] ?? null,
          status_name,
        };
      }

      // 2) Exact key match (legacy single key string)
      if (rawType && typeof rawType === 'string') {
        const byKey = master.find((s) => s.key === rawType);
        if (byKey) return { ...byKey, status_name };
      }

      // 3) Label/value fallback (e.g., "販売中")
      const label = status_name;
      if (label) {
        const byValue = master.find((s) => s.value === label);
        if (byValue) return { ...byValue, status_name };
      }

      return { key: null, value: null, desc: null, status_name };
    },

    /**
     * Premium animated toast notification for cart add success.
     */
    _showCartAddedToast(product) {
      if (!window.Swal?.fire) return;
      const name = product?.product_name ?? product?.name ?? '';
      const code = product?.product_code ?? product?.code ?? '';
      const nameHtml = name
        ? `<span style="font-weight:700;color:#111;font-size:13.5px;display:block;margin-top:2px;line-height:1.4;">${name}</span>`
        : '';
      const codeHtml = code
        ? `<span style="font-size:11px;color:#888;display:block;margin-top:1px;">${code}</span>`
        : '';

      window.Swal.fire({
        position: 'center',
        showConfirmButton: false,
        showCloseButton: false,
        timer: 2500, // Increased slightly for better UX
        timerProgressBar: false,
        toast: false,
        backdrop: 'rgba(0, 0, 0, 0.3)',
        allowOutsideClick: true,
        allowEscapeKey: true,
        // Remove custom show/hide classes that break timer
        html: `
    <div class="cart-animation-container">
      <div class="cart-basket">
        <svg class="cart-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor">
          <path d="M9 2L7.17 6H2.18C1.43 6 0.860001 6.68 1.03 7.41L2.8 15.41C2.93 15.99 3.45 16.41 4.04 16.41H19.96C20.55 16.41 21.07 15.99 21.2 15.41L22.97 7.41C23.14 6.68 22.57 6 21.82 6H16.83L15 2H9Z" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
          <circle cx="9" cy="20" r="1" stroke-width="2"/>
          <circle cx="18" cy="20" r="1" stroke-width="2"/>
        </svg>
        <div class="cart-badge">+1</div>
      </div>
      
      <div class="item-flying">
        <div class="item-box">
          <svg viewBox="0 0 24 24" fill="currentColor">
            <path d="M20 6h-2.18c.11-.31.18-.65.18-1a2.996 2.996 0 0 0-5.5-1.65l-.5.67-.5-.68C10.96 2.54 10.05 2 9 2 7.34 2 6 3.34 6 5c0 .35.07.69.18 1H4c-1.11 0-1.99.89-1.99 2L2 19c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V8c0-1.11-.89-2-2-2zm-5-2c.55 0 1 .45 1 1s-.45 1-1 1-1-.45-1-1 .45-1 1-1zM9 4c.55 0 1 .45 1 1s-.45 1-1 1-1-.45-1-1 .45-1 1-1zm11 15H4v-2h16v2zm0-5H4V8h5.08L7 10.83 8.62 12 12 7.4l3.38 4.6L17 10.83 14.92 8H20v6z"/>
          </svg>
        </div>
      </div>
      
      <div class="success-message">
        <h3 class="message-title">カートに追加しました</h3>
        <div class="message-content">
          ${nameHtml ? `<div class="item-name">${nameHtml}</div>` : ''}
          ${codeHtml ? `<div class="item-code">${codeHtml}</div>` : ''}
        </div>
      </div>
    </div>
  `,
        didOpen: (modal) => {
          if (!document.getElementById('__cart-fly-animation__')) {
            const s = document.createElement('style');
            s.id = '__cart-fly-animation__';
            s.innerHTML = `
        /* Default SweetAlert animations work with timer */
        .swal2-popup.swal2-show {
          animation: swal2-show 0.3s ease-out !important;
        }
        
        .swal2-backdrop.swal2-backdrop-show {
          animation: swal2-backdrop-show 0.3s ease-out !important;
        }
        
        /* Modal Container - Keep transparent but functional */
        .swal2-popup {
          background: rgba(255, 255, 255, 0.05) !important;
          box-shadow: none !important;
          padding: 20px !important;
          width: 100% !important;
          max-width: 600px !important;
          overflow: visible !important;
          border: none !important;
        }
        
        .swal2-html-container {
          margin: 0 !important;
          padding: 0 !important;
        }
        
        /* Animation Container */
        .cart-animation-container {
          position: relative;
          width: 100%;
          height: 400px;
          display: flex;
          align-items: center;
          justify-content: center;
        }
        
        /* Cart Basket */
        .cart-basket {
          position: absolute;
          top: 50%;
          left: 50%;
          transform: translate(-50%, -50%);
          width: 120px;
          height: 120px;
          display: flex;
          align-items: center;
          justify-content: center;
          animation: cartAppear 0.4s ease-out both;
        }
        
        @keyframes cartAppear {
          0% {
            opacity: 0;
            transform: translate(-50%, -50%) scale(0.5);
          }
          100% {
            opacity: 1;
            transform: translate(-50%, -50%) scale(1);
          }
        }
        
        .cart-icon {
          width: 100%;
          height: 100%;
          color: #10b981;
          filter: drop-shadow(0 10px 20px rgba(16, 185, 129, 0.3));
          animation: cartBounce 0.6s ease-in-out 1.2s both;
        }
        
        @keyframes cartBounce {
          0%, 100% { transform: translateY(0) scale(1); }
          25% { transform: translateY(-8px) scale(1.05); }
          50% { transform: translateY(0) scale(1); }
          75% { transform: translateY(-4px) scale(1.02); }
        }
        
        /* Cart Badge */
        .cart-badge {
          position: absolute;
          top: -5px;
          right: -5px;
          background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
          color: white;
          width: 32px;
          height: 32px;
          border-radius: 50%;
          display: flex;
          align-items: center;
          justify-content: center;
          font-weight: 700;
          font-size: 14px;
          box-shadow: 0 4px 12px rgba(239, 68, 68, 0.4);
          animation: badgePop 0.5s cubic-bezier(0.68, -0.55, 0.265, 1.55) 1.3s both;
        }
        
        @keyframes badgePop {
          0% {
            transform: scale(0) rotate(-180deg);
            opacity: 0;
          }
          60% {
            transform: scale(1.2) rotate(10deg);
          }
          100% {
            transform: scale(1) rotate(0);
            opacity: 1;
          }
        }
        
        /* Flying Item */
        .item-flying {
          position: absolute;
          top: 50%;
          left: 50%;
          transform: translate(-50%, -50%);
          animation: itemFlyToCart 1.2s cubic-bezier(0.68, -0.55, 0.265, 1) both;
          z-index: 10;
        }
        
        @keyframes itemFlyToCart {
          0% {
            transform: translate(-50%, calc(-50% + 150px)) scale(1.5) rotate(0deg);
            opacity: 0;
          }
          20% {
            opacity: 1;
          }
          70% {
            transform: translate(-50%, calc(-50% - 30px)) scale(0.8) rotate(360deg);
            opacity: 1;
          }
          85% {
            transform: translate(-50%, -50%) scale(0.3) rotate(380deg);
            opacity: 1;
          }
          100% {
            transform: translate(-50%, -50%) scale(0) rotate(720deg);
            opacity: 0;
          }
        }
        
        .item-box {
          width: 80px;
          height: 80px;
          background: linear-gradient(135deg, #ffffff 0%, #f0fdf4 100%);
          border-radius: 16px;
          display: flex;
          align-items: center;
          justify-content: center;
          box-shadow: 
            0 20px 40px -10px rgba(16, 185, 129, 0.3),
            0 0 0 3px rgba(16, 185, 129, 0.2);
        }
        
        .item-box svg {
          width: 48px;
          height: 48px;
          color: #10b981;
        }
        
        /* Success Message */
        .success-message {
          position: absolute;
          bottom: 20px;
          left: 50%;
          transform: translateX(-50%);
          text-align: center;
          animation: messageFadeIn 0.5s ease-out 1.4s both;
          background: linear-gradient(135deg, #ffffff 0%, #f0fdf4 100%);
          padding: 20px 32px;
          border-radius: 16px;
          box-shadow: 
            0 10px 30px -5px rgba(0, 0, 0, 0.1),
            0 0 0 1px rgba(16, 185, 129, 0.1);
          min-width: 300px;
        }
        
        @keyframes messageFadeIn {
          from {
            opacity: 0;
            transform: translateX(-50%) translateY(20px);
          }
          to {
            opacity: 1;
            transform: translateX(-50%) translateY(0);
          }
        }
        
        .message-title {
          font-size: 18px;
          font-weight: 700;
          color: #065f46;
          margin: 0 0 12px 0;
          font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Noto Sans JP', Roboto, sans-serif;
        }
        
        .message-content {
          display: flex;
          flex-direction: column;
          gap: 6px;
        }
        
        .item-name {
          color: #1f2937;
          font-size: 14px;
          font-weight: 500;
          line-height: 1.4;
        }
        
        .item-code {
          color: #6b7280;
          font-size: 12px;
          font-weight: 500;
          font-family: 'Monaco', 'Menlo', monospace;
          background: #f3f4f6;
          padding: 4px 10px;
          border-radius: 6px;
          display: inline-block;
        }
        
        /* Mobile Responsive */
        @media (max-width: 640px) {
          .cart-animation-container {
            height: 350px;
          }
          
          .cart-basket {
            width: 100px;
            height: 100px;
          }
          
          .item-box {
            width: 64px;
            height: 64px;
          }
          
          .item-box svg {
            width: 40px;
            height: 40px;
          }
          
          .success-message {
            min-width: 260px;
            padding: 16px 24px;
          }
          
          .message-title {
            font-size: 16px;
          }
        }
      `;
            document.head.appendChild(s);
          }

          // Add sparkle particles
          setTimeout(() => {
            createSparkles(modal);
          }, 1200);

          // Haptic feedback
          if ('vibrate' in navigator) {
            setTimeout(() => navigator.vibrate(50), 1200);
          }

          // Force timer to work by ensuring modal is properly initialized
          if (window.Swal.getTimerLeft) {
            console.log('Timer active:', window.Swal.getTimerLeft());
          }
        },
        didClose: () => {
          console.log('Cart animation completed');
        },
      });

      // Sparkle particles function
      function createSparkles(modal) {
        const container = modal.querySelector('.cart-animation-container');
        if (!container) return;

        const colors = ['#10b981', '#34d399', '#6ee7b7', '#fbbf24', '#fb923c'];

        for (let i = 0; i < 12; i++) {
          const sparkle = document.createElement('div');
          const angle = (Math.PI * 2 * i) / 12;
          const distance = 60 + Math.random() * 40;

          sparkle.style.cssText = `
      position: absolute;
      width: 6px;
      height: 6px;
      background: ${colors[Math.floor(Math.random() * colors.length)]};
      top: 50%;
      left: 50%;
      border-radius: 50%;
      pointer-events: none;
      z-index: 1000;
      transform: translate(-50%, -50%) scale(0);
      opacity: 0;
      animation: sparkleOut 0.8s ease-out ${i * 0.05}s forwards;
    `;

          container.appendChild(sparkle);
          setTimeout(() => sparkle.remove(), 1000);
        }

        // Add sparkle animation if not exists
        if (!document.getElementById('__sparkle-animation__')) {
          const style = document.createElement('style');
          style.id = '__sparkle-animation__';
          style.innerHTML = `
      @keyframes sparkleOut {
        0% {
          transform: translate(-50%, -50%) scale(0);
          opacity: 0;
        }
        50% {
          opacity: 1;
        }
        100% {
          transform: translate(
            calc(-50% + ${Math.random() * 200 - 100}px),
            calc(-50% + ${Math.random() * 200 - 100}px)
          ) scale(1);
          opacity: 0;
        }
      }
    `;
          document.head.appendChild(style);
        }
      }

      // Sparkle particles effect
      function createSparkles(modal) {
        const container = modal.querySelector('.cart-animation-container');
        const colors = ['#10b981', '#34d399', '#6ee7b7', '#fbbf24', '#fb923c'];

        for (let i = 0; i < 12; i++) {
          const sparkle = document.createElement('div');
          const angle = (Math.PI * 2 * i) / 12;
          const distance = 60 + Math.random() * 40;

          sparkle.style.cssText = `
      position: absolute;
      width: 6px;
      height: 6px;
      background: ${colors[Math.floor(Math.random() * colors.length)]};
      top: 50%;
      left: 50%;
      border-radius: 50%;
      pointer-events: none;
      animation: sparkleOut 0.8s ease-out forwards;
      animation-delay: ${i * 0.05}s;
    `;

          const style = document.createElement('style');
          style.innerHTML = `
      @keyframes sparkleOut {
        0% {
          transform: translate(-50%, -50%) scale(0);
          opacity: 1;
        }
        100% {
          transform: translate(
            calc(-50% + ${Math.cos(angle) * distance}px),
            calc(-50% + ${Math.sin(angle) * distance}px)
          ) scale(1);
          opacity: 0;
        }
      }
    `;
          document.head.appendChild(style);

          container.appendChild(sparkle);
          setTimeout(() => sparkle.remove(), 1000);
        }
      }
    },

    async addToCart(product, formDataObj = null) {
      try {
        const meta = this.statusMeta(product); // uses the helper above
        if (meta?.key === 'NOT_ORDERABLE') {
          await (window.Swal?.fire?.({
            icon: 'info',
            title: `${meta.status_name ?? 'NOT_ORDERABLE'}`,
            text: `こちらの商品は「${meta.status_name ?? 'NOT_ORDERABLE'}」のため、発注できません。`,
            confirmButtonText: 'はい',
          }) || Promise.resolve());

          product._busy = false; // early exit, no cart change
          return;
        }
        const product_id = product.product_id;
        const formDataSource = formDataObj ?? this.form;
        const quantity = formDataSource.quantity ?? 1;
        //  Validate
        const v = this.validateQuantity(product, quantity);
        if (!v.ok) return;

        const formData = new FormData();
        for (const [key, value] of Object.entries(formDataSource)) {
          if (Array.isArray(value)) {
            const filtered = value.filter((v) => v !== null && v !== '');
            filtered.forEach((v) => formData.append(`${key}[]`, v));
          } else {
            formData.append(key, value ?? '');
          }
        }
        formData.append('product_id', product_id);
        formData.append('quantity', quantity);

        // for (const pair of formData.entries()) {
        //   // console.log(`${pair[0]}: ${pair[1]}`);
        // }

        const tn = window.tenant?.tenant_name || window.location.pathname.split('/')[2] || 'default';
        const response = await window.axios.post(`/api/backend/${tn}/orders_carts`, formData);
        if ([200, 201].includes(response.status)) {
          this.formErrors = [];
          if (response.data?.data?.cart_id) {
            product.cart = { cart_id: response.data.data.cart_id };
          }
        }
      } catch (error) {
        if (error.response?.status === 422) {
          const errors = error.response.data.formattedErrors || {};
          this.formErrors = {};
          for (const key in errors) {
            this.formErrors[key] = errors[key].message || '不明なエラー';
          }
        } else {
          console.error('Cart作成失敗:', error);
          window.Swal.fire(window.Lang.error_title, window.Lang.error.replace(':attribute', 'カート'), 'error');
        }
      }
    },

    async updateCart(cart_item, opts = {}) {
      try {
        const { sendDates = false } = opts; // <-- control flags
        const cart_id = cart_item.cart_id;
        const quantity = cart_item?.quantity ?? 1;

        // validate against the row's product
        const v = this.validateQuantity(cart_item?.product ?? null, quantity);
        if (!v.ok) return;

        const formData = new FormData();
        formData.append('quantity', quantity);

        //  only the child should push dates; parent won't overwrite them
        // Always send attributes if they exist on the cart item,
        // ensuring they aren't lost during quantity-only updates.
        if (cart_item?.tenant_define) {
          for (let i = 1; i <= 100; i++) {
            const k = `item_${i}`;
            const v = cart_item.tenant_define[k];
            if (v != null && v !== '') formData.append(k, v);
          }
        }

        const response = await window.axios.post(
          `/api/backend/${window.tenant?.tenant_name || window.location.pathname.split('/')[2] || 'default'}/orders_carts/${cart_id}?_method=PUT`,
          formData,
        );
        if ([200, 201].includes(response.status)) this.formErrors = [];
      } catch (error) {
        // your existing error handling here
        console.error('カート更新失敗:', error);
        window.Swal.fire(window.Lang.error_title, 'カート数量の更新に失敗しました', 'error');
      }
    },
    selectPreview(i) {
      // 同じインデックスなら、スピナーを触らず何もしない
      if (this.previewImageIndex === i) {
        // もし過去のバグで true のまま残っていた場合の保険
        this.loadingImage = false;
        return;
      }
      // 画像が切り替わるときだけローディング表示
      this.loadingImage = true;
      this.previewImageIndex = i;
      this.imageNonce = Date.now();
      // 再描画後に img の onload で loadingImage は false へ戻る
    },
    // ---------- template helpers ----------
    _tpl(id) {
      return document.getElementById(id);
    },

    _categoryTypeFromCategory(category) {
      return (
        '' +
        (category?.products?.[0]?.product?.category_type ??
          category?.products?.[0]?.product?.product_categories?.category1?.category_type ??
          category?.products?.[0]?.category_type ??
          category?.category_type ??
          '')
      ).toLowerCase();
    },
    // Server-rendered cart HTML (for categories)
    resolvedCartHtml(category) {
      const H = this.layoutHtml;
      if (!H || !H.default) {
        // Fallback to client-side rendering if server HTML not available
        return this.renderCartLayout(category);
      }

      const type = this._categoryTypeFromCategory(category).toLowerCase();
      const cid = Number(category?.id ?? 0);

      // 1) ID-first (Specific overrides Generic)
      if (cid > 0 && H.id && H.id[cid]) {
        if (H.id[cid].cart_detail) return H.id[cid].cart_detail;
        if (H.id[cid].cart) return H.id[cid].cart;
      }

      // 2) Type fallback
      if (type && H.type && H.type[type]) {
        if (H.type[type].cart_detail) return H.type[type].cart_detail;
        if (H.type[type].cart) return H.type[type].cart;
      }

      // 3) Default
      if (H.default) {
        if (H.default.cart_detail) return H.default.cart_detail;
        if (H.default.cart) return H.default.cart;
      }

      // 4) Ultimate fallback to client-side
      return this.renderCartLayout(category);
    },

    renderCartLayout(category) {
      const t = this._categoryTypeFromCategory(category);
      const id = Number(category?.id);

      // type first
      let tpl = t ? this._tpl(`tpl_cart_type_${t}`) : null;

      // id fallback only when no type tpl exists
      if (!tpl && Number.isFinite(id)) {
        tpl = this._tpl(`tpl_cart_id_${id}`);
      }

      // default
      if (!tpl) tpl = this._tpl('tpl_cart_default');

      return tpl ? tpl.innerHTML : '';
    },

    renderDetailLayout() {
      const t = (
        '' + (this.selectedProduct?.category_type ?? this.selectedProduct?.product?.category_type ?? '')
      ).toLowerCase();

      const id = Number(this.selectedProduct?.category_id ?? this.selectedProduct?.product?.category_id ?? NaN);

      let tpl = t ? this._tpl(`tpl_detail_type_${t}`) : null;
      if (!tpl && Number.isFinite(id)) tpl = this._tpl(`tpl_detail_id_${id}`);
      if (!tpl) tpl = this._tpl('tpl_detail_default');

      return tpl ? tpl.innerHTML : '';
    },
  };
}
