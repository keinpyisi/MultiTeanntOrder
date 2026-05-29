@php
  // Use theme system variables instead of parsing
  $focusRing =
      $theme['focus_ring'] ?? 'focus-visible:ring-emerald-500 focus-visible:ring-2 focus-visible:ring-offset-2';
  $panelRing = $theme['ring_base'] ?? 'ring-emerald-300';
  $text700 = $neutral['textStrong'] ?? 'text-gray-700';
  $btnPrimary =
      $btn ?? ($bgClass . ' hover:brightness-95 text-white' ?? 'bg-emerald-600 hover:bg-emerald-700 text-white');
  $borderFocus = $border['500'] ?? 'focus:border-emerald-500';
  $ringFocus = $ring['500'] ?? 'focus:ring-emerald-500';
@endphp
<template x-teleport="body">
  <!-- DynamicForm Export Modal -->
  <div @click.self="resetExportModal()" @keydown.escape.window="resetExportModal()"
    aria-labelledby="dynamic-form-export-title" aria-modal="true"
    class="backdrop-blur-xs fixed inset-0 z-[12200] flex items-center justify-center bg-black/50 px-4" role="dialog"
    x-cloak x-show="isExportModalOpen">
    <div @click.stop
      class="{{ $panelRing }} w-full max-w-xl overflow-hidden rounded-2xl bg-white p-6 shadow-2xl ring-1">
      {{-- Header --}}
      <div class="mb-4 flex items-center justify-between">
        <div>
          <p class="text-xs text-gray-400">{{ tenant_trans('export.text_040') }}</p>
          <h2 class="{{ $text700 }} mt-1 text-lg font-bold" id="dynamic-form-export-title">
            {{ tenant_trans('export.text_041') }}</h2>
        </div>
        <button @click="resetExportModal()" class="text-gray-400 hover:text-gray-600" type="button">
          <i class="fas fa-times"></i>
        </button>
      </div>

      {{-- Body --}}
      <div class="space-y-4 text-sm text-gray-700">
        <p class="text-xs text-gray-500">{{ tenant_trans('export.text_042') }}</p>

        {{-- Date field + range --}}
        <div class="grid gap-3 md:grid-cols-[140px,1fr]">
          <label class="mt-2 text-xs font-semibold text-gray-500">{{ tenant_trans('export.text_043') }}</label>
          <div class="space-y-2">
            <select
              class="{{ $borderFocus }} {{ $ringFocus }} focus:outline-hidden block w-full rounded-md border border-gray-300 px-2 py-1.5 text-xs focus:ring-1"
              x-model="exportFilters.dateField">
              <option value="">{{ tenant_trans('export.text_044') }}</option>
              <option value="order_date">{{ tenant_trans('export.text_045') }}</option>
              <option value="deliver_date">{{ tenant_trans('export.text_046') }}</option>
            </select>

            <div class="mt-1 space-y-1" data-range-export>
              <input
                class="datepicker-export {{ $borderFocus }} {{ $ringFocus }} focus:outline-hidden block w-full rounded-md border border-gray-300 px-3 py-1.5 text-xs focus:ring-1"
                placeholder="{{ tenant_trans('export.text_052') }}" type="text" />
              {{-- hidden actual values; JS がここに set する --}}
              <input name="export_date_from" type="hidden" />
              <input name="export_date_to" type="hidden" />
              <button class="mt-1 inline-flex items-center gap-1 text-[11px] text-gray-400 hover:text-gray-600"
                data-clear-range type="button">
                <i class="fas fa-eraser"></i>
                <span>{{ tenant_trans('export.text_047') }}</span>
              </button>
            </div>
          </div>
        </div>

        {{-- Keyword --}}
        <div class="grid gap-3 md:grid-cols-[140px,1fr]">
          <label class="mt-2 text-xs font-semibold text-gray-500">{{ tenant_trans('export.text_048') }}</label>
          <input
            class="{{ $borderFocus }} {{ $ringFocus }} focus:outline-hidden w-full rounded-md border border-gray-300 px-3 py-1.5 text-xs focus:ring-1"
            placeholder="{{ tenant_trans('export.text_053') }}" type="text" x-model="exportFilters.keyword" />
        </div>

        {{-- Request No --}}
        <div class="grid gap-3 md:grid-cols-[140px,1fr]">
          <label class="mt-2 text-xs font-semibold text-gray-500">{{ tenant_trans('export.text_049') }}</label>
          <input
            class="{{ $borderFocus }} {{ $ringFocus }} focus:outline-hidden w-full rounded-md border border-gray-300 px-3 py-1.5 text-xs focus:ring-1"
            placeholder="{{ tenant_trans('export.text_054') }}" type="text" x-model="exportFilters.requestNo" />
        </div>

      </div>

      {{-- Footer --}}
      <div class="mt-6 flex items-center justify-end gap-3">
        <x-back::button
          class="{{ $btnGhost ?? 'rounded-md border border-gray-300 bg-white px-4 py-2 text-gray-700 hover:bg-gray-50' }} {{ $focusRing }}"
          on-click="resetExportModal()" type="button">{{ tenant_trans('export.cancel') }}</x-back::button>

        <x-back::button
          class="{{ $focusRing }} {{ $btnPrimary }} shadow-xs inline-flex items-center rounded-md px-4 py-2 text-xs font-semibold text-white hover:brightness-95 disabled:cursor-not-allowed disabled:opacity-60"
          icon="fas fa-file-excel" on-click="confirmExport()" type="button" x-bind:disabled="exportLoading">
          <span x-show="!exportLoading">{{ tenant_trans('export.export') }}</span>
          <span x-show="exportLoading">
            <i class="fas fa-spinner fa-spin mr-1"></i>{{ tenant_trans('export.text_051') }}</span>
        </x-back::button>
      </div>
    </div>
  </div>
</template>
