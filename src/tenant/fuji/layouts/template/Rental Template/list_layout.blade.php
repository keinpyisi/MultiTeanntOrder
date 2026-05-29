@php
// Use theme system variables instead of parsing
$buttonBgColor = $bgClass ?? 'bg-emerald-600';
$brandText600 = $text['600'] ?? 'text-emerald-600';
$brandBorder200 = $border['200'] ?? 'border-emerald-200';
$brandBorder300 = $border['300'] ?? 'hover:border-emerald-300';
@endphp

<div
 x-data="{
 // ───────────── Price helpers ─────────────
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
 // ensure we have a 1-day tier fallback from default_price
 if (!list.some(t => Number(t?.max_day) === 1)) {
 const dp = Number(p?.default_price ?? 0);
 if (!Number.isNaN(dp) && dp > 0) list.push({ max_day: 1, price: dp, price_type: 'daily' });
 }
 list.sort((a,b) => Number(a.max_day) - Number(b.max_day));
 return list;
 },
 bestDaily(p) {
 const l = this.priceTiers(p);
 const d1 = l.find(x => Number(x.max_day) === 1);
 return d1 ? { label: '日', value: Number(d1.price ?? 0) }
 : { label: '日', value: Number(p?.default_price ?? 0) };
 },
 bestMonthly(p) {
 const l = this.priceTiers(p);
 const m30 = l.find(x => Number(x.max_day) === 30);
 if (m30) return { label: '月', value: Number(m30.price ?? 0) };
 const best = [...l].sort((a,b)=>Number(b.max_day)-Number(a.max_day))[0];
 return best ? { label: `${best.max_day}日`, value: Number(best.price ?? 0) } : { label: '月', value: 0 };
 },

 // ───────────── Group helpers ─────────────
 normalizeGroupIds(src) {
 if (!src) return [];
 const arr = Array.isArray(src) ? src : [src];
 return arr.map(v => {
 if (v && typeof v === 'object') {
 return v.store_group_store_group_id ?? v.store_group?.store_group_id ?? v.store_group_id ?? v.id;
 }
 return v;
 }).filter(Boolean);
 },
 namesFromProductGroups(src) {
 if (!src) return [];
 const arr = Array.isArray(src) ? src : [src];
 return arr.map(v => v?.store_group?.group_name).filter(Boolean);
 },
 allGroupNamesFromProduct(product) {
 const ids = this.normalizeGroupIds(product?.product_categories?.store_groups);
 const fromMap = (ids || [])
 .map(id => this.store_groups?.[String(id)] ?? this.store_groups?.[Number(id)])
 .filter(Boolean);
 return fromMap.length ? fromMap : this.namesFromProductGroups(product?.product_categories?.store_groups);
 },
 belongsToAllGroups(product) {
 const total = Object.keys(this.store_groups || {}).length;
 return total > 0 && this.allGroupNamesFromProduct(product).length === total;
 },

 // ───────────── Dept helpers ─────────────
 normalizeDeptIds(src) {
 if (!src) return [];
 const arr = Array.isArray(src) ? src : [src];
 return arr.map(v => {
 if (v && typeof v === 'object') {
 return v.dept_id ?? v.dept?.dept_id ?? v.id;
 }
 return v;
 }).filter(id => id !== undefined && id !== null);
 },
 namesFromProductDepts(src) {
 if (!src) return [];
 const arr = Array.isArray(src) ? src : [src];
 return arr.map(v => v?.dept?.dept_name || v?.dept_name || v).filter(Boolean);
 },
 allDeptNamesFromProduct(product) {
 const ids = this.normalizeDeptIds(product?.depts);
 const fromMap = (ids || [])
 .map(id => this.depts?.[String(id)] ?? this.depts?.[Number(id)])
 .filter(Boolean);
 return fromMap.length ? fromMap : this.namesFromProductDepts(product?.depts);
 },
 belongsToAllDepts(product) {
 const total = Object.keys(this.depts || {}).length;
 return total > 0 && this.allDeptNamesFromProduct(product).length === total;
 },
 }"
 class="flex flex-col gap-2"
>
 <template x-for="(product, index) in (typeof products !== 'undefined' && Array.isArray(products) ? products : [])" :key="'list-' + (product?.product_id ?? index) + '-' + index">
 <div
 class="grid grid-cols-[1fr,11rem] gap-3 sm:gap-4 rounded-sm bg-white px-4 py-3 shadow-xs transition cursor-pointer"
 x-on:click="openProductDetail(product)"
 >
 <!-- LEFT -->
 <div class="flex items-start gap-3 sm:gap-4">
 <!-- Thumbnail -->
 <div x-data="{ broken:false }"
 class="shrink-0 h-12 w-12 sm:h-14 sm:w-14 rounded-md bg-gray-50 border border-gray-200 overflow-hidden">
 <img
 :src="broken ? '' : (product?.thumbnail_url || '')"
 x-on:error="broken = true"
 x-show="!broken && product?.thumbnail_url"
 class="h-full w-full object-cover" alt=""
 />
 <div x-show="broken || !product?.thumbnail_url"
 class="h-full w-full flex items-center justify-center">
 <div class="h-6 w-5 rounded-sm bg-gray-200"></div>
 </div>
 </div>

 <!-- INFO -->
 <div class="min-w-0 flex-1">
 <div class="flex flex-wrap items-center gap-2 text-[12px] leading-5">
 <!-- Groups -->
 <template x-if="belongsToAllGroups(product)">
 <span class="inline-flex items-center rounded-sm px-2 py-[3px] text-[11px] font-medium text-blue-600 bg-blue-50 border border-blue-200">{{ tenant_trans('list_layout.text_002') }}</span>
 </template>
 <template x-if="!belongsToAllGroups(product)">
 <template x-for="(name, i) in allGroupNamesFromProduct(product).slice(0,2)" :key="`grp-${i}`">
 <span class="inline-flex items-center rounded-full px-2.5 py-[3px] border border-gray-200 bg-gray-100 text-gray-700">
 <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" class="h-3.5 w-3.5 text-gray-500">
 <circle cx="10" cy="10" r="8" fill="currentColor"/>
 </svg>
 <span x-text="name"></span>
 </span>
 </template>
 </template>

 <!-- +N popover for Groups -->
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

 <!-- Divider -->
 <span class="text-gray-300"
 x-show="(belongsToAllGroups(product) || allGroupNamesFromProduct(product).length > 0)
 && (belongsToAllDepts(product) || allDeptNamesFromProduct(product).length > 0)">
 |
 </span>

 <!-- Depts -->
 <template x-if="belongsToAllDepts(product)">
 <span class="inline-flex items-center rounded-sm px-2 py-[3px] text-[11px] font-medium text-gray-700 bg-gray-100 border border-gray-200">{{ tenant_trans('list_layout.text_003') }}</span>
 </template>
 <template x-if="!belongsToAllDepts(product)">
 <template x-for="(name, i) in allDeptNamesFromProduct(product).slice(0,2)" :key="`dept-${i}`">
 <span class="inline-flex items-center rounded-full px-2.5 py-[3px] border border-gray-200 bg-gray-50 text-gray-700">
 <span x-text="name"></span>
 </span>
 </template>
 </template>

 <!-- +N popover for Depts -->
 <template x-if="!belongsToAllDepts(product) && (allDeptNamesFromProduct(product).length - 2) > 0">
 <div class="relative" x-data="{ open:false }" x-id="['dd']">
 <button
 type="button"
 x-on:click.stop="open = !open"
 class="inline-flex items-center rounded-full px-1.5 py-[2px] text-gray-700 bg-gray-100 border border-gray-200 hover:bg-gray-200"
 :aria-expanded="open.toString()"
 :aria-controls="$id('dd')"
 :title="allDeptNamesFromProduct(product).join(', ')"
 x-text="`+${allDeptNamesFromProduct(product).length - 2}`"
 ></button>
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

 <span class="text-gray-400" x-text="product.product_cd"></span>
 </div>

 <!-- Name -->
 <div class="mt-0.5 font-medium text-gray-900 truncate" x-text="product.product_name || ''"></div>

 <!-- Size / Unit -->
 <div class="mt-0.5 text-[12px] sm:text-sm text-gray-600">
 <span>サイズ: </span>
 <span x-text="(product.size ?? '').trim() !== '' ? product.size : ''"></span>
 <span class="mx-2">　</span>
 <span>ロット: </span>
 <span x-text="Number(product?.lots) > 0 ? `${Number(product.lots).toLocaleString('ja-JP')}台` : ''"></span>
 </div>
 </div>

 <!-- RIGHT: prices + ＋ -->
 <div class="flex items-center justify-end gap-2 flex-nowrap">
 <div class="text-right tabular-nums leading-5">
 <!-- each tier is clickable: dispatch tier-updated -->
 <template x-for="(tier, i) in priceTiers(product)" :key="`p-${tier.max_day}-${i}`">
 <button
 type="button"
 class="block w-full text-right text-[12px] hover:underline"
 x-show="i < 4"
 x-on:click.stop="
 $dispatch('tier-updated', {
 item: product,
 tier: { max_day: Number(tier.max_day)||0, price: Number(tier.price)||0 },
 days: Number(tier.max_day)||1
 })
 "
 :title="`この価格帯を適用 (${priceLabel(tier)} / ¥${Number(tier?.price ?? 0).toLocaleString('ja-JP')})`"
 >
 <div class="flex items-baseline justify-end gap-2 whitespace-nowrap">
 <span class="text-[10px] text-gray-400" x-text="priceLabel(tier)"></span>
 <div class="flex items-baseline gap-1">
 <span class="text-[14px] font-black {{ $brandText600 }}"
 x-text="'¥' + Number(tier?.price ?? 0).toLocaleString('ja-JP', { minimumFractionDigits: 0, maximumFractionDigits: 2 })"></span>
 <span class="text-[10px] font-bold text-gray-400/80" x-text="priceDuration(tier)"></span>
 </div>
 </div>
 </button>
 </template>

 <!-- overflow indicator -->
 <div class="text-[11px] text-gray-400"
 x-show="priceTiers(product).length > 4"
 x-text="`ほか+${priceTiers(product).length - 4}`"></div>
 </div>

 {{-- Visibility by permission is controlled client-side (window.UserPermissions) so cached layout HTML works for all users --}}
 <button
 x-show="window.UserPermissions && window.UserPermissions.CREATE_STANDARD_ORDER"
 :class="[
 'shrink-0 self-center flex h-7 w-7 items-center justify-center rounded-md border text-sm transition',
 !product.can_order
 ? 'bg-gray-100 text-gray-400 border-gray-300 cursor-not-allowed opacity-60'
 : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50'
 ]"
 :disabled="!product.can_order"
 x-on:click.stop="if (product.can_order) openProductDetail(product)"
 type="button"
 aria-label="{{ tenant_trans('list_layout.add') }}"
 title="{{ tenant_trans('list_layout.add') }}"
 >
 ＋
 </button>
 </div>
 </div>
 </div>
 </template>
</div>