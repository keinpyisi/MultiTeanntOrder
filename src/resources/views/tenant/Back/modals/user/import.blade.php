<template x-teleport="body">
  <div :aria-busy="csvImportLoading ? 'true' : 'false'"
    @click.away="if (!csvImportLoading && (!csvImportSuccess || csvImportSuccess === 'validation_error' || csvImportSuccess === 'preview')) isCsvImportOpen = false"
    @keydown.escape.window="if (!csvImportLoading && (!csvImportSuccess || csvImportSuccess === 'validation_error' || csvImportSuccess === 'preview')) isCsvImportOpen = false"
    aria-labelledby="csv-user-import-title" aria-modal="true"
    class="fixed inset-0 z-[12200] flex items-center justify-center bg-black/60 backdrop-blur-[2px] transition-opacity"
    role="dialog" x-cloak x-show="isCsvImportOpen" x-trap.noscroll="isCsvImportOpen && !csvImportLoading">
    <div class="w-full max-w-md rounded-lg bg-white p-6 shadow-xl transition-all"
      x-transition:enter-end="opacity-100 scale-100" x-transition:enter-start="opacity-0 scale-75"
      x-transition:enter="ease-out duration-300" x-transition:leave-end="opacity-0 scale-75"
      x-transition:leave-start="opacity-100 scale-100" x-transition:leave="ease-in duration-200">
      <h2 class="mb-4 text-lg font-semibold" id="csv-user-import-title">{{ tenant_trans('import.text_021') }}</h2>

      <!-- ⏳ Processing Progress -->
      <template x-if="csvImportLoading">
        <div class="mb-4">
          <div class="mb-1 flex items-center justify-between">
            <span class="{{ $text700 }} text-sm font-medium"
              x-text="csvImportExecuting ? '実行中...' : 'プレビュー作成中...'"></span>
            <span class="{{ $text700 }} text-sm font-medium" x-text="csvImportProgress + '%'"></span>
          </div>
          <div class="h-2.5 w-full rounded-full bg-gray-200">
            <div :style="'width: ' + csvImportProgress + '%'"
              class="{{ $bgClass }} h-2.5 rounded-full transition-all duration-300"></div>
          </div>
          <p class="mt-2 text-xs text-gray-500" x-text="'処理済み: ' + csvImportProcessed + ' / ' + csvImportTotal"></p>
        </div>
      </template>

      <!-- ⏳ Queued -->
      <template x-if="csvImportSuccess === 'queued'">
        <div>
          <p class="{{ $info['text600'] ?? 'text-blue-600' }} mb-4"
            x-text="csvImportMessage || 'インポート処理をキューに登録しました。完了までお待ちください。'"></p>

          <!-- Optional summary (queued preview) -->
          <template x-if="csvImportSummary">
            <ul class="mb-4 space-y-1 text-sm text-gray-700">
              <li>
                <span class="font-semibold">{{ tenant_trans('lang.total') }}:</span>
                <span x-text="csvImportSummary.total"></span>
              </li>
              <li>
                <span class="font-semibold">{{ tenant_trans('lang.inserted') }}:</span>
                <!-- fall back to to_be_inserted if inserted is not present -->
                <span x-text="csvImportSummary.inserted ?? csvImportSummary.to_be_inserted"></span>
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
              class="{{ TenantContext::get(App\Enums\TenantContextKey::BUTTON_COLOR->value) }} rounded-sm px-4 py-2 text-white hover:brightness-95"
              type="button">
              OK
            </button>
          </div>
        </div>
      </template>

      <!-- Preview (dry run result): show summary and "OK to Import" -->
      <template x-if="csvImportSuccess === 'preview'">
        <div>
          <p class="mb-3 text-sm text-amber-700" x-text="csvImportMessage"></p>
          <template x-if="csvImportSummary">
            <ul class="mb-4 space-y-1 text-sm text-gray-700">
              <li>
                <span class="font-semibold">{{ tenant_trans('lang.total') }}:</span>
                <span x-text="csvImportSummary.total"></span>
              </li>
              <li>
                <span class="font-semibold">作成予定:</span>
                <span x-text="csvImportSummary.to_create ?? csvImportSummary.inserted ?? 0"></span>
              </li>
              <li>
                <span class="font-semibold">更新予定:</span>
                <span x-text="csvImportSummary.to_update ?? csvImportSummary.updated ?? 0"></span>
              </li>
              <li>
                <span class="font-semibold">{{ tenant_trans('lang.skipped') }}:</span>
                <span x-text="csvImportSummary.skipped ?? 0"></span>
              </li>
            </ul>
          </template>

          <!-- ⚠️ Warnings -->
          <template x-if="csvImportWarnings && csvImportWarnings.length > 0">
            <div class="mt-4">
              <p class="mb-2 text-xs font-bold font-semibold text-amber-700">⚠️
                {{ tenant_trans('lang.warnings') ?? '警告' }}:</p>
              <div
                class="max-h-32 overflow-y-auto rounded-sm border border-amber-200 bg-amber-50 p-2 text-[10px] leading-relaxed text-amber-800">
                <ul class="list-inside list-disc space-y-0.5">
                  <template x-for="warn in csvImportWarnings">
                    <li x-text="warn"></li>
                  </template>
                </ul>
              </div>
            </div>
          </template>

          <!-- ❌ Errors -->
          <template x-if="csvImportErrors && Object.keys(csvImportErrors).length > 0">
            <div class="mt-4">
              <p class="mb-2 text-xs font-bold font-semibold text-red-700">❌
                {{ tenant_trans('lang.errors') ?? 'エラー' }}:
              </p>
              <div
                class="max-h-32 overflow-y-auto rounded-sm border border-red-200 bg-red-50 p-2 text-[10px] leading-relaxed text-red-800">
                <ul class="list-inside list-disc space-y-0.5">
                  <template x-for="(msg, row) in csvImportErrors">
                    <li>
                      <span class="font-medium" x-text="'行 ' + row + ': '"></span>
                      <span x-text="msg"></span>
                    </li>
                  </template>
                </ul>
              </div>
            </div>
          </template>

          <!-- Details -->
          <template x-if="csvImportRows && csvImportRows.length > 0">
            <div class="mt-4">
              <p class="mb-2 text-sm font-semibold text-gray-700">操作詳細:</p>
              <div
                class="max-h-40 overflow-y-auto rounded-sm border border-gray-200 bg-gray-50 p-2 text-xs text-gray-600">
                <template x-for="rowDetail in csvImportRows">
                  <div class="flex justify-between border-b border-gray-200 py-1 last:border-0">
                    <div class="flex gap-2">
                      <span class="w-12 text-gray-400" x-text="'行 ' + rowDetail.row"></span>
                      <span class="font-medium" x-text="rowDetail.login_id || ('ID:' + rowDetail.id)"></span>
                    </div>
                    <span
                      :class="rowDetail.action === 'create' || rowDetail.action === 'insert' ? 'text-green-600' :
                          'text-blue-600'"
                      x-text="rowDetail.action === 'create' || rowDetail.action === 'insert' ? '作成' : '更新'"></span>
                  </div>
                </template>
              </div>
            </div>
          </template>

          <p class="mt-1 text-xs text-gray-500" x-show="csvImportLoading && csvImportExecuting">
            インポートを実行中です。件数が多い場合は数分かかることがあります。そのままお待ちください。
          </p>
          <div class="flex justify-end gap-2">
            <button @click="resetCsvModal()"
              class="rounded-sm border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50" type="button">
              {{ tenant_trans('lang.cancel') }}
            </button>
            <button :disabled="csvImportLoading" @click="submitCsvImport(true)"
              class="{{ TenantContext::get(App\Enums\TenantContextKey::BUTTON_COLOR->value) }} rounded-sm px-4 py-2 text-white hover:brightness-95 disabled:opacity-50"
              type="button">
              <span x-show="!csvImportLoading">インポートする</span>
              <span class="inline-flex items-center gap-1" x-show="csvImportLoading">
                <svg class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="4"
                    stroke="currentColor">
                  </circle>
                  <path class="opacity-75" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z" fill="currentColor"></path>
                </svg>
                実行中...
              </span>
            </button>
          </div>
        </div>
      </template>

      <!-- Success -->
      <template x-if="csvImportSuccess === true">
        <div>
          <p class="mb-4 text-green-600" x-text="csvImportMessage"></p>

          <!-- Show summary if available -->
          <template x-if="csvImportSummary">
            <ul class="mb-4 space-y-1 text-sm text-gray-700">
              <li>
                <span class="font-semibold">{{ tenant_trans('lang.total') }}:</span>
                <span x-text="csvImportSummary.total"></span>
              </li>
              <li>
                <span class="font-semibold">{{ tenant_trans('lang.inserted') }}:</span>
                <span x-text="csvImportSummary.inserted ?? csvImportSummary.to_be_inserted"></span>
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

          <!-- ⚠️ Warnings -->
          <template x-if="csvImportWarnings && csvImportWarnings.length > 0">
            <div class="mt-4">
              <p class="mb-2 text-xs font-bold font-semibold text-amber-700">⚠️
                {{ tenant_trans('lang.warnings') ?? '警告' }}:</p>
              <div
                class="max-h-32 overflow-y-auto rounded-sm border border-amber-200 bg-amber-50 p-2 text-[10px] leading-relaxed text-amber-800">
                <ul class="list-inside list-disc space-y-0.5">
                  <template x-for="warn in csvImportWarnings">
                    <li x-text="warn"></li>
                  </template>
                </ul>
              </div>
            </div>
          </template>

          <!-- ❌ Errors -->
          <template x-if="csvImportErrors && Object.keys(csvImportErrors).length > 0">
            <div class="mt-4">
              <p class="mb-2 text-xs font-bold font-semibold text-red-700">❌
                {{ tenant_trans('lang.errors') ?? 'エラー' }}:
              </p>
              <div
                class="max-h-32 overflow-y-auto rounded-sm border border-red-200 bg-red-50 p-2 text-[10px] leading-relaxed text-red-800">
                <ul class="list-inside list-disc space-y-0.5">
                  <template x-for="(msg, row) in csvImportErrors">
                    <li>
                      <span class="font-medium" x-text="'行 ' + row + ': '"></span>
                      <span x-text="msg"></span>
                    </li>
                  </template>
                </ul>
              </div>
            </div>
          </template>

          <!-- Details -->
          <template x-if="csvImportRows && csvImportRows.length > 0">
            <div class="mt-4">
              <p class="mb-2 text-sm font-semibold text-gray-700">操作詳細:</p>
              <div
                class="max-h-40 overflow-y-auto rounded-sm border border-gray-200 bg-gray-50 p-2 text-xs text-gray-600">
                <template x-for="rowDetail in csvImportRows">
                  <div class="flex justify-between border-b border-gray-200 py-1 last:border-0">
                    <div class="flex gap-2">
                      <span class="w-12 text-gray-400" x-text="'行 ' + rowDetail.row"></span>
                      <span class="font-medium" x-text="rowDetail.login_id || ('ID:' + rowDetail.id)"></span>
                    </div>
                    <span
                      :class="rowDetail.action === 'create' || rowDetail.action === 'insert' ? 'text-green-600' :
                          'text-blue-600'"
                      x-text="rowDetail.action === 'create' || rowDetail.action === 'insert' ? '作成' : '更新'"></span>
                  </div>
                </template>
              </div>
            </div>
          </template>

          <div class="flex justify-end">
            <button @click="resetCsvModal()"
              class="{{ TenantContext::get(App\Enums\TenantContextKey::BUTTON_COLOR->value) }} rounded-sm px-4 py-2 text-white hover:brightness-95"
              type="button">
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
                  <template :key="i" x-for="(msg, i) in messages">
                    <span class="ml-1" x-text="msg"></span>
                  </template>
                </li>
              </template>
            </ul>
          </div>
          <div class="mt-4 flex justify-end">
            <button @click="resetCsvModal()"
              class="{{ TenantContext::get(App\Enums\TenantContextKey::BUTTON_COLOR->value) }} rounded-sm px-4 py-2 text-white hover:brightness-95"
              type="button">
              OK
            </button>
          </div>
        </div>
      </template>

      <!-- Upload Form -->
      <template x-if="csvImportSuccess === null">
        <form @submit.prevent="submitCsvImport(false)" aria-live="polite">
          <input :disabled="csvImportLoading" @change="handleCsvFileChange" accept=".csv"
            aria-describedby="csv-hint" class="block w-full rounded-sm border border-gray-300 px-3 py-2 text-sm"
            type="file" />
          <p class="mt-2 text-xs text-gray-500" id="csv-hint">
            {{ tenant_trans('lang.csv_upload_hint') ?? 'CSVファイルを選択してください。' }}
          </p>

          <div class="mt-4 flex justify-end space-x-2">
            <button :disabled="csvImportLoading" @click="resetCsvModal()"
              class="rounded-sm border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50 disabled:opacity-50"
              type="button">
              {{ tenant_trans('lang.cancel') }}
            </button>

            <button :disabled="csvImportLoading"
              class="{{ TenantContext::get(App\Enums\TenantContextKey::BUTTON_COLOR->value) }} inline-flex items-center justify-center rounded-sm px-4 py-2 text-white hover:brightness-95 disabled:opacity-50"
              type="submit">
              <svg aria-hidden="true" class="mr-2 h-5 w-5 animate-spin text-white" fill="none"
                viewBox="0 0 24 24" x-show="csvImportLoading">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="4"
                  stroke="currentColor">
                </circle>
                <path class="opacity-75" d="M4 12a8 8 0 018-8v8z" fill="currentColor"></path>
              </svg>
              <span x-text="csvImportLoading ? '{{ tenant_trans('lang.uploading') }}' : 'プレビュー'"></span>
            </button>
          </div>
        </form>
      </template>
    </div>
  </div>
</template>
