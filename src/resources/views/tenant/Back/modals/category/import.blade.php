<template x-teleport="body">
  <div @click.away="if (!csvImportSuccess || csvImportSuccess === 'validation_error') isCsvImportOpen = false"
    class="fixed inset-0 z-[12200] flex items-center justify-center bg-black/50 transition-opacity" x-cloak
    x-show="isCsvImportOpen">
    <div class="w-full max-w-md rounded-lg bg-white p-6 shadow-xl transition-all"
      x-transition:enter-end="opacity-100 scale-100" x-transition:enter-start="opacity-0 scale-75"
      x-transition:enter="ease-out duration-300" x-transition:leave-end="opacity-0 scale-75"
      x-transition:leave-start="opacity-100 scale-100" x-transition:leave="ease-in duration-200">

      <h2 class="mb-4 text-lg font-semibold">{{ tenant_trans('lang.csv_category_import') }}</h2>

      <!-- Success -->
      <template x-if="csvImportSummary">
        <div>
          <ul class="mb-4 space-y-1 text-sm text-gray-700">
            <li>
              <span class="font-semibold">{{ tenant_trans('lang.total') }}:</span>
              <span x-text="csvImportSummary.total ?? 0"></span>
            </li>
            <li>
              <span class="font-semibold">{{ tenant_trans('lang.inserted') }}:</span>
              <span x-text="csvImportSummary.inserted ?? 0"></span>
            </li>
            <li>
              <span class="font-semibold">{{ tenant_trans('lang.update') }}:</span>
              <span x-text="csvImportSummary.updated ?? 0"></span>
            </li>
            <li>
              <span class="font-semibold">上書き:</span>
              <span x-text="csvImportSummary.overwrote ?? 0"></span>
            </li>
            <li>
              <span class="font-semibold">関係作成:</span>
              <span x-text="csvImportSummary.relations_created ?? 0"></span>
            </li>
            <li>
              <span class="font-semibold">タイプ設定:</span>
              <span x-text="csvImportSummary.types_assigned ?? 0"></span>
            </li>
            <li>
              <span class="font-semibold">スキップ:</span>
              <span x-text="csvImportSummary.skipped ?? 0"></span>
            </li>
          </ul>

          <!-- Render the OK button correctly for success -->
          <div class="mt-4 flex justify-end">
            <template x-if="csvImportSuccess === true">
              <button @click="resetCsvModal()"
                class="{{ $bgClass }} rounded-sm px-4 py-2 text-white hover:brightness-95">
                OK
              </button>
            </template>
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
              OK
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
  <!-- Overwrite confirm modal -->
  <div class="fixed inset-0 z-[60] flex items-center justify-center bg-black/60" x-cloak x-show="isCsvConfirmOpen">
    <div class="w-full max-w-xl rounded-lg bg-white p-6 shadow-xl">
      <h3 class="mb-2 text-lg font-semibold">{{ tenant_trans('import.text_001') }}</h3>
      <p class="mb-4 text-sm text-gray-600">{{ tenant_trans('import.text_002') }}<span class="font-semibold"
          x-text="csvPreview?.summary?.overwrote || 0"></span>{{ tenant_trans('import.text_003') }}</p>

      <div class="max-h-64 overflow-y-auto rounded-sm border border-gray-200">
        <table class="min-w-full text-left text-sm">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-3 py-2 font-medium text-gray-700">{{ tenant_trans('import.text_004') }}</th>
              <th class="px-3 py-2 font-medium text-gray-700">{{ tenant_trans('import.text_005') }}</th>
            </tr>
          </thead>
          <tbody>
            <template :key="i" x-for="(row, i) in (overwriteDetails || [])">
              <tr class="odd:bg-white even:bg-gray-50">
                <td class="px-3 py-2" x-text="row.category_cd"></td>
                <td class="px-3 py-2" x-text="row.category_name"></td>
              </tr>
            </template>
          </tbody>
        </table>
      </div>

      <div class="mt-5 flex justify-end gap-2">
        <button @click="isCsvConfirmOpen = false"
          class="rounded-sm border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50">{{ tenant_trans('import.cancel') }}</button>
        <button :disabled="csvImportLoading" @click="confirmCsvImport()"
          class="{{ $bgClass }} rounded-sm px-4 py-2 text-white hover:brightness-95 disabled:opacity-50">{{ tenant_trans('import.text_007') }}</button>
      </div>
    </div>
  </div>
</template>
