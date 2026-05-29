{{-- resources/views/tenant/Back/tabs/tenant/templates.blade.php --}}
<section
  class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs mt-8 overflow-hidden rounded-xl border"
  data-tab="templates">

  {{-- Header --}}
  <div class="flex items-center justify-between gap-4 border-b px-6 py-4">
    <div class="flex items-center gap-3">
      <div class="grid h-9 w-9 place-items-center rounded-lg bg-indigo-50 text-indigo-600">
        <svg aria-hidden="true" class="h-4 w-4" fill="currentColor" focusable="false" viewBox="0 0 24 24">
          <path d="M4 4h7v7H4V4Zm9 0h7v4h-7V4ZM4 13h7v7H4v-7Zm9 5h7v2h-7v-2Zm0-5h7v3h-7v-3Z" />
        </svg>
      </div>
      <div>
        <h3 class="text-base font-semibold text-gray-900">{{ tenant_trans('templates.text_001') }}</h3>
        <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} text-xs">{{ tenant_trans('templates.text_002') }}</p>
      </div>
    </div>

    {{-- Save-state chip (edit mode only) --}}
    <template x-if="ui.mode === 'edit'">
      <span :class="ui.editor_dirty ? 'bg-amber-100 text-amber-700' : 'bg-emerald-100 text-emerald-700'"
        class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-medium">
        <i :class="ui.editor_dirty ? 'fa-pen' : 'fa-check'" class="fas"></i>
        <span x-text="ui.editor_dirty ? '未保存の変更' : '最新状態'"></span>
      </span>
    </template>
  </div>

  {{-- Body --}}
  <div class="p-6">

    {{-- =========================
 LIST MODE
 ========================= --}}
    <template x-if="ui.mode === 'list'">
      <div class="space-y-4" x-cloak>
        {{-- Toolbar --}}
        <div class="mb-2 flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
          <div class="flex flex-1 items-center gap-2">
            <label class="sr-only" for="tmpl-search">{{ tenant_trans('lang.search') ?? 'Search' }}</label>
            <div class="w-full md:max-w-xs">
              <x-back::search-input id="tmpl-search"
                placeholder="{{ tenant_trans('lang.search') ?? 'Search templates…' }}" x-model.debounce.250ms="q" />
            </div>

            <div class="{{ $neutral['divider'] ?? 'bg-gray-200' }} hidden h-5 w-px md:block"></div>

            <div class="flex items-center gap-2">
              <label class="text-sm text-gray-600">{{ tenant_trans('templates.text_003') }}</label>
              <x-back::select class="min-w-[7rem]" x-model="sort">
                <option value="name">{{ tenant_trans('templates.text_004') }}</option>
              </x-back::select>

              <x-back::button @click="dir = (dir === 'asc' ? 'desc' : 'asc')" class="px-2 py-1.5" type="button">
                <span x-text="dir === 'asc' ? 'A → Z' : 'Z → A'"></span>
              </x-back::button>
            </div>
          </div>

          <div class="flex items-center gap-2">
            <label class="text-sm text-gray-600">{{ tenant_trans('templates.text_005') }}</label>
            <x-back::select @change="resetPage()" class="min-w-[6rem]" x-model.number="pageSize">
              <option :selected="pageSize === 10" value="10">10</option>
              <option :selected="pageSize === 25" value="25">25</option>
              <option :selected="pageSize === 50" value="50">50</option>
              <option :selected="pageSize === 100" value="100">100</option>
            </x-back::select>
          </div>
        </div>

        {{-- Metrics --}}
        <div class="mb-3 flex items-center justify-between text-sm text-gray-600">
          <div>
            <span x-text="total"></span>{{ tenant_trans('templates.text_006') }}<template x-if="q">
              <span>・{{ tenant_trans('lang.filtered') ?? 'filtered' }}</span>
            </template>
          </div>
          <div>
            <span x-text="total === 0 ? 0 : (start + 1)"></span>–<span x-text="end"></span>
            / <span x-text="total"></span>
          </div>
        </div>

        {{-- Empty --}}
        <template x-if="!loading && total === 0">
          <div
            class="flex flex-col items-center justify-center rounded-xl border-2 border-dashed border-gray-200 bg-gray-50/50 p-12 text-center">
            <div class="mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-indigo-100 text-indigo-600">
              <svg aria-hidden="true" class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path
                  d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"
                  stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" />
              </svg>
            </div>
            <p class="text-sm font-medium text-gray-700">{{ tenant_trans('lang.no_setting') }}</p>
            <p class="mt-1 text-xs text-gray-500">{{ tenant_trans('templates.text_002') }}</p>
            @has_any_permission([\App\Enums\Permission::EDIT_OTHER_MASTER])
              <div class="mt-6">
                <x-back::button :color="true" @click="toCreate()" icon="fas fa-plus"
                  label="{{ tenant_trans('lang.new_registration') }}" />
              </div>
            @endhas_any_permission
          </div>
        </template>

        {{-- Skeleton --}}
        <template x-if="loading">
          <div class="space-y-2">
            <div class="h-10 animate-pulse rounded-md bg-gray-100"></div>
            <div class="h-10 animate-pulse rounded-md bg-gray-100"></div>
            <div class="h-10 animate-pulse rounded-md bg-gray-100"></div>
          </div>
        </template>

        {{-- Table --}}
        <div class="relative overflow-x-auto" x-show="!loading && total > 0">
          @php
            $columns = [['label' => tenant_trans('lang.col_name'), 'field' => 'name']];
            $rowActions = [];
            if (has_any_permission([\App\Enums\Permission::EDIT_OTHER_MASTER])) {
                $rowActions = [
                    [
                        'icon' => 'fas fa-pen',
                        'class' => 'px-2 py-1.5 text-indigo-600 hover:bg-indigo-50 hover:text-indigo-700 rounded-sm',
                        'onClick' => 'editTemplate(record.name);',
                        'title' => '編集',
                    ],
                    [
                        'icon' => 'fas fa-trash',
                        'class' => 'px-2 py-1.5 text-red-500 hover:bg-red-50 hover:text-red-700 rounded-sm',
                        'onClick' => 'deleteTemplate(record.name)',
                        'title' => '削除',
                    ],
                ];
            }
          @endphp

          <x-back::table :actions="$rowActions" :columns="$columns" :key="'name'" :loading="'loading'" :records="'paged'" />
        </div>

        {{-- Pagination --}}
        <div class="mt-4 flex items-center justify-between" x-show="!loading && Math.ceil(total / pageSize) > 1">
          <x-back::button @click="page = Math.max(1, page - 1)">‹
            {{ tenant_trans('lang.prev') ?? 'Prev' }}</x-back::button>
          <div class="text-sm text-gray-700">
            {{ tenant_trans('lang.page') ?? 'Page' }} <span x-text="page"></span> /
            <span x-text="Math.max(1, Math.ceil(total / pageSize))"></span>
          </div>
          <x-back::button @click="page = Math.min(Math.max(1, Math.ceil(total / pageSize)), page + 1)">
            {{ tenant_trans('lang.next') ?? 'Next' }} ›
          </x-back::button>
        </div>

        {{-- Add button (list footer) --}}
        @has_any_permission([\App\Enums\Permission::EDIT_OTHER_MASTER])
          <div class="flex justify-end">
            <x-back::button :color="true" @click="toCreate();"
              icon="fas fa-plus">{{ tenant_trans('templates.add') }}</x-back::button>
          </div>
        @endhas_any_permission
      </div>
    </template>

    {{-- =========================
 EDIT MODE (two-column layout: editor + live preview)
 ========================= --}}
    <template x-if="ui.mode === 'edit'">
      <div class="flex flex-col gap-6 lg:flex-row lg:gap-8" x-cloak>
        {{-- Left: Editor column --}}
        <div class="flex min-w-0 flex-1 flex-col lg:max-w-[50%]">
          <div class="shadow-xs sticky top-4 z-10 space-y-4 rounded-lg border border-gray-200 bg-white p-4">
            {{-- Template name --}}
            <div>
              <label class="block text-sm font-medium text-gray-800">{{ tenant_trans('templates.text_008') }}</label>
              <input @input="ui.editor_dirty = true"
                class="shadow-xs mt-1 block w-full rounded-md border-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                placeholder="{{ tenant_trans('templates.text_018') }}" type="text" x-model="name" />
              <p class="mt-1 text-sm text-red-600" x-text="nameError"></p>
            </div>

            {{-- Editor tabs (pill style) --}}
            <div class="flex flex-wrap gap-1.5">
              <button
                :class="currentEditor === 'list' ? 'bg-indigo-600 text-white ring-1 ring-indigo-600' :
                    'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                @click="setEditor('list')" class="rounded-full px-3 py-1.5 text-xs font-medium transition-colors"
                type="button">{{ tenant_trans('templates.text_009') }}</button>
              <button
                :class="currentEditor === 'grid' ? 'bg-indigo-600 text-white ring-1 ring-indigo-600' :
                    'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                @click="setEditor('grid')" class="rounded-full px-3 py-1.5 text-xs font-medium transition-colors"
                type="button">{{ tenant_trans('templates.text_010') }}</button>
              <button
                :class="currentEditor === 'detail' ? 'bg-indigo-600 text-white ring-1 ring-indigo-600' :
                    'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                @click="setEditor('detail')" class="rounded-full px-3 py-1.5 text-xs font-medium transition-colors"
                type="button">{{ tenant_trans('templates.text_011') }}</button>
              <button
                :class="currentEditor === 'cart_detail' ? 'bg-indigo-600 text-white ring-1 ring-indigo-600' :
                    'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                @click="setEditor('cart_detail')"
                class="rounded-full px-3 py-1.5 text-xs font-medium transition-colors"
                type="button">{{ tenant_trans('templates.text_012') }}</button>
              <button
                :class="currentEditor === 'invoice' ? 'bg-indigo-600 text-white ring-1 ring-indigo-600' :
                    'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                @click="setEditor('invoice')" class="rounded-full px-3 py-1.5 text-xs font-medium transition-colors"
                type="button">{{ tenant_trans('templates.text_013') }}</button>
              <button
                :class="currentEditor === 'request_form' ? 'bg-indigo-600 text-white ring-1 ring-indigo-600' :
                    'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                @click="setEditor('request_form')"
                class="rounded-full px-3 py-1.5 text-xs font-medium transition-colors" type="button">発注書</button>
              <button
                :class="currentEditor === 'cart_modal' ? 'bg-indigo-600 text-white ring-1 ring-indigo-600' :
                    'bg-gray-100 text-gray-700 hover:bg-gray-200'"
                @click="setEditor('cart_modal')"
                class="rounded-full px-3 py-1.5 text-xs font-medium transition-colors"
                type="button">{{ tenant_trans('templates.text_014') }}</button>
            </div>
          </div>

          {{-- Code editor (plain textarea to guarantee editability) --}}
          <textarea
            class="focus:outline-hidden mt-2 h-[480px] w-full resize-none rounded-lg border border-gray-700 bg-gray-900 p-3 font-mono text-xs text-gray-100 shadow-inner focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500"
            spellcheck="false" x-model="editorContent" x-on:input="ui.editor_dirty = true"></textarea>
          <p class="mt-1 text-sm text-red-600" x-text="editorError"></p>
          <div class="mt-1 text-xs text-gray-500">
            <span>文字数: </span><span x-text="(editorContent || '').length"></span>
          </div>

          {{-- Actions (sticky footer) --}}
          <div class="mt-4 flex flex-wrap items-center justify-end gap-2 border-t border-gray-200 pt-4">
            <x-back::button :ghost="true" @click="exitEdit()"
              icon="fas fa-rotate-left">{{ tenant_trans('templates.cancel') }}</x-back::button>
            @has_any_permission([\App\Enums\Permission::EDIT_OTHER_MASTER])
              <x-back::button :color="true" @click="submitManualTemplates()" icon="fas fa-save"
                x-disabled="saving || !name || !!nameError">
                <span x-show="!saving">{{ tenant_trans('templates.save') }}</span>
                <span x-cloak x-show="saving">{{ tenant_trans('templates.text_017') }}</span>
              </x-back::button>
            @endhas_any_permission
          </div>
        </div>

        {{-- Right: Live Preview column --}}
        <div class="flex min-w-0 flex-1 flex-col lg:max-w-[50%]" x-data="{ previewZoom: 1 }">
          <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
            <label class="text-sm font-medium text-gray-800">
              Live Preview
              <span class="ml-2 text-xs font-normal text-gray-500">※サーバー側のLogic(@php等)は無視されます</span>
            </label>
            <div
              class="shadow-xs flex flex-wrap items-center gap-2 rounded-lg border border-gray-200 bg-white px-2 py-1.5">
              {{-- Preview toggle (keeps editor usable even if preview errors) --}}
              <label class="mr-1 inline-flex select-none items-center gap-2 text-xs text-gray-600">
                <input class="h-4 w-4 rounded-sm border-gray-300 text-indigo-600 focus:ring-indigo-500"
                  type="checkbox" x-model="ui.preview_enabled">
                <span>Preview</span>
              </label>
              <span class="mx-1 hidden h-4 w-px bg-gray-200 sm:block"></span>
              <button @click="previewZoom = Math.max(0.25, previewZoom - 0.1)"
                class="p-1 text-gray-500 hover:text-indigo-600" title="Zoom Out" type="button">
                <i class="fas fa-minus"></i>
              </button>
              <span class="min-w-[3rem] text-center text-xs font-medium text-gray-700"
                x-text="Math.round(previewZoom * 100) + '%'"></span>
              <button @click="previewZoom = Math.min(2, previewZoom + 0.1)"
                class="p-1 text-gray-500 hover:text-indigo-600" title="Zoom In" type="button">
                <i class="fas fa-plus"></i>
              </button>
              <button @click="previewZoom = 1"
                class="ml-1 border-l border-gray-200 pl-2 text-xs text-gray-500 hover:text-indigo-600" title="Reset"
                type="button">Reset</button>
            </div>
          </div>
          <div
            class="relative min-h-[480px] flex-1 overflow-auto rounded-lg border border-gray-300 bg-gray-50 shadow-inner">
            <div
              :style="`transform: scale(${previewZoom}); transform-origin: top left; width: ${previewZoom < 1 ? (100 / previewZoom) + '%' : '100%'}; min-height: 100%;`"
              class="preview-container origin-top-left transition-transform duration-200 ease-out">
              <div
                x-effect="
 previewHtml;
 $nextTick(() => {
 if (window.Alpine) {
 try {
 Array.from($el.children).forEach(c => window.Alpine.initTree(c));
 } catch (e) {
 console.warn('[templates] preview init failed (ignored)', e);
 }
 }
 })
 "
                x-html="previewHtml"></div>
            </div>
          </div>
        </div>
      </div>
    </template>
  </div>
</section>
