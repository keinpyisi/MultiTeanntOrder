@php
  $isDark = $theme['is_dark'] ?? false;
  $hue = $neutralHue ?? 'slate';
  $headingText = $neutral['textStrong'] ?? 'text-gray-900';
  $subtleText = $neutral['textSubtle'] ?? 'text-gray-700';
  $mutedText = $neutral['textMuted'] ?? 'text-gray-500';
  $surfaceBase = $surface['base'] ?? 'bg-gray-50';
  $surfaceCard = $surface['card'] ?? 'bg-white';
  $panelBorder = $neutral['border'] ?? 'border-gray-200';
  $bgSoft = $neutral['bgSoft'] ?? 'bg-gray-50';

  // ===== Theme tokens (safe fallbacks) =====
  $focusRing =
      $theme['focus_ring'] ?? 'focus-visible:ring-emerald-500 focus-visible:ring-2 focus-visible:ring-offset-2';
  $btnPrimary =
      $btn ??
      ($bgClass . ' text-white rounded-md px-4 py-2 hover:brightness-95' ??
          'bg-emerald-600 text-white rounded-md px-4 py-2 hover:brightness-95');
  $btnGhostUi = $btnGhost ?? 'rounded-md border border-gray-300 bg-white px-4 py-2 text-gray-700 hover:bg-gray-50';

  $inputBg = $isDark ? "bg-{$hue}-900" : 'bg-white';
  $inputBase = "w-full rounded-sm border {$panelBorder} {$inputBg} px-3 py-2 text-sm {$headingText} placeholder:text-gray-400 focus:outline-hidden";
  $inputFocus =
      ($border['500'] ?? 'focus:border-emerald-500') .
      ' ' .
      ($ring['200'] ?? 'focus:ring-emerald-200') .
      ' focus:ring-2';

  $pressNeutral = $theme['pressAllNeutral'] ?? 'active:bg-gray-100';
  $brandBg = $bgClass ?? 'bg-emerald-600';
  $brandText = $text['600'] ?? 'text-emerald-600';
  $brandShadow = $theme['shadow'] ?? 'shadow-emerald-900/10';

  // Table header background (neutral)
  $thBg = $neutral['bgSoft'] ?? 'bg-gray-100';
@endphp

<div @keydown.escape.window="isOrderConfirmModalOpen = false" {{-- CENTER the modal reliably + add small padding around it --}} aria-labelledby="order-confirm-title"
  aria-modal="true" class="backdrop-blur-xs fixed inset-0 z-50 grid place-items-center bg-black/60 p-4" role="dialog"
  x-cloak x-show="isOrderConfirmModalOpen" x-transition:enter-end="opacity-100" x-transition:enter-start="opacity-0"
  x-transition:enter="ease-out duration-300" x-transition:leave-end="opacity-0" x-transition:leave-start="opacity-100"
  x-transition:leave="ease-in duration-200" x-trap.noscroll="isOrderConfirmModalOpen">
  <div
    class="{{ $surfaceCard }} {{ $panelBorder }} w-full max-w-3xl overflow-hidden rounded-xl border border-gray-200 shadow-2xl transition-all"
    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
    x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
    x-transition:enter="ease-out duration-300"
    x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
    x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100" x-transition:leave="ease-in duration-200">
    {{-- Keep header & footer visible; make body scroll inside --}}
    <div class="no-scrollbar max-h-[90dvh] overflow-y-auto sm:max-h-[85vh]">
      <!-- Header (sticky) -->
      <div
        class="{{ $panelBorder }} {{ $surfaceCard }} sticky top-0 z-10 flex items-center justify-between border-b px-6 py-4">
        <h2 class="{{ $headingText }} text-xl font-bold" id="order-confirm-title">
          {{ tenant_trans('confirm.text_001') }}</h2>
        <button @click="isOrderConfirmModalOpen = false" aria-label="{{ tenant_trans('lang.close') ?? '閉じる' }}"
          class="{{ $focusRing }} {{ $neutral['bgSoft'] ?? 'bg-gray-100' }} {{ $mutedText }} shadow-xs focus:outline-hidden inline-flex h-9 w-9 items-center justify-center rounded-full transition-all hover:brightness-95"
          type="button">
          <svg aria-hidden="true" class="h-5 w-5" fill="none" viewBox="0 0 24 24">
            <path d="M6 18L18 6M6 6l12 12" stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5"
              stroke="currentColor" />
          </svg>
        </button>
      </div>

      <!-- Body -->
      <div class="space-y-6 px-6 py-6">
        <!-- Store & Date -->
        <div class="flex flex-col gap-6 md:flex-row">
          <div class="flex-1">
            <label
              class="{{ $subtleText }} mb-2 block text-sm font-semibold">{{ tenant_trans('confirm.store') }}</label>
            <x-back::select class="{{ $inputBase }} {{ $inputFocus }}" id="order_store_id"
              x-model="orderForm.store_id">
              <option value="">{{ tenant_trans('lang.none_selected') ?? '選択してください' }}</option>
              <template :key="id" x-for="(name, id) in store_groups">
                <option :value="id" x-text="name"></option>
              </template>
            </x-back::select>
          </div>

          <div class="flex-1">
            <label
              class="{{ $subtleText }} mb-2 block text-sm font-semibold">{{ tenant_trans('confirm.text_003') }}</label>
            <x-back::input class="{{ $inputBase }} {{ $inputFocus }}" id="order_delivery_date" type="date"
              x-model="orderForm.delivery_date" />
          </div>
        </div>

        <!-- Memo -->
        <div>
          <label
            class="{{ $subtleText }} mb-2 block text-sm font-semibold">{{ tenant_trans('confirm.remarks') }}</label>
          <textarea class="{{ $inputBase }} {{ $inputFocus }} min-h-[120px] resize-none"
            placeholder="{{ tenant_trans('confirm.text_010') }}" x-model="orderForm.note"></textarea>
        </div>

        <!-- Product Table -->
        <div class="{{ $panelBorder }} overflow-hidden rounded-xl border">
          <table class="w-full text-sm">
            <thead class="{{ $thBg }} {{ $subtleText }} text-left">
              <tr>
                <th class="px-4 py-3 font-semibold">{{ tenant_trans('confirm.text_005') }}</th>
                <th class="px-4 py-3 text-right font-semibold">{{ tenant_trans('confirm.quantity') }}</th>
                <th class="px-4 py-3 text-right font-semibold">{{ tenant_trans('confirm.text_007') }}</th>
                <th class="px-4 py-3 text-right font-semibold">{{ tenant_trans('confirm.amount') }}</th>
              </tr>
            </thead>
            <tbody class="{{ $headingText }}">
              <template :key="item.cart_id" x-for="item in cart">
                <tr class="{{ $panelBorder }} hover:{{ $bgSoft }} border-t transition-colors">
                  <td class="px-4 py-3" x-text="item.product?.product_name ?? item.product_name ?? '---'"></td>
                  <td class="px-4 py-3 text-right" x-text="item.quantity"></td>
                  <td class="px-4 py-3 text-right" x-text="`¥${(safePrice(item) || 0).toLocaleString()}`"></td>
                  <td class="px-4 py-3 text-right font-medium"
                    x-text="item.product?.default_price ? `¥${(item.product.default_price * (item.quantity ?? 0)).toLocaleString()}` : '¥0'">
                  </td>
                </tr>
              </template>
            </tbody>
          </table>

          <!-- Total -->
          <div class="{{ $bgSoft }} {{ $panelBorder }} border-t px-4 py-4 text-right">
            <span class="{{ $mutedText }} mr-2">合計:</span>
            <span class="{{ $brandText }} text-lg font-black">
              ¥<span x-text="cart.reduce((sum, i) => sum + safePrice(i) * safeQty(i), 0).toLocaleString()"></span>
            </span>
          </div>
        </div>
      </div>

      <!-- Footer (sticky) -->
      <div class="{{ $panelBorder }} {{ $surfaceCard }} sticky bottom-0 z-10 border-t px-6 py-4">
        <div class="flex justify-end gap-3">
          <button @click="isOrderConfirmModalOpen = false"
            class="{{ $pressNeutral }} {{ $surfaceCard }} {{ $panelBorder }} {{ $subtleText }} rounded-md border border-gray-200 px-6 py-2.5 text-sm font-medium transition-all hover:brightness-95"
            type="button">
            {{ tenant_trans('lang.cancel') ?? 'キャンセル' }}
          </button>

          <button @click="confirmOrder"
            class="{{ $brandBg }} {{ $brandShadow }} rounded-md px-8 py-2.5 text-sm font-bold text-white shadow-lg transition-all hover:brightness-105 active:scale-95"
            type="button">
            {{ tenant_trans('confirm.text_009') }}
          </button>
        </div>
      </div>
    </div>
  </div>
</div>
