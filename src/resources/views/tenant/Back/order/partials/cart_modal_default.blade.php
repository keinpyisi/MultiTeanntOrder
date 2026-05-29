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
  $focusRing = $theme['focus_ring'] ?? 'focus:ring-emerald-500';
@endphp
<div class="group relative flex items-center justify-between gap-3 px-4 py-3 transition-all hover:bg-gray-50/50">
  <!-- Left: image & info -->
  <div class="flex min-w-0 flex-1 items-center gap-3">
    <div class="relative shrink-0">
      <img
        :src="item?.product?.images?.[0]?.image?.thumbnail_path ?
            ('/tenant/' + item.product.images[0].image.thumbnail_path +
                '?dt=' + (item.product.images[0].image.updated_at || Date.now()))
        : ' / tenant / no - image.png '"
        alt="" class="h-12 w-12 rounded-xl border border-gray-100 bg-white object-cover shadow-sm"
        x-on:error="$event.target.src = '/tenant/no-image.png'" />
    </div>
    <div class="min-w-0 flex-1">
      <template x-if="item?.product?.status_message">
        <div class="mb-0.5 text-[10px] font-bold uppercase tracking-tight text-red-500"
          x-text="item.product.status_message"></div>
      </template>
      <div class="{{ $headingText }} mb-0.5 truncate text-sm font-bold leading-tight"
        x-text="item?.product?.product_name || '---'"></div>
      <div class="flex items-center gap-2">
        <span class="text-[10px] font-black text-gray-400" x-text="item?.product?.product_cd || ''"></span>
        <span class="h-1 w-1 rounded-full bg-gray-200"></span>
        <span class="{{ $accentText }} text-xs font-black"
          x-text="`¥${((item?.product?.default_price ?? 0)).toLocaleString()}`"></span>
      </div>
    </div>
  </div>

  <!-- Right: qty & actions -->
  <div class="flex shrink-0 items-center gap-3">
    <!-- Qty Selector -->
    <div class="flex items-center gap-1 rounded-lg border border-gray-200/50 bg-gray-100/80 p-0.5 shadow-inner">
      <button :disabled="item.quantity <= 1" @click="adjustCartQty(item, -1, { autoCorrect: true })"
        class="flex h-6 w-6 items-center justify-center rounded-md bg-white text-gray-600 shadow-sm hover:text-emerald-600 active:scale-90 disabled:opacity-30">
        <svg class="h-3 w-3" fill="none" stroke-width="3" stroke="currentColor" viewBox="0 0 24 24">
          <path d="M20 12H4" />
        </svg>
      </button>

      <input
        @change="item.quantity = Math.max(1, Number(item.quantity || 1)); updateCart(item, { forceReload: true, autoCorrect: true })"
        class="{{ $inputText }} w-8 border-0 bg-transparent p-0 text-center text-xs font-black tabular-nums focus:ring-0"
        min="1" type="number" x-model.number="item.quantity" />

      <button @click="adjustCartQty(item, 1, { autoCorrect: true })"
        class="flex h-6 w-6 items-center justify-center rounded-md bg-white text-gray-600 shadow-sm hover:text-emerald-600 active:scale-90">
        <svg class="h-3 w-3" fill="none" stroke-width="3" stroke="currentColor" viewBox="0 0 24 24">
          <path d="M12 4v16m8-8H4" />
        </svg>
      </button>
    </div>

    <!-- Actions -->
    <div class="flex items-center gap-1">
      <button @click="editCartItem(item)"
        class="flex h-8 w-8 items-center justify-center rounded-lg text-gray-400 transition-colors hover:bg-emerald-50 hover:text-emerald-600"
        title="編集">
        <svg class="h-4 w-4" fill="none" stroke-width="2.5" stroke="currentColor" viewBox="0 0 24 24">
          <path d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"
            stroke-linecap="round" stroke-linejoin="round" />
        </svg>
      </button>
      <button @click="removeFromCart(item?.cart_id, item?.product)"
        class="flex h-8 w-8 items-center justify-center rounded-lg text-red-300 transition-colors hover:bg-red-50 hover:text-red-600"
        title="削除">
        <svg class="h-4 w-4" fill="none" stroke-width="2.5" stroke="currentColor" viewBox="0 0 24 24">
          <path
            d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"
            stroke-linecap="round" stroke-linejoin="round" />
        </svg>
      </button>
    </div>
  </div>
</div>
