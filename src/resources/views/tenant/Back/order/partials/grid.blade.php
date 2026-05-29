@php
  $headingText = $neutral['textStrong'] ?? 'text-gray-900';
  $mutedText = $neutral['textMuted'] ?? 'text-gray-500';
  $surfaceCard = $surface['card'] ?? 'bg-white';
  $itemHover = $neutral['bgSoft'] ?? 'hover:bg-gray-50';
  $inputBg = $surface['card'] ?? 'bg-white';
  $inputBorder = $neutral['border'] ?? 'border-gray-200';
  $panelBorder = $neutral['border'] ?? 'border-gray-200';
  $bgSoft = $neutral['bgMuted'] ?? 'bg-gray-50';

  // Use theme system variables instead of TenantContext parsing
  $buttonBgColor = $bgClass ?? 'bg-emerald-600';

  // Derive brand hue for text/stroke classes
  $brandTextAction = $text['600'] ?? 'text-emerald-600';
  $brandStrokeAction = str_replace('text-', 'stroke-', $brandTextAction);
@endphp

<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
  <template :key="`grid-${product?.product_id ?? 'x'}-${index}`"
    x-for="(product, index) in (typeof products !== 'undefined' && Array.isArray(products) ? products : [])">
    <div @click="openProductDetail(product)"
      class="{{ $surfaceCard }} {{ $panelBorder }} shadow-xs rounded-lg border border-gray-200 p-4 transition hover:shadow-md"
      style="cursor:pointer">
      <!-- Thumbnail -->
      <img :src="product?.thumbnail_url || '/tenant/no-image.png'" alt=""
        class="{{ $bgSoft }} {{ $inputBorder }} mx-auto h-40 w-full rounded-sm border border-gray-200 object-contain"
        loading="lazy" x-on:error="$event.target.src = '/tenant/no-image.png'" />

      <!-- Info -->
      <div class="mt-3">
        <div class="{{ $headingText }} truncate text-sm font-medium" x-text="product?.product_name || '---'"></div>
        <div class="{{ $mutedText }} text-sm"
          x-text="`¥${((product?.default_price ?? product?.price ?? 0)).toLocaleString('ja-JP')}`"></div>
      </div>

      <!-- Actions -->
      <div class="mt-2 flex justify-end gap-2">
        {{-- Visibility by permission is controlled client-side (window.UserPermissions) so cached layout HTML works for all users --}}
        <button
          :class="[
              'flex h-8 w-8 items-center justify-center rounded-sm border transition',
              product.downloaded ?
              '{{ $buttonBgColor }} text-white border-transparent' :
              '{{ $surfaceCard }} {{ $brandTextAction }} {{ $inputBorder }}',
              !product.can_dl ? 'opacity-50 cursor-not-allowed' : 'hover:opacity-80'
          ]"
          :disabled="!product.can_dl" :title="{{ tenant_trans('grid.text_001') }}"
          @click.stop="product.can_dl && toggleDownloadProduct(product)" type="button"
          x-show="window.UserPermissions && window.UserPermissions.DL_STANDARD_ORDER_DATA">
          <svg :class="product.downloaded ? 'stroke-white' : '{{ $brandStrokeAction }}'" class="h-5 w-5" fill="none"
            stroke-linecap="round" stroke-linejoin="round" stroke-width="2" stroke="currentColor" viewBox="0 0 24 24"
            xmlns="http://www.w3.org/2000/svg">
            <path d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2" />
            <polyline points="7 10 12 15 17 10" />
            <line x1="12" x2="12" y1="4" y2="15" />
          </svg>
        </button>

        <button
          :class="[
              'ml-2 flex h-8 w-8 items-center justify-center rounded-sm border text-sm transition',
              !product.can_order ?
              'bg-gray-200 text-gray-400 border-gray-300 cursor-not-allowed opacity-60' :
              (product.added ?
                  '{{ $buttonBgColor }} text-white border-transparent hover:opacity-80' :
                  '{{ $surfaceCard }} {{ $brandTextAction }} {{ $inputBorder }} hover:opacity-80')
          ]"
          :disabled="!product.can_order" @click.stop="if (product.can_order) toggleCartProduct(product)" type="button"
          x-show="window.UserPermissions && window.UserPermissions.CREATE_STANDARD_ORDER">
          <!-- Icon: (Added ? Check : Cart+Plus) -->
          <template x-if="product.added">
            <svg class="h-5 w-5" fill="none" stroke-width="2" stroke="currentColor" viewBox="0 0 24 24">
              <path d="M5 13l4 4L19 7" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
          </template>
          <template x-if="!product.added">
            <svg class="h-5 w-5" fill="none" stroke-width="2" stroke="currentColor" viewBox="0 0 24 24">
              <path
                d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"
                stroke-linecap="round" stroke-linejoin="round" />
              <path d="M12 9v3m0 0v3m0-3h3m-3 0H9" stroke-linecap="round" stroke-linejoin="round" />
            </svg>
          </template>
        </button>
      </div>
    </div>
  </template>
</div>
