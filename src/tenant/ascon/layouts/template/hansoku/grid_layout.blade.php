@php
 // Use theme system variables instead of TenantContext color parsing
 $buttonBgColor = $bgClass ?? 'bg-emerald-600';
 $brandText = $text['600'] ?? 'text-emerald-600';
 $brandStroke = $stroke['600'] ?? 'stroke-emerald-600';
 $brandStroke600 = $stroke['600'] ?? 'stroke-emerald-600';
 $brandText600 = $text['600'] ?? 'text-emerald-600';
@endphp

<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
 <template :key="`grid-${product?.product_id ?? 'x'}-${index}`" x-for="(product, index) in (typeof products !== 'undefined' && Array.isArray(products) ? products : [])">
 <div @click="openProductDetail(product)"
 class="rounded-lg bg-white p-4 shadow-xs transition hover:shadow-md" style="cursor:pointer">
 <!-- Thumbnail -->
 <img :src="product?.thumbnail_url || '/tenant/no-image.png'" alt=""
 class="mx-auto h-40 w-full rounded-sm border border-gray-200 bg-gray-50 object-contain" loading="lazy"
 x-on:error="$event.target.src = '/tenant/no-image.png'" />

 <!-- Info -->
 <div class="mt-3">
 <div class="text-sm text-gray-500" x-text="product.product_cd || ''"></div>
 <div class="truncate text-sm font-medium text-gray-900" x-text="product?.product_name || '---'"></div>
 <!-- <div class="text-sm text-gray-500" x-text="product.size || ''"></div> -->
 <div class="mt-0.5 flex gap-4 text-xs text-gray-500">
 <div>
 サイズ：<span x-text="product.size || ''"></span>
 </div>
 <div>
 ロット数：<span x-text="product.lots || ''"></span>
 </div>
 <div>
 出荷日数：<span x-text="product.shipping_days || ''"></span>
 </div>
 </div>
 <div class="text-sm text-gray-500"
 x-text="`¥${((product?.default_price ?? product?.price ?? 0)).toLocaleString('ja-JP')}`"></div>
 </div>

 <!-- Actions -->
 <div class="mt-2 flex justify-end gap-2">
 {{-- Visibility by permission is controlled client-side (window.UserPermissions) so cached layout HTML works for all users --}}
 <button
 x-show="window.UserPermissions && window.UserPermissions.DL_STANDARD_ORDER_DATA"
 :class="[
 'flex h-8 w-8 items-center justify-center rounded-sm border transition',
 product.downloaded ?
 '{{ $buttonBgColor }} text-white border-transparent' :
 'bg-white {{ $brandText600 }} border-gray-300',
 !product.can_dl ? 'opacity-50 cursor-not-allowed' : 'hover:opacity-80'
 ]"
 :disabled="!product.can_dl" :title="product.downloaded ? 'ダウンロードから削除' : 'ダウンロードに追加'"
 @click.stop="product.can_dl && toggleDownloadProduct(product)" type="button">
 <svg :class="product.downloaded ? 'stroke-white' : '{{ $brandStroke600 }}'" class="h-5 w-5" fill="none"
 stroke-linecap="round" stroke-linejoin="round" stroke-width="2" stroke="currentColor" viewBox="0 0 24 24"
 xmlns="http://www.w3.org/2000/svg">
 <path d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2" />
 <polyline points="7 10 12 15 17 10" />
 <line x1="12" x2="12" y1="4" y2="15" />
 </svg>
 </button>

 <button
 x-show="window.UserPermissions && window.UserPermissions.CREATE_STANDARD_ORDER"
 :class="[
 'ml-2 flex h-8 w-8 items-center justify-center rounded-sm border text-sm transition',
 !product.can_order ?
 'bg-gray-200 text-gray-400 border-gray-300 cursor-not-allowed opacity-60' :
 (product.added ?
 '{{ $buttonBgColor }} text-white border-transparent hover:opacity-80' :
 'bg-white {{ $brandText600 }} border-gray-300 hover:opacity-80')
 ]"
 :disabled="!product.can_order" @click.stop="if (product.can_order) toggleCartProduct(product)" type="button">
 <!-- Icon: (Added ? Check : Cart+Plus) -->
 <template x-if="product.added">
 <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
 <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
 </svg>
 </template>
 <template x-if="!product.added">
 <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
 <path stroke-linecap="round" stroke-linejoin="round"
 d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z" />
 <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3m0 0v3m0-3h3m-3 0H9" />
 </svg>
 </template>
 </button>
 </div>
 </div>
 </template>
</div>