<template x-teleport="body">
  <div
    @click.away="if (!csvImportLoading && !['queued','validation_error',true].includes(csvImportSuccess)) isCsvImportOpen = false"
    @keydown.escape.window="if (!csvImportLoading && !['queued','validation_error',true].includes(csvImportSuccess)) isCsvImportOpen = false"
    aria-labelledby="csv-supplier-import-title" aria-modal="true"
    class="fixed inset-0 z-[12200] flex items-center justify-center bg-black/50 transition-opacity" role="dialog" x-cloak
    x-show="isCsvImportOpen"
    x-trap.noscroll="isCsvImportOpen && !csvImportLoading && !['queued','validation_error',true].includes(csvImportSuccess)">
    <div class="w-full max-w-md rounded-lg bg-white p-6 shadow-xl ring-1 ring-black/5 transition-all"
      x-transition:enter-end="opacity-100 scale-100" x-transition:enter-start="opacity-0 scale-75"
      x-transition:enter="ease-out duration-300" x-transition:leave-end="opacity-0 scale-75"
      x-transition:leave-start="opacity-100 scale-100" x-transition:leave="ease-in duration-200">
      <h2 class="mb-4 text-lg font-semibold" id="csv-supplier-import-title">{{ tenant_trans('import.text_024') }}</h2>

      <!-- Queued -->
      <template x-if="csvImportSuccess === 'queued'">
        <div>
          <p class="text-{{ $theme['name'] }}-600 mb-4" x-text="csvImportMessage || 'インポート処理をキューに登録しました。完了までお待ちください。'">
          </p>

          <!-- Summary while queued (added here) -->
          <template x-if="csvImportSummary">
            <ul class="mb-4 space-y-1 text-sm text-gray-700">
              <li>
                <span class="font-semibold">{{ tenant_trans('lang.total') }}:</span>
                <span x-text="csvImportSummary.total"></span>
              </li>
              <li>
                <span class="font-semibold">{{ tenant_trans('lang.inserted') }}:</span>
                <span x-text="csvImportSummary.to_be_inserted"></span>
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
            <button @click="resetCsvModal()" class="{{ $btn }}" type="button">
              OK
            </button>
          </div>
        </div>
      </template>

      <!-- Success (finished import with summary) -->
      <template x-if="csvImportSuccess === true">
        <div>
          <p class="mb-4 text-green-600" x-text="csvImportMessage"></p>

          <template x-if="csvImportSummary">
            <ul class="mb-4 space-y-1 text-sm text-gray-700">
              <li>
                <span class="font-semibold">{{ tenant_trans('lang.total') }}:</span>
                <span x-text="csvImportSummary.total"></span>
              </li>
              <li>
                <span class="font-semibold">{{ tenant_trans('lang.inserted') }}:</span>
                <span x-text="csvImportSummary.to_be_inserted"></span>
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
            <button @click="resetCsvModal()" class="{{ $btn }}" type="button">
              OK
            </button>
          </div>
        </div>
      </template>

      <!-- Validation Error (422) -->
      <template x-if="csvImportSuccess === 'validation_error'">
        <div>
          <p class="mb-2 text-red-600" x-text="csvImportMessage"></p>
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
            <button @click="resetCsvModal()" class="{{ $btn }}" type="button">
              OK
            </button>
          </div>
        </div>
      </template>

      <!-- Upload Form -->
      <template x-if="csvImportSuccess === null">
        <form @submit.prevent="submitCsvImport" aria-live="polite">
          <input @change="handleCsvFileChange" accept=".csv"
            class="block w-full rounded-sm border border-gray-300 px-3 py-2 text-sm" type="file" />

          <div class="mt-4 flex justify-end space-x-2">
            <button :disabled="csvImportLoading" @click="resetCsvModal()" class="{{ $btnGhost }}" type="button">
              {{ tenant_trans('lang.cancel') }}
            </button>

            <button :aria-busy="csvImportLoading" :disabled="csvImportLoading"
              class="{{ $btn }} disabled:opacity-50" type="submit">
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
  <template>
