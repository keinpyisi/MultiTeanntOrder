<template x-teleport="body">
  <div @click.away="if (!csvImportLoading && csvImportSuccess !== true) isCsvImportOpen = false"
    @keydown.escape.window="if (!csvImportLoading && csvImportSuccess !== true) isCsvImportOpen = false"
    aria-describedby="store-group-csv-desc" aria-labelledby="store-group-csv-title" aria-modal="true"
    class="fixed inset-0 z-[12200] flex items-center justify-center bg-black/60 backdrop-blur-[2px]" role="dialog"
    x-cloak x-show="isCsvImportOpen" x-transition:enter-end="opacity-100" x-transition:enter-start="opacity-0"
    x-transition:enter="duration-150 ease-out" x-transition:leave-end="opacity-0" x-transition:leave-start="opacity-100"
    x-transition:leave="duration-100 ease-in"
    x-trap.noscroll="isCsvImportOpen && !csvImportLoading && csvImportSuccess !== true">
    <div class="relative w-full max-w-md overflow-hidden rounded-xl bg-white shadow-2xl ring-1 ring-black/5"
      x-init="$nextTick(() => $refs.csvClose?.focus())" x-transition:enter-end="opacity-100 scale-100 translate-y-0"
      x-transition:enter-start="opacity-0 scale-90 translate-y-1"
      x-transition:enter="duration-300 ease-[cubic-bezier(0.175,0.885,0.32,1.275)]"
      x-transition:leave-end="opacity-0 scale-95 translate-y-1"
      x-transition:leave-start="opacity-100 scale-100 translate-y-0" x-transition:leave="duration-200 ease-in">
      <!-- Close -->
      <button @click="resetCsvModal()" aria-label="{{ tenant_trans('lang.close') ?? '閉じる' }}"
        class="shadow-xs focus:outline-hidden absolute right-3 top-3 z-10 inline-flex h-8 w-8 items-center justify-center rounded-md border border-gray-200 bg-white text-gray-500 hover:bg-gray-50 hover:text-gray-700 focus-visible:ring-2 focus-visible:ring-emerald-500"
        type="button" x-ref="csvClose">
        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
          <path
            d="M13.41 12 19 6.41A1 1 0 0 0 17.59 5L12 10.59 6.41 5A1 1 0 0 0 5 6.41L10.59 12 5 17.59A1 1 0 0 0 6.41 19L12 13.41 17.59 19A1 1 0 0 0 19 17.59Z" />
        </svg>
      </button>

      <!-- Header -->
      <div class="flex items-start gap-3 px-6 pt-6">
        <div
          class="{{ $bg['50'] }} {{ $text['600'] }} {{ $ring['100'] }} mt-0.5 inline-flex h-9 w-9 items-center justify-center rounded-full ring-1">
          <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
            <path
              d="M19 12v7a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2v-7h2v7h10v-7h2ZM13 3v8.586l2.293-2.293 1.414 1.414L12 15.414 7.293 10.707l1.414-1.414L11 11.586V3h2Z" />
          </svg>
        </div>
        <div>
          <h2 class="text-lg font-semibold text-gray-900" id="store-group-csv-title">
            {{ tenant_trans('import.text_022') }}
          </h2>
          <p class="mt-0.5 text-sm text-gray-500" id="store-group-csv-desc">{{ tenant_trans('import.text_023') }}</p>
        </div>
      </div>

      <div class="max-h-[65vh] overflow-y-auto px-6 pb-6 pt-4">
        <!-- Success -->
        <template x-if="csvImportSuccess === true">
          <div class="space-y-4">
            <div
              class="flex items-start gap-3 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-emerald-800">
              <svg class="mt-0.5 h-5 w-5" fill="currentColor" viewBox="0 0 24 24">
                <path d="M9 16.17 4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z" />
              </svg>
              <p x-text="csvImportMessage"></p>
            </div>

            <!-- Summary -->
            <template x-if="csvImportSummary">
              <ul class="space-y-1 text-sm text-gray-700">
                <li><span class="font-semibold">{{ tenant_trans('lang.total') }}:</span> <span
                    x-text="csvImportSummary.total"></span></li>
                <li><span class="font-semibold">{{ tenant_trans('lang.inserted') }}:</span> <span
                    x-text="csvImportSummary.inserted"></span></li>
                <li><span class="font-semibold">{{ tenant_trans('lang.update') }}:</span> <span
                    x-text="csvImportSummary.updated"></span></li>
                <li><span class="font-semibold">{{ tenant_trans('lang.skipped') }}:</span> <span
                    x-text="csvImportSummary.skipped"></span></li>
              </ul>
            </template>

            <div class="text-right">
              <button @click="resetCsvModal()" class="{{ $btn }}" type="button">OK</button>
            </div>
          </div>
        </template>

        <!-- Validation Error (422) -->
        <template x-if="csvImportSuccess === 'validation_error'">
          <div class="space-y-4">
            <p class="text-red-600" x-text="csvImportMessage"></p>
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
            <div class="text-right">
              <button @click="resetCsvModal()" class="{{ $btn }}" type="button">OK</button>
            </div>
          </div>
        </template>

        <!-- Upload Form -->
        <template x-if="csvImportSuccess !== true && csvImportSuccess !== 'validation_error'">
          <form @submit.prevent="submitCsvImport" class="space-y-4">
            <input @change="handleCsvFileChange" accept=".csv"
              class="focus:outline-hidden block w-full rounded-sm border border-gray-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-2 focus:ring-emerald-200"
              type="file" />

            <div class="flex justify-end gap-2">
              <button @click="resetCsvModal()" class="{{ $btnGhost }}" type="button">
                {{ tenant_trans('lang.cancel') }}
              </button>

              <button :disabled="csvImportLoading" class="{{ $btn }}" type="submit">
                <span class="inline-flex items-center">
                  <svg class="mr-2 h-5 w-5 animate-spin text-white" fill="none" viewBox="0 0 24 24"
                    x-show="csvImportLoading">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="4"
                      stroke="currentColor"></circle>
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
  </div>
</template>
