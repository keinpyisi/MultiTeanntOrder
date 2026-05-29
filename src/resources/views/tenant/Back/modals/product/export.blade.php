@php
  $isDark = $theme['is_dark'] ?? false;
  $headingText = $neutral['textStrong'] ?? 'text-gray-900';
  $subtleText = $neutral['textSubtle'] ?? 'text-gray-700';
  $mutedText = $neutral['textMuted'] ?? 'text-gray-500';
  $faintText = $neutral['textFaint'] ?? 'text-gray-400';
  $panelBorder = $neutral['border'] ?? 'border-gray-200';
  $bgSoft = $neutral['bgSoft'] ?? 'bg-gray-50';
  $surfaceCard = $surface['card'] ?? 'bg-white';
  $modalFooterBg = $isDark ? 'bg-gray-900/90' : 'bg-white/90';

  // Use tenant brand colors for buttons and accents
  $themeColor = $theme['name'] ?? 'emerald';
  $brandBg = "bg-{$themeColor}-600";
  $brandText = "text-{$themeColor}-600";
  $brandBg50 = "bg-{$themeColor}-50";
  $brandRing100 = "ring-{$themeColor}-100";
  $brandFocusRing = "focus-visible:ring-{$themeColor}-500 focus-visible:ring-2 focus-visible:ring-offset-2";
  $focusRing = $theme['focus_ring'] ?? $brandFocusRing;

  $inputStyle = "w-full rounded-md border {$panelBorder} {$surfaceCard} px-3 py-2 text-sm {$headingText} placeholder:text-gray-400 focus:outline-hidden focus:ring-2 focus:ring-{$themeColor}-200 focus:border-{$themeColor}-500";
@endphp
<template x-teleport="body">
  <!-- CSV Export Modal (Product) -->
  <div
    @click.away="
 if (!productCsvExportLoading && productCsvExportSuccess !== true && Date.now() > (_ignoreAwayUntil || 0)) {
 resetProductCsvExportModal()
 }
"
    @keydown.escape.window="
 if (!productCsvExportLoading && productCsvExportSuccess !== true && Date.now() > (_ignoreAwayUntil || 0)) {
 resetProductCsvExportModal()
 }
"
    aria-describedby="product-csv-export-desc" aria-labelledby="product-csv-export-title" aria-modal="true"
    class="fixed inset-0 z-[12200] flex items-center justify-center" role="dialog" x-cloak x-show="isProductCsvExportOpen"
    x-transition:enter-end="opacity-100" x-transition:enter-start="opacity-0" x-transition:enter="duration-150 ease-out"
    x-transition:leave-end="opacity-0" x-transition:leave-start="opacity-100" x-transition:leave="duration-100 ease-in"
    x-trap.noscroll="isProductCsvExportOpen">

    <div class="{{ $surfaceCard }} relative w-11/12 max-w-lg overflow-hidden rounded-xl shadow-2xl ring-1 ring-black/5"
      x-init="$nextTick(() => $refs.productCsvExportClose?.focus())" x-transition:enter-end="opacity-100 scale-100 translate-y-0"
      x-transition:enter-start="opacity-0 scale-90 translate-y-1"
      x-transition:enter="duration-300 ease-[cubic-bezier(0.175,0.885,0.32,1.275)]"
      x-transition:leave-end="opacity-0 scale-95 translate-y-1"
      x-transition:leave-start="opacity-100 scale-100 translate-y-0" x-transition:leave="duration-200 ease-in">

      {{-- Close --}}
      <button :disabled="productCsvExportLoading" @click="resetProductCsvExportModal()"
        aria-label="{{ tenant_trans('export.close') }}"
        class="{{ $focusRing }} {{ $panelBorder }} {{ $surfaceCard }} {{ $mutedText }} hover:{{ $bgSoft }} hover:{{ $subtleText }} shadow-xs focus:outline-hidden absolute right-3 top-3 z-10 inline-flex h-8 w-8 items-center justify-center rounded-md border"
        type="button" x-ref="productCsvExportClose">

        <svg aria-hidden="true" class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
          <path
            d="M13.41 12 19 6.41A1 1 0 0 0 17.59 5L12 10.59 6.41 5A1 1 0 0 0 5 6.41L10.59 12 5 17.59A1 1 0 0 0 6.41 19L12 13.41 17.59 19A1 1 0 0 0 19 17.59Z" />
        </svg>
      </button>

      {{-- Header --}}
      <div class="flex items-start gap-3 px-6 pt-6">
        <div
          class="{{ $brandBg50 }} {{ $brandText }} {{ $brandRing100 }} mt-0.5 inline-flex h-9 w-9 items-center justify-center rounded-full ring-1">
          <svg aria-hidden="true" class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24">
            <path
              d="M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7h2v7h10v-7h2ZM13 3v8.586l2.293-2.293 1.414 1.414L12 15.414 7.293 10.707l1.414-1.414L11 11.586V3h2Z" />
          </svg>
        </div>
        <div>
          <h2 class="{{ $headingText }} text-lg font-semibold" id="product-csv-export-title">
            {{ tenant_trans('lang.csv_export') }}</h2>
          <p class="{{ $mutedText }} mt-0.5 text-sm" id="product-csv-export-desc">
            {{ tenant_trans('index.product') }}
          </p>
        </div>
      </div>

      {{-- Body --}}
      <div class="max-h-[65vh] overflow-y-auto px-6 pb-6 pt-4">
        {{-- Success --}}
        <template x-if="productCsvExportSuccess === true">
          <div class="space-y-4"></div>
          <div
            class="{{ $panelBorder }} {{ $bgSoft }} {{ $subtleText }} flex items-start gap-3 rounded-md border px-4 py-3">
            <svg aria-hidden="true" class="mt-0.5 h-5 w-5" fill="currentColor" viewBox="0 0 24 24">
              <path d="M9 16.17 4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z" />
            </svg>
            <p x-text="productCsvExportMessage"></p>
          </div>
          <div class="text-right">
            <button @click="resetProductCsvExportModal()"
              class="{{ $brandBg }} focus-visible:{{ 'ring-emerald-500' }} shadow-xs focus:outline-hidden inline-flex items-center rounded-md px-4 py-2 text-white hover:brightness-95 focus-visible:ring-2 focus-visible:ring-offset-2"
              type="button">
              OK
            </button>
          </div>
        </template>

        {{-- Form --}}
        <template x-if="productCsvExportSuccess !== true">
          <form @submit.prevent="submitProductCsvExport" class="space-y-4">
            <fieldset :disabled="productCsvExportLoading" class="space-y-3">
              {{-- フリーワード検索フィールド --}}
              <div>
                <label
                  class="{{ $subtleText }} mb-1 block text-xs font-medium">{{ tenant_trans('index.text_135') }}</label>
                <input class="{{ $inputStyle }}" placeholder="{{ tenant_trans('index.text_140') }}" type="search"
                  x-model="productExportParams.product_cd" />
              </div>

              <div>
                <label
                  class="{{ $subtleText }} mb-1 block text-xs font-medium">{{ tenant_trans('index.text_136') }}</label>
                <input class="{{ $inputStyle }}" placeholder="{{ tenant_trans('index.text_141') }}" type="search"
                  x-model="productExportParams.product_name" />
              </div>

              <div>
                <label
                  class="{{ $subtleText }} mb-1 block text-xs font-medium">{{ tenant_trans('index.text_036') }}</label>
                <input class="{{ $inputStyle }}" placeholder="{{ tenant_trans('index.text_142') }}" type="search"
                  x-model="productExportParams.size" />
              </div>

              {{-- プルダウンフィルター --}}
              <div>
                <label
                  class="{{ $subtleText }} mb-1 block text-xs font-medium">{{ tenant_trans('index.supplier') }}</label>
                <select class="{{ $inputStyle }}" x-model="productExportParams.supplier_id">
                  <option value="">{{ tenant_trans('index.all') }}</option>
                  <template :key="id" x-for="(name, id) in suppliers">
                    <option :value="id" x-text="name"></option>
                  </template>
                </select>
              </div>

              <div>
                <label
                  class="{{ $subtleText }} mb-1 block text-xs font-medium">{{ tenant_trans('index.text_138') }}</label>
                <select class="{{ $inputStyle }}" x-model="productExportParams.dept_id">
                  <option value="">{{ tenant_trans('index.all') }}</option>
                  <template :key="id" x-for="(name, id) in depts">
                    <option :value="id" x-text="name"></option>
                  </template>
                </select>
              </div>

              {{-- Category Tree Selector --}}
              <div class="relative">
                <label
                  class="{{ $mutedText }} mb-1 block text-xs font-medium">{{ tenant_trans('index.text_139') }}</label>

                <!-- Trigger -->
                <button
                  @click="productExportCategoryTreeOpen = !productExportCategoryTreeOpen; if(productExportCategoryTreeOpen) ensureCategoryTreeLoaded()"
                  class="{{ $inputStyle }} flex items-center justify-between" type="button">
                  <span class="truncate"
                    x-text="productExportSelectedCategoryLabel || @js(tenant_trans('index.all'))"></span>

                  <svg class="h-4 w-4 opacity-50" fill="currentColor" viewBox="0 0 20 20">
                    <path clip-rule="evenodd"
                      d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.94a.75.75 0 111.08 1.04l-4.24 4.5a.75.75 0 01-1.08 0l-4.24-4.5a.75.75 0 01.02-1.06z"
                      fill-rule="evenodd" />
                  </svg>
                </button>

                <!-- Panel -->
                <div @click.outside="productExportCategoryTreeOpen = false" @click.stop
                  class="{{ $panelBorder }} {{ $surfaceCard }} absolute z-50 mt-1 max-h-64 w-full overflow-y-auto rounded-lg border shadow-xl"
                  x-cloak x-show="productExportCategoryTreeOpen">
                  <div class="p-1">
                    <!-- Tree Content -->
                    <div
                      class="flex items-center justify-between border-b p-2 pb-1 text-xs font-semibold opacity-70 grayscale">
                      <span>{{ tenant_trans('index.category') }}</span>
                      <button @click="productExportParams.category_id = ''; productExportSelectedCategoryLabel = ''"
                        class="text-xs decoration-dotted hover:underline" type="button">
                        {{ tenant_trans('index.clear') }}
                      </button>
                    </div>

                    <div class="mt-1 space-y-0.5">
                      <template x-if="categoryTreeLoading">
                        <div class="p-4 text-center text-xs italic text-gray-400">
                          <i class="fas fa-circle-notch fa-spin mr-1"></i> Loading...
                        </div>
                      </template>

                      <template :key="n.key" x-for="n in visibleCategoryNodes">
                        <div
                          :class="productExportParams.category_id === n.token ? 'bg-indigo-50 text-indigo-700' :
                              'hover:bg-gray-100'"
                          :style="`padding-left: ${n.depth * 1}rem`"
                          class="group flex items-center gap-1 rounded-sm px-2 py-1.5 transition-colors">

                          <!-- Toggle -->
                          <div class="flex h-4 w-4 items-center justify-center">
                            <template x-if="n.hasChildren">
                              <button @click.stop="toggleCategoryNode(n)"
                                class="flex h-full w-full items-center justify-center rounded-sm hover:bg-gray-200/50"
                                type="button">
                                <svg :class="expandedCategoryKeys.has(n.key) ? 'rotate-90' : ''"
                                  class="h-3 w-3 transition-transform" fill="none" stroke="currentColor"
                                  viewBox="0 0 24 24">
                                  <path d="M9 5l7 7-7 7" stroke-linecap="round" stroke-linejoin="round"
                                    stroke-width="2.5" />
                                </svg>
                              </button>
                            </template>
                          </div>

                          <!-- Node Label -->
                          <button :title="n.name" @click="selectProductExportCategoryNode(n)"
                            class="flex-1 truncate text-left text-sm" type="button">
                            <span x-text="n.name"></span>
                          </button>

                          <!-- Active check -->
                          <template x-if="productExportParams.category_id === n.token">
                            <svg class="h-4 w-4 text-indigo-500" fill="currentColor" viewBox="0 0 20 20">
                              <path clip-rule="evenodd"
                                d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                                fill-rule="evenodd" />
                            </svg>
                          </template>
                        </div>
                      </template>
                    </div>
                  </div>
                </div>
              </div>

              <div>
                <label
                  class="{{ $subtleText }} mb-1 block text-xs font-medium">{{ tenant_trans('index.text_122') }}</label>
                <select class="{{ $inputStyle }}" x-model="productExportParams.store_group_id">
                  <option value="">{{ tenant_trans('index.all') }}</option>
                  <template :key="id" x-for="(name, id) in store_groups">
                    <option :value="id" x-text="name"></option>
                  </template>
                </select>
              </div>

              {{-- Quick clear --}}
              <div class="pt-1">
                <button
                  @click="productExportParams.product_cd = ''; productExportParams.product_name = ''; productExportParams.size = ''; productExportParams.supplier_id = ''; productExportParams.dept_id = ''; productExportParams.category_id = ''; productExportParams.store_group_id = ''; productExportSelectedCategoryLabel = '';"
                  class="{{ $mutedText }} hover:{{ $subtleText }} text-sm underline underline-offset-4"
                  type="button">{{ tenant_trans('export.text_018') }}</button>
              </div>
            </fieldset>

            {{-- Sticky footer --}}
            <div
              class="{{ $panelBorder }} {{ $modalFooterBg }} sticky bottom-0 -mx-6 mt-2 flex items-center justify-end gap-2 border-t px-6 py-4">
              <button :disabled="productCsvExportLoading" @click="resetProductCsvExportModal()"
                class="{{ $panelBorder }} {{ $surfaceCard }} {{ $subtleText }} hover:{{ $bgSoft }} shadow-xs focus:outline-hidden rounded-md border px-4 py-2 text-sm focus-visible:ring-2 focus-visible:ring-offset-2"
                type="button">{{ tenant_trans('export.cancel') }}</button>

              <button :aria-busy="productCsvExportLoading" :disabled="productCsvExportLoading"
                class="{{ $brandBg }} {{ $focusRing }} shadow-xs focus:outline-hidden inline-flex items-center justify-center rounded-md px-4 py-2 text-white hover:brightness-95 disabled:cursor-not-allowed disabled:opacity-60"
                type="submit">
                <svg aria-hidden="true" class="mr-2 h-5 w-5 animate-spin" fill="none" viewBox="0 0 24 24"
                  x-show="productCsvExportLoading">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="4"
                    stroke="currentColor">
                  </circle>
                  <path class="opacity-75" d="M4 12a8 8 0 0 1 8-8v8z" fill="currentColor"></path>
                </svg>
                <span
                  x-text="productCsvExportLoading ? @js(tenant_trans('lang.csv_export_loading')) : @js(tenant_trans('lang.csv_export'))"></span>
              </button>
            </div>
          </form>
        </template>

        {{-- Progress View (shown during export) --}}
        <template x-if="productCsvExportLoading">
          <div class="space-y-4 px-6 pb-6 pt-4">
            {{-- Status Title --}}
            <div class="text-center">
              <h3 class="{{ $headingText }} text-base font-semibold">{{ tenant_trans('export.exporting') }}</h3>
              <p class="{{ $mutedText }} mt-1 text-xs">{{ tenant_trans('export.please_wait') }}</p>
            </div>

            {{-- Phase Steps --}}
            <div class="space-y-2">
              <div class="flex items-center gap-2">
                <div
                  :class="productExportPhaseIndex > 0 ? '{{ $brandBg }}' : (productExportPhaseIndex >= 0 ?
                      '{{ $brandBg }}' : 'bg-gray-300')"
                  class="flex h-6 w-6 items-center justify-center rounded-full">
                  <svg aria-hidden="true" class="h-3 w-3 text-white" fill="currentColor" viewBox="0 0 24 24"
                    x-show="productExportPhaseIndex > 0">
                    <path d="M9 16.17 4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z" />
                  </svg>
                  <svg aria-hidden="true" class="h-3 w-3 animate-spin text-white" fill="none" viewBox="0 0 24 24"
                    x-show="productExportPhaseIndex === 0">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="2"
                      stroke="currentColor"></circle>
                    <path class="opacity-75" d="M4 12a8 8 0 0 1 8-8v8z" fill="currentColor"></path>
                  </svg>
                </div>
                <span class="{{ $subtleText }} text-sm font-medium">{{ tenant_trans('export.preparing') }}</span>
              </div>

              <div class="flex items-center gap-2">
                <div
                  :class="productExportPhaseIndex >= 1 ? (productExportPhaseIndex > 1 ? '{{ $brandBg }}' :
                      '{{ $brandBg }}') : 'bg-gray-300'"
                  class="flex h-6 w-6 items-center justify-center rounded-full">
                  <svg aria-hidden="true" class="h-3 w-3 text-white" fill="currentColor" viewBox="0 0 24 24"
                    x-show="productExportPhaseIndex > 1">
                    <path d="M9 16.17 4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z" />
                  </svg>
                  <svg aria-hidden="true" class="h-3 w-3 animate-spin text-white" fill="none" viewBox="0 0 24 24"
                    x-show="productExportPhaseIndex === 1">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="2"
                      stroke="currentColor"></circle>
                    <path class="opacity-75" d="M4 12a8 8 0 0 1 8-8v8z" fill="currentColor"></path>
                  </svg>
                </div>
                <span
                  class="{{ $subtleText }} text-sm font-medium">{{ tenant_trans('export.creating_sheets') }}</span>
              </div>

              <div class="flex items-center gap-2">
                <div
                  :class="productExportPhaseIndex >= 2 ? (productExportPhaseIndex > 2 ? '{{ $brandBg }}' :
                      '{{ $brandBg }}') : 'bg-gray-300'"
                  class="flex h-6 w-6 items-center justify-center rounded-full">
                  <svg aria-hidden="true" class="h-3 w-3 text-white" fill="currentColor" viewBox="0 0 24 24"
                    x-show="productExportPhaseIndex > 2">
                    <path d="M9 16.17 4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z" />
                  </svg>
                  <svg aria-hidden="true" class="h-3 w-3 animate-spin text-white" fill="none" viewBox="0 0 24 24"
                    x-show="productExportPhaseIndex === 2">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="2"
                      stroke="currentColor"></circle>
                    <path class="opacity-75" d="M4 12a8 8 0 0 1 8-8v8z" fill="currentColor"></path>
                  </svg>
                </div>
                <span class="{{ $subtleText }} text-sm font-medium">{{ tenant_trans('export.finalizing') }}</span>
              </div>

              <div class="flex items-center gap-2">
                <div :class="productExportPhaseIndex >= 3 ? '{{ $brandBg }}' : 'bg-gray-300'"
                  class="flex h-6 w-6 items-center justify-center rounded-full">
                  <svg aria-hidden="true" class="h-3 w-3 text-white" fill="currentColor" viewBox="0 0 24 24"
                    x-show="productExportPhaseIndex > 3">
                    <path d="M9 16.17 4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z" />
                  </svg>
                  <svg aria-hidden="true" class="h-3 w-3 animate-spin text-white" fill="none" viewBox="0 0 24 24"
                    x-show="productExportPhaseIndex === 3">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="2"
                      stroke="currentColor"></circle>
                    <path class="opacity-75" d="M4 12a8 8 0 0 1 8-8v8z" fill="currentColor"></path>
                  </svg>
                </div>
                <span class="{{ $subtleText }} text-sm font-medium">{{ tenant_trans('export.downloading') }}</span>
              </div>
            </div>

            {{-- Progress Bar --}}
            <div class="space-y-1">
              <div class="flex items-center justify-between">
                <span class="{{ $mutedText }} text-xs">{{ tenant_trans('export.progress') }}</span>
                <span class="{{ $subtleText }} text-xs font-semibold" x-text="`${productExportPercent}%`"></span>
              </div>
              <div class="h-2 w-full overflow-hidden rounded-full bg-gray-200">
                <div :style="`width: ${productExportPercent}%`"
                  class="{{ $brandBg }} h-full opacity-90 transition-all duration-300"></div>
              </div>
            </div>

            {{-- Current Step Message --}}
            <div
              class="{{ $bgSoft }} {{ $subtleText }} rounded-md border border-gray-200 px-3 py-2 text-center text-sm">
              <p x-text="productCsvExportMessage || @js(tenant_trans('export.processing'))"></p>
            </div>

            {{-- Optional: Time estimate --}}
            <div class="space-y-1 text-center" x-show="productExportTimeRemaining > 0">
              <p class="{{ $mutedText }} text-xs">{{ tenant_trans('export.time_remaining') }}</p>
              <p class="{{ $subtleText }} text-sm font-semibold"
                x-text="formatTimeRemaining(productExportTimeRemaining)">
              </p>
            </div>

            {{-- Cancel Button (Sticky) --}}
            <div class="flex justify-center pt-2">
              <button :disabled="!productExportCancelable" @click="showProductExportCancelConfirm = true"
                class="{{ $panelBorder }} {{ $mutedText }} hover:{{ $bgSoft }} shadow-xs focus:outline-hidden rounded-md border px-4 py-2 text-sm disabled:cursor-not-allowed disabled:opacity-50"
                type="button">
                {{ tenant_trans('export.cancel_export') }}
              </button>
            </div>
          </div>
        </template>

        {{-- Cancel Confirmation Dialog --}}
        <div class="z-60 fixed inset-0 flex items-center justify-center bg-black/50" x-cloak
          x-show="showProductExportCancelConfirm" x-transition:enter="duration-150"
          x-transition:leave="duration-100">
          <div
            class="{{ $surfaceCard }} x-transition:enter-end='opacity-100 scale-100' x-transition:enter-start='opacity-0 scale-90' x-transition:enter='duration-300' x-transition:leave-end='opacity-0 scale-95' x-transition:leave-start='opacity-100 scale-100' x-transition:leave='duration-200' w-11/12 max-w-sm rounded-lg shadow-lg ring-1 ring-black/5">
            <div class="px-6 py-4">
              <h3 class="{{ $headingText }} font-semibold">{{ tenant_trans('export.cancel_confirmation') }}</h3>
              <p class="{{ $mutedText }} mt-2 text-sm">{{ tenant_trans('export.cancel_confirmation_text') }}</p>
            </div>
            <div class="flex justify-end gap-2 border-t border-gray-200 px-6 py-3">
              <button @click="showProductExportCancelConfirm = false"
                class="{{ $panelBorder }} {{ $subtleText }} hover:{{ $bgSoft }} rounded-md border px-4 py-2 text-sm"
                type="button">
                {{ tenant_trans('export.keep_exporting') }}
              </button>
              <button @click="cancelProductExport(); showProductExportCancelConfirm = false"
                class="rounded-md bg-red-600 px-4 py-2 text-sm text-white hover:bg-red-700" type="button">
                {{ tenant_trans('export.cancel_export') }}
              </button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
