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

<style>
.glass-card {
  background: rgba(255, 255, 255, 0.7);
  backdrop-filter: blur(10px);
  -webkit-backdrop-filter: blur(10px);
  border: 1px solid rgba(255, 255, 255, 0.3);
}

.premium-shadow {
  box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.05), 0 8px 10px -6px rgba(0, 0, 0, 0.05);
}

.image-switch-enter {
  opacity: 0;
  transform: scale(0.95);
}
.image-switch-enter-active {
  transition: all 0.3s ease-out;
  opacity: 1;
  transform: scale(1);
}
</style>

<template x-teleport="body">
<!-- Entire content inside this conditional -->
<template x-if="typeof selectedProduct !== 'undefined' && selectedProduct && (selectedProduct.is_rental || selectedProduct.rental || selectedProduct.rental_rule || (selectedProduct.prices && selectedProduct.prices.length > 0) || (selectedProduct.tenant_define && selectedProduct.tenant_define.item_1 && selectedProduct.tenant_define.item_2))">
 <div :aria-labelledby="$id('dialog-title')"
 @keydown.escape.window="handleRentalDetailEscape($event)" aria-modal="true"
 class="fixed inset-0 z-[12200] flex items-center justify-center bg-black/50 backdrop-blur-sm" role="dialog" x-cloak
 data-order-product-detail="rental"
 x-effect="if (isDetailOpen) { $nextTick(() => $refs.dialog?.focus()); }
  if (!isDetailOpen) return;
  void detailForm?.item_1;
  void detailForm?.item_2;
  void rentalCalculationResult?.calculated;
  typeof syncRentalDetailFlatpickrMins === 'function' && syncRentalDetailFlatpickrMins();" 
 x-init="
  $nextTick(() => $refs.dialog?.focus());
  const bootstrapDetail = () => {
    if (!selectedProduct || isRentalAdminManualCalculate()) return;
    let attempts = 0;
    const run = async () => {
      attempts++;
      await calculateRental();
      const hasResult = !!(rentalCalculationResult?.calculated);
      if (!hasResult && attempts < 8) {
        setTimeout(run, 250);
      }
    };
    setTimeout(run, 50);
  };
  if (selectedProduct) {
    detailForm.quantity = Number(detailForm.quantity ?? 1) || 1;
    (function () {
      const isFuji = (window.tenant?.tenant_name || '').toLowerCase() === 'fuji';
      const fujiSizes = isFuji && selectedProduct.tenant_define?.item_1
        ? (typeof selectedProduct.tenant_define.item_1 === 'string' ? selectedProduct.tenant_define.item_1.split(',').map(s => s.trim()) : selectedProduct.tenant_define.item_1)
        : null;

      if (fujiSizes && fujiSizes.length > 0) {
        const curCode = String(detailForm.item_7 ?? '').trim();
        const idx = (curCode && fujiSizes.indexOf(curCode) !== -1) ? fujiSizes.indexOf(curCode) : 0;
        detailForm.item_7 = fujiSizes[idx];
        detailForm.size = selectedProduct.sizes?.[idx]?.size || detailForm.item_7;
        return;
      }

      const sizes = selectedProduct.sizes;
      if (!sizes || !sizes.length) { detailForm.size = ''; return; }
      const cur = String(detailForm.size ?? '').trim();
      detailForm.size = (cur && sizes.some((s) => s.size === cur)) ? cur : sizes[0].size;
    })();
    bootstrapDetail();
  }
  $watch('selectedProduct', () => bootstrapDetail());
  $watch('isDetailOpen', (val) => { if (val) bootstrapDetail(); });
  $nextTick(() => { $nextTick(() => { if (typeof window.initDeferredRentalDetailFlatpickrs === 'function') window.initDeferredRentalDetailFlatpickrs(); if (typeof syncRentalDetailFlatpickrMins === 'function') syncRentalDetailFlatpickrMins({ immediate: true }); }); });
  "
 x-id="['dialog-title']"
 x-show="isDetailOpen"
 x-transition:enter-end="opacity-100" x-transition:enter-start="opacity-0" x-transition:enter="ease-out duration-300"
 x-transition:leave-end="opacity-0" x-transition:leave-start="opacity-100" x-transition:leave="ease-in duration-200"
 x-trap.inert.noscroll="isDetailOpen">
  <div
    @keydown.arrow-left.prevent="if (allImages.length) { previewImageIndex = (previewImageIndex - 1 + allImages.length) % allImages.length; loadingImage = true }"
    @keydown.arrow-right.prevent="if (allImages.length) { previewImageIndex = (previewImageIndex + 1) % allImages.length; loadingImage = true }"
    class="relative mx-auto flex h-[100dvh] w-full flex-col overflow-hidden bg-white shadow-2xl outline-hidden tablet:h-auto tablet:max-h-[90vh] tablet:max-w-4xl tablet:flex-row tablet:rounded-3xl"
    tabindex="-1" x-ref="dialog" x-transition:enter-end="opacity-100 scale-100"
 x-transition:enter-start="opacity-0 scale-95" x-transition:enter="ease-out duration-300"
 x-transition:leave-end="opacity-0 scale-95" x-transition:leave-start="opacity-100 scale-100"
 x-transition:leave="ease-in duration-200">
  <!-- ✖ Close Button -->
  <button type="button" @click.stop="closeProductDetail()"
    class="absolute right-4 top-4 z-30 flex h-10 w-10 items-center justify-center rounded-full glass-card text-gray-500 transition-all hover:scale-110 hover:bg-white hover:text-gray-900 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-emerald-400 premium-shadow"
    aria-label="Close">
    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"
      class="h-5 w-5">
      <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
    </svg>
  </button>
  <!-- Left Panel: Images -->
  <div class="relative flex w-full tablet:w-1/2 max-h-[40vh] tablet:max-h-none flex-col shrink-0 items-center justify-center border-r {{ $panelBorder }} bg-gray-50 p-6 text-center">
    <template x-if="allImages.length && previewImageIndex < allImages.length">
      <div class="group/img relative h-64 w-64">
        <div class="absolute inset-0 z-10 grid place-items-center bg-white/80 backdrop-blur-xs rounded-2xl" x-show="loadingImage">
          <svg class="h-8 w-8 animate-spin text-emerald-500" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="4" stroke="currentColor"></circle>
            <path class="opacity-75" d="M4 12a8 8 0 018-8v8H4z" fill="currentColor"></path>
          </svg>
        </div>
        <img
          :alt="allImages[previewImageIndex]?.type === 'chirashi' ? @js(tenant_trans('lang.chirashi_image')) : @js(tenant_trans('lang.product_image'))"
          :key="(allImages[previewImageIndex]?.path || allImages[previewImageIndex]?.main_img || allImages[previewImageIndex]?.thumbnail_path || '') + '-' + imageNonce"
          :src="(allImages?.length && allImages[previewImageIndex] && (allImages[previewImageIndex]?.path || allImages[previewImageIndex]?.main_img || allImages[previewImageIndex]?.thumbnail_path)) ? ('/tenant/' + (allImages[previewImageIndex].path || allImages[previewImageIndex].main_img || allImages[previewImageIndex].thumbnail_path) + '?v=' + imageNonce) : '/tenant/no-image.png'"
          @click="openEnlarged()" 
          class="h-full w-full cursor-zoom-in rounded-2xl border border-gray-100 bg-white object-contain shadow-2xl transition-transform duration-500 group-hover/img:scale-[1.02]"
          x-on:error="$event.target.src = '/tenant/no-image.png'; loadingImage = false" x-on:load="loadingImage = false" />
        
        <!-- Zoom Indicator -->
        <div class="absolute bottom-4 right-4 rounded-full glass-card p-2 text-gray-400 opacity-0 transition-opacity group-hover/img:opacity-100">
          <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v3m0 0v3m0-3h3m-3 0H7" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"/></svg>
        </div>
      </div>
    </template>

 <div class="mt-6 grid grid-cols-6 gap-2">
 <template :key="img?.path || img?.main_img || img?.thumbnail_path || i" x-for="(img, i) in allImages">
 {{-- prettier-ignore-start --}}
 <button
 :aria-current="previewImageIndex === i" 
 :class="previewImageIndex === i ? 'bg-white {{ $accentBorder }} ring-1 {{ $focusRing }}':'bg-gray-100 hover:bg-gray-200 border-gray-200'"
 @click="selectPreview(i)"
 class="rounded-sm border border-gray-200 px-2 py-2 text-sm focus:outline-hidden focus-visible:ring-2 {{ $focusRing }} focus-visible:ring-offset-2"
 type="button">
 <img
 :alt="img.type === 'chirashi' ?
 @js(tenant_trans('lang.chirashi_thumbnail')):
 @js(tenant_trans('lang.product_image'))"
 :src="'/tenant/' + (img.path || img.main_img || img.thumbnail_path || 'none') +
 '?dt=' + (img?.dt || Date.now())" class="h-12 w-12 rounded-sm border border-gray-200 object-cover" loading="lazy" x-on:error="$event.target.src = '/tenant/no-image.png'"/>
 </button>
 {{-- prettier-ignore-end --}}
 </template>
 </div>
 </div>

 <!-- Right Panel -->
  <div class="relative flex-1 flex flex-col min-h-0 overflow-y-auto p-6 w-full tablet:w-1/2">
 {{-- prettier-ignore-start --}}
 <h2 :id="$id('dialog-title')" class="mb-1 text-lg font-bold {{ $headingText }}"> {{ tenant_trans('lang.product_detail') }} </h2>
 {{-- prettier-ignore-end --}}
 <p class="mb-4 text-sm {{ $mutedText }}">{{ tenant_trans('lang.product_detail_desc') }}</p>

 <!-- Cart Status Badge -->
 <div class="mb-4" x-cloak x-show="isProductInCart">
 <div class="inline-flex items-center gap-2 rounded-lg border {{ $accentBorder }} {{ $accentBg }} px-3 py-2 transition-all duration-300" :class="isAddingToCart ? 'cart-pulse' : ''">
 <svg class="h-5 w-5 {{ $accentText }}" fill="none" stroke-width="2" stroke="currentColor" viewBox="0 0 24 24">
 <path d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z" stroke-linecap="round" stroke-linejoin="round"></path>
 </svg>
 <span class="text-sm font-medium {{ $accentText700 }}">
 カート内: <span class="font-bold" x-text="productQuantityInCart"></span>{{ tenant_trans('detail_layout.text_001') }}</span>
 </div>
 </div>

 <div class="space-y-2 border-b {{ $panelBorder }} pb-4 text-sm {{ $headingText }}">
 <template x-if="selectedProduct?.chirashi_id">
 <p>
 <strong>{{ tenant_trans('lang.chirashi_id') }}:</strong>
 <span x-text="selectedProduct?.chirashi_id || ''"></span>
 </p>
 </template>

 <div class="flex items-start justify-between gap-4">
  <div class="min-w-0 flex-1">
    <h3 class="text-2xl font-black {{ $headingText }} tracking-tight mb-1" x-text="selectedProduct?.product_name"></h3>
    <p class="text-sm font-black text-gray-400 tracking-wider" x-text="selectedProduct?.product_cd"></p>
  </div>
  
  <!-- Status Badge -->
  <div class="shrink-0">
    <template x-if="selectedProduct?.status?.product_status">
      <span class="inline-flex items-center rounded-xl bg-emerald-50 px-3 py-1.5 text-xs font-black text-emerald-700 ring-1 ring-emerald-200/50 shadow-sm"
        x-text="selectedProduct.status.product_status"></span>
    </template>
  </div>
 </div>

 <!-- Prices Tiers -->
 <div class="mb-6 space-y-2 mt-6" x-data="{
   fullPriceLabel(tier) {
     const type = tier?.price_type;
     if (type === 'monthly') return '月額料金';
     if (type === 'flat') return '一律料金';
     if (type === 'daily') return '日額料金';
     if (type === 'sale') return '販売価格';
     return '料金';
   },
   priceDurationLabel(tier) {
     const type = tier?.price_type;
     const n = Number(tier?.max_day);
     if (type === 'monthly') return ` / ${n}日`;
     if (type === 'flat') return ` / ~${n}日`;
     if (type === 'daily') return ` / ${n}日`;
     return '';
   },
   priceTiers(p) {
     const list = Array.isArray(p?.prices) ? p.prices.slice() : [];
     if (!list.some(t => Number(t?.max_day) === 1)) {
       const dp = Number(p?.default_price ?? 0);
       if (!Number.isNaN(dp) && dp > 0) list.push({ max_day: 1, price: dp, price_type: 'daily' });
     }
     list.sort((a,b) => Number(a.max_day) - Number(b.max_day));
     return list;
   }
 }">
   <template x-for="tier in priceTiers(selectedProduct)" :key="tier?.product_price_id || `d${tier.max_day}-${tier.price}`">
     <div class="flex items-baseline">
       <span class="w-24 shrink-0 font-bold" x-text="fullPriceLabel(tier)"></span>
       <div class="flex items-baseline ml-1">
         <span class="text-lg font-black {{ $accentText }}" x-text="fmtCurrency(tier.price, true)"></span>
         <span class="ml-1 text-sm font-bold text-gray-400" x-text="priceDurationLabel(tier)"></span>
       </div>
     </div>
   </template>
 </div>

 <div class="mt-2 space-y-1">
 <p x-show="selectedProduct?.size">
 <strong>{{ tenant_trans('lang.size') }}:</strong>
 <span x-text="selectedProduct?.size || ''"></span>
 </p>
 <p x-show="selectedProduct?.lots">
 <strong>ロット数:</strong>
 <span x-text="selectedProduct?.lots || ''"></span>
 </p>
 <p x-show="selectedProduct?.shipping_days">
 <strong>{{ tenant_trans('lang.shipping_days') }}:</strong>
 <span x-text="selectedProduct?.shipping_days || ''"></span>
 </p>
 </div>
 <p><strong>{{ tenant_trans('lang.material') }}:</strong>
 <span x-text="selectedProduct?.material || ''"></span>
 </p>

 <p><strong>{{ tenant_trans('lang.category') }}:</strong>
 <template :key="i" x-for="(key, i) in [1,2,3,4,5]">
 <span class="mr-2"
 x-text="selectedProduct?.product_categories?.['category' + key]?.category_name || ''"></span>
 </template>
 </p>

 <p><strong>{{ tenant_trans('lang.supplier') }}:</strong>
 <span x-text="selectedProduct?.supplier?.supplier_name || ''"></span>
 </p>

 <p><strong>{{ tenant_trans('lang.created_at') }}:</strong>
 <span x-text="selectedProduct?.created_at || ''"></span>
 </p>
 <p><strong>{{ tenant_trans('lang.updated_at') }}:</strong>
 <span x-text="selectedProduct?.updated_at || ''"></span>
 </p>
 </div>

 <!-- Description -->
 <div class="mt-4 border-b {{ $panelBorder }} pb-4">
 <p class="text-sm font-semibold {{ $headingText }}">{{ tenant_trans('lang.product_description') }}</p>
 <p class="mt-1 rounded-sm bg-gray-50 p-2 text-sm {{ $subtleText }}">
 <span x-text="selectedProduct?.description || ''"></span>
 </p>
 </div>

 <!-- Remarks -->
 <div class="mt-4 border-b {{ $panelBorder }} pb-4" x-show="selectedProduct?.note">
  <p class="text-sm font-semibold {{ $headingText }}">{{ tenant_trans('detail_layout.remarks') }}</p>
  <div class="mt-1 relative overflow-hidden rounded-md ring-1 ring-yellow-200 bg-yellow-50 p-3 pl-4 text-sm text-yellow-800">
    <span class="pointer-events-none absolute inset-y-0 left-0 w-1 bg-gradient-to-b from-yellow-400 to-amber-300"></span>
    <p class="whitespace-pre-line" x-text="selectedProduct?.note"></p>
  </div>
 </div>

 <!-- Departments -->
 <div class="mt-4 border-b {{ $panelBorder }} pb-4" x-show="(safeDepts?.length ?? 0) > 0">
 <p class="mb-2 text-sm font-semibold {{ $headingText }}">{{ tenant_trans('lang.department') }}</p>
 <ul class="list-disc space-y-1 pl-5 text-sm {{ $subtleText }}">
 <template :key="(deptItem?.dept?.dept_id ?? deptItem?.dept_id ?? 'noid') + '-' + i"
 x-for="(deptItem, i) in uniqueDepts">
 <li x-text="deptItem?.dept?.dept_name ?? deptItem?.dept_name ?? ''"></li>
 </template>
 </ul>
 </div>

 <!-- Store Groups -->
 <div class="mt-4 border-b {{ $panelBorder }} pb-4" x-show="selectedProduct?.product_categories?.store_groups?.length">
 <p class="mb-2 text-sm font-semibold {{ $headingText }}">{{ tenant_trans('lang.store_groups') }}</p>
 <ul class="space-y-2 pl-5 text-sm {{ $subtleText }}">
 <template :key="groupItem?.store_group?.store_group_id || i"
 x-for="(groupItem, i) in selectedProduct.product_categories.store_groups">
 <li>
 <span class="block font-semibold {{ $headingText }}" x-text="groupItem.store_group?.group_name || ''"></span>
 </li>
 </template>
 </ul>
 </div>

 <!-- Rental Inputs -->
 <div class="mt-6 space-y-4" x-show="userCanPreviewRentalProductDetail()">
    <!-- Size Selection -->
    <!-- Size Selection -->
    <template x-if="(selectedProduct?.sizes && selectedProduct.sizes.length > 0) || ((window.tenant?.tenant_name || '').toLowerCase() === 'fuji' && selectedProduct?.tenant_define?.item_1)">
      <div>
        <label class="block text-sm font-black {{ $headingText }} mb-2">サイズ・サプライヤー管理コード</label>
        <select x-model="detailForm.item_7" 
                @change="const fujiSizes = (typeof selectedProduct.tenant_define.item_1 === 'string' ? selectedProduct.tenant_define.item_1.split(',') : selectedProduct.tenant_define.item_1).map(s=>s.trim()); const idx = fujiSizes.indexOf(detailForm.item_7); detailForm.size = selectedProduct.sizes?.[idx]?.size || detailForm.item_7;"
                class="mt-1 block w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm font-bold shadow-sm transition-all focus:border-emerald-500 focus:bg-white focus:ring-4 focus:ring-emerald-500/10 outline-hidden">
          <template x-if="(window.tenant?.tenant_name || '').toLowerCase() === 'fuji' && selectedProduct?.tenant_define?.item_1">
            <template x-for="(s, i) in (typeof selectedProduct.tenant_define.item_1 === 'string' ? selectedProduct.tenant_define.item_1.split(',') : selectedProduct.tenant_define.item_1)" :key="s">
              <option :value="s.trim()" x-text="(selectedProduct.sizes?.[i]?.size ? selectedProduct.sizes[i].size + ' ' : '') + '(管理コード: ' + s.trim() + ')'"></option>
            </template>
          </template>
          <template x-if="!((window.tenant?.tenant_name || '').toLowerCase() === 'fuji' && selectedProduct?.tenant_define?.item_1)">
            <template x-for="s in selectedProduct.sizes" :key="s.product_has_size_id">
              <option :value="s.size" x-text="s.size"></option>
            </template>
          </template>
        </select>
      </div>
    </template>

    <div class="grid grid-cols-2 gap-4">
      <div>
        <label class="block text-sm font-black {{ $headingText }} mb-2">
          {{ tenant_trans('detail_layout.text_007') }} <span class="text-red-500 font-bold">*</span>
        </label>
        <input type="date" x-model="detailForm.item_1" data-rental-detail-start required
          @change="debounce(() => { if (!isRentalAdminManualCalculate()) calculateRental(detailForm.item_1); }, 500)"
          :min="detailFormMinStartAfterShortestDelivery()"
          class="block w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm font-bold shadow-sm transition-all focus:border-emerald-500 focus:bg-white focus:ring-4 focus:ring-emerald-500/10 outline-hidden" />
      </div>
      <div>
        <label class="block text-sm font-black {{ $headingText }} mb-2">
          {{ tenant_trans('detail_layout.text_008') }} <span class="text-red-500 font-bold">*</span>
        </label>
        <input type="date" x-model="detailForm.item_2" data-rental-detail-end required
          @change="debounce(() => { if (!isRentalAdminManualCalculate()) calculateRental(detailForm.item_1); }, 500)"
          :min="detailFormMinReturnDate()"
          class="block w-full rounded-xl border-gray-200 bg-gray-50 px-4 py-2.5 text-sm font-bold shadow-sm transition-all focus:border-emerald-500 focus:bg-white focus:ring-4 focus:ring-emerald-500/10 outline-hidden" />
      </div>
    </div>

    <!-- Quantity -->
    <div>
      <label class="block text-sm font-black {{ $headingText }} mb-2">{{ tenant_trans('detail_layout.quantity') }}</label>
      <div class="flex items-center gap-1 rounded-xl bg-gray-100/80 border border-gray-200/50 p-1 shadow-inner w-fit">
        <button type="button" @click="adjustDetailQuantity(-1); debounce(() => { if (!isRentalAdminManualCalculate()) calculateRental(detailForm.item_1); }, 500)"
          class="flex h-10 w-10 items-center justify-center rounded-lg bg-white shadow-sm text-gray-600 hover:text-emerald-600 active:scale-90 disabled:opacity-30"
          :disabled="detailForm.quantity <= 1">
          <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path d="M20 12H4"/></svg>
        </button>
        <input class="w-16 border-0 bg-transparent text-center text-lg font-black {{ $inputText }} focus:ring-0 tabular-nums p-0"
          min="1" type="number" x-model.number="detailForm.quantity" 
          @change="adjustDetailQuantity(0); debounce(() => { if (!isRentalAdminManualCalculate()) calculateRental(detailForm.item_1); }, 500)" />
        <button type="button" @click="adjustDetailQuantity(1); debounce(() => { if (!isRentalAdminManualCalculate()) calculateRental(detailForm.item_1); }, 500)"
          class="flex h-10 w-10 items-center justify-center rounded-lg bg-white shadow-sm text-gray-600 hover:text-emerald-600 active:scale-90">
          <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path d="M12 4v16m8-8H4"/></svg>
        </button>
      </div>
    </div>

    <!-- Admin Calculate Button -->
    <div x-show="window.UserPermissions && window.UserPermissions.ADMIN">
      <button type="button" @click="calculateRental(detailForm.item_1)" :disabled="rentalCalculationLoading"
        class="w-full rounded-xl border {{ $panelBorder }} {{ $surfaceCard }} px-4 py-3 text-sm font-black {{ $headingText }} shadow-sm hover:bg-gray-50 focus:ring-4 focus:ring-emerald-500/10 disabled:opacity-50">
        レンタル料を計算
      </button>
      <p class="mt-2 text-xs {{ $mutedText }}">管理者は店舗に紐づかないため、日付・数量を入力してから計算してください。</p>
    </div>

    <!-- Calculation Results -->
    <template x-if="rentalCalculationResult?.calculated">
      <div class="space-y-4">
        <!-- Summary Badge -->
        <template x-if="rentalCalculationResult.calculated.rental_fee?.base_price > 0">
          <div class="rounded-2xl {{ $accentBg }} p-4 text-center border {{ $accentBorder }} shadow-sm">
            <p class="text-sm font-black {{ $accentText700 }}">
              レンタル日数: <span class="text-lg" x-text="rentalCalculationResult.calculated.rental_fee.days"></span>日 / 
              レンタル料: <span class="text-lg" x-text="fmtCurrency(rentalCalculationResult.calculated.rental_fee.total_with_tax, true)"></span>(税込)
            </p>
          </div>
        </template>

        <!-- Simulation Detail -->
        <div class="mt-4 p-4 bg-gray-50 rounded-2xl border border-gray-200/50 text-sm">
          <h4 class="font-black mb-3 {{ $headingText }}">配送シミュレーション詳細</h4>
          
          <!-- Parameters -->
          <div class="mb-3 border-b border-gray-200 pb-2 text-xs {{ $subtleText }} grid grid-cols-2 gap-x-4 gap-y-1">
            <div>ユーザー店舗: <span x-text="Array.isArray(rentalCalculationResult.calculated.params?.stores) ? rentalCalculationResult.calculated.params.stores.join(', ') : '-'"></span></div>
            <div>申請日: <span x-text="rentalCalculationResult.calculated.application_date ? new Date(rentalCalculationResult.calculated.application_date).toLocaleDateString() : '-'"></span></div>
            <div>本部発注日: <span x-text="rentalCalculationResult.calculated.hq_order_date ? new Date(rentalCalculationResult.calculated.hq_order_date).toLocaleDateString() : '-'"></span></div>
            
            <div>商品のリードタイム: <span x-text="(rentalCalculationResult.calculated.lead_time_days ?? 0) + '日'"></span></div>
            <div>納品曜日: <span x-text="Array.isArray(rentalCalculationResult.calculated.params?.allowed_weekdays) ? rentalCalculationResult.calculated.params.allowed_weekdays.join(', ') : '-'"></span></div>
            
            <div class="col-span-2 mt-1 pt-1 border-t border-dotted border-gray-300">
              <h5 class="font-bold {{ $headingText }} mb-1">計算結果 (最短)</h5>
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

          <!-- Main Results -->
          <div class="mt-3 text-gray-800 space-y-1">
            <div>希望使用開始日: <span x-text="rentalCalculationResult.calculated.params?.desired_start_date ? new Date(rentalCalculationResult.calculated.params.desired_start_date).toLocaleDateString('ja-JP', { year: 'numeric', month: '2-digit', day: '2-digit', weekday: 'short' }) : '未指定'"></span></div>
            <div>予定納期 (希望日から): <span x-text="rentalCalculationResult.calculated.estimated_delivery ? new Date(rentalCalculationResult.calculated.estimated_delivery).toLocaleDateString('ja-JP', { year: 'numeric', month: '2-digit', day: '2-digit', weekday: 'short' }) : '不可'"></span></div>
          </div>
        </div>
      </div>
    </template>
 </div>

 <!-- Footer -->
 <div class="mt-8 flex justify-end gap-3 border-t {{ $panelBorder }} pt-6">
  <button type="button" @click.stop="closeProductDetail()"
    class="flex-shrink-0 rounded-2xl border border-gray-200 bg-white px-6 py-3.5 text-sm font-black text-gray-600 transition-all hover:bg-gray-50 hover:text-gray-900 active:scale-95">
    {{ tenant_trans('lang.close') }}
  </button>
  <button
    x-show="window.UserPermissions && window.UserPermissions.CREATE_STANDARD_ORDER"
    :disabled="isAddingToCart || !rentalCalculationResult" 
    @click="(() => {
      const d1 = String(detailForm.item_1 || '').trim();
      const d2 = String(detailForm.item_2 || '').trim();

      if (!d1 || !d2) {
        window.Swal.fire({
          icon: 'warning',
          title: '入力エラー',
          text: '使用開始日と返却日を入力してください。',
          confirmButtonColor: '#10b981',
        });
        return;
      }

      const minEn = detailFormMinStartAfterShortestDelivery();
      if (minEn) {
        if (d1 < minEn || d2 < minEn) {
          window.Swal.fire({
            icon: 'warning',
            title: '日付エラー',
            text: `使用開始日・返却日は最短納期の翌日以降（${minEn}以降）を選択してください。`,
            confirmButtonColor: '#10b981',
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
    class="group relative flex flex-1 items-center justify-center overflow-hidden rounded-2xl bg-emerald-600 px-8 py-3.5 text-base font-black text-white shadow-xl transition-all hover:scale-[1.02] hover:shadow-emerald-200/50 active:scale-95 disabled:cursor-not-allowed disabled:opacity-40 disabled:grayscale sm:flex-none">
    <div class="absolute inset-0 bg-white/20 opacity-0 transition-opacity group-hover:opacity-100"></div>
    <svg class="mr-2 h-5 w-5 animate-spin text-white" fill="none" viewBox="0 0 24 24" x-show="isAddingToCart">
      <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="4" stroke="currentColor"></circle>
      <path class="opacity-75" d="M4 12a8 8 0 018-8v8H4z" fill="currentColor"></path>
    </svg>
    <span x-text="isAddingToCart ? '追加中…' : (isProductInCart ? `カートを更新` : 'カートに追加')"></span>
  </button>
 </div>
 </div>
 </div>
 </div>

 <!-- Enlarged Image Modal -->
 <div :style="isEnlargedModalOpen ? 'display: flex;' : 'display: none;'"
 class="fixed inset-0 z-[12300] flex items-center justify-center bg-black/80 backdrop-blur-md"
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
</template>