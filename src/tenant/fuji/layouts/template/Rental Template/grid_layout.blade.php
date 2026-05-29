@php
// Use theme system variables instead of parsing
$buttonBgColor = $bgClass ?? 'bg-emerald-600';
$brandText = $text['600'] ?? 'text-emerald-600';
$brandText600 = $text['600'] ?? 'text-emerald-600';
@endphp
<div
 x-data="{
 // ---------- PRICE HELPERS ----------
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
 return list.sort((a,b) => Number(a.max_day) - Number(b.max_day));
 },
 // ---------- NORMALIZERS ----------
 normalizeGroupIds(src) {
 if (!src) return [];
 const arr = Array.isArray(src) ? src : [src];
 return arr.map(v => v?.store_group_store_group_id ?? v?.store_group?.store_group_id ?? v?.store_group_id ?? v?.id)
 .filter(v => v !== undefined && v !== null);
 },
 normalizeDeptIds(src) {
 if (!src) return [];
 const arr = Array.isArray(src) ? src : [src];
 return arr.map(v => v?.dept_id ?? v?.dept?.dept_id ?? v?.id)
 .filter(v => v !== undefined && v !== null);
 },
 namesFromProductGroups(src) {
 const arr = Array.isArray(src) ? src : (src ? [src] : []);
 return arr.map(v => v?.store_group?.group_name).filter(Boolean);
 },
 namesFromProductDepts(src) {
 const arr = Array.isArray(src) ? src : (src ? [src] : []);
 return arr.map(v => v?.dept?.dept_name).filter(Boolean);
 },
 // ---------- SUMMARY HELPERS ----------
 _summaryFromIds(ids, dict, allLabel, max = 3, emptyMeansAll = true, fallbackNames = []) {
 const keys = dict ? Object.keys(dict).map(String) : [];
 const total = keys.length;
 const selected = [...new Set((Array.isArray(ids) ? ids : [ids]).map(v => String(v)).filter(Boolean))];
 if (selected.length === 0) {
 if (!dict || total === 0) return fallbackNames.slice(0, max);
 return emptyMeansAll ? [allLabel] : [];
 }
 if (!dict || total === 0) {
 return fallbackNames.length <= max ? fallbackNames : [...fallbackNames.slice(0, max), `+${fallbackNames.length - max}`];
 }
 const inDict = selected.filter(id => keys.includes(id));
 if (inDict.length === total) return [allLabel];
 const names = inDict.map(id => dict[id] ?? dict[Number(id)]).filter(Boolean);
 return names.length <= max ? names : [...names.slice(0, max), `+${names.length - max}`];
 },
 // ---------- GROUPS / DEPTS wrappers ----------
 allGroupNamesFromProduct(product) {
 const ids = this.normalizeGroupIds(product?.product_categories?.store_groups);
 const fromMap = (ids || [])
 .map(id => this.store_groups?.[String(id)] ?? this.store_groups?.[Number(id)])
 .filter(Boolean);
 if (fromMap.length) return fromMap;
 return this.namesFromProductGroups(product?.product_categories?.store_groups);
 },
 allDeptNamesFromProduct(product) {
 const ids = this.normalizeDeptIds(product?.depts);
 const fromMap = (ids || [])
 .map(id => this.depts?.[String(id)] ?? this.depts?.[Number(id)])
 .filter(Boolean);
 if (fromMap.length) return fromMap;
 return this.namesFromProductDepts(product?.depts);
 },
 belongsToAllGroups(product) {
 const total = Object.keys(this.store_groups || {}).length;
 return total > 0 && this.allGroupNamesFromProduct(product).length === total;
 },
 belongsToAllDepts(product) {
 const total = Object.keys(this.depts || {}).length;
 return total > 0 && this.allDeptNamesFromProduct(product).length === total;
 },
 }"
 class="grid gap-4 grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 xl:grid-cols-5"
 >
 <template x-for="(product, index) in (typeof products !== 'undefined' && Array.isArray(products) ? products : [])" :key="`card-${product?.product_id ?? 'x'}-${index}`">
 <!-- CARD -->
 <div x-on:click="openProductDetail(product)" class="rounded-xl bg-white p-3 shadow-xs transition hover:shadow-md" style="cursor:pointer">
 <!-- 1) HEADER IMAGE -->
 <div class="relative w-full overflow-hidden rounded-lg border border-gray-200 bg-gray-50">
 <div class="h-28 sm:h-32">
 <img :src="product?.thumbnail_url || '/tenant/no-image.png'"
 alt=""
 class="mx-auto h-40 w-full rounded-sm border border-gray-200 bg-gray-50 object-contain"
 loading="lazy"
 x-on:error="$event.target.src = '/tenant/no-image.png'" />
 </div>
 </div>
 <!-- 2) STORE GROUPS + PRODUCT CD + +/- BUTTON -->
 <div class="mt-2 flex items-center justify-between gap-2">
 <div class="min-w-0">
 <div class="flex flex-wrap items-center gap-1 text-[11px] leading-4">
 <!-- 全店舗 (no +N) -->
 <template x-if="belongsToAllGroups(product)">
 <span class="inline-flex items-center rounded-full px-1.5 py-[2px]
 text-blue-600 bg-blue-50 border border-blue-200"
 title="{{ tenant_trans('grid_layout.text_004') }}">{{ tenant_trans('grid_layout.text_002') }}</span>
 </template>
 <!-- Not 全店舗: show up to 2 group names -->
 <template x-if="!belongsToAllGroups(product)">
 <template x-for="(name, i) in allGroupNamesFromProduct(product).slice(0,2)" :key="`g-${i}`">
 <span class="inline-flex items-center rounded-full px-1.5 py-[2px]
 {{ $brandText }} {{ $bg['50'] ?? 'bg-emerald-50' }} {{ $border['200'] ?? 'border-emerald-200' }}"
 :title="name">
 <span x-text="name"></span>
 </span>
 </template>
 </template>
 <!-- +N popover (ONLY if NOT 全店舗) -->
 <template x-if="!belongsToAllGroups(product) && (allGroupNamesFromProduct(product).length - 2) > 0">
 <div class="relative" x-data="{ open:false }" x-id="['gg']">
 <button
 type="button"
 x-on:click.stop="open = !open"
 class="inline-flex items-center rounded-full px-1.5 py-[2px] text-gray-700 bg-gray-100 border border-gray-200 hover:bg-gray-200"
 :aria-expanded="open.toString()"
 :aria-controls="$id('gg')"
 :title="allGroupNamesFromProduct(product).join(', ')"
 x-text="`+${allGroupNamesFromProduct(product).length - 2}`"
 ></button>
 <!-- popover -->
 <div
 x-show="open"
 x-on:click.away="open = false"
 x-on:keydown.escape.prevent.stop="open = false"
 :id="$id('gg')"
 class="absolute z-20 mt-1 w-56 rounded-md border border-gray-200 bg-white p-2 shadow-lg"
 >
 <div class="max-h-48 overflow-auto text-[12px] leading-5 text-gray-700">
 <template x-for="(n, idx) in allGroupNamesFromProduct(product)" :key="`gg-item-${idx}`">
 <div class="truncate" x-text="n"></div>
 </template>
 </div>
 </div>
 </div>
 </template>
 <!-- Product code badge -->
 <span class="rounded-full bg-gray-100 px-2 py-[2px] text-[10px] text-gray-600"
 x-show="product?.product_cd"
 x-text="product.product_cd"></span>
 </div>
 </div>
 {{-- Visibility by permission is controlled client-side (window.UserPermissions) so cached layout HTML works for all users --}}
 <button
 x-show="window.UserPermissions && window.UserPermissions.CREATE_STANDARD_ORDER"
 :class="[
 'ml-2 flex h-8 w-8 items-center justify-center rounded-sm border text-sm transition',
 !product.can_order
 ? 'bg-gray-200 text-gray-400 border-gray-300 cursor-not-allowed opacity-60'
 : (product.added
 ? '{{ $buttonBgColor }} text-white border-transparent hover:opacity-80'
 : 'bg-white {{ $brandText600 }} border-gray-300 hover:opacity-80')
 ]"
 :disabled="!product.can_order"
 x-on:click.stop="if (product.can_order) openProductDetail(product)"
 type="button"
 title="{{ tenant_trans('grid_layout.add') }}"
 aria-label="{{ tenant_trans('grid_layout.add') }}"
 >
 <!-- Icon: (Added ? Check : Cart+Plus) -->
 <template x-if="product.added">
 <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
 <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
 </svg>
 </template>
 <template x-if="!product.added">
 <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
 <path stroke-linecap="round" stroke-linejoin="round"
 d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
 <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3m0 0v3m0-3h3m-3 0H9" />
 </svg>
 </template>
 </button>
 </div>
 <!-- 3) DEPARTMENTS -->
 <!-- 3) DEPARTMENTS (全部門 or list + +N) -->
 <div class="mt-1 text-[11px] text-gray-500 flex flex-wrap items-center gap-1">
 <!-- 全部門 (no +N) -->
 <template x-if="belongsToAllDepts(product)">
 <span class="inline-flex items-center rounded-full px-2 py-[2px] bg-gray-100 border border-gray-200 text-gray-700">{{ tenant_trans('grid_layout.text_003') }}</span>
 </template>
 <!-- Not 全部門: show up to 3 names -->
 <template x-if="!belongsToAllDepts(product)">
 <template x-for="(name, i) in allDeptNamesFromProduct(product).slice(0,3)" :key="`dept-${i}`">
 <span class="mr-1" x-text="name"></span>
 </template>
 </template>
 <!-- +N popover (only if NOT 全部門) -->
 <template x-if="!belongsToAllDepts(product) && (allDeptNamesFromProduct(product).length - 3) > 0">
 <div class="relative" x-data="{ open:false }" x-id="['dd']">
 <button
 type="button"
 x-on:click.stop="open = !open"
 class="inline-flex items-center rounded-full px-1.5 py-[2px] text-gray-700 bg-gray-100 border border-gray-200 hover:bg-gray-200"
 :aria-expanded="open.toString()"
 :aria-controls="$id('dd')"
 :title="allDeptNamesFromProduct(product).join(', ')"
 x-text="`+${allDeptNamesFromProduct(product).length - 3}`"
 ></button>
 <!-- popover -->
 <div
 x-show="open"
 x-on:click.away="open = false"
 x-on:keydown.escape.prevent.stop="open = false"
 :id="$id('dd')"
 class="absolute z-20 mt-1 w-56 rounded-md border border-gray-200 bg-white p-2 shadow-lg"
 >
 <div class="max-h-48 overflow-auto text-[12px] leading-5 text-gray-700">
 <template x-for="(n, idx) in allDeptNamesFromProduct(product)" :key="`dd-item-${idx}`">
 <div class="truncate" x-text="n"></div>
 </template>
 </div>
 </div>
 </div>
 </template>
 </div>
 <!-- 4) NAME -->
 <div class="mt-1 truncate text-sm font-medium text-gray-900" x-text="product?.product_name || ''"></div>
 <!-- 5) SIZE -->
 <div class="mt-1 text-[12px] text-gray-600">
 <span x-text="(product?.size ?? '').trim() !== '' ? product.size : ''"></span>
 </div>
 <!-- 6) LOTS -->
 <div class="mt-0.5 text-[12px] text-gray-600">
 <span>ロット: </span>
 <span x-text="Number(product?.lots) > 0 ? `${Number(product.lots).toLocaleString('ja-JP')}台` : ''"></span>
 </div>
 <!-- 7) PRICES (iterate tiers, brand color) -->
 <div class="mt-2 space-y-0.5 text-[13px]">
  <template x-for="(tier, i) in priceTiers(product)" :key="`p-${tier.max_day}-${i}`">
  <div class="{{ $brandText600 }} flex items-baseline gap-1 whitespace-nowrap overflow-hidden">
  <span class="text-[10px] text-gray-400" x-text="priceLabel(tier)"></span>
  <div class="flex items-baseline gap-0.5">
  <span class="font-black"
  x-text="'¥' + Number(tier.price ?? 0).toLocaleString('ja-JP', { minimumFractionDigits: 0, maximumFractionDigits: 2 })"></span>
  <span class="text-[10px] text-gray-400/80" x-text="priceDuration(tier)"></span>
  </div>
  </div>
  </template>
 <template x-if="!priceTiers(product).length">
 <div class="text-gray-400">価格情報: —</div>
 </template>
 </div>
 </div>
 </template>
</div>