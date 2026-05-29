import '../bootstrap';

export function init() {
  // Your initialization logic if needed
}

/**
 * Common status labels for fallback
 */
const KEY_LABEL = {
  PUBLIC: '公開',
  PRIVATE: '非表示',
  ORDERABLE: '発注可',
  NOT_ORDERABLE: '発注不可',
  DOWNLOADABLE: 'DL可',
  NOT_DOWNLOADABLE: 'DL不可',
};

function pickTier(days, product) {
  const list = Array.isArray(product?.prices) ? product.prices.slice() : [];
  let tiers = list
    .map((t) => ({ max_day: Number(t?.max_day) || 0, price: Number(t?.price) || 0 }))
    .filter((t) => t.max_day > 0);

  const dp = Number(product?.default_price);
  const dpm = Number(product?.default_price_max_day);
  if (Number.isFinite(dp) && Number.isFinite(dpm) && dpm > 0 && !tiers.some((t) => t.max_day === dpm)) {
    tiers.push({ max_day: dpm, price: dp });
  }

  tiers.sort((a, b) => a.max_day - b.max_day);
  if (!tiers.length) return null;

  for (const t of tiers) if (days <= t.max_day) return t;
  return tiers[tiers.length - 1];
}

// Ensure every node in a (possibly nested) category tree has a unique, stable key
// turn {roots, categories, parents_of} into a nested tree with .children and .unique_key
function buildCategoryTree(raw) {
  const safe = raw && typeof raw === 'object' ? raw : { roots: [], categories: [], parents_of: {} };
  const byId = Object.create(null);

  // clone categories and prepare fields
  const categories = (Array.isArray(safe.categories) ? safe.categories : []).map((c) => {
    const node = { ...c };
    node.unique_key = String(node.category_id);
    node.children = Array.isArray(node.children) ? node.children.slice() : [];
    // Optimization: attach a Set for fast lookup during build
    node._childrenIds = new Set(node.children.map((ch) => ch.category_id));
    return node;
  });

  for (const n of categories) byId[String(n.category_id)] = n;

  // parents_of: childId -> [parentIds]
  const parentsOf = safe.parents_of || {};
  for (const childIdStr of Object.keys(parentsOf)) {
    const parentIds = parentsOf[childIdStr] || [];
    const child = byId[String(childIdStr)];
    if (!child) continue;

    for (const pid of parentIds) {
      const parent = byId[String(pid)];
      if (!parent) continue;

      if (!parent._childrenIds.has(child.category_id)) {
        parent.children.push(child);
        parent._childrenIds.add(child.category_id);
      }
    }
  }

  // Cleanup temporary Set
  for (const n of categories) {
    delete n._childrenIds;
  }

  // normalize roots to the cloned nodes from byId
  const roots = (Array.isArray(safe.roots) ? safe.roots : []).map((r) => byId[String(r.category_id)]).filter(Boolean);

  return { roots, categories };
}
function ensureUniqueKeysOnTree(roots) {
  const seen = new Set();
  const visit = (n) => {
    if (!n) return;
    let k = String(n.unique_key ?? n.category_id ?? n.category_cd ?? n.category_name ?? '');
    if (!k) k = 'cat';
    if (seen.has(k)) {
      let i = 1;
      const stem = k;
      while (seen.has(`${stem}#${i}`)) i++;
      k = `${stem}#${i}`;
    }
    seen.add(k);
    n.unique_key = k;

    if (Array.isArray(n.children)) n.children.forEach(visit);
  };
  (Array.isArray(roots) ? roots : []).forEach(visit);
  return roots;
}

function normalizeIdArray(src) {
  if (Array.isArray(src)) return [...new Set(src.map((v) => String(v)).filter(Boolean))];
  if (src instanceof Set) return [...new Set([...src].map((v) => String(v)).filter(Boolean))];
  if (typeof src === 'string')
    return [
      ...new Set(
        src
          .split(',')
          .map((s) => s.trim())
          .filter(Boolean),
      ),
    ];
  if (typeof src === 'number') return [String(src)];
  if (src && typeof src === 'object') {
    // e.g. {1:true, 2:false} or { "1": 1 }
    return [...new Set(Object.keys(src).filter((k) => src[k]))];
  }
  return [];
}

export default function order_index(props = {}) {
  return {
    // Get default_tax from props (from tenant settings); fallback 0% so settings control rate
    defaultTax: props?.defaultTax || {
      tax_id: 0,
      tax_name: 'default',
      tax_percentage: 0,
      tax_type: 'exclusive',
      rounding_mode: 'round',
      rounding_unit: 1,
      apply_scope: 'total',
    },
    activeModal: 'global_loading',
    headingTitle: window.langs('lang.label_abb4f326'),
    product_status_type: [], // ← array
    loading: true,
    // ✅ これを追加（テンプレが参照するものは全て「先に」定義）
    loadingMessage: '',
    showProgress: false,
    loadingProgress: 0,
    layoutHtml: null, // response.layoutHtml
    initialized: false,
    isSidebarOpen: window.innerWidth >= 1366,
    productLoading: true,
    selectedProduct: null,
    isCalculatingTax: false,
    taxResults: {
      categories: {},
      grandTotal: { subtotal: 0, tax: 0, total: 0 },
    },
    //map: new Map(),
    //childToParents: new Map(),
    roots: [],
    availableCategories: [],
    openNodes: new Set(),
    selectedNode: null,
    detailLoading: false,
    //cloneIndex: 0,
    depts: [],
    store_groups: {},
    formErrors: [],
    form: {
      keyword: '',
      category_id: null,
      category_type: null,
      store_group_id: [],
      dept_id: [],
      sort_by: 'updated_at',
      sort_order: 'asc',
      product_status_type: [], // ← array
    },
    selectedPathNodes: new Set(),
    last_page: 1,
    last_page_paginate: 1,
    per_page: 0,
    current_page: 1,
    pagination: {
      current_page: 1,
      last_page_paginate: 1,
      from: 0,
      to: 0,
      total: 0,
    },
    viewType: 'list',
    cart: [],
    selectedCartItems: new Set(),
    get isAllCartSelected() {
      if (!Array.isArray(this.cart) || this.cart.length === 0) return false;
      return this.cart.every((item) => this.selectedCartItems.has(item.cart_id));
    },
    toggleAllCartSelection() {
      if (this.isAllCartSelected) {
        this.selectedCartItems.clear();
      } else {
        this.cart.forEach((item) => this.selectedCartItems.add(item.cart_id));
      }
    },
    toggleCartSelection(id) {
      if (this.selectedCartItems.has(id)) {
        this.selectedCartItems.delete(id);
      } else {
        this.selectedCartItems.add(id);
      }
    },
    async bulkRemoveFromCart() {
      if (this.selectedCartItems.size === 0) return;
      const ids = [...this.selectedCartItems];
      const result = await window.Swal.fire({
        title: window.Lang?.title_confirm || window.langs('lang.title_confirm') || '確認',
        text: window.langs('lang.confirm_bulk_delete') || '選択した商品を削除しますか？',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: window.langs('lang.yes') || 'はい',
        cancelButtonText: window.langs('lang.no') || 'いいえ',
        reverseButtons: true,
        allowOutsideClick: false,
        allowEscapeKey: false,
      });

      if (!result.isConfirmed) return;

      this.cartLoading = true;
      try {
        const tenantName = window.tenant?.tenant_name || 'default';

        // Optimistic update: remove all selected items from cartMap before API call
        const preMap = { ...this.cartMap };
        ids.forEach((cartId) => {
          const cartItem = this.cart.find((c) => c.cart_id === cartId);
          const productId = cartItem?.product_id || cartItem?.product?.product_id;
          if (productId) delete preMap[productId];
        });
        this.cartMap = preMap;
        this._saveCartMap();

        await window.axios.delete(`/api/backend/${tenantName}/orders_carts/bulk`, {
          data: { cart_ids: ids },
        });

        this.selectedCartItems.clear();
        await this.loadCart();
        await this.fetchCartCount();
        window.Swal.fire({
          icon: 'success',
          title: window.langs('lang.label_ea5d952e') || '完了',
          text: window.langs('lang.label_2759c102') || '削除が完了しました。',
          timer: 1500,
          showConfirmButton: false,
        });
      } catch (e) {
        console.error('Bulk remove failed:', e);
        window.Swal.fire(window.Lang?.error_title || 'エラー', '商品の削除に失敗しました。', 'error');
      } finally {
        this.cartLoading = false;
      }
    },
    cartReloaded: false,
    isCartModalOpen: false,
    isOrderConfirmModalOpen: false,
    orderForm: {
      store_id: '',
      delivery_date: '',
      note: '',
      orderConfirmItems: [],
    },
    detailForm: (() => {
      const obj = { quantity: 1 };
      for (let i = 1; i <= 100; i++) {
        obj[`item_${i}`] = '';
      }
      return obj;
    })(),
    categoryLayouts: [],
    isDownloadModalOpen: false,
    _formSnapshot: null,
    isDetailOpen: false,
    _lastRentalRequestId: 0,
    watchedProducts: new WeakSet(),
    manualCalculationEnabled: false,
    isEnlargedModalOpen: false,
    zoomLevel: 1,
    previewImageIndex: 0,
    loadingImage: false,
    imageNonce: 0,
    _imageLoadTimeout: null,
    products: [],
    cartCalculations: {},
    isDownloading: false,
    downloadProgress: 0,
    downloadLoadedBytes: 0,
    downloadTotalBytes: 0,
    downloadAbortController: null,
    _lastLoadedBytes: 0,
    downloadSpeed: 0,
    _lastTimestamp: 0,
    downloadCart: [],
    cartLoading: false,
    cartBudgetInfo: null,
    isAddingToCart: false,
    taxRounding: window.cart_tax_rounding || 'round',
    isDownloadListOpen: false,
    downloadListLoading: false,
    downloadListError: null,
    _isDownloadFetched: false,
    _dlIdSet: new Set(),
    _productIdToDownloadCartId: new Map(), // product_id -> download_cart_id (for sync after reload)
    _thumbTimers: new Map(),
    thumbIntervalMs: 2000,
    cartMap: {},
    cartCount: 0,
    _layoutById: {}, // { [category_id]: layoutObj }
    _typeFallback: {}, // { [category_type]: firstLayoutObj }
    _predefined: {
      dept_ids: normalizeIdArray(window.depts_id),
      store_group_ids: normalizeIdArray(window.store_groups_id),
    },

    // --- Persistence Helpers ---
    _cartMapStorageKey() {
      const tenantName = window.tenant?.tenant_name || 'default';
      // URL: /backend/{tenant}/order/standard/{type}
      const match = window.location.pathname.match(/\/order\/standard\/([^/?#]+)/i);
      const orderType = match ? match[1] : 'default';
      return `cart_map:${tenantName}:${orderType}`;
    },
    _cartCountStorageKey() {
      return this._cartMapStorageKey().replace('cart_map:', 'cart_count:');
    },
    _saveCartCount() {
      try {
        localStorage.setItem(this._cartCountStorageKey(), String(this.cartCount ?? 0));
      } catch (e) {
        console.warn('Failed to save cartCount to localStorage:', e);
      }
    },
    _loadCartCount() {
      try {
        const raw = localStorage.getItem(this._cartCountStorageKey());
        if (raw !== null) {
          const n = parseInt(raw, 10);
          if (Number.isFinite(n)) this.cartCount = Math.max(0, n);
        }
      } catch (e) {
        console.warn('Failed to load cartCount from localStorage:', e);
      }
    },
    _saveCartMap() {
      try {
        localStorage.setItem(this._cartMapStorageKey(), JSON.stringify(this.cartMap));
        // Always co-persist cartCount so the badge restores instantly on page load
        this._saveCartCount();
      } catch (e) {
        console.warn('Failed to save cartMap to localStorage:', e);
      }
    },
    _loadCartMap() {
      try {
        const json = localStorage.getItem(this._cartMapStorageKey());
        if (json) {
          const parsed = JSON.parse(json);
          if (parsed && typeof parsed === 'object') {
            this.cartMap = parsed;
          }
        }
        // Restore persisted count (more accurate than key-count fallback)
        this._loadCartCount();
        if (!this.cartCount) {
          this.cartCount = Object.keys(this.cartMap).length;
        }
      } catch (e) {
        console.warn('Failed to load cartMap from localStorage:', e);
      }
    },

    sortedChildren(node) {
      const arr = Array.isArray(node?.children) ? node.children.slice() : [];
      return arr.sort((a, b) => this.byCategoryCdAsc(a, b));
    },

    _buildLayoutLookups() {
      this._layoutById = {};
      this._typeFallback = {};
      for (const L of Array.isArray(this.categoryLayouts) ? this.categoryLayouts : []) {
        const id = L?.category_id;
        const t = L?.category_type;
        if (id != null) this._layoutById[id] = L;
        if (t && !this._typeFallback[t]) this._typeFallback[t] = L; // first seen per type
      }
    },
    _toStatusArray(v) {
      if (Array.isArray(v)) return v.filter(Boolean);
      if (v == null || v === '') return [];
      if (typeof v === 'string') {
        // allow window.langs('lang.label_3d26c429') too
        if (v.includes(','))
          return v
            .split(',')
            .map((s) => s.trim())
            .filter(Boolean);
        return [v];
      }
      return [String(v)];
    },
    clearImageLoadTimeout() {
      if (this._imageLoadTimeout) {
        clearTimeout(this._imageLoadTimeout);
        this._imageLoadTimeout = null;
      }
    },
    get effectiveType() {
      // 1) form.category_type があればそれを優先
      if (this.form?.category_type) return this.form.category_type;
      // 2) カテゴリIDから型を補完
      const cid = this.form?.category_id ?? null;
      return cid != null ? (this._layoutById[cid]?.category_type ?? null) : null;
    },

    getLayoutFor(categoryId, categoryType) {
      // 1) type priority (if present)
      if (categoryType && this._typeFallback?.[categoryType]) return this._typeFallback[categoryType];
      // 2) id fallback (if present)
      if (categoryId != null && this._layoutById?.[categoryId]) return this._layoutById[categoryId];
      // 3) none
      return null;
    },
    resolveCartHtml(item) {
      if (!item || !this.layoutHtml) return '';

      // Resolve Type and ID
      let t = String(
        item?.product?.category_type ??
        item?.product?.product_categories?.category1?.category_type ??
        item?.category_type ??
        '',
      );

      // Fuji override: if it's categorized as rental but doesn't have rental dates,
      // fallback to 'hansoku' (standard) layout.
      if (t === 'rental' && !this.isFujiRental(item)) {
        t = 'hansoku';
      }
      const id = Number(item?.category_id ?? item?.product?.product_categories?.category1?.category_id ?? -1);

      // 1. Check Type-based layout
      if (t && this.layoutHtml.type && this.layoutHtml.type[t] && this.layoutHtml.type[t].cart) {
        return this.layoutHtml.type[t].cart;
      }

      // 2. Check ID-based layout
      if (id > 0 && this.layoutHtml.id && this.layoutHtml.id[id] && this.layoutHtml.id[id].cart) {
        return this.layoutHtml.id[id].cart;
      }

      // 3. Default
      return this.layoutHtml.default?.cart || '';
    },

    /**
     * Helper to read the persisted cart count directly from localStorage.
     * Useful for validation fallbacks if the API-updated state is delayed.
     */
    _getCartCountFromStorage() {
      try {
        const key = this._cartCountStorageKey();
        const raw = localStorage.getItem(key);
        if (raw !== null) {
          const n = parseInt(raw, 10);
          return Number.isFinite(n) ? Math.max(0, n) : 0;
        }
      } catch (e) {
        console.warn('Failed to read cartCount from localStorage:', e);
      }
      return 0;
    },

    async proceedToNext() {
      //const // dbg = (...args) => // console.log('[orders/index cartModal proceedToNext]', ...args);
      // Use window.Theme variables if available, otherwise fallback to themeColor interpolation
      const Theme = window.Theme || {};
      const themeColor = window.header_js_variables?.themeColor || 'emerald';

      const bg50 = Theme.bg?.['50'] || `bg-${themeColor}-50`;
      const bg500 = Theme.bg?.['500'] || `bg-${themeColor}-500`;
      const text600 = Theme.text?.['600'] || `text-${themeColor}-600`;
      const text700 = Theme.text?.['700'] || `text-${themeColor}-700`;

      const isDark = Theme.theme?.is_dark || false;
      const hue = Theme.neutralHue || 'slate';

      // SweetAlert needs real color values, not Tailwind classes
      const swalBg = isDark ? '#111827' : '#ffffff';
      const swalText = isDark ? '#f3f4f6' : '#111827';

      // Open loading (DO NOT await)
      //     window.Swal.fire({
      //       title: window.langs('lang.label_d0bc8e70'),
      //       background: swalBg,
      //       color: swalText,
      //       html: `
      //   <div class="mt-3 flex items-start gap-4 text-left">
      //     <!-- Icon bubble -->
      //     <div class="flex h-12 w-12 flex-none items-center justify-center rounded-2xl ${bg50} ${text600}">
      //       <!-- Cloud + sync SVG -->
      //       <svg width="28" height="28" viewBox="0 0 24 24" aria-hidden="true" fill="currentColor">
      //         <path d="M19 18a4 4 0 0 0-.7-7.9A6 6 0 0 0 6 7a5 5 0 0 0 0 10h13z"/>
      //         <path d="M12 11a1 1 0 0 1 1 1v.6l.7-.7a1 1 0 1 1 1.4 1.4l-2.5 2.5a1 1 0 0 1-1.4 0L8.7 14.3a1 1 0 1 1 1.4-1.4l.9.9V12a1 1 0 0 1 1-1z"/>
      //       </svg>
      //     </div>

      //     <!-- Content -->
      //     <div class="flex-1 min-w-0">
      //       <!-- small badge -->
      //       <div class="mb-2 inline-flex items-center gap-1.5 rounded-full ${bg50} px-2.5 py-1 text-xs font-medium ${text700}">
      //         <span class="h-1.5 w-1.5 rounded-full bg-current opacity-60"></span>
      //         ${window.langs('lang.sync_check')}
      //       </div>

      //       <div class="text-[13px] leading-snug opacity-90">
      //         ${window.langs('lang.checking_latest_info')}<br>
      //         <span class="opacity-75">${window.langs('lang.wait_on_screen')}</span>
      //       </div>

      //       <!-- shimmer progress -->
      //       <div class="relative mt-3 h-2.5 overflow-hidden rounded-full ${isDark ? `bg-${hue}-800` : 'bg-gray-100'}">
      //          <div class="swal-cloud-track absolute inset-0 w-[40%] rounded-full ${bg500}"></div>
      //          <div class="swal-cloud-shimmer absolute inset-y-0 w-[120px] opacity-30"></div>
      //       </div>

      //       <div class="mt-2 text-xs ${isDark ? `text-${hue}-400` : 'text-gray-400'}">
      //         ${window.langs('lang.communication_notice')}
      //       </div>

      //       <style>
      //         @keyframes trackMove {
      //           0%   { transform: translateX(-60%); }
      //           100% { transform: translateX(250%); }
      //         }
      //         @keyframes shimmerMove {
      //           0%   { transform: translateX(-150%); }
      //           100% { transform: translateX(250%); }
      //         }
      //         .swal-cloud-track{
      //           animation: trackMove 1.5s ease-in-out infinite;
      //         }
      //         .swal-cloud-shimmer{
      //           background: linear-gradient(90deg, transparent, #fff, transparent);
      //           animation: shimmerMove 1.2s linear infinite;
      //         }
      //       </style>
      //     </div>
      //   </div>
      // `,
      //       allowOutsideClick: false,
      //       allowEscapeKey: false,
      //       showConfirmButton: false,
      //       didOpen: () => window.Swal.showLoading(),
      //     });

      try {
        // dbg('start', {
        //   cartCount: this.cartCount,
        //   cartLength: Array.isArray(this.cart) ? this.cart.length : null,
        //   nextRoute: window.nextRoute,
        // });
        await this.loadCart();
        // dbg('after loadCart', {
        //   cartCount: this.cartCount,
        //   cartLength: Array.isArray(this.cart) ? this.cart.length : null,
        // });

        // Robustness fallback: if memory count is 0, check localStorage.
        // This handles cases where API updates might be delayed.
        const storageCount = this._getCartCountFromStorage();
        const finalCount = Math.max(this.cartCount, storageCount);
        // dbg('count check', { storageCount, finalCount });

        if (finalCount <= 0 && (!Array.isArray(this.cart) || this.cart.length === 0)) {
          // dbg('blocked: cart empty');
          window.Swal.close();
          await window.Swal.fire(window.langs('lang.label_1fd4fb9b'), window.langs('lang.label_3cfd73bb'), 'info');
          return;
        }

        for (const item of this.cart) {
          const product = item?.product || {};
          const quantity = item?.quantity ?? 1;

          const result = this.validateQuantity(product, quantity);
          if (!result?.ok) {
            // dbg('blocked: invalid lot quantity', {
            // product_id: product?.product_id,
            //   quantity,
            // });
            return;
          }

          const meta = this.statusMeta(product);
          if (meta?.active_keys?.includes('NOT_ORDERABLE') || product?.del_flag === true) {
            // dbg('blocked: product not orderable', {
            // product_id: product?.product_id,
            //   active_keys: meta?.active_keys,
            //     del_flag: product?.del_flag,
            // });
            window.Swal.close();
            await window.Swal.fire({
              icon: 'info',
              title: window.langs('lang.label_f50cde59'),
              text: window.langs('lang.label_d145d9b9'),
              confirmButtonText: 'はい',
            });
            return;
          }
        }

        // Pre-check #1: 100,000 JPY warning (>=)
        // Ensure all rental prices are calculated for accurate total (Tenant: Fuji specific)
        if (window.tenant?.tenant_name === (window.Laravel?.tenants?.FUJI ?? 'fuji')) {
          const hasRentalDates = this.cart.some(
            (i) => (i?.tenant_define?.item_1 || i?.item_1) && (i?.tenant_define?.item_2 || i?.item_2),
          );
          if (hasRentalDates) {
            // dbg('Syncing rental prices (date-based) before budget check...');
            await this.syncAllRentalPrices();
          }
        }

        const totalExTax = Number(this.totalSubtotal) || 0;
        const tenManFlag = totalExTax >= 100000;
        // dbg('pre-check 10man', { totalExTax, tenManFlag });

        if (tenManFlag) {
          const confirmHighAmount = await window.Swal.fire({
            icon: 'warning',
            title: '金額確認',
            html: `
              <p>発注の合計金額が10万円以上です。<br>次へ進みますか？</p>
              <div style="margin-top:.5rem;font-size:.9rem;opacity:.8">
                合計: ${window.formatNumber(totalExTax)}円
              </div>
            `,
            showCancelButton: true,
            confirmButtonColor: '#f59e0b',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'はい',
            cancelButtonText: 'キャンセル',
            focusCancel: true,
          });
          // dbg('10man warning result', confirmHighAmount);
          if (!confirmHighAmount?.isConfirmed) return;
        }

        // Pre-check #2: budget warning by main category
        const mainCategoryId = Number(window.parent_main_category_id || 0);
        const userStores = Array.isArray(window.userStores) ? window.userStores : [];
        const budgetAlerts = [];

        for (const us of userStores) {
          const store = us?.store;
          if (!store) continue;

          const rows = Array.isArray(store?.store_main_category_prices)
            ? store.store_main_category_prices
            : Array.isArray(store?.storeMainCategoryPrices)
              ? store.storeMainCategoryPrices
              : [];
          const targetRow = rows.find((row) => {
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

          const limit = Number(targetRow?.price ?? 0);
          const used = Number(targetRow?.used_monthly_price ?? 0);
          const projected = used + totalExTax;
          // dbg('budget row check', {
          // store_id: store?.store_id,
          //   store_name: store?.store_name,
          //     mainCategoryId,
          //     rowsCount: rows.length,
          //       targetRowFound: !!targetRow,
          //         limit,
          //         used,
          //         projected,
          // });

          // Only alert if a budget limit is set (> 0)
          if (limit > 0 && projected >= limit) {
            budgetAlerts.push({
              storeName: store?.store_name ?? `Store ${store?.store_id ?? ''}`.trim(),
              used,
              totalExTax,
              projected,
              limit,
            });
          }
        }

        //       dbg('budget pre-check', {
        //       mainCategoryId,
        //         totalExTax,
        //         userStoresCount: userStores.length,
        //           alertCount: budgetAlerts.length,
        // });

        if (budgetAlerts.length > 0) {
          const html = budgetAlerts
            .slice(0, 5)
            .map(
              (b) => `
                <div style="margin-bottom:8px;text-align:left;">
                  <b>${b.storeName}</b><br>
                  既使用額: ${window.formatNumber(b.used)}円<br>
                  今回金額: ${window.formatNumber(b.totalExTax)}円<br>
                  使用後見込み: ${window.formatNumber(b.projected)}円 / 上限: ${window.formatNumber(b.limit)}円
                </div>
              `,
            )
            .join('');

          const confirmBudget = await window.Swal.fire({
            icon: 'warning',
            title: '予算確認',
            html: `
              <p>予算（メインカテゴリ別）を超える可能性があります。<br>次へ進みますか？</p>
              <div style="margin-top:.5rem;font-size:.9rem;opacity:.9">${html}</div>
              ${budgetAlerts.length > 5 ? `<div style="margin-top:6px;font-size:.8rem;opacity:.7">他 ${budgetAlerts.length - 5} 店舗...</div>` : ''}
            `,
            showCancelButton: true,
            confirmButtonColor: '#f59e0b',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'はい',
            cancelButtonText: 'キャンセル',
            focusCancel: true,
          });
          // dbg('budget warning result', confirmBudget);
          if (!confirmBudget?.isConfirmed) return;
        }

        // Close then navigate
        // dbg('navigate', { nextRoute: window.nextRoute });
        // window.Swal.close();
        window.location = window.nextRoute;
      } catch (e) {
        console.warn('[orders/index cartModal proceedToNext] Failed to sync/validate:', e);
        window.Swal.close();
        await window.Swal.fire(window.langs('lang.label_f37f1d99'), window.langs('lang.label_84a7793f'), 'error');
      }
    },

    fmtCurrency(v, includeSymbol = false) {
      return window.fmtCurrency(v, includeSymbol);
    },
    // helpers
    _normalizeToArray(v) {
      return Array.isArray(v) ? v.slice() : v == null ? [] : [v];
    },
    _arrEqual(a, b) {
      if (a.length !== b.length) return false;
      for (let i = 0; i < a.length; i++) if (String(a[i]) !== String(b[i])) return false;
      return true;
    },
    _debounceTimer: null,
    debounce(fn, ms = 300) {
      clearTimeout(this._debounceTimer);
      this._debounceTimer = setTimeout(fn, ms);
    },
    safeLots(i) {
      return Number(i?.product?.lots ?? i?.lots ?? 0);
    },
    safePrice(i) {
      if (i?._override_price != null) return Number(i._override_price);
      const t = this._tierFor(i);
      if (t) return Number(t.price || 0);
      return Number(i?.product?.default_price ?? i?.default_price ?? 0);
    },

    chosenTierMaxDay(i) {
      const t = this._tierFor(i);
      return t ? Number(t.max_day || 0) : null;
    },

    safeQty(i) {
      return Number(i?.quantity ?? 0);
    },
    /**
     * Get Tax object for an item (from item, order, or default)
     */
    getTaxObject(item) {
      // If item has full tax object, use it
      if (item?.tax && typeof item.tax === 'object') {
        return item.tax;
      }
      // If item has tax_percentage, create tax object with defaults
      if (item?.tax_percentage != null) {
        return {
          tax_percentage: Number(item.tax_percentage) || 0,
          tax_type: item.tax_type || this.defaultTax.tax_type || 'exclusive',
          rounding_mode: item.rounding_mode || this.defaultTax.rounding_mode || 'round',
          rounding_unit: item.rounding_unit ?? this.defaultTax.rounding_unit ?? 1,
          apply_scope: item.apply_scope || this.defaultTax.apply_scope || 'total',
        };
      }
      // Use default tax
      return this.defaultTax;
    },
    safeTaxPct(i) {
      const taxObj = this.getTaxObject(i);
      return Number(taxObj?.tax_percentage ?? this.defaultTax?.tax_percentage ?? 0);
    },
    // 値を丸めるユーティリティ（円単位）
    roundByMode(value, mode = this.taxRounding, unit = 1) {
      return window.TaxCalculator.roundByMode(value, mode, unit);
    },
    formatYen(value, mode = this.taxRounding) {
      const num = this.roundByMode(value, mode);
      return window.formatNumber(num);
    },
    // ---- Sorting helpers (category_cd asc, with string+number safe handling) ----
    toSafeStr(v) {
      return (v ?? '').toString();
    },

    // put this inside your component once
    _collator: new Intl.Collator('ja-JP-u-kn-true-ka-shifted', {
      numeric: true, // "2" < "10"
      sensitivity: 'base', // ignore case/diacritics for primary compare
      usage: 'sort',
    }),

    toSafeStr(v) {
      return (v ?? '').toString();
    },
    compareCategoryCd(a, b) {
      const sa = this.toSafeStr(a?.category_cd);
      const sb = this.toSafeStr(b?.category_cd);

      // primary compare (numeric + case-insensitive, Japanese collation)
      let r = this._collator.compare(sa, sb);
      if (r !== 0) return r;

      // deterministic tiebreaker (case-sensitive)
      // same locale but sensitivity defaults to 'variant' here via plain string compare
      return sa.localeCompare(sb, 'ja-JP');
    },

    byCategoryCdAsc(a, b) {
      // 1) Sort by display_order first
      const orderA = Number(a?.display_order ?? 0);
      const orderB = Number(b?.display_order ?? 0);
      if (orderA !== orderB) {
        return orderA - orderB;
      }

      // 2) Then by category_cd
      const r = this.compareCategoryCd(a, b);
      if (r !== 0) return r;

      // 3) Finally by category_name
      return this._collator.compare(this.toSafeStr(a?.category_name), this.toSafeStr(b?.category_name));
    },

    // Enlarged Modal Methods
    openEnlarged() {
      // // console.log('openEnlarged called', this.isEnlargedModalOpen);
      this.isEnlargedModalOpen = true;
      this.zoomLevel = 1;
      this.loadingImage = true;
      // // console.log('isEnlargedModalOpen set to', this.isEnlargedModalOpen);
    },
    closeEnlarged() {
      // // console.log('closeEnlarged called');
      this.isEnlargedModalOpen = false;
    },
    /**
     * Rental product detail: Escape only closes nested UI (flatpickr, enlarged image).
     * The product dialog itself is closed only via explicit 閉じる / × (see closeProductDetail) — not backdrop, not Escape.
     */
    handleRentalDetailEscape(e) {
      if (!this.isDetailOpen) return;
      if (this.isEnlargedModalOpen) {
        e?.preventDefault?.();
        e?.stopPropagation?.();
        this.closeEnlarged();
        return;
      }
      const roots = document.querySelectorAll('[data-rental-detail-start], [data-rental-detail-end]');
      for (const el of roots) {
        const fp = el?._flatpickr;
        if (fp?.isOpen) {
          e?.preventDefault?.();
          e?.stopPropagation?.();
          fp.close();
          return;
        }
      }
      e?.preventDefault?.();
    },
    /**
     * Default / hansoku product detail: Escape only closes the enlarged image overlay.
     * The dialog itself is closed only via 閉じる / × (closeProductDetail) — not backdrop, not Escape.
     */
    handleProductDetailEscape(e) {
      if (!this.isDetailOpen) return;
      if (this.isEnlargedModalOpen) {
        e?.preventDefault?.();
        e?.stopPropagation?.();
        this.closeEnlarged();
        return;
      }
      e?.preventDefault?.();
    },
    /** Rental product detail: staff with 新規発注; admins may preview without that permission. */
    userCanPreviewRentalProductDetail() {
      const p = window.UserPermissions;
      return !!(p && (p.CREATE_STANDARD_ORDER || p.ADMIN));
    },
    /** Admins have no assigned store; backend uses a sample store — avoid auto calculate-rental spam. */
    isRentalAdminManualCalculate() {
      return !!window.UserPermissions?.ADMIN;
    },
    zoom(delta) {
      this.zoomLevel = Math.max(0.1, Math.min(this.zoomLevel + delta, 5));
    },
    get groupedDownloadCartList() {
      const buckets = {};
      for (const it of this.downloadCart) {
        const key = it.top_category_name || window.langs('lang.label_15bfc5e0');
        (buckets[key] ??= []).push(it);
      }
      // 見出しの並び順を制御したい場合はここで sort()
      return Object.entries(buckets).map(([name, items]) => ({ name, items }));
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

    _cartRefreshing: false,

    // Check if currently selected product is in cart
    get isProductInCart() {
      if (!this.selectedProduct?.product_id) return false;
      return this.cartMap.hasOwnProperty(this.selectedProduct.product_id);
    },

    // Get quantity of currently selected product in cart
    get productQuantityInCart() {
      if (!this.selectedProduct?.product_id) return 0;
      const cartItem = this.cartMap[this.selectedProduct.product_id];
      return cartItem?.quantity || cartItem?.qty || 0;
    },

    // NEW: central open handler (can be expanded later if needed)
    openCartModal() {
      // // console.log('[orders/index] openCartModal triggered');
      this.cartBudgetInfo = null;

      if (typeof this.resetCartState === 'function') {
        // // console.log('[orders/index] calling resetCartState');
        this.resetCartState();
      }

      // // console.log('[orders/index] calling refreshCartBudget');
      this.refreshCartBudget().finally(() => {
        // // console.log('[orders/index] setting isCartModalOpen to true');
        this.isCartModalOpen = true;
      });
    },

    // OPTIONAL: central close handler (reset guard if you close programmatically)
    closeCartModal() {
      this.isCartModalOpen = false;
      this._cartRefreshing = false;
      this.cartBudgetInfo = null;
    },
    resetCartState() {
      // Hard reset all local cart-related state (keep cartBudgetInfo - it is set by refreshCartBudget when modal opens and must not be wiped by the $watch that runs after)
      this.cart = [];
      this.cartMap = {};
      this.cartCount = 0;
      this.formErrors = [];
      this.editingCartId = null;

      // Optional: if you want orderConfirm modal to always recompute from fresh cart
      this.orderForm = {
        store_id: '',
        delivery_date: '',
        note: '',
        orderConfirmItems: [],
      };
    },
    async refreshCartBudget() {
      try {
        const mainCategoryId = Number(window.parent_main_category_id || 0);
        if (!mainCategoryId) {
          this.cartBudgetInfo = null;
          return;
        }

        const tenantName = window.tenant?.tenant_name || window.location.pathname.split('/')[2];

        const params = {
          main_category_id: mainCategoryId,
        };

        // store_id は将来の拡張用（単一店舗での絞り込みが必要になったらここでセット）
        if (this.orderForm?.store_id) {
          params.store_id = this.orderForm.store_id;
        }

        const res = await window.axios.get(`/api/backend/${tenantName}/widget/main-category-usage`, {
          params,
        });

        this.cartBudgetInfo = res?.data?.data ?? res?.data ?? null;
      } catch (e) {
        console.error('Failed to load cart budget info', e);
        this.cartBudgetInfo = null;
      }
    },

    async init() {
      // // console.log('[orders/index] init started');
      // // console.log('[orders/index] isCartModalOpen:', this.isCartModalOpen);
      // ============================================================
      // 0) FAST BOOTSTRAP: if server did not embed heavy globals,
      //    load them once from init_url and set window.* to keep
      //    the rest of your code unchanged.
      // ============================================================
      try {
        // You said you don't want to change the Blade injector, so we keep using window.*
        // We just ensure these exist before your existing logic reads them.
        if ((!window.categoryTree || !window.categories || !window.depts || !window.store_groups) && window.init_url) {
          const res = await fetch(window.init_url, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            credentials: 'same-origin',
          });

          if (!res.ok) throw new Error(`init fetch failed: ${res.status}`);

          const json = await res.json();

          // Expecting { payload: {...}, layoutIndex: {...} }
          const payload = json?.payload || {};
          const layoutIndex = json?.layoutIndex || null;

          // Inject to window.* so your code below doesn't change
          window.categories = payload.categories ?? window.categories ?? [];
          window.categoryTree = payload.categoryTree ?? window.categoryTree ?? null;
          window.selected_category = payload.selected_category ?? window.selected_category ?? null;

          window.depts = payload.depts ?? window.depts ?? [];
          window.store_groups = payload.store_groups ?? window.store_groups ?? [];

          window.cart_calculations = payload.cart_calculations ?? window.cart_calculations ?? '{}';
          window.product_status_type = payload.product_status_type ?? window.product_status_type ?? 'PUBLIC';
          window.productStatusTypes = payload.productStatusTypes ?? window.productStatusTypes ?? [];
          this.layoutHtml = json.layoutHtml || null;
          // If your page reads category_layout from hidden input, keep it.
          // But if you want to also populate it from init:
          // (Only do this if you have those hidden inputs; otherwise skip safely)
          const categoryLayoutEl = document.getElementById('categoryLayoutsJson');
          if (categoryLayoutEl && !categoryLayoutEl.value && payload.category_layout) {
            try {
              categoryLayoutEl.value = JSON.stringify(payload.category_layout);
            } catch (_) { }
          }

          // Optional: if you also have hidden inputs for layoutIndex:
          const typeByIdEl = document.getElementById('layoutTypeById');
          if (typeByIdEl && !typeByIdEl.value && layoutIndex) {
            try {
              // If you store layoutIndex differently, adjust this line.
              typeByIdEl.value = JSON.stringify(layoutIndex);
            } catch (_) { }
          }
        }
      } catch (e) {
        console.error('Init bootstrap failed:', e);
        // Keep going; your existing code may still work if server embedded data
      }
      const rawTree = window.categoryTree;
      const rawList = window.categories;
      const signature = this._getCategoryTreeSourceSignature(rawTree, rawList);

      // ✅ Try cache first
      const cached = this._readBuiltCategoryTreeCache(signature);
      if (cached) {
        this.roots = cached.roots || [];
        this.availableCategories = cached.availableCategories || [];
      } else {
        // ✅ Build once
        const built = buildCategoryTree(rawTree);
        const roots = ensureUniqueKeysOnTree(built.roots);

        // Sort both roots and rawList by display_order
        roots.sort((a, b) => this.byCategoryCdAsc(a, b));
        rawList.sort((a, b) => this.byCategoryCdAsc(a, b));

        this.roots = roots;
        this.availableCategories = rawList;

        // ✅ Save built output
        this._writeBuiltCategoryTreeCache(signature, {
          roots: this.roots,
          availableCategories: this.availableCategories,
        });
      }

      // ✅ Load physical cartMap from persistence for "instant" UI state
      this._loadCartMap();

      // ===== Pre-apply predefined filters BEFORE anything else =====
      this.form.dept_id = this._predefined.dept_ids.slice();
      this.form.store_group_id = this._predefined.store_group_ids.slice();

      // (optional) also mirror to top-level if you rely on them elsewhere
      this.depts = window.depts;
      this.store_groups = window.store_groups;
      const restored = this._applySidebarCacheIfAny();
      // ✅ If no cache, keep your original predefined behavior
      if (!restored) {
        this.form.dept_id = this._predefined.dept_ids.slice();
        this.form.store_group_id = this._predefined.store_group_ids.slice();
      }
      // ローディング状態の初期化
      this.loading = true;
      this.loadingMessage = window.langs('lang.label_16bbdc8a');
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
        // ===== 初期データの解析 =====
        this.loadingMessage = window.langs('lang.label_196a35df');
        this.loadingProgress = 5;

        // カート計算JSONの解析
        const cartCalculationsJson = window.cart_calculations;
        if (cartCalculationsJson) {
          try {
            this.cartCalculations = JSON.parse(cartCalculationsJson);
          } catch (e) {
            console.error(window.langs('lang.label_6c5141d5'), e);
            this.cartCalculations = {};
          }
        } else {
          this.cartCalculations = {};
        }

        // Load cart data to populate cartMap for product.added state
        await this.loadCart();

        this.loadingProgress = 10;

        // カテゴリレイアウトJSONの解析
        const categoryLayoutEl = document.getElementById('categoryLayoutsJson');
        if (categoryLayoutEl && categoryLayoutEl.value) {
          try {
            this.categoryLayouts = JSON.parse(categoryLayoutEl.value);
          } catch (e) {
            console.error(window.langs('lang.label_ab25a99e'), e);
            this.categoryLayouts = [];
          }
        }
        this._buildLayoutLookups();

        // product_status_type can be window.langs('lang.label_8e3bbd50') OR [window.langs('lang.label_8e3bbd50'),window.langs('lang.label_4e158341')]
        this.form.product_status_type = this._toStatusArray(window?.product_status_type ?? 'PUBLIC');

        // (optional) keep the top-level mirror in sync if you use it elsewhere
        this.product_status_type = this.form.product_status_type.slice();

        this.loadingProgress = 60;

        // ===== 並列データ取得 =====
        this.loadingMessage = window.langs('lang.label_ec44f143');

        // タスク名の配列（デバッグとメッセージ表示用）
        const taskNames = [
          window.langs('lang.label_b411df3f'),
          window.langs('lang.label_38855a57'),
          window.langs('lang.label_927751ff'),
          window.langs('lang.label_b9d7344f'),
          window.langs('lang.label_17e93435'),
          window.langs('lang.label_da7ca8af'),
        ];
        // Default Sidebar Open/Close Logic
        if (!restored) {
          if (window.default_sidebar_open) {
            // Only expand top-level roots, not the entire tree
            const list = Array.isArray(this.roots) ? this.roots : [];
            list.forEach((c) => this.openNodes.add(String(c.unique_key ?? c.category_id)));
          } else {
            // Explicitly ensure it is empty if default is closed
            this.openNodes.clear();
          }
        }

        // Default Sidebar Open/Close Logic
        if (!restored && window.default_sidebar_open) {
          const list = Array.isArray(this.availableCategories) ? this.availableCategories : [];
          list.forEach((c) => this.openNodes.add(String(c.unique_key ?? c.category_id)));
        }

        // 1) If server pre-selects a category, use it only if it exists
        const pre = window.selected_category;
        const firstRoot = Array.isArray(this.roots) && this.roots.length ? this.roots[0] : null;
        if (pre && this.findCategoryById(pre)) {
          // If sidebar default is closed, do NOT auto-expand even for pre-selected category
          this.selectNode(String(pre), !!window.default_sidebar_open);
          // return;
        } else if (firstRoot) {
          const shouldExpand = !!window.default_sidebar_open;
          this.selectNode(String(firstRoot.category_id), shouldExpand);
          //return;
        }
        this.depts = window.depts;

        this.store_groups = window.store_groups;

        const totalTasks = taskNames.length;
        let completedTasks = 0;

        const updateProgress = (taskIndex) => {
          completedTasks++;
          this.loadingMessage = `${taskNames[taskIndex]}${window.langs('lang.loaded_progress')} (${completedTasks}/${totalTasks})`;
          // 15%〜70%の範囲で進行状況を更新
          this.loadingProgress = 15 + Math.floor((completedTasks / totalTasks) * 55);
        };

        const results = await Promise.allSettled([
          //this.loadProducts(1).then(() => updateProgress(0)),
          //this.fetchAllCategories().then(() => updateProgress(0)),
          //this.fetchAllStoreGroups().then(() => updateProgress(1)),
          //this.fetchAllDepts().then(() => updateProgress(2)),
          // this.loadCart().then(() => updateProgress(3)),
          // this.fetchDownloadCartList().then(() => updateProgress(4)),
          this.fetchCartCount().then(() => updateProgress(5)),
          //this.loadProducts(1), // コメントアウト（元のコードと同様）
        ]);

        // エラーログ
        results.forEach((r, i) => {
          if (r.status === 'rejected') {
            console.error(`タスク ${i} (${taskNames[i]})が失敗しました:`, r.reason);
          }
        });

        // ===== リアクティブエフェクトの設定 =====
        this.loadingMessage = window.langs('lang.label_7ddef8fc');
        this.loadingProgress = 75;

        Alpine.effect(() => {
          if (this.isOrderConfirmModalOpen) this.loadOrderConfirmItems();
        });

        // Always refresh when the cart modal opens
        this.$watch('isCartModalOpen', async (open) => {
          if (!open) {
            this._cartRefreshing = false;
            return;
          }
          if (this._cartRefreshing) return;
          this._cartRefreshing = true;

          //  Reset everything locally, then fetch a fresh snapshot
          this.resetCartState();
          try {
            await this.loadCart();
            await this.fetchCartCount();
          } finally {
            // keep guard true while open; it resets when closed
          }
        });

        this.loadingProgress = 80;

        // ===== 初期フィルターの設定 =====
        this.loadingMessage = window.langs('lang.label_c72c6054');

        if (window.depts_id) this.form.dept_id = window.depts_id;
        if (window.store_groups_id) this.form.store_group_id = window.store_groups_id;

        this.loadingProgress = 85;

        // ===== 初期カテゴリ選択と商品読み込み =====

        this.initialized = true;

        // store_group_id (単一/複数)
        let _prevSG = [];
        this.$watch(
          () => JSON.stringify(this._normalizeToArray(this.form.store_group_id)),
          (nowJson) => {
            if (!this.initialized) return;
            const now = JSON.parse(nowJson);
            if (this._arrEqual(_prevSG, now)) return;
            _prevSG = now;
            this.debounce(() => this.loadProducts(1), 250);
          },
        );

        // dept_id (単一/複数)
        let _prevDept = [];
        this.$watch(
          () => JSON.stringify(this._normalizeToArray(this.form.dept_id)),
          (nowJson) => {
            if (!this.initialized) return;
            const now = JSON.parse(nowJson);
            if (this._arrEqual(_prevDept, now)) return;
            _prevDept = now;
            this.debounce(() => this.loadProducts(1), 250);
          },
        );

        // ソート変更
        this.$watch('form.sort_by', () => this.loadProducts(1));
        this.$watch('form.sort_order', () => this.loadProducts(1));

        // ちらつき防止のためのローダーの最小表示時間を確保
        const elapsedTime = Date.now() - (this.loadingStartTime || Date.now());
        const remainingTime = Math.max(0, 800 - elapsedTime); // 多数のタスクのため少し長めに

        if (remainingTime > 0) {
          await new Promise((resolve) => setTimeout(resolve, remainingTime));
        }

        // 完了アニメーション
        this.loadingProgress = 100;
        this.loadingMessage = window.langs('lang.label_ea5d952e');

        // 少し遅延を入れて100%の表示を見せる
        await new Promise((resolve) => setTimeout(resolve, 200));

        // モーダルの状態を更新
        const allSucceeded = results.every((r) => r.status === 'fulfilled');
        this.activeModal = allSucceeded ? null : 'global_error';
        const typeMapEl = document.getElementById('layoutTypeById');
        this.layoutTypeById = {};
        if (typeMapEl?.value) {
          try {
            this.layoutTypeById = JSON.parse(typeMapEl.value) || {};
          } catch (_) { }
        }
        Alpine.effect(() => {
          if (!this.isDetailOpen && this._formSnapshot) {
            const snap = this._formSnapshot;
            this.form.category_id = snap.category_id ?? null;
            this.form.category_type = snap.category_type ?? null;
            this.headingTitle = snap.headingTitle ?? this.headingTitle;
            this._formSnapshot = null;
          }
        });
        this._setupSidebarCacheWatchers();
        // ✅ If cache had selectedNode, apply it properly (this triggers loadProducts once)
        if (restored && this.selectedNode != null) {
          const shouldExpand = !!window.default_sidebar_open;
          // Pass false to autoExpand to preserve the exact open/closed state from cache
          this.selectNode(this.selectedNode, shouldExpand);
        }
        this.loadingMessage = window.langs('lang.label_df6530a4');

        this.loadingProgress = 90;

        // ===== ウォッチャーの設定 =====
        this.loadingMessage = window.langs('lang.label_c5dabf5e');

        //await this.selectInitialCategory();

        // Check for deep link product
        this.checkDeepLink();
        window.addEventListener('hashchange', () => this.checkDeepLink());
      } catch (error) {
        console.error(window.langs('lang.label_2d0c04cf'), error);
        this.loading = false;
        // Global loading finished
        this.activeModal = null;
        Alpine.store('loading').active = false;
      } finally {
        this.productLoading = false;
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
    checkDeepLink() {
      if (window.location.hash) {
        const match = window.location.hash.match(/product_id=(\d+)/);
        if (match) {
          const pid = match[1];
          // Call openProductDetail with a minimal object containing product_id
          this.openProductDetail({ product_id: pid });
        }
      }
    },
    hasCategories() {
      return Array.isArray(this.availableCategories) && this.availableCategories.length > 0;
    },
    findCategoryById(id) {
      const list = Array.isArray(this.availableCategories) ? this.availableCategories : [];
      return list.find((c) => Number(c.category_id) === Number(id)) || null;
    },
    // async selectInitialCategory() {
    //   // give DOM/computed effects a tick (after searchModalInit/buildMap/etc.)
    //   await this.$nextTick();

    //   // If nothing loaded, do NOT try to select a node
    //   if (!this.hasCategories()) {
    //     // You can still fetch product list without a category
    //     this.loadProducts(1);
    //     return;
    //   }

    //   // 1) If server pre-selects a category, use it only if it exists
    //   const pre = window.selected_category;
    //   if (pre && this.findCategoryById(pre)) {
    //     this.selectNode(String(pre));
    //     return;
    //   }

    //   // 2) Else, use the first root if present
    //   const firstRoot = Array.isArray(this.roots) && this.roots.length ? this.roots[0] : null;
    //   if (firstRoot) {
    //     // this.openNodes.add(String(firstRoot.unique_key ?? firstRoot.category_id));
    //     this.selectNode(String(firstRoot.category_id));

    //     // Force close the selected root so it doesn't auto-expand by default
    //     this.openNodes.delete(String(firstRoot.category_id));
    //     //return;
    //   }

    //   // 3) As a final fallback, show products with no category filter
    //   this.loadProducts(1);
    // },

    // --- Quantity validation against product.lots ---
    validateQuantity(product, quantity, opts = {}) {
      if (opts?.skipLotsCheck) return { ok: true };
      const lots = Number(product?.lots ?? product?.product?.lots ?? 0);
      const q = Number(quantity ?? 0);

      // No lot restriction
      if (!Number.isFinite(lots) || lots <= 0) return { ok: true, snapped: q };

      // Calculate partial valid quantity (Min = lots, Step = lots)
      // "if input < product lot .. use product lot" -> Math.max(lots, ...)
      // "and if product lot *2 please" -> multiple of lots
      const snapped = Math.max(lots, Math.ceil(q / lots) * lots);

      if (q !== snapped) {
        // If auto-correct is requested, return ok=false but provide snapped value
        // The caller (updateCart) should handle the UI update.
        if (!opts?.autoCorrect) {
          window.Swal?.fire({
            icon: 'info',
            title: window.langs('lang.label_138a6766'),
            text: `発注数はロット数（${lots}）の倍数でお願いいたします。`,
            confirmButtonText: 'はい',
          });
        }
        return { ok: false, snapped };
      }

      // OK
      return { ok: true, snapped };
    },

    isFujiRental(it) {
      const isFuji = window.tenant?.tenant_name === 'fuji';
      const hasDates =
        !!(it?.tenant_define?.item_1 ?? it?.item_1 ?? it?.cart?.item_1) &&
        !!(it?.tenant_define?.item_2 ?? it?.item_2 ?? it?.cart?.item_2);
      return isFuji && hasDates;
    },
    cartStart(it) {
      if (!this.isFujiRental(it)) return '';
      return it?.tenant_define?.item_1 ?? it?.item_1 ?? it?.cart?.item_1 ?? '';
    },
    cartEnd(it) {
      if (!this.isFujiRental(it)) return '';
      return it?.tenant_define?.item_2 ?? it?.item_2 ?? it?.cart?.item_2 ?? '';
    },

    // Your calculation methods:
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
    // put inside the returned object of order_index()
    _daysFor(it) {
      const s = new Date(it?.tenant_define?.item_1 ?? it?.item_1 ?? '');
      const e = new Date(it?.tenant_define?.item_2 ?? it?.item_2 ?? '');
      if (Number.isNaN(s.getTime()) || Number.isNaN(e.getTime())) return 0;
      // inclusive days
      return Math.max(0, Math.ceil((e - s) / 86400000) + 1);
    },
    _tierFor(it) {
      const product = it?.product ?? it;
      const days = this._daysFor(it);
      return pickTier(days, product) || null; // uses your top-level pickTier()
    },
    receiveTierUpdated(e) {
      const { item, tier, days, rental_fee } = e.detail || {};
      if (!item) return;

      const cid = item.cart_id ?? item.id;

      // Ensure we update this.cart reactively
      this.cart = this.cart.map((it) => {
        if ((it.cart_id ?? it.id) === cid) {
          // Guard: if rental_fee is provided and values are identical, return same reference to avoid loops
          if (rental_fee != null && Object.prototype.hasOwnProperty.call(e.detail || {}, 'rental_fee')) {
            const curBase = Number(it._rental_base_price);
            const newBase = Number(rental_fee.base_price);
            const curDays = Number(it._rental_days);
            const newDays = Number(rental_fee.days);
            if (curBase === newBase && curDays === newDays) {
              return it;
            }
          }

          const updated = { ...it };

          // API-backed rental line total (cart detail + calculate-rental / calculateRentalFee)
          if (Object.prototype.hasOwnProperty.call(e.detail || {}, 'rental_fee')) {
            // // console.log(`[orders/index receiveTierUpdated] Item ${cid} received rental_fee:`, rental_fee);
            if (rental_fee == null) {
              delete updated._rental_base_price;
              delete updated._rental_days;
            } else if (Number.isFinite(Number(rental_fee.base_price))) {
              updated._rental_base_price = Number(rental_fee.base_price);
              updated._rental_days = Number(rental_fee.days) || this._daysFor(updated);
              // // console.log(
              // `[orders/index receiveTierUpdated] Item ${cid} updated _rental_base_price = ${updated._rental_base_price}`,
              // );
            }
          } else {
            // Manual tier update fallback
            delete updated._rental_base_price;
            delete updated._rental_days;

            const prev = Number(updated._days);
            const next = Number(days);
            updated._days = Number.isFinite(prev) && prev > 0 ? prev : Number.isFinite(next) && next > 0 ? next : 1;

            updated._override_price = tier ? Number(tier.price) : (updated._override_price ?? null);
            updated._tier_max_day = tier ? Number(tier.max_day) : (updated._tier_max_day ?? null);

            if (tier && updated.product) {
              updated.product.default_price = Number(tier.price || 0);
              updated.product.default_price_max_day = Number(tier.max_day || 0);
            }
          }
          return updated;
        }
        return it;
      });
      this.refreshTaxCalculations();
    },

    async syncAllRentalPrices() {
      //const // dbg = (...args) => // console.log('[orders/index syncAllRentalPrices]', ...args);
      const tenantName = window.tenant?.tenant_name || 'default';
      const rentals = this.cart.filter((i) => {
        const start = i?.tenant_define?.item_1 || i?.item_1;
        const end = i?.tenant_define?.item_2 || i?.item_2;
        return !!(start && end);
      });

      if (rentals.length === 0) return;

      // dbg('syncAllRentalPrices starting for', rentals.length, 'items');

      const promises = rentals.map(async (item) => {
        // items from loadCart might missing _rental_base_price
        const start = item?.tenant_define?.item_1 || item?.item_1;
        const end = item?.tenant_define?.item_2 || item?.item_2;

        if (!start || !end) return;

        try {
          const res = await window.axios.post(`/api/backend/${tenantName}/calculate-rental`, {
            product_id: item.product_id,
            quantity: item.quantity,
            start_date: start,
            end_date: end,
          });
          const rf = res.data?.data?.calculated?.rental_fee;
          if (rf && Number.isFinite(Number(rf.base_price))) {
            item._rental_base_price = Number(rf.base_price);
            item._rental_days = Number(rf.days);
            // dbg('synced rental price for item', item.product_id, rf.base_price);
          }
        } catch (e) {
          console.warn('Failed to sync rental price for budget check:', item.product_id, e);
        }
      });

      await Promise.all(promises);
      // dbg('syncAllRentalPrices finished');
      await this.refreshTaxCalculations();
    },

    async refreshTaxCalculations() {
      //const // dbg = (...args) => // console.log('[orders/index refreshTaxCalculations]', ...args);
      // dbg('refreshTaxCalculations called. Cart:', JSON.parse(JSON.stringify(this.cart || [])));
      if (this.isCalculatingTax) return;

      const allProducts = (this.cart || []).map((p) => {
        const qty = Number(p.quantity) || 1;
        const lineSubtotal = this._lineSubtotal(p);

        const unitPriceForTaxApi = lineSubtotal / qty;

        return {
          amount: unitPriceForTaxApi,
          quantity: qty,
          category_id: p.category_id,
          tax: {
            tax_percentage: Number(p?.tax_percentage) || Number(this.defaultTax?.tax_percentage) || 0,
          },
        };
      });

      if (allProducts.length === 0) {
        // dbg('No products in cart, resetting tax results');
        this.taxResults = { categories: {}, grandTotal: { subtotal: 0, tax: 0, total: 0 } };
        return;
      }

      // dbg('Requesting tax calculation for items:', allProducts);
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

    // fallback for when child didn't send days
    _safeDays(i) {
      // 1) prefer a positive value already set
      const d1 = Number(i?._days);
      if (Number.isFinite(d1) && d1 > 0) return d1;

      // 2) fallback: chosen tier's period (if positive)
      const d2 = Number(i?._tier_max_day);
      if (Number.isFinite(d2) && d2 > 0) return d2;

      // 3) fallback: dates on the item (inclusive) → if invalid, use 1 day
      const d3 = this._daysFor ? Number(this._daysFor(i)) : NaN;
      return Number.isFinite(d3) && d3 > 0 ? d3 : 1; // ← **was 0**, now truly 1
    },

    _lineSubtotal(i) {
      const api = Number(i?._rental_base_price);
      if (Number.isFinite(api) && api >= 0) {
        // // console.log(`[orders/index _lineSubtotal] Item ${i.cart_id || i.id}: using api _rental_base_price = ${api}`);
        return api;
      }
      const days = this._safeDays(i);
      const qty = Number(i?.quantity || 0);
      const tier = this._tierFor ? this._tierFor(i) : null;
      const price = this.safePrice(i);

      const isDurationAware =
        tier?.price_type === 'flat' || tier?.price_type === 'monthly' || tier?.price_type === 'sale';

      // // console.log(
      // `[orders/index _lineSubtotal] Item ${i.cart_id || i.id} fallback: price=${price}, qty=${qty}, days=${days}, isDurationAware=${isDurationAware}, price_type=${tier?.price_type}`,
      // );

      if (isDurationAware) {
        return price * qty;
      }

      if (days <= 0 || price <= 0 || qty <= 0) return 0;
      const result = price * qty * days;
      // // console.log(`[orders/index _lineSubtotal] Item ${i.cart_id || i.id} fallback result: ${result}`);
      return result;
    },

    subtotal(categoryId, items) {
      const res = this.taxResults?.categories?.[String(categoryId)];
      if (res) return res.subtotal;

      const formula = this.cartCalculations['category_id_' + categoryId]?.subtotal;
      if (!formula) {
        return items.reduce((sum, i) => sum + this._lineSubtotal(i), 0);
      }
      // If you do allow custom formula, it must be aware of days; otherwise prefer _lineSubtotal
      return this.evaluateFormula(formula, items);
    },

    tax(categoryId, items) {
      const res = this.taxResults?.categories?.[String(categoryId)];
      if (res) return res.tax;

      const formula = this.cartCalculations['category_id_' + categoryId]?.tax;
      const list = Array.isArray(items) ? items : [];

      if (!formula) {
        // Use alpine-tax for calculation (handles all scopes)
        const r = window.TaxCalculator.calculateMany(
          list,
          (it) => this.perItemSubtotal(it, false),
          (it) => this.getTaxObject(it),
          {
            defaultScope: 'line',
            groupByCategory: (it) => it?.category_id ?? it?.categoryId ?? categoryId,
          },
        );
        return Number(r.tax ?? r.totalTax ?? 0) || 0;
      }
      const dt = Number(this.defaultTax?.tax_percentage ?? 0);
      const sane = list.map((it) => ({
        ...it,
        tax_percentage: Number(it?.tax_percentage) || dt,
        __subtotal__: this.perItemSubtotal(it, false),
      }));
      const resFormula = this.evaluateFormula(formula, sane);
      return this.roundByMode(Number.isNaN(resFormula) ? 0 : resFormula);
    },
    perItemSubtotal(it, round = true) {
      const subtotal = this._lineSubtotal(it);
      return round ? this.roundByMode(subtotal) : subtotal;
    },

    totalPayment(categoryId, items) {
      const res = this.taxResults?.categories?.[String(categoryId)];
      if (res) return res.total;

      const f = this.cartCalculations['category_id_' + categoryId]?.total_payment;
      const list = Array.isArray(items) ? items : [];

      if (!f) {
        const r = window.TaxCalculator.calculateMany(
          list,
          (it) => this.perItemSubtotal(it, false),
          (it) => this.getTaxObject(it),
          {
            defaultScope: 'line',
            groupByCategory: (it) => it?.category_id ?? it?.categoryId ?? categoryId,
          },
        );

        // ✅ robust: prefer an explicit “grand total”, else subtotal + tax
        const subtotal = Number(r.subtotal ?? r.total ?? 0) || 0;
        const tax = Number(r.tax ?? r.totalTax ?? 0) || 0;

        return Number(r.total_payment ?? r.grandTotal ?? r.totalWithTax ?? subtotal + tax) || 0;
      }

      const dt = Number(this.defaultTax?.tax_percentage ?? 0);
      const sane = list.map((it) => ({
        ...it,
        tax_percentage: Number(it?.tax_percentage) || dt,
        __subtotal__: this.perItemSubtotal(it, false),
      }));

      const resFormula = this.evaluateFormula(f, sane);
      return this.roundByMode(Number.isNaN(resFormula) ? 0 : resFormula);
    },

    get totalSubtotal() {
      if (this.taxResults?.grandTotal?.subtotal > 0) {
        return this.taxResults.grandTotal.subtotal;
      }
      // Local fallback sum with debug
      const fallback = (this.cart || []).reduce((sum, item) => {
        const rowSub = this.perItemSubtotal(item, true);
        // // console.log(`[orders/index totalSubtotal] Item ${item.cart_id}: ${rowSub}`);
        return sum + rowSub;
      }, 0);
      return fallback;
    },

    get totalTax() {
      return this.taxResults?.grandTotal?.tax || 0;
    },

    get totalPaymentSum() {
      if (this.taxResults?.grandTotal?.total > 0) return this.taxResults.grandTotal.total;
      // Local fallback sum
      return this.totalSubtotal + this.totalTax;
    },

    get remainingBudget() {
      const info = this.cartBudgetInfo;
      if (!info) return null;

      const budget = Number(info.budget ?? 0);
      const used = Number(info.this_month ?? 0);

      // Sentinel-like huge budget = "no limit", hide 残予算
      if (budget >= 999999999999) return null;

      // Include budget 0: show 残予算 ¥0
      const remaining = budget - used;
      return remaining >= 0 ? remaining : 0;
    },

    get currentLayout() {
      // old: return this.categoryLayouts.find((c) => c.category_id === this.form.category_id) || null;
      return this.getLayoutFor(this.form.category_id, this.form.category_type);
    },

    async openProductDetail(product, cart_id = null) {
      try {
        this.detailLoading = true; // optional: show spinner for whole modal
        this.isDetailOpen = false; // ensure modal does NOT open early
        if (this._rentalDetailFpSyncTimer) {
          clearTimeout(this._rentalDetailFpSyncTimer);
          this._rentalDetailFpSyncTimer = null;
        }
        // Fresh simulation per product; stale mins + flatpickr minDate would clear user-picked dates.
        this.rentalCalculationResult = null;
        this.rentalCalculationLoading = false;

        // Theme variables preparation
        const Theme = window.Theme || {};
        const themeColor = window.header_js_variables?.themeColor || 'emerald';
        const text50 = Theme.text?.['50'] || `text-${themeColor}-50`;
        const text100 = Theme.text?.['100'] || `text-${themeColor}-100`;
        const text200 = Theme.text?.['200'] || `text-${themeColor}-200`;
        const text300 = Theme.text?.['300'] || `text-${themeColor}-300`;
        const text400 = Theme.text?.['400'] || `text-${themeColor}-400`; // used for strong packet
        const textStrong = Theme.neutral?.textStrong || 'text-gray-900';
        const textMuted = Theme.neutral?.textMuted || 'text-gray-500';
        const textFaint = Theme.neutral?.textFaint || 'text-gray-400';

        // ✅ show SweetAlert2 loading (Glass-morphism style)
        window.Swal.fire({
          title: window.langs('lang.label_ea029ca9'),
          customClass: {
            popup: 'glass-modal',
            title: `${textStrong} !text-xl !font-bold !pt-8`,
            htmlContainer: '!pb-8'
          },
          html: `
    <div style="display:flex; flex-direction:column; align-items:center; gap:20px;">
      <svg width="220" height="80" viewBox="0 0 220 80" role="img" aria-label="loading">
        <!-- ☁ Cloud (Refined) -->
        <g transform="translate(10,5)">
          <path d="M45 50c-10 0-18-7-18-15 0-8 6-14 13-16 2-9 11-15 21-15 12 0 21 8 23 18 8 1 14 7 14 15 0 9-8 16-18 16H45z"
            class="${text100}" fill="currentColor" opacity="0.6"/>
          <path d="M45 50c-10 0-18-7-18-15 0-8 6-14 13-16 2-9 11-15 21-15 12 0 21 8 23 18 8 1 14 7 14 15 0 9-8 16-18 16H45z"
            class="${text300}" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/>
        </g>

        <!-- 💻 Client (Minimalist) -->
        <g transform="translate(165,32)">
          <rect x="0" y="0" rx="6" ry="6" width="36" height="24"
                class="${text50}" fill="currentColor" stroke="currentColor" stroke-width="2" opacity="0.4"/>
          <rect x="6" y="6" width="24" height="12" rx="3" class="${text300}" fill="currentColor"/>
          <path d="M12 28h12M18 24v4" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
        </g>

        <!-- 🌈 Data packets (Theme-colored & Glowy) -->
        <circle cx="100" cy="42" r="5" class="${text400}" fill="currentColor">
          <animate attributeName="cx" values="100;160" dur="1s" repeatCount="indefinite"/>
          <animate attributeName="opacity" values="0;1;1;0" dur="1s" repeatCount="indefinite"/>
        </circle>

        <circle cx="100" cy="42" r="3.5" class="${text200}" fill="currentColor" opacity="0">
          <animate attributeName="cx" values="100;160" dur="1s" begin="0.33s" repeatCount="indefinite"/>
          <animate attributeName="opacity" values="0;1;1;0" dur="1s" begin="0.33s" repeatCount="indefinite"/>
        </circle>

        <circle cx="100" cy="42" r="2.5" class="${text100}" fill="currentColor" opacity="0">
          <animate attributeName="cx" values="100;160" dur="1s" begin="0.66s" repeatCount="indefinite"/>
          <animate attributeName="opacity" values="0;1;1;0" dur="1s" begin="0.66s" repeatCount="indefinite"/>
        </circle>
      </svg>

      <div style="text-align:center; line-height:1.6;">
        <div class="${textMuted}" style="font-size:14px; font-weight:600; letter-spacing:0.02em;">
          ${window.langs('lang.retrieving_data')}
        </div>
        <div class="${textFaint}" style="font-size:12px; margin-top:4px;">
          ${window.langs('lang.please_wait')}
        </div>
      </div>
    </div>
  `,
          showConfirmButton: false,
          allowOutsideClick: false,
          allowEscapeKey: false,
        });

        // --- API call ---
        const tenantName = window.tenant?.tenant_name || 'default';
        const response = await window.axios.get(`/api/backend/${tenantName}/products/${product.product_id}`);

        this.closeDownloadList();

        // snapshot restore point
        this._formSnapshot = {
          category_id: this.form.category_id,
          category_type: this.form.category_type,
          headingTitle: this.headingTitle,
        };

        // assign server data
        this.selectedProduct = response.data.data;

        // Check if product belongs to current Main Category context (if set)
        if (window.parent_main_category_id) {
          const pCategories = this.selectedProduct.product_categories;
          let matchFound = false;

          // Check category1..5
          for (let i = 1; i <= 5; i++) {
            const catObj = pCategories ? pCategories[`category${i}`] : null;
            if (catObj && catObj.product_main_category_id == window.parent_main_category_id) {
              matchFound = true;
              break;
            }
          }

          if (!matchFound) {
            // Not in this main category -> Show warning & close
            window.Swal.fire({
              icon: 'warning',
              title: window.langs('lang.label_fed126e5'),
              text: window.langs('lang.label_82c66861') || 'The product does not belong to the selected category context.',
            });
            this.closeProductDetail();
            return;
          }
        }

        // modal flags
        this.previewImageIndex = 0;
        this.loadingImage = true;
        this.imageNonce = Date.now();

        // Set timeout fallback to clear loading state (10 seconds)
        this.clearImageLoadTimeout();
        this._imageLoadTimeout = setTimeout(() => {
          this.loadingImage = false;
        }, 10000);

        // init detailForm — merge cart row + cartMap: cartMap is often slim (no tenant_define);
        // without the full row, dates fall back to product.tenant_define and look "reset".
        // init detailForm — merge cart row + cartMap
        const isFuji = window.tenant?.tenant_name === 'fuji';
        const pid = this.selectedProduct.product_id;

        // If cart_id is explicitly passed, we are editing that specific line.
        // If not, we might be opening from the product list (Add New).
        let existingCartItem = null;
        if (cart_id) {
          const fromCart = Array.isArray(this.cart) ? this.cart.find((c) => c.cart_id === cart_id) : null;
          const mapEntry = Object.values(this.cartMap || {}).find((m) => m.cart_id === cart_id);
          existingCartItem = { ...(mapEntry || {}), ...(fromCart || {}), cart_id };
        } else if (!isFuji) {
          // Legacy behavior for other tenants: auto-lookup if only one item per product is expected.
          const fromCart = Array.isArray(this.cart) ? this.cart.find((c) => c.product_id === pid) : null;
          const mapEntry = this.cartMap[pid];
          if (fromCart || mapEntry) {
            existingCartItem = {
              ...(mapEntry || {}),
              ...(fromCart || {}),
              cart_id: fromCart?.cart_id ?? mapEntry?.cart_id,
            };
          }
        }

        if (existingCartItem && existingCartItem.cart_id) {
          this.editingCartId = existingCartItem.cart_id;
          this.detailForm = this._getInitialDetailForm(this.selectedProduct, existingCartItem);
        } else {
          this.editingCartId = null;
          this.detailForm = this._getInitialDetailForm(this.selectedProduct);
        }
        window.Swal.close();
        // finally open
        this.isDetailOpen = true;
        this.cartReloaded = true;
        this._saveCartMap();
      } catch (error) {
        window.Swal.close();
        console.error('[openProductDetail] Failed:', error);

        // show SweetAlert2 or toast if available
        if (window.Swal) {
          Swal.fire({
            icon: 'error',
            title: window.langs('lang.label_3b2f6793') || 'Failed to load product',
            text: error.response?.data?.message ?? 'Please try again.',
          });
        } else {
          alert('Failed to load product. Please try again.');
        }
      } finally {
        this.detailLoading = false;
      }
    },

    get allImages() {
      // Chirashi thumbnail (single)
      const chirashi = this.selectedProduct?.chirashi_thumbnail
        ? [
          {
            type: 'chirashi',
            path: this.selectedProduct.chirashi_thumbnail,
            dt: this.getDt(this.selectedProduct?.updated_at),
          },
        ]
        : [];
      // Product images (sorted + mapped)
      const productImages = (this.selectedProduct?.images || [])
        .slice()
        .sort((a, b) => {
          const aOrder = a.display_order ?? 9999;
          const bOrder = b.display_order ?? 9999;
          return aOrder - bOrder;
        })
        .map((img) => {
          const path = img.image?.thumbnail_path;
          const updatedAt = img.image?.updated_at;
          return {
            type: 'product',
            path,
            main_img: img.image?.main_img,
            dt: this.getDt(updatedAt),
          };
        });

      const images = [...chirashi, ...productImages];
      if (images.length === 0) {
        images.push({ type: 'default', path: '/tenant/no-image.png', dt: this.getDt() });
      }
      return images;
    },

    async addDetailToCart() {
      if (!this.selectedProduct) {
        console.error('No product selected.');
        return;
      }
      const q = Number(this.detailForm.quantity ?? 1);
      const v = this.validateQuantity(this.selectedProduct, q);
      if (!v.ok) return;
      this.isAddingToCart = true;

      try {
        // If editing existing cart item, update it
        if (this.editingCartId) {
          const cartItem = this.cart.find((c) => c.cart_id === this.editingCartId);
          if (cartItem) {
            cartItem.quantity = this.detailForm.quantity;
            cartItem.tenant_define = { ...cartItem.tenant_define, ...this.detailForm };

            await this.updateCart(cartItem);
            this.closeProductDetail();
            return;
          }
        }

        // Otherwise, add new item
        await this.addToCart(this.selectedProduct, { ...this.detailForm });

        // --- Premium Success Toast ---
        this.closeProductDetail();
        this._showCartAddedToast(this.selectedProduct);

        // Optionally reload cart if needed (addToCart usually handles it or triggers init)
        // await this.loadCart();
      } catch (error) {
        console.error('Failed to add/update cart item', error);
      } finally {
        this.isAddingToCart = false;
        if (this.isDetailOpen) {
          this.closeProductDetail();
        }
      }
    },
    closeProductDetail() {
      this.clearImageLoadTimeout();
      this.isDetailOpen = false;
      this.selectedProduct = null;
      this.previewImageIndex = 0;
      this.loadingImage = false;
      this.isEnlargedModalOpen = false;
      this.zoomLevel = 1;
      if (this._rentalDetailFpSyncTimer) {
        clearTimeout(this._rentalDetailFpSyncTimer);
        this._rentalDetailFpSyncTimer = null;
      }
      this.rentalCalculationResult = null;
      this.rentalCalculationLoading = false;
      this.editingCartId = null;
      this.detailForm = (() => {
        const obj = { quantity: 1 };
        for (let i = 1; i <= 100; i++) {
          obj[`item_${i}`] = '';
        }
        return obj;
      })();
    },

    async loadCart() {
      //const // dbg = (...args) => // console.log('[orders/index loadCart]', ...args);
      this.cartLoading = true;
      try {
        const tenantName = window.tenant?.tenant_name || 'default';
        let currentPage = 1;
        let lastPage = 1;
        let allItems = [];
        let taxData = [];

        let lastRes = null;
        do {
          const categoryId = window.parent_main_category_id || '';
          const res = await window.axios.get(
            `/api/backend/${tenantName}/orders_carts?page=${currentPage}&parent_main_category_id=${categoryId}`,
          );
          lastRes = res;
          const rawData = res.data?.data ?? {};
          const pageData = rawData.data ?? {};
          const pageItems = Object.entries(pageData)
            .filter(([key, value]) => key !== 'tax' && typeof value === 'object' && !Array.isArray(value))
            .map(([_, value]) => value); // skip "tax"

          if (currentPage === 1) {
            taxData = pageData.tax ?? [];
            lastPage = rawData.last_page ?? 1;
          }
          allItems.push(...pageItems);
          currentPage++;
        } while (currentPage <= lastPage);

        // Deduplicate items by cart_id to prevent ghost rows/totals
        const seen = new Set();
        const items = [];
        const duplicates = [];
        for (const it of allItems) {
          const cid = it.cart_id || it.id;
          if (cid && seen.has(cid)) {
            duplicates.push(cid);
            continue;
          }
          if (cid) seen.add(cid);
          items.push(it);
        }
        if (duplicates.length > 0) {
          console.warn('[orders/index loadCart] GHOST DUPLICATES DETECTED AND REMOVED:', duplicates);
        }
        // dbg('Cart items loaded and deduplicated:', items.length, 'ids:', Array.from(seen));
        allItems = items;

        for (const item of items) {
          const p = item?.product;
          if (!p) continue;

          const meta = this.statusMeta(p);

          const keys = Array.isArray(meta?.active_keys)
            ? meta.active_keys
            : meta?.active_key
              ? [meta.active_key]
              : meta?.key
                ? [meta.key]
                : [];

          const master = this.productStatusTypes || window.productStatusTypes || [];
          const labelFor = (key) =>
            master.find((s) => s.key === key)?.value || meta?.status_name || key || window.langs('lang.label_efd626aa');

          // Store messages as key → message map
          const messages = {};

          for (const key of keys) {
            switch (key) {
              case 'NOT_ORDERABLE':
                messages[key] = `こちらの商品は発注できません。`;
                break;
              case 'PRIVATE':
                messages[key] = `こちらの商品は発注できません。`;
                break;
              case 'NOT_DOWNLOADABLE':
                messages[key] = `こちらの商品はDLできません。`;
                break;
              default:
                // optional: include other custom messages if needed
                // messages[key] = `この商品は「${labelFor(key)}」の状態です。`;
                break;
            }
          }
          // Assign message map
          p.status_message = messages['NOT_ORDERABLE'];
          if (p.del_flag === true) {
            p.status_message = `こちらの商品は、発注できません。`;
          }
        }

        this.cart = allItems.map((item) => {
          const product = item.product || {};
          const pc = product.product_categories;

          const category = pc?.category1 ?? pc?.category2 ?? pc?.category3 ?? pc?.category4 ?? pc?.category5 ?? null;
          return {
            ...item,
            product_id: product.product_id,
            product,
            category_id: category?.category_id ?? null,
            category_name: category?.category_name ?? window.langs('lang.label_15bfc5e0'),
            tax_percentage: taxData?.tax_percentage ?? 0,
          };
        });
        for (const it of this.cart) {
          // Always re-calculate days from dates to ensure correctness (bypass corrupted DB data)
          const calcDays = Math.max(1, Number(this._daysFor(it) || 0));
          it._days = calcDays;

          if (it._override_price == null || it._override_price <= 0) {
            const t = this._tierFor(it);
            if (t) {
              it._override_price = Number(t.price || 0);
              it._tier_max_day = Number(t.max_day || 0);
            } else {
              it._override_price = Number(it.product?.default_price || 0);
            }
          }
        }

        // Populate cartMap and cartCount for quick product lookup
        this.cartMap = {};
        this.cartCount = 0;
        for (const item of this.cart) {
          const pid = item?.product_id;
          if (pid) {
            // For Fuji, we allow multiple line items per product.
            // cartMap[pid] will store the "primary" or "first" item for basic existence checks.
            // If it doesn't already have an entry, or if the entry doesn't have a cart_id, set it.
            if (!this.cartMap[pid] || !this.cartMap[pid].cart_id) {
              this.cartMap[pid] = item;
            }
          }
        }
        this._saveCartMap();
        this.cartCount = lastRes?.data?.cart_count || this.cartCount || 0;
        await this.refreshTaxCalculations();
        this._saveCartCount();
      } catch (error) {
        console.error(window.langs('lang.label_bf60c130'), error);
        // Robustness: Don't aggressively clear the cart state if we have valid local data.
        // If this.cartMap already had something (from fast bootstrap or previous success),
        // we keep it so the proceedToNext fallback works.
        if (Object.keys(this.cartMap || {}).length === 0) {
          this.cart = [];
          this.cartMap = {};
          this.cartCount = 0;
        }
      } finally {
        this.cartLoading = false;
      }
    },
    async adjustCartQty(item, delta = 0, opts = {}) {
      const p = item?.product;
      const lots = Number(p?.lots ?? p?.product?.lots ?? 1) || 1;

      // Base: just add if lots is 1
      if (lots <= 1) {
        const next = Math.max(1, Number(item.quantity || 1) + delta);
        if (next === item.quantity) return;
        item.quantity = next;
        await this.updateCart(item, { forceReload: true, ...opts });
        return;
      }

      // Grid logic for lots > 1
      const current = Number(item.quantity) || 0;
      // Calculate next slot: (floor(q/L) + delta) * L
      // This snaps off-grid values to the grid relative to direction
      let nextRaw = (Math.floor(current / lots) + delta) * lots;

      // Ensure minimum is always at least one lot
      const next = Math.max(lots, nextRaw);

      if (next === current) return;

      item.quantity = next;
      // ensure we pass autoCorrect so validation accepts the snapped value if checked again
      await this.updateCart(item, { forceReload: true, autoCorrect: true, ...opts });
    },

    // async fetchAllDepts() {
    //   try {
    //     const allDepts = [];
    //     let page = 1;
    //     let lastPage = 1;

    //     do {
    //       const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/depts`, {
    //         params: {
    //           page,
    //           per_page: 100,
    //         },
    //       });

    //       const responseData = response.data.data;
    //       const items = responseData.data || [];

    //       allDepts.push(...items);
    //       lastPage = responseData.last_page || 1;
    //       page++;
    //     } while (page <= lastPage);

    //     // Save categories as a dictionary for x-for in <select>
    //     this.depts = allDepts.reduce((acc, cat) => {
    //       acc[cat.dept_id] = cat.dept_name;
    //       return acc;
    //     }, {});
    //   } catch (error) {
    //     console.error(window.langs('lang.label_7ff2f17c'), error);
    //     //window.Swal.fire(window.langs('lang.label_d00346ed'), window.langs('lang.label_89c81d77'), 'error');
    //   }
    // },
    // async fetchAllStoreGroups() {
    //   try {
    //     const allGroups = [];
    //     let page = 1;
    //     let lastPage = 1;

    //     do {
    //       const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/stores_group`, {
    //         params: {
    //           page,
    //           per_page: 100,
    //         },
    //       });

    //       const responseData = response.data.data;
    //       const items = responseData.data || [];

    //       allGroups.push(...items);
    //       lastPage = responseData.last_page || 1;
    //       page++;
    //     } while (page <= lastPage);

    //     // Save categories as a dictionary for x-for in <select>
    //     this.store_groups = allGroups.reduce((acc, cat) => {
    //       acc[cat.store_group_id] = cat.group_name;
    //       return acc;
    //     }, {});
    //   } catch (error) {
    //     console.error(window.langs('lang.label_29b36fe0'), error);
    //     //window.Swal.fire(window.langs('lang.label_d00346ed'), window.langs('lang.label_39bef15f'), 'error');
    //   }
    // },

    // async fetchAllCategories() {
    //   const all = [];
    //   let page = 1;
    //   let lastPage = 1;

    //   try {
    //     do {
    //       const res = await window.axios.get(`/api/backend/${tenant.tenant_name}/categories`, {
    //         params: { page, per_page: 100 },
    //       });

    //       const outer = res?.data ?? {};
    //       const pg = outer?.data ?? {}; // pagination object
    //       const items = Array.isArray(pg?.data) ? pg.data : []; // ← categories array
    //       lastPage = Number(pg?.last_page ?? 1) || 1;

    //       // Guard: make sure relations is an array so later loops never crash
    //       for (const cat of items) {
    //         if (!Array.isArray(cat.relations)) {
    //           cat.relations = cat.relations ? [].concat(cat.relations) : [];
    //         }
    //       }

    //       all.push(...items);
    //       page++;
    //     } while (page <= lastPage);

    //     // Your sorter is fine to keep:
    //     all.sort((a, b) => this.byCategoryCdAsc(a, b));

    //     this.availableCategories = all;
    //     this.searchModalInit(); // build maps/roots
    //   } catch (e) {
    //     console.error(window.langs('lang.label_9dc4f59c'), e);
    //     this.availableCategories = [];
    //     this.searchModalInit(); // still initialize empty UI safely
    //   }
    // },

    async loadProducts(page = 1) {
      this.productLoading = true;
      this.products = [];
      this.form.store_group_id = this.form.store_group_id.filter((v) => v);
      //// console.log('Submitting form with:', this.form);
      const params = {
        product_type: this.product_status_type,
        page, // add page here
        store_group_id: this.form.store_group_id,
        dept_id: this.form.dept_id,
        category_id: this.form.category_id,
        keyword: this.form.keyword,
        sort_by: this.form.sort_by,
        sort_order: this.form.sort_order,
      };

      const tenantName = window.tenant?.tenant_name || 'default';
      const response = await window.axios.get(`/api/backend/${tenantName}/products`, {
        params,
      });
      this._clearAllThumbTimers();
      //// console.log(response.data.data.data);
      //this.products = response.data.data.data || [];

      this.products = (response.data.data.data || []).map((product) => {
        // Build array of candidate thumbs (chirashi first, then product images by display_order)
        const thumbs = [];
        if (product.chirashi_thumbnail) {
          const raw = product?.updated_at;
          const dt = this.getDt(raw);
          thumbs.push(`/tenant/${product.chirashi_thumbnail}?dt=${dt}`);
        }
        const sortedImgs = (product.images || [])
          .slice()
          .sort((a, b) => (a.display_order ?? 9999) - (b.display_order ?? 9999));
        for (const img of sortedImgs) {
          const path = img?.image?.thumbnail_path;
          const updated = img?.image?.updated_at;

          if (!path) continue;

          const dt = this.getDt(updated);

          thumbs.push(`/tenant/${path}?dt=${dt}`);
        }

        const firstThumb = thumbs[0] || '/tenant/no-image.png';

        // Optimized O(1) lookups
        const matchedCart = this.cartMap[product.product_id];
        const isDownloaded = this._dlIdSet.has(product.product_id);

        const meta = this.statusMeta(product);

        // 共通のメッセージビルダー（必要に応じて拡張）
        const msgFor = (m) => {
          const keys = Array.isArray(m?.active_keys) ? m.active_keys : m?.active_keys ? [m.active_keys] : [];

          const key = ['NOT_ORDERABLE', 'PRIVATE', 'NOT_DOWNLOADABLE'].find((k) => keys.includes(k));
          if (!key) return null;

          const baseLabels = {
            NOT_ORDERABLE: '非表示',
            PRIVATE: '非表示',
            NOT_DOWNLOADABLE: 'DL不可',
          };
          const name = m?.status_name || baseLabels[key] || key;
          if (key === 'NOT_ORDERABLE' || key === 'PRIVATE') {
            return `こちらの商品は「${name}」のため、発注できません。`;
          }
          if (key === 'NOT_DOWNLOADABLE') {
            return `こちらの商品は「${name}」のため、DLできません。`;
          }
          return null;
        };

        const m = msgFor(meta);
        if (m) {
          // フロント表示用のメッセージと、ロジック用のフラグをセット
          product.status_message = m;
        } else {
          // 何も該当しない場合は通常扱い
          product.status_message = '';
        }

        return {
          ...product,
          _thumbs: thumbs, // used by the rotator
          thumbnail_url: firstThumb, // your Blade already uses this
          added: !!matchedCart,
          cart: matchedCart ? { cart_id: matchedCart.cart_id } : null, // ensure cart info is attached if added
          downloaded: isDownloaded,
        };
      });
      // Kick off rotating thumbnails (only products with 2+ images rotate)
      this._setupThumbRotation();

      // (Optional) attach visibility handler once
      this._attachVisibilityHandlerIfNeeded();

      this.pagination = {
        current_page: response.data.data.current_page,
        last_page_paginate: response.data.data.last_page,
        from: response.data.data.from,
        to: response.data.data.to,
        total: response.data.data.total,
      };
      this.productLoading = false; //  End loading

      // After first load, sync download cart from server so "ダウンロードに追加" state and Download button stay correct after reload
      if (!this._isDownloadFetched) {
        queueMicrotask(() => this.fetchDownloadCartList());
      } else {
        // Already have cart data (e.g. came back to page): re-apply downloaded/download_cart_id to newly loaded products
        this.syncProductsDownloadState();
      }
    },
    get pageNumbers() {
      return Array.from({ length: this.last_page_paginate }, (_, i) => i + 1);
    },
    changePage(page) {
      if (page > 0 && page <= this.last_page_paginate) {
        this.loadProducts(page);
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

    // searchModalInit() {
    //   //// console.log('Initializing search modal...');
    //   this.loading = true;
    //   //this.buildMap();
    //   //this.buildRelations();
    //   //this.findRoots();

    //   // // console.log('Category map:', this.map);
    //   // // console.log('Child to parents map:', this.childToParents);
    //   // // console.log('Roots (top-level categories):', this.roots);
    //   this.loading = false;
    // },

    // buildMap() {
    //   this.map.clear();
    //   this.childToParents.clear();

    //   this.availableCategories.forEach((cat) => {
    //     // // console.log(cat);
    //     cat.children = [];
    //     if (!cat.unique_key) cat.unique_key = String(cat.category_id);
    //     this.map.set(cat.category_id, cat);
    //     this.childToParents.set(cat.category_id, []);
    //   });

    //   //// console.log('buildMap: Completed mapping and initialization.');
    // },

    // buildRelations() {
    //   this.cloneIndex = 0;
    //   this.availableCategories.forEach((cat) => (cat.children = []));
    //   this.map = new Map();
    //   this.availableCategories.forEach((cat) => this.map.set(cat.category_id, cat));
    //   this.childToParents = new Map();
    //   this.availableCategories.forEach((cat) => this.childToParents.set(cat.category_id, []));

    //   this.availableCategories.forEach((cat) => {
    //     cat.relations.forEach((rel) => {
    //       const categoryId = cat.category_id;
    //       const pId = rel.parent_category_id;
    //       const cId = rel.child_category_id;

    //       if (pId !== null && cId !== null && categoryId !== pId && categoryId !== cId) {
    //         // parent -> middle -> child case
    //         const parent = this.map.get(pId);
    //         const middle = this.map.get(categoryId);
    //         const child = this.map.get(cId);
    //         if (parent && middle && child) {
    //           if (!parent.children.some((c) => c.category_id === middle.category_id)) parent.children.push(middle);
    //           const pm = this.childToParents.get(middle.category_id);
    //           if (!pm.includes(parent.category_id)) pm.push(parent.category_id);

    //           if (!middle.children.some((c) => c.category_id === child.category_id)) middle.children.push(child);
    //           const pc = this.childToParents.get(child.category_id);
    //           if (!pc.includes(middle.category_id)) pc.push(middle.category_id);
    //         }
    //       } else {
    //         // normal cases
    //         let parentId = null,
    //           childId = null;
    //         if (pId !== null && cId !== null) {
    //           parentId = pId;
    //           childId = cId;
    //         } else if (pId !== null && cId === null) {
    //           parentId = pId;
    //           childId = categoryId;
    //         } else if (pId === null && cId !== null) {
    //           parentId = categoryId;
    //           childId = cId;
    //         }

    //         if (parentId !== null && childId !== null) {
    //           const parent = this.map.get(parentId);
    //           const child = this.map.get(childId);
    //           if (parent && child) {
    //             if (!parent.children.some((c) => c.category_id === child.category_id)) parent.children.push(child);
    //             const parentsList = this.childToParents.get(child.category_id);
    //             if (!parentsList.includes(parent.category_id)) parentsList.push(parent.category_id);
    //           }
    //         }
    //       }
    //     });
    //   });

    //   //  sort every parent's children by category_cd asc
    //   this.map.forEach((node) => {
    //     if (Array.isArray(node.children) && node.children.length) {
    //       node.children.sort((a, b) => this.byCategoryCdAsc(a, b));
    //     }
    //   });

    //   // build tree roots as before
    //   this.tree = [];
    //   this.availableCategories.forEach((cat) => {
    //     if (this.childToParents.get(cat.category_id).length === 0) {
    //       this.tree.push(cat);
    //     }
    //   });
    // },
    // sortedChildren(node) {
    //   const arr = Array.isArray(node?.children) ? [...node.children] : [];
    //   return arr.sort((a, b) => this.byCategoryCdAsc(a, b));
    // },
    // findRoots() {
    //   this.roots = [];
    //   this.map.forEach((cat) => {
    //     const parents = this.childToParents.get(cat.category_id);
    //     if (!parents || parents.length === 0) {
    //       this.roots.push(cat);
    //     }
    //   });

    //   //  ensure the top-level is category_cd asc
    //   this.roots.sort((a, b) => this.byCategoryCdAsc(a, b));
    // },

    toggleNode(id) {
      if (this.openNodes.has(id)) {
        this.openNodes.delete(id);
      } else {
        this.openNodes.add(id);
      }
      this._queueSidebarCacheWrite();
    },

    isOpen(id) {
      return this.openNodes.has(id);
    },

    // selectNode(id) {
    //   this.selectedNode = id;
    //   this.form.category_id = id;

    //   const list = Array.isArray(this.availableCategories) ? this.availableCategories : [];
    //   const selected = list.find((c) => Number(c.category_id) === Number(id));

    //   // Only take the selected category's own type. If absent, clear it.
    //   this.form.category_type = selected?.category_type ? String(selected.category_type) : null;

    //   // Breadcrumb / title
    //   let fullPathIds = [];
    //   if (selected) fullPathIds = this.getFullPathByMap(selected, this.map);

    //   this.selectedPathNodes = new Set(fullPathIds.map((v) => String(v)));
    //   const fullPathNames = fullPathIds
    //     .map((catId) => list.find((c) => c.category_id === catId)?.category_name || '')
    //     .filter(Boolean);

    //   this.headingTitle = fullPathNames.length ? `${fullPathNames.join(' > ')} 全て` : window.langs('lang.label_abb4f326');

    //   this.loadProducts(1);
    // },
    selectNode(id, autoExpand = true) {
      this.selectedNode = id;
      if (this.form.category_id === id) return;
      this.form.category_id = id;

      const list = Array.isArray(this.availableCategories) ? this.availableCategories : [];
      const selected = list.find((c) => Number(c.category_id) === Number(id));

      this.form.category_type = selected?.category_type ? String(selected.category_type) : null;

      const fullPathIds = this.getFullPathById(id);
      this.selectedPathNodes = new Set(fullPathIds.map((v) => String(v)));
      // ✅ NEW: auto-open all ancestors so children are visible
      // (open every node in the path; harmless if leaf)
      if (autoExpand) {
        for (const nodeKey of fullPathIds) {
          this.openNodes.add(String(nodeKey));
        }
      }
      const fullPathNames = fullPathIds
        .map((catId) => list.find((c) => c.category_id === catId)?.category_name || '')
        .filter(Boolean);

      this.headingTitle = fullPathNames.length
        ? `${fullPathNames.join(' > ')} 全て`
        : window.langs('lang.label_abb4f326');

      this.loadProducts(1);
      this._queueSidebarCacheWrite();
    },

    async toggleCartProduct(product) {
      const meta = this.statusMeta(product); // uses the helper above
      if (meta?.active_keys?.includes('NOT_ORDERABLE')) {
        await (window.Swal?.fire?.({
          icon: 'info',
          title: `${meta.status_name ?? 'NOT_ORDERABLE'}`,
          text: `こちらの商品は「${meta.status_name ?? 'NOT_ORDERABLE'}」のため、発注できません。`,
          confirmButtonText: 'はい',
        }) || Promise.resolve());

        product._busy = false; // early exit, no cart change
        return;
      }
      if (product?._busy) return;
      product._busy = true;

      try {
        const pid = Number(product?.product_id ?? product?.id);
        if (!Number.isFinite(pid)) throw new Error('Invalid product_id');

        let resp = null;
        if (!product.added) {
          // ADD to cart — optimistic update before API call
          product.added = true;
          const defaultQty = Math.max(1, Number(product?.lots ?? 1) || 1);
          // Optimistically mark as in-cart (no cart_id yet) and increment count
          this.cartMap = { ...this.cartMap, [pid]: { quantity: defaultQty, product_id: pid } };
          this.cartCount = (this.cartCount || 0) + 1;
          this._saveCartMap();

          const fd = new FormData();
          fd.append('product_id[]', pid);
          fd.append('quantity[]', defaultQty);

          const tenantName = window.tenant?.tenant_name || 'default';
          resp = await window.axios.post(`/api/backend/${tenantName}/orders_carts`, fd);

          // Update with real cart_id from response
          const info = this.pickCartInfo(resp?.data);
          if (info?.cart_id) {
            const finalQty = info.quantity || info.qty || defaultQty;
            product.cart_id = info.cart_id;
            this.cartMap[pid] = { ...info, product_id: pid, quantity: finalQty };
            this._saveCartMap();
          }
        } else {
          // REMOVE from cart — optimistic update before API call
          let cartId = product.cart_id || this.cartMap[pid]?.cart_id || null;

          if (!cartId) {
            cartId = await this.fetchCartIdByProduct(pid); // fallback
          }
          if (!cartId) {
            // If we still don't have a cartId, maybe it was already removed or it's an inconsistent state
            product.added = false;
            delete this.cartMap[pid];
            this._saveCartMap();
            product._busy = false;
            return;
          }

          product.added = false;
          delete product.cart_id;
          const newMap = { ...this.cartMap };
          delete newMap[pid];
          this.cartMap = newMap;
          this.cartCount = Math.max(0, (this.cartCount || 1) - 1);
          this._saveCartMap();

          const tenantName = window.tenant?.tenant_name || 'default';
          // NOTE: axios.delete body goes under { data: ... }
          resp = await window.axios.delete(`/api/backend/${tenantName}/orders_carts/${cartId}`, {
            data: { cart_id: cartId, product_id: pid },
          });
        }
        this.cartCount = resp?.data?.cart_count || resp?.data?.data?.cart_count || this.cartCount || 0;
        this._saveCartCount();
      } catch (e) {
        console.error('toggleCartProduct failed:', e);
        // Rollback added status on failure
        if (product) product.added = !product.added;
        await (window.Swal?.fire?.({
          icon: 'error',
          title: 'Error',
          text: 'カートの更新に失敗しました。',
        }) || Promise.resolve());
      } finally {
        if (product) product._busy = false;
      }
    },
    /**
     * Build status meta from product JSON flags (PUBLIC/ORDERABLE/DOWNLOADABLE)
     * and include legacy label from product.status.product_status as `status_name`.
     * - Accepts single product or array
     * - Returns { product_id, status_name, active_keys[], active[], inactive[] }
     */
    statusMeta(products) {
      const master = this.productStatusTypes || window.productStatusTypes || [];

      // normalize input
      const productArray = Array.isArray(products) ? products : [products];

      // Base definitions (fallback when not in master)
      const baseStatuses = [
        { key: 'PUBLIC', value: window.langs('lang.label_59af8864'), desc: window.langs('lang.label_5fcfe0f0') },
        { key: 'PRIVATE', value: window.langs('lang.label_383c1329'), desc: window.langs('lang.label_d19d4c17') },
        { key: 'ORDERABLE', value: window.langs('lang.label_bb9137f2'), desc: window.langs('lang.label_d90d8426') },
        { key: 'NOT_ORDERABLE', value: window.langs('lang.label_f50cde59'), desc: window.langs('lang.label_4669b155') },
        { key: 'DOWNLOADABLE', value: window.langs('lang.label_e945d583'), desc: window.langs('lang.label_1e0f0f86') },
        {
          key: 'NOT_DOWNLOADABLE',
          value: window.langs('lang.label_4359e2af'),
          desc: window.langs('lang.label_911f094e'),
        },
      ];

      const getMeta = (key) =>
        (master.find((s) => s.key === key) || baseStatuses.find((s) => s.key === key)) ?? {
          key,
          value: key,
          desc: null,
        };

      // From flags { PUBLIC, ORDERABLE, DOWNLOADABLE } → three mutually exclusive pairs
      const deriveKeysFromFlags = (f) => {
        if (!f || typeof f !== 'object') return [];
        const keys = [];
        // Visibility
        keys.push(f.PUBLIC ? 'PUBLIC' : 'PRIVATE');
        // Orderability
        keys.push(f.ORDERABLE ? 'ORDERABLE' : 'NOT_ORDERABLE');
        // Downloadability
        keys.push(f.DOWNLOADABLE ? 'DOWNLOADABLE' : 'NOT_DOWNLOADABLE');
        return keys;
      };

      const results = productArray.map((product) => {
        const status_name =
          product?.status?.product_status ??
          product?.product_status ??
          product?.status?.label ??
          product?.status?.value ??
          null;

        const rawType = product?.status?.type ?? product?.type ?? product?.product_status_type ?? null;

        // Parse flags if object or JSON string
        let flags = null;
        if (rawType && typeof rawType === 'string') {
          try {
            flags = JSON.parse(rawType);
          } catch (_) { }
        } else if (rawType && typeof rawType === 'object') {
          flags = rawType;
        }

        // 1) Prefer flags → up to 3 active keys (one per dimension)
        let activeKeys = deriveKeysFromFlags(flags);

        // 2) If no flags but legacy provided as a single key string, include it
        if ((!activeKeys || activeKeys.length === 0) && typeof rawType === 'string') {
          const legacyKey = rawType.trim();
          if (baseStatuses.some((s) => s.key === legacyKey) || master.some((s) => s.key === legacyKey)) {
            activeKeys = [legacyKey];
          }
        }

        // 3) If still nothing, try match by value/label (e.g., “販売中” → ORDERABLE/PUBLIC is ambiguous; keep label only)
        if (!activeKeys || activeKeys.length === 0) {
          const byValue =
            status_name &&
            (master.find((s) => s.value === status_name) || baseStatuses.find((s) => s.value === status_name));
          if (byValue) activeKeys = [byValue.key];
        }

        // Deduplicate & sort for stability
        const uniqueActive = Array.from(new Set(activeKeys));

        const active = uniqueActive.map((k) => getMeta(k));
        const inactive = baseStatuses.filter((s) => !uniqueActive.includes(s.key)).map((s) => getMeta(s.key));

        return {
          product_id: product?.product_id,
          status_name,
          active_keys: uniqueActive, // e.g. ["PUBLIC","NOT_ORDERABLE","DOWNLOADABLE"]
          active,
          inactive, // all others
        };
      });

      return Array.isArray(products) ? results : results[0];
    },

    pickCartInfo(payload) {
      // Accept several response shapes
      const p = payload?.data ?? payload ?? {};

      // direct fields
      if ((p.cart_id ?? p.id) && (p.product_id ?? p.productId)) {
        return { cart_id: Number(p.cart_id ?? p.id), product_id: Number(p.product_id ?? p.productId) };
      }

      // common nested nodes
      for (const k of ['cart', 'item', 'line', 'result']) {
        const node = p[k];
        if (node && (node.cart_id ?? node.id) && (node.product_id ?? node.productId)) {
          return { cart_id: Number(node.cart_id ?? node.id), product_id: Number(node.product_id ?? node.productId) };
        }
      }

      // arrays (batch add)
      const arr = Array.isArray(p.items) ? p.items : Array.isArray(p.data) ? p.data : null;
      if (arr?.length) {
        const n = arr[0];
        if ((n.cart_id ?? n.id) && (n.product_id ?? n.productId)) {
          return { cart_id: Number(n.cart_id ?? n.id), product_id: Number(n.product_id ?? n.productId) };
        }
      }
      return null;
    },

    async fetchCartIdByProduct(productId) {
      try {
        const tenantName = window.tenant?.tenant_name || 'default';
        const res = await window.axios.get(`/api/backend/${tenantName}/orders_cart/${productId}`, {
          params: { product_id: productId },
        });
        const data = res?.data?.data ?? res?.data ?? [];
        const list = Array.isArray(data) ? data : Array.isArray(data.items) ? data.items : [];
        const hit = list.find((it) => Number(it.product_product_id) === Number(productId));
        return hit ? Number(hit.cart_id ?? hit.id) : null;
      } catch (e) {
        console.warn('fetchCartIdByProduct failed:', e);
        return null;
      }
    },

    // getFullPathByMap(category, map, visited = new Set()) {
    //   if (!category || visited.has(category.category_id)) {
    //     return [];
    //   }
    //   visited.add(category.category_id);

    //   if (!category.relations || category.relations.length === 0) {
    //     return [category.category_id];
    //   }

    //   for (const rel of category.relations) {
    //     if (rel.parent && map.has(rel.parent.category_id)) {
    //       const parentCategory = map.get(rel.parent.category_id);
    //       const parentPath = this.getFullPathByMap(parentCategory, map, visited);
    //       return [...parentPath, category.category_id];
    //     }
    //   }

    //   return [category.category_id];
    // },
    _categoryIndex: null,

    _ensureCategoryIndex() {
      if (this._categoryIndex) return;
      const idx = Object.create(null);
      const list = Array.isArray(this.availableCategories) ? this.availableCategories : [];
      for (const c of list) idx[String(c.category_id)] = c;
      this._categoryIndex = idx;
    },

    getFullPathById(categoryId) {
      this._ensureCategoryIndex();
      const idx = this._categoryIndex;
      const start = idx[String(categoryId)];
      if (!start) return [];

      const path = [];
      let cur = start;
      const guard = new Set();

      while (cur && !guard.has(cur.category_id)) {
        guard.add(cur.category_id);
        path.unshift(cur.category_id);

        const rels = Array.isArray(cur.relations) ? cur.relations : [];
        const parentRel = rels.find((r) => r?.parent?.category_id != null || r?.parent_category_id != null);
        const parentId = parentRel?.parent?.category_id ?? parentRel?.parent_category_id ?? null;

        cur = parentId != null ? idx[String(parentId)] : null;
      }
      return path;
    },

    _getInitialDetailForm(product, existingItem = null) {
      const lots = Number(product?.lots ?? product?.product?.lots ?? 1) || 1;
      const quantity = existingItem?.quantity ?? lots;
      const td = product?.tenant_define || {};
      const obj = { quantity, size: existingItem?.size ?? '' };
      const isoDate = (v) => {
        const s = String(v ?? '').trim();
        return /^[0-9]{4}-[0-9]{2}-[0-9]{2}$/.test(s) ? s : '';
      };

      for (let i = 1; i <= 100; i++) {
        const key = `item_${i}`;
        const rawCart = existingItem?.tenant_define?.[key] ?? existingItem?.[key];
        const c = rawCart != null && rawCart !== '' ? String(rawCart).trim() : '';
        const rawP = td[key];
        const p = i <= 2 ? isoDate(rawP) : rawP != null && rawP !== '' ? String(rawP).trim() : '';
        obj[key] = c || p || '';
      }
      return obj;
    },

    async addToCart(product, formDataObj = null) {
      try {
        const meta = this.statusMeta(product); // uses the helper above
        if (meta?.active_keys?.includes('NOT_ORDERABLE')) {
          await (window.Swal?.fire?.({
            icon: 'info',
            title: `${meta.status_name ?? 'NOT_ORDERABLE'}`,
            text: `こちらの商品は「${meta.status_name ?? 'NOT_ORDERABLE'}」のため、発注できません。`,
            confirmButtonText: 'はい',
          }) || Promise.resolve());

          product._busy = false; // early exit, no cart change
          return;
        }

        // Safety check: if already in cart, redirect to updateCart logic (or just warn)
        const isFuji = window.tenant?.tenant_name === 'fuji';
        const existing = this.cart.find((c) => {
          if (isFuji) {
            const targetCode = formDataObj ? (formDataObj.item_7 ?? '') : (product.tenant_define?.item_1 ?? '');
            const cartCode = c.tenant_define?.item_7 ?? '';
            return c.product_id === product.product_id && cartCode === targetCode;
          }
          return c.product_id === product.product_id;
        });

        if (existing && !formDataObj) {
          // If called from a place that doesn't provide custom formData (e.g. main list toggle),
          // increment the quantity of the existing matching item.
          return this.updateCart({ ...existing, quantity: (Number(existing.quantity) || 0) + 1 });
        }

        // If formDataObj is provided (from detail modal), we check if a matching item exists.
        // If it exists, we UPDATE it instead of adding a new one (unless they want separate lines with same code?)
        // Usually, same code -> same line.
        if (existing && formDataObj) {
          return this.updateCart({ ...existing, ...formDataObj });
        }
        const formDataSource = formDataObj ?? this.form;
        const lots = Number(product?.lots ?? product?.product?.lots ?? 1) || 1;
        const quantity = Number(formDataSource.quantity ?? lots); // Default to lots if empty
        const v = this.validateQuantity(product, quantity);
        if (!v.ok) return;
        const product_id = product.product_id;
        // formDataObjがあればそれを使い、なければthis.formを使う
        const formData = new FormData();

        for (const [key, value] of Object.entries(formDataSource)) {
          if (Array.isArray(value)) {
            const filtered = value.filter((v) => v !== null && v !== '');
            filtered.forEach((v) => {
              formData.append(`${key}[]`, v);
            });
          } else {
            formData.append(key, value ?? '');
          }
        }

        formData.append('product_id', product_id);
        formData.append('quantity', quantity);

        // Optimistically mark product as in-cart and increment count before API call
        this.cartMap = { ...this.cartMap, [product_id]: { quantity, product_id } };
        this.cartCount = (this.cartCount || 0) + 1;
        this._saveCartMap();

        const tenantName = window.tenant?.tenant_name || 'default';
        const response = await window.axios.post(`/api/backend/${tenantName}/orders_carts`, formData);

        // after a successful POST in addToCart(...)
        if ([200, 201].includes(response.status)) {
          this.formErrors = [];

          // mark the product in the listing
          const index = this.products.findIndex((p) => p.product_id === product.product_id);
          if (index !== -1) {
            const updatedProduct = {
              ...this.products[index],
              added: true,
              cart: { cart_id: response.data?.data?.cart_id },
            };
            this.products.splice(index, 1, updatedProduct);
          }

          // build a NORMALIZED cart item to push (same shape as loadCart)
          const pc = product.product_categories || {};
          const category = pc.category1 ?? pc.category2 ?? pc.category3 ?? pc.category4 ?? pc.category5 ?? null;

          const normalized = {
            // server returns cart_id here
            cart_id: response.data?.data?.cart_id || null,
            product_id: product.product_id,
            product, // nested product object
            quantity, // from formDataSource or default 1
            category_id: category?.category_id ?? null,
            category_name: category?.category_name ?? window.langs('lang.label_15bfc5e0'),
            tax_percentage: Number(this.cart?.[0]?.tax_percentage ?? this.defaultTax?.tax_percentage ?? 0),
          };

          // push only if not already in cart (same uniqueness logic)
          const isFuji = window.tenant?.tenant_name === 'fuji';
          const alreadyExists = this.cart.some((c) => {
            if (isFuji) {
              const targetCode = formDataSource.item_7 ?? '';
              const cartCode = c.tenant_define?.item_7 ?? '';
              return c.product_id === product.product_id && cartCode === targetCode;
            }
            return c.product_id === product.product_id;
          });

          if (!alreadyExists) {
            this.cart.push(normalized);
          }

          // also attach cart_id back to the product card for remove action
          if (response.data?.data?.cart_id) {
            const finalCartId = response.data.data.cart_id;
            product.cart = { cart_id: finalCartId };
            this.cartMap[product.product_id] = {
              ...this.cartMap[product.product_id],
              cart_id: finalCartId,
              quantity: quantity, // ensure quantity is preserved/updated
            };
          }
          this.cartCount = response.data?.data?.cart_count || this.cartCount;
          this._saveCartMap();
          await this.loadCart();
          await this.fetchCartCount();

          // ✅ Premium toast
          this._showCartAddedToast(product);
        }
      } catch (error) {
        this.resetForm();

        if (error.response?.status === 422) {
          const errors = error.response.data.formattedErrors || {};
          this.formErrors = {};
          for (const key in errors) {
            this.formErrors[key] = errors[key].message || window.langs('lang.label_2d20c4a3');
          }
        } else {
          console.error(window.langs('lang.label_f3ee9299'), error);
          window.Swal.fire(
            window.Lang.error_title,
            window.Lang.error.replace(':attribute', window.langs('lang.col_cart')),
            'error',
          );
        }
      }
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

    async updateCart(cart_item, opts = {}) {
      try {
        const cart_id = cart_item.cart_id;
        let quantity = cart_item?.quantity ?? 1;
        const v = this.validateQuantity(cart_item?.product ?? null, quantity, opts);

        if (!v.ok) {
          // If auto-correct occurred, use the snapped value
          if (opts.autoCorrect && Number.isFinite(v.snapped)) {
            quantity = v.snapped;
            cart_item.quantity = quantity; // Update UI model immediately
          } else {
            return;
          }
        }

        const formData = new FormData();
        formData.append('quantity', quantity);

        // Always send attributes if they exist on the cart item,
        // ensuring they aren't lost during quantity-only updates.
        if (cart_item?.tenant_define) {
          for (let i = 1; i <= 100; i++) {
            const k = `item_${i}`;
            const v = cart_item.tenant_define[k];
            if (v != null && v !== '') formData.append(k, v);
          }
        }

        // Save before API call so state is not lost during slow requests
        this._saveCartMap();

        const response = await window.axios.post(
          `/api/backend/${window.tenant?.tenant_name || 'default'}/orders_carts/${cart_id}?_method=PUT`,
          formData,
        );

        if ([200, 201].includes(response.status)) {
          this.formErrors = [];

          // keep your optimistic local update (nice for snappy UI)
          const cartIndex = this.cart.findIndex((p) => p.cart_id === cart_id);
          if (cartIndex !== -1) this.cart[cartIndex].quantity = quantity;

          const pid = cart_item.product_id;
          const productIndex = this.products.findIndex((p) => p.product_id === pid);
          if (productIndex !== -1) {
            this.products[productIndex] = {
              ...this.products[productIndex],
              cart: { ...(this.products[productIndex].cart || {}), quantity },
            };
          }

          // Update cartMap
          if (this.cartMap[pid]) {
            this.cartMap[pid].quantity = quantity;
          } else {
            this.cartMap[pid] = { cart_id, product_id: pid, quantity };
          }

          //  always or conditionally refresh from server for truth
          if (opts.forceReload) {
            await this.loadCart();
          }
          await this.fetchCartCount();
          this._saveCartMap();
        }
      } catch (error) {
        this.resetForm();
        if (error.response?.status === 422) {
          const errors = error.response.data.formattedErrors || {};
          this.formErrors = {};
          for (const key in errors) this.formErrors[key] = errors[key].message || window.langs('lang.label_2d20c4a3');
        } else if (error.response?.status === 500) {
          const message = error.response?.data?.message || window.langs('lang.label_f8396e00');
          window.Swal.fire({
            icon: 'error',
            title: window.Lang?.error_title ?? window.langs('lang.error_title'),
            text: message,
            confirmButtonText: 'はい',
          });
        } else {
          console.error(window.langs('lang.label_cf8bd483'), error);
          window.Swal.fire(window.Lang.error_title, window.langs('lang.label_576d5f35'), 'error');
        }
      }
    },

    async removeFromCart(cart_id, product) {
      if (!product || !product.product_id) return;

      try {
        const cartIdToUse = cart_id || product.cart_id || this.cartMap[product.product_id]?.cart_id;
        if (!cartIdToUse) {
          console.warn('[REMOVE] No cart_id found for product', product.product_id);
          return;
        }

        // Optimistic update
        const productId = product.product_id;
        const newMap = { ...this.cartMap };
        delete newMap[productId];
        this.cartMap = newMap;
        this._saveCartMap();
        this.cart = this.cart.filter((p) => p.product_id !== productId);

        const tenantName = window.tenant?.tenant_name || 'default';
        const response = await window.axios.delete(`/api/backend/${tenantName}/orders_carts/${cartIdToUse}`);

        // Accept 200, 201, and 204 as success
        if ([200, 201, 204].includes(response.status)) {
          const index = this.products.findIndex((p) => p.product_id === productId);
          if (index !== -1) {
            this.products[index].added = false;
            this.products[index].cart = null;
            this.products[index].cart_id = null;
          }
          this.cartCount = response.data?.cart_count || Math.max(0, (this.cartCount || 1) - 1);
          this._saveCartCount();
        } else {
          // If status is something unexpected but not an error (e.g. 202), maybe we should still handle it
          console.warn('[REMOVE] Unexpected success status:', response.status);
        }
      } catch (error) {
        console.error('removeFromCart failed:', error);
        // Rollback optimistic update? For now, just show error if it really failed
        window.Swal.fire(window.Lang.error_title, '商品の削除に失敗しました。', 'error');
      }
    },
    toggleCartSelection(id) {
      if (this.selectedCartItems.has(id)) {
        this.selectedCartItems.delete(id);
      } else {
        this.selectedCartItems.add(id);
      }
    },

    toggleAllCartSelection() {
      if (this.selectedCartItems.size === this.cart.length) {
        this.selectedCartItems.clear();
      } else {
        this.cart.forEach((item) => {
          this.selectedCartItems.add(item.cart_id);
        });
      }
    },


    async exportCartCsv() {
      try {
        this.loading = true;
        const tenantName = window.tenant?.tenant_name || 'default';
        const response = await window.axios.get(`/api/backend/${tenantName}/orders_carts/export-csv`, {
          params: {
            parent_main_category_id: window.parent_main_category_id,
          },
          responseType: 'blob',
          timeout: 180000,
        });

        // Create blob url
        const blob = new Blob([response.data], { type: 'text/csv;charset=shift_jis' });
        const url = window.URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;

        // Extract filename
        const disposition = response.headers['content-disposition'] || '';
        let filename = 'cart_export.csv';
        let matches = /filename="?([^;"']+)"?/.exec(disposition);
        if (matches?.[1]) {
          filename = matches[1];
        } else {
          matches = /filename\*\s*=\s*UTF-8''([^;]+)/.exec(disposition);
          if (matches?.[1]) {
            filename = decodeURIComponent(matches[1]);
          }
        }

        link.setAttribute('download', filename);
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        window.URL.revokeObjectURL(url);
      } catch (error) {
        console.error('Export failed:', error);
        if (error?.code === 'ECONNABORTED' || error?.message?.includes('timeout')) {
          window.Swal.fire(window.langs('lang.error_title') || 'Error', window.langs('export.text_060'), 'error');
        } else {
          window.Swal.fire(window.langs('lang.error_title') || 'Error', 'CSV Export Failed', 'error');
        }
      } finally {
        this.loading = false;
      }
    },

    async loadOrderConfirmItems() {
      try {
        const tenantName = window.tenant?.tenant_name || 'default';
        let currentPage = 1;
        let lastPage = 1;
        let allItems = [];
        let taxData = [];

        do {
          const res = await window.axios.get(`/api/backend/${tenantName}/orders_carts?page=${currentPage}`);
          const rawData = res.data?.data ?? {};
          const pageData = rawData.data ?? {};
          const pageItems = Object.values(pageData).filter((v) => typeof v === 'object' && !Array.isArray(v)); // skip "tax"

          if (currentPage === 1) {
            taxData = pageData.tax ?? [];
            lastPage = rawData.last_page ?? 1;
          }

          allItems.push(...pageItems);
          currentPage++;
        } while (currentPage <= lastPage);

        this.orderForm.orderConfirmItems = allItems.map((item) => {
          const product = item.product || {};
          const pc = product.product_categories;

          const category = pc?.category1 ?? pc?.category2 ?? pc?.category3 ?? pc?.category4 ?? pc?.category5 ?? null;

          return {
            ...item,
            product_id: product.product_id,
            product,
            category_id: category?.category_id ?? null,
            category_name: category?.category_name ?? window.langs('lang.label_15bfc5e0'),
            tax_percentage: taxData?.tax_percentage ?? 0,
            quantity: item.quantity,
          };
        });
      } catch (error) {
        console.error(window.langs('lang.label_21d6840d'), error);
        this.orderForm.orderConfirmItems = [];
      }
    },

    async confirmOrder() {
      // You can handle post here
      // // console.log('Submit order:', this.orderForm, this.cart);
    },

    resetForm() {
      this.form = {
        keyword: '',
        category_id: null,
        store_group_id: [],
        dept_id: [],
      };

      this.formErrors = {
        keyword: null,
        category_id: null,
        store_group_id: null,
        dept_id: null,
      };
    },
    get groupedCart() {
      //// console.log(this.cart);
      const grouped = {};
      for (const item of this.cart) {
        //// console.log(item);
        const name = item.category_name || window.langs('lang.label_15bfc5e0');
        //// console.log(name);
        if (!grouped[name]) grouped[name] = [];
        grouped[name].push(item);
      }
      return grouped;
    },
    editCartItem(item) {
      // Set the selected product to the item's product
      this.selectedProduct = item.product;
      this.form.category_id = item.category_id;
      // Set quantity and tenant-defined fields on detailForm from cart item
      this.detailForm.quantity = item.quantity || 1;

      // Copy tenant-defined fields if any (assuming `tenant_define` exists)
      if (item.tenant_define) {
        for (const key in item.tenant_define) {
          this.detailForm[key] = item.tenant_define[key];
        }
      } else {
        // Reset tenant fields to empty if none
        for (let i = 1; i <= 100; i++) {
          this.detailForm[`item_${i}`] = '';
        }
      }

      this.previewImageIndex = 0;
      this.loadingImage = true;

      // Set timeout fallback to clear loading state (10 seconds)
      this.clearImageLoadTimeout();
      this._imageLoadTimeout = setTimeout(() => {
        this.loadingImage = false;
      }, 10000);

      // Open the detail modal
      this.isDetailOpen = true;
      this.isCartModalOpen = false;

      // Save cart item ID for update purposes (optional)
      this.editingCartId = item.cart_id || null;
    },
    get selectedProductCategoryLayout() {
      if (!this.selectedProduct) return null;
      return this.categoryLayouts.find((c) => c.category_id === this.selectedProduct.category_id) || null;
    },
    async downloadProduct(products) {
      // Normalize to array once
      const productArray = Array.isArray(products) ? products : [products];

      try {
        // 0) Early guard: block when any target is NOT_DOWNLOADABLE
        //    (statusMeta: call per product; surface first offending item)
        const blocked = productArray
          .map((p) => ({ p, meta: this.statusMeta(p) }))
          .find(({ meta }) => meta?.active_keys === 'NOT_DOWNLOADABLE');

        if (blocked) {
          const { p, meta } = blocked;
          await (window.Swal?.fire?.({
            icon: 'info',
            title: meta?.status_name ?? window.langs('lang.label_f48d9e3d'),
            text: `「${p?.product_name ?? p?.product_cd ?? window.langs('lang.label_7398d7bd')}」は「${meta?.status_name ?? window.langs('lang.label_f48d9e3d')}」のため、ダウンロードできません。`,
            confirmButtonText: 'はい',
          }) || Promise.resolve());
          return;
        }

        // 1) Set modal/progress + busy flags
        this.isDownloadModalOpen = true;
        this.isDownloading = true;
        this.downloadProgress = 0;
        this.downloadLoadedBytes = 0;
        this.downloadTotalBytes = 0;
        productArray.forEach((p) => (p._busy = true));

        // 2) Build payload
        const product_cds = productArray.map((p) => p.product_cd).filter(Boolean);

        // 3) Issue request with AbortController
        this.downloadAbortController = new AbortController();
        const response = await window.axios.post(
          `/api/backend/${window.tenant?.tenant_name || 'default'}/product/export-excel-ids`,
          { product_cds },
          {
            responseType: 'blob',
            signal: this.downloadAbortController.signal,
            timeout: 180000,
            onDownloadProgress: (e) => {
              // In browsers, you can't read headers here.
              // Use e.loaded and e.total when lengthComputable, else show indeterminate.
              const loaded = e?.loaded ?? 0;
              const total = e && 'total' in e && e.total ? e.total : 0;

              this.downloadLoadedBytes = loaded;
              this.downloadTotalBytes = total;
              this.downloadProgress = total > 0 ? Math.floor((loaded / total) * 100) : 0;
            },
          },
        );

        // 4) Success → filename + save
        if ([200, 201].includes(response?.status)) {
          // Clear "downloaded" UI markers if you track them
          const downloadedIds = productArray.map((p) => p.product_id).filter(Boolean);
          this.unsetDownloadedByIds?.(downloadedIds);

          // Robust filename parsing
          let filename = 'product_dl.zip';
          const cd = response?.headers?.['content-disposition'];
          if (cd) {
            // RFC 5987: filename*=UTF-8''<url-encoded>
            const utf8 = cd.match(/filename\*=UTF-8''([^;]+)/i);
            const plain = cd.match(/filename="?([^"]+)"?/i);
            if (utf8?.[1]) filename = decodeURIComponent(utf8[1]);
            else if (plain?.[1]) filename = plain[1];
          }

          const blob = new Blob([response.data], { type: 'application/zip' });
          const url = window.URL.createObjectURL(blob);
          const a = document.createElement('a');
          a.href = url;
          a.setAttribute('download', filename);
          document.body.appendChild(a);
          a.click();
          document.body.removeChild(a);
          window.URL.revokeObjectURL(url);
        }
      } catch (error) {
        if (error?.name === 'CanceledError' || error?.code === 'ERR_CANCELED') {
          window.Swal?.fire?.(window.langs('lang.cancel'), window.langs('lang.label_49365883'), 'info');
        } else if (error?.code === 'ERR_NETWORK') {
          window.Swal?.fire?.(
            window.Lang?.error_title ?? window.langs('lang.error_title'),
            'タイムアウト：ダウンロードに失敗しました。',
            'error',
          );
        } else {
          console.error(window.langs('lang.label_126ceb85'), error);
          window.Swal?.fire?.(
            window.Lang?.error_title ?? window.langs('lang.error_title'),
            window.langs('lang.label_621ca93b'),
            'error',
          );
        }
      } finally {
        // Reset UI state
        this.isDownloading = false;
        this.isDownloadModalOpen = false;
        this.downloadAbortController = null;
        // Clear busy flags per item
        (Array.isArray(products) ? products : [products]).forEach((p) => {
          if (p) p._busy = false;
        });
      }
    },
    formatBytes(bytes) {
      if (bytes === 0) return '0 B';
      const k = 1024;
      const sizes = ['B', 'KB', 'MB', 'GB', 'TB'];
      const i = Math.floor(Math.log(bytes) / Math.log(k));
      return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    },
    cancelDownload() {
      if (this.downloadAbortController) {
        this.downloadAbortController.abort();
      }
      // If you use CancelToken, then:
      // if (this.downloadCancelSource) {
      //   this.downloadCancelSource.cancel('User canceled download');
      // }
    },
    async apiAddToDownloadCart(productId) {
      const tenantName = window.tenant?.tenant_name || 'default';
      const fd = new FormData();
      fd.append('product_id', productId);

      const res = await window.axios.post(`/api/backend/${tenantName}/orders_download_carts`, fd);
      // Expecting { data: { download_cart_id: ... } } or full row
      return res?.data?.data ?? {};
    },

    async apiDeleteDownloadCartById(downloadCartId) {
      const tenantName = window.tenant?.tenant_name || 'default';
      const res = await window.axios.delete(`/api/backend/${tenantName}/orders_download_carts/${downloadCartId}`);
      return res?.data?.data ?? {};
    },

    // Optional: delete by product ids (bulk)
    async apiDeleteDownloadCartByProducts(productIds) {
      const tenantName = window.tenant?.tenant_name || 'default';
      const fd = new FormData();
      (Array.isArray(productIds) ? productIds : [productIds]).forEach((id) => fd.append('product_id[]', id));

      const res = await window.axios.post(
        `/api/backend/${tenantName}/orders_download_carts_by_products?_method=DELETE`,
        fd,
        { headers: { 'Content-Type': 'multipart/form-data' } },
      );
      return res?.data?.data ?? {};
    },

    async toggleDownloadProduct(product) {
      try {
        if (!product || !product.product_id) return;
        const wasDownloaded = Boolean(product.downloaded);
        const prevId = product.download_cart_id ?? null;

        product.downloaded = !wasDownloaded; // optimistic

        if (!wasDownloaded) {
          //   // console.log(product);
          const meta = this.statusMeta(product); // uses the helper above
          // // console.log(meta);
          if (meta?.active_keys?.includes('NOT_DOWNLOADABLE')) {
            await (window.Swal?.fire?.({
              icon: 'info',
              title: `${meta.status_name ?? 'NOT_DOWNLOADABLE'}`,
              text: `こちらの商品は「${meta.status_name ?? 'NOT_DOWNLOADABLE'}」のため、DLできません。`,
              confirmButtonText: 'はい',
            }) || Promise.resolve());

            product._busy = false; // early exit, no cart change
            return;
          }
          const payload = await this.apiAddToDownloadCart(product.product_id);
          const dcid = payload?.download_cart_id ?? null;
          product.download_cart_id = dcid;

          this._dlIdSet.add(product.product_id);
          if (!this.downloadCart.some((p) => p.product_id === product.product_id)) {
            const meta = this.statusMeta(product);

            // 共通のメッセージビルダー（必要に応じて拡張）
            const msgFor = (m) => {
              const keys = Array.isArray(m?.active_keys) ? m.active_keys : m?.active_keys ? [m.active_keys] : [];

              const key = ['NOT_ORDERABLE', 'PRIVATE', 'NOT_DOWNLOADABLE'].find((k) => keys.includes(k));
              if (!key) return null;

              const name = m?.status_name ?? KEY_LABEL[key] ?? key;
              if (key === 'NOT_ORDERABLE' || key === 'PRIVATE') {
                return `こちらの商品は「${name}」のため、発注できません。`;
              }
              if (key === 'NOT_DOWNLOADABLE') {
                return `こちらの商品は「${name}」のため、DLできません。`;
              }
              return null;
            };

            const m = msgFor(meta);
            if (m) {
              //// console.log(m);
              // フロント表示用のメッセージと、ロジック用のフラグをセット
              product.status_message = m;
            } else {
              // 何も該当しない場合は通常扱い
              product.status_message = '';
            }

            this.downloadCart.push({
              ...product, // flatten every key from product
              product: product ?? null, // keep a nested copy as well
              product_id: product?.product_id ?? null,
              product_cd: product?.product_cd ?? '-',
              product_name: product?.product_name ?? '---',
              thumbnail_url: product?.thumbnail_url ?? null,
              download_cart_id: dcid ?? null,
              downloaded: true,
              top_category_id: product?.product_categories?.category1?.category_id ?? null,
              top_category_name:
                product?.product_categories?.category1?.category_name ?? window.langs('lang.label_15bfc5e0'),
            });
          }
        } else {
          if (prevId) {
            await this.apiDeleteDownloadCartById(prevId);
          } else {
            await this.apiDeleteDownloadCartByProducts(product.product_id);
          }
          product.download_cart_id = null;

          this._dlIdSet.delete(product.product_id);
          this.downloadCart = this.downloadCart.filter((p) => p.product_id !== product.product_id);
        }
      } catch (e) {
        console.error('toggleDownloadProduct failed:', e);
        if (product) product.downloaded = !product.downloaded; // rollback
        window.Swal?.fire(window.Lang?.error_title || 'Error', window.langs('lang.label_efa8549d'), 'error');
      }
    },

    async downloadSelectedProducts() {
      if (this.downloadCart.length === 0) {
        window.Swal.fire(window.langs('lang.label_f54a71f8'), window.langs('lang.label_abca0406'), 'warning');
        return;
      }
      var cant_dl = false;
      this.downloadCart.forEach(async (product) => {
        const meta = this.statusMeta(product);
        if (meta?.active_keys?.includes('NOT_DOWNLOADABLE')) {
          cant_dl = true;
          return;
        }
      });
      if (cant_dl) {
        await window.Swal?.fire?.({
          icon: 'info',
          title: `DL不可`,
          text: `カート内にDLができない商品が含まれています。`,
          confirmButtonText: 'はい',
        });
        return;
      }

      const result = await window.Swal.fire({
        title: window.Lang.download_question,
        text: window.Lang.action_cannot_be_undone,
        icon: 'info',
        showCancelButton: true,
        confirmButtonText: window.Lang?.yes_download || window.langs('lang.yes_download'),
        cancelButtonText: window.Lang.cancel,
      });

      if (!result.isConfirmed) return;

      // 1) Close list so it doesn't sit above the progress modal
      this.closeDownloadList();

      // 2) OPEN progress modal + set state and yield a frame
      this.isDownloadModalOpen = true;
      this.isDownloading = true;
      this.downloadProgress = 0;
      this.downloadLoadedBytes = 0;
      this.downloadTotalBytes = 0;
      await this.$nextTick(); //  allow DOM to paint the modal

      // 3) Kick off the actual download
      await this.downloadProduct(this.downloadCart);
    },

    selectPreview(i) {
      // 同じインデックスなら、スピナーを触らず何もしない
      if (this.previewImageIndex === i) {
        // もし過去のバグで true のまま残っていた場合の保険
        this.loadingImage = false;
        this.clearImageLoadTimeout();
        return;
      }
      // 画像が切り替わるときだけローディング表示
      this.loadingImage = true;
      this.previewImageIndex = i;
      this.imageNonce = Date.now();

      // Clear any existing timeout and set a new fallback (10 seconds)
      this.clearImageLoadTimeout();
      this._imageLoadTimeout = setTimeout(() => {
        this.loadingImage = false;
      }, 10000);
      // 再描画後に img の onload で loadingImage は false へ戻る
    },
    async openDownloadModal() {
      this.isDownloadModalOpen = true;
      this.downloadListLoading = true;
      this.downloadListError = null;

      try {
        await this.fetchDownloadCartList(); // <- new method below
      } catch (e) {
        console.error('Failed to load download cart:', e);
        this.downloadListError = window.langs('lang.label_41bc057d');
      } finally {
        this.downloadListLoading = false;
      }
    },
    async fetchDownloadCartList() {
      this.downloadListLoading = true;
      this.downloadListError = null;
      try {
        const tenantName = window.tenant?.tenant_name || 'default';
        let currentPage = 1,
          lastPage = 1;
        const items = [];

        do {
          const res = await window.axios.get(
            `/api/backend/${tenantName}/orders_download_carts?page=${currentPage}&parent_main_category_id=${window.parent_main_category_id}`,
          );
          const raw = res?.data?.data ?? {};
          const pageItems = raw?.data ?? [];
          lastPage = raw?.last_page ?? 1;

          const hasImageExt = (s) => /\.(jpe?g|png|gif|webp|bmp|svg)(\?|$)/i.test(s || '');
          for (const row of pageItems) {
            const p = row?.product || {};
            const images = p?.images ?? [];
            let thumb = '/tenant/no-image.png';
            for (const pi of images) {
              const img = pi?.image;
              const thumbPath = img?.thumbnail_path;
              const mainPath = img?.main_img;
              if (thumbPath && hasImageExt(thumbPath)) {
                thumb = `/tenant/${thumbPath}?dt=` + this.getDt(img?.updated_at);
                break;
              }
              if (mainPath && hasImageExt(mainPath)) {
                thumb = `/tenant/${mainPath}?dt=` + this.getDt(img?.updated_at);
                break;
              }
            }
            const pc = p?.product_categories ?? {};
            const top = pc?.category1 ?? null; // ← 見出しに使うカテゴリ（category[0]）

            const meta = this.statusMeta(p);

            // 共通のメッセージビルダー（必要に応じて拡張）
            const msgFor = (m) => {
              const keys = Array.isArray(m?.active_keys) ? m.active_keys : m?.active_keys ? [m.active_keys] : [];

              const key = ['NOT_ORDERABLE', 'PRIVATE', 'NOT_DOWNLOADABLE'].find((k) => keys.includes(k));
              if (!key) return null;

              const name = m?.status_name ?? KEY_LABEL[key] ?? key;
              if (key === 'NOT_ORDERABLE' || key === 'PRIVATE') {
                return `こちらの商品は「${name}」のため、発注できません。`;
              }
              if (key === 'NOT_DOWNLOADABLE') {
                return `こちらの商品は「${name}」のため、DLできません。`;
              }
              return null;
            };

            const m = msgFor(meta);
            if (m) {
              //// console.log(m);
              // フロント表示用のメッセージと、ロジック用のフラグをセット
              p.status_message = m;
            } else {
              // 何も該当しない場合は通常扱い
              p.status_message = '';
            }
            items.push({
              ...p,
              product_id: p?.product_id ?? row?.product_id ?? null,
              product_cd: p?.product_cd ?? '-',
              product_name: p?.product_name ?? '---',
              thumbnail_url: thumb,
              download_cart_id: row?.download_cart_id ?? null,
              downloaded: true,
              top_category_id: top?.category_id ?? null,
              top_category_name: top?.category_name ?? window.langs('lang.label_15bfc5e0'),
            });
          }
          currentPage++;
        } while (currentPage <= lastPage);

        this.downloadCart = items;
        this._dlIdSet = new Set(items.map((i) => i.product_id));
        this._productIdToDownloadCartId = new Map(
          items
            .filter((i) => i.product_id != null && i.download_cart_id != null)
            .map((i) => [i.product_id, i.download_cart_id]),
        );
        this._isDownloadFetched = true;

        // If products are already on screen, sync their flags so "ダウンロードに追加" state persists after reload
        this.syncProductsDownloadState();
      } catch (e) {
        console.error(e);
        this.downloadListError = window.langs('lang.label_41bc057d');
      } finally {
        this.downloadListLoading = false;
      }
    },

    /** Sync product.downloaded and product.download_cart_id from _dlIdSet / _productIdToDownloadCartId (fixes state after reload) */
    syncProductsDownloadState() {
      if (!Array.isArray(this.products) || this.products.length === 0) return;
      const dlIdSet = this._dlIdSet || new Set();
      const idToCartId = this._productIdToDownloadCartId || new Map();
      this.products = this.products.map((p) => ({
        ...p,
        downloaded: dlIdSet.has(p.product_id),
        download_cart_id: idToCartId.get(p.product_id) ?? p.download_cart_id ?? null,
      }));
    },

    openDownloadList() {
      this.isDownloadListOpen = true; // open first for instant UI
      queueMicrotask(() => this.fetchDownloadCartList()); // then fetch
    },
    closeDownloadList() {
      this.isDownloadListOpen = false;
    },

    closeDownloadModal() {
      if (this.isDownloading) return; // prevent close while downloading
      this.isDownloadModalOpen = false;
    },

    async clearAllDownloadCart() {
      if (this.downloadCart.length === 0) return;

      const result = await window.Swal.fire({
        title: window.langs('lang.confirm'),
        text: window.langs('lang.label_8540cf72'),
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: window.langs('lang.yes'),
        cancelButtonText: window.langs('lang.cancel'),
      });
      if (!result.isConfirmed) return;

      try {
        const productIds = this.downloadCart.map((p) => p.product_id);
        await this.apiDeleteDownloadCartByProducts(productIds);

        // Clear local state
        productIds.forEach((id) => this._dlIdSet.delete(id));
        this.downloadCart = [];
        this.products = this.products.map((p) => ({ ...p, downloaded: false, download_cart_id: null }));
      } catch (e) {
        console.error('clearAllDownloadCart failed:', e);
        window.Swal.fire(
          window.Lang?.error_title || window.langs('lang.error_title'),
          window.langs('lang.label_2c1d744d'),
          'error',
        );
      }
    },
    buildDownloadCartFromProducts() {
      // Only use this as a fallback if we’ve never fetched the server list
      if (this._isDownloadFetched) return;

      const derived = this.products
        .filter((p) => p.downloaded)
        .map((p) => ({
          ...p,
          product_id: p.product_id,
          product_cd: p.product_cd,
          product_name: p.product_name,
          thumbnail_url: p.thumbnail_url,
          download_cart_id: p.download_cart_id ?? null,
          downloaded: true,
        }));
      this.downloadCart = derived;
      this._dlIdSet = new Set(derived.map((i) => i.product_id));
    },
    _clearAllThumbTimers() {
      if (this._thumbTimer) {
        clearInterval(this._thumbTimer);
        this._thumbTimer = null;
      }
    },

    _setupThumbRotation() {
      // Clear previous timer
      this._clearAllThumbTimers();

      // Filter products that actually have multiple thumbnails
      // We can cache this list if products don't change often,
      // but assuming this.products might verify, we filter every time set up is called.
      // However, the timer tick should operate on a stable list or re-evaluate?
      // Re-evaluating on tick is safer if products are modified.

      const rotatingProducts = this.products.filter((p) => {
        const arr = Array.isArray(p._thumbs) ? p._thumbs.filter(Boolean) : [];
        return arr.length > 1;
      });

      if (rotatingProducts.length === 0) return;

      this._thumbTimer = setInterval(() => {
        // We iterate currently visible products that need rotation
        // Re-filter here in case products array mutated?
        // Or if we trust `rotatingProducts` is reference to objects in `this.products`.
        // The objects themselves are same references.

        for (const p of this.products) {
          // Iterate all to be safe if list changes
          const arr = Array.isArray(p._thumbs) ? p._thumbs.filter(Boolean) : [];
          if (arr.length <= 1) continue;

          // Find current index
          let idx = arr.findIndex((u) => u === p.thumbnail_url);
          if (idx === -1) idx = 0;

          // Next index
          const nextIdx = (idx + 1) % arr.length;

          // Update
          p.thumbnail_url = arr[nextIdx];
        }
      }, this.thumbIntervalMs || 2000);
    },
    //Pause on tab hidden; resume on visible
    _initVisHandlerAttached: false,
    _attachVisibilityHandlerIfNeeded() {
      if (this._initVisHandlerAttached) return;
      this._visHandler = () => {
        if (document.hidden) {
          this._clearAllThumbTimers();
        } else {
          // Recreate timer
          this._setupThumbRotation();
        }
      };
      document.addEventListener('visibilitychange', this._visHandler);
      this._initVisHandlerAttached = true;
    },
    /** Try several likely endpoints and response shapes.
     *  Falls back to local cart length when the API is unavailable. */
    async fetchCartCount() {
      const tenantName = window.tenant?.tenant_name || 'default';

      // (1) Candidate endpoints
      const candidates = [`/api/backend/${tenantName}/orders_cart/0/count`];

      for (const url of candidates) {
        try {
          const params = {
            params: {
              main_category_code: window.main_category_code,
            },
          };

          const res = await window.axios.get(url, params);
          const payload = res?.data.data ?? {};
          // // console.log(payload);
          // Common shapes: {count: N}, {data:{count:N}}, {total:N}, N
          const n =
            Number(payload.count) ??
            Number(payload?.data?.count) ??
            Number(payload.total) ??
            (typeof payload === 'number' ? Number(payload) : NaN);

          if (Number.isFinite(n)) {
            this.cartCount = Math.max(0, n);
            this._saveCartCount();
            return;
          }
        } catch (_) {
          // try the next candidate
        }
      }

      // Fallback: derive from locally loaded cart
      this.cartCount = Array.isArray(this.cart) ? this.cart.length : 0;
      this._saveCartCount();
    },
    unsetDownloadedByIds(ids) {
      const idSet = new Set(Array.isArray(ids) ? ids : [ids]);

      // 1) Update product cards
      this.products = this.products.map((p) => {
        if (idSet.has(p.product_id)) {
          return { ...p, downloaded: false, download_cart_id: null };
        }
        return p;
      });

      // 2) Update the downloadCart list
      this.downloadCart = this.downloadCart
        .filter((p) => !idSet.has(p.product_id))
        .map((p) => {
          // (in case you prefer keeping entries but toggled off, use map only)
          if (idSet.has(p.product_id)) {
            return { ...p, downloaded: false, download_cart_id: null };
          }
          return p;
        });

      // 3) Keep the set in sync
      for (const id of idSet) this._dlIdSet.delete(id);
    },
    // ===== Sidebar cache (per user in LocalStorage) =====
    _sidebarCacheVersion: 3,
    _restoringSidebarCache: false,

    _getAuthUserId() {
      // pick any you already expose in Blade; these are safe fallbacks
      return (
        window.user_id ||
        window.authUserId ||
        window?.AuthUser?.id ||
        document.querySelector('meta[name="user-id"]')?.content ||
        'guest'
      );
    },

    _sidebarCacheKey() {
      const tenantName = window?.tenant?.tenant_name || window?.tenantName || 'tenant';
      const userId = this._getAuthUserId();
      const pmc = window.parent_main_category_id ?? window.main_category_id ?? 'pmc';
      return `order_sidebar:v${this._sidebarCacheVersion}:${tenantName}:u${userId}:pmc${pmc}`;
    },

    _readSidebarCache() {
      try {
        const raw = localStorage.getItem(this._sidebarCacheKey());
        if (!raw) return null;
        const parsed = JSON.parse(raw);

        // optional TTL (example 30 days)
        const now = Date.now();
        const ttlMs = 30 * 24 * 60 * 60 * 1000;
        if (parsed?.ts && now - parsed.ts > ttlMs) return null;

        return parsed?.data ?? null;
      } catch (e) {
        console.warn('sidebar cache read failed:', e);
        return null;
      }
    },

    _writeSidebarCache() {
      if (this._restoringSidebarCache) return;

      try {
        const payload = {
          ts: Date.now(),
          data: {
            form: {
              // keyword: this.form?.keyword ?? '', // ← REMOVED
              store_group_id: Array.isArray(this.form?.store_group_id) ? this.form.store_group_id : [],
              dept_id: Array.isArray(this.form?.dept_id) ? this.form.dept_id : [],
            },

            // ✅ tree ui state
            selectedNode: this.selectedNode ?? null,

            // Set -> Array
            openNodes: [...(this.openNodes || new Set())],

            // ✅ NEW: keep highlight path
            selectedPathNodes: [...(this.selectedPathNodes || new Set())],

            // optional
            categoryTreeOpen: !!this.categoryTreeOpen,
          },
        };

        localStorage.setItem(this._sidebarCacheKey(), JSON.stringify(payload));
      } catch (e) {
        console.warn('sidebar cache write failed:', e);
      }
    },

    _queueSidebarCacheWrite() {
      // use your existing debounce helper
      this.debounce(() => this._writeSidebarCache(), 200);
    },

    _applySidebarCacheIfAny() {
      const cached = this._readSidebarCache();
      if (!cached) return false;

      this._restoringSidebarCache = true;
      try {
        // restore form
        const f = cached.form || {};
        // this.form.keyword = f.keyword ?? ''; // ← REMOVED
        this.form.store_group_id = Array.isArray(f.store_group_id) ? f.store_group_id : [];
        this.form.dept_id = Array.isArray(f.dept_id) ? f.dept_id : [];

        // ✅ restore expanded parents/children
        this.openNodes = new Set(Array.isArray(cached.openNodes) ? cached.openNodes.map(String) : []);

        // ✅ restore highlight path
        this.selectedPathNodes = new Set(
          Array.isArray(cached.selectedPathNodes) ? cached.selectedPathNodes.map(String) : [],
        );

        // restore selection
        this.selectedNode = cached.selectedNode ?? null;

        // optional
        if (typeof cached.categoryTreeOpen === 'boolean') {
          this.categoryTreeOpen = cached.categoryTreeOpen;
        }
      } finally {
        this._restoringSidebarCache = false;
      }

      return true;
    },

    _setupSidebarCacheWatchers() {
      // these will auto-save when user changes filters
      this.$watch('form.keyword', () => this._queueSidebarCacheWrite());
      this.$watch('form.store_group_id', () => this._queueSidebarCacheWrite());
      this.$watch('form.dept_id', () => this._queueSidebarCacheWrite());
      this.$watch('form.sort_by', () => this._queueSidebarCacheWrite());
      this.$watch('form.sort_order', () => this._queueSidebarCacheWrite());
      this.$watch('selectedNode', () => this._queueSidebarCacheWrite());
    },

    clearSidebarCache() {
      try {
        localStorage.removeItem(this._sidebarCacheKey());
      } catch (e) { }
    },
    // ===== Category tree build cache =====

    _getCategoryTreeSourceSignature(rawTree, rawList) {
      // Must change when data changes.
      // If you can expose a server-side "tree_version" or "updated_at", use that instead.
      // Fallback signature: counts + quick checksum (cheap).
      // Optimized signature: length + simple hash of first/last items or cheap properties
      const t = rawTree || {};
      const l = rawList || [];

      // A cheap "hash" of a list of objects by checking length + sum of IDs (or some property)
      const listHash = (arr) => {
        if (!Array.isArray(arr)) return '0';
        let sum = 0;
        // Sample first, mid, last to avoid full scan if huge, or just length if really huge
        // But for <10k items, a simple loop summing IDs is fast enough compared to JSON.stringify
        // Let's stick to length + ID sum for safety.
        for (const it of arr) {
          sum = (sum + (Number(it?.category_id) || 0)) | 0; // bitwise OR to keep int32
        }
        return `${arr.length}-${sum}`;
      };

      // tree root hash
      const roots = Array.isArray(t.roots) ? t.roots : [];
      const cats = Array.isArray(t.categories) ? t.categories : [];

      const sigTree = `${listHash(roots)}:${listHash(cats)}`;
      const sigList = listHash(l);

      return `${sigTree}:${sigList}`;
    },

    // Optimized tree builder (O(N) instead of O(N^2))
    _buildCategoryTree(raw) {
      // Replaces global buildCategoryTree logic but inside component if preferred,
      // or we can keep using the global function if we update it.
      // Let's actually update the global function above since it's used at init.
      return buildCategoryTree(raw);
    },

    _quickHash(str) {
      // fast non-crypto hash (djb2)
      let h = 5381;
      for (let i = 0; i < str.length; i++) h = ((h << 5) + h) ^ str.charCodeAt(i);
      return (h >>> 0).toString(16);
    },

    _categoryTreeCacheKey(signature) {
      const tenantName = window?.tenant?.tenant_name || window?.tenantName || 'tenant';
      const pmc = window.parent_main_category_id ?? window.main_category_id ?? 'pmc';
      // Use data signature in cache key for automatic invalidation
      return `cat_tree_built:${tenantName}:pmc${pmc}:${signature}`;
    },

    _readBuiltCategoryTreeCache(signature) {
      try {
        const raw = localStorage.getItem(this._categoryTreeCacheKey(signature));
        if (!raw) return null;
        const parsed = JSON.parse(raw);
        return parsed?.data ?? null;
      } catch {
        return null;
      }
    },

    _writeBuiltCategoryTreeCache(signature, data) {
      try {
        localStorage.setItem(this._categoryTreeCacheKey(signature), JSON.stringify({ ts: Date.now(), data }));
      } catch (e) {
        // localStorage quota may be exceeded
        console.warn('category tree cache write failed:', e);
      }
    },
    // ✅ choose the correct HTML block
    get resolvedLayoutHtml() {
      const H = this.layoutHtml;
      if (!H) return '';

      const type = (this.effectiveType ?? '').toString();
      const cid = Number(this.form?.category_id ?? 0);

      // 1) type-first
      if (type && H.type && H.type[type]) {
        return this.pickViewHtml(H.type[type]);
      }

      // 2) id fallback
      if (cid > 0 && H.id && H.id[cid]) {
        return this.pickViewHtml(H.id[cid]);
      }

      // 3) default
      if (H.default) {
        return this.pickViewHtml(H.default);
      }

      return '';
    },
    pickViewHtml(bucket) {
      // bucket: { list, grid, detail }
      // Your page shows both list/grid and detail in parallel sometimes.
      // If your custom layouts include “detail” always, you can return a combined HTML.
      const listOrGrid = this.viewType === 'grid' ? bucket.grid : bucket.list;
      const detail = bucket.detail ?? '';

      // ✅ If your layout HTML already contains both list/grid/detail inside one template,
      // then just return listOrGrid OR detail (based on your design).
      // But with your server code, you generate each separately, so we can combine:
      return `${detail}\n${listOrGrid}`;
    },
    adjustDetailQuantity(delta = 0) {
      const p = this.selectedProduct;
      if (!p) return;
      const lots = Number(p.lots ?? p.product?.lots ?? 1) || 1;
      const current = Number(this.detailForm.quantity ?? 1) || 1;

      // Base: just add if lots is 1
      if (lots <= 1) {
        this.detailForm.quantity = Math.max(1, current + delta);
        return;
      }

      // Grid logic
      // Calculate next slot: (floor(q/L) + delta) * L
      let nextRaw = (Math.floor(current / lots) + delta) * lots;

      // Ensure minimum is always at least one lot
      const next = Math.max(lots, nextRaw);

      this.detailForm.quantity = next;
    },

    // ===== Cart Map Persistence =====
    _cartMapStorageKey() {
      const tn = window?.tenant?.tenant_name || window?.tenantName || 'tenant';
      return `cart_map:${tn}`;
    },
    _saveCartMap() {
      try {
        localStorage.setItem(this._cartMapStorageKey(), JSON.stringify(this.cartMap));
      } catch (e) {
        console.warn('[CartMap] Failed to save to localStorage:', e);
      }
    },
    _loadCartMap() {
      try {
        const raw = localStorage.getItem(this._cartMapStorageKey());
        if (raw) {
          const parsed = JSON.parse(raw);
          if (parsed && typeof parsed === 'object') {
            this.cartMap = parsed;
          }
        }
      } catch (e) {
        console.warn('[CartMap] Failed to load from localStorage:', e);
      }
    },
    // State for rental calculation result
    rentalCalculationResult: null,
    rentalCalculationLoading: false,
    manualCalculationEnabled: false,
    _rentalDetailFpSyncTimer: null,
    /**
     * First selectable 使用開始日: strictly after mv_shortest_delivery (Tokyo calendar), else mv_earliest_start.
     * @returns {string|null} YYYY-MM-DD (en-CA) for &lt;input type="date" min&gt;
     */
    detailFormMinStartAfterShortestDelivery() {
      const c = this.rentalCalculationResult?.calculated;
      if (!c) return null;
      if (!c.mv_shortest_delivery) {
        if (!c.mv_earliest_start) return null;
        return new Date(c.mv_earliest_start).toLocaleDateString('en-CA', { timeZone: 'Asia/Tokyo' });
      }
      const tok = new Date(c.mv_shortest_delivery).toLocaleDateString('en-CA', { timeZone: 'Asia/Tokyo' });
      const [y, mo, da] = tok.split('-').map(Number);
      const next = new Date(`${y}-${String(mo).padStart(2, '0')}-${String(da).padStart(2, '0')}T12:00:00+09:00`);
      next.setDate(next.getDate() + 1);
      return next.toLocaleDateString('en-CA', { timeZone: 'Asia/Tokyo' });
    },
    /** 返却日 min: max(使用開始日, day after shortest delivery). */
    detailFormMinReturnDate() {
      const floor = this.detailFormMinStartAfterShortestDelivery();
      const i1 = String(this.detailForm?.item_1 || '').trim();
      if (!floor) return i1 || null;
      if (!i1) return floor;
      return i1 > floor ? i1 : floor;
    },
    /**
     * Browsers do not clear or bump &lt;input type="date"&gt; when :min becomes stricter after async API.
     * Clamp stored values to [min start, min return] and return whether anything changed.
     */
    _clampDetailFormRentalDates() {
      if (!this.detailForm) return false;
      const minStart = this.detailFormMinStartAfterShortestDelivery();
      if (!minStart) return false;
      let changed = false;
      let i1 = String(this.detailForm.item_1 || '').trim();
      if (i1 && i1 < minStart) {
        this.detailForm.item_1 = minStart;
        i1 = minStart;
        changed = true;
      }
      const minEnd = this.detailFormMinReturnDate();
      let i2 = String(this.detailForm.item_2 || '').trim();
      if (i2 && minEnd && i2 < minEnd) {
        this.detailForm.item_2 = minEnd;
        i2 = minEnd;
        changed = true;
      }
      i1 = String(this.detailForm.item_1 || '').trim();
      i2 = String(this.detailForm.item_2 || '').trim();
      if (i1 && i2 && i2 < i1) {
        this.detailForm.item_2 = i1;
        changed = true;
      }
      return changed;
    },
    /**
     * YYYY-MM-DD for rental date sync: Alpine first, then flatpickr selection, then input value.
     * Avoids a race where x-effect runs before x-model commits after flatpickr onChange (// console.log only masked this).
     */
    _readRentalDetailDateYmdForSync(el, formKey) {
      const isoRe = /^[0-9]{4}-[0-9]{2}-[0-9]{2}$/;
      const fromForm = String(this.detailForm?.[formKey] ?? '').trim();
      const rawInput = String(el?.value ?? '').trim();
      if (isoRe.test(fromForm) && rawInput === fromForm) {
        return fromForm;
      }
      let fromFp = '';
      if (el?._flatpickr?.selectedDates?.length) {
        try {
          fromFp = el._flatpickr.formatDate(el._flatpickr.selectedDates[0], 'Y-m-d');
        } catch {
          /* noop */
        }
      }
      if (!fromFp) {
        const raw = String(el?.value ?? '').trim();
        if (isoRe.test(raw)) fromFp = raw;
      }
      // Calendar can update before Alpine x-model; if we always prefer fromForm, reapply() reverts the pick.
      if (isoRe.test(fromFp) && el?._flatpickr?.selectedDates?.length) {
        if (!isoRe.test(fromForm) || fromFp !== fromForm) {
          return fromFp;
        }
      }
      if (isoRe.test(fromForm)) return fromForm;
      return isoRe.test(fromFp) ? fromFp : '';
    },
    /**
     * Keep flatpickr in sync with :min from rental API.
     * Debounced when driven from x-effect (fewer runs, lets Alpine + flatpickr settle).
     * immediate: true after calculate-rental (need correct mins right away).
     */
    syncRentalDetailFlatpickrMins(opts = {}) {
      if (!this.isDetailOpen) return;
      const immediate = opts.immediate === true;
      if (this._rentalDetailFpSyncTimer) {
        clearTimeout(this._rentalDetailFpSyncTimer);
        this._rentalDetailFpSyncTimer = null;
      }
      const run = () => this._runSyncRentalDetailFlatpickrMinsCore();
      if (immediate) {
        if (typeof this.$nextTick === 'function') {
          this.$nextTick(() => queueMicrotask(run));
        } else {
          queueMicrotask(() => queueMicrotask(run));
        }
        return;
      }
      this._rentalDetailFpSyncTimer = setTimeout(run, 120);
    },
    _runSyncRentalDetailFlatpickrMinsCore() {
      if (!this.isDetailOpen) return;
      const root = document.querySelector('[data-order-product-detail="rental"]');
      if (!root) return;
      const startEl = root.querySelector('[data-rental-detail-start]');
      const endEl = root.querySelector('[data-rental-detail-end]');
      const mark = [startEl, endEl].filter(Boolean);

      // Model must match API mins before touching flatpickr (calculateRental also clamps; x-effect-only runs need this).
      this._clampDetailFormRentalDates();

      for (const el of mark) {
        if (el) el.dataset.fpConstraintSync = '1';
      }
      try {
        const applyMin = (input, ymd) => {
          if (!input?._flatpickr) return;
          try {
            input._flatpickr.set('minDate', ymd && /^[0-9]{4}-[0-9]{2}-[0-9]{2}$/.test(ymd) ? ymd : null);
          } catch {
            /* noop */
          }
        };
        const isoOk = /^[0-9]{4}-[0-9]{2}-[0-9]{2}$/;
        // Drive calendar from detailForm only. set(minDate) can fire onChange that would push flatpickr's
        // stale defaultDate into Alpine unless fpConstraintSync suppresses dispatch (bootstrap.js).
        const reapply = (input, ymd, minYmd) => {
          if (!input?._flatpickr) return;
          const y = String(ymd ?? '').trim();
          if (!isoOk.test(y)) return;
          let target = y;
          if (minYmd && isoOk.test(minYmd) && target < minYmd) {
            target = minYmd;
          }
          try {
            input._flatpickr.setDate(target, false);
          } catch {
            /* noop */
          }
        };

        const minStart = this.detailFormMinStartAfterShortestDelivery();
        applyMin(startEl, minStart);
        reapply(startEl, String(this.detailForm?.item_1 ?? '').trim(), minStart);

        const minEnd = this.detailFormMinReturnDate();
        applyMin(endEl, minEnd);
        reapply(endEl, String(this.detailForm?.item_2 ?? '').trim(), minEnd);
        try {
          startEl?._flatpickr?.redraw?.();
          endEl?._flatpickr?.redraw?.();
        } catch {
          /* noop */
        }
      } finally {
        requestAnimationFrame(() => {
          for (const el of mark) {
            if (el) delete el.dataset.fpConstraintSync;
          }
        });
      }
    },
    /** Show API / network errors from calculate-rental in SweetAlert2. */
    _alertRentalCalculationError(error, fallbackMessage = 'レンタル計算に失敗しました。') {
      const d = error?.response?.data;
      const msg =
        (typeof d?.message === 'string' && d.message.trim()) ||
        (typeof d?.data?.exceptions === 'string' && d.data.exceptions.trim()) ||
        (typeof error?.message === 'string' && error.message.trim()) ||
        fallbackMessage;
      if (window.Swal?.fire) {
        window.Swal.fire({
          icon: 'error',
          title: 'レンタル計算',
          text: msg,
          confirmButtonText: 'OK',
        });
      }
    },
    async calculateRental(desiredStartDate = null, application_date = null, _clampRetry = false) {
      const requestId = ++this._lastRentalRequestId;
      if (!_clampRetry) {
        this.rentalCalculationLoading = true;
      }
      // Prepare payload from current detailForm state
      const productId = this.selectedProduct?.product_id;
      const quantity = this.detailForm?.quantity;
      const iso = /^[0-9]{4}-[0-9]{2}-[0-9]{2}$/;
      let raw1 = String(this.detailForm?.item_1 ?? '').trim();
      let raw2 = String(this.detailForm?.item_2 ?? '').trim();
      if (raw1 && !iso.test(raw1)) {
        this.detailForm.item_1 = '';
        raw1 = '';
      }
      if (raw2 && !iso.test(raw2)) {
        this.detailForm.item_2 = '';
        raw2 = '';
      }
      const startDate = raw1 && iso.test(raw1) ? raw1 : null;
      const endDate = raw2 && iso.test(raw2) ? raw2 : null;

      if (!productId || !quantity) {
        this.rentalCalculationResult = null;
        if (!_clampRetry) {
          this.rentalCalculationLoading = false;
        }
        return;
      }

      try {
        const tenantName = window.tenant?.tenant_name || 'default';
        const response = await window.axios.post(`/api/backend/${tenantName}/calculate-rental`, {
          product_id: productId,
          quantity: quantity,
          start_date: startDate,
          end_date: endDate,
          desired_start_date: desiredStartDate,
          application_date: application_date, // Optional, defaults to today in backend
        });

        const payload = response.data?.data;
        if (requestId !== this._lastRentalRequestId) return;
        if (payload?.success) {
          this.rentalCalculationResult = response.data.data;
          if (!_clampRetry && this._clampDetailFormRentalDates()) {
            await this.calculateRental(this.detailForm?.item_1, application_date, true);
          }
          this.syncRentalDetailFlatpickrMins({ immediate: true });
        } else {
          this.rentalCalculationResult = null;
          const bad = payload?.message || 'レンタル計算の応答が無効です。';
          if (window.Swal?.fire) {
            window.Swal.fire({
              icon: 'error',
              title: 'レンタル計算',
              text: bad,
              confirmButtonText: 'OK',
            });
          }
        }
      } catch (error) {
        console.error('Rental calculation failed:', error);
        if (requestId !== this._lastRentalRequestId) return;
        this.rentalCalculationResult = null;
        this._alertRentalCalculationError(error);
      } finally {
        if (!_clampRetry && requestId === this._lastRentalRequestId) {
          this.rentalCalculationLoading = false;
        }
      }
    },
  };
}
