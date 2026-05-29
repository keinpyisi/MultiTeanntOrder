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
 $focusRing = $theme['focus_ring'] ?? 'focus:ring-emerald-500';
 // Accent colors if needed, though hansoku seemed neutral
 $accentText = $text['600'] ?? 'text-emerald-600';
@endphp
<div class="flex items-center justify-between gap-3 px-3 py-4">
 <!-- Left: image & info -->
 <div class="flex items-center gap-3">
 <!-- prettier-ignore-start -->
 <img
 :src="item?.product?.images?.[0]?.image?.thumbnail_path ?
 ('/tenant/' + item.product.images[0].image.thumbnail_path +
 '?dt=' + getDt(item.product.images[0].image.updated_at))
 : '/tenant/no-image.png'"
 alt="" class="h-12 w-12 rounded-sm border border-gray-200 object-cover {{ $inputBorder }} {{ $inputBg }}"
 x-on:error="$event.target.src = '/tenant/no-image.png'" />
 <!-- prettier-ignore-end -->
 <div>
 <template x-if="item?.product?.status_message">
 <div class="text-sm font-medium text-red-600" x-text="item.product.status_message || '---'">
 </div>
 </template>
 <div class="text-xs {{ $mutedText }}" x-text="item?.product?.product_cd || ''"></div>
 <div class="text-sm font-medium {{ $headingText }}">
 <span x-text="item?.product?.product_name || '---'"></span>
 <div class="text-xs {{ $mutedText }}" x-text="item?.product?.size || ''"></div>
 <div class="text-xs {{ $mutedText }}">
 ロット数：<span x-text="item?.product?.lots || ''"></span>
 </div>
 </div>
 <div class="text-xs {{ $mutedText }}" x-text="`¥${((item?.product?.default_price ?? 0)).toLocaleString()}`">
 </div>
 </div>
 </div>

 <!-- Right: qty / edit / remove -->
 <div class="flex items-center gap-1">
 <!-- − -->
 <button @click="adjustCartQty(item, -1, { autoCorrect: true })"
 class="{{ $inputBorder }} {{ $surfaceCard }} {{ $subtleText }} {{ $hoverBg }} rounded-sm border border-gray-200 px-2 py-1 text-sm transition-colors"
 type="button">−</button>

 <!-- qty -->
 <input @change="item.quantity = Math.max(1, Number(item.quantity || 1)); updateCart(item, { forceReload: true, autoCorrect: true })"
 class="{{ $focusRing }} {{ $inputBg }} {{ $inputText }} {{ $inputBorder }} w-16 rounded-sm border border-gray-200 px-2 py-1 text-center text-base focus:outline-hidden focus:ring-2"
 min="1" type="number" x-model.number="item.quantity" />

 <!-- ＋ -->
 <button @click="adjustCartQty(item, 1, { autoCorrect: true })"
 class="{{ $inputBorder }} {{ $surfaceCard }} {{ $subtleText }} {{ $hoverBg }} rounded-sm border border-gray-200 px-2 py-1 text-sm transition-colors"
 type="button">＋</button>

 <!-- Edit -->
 <button @click="editCartItem(item)" aria-label="Edit item"
 class="{{ $focusRing }} {{ $subtleText }} hover:{{ $headingText }} ml-2 rounded-sm bg-transparent px-2 py-1 transition-colors focus:outline-hidden"
 title="Edit" type="button">
 <svg aria-hidden="true" class="h-5 w-5" fill="none" stroke-width="1.5" stroke="currentColor"
 viewBox="0 0 24 24">
 <path
 d="M21.28 6.4 11.74 15.94c-.95.95-3.77 1.39-4.4.76-.63-.63-.2-3.45.75-4.4L17.64 2.75c.236-.257.521-.464.838-.607.318-.144.661-.221 1.01-.228.348-.007.694.055 1.017.186.323.13.616.325.862.572.246.247.44.541.57.865.13.324.193.671.185 1.02-.008.348-.086.691-.23 1.008-.145.318-.352.602-.61.837Z" />
 <path d="M11 4H6a4 4 0 0 0-4 4v10a4 4 0 0 0 4 4h11c2.21 0 3-1.8 3-3v-5" />
 </svg>
 </button>

 <!-- Remove -->
 <button @click="removeFromCart(item?.cart_id, item?.product)" aria-label="Remove item"
 class="{{ $focusRing }} ml-1 rounded-sm px-2 py-1 text-red-500 transition-colors hover:text-red-700 focus:outline-hidden"
 title="Remove" type="button">
 <svg aria-hidden="true" class="h-5 w-5" fill="none" stroke-width="2" stroke="currentColor"
 viewBox="0 0 24 24">
 <path d="M6 18L18 6M6 6l12 12" stroke-linecap="round" stroke-linejoin="round" />
 </svg>
 </button>
 </div>
 </div>