@php
  // --- Styling variables derived from $neutral / $theme ---
  $isDark = $theme['is_dark'] ?? false;
  $hue = $neutralHue ?? 'slate';
  $headingText = $neutral['textStrong'] ?? 'text-gray-900';
  $subtleText = $neutral['textSubtle'] ?? 'text-gray-600';
  $mutedText = $neutral['textMuted'] ?? 'text-gray-500';
  $faintText = $neutral['textFaint'] ?? 'text-gray-400';
  $surfaceCard = $surface['card'] ?? 'bg-white';
  $panelBorder = $neutral['border'] ?? 'border-gray-200';

  // Specific brand colors
  $brandBg =
      \App\Http\Facades\TenantContext::get(\App\Enums\TenantContextKey::BRAND_PRIMARY->value) ??
      (\App\Http\Facades\TenantContext::get(\App\Enums\TenantContextKey::BUTTON_COLOR->value) ?? 'bg-emerald-600');
  $brandTextAction = str_replace('bg-', 'text-', $brandBg);
  $brandShadow = str_replace('bg-', 'shadow-', $brandBg) . '/20';
  $text500 = str_replace('bg-', 'text-', str_replace('600', '500', $brandBg));

  // State colors
  $pressNeutral = 'active:scale-95 active:bg-gray-100';
@endphp

<template x-teleport="body">
  <div class="fixed inset-0 z-[12200] flex items-center justify-center overflow-hidden p-4 sm:p-6" x-cloak
    x-on:keydown.escape.window="isCartModalOpen = false" x-show="isCartModalOpen">

    <!-- Backdrop with premium blur -->
    <div @click="isCartModalOpen = false" class="absolute inset-0 bg-black/40 backdrop-blur-md"
      x-transition:enter-end="opacity-100" x-transition:enter-start="opacity-0" x-transition:enter="ease-out duration-300"
      x-transition:leave-end="opacity-0" x-transition:leave-start="opacity-100"
      x-transition:leave="ease-in duration-200">
    </div>

    <!-- Modal Container -->
    <div
      class="{{ $surfaceCard }} tablet:h-auto tablet:max-h-[90vh] tablet:max-w-3xl tablet:rounded-3xl relative flex h-full w-full flex-col overflow-hidden shadow-2xl ring-1 ring-black/5"
      x-transition:enter-end="opacity-100 translate-y-0 scale-100"
      x-transition:enter-start="opacity-0 translate-y-8 scale-95" x-transition:enter="ease-out duration-300"
      x-transition:leave-end="opacity-0 translate-y-8 scale-95"
      x-transition:leave-start="opacity-100 translate-y-0 scale-100" x-transition:leave="ease-in duration-200">

      <!-- Loading Overlay -->
      <div class="absolute inset-0 z-50 flex items-center justify-center bg-white/60 backdrop-blur-[2px]"
        x-show="cartLoading">
        <div class="flex flex-col items-center gap-3">
          <div
            class="{{ $brandTextAction }} h-10 w-10 animate-spin rounded-full border-4 border-current border-t-transparent">
          </div>
          <span class="{{ $subtleText }} text-sm font-bold uppercase tracking-widest">Loading...</span>
        </div>
      </div>

      <!-- Header -->
      <div class="{{ $panelBorder }} relative border-b px-6 py-5 sm:px-8">
        <div class="flex items-center justify-between">
          <div>
            <h2 class="{{ $headingText }} text-2xl font-black tracking-tight">{{ tenant_trans('cart.text_001') }}</h2>
            <p class="{{ $mutedText }} mt-1 text-sm">{{ tenant_trans('cart.text_002') }}</p>
          </div>
          <button @click="isCartModalOpen = false"
            class="group flex h-10 w-10 items-center justify-center rounded-full bg-gray-100 transition-all hover:rotate-90 hover:bg-red-50">
            <svg class="h-5 w-5 text-gray-500 transition-colors group-hover:text-red-500" fill="none"
              stroke="currentColor" viewBox="0 0 24 24">
              <path d="M6 18L18 6M6 6l12 12" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" />
            </svg>
          </button>
        </div>
      </div>

      <!-- Toolbar -->
      <div
        class="{{ $panelBorder }} flex flex-col gap-4 border-b bg-gray-50/50 px-6 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-8 sm:py-3">
        <label class="flex cursor-pointer items-center gap-3">
          <div class="relative flex items-center">
            <input :checked="isAllCartSelected" @change="toggleAllCartSelection()"
              class="{{ $brandTextAction }} focus:{{ $text500 }} shadow-xs h-5 w-5 rounded-md border-gray-300 transition duration-150 ease-in-out"
              type="checkbox">
          </div>
          <span class="{{ $subtleText }} text-sm font-bold">{{ tenant_trans('cart.text_003') }}</span>
        </label>

        <div class="flex flex-wrap items-center gap-2">
          <button :disabled="selectedCartItems.size === 0" @click="bulkRemoveFromCart()"
            class="flex items-center gap-2 rounded-lg px-3 py-1.5 text-[11px] font-bold transition-all disabled:opacity-30 disabled:grayscale sm:text-xs"
            style="color: #ef4444; background: #fef2f2;">
            <svg class="h-3.5 w-3.5 sm:h-4 sm:w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path
                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"
                stroke-linecap="round" stroke-linejoin="round" stroke-width="2" />
            </svg>
            {{ tenant_trans('lang.delete_selected') }}
          </button>

          <button :disabled="cartCount === 0" @click="exportCartCsv()"
            class="{{ $panelBorder }} {{ $subtleText }} shadow-xs flex items-center gap-2 rounded-lg border bg-white px-3 py-1.5 text-[11px] font-bold transition-all hover:bg-gray-50 sm:text-xs">
            <svg class="h-3.5 w-3.5 opacity-70 sm:h-4 sm:w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" stroke-linecap="round"
                stroke-linejoin="round" stroke-width="2" />
            </svg>
            エクスポート
          </button>
        </div>
      </div>

      <!-- Body -->
      <div class="min-h-[400px] flex-1 overflow-y-auto px-6 py-8 sm:px-8">
        <!-- Content -->
        <div class="space-y-10" x-show="!cartLoading && (cart?.length || 0) > 0">
          <!-- Grouped by Category -->
          <template :key="category" x-for="[category, items] of Object.entries(groupedCart)">
            <div class="group/section">
              <div class="mb-4 flex items-center gap-3">
                <div class="{{ $brandBg }} h-2.5 w-2.5 rounded-full ring-4 ring-emerald-50"></div>
                <h3 class="{{ $headingText }} text-sm font-black uppercase tracking-wide"
                  x-text="category || 'General'"></h3>
                <div class="h-px flex-1 bg-gray-100"></div>
              </div>

              <div class="grid grid-cols-1 gap-4">
                <template :key="item?.cart_id ?? item?.id" x-for="item in items">
                  <div class="flex items-start gap-2 sm:gap-4">
                    <!-- Checkbox aligned to the card top -->
                    <div class="shrink-0 pt-6">
                      <input :checked="selectedCartItems.has(item.cart_id)" @change="toggleCartSelection(item.cart_id)"
                        class="{{ $brandTextAction }} focus:{{ $text500 }} shadow-xs h-5 w-5 rounded-md border-gray-300 transition duration-150 ease-in-out"
                        type="checkbox">
                    </div>
                    <!-- Dynamic Component Wrapper -->
                    <div class="min-w-0 flex-1" x-html="resolveCartHtml(item)"></div>
                  </div>
                </template>
              </div>
            </div>
          </template>
        </div>

        <!-- Empty State -->
        <div class="flex h-full flex-col items-center justify-center py-12"
          x-show="!cartLoading && (cart?.length || 0) === 0">
          <div class="relative mb-6">
            <div class="{{ $brandBg }} absolute inset-0 scale-150 rounded-full opacity-20 blur-3xl"></div>
            <div
              class="relative flex h-24 w-24 items-center justify-center rounded-full border-2 border-dashed border-gray-200 bg-gray-50">
              <i class="fa-solid fa-cart-shopping {{ $faintText }} text-4xl"></i>
            </div>
          </div>
          <h3 class="{{ $headingText }} text-xl font-bold">{{ tenant_trans('cart.text_004') }}</h3>
          <p class="{{ $mutedText }} mt-2 max-w-[240px] text-center text-sm leading-relaxed">
            カートに商品が入っていません。商品を選んで追加してください。
          </p>
          <button @click="isCartModalOpen = false"
            class="{{ $brandTextAction }} mt-8 text-sm font-bold hover:underline">
            ← お買い物を続ける
          </button>
        </div>
      </div>

      <!-- Footer -->
      <div class="{{ $panelBorder }} border-t bg-gray-50/30 px-6 py-6 sm:px-8" x-show="(cart?.length || 0) > 0">
        <div class="mb-6 flex flex-col gap-1">
          <div class="flex items-center justify-between text-sm">
            <span class="{{ $mutedText }}">{{ tenant_trans('cart.text_005') }}</span>
            <span class="{{ $headingText }} font-bold">¥<span x-text="formatYen(totalSubtotal)"></span></span>
          </div>
          <div class="flex items-center justify-between text-sm">
            <span class="{{ $mutedText }}">{{ tenant_trans('cart.text_006') }}</span>
            <span class="{{ $headingText }} font-bold">¥<span x-text="formatYen(totalTax)"></span></span>
          </div>
          <div class="{{ $panelBorder }} mt-3 flex items-center justify-between border-t pt-3">
            <div class="flex flex-col">
              <span class="{{ $headingText }} text-base font-black">{{ tenant_trans('cart.text_007') }}</span>
              <div class="mt-1 flex items-center gap-2 text-xs" x-show="remainingBudget != null">
                <span class="{{ $mutedText }}">{{ tenant_trans('cart.text_011') }}</span>
                <span class="font-bold text-emerald-600">¥<span
                    x-text="formatYen(remainingBudget ?? 0)"></span></span>
              </div>
            </div>
            <div class="flex flex-col items-end">
              <span class="{{ $brandTextAction }} text-3xl font-black tracking-tight">
                ¥<span x-text="formatYen(totalPaymentSum)"></span>
              </span>
            </div>
          </div>
        </div>

        <div class="flex flex-col-reverse items-stretch justify-end gap-3 sm:flex-row sm:items-center sm:gap-4">
          <button @click="isCartModalOpen = false"
            class="{{ $pressNeutral }} {{ $subtleText }} px-6 py-3 text-sm font-bold transition-colors hover:text-gray-900 sm:w-auto">
            {{ tenant_trans('cart.text_008') }}
          </button>

          <script>
            window.nextRoute =
              "{{ route('tenant.order.display_cart_details', ['tenant' => TenantContext::get(App\Enums\TenantContextKey::TENANT_NAME->value), 'code' => $main_category_code]) }}";
          </script>

          <button :disabled="cart.some(i => i._calculating)" @click="proceedToNext()"
            class="{{ $brandBg }} {{ $brandShadow }} group relative flex flex-1 items-center justify-center gap-2 overflow-hidden rounded-2xl px-10 py-4 text-base font-black text-white shadow-xl transition-all hover:scale-[1.02] active:scale-95 disabled:opacity-50 disabled:grayscale sm:flex-none sm:py-3 sm:text-sm">
            <span class="relative z-10">{{ tenant_trans('cart.text_009') }}</span>
            <svg class="relative z-10 h-5 w-5 transition-transform group-hover:translate-x-1 sm:h-4 sm:w-4"
              fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path d="M13 7l5 5m0 0l-5 5m5-5H6" stroke-linecap="round" stroke-linejoin="round" stroke-width="3" />
            </svg>
            <div class="absolute inset-0 -translate-x-full bg-white/20 transition-transform group-hover:translate-x-0">
            </div>
          </button>
        </div>
      </div>

    </div>
  </div>
</template>
