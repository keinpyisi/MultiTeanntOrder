<template x-teleport="body">
  <!-- Overwrite Confirm Modal -->
  <div class="fixed inset-0 z-[12200] flex items-center justify-center bg-black/50" x-cloak x-show="isCsvConfirmOpen">
    <div class="w-full max-w-2xl rounded-lg bg-white p-6 shadow-xl">
      <h2 class="mb-3 text-lg font-semibold">{{ tenant_trans('confrim.text_001') }}</h2>
      <p class="mb-4 text-sm text-gray-700">
        {{ tenant_trans('confrim.text_002') }}<strong>{{ tenant_trans('confrim.text_003') }}</strong>{{ tenant_trans('confrim.text_004') }}
      </p>

      <div class="max-h-72 overflow-y-auto rounded-sm border border-gray-200">
        <table class="min-w-full text-sm">
          <thead class="bg-gray-50">
            <tr>
              <th class="px-3 py-2 text-left">{{ tenant_trans('confrim.text_005') }}</th>
              <th class="px-3 py-2 text-left">{{ tenant_trans('confrim.text_006') }}</th>
              <th class="px-3 py-2 text-left">{{ tenant_trans('confrim.text_007') }}</th>
            </tr>
          </thead>
          <tbody>
            <template :key="idx" x-for="(ow, idx) in overwriteDetails">
              <tr class="border-t">
                <td class="px-3 py-2" x-text="ow.category_cd"></td>
                <td class="px-3 py-2">
                  <span x-text="ow.old_name || '-'"></span>
                  <span> → </span>
                  <span class="font-medium" x-text="ow.new_name || '-'"></span>
                </td>
                <td class="px-3 py-2">
                  <span x-text="ow.old_type || '-'"></span>
                  <span> → </span>
                  <span class="font-medium" x-text="ow.new_type || '-'"></span>
                </td>
              </tr>
            </template>
          </tbody>
        </table>
      </div>

      <div class="mt-5 flex items-center justify-between">
        <div class="text-sm text-gray-600">{{ tenant_trans('confrim.total') }}<span class="font-semibold"
            x-text="overwriteDetails.length"></span>{{ tenant_trans('confrim.text_009') }}</div>
        <div class="flex gap-2">
          <button @click="isCsvConfirmOpen=false"
            class="rounded-sm border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50"
            type="button">{{ tenant_trans('confrim.cancel') }}</button>
          <button :disabled="csvImportLoading" @click="confirmCsvImport()"
            class="{{ $bgClass }} rounded-sm px-4 py-2 text-white hover:brightness-95 disabled:opacity-50"
            type="button">
            <template x-if="csvImportLoading">
              <svg class="mr-2 inline h-5 w-5 animate-spin text-white" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="4" stroke="currentColor">
                </circle>
                <path class="opacity-75" d="M4 12a8 8 0 018-8v8z" fill="currentColor"></path>
              </svg>
            </template>
            OK
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
