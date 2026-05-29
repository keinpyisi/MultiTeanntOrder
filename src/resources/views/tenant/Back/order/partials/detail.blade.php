@php
  $isDark = $theme['is_dark'] ?? false;
  $headingText = $neutral['textStrong'] ?? 'text-gray-900';
  $subtleText = $neutral['textSubtle'] ?? 'text-gray-700';
  $mutedText = $neutral['textMuted'] ?? 'text-gray-500';
  $faintText = $neutral['textFaint'] ?? 'text-gray-400';
  $surfaceCard = $surface['card'] ?? 'bg-white';
  $panelBorder = $neutral['border'] ?? 'border-gray-200';
  $bgSoft = $neutral['bgSoft'] ?? 'bg-gray-50';
  $bgMuted = $surface['muted'] ?? 'bg-gray-50';

  $themeColor = $theme['name'] ?? 'emerald';
  $brandBg = "bg-{$themeColor}-600";
  $brandTextAction = "text-{$themeColor}-600";
  $focusRing = "focus:ring-{$themeColor}-500";
  $borderPrimary = "border-{$themeColor}-600";
  $ringPrimary = "ring-{$themeColor}-300";
  $ringSecondary = "ring-{$themeColor}-200";
  $bgPrimaryLight = "bg-{$themeColor}-50";
  $borderPrimaryLight = "border-{$themeColor}-200";
  $textPrimaryDark = "text-{$themeColor}-700";
  $noImageUrl = '/tenant/no-image.png';
@endphp
<template x-teleport="body">
  <!-- Entire content inside this conditional -->
  <template x-if="typeof selectedProduct !== 'undefined' && selectedProduct">
    <div :aria-labelledby="$id('dialog-title')" @keydown.escape.window="handleProductDetailEscape($event)"
      aria-modal="true" class="backdrop-blur-xs fixed inset-0 z-[12200] flex items-center justify-center bg-black/60 px-4"
      role="dialog" x-cloak x-effect="if (isDetailOpen) { $nextTick(() => $refs.dialog?.focus()); }"
      x-id="['dialog-title']" x-show="isDetailOpen" x-transition:enter-end="opacity-100"
      x-transition:enter-start="opacity-0" x-transition:enter="ease-out duration-300" x-transition:leave-end="opacity-0"
      x-transition:leave-start="opacity-100" x-transition:leave="ease-in duration-200"
      x-trap.inert.noscroll="isDetailOpen">
      <div
        @keydown.arrow-left.prevent="if (allImages.length) { previewImageIndex = (previewImageIndex - 1 + allImages.length) % allImages.length; loadingImage = true }"
        @keydown.arrow-right.prevent="if (allImages.length) { previewImageIndex = (previewImageIndex + 1) % allImages.length; loadingImage = true }"
        class="{{ $surfaceCard }} outline-hidden {{ $panelBorder }} relative mx-auto flex w-full max-w-4xl overflow-hidden rounded-xl border shadow-2xl"
        tabindex="-1" x-ref="dialog" x-transition:enter-end="opacity-100 scale-100"
        x-transition:enter-start="opacity-0 scale-95" x-transition:enter="ease-out duration-300"
        x-transition:leave-end="opacity-0 scale-95" x-transition:leave-start="opacity-100 scale-100"
        x-transition:leave="ease-in duration-200">

        <!-- Close Button (stop propagation so backdrop never steals click) -->
        <button @click.stop="closeProductDetail()" aria-label="Close"
          class="{{ $neutral['bgSoft'] ?? 'bg-gray-100' }} {{ $mutedText }} {{ $focusRing }} focus:outline-hidden absolute right-3 top-3 z-30 rounded-full p-2 transition hover:brightness-95 focus:ring-2"
          type="button">
          <svg class="h-5 w-5" fill="none" stroke-width="2" stroke="currentColor" viewBox="0 0 24 24"
            xmlns="http://www.w3.org/2000/svg">
            <path d="M6 18L18 6M6 6l12 12" stroke-linecap="round" stroke-linejoin="round" />
          </svg>
        </button>

        <!-- Left Panel -->
        <div
          class="{{ $panelBorder }} {{ $bgSoft }} flex w-1/2 flex-col items-center justify-center border-r p-6 text-center">
          <template x-if="allImages.length && previewImageIndex < allImages.length">
            <div class="relative h-64 w-64">
              <div class="{{ $surfaceCard }} absolute inset-0 grid place-items-center" x-show="loadingImage">
                <svg class="{{ $mutedText }} h-8 w-8 animate-spin" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="4"
                    stroke="currentColor">
                  </circle>
                  <path class="opacity-75" d="M4 12a8 8 0 018-8v8H4z" fill="currentColor"></path>
                </svg>
              </div>

              <img
                :alt="allImages[previewImageIndex]?.type === 'chirashi' ?
                    @js(tenant_trans('lang.chirashi_image')) :
                    @js(tenant_trans('lang.product_image'))"
                :key="(allImages[previewImageIndex]?.path || allImages[previewImageIndex]?.main_img || allImages[
                    previewImageIndex]?.thumbnail_path || '') + '-' + imageNonce"
                :src="(allImages?.length && allImages[previewImageIndex] && (allImages[previewImageIndex]?.path || allImages[
                    previewImageIndex]?.main_img || allImages[previewImageIndex]?.thumbnail_path)) ? ('/tenant/' + (
                        allImages[previewImageIndex].path || allImages[previewImageIndex].main_img || allImages[
                            previewImageIndex].thumbnail_path) +
                    '?dt=' + (allImages[previewImageIndex]?.dt || imageNonce)) : @js($noImageUrl)" @click.stop="openEnlarged()" class="{{ $surfaceCard }} {{ $panelBorder }} shadow-xs h-64 w-64 cursor-zoom-in rounded-sm border border-gray-200 object-contain" data-no-image="/tenant/no-image.png" x-on:error="$event.target.src=$event.target.dataset.noImage; loadingImage = false" x-on:load="loadingImage = false"/>
 </div>
 </template>

 <!-- Fallback for no images -->
 <template x-if="allImages.length === 0">
 <div class="relative h-64 w-64">
 <img alt="No Image" class="{{ $panelBorder }} {{ $surfaceCard }} shadow-xs h-64 w-64 rounded-sm border border-gray-200 object-contain" src="/tenant/no-image.png"/>
 </div>
 </template>

 <div class="mt-6 grid grid-cols-6 gap-2">
 <template :key="img?.path || img?.main_img || img?.thumbnail_path || i" x-for="(img, i) in allImages">
 <!-- prettier-ignore -->
 <button :aria-current="previewImageIndex === i" :class="previewImageIndex === i ? '{{ $surfaceCard }} {{ $brandTextAction }} border-2 {{ $borderPrimary }} ring-2 {{ $ringSecondary }}' : '{{ $bgSoft }} hover:brightness-95 {{ $panelBorder }}'" @click="selectPreview(i)" class="{{ $focusRing }} rounded-sm border border-gray-200 px-2 py-2 text-sm focus:outline-hidden focus:ring-2 focus:ring-offset-2" type="button">
 <img
:alt="img.type === 'chirashi ' ?
                    @js(tenant_trans('lang.chirashi_thumbnail')):
                    @js(tenant_trans('lang.product_image'))"
                :src="'/tenant/' + (img.path || img.main_img || img.thumbnail_path || 'none') +
                '?dt=' + (img?.dt || Date.now())" class="{{ $panelBorder }} h-12 w-12 rounded-sm border border-gray-200 object-cover" data-no-image="/tenant/no-image.png" loading="lazy" x-on:error="$event.target.src=$event.target.dataset.noImage"/>
 </button>
 </template>
 </div>
 </div>

 <!-- Right Panel -->
 <div class="flex max-h-[90vh] w-1/2 flex-col overflow-y-auto p-6">
 <!-- 🚗 Detail Loading (car movement) -->
 <div class="{{ $mutedText }} flex flex-1 flex-col items-center justify-center gap-4 py-8" x-cloak x-show="detailLoading">
 <div class="relative w-40">
 <!-- Road -->
 <div class="{{ $bgSoft }} h-1 w-full overflow-hidden rounded-full">
 <div class="{{ $brandBg }} h-1 w-1/3 animate-[road-move_0.9s_linear_infinite]"></div>
 </div>

 <!-- Car icon -->
 <div
class="absolute -top-5 left-0 flex h-8 w-8 animate-[car-move_0.9s_linear_infinite] items-center justify-center">
 <i class="fa-solid fa-cart-shopping {{ $brandTextAction }} text-xl"></i>
 </div>
 </div>

 <div class="flex items-center gap-2 text-sm">
 <span class="{{ $brandBg }} inline-flex h-2 w-2 animate-pulse rounded-full"></span>
 <span>{{ tenant_trans('detail.text_030') }}</span>
 </div>
 </div>

 <!-- ✅ Detail body (show when NOT loading) -->
 <div class="flex-1" x-cloak x-show="!detailLoading">
 <h2 :id="$id('dialog
                    -
                    title ')"
                class="{{ $headingText }} mb-1 text-lg font-bold">
              {{ tenant_trans('lang.product_detail') }}
              </h2>
              <p class="{{ $mutedText }} mb-4 text-sm">
                {{ tenant_trans('lang.product_detail_desc') }}
              </p>

              <div class="{{ $subtleText }} {{ $panelBorder }} space-y-4 border-b pb-4 text-sm">
                <template x-if="selectedProduct?.chirashi_id">
                  <p>
                    <strong>{{ tenant_trans('lang.chirashi_id') }}:</strong>
                    <span x-text="selectedProduct?.chirashi_id"></span>
                  </p>
                </template>

                <h3 class="{{ $headingText }} text-xl font-semibold" x-text="selectedProduct?.product_name"></h3>
                <p class="{{ $mutedText }}" x-text="selectedProduct?.product_cd"></p>
                <p class="{{ $brandTextAction }} text-lg font-bold"
                  x-text="fmtCurrency(selectedProduct?.default_price)">
                </p>

                <!-- Cart Status Badge -->
                <div class="mt-3" x-cloak x-show="isProductInCart">
                  <div
                    class="{{ $borderPrimaryLight }} {{ $bgPrimaryLight }} {{ $textPrimaryDark }} inline-flex items-center gap-2 rounded-lg border border-gray-200 px-3 py-2">
                    <svg class="h-5 w-5" fill="none" stroke-width="2" stroke="currentColor" viewBox="0 0 24 24">
                      <path
                        d="M2.25 3h1.386c.51 0 .955.343 1.087.835l.383 1.437M7.5 14.25a3 3 0 00-3 3h15.75m-12.75-3h11.218c1.121-2.3 2.1-4.684 2.924-7.138a60.114 60.114 0 00-16.536-1.84M7.5 14.25L5.106 5.272M6 20.25a.75.75 0 11-1.5 0 .75.75 0 011.5 0zm12.75 0a.75.75 0 11-1.5 0 .75.75 0 011.5 0z"
                        stroke-linecap="round" stroke-linejoin="round"></path>
                    </svg>
                    <span class="text-sm font-medium">
                      カート内: <span class="font-bold"
                        x-text="productQuantityInCart"></span>{{ tenant_trans('detail.text_031') }}
                    </span>
                  </div>
                </div>

                <div class="grid grid-cols-2 gap-4">
                  <p><strong>{{ tenant_trans('lang.safety_inventory') }}:</strong> <span
                      x-text="selectedProduct?.safety_inventory ?? ''"></span></p>
                  <p><strong>{{ tenant_trans('lang.shipping_days') }}:</strong> <span
                      x-text="selectedProduct?.shipping_days || ''"></span></p>
                  <p><strong>ロット数:</strong> <span x-text="selectedProduct?.lots || ''"></span></p>
                  <p><strong>{{ tenant_trans('lang.material') }}:</strong> <span
                      x-text="selectedProduct?.material || ''"></span></p>
                  <p>
                    <strong>{{ tenant_trans('lang.category') }}:</strong>
                    <template :key="i" x-for="(key, i) in [1,2,3,4,5]">
                      <span class="mr-1"
                        x-text="selectedProduct?.product_categories?.['category' + key]?.category_name || ''"></span>
                    </template>
                  </p>

                  <div class="col-span-2 flex items-start gap-2">
                    <span
                      class="{{ $subtleText }} min-w-[100px] text-sm">{{ tenant_trans('lang.size_label') }}:</span>
                    <div class="flex flex-wrap gap-2" x-show="selectedProduct?.sizes?.length > 0">
                      <template :key="idx" x-for="(sizeItem, idx) in (selectedProduct?.sizes || [])">
                        <span
                          class="{{ $surfaceCard }} {{ $panelBorder }} {{ $headingText }} shadow-xs rounded-full border border-gray-200 px-3 py-1 text-sm font-medium"
                          x-text="sizeItem.size"></span>
                      </template>
                    </div>
                    <span class="{{ $mutedText }} text-sm" x-show="!selectedProduct?.sizes?.length">
                      {{ tenant_trans('lang.not_set') }}
                    </span>
                  </div>

                  <p class="col-span-2"><strong>{{ tenant_trans('lang.supplier') }}:</strong> <span
                      x-text="selectedProduct?.supplier?.supplier_name || ''"></span></p>

                  <p class="col-span-2">
                    <strong>{{ tenant_trans('lang.status') }}:</strong>
                    <span class="inline-block rounded-sm bg-green-100 px-2 py-0.5 text-xs font-medium text-green-800"
                      x-text="selectedProduct?.status?.product_status || @js(tenant_trans('lang.unknown'))"></span>
                  </p>
                </div>

              </div>

              <!-- Description -->
              <div class="{{ $panelBorder }} mt-4 border-b pb-4">
                <p class="{{ $subtleText }} text-sm font-semibold">
                  {{ tenant_trans('lang.product_description') }}
                </p>
                <p class="{{ $bgMuted }} {{ $subtleText }} mt-1 rounded-sm p-2 text-sm">
                  <span x-text="selectedProduct?.description || ''"></span>
                </p>
              </div>

              {{-- Visibility by permission is controlled client-side (window.UserPermissions) so cached layout HTML works for all users --}}
              <div class="mt-4" x-show="window.UserPermissions && window.UserPermissions.CREATE_STANDARD_ORDER">
                <!-- Quantity input -->
                <label class="{{ $subtleText }} block text-sm font-medium"
                  for="quantity">{{ tenant_trans('detail.quantity') }}</label>
                <input
                  class="{{ $panelBorder }} {{ $surfaceCard }} {{ $headingText }} focus:{{ $borderPrimary }} focus:{{ $ringPrimary }} shadow-xs mt-1 block w-full rounded-md"
                  id="quantity" min="1" type="number" x-model.number="detailForm.quantity" />
              </div>

              <!-- Footer Actions -->
              <div class="mt-8 flex justify-end gap-3">
                <button @click.stop="closeProductDetail()"
                  class="{{ $panelBorder }} {{ $surfaceCard }} {{ $subtleText }} {{ $focusRing }} focus:outline-hidden relative z-10 rounded-md border border-gray-200 px-6 py-2 hover:brightness-95 focus:ring-2"
                  type="button">
                  {{ tenant_trans('lang.close') }}
                </button>
                <button :disabled="isAddingToCart" @click="addDetailToCart()"
                  class="focus:outline-hidden relative flex min-w-[140px] items-center justify-center gap-2 rounded-md bg-rose-700 px-6 py-2 text-white transition-colors hover:bg-rose-800 focus:ring-2 focus:ring-rose-400 disabled:cursor-not-allowed disabled:opacity-60"
                  type="button" x-show="window.UserPermissions && window.UserPermissions.CREATE_STANDARD_ORDER">
                  <svg class="h-4 w-4 animate-spin text-white" fill="none" viewBox="0 0 24 24"
                    x-show="isAddingToCart">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="4"
                      stroke="currentColor"></circle>
                    <path class="opacity-75" d="M4 12a8 8 0 018-8v8H4z" fill="currentColor"></path>
                  </svg>
                  <span x-text="isAddingToCart ? '追加中…' : (isProductInCart ? `カートを更新` : 'カートに追加')"></span>
                </button>
              </div>
            </div>
        </div>
      </div>
    </div>
  </template>
</template>

<!-- Enlarged Image Modal -->
<template x-teleport="body">
  <div :style="isEnlargedModalOpen ? 'display: flex;' : 'display: none;'"
    class="fixed inset-0 z-[12300] flex items-center justify-center bg-black/80 backdrop-blur-md">

    <!-- Toolbar -->
    <div class="absolute right-4 top-4 z-10 flex gap-2">
      <button @click="zoom(-0.5)" class="rounded-lg bg-white/10 p-2 text-white transition-colors hover:bg-white/20">
        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path d="M20 12H4" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" />
        </svg>
      </button>
      <button @click="openEnlarged()"
        class="rounded-lg bg-white/10 p-2 text-white transition-colors hover:bg-white/20" title="Reset Zoom">
        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path
            d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
            stroke-linecap="round" stroke-linejoin="round" stroke-width="2" />
        </svg>
      </button>
      <button @click="zoom(0.5)" class="rounded-lg bg-white/10 p-2 text-white transition-colors hover:bg-white/20">
        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path d="M12 4v16m8-8H4" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" />
        </svg>
      </button>
      <button @click="closeEnlarged()"
        class="ml-2 rounded-lg bg-red-500/80 p-2 text-white transition-colors hover:bg-red-600">
        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path d="M6 18L18 6M6 6l12 12" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" />
        </svg>
      </button>
    </div>

    <!-- Image Area -->
    <div @click.self="closeEnlarged()" class="flex h-full w-full items-center justify-center overflow-auto p-4">
      <!-- Loading Spinner -->
      <div class="absolute inset-0 flex items-center justify-center bg-black/50" x-show="loadingImage">
        <svg class="h-12 w-12 animate-spin text-white" fill="none" viewBox="0 0 24 24">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="4" stroke="currentColor">
          </circle>
          <path class="opacity-75"
            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
            fill="currentColor"></path>
        </svg>
      </div>
      <img
        :src="'/tenant/' + (allImages[previewImageIndex]?.main_img || allImages[previewImageIndex]?.path || 'none') + '?dt=' +
        (allImages[previewImageIndex]?.dt || imageNonce)"
        :style="`transform: scale(${zoomLevel}); transition: 0.2s ease-out;`" @click.stop
        class="max-h-full max-w-full select-none object-contain shadow-2xl" data-no-image="/tenant/no-image.png"
        x-on:error="$event.target.src=$event.target.dataset.noImage; loadingImage = false"
        x-on:load="loadingImage = false" />
    </div>
  </div>
</template>
