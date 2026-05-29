<template x-teleport="body">
  <div @click.away="if (!csvImportSuccess || csvImportSuccess === 'validation_error') isCsvImportOpen = false"
    class="fixed inset-0 z-[12200] flex items-center justify-center bg-black/60 transition-opacity" x-cloak
    x-show="isCsvImportOpen">

    <div class="w-full max-w-md rounded-lg bg-white p-6 shadow-xl transition-all"
      x-transition:enter-end="opacity-100 scale-100" x-transition:enter-start="opacity-0 scale-75"
      x-transition:enter="ease-out duration-300" x-transition:leave-end="opacity-0 scale-75"
      x-transition:leave-start="opacity-100 scale-100" x-transition:leave="ease-in duration-200">

      <h2 class="mb-4 text-lg font-semibold">{{ tenant_trans('lang.csv_category_import') }}</h2>

      <!-- Success -->
      <template x-if="csvImportSuccess === true">
        <div>
          <p class="{{ $text['600'] }} mb-4" x-text="csvImportMessage"></p>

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
            <button @click="resetCsvModal()"
              class="{{ $bgClass }} rounded-sm px-4 py-2 text-white hover:brightness-95">
              {{ tenant_trans('lang.ok') }}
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
            <button @click="resetCsvModal()"
              class="{{ $bgClass }} rounded-sm px-4 py-2 text-white hover:brightness-95">
              {{ tenant_trans('lang.ok') }}
            </button>
          </div>
        </div>
      </template>

      <!-- Upload Form -->
      <template x-if="csvImportSuccess !== true && csvImportSuccess !== 'validation_error'">
        <form @submit.prevent="submitCsvImport">
          <input @change="handleCsvFileChange" accept=".csv"
            class="focus:{{ $border['500'] }} focus:{{ $ring['200'] }} block w-full rounded-sm border border-gray-300 px-3 py-2 text-sm"
            type="file" />

          <div class="mt-4 flex justify-end space-x-2">
            <button @click="resetCsvModal()"
              class="rounded-sm border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50" type="button">
              {{ tenant_trans('lang.cancel') }}
            </button>

            <button :disabled="csvImportLoading"
              class="{{ $bgClass }} flex items-center justify-center rounded-sm px-4 py-2 text-white hover:brightness-95 disabled:opacity-50"
              type="submit">
              <template x-if="csvImportLoading">
                <svg class="mr-2 h-5 w-5 animate-spin text-white" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="4"
                    stroke="currentColor" />
                  <path class="opacity-75" d="M4 12a8 8 0 018-8v8z" fill="currentColor" />
                </svg>
              </template>
              <span
                x-text="csvImportLoading ? '{{ tenant_trans('lang.uploading') }}' : '{{ tenant_trans('lang.upload') }}'"></span>
            </button>
          </div>
        </form>
      </template>

    </div>
  </div>
</template>
