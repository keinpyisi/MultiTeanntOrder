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
  $brandBg = $bg['600'] ?? 'bg-emerald-600';
  $brandText = $text['600'] ?? 'text-emerald-600';
  $brandBg50 = $bg['50'] ?? 'bg-emerald-50';
  $brandRing100 = $ring['100'] ?? 'ring-emerald-100';
  $focusRing =
      $theme['focus_ring'] ?? 'focus-visible:ring-emerald-500 focus-visible:ring-2 focus-visible:ring-offset-2';

  $wPal = $warning ?? [];
  $sPal = $success ?? [];
@endphp
<template x-teleport="body">
  <!-- CSV Export Modal (Expense) -->
  <div
    @click.away="
 if (!csvExportLoading && csvExportSuccess !== true && Date.now() > (_ignoreAwayUntil || 0)) {
 resetCsvExportModal()
 }
"
    @keydown.escape.window="
 if (!csvExportLoading && csvExportSuccess !== true && Date.now() > (_ignoreAwayUntil || 0)) {
 resetCsvExportModal()
 }
"
    aria-describedby="csv-export-desc" aria-labelledby="csv-export-title" aria-modal="true"
    class="fixed inset-0 z-[12200] flex items-center justify-center" role="dialog" x-cloak x-show="isCsvExportOpen"
    x-transition:enter-end="opacity-100" x-transition:enter-start="opacity-0" x-transition:enter="duration-150 ease-out"
    x-transition:leave-end="opacity-0" x-transition:leave-start="opacity-100" x-transition:leave="duration-100 ease-in"
    x-trap.noscroll="isCsvExportOpen">

    <div class="{{ $surfaceCard }} relative w-11/12 max-w-lg overflow-hidden rounded-xl shadow-2xl ring-1 ring-black/5"
      x-init="$nextTick(() => $refs.csvExportClose?.focus())" x-transition:enter-end="opacity-100 scale-100 translate-y-0"
      x-transition:enter-start="opacity-0 scale-90 translate-y-1"
      x-transition:enter="duration-300 ease-[cubic-bezier(0.175,0.885,0.32,1.275)]"
      x-transition:leave-end="opacity-0 scale-95 translate-y-1"
      x-transition:leave-start="opacity-100 scale-100 translate-y-0" x-transition:leave="duration-200 ease-in">

      {{-- Close --}}
      <button :disabled="csvExportLoading" @click="resetCsvExportModal()"
        aria-label="{{ tenant_trans('export.close') }}"
        class="{{ $focusRing }} {{ $panelBorder }} {{ $surfaceCard }} {{ $mutedText }} hover:{{ $bgSoft }} hover:{{ $subtleText }} shadow-xs focus:outline-hidden absolute right-3 top-3 z-10 inline-flex h-8 w-8 items-center justify-center rounded-md border"
        type="button" x-ref="csvExportClose">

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
          <h2 class="{{ $headingText }} text-lg font-semibold" id="csv-export-title">
            {{ tenant_trans('export.text_001') }}</h2>
          <p class="{{ $mutedText }} mt-0.5 text-sm" id="csv-export-desc">{{ tenant_trans('export.text_002') }}</p>
        </div>
      </div>
      {{-- Body --}}
      <div class="max-h-[65vh] overflow-y-auto px-6 pb-6 pt-4">
        {{-- Success --}}
        <template x-if="csvExportSuccess === true">
          <div class="space-y-4"></div>
          <div
            class="{{ $sPal['border200'] ?? 'border-emerald-200' }} {{ $sPal['bgSoft'] ?? 'bg-emerald-50' }} {{ $sPal['text700'] ?? 'text-emerald-800' }} flex items-start gap-3 rounded-md border border-gray-200 px-4 py-3">
            <svg aria-hidden="true" class="mt-0.5 h-5 w-5" fill="currentColor" viewBox="0 0 24 24">
              <path d="M9 16.17 4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z" />
            </svg>
            <p x-text="csvExportMessage"></p>
          </div>
          <div class="text-right">
            <button @click="resetCsvExportModal()"
              class="{{ $brandBg }} focus-visible:{{ $ring['500'] }} shadow-xs focus:outline-hidden inline-flex items-center rounded-md px-4 py-2 text-white hover:brightness-95 focus-visible:ring-2 focus-visible:ring-offset-2"
              type="button">
              OK
            </button>
          </div>
      </div>
</template>

{{-- Form --}}
<template x-if="csvExportSuccess !== true">
  <form @submit.prevent="submitCsvExport" class="space-y-4">
    <fieldset :disabled="csvExportLoading" class="space-y-3">
      {{-- 計上月 --}}
      <div>
        <label class="{{ $subtleText }} mb-1 block text-sm font-medium">{{ tenant_trans('index.text_095') }}</label>
        <input
          class="monthpicker {{ $panelBorder }} {{ $surfaceCard }} {{ $subtleText }} focus:outline-hidden w-full rounded-md border border-gray-200 px-3 py-2 text-sm"
          placeholder="{{ tenant_trans('index.text_119') }}" readonly type="text"
          x-model="csvExportParams.accounting_target_month" x-ref="csvExportAccountingMonth" />
      </div>

      <div class="relative">
        <label
          class="{{ $mutedText }} mb-1 block text-xs font-medium">{{ tenant_trans('export.category') }}</label>

        <!-- Trigger -->
        <button @click="categoryTreeOpen = !categoryTreeOpen; if(categoryTreeOpen) ensureCategoryTreeLoaded()"
          class="{{ $panelBorder }} {{ $surfaceCard }} {{ $subtleText }} focus:outline-hidden flex w-full items-center justify-between rounded-md border border-gray-200 px-3 py-2 text-sm focus:ring-1"
          type="button">
          <span class="truncate" x-text="selectedCategoryLabel || @js(tenant_trans('export.all'))"></span>

          <svg class="{{ $mutedText }} h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
            <path clip-rule="evenodd"
              d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.94a.75.75 0 111.08 1.04l-4.24 4.5a.75.75 0 01-1.08 0l-4.24-4.5a.75.75 0 01.02-1.06z"
              fill-rule="evenodd" />
          </svg>
        </button>

        <!-- Panel -->
        <div @click.outside="categoryTreeOpen = false"
          class="{{ $panelBorder }} {{ $surfaceCard }} absolute z-50 mt-2 w-full rounded-lg border border-gray-200 shadow-lg"
          x-cloak x-show="categoryTreeOpen">
          <!-- Top actions -->
          <div class="{{ $panelBorder }} flex items-center justify-between border-b px-3 py-2">
            <button @click="clearCategory()" class="{{ $mutedText }} hover:{{ $subtleText }} text-xs font-medium"
              type="button">{{ tenant_trans('export.all') }}</button>

            <div class="flex items-center gap-2">
              <button @click="expandAllCategories()" class="{{ $mutedText }} hover:{{ $subtleText }} text-xs"
                type="button">{{ tenant_trans('export.text_011') }}</button>
              <button @click="collapseAllCategories()" class="{{ $mutedText }} hover:{{ $subtleText }} text-xs"
                type="button">{{ tenant_trans('export.text_012') }}</button>
            </div>
          </div>

          <!-- Tree list -->
          <div class="max-h-80 overflow-auto p-1">
            <template x-if="categoryTreeLoading">
              <div class="{{ $mutedText }} px-3 py-3 text-sm">{{ tenant_trans('export.text_013') }}</div>
            </template>

            <template x-if="!categoryTreeLoading && visibleCategoryNodes.length === 0">
              <div class="{{ $mutedText }} px-3 py-3 text-sm">{{ tenant_trans('export.text_014') }}</div>
            </template>

            <template :key="n.key" x-for="n in visibleCategoryNodes">
              <div :class="stripAnyPrefix(String(filters.category)) === String(n.id) ? '{{ $bgSoft }}' : ''"
                class="hover:{{ $bgSoft }} flex w-full items-center gap-2 rounded-md px-2 py-2 text-sm">
                <!-- indent -->
                <span :style="`width:${(n.depth * 14)}px`" class="shrink-0"></span>

                <!-- chevron: expand/collapse ONLY -->
                <button :aria-label="{{ tenant_trans('export.text_021') }}" @click.stop="toggleCategoryNode(n)"
                  class="hover:{{ $bgSoft }} shrink-0 rounded-sm p-1" type="button" x-show="n.hasChildren">
                  <!-- base icon = DOWN chevron -->
                  <svg :class="expandedCategoryKeys.has(n.key) ? 'rotate-0' : '-rotate-90'"
                    class="{{ $mutedText }} h-4 w-4 transition-transform duration-150" fill="currentColor"
                    viewBox="0 0 20 20">
                    <path clip-rule="evenodd"
                      d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.94a.75.75 0 111.08 1.04l-4.24 4.5a.75.75 0 01-1.08 0l-4.24-4.5a.75.75 0 01.02-1.06z"
                      fill-rule="evenodd" />
                  </svg>
                </button>

                <!-- spacer so alignment stays when no children -->
                <span class="inline-block h-4 w-4 shrink-0" x-show="!n.hasChildren"></span>

                <!-- label: SELECT (parent or child) -->
                <button :title="n.name" @click="selectCategoryNode(n)"
                  class="{{ $subtleText }} min-w-0 flex-1 truncate text-left" type="button">
                  <span x-text="n.name"></span>
                  <span class="{{ $mutedText }} ml-2 text-[10px]"
                    x-show="n.hasChildren">{{ tenant_trans('export.text_015') }}</span>
                </button>

                <!-- hint -->
                <span class="{{ $mutedText }} shrink-0 text-xs"
                  x-show="!n.hasChildren">{{ tenant_trans('export.select') }}</span>
              </div>
            </template>

          </div>
        </div>
      </div>

      {{-- 店舗 --}}
      <div>
        <label class="{{ $subtleText }} mb-1 block text-sm font-medium">{{ tenant_trans('export.store') }}</label>
        <select
          class="{{ $panelBorder }} {{ $surfaceCard }} {{ $subtleText }} focus:outline-hidden w-full rounded-md border border-gray-200 px-3 py-2 text-sm focus:ring-2"
          x-model="csvExportParams.store_id">
          <option value="">{{ tenant_trans('export.all') }}</option>
          @foreach ($stores as $store)
            <option value="{{ $store['store_id'] }}">{{ $store['store_name'] }}</option>
          @endforeach
        </select>
      </div>

      {{-- エリア --}}
      <div>
        <label class="{{ $subtleText }} mb-1 block text-sm font-medium">{{ tenant_trans('index.area') }}</label>
        <select
          class="{{ $panelBorder }} {{ $surfaceCard }} {{ $subtleText }} focus:outline-hidden w-full rounded-md border border-gray-200 px-3 py-2 text-sm focus:ring-2"
          x-model="csvExportParams.area_id">
          <option value="">{{ tenant_trans('export.all') }}</option>
          @foreach ($store_areas as $area)
            <option value="{{ $area['store_area_id'] }}">{{ $area['store_area_name'] }}</option>
          @endforeach
        </select>
      </div>

      {{-- 店舗グループ --}}
      <div>
        <label
          class="{{ $subtleText }} mb-1 block text-sm font-medium">{{ tenant_trans('index.text_122') }}</label>
        <select
          class="{{ $panelBorder }} {{ $surfaceCard }} {{ $subtleText }} focus:outline-hidden w-full rounded-md border border-gray-200 px-3 py-2 text-sm focus:ring-2"
          x-model="csvExportParams.store_group_id">
          <option value="">{{ tenant_trans('export.all') }}</option>
          @foreach ($store_groups as $group)
            <option value="{{ $group['store_group_id'] }}">{{ $group['group_name'] }}</option>
          @endforeach
        </select>
      </div>

      {{-- Quick clear --}}
      <div class="pt-1">
        <button
          @click="csvExportParams.accounting_target_month = ''; csvExportParams.category_id = ''; csvExportParams.store_id = ''; csvExportParams.area_id = ''; csvExportParams.store_group_id = ''; selectedCategoryLabel = ''; $refs.csvExportAccountingMonth.value = '';"
          class="{{ $mutedText }} hover:{{ $subtleText }} text-sm underline underline-offset-4"
          type="button">{{ tenant_trans('export.text_018') }}</button>
      </div>
    </fieldset>

    {{-- Sticky footer --}}
    <div
      class="{{ $panelBorder }} {{ $modalFooterBg }} sticky bottom-0 -mx-6 mt-2 flex items-center justify-end gap-2 border-t px-6 py-4">
      <button :disabled="csvExportLoading" @click="resetCsvExportModal()"
        class="{{ $panelBorder }} {{ $surfaceCard }} {{ $subtleText }} hover:{{ $bgSoft }} shadow-xs focus:outline-hidden rounded-md border border-gray-200 px-4 py-2 text-sm focus-visible:ring-2 focus-visible:ring-offset-2"
        type="button">{{ tenant_trans('export.cancel') }}</button>

      <button :aria-busy="csvExportLoading" :disabled="csvExportLoading"
        class="{{ $buttonBgColor }} {{ $focusRing }} shadow-xs focus:outline-hidden inline-flex items-center justify-center rounded-md px-4 py-2 text-white hover:brightness-95 disabled:cursor-not-allowed disabled:opacity-60"
        type="submit">
        <svg aria-hidden="true" class="mr-2 h-5 w-5 animate-spin" fill="none" viewBox="0 0 24 24"
          x-show="csvExportLoading">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="4" stroke="currentColor">
          </circle>
          <path class="opacity-75" d="M4 12a8 8 0 0 1 8-8v8z" fill="currentColor"></path>
        </svg>
        <span x-text="csvExportLoading ? @js(tenant_trans('lang.csv_export_loading')) : @js(tenant_trans('lang.csv_export'))"></span>
      </button>
    </div>
  </form>
</template>

{{-- Progress View (shown during export) --}}
<template x-if="csvExportLoading">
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
          :class="exportPhaseIndex > 0 ? '{{ $brandBg }}' : (exportPhaseIndex >= 0 ? '{{ $brandBg }}' :
              'bg-gray-300')"
          class="flex h-6 w-6 items-center justify-center rounded-full">
          <svg aria-hidden="true" class="h-3 w-3 text-white" fill="currentColor" viewBox="0 0 24 24"
            x-show="exportPhaseIndex > 0">
            <path d="M9 16.17 4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z" />
          </svg>
          <svg aria-hidden="true" class="h-3 w-3 animate-spin text-white" fill="none" viewBox="0 0 24 24"
            x-show="exportPhaseIndex === 0">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="2" stroke="currentColor">
            </circle>
            <path class="opacity-75" d="M4 12a8 8 0 0 1 8-8v8z" fill="currentColor"></path>
          </svg>
        </div>
        <span class="{{ $subtleText }} text-sm font-medium">{{ tenant_trans('export.preparing') }}</span>
      </div>

      <div class="flex items-center gap-2">
        <div
          :class="exportPhaseIndex >= 1 ? (exportPhaseIndex > 1 ? '{{ $brandBg }}' : '{{ $brandBg }}') :
              'bg-gray-300'"
          class="flex h-6 w-6 items-center justify-center rounded-full">
          <svg aria-hidden="true" class="h-3 w-3 text-white" fill="currentColor" viewBox="0 0 24 24"
            x-show="exportPhaseIndex > 1">
            <path d="M9 16.17 4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z" />
          </svg>
          <svg aria-hidden="true" class="h-3 w-3 animate-spin text-white" fill="none" viewBox="0 0 24 24"
            x-show="exportPhaseIndex === 1">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="2" stroke="currentColor">
            </circle>
            <path class="opacity-75" d="M4 12a8 8 0 0 1 8-8v8z" fill="currentColor"></path>
          </svg>
        </div>
        <span class="{{ $subtleText }} text-sm font-medium">{{ tenant_trans('export.creating_sheets') }}</span>
      </div>

      <div class="flex items-center gap-2">
        <div
          :class="exportPhaseIndex >= 2 ? (exportPhaseIndex > 2 ? '{{ $brandBg }}' : '{{ $brandBg }}') :
              'bg-gray-300'"
          class="flex h-6 w-6 items-center justify-center rounded-full">
          <svg aria-hidden="true" class="h-3 w-3 text-white" fill="currentColor" viewBox="0 0 24 24"
            x-show="exportPhaseIndex > 2">
            <path d="M9 16.17 4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z" />
          </svg>
          <svg aria-hidden="true" class="h-3 w-3 animate-spin text-white" fill="none" viewBox="0 0 24 24"
            x-show="exportPhaseIndex === 2">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="2" stroke="currentColor">
            </circle>
            <path class="opacity-75" d="M4 12a8 8 0 0 1 8-8v8z" fill="currentColor"></path>
          </svg>
        </div>
        <span class="{{ $subtleText }} text-sm font-medium">{{ tenant_trans('export.finalizing') }}</span>
      </div>

      <div class="flex items-center gap-2">
        <div :class="exportPhaseIndex >= 3 ? '{{ $brandBg }}' : 'bg-gray-300'"
          class="flex h-6 w-6 items-center justify-center rounded-full">
          <svg aria-hidden="true" class="h-3 w-3 text-white" fill="currentColor" viewBox="0 0 24 24"
            x-show="exportPhaseIndex > 3">
            <path d="M9 16.17 4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z" />
          </svg>
          <svg aria-hidden="true" class="h-3 w-3 animate-spin text-white" fill="none" viewBox="0 0 24 24"
            x-show="exportPhaseIndex === 3">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="2" stroke="currentColor">
            </circle>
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
        <span class="{{ $subtleText }} text-xs font-semibold" x-text="`${exportPercent}%`"></span>
      </div>
      <div class="h-2 w-full overflow-hidden rounded-full bg-gray-200">
        <div :style="`width: ${exportPercent}%`"
          class="{{ $brandBg }} h-full opacity-90 transition-all duration-300"></div>
      </div>
    </div>

    {{-- Current Step Message --}}
    <div
      class="{{ $bgSoft }} {{ $subtleText }} rounded-md border border-gray-200 px-3 py-2 text-center text-sm">
      <p x-text="csvExportMessage || @js(tenant_trans('export.processing'))"></p>
    </div>

    {{-- Optional: Time estimate --}}
    <div class="space-y-1 text-center" x-show="exportTimeRemaining > 0">
      <p class="{{ $mutedText }} text-xs">{{ tenant_trans('export.time_remaining') }}</p>
      <p class="{{ $subtleText }} text-sm font-semibold" x-text="formatTimeRemaining(exportTimeRemaining)">
      </p>
    </div>

    {{-- Cancel Button (Sticky) --}}
    <div class="flex justify-center pt-2">
      <button :disabled="!exportCancelable" @click="showExportCancelConfirm = true"
        class="{{ $panelBorder }} {{ $mutedText }} hover:{{ $bgSoft }} shadow-xs focus:outline-hidden rounded-md border border-gray-200 px-4 py-2 text-sm disabled:cursor-not-allowed disabled:opacity-50"
        type="button">
        {{ tenant_trans('export.cancel_export') }}
      </button>
    </div>
  </div>
</template>

{{-- Cancel Confirmation Dialog --}}
<div class="z-60 fixed inset-0 flex items-center justify-center bg-black/50" x-cloak x-show="showExportCancelConfirm"
  x-transition:enter="duration-150" x-transition:leave="duration-100">
  <div
    class="{{ $surfaceCard }} x-transition:enter-end='opacity-100 scale-100' x-transition:enter-start='opacity-0 scale-90' x-transition:enter='duration-300' x-transition:leave-end='opacity-0 scale-95' x-transition:leave-start='opacity-100 scale-100' x-transition:leave='duration-200' w-11/12 max-w-sm rounded-lg shadow-lg ring-1 ring-black/5">
    <div class="px-6 py-4">
      <h3 class="{{ $headingText }} font-semibold">{{ tenant_trans('export.cancel_confirmation') }}</h3>
      <p class="{{ $mutedText }} mt-2 text-sm">{{ tenant_trans('export.cancel_confirmation_text') }}</p>
    </div>
    <div class="flex justify-end gap-2 border-t border-gray-200 px-6 py-3">
      <button @click="showExportCancelConfirm = false"
        class="{{ $panelBorder }} {{ $subtleText }} hover:{{ $bgSoft }} rounded-md border px-4 py-2 text-sm"
        type="button">
        {{ tenant_trans('export.keep_exporting') }}
      </button>
      <button @click="cancelExport(); showExportCancelConfirm = false"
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
