@php
  $isDark = $theme['is_dark'] ?? false;
  $headingText = $neutral['textStrong'] ?? 'text-gray-900';
  $subtleText = $neutral['textSubtle'] ?? 'text-gray-700';
  $mutedText = $neutral['textMuted'] ?? 'text-gray-500';
  $faintText = $neutral['textFaint'] ?? 'text-gray-400';
  $panelBorder = $neutral['border'] ?? 'border-gray-200';
  $bgSoft = $neutral['bgSoft'] ?? 'bg-gray-50';
  $surfaceCard = $surface['card'] ?? 'bg-white';

  $dPal = $danger ?? [];
  $sPal = $success ?? [];
@endphp
<template x-teleport="body">
  <div @click.away="!csvImportLoading && resetCsvImportState()"
    @keydown.escape.window="!csvImportLoading && resetCsvImportState()"
    class="fixed inset-0 z-[12200] flex items-center justify-center transition-opacity" x-cloak x-show="isCsvImportOpen">

    <div class="{{ $surfaceCard }} w-full max-w-md rounded-lg p-6 shadow-xl transition-all"
      x-transition:enter-end="opacity-100 scale-100" x-transition:enter-start="opacity-0 scale-75"
      x-transition:enter="ease-out duration-300" x-transition:leave-end="opacity-0 scale-75"
      x-transition:leave-start="opacity-100 scale-100" x-transition:leave="ease-in duration-200">

      <h2 class="{{ $headingText }} mb-4 text-lg font-semibold">{{ tenant_trans('import.text_010') }}</h2>

      <!-- TOTAL PROGRESS BAR -->
      <template x-if="csvImportLoading">
        <div class="mb-4">
          <div class="{{ $subtleText }} mb-1 flex justify-between text-sm">
            <span>全体進捗:</span>
            <span x-text="totalProgress.toFixed(1) + '%'"></span>
          </div>
          <div class="{{ $bgSoft }} h-3 w-full overflow-hidden rounded-sm">
            <div :style="`width: ${totalProgress}%`"
              class="{{ $bg['600'] ?? 'bg-emerald-600' }} h-3 rounded-sm transition-all duration-300">
            </div>
          </div>
          <div class="{{ $mutedText }} mt-1 text-xs">
            <template x-if="uploadProgress < 100">
              <span>{{ tenant_trans('import.text_011') }}<span x-text="uploadProgress"></span>%)</span>
            </template>
            <template x-if="uploadProgress >= 100">
              <span>{{ tenant_trans('import.text_012') }}<span x-text="importProgress.toFixed(1)"></span>%)</span>
            </template>
          </div>
        </div>
      </template>
      <!-- 422 VALIDATION ERRORS -->
      <template x-if="csvImportSuccess === 'validation_error'">
        <div class="mt-2">
          <!-- Headline (server or fallback message) -->
          <p class="{{ $dPal['text700'] ?? 'text-red-700' }} mb-3 text-sm font-semibold" x-text="csvImportMessage"></p>

          <!-- Field-by-field messages -->
          <div
            class="{{ $dPal['border200'] ?? 'border-red-200' }} {{ $dPal['bgSoft'] ?? 'bg-red-50' }} max-h-56 overflow-auto rounded-md border border-gray-200 p-3">
            <template :key="field" x-for="([field, msgs], idx) in Object.entries(csvImportErrors)">
              <div class="mb-3 last:mb-0">
                <div class="{{ $dPal['text700'] ?? 'text-red-800' }} text-xs font-semibold tracking-wide"
                  x-text="field">
                </div>
                <ul class="{{ $dPal['text600'] ?? 'text-red-700' }} ml-4 list-disc text-xs">
                  <template :key="i" x-for="(m, i) in msgs">
                    <li x-text="m"></li>
                  </template>
                </ul>
              </div>
            </template>
          </div>

          <!-- Actions -->
          <div class="mt-4 flex justify-end space-x-2">
            <button @click="retryCsvImportInline()"
              class="{{ $bgClass }} flex items-center justify-center rounded-sm px-4 py-2 text-white hover:brightness-95 disabled:opacity-50"
              type="button">{{ tenant_trans('import.text_013') }}</button>
            <button @click="resetCsvImportState()"
              class="{{ $bgClass }} flex items-center justify-center rounded-sm px-4 py-2 text-white hover:brightness-95 disabled:opacity-50"
              type="button">{{ tenant_trans('import.close') }}</button>
          </div>

        </div>
      </template>

      <!-- SUCCESS MESSAGE -->
      <template x-if="csvImportSuccess === true && csvImportSummary">
        <div class="mt-2 text-sm">
          <table class="{{ $panelBorder }} w-full table-auto border text-left">
            <tbody class="{{ $subtleText }}">
              <tr>
                <th class="{{ $panelBorder }} border border-gray-200 px-2 py-1">{{ tenant_trans('import.text_015') }}
                </th>
                <td class="{{ $panelBorder }} border border-gray-200 px-2 py-1" x-text="csvImportSummary.total ?? 0">
                </td>
              </tr>
              <tr>
                <th class="{{ $panelBorder }} border border-gray-200 px-2 py-1">{{ tenant_trans('import.text_016') }}
                </th>
                <td class="{{ $panelBorder }} border border-gray-200 px-2 py-1"
                  x-text="csvImportSummary.inserted ?? 0">
                </td>
              </tr>
              <tr>
                <th class="{{ $panelBorder }} border border-gray-200 px-2 py-1">{{ tenant_trans('import.update') }}
                </th>
                <td class="{{ $panelBorder }} border border-gray-200 px-2 py-1"
                  x-text="csvImportSummary.updated ?? 0">
                </td>
              </tr>
              <tr>
                <th class="{{ $panelBorder }} border border-gray-200 px-2 py-1">{{ tenant_trans('import.text_018') }}
                </th>
                <td class="{{ $panelBorder }} border border-gray-200 px-2 py-1"
                  x-text="csvImportSummary.skipped ?? 0">
                </td>
              </tr>
              <tr>
                <th class="{{ $panelBorder }} border border-gray-200 px-2 py-1">{{ tenant_trans('import.text_019') }}
                </th>
                <td class="{{ $panelBorder }} border border-gray-200 px-2 py-1"
                  x-text="csvImportSummary.relations_created ?? 0"></td>
              </tr>
            </tbody>
          </table>
        </div>
      </template>

      <template x-if="csvImportSuccess === true">
        <div>
          <p class="{{ $sPal['text700'] ?? 'text-green-600' }} mb-2" x-text="csvImportMessage"></p>

          <div class="mt-4 flex justify-end">
            <button @click="resetCsvModal()"
              class="{{ $buttonBgColor }} focus-visible:{{ $ring['500'] ?? 'ring-emerald-500' }} focus:outline-hidden rounded-sm px-4 py-2 text-white hover:brightness-95 focus-visible:ring-2 focus-visible:ring-offset-2">
              OK
            </button>
          </div>
        </div>
      </template>

      <!-- UPLOAD FORM -->
      <template x-if="csvImportSuccess !== true && csvImportSuccess !== 'validation_error'">
        <form @submit.prevent="submitCsvImport">
          <input :key="csvInputKey" @change="handleCsvFileChange" accept=".xlsx,.xlsm"
            class="{{ $panelBorder }} {{ $surfaceCard }} {{ $subtleText }} focus:outline-hidden block w-full rounded-sm border border-gray-200 px-3 py-2 text-sm focus:ring-2 focus:ring-opacity-50"
            type="file" x-ref="csvInput" />

          <div class="mt-4 flex justify-end space-x-2">
            <button @click="resetCsvImportState()"
              class="{{ $panelBorder }} {{ $surfaceCard }} {{ $subtleText }} hover:{{ $bgSoft }} focus:outline-hidden rounded-sm border border-gray-200 px-4 py-2 text-sm focus-visible:ring-2 focus-visible:ring-offset-2"
              type="button">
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
      <template x-if="csvImportErrors?.general">
        <div
          class="{{ $dPal['border200'] ?? 'border-red-200' }} {{ $dPal['bgSoft'] ?? 'bg-red-50' }} {{ $dPal['text700'] ?? 'text-red-700' }} mt-3 rounded-md border border-gray-200 p-3 text-sm"
          x-text="csvImportErrors.general"></div>
      </template>
    </div>
  </div>
</template>
