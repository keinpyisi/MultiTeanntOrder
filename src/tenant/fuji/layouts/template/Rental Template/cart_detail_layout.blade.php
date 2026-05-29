@php
  // Fuji Rental Template
  $isDark = $theme['is_dark'] ?? false;
  $hue = $neutralHue ?? 'slate';
  $headingText = $neutral['textStrong'] ?? 'text-gray-900';
  $subtleText = $neutral['textSubtle'] ?? 'text-gray-600';
  $mutedText = $neutral['textMuted'] ?? 'text-gray-500';
  $faintText = $neutral['textFaint'] ?? 'text-gray-400';
  $surfaceCard = $surface['card'] ?? 'bg-white';
  $panelBorder = $neutral['border'] ?? 'border-gray-200';
  $chipSoftClass = $isDark ? "bg-{$hue}-800 text-{$hue}-200" : "bg-{$hue}-50 text-{$hue}-700";
  $inputBorder = $neutral['border'] ?? 'border-gray-300';
  $focusRing = $theme['focus_ring'] ?? 'focus:ring-emerald-500';

  $brandBg =
      \App\Http\Facades\TenantContext::get(\App\Enums\TenantContextKey::BRAND_PRIMARY->value) ??
      (\App\Http\Facades\TenantContext::get(\App\Enums\TenantContextKey::BUTTON_COLOR->value) ?? 'bg-emerald-600');
  $brandTextAction = str_replace('bg-', 'text-', $brandBg);

  $accentText = $text['600'] ?? 'text-emerald-600';
  $accentText700 = $text['700'] ?? 'text-emerald-700';
  $accentBg = $bg['50'] ?? 'bg-emerald-50';
  $accentBorder = $border['200'] ?? 'border-emerald-200';
@endphp

<style>
@keyframes float {
  0%, 100% { transform: translateY(0px); }
  50% { transform: translateY(-5px); }
}
@keyframes pulse-ring {
  0% { transform: scale(0.95); opacity: 1; }
  50% { transform: scale(1); opacity: 0.7; }
  100% { transform: scale(0.95); opacity: 1; }
}
@keyframes slide-in {
  from { opacity: 0; transform: translateX(-10px); }
  to { opacity: 1; transform: translateX(0); }
}
.smooth-transition { transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); }
</style>

<div class="space-y-6"
  x-data="{
    // Helper to get formatted date string for cache-busting
    getDt(updatedAt) {
      if (!updatedAt) return Date.now();
      return new Date(updatedAt).getTime();
    }
  }">
  <template x-for="(row, index) in category.products" :key="row.cart_id">
  <div class="group relative flex flex-col tablet:flex-row gap-5 rounded-2xl border border-transparent {{ $surfaceCard }} p-5 shadow-sm smooth-transition hover:border-gray-200 hover:shadow-xl hover:shadow-gray-200/40 hover:bg-gray-50/80 animate-slide-in"
  x-data="{
  item: row,
  lastRequestId: 0,
  lastCalcHash: '',
  rentalFee: null,
  calculating: false,
  ensureTenantDefine(){
    if(!this.item.tenant_define || typeof this.item.tenant_define!=='object'){ this.item.tenant_define = {} }
    if(!this.item.tenant_define.item_1 && this.item.item_1){ this.item.tenant_define.item_1 = this.item.item_1 }
    if(!this.item.tenant_define.item_2 && this.item.item_2){ this.item.tenant_define.item_2 = this.item.item_2 }
    if(!this.item.tenant_define.item_4 && this.item.item_4){ this.item.tenant_define.item_4 = this.item.item_4 }
    if(!this.item.tenant_define.item_5 && this.item.item_5){ this.item.tenant_define.item_5 = this.item.item_5 }
  },
  priceLabel(tier) {
    if (!tier || typeof tier !== 'object') return '';
    const typeMap = { sale:'販売価格', flat:'一律料金', monthly:'月額料金', daily:'日額料金' };
    return typeMap[tier.price_type] || '';
  },
  priceDuration(tier) {
    if (!tier || typeof tier !== 'object' || tier.price_type === 'sale') return '';
    const n = Number(tier.max_day);
    if (tier.price_type === 'flat') return `/ ~${n}日`;
    return `/ ${n}日`;
  },
  priceTiers(p) {
    const list = Array.isArray(p?.prices) ? p.prices.slice() : [];
    if (!list.some(t => Number(t?.max_day) === 1)) {
      const dp = Number(p?.default_price ?? 0);
      if (!Number.isNaN(dp) && dp > 0) list.push({ max_day: 1, price: dp, price_type: 'daily' });
    }
    list.sort((a,b) => Number(a.max_day) - Number(b.max_day));
    return list;
  },
  debounce(fn, ms=350){ let t; return (...args)=>{ clearTimeout(t); t=setTimeout(()=>fn.apply(this,args), ms) }},

  async fetchRentalCalculation(){
    const requestId = ++this.lastRequestId;
    this.ensureTenantDefine();
    const productId = this.item?.product?.product_id;
    const quantity = Math.max(1, Number(this.item?.quantity || 1));
    const startDate = this.item.tenant_define?.item_1 || this.item.item_1;
    const endDate = this.item.tenant_define?.item_2 || this.item.item_2;
    const cartId = this.item?.cart_id;

    const currentHash = [productId, quantity, startDate, endDate].join('|');
    console.log(`[rental-calc] cart_id=${cartId} hash=${currentHash} reqId=${requestId}`);

    // Cache hit — result unchanged, no API call needed.
    // Do NOT dispatch tier-updated here: rental-calc-started was never sent for this path,
    // so dispatching tier-updated would over-decrement the parent's pending counter.
    if (this.lastCalcHash === currentHash && this.rentalFee) {
      console.log(`[rental-calc] cache-hit for cart_id=${cartId}, skipping (counter unchanged)`);
      return;
    }

    // Missing required fields — no API call.
    // Same reason: no rental-calc-started was dispatched, so no tier-updated either.
    if(!productId || !startDate || !endDate){
      this.rentalFee = null;
      this.lastCalcHash = currentHash;
      console.log(`[rental-calc] cart_id=${cartId} missing dates/product, skipping`);
      return;
    }

    // Signal the parent that a real API call is about to start.
    // This increments _pendingRentalCalcs so tax waits for ALL items.
    console.log(`[rental-calc] cart_id=${cartId} START → _pendingRentalCalcs++`);
    this.$dispatch('rental-calc-started', { cart_id: cartId });

    this.calculating = true;
    const tenantName = window.tenant?.tenant_name || window.location.pathname.split('/')[2] || 'default';
    try {
      const response = await window.axios.post(`/api/backend/${tenantName}/calculate-rental`, {
        product_id: productId,
        quantity: quantity,
        start_date: startDate,
        end_date: endDate,
      });
      // Stale request — a newer call superseded this one.
      // Still dispatch tier-updated so the parent counter is decremented.
      if (requestId !== this.lastRequestId) {
        console.log(`[rental-calc] cart_id=${cartId} reqId=${requestId} STALE → decrement via tier-updated`);
        this.$dispatch('tier-updated', { item: this.item, rental_fee: this.rentalFee ?? null });
        return;
      }
      const body = response.data?.data;
      const rf = body?.calculated?.rental_fee;
      this.lastCalcHash = currentHash;

      if (body?.success && rf && Number.isFinite(Number(rf.base_price))) {
        const newBasePrice = Number(rf.base_price);
        const newDays = Number(rf.days) || 0;
        this.rentalFee = rf;
        console.log(`[rental-calc] cart_id=${cartId} SUCCESS base_price=${newBasePrice} days=${newDays} → dispatch tier-updated`);
        // Always dispatch — parent counter must always be decremented after rental-calc-started.
        this.$dispatch('tier-updated', {
          item: this.item,
          rental_fee: {
            base_price: newBasePrice,
            days: newDays,
            base_price_per_unit: Number(rf.base_price_per_unit) || 0,
          },
        });
      } else {
        this.rentalFee = null;
        console.log(`[rental-calc] cart_id=${cartId} NO RESULT (null) → dispatch tier-updated null`);
        // Always dispatch null so counter decrements.
        this.$dispatch('tier-updated', { item: this.item, rental_fee: null });
      }
    } catch (e) {
      // Stale request on error path.
      if (requestId !== this.lastRequestId) {
        console.log(`[rental-calc] cart_id=${cartId} reqId=${requestId} STALE ERROR → decrement via tier-updated`);
        this.$dispatch('tier-updated', { item: this.item, rental_fee: this.rentalFee ?? null });
        return;
      }
      console.error(`[rental-calc] cart_id=${cartId} ERROR:`, e);
      this.rentalFee = null;
      // Always dispatch so counter decrements.
      this.$dispatch('tier-updated', { item: this.item, rental_fee: null });
    } finally {
      if (requestId === this.lastRequestId) this.calculating = false;
    }
  },

  _pushQtyUpdate:null,_pushDateUpdate:null,
  async pushUpdate({ sendDates=false } = {}){
  try{ const parent = this.$root.__x.$data; await parent.updateCart(this.item, { sendDates, autoCorrect: true }) }
  catch(e){ console.warn('updateCart failed', e) }
  },
  async onDatesChanged(){ 
     await this.fetchRentalCalculation(); 
     (this._pushDateUpdate ??= this.debounce(()=>this.pushUpdate({sendDates:true}),350))();
  },
  async onQtyChanged(){
     if(!Number.isFinite(Number(this.item.quantity))||Number(this.item.quantity)<1){ this.item.quantity = 1 }
     await this.fetchRentalCalculation(); 
     (this._pushQtyUpdate ??= this.debounce(()=>this.pushUpdate({sendDates:false}),350))();
  },
   bootstrapInitialCalculation(){
     if (this._bootTimer) { clearTimeout(this._bootTimer); this._bootTimer = null; }
     let attempts = 0;
     const run = async () => {
       attempts++;
       await this.fetchRentalCalculation();
       const hasDates = !!this.item?.tenant_define?.item_1 && !!this.item?.tenant_define?.item_2;
       const hasResult = !!(this.rentalFee && Number(this.rentalFee.base_price) > 0);
       if (!hasResult && (hasDates || attempts < 5) && attempts < 15) {
         this._bootTimer = setTimeout(run, 200);
       } else {
         this._bootTimer = null;
       }
     };
     setTimeout(run, 50);
   }
  }"
  x-init="
  ensureTenantDefine();
  if(!item.quantity && item.quantity !== 0) item.quantity = 1;
  bootstrapInitialCalculation();
  $watch(() => item?.tenant_define?.item_1, () => bootstrapInitialCalculation());
  $watch(() => item?.tenant_define?.item_2, () => bootstrapInitialCalculation());
  $watch(() => item?.quantity, () => bootstrapInitialCalculation());
  ">

  <!-- Main Content Container -->
  <div class="flex-1 flex flex-col space-y-8">
    
    <!-- Section 1: Header (Info + Total) -->
    <div class="flex flex-col tablet:flex-row justify-between items-start gap-4">
      <!-- Info Left -->
      <div class="space-y-1">
        <div class="text-[11px] font-medium text-gray-400 tracking-wide" x-text="row?.product?.product_cd ?? ''" x-show="row?.product?.product_cd"></div>
        <div class="text-lg font-black leading-snug {{ $headingText }} cursor-pointer hover:{{ $accentText }} transition-colors" x-text="row?.product?.product_name ?? ''" x-on:click="openProductDetail(row.product, row.cart_id)"></div>
        <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-[11px] font-bold text-gray-500 mt-1">
          <template x-if="row?.product?.size"><span>サイズ: <span x-text="row.tenant_define.item_7"></span></span></template>
          <template x-if="row?.product?.lots"><span>ロット数: <span x-text="row.product.lots"></span></span></template>
          <template x-if="row?.product?.shipping_days"><span>出荷日数: <span x-text="row.product.shipping_days"></span></span></template>
        </div>
      </div>
      <!-- Total Right -->
      <div class="shrink-0 flex flex-col items-end">
        <div class="text-[11px] font-black text-gray-400">合計</div>
        <div class="text-5xl font-black {{ $accentText }} tracking-tighter leading-none">
          ¥<span x-text="window.formatNumber(Math.ceil(Number(rentalFee?.base_price) || 0))"></span>
        </div>
      </div>
    </div>

    <!-- Section 2: Body (Image + Boxes) -->
    <div class="flex flex-col tablet:flex-row items-start gap-8">
      <!-- Image Left -->
      <div class="relative self-start shrink-0 select-none cursor-pointer group-hover:scale-105 transition-all duration-500" x-on:click="openProductDetail(row.product, row.cart_id)">
        <div class="absolute inset-0 rounded-2xl {{ $brandBg }} opacity-0 group-hover:opacity-10 transition-opacity duration-500"></div>
        <img
          :src="(row?.product?.images?.length > 0 && row.product.images[0]?.image?.thumbnail_path) ? ('/tenant/' + row.product.images[0].image.thumbnail_path + '?dt=' + (row.product.images[0].image?.updated_at ? getDt(row.product.images[0].image.updated_at) : Date.now())) : '/tenant/no-image.png'"
          alt="" class="relative h-40 w-40 rounded-2xl border-2 border-white bg-white object-cover shadow-sm ring-1 ring-gray-100 transition-all duration-500" loading="lazy"
          x-on:error="$el.src = '/tenant/no-image.png'" />
        <div class="absolute -bottom-2 -right-2 h-8 w-8 rounded-full bg-white shadow-lg flex items-center justify-center ring-4 ring-white z-10">
          <svg class="h-4 w-4 {{ $accentText }}" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
      </div>

      <!-- Boxes Grid: 2x2 with Box 3 spanning full width -->
      <div class="flex-1 grid grid-cols-1 tablet:grid-cols-2 gap-4">
        <!-- Box 1: Inputs -->
        <div class="bg-gray-50/50 p-6 rounded-2xl border-2 border-gray-200 shadow-xs">
          <div class="grid grid-cols-[110px_1fr] gap-x-4 gap-y-5 items-center">
            <label class="text-xs font-black {{ $subtleText }}">{{ tenant_trans('cart_detail_layout.text_006') }}</label>
            <input class="w-full rounded-lg border-2 border-gray-200 bg-white px-3 py-1.5 text-xs font-bold shadow-xs focus:border-emerald-500 {{ $focusRing }}" type="date" x-model="item.tenant_define.item_1" x-on:change.stop="onDatesChanged()" />
            <label class="text-xs font-black {{ $subtleText }}">{{ tenant_trans('cart_detail_layout.text_007') }}</label>
            <input class="w-full rounded-lg border-2 border-gray-200 bg-white px-3 py-1.5 text-xs font-bold shadow-xs focus:border-emerald-500 {{ $focusRing }}" type="date" x-model="item.tenant_define.item_2" x-on:change.stop="onDatesChanged()" />
            <label class="text-xs font-black {{ $subtleText }}">数量</label>
            <div class="flex items-center gap-1 rounded-xl bg-gray-100/80 border-2 border-gray-200 p-1 shadow-inner w-fit">
              <button class="h-8 w-8 rounded-lg bg-white shadow-sm flex items-center justify-center text-gray-600 active:scale-90" @click="item.quantity--; onQtyChanged()" :disabled="item.quantity <= 1">－</button>
              <input class="w-10 border-0 bg-transparent text-center text-sm font-black p-0" type="number" x-model.number="item.quantity" @change="onQtyChanged()">
              <button class="h-8 w-8 rounded-lg bg-white shadow-sm flex items-center justify-center text-gray-600 active:scale-90" @click="item.quantity++; onQtyChanged()">＋</button>
            </div>
          </div>
        </div>

        <!-- Box 2: Rates + Breakdown (combined) -->
        <div class="bg-gray-50/50 p-5 rounded-2xl border-2 border-gray-200 shadow-xs text-[11px] font-semibold {{ $subtleText }} space-y-1.5">
          <!-- Tier rates (loop - renders once per tier) -->
          <template x-for="(tier, i) in priceTiers(row.product)" :key="`p-${tier.max_day}-${i}`">
            <div class="flex items-center gap-1" x-show="i < 4">
              <span class="w-20" x-text="priceLabel(tier) + '：'"></span>
              <span class="text-gray-900" x-text="'¥' + window.formatNumber(Number(tier?.price ?? 0)) + (tier.price_type !== 'sale' ? (tier.price_type === 'flat' ? '/ ~' + tier.max_day + '日' : '/ ' + tier.max_day + '日') : '')"></span>
            </div>
          </template>
          <!-- Breakdown (outside loop - renders once only) -->
          <div class="border-t border-gray-200 mt-2 pt-2 space-y-1.5">
            <div class="flex items-center gap-1"><span class="w-20">単価：</span><span class="text-gray-900 font-black">¥<span x-text="window.formatNumber(Math.ceil(rentalFee?.base_price_per_unit || rentalFee?.tier?.price || rentalFee?.unit_price || 0))"></span></span></div>
            <div class="flex items-center gap-1"><span class="w-20">期間：</span><span class="text-gray-900 font-black"><span x-text="rentalFee?.days || 0"></span>日</span></div>
            <div class="flex items-center gap-1"><span class="w-20">数量：</span><span class="text-gray-900 font-black"><span x-text="item?.quantity ?? 1"></span>個</span></div>
          </div>
        </div>
      </div>
    </div>

    <!-- Section 3: Footer (Remarks + Delete) -->
    <div class="pt-8">
      <div class="flex flex-col tablet:flex-row items-end gap-8">
        <div class="flex-1 flex flex-col space-y-2 w-full">
          <label class="text-xs font-black {{ $subtleText }} ml-1">納品場所・備考</label>
          <textarea class="w-full min-h-[60px] rounded-2xl border-2 border-black bg-gray-50/30 p-4 text-sm font-medium shadow-xs transition-all focus:border-emerald-500 focus:bg-white focus:outline-hidden {{ $focusRing }} resize-none"
            placeholder="納品場所・備考があれば入力してください" x-model="item.tenant_define.item_8" @change="pushUpdate()"></textarea>
        </div>
        <div class="shrink-0 mb-1">
          <button type="button" 
            class="rounded-lg border border-red-200 bg-white px-16 py-4 text-sm font-black text-red-600 shadow-xs transition-all hover:bg-red-50 hover:border-red-300 active:scale-95"
            @click="removeProduct(item.cart_id)">
            削除
          </button>
        </div>
      </div>
    </div>
  </div>
  </div>
  </div>
  </template>
</div>