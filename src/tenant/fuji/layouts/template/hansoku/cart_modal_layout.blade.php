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

  $hoverBg = $neutral['bgSoft'] ?? 'hover:bg-gray-100';
  $focusRing = $theme['focus_ring'] ?? 'focus:ring-emerald-500';

  // Accent (Emerald/Fuji Theme)
  $accentText = 'text-emerald-600';
  $accentBg = 'bg-emerald-50';
  $accentBorder = 'border-emerald-100';
@endphp

<div
  class="group relative mb-4 flex min-h-[140px] flex-col gap-4 overflow-hidden rounded-xl border border-white/20 p-4 transition-all hover:shadow-lg sm:flex-row sm:items-center sm:justify-between {{ $surfaceCard }} shadow-sm backdrop-blur-md">
  
  <!-- Left: Product Identity & Status -->
  <div class="flex flex-1 items-start gap-4 sm:items-center">
    <!-- Image Wrapper -->
    <div class="relative h-20 w-20 flex-shrink-0 sm:h-24 sm:w-24">
      <!-- prettier-ignore-start -->
      <img
        :src="item?.product?.images?.[0]?.image?.thumbnail_path ?
        ('/tenant/' + item.product.images[0].image.thumbnail_path +
        '?dt=' + getDt(item.product.images[0].image.updated_at))
        : '/tenant/no-image.png'"
        alt="" 
        class="h-full w-full rounded-lg object-cover shadow-xs border {{ $inputBorder }}"
        x-on:error="$event.target.src = '/tenant/no-image.png'" 
      />
      <!-- prettier-ignore-end -->
    </div>

    <!-- Details -->
    <div class="flex flex-1 flex-col gap-1">
      <!-- Status Badge -->
      <template x-if="item?.product?.status_message">
        <div class="inline-flex w-fit items-center rounded-full bg-red-50 px-2 py-0.5 text-[10px] font-bold text-red-600 border border-red-100 mb-1"
          x-text="item.product.status_message">
        </div>
      </template>

      <div class="flex flex-wrap items-center gap-2">
        <span class="rounded-sm bg-gray-100 px-1.5 py-0.5 text-[10px] font-medium tracking-tight text-gray-500"
          x-text="item?.product?.product_cd || '---'">
        </span>
        <template x-if="item?.product?.category_name">
           <span class="rounded-sm bg-emerald-50 px-1.5 py-0.5 text-[10px] font-medium tracking-tight text-emerald-600 border border-emerald-100"
             x-text="item?.product?.category_name">
           </span>
        </template>
      </div>

      <h3 class="text-base font-bold leading-tight {{ $headingText }} sm:text-lg"
        x-text="item?.product?.product_name || '---'">
      </h3>

      <!-- Metadata Grid -->
      <div class="mt-1 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs {{ $mutedText }}">
        <template x-if="item?.product?.size">
          <div class="flex items-center gap-1">
            <span class="opacity-70">サイズ:</span>
            <span class="font-medium {{ $subtleText }}" x-text="item.product.size"></span>
          </div>
        </template>
        <div class="flex items-center gap-1">
          <span class="opacity-70">ロット数:</span>
          <span class="font-medium {{ $subtleText }}" x-text="item?.product?.lots || '1'"></span>
        </div>
      </div>

      <!-- Price Label -->
      <div class="mt-2 flex items-baseline gap-1">
        <span class="text-xs {{ $mutedText }}">単価</span>
        <span class="text-sm font-bold {{ $headingText }}" x-text="`¥${Math.ceil(item?.product?.default_price ?? 0).toLocaleString()}`"></span>
      </div>
    </div>
  </div>

  <!-- Right: Quantity Controls & Actions -->
  <div class="mt-4 flex flex-col items-end gap-3 border-t pt-3 sm:mt-0 sm:border-0 sm:pt-0 sm:pl-6">
    
    <div class="flex flex-col items-end gap-1">
       <span class="text-[10px] font-bold uppercase tracking-wider {{ $faintText }}">金額</span>
       <span class="text-xl font-black tracking-tight {{ $headingText }}" 
         x-text="`¥${Math.ceil(item.quantity * (item?.product?.default_price ?? 0)).toLocaleString()}`">
       </span>
    </div>

    <div class="flex items-center gap-2">
      <!-- Quantity Switcher -->
      <div class="flex items-center overflow-hidden rounded-lg border {{ $inputBorder }} {{ $surfaceCard }} shadow-xs">
        <button @click="adjustCartQty(item, -1, { autoCorrect: true })"
          class="flex h-9 w-9 items-center justify-center text-lg transition-colors {{ $hoverBg }} {{ $subtleText }}"
          type="button">−</button>
        <input 
          @change="item.quantity = Math.max(1, Number(item.quantity || 1)); updateCart(item, { forceReload: true, autoCorrect: true })"
          class="h-9 w-14 border-x {{ $inputBorder }} text-center text-sm font-bold focus:outline-hidden {{ $inputText }} {{ $inputBg }}"
          min="1" type="number" x-model.number="item.quantity" />
        <button @click="adjustCartQty(item, 1, { autoCorrect: true })"
          class="flex h-9 w-9 items-center justify-center text-lg transition-colors {{ $hoverBg }} {{ $subtleText }}"
          type="button">＋</button>
      </div>

      <!-- Action Buttons -->
      <div class="flex items-center gap-1 ml-2">
        <button @click="editCartItem(item)" 
          class="flex h-9 w-9 items-center justify-center rounded-lg border {{ $inputBorder }} {{ $surfaceCard }} {{ $subtleText }} shadow-xs transition-all hover:bg-gray-100 hover:text-emerald-600"
          title="Edit">
          <svg class="h-4 w-4" fill="none" stroke-width="2" stroke="currentColor" viewBox="0 0 24 24">
            <path d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z" />
          </svg>
        </button>
        <button @click="removeFromCart(item?.cart_id, item?.product)"
          class="flex h-9 w-9 items-center justify-center rounded-lg border {{ $inputBorder }} {{ $surfaceCard }} text-red-500 shadow-xs transition-all hover:bg-red-50 hover:text-red-700"
          title="Remove">
          <svg class="h-4 w-4" fill="none" stroke-width="2" stroke="currentColor" viewBox="0 0 24 24">
            <path d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
          </svg>
        </button>
      </div>
    </div>
  </div>
</div>