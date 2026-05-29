@php
  $isDark = $theme['is_dark'] ?? false;
  $hue = $neutralHue ?? 'slate';
  $headingText = $neutral['textStrong'] ?? 'text-gray-900';
  $subtleText = $neutral['textSubtle'] ?? 'text-gray-700';
  $mutedText = $neutral['textMuted'] ?? 'text-gray-500';
  $panelBorder = $neutral['border'] ?? 'border-gray-200';
  $bgSoft = $neutral['bgSoft'] ?? 'bg-gray-50';
  $surfaceCard = $surface['card'] ?? 'bg-white';

  $themeColor = $theme['name'] ?? 'emerald';

  // Use proper theme button classes that handle both solid colors and gradients
  $btnPrimary = $btn ?? "bg-{$themeColor}-600 hover:bg-{$themeColor}-700 text-white";
  $textPrimary = "text-{$themeColor}-600";
  $ringFocus = "focus:ring-{$themeColor}-200";
  $ringFocusIcon = "focus:ring-{$themeColor}-500";
  $borderFocus = "focus:border-{$themeColor}-500";
  $ringCls = $theme['ring']['500'] ?? "ring-{$themeColor}-500";
@endphp
<template x-teleport="body">
  <div @click.away="!csvImportLoading && resetCsvImportState()"
    @keydown.escape.window="!csvImportLoading && resetCsvImportState()"
    class="fixed inset-0 z-[12200] flex items-center justify-center bg-black/50 transition-opacity" x-cloak
    x-show="isCsvImportOpen">

    <div
      class="{{ $surfaceCard }} {{ $isDark ? 'ring-white/10' : 'ring-black/5' }} w-full max-w-md rounded-lg p-6 shadow-xl ring-1 transition-all"
      x-transition:enter-end="opacity-100 scale-100" x-transition:enter-start="opacity-0 scale-75"
      x-transition:enter="ease-out duration-300" x-transition:leave-end="opacity-0 scale-75"
      x-transition:leave-start="opacity-100 scale-100" x-transition:leave="ease-in duration-200">

      <h2 class="{{ $headingText }} mb-4 text-lg font-semibold">{{ tenant_trans('import.text_020') }}</h2>

      <!-- TOTAL PROGRESS BAR -->
      <template x-if="csvImportLoading">
        <div class="mb-4">
          <div class="{{ $subtleText }} mb-1 flex justify-between text-sm">
            <span>{{ tenant_trans('lang.overall_progress') }}:</span>
            <span x-text="totalProgress.toFixed(1) + '%'"></span>
          </div>
          <div class="{{ $isDark ? 'bg-gray-800' : 'bg-gray-200' }} h-3 w-full overflow-hidden rounded-sm">
            <div :style="`width: ${totalProgress}%`"
              class="bg-{{ $themeColor }}-600 h-3 rounded-sm transition-all duration-300">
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
          <p class="mb-3 text-sm font-semibold text-rose-600" x-text="csvImportMessage"></p>

          <!-- Field-by-field messages -->
          <div
            class="{{ $isDark ? 'border-rose-900/50 bg-rose-950/20' : 'border-rose-200 bg-rose-50' }} max-h-56 overflow-auto rounded-md border border-gray-200 p-3">
            <template :key="field" x-for="([field, msgs], idx) in Object.entries(csvImportErrors)">
              <div class="mb-3 last:mb-0">
                <div class="{{ $isDark ? 'text-rose-400' : 'text-rose-800' }} text-xs font-semibold tracking-wide"
                  x-text="field"></div>
                <ul class="{{ $isDark ? 'text-rose-400/80' : 'text-rose-700' }} ml-4 list-disc text-xs">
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
              class="{{ $btnPrimary }} flex items-center justify-center rounded-sm px-4 py-2 hover:brightness-95 disabled:opacity-50"
              type="button">{{ tenant_trans('import.text_013') }}</button>
            <button @click="resetCsvImportState()"
              class="{{ $btnPrimary }} flex items-center justify-center rounded-sm px-4 py-2 hover:brightness-95 disabled:opacity-50"
              type="button">{{ tenant_trans('import.close') }}</button>
          </div>

        </div>
      </template>

      <!-- SUCCESS MESSAGE -->
      <template x-if="csvImportSuccess === true && csvImportSummary">
        <div class="mt-2 text-sm">
          <table class="{{ $panelBorder }} w-full table-auto border text-left">
            <tbody>
              <tr>
                <th class="{{ $panelBorder }} {{ $bgSoft }} border border-gray-200 px-2 py-1">
                  {{ tenant_trans('import.text_015') }}</th>
                <td class="{{ $panelBorder }} border border-gray-200 px-2 py-1" x-text="csvImportSummary.total ?? 0">
                </td>
              </tr>
              <tr>
                <th class="{{ $panelBorder }} {{ $bgSoft }} border border-gray-200 px-2 py-1">
                  {{ tenant_trans('import.text_016') }}</th>
                <td class="{{ $panelBorder }} border border-gray-200 px-2 py-1"
                  x-text="csvImportSummary.inserted ?? 0">
                </td>
              </tr>
              <tr>
                <th class="{{ $panelBorder }} {{ $bgSoft }} border border-gray-200 px-2 py-1">
                  {{ tenant_trans('import.update') }}</th>
                <td class="{{ $panelBorder }} border border-gray-200 px-2 py-1"
                  x-text="csvImportSummary.updated ?? 0">
                </td>
              </tr>
              <tr>
                <th class="{{ $panelBorder }} {{ $bgSoft }} border border-gray-200 px-2 py-1">
                  {{ tenant_trans('import.text_018') }}</th>
                <td class="{{ $panelBorder }} border border-gray-200 px-2 py-1"
                  x-text="csvImportSummary.skipped ?? 0">
                </td>
              </tr>
              <tr>
                <th class="{{ $panelBorder }} {{ $bgSoft }} border border-gray-200 px-2 py-1">
                  {{ tenant_trans('import.text_019') }}</th>
                <td class="{{ $panelBorder }} border border-gray-200 px-2 py-1"
                  x-text="csvImportSummary.relations_created ?? 0"></td>
              </tr>
            </tbody>
          </table>
        </div>
      </template>

      <template x-if="csvImportSuccess === true">
        <div>
          <p class="{{ $textPrimary }} mb-2" x-text="csvImportMessage"></p>

          <div class="mt-4 flex justify-end">
            <button @click="resetCsvModal()"
              class="focus-visible:{{ $ringCls }} {{ $btnPrimary }} focus:outline-hidden rounded-sm px-4 py-2 focus-visible:ring-2 focus-visible:ring-offset-2">
              OK
            </button>
          </div>
        </div>
      </template>

      <!-- UPLOAD FORM -->
      <template x-if="csvImportSuccess !== true && csvImportSuccess !== 'validation_error'">
        <form @submit.prevent="submitCsvImport">
          <input :key="csvInputKey" @change="handleCsvFileChange" accept=".zip"
            class="{{ $panelBorder }} {{ $isDark ? 'bg-gray-800' : 'bg-white' }} {{ $borderFocus }} {{ $ringFocus }} focus:outline-hidden block w-full rounded-sm border border-gray-200 px-3 py-2 text-sm focus:ring-2"
            type="file" x-ref="csvInput" />

          <div class="mt-4 flex items-center">
            <input class="{{ $panelBorder }} {{ $textPrimary }} {{ $ringFocusIcon }} h-4 w-4 rounded-sm"
              id="update_images_checkbox" type="checkbox" x-model="updateImages">
            <label class="{{ $headingText }} ml-2 block text-sm" for="update_images_checkbox">
              {{ tenant_trans('lang.update_images_on_import') }}
            </label>
          </div>

          <div class="mt-4 flex justify-end space-x-2">
            <button @click="resetCsvImportState()"
              class="focus-visible:{{ $ringCls }} {{ $panelBorder }} {{ $surfaceCard }} {{ $subtleText }} hover:{{ $bgSoft }} focus:outline-hidden rounded-sm border border-gray-200 px-4 py-2 focus-visible:ring-2 focus-visible:ring-offset-2"
              type="button">
              {{ tenant_trans('lang.cancel') }}
            </button>
            <button :disabled="csvImportLoading"
              class="{{ $btnPrimary }} flex items-center justify-center rounded-sm px-4 py-2 hover:brightness-95 disabled:opacity-50"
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
          class="{{ $isDark ? 'border-rose-900/50 bg-rose-950/20 text-rose-400' : 'border-rose-200 bg-red-50 text-red-700' }} mt-3 rounded-md border border-gray-200 p-3 text-sm"
          x-text="csvImportErrors.general"></div>
      </template>
    </div>
  </div>
</template>
