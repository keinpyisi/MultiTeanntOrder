{{-- Tab: Third-party (theme + x-back:: components) --}}
<div class="space-y-8" data-tab="third_party_order" x-cloak x-show="currentTab === 'third_party_order'">
  <section
    class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs rounded-xl border border-gray-200 p-6 transition-shadow hover:shadow-md">
    <header class="mb-5">
      <h2 class="text-xl font-semibold text-gray-900">{{ tenant_trans('third_party_order.text_001') }}</h2>
      <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-1 text-sm">
        {{ tenant_trans('third_party_order.text_002') }}</p>
    </header>

    <div class="{{ $neutral['border'] ?? 'border-gray-200' }} rounded-lg border">
      <!-- Sticky mini header -->
      <div
        class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['panel'] ?? 'bg-white/90' }} {{ $neutral['textMuted'] ?? 'text-gray-500' }} sticky top-0 z-[1] grid grid-cols-12 gap-2 border-b px-4 py-2 text-xs font-medium">
        <div class="col-span-3 md:col-span-2">Key</div>
        <div class="col-span-7 md:col-span-8">Label (JP / EN)</div>
        <div class="col-span-2 text-right md:text-center">{{ tenant_trans('third_party_order.display') }}</div>
      </div>

      <!-- Scrollable body -->
      <div class="max-h-96 space-y-2 overflow-y-auto p-4">
        <template :key="key" x-for="[key, label] in Object.entries(availableThirdPartyOrder)">
          <div
            class="hover:{{ $surface['hover'] ?? 'bg-gray-50' }} grid grid-cols-12 items-center gap-2 rounded-lg p-2">
            <!-- Key -->
            <span class="col-span-3 truncate text-sm font-medium text-gray-700 md:col-span-2" x-text="key"></span>

            <!-- Editable labels (JP / EN) -->
            <div class="col-span-7 grid grid-cols-1 gap-2 md:col-span-8 md:grid-cols-2">
              <x-back::input placeholder="日本語" x-model="availableThirdPartyOrder[key].ja" />
              <x-back::input placeholder="English" x-model="availableThirdPartyOrder[key].en" />
            </div>

            <!-- Visible toggle -->
            <div class="col-span-2 flex items-center justify-end md:justify-center">
              <label :aria-checked="!!availableThirdPartyOrderVisibility[key]"
                class="relative inline-flex cursor-pointer select-none items-center" role="switch">
                <input class="peer sr-only" type="checkbox" x-model="availableThirdPartyOrderVisibility[key]" />
                <span
                  class="{{ $neutral['textMuted'] ?? 'text-gray-500' }} mr-2 hidden text-xs sm:inline">{{ tenant_trans('third_party_order.hide') }}</span>

                <!-- Track + knob -->
                <span
                  class="peer-checked:{{ $bg['500'] ?? 'bg-indigo-500' }} relative inline-flex h-5 w-10 items-center rounded-full bg-gray-300 transition after:absolute after:left-0.5 after:top-0.5 after:h-4 after:w-4 after:rounded-full after:bg-white after:shadow after:transition peer-checked:after:translate-x-5"></span>

                <span
                  class="ml-2 hidden text-xs text-gray-700 sm:inline">{{ tenant_trans('third_party_order.display') }}</span>
              </label>
            </div>
          </div>
        </template>
      </div>
    </div>

    <!-- Actions -->
    <div class="mt-4 flex justify-end">
      <x-back::button :color="true" icon="fas fa-save" loadingText="保存中…" on-click="updateThirdPartyOrderDefines()">
        {{ tenant_trans('lang.update') }}
      </x-back::button>
    </div>
  </section>
  {{-- =========================
 2) Expenseリストテーブル定義
 ========================== --}}
  <section
    class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs rounded-xl border border-gray-200 p-6 transition-shadow hover:shadow-md">
    <header class="mb-5">
      <h2 class="text-xl font-semibold text-gray-900">{{ tenant_trans('lang.defined_third_party_order') }}リストテーブル定義
      </h2>
      <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-1 text-sm">
        {{ tenant_trans('third_party_order.text_005') }}</p>
    </header>

    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
      <div class="flex flex-col">
        <x-back::select-multi-sortable error="formErrors.third_table_list"
          label="{{ tenant_trans('lang.defined_third_party_order') }}リスト列" model="form.third_table_list"
          optionsVariable="thirdTableList" />

      </div>
    </div>

    <div class="mt-4 flex justify-end">
      <x-back::button :color="true" icon="fas fa-save" loadingText="保存中…"
        on-click="updateTableWithSelection()">{{ tenant_trans('third_party_order.update') }}</x-back::button>
    </div>
  </section>
  {{-- =========================
 3) 経理集計インポートパターン定義
 ========================== --}}
  <section
    class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs rounded-xl border border-gray-200 p-6 transition-shadow hover:shadow-md">
    <header class="mb-5 flex items-center justify-between">
      <div>
        <h2 class="text-xl font-semibold text-gray-900">{{ tenant_trans('third_party_order.text_007') }}</h2>
        <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-1 text-sm">
          {{ tenant_trans('third_party_order.text_008') }}</p>
      </div>

      <div class="flex items-center gap-2">
        {{-- 経理パターンも UI から追加するならこのまま。固定ならボタンごと消してOK --}}
        <x-back::button :ghost="true" icon="fas fa-plus"
          on-click="openExpensePatternCreate()">{{ tenant_trans('third_party_order.text_009') }}</x-back::button>
      </div>
    </header>

    {{-- パターン一覧 --}}
    <div class="mb-6 overflow-x-auto">
      <table class="min-w-full text-sm">
        <thead class="bg-gray-50">
          <tr>
            <th class="px-3 py-2 text-left text-xs font-semibold text-gray-700">ID</th>
            <th class="px-3 py-2 text-left text-xs font-semibold text-gray-700">
              {{ tenant_trans('third_party_order.text_010') }}</th>
            <th class="px-3 py-2 text-left text-xs font-semibold text-gray-700">
              {{ tenant_trans('third_party_order.text_011') }}</th>
            <th class="px-3 py-2 text-left text-xs font-semibold text-gray-700">
              {{ tenant_trans('third_party_order.text_012') }}</th>
            <th class="px-3 py-2 text-left text-xs font-semibold text-gray-700">
              {{ tenant_trans('third_party_order.text_013') }}</th>
            <th class="px-3 py-2 text-left text-xs font-semibold text-gray-700">
              {{ tenant_trans('third_party_order.text_014') }}</th>
            <th class="px-3 py-2 text-right text-xs font-semibold text-gray-700">
              {{ tenant_trans('third_party_order.text_015') }}</th>
          </tr>
        </thead>
        <tbody class="bg-white">
          <tr x-show="!expensePatternList.length">
            <td class="px-3 py-4 text-center text-xs text-gray-500" colspan="7">
              {{ tenant_trans('third_party_order.text_016') }}</td>
          </tr>

          <template :key="pattern.pattern_id" x-for="pattern in expensePatternList">
            <tr class="hover:bg-gray-50">
              <td class="px-3 py-2 text-xs" x-text="pattern.pattern_id"></td>
              <td class="px-3 py-2" x-text="pattern.name"></td>
              <td class="px-3 py-2 text-xs" x-text="pattern.sheet"></td>
              <td class="px-3 py-2 text-xs" x-text="pattern.start_row"></td>
              <td class="px-3 py-2 text-xs" x-text="pattern.max_colnumber"></td>
              <td class="px-3 py-2 text-xs">
                <div class="flex items-center gap-2">
                  <span x-text="pattern.sample_file_name || '—'"></span>

                  <button @click="downloadExpenseSampleFile(pattern)"
                    class="inline-flex items-center rounded-sm border border-gray-300 px-2 py-1 text-[11px] text-gray-700 hover:bg-gray-50"
                    type="button" x-show="pattern.sample_file">
                    <i class="fas fa-download mr-1"></i>
                    DL
                  </button>
                </div>
              </td>

              <td class="px-3 py-2 text-right">
                <div class="inline-flex items-center gap-2">
                  <x-back::button :ghost="true" icon="fas fa-edit" on-click="openExpensePatternEdit(pattern)"
                    size="xs">{{ tenant_trans('third_party_order.edit') }}</x-back::button>

                  <x-back::button :ghost="true" icon="fas fa-copy" on-click="duplicateExpensePattern(pattern)"
                    size="xs">{{ tenant_trans('third_party_order.text_018') }}</x-back::button>

                  <x-back::button :danger="true" :ghost="true" icon="fas fa-trash"
                    on-click="confirmDeleteExpensePattern(pattern)"
                    size="xs">{{ tenant_trans('third_party_order.delete') }}</x-back::button>
                </div>
              </td>
            </tr>
          </template>
        </tbody>
      </table>
    </div>
  </section>

  {{-- =========================
 4) 使用するパターンの選択
 ========================== --}}
  <section
    class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs rounded-xl border border-gray-200 p-6 transition-shadow hover:shadow-md">
    <header class="mb-5">
      <h2 class="text-xl font-semibold text-gray-900">{{ tenant_trans('third_party_order.text_020') }}</h2>
      <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-1 text-sm">
        {{ tenant_trans('third_party_order.text_021') }}</p>
    </header>

    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
      <div class="flex flex-col">
        <label class="mb-1 text-sm font-medium text-gray-700">{{ tenant_trans('third_party_order.text_022') }}</label>
        <select
          class="{{ $focusRing200 ?? 'focus:ring-indigo-200' }} {{ $focusBorder500 ?? 'focus:border-indigo-500' }} focus:outline-hidden w-full rounded-sm border border-gray-200 px-3 py-2 text-sm focus:ring-2"
          x-model="form.pattern_name">
          <option value="">{{ tenant_trans('third_party_order.text_023') }}</option>
          <template :key="t.idx" x-for="t in expenseAvailablePatterns">
            <option :value="t.idx" x-text="t.name"></option>
          </template>
        </select>
        <template x-if="formErrors.pattern_name">
          <p class="mt-1 text-xs text-red-600" x-text="formErrors.pattern_name"></p>
        </template>
      </div>
    </div>

    <div class="mt-4 flex justify-end">
      <x-back::button :color="true" icon="fas fa-save" loadingText="保存中…"
        on-click="updatePattern()">{{ tenant_trans('third_party_order.update') }}</x-back::button>
    </div>
  </section>
  <section
    class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs rounded-xl border border-gray-200 p-6 transition-shadow hover:shadow-md">
    <header class="mb-5">
      <h2 class="text-xl font-semibold text-gray-900">{{ tenant_trans('third_party_order.text_024') }}</h2>
      <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-1 text-sm">
        {{ tenant_trans('third_party_order.text_025') }}</p>
    </header>

    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
      <div class="flex flex-col">
        <label class="mb-1 text-sm font-medium text-gray-700">{{ tenant_trans('third_party_order.text_026') }}</label>
        <select
          class="{{ $focusRing200 ?? 'focus:ring-indigo-200' }} {{ $focusBorder500 ?? 'focus:border-indigo-500' }} focus:outline-hidden w-full rounded-sm border border-gray-200 px-3 py-2 text-sm focus:ring-2"
          x-model="form.export_pattern_name">
          <option value="">{{ tenant_trans('third_party_order.text_027') }}</option>
          <template :key="t.idx" x-for="t in expenseAvailablePatterns">
            <option :value="t.idx" x-text="t.name"></option>
          </template>
        </select>
        <template x-if="formErrors.export_pattern_name">
          <p class="mt-1 text-xs text-red-600" x-text="formErrors.export_pattern_name"></p>
        </template>
      </div>
    </div>

    <div class="mt-4 flex justify-end">
      <x-back::button :color="true" icon="fas fa-save" loadingText="保存中…"
        on-click="updateExportExpensePattern()">{{ tenant_trans('third_party_order.update') }}</x-back::button>
    </div>
  </section>

  {{-- =========================
 5) Expense Calculation 定義
 ========================== --}}
  <section
    class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs rounded-xl border border-gray-200 p-6 transition-shadow hover:shadow-md">
    <header class="mb-5">
      <h2 class="text-xl font-semibold text-gray-900">{{ tenant_trans('lang.defined_third_party_order') }}計算するコラム定義
      </h2>
      <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-1 text-sm">
        {{ tenant_trans('third_party_order.text_028') }}</p>
    </header>

    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
      <div class="flex flex-col">
        <x-back::select
          class="{{ $focusRing200 ?? 'focus:ring-indigo-200' }} {{ $focusBorder500 ?? 'focus:border-indigo-500' }} {{ $neutral['border'] ?? 'border-gray-300' }} focus:outline-hidden w-full rounded-sm p-2 text-sm focus:ring-2"
          error="formErrors.calculated_third_table_list"
          label="{{ tenant_trans('lang.defined_third_party_order') }}リスト列" model="form.calculated_third_table_list"
          optionsVariable="thirdTableList" />
      </div>
    </div>

    <div class="mt-4 flex justify-end">
      <x-back::button :color="true" icon="fas fa-save" loadingText="保存中…"
        on-click="updateTableWithSelection()">{{ tenant_trans('third_party_order.update') }}</x-back::button>
    </div>
  </section>

  {{-- =========================
 経理パターン編集モーダル
 ========================== --}}
  {{-- 経理インポートパターン モーダル --}}
  <template x-teleport="body">
    <div @click.self="closeExpensePatternModal()" @keydown.escape.window="closeExpensePatternModal()"
      aria-labelledby="expense-pattern-modal-title" aria-modal="true"
      class="fixed inset-0 z-[9999] flex items-center justify-center bg-black/40 px-3 pb-8 pt-20 sm:px-6 lg:pl-64 lg:pr-10"
      role="dialog" tabindex="-1" x-cloak x-show="isExpensePatternModalOpen"
      x-transition:enter-end="opacity-100 translate-y-0 translate-x-0"
      x-transition:enter-start="opacity-0 translate-y-2 md:translate-y-0 md:translate-x-4"
      x-transition:enter="duration-200 ease-out"
      x-transition:leave-end="opacity-0 translate-y-2 md:translate-y-0 md:translate-x-4"
      x-transition:leave-start="opacity-100 translate-y-0 translate-x-0" x-transition:leave="duration-150 ease-in"
      x-trap.noscroll="isExpensePatternModalOpen">

      <div
        class="{{ $surface['card'] ?? 'bg-white' }} relative flex max-h-[90vh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl border border-gray-200 shadow-2xl transition-all will-change-transform">

        <!-- Header -->
        <div
          class="{{ $neutral['border'] ?? 'border-gray-200' }} flex shrink-0 items-center justify-between border-b bg-white px-5 py-4">
          <div class="flex items-center gap-3">
            <div
              class="{{ $bg['50'] ?? 'bg-emerald-50' }} flex h-10 w-10 shrink-0 items-center justify-center rounded-xl">
              <svg aria-hidden="true" class="{{ $text['600'] ?? 'text-emerald-600' }} h-5 w-5" fill="currentColor"
                viewBox="0 0 24 24">
                <path d="M4 4h7v7H4V4Zm9 0h7v4h-7V4ZM4 13h7v7H4v-7Zm9 5h7v2h-7v-2Zm0-5h7v3h-7v-3Z" />
              </svg>
            </div>
            <div>
              <h2 class="text-base font-semibold text-gray-900" id="expense-pattern-modal-title"
                x-text="expensePatternForm.id ? '経理インポートパターン編集' : '経理インポートパターン新規作成'">
              </h2>
              <p class="{{ $neutral['textMuted'] ?? 'text-gray-500' }} text-xs">
                経理インポートパターンに関する基本情報を入力してください。
              </p>
            </div>
          </div>
          <x-back::button :on-click="'closeExpensePatternModal()'" :tone="'neutral'"
            aria-label="{{ tenant_trans('third_party_order.cancel') }}"
            class="{{ $focusRing ?? 'focus-visible:ring-2 focus-visible:ring-offset-2' }} focus:outline-hidden h-9 w-9 shrink-0 rounded-lg p-0"
            type="button">
            <svg aria-hidden="true" class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24">
              <path
                d="M13.41 12l4.3-4.29a1 1 0 1 0-1.42-1.42L12 10.59 7.71 6.29a1 1 0 1 0-1.42 1.42L10.59 12l-4.3 4.29a1 1 0 1 0 1.42 1.42L12 13.41l4.29 4.3a1 1 0 0 0 1.42-1.42Z" />
            </svg>
          </x-back::button>
        </div>

        <!-- Scrollable body -->
        <div class="min-h-0 flex-1 overflow-y-auto text-sm" style="-webkit-overflow-scrolling: touch;">
          <div class="space-y-5 p-4 lg:p-6">
            {{-- Meta --}}
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
              <div>
                <label class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium">
                  {{ tenant_trans('third_party_order.text_029') }}<span class="text-red-500">*</span>
                </label>
                <input
                  class="focus:{{ $border['500'] ?? 'focus:border-emerald-500' }} {{ $ring['200'] ?? 'focus:ring-emerald-200' }} shadow-xs focus:outline-hidden block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:ring-2"
                  placeholder="{{ tenant_trans('third_party_order.text_052') }}" type="text"
                  x-model="expensePatternForm.pattern_id" />
                <p class="mt-1 text-xs text-red-600" x-text="expensePatternErrors.pattern_id"></p>
              </div>

              <div>
                <label class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium">
                  {{ tenant_trans('third_party_order.text_030') }}<span class="text-red-500">*</span>
                </label>
                <input
                  class="focus:{{ $border['500'] ?? 'focus:border-emerald-500' }} {{ $ring['200'] ?? 'focus:ring-emerald-200' }} shadow-xs focus:outline-hidden block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:ring-2"
                  placeholder="{{ tenant_trans('third_party_order.text_053') }}" type="text"
                  x-model="expensePatternForm.name" />
                <p class="mt-1 text-xs text-red-600" x-text="expensePatternErrors.name"></p>
              </div>

              <div>
                <label class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium">
                  {{ tenant_trans('third_party_order.text_031') }}
                </label>
                <input
                  class="focus:{{ $border['500'] ?? 'focus:border-emerald-500' }} {{ $ring['200'] ?? 'focus:ring-emerald-200' }} shadow-xs focus:outline-hidden block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:ring-2"
                  placeholder="{{ tenant_trans('third_party_order.text_054') }}" type="text"
                  x-model="expensePatternForm.sheet" />
              </div>

              <div class="mt-3">
                <label class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium">
                  {{ tenant_trans('third_party_order.text_032') }}
                </label>
                <input @change="expensePatternForm.sample_file = $refs.expenseSampleFile.files[0]" accept=".xlsx,.xls"
                  class="mt-1 block w-full text-sm" type="file" x-ref="expenseSampleFile" />
                <p class="mt-1 text-xs text-red-600" x-text="expensePatternErrors.sample_file"></p>
              </div>

              <div class="grid grid-cols-2 gap-2">
                <div>
                  <label class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium">
                    {{ tenant_trans('third_party_order.text_033') }}
                  </label>
                  <input
                    class="focus:{{ $border['500'] ?? 'focus:border-emerald-500' }} {{ $ring['200'] ?? 'focus:ring-emerald-200' }} shadow-xs focus:outline-hidden block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:ring-2"
                    type="number" x-model="expensePatternForm.start_row" />
                </div>
                <div>
                  <label class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium">
                    {{ tenant_trans('third_party_order.text_034') }}
                  </label>
                  <input
                    class="focus:{{ $border['500'] ?? 'focus:border-emerald-500' }} {{ $ring['200'] ?? 'focus:ring-emerald-200' }} shadow-xs focus:outline-hidden block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:ring-2"
                    type="number" x-model="expensePatternForm.max_colnumber" />
                </div>
              </div>

              <div>
                <label class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium">
                  {{ tenant_trans('third_party_order.text_035') }}
                </label>
                <input
                  class="focus:{{ $border['500'] ?? 'focus:border-emerald-500' }} {{ $ring['200'] ?? 'focus:ring-emerald-200' }} shadow-xs focus:outline-hidden block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:ring-2"
                  placeholder="{{ tenant_trans('third_party_order.text_055') }}" type="text"
                  x-model="expensePatternForm.header_rows" />
              </div>
            </div>

            {{-- Column builder --}}
            <div class="mt-6 grid grid-cols-3 gap-6">
              <div class="col-span-1">
                <h4 class="mb-2 text-sm font-semibold text-gray-900">{{ tenant_trans('third_party_order.text_036') }}
                </h4>
                <div class="flex flex-col gap-2 text-xs">
                  <button @click="addExpenseDefaultCols()"
                    class="w-full rounded-md border border-dashed border-emerald-400 px-3 py-2 text-left hover:bg-emerald-50"
                    type="button">
                    <i class="fas fa-magic mr-2"></i>{{ tenant_trans('third_party_order.text_037') }}</button>

                  <div class="my-2 border-t border-dashed border-gray-300"></div>

                  {{-- ★★ 追加（全部まとめてスクロール） ★★ --}}
                  <div class="rounded-md border border-dashed border-gray-300 p-2">
                    <div class="mb-2 text-[11px] font-semibold text-gray-700">追加項目</div>
                    <div class="max-h-96 space-y-2 overflow-y-auto pr-1">
                      {{-- 基本情報（固定） --}}
                      <button @click="addExpenseSimpleCol('import_key','No','required|numeric')"
                        class="w-full rounded-md border border-dashed border-gray-300 px-3 py-2 text-left hover:bg-gray-50"
                        type="button">
                        <i class="fas fa-plus mr-2"></i>No (import_key)
                      </button>

                      <button @click="addExpenseSimpleCol('order_no','発注番号','required|string')"
                        class="w-full rounded-md border border-dashed border-gray-300 px-3 py-2 text-left hover:bg-gray-50"
                        type="button">
                        <i class="fas fa-plus mr-2"></i>{{ tenant_trans('third_party_order.text_038') }}
                      </button>

                      <button @click="addExpenseSimpleCol('order_date','発注日','required|string')"
                        class="w-full rounded-md border border-dashed border-gray-300 px-3 py-2 text-left hover:bg-gray-50"
                        type="button">
                        <i class="fas fa-plus mr-2"></i>{{ tenant_trans('third_party_order.text_039') }}
                      </button>

                      <button @click="addExpenseSimpleCol('title','タイトル','nullable|string')"
                        class="w-full rounded-md border border-dashed border-gray-300 px-3 py-2 text-left hover:bg-gray-50"
                        type="button">
                        <i class="fas fa-plus mr-2"></i>{{ tenant_trans('third_party_order.text_040') }}
                      </button>

                      <button @click="addExpenseSimpleCol('total_cost','金額','required|integer')"
                        class="w-full rounded-md border border-dashed border-gray-300 px-3 py-2 text-left hover:bg-gray-50"
                        type="button">
                        <i class="fas fa-plus mr-2"></i>{{ tenant_trans('third_party_order.text_041') }}
                      </button>

                      <button
                        @click="addExpenseSimpleCol('tax_percentage','税率','required|integer|exists:tax,tax_percentage,del_flag,0')"
                        class="w-full rounded-md border border-dashed border-gray-300 px-3 py-2 text-left hover:bg-gray-50"
                        type="button">
                        <i class="fas fa-plus mr-2"></i>{{ tenant_trans('third_party_order.text_042') }}
                      </button>

                      <div class="my-2 border-t border-dashed border-gray-300"></div>

                      {{-- マスタ系 --}}
                      <button @click="addExpenseCategoryCol()"
                        class="w-full rounded-md border border-dashed border-gray-300 px-3 py-2 text-left hover:bg-gray-50"
                        type="button">
                        <i class="fas fa-plus mr-2"></i>{{ tenant_trans('third_party_order.text_043') }}
                      </button>

                      <button @click="addExpenseStoreCol()"
                        class="w-full rounded-md border border-dashed border-gray-300 px-3 py-2 text-left hover:bg-gray-50"
                        type="button">
                        <i class="fas fa-plus mr-2"></i>{{ tenant_trans('third_party_order.text_044') }}
                      </button>

                      {{-- フリー項目 --}}
                      <button @click="addExpenseFreeItemCol()"
                        class="w-full rounded-md border border-dashed border-gray-300 px-3 py-2 text-left hover:bg-gray-50"
                        type="button">
                        <i class="fas fa-plus mr-2"></i>{{ tenant_trans('third_party_order.text_045') }}
                      </button>

                      <div class="my-2 border-t border-dashed border-gray-300"></div>

                      {{-- DBカラム（allTableList由来：fillable のみ） --}}
                      <template :key="f.name" x-for="f in (expenseImportableFields || [])">
                        <button
                          @click="addExpenseSimpleCol(String(f.name||''), String(f.label||f.name||''), 'nullable')"
                          class="w-full rounded-md border border-dashed border-gray-300 px-3 py-2 text-left hover:bg-gray-50"
                          type="button">
                          <i class="fas fa-plus mr-2"></i><span x-text="`${f.label} (${f.name})`"></span>
                        </button>
                      </template>
                      <div class="text-[10px] text-gray-400" x-show="!(expenseImportableFields||[]).length">
                        （追加項目がありません）
                      </div>
                    </div>
                  </div>

                  {{-- （下の固定ボタン群は、上の「追加項目」スクロール枠に統合しました） --}}
                </div>
              </div>

              <div class="col-span-2">
                <h4 class="mb-2 text-sm font-semibold text-gray-900">{{ tenant_trans('third_party_order.text_046') }}
                </h4>
                <div class="max-h-[70vh] overflow-y-auto rounded-md border border-gray-200 bg-white">
                  <table class="min-w-full table-fixed text-xs">
                    <thead class="bg-gray-50 text-[11px]">
                      <tr>
                        <th class="px-2 py-1 text-left">#</th>
                        <th class="px-2 py-1 text-left">name</th>
                        <th class="px-2 py-1 text-left">jp_name</th>
                        <th class="px-2 py-1 text-left">validation</th>
                        <th class="px-2 py-1 text-left">kind</th>
                        <th class="px-2 py-1 text-right">{{ tenant_trans('third_party_order.text_047') }}</th>
                      </tr>
                    </thead>

                    <tbody>
                      <template
                        x-if="!(expensePatternForm && Array.isArray(expensePatternForm.cols) && expensePatternForm.cols.length)">
                        <tr>
                          <td class="px-2 py-4 text-center text-gray-400" colspan="6">
                            {{ tenant_trans('third_party_order.text_048') }}</td>
                        </tr>
                      </template>

                      <template :key="col.uid"
                        x-for="(col, idx) in (expensePatternForm && Array.isArray(expensePatternForm.cols) ? expensePatternForm.cols : [])">
                        <tr @dragend="expensePatternDragEnd()" @dragover.prevent="expensePatternDragOver(idx)"
                          @dragstart="expensePatternDragStart($event, idx)"
                          class="border-t border-gray-100 hover:bg-gray-50" draggable="true">
                          <td class="px-2 py-1 align-top text-gray-500">
                            <span class="cursor-move"><i class="fas fa-grip-vertical"></i></span>
                            <span class="ml-1" x-text="idx + 1"></span>
                          </td>

                          <td class="px-2 py-1 align-top">
                            <input
                              class="focus:{{ $border['500'] ?? 'focus:border-emerald-500' }} {{ $ring['200'] ?? 'focus:ring-emerald-200' }} focus:outline-hidden w-full rounded-sm border border-gray-200 px-1 py-0.5 focus:ring-1"
                              type="text" x-model="col.name">
                          </td>

                          <td class="px-2 py-1 align-top">
                            <input
                              class="focus:{{ $border['500'] ?? 'focus:border-emerald-500' }} {{ $ring['200'] ?? 'focus:ring-emerald-200' }} focus:outline-hidden w-full rounded-sm border border-gray-200 px-1 py-0.5 focus:ring-1"
                              type="text" x-model="col.jp_name">
                          </td>

                          <td class="px-2 py-1 align-top">
                            <textarea
                              class="focus:{{ $border['500'] ?? 'focus:border-emerald-500' }} {{ $ring['200'] ?? 'focus:ring-emerald-200' }} focus:outline-hidden min-h-[2.5rem] w-full whitespace-pre-wrap rounded-sm border border-gray-200 px-1 py-0.5 text-[11px] leading-snug focus:ring-1"
                              rows="3" x-model="col.validation"></textarea>
                          </td>

                          <td class="px-2 py-1 align-top">
                            <select
                              class="focus:{{ $border['500'] ?? 'focus:border-emerald-500' }} {{ $ring['200'] ?? 'focus:ring-emerald-200' }} focus:outline-hidden w-full rounded-sm border border-gray-200 px-1 py-0.5 focus:ring-1"
                              x-model="col.kind">
                              <option value="simple">simple</option>
                              <option value="category">category</option>
                              <option value="store">store</option>
                              <option value="free">free</option>
                              <option value="tax">tax</option>
                            </select>
                          </td>

                          <td class="px-2 py-1 text-right align-top">
                            <button @click="removeExpensePatternCol(idx)"
                              class="text-xs text-red-500 hover:text-red-700" type="button">
                              <i class="fas fa-trash"></i>
                            </button>
                          </td>
                        </tr>
                      </template>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>

            {{-- errors --}}
            <template x-if="Object.keys(expensePatternErrors).length">
              <div class="mt-4 rounded-sm border border-red-200 bg-red-50 p-3 text-xs text-red-700">
                <ul class="list-inside list-disc space-y-1">
                  <template :key="key" x-for="(msg, key) in expensePatternErrors">
                    <li x-text="msg"></li>
                  </template>
                </ul>
              </div>
            </template>
          </div>
        </div>

        <div
          class="{{ $neutral['border'] ?? 'border-gray-200' }} flex shrink-0 items-center justify-end gap-3 border-t bg-white px-5 py-4">
          <x-back::button :on-click="'closeExpensePatternModal()'" :tone="'neutral'"
            class="{{ $focusRing ?? 'focus-visible:ring-2 focus-visible:ring-offset-2' }} focus:outline-hidden"
            type="button">{{ tenant_trans('third_party_order.cancel') }}</x-back::button>
          <x-back::button :color="true" :loading="'isExpensePatternSaving'" loadingText="保存中…"
            on-click="saveExpensePattern()">{{ tenant_trans('third_party_order.save') }}</x-back::button>
        </div>
      </div>
    </div>
</div>
</div>
</div>
</template>
</div>
