@php
  // Tenant-themed fallbacks
  $chipSoftClass = $chipSoft ?? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-100';
  $headingText = $neutral['textStrong'] ?? 'text-gray-900';
  $subtleText = $neutral['textSubtle'] ?? 'text-gray-700';
  $mutedText = $neutral['textMuted'] ?? 'text-gray-500';
  $faintText = $neutral['textFaint'] ?? 'text-gray-400';
  $surfaceCard = $surface['card'] ?? 'bg-white';
  $panelBorder = $neutral['border'] ?? 'border-gray-200';
  $bgSoft = $neutral['bgMuted'] ?? 'bg-gray-100';
  $inputBg = $surface['card'] ?? 'bg-white';
  $inputBorder = $neutral['border'] ?? 'border-gray-300';
  $focusBorder500 = $border['500'] ?? 'focus:border-emerald-500';
  $focusRing200 = $ring['200'] ?? 'focus:ring-emerald-200';
@endphp
<template x-teleport="body">
  <section class="z-[12200]">
    <div class="{{ $panelBorder }} {{ $headingText }} mb-4 border-b pb-2 text-sm font-semibold" x-text="category.name">
    </div>

    <div class="space-y-4">
      <template x-for="(product, index) in category.products">
        <div :key="product.cart_id"
          class="{{ $panelBorder }} {{ $surfaceCard }} shadow-xs pc:flex-row pc:items-start flex flex-col gap-4 rounded-sm border border-gray-200 p-4 transition hover:shadow-md active:shadow">

          <div class="flex flex-1 gap-4">
            <!-- 写真 -->
            <div
              class="{{ $bgSoft }} {{ $faintText }} flex h-20 w-20 shrink-0 select-none items-center justify-center rounded-sm text-xs">
              <img
                :src="product.product.images.length > 0 ?
                    '/tenant/' + product.product.images[0].image.thumbnail_path +
                    '?dt=' + getDt(product.product.images[0].image.updated_at)
                  : ' '"
                alt="" class="max-h-full max-w-full object-contain" loading="lazy"
                x-on:error="$el.src = '/tenant/no-image.png'" />
            </div>

            <!-- 商品情報 -->
            <div class="{{ $subtleText }} flex-1 space-y-1 text-sm">
              <div class="flex items-center space-x-2">
                <div class="flex flex-wrap gap-2">
                  <!-- 店舗グループ: theme chip -->
                  <template :key="store_group_item?.store_group?.store_group_id"
                    x-for="store_group_item in product?.product?.product_categories?.store_groups">
                    <span
                      class="{{ $chipSoftClass }} inline-block select-none whitespace-nowrap rounded-sm px-3 py-1 text-center text-xs font-medium"
                      x-text="store_group_item?.store_group?.group_name">
                    </span>
                  </template>

                  <span
                    class="{{ $faintText }} col-span-full mt-2 select-text self-center font-mono text-xs tracking-wider"
                    x-text="product.product.product_cd">
                  </span>
                </div>
              </div>

              <div class="{{ $headingText }} font-semibold" x-text="product.product.product_name"></div>
              <!-- 発注不可メッセージ（赤字） -->
              <template x-if="product?.product?.status_message">
                <p aria-live="polite" class="mt-1 text-xs font-semibold text-red-600"
                  x-text="product.product.status_message">
                </p>
              </template>

              <div class="flex items-center space-x-2">
                <div class="flex flex-wrap gap-2">
                  <!-- 部門 -->
                  <template :key="depts?.dept_id" x-for="depts in product?.product?.depts">
                    <span
                      class="inline-block select-none whitespace-nowrap rounded-sm border border-red-300 px-3 py-1 text-center text-xs text-red-600"
                      x-text="depts?.dept?.dept_name ?? ''">
                    </span>
                  </template>
                </div>
              </div>

              <div class="{{ $mutedText }} text-xs" x-text="product.product.size"></div>
            </div>
          </div>

          <div class="pc:w-auto pc:shrink-0 pc:items-end flex flex-col gap-4">
            <!-- 納期 + カート件数入力 + 削除 -->
            <div class="tablet:grid-cols-2 pc:flex pc:items-center pc:gap-4 grid grid-cols-1 gap-4">
              <div class="flex items-center gap-3">
                <label class="{{ $subtleText }} shrink-0 whitespace-nowrap text-xs font-medium"
                  for="deliveryDate">{{ tenant_trans('cart_detail_products.text_001') }}</label>

                <!-- date via Blade input component -->
                <input @change="ensureDeliveryValid(product)"
                  class="{{ $focusBorder500 }} {{ $focusRing200 }} {{ $inputBg }} {{ $inputBorder }} shadow-xs pc:w-40 w-full rounded-md focus:ring focus:ring-opacity-50"
                  id="deliveryDate" lang="{{ str_replace('_', '-', app()->getLocale()) }}" type="date"
                  x-bind:min="deliveryMinDateFor(product.product)" x-init="if (!product.deliveryDate) {
                      product.deliveryDate = deliveryMinDateFor(product.product);
                  }"
                  x-model="product.deliveryDate" />
              </div>

              <!-- カート件数「入力」：値が変わるとAPIにPOST（デバウンス） -->
              <div class="flex items-center gap-2">
                <span class="{{ $subtleText }} text-xs">{{ tenant_trans('cart_detail_products.text_002') }}</span>
                <input aria-label="{{ tenant_trans('cart_detail_products.text_005') }}"
                  class="{{ $focusBorder500 }} {{ $focusRing200 }} {{ $inputBg }} {{ $inputBorder }} shadow-xs pc:w-20 w-full rounded-md text-right focus:ring focus:ring-opacity-50"
                  id="cart_count_input" min="0" step="1" type="number" x-init="if (product.quantity == null) product.quantity = 0"
                  x-model.number="product.quantity" />
                <span class="{{ $mutedText }} text-xs">{{ tenant_trans('cart_detail_products.text_003') }}</span>
              </div>
            </div>

            <div class="pc:w-full pc:justify-end flex items-center justify-between gap-4">
              <!-- 価格情報 -->
              <div class="pc:text-right whitespace-nowrap text-left text-sm font-semibold text-green-700">
                <div class="pc:justify-end flex items-baseline gap-1">
                  <span class="text-xs">単価:</span>
                  ¥<span
                    x-text="(product.unit_price_at_add ?? product.product.default_price ?? 0).toLocaleString('ja-JP')"></span>
                </div>

                <div class="pc:justify-end flex items-baseline gap-1 font-bold">
                  <span class="text-xs">小計:</span>
                  ¥<span
                    x-text="((parseFloat(product.unit_price_at_add ?? product.product.default_price ?? 0)) * (product.quantity ?? 0)).toLocaleString('ja-JP')"></span>
                </div>
              </div>

              <!-- 削除 -->
              <button @click.stop="removeProduct(product.cart_id)"
                class="{{ $surfaceCard }} flex items-center gap-1 rounded-sm border border-red-300 px-3 py-1.5 text-xs font-semibold text-red-600 transition-colors hover:bg-red-50 active:bg-red-100"
                type="button">
                <svg aria-hidden="true" class="h-4 w-4" fill="none" stroke-width="2" stroke="currentColor"
                  viewBox="0 0 24 24">
                  <path d="M6 18L18 6M6 6l12 12" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
                {{ tenant_trans('lang.delete') ?? '削除' }}
              </button>
            </div>

            <div class="{{ $mutedText }} pc:text-right mt-1 text-[10px] leading-tight">
              <p>※{{ tenant_trans('cart_detail_products.text_004') }}</p>
            </div>
          </div>
        </div>
      </template>
    </div>
  </section>
</template>
