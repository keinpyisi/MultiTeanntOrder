@php
 $isDark = $theme['is_dark'] ?? false;
 $hue = $neutralHue ?? 'slate';
 $headingText = $neutral['textStrong'] ?? 'text-gray-900';
 $subtleText = $neutral['textSubtle'] ?? 'text-gray-600';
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
 $accentText700 = $text['700'] ?? 'text-emerald-700'; // For darker text
 $accentBg = $bg['50'] ?? 'bg-emerald-50';
 $accentBorder = $border['200'] ?? 'border-emerald-200';
 $focusRing = $theme['focus_ring'] ?? 'focus:ring-emerald-500';
@endphp
<div
 class="flex items-start justify-between gap-3 px-3 py-4"
 x-data="{
 /* ---- tiers (display only; amounts use calculate-rental API like cart_detail) ---- */
 priceTiers(p){
 const list = Array.isArray(p?.prices) ? p.prices.slice() : [];
 let tiers = list
 .map(t => ({ max_day: Number(t?.max_day)||0, price: Number(t?.price)||0 }))
 .filter(t => t.max_day > 0);

 const dp = Number(p?.default_price);
 const dpm = Number(p?.default_price_max_day);
 if (Number.isFinite(dp) && Number.isFinite(dpm) && dpm > 0 &&
 !tiers.some(t => t.max_day === dpm)) {
 tiers.push({ max_day: dpm, price: dp });
 }
 return tiers.sort((a,b) => a.max_day - b.max_day);
 },

 cartStart(it){
 return it?.tenant_define?.item_1 ?? it?.item_1 ?? it?.cart?.item_1 ?? '';
 },
 cartEnd(it){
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

 async fetchRentalCalculation(){
 this.ensureTenantDefine();
 const productId = this.item?.product?.product_id;
 const quantity = Math.max(1, Number(this.item?.quantity || 1));
 const startDate = this.cartStart(this.item);
 const endDate = this.cartEnd(this.item);

 if (!productId || !startDate || !endDate) {
 this.rentalFee = null;
 this.$dispatch('tier-updated', { item: this.item, rental_fee: null });
 return;
 }

 const tenantName = window.tenant?.tenant_name || window.location.pathname.split('/')[2] || 'default';
 try {
 const response = await window.axios.post(`/api/backend/${tenantName}/calculate-rental`, {
 product_id: productId,
 quantity: quantity,
 start_date: startDate,
 end_date: endDate,
 });
 const body = response.data?.data;
 const rf = body?.calculated?.rental_fee;
 if (body?.success && rf && Number.isFinite(Number(rf.base_price))) {
 this.rentalFee = rf;
 this.$dispatch('tier-updated', {
 item: this.item,
 rental_fee: {
 base_price: Number(rf.base_price),
 days: Number(rf.days) || 0,
 base_price_per_unit: Number(rf.base_price_per_unit) || 0,
 },
 });
 } else {
 this.rentalFee = null;
 this.$dispatch('tier-updated', { item: this.item, rental_fee: null });
 }
 } catch (e) {
 console.error('Rental calculation failed:', e);
 this.rentalFee = null;
 this.$dispatch('tier-updated', { item: this.item, rental_fee: null });
 }
 },

 modalAvgDailyUnit(){
 const rf = this.rentalFee;
 if (!rf || !this.item) return 0;
 const d = Number(rf.days) || 0;
 const q = Math.max(1, Number(this.item.quantity || 1));
 const bp = Number(rf.base_price) || 0;
 if (d <= 0 || bp <= 0) return 0;
 return Math.round(bp / d / q);
 },

 priceLabel(max){
 return max === 1 ? '1日' : `${max}日`;
 },

 /* ---- groups / depts helpers ---- */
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
 fetchRentalCalculation();
 $watch(() => item?.tenant_define?.item_1, () => fetchRentalCalculation());
 $watch(() => item?.tenant_define?.item_2, () => fetchRentalCalculation());
 $watch(() => item?.quantity, () => fetchRentalCalculation());
 "
>
 <!-- Left: image & info -->
 <div class="flex items-start gap-3">
 <img
 :src="item?.product?.images?.[0]?.image?.thumbnail_path
 ? ('/tenant/' + item.product.images[0].image.thumbnail_path + '?dt=' + Date.now())
 : '/tenant/no-image.png'"
 alt=""
 class="h-12 w-12 rounded-sm border border-gray-200 object-cover {{ $inputBorder }} {{ $inputBg }}"
 x-on:error="$event.target.src = '/tenant/no-image.png'"
 />

 <div class="min-w-0">
 <div class="mb-0.5 flex flex-wrap items-center gap-2 text-[11px] leading-4">
 <template x-if="belongsAllGroups(item.product)">
 <span class="inline-flex items-center rounded-sm px-1.5 py-[2px] {{ $accentText }} {{ $accentBg }} border {{ $accentBorder }}">{{ tenant_trans('cart_modal_layout.text_001') }}</span>
 </template>
 <template x-if="!belongsAllGroups(item.product)">
 <div class="flex flex-wrap items-center gap-1">
 <template x-for="(name, i) in allGroupNames(item.product).slice(0,2)" :key="`g-${i}`">
 <span class="inline-flex items-center rounded-sm px-1.5 py-[2px] {{ $accentText700 }} {{ $accentBg }} border {{ $accentBorder }}" x-text="name"></span>
 </template>
 <span class="{{ $faintText }}" x-show="allGroupNames(item.product).length>2" x-text="`+${allGroupNames(item.product).length-2}`"></span>
 </div>
 </template>

 <span class="{{ $mutedText }}" x-text="item?.product?.product_cd || ''"></span>
 </div>

 <div class="text-sm font-medium {{ $headingText }} truncate" x-text="item?.product?.product_name || '---'"></div>

 <div class="text-xs {{ $mutedText }}">
 <template x-if="belongsAllDepts(item.product)">
 <span>{{ tenant_trans('cart_modal_layout.text_002') }}</span>
 </template>
 <template x-if="!belongsAllDepts(item.product)">
 <span>
 <template x-for="(n,i) in allDeptNames(item.product).slice(0,3)" :key="`d-${i}`">
 <span class="after:content-['／'] last:after:content-['']" x-text="n"></span>
 </template>
 <span x-show="allDeptNames(item.product).length>3" x-text="` +${allDeptNames(item.product).length-3}`"></span>
 </span>
 </template>
 </div>

 <div class="text-xs {{ $mutedText }}" x-text="item?.product?.size || ''"></div>

 <!-- PRICES (iterate all tiers) -->
 <div class="mt-0.5 space-y-0.5 text-xs leading-5">
 <template x-for="(tier, i) in priceTiers(item.product)" :key="`p-${tier.max_day}-${i}`">
 <div>
 <span class="{{ $mutedText }}" x-text="priceLabel(tier.max_day) + '額:'"></span>
 <span class="ml-1 font-semibold {{ $accentText }}" x-text="`¥${Number(tier.price||0).toLocaleString('ja-JP')}`"></span>
 </div>
 </template>
 </div>

 <!-- ✅ Subtotal: same API as cart_detail (DeliveryCalculationTrait::calculateRentalFee) -->
 <template x-if="rentalFee && Number(rentalFee.base_price) > 0">
 <div class="mt-1 space-y-0.5 text-[12px] font-medium {{ $accentText700 }}">
 <div class="whitespace-nowrap">
 単価: ¥<span x-text="(modalAvgDailyUnit() || 0).toLocaleString('ja-JP')"></span>
 <span class="text-[11px] font-normal {{ $mutedText }}">（平均日額）</span>
 </div>
 <div class="whitespace-nowrap text-xs font-normal {{ $mutedText }}">
 <span x-text="rentalFee.days"></span>日 × {{ tenant_trans('cart_detail_layout.quantity') }}: <span x-text="item?.quantity ?? 1"></span>
 </div>
 <div>
 小計:
 <span x-text="`¥${Number(rentalFee.base_price).toLocaleString('ja-JP')}`"></span>
 </div>
 </div>
 </template>

 <div class="text-xs {{ $mutedText }}">
 ロット数:
 <span x-text="Number(item?.product?.lots)>0 ? (`${Number(item.product.lots).toLocaleString('ja-JP')}台`) : '1台'"></span>
 </div>
 </div>
 </div>

 <!-- Right: qty / edit / remove -->
 <div class="flex items-center gap-1">
 <button @click="adjustCartQty(item, -1, { autoCorrect: true }).then(() => fetchRentalCalculation())"
 class="{{ $inputBorder }} {{ $surfaceCard }} {{ $subtleText }} {{ $hoverBg }} rounded-sm border border-gray-200 px-2 py-1 text-sm transition-colors"
 type="button">−</button>

 <input
 @change="item.quantity = Math.max(1, Number(item.quantity || 1)); updateCart(item, { forceReload: true, autoCorrect: true }).then(() => fetchRentalCalculation())"
 class="{{ $focusRing }} {{ $inputBg }} {{ $inputText }} {{ $inputBorder }} w-16 rounded-sm border border-gray-200 px-2 py-1 text-center text-base focus:outline-hidden focus:ring-2"
 min="1"
 type="number"
 x-model.number="item.quantity"
 />

 <button @click="adjustCartQty(item, 1, { autoCorrect: true }).then(() => fetchRentalCalculation())"
 class="{{ $inputBorder }} {{ $surfaceCard }} {{ $subtleText }} {{ $hoverBg }} rounded-sm border border-gray-200 px-2 py-1 text-sm transition-colors"
 type="button">＋</button>

 <button @click="editCartItem(item)" aria-label="Edit item"
 class="{{ $focusRing }} {{ $subtleText }} hover:{{ $headingText }} ml-2 rounded-sm bg-transparent px-2 py-1 transition-colors focus:outline-hidden"
 title="Edit" type="button">
 <svg aria-hidden="true" class="h-5 w-5" fill="none" stroke-width="1.5" stroke="currentColor" viewBox="0 0 24 24">
 <path d="M21.28 6.4 11.74 15.94c-.95.95-3.77 1.39-4.4.76-.63-.63-.2-3.45.75-4.4L17.64 2.75c.236-.257.521-.464.838-.607.318-.144.661-.221 1.01-.228.348-.007.694.055 1.017.186.323.13.616.325.862.572.246.247.44.541.57.865.13.324.193.671.185 1.02-.008.348-.086.691-.23 1.008-.145.318-.352.602-.61.837Z" />
 <path d="M11 4H6a4 4 0 0 0-4 4v10a4 4 0 0 0 4 4h11c2.21 0 3-1.8 3-3v-5" />
 </svg>
 </button>

 <button @click="removeFromCart(item?.cart_id, item?.product)" aria-label="Remove item"
 class="{{ $focusRing }} ml-1 rounded-sm px-2 py-1 text-red-500 transition-colors hover:text-red-700 focus:outline-hidden"
 title="Remove" type="button">
 <svg aria-hidden="true" class="h-5 w-5" fill="none" stroke-width="2" stroke="currentColor" viewBox="0 0 24 24">
 <path d="M6 18L18 6M6 6l12 12" stroke-linecap="round" stroke-linejoin="round" />
 </svg>
 </button>
 </div>
</div>
