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
 x-init="$watch('isDetailOpen', v => v && $nextTick(() => $refs.dialog?.focus()))" x-id="['dialog-title']"
 x-transition:enter-end="opacity-100" x-transition:enter-start="opacity-0" x-transition:enter="ease-out duration-300"
 x-transition:leave-end="opacity-0" x-transition:leave-start="opacity-100" x-transition:leave="ease-in duration-200"
 x-trap.inert.noscroll="isDetailOpen">
 <div
 @keydown.arrow-left.prevent="if (allImages.length) { previewImageIndex = (previewImageIndex - 1 + allImages.length) % allImages.length; loadingImage = true }"
 @keydown.arrow-right.prevent="if (allImages.length) { previewImageIndex = (previewImageIndex + 1) % allImages.length; loadingImage = true }"
 class="relative mx-auto flex w-full max-w-4xl overflow-hidden rounded-lg bg-white shadow-lg outline-hidden"
 tabindex="-1" x-ref="dialog" x-transition:enter-end="opacity-100 scale-100"
 x-transition:enter-start="opacity-0 scale-95" x-transition:enter="ease-out duration-300"
 x-transition:leave-end="opacity-0 scale-95" x-transition:leave-start="opacity-100 scale-100"
 x-transition:leave="ease-in duration-200">
 <!-- Close Button -->
 <button @click="isDetailOpen = false; selectedProduct = null" aria-label="Close"
 class="absolute right-3 top-3 rounded-full bg-gray-100 p-2 text-gray-500 transition hover:bg-gray-200 hover:text-gray-700 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-emerald-400">
 <svg class="h-5 w-5" fill="none" stroke-width="2" stroke="currentColor" viewBox="0 0 24 24"
 xmlns="http://www.w3.org/2000/svg">
 <path d="M6 18L18 6M6 6l12 12" stroke-linecap="round" stroke-linejoin="round" />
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
 :alt="allImages[previewImageIndex]?.type === 'chirashi' ?
 @js(tenant_trans('lang.chirashi_image')) :
 @js(tenant_trans('lang.product_image'))"
 :key="(allImages[previewImageIndex]?.path || allImages[previewImageIndex]?.main_img || allImages[previewImageIndex]?.thumbnail_path || '') + '-' + imageNonce"
 :src="(allImages?.length && allImages[previewImageIndex] && (allImages[previewImageIndex]?.path || allImages[previewImageIndex]?.main_img || allImages[previewImageIndex]?.thumbnail_path)) ? ('/tenant/' + (allImages[previewImageIndex].path || allImages[previewImageIndex].main_img || allImages[previewImageIndex].thumbnail_path) + '?dt=' + (allImages[previewImageIndex]?.dt || imageNonce)) : '/tenant/no-image.png'"
 @click="openEnlarged()"
 class="h-64 w-64 cursor-zoom-in rounded-sm border border-gray-200 bg-white object-contain shadow-xs" x-on:error="$event.target.src = '/tenant/no-image.png'; loadingImage = false" x-on:load="loadingImage = false"/>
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
 <div class="flex max-h-[90vh] w-1/2 flex-col overflow-y-auto p-6">
 {{-- prettier-ignore-start --}}
 <h2 :id="$id('dialog-title')" class="mb-1 text-lg font-bold {{ $headingText }}"> {{ tenant_trans('lang.product_detail') }} </h2>
 {{-- prettier-ignore-end --}}
 <p class="mb-4 text-sm {{ $mutedText }}">{{ tenant_trans('lang.product_detail_desc') }}</p>

 <!-- Cart Status Badge -->
 <div class="mb-4" x-cloak x-show="isProductInCart">
 <div class="inline-flex items-center gap-2 rounded-lg border {{ $accentBorder }} {{ $accentBg }} px-3 py-2">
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
 <span x-text="selectedProduct?.chirashi_id || '
 '"></span>
 </p>
 </template>

 <h3 class="text-xl font-semibold" x-text="selectedProduct?.product_name"></h3>
 <p class="{{ $mutedText }}" x-text="selectedProduct?.product_cd"></p>
 <p class="font-bold {{ $accentText }}" x-text="fmtCurrency(selectedProduct?.default_price)"></p>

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
 <p><strong>サプライヤー管理コード:</strong>
 <span x-text="selectedProduct?.tenant_define?.item_1 || ''"></span>
 </p>

 <p><strong>{{ tenant_trans('lang.status') }}:</strong>
 <span class="inline-block rounded-sm bg-green-100 px-2 py-0.5 text-xs font-medium text-green-800"
 x-text="selectedProduct?.status?.product_status || @js(tenant_trans('lang.unknown'))"></span>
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


 <!-- Papers -->
 {{-- <div class="mt-4 border-b {{ $panelBorder }} pb-4" x-show="selectedProduct?.papers?.length">
 <p class="mb-2 text-sm font-semibold text-gray-700">{{ tenant_trans('lang.papers') }}</p>
 <ul class="list-disc space-y-1 pl-5 text-sm text-gray-600">
 <template :key="paperItem?.paper?.paper_id || i" x-for="(paperItem, i) in selectedProduct.papers">
 <li x-text="paperItem.paper?.paper_name || ''"></li>
 </template>
 </ul>
 </div> --}}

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

 <!-- Tenant Define: visibility-based; no section label -->
 <div class="mt-4 border-b {{ $panelBorder }} pb-4"
 x-show="selectedProduct && (() => { const v = window.productVisibility || {}; return Object.keys(v).some(k => k.startsWith('item_') && v[k]); })()">

 <ul class="list-disc space-y-1 pl-5 text-sm {{ $headingText }}">
 <template :key="key"
 x-for="[key, value] in (() => { const vis = window.productVisibility || {}; const td = selectedProduct?.tenant_define || {}; return Object.keys(vis).filter(k => k.startsWith('item_') && vis[k]).map(k => [k, td[k] ?? @js(tenant_trans('lang.not_set'))]); })()">
 <li>
 <strong x-text="TenantLang?.product?.[key] || key"></strong>:
 <span x-text="value"></span>
 </li>
 </template>
 </ul>
 </div>
 {{-- Visibility by permission is controlled client-side (window.UserPermissions) so cached layout HTML works for all users --}}
 <div class="mt-4" x-show="window.UserPermissions && window.UserPermissions.CREATE_STANDARD_ORDER">
 <!-- Example input -->
 <div class="mt-4">
 <label class="block text-sm font-medium {{ $headingText }}" for="quantity">{{ tenant_trans('detail_layout.quantity') }}</label>
 <div class="mt-1 inline-flex items-center rounded-md border border-gray-300">
 <button type="button" class="px-3 py-2 text-gray-700 hover:bg-gray-100"
 @click="adjustDetailQuantity(-1)">−</button>
 <input type="number" min="1" x-model.number="detailForm.quantity" @change="adjustDetailQuantity(0)"
 class="w-16 border-0 text-center focus:ring-0" />
 <button type="button" class="px-3 py-2 text-gray-700 hover:bg-gray-100"
 @click="adjustDetailQuantity(1)">＋</button>
 </div>
 </div>
 </div>

 <!-- Footer -->
 <div class="mt-6 flex justify-end gap-2">
 <button @click="isDetailOpen = false; selectedProduct = null"
 class="rounded-sm border border-gray-200 bg-white px-4 py-2 hover:bg-gray-100 focus:outline-hidden focus-visible:ring-2 {{ $focusRing }} focus-visible:ring-offset-2"
 type="button">
 {{ tenant_trans('lang.close') }}
 </button>
 <button
 x-show="window.UserPermissions && window.UserPermissions.CREATE_STANDARD_ORDER"
 :disabled="isAddingToCart" @click="addDetailToCart()"
 class="relative flex items-center justify-center rounded-sm {{ $accentBgStrong }} px-4 py-2 text-white {{ $accentHoverBgStrong }} focus:outline-hidden focus-visible:ring-2 {{ $focusRing }} focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-60"
 type="button">
 <svg class="absolute left-4 h-5 w-5 animate-spin text-white" fill="none" viewBox="0 0 24 24"
 x-show="isAddingToCart">
 <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="4" stroke="currentColor">
 </circle>
 <path class="opacity-75" d="M4 12a8 8 0 018-8v8H4z" fill="currentColor"></path>
 </svg>
 <span x-text="isAddingToCart ? '追加中…' : (isProductInCart ? `カートを更新 (現在: ${productQuantityInCart}個)` : 'カートに追加')"></span>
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
 x-on:error="loadingImage = false"
 class="max-h-full max-w-full object-contain select-none" />
 </div>
 </div>
 </div>
</template>
