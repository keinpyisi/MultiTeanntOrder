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
 $accentText700 = $text['700'] ?? 'text-emerald-700';
 $accentBg = $bg['50'] ?? 'bg-emerald-50';
 $accentBorder = $border['200'] ?? 'border-emerald-200';
 $focusRing = $theme['focus_ring'] ?? 'focus:ring-emerald-500';

 // Derived styles
 $chipSoftClass = "{$accentBg} {$accentText700} ring-1 ring-inset {$accentBorder}";
@endphp

<section>
 <div class="mb-4 border-b {{ $panelBorder }} pb-2 text-sm font-semibold {{ $headingText }}" x-text="category.name"></div>
 <div class="space-y-4">
 <template x-for="(row, index) in category.products" :key="row.cart_id">
 <div class="flex gap-4 rounded-sm border {{ $panelBorder }} {{ $surfaceCard }} p-4 shadow-xs transition hover:shadow-md active:shadow"
 x-data="{
 item: row,
 days: 0,
 subtotal: 0,
 rentalFee: null,
 ensureTenantDefine(){
 if(!this.item.tenant_define || typeof this.item.tenant_define!=='object'){ this.item.tenant_define = {} }
 if(!this.item.tenant_define.item_1 && this.item.item_1){ this.item.tenant_define.item_1 = this.item.item_1 }
 if(!this.item.tenant_define.item_2 && this.item.item_2){ this.item.tenant_define.item_2 = this.item.item_2 }
 },
 debounce(fn, ms=350){ let t; return (...args)=>{ clearTimeout(t); t=setTimeout(()=>fn.apply(this,args), ms) }},

 async fetchRentalCalculation(){
 const productId = this.item?.product?.product_id;
 const quantity = this.item?.quantity || 1;
 const startDate = this.item?.tenant_define?.item_1;
 const endDate = this.item?.tenant_define?.item_2;

 if(!productId || !startDate || !endDate){
 this.rentalFee = null;
 this.days = 0;
 this.subtotal = 0;
 return;
 }

 try{
 const response = await axios.post(`/api/backend/${window.tenant?.tenant_name || window.location.pathname.split('/')[2] || 'default'}/calculate-rental`, {
 product_id: productId,
 quantity: quantity,
 start_date: startDate,
 end_date: endDate,
 });

 if(response.data.data.success && response.data.data.calculated?.rental_fee){
 this.rentalFee = response.data.data.calculated.rental_fee;
 this.days = this.rentalFee.days || 0;
 this.subtotal = this.rentalFee.base_price || 0;

 // tell the parent
 this.$dispatch('cart-metrics', {
 cart_id: this.item?.cart_id,
 days: this.days,
 tierPrice: this.rentalFee.tier?.price || 0,
 subtotal: this.subtotal,
 });
 }
 } catch(error){
 console.error('Rental calculation failed:', error);
 this.rentalFee = null;
 }
 },

 _pushQtyUpdate:null,_pushDateUpdate:null,
 async pushUpdate({ sendDates=false } = {}){
 try{ const parent = this.$root.__x.$data; await parent.updateCart(this.item, { sendDates, autoCorrect: true }) }
 catch(e){ console.warn('updateCart failed', e) }
 },
 onDatesChanged(){ this.fetchRentalCalculation(); (this._pushDateUpdate ??= this.debounce(()=>this.pushUpdate({sendDates:true}),350))() },
 onQtyChanged(){
 if(!Number.isFinite(Number(this.item.quantity))||Number(this.item.quantity)<1){ this.item.quantity = 1 }
 this.fetchRentalCalculation(); (this._pushQtyUpdate ??= this.debounce(()=>this.pushUpdate({sendDates:false}),350))()
 }
 }"
 x-init="
 ensureTenantDefine();
 if(!item.quantity && item.quantity !== 0) item.quantity = 1;
 fetchRentalCalculation();
 $watch(() => item?.tenant_define?.item_1, () => fetchRentalCalculation());
 $watch(() => item?.tenant_define?.item_2, () => fetchRentalCalculation());
 $watch(() => item?.quantity, () => fetchRentalCalculation());
 ">

 <!-- 左: 画像 -->
 <div class="flex h-20 w-20 shrink-0 select-none items-center justify-center rounded-sm bg-gray-100 text-xs text-gray-400"
 x-on:click="openProductDetail(row.product)">
 <img
 :src="(row?.product?.images?.length > 0 && row.product.images[0]?.image?.thumbnail_path) ? ('/tenant/' + row.product.images[0].image.thumbnail_path + '?dt=' + (row.product.images[0].image?.updated_at ? getDt(row.product.images[0].image.updated_at) : Date.now())) : '/tenant/no-image.png'"
 alt="" class="max-h-full max-w-full object-contain" loading="lazy"
 x-on:error="$el.src = '/tenant/no-image.png'" />
 </div>

 <!-- 中: 商品情報 -->
 <div class="flex-1 space-y-1 text-sm text-gray-700">
 <div class="flex items-center space-x-2">
 <div class="flex flex-wrap gap-2">
 <!-- 店舗グループ -->
 <template x-for="g in row?.product?.product_categories?.store_groups"
 :key="g?.store_group?.store_group_id || g?.store_group_id">
 <span
 class="{{ $chipSoftClass }} inline-block select-none whitespace-nowrap rounded-sm px-3 py-1 text-center text-xs font-medium"
 x-text="g?.store_group?.group_name ?? g?.group_name ?? ''"></span>
 </template>

 <span class="col-span-full mt-2 select-text self-center font-mono text-xs tracking-wider {{ $faintText }}"
 x-text="row?.product?.product_cd ?? ''"></span>
 </div>
 </div>

 <div class="font-semibold {{ $headingText }}" x-text="row?.product?.product_name ?? ''"></div>

 <!-- 発注不可メッセージ -->
 <template x-if="row?.product?.status_message">
 <p aria-live="polite" class="mt-1 text-xs font-semibold text-red-600" x-text="row.product.status_message">
 </p>
 </template>

 <div class="flex items-center space-x-2">
 <div class="flex flex-wrap gap-2">
 <!-- 部門 -->
 <template x-for="d in row?.product?.depts" :key="d?.dept?.dept_id || d?.dept_id">
 <span
 class="inline-block select-none whitespace-nowrap rounded-sm border border-red-300 px-3 py-1 text-center text-xs text-red-600"
 x-text="d?.dept?.dept_name ?? ''"></span>
 </template>
 </div>
 </div>

 <div class="text-xs {{ $mutedText }}" x-text="row?.product?.size ?? ''"></div>
 <!-- Hidden delivery date (auto-sync with bulkDeliveryDate if applicable) -->
 <input type="hidden" x-model="item.deliveryDate"
 x-init="if (!item.deliveryDate && bulkDeliveryDate) item.deliveryDate = bulkDeliveryDate"
 :value="item.deliveryDate || ''" />

 <!-- レンタル日付 + 数量 + 削除 -->
 <div class="mt-2 flex flex-wrap items-center gap-4 select-none">
 <label
 class="shrink-0 whitespace-nowrap text-xs font-medium {{ $subtleText }}">{{ tenant_trans('cart_detail_layout.text_006') }}</label>
 <input class="{{ $inputBorder }} {{ $focusRing }} w-40 rounded-sm border border-gray-200 px-2 py-1 focus:outline-hidden" type="date" lang="{{ str_replace('_', '-', app()->getLocale()) }}"
 x-model="item.tenant_define.item_1" x-on:change.stop="onDatesChanged()" />

 <label
 class="shrink-0 whitespace-nowrap text-xs font-medium {{ $subtleText }}">{{ tenant_trans('cart_detail_layout.text_007') }}</label>
 <input class="{{ $inputBorder }} {{ $focusRing }} w-40 rounded-sm border border-gray-200 px-2 py-1 focus:outline-hidden" type="date" lang="{{ str_replace('_', '-', app()->getLocale()) }}"
 x-model="item.tenant_define.item_2" x-on:change.stop="onDatesChanged()" />

 <!-- 数量 -->
 <div x-on:click.stop.prevent="true" class="flex items-center gap-2">
 <span class="text-xs {{ $subtleText }}">{{ tenant_trans('cart_detail_layout.quantity') }}</span>
 <input aria-label="{{ tenant_trans('cart_detail_layout.quantity') }}"
 class="{{ $inputBorder }} {{ $focusRing }} w-20 rounded-sm border border-gray-200 px-2 py-1 text-right focus:outline-hidden"
 type="number" min="1" step="1" x-model.number="item.quantity" x-on:change.stop="onQtyChanged()" />
 <span class="{{ $mutedText }} text-xs">{{ tenant_trans('cart_detail_layout.text_009') }}</span>
 </div>

 <!-- 削除 -->
 <button :on-click="'$event.stopPropagation(); removeProduct(item.cart_id)'"
 @click="$event.stopPropagation(); removeProduct(item.cart_id)"
 class="flex items-center gap-1 rounded-sm border border-red-300 bg-white px-2 py-1 text-xs font-semibold text-red-600 hover:bg-red-50 active:bg-red-100"
 type="button">
 <svg aria-hidden="true" class="h-4 w-4" fill="none" stroke-width="2" stroke="currentColor"
 viewBox="0 0 24 24">
 <path d="M6 18L18 6M6 6l12 12" stroke-linecap="round" stroke-linejoin="round" />
 </svg>
 {{ tenant_trans('lang.delete') ?? '削除' }}
 </button>
 </div>
 </div>

 <!-- 右: 価格情報（tier × 日数 × 数量） -->
 <div class="flex shrink-0 flex-col items-end justify-between">
 <div class="whitespace-nowrap text-right text-sm font-semibold {{ $accentText700 }}">
 <div>単価: ¥<span x-text="(rentalFee?.tier?.price || 0).toLocaleString('ja-JP')"></span></div>
 <div class="whitespace-nowrap text-xs {{ $mutedText }}">
 <span x-text="days"></span>日 × 数量: <span x-text="item?.quantity ?? 1"></span>
 </div>
 <div class="whitespace-nowrap text-xs font-bold {{ $accentText700 }}">
 小計: ¥<span x-text="subtotal.toLocaleString('ja-JP')"></span>
 </div>
 </div>
 </div>
 </div>
 </template>
 </div>


</section>