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
@endphp

<section>
 <div class="mb-4 border-b {{ $panelBorder }} pb-2 text-sm font-semibold {{ $headingText }}" x-text="category.name"></div>

 <div class="space-y-4">
 <template x-for="(product, index) in category.products" :key="product.cart_id">
 <div
 class="flex flex-col gap-4 rounded-sm border {{ $panelBorder }} {{ $surfaceCard }} p-4 shadow-xs transition hover:shadow-md active:shadow sm:flex-row"
 x-data="{
 item: product,
 days: 0,
 subtotal: 0,
 debounce(fn, ms=350){ let t; return (...args)=>{ clearTimeout(t); t=setTimeout(()=>fn.apply(this,args), ms) }},
 
 recalc(){
 // Hansoku simple recalc (price * qty), ceiled (繰り上げ)
 const unit = Number(this.item?.product?.default_price || 0);
 const qty = Math.max(0, Number(this.item?.quantity || 0));
 this.subtotal = Math.ceil(unit * qty);
 // Dispatch if needed (Rental uses it for summary, Hansoku might not need it but safe to add)
 },

 _pushQtyUpdate:null,
 async pushUpdate(){
 try{ 
 const parent = this.$root.__x.$data; 
 // Hansoku usually doesn't need dates in updateCart unless specified
 await parent.updateCart(this.item, { autoCorrect: true });
 }
 catch(e){ console.warn('updateCart failed', e) }
 },
 onQtyChanged(){
 // Basic sanity check
 if(!Number.isFinite(Number(this.item.quantity)) || Number(this.item.quantity) < 1){ 
 this.item.quantity = 1; 
 }
 this.recalc(); 
 (this._pushQtyUpdate ??= this.debounce(()=>this.pushUpdate(), 350))();
 }
 }"
 x-init="
 if(!item.quantity && item.quantity !== 0) item.quantity = 1;
 recalc();
 $watch(() => item?.quantity, () => recalc());
 ">

 <!-- 写真 -->
 <div
 class="flex h-20 w-20 shrink-0 select-none items-center justify-center rounded-sm bg-gray-100 text-xs text-gray-400">
 <img
 :src="(item.product?.images && item.product.images.length > 0 && item.product.images[0]?.image?.thumbnail_path)
 ? ('/tenant/' + item.product.images[0].image.thumbnail_path + '?dt=' + getDt(item.product.images[0].image?.updated_at))
 : '/tenant/no-image.png'"
 alt="" class="max-h-full max-w-full object-contain" loading="lazy"
 x-on:error="$el.src = '/tenant/no-image.png'" />
 </div>

 <!-- 商品情報 -->
 <div class="flex-1 space-y-1 text-sm text-gray-700">
 <div class="flex items-center space-x-2">
 <div class="flex flex-wrap gap-2">
 <span class="col-span-full mt-2 select-text self-center font-mono text-xs tracking-wider {{ $faintText }}"
 x-text="item.product.product_cd">
 </span>
 </div>
 </div>

 <div class="font-semibold {{ $headingText }}" x-text="item.product.product_name"></div>
 <!-- 発注不可メッセージ（赤字） -->
 <template x-if="item?.product?.status_message">
 <p aria-live="polite" class="mt-1 text-xs font-semibold text-red-600"
 x-text="item.product.status_message">
 </p>
 </template>

 <div class="mt-0.5 flex gap-3 text-xs {{ $mutedText }}">
 <div>
 サイズ：<span x-text="item.product.size || ''"></span>
 </div>
 <div>
 ロット数：<span x-text="item.product.lots || ''"></span>
 </div>
 <div>
 出荷日数：<span x-text="item.product.shipping_days || ''"></span>
 </div>
 </div>
 <!-- 納期 + カート件数入力 + 削除 -->
  <div class="mt-2 flex flex-col gap-4 sm:flex-row sm:items-center">
    <div class="flex items-center gap-2">
      <label class="shrink-0 whitespace-nowrap text-xs font-medium {{ $subtleText }}" for="deliveryDate">
        納期希望日
      </label>

      <!-- date input -->
      <input @change="ensureDeliveryValid(item)"
        class="{{ $inputBorder }} {{ $focusRing }} w-25 rounded-sm border border-gray-200 px-2 py-1 text-sm focus:outline-hidden"
        id="deliveryDate" type="date" lang="{{ str_replace('_', '-', app()->getLocale()) }}" x-bind:min="deliveryMinDateFor(item.product)" x-init="if (!item.deliveryDate) {
        item.deliveryDate = deliveryMinDateFor(item.product);
      }" x-model="item.deliveryDate" />
    </div>

    <!-- カート件数「入力」：値が変わるとAPIにPOST（デバウンス） -->
    <div class="flex items-center gap-2">
      <span class="text-xs {{ $subtleText }}">数量</span>

      <div class="w-20">
        <input aria-label="数量"
          class="{{ $inputBorder }} {{ $focusRing }} w-full rounded-sm border border-gray-200 px-2 py-1 text-right text-sm focus:outline-hidden"
          type="number" min="1" step="1" x-model.number="item.quantity" x-on:change.stop="onQtyChanged()" />
      </div>

      <span class="{{ $mutedText }} text-xs">件</span>
    </div>
    
    <!-- 削除 -->
    <div class="flex justify-end sm:ml-auto">
      <button :on-click="'$event.stopPropagation(); removeProduct(item.cart_id)'"
        @click="$event.stopPropagation(); removeProduct(item.cart_id)"
        class="flex items-center gap-1 rounded-sm border border-red-300 bg-white px-2 py-1 text-xs font-semibold text-red-600 hover:bg-red-50 active:bg-red-100"
        type="button">
        {{ tenant_trans('lang.delete') ?? '削除' }}
      </button>
    </div>
  </div>
 <div class="mt-1 flex items-start gap-1 text-[11px] leading-relaxed {{ $mutedText }}">
 <span
 class="mt-[1px] inline-flex h-4 w-4 items-center justify-center rounded-full bg-gray-100 text-[10px] text-red-600">※</span>
 <p>
 納期希望日は商品の「発送日数」をもとに自動計算されます。土日・祝日を選択した場合は、次の営業日に自動調整されます。
 </p>
 </div>
 </div>

  <!-- 価格情報 -->
  <div class="flex flex-row items-center justify-between border-t {{ $panelBorder }} pt-3 sm:shrink-0 sm:flex-col sm:items-end sm:justify-between sm:border-t-0 sm:pt-0">
    <div class="whitespace-nowrap text-right text-sm font-semibold {{ $accentText }}">
      <div>
        ¥<span x-text="Math.ceil(item.product.default_price ?? 0).toLocaleString('ja-JP')"></span>
      </div>
    </div>

    <div class="flex flex-col items-end gap-1">
      <div class="whitespace-nowrap text-xs {{ $mutedText }}">
        数量: <span x-text="item?.quantity ?? 0"></span>
      </div>

      <div class="whitespace-nowrap text-xs font-bold {{ $accentText }}">
        小計: ¥
        <span x-text="subtotal.toLocaleString('ja-JP')"></span>
      </div>
    </div>
  </div>
 </div>
 </template>
 </div>
</section>