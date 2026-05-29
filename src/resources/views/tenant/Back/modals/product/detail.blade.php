@php
  $isDark = $theme['is_dark'] ?? false;
  $hue = $neutralHue ?? 'slate';
  $headingText = $neutral['textStrong'] ?? 'text-gray-900';
  $subtleText = $neutral['textSubtle'] ?? 'text-gray-700';
  $mutedText = $neutral['textMuted'] ?? 'text-gray-500';
  $faintText = $neutral['textFaint'] ?? 'text-gray-400';
  $panelBorder = $neutral['border'] ?? 'border-gray-200';
  $bgSoft = $neutral['bgSoft'] ?? 'bg-gray-50';
  $surfaceCard = $surface['card'] ?? 'bg-white';

  $themeColor = $theme['name'] ?? 'emerald';

  // Use proper theme button classes that handle both solid colors and gradients
  $btnPrimary = $btn ?? "bg-{$themeColor}-600 hover:bg-{$themeColor}-700 text-white";
  $ringPrimary = "ring-{$themeColor}-300";
  $borderPrimary = "border-{$themeColor}-600";
  $focusRing = "focus-visible:ring-{$themeColor}-400";
  $ringCls = "ring-{$themeColor}-500";
  $spinnerColor = "text-{$themeColor}-600";
  $modalFooterBg = $isDark ? 'bg-gray-900/90' : 'bg-white/90';

  $detailPriceTypeLabels = \App\Models\Tenant\Back\ProductPrice::getTypeLabels();
@endphp
<template x-teleport="body">
  <!-- Entire content inside this conditional -->
  <template x-if="typeof selectedProduct !== 'undefined' && selectedProduct">
    <div aria-labelledby="product-detail-title" aria-modal="true"
      class="backdrop-blur-xs fixed inset-x-0 bottom-0 top-16 z-[12200] flex items-start justify-center overflow-y-auto bg-black/60 p-0 sm:inset-0 sm:items-center sm:p-4"
      role="dialog" tabindex="-1" x-on:click.away="closeModal()"
      x-on:keydown.arrow-left.window.stop.prevent="allImages.length && (previewImageIndex = (previewImageIndex - 1 + allImages.length) % allImages.length)"
      x-on:keydown.arrow-right.window.stop.prevent="allImages.length && (previewImageIndex = (previewImageIndex + 1) % allImages.length)"
      x-on:keydown.escape.window="closeModal()" x-show="activeModal === 'detail'" x-transition:enter-end="opacity-100"
      x-transition:enter-start="opacity-0" x-transition:enter="duration-200 ease-out" x-transition:leave-end="opacity-0"
      x-transition:leave-start="opacity-100" x-transition:leave="duration-150 ease-in">
      <div
        class="{{ $surfaceCard }} {{ $isDark ? 'ring-white/10' : 'ring-black/5' }} relative mx-auto flex h-full max-h-full w-full max-w-4xl flex-col overflow-hidden rounded-none shadow-2xl ring-1 sm:my-0 sm:max-h-[min(92dvh,920px)] sm:rounded-xl"
        x-init="$nextTick(() => $refs.closeBtn?.focus())" x-transition:enter-end="opacity-100 scale-100 translate-y-0"
        x-transition:enter-start="opacity-0 scale-75 translate-y-1"
        x-transition:enter="duration-300 ease-[cubic-bezier(0.175,0.885,0.32,1.275)]"
        x-transition:leave-end="opacity-0 scale-90 translate-y-1"
        x-transition:leave-start="opacity-100 scale-100 translate-y-0" x-transition:leave="duration-200 ease-in">
        <!-- Close button -->
        <button aria-label="{{ tenant_trans('lang.close') ?? '閉じる' }}"
          class="focus-visible:{{ $ringCls ?? 'ring-emerald-500' }} {{ $panelBorder }} {{ $surfaceCard }} {{ $mutedText }} hover:{{ $bgSoft }} hover:{{ $subtleText }} shadow-xs focus:outline-hidden absolute right-3 top-3 z-20 rounded-md border border-gray-200 p-2 focus-visible:ring-2 focus-visible:ring-offset-2"
          type="button" x-on:click="closeModal(); selectedProduct = null;" x-ref="closeBtn">
          <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
            <path
              d="M13.41 12 19 6.41A1 1 0 0 0 17.59 5L12 10.59 6.41 5A1 1 0 0 0 5 6.41L10.59 12 5 17.59A1 1 0 0 0 6.41 19L12 13.41 17.59 19A1 1 0 0 0 19 17.59Z" />
          </svg>
        </button>

        <div class="flex min-h-0 flex-1 flex-col overflow-hidden md:flex-row">
          <!-- Left Panel -->
          <div
            class="{{ $panelBorder }} {{ $bgSoft }} flex max-h-[40vh] w-full shrink-0 flex-col items-center justify-center overflow-y-auto border-b p-3 text-center sm:max-h-none sm:p-6 md:w-1/2 md:border-b-0 md:border-r lg:w-2/5">
            <template x-if="allImages.length && previewImageIndex < allImages.length">
              <div class="relative h-40 w-40 sm:h-56 sm:w-56 md:h-64 md:w-64">
                <div class="{{ $surfaceCard }} absolute inset-0 grid place-items-center" x-show="loadingImage">
                  <svg class="{{ $mutedText }} h-8 w-8 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="4"
                      stroke="currentColor">
                    </circle>
                    <path class="opacity-75" d="M4 12a8 8 0 018-8v8H4z" fill="currentColor"></path>
                  </svg>
                </div>

                <img
                  :alt="allImages[previewImageIndex]?.type === 'chirashi' ?
                      (Lang?.lang?.chirashi_image || tenant_trans('lang.chirashi_image')) :
                      (Lang?.lang?.product_image || tenant_trans('lang.product_image'))"
                  :src="'/tenant/' + allImages[previewImageIndex]?.path +
                      '?dt=' + (allImages[previewImageIndex]?.dt || Date.now())" class="{{ $panelBorder }} {{ $surfaceCard }} shadow-xs h-full w-full rounded-lg border border-gray-200 object-contain transition-transform duration-200 will-change-transform hover:scale-[1.01]" draggable="false" x-on:error="typeof clearImageLoadTimeout === 'function ' && clearImageLoadTimeout(); loadingImage = false"
                  x-on:load="typeof clearImageLoadTimeout === 'function' && clearImageLoadTimeout(); loadingImage = false" />
              </div>
            </template>

            <!-- Fallback for no images -->
            <template x-if="allImages.length === 0">
              <div class="relative h-40 w-40 sm:h-56 sm:w-56 md:h-64 md:w-64">
                <img alt="No Image"
                  class="{{ $panelBorder }} {{ $surfaceCard }} shadow-xs h-full w-full rounded-lg border border-gray-200 object-contain"
                  src="/tenant/no-image.png" />
              </div>
            </template>

            <div
              class="mt-3 grid max-h-28 w-full max-w-sm grid-cols-6 gap-1.5 overflow-y-auto sm:mt-6 sm:max-h-40 sm:gap-2 md:max-h-none">
              <template :key="img?.path || i" x-for="(img, i) in allImages">
                {{-- prettier-ignore-start --}}
 <button
 :aria-current="previewImageIndex === i" 
 :class="previewImageIndex === i ? '{{ $surfaceCard }} {{ $borderPrimary }} ring-1 {{ $ringPrimary }}':'{{ $isDark ? 'bg-gray-800' : 'bg-gray-100' }} hover:{{ $isDark ? 'bg-gray-700' : 'bg-gray-200' }} {{ $panelBorder }}'"
 @click="selectPreview(i)"
 class="rounded-sm border border-gray-200 px-2 py-2 text-sm focus:outline-hidden focus-visible:ring-2 {{ $focusRing }} focus-visible:ring-offset-2"
 type="button">
 <img
 :alt="img.type === 'chirashi' ?
 @js(tenant_trans('lang.chirashi_thumbnail')):
 @js(tenant_trans('lang.product_image'))"
 :src="'/tenant/' + img.path +
 '?dt=' + (img?.dt || Date.now())" class="h-8 w-8 rounded-sm border {{ $panelBorder }} object-cover sm:h-10 sm:w-10 md:h-12 md:w-12" loading="lazy"/>
 </button>
 {{-- prettier-ignore-end --}}
              </template>
            </div>
          </div>

          <!-- Right Panel -->
          <div
            class="flex min-h-0 w-full flex-1 flex-col overflow-y-auto p-3 text-sm sm:p-6 md:max-h-[88dvh] md:w-1/2 lg:w-3/5"
            x-effect="if (activeModal !== 'detail') $refs.modalBody.scrollTop = 0" x-ref="modalBody">
            <h2 class="{{ $headingText }} mb-1 text-lg font-bold" id="product-detail-title">
              {{ tenant_trans('lang.product_detail') }}</h2>
            <p class="{{ $mutedText }} mb-3 text-sm sm:mb-4">{{ tenant_trans('lang.product_detail_desc') }}</p>

            <!-- Summary block -->
            <div class="{{ $panelBorder }} {{ $subtleText }} space-y-2 border-b pb-4 text-sm">
              <template x-if="selectedProduct?.chirashi_id">
                <p>
                  <strong>{{ tenant_trans('lang.chirashi_id') }}:</strong>
                  <span x-text="fmt(selectedProduct?.chirashi_id)"></span>
                </p>
              </template>

              <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between sm:gap-3">
                <div class="min-w-0 flex-1">
                  <h3 class="{{ $headingText }} text-lg font-semibold sm:text-xl"
                    x-text="selectedProduct?.product_name"></h3>
                  <p class="{{ $mutedText }} break-all" x-text="selectedProduct?.product_cd"></p>
                </div>
                {{-- prettier-ignore-start --}}
 <span x-show="selectedProduct?.default_price" class="{{ $bg['50'] }} {{ $text['700'] }} {{ $ring['100'] }} inline-flex shrink-0 items-center self-start rounded-full px-2.5 py-1 text-xs font-semibold ring-1 sm:self-auto" x-text="@js(tenant_trans('lang.price_excl_tax')) + ' ' + fmtCurrency(selectedProduct?.default_price)"></span>
 {{-- prettier-ignore-end --}}
              </div>

              <div class="grid grid-cols-1 gap-x-4 gap-y-2 sm:grid-cols-2">
                <p><strong>{{ tenant_trans('lang.lot_number') }}:</strong> <span
                    x-text="selectedProduct?.lots ?? @js(tenant_trans('lang.not_set'))"></span>
                </p>
                @if (TenantContext::get(App\Enums\TenantContextKey::USE_INVENTORY_MANAGEMENT->value))
                  <p><strong>{{ tenant_trans('lang.inventory') }}:</strong> <span
                      x-text="selectedProduct?.inventory ?? @js(tenant_trans('lang.not_set'))"></span></p>
                  <p><strong>{{ tenant_trans('lang.safety_inventory') }}:</strong> <span
                      x-text="selectedProduct?.safety_inventory ?? @js(tenant_trans('lang.not_set'))"></span>
                  </p>
                @endif
                <p><strong>{{ tenant_trans('lang.shipping_days') }}:</strong> <span
                    x-text="fmtDay(selectedProduct?.shipping_days)"></span></p>
                <p><strong>{{ tenant_trans('lang.table_rental_lead_time') }}:</strong> <span
                    x-text="fmtDay(selectedProduct?.rental_lead_time)"></span></p>
              </div>

              {{-- Size display --}}
              <div class="col-span-2 mt-3">
                {{-- Non-Fuji: simple badges --}}
                <template x-if="!isFuji">
                  <div>
                    <p class="mb-2"><strong>{{ tenant_trans('lang.size_label') }}:</strong></p>
                    <div class="flex flex-wrap gap-2" x-show="selectedProduct?.sizes?.length > 0">
                      <template :key="idx" x-for="(sizeItem, idx) in (selectedProduct?.sizes || [])">
                        <span
                          class="{{ $surfaceCard }} {{ $panelBorder }} {{ $headingText }} shadow-xs inline-block rounded-full border border-gray-200 px-3 py-1 text-sm font-medium"
                          x-text="sizeItem.size"></span>
                      </template>
                    </div>
                    <span class="{{ $mutedText }} text-sm" x-show="!selectedProduct?.sizes?.length">
                      {{ tenant_trans('lang.not_set') }}
                    </span>
                  </div>
                </template>
                {{-- Fuji: table with size + supplier code (サプライヤー管理コード = item_1 tenant label), styled like 商品価格 --}}
                @php
                  $fujiTranslations = TenantContext::get(App\Enums\TenantContextKey::TRANSLATIONS->value);
                  $fujiTenantFields =
                      is_array($fujiTranslations) &&
                      ($fujiTranslations['ja']['product'] ?? false) &&
                      is_array($fujiTranslations['ja']['product'])
                          ? $fujiTranslations['ja']['product']
                          : [];
                  $item1Label = $fujiTenantFields['item_1'] ?? 'item_1';
                @endphp
                <template x-if="isFuji">
                  <div>
                    <p class="{{ $subtleText }} mb-2 text-sm font-semibold">
                      {{ tenant_trans('lang.size_label') }} &amp; {{ $item1Label }}
                    </p>
                    <div class="{{ $panelBorder }} overflow-x-auto rounded-md border">
                      <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-white/10">
                        <thead class="{{ $bgSoft }} {{ $mutedText }}">
                          <tr>
                            <th class="px-3 py-2 text-left text-xs font-medium tracking-wide">
                              {{ tenant_trans('lang.size_label') }}</th>
                            <th class="px-3 py-2 text-left text-xs font-medium tracking-wide">
                              {{ $item1Label }}</th>
                          </tr>
                        </thead>
                        <tbody class="{{ $surfaceCard }} divide-y divide-gray-100 dark:divide-white/5">
                          <template x-if="!selectedProduct?.sizes?.length">
                            <tr>
                              <td class="{{ $mutedText }} px-3 py-3" colspan="2">
                                {{ tenant_trans('lang.not_set') }}</td>
                            </tr>
                          </template>
                          <template :key="idx" x-for="(sizeItem, idx) in (selectedProduct?.sizes || [])">
                            <tr class="{{ $subtleText }}">
                              <td class="{{ $headingText }} px-3 py-2 font-medium" x-text="sizeItem.size"></td>
                              <td class="px-3 py-2"
                                x-text="Array.isArray(selectedProduct?.tenant_define?.item_1) ? (selectedProduct.tenant_define.item_1[idx] || '-') : '-'">
                              </td>
                            </tr>
                          </template>
                        </tbody>
                      </table>
                    </div>
                  </div>
                </template>
              </div>

              <!-- Price tiers: type, amount, rental period -->
              <div class="col-span-2 mt-3">
                <p class="{{ $subtleText }} mb-2 text-sm font-semibold">{{ tenant_trans('detail.text_032') }}</p>
                <div class="{{ $panelBorder }} overflow-x-auto rounded-md border">
                  <table class="min-w-full divide-y divide-gray-200 text-sm dark:divide-white/10">
                    <thead class="{{ $bgSoft }} {{ $mutedText }}">
                      <tr>
                        <th class="px-3 py-2 text-left text-xs font-medium tracking-wide">
                          {{ tenant_trans('detail.text_033') }}</th>
                        <th class="px-3 py-2 text-right text-xs font-medium tracking-wide">
                          {{ tenant_trans('lang.price_excl_tax') }}</th>
                        <th class="px-3 py-2 text-right text-xs font-medium tracking-wide">
                          {{ tenant_trans('lang.table_max_day') }}</th>
                      </tr>
                    </thead>
                    <tbody class="{{ $surfaceCard }} divide-y divide-gray-100 dark:divide-white/5">
                      <template x-if="!(selectedProduct?.prices?.length)">
                        <tr>
                          <td class="{{ $mutedText }} px-3 py-3" colspan="3">
                            {{ tenant_trans('lang.not_set') }}</td>
                        </tr>
                      </template>
                      <template :key="(p?.product_price_id ?? '') + '-' + i"
                        x-for="(p, i) in (selectedProduct?.prices || [])">
                        <tr class="{{ $subtleText }}">
                          <td class="max-w-[40%] px-3 py-2 align-middle"
                            x-text="(@js($detailPriceTypeLabels))[p?.price_type] || p?.price_type || @js(tenant_trans('lang.not_set'))">
                          </td>
                          <td
                            class="{{ $headingText }} whitespace-nowrap px-3 py-2 text-right align-middle font-medium tabular-nums"
                            x-text="fmtCurrency(p?.price)"></td>
                          <td class="whitespace-nowrap px-3 py-2 text-right align-middle tabular-nums"
                            x-text="p?.max_day ?? @js(tenant_trans('lang.not_set'))"></td>
                        </tr>
                      </template>
                    </tbody>
                  </table>
                </div>
              </div>

              <div class="col-span-2 space-y-2">
                <div>
                  <strong>{{ tenant_trans('lang.category') }}:</strong>
                  <div class="mt-1 flex flex-wrap gap-2">
                    <template :key="i" x-for="(key, i) in [1,2,3,4,5]">
                      <span
                        class="{{ $surfaceCard }} {{ $panelBorder }} inline-block rounded-md border px-2 py-0.5 text-xs sm:text-sm"
                        x-show="selectedProduct?.product_categories?.['category' + key]?.category_name"
                        x-text="selectedProduct?.product_categories?.['category' + key]?.category_name"></span>
                    </template>
                  </div>
                </div>

                <p><strong>{{ tenant_trans('lang.supplier') }}:</strong> <span
                    x-text="selectedProduct?.supplier?.supplier_name || @js(tenant_trans('lang.not_set'))"></span>
                </p>

                <p>
                  <strong>{{ tenant_trans('lang.status') }}:</strong>
                  <span
                    class="inline-block rounded-sm bg-green-100 px-2 py-0.5 text-xs font-medium text-green-800 dark:bg-green-900/40 dark:text-green-300"
                    x-text="selectedProduct?.status?.product_status || (Lang?.lang?.unknown || '不明')"></span>
                </p>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                  <p><strong>{{ tenant_trans('lang.created_at') }}:</strong> <span
                      x-text="fmtDateTime(selectedProduct?.created_at)"></span></p>
                  <p><strong>{{ tenant_trans('lang.updated_at') }}:</strong> <span
                      x-text="fmtDateTime(selectedProduct?.updated_at)"></span></p>
                </div>
              </div>
              <!-- Billing settings -->
              <div class="{{ $panelBorder }} mt-4 border-b pb-4">
                <p class="{{ $subtleText }} text-sm font-semibold">{{ tenant_trans('detail.text_028') }}</p>

                <div class="{{ $bgSoft }} {{ $subtleText }} mt-2 rounded-md p-3 text-sm">
                  <div class="grid grid-cols-1 gap-x-4 gap-y-2 sm:grid-cols-2">
                    <!-- 締め日 -->
                    <p>
                      <strong>{{ tenant_trans('lang.closing_date') }}:</strong>
                      <span
                        x-text="(selectedProduct?.billing_closing_day ?? null) !== null
 ? (selectedProduct.billing_closing_day === 99 ? @js(tenant_trans('lang.month_end_closing')) : `${selectedProduct.billing_closing_day}${window.langs('lang.closing_day_suffix')}`)
 : (selectedProduct?.effective_billing_closing_day ?? null) !== null
 ? (selectedProduct.effective_billing_closing_day === 99 ? @js(tenant_trans('lang.month_end_closing')) : `${selectedProduct.effective_billing_closing_day}${window.langs('lang.closing_day_suffix')}`)
 : @js(tenant_trans('lang.not_set'))">
                      </span>
                      <span class="{{ $mutedText }} ml-2 text-xs"
                        x-show="(selectedProduct?.billing_closing_day ?? null) === null && (selectedProduct?.effective_billing_closing_day ?? null) !== null">
                      </span>
                    </p>

                    <!-- 計上月 -->
                    <p>
                      <strong>{{ tenant_trans('lang.acct_month') }}:</strong>
                      <span
                        x-text="(() => {
 const r = selectedProduct?.billing_rule ?? selectedProduct?.effective_billing_rule ?? null;
 if (!r) return @js(tenant_trans('lang.not_set'));
 const off = Number(r.month_offset ?? 0);
 return off === 1 ? @js(tenant_trans('lang.next_month')) : @js(tenant_trans('lang.current_month'));
 })()">
                      </span>
                      <span class="{{ $mutedText }} ml-2 text-xs"
                        x-show="!selectedProduct?.billing_rule && !!selectedProduct?.effective_billing_rule">
                      </span>
                    </p>

                    <!-- 計上日 -->
                    <p>
                      <strong>{{ tenant_trans('lang.acct_day') }}:</strong>
                      <span
                        x-text="(() => {
 const r = selectedProduct?.billing_rule ?? selectedProduct?.effective_billing_rule ?? null;
 if (!r) return @js(tenant_trans('lang.not_set'));
 const d = r.day ?? null;
 if (d === null || d === '' || typeof d === 'undefined') return @js(tenant_trans('lang.not_set'));
 const n = Number(d);
 return n === 99 ? @js(tenant_trans('lang.month_end')) : `${n}${window.langs('lang.day_suffix')}`;
 })()">
                      </span>
                      <span class="{{ $mutedText }} ml-2 text-xs"
                        x-show="!selectedProduct?.billing_rule && !!selectedProduct?.effective_billing_rule">
                      </span>
                    </p>

                    <!-- ルール詳細 -->
                    <p>
                      <strong>{{ tenant_trans('lang.acct_rule') }}:</strong>
                      <span
                        x-text="(() => {
 const r = selectedProduct?.billing_rule ?? selectedProduct?.effective_billing_rule ?? null;
 if (!r) return @js(tenant_trans('lang.not_set'));
 
 const off = Number(r.month_offset ?? 0);
 const day = r.day ?? null;

 const offLabel = off === 1 ? @js(tenant_trans('lang.next_month')) : @js(tenant_trans('lang.current_month'));
 const dayLabel = 
 (day === null || day === '' || typeof day === 'undefined') 
 ? @js(tenant_trans('lang.not_set'))
 : (Number(day) === 99 ? @js(tenant_trans('lang.month_end')) : `${Number(day)}日`);

 return `${offLabel} ${dayLabel} ${window.langs('lang.acct_suffix')}`;
 })()">
                      </span>
                      <span class="{{ $mutedText }} ml-2 text-xs"
                        x-show="!selectedProduct?.billing_rule && !!selectedProduct?.effective_billing_rule">
                      </span>
                    </p>
                  </div>
                </div>
              </div>

              <!-- Price Change Summary -->
              <div class="{{ $panelBorder }} mt-4 border-b pb-4"
                x-show="(selectedProduct?.reservations && selectedProduct.reservations.length > 0) || (selectedProduct?.price_histories && selectedProduct.price_histories.length > 0) || (selectedProduct?.priceHistories && selectedProduct.priceHistories.length > 0)">
                <p class="{{ $subtleText }} text-sm font-semibold">
                  <i
                    class="fas fa-history mr-1 opacity-70"></i>{{ tenant_trans('lang.price_change_summary') ?? '価格変更要約' }}
                </p>
                <div class="{{ $bgSoft }} mt-2 space-y-3 rounded-md p-3 text-sm">
                  <!-- Reservations -->
                  <div x-show="selectedProduct?.reservations && selectedProduct.reservations.length > 0">
                    <p class="{{ $headingText }} mb-1 text-xs font-medium">
                      {{ tenant_trans('lang.upcoming_price_changes') ?? '適用予定の価格' }}</p>
                    <ul class="space-y-1">
                      <template :key="res.product_price_reservation_id || res.id"
                        x-for="res in selectedProduct.reservations || []">
                        <li
                          class="{{ $surfaceCard }} {{ $isDark ? 'ring-white/10' : '' }} shadow-xs flex flex-col gap-2 rounded-sm px-2 py-1.5 ring-1 ring-black/5 sm:flex-row sm:items-center sm:justify-between">
                          <div class="flex min-w-0 flex-wrap items-center gap-2">
                            <span
                              class="inline-flex items-center rounded-sm bg-indigo-50 px-1.5 py-0.5 text-xs font-medium text-indigo-700 ring-1 ring-inset ring-indigo-600/20 dark:bg-indigo-400/10 dark:text-indigo-400 dark:ring-indigo-400/20">
                              <i class="fas fa-calendar-check mr-1 opacity-70"></i>
                              <span
                                x-text="res.target_date ? (res.target_date.length > 10 ? res.target_date.substring(0, 10) : res.target_date) : ''"></span>
                            </span>
                            <span class="{{ $subtleText }} text-xs" x-show="res.target_month"
                              x-text="`${res.target_month} {{ tenant_trans('lang.billing_month_apply') ?? '月適用' }}`"></span>
                          </div>
                          <div class="flex flex-col items-start sm:items-end">
                            <template x-for="p in res.prices || []">
                              <span class="{{ $headingText }} font-semibold text-indigo-600 dark:text-indigo-400"
                                x-text="fmtCurrency(p.price) + ' (' + p.max_day + '日)'"></span>
                            </template>
                          </div>
                        </li>
                      </template>
                    </ul>
                  </div>
                  <!-- History -->
                  <div
                    x-show="(selectedProduct?.price_histories && selectedProduct.price_histories.length > 0) || (selectedProduct?.priceHistories && selectedProduct.priceHistories.length > 0)">
                    <p :class="(selectedProduct?.reservations && selectedProduct.reservations.length > 0) ?
                    'mt-3' : ''"
                      class="{{ $mutedText }} mb-1 text-xs font-medium">
                      {{ tenant_trans('lang.past_price_changes') ?? '過去の変更履歴' }}</p>
                    <ul class="space-y-1 opacity-80">
                      <template :key="hist.product_price_history_id || hist.id"
                        x-for="hist in (selectedProduct?.price_histories || selectedProduct?.priceHistories || []).slice(0, 3)">
                        <li
                          class="{{ $isDark ? 'bg-gray-800/50 ring-white/10' : 'bg-white/50' }} shadow-xs flex flex-col gap-2 rounded-sm px-2 py-1 ring-1 ring-black/5 sm:flex-row sm:items-center sm:justify-between">
                          <div class="flex min-w-0 flex-wrap items-center gap-2">
                            <span class="{{ $mutedText }} text-xs">
                              <i class="fas fa-clock mr-1 opacity-50"></i>
                              <span
                                x-text="hist.target_date ? (hist.target_date.length > 10 ? hist.target_date.substring(0, 10) : hist.target_date) : ''"></span>
                            </span>
                            <span class="{{ $faintText }} text-[10px]" x-show="hist.target_month"
                              x-text="hist.target_month"></span>
                          </div>
                          <div class="flex flex-wrap items-center gap-2">
                            <span class="{{ $mutedText }} text-xs line-through"
                              x-text="fmtCurrency(hist.old_price)"></span>
                            <i class="fas fa-arrow-right text-[10px] text-gray-400"></i>
                            <span class="{{ $subtleText }} text-xs font-medium"
                              x-text="fmtCurrency(hist.new_price)"></span>
                          </div>
                        </li>
                      </template>
                    </ul>
                  </div>
                </div>
              </div>

              <!-- Description -->
              <div class="{{ $panelBorder }} mt-4 border-b pb-4">
                <p class="{{ $subtleText }} text-sm font-semibold">
                  {{ tenant_trans('lang.product_description') }}</p>
                <p class="{{ $bgSoft }} {{ $subtleText }} mt-1 rounded-md p-3 text-sm">
                  <span x-text="selectedProduct?.description || @js(tenant_trans('lang.not_set'))"></span>
                </p>
              </div>

              <!-- Flyer info -->
              {{-- <div class="{{ $panelBorder }} mt-4 border-b pb-4">
 <p class="{{ $subtleText }} text-sm font-semibold">{{ tenant_trans('detail.text_029') }}</p>
 <p class="{{ $bgSoft }} {{ $subtleText }} mt-1 rounded-md p-3 text-sm">
 <span x-text="selectedProduct?.chirashi_id || @js(tenant_trans('lang.not_set'))"></span>
 </p>
 </div> --}}

              <!-- Papers -->
              {{-- <div class="mt-4 border-b pb-4" x-show="selectedProduct?.papers?.length">
 <p class="mb-2 text-sm font-semibold text-gray-800">{{ tenant_trans('lang.papers') }}</p>
 <ul class="list-disc space-y-1 pl-5 text-sm text-gray-700">
 <template :key="i" x-for="(paperItem, i) in selectedProduct.papers">
 <li x-text="paperItem.paper?.paper_name || tenant_trans('lang.not_set')"></li>
 </template>
 </ul>
 </div> --}}

              <!-- Departments -->
              <div class="{{ $panelBorder }} mt-4 border-b pb-4" x-show="(safeDepts?.length ?? 0) > 0">
                <p class="{{ $subtleText }} mb-2 text-sm font-semibold">
                  {{ tenant_trans('lang.department') }}</p>
                <ul class="{{ $mutedText }} list-disc space-y-1 pl-5 text-sm">
                  <template :key="(deptItem?.dept?.dept_id ?? deptItem?.dept_id ?? 'noid') + '-' + i"
                    x-for="(deptItem, i) in uniqueDepts">
                    <li x-text="deptItem?.dept?.dept_name ?? deptItem?.dept_name ?? ''"></li>
                  </template>
                </ul>
              </div>

              <!-- Store Groups -->
              <div class="{{ $panelBorder }} mt-4 border-b pb-4"
                x-show="selectedProduct &&(selectedProduct?.product_categories?.store_groups || []).length">
                <p class="{{ $subtleText }} mb-2 text-sm font-semibold">
                  {{ tenant_trans('lang.store_groups') }}</p>
                <ul class="{{ $subtleText }} space-y-2 pl-5 text-sm">
                  <template :key="i"
                    x-for="(groupItem, i) in selectedProduct.product_categories.store_groups">
                    <li>
                      <span class="{{ $headingText }} block font-semibold"
                        x-text="groupItem.store_group?.group_name || @js(tenant_trans('lang.not_set'))"></span>
                    </li>
                  </template>
                </ul>
              </div>

              <!-- Supplier Store Groups -->
              {{-- <div class="{{ $panelBorder }} mt-4 border-b pb-4"
            x-show="selectedProduct &&(selectedProduct?.supplier_store_groups || []).length">
            <p class="{{ $subtleText }} mb-2 text-sm font-semibold">
              {{ tenant_trans('lang.supplier_store_group_label') !== 'lang.supplier_store_group_label' ? tenant_trans('lang.supplier_store_group_label') : 'サプライヤーストアグループ' }}
            </p>
            <ul class="{{ $subtleText }} space-y-2 pl-5 text-sm">
              <template :key="i" x-for="(groupItem, i) in selectedProduct.supplier_store_groups">
                <li>
                  <span class="{{ $headingText }} block font-semibold"
                    x-text="groupItem.group_name || @js(tenant_trans('lang.not_set'))"></span>
                </li>
              </template>
            </ul>
          </div> --}}

              <!-- Tenant Define: shown when any visible item_* exists (excluding item_1 for Fuji which is shown in the size table) -->
              <div class="{{ $panelBorder }} mt-4 border-b pb-4"
                x-show="selectedProduct && (() => { const v = window.productVisibility || {}; return Object.keys(v).some(k => k.startsWith('item_') && v[k] && !(isFuji && k === 'item_1')); })()">

                <ul class="{{ $subtleText }} list-disc space-y-1 pl-5 text-sm">
                  <template :key="key"
                    x-for="[key, value] in (() => { const vis = window.productVisibility || {}; const td = selectedProduct?.tenant_define || {}; return Object.keys(vis).filter(k => k.startsWith('item_') && vis[k] && !(isFuji && k === 'item_1')).map(k => [k, td[k] ?? @js(tenant_trans('lang.not_set'))]); })()">
                    <li>
                      <strong x-text="TenantLang?.product?.[key] || key"></strong>:
                      <span x-text="value"></span>
                    </li>
                  </template>
                </ul>
              </div>

            </div>
          </div>
        </div>

        <div
          class="{{ $panelBorder }} {{ $modalFooterBg }} shrink-0 border-t px-3 py-3 backdrop-blur-sm sm:px-6 sm:py-4">
          <div class="flex flex-col gap-2 sm:flex-row sm:justify-end sm:space-x-2">
            <button
              class="focus-visible:{{ $ringCls ?? 'ring-emerald-500' }} {{ $panelBorder }} {{ $surfaceCard }} {{ $subtleText }} hover:{{ $bgSoft }} shadow-xs focus:outline-hidden order-2 rounded-sm border border-gray-200 px-4 py-2 focus-visible:ring-2 focus-visible:ring-offset-2 sm:order-none"
              type="button" x-on:click="closeModal(); $refs.modalBody.scrollTop = 0">
              {{ tenant_trans('lang.close') }}
            </button>
            <button
              class="{{ $btnPrimary }} {{ $focusRing }} shadow-xs focus:outline-hidden order-1 rounded-sm px-4 py-2 text-white hover:brightness-95 focus-visible:ring-2 focus-visible:ring-offset-2 sm:order-none"
              type="button" x-on:click="openEdit(selectedProduct?.product_id)">
              {{ tenant_trans('lang.edit') }}
            </button>
          </div>
        </div>

        <div aria-live="polite"
          class="{{ $surfaceCard }} absolute inset-0 z-50 flex items-center justify-center opacity-70"
          x-show="loading || add_loading" x-transition.opacity>
          <div class="flex flex-col items-center space-y-2">
            <svg class="{{ $spinnerColor }} h-6 w-6 animate-spin" fill="none" stroke-width="2"
              stroke="currentColor" viewBox="0 0 24 24">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" />
              <path class="opacity-75" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" fill="currentColor" />
            </svg>
            <span class="{{ $subtleText }} text-sm"
              x-text="loadingMessage || '{{ tenant_trans('edit.text_155') }}'"></span>
          </div>
        </div>
      </div>
  </template>
</template>
