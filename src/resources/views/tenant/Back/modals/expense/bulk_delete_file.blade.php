@php
  $isDark = $theme['is_dark'] ?? false;
  $headingText = $neutral['textStrong'] ?? 'text-gray-900';
  $subtleText = $neutral['textSubtle'] ?? 'text-gray-700';
  $mutedText = $neutral['textMuted'] ?? 'text-gray-500';
  $faintText = $neutral['textFaint'] ?? 'text-gray-400';
  $panelBorder = $neutral['border'] ?? 'border-gray-200';
  $bgSoft = $neutral['bgSoft'] ?? 'bg-gray-50';
  $surfaceCard = $surface['card'] ?? 'bg-white';
@endphp
<template x-teleport="body">
  <!-- Bulk Delete Modal (Light only) -->
  <div aria-modal="true" class="fixed inset-0 z-[12200] flex items-center justify-center" role="dialog" x-cloak
    x-show="isBulkDeleteOpen" x-transition.opacity>
    <!-- Backdrop -->
    <div @click="closeBulkDeleteModal()" class="absolute inset-0"></div>

    <!-- Panel -->
    <div @keydown.escape.window="closeBulkDeleteModal()"
      class="{{ $panelBorder }} {{ $surfaceCard }} relative w-[95vw] max-w-2xl overflow-hidden rounded-2xl border border-gray-200 shadow-2xl">
      <!-- Header -->
      <div class="{{ $panelBorder }} flex items-start justify-between border-b px-6 py-5">
        <div class="flex gap-3">
          <div
            class="{{ $danger['bgSoft'] ?? 'bg-red-50' }} mt-0.5 flex h-10 w-10 items-center justify-center rounded-xl">
            <i class="fa-solid fa-trash-can {{ $danger['text700'] ?? 'text-red-600' }}"></i>
          </div>

          <div>
            <div class="{{ $headingText }} text-lg font-semibold">{{ tenant_trans('bulk_delete_file.text_001') }}</div>
            <div class="{{ $mutedText }} mt-1 text-sm">{{ tenant_trans('bulk_delete_file.text_002') }}</div>
          </div>
        </div>

        <button @click="closeBulkDeleteModal()"
          class="{{ $mutedText }} hover:{{ $bgSoft }} rounded-xl px-3 py-2" type="button">
          <i class="fa-solid fa-xmark"></i>
        </button>
      </div>

      <!-- Body -->
      <div class="space-y-4 px-6 py-5">
        <!-- Warning -->
        <div
          class="{{ $danger['border200'] ?? 'border-red-200' }} {{ $danger['bgSoft'] ?? 'bg-red-50' }} rounded-xl border border-gray-200 px-4 py-3">
          <div class="flex gap-3">
            <i class="fa-solid fa-triangle-exclamation {{ $danger['text700'] ?? 'text-red-600' }} mt-0.5"></i>
            <div class="{{ $danger['text']['800'] ?? 'text-red-800' }} text-sm">
              <div class="font-semibold">{{ tenant_trans('bulk_delete_file.text_003') }}</div>
              <div class="mt-1">{{ tenant_trans('bulk_delete_file.text_004') }}</div>
            </div>
          </div>
        </div>

        <!-- Select -->
        <div class="space-y-2">
          <label
            class="{{ $subtleText }} text-sm font-medium">{{ tenant_trans('bulk_delete_file.text_005') }}</label>

          <div class="relative">
            <select :disabled="bulkDelete.loading || bulkDelete.previewLoading"
              @change="onBulkDeleteSelect($event.target.value)"
              class="{{ $panelBorder }} {{ $surfaceCard }} {{ $headingText }} focus:outline-hidden w-full rounded-xl border border-gray-200 px-3 py-2.5 focus:ring-2 focus:ring-red-500/30"
              x-model="bulkDelete.selectedMask" x-ref="bulkDeleteSelect">
              <option value="">{{ tenant_trans('bulk_delete_file.please_select') }}</option>
              <template :key="f.mask" x-for="f in (availableFileNames || [])">
                <option :value="f.mask" x-text="f.mask"></option>
              </template>
            </select>

            <div class="{{ $mutedText }} absolute right-3 top-1/2 -translate-y-1/2"
              x-show="bulkDelete.previewLoading">
              <i class="fa-solid fa-spinner fa-spin"></i>
            </div>
          </div>

          <div class="{{ $mutedText }} text-xs">{{ tenant_trans('bulk_delete_file.text_007') }}</div>
        </div>

        <!-- Full name preview -->
        <div class="space-y-2" x-show="bulkDelete.selectedFull">
          <label
            class="{{ $subtleText }} text-sm font-medium">{{ tenant_trans('bulk_delete_file.text_008') }}</label>

          <div class="flex gap-2">
            <input :value="bulkDelete.selectedFull"
              class="{{ $panelBorder }} {{ $bgSoft }} {{ $headingText }} flex-1 rounded-xl border border-gray-200 px-3 py-2.5 font-mono text-xs"
              readonly type="text" />
            <button :disabled="!bulkDelete.selectedFull"
              @click="navigator.clipboard?.writeText(bulkDelete.selectedFull || '')"
              class="{{ $panelBorder }} {{ $subtleText }} hover:{{ $bgSoft }} rounded-xl border border-gray-200 px-4 py-2.5"
              title="{{ tenant_trans('bulk_delete_file.text_015') }}" type="button">
              <i class="fa-regular fa-copy"></i>
            </button>
          </div>

          <div class="{{ $mutedText }} text-xs">{{ tenant_trans('bulk_delete_file.text_009') }}</div>
        </div>

        <!-- Count / status -->
        <div class="{{ $panelBorder }} {{ $bgSoft }} rounded-xl border border-gray-200 px-4 py-3">
          <div class="flex items-center justify-between gap-3">
            <div class="{{ $subtleText }} text-sm">{{ tenant_trans('bulk_delete_file.text_010') }}</div>

            <div class="text-sm">
              <template x-if="bulkDelete.recordCount === null">
                <span class="{{ $mutedText }} inline-flex items-center gap-2">
                  <i class="fa-regular fa-circle-question"></i>{{ tenant_trans('bulk_delete_file.text_011') }}</span>
              </template>

              <template x-if="bulkDelete.recordCount !== null">
                <span class="{{ $headingText }} inline-flex items-center gap-2 font-semibold">
                  <i class="fa-solid fa-database"></i>
                  <span x-text="bulkDelete.recordCount.toLocaleString('ja-JP') + ' 件'"></span>
                </span>
              </template>
            </div>
          </div>

          <div class="{{ $mutedText }} mt-2 text-xs" x-text="bulkDelete.message"></div>
          <div class="{{ $danger['text700'] ?? 'text-red-600' }} mt-2 text-xs" x-show="bulkDelete.error"
            x-text="bulkDelete.error"></div>
        </div>
      </div>

      <!-- Footer -->
      <div class="{{ $panelBorder }} flex items-center justify-end gap-2 border-t px-6 py-5">
        <button :disabled="bulkDelete.loading" @click="closeBulkDeleteModal()"
          class="{{ $panelBorder }} {{ $surfaceCard }} {{ $subtleText }} hover:{{ $bgSoft }} rounded-xl border border-gray-200 px-4 py-2.5"
          type="button">{{ tenant_trans('bulk_delete_file.cancel') }}</button>

        <button :disabled="bulkDelete.loading || !bulkDelete.selectedFull" @click="submitBulkDelete()"
          class="{{ $danger['btn'] ?? 'bg-red-600 text-white hover:bg-red-700' }} rounded-xl px-5 py-2.5 disabled:cursor-not-allowed disabled:opacity-50"
          type="button">
          <span x-show="!bulkDelete.loading">
            <i class="fa-solid fa-trash-can mr-2"></i>{{ tenant_trans('bulk_delete_file.text_013') }}</span>
          <span x-show="bulkDelete.loading">
            <i class="fa-solid fa-spinner fa-spin mr-2"></i>{{ tenant_trans('bulk_delete_file.text_014') }}</span>
        </button>
      </div>
    </div>
  </div>
</template>
