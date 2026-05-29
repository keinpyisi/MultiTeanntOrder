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
 $accentBgStrong = $bg['600'] ?? 'bg-emerald-600'; // Primary Action
 $accentHoverBgStrong = $bg['700'] ?? 'hover:bg-emerald-700';
 $accentBorder = $border['200'] ?? 'border-emerald-200';
 $focusRing = $theme['focus_ring'] ?? 'focus:ring-emerald-500';
@endphp
<!-- Entire content inside this conditional -->
<template x-if="typeof selectedProduct !== 'undefined' && selectedProduct">
 <div :aria-labelledby="$id('dialog-title')" @click.self="isDetailOpen = false"
 @keydown.escape.window="isDetailOpen = false" aria-modal="true"
 class="fixed inset-0 z-[80] flex items-center justify-center bg-black/50" role="dialog" x-cloak x-cloak
 data-order-product-detail="rental"
 x-effect="detailForm?.item_1; detailForm?.item_2; rentalCalculationResult?.calculated; typeof syncRentalDetailFlatpickrMins === 'function' && syncRentalDetailFlatpickrMins()"
 x-init="
 $nextTick(() => $refs.dialog?.focus());
 if (selectedProduct) {
 // item_* seeded in _getInitialDetailForm only; do not reset on template remount.
 detailForm.quantity = Number(detailForm.quantity ?? 1) || 1;
 (function () {
 const sizes = selectedProduct.sizes;
 if (!sizes || !sizes.length) { detailForm.size = ''; return; }
 const cur = String(detailForm.size ?? '').trim();
 detailForm.size = (cur && sizes.some((s) => s.size === cur)) ? cur : sizes[0].size;
 })();
 if (!isRentalAdminManualCalculate()) {
 calculateRental();
 }
 }
 $nextTick(() => { $nextTick(() => { if (typeof window.initDeferredRentalDetailFlatpickrs === 'function') window.initDeferredRentalDetailFlatpickrs(); if (typeof syncRentalDetailFlatpickrMins === 'function') syncRentalDetailFlatpickrMins({ immediate: true }); }); });
 " x-id="['dialog-title']"
 
 x-show="isDetailOpen" x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0"
 x-transition:enter-end="opacity-100" x-transition:leave="ease-in duration-200"
 x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" x-trap.inert.noscroll="isDetailOpen">
 <div
 @keydown.arrow-left.prevent="if (allImages.length) { previewImageIndex = (previewImageIndex - 1 + allImages.length) % allImages.length; loadingImage = true }"
 @keydown.arrow-right.prevent="if (allImages.length) { previewImageIndex = (previewImageIndex + 1) % allImages.length; loadingImage = true }"
 class="relative mx-auto flex w-full max-w-4xl overflow-hidden rounded-lg bg-white shadow-lg outline-hidden"
 tabindex="-1" x-ref="dialog" x-transition:enter="ease-out duration-300"
 x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
 x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100 scale-100"
 x-transition:leave-end="opacity-0 scale-95">
 <!-- ✖ Close Button -->
 <button @click="isDetailOpen = false; selectedProduct = null"
 class="absolute right-3 top-3 rounded-full bg-gray-100 p-2 text-gray-500 transition hover:bg-gray-200 hover:text-gray-700 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-emerald-400"
 aria-label="Close">
 <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"
 class="h-5 w-5">
 <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
 </svg>
 </button>
 <!-- Left Panel -->
 <div class="flex w-1/2 flex-col items-center justify-center border-r {{ $panelBorder }} bg-gray-50 p-6 text-center">
 <template x-if="allImages.length && previewImageIndex < allImages.length">
 <div class="relative h-64 w-64">
 <div class="absolute inset-0 grid place-items-center bg-white" x-show="loadingImage">
 <svg class="h-8 w-8 animate-spin text-gray-500" fill="none" viewBox="0 0 24 24">
 <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="4" stroke="currentColor">
 </circle>
 <path class="opacity-75" d="M4 12a8 8 0 018-8v8H4z" fill="currentColor"></path>
 </svg>
 </div>
 <img
 :alt="allImages[previewImageIndex]?.type === 'chirashi'
 ? @js(tenant_trans('lang.chirashi_image'))
 : @js(tenant_trans('lang.product_image'))"
 :key="(allImages[previewImageIndex]?.path || allImages[previewImageIndex]?.main_img || allImages[previewImageIndex]?.thumbnail_path || '') + '-' + imageNonce"
 :src="(allImages?.length && allImages[previewImageIndex] && (allImages[previewImageIndex]?.path || allImages[previewImageIndex]?.main_img || allImages[previewImageIndex]?.thumbnail_path)) ? ('/tenant/' + (allImages[previewImageIndex].path || allImages[previewImageIndex].main_img || allImages[previewImageIndex].thumbnail_path) + '?v=' + imageNonce) : '/tenant/no-image.png'"
 @click="openEnlarged()" class="h-64 w-64 cursor-zoom-in rounded-sm border border-gray-200 bg-white object-contain shadow-xs"
 x-on:error="$event.target.src = '/tenant/no-image.png'; loadingImage = false" x-on:load="loadingImage = false" />
 </div>
 </template>
 <div class="mt-6 grid grid-cols-6 gap-2">
 <template :key="img?.path || img?.main_img || img?.thumbnail_path || i" x-for="(img, i) in allImages">
 <button :aria-current="previewImageIndex === i"
 :class="previewImageIndex === i ? 'bg-white {{ $accentBorder }} ring-1 {{ $focusRing }}':'bg-gray-100 hover:bg-gray-200 border-gray-200'"
 @click="selectPreview(i)"
 class="rounded-sm border border-gray-200 px-2 py-2 text-sm focus:outline-hidden focus-visible:ring-2 {{ $focusRing }} focus-visible:ring-offset-2"
 type="button">
 <img
 :alt="img.type === 'chirashi' ? @js(tenant_trans('lang.chirashi_thumbnail')) : @js(tenant_trans('lang.product_image'))"
 :src="'/tenant/' + (img.path || img.main_img || img.thumbnail_path || 'none') + '?dt=' + Date.now()" class="h-12 w-12 rounded-sm border border-gray-200 object-cover"
 loading="lazy" x-on:error="$event.target.src = '/tenant/no-image.png'" />
 </button>
 </template>
 </div>
 </div>
 <!-- Right Panel -->
 <div class="flex max-h-[90vh] w-1/2 flex-col overflow-y-auto p-6">
 <!-- Header -->
 <div class="mb-1 flex items-center justify-between">
 <h2 :id="$id('dialog-title')" class="text-lg font-bold {{ $headingText }}">{{ tenant_trans('lang.product_detail') }}
 </h2>

 <div class="text-xs {{ $mutedText }}" x-data="{
 allIds() {
 return Object.keys(store_groups || {})
 .map((k) => Number(k))
 .filter(Number.isFinite);
 },
 prodIds() {
 const arr = Array.isArray(selectedProduct?.product_categories?.store_groups) ? selectedProduct.product_categories.store_groups : [];
 return arr
 .map(g => Number(g?.store_group_store_group_id ?? g?.store_group_id ?? g))
 .filter(Number.isFinite);
 },
 hasAll() {
 const all = new Set(this.allIds());
 if (!all.size) return false; // avoid false positives before dict loads
 const ids = new Set(this.prodIds());
 for (const id of all) if (!ids.has(id)) return false;
 return ids.size > 0;
 },
 names() {
 if (this.hasAll()) return ['全店舗'];
 const dict = store_groups || {};
 const out = [];
 for (const id of this.prodIds()) {
 const name = dict[id];
 if (name && !out.includes(name)) out.push(name);
 }
 return out.length ? out : ['-'];
 }
 }">

 <!-- 全店舗 -->
 <template x-if="hasAll()">
 <span
 class="inline-flex items-center rounded-full {{ $accentBg }} px-2 py-0.5 ring-1 {{ $accentBorder }}">{{ tenant_trans('detail_layout.text_003') }}</span>
 </template>

 <!-- 個別グループ -->
 <template x-if="!hasAll()">
 <div class="flex flex-wrap gap-1">
 <template x-for="(name, i) in names()" :key="`sg-${i}-${name}`">
 <span class="inline-flex items-center rounded-full bg-gray-100 px-2 py-0.5 ring-1 ring-gray-200"
 x-text="name"></span>
 </template>
 </div>
 </template>
 </div>


 </div>
 <p class="mb-4 text-sm {{ $mutedText }}">{{ tenant_trans('lang.product_detail_desc') }}</p>
 <!-- Title / code -->
 <h3 class="text-xl font-semibold {{ $headingText }}" x-text="selectedProduct?.product_name"></h3>
 <p class="mb-2 {{ $mutedText }}" x-text="selectedProduct?.product_cd"></p>
 <!-- 部門バッジ（全部門 or 個別部門名） -->
 <div class="mt-1 text-xs {{ $mutedText }}" x-data="{
 allIds() {
 return Object.keys(depts || {})
 .map((k) => Number(k))
 .filter(Number.isFinite);
 },
 prodIds() {
 const arr = Array.isArray(selectedProduct?.depts) ? selectedProduct.depts : [];
 return arr
 .map(d => Number(d?.dept_id ?? d?.dept?.dept_id ?? d))
 .filter(Number.isFinite);
 },
 hasAll() {
 const all = new Set(this.allIds());
 if (!all.size) return false;
 const ids = new Set(this.prodIds());
 for (const id of all) if (!ids.has(id)) return false;
 return ids.size > 0;
 },
 names() {
 if (this.hasAll()) return ['全部門'];
 const dict = depts || {};
 const out = [];
 for (const id of this.prodIds()) {
 const name = dict[id];
 if (name && !out.includes(name)) out.push(name);
 }
 return out.length ? out : ['-'];
 }
 }">

 <!-- 全部門 -->
 <template x-if="hasAll()">
 <span
 class="inline-flex items-center rounded-full bg-indigo-50 px-2 py-0.5 ring-1 ring-indigo-200">{{ tenant_trans('detail_layout.text_004') }}</span>
 </template>

 <!-- 個別部門 -->
 <template x-if="!hasAll()">
 <div class="flex flex-wrap gap-1">
 <template x-for="(name, i) in names()" :key="`dept-${i}-${name}`">
 <span class="inline-flex items-center rounded-full bg-gray-100 px-2 py-0.5 ring-1 ring-gray-200"
 x-text="name"></span>
 </template>
 </div>
 </template>
 </div>

 <!-- Prices -->
 <div class="mb-3 space-y-0.5" x-data="{
 priceLabel(maxDay) {
 const n = Number(maxDay);
 if (!Number.isFinite(n)) return '';
 return `${n}日`;
 },
 priceTiers(p) {
 const list = Array.isArray(p?.prices) ? p.prices.slice() : [];
 if (!list.some(t => Number(t?.max_day) === 1)) {
 const dp = Number(p?.default_price ?? 0);
 if (!Number.isNaN(dp) && dp > 0) list.push({ max_day: 1, price: dp });
 }
 list.sort((a,b) => Number(a.max_day) - Number(b.max_day));
 const day1 = list.filter(t => Number(t.max_day) === 1);
 const mon30 = list.filter(t => Number(t.max_day) === 30);
 const rest = list.filter(t => ![1,30].includes(Number(t.max_day)));
 return [...day1, ...mon30, ...rest];
 }
 }">
 <template x-for="tier in priceTiers(selectedProduct)"
 :key="tier?.product_price_id || `d${tier.max_day}-${tier.price}`">
 <p class="{{ $accentText }}">
 <span class="font-bold" x-text="fmtCurrency(tier.price)"></span>
 <span class="ml-1 opacity-80">（
 <span x-text="priceLabel(tier.max_day)"></span>
 ）</span>
 </p>
 </template>
 </div>
 <!-- Info rows (labels left, values right) -->
 <div class="mb-4 space-y-1 text-sm {{ $headingText }}">
 <!-- カテゴリ & サブカテゴリ(動的ループ) -->
 <div class="flex">
 <span class="w-28 shrink-0 {{ $faintText }}">カテゴリ:</span>
 <span class="ml-2"
 x-text="selectedProduct?.product_categories?.category1?.parent_category_name || selectedProduct?.product_categories?.category1?.category_name || '-'"></span>
 </div>
 <div class="space-y-1">
 <template x-for="i in [1,2,3,4,5]" :key="'cat'+i">
 <template x-if="selectedProduct?.product_categories?.['category'+i]?.category_name">
 <div class="flex">
 <span class="w-28 shrink-0 {{ $faintText }}"
 x-text="i === 1 ? 'サブカテゴリ:' : `サブカテゴリ${i-1}:`"></span>
 <span class="ml-2" x-text="selectedProduct.product_categories['category'+i].category_name"></span>
 </div>
 </template>
 </template>
 </div>
 <div class="flex" x-show="selectedProduct?.size"><span class="w-28 shrink-0 {{ $faintText }}">サイズ:</span><span
 class="ml-2" x-text="selectedProduct?.size || '-'"></span></div>
 <div class="flex" x-show="selectedProduct?.lots"><span
 class="w-28 shrink-0 {{ $faintText }}">ロット数:</span><span class="ml-2"
 x-text="(selectedProduct?.lots ?? '') ? (selectedProduct.lots) : '-'"></span></div>
 <div class="flex" x-show="selectedProduct?.shipping_days"><span
 class="w-28 shrink-0 {{ $faintText }}">出荷日数:</span><span class="ml-2"
 x-text="(selectedProduct?.shipping_days ?? '') ? (selectedProduct.shipping_days) : '-'"></span></div>
 <div class="flex"><span class="w-28 shrink-0 {{ $faintText }}">サプライヤー:</span><span class="ml-2"
 x-text="selectedProduct?.supplier?.supplier_name || '-'"></span></div>
 <div class="flex"><span class="w-28 shrink-0 {{ $faintText }}">サプライヤー管理コード:</span><span class="ml-2"
 x-text="selectedProduct?.tenant_define?.item_1 || '-'"></span></div>
 <div>
 <span class="block w-28 {{ $faintText }}">{{ tenant_trans('detail_layout.text_005') }}</span>
 <p class="mt-1 rounded-sm bg-gray-50 p-2 {{ $subtleText }}" x-text="selectedProduct?.description || '-'"></p>
 </div>
 </div>
 <!-- Yellow rental unit notice -->
 <!-- 備考 -->
 <div class="mb-4">
 <span class="block w-28 {{ $faintText }}">{{ tenant_trans('detail_layout.remarks') }}</span>

 <!-- when note exists -->
 <template x-if="((selectedProduct?.note ?? '').toString().trim() !== '')">
 <div
 class="mt-1 relative overflow-hidden rounded-md ring-1 ring-yellow-200 bg-yellow-50 p-3 pl-4 text-sm text-yellow-800">
 <!-- left accent bar -->
 <span
 class="pointer-events-none absolute inset-y-0 left-0 w-1 bg-gradient-to-b from-yellow-400 to-amber-300"></span>
 <p class="whitespace-pre-line" x-text="selectedProduct.note"></p>
 </div>
 </template>

 <!-- fallback when empty -->
 <template x-if="((selectedProduct?.note ?? '').toString().trim() === '')">
 <div class="mt-1 rounded-md border border-dashed border-yellow-200 p-3 bg-yellow-50 text-sm text-yellow-800">
 —</div>
 </template>
 </div>
 {{-- Visibility by permission is controlled client-side (window.UserPermissions) so cached layout HTML works for all users --}}
 <div class="mb-4 grid grid-cols-1 gap-4" x-show="userCanPreviewRentalProductDetail()">
 <!-- Dates + Rental Calculation (now using API values) -->
 <div class="mb-4 grid grid-cols-1 gap-4">
 <div>
 <label class="block text-sm font-medium {{ $headingText }}">{{ tenant_trans('detail_layout.text_007') }}</label>
 <input type="date" lang="{{ str_replace('_', '-', app()->getLocale()) }}" x-model="detailForm.item_1"
 data-rental-detail-start
 @change="debounce(() => { if (!isRentalAdminManualCalculate()) calculateRental(detailForm.item_1); }, 500)"
 :min="detailFormMinStartAfterShortestDelivery()"
 class="mt-1 block w-full rounded-md border-gray-300 shadow-xs {{ $focusRing }} focus:ring-opacity-50" />
 </div>
 <div>
 <label class="block text-sm font-medium {{ $headingText }}">{{ tenant_trans('detail_layout.text_008') }}</label>
 <input type="date" lang="{{ str_replace('_', '-', app()->getLocale()) }}" x-model="detailForm.item_2"
 data-rental-detail-end
 @change="debounce(() => { if (!isRentalAdminManualCalculate()) calculateRental(detailForm.item_1); }, 500)"
 :min="detailFormMinReturnDate()"
 class="mt-1 block w-full rounded-md border-gray-300 shadow-xs {{ $focusRing }} focus:ring-opacity-50" />
 </div>

 <div class="mb-2" x-show="window.UserPermissions && window.UserPermissions.ADMIN">
 <button type="button"
 @click="calculateRental(detailForm.item_1)"
 :disabled="rentalCalculationLoading"
 class="mt-1 w-full rounded-md border {{ $panelBorder }} {{ $surfaceCard }} px-4 py-2 text-sm font-medium {{ $headingText }} shadow-xs {{ $hoverBg }} {{ $focusRing }} focus:ring-opacity-50 disabled:cursor-not-allowed disabled:opacity-50">
 レンタル料を計算
 </button>
 <p class="mt-1 text-xs {{ $mutedText }}">管理者は店舗に紐づかないため、日付・数量を入力してから必要なときのみ計算してください（参考店舗でシミュレーションします）。</p>
 </div>

 <!-- Display applied tier info from API -->
 <template x-if="rentalCalculationResult?.calculated?.rental_fee?.tier">
 <div class="text-xs {{ $mutedText }}">
 適用価格: <span class="font-medium" x-text="fmtCurrency(rentalCalculationResult.calculated.rental_fee.tier.price)"></span> / 日
 （条件: <span x-text="rentalCalculationResult.calculated.rental_fee.tier.max_day + '日以内'"></span>）
 </div>
 </template>

 <!-- Result - now using API calculated values -->
 <template x-if="rentalCalculationResult?.calculated?.rental_fee?.base_price > 0">
 <div class="rounded-md {{ $accentBg }} p-2 text-center text-sm font-semibold {{ $accentText700 }}">
 レンタル日数: <span x-text="rentalCalculationResult.calculated.rental_fee.days"></span>日<br>
 計算されたレンタル料:
 <span x-text="fmtCurrency(rentalCalculationResult.calculated.rental_fee.base_price)"></span>{{ tenant_trans('detail_layout.text_009') }}<span
 x-text="fmtCurrency(rentalCalculationResult.calculated.rental_fee.total_with_tax)"></span>{{ tenant_trans('detail_layout.text_010') }}
 </div>
 </template>
 </div>
 </div>
 <div x-show="userCanPreviewRentalProductDetail()">
 <!-- Size Selection -->
 <template x-if="selectedProduct?.sizes && selectedProduct.sizes.length > 0">
 <div class="mb-4">
 <label class="block text-sm font-medium {{ $headingText }}">サイズ</label>
 <select x-model="detailForm.size" class="mt-1 block w-full rounded-md border-gray-300 shadow-xs {{ $focusRing }} focus:ring-opacity-50">
 <template x-for="s in selectedProduct.sizes" :key="s.product_has_size_id">
 <option :value="s.size" x-text="s.size"></option>
 </template>
 </select>
 </div>
 </template>

 <!-- Quantity -->
 <div>
 <label class="block text-sm font-medium {{ $headingText }}">{{ tenant_trans('detail_layout.quantity') }}</label>
 <div class="mt-1 inline-flex items-center rounded-md border border-gray-300">
 <button type="button" class="px-3 py-2 text-gray-700 hover:bg-gray-100"
 @click="adjustDetailQuantity(-1); debounce(() => { if (!isRentalAdminManualCalculate()) calculateRental(detailForm.item_1); }, 500)">−</button>
 <input type="number" min="1" x-model.number="detailForm.quantity" @change="adjustDetailQuantity(0); debounce(() => { if (!isRentalAdminManualCalculate()) calculateRental(detailForm.item_1); }, 500)"
 class="w-16 border-0 text-center focus:ring-0" />
 <button type="button" class="px-3 py-2 text-gray-700 hover:bg-gray-100"
 @click="adjustDetailQuantity(1); debounce(() => { if (!isRentalAdminManualCalculate()) calculateRental(detailForm.item_1); }, 500)">＋</button>
 </div>
 </div>
 </div>
 <!-- Rental Calculation Result -->
 <template x-if="rentalCalculationResult && rentalCalculationResult.calculated">
 <div class="mt-4 p-3 bg-gray-50 rounded-sm border border-gray-200 text-sm">
 <h4 class="font-bold mb-2 text-gray-700">配送シミュレーション詳細</h4>
 
 <!-- Parameters -->
 <div class="mb-3 border-b border-gray-200 pb-2 text-xs text-gray-600 grid grid-cols-2 gap-x-4 gap-y-1">
 <div>ユーザー店舗: <span x-text="Array.isArray(rentalCalculationResult.calculated.params?.stores) ? rentalCalculationResult.calculated.params.stores.join(', ') : '-'"></span></div>
 <div>申請日: <span x-text="rentalCalculationResult.calculated.application_date ? new Date(rentalCalculationResult.calculated.application_date).toLocaleDateString() : '-'"></span></div>
 <div>本部発注日: <span x-text="rentalCalculationResult.calculated.hq_order_date ? new Date(rentalCalculationResult.calculated.hq_order_date).toLocaleDateString() : '-'"></span></div>
 
 <div>商品のリードタイム: <span x-text="(rentalCalculationResult.calculated.lead_time_days ?? 0) + '日'"></span></div>
 <div>納品曜日: <span x-text="Array.isArray(rentalCalculationResult.calculated.params?.allowed_weekdays) ? rentalCalculationResult.calculated.params.allowed_weekdays.join(', ') : '-'"></span></div>
 
 <div class="col-span-2 mt-1 pt-1 border-t border-dotted border-gray-300">
 <h5 class="font-bold text-gray-700 mb-1">計算結果 (最短)</h5>
 <div class="grid grid-cols-1 gap-1 text-gray-800">
 <div class="flex justify-between">
 <span>最短納期:</span>
 <span class="font-bold text-indigo-700" x-text="rentalCalculationResult.calculated.mv_shortest_delivery ? new Date(rentalCalculationResult.calculated.mv_shortest_delivery).toLocaleDateString() : '-'"></span>
 </div>
 <div class="flex justify-between">
 <span>最短使用開始日:</span>
 <span class="font-bold text-indigo-700" x-text="rentalCalculationResult.calculated.mv_earliest_start ? new Date(rentalCalculationResult.calculated.mv_earliest_start).toLocaleDateString() : '-'"></span>
 </div>
 </div>
 </div>
 </div>

 <!-- Main Results (Now Desired Start) -->
 <div class="mt-3 text-gray-800">
 <div>希望使用開始日: <span x-text="rentalCalculationResult.calculated.params?.desired_start_date ? new Date(rentalCalculationResult.calculated.params.desired_start_date).toLocaleDateString('ja-JP', { year: 'numeric', month: '2-digit', day: '2-digit', weekday: 'short' }) : '未指定'"></span></div>
 <div>予定納期 (希望日から): <span x-text="rentalCalculationResult.calculated.estimated_delivery ? new Date(rentalCalculationResult.calculated.estimated_delivery).toLocaleDateString('ja-JP', { year: 'numeric', month: '2-digit', day: '2-digit', weekday: 'short' }) : '不可'"></span></div>
 </div>
 </div>
 </template>
 
 <!-- Footer -->
 <div class="mt-6 flex justify-end gap-2">
 <button @click="isDetailOpen = false; selectedProduct = null"
 class="rounded-sm border border-gray-200 bg-white px-4 py-2 hover:bg-gray-100 focus:outline-hidden focus-visible:ring-2 {{ $focusRing }} focus-visible:ring-offset-2"
 type="button">
 {{ tenant_trans('lang.close') }}
 </button>
 <button
 x-show="window.UserPermissions && window.UserPermissions.CREATE_STANDARD_ORDER"
 :disabled="isAddingToCart || !rentalCalculationResult" @click="(() => {
 const minStr = rentalCalculationResult?.calculated?.mv_earliest_start;
 if (minStr) {
 const minD = new Date(minStr); minD.setHours(0,0,0,0);
 const d1 = detailForm.item_1 ? new Date(detailForm.item_1) : null;
 if(d1) d1.setHours(0,0,0,0);
 const d2 = detailForm.item_2 ? new Date(detailForm.item_2) : null;
 if(d2) d2.setHours(0,0,0,0);
 
 if ((d1 && d1 < minD) || (d2 && d2 < minD)) {
 const btnColor = window.getComputedStyle($el).backgroundColor;
 window.Swal.fire({
 icon: 'warning',
 title: '日付エラー',
 text: `使用開始日・返却日は最短使用開始日(${minD.toLocaleDateString()})以降を選択してください。`,
 confirmButtonColor: btnColor,
 });
 return;
 }
 }
 detailForm.item_3 = rentalCalculationResult?.calculated?.mv_shortest_delivery ? new Date(rentalCalculationResult.calculated.mv_shortest_delivery).toISOString().slice(0,10) : '';
 detailForm.item_4 = rentalCalculationResult?.calculated?.mv_earliest_start ? new Date(rentalCalculationResult.calculated.mv_earliest_start).toISOString().slice(0,10) : '';
 detailForm.item_5 = rentalCalculationResult?.calculated?.params?.desired_start_date ? new Date(rentalCalculationResult.calculated.params.desired_start_date).toISOString().slice(0,10) : '';
 detailForm.item_6 = rentalCalculationResult?.calculated?.estimated_delivery ? new Date(rentalCalculationResult.calculated.estimated_delivery).toISOString().slice(0,10) : '';
 addDetailToCart();
 })()"
 class="relative flex items-center justify-center rounded-sm {{ $accentBgStrong }} px-4 py-2 text-white {{ $accentHoverBgStrong }} focus:outline-hidden focus-visible:ring-2 {{ $focusRing }} focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
 type="button">
 <svg class="absolute left-4 h-5 w-5 animate-spin text-white" fill="none" viewBox="0 0 24 24"
 x-show="isAddingToCart">
 <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="4" stroke="currentColor"></circle>
 <path class="opacity-75" d="M4 12a8 8 0 018-8v8H4z" fill="currentColor"></path>
 </svg>
 <span
 x-text="isAddingToCart ? '追加中…' : (isProductInCart ? `カートを更新 (現在: ${productQuantityInCart}個)` : 'カートに追加')"></span>
 </button>
 </div>
 </div>
 </div>
 <!-- Enlarged Image Modal -->
 <div :style="isEnlargedModalOpen ? 'display: flex;' : 'display: none;'" @keydown.escape.window="closeEnlarged()"
 class="fixed inset-0 z-[100] flex items-center justify-center bg-black/80 backdrop-blur-md"
 x-transition:enter="ease-out duration-300" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
 x-transition:leave="ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">

 <!-- Toolbar -->
 <div class="absolute right-4 top-4 flex gap-2 z-10">
 <button @click="zoom(-0.5)" class="rounded-sm bg-white/10 p-2 text-white hover:bg-white/20">
 <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
 <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20 12H4" />
 </svg>
 </button>
 <button @click="openEnlarged()" class="rounded-sm bg-white/10 p-2 text-white hover:bg-white/20" title="Reset Zoom">
 <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
 <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
 d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
 </svg>
 </button>
 <button @click="zoom(0.5)" class="rounded-sm bg-white/10 p-2 text-white hover:bg-white/20">
 <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
 <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
 </svg>
 </button>
 <button @click="closeEnlarged()" class="rounded-sm bg-white/10 p-2 text-white hover:bg-red-500/50">
 <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
 <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
 </svg>
 </button>
 </div>

 <!-- Image Area -->
 <div class="h-full w-full overflow-auto flex items-center justify-center p-4" @click.self="closeEnlarged()">
 <!-- Loading Spinner -->
 <div class="absolute inset-0 flex items-center justify-center bg-black/50" x-show="loadingImage">
 <svg class="h-12 w-12 animate-spin text-white" fill="none" viewBox="0 0 24 24">
 <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
 <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
 </svg>
 </div>
 <img
 :src="'/tenant/' + (allImages[previewImageIndex]?.main_img || allImages[previewImageIndex]?.path || 'none') + '?dt=' + (allImages[previewImageIndex]?.dt || imageNonce)"
 :style="`transform: scale(${zoomLevel}); transition: 0.2s ease-out;`"
 x-on:load="loadingImage = false"
 x-on:error="$event.target.src = '/tenant/no-image.png'; loadingImage = false"
 class="max-h-full max-w-full object-contain select-none" />
 </div>
 </div>
 </div>
</template>
