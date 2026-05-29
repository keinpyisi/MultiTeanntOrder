@php
  $focusRing = $theme['focus_ring'] ?? 'focus-visible:ring-2 focus-visible:ring-offset-2';
  $focusBorder500 = $border['500'] ?? 'focus:border-emerald-500';
  $focusRing200 = $ring['200'] ?? 'focus:ring-emerald-200';
  $btnPrimary = $btn ?? 'bg-emerald-600 text-white rounded-md px-4 py-2 hover:brightness-95';
  $btnGhostUi = $btnGhost ?? 'rounded-md border border-gray-300 bg-white px-4 py-2 text-gray-700 hover:bg-gray-50';
  $dangerText = $danger['text']['600'] ?? 'text-red-600';
  $dangerTextSm = $danger['text']['500'] ?? 'text-red-500';
@endphp
<template x-teleport="body">
  <!-- CSV インポートモーダル -->
  <div @click.self="isCsvImportOpen = false" @keydown.escape.window="isCsvImportOpen = false"
    aria-labelledby="csv-import-title" aria-modal="true"
    class="fixed inset-0 z-[12200] flex items-center justify-center bg-black/60 backdrop-blur-[2px]" role="dialog"
    x-cloak x-show="isCsvImportOpen" x-trap.noscroll="isCsvImportOpen">
    <div @click.away="isCsvImportOpen = false"
      class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-lg bg-white p-6 shadow-2xl ring-1 ring-black/5 transition-all"
      x-transition:enter-end="opacity-100 scale-100 translate-y-0"
      x-transition:enter-start="opacity-0 scale-95 translate-y-1" x-transition:enter="ease-out duration-300"
      x-transition:leave-end="opacity-0 scale-95 translate-y-1"
      x-transition:leave-start="opacity-100 scale-100 translate-y-0" x-transition:leave="ease-in duration-200">
      <!-- Header -->
      <div class="mb-4 flex items-center justify-between">
        <h3 class="text-lg font-semibold" id="csv-import-title">{{ tenant_trans('lang.csv_import') }} -
          {{ tenant_trans('lang.supplier_store_group_master') }}</h3>
        <x-back::button :tone="'neutral'" aria-label="{{ tenant_trans('create.close') }}" type="button"
          x-on:click="isCsvImportOpen = false">
          ×
        </x-back::button>
      </div>

      <!-- CSV Format Info -->
      <div class="mb-4 rounded-md border border-blue-200 bg-blue-50 p-4">
        <h4 class="mb-2 text-sm font-semibold text-blue-900">
          {{ tenant_trans('lang.supplier_store_group_csv_format_title') }}</h4>
        <div class="space-y-1 text-sm text-blue-800">
          <p><strong>{{ tenant_trans('lang.supplier_store_group_csv_required') }}:</strong>
            {{ tenant_trans('lang.supplier_store_group_csv_columns_required') }}</p>
          <p><strong>{{ tenant_trans('lang.supplier_store_group_csv_optional') }}:</strong>
            {{ tenant_trans('lang.supplier_store_group_csv_columns_optional') }}</p>
        </div>
        <div class="mt-2 text-xs text-blue-700">
          <p>{{ tenant_trans('lang.supplier_store_group_csv_supplier_note') }}</p>
          <p>{{ tenant_trans('lang.supplier_store_group_csv_stores_note') }}</p>
        </div>
      </div>

      <!-- File upload form -->
      <form @submit.prevent="uploadCsv()" id="csvImportForm" novalidate>
        <div class="mb-4">
          <label class="mb-1 block text-sm font-medium" for="csv_file">{{ tenant_trans('lang.csv_file') }}<span
              aria-hidden="true" class="{{ $dangerText }}">*</span></label>

          <input :key="csvInputKey" @change="csvFile = $event.target.files[0]" accept=".csv"
            class="{{ $focusBorder500 }} {{ $focusRing200 }} focus:outline-hidden w-full rounded-md border border-gray-300 p-2"
            id="csv_file" name="csv_file" required type="file" />

          <p class="mt-1 text-xs text-gray-500" x-show="csvFile"
            x-text="`{{ tenant_trans('index.text_147') }}: ${csvFile?.name}`"></p>
        </div>

        <!-- Upload Status -->
        <template x-if="csvUploadStatus">
          <div
            :class="{
                'bg-green-50 border-green-200 text-green-800': csvUploadStatus.success,
                'bg-red-50 border-red-200 text-red-800': !csvUploadStatus.success
            }"
            class="mb-4 rounded-md border p-4">
            <div class="flex items-start">
              <i :class="csvUploadStatus.success ? 'fa-check-circle text-green-600' : 'fa-times-circle text-red-600'"
                class="fas mr-2 mt-0.5"></i>
              <div class="flex-1">
                <h4 class="text-sm font-semibold"
                  x-text="csvUploadStatus.success ? '{{ tenant_trans('lang.success_title') }}' : '{{ tenant_trans('lang.error_title') }}'">
                </h4>

                <template x-if="csvUploadStatus.summary">
                  <div class="mt-2 space-y-1 text-sm">
                    <p>{{ tenant_trans('lang.total') }}: <strong
                        x-text="csvUploadStatus.summary.total"></strong>{{ tenant_trans('index.text_080') }}
                    </p>
                    <p>{{ tenant_trans('index.text_129') }}: <strong
                        x-text="csvUploadStatus.summary.inserted"></strong>{{ tenant_trans('index.text_080') }}
                    </p>
                    <p>{{ tenant_trans('index.text_130') }}: <strong
                        x-text="csvUploadStatus.summary.updated"></strong>{{ tenant_trans('index.text_080') }}
                    </p>
                    <p>{{ tenant_trans('index.text_131') }}: <strong
                        x-text="csvUploadStatus.summary.skipped"></strong>{{ tenant_trans('index.text_080') }}
                    </p>
                  </div>
                </template>

                <template x-if="csvUploadStatus.skipped_details && csvUploadStatus.skipped_details.length > 0">
                  <div class="mt-3">
                    <p class="text-sm font-semibold">{{ tenant_trans('index.text_132') }}:</p>
                    <div class="mt-1 max-h-32 overflow-y-auto">
                      <template :key="skip.row" x-for="skip in csvUploadStatus.skipped_details">
                        <div class="rounded bg-white p-1 text-xs">
                          <span class="font-medium">{{ tenant_trans('index.text_133') }} <span
                              x-text="skip.row"></span>:</span>
                          <span x-text="skip.reason"></span>
                        </div>
                      </template>
                    </div>
                  </div>
                </template>

                <template x-if="csvUploadStatus.message">
                  <p class="mt-2 text-sm" x-text="csvUploadStatus.message"></p>
                </template>
              </div>
            </div>
          </div>
        </template>

        <!-- Buttons -->
        <div class="flex justify-end gap-2">
          <x-back::button :tone="'neutral'" type="button" x-on:click="isCsvImportOpen = false">
            {{ tenant_trans('create.close') }}
          </x-back::button>
          <x-back::button :color="true" :loading="'csvUploading'" type="submit" x-bind:disabled="!csvFile">
            {{ tenant_trans('lang.csv_import') }}
          </x-back::button>
        </div>
      </form>
    </div>
  </div>
</template>
