@php
  $isDark = $theme['is_dark'] ?? false;
  $hue = $neutralHue ?? 'slate';
  $headingText = $neutral['textStrong'] ?? 'text-gray-900';
  $subtleText = $neutral['textSubtle'] ?? 'text-gray-700';
  $mutedText = $neutral['textMuted'] ?? 'text-gray-500';
  $faintText = $neutral['textFaint'] ?? 'text-gray-400';
  $surfaceCard = $surface['card'] ?? 'bg-white';
  $panelBorder = $neutral['border'] ?? 'border-gray-200';

  // Input styling
  $inputBg = $isDark ? "bg-{$hue}-900" : 'bg-white';
  $inputText = $neutral['textStrong'] ?? 'text-gray-900';
  $inputBorder = $neutral['border'] ?? 'border-gray-300';

  $hoverBg = $neutral['bgSoft'] ?? 'hover:bg-gray-50';
  $accentText = $text['600'] ?? 'text-emerald-600';
  $accentText700 = $text['700'] ?? 'text-emerald-700';
  $accentBg = $bg['50'] ?? 'bg-emerald-50';
  $accentBorder = $border['200'] ?? 'border-emerald-200';
  $focusRing = $theme['focus_ring'] ?? 'focus:ring-emerald-500';
@endphp

<style>
@keyframes shimmer {
  0% { background-position: -1000px 0; }
  100% { background-position: 1000px 0; }
}

@keyframes float {
  0%, 100% { transform: translateY(0px); }
  50% { transform: translateY(-10px); }
}

@keyframes pulse-ring {
  0% { transform: scale(0.95); opacity: 1; }
  50% { transform: scale(1); opacity: 0.7; }
  100% { transform: scale(0.95); opacity: 1; }
}

@keyframes slide-in {
  from {
    opacity: 0;
    transform: translateX(-20px);
  }
  to {
    opacity: 1;
    transform: translateX(0);
  }
}

.shimmer-bg {
  background: linear-gradient(90deg, 
    {{ $isDark ? '#1f2937' : '#f3f4f6' }} 0%, 
    {{ $isDark ? '#374151' : '#e5e7eb' }} 50%, 
    {{ $isDark ? '#1f2937' : '#f3f4f6' }} 100%);
  background-size: 1000px 100%;
  animation: shimmer 2s infinite linear;
}

.animate-float {
  animation: float 3s ease-in-out infinite;
}

.animate-pulse-ring {
  animation: pulse-ring 2s ease-in-out infinite;
}

.animate-slide-in {
  animation: slide-in 0.5s ease-out forwards;
}

/* Cute number input */
input[type="number"]::-webkit-inner-spin-button,
input[type="number"]::-webkit-outer-spin-button {
  opacity: 1;
  height: 40px;
}

/* Smooth transitions */
.smooth-transition {
  transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.glass-card {
  background: rgba(255, 255, 255, 0.7);
  backdrop-filter: blur(8px);
  -webkit-backdrop-filter: blur(8px);
}
</style>

<div
  class="group relative flex flex-col sm:flex-row min-h-[160px] items-start justify-between gap-3 px-3 py-5 sm:gap-6 sm:px-5 sm:py-6 smooth-transition hover:bg-gray-50/80 rounded-2xl border border-transparent hover:border-gray-200 hover:shadow-xl hover:shadow-gray-200/40"
 x-data="{
 /* ---- tiers (display only; amounts use calculate-rental API like cart_detail) ---- */
 priceTiers(p){
 const list = Array.isArray(p?.prices) ? p.prices.slice() : [];
 let tiers = list.map(t => ({ ...t, max_day: Number(t?.max_day)||0, price: Number(t?.price)||0 }));

 const dp = Number(p?.default_price);
 const dpm = Number(p?.default_price_max_day);
 if (Number.isFinite(dp) && Number.isFinite(dpm) && dpm > 0 &&
 !tiers.some(t => t.max_day === dpm)) {
 tiers.push({ max_day: dpm, price: dp, price_type: 'daily' });
 }
 return tiers.sort((a,b) => a.max_day - b.max_day);
 },

  isFujiRental(it) {
  const isFuji = (window.tenant?.tenant_name === 'fuji' || window.location.pathname.includes('/fuji/'));
  const hasDates = !!(it?.tenant_define?.item_1 ?? it?.item_1 ?? it?.cart?.item_1) && 
  !!(it?.tenant_define?.item_2 ?? it?.item_2 ?? it?.cart?.item_2);
  return isFuji && hasDates;
  },
  cartStart(it){
  if (!this.isFujiRental(it)) return '';
  return it?.tenant_define?.item_1 ?? it?.item_1 ?? it?.cart?.item_1 ?? '';
  },
  cartEnd(it){
  if (!this.isFujiRental(it)) return '';
  return it?.tenant_define?.item_2 ?? it?.item_2 ?? it?.cart?.item_2 ?? '';
  },

 ensureTenantDefine(){
 if (!this.item) return;
 if (!this.item.tenant_define || typeof this.item.tenant_define !== 'object') {
 this.item.tenant_define = {};
 }
 if (!this.item.tenant_define.item_1 && this.item.item_1) {
 this.item.tenant_define.item_1 = this.item.item_1;
 }
 if (!this.item.tenant_define.item_2 && this.item.item_2) {
 this.item.tenant_define.item_2 = this.item.item_2;
 }
 },

 rentalFee: null,
 initialCalcTimer: null,
 isCalculatingRental: false,
 lastRequestId: 0,
 lastCalcHash: '',

 async fetchRentalCalculation(){ 
  const requestId = ++this.lastRequestId;
  this.ensureTenantDefine();
  const productId = this.item?.product?.product_id;
  const quantity = Math.max(1, Number(this.item?.quantity || 1));
  const startDate = this.cartStart(this.item);
  const endDate = this.cartEnd(this.item);

  const currentHash = [productId, quantity, startDate, endDate].join('|');
  // If inputs haven't changed and we already have a result, skip.
  if (this.lastCalcHash === currentHash && this.rentalFee) {
    return;
  }

  if (!productId || !startDate || !endDate || !this.isFujiRental(this.item)) {
    this.rentalFee = null;
    this.lastCalcHash = currentHash;
    this.$dispatch('tier-updated', { item: this.item, rental_fee: null });
    return;
  }

  if (this.item) this.item._calculating = true;
  const tenantName = window.tenant?.tenant_name || window.location.pathname.split('/')[2] || 'default';
  try {
    const response = await window.axios.post(`/api/backend/${tenantName}/calculate-rental`, {
      product_id: productId,
      quantity: quantity,
      start_date: startDate,
      end_date: endDate,
    });
    if (requestId !== this.lastRequestId) return;
    const body = response.data?.data;
    const rf = body?.calculated?.rental_fee;
    
    this.lastCalcHash = currentHash;

    if (body?.success && rf && Number.isFinite(Number(rf.base_price))) {
      const newBasePrice = Number(rf.base_price);
      const newDays = Number(rf.days) || 0;
      
      // Only update and dispatch if values actually changed to avoid reactivity loops
      if (this.rentalFee?.base_price !== newBasePrice || this.rentalFee?.days !== newDays) {
        this.rentalFee = rf;
        this.$dispatch('tier-updated', {
          item: this.item,
          rental_fee: {
            base_price: newBasePrice,
            days: newDays,
            base_price_per_unit: Number(rf.base_price_per_unit) || 0,
          },
        });
      }
    } else {
      if (this.rentalFee !== null) {
        this.rentalFee = null;
        this.$dispatch('tier-updated', { item: this.item, rental_fee: null });
      }
    }
  } catch (e) {
    if (requestId !== this.lastRequestId) return;
    console.error('Rental calculation failed:', e);
    if (this.rentalFee !== null) {
      this.rentalFee = null;
      this.$dispatch('tier-updated', { item: this.item, rental_fee: null });
    }
  } finally {
    if (requestId === this.lastRequestId && this.item) this.item._calculating = false;
  }
  },

 async waitForRentalCalculation(maxAttempts = 20, delayMs = 120){
 this.isCalculatingRental = true;
 try {
 for (let i = 0; i < maxAttempts; i++) {
 await this.fetchRentalCalculation();

 const hasDates = !!this.cartStart(this.item) && !!this.cartEnd(this.item);
 const hasResult = !!(this.rentalFee && Number(this.rentalFee.base_price) > 0);

 if (hasResult || !hasDates) {
 return hasResult;
 }

 await new Promise(resolve => setTimeout(resolve, delayMs));
 }

 return false;
 } finally {
 this.isCalculatingRental = false;
 }
 },

 bootstrapInitialCalculation(){
 if (this.initialCalcTimer) {
 clearTimeout(this.initialCalcTimer);
 this.initialCalcTimer = null;
 }

 let attempts = 0;
 this.isCalculatingRental = true;
 const run = async () => {
 attempts++;
 await this.fetchRentalCalculation();

 if (this.initialCalcTimer === 'CANCELLED') return;

 const hasDates = !!this.cartStart(this.item) && !!this.cartEnd(this.item);
 const hasResult = !!(this.rentalFee && Number(this.rentalFee.base_price) > 0);

 if (!hasResult && (!hasDates || attempts < 8) && attempts < 20) {
 this.initialCalcTimer = setTimeout(run, 150);
 } else {
 this.initialCalcTimer = null;
 this.isCalculatingRental = false;
 }
 };

 setTimeout(() => {
 run();
 }, 0);
 },

 modalAvgDailyUnit(){
 const rf = this.rentalFee;
 if (!rf || !this.item) return 0;
 const d = Number(rf.days) || 0;
 const q = Math.max(1, Number(this.item.quantity || 1));
 const bp = Number(rf.base_price) || 0;
 if (d <= 0 || bp <= 0) return 0;
 return window.TaxCalculator.roundByMode(bp / d / q, 'round');
 },

 priceLabel(tier) {
 if (!tier || typeof tier !== 'object') return '';
 const typeMap = { sale:'販売', flat:'一律', monthly:'月額', daily:'日額' };
 const typeLabel = typeMap[tier.price_type] || '';
 const maxDay = Number(tier.max_day);
 const dayLabel = (Number.isFinite(maxDay) && maxDay > 0) ? `${maxDay}日` : '';
 if (typeLabel && dayLabel) return `${typeLabel}(${dayLabel})`;
 return typeLabel || dayLabel || '';
 },

 allGroupNames(prod){
 const arr = Array.isArray(prod?.product_categories?.store_groups)
 ? prod.product_categories.store_groups : [];
 const dict = window.store_groups || {};
 const ids = arr
 .map(g => Number(
 g?.store_group_store_group_id ??
 g?.store_group_id ??
 g?.store_group?.store_group_id ??
 g?.store_group?.id ??
 g?.id
 ))
 .filter(Number.isFinite);
 const fromDict = ids.map(id => dict[id] ?? dict[String(id)]).filter(Boolean);
 if (fromDict.length) return [...new Set(fromDict)];
 return arr.map(g => g?.store_group?.group_name ?? g?.group_name).filter(Boolean);
 },
 belongsAllGroups(prod){
 const dictTotal = Object.keys(window.store_groups || {}).length;
 const names = this.allGroupNames(prod);
 return dictTotal > 0 && names.length === dictTotal;
 },

 allDeptNames(prod){
 const arr = Array.isArray(prod?.depts) ? prod.depts : [];
 const dict = window.depts || {};
 const ids = arr.map(d => Number(d?.dept_id ?? d?.dept?.dept_id ?? d?.id)).filter(Number.isFinite);
 const fromDict = ids.map(id => dict[id] ?? dict[String(id)]).filter(Boolean);
 if (fromDict.length) return [...new Set(fromDict)];
 return arr.map(d => d?.dept?.dept_name ?? d?.dept_name ?? d).filter(Boolean);
 },
 belongsAllDepts(prod){
 const dictTotal = Object.keys(window.depts || {}).length;
 const names = this.allDeptNames(prod);
 return dictTotal > 0 && names.length === dictTotal;
 },
 }"
  x-init="
  const ctx = $data;
  ctx.bootstrapInitialCalculation();
  $watch(() => item?.tenant_define?.item_1, () => ctx.bootstrapInitialCalculation());
  $watch(() => item?.tenant_define?.item_2, () => ctx.bootstrapInitialCalculation());
  $watch(() => item?.item_1, () => ctx.bootstrapInitialCalculation());
  $watch(() => item?.item_2, () => ctx.bootstrapInitialCalculation());
  $watch(() => item?.cart?.item_1, () => ctx.bootstrapInitialCalculation());
  $watch(() => item?.cart?.item_2, () => ctx.bootstrapInitialCalculation());
  $watch(() => item?.quantity, () => ctx.bootstrapInitialCalculation());
  "
>
  <!-- 🎨 SMALL LOADING STATE -->
  <template x-if="isCalculatingRental">
  <div class="absolute inset-0 z-10 flex items-center justify-center rounded-2xl bg-white/40 backdrop-blur-[2px]">
  <div class="flex items-center gap-3 rounded-full bg-white/90 px-4 py-2 shadow-sm border border-gray-100 scale-90 animate-pulse">
  <svg class="h-4 w-4 animate-spin {{ $accentText }}" fill="none" viewBox="0 0 24 24">
  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
  </svg>
  <span class="text-[11px] font-black tracking-widest {{ $accentText700 }}">計算中...</span>
  </div>
  </div>
  </template>

 <!-- 🎯 MAIN CONTENT -->
 <div class="flex w-full flex-col gap-6 sm:flex-row sm:items-start sm:justify-between animate-slide-in">
 <!-- Left: Image & Product Info -->
 <div class="flex items-start gap-3 sm:gap-5 min-w-0 flex-1">
 <!-- Product Image Container -->
 <div class="relative shrink-0">
 <div class="absolute inset-0 rounded-2xl bg-gradient-to-br from-emerald-100 to-teal-50 opacity-0 group-hover:opacity-100 transition-opacity duration-500"></div>
 <img
 :src="item?.product?.images?.[0]?.image?.thumbnail_path
 ? ('/tenant/' + item.product.images[0].image.thumbnail_path + '?dt=' + Date.now())
 : '/tenant/no-image.png'"
 alt=""
 class="relative h-20 w-20 sm:h-24 sm:w-24 rounded-2xl border-2 border-white bg-white object-cover shadow-sm ring-1 ring-gray-100 transition-all duration-500 group-hover:scale-105 group-hover:shadow-md"
 x-on:error="$event.target.src = '/tenant/no-image.png'"
 />
 <!-- Type Badge -->
 <div class="absolute -bottom-1 -right-1 h-7 w-7 sm:-bottom-2 sm:-right-2 sm:h-8 sm:w-8 rounded-full bg-white shadow-lg flex items-center justify-center ring-2 sm:ring-4 ring-white">
 <svg class="h-3.5 w-3.5 sm:h-4 sm:w-4 {{ $accentText }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
 <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
 </svg>
 </div>
 </div>

 <!-- Product Details -->
 <div class="min-w-0 flex-1 space-y-2">
 <!-- Tags Row -->
 <div class="flex flex-wrap items-center gap-1.5 sm:gap-2">
 <template x-if="belongsAllGroups(item.product)">
 <span class="inline-flex items-center gap-1 rounded-lg {{ $accentBg }} px-2 py-0.5 text-[9px] sm:text-[10px] font-black uppercase tracking-widest {{ $accentText }} border {{ $accentBorder }} shadow-sm">
 <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
 全店舗
 </span>
 </template>
 <template x-if="!belongsAllGroups(item.product)">
 <div class="flex gap-1">
 <template x-for="(name, i) in allGroupNames(item.product).slice(0,2)" :key="`g-${i}`">
 <span class="inline-flex items-center rounded-lg bg-gray-100 px-2 py-0.5 text-[9px] sm:text-[10px] font-bold text-gray-600 border border-gray-200" x-text="name"></span>
 </template>
 <span class="text-[9px] sm:text-[10px] font-black text-gray-400" x-show="allGroupNames(item.product).length>2" x-text="`+${allGroupNames(item.product).length-2}`"></span>
 </div>
 </template>

 <span class="inline-flex items-center gap-1 rounded-lg bg-indigo-50/50 px-2 py-0.5 text-[9px] sm:text-[10px] font-black text-indigo-500 border border-indigo-100 shadow-sm">
 <span x-text="item?.product?.product_cd || '---'"></span>
 </span>
 </div>

 <!-- Product Name -->
 <div class="space-y-1">
 <h3 class="text-base sm:text-lg font-black {{ $headingText }} leading-tight line-clamp-2 group-hover:text-emerald-700 transition-colors" x-text="item?.product?.product_name || '---'"></h3>
  <!-- Dept Info -->
  <div class="flex items-center gap-1.5 text-[10px] sm:text-[11px] font-bold {{ $mutedText }}">
  <template x-if="belongsAllDepts(item.product)">
  <span class="flex items-center gap-1">
  <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"/></svg>
  全部署対応
  </span>
  </template>
  <template x-if="!belongsAllDepts(item.product)">
  <span class="flex items-center gap-1 truncate">
  <svg class="h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"/></svg>
  <template x-for="(n,i) in allDeptNames(item.product).slice(0,2)" :key="`d-${i}`">
  <span class="after:content-['・'] last:after:content-['']" x-text="n"></span>
  </template>
  <span x-show="allDeptNames(item.product).length>2" x-text="` 他${allDeptNames(item.product).length-2}`"></span>
  </span>
  </template>
  </div>
  <!-- Size Info -->
  <div class="text-[9px] sm:text-[10px] font-bold {{ $mutedText }} mt-0.5" x-show="item?.size || item?.product?.size">
    <span x-text="item.size || ''"></span>
    <span class="text-gray-400" x-show="item.tenant_define?.item_7" x-text="'(' + item.tenant_define.item_7 + ')'"></span>
  </div>
 </div>

 <!-- Rental Period & Applied Price -->
 <div class="flex flex-wrap items-center gap-2 sm:gap-3">
 <div class="flex items-center gap-2 rounded-xl bg-gray-50 border border-gray-100 p-1 px-2.5 sm:p-1.5 sm:px-3 shadow-inner">
 <div class="flex flex-col">
 <span class="text-[8px] sm:text-[9px] font-black text-gray-400 uppercase tracking-tighter leading-none mb-0.5">レンタル期間</span>
 <div class="flex items-center gap-1 sm:gap-2 text-[10px] sm:text-[11px] font-black {{ $headingText }}">
 <span x-text="cartStart(item) ? new Date(cartStart(item)).toLocaleDateString('ja-JP', {month:'2-digit', day:'2-digit'}) : '--/--'"></span>
 <svg class="h-2.5 w-2.5 sm:h-3 sm:w-3 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M17 8l4 4m0 0l-4 4m4-4H3" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"/></svg>
 <span x-text="cartEnd(item) ? new Date(cartEnd(item)).toLocaleDateString('ja-JP', {month:'2-digit', day:'2-digit'}) : '--/--'"></span>
 </div>
 </div>
 <div class="h-5 sm:h-6 w-px bg-gray-200 mx-0.5 sm:mx-1"></div>
  {{-- <div class="flex flex-col justify-center">
  <span class="text-[11px] sm:text-[13px] font-black {{ $accentText }}" x-text="`¥${(modalAvgDailyUnit() || 0).toLocaleString()}`"></span>
  </div> --}}
 </div>

 <!-- Active Tier Badge -->
 <template x-if="rentalFee?.tier">
 <div class="inline-flex items-center gap-1.5 rounded-xl {{ $accentBg }} border {{ $accentBorder }} p-1 px-2.5">
 <span class="text-[9px] sm:text-[10px] font-black {{ $accentText }} uppercase tracking-widest" x-text="priceLabel(rentalFee.tier)"></span>
 </div>
 </template>
 </div>
 </div>
 </div>

 <!-- Right: Quantity Controls & Actions -->
 <div class="flex items-center justify-between sm:flex-col sm:items-end sm:justify-between sm:self-stretch sm:py-1">
 <!-- Subtotal Display -->
 <div class="text-left sm:text-right">
 <span class="block text-[9px] sm:text-[10px] font-black text-gray-400 uppercase tracking-widest mb-0.5 sm:mb-1">金額</span>
 <div class="flex items-baseline gap-1">
 <span class="text-xs font-bold {{ $headingText }}">¥</span>
 <span class="text-xl sm:text-2xl font-black {{ $headingText }} tabular-nums tracking-tighter" x-text="Math.ceil(Number(rentalFee?.base_price || 0)).toLocaleString()"></span>
 </div>
 </div>

 <!-- Qty & Actions Group -->
 <div class="flex flex-col-reverse items-end gap-3 sm:flex-row sm:items-center sm:gap-4">
 <!-- Actions -->
 <div class="flex items-center gap-1.5">
 <button 
 @click="editCartItem(item)" 
 class="group flex h-9 w-9 sm:h-10 sm:w-10 items-center justify-center rounded-xl bg-white border border-gray-100 text-gray-400 shadow-sm smooth-transition hover:border-emerald-200 hover:bg-emerald-50 hover:text-emerald-600 active:scale-90"
 title="編集">
 <svg class="h-4 w-4 sm:h-5 sm:w-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
 <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
 </svg>
 </button>
 <button 
 @click="removeFromCart(item?.cart_id, item?.product)" 
 class="group flex h-9 w-9 sm:h-10 sm:w-10 items-center justify-center rounded-xl bg-white border border-gray-100 text-red-300 shadow-sm smooth-transition hover:border-red-200 hover:bg-red-50 hover:text-red-600 active:scale-90"
 title="削除">
 <svg class="h-4 w-4 sm:h-5 sm:w-5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
 <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
 </svg>
 </button>
 </div>

 <!-- Qty Selector -->
 <div class="flex items-center gap-1 rounded-xl bg-gray-100/80 border border-gray-200/50 p-0.5 sm:p-1 shadow-inner">
 <button 
 @click="adjustCartQty(item, -1, { autoCorrect: true }).then(() => fetchRentalCalculation())"
 class="flex h-7 w-7 sm:h-8 sm:w-8 items-center justify-center rounded-lg bg-white shadow-sm text-gray-600 smooth-transition hover:text-emerald-600 active:scale-90 disabled:opacity-30"
 :disabled="item.quantity <= 1">
 <svg class="h-3.5 w-3.5 sm:h-4 sm:w-4" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path d="M20 12H4"/></svg>
 </button>

 <input
 @change="item.quantity = Math.max(1, Number(item.quantity || 1)); updateCart(item, { forceReload: true, autoCorrect: true }).then(() => fetchRentalCalculation())"
 class="w-10 sm:w-12 border-0 bg-transparent text-center text-sm font-black {{ $inputText }} focus:ring-0 tabular-nums p-0"
 min="1"
 type="number"
 x-model.number="item.quantity"
 />

 <button 
 @click="adjustCartQty(item, 1, { autoCorrect: true }).then(() => fetchRentalCalculation())"
 class="flex h-7 w-7 sm:h-8 sm:w-8 items-center justify-center rounded-lg bg-white shadow-sm text-gray-600 smooth-transition hover:text-emerald-600 active:scale-90">
 <svg class="h-3.5 w-3.5 sm:h-4 sm:w-4" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path d="M12 4v16m8-8H4"/></svg>
 </button>
 </div>
 </div>
 </div>
 </div>
</div>