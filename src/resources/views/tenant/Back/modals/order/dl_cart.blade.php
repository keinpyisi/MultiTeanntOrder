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
  $modalFooterBg = $isDark ? 'bg-gray-900/90' : 'bg-white/90';

  $buttonBgColor =
      $buttonBgColor ??
      ($brandBg ?? (TenantContext::get(App\Enums\TenantContextKey::BUTTON_COLOR->value) ?? 'bg-emerald-600'));
@endphp

<!-- Download Cart List Modal (above progress modal) -->
<div :aria-hidden="isDownloadListOpen ? 'false' : 'true'" :class="isDownloadListOpen ? '' : 'pointer-events-none'"
  @click.self="closeDownloadList()" @keydown.escape.window="closeDownloadList()" {{-- keep interactions; progress modal is inert when this is open --}}
  {{-- trap topmost modal only --}} aria-labelledby="downloadCartTitle" aria-modal="true"
  class="fixed inset-0 z-[1000] flex items-center justify-center bg-black/50 backdrop-blur-[1px]" role="dialog" x-cloak
  x-init="console.log('Download List Modal Initialized. x-show value:', isDownloadListOpen);
  $watch('isDownloadListOpen', v => console.log('Modal x-show changed to:', v))" x-show="isDownloadListOpen" x-trap.noscroll="isDownloadListOpen">
  <!-- Panel -->
  <!-- Panel -->
  <div class="{{ $surfaceCard }} relative w-full max-w-3xl rounded-xl shadow-2xl ring-1 ring-black/5">
    <!-- Header -->
    <!-- Header -->
    <div class="{{ $panelBorder }} flex items-center justify-between border-b p-4 sm:p-5">
      <div class="flex items-center gap-2">
        <div class="{{ $buttonBgColor }} flex h-9 w-9 items-center justify-center rounded-full text-white">
          <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 4v12" stroke-linecap="round"
              stroke-linejoin="round" stroke-width="2" />
          </svg>
        </div>
        <div>
          <h2 class="{{ $headingText }} text-lg font-bold" id="downloadCartTitle">
            {{ tenant_trans('dl_cart.text_001') }}</h2>
          <p class="{{ $mutedText }} text-xs" x-text="`${downloadCart.length} ` + @js(tenant_trans('lang.items_selected'))"></p>
        </div>
      </div>

      <button aria-label="{{ tenant_trans('dl_cart.close') }}"
        class="{{ $panelBorder }} {{ $surfaceCard }} {{ $mutedText }} hover:{{ $bgSoft }} hover:{{ $subtleText }} shadow-xs focus:outline-hidden inline-flex h-8 w-8 items-center justify-center rounded-md border transition"
        type="button" x-on:click="closeDownloadList()">
        <svg aria-hidden="true" class="h-4 w-4" fill="none" viewBox="0 0 24 24">
          <path d="M6 18L18 6M6 6l12 12" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
            stroke="currentColor" />
        </svg>
        <span class="sr-only">{{ tenant_trans('dl_cart.close') }}</span>
      </button>
    </div>

    <!-- Body -->
    <div class="no-scrollbar max-h-[75vh] overflow-y-auto p-4 sm:p-5">
      <!-- Loading -->
      <div class="{{ $mutedText }} py-10 text-center" x-show="downloadListLoading">
        <svg class="{{ $faintText }} mx-auto h-6 w-6 animate-spin" fill="none" viewBox="0 0 24 24">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="4" stroke="currentColor">
          </circle>
          <path class="opacity-75" d="M4 12a8 8 0 018-8v8H4z" fill="currentColor"></path>
        </svg>{{ tenant_trans('dl_cart.text_003') }}
      </div>

      <!-- Error -->
      <div class="py-6 text-center text-sm text-red-600" x-show="!downloadListLoading && downloadListError"
        x-text="downloadListError"></div>

      <!-- Empty state -->
      <!-- Empty state -->
      <div class="flex flex-col items-center justify-center py-14 text-center"
        x-show="!downloadListLoading && !downloadListError && downloadCart.length === 0">
        <svg class="{{ $faintText }} mb-3 h-10 w-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 4v12" stroke-linecap="round"
            stroke-linejoin="round" stroke-width="2" />
        </svg>
        <p class="{{ $mutedText }} text-sm">{{ tenant_trans('dl_cart.text_004') }}</p>
      </div>

      <!-- Grouped List by Category -->
      <div class="space-y-6" x-show="!downloadListLoading && !downloadListError && downloadCart.length > 0">
        <template :key="group.name" x-for="group in groupedDownloadCartList">
          <section>
            <h3
              class="{{ $bgSoft }} {{ $subtleText }} mb-3 flex items-center justify-between rounded-lg px-3 py-2 text-sm font-semibold">
              <span x-text="group.name"></span>
              <span class="{{ $mutedText }} text-xs"
                x-text="`${group.items.length} ` + @js(tenant_trans('lang.items'))"></span>
            </h3>

            <ul class="space-y-3">
              <template :key="`dl-${group.name}-${item.product_id}`" x-for="item in group.items">
                <li
                  class="{{ $panelBorder }} {{ $surfaceCard }} flex items-center gap-3 rounded-xl border border-gray-200 p-3"
                  x-init="console.log('dl_cart item', { product_id: item?.product_id, thumbnail_url: item?.thumbnail_url, isImage: !!(item?.thumbnail_url && /\.(jpe?g|png|gif|webp|bmp|svg)(\?|$)/i.test(item.thumbnail_url)) })">
                  <template
                    x-if="item?.thumbnail_url && /\.(jpe?g|png|gif|webp|bmp|svg)(\?|$)/i.test(item.thumbnail_url)">
                    <img :src="item.thumbnail_url" alt=""
                      class="{{ $panelBorder }} {{ $bgSoft }} h-14 w-14 shrink-0 rounded-sm border border-gray-200 object-contain"
                      loading="lazy" x-on:error="$event.target.src='/tenant/no-image.png'" />
                  </template>
                  <template
                    x-if="!item?.thumbnail_url || !/\.(jpe?g|png|gif|webp|bmp|svg)(\?|$)/i.test(item?.thumbnail_url || '')">
                    <div
                      class="{{ $panelBorder }} {{ $bgSoft }} flex h-14 w-14 shrink-0 items-center justify-center rounded-sm border">
                      <svg class="{{ $faintText }} h-7 w-7" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path
                          d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z"
                          stroke-linecap="round" stroke-linejoin="round" stroke-width="2" />
                      </svg>
                    </div>
                  </template>
                  <div class="min-w-0 flex-1">
                    <template x-if="item.can_dl === false">
                      <p class="mt-1 text-xs font-medium text-red-600"
                        x-text="item.status_message?.NOT_DOWNLOADABLE || item.status_message?.PRIVATE || @js(tenant_trans('lang.cannot_download'))">
                      </p>
                    </template>
                    <p class="{{ $headingText }} truncate text-sm font-medium" x-text="item?.product_name || '---'">
                    </p>
                    <p class="{{ $mutedText }} text-xs"
                      x-text="@js(tenant_trans('lang.product_code')) + ': ' + (item?.product_cd || '-')"></p>
                  </div>
                  <div class="flex items-center gap-2">
                    <button
                      class="{{ $panelBorder }} {{ $surfaceCard }} {{ $subtleText }} hover:{{ $bgSoft }} rounded-md border border-gray-200 px-2 py-1 text-xs transition"
                      type="button"
                      x-on:click="openProductDetail(item)">{{ tenant_trans('dl_cart.details') }}</button>
                    <button
                      class="{{ $surfaceCard }} rounded-md border border-red-200 px-2 py-1 text-xs text-red-600 transition hover:bg-red-50"
                      type="button"
                      x-on:click="toggleDownloadProduct(item)">{{ tenant_trans('dl_cart.delete') }}</button>
                  </div>
                </li>
              </template>
            </ul>
          </section>
        </template>
      </div>
    </div>

    <!-- Footer -->
    <!-- Footer -->
    <div class="{{ $panelBorder }} {{ $modalFooterBg }} sticky bottom-0 border-t p-4 sm:p-5">
      <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="{{ $mutedText }} text-xs">
          <span>{{ tenant_trans('dl_cart.text_007') }}</span>
          <span class="{{ $subtleText }} font-medium" x-text="downloadCart.length"></span>
        </div>
        <div class="flex flex-1 flex-wrap justify-end gap-2">
          <button :disabled="downloadCart.length === 0 || isDownloading"
            class="{{ $panelBorder }} {{ $surfaceCard }} {{ $subtleText }} hover:{{ $bgSoft }} rounded-md border border-gray-200 px-3 py-2 text-sm transition disabled:opacity-60"
            type="button" x-on:click="clearAllDownloadCart()">{{ tenant_trans('dl_cart.text_008') }}</button>

          <button :disabled="isDownloading"
            class="{{ $panelBorder }} {{ $surfaceCard }} {{ $subtleText }} hover:{{ $bgSoft }} rounded-md border border-gray-200 px-3 py-2 text-sm transition disabled:opacity-60"
            type="button" x-on:click="closeDownloadList()">{{ tenant_trans('dl_cart.close') }}</button>

          <button :disabled="downloadCart.length === 0 || isDownloading || downloadCart.some(i => i.can_dl === false)"
            class="{{ $buttonBgColor }} flex items-center gap-2 rounded-md px-4 py-2 text-sm font-medium text-white transition hover:brightness-95 disabled:opacity-60"
            type="button" x-on:click="downloadSelectedProducts()">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24" x-show="!isDownloading">
              <path d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 4v12" stroke-linecap="round"
                stroke-linejoin="round" stroke-width="2" />
            </svg>
            <svg class="h-5 w-5 animate-spin" fill="none" viewBox="0 0 24 24" x-show="isDownloading">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="3"
                stroke="currentColor"></circle>
              <path class="opacity-75" d="M4 12a8 8 0 018-8" stroke-width="3" stroke="currentColor"></path>
            </svg>
            <span class="flex items-center gap-1">
              <span x-text="isDownloading ? @js(tenant_trans('lang.downloading')) : @js(tenant_trans('lang.download_all'))"></span>
              <!-- Add warning if any item cannot be downloaded -->
              <template x-if="!isDownloading && downloadCart.some(i => i.can_dl === false)">
                <span class="text-xs font-semibold text-red-200">{{ tenant_trans('dl_cart.text_009') }}</span>
              </template>
            </span>
          </button>
        </div>
      </div>
    </div>
  </div>
</div>
