<template x-teleport="body">
  <div @click.away="if (!csvImportSuccess || csvImportSuccess === 'validation_error') isCsvImportOpen = false"
    @keydown.escape.window="if (!csvImportSuccess || csvImportSuccess === 'validation_error') isCsvImportOpen = false"
    aria-labelledby="csv-category-import-title" aria-modal="true"
    class="fixed inset-0 z-[12200] flex items-center justify-center bg-black/60 backdrop-blur-[2px] transition-opacity"
    role="dialog" x-cloak x-show="isCsvImportOpen">
    <div :aria-busy="!!csvImportLoading"
      class="w-full max-w-md origin-center rounded-xl bg-white p-6 shadow-2xl ring-1 ring-black/5 transition-all will-change-transform motion-reduce:transform-none motion-reduce:transition-none"
      x-transition:enter-end="opacity-100 scale-100 translate-y-0"
      x-transition:enter-start="opacity-0 scale-75 translate-y-1" x-transition:enter="duration-300 ease-out"
      x-transition:leave-end="opacity-0 scale-90 translate-y-1"
      x-transition:leave-start="opacity-100 scale-100 translate-y-0" x-transition:leave="duration-200 ease-in">
      <h2 class="mb-4 text-lg font-semibold" id="csv-category-import-title">
        {{ tenant_trans('lang.csv_category_import') ?? 'CSVカテゴリーインポート' }}
      </h2>

      <!-- Success -->
      <template x-if="csvImportSuccess === true">
        <div>
          <p aria-live="polite" class="mb-4 text-green-600" role="status" x-text="csvImportMessage"></p>

          <!-- Summary -->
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
                <span class="font-semibold">{{ tenant_trans('lang.updated') }}:</span>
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
          <p aria-live="assertive" class="mb-2 text-red-600" role="alert" x-text="csvImportMessage"></p>
          <div class="max-h-60 overflow-y-auto rounded-sm bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-red-100">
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
        <form @submit.prevent="submitCsvImport" class="space-y-4">
          <label class="block">
            <span class="sr-only">CSV</span>
            <input :disabled="csvImportLoading" @change="handleCsvFileChange" accept=".csv"
              class="block w-full rounded-sm border border-gray-300 px-3 py-2 text-sm file:mr-3 file:rounded file:border-0 file:bg-gray-100 file:px-3 file:py-1.5 file:text-sm file:text-gray-700 focus:border-indigo-500 focus:ring-indigo-200"
              type="file" />
          </label>

          <div class="mt-2 flex items-center justify-end gap-2">
            <button @click="resetCsvModal()" class="{{ $btnGhost }}" type="button">
              {{ tenant_trans('lang.cancel') }}
            </button>

            <button :disabled="csvImportLoading" class="{{ $btn }}" type="submit">
              <span class="inline-flex items-center">
                <template x-if="csvImportLoading">
                  <svg aria-hidden="true" class="mr-2 h-5 w-5 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="4"
                      stroke="currentColor" />
                    <path class="opacity-75" d="M4 12a8 8 0 018-8v8z" fill="currentColor" />
                  </svg>
                </template>
                <span
                  x-text="csvImportLoading ? '{{ tenant_trans('lang.uploading') }}' : '{{ tenant_trans('lang.upload') }}'">
                </span>
              </span>
            </button>
          </div>
        </form>
      </template>
    </div>
  </div>
</template>
