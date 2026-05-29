<template x-teleport="body">
  <div @click.away="if (!csvImportSuccess || csvImportSuccess === 'validation_error') isCsvImportOpen = false"
    aria-labelledby="csv-category-import-title" aria-modal="true"
    class="fixed inset-0 z-[12200] flex items-center justify-center bg-black/50 transition-opacity" role="dialog" x-cloak
    x-show="isCsvImportOpen" x-transition:enter-end="opacity-100" x-transition:enter-start="opacity-0"
    x-transition:enter="ease-out duration-300" x-transition:leave-end="opacity-0" x-transition:leave-start="opacity-100"
    x-transition:leave="ease-in duration-200">
    <div class="w-full max-w-md rounded-lg bg-white p-6 shadow-xl transition-all"
      x-transition:enter-end="opacity-100 scale-100" x-transition:enter-start="opacity-0 scale-75"
      x-transition:enter="ease-out duration-300" x-transition:leave-end="opacity-0 scale-75"
      x-transition:leave-start="opacity-100 scale-100" x-transition:leave="ease-in duration-200">
      <h2 class="mb-4 text-lg font-semibold" id="csv-category-import-title">{{ tenant_trans('import.text_008') }}</h2>

      <!-- Success -->
      <template x-if="csvImportSuccess === true">
        <div>
          <p aria-live="polite" class="mb-4 text-green-600" x-text="csvImportMessage"></p>

          <!-- Show summary if available -->
          <template x-if="csvImportSummary">
            <ul class="mb-4 space-y-1 text-sm text-gray-700">
              <li>
                <span class="font-semibold">{{ tenant_trans('lang.total') }}:</span>
                <span x-text="csvImportSummary.total"></span>
              </li>
              <li>
                <span class="font-semibold">{{ tenant_trans('lang.inserted') }}:</span>
                <span x-text="csvImportSummary.inserted"></span>
              </li>
              <li>
                <span class="font-semibold">{{ tenant_trans('lang.update') }}:</span>
                <span x-text="csvImportSummary.updated"></span>
              </li>
              <li>
                <span class="font-semibold">{{ tenant_trans('lang.skipped') }}:</span>
                <span x-text="csvImportSummary.skipped"></span>
              </li>
            </ul>
          </template>

          <div class="flex justify-end">
            <button @click="resetCsvModal()" class="{{ $btn }}">
              OK
            </button>
          </div>
        </div>
      </template>

      <!-- Validation Error (422) -->
      <template x-if="csvImportSuccess === 'validation_error'">
        <div>
          <p aria-live="polite" class="mb-2 text-red-600" x-text="csvImportMessage"></p>
          <div class="max-h-60 overflow-y-auto rounded-sm bg-red-100 px-4 py-3 text-sm text-red-800">
            <ul class="list-inside list-disc space-y-1">
              <template :key="field" x-for="(messages, field) in csvImportErrors">
                <li>
                  <span class="font-semibold" x-text="field + ':'"></span>
                  <template :key="msg" x-for="msg in messages">
                    <span class="ml-1" x-text="msg"></span>
                  </template>
                </li>
              </template>
            </ul>
          </div>
          <div class="mt-4 flex justify-end">
            <button @click="resetCsvModal()" class="{{ $btn }}">
              OK
            </button>
          </div>
        </div>
      </template>

      <!-- Upload Form -->
      <template x-if="csvImportSuccess !== true && csvImportSuccess !== 'validation_error'">
        <form @submit.prevent="submitCsvImport" novalidate>
          <input @change="handleCsvFileChange" accept=".csv"
            class="focus:border-{{ $theme['name'] }}-500 focus:ring-{{ $theme['name'] }}-200 focus:outline-hidden block w-full rounded-sm border border-gray-300 px-3 py-2 text-sm focus:ring-2"
            type="file" />

          <div class="mt-4 flex justify-end gap-2">
            <button @click="resetCsvModal()" class="{{ $btnGhost }}" type="button">
              {{ tenant_trans('lang.cancel') }}
            </button>

            <button :disabled="csvImportLoading" class="{{ $btn }} disabled:opacity-50" type="submit">
              <span class="inline-flex items-center">
                <svg aria-hidden="true" class="mr-2 h-5 w-5 animate-spin text-white" fill="none" viewBox="0 0 24 24"
                  x-show="csvImportLoading">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="4"
                    stroke="currentColor">
                  </circle>
                  <path class="opacity-75" d="M4 12a8 8 0 018-8v8z" fill="currentColor"></path>
                </svg>
                <span
                  x-text="csvImportLoading ? '{{ tenant_trans('lang.uploading') }}' : '{{ tenant_trans('lang.upload') }}'"></span>
              </span>
            </button>
          </div>
        </form>
      </template>
    </div>
  </div>
</template>
