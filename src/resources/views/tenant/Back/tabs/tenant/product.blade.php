<div class="space-y-8" data-tab="product" x-cloak x-show="currentTab === 'product'">
  {{-- =========================
 1) 商品項目定義
 ========================== --}}
  <section
    class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs rounded-xl border border-gray-200 p-6 transition-shadow hover:shadow-md">
    <header class="mb-5">
      <h2 class="text-xl font-semibold text-gray-900">{{ tenant_trans('lang.defined_products') }}</h2>
      <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-1 text-sm">{{ tenant_trans('tab_product.text_001') }}
      </p>
    </header>

    <div class="{{ $neutral['border'] ?? 'border-gray-200' }} rounded-lg border">
      <!-- Sticky mini header -->
      <div
        class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['panel'] ?? 'bg-white/90' }} {{ $neutral['textMuted'] ?? 'text-gray-500' }} z-1 sticky top-0 grid grid-cols-12 gap-2 border-b px-4 py-2 text-xs font-medium">
        <div class="col-span-3 md:col-span-2">Key</div>
        <div class="col-span-7 md:col-span-8">Label (JP / EN)</div>
        <div class="col-span-2 text-right md:text-center">{{ tenant_trans('tab_product.display') }}</div>
      </div>

      <!-- Scrollable body -->
      <div class="max-h-96 space-y-2 overflow-y-auto p-4">
        <template :key="key" x-for="[key, label] in Object.entries(availableProduct || {})">
          <div
            class="hover:{{ $surface['hover'] ?? 'bg-gray-50' }} grid grid-cols-12 items-center gap-2 rounded-lg p-2">
            <!-- Key -->
            <span class="col-span-3 truncate text-sm font-medium text-gray-700 md:col-span-2" x-text="key"></span>

            <!-- Editable labels (JP / EN) -->
            <div class="col-span-7 grid grid-cols-1 gap-2 md:col-span-8 md:grid-cols-2">
              <x-back::input placeholder="{{ tenant_trans('tab_product.placeholder_ja') }}"
                x-model="availableProduct[key].ja" />
              <x-back::input placeholder="{{ tenant_trans('tab_product.placeholder_en') }}"
                x-model="availableProduct[key].en" />
            </div>

            <!-- Visible toggle -->
            <div class="col-span-2 flex items-center justify-end md:justify-center">
              <label class="relative inline-flex cursor-pointer items-center">
                <input class="peer sr-only" type="checkbox" x-model="availableProductVisibility[key]" />
                <span
                  class="{{ $neutral['textMuted'] ?? 'text-gray-500' }} mr-2 hidden text-xs sm:inline">{{ tenant_trans('tab_product.hide') }}</span>
                <div
                  class="peer-checked:{{ $bg['500'] ?? 'bg-indigo-500' }} relative h-5 w-10 rounded-full bg-gray-300 transition after:absolute after:h-4 after:w-4 after:translate-x-0 after:rounded-full after:bg-white after:shadow after:transition peer-checked:after:translate-x-5">
                </div>
                <span
                  class="ml-2 hidden text-xs text-gray-700 sm:inline">{{ tenant_trans('tab_product.display') }}</span>
              </label>
            </div>
          </div>
        </template>
      </div>
    </div>

    <!-- Actions -->
    <div class="mt-4 flex justify-end">
      <x-back::button :color="true" icon="fas fa-save"
        loadingText="{{ tenant_trans('tab_product.loading_saving') }}" on-click="updateProductDefines()">
        {{ tenant_trans('lang.update') }}
      </x-back::button>
    </div>
  </section>

  {{-- =========================
 2) 商品リストテーブル定義
 ========================== --}}
  <section
    class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs rounded-xl border border-gray-200 p-6 transition-shadow hover:shadow-md">
    <header class="mb-5">
      <h2 class="text-xl font-semibold text-gray-900">{{ tenant_trans('tab_product.text_004') }}</h2>
      <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-1 text-sm">
        {{ tenant_trans('tab_product.text_005') }}
      </p>
    </header>

    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
      <div class="flex flex-col">
        <x-back::select-multi-sortable error="formErrors.product_table_list"
          label="{{ tenant_trans('tab_product.text_068') }}" model="form.product_table_list"
          optionsVariable="productTableList" />

      </div>
    </div>

    <div class="mt-4 flex justify-end">
      <x-back::button :color="true" icon="fas fa-save"
        loadingText="{{ tenant_trans('tab_product.loading_saving') }}"
        on-click="updateStatusWithSelection()">{{ tenant_trans('tab_product.update') }}</x-back::button>
    </div>
  </section>

  {{-- =========================
 3) 商品インポートパターン一覧
 ========================== --}}
  <section
    class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs rounded-xl border border-gray-200 p-6 transition-shadow hover:shadow-md">
    <header class="mb-5 flex items-center justify-between">
      <div>
        <h2 class="text-xl font-semibold text-gray-900">{{ tenant_trans('tab_product.text_007') }}</h2>
        <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-1 text-sm">
          {{ tenant_trans('tab_product.text_008') }}
        </p>
      </div>

      <div class="flex items-center gap-2">
        <x-back::button :ghost="true" icon="fas fa-plus"
          on-click="openCreatePattern()">{{ tenant_trans('tab_product.text_009') }}</x-back::button>
      </div>
    </header>

    {{-- パターン一覧 --}}
    <div class="mb-6 overflow-x-auto">
      <table class="min-w-full text-sm">
        <thead class="bg-gray-50">
          <tr>
            <th class="px-3 py-2 text-left text-xs font-semibold text-gray-700">ID</th>
            <th class="px-3 py-2 text-left text-xs font-semibold text-gray-700">
              {{ tenant_trans('tab_product.text_010') }}
            </th>
            <th class="px-3 py-2 text-left text-xs font-semibold text-gray-700">
              {{ tenant_trans('tab_product.text_011') }}
            </th>
            <th class="px-3 py-2 text-left text-xs font-semibold text-gray-700">
              {{ tenant_trans('tab_product.text_012') }}
            </th>
            <th class="px-3 py-2 text-left text-xs font-semibold text-gray-700">
              {{ tenant_trans('tab_product.text_013') }}
            </th>
            <th class="px-3 py-2 text-left text-xs font-semibold text-gray-700">
              {{ tenant_trans('tab_product.text_014') }}
            </th>
            <th class="px-3 py-2 text-right text-xs font-semibold text-gray-700">
              {{ tenant_trans('tab_product.text_015') }}
            </th>
          </tr>
        </thead>
        <tbody class="bg-white">
          <tr x-show="!patternList.length">
            <td class="px-3 py-4 text-center text-xs text-gray-500" colspan="7">
              {{ tenant_trans('tab_product.text_016') }}</td>
          </tr>

          <template :key="pattern.pattern_id" x-for="pattern in patternList">
            <tr class="hover:bg-gray-50">
              <td class="px-3 py-2 text-xs" x-text="pattern.pattern_id"></td>
              <td class="px-3 py-2" x-text="pattern.name"></td>
              <td class="px-3 py-2 text-xs" x-text="pattern.sheet"></td>
              <td class="px-3 py-2 text-xs" x-text="pattern.start_row"></td>
              <td class="px-3 py-2 text-xs" x-text="pattern.max_colnumber"></td>
              <td class="px-3 py-2 text-xs">
                <div class="flex items-center gap-2">
                  <!-- ファイル名 -->
                  <span x-text="pattern.sample_file_name || '—'"></span>

                  <!-- ダウンロードボタン（ファイルがあるときだけ表示） -->
                  <button @click="downloadSampleFile(pattern)"
                    class="inline-flex items-center rounded-sm border border-gray-300 px-2 py-1 text-[11px] text-gray-700 hover:bg-gray-50"
                    type="button" x-show="pattern.sample_file">
                    <i class="fas fa-download mr-1"></i>
                    DL
                  </button>
                </div>
              </td>

              <td class="px-3 py-2 text-right">
                <div class="inline-flex items-center gap-2">
                  <x-back::button :ghost="true" icon="fas fa-edit" on-click="openEditPattern(pattern)"
                    size="xs">{{ tenant_trans('tab_product.edit') }}</x-back::button>

                  <x-back::button :ghost="true" icon="fas fa-copy" on-click="duplicatePattern(pattern)"
                    size="xs">{{ tenant_trans('tab_product.text_018') }}</x-back::button>

                  <x-back::button :danger="true" :ghost="true" icon="fas fa-trash"
                    on-click="confirmDeletePattern(pattern)"
                    size="xs">{{ tenant_trans('tab_product.delete') }}</x-back::button>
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
      <h2 class="text-xl font-semibold text-gray-900">{{ tenant_trans('tab_product.text_020') }}</h2>
      <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-1 text-sm">
        {{ tenant_trans('tab_product.text_021') }}
      </p>
    </header>

    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
      <div class="flex flex-col">
        <label
          class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium">{{ tenant_trans('tab_product.text_022') }}(取込)</label>
        <select
          class="focus:{{ $border['500'] ?? 'border-emerald-500' }} {{ $ring['200'] ?? 'focus:ring-emerald-200' }} shadow-xs focus:outline-hidden block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm focus:ring-2"
          x-model="form.import_pattern_id">
          <option value="">{{ tenant_trans('tab_product.text_023') }}</option>
          <template :key="t.idx" x-for="t in availablePatterns">
            <option :value="t.idx" x-text="t.name"></option>
          </template>
        </select>
        <template x-if="formErrors.import_pattern_id">
          <p class="mt-1 text-xs text-red-600" x-text="formErrors.import_pattern_id"></p>
        </template>
      </div>

      <div class="flex flex-col">
        <label
          class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium">{{ tenant_trans('tab_product.text_022') }}(出力)</label>
        <select
          class="focus:{{ $border['500'] ?? 'border-emerald-500' }} {{ $ring['200'] ?? 'focus:ring-emerald-200' }} shadow-xs focus:outline-hidden block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm focus:ring-2"
          x-model="form.export_pattern_id">
          <option value="">{{ tenant_trans('tab_product.text_023') }}</option>
          <template :key="t.idx" x-for="t in availablePatterns">
            <option :value="t.idx" x-text="t.name"></option>
          </template>
        </select>
        <template x-if="formErrors.export_pattern_id">
          <p class="mt-1 text-xs text-red-600" x-text="formErrors.export_pattern_id"></p>
        </template>
      </div>
    </div>

    <div class="mt-4 flex justify-end">
      <x-back::button :color="true" icon="fas fa-save"
        loadingText="{{ tenant_trans('tab_product.loading_saving') }}"
        on-click="updatePattern()">{{ tenant_trans('tab_product.update') }}</x-back::button>
    </div>
  </section>

  {{-- =========================
 5) インポートパターン Add/Edit モーダル
 ========================== --}}
  <template x-teleport="body">
    <div @click.self="closePatternModal()" @keydown.escape.window="closePatternModal()"
      aria-labelledby="product-pattern-title" aria-modal="true"
      class="z-9999 fixed inset-0 flex items-center justify-center bg-black/40 px-3 pb-8 pt-20 sm:px-6 lg:pl-64 lg:pr-10"
      role="dialog" tabindex="-1" x-cloak x-show="isPatternModalOpen"
      x-transition:enter-end="opacity-100 translate-y-0 translate-x-0"
      x-transition:enter-start="opacity-0 translate-y-2 md:translate-y-0 md:translate-x-4"
      x-transition:enter="duration-200 ease-out"
      x-transition:leave-end="opacity-0 translate-y-2 md:translate-y-0 md:translate-x-4"
      x-transition:leave-start="opacity-100 translate-y-0 translate-x-0" x-transition:leave="duration-150 ease-in"
      x-trap.noscroll="isPatternModalOpen">

      <div
        class="{{ $surface['card'] ?? 'bg-white' }} relative flex max-h-[90vh] w-[90vw] max-w-5xl flex-col overflow-hidden rounded-2xl border border-gray-200 shadow-2xl transition-all will-change-transform">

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
              <h2 class="text-base font-semibold text-gray-900" id="product-pattern-title"
                x-text="patternForm.id ? '{{ tenant_trans('tab_product.pattern_edit_title') }}' : '{{ tenant_trans('tab_product.pattern_create_title') }}'">
              </h2>
              <p class="{{ $neutral['textMuted'] ?? 'text-gray-500' }} text-xs">商品インポートパターンに関する情報を入力してください。</p>
            </div>
          </div>
          <x-back::button :on-click="'closePatternModal()'" :tone="'neutral'"
            aria-label="{{ tenant_trans('product_main_categories.close') }}"
            class="{{ $focusRing ?? 'focus-visible:ring-2 focus-visible:ring-offset-2' }} focus:outline-hidden h-9 w-9 shrink-0 rounded-lg p-0"
            type="button">
            <svg aria-hidden="true" class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24">
              <path
                d="M13.41 12l4.3-4.29a1 1 0 1 0-1.42-1.42L12 10.59 7.71 6.29a1 1 0 1 0-1.42 1.42L10.59 12l-4.3 4.29a1 1 0 1 0 1.42 1.42L12 13.41l4.29 4.3a1 1 0 0 0 1.42-1.42Z" />
            </svg>
          </x-back::button>
        </div>

        <!-- Scrollable body -->
        <div class="min-h-0 flex-1 overflow-y-auto p-4 text-sm lg:p-6" style="-webkit-overflow-scrolling: touch;">
          {{-- Meta --}}
          <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
              <label
                class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium">{{ tenant_trans('tab_product.text_024') }}<span
                  class="ml-0.5 text-red-500">*</span>
              </label>
              <input
                class="focus:{{ $border['500'] ?? 'border-emerald-500' }} {{ $ring['200'] ?? 'focus:ring-emerald-200' }} shadow-xs focus:outline-hidden block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:ring-2"
                placeholder="{{ tenant_trans('tab_product.text_069') }}" type="text"
                x-model="patternForm.pattern_id">
              <p class="mt-1 text-xs text-red-600" x-show="patternErrors.pattern_id"
                x-text="patternErrors.pattern_id"></p>
            </div>

            <div>
              <label
                class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium">{{ tenant_trans('tab_product.text_025') }}<span
                  class="ml-0.5 text-red-500">*</span>
              </label>
              <input
                class="focus:{{ $border['500'] ?? 'border-emerald-500' }} {{ $ring['200'] ?? 'focus:ring-emerald-200' }} shadow-xs focus:outline-hidden block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:ring-2"
                placeholder="{{ tenant_trans('tab_product.text_070') }}" type="text" x-model="patternForm.name">
              <p class="mt-1 text-xs text-red-600" x-show="patternErrors.name" x-text="patternErrors.name"></p>
            </div>

            <div>
              <label
                class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium">{{ tenant_trans('tab_product.text_026') }}</label>
              <input
                class="focus:{{ $border['500'] ?? 'border-emerald-500' }} {{ $ring['200'] ?? 'focus:ring-emerald-200' }} shadow-xs focus:outline-hidden block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:ring-2"
                placeholder="{{ tenant_trans('tab_product.text_071') }}" type="text" x-model="patternForm.sheet">
            </div>

            <div class="mt-3">
              <label
                class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium">{{ tenant_trans('tab_product.text_027') }}</label>
              <input @change="patternForm.sample_file = $refs.sampleFile.files[0]" accept=".xlsx,.xls"
                class="focus:{{ $border['500'] ?? 'border-emerald-500' }} {{ $ring['200'] ?? 'focus:ring-emerald-200' }} shadow-xs focus:outline-hidden block w-full rounded-lg border border-gray-300 px-3 py-2 text-sm file:mr-4 file:rounded-full file:border-0 file:bg-emerald-50 file:px-4 file:py-2 file:text-sm file:font-semibold file:text-emerald-700 hover:file:bg-emerald-100 focus:ring-2"
                type="file" x-ref="sampleFile" />
              <p class="mt-1 text-xs text-red-600" x-show="patternErrors.sample_file"
                x-text="patternErrors.sample_file"></p>
            </div>

            <div class="grid grid-cols-2 gap-2">
              <div>
                <label
                  class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium">{{ tenant_trans('tab_product.text_028') }}</label>
                <input
                  class="focus:{{ $border['500'] ?? 'border-emerald-500' }} {{ $ring['200'] ?? 'focus:ring-emerald-200' }} shadow-xs focus:outline-hidden block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:ring-2"
                  type="number" x-model="patternForm.start_row">
              </div>
              <div>
                <label
                  class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium">{{ tenant_trans('tab_product.text_029') }}</label>
                <input
                  class="focus:{{ $border['500'] ?? 'border-emerald-500' }} {{ $ring['200'] ?? 'focus:ring-emerald-200' }} shadow-xs focus:outline-hidden block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:ring-2"
                  type="number" x-model="patternForm.max_colnumber">
              </div>
            </div>

            <div>
              <label
                class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium">{{ tenant_trans('tab_product.text_030') }}</label>
              <input
                class="focus:{{ $border['500'] ?? 'border-emerald-500' }} {{ $ring['200'] ?? 'focus:ring-emerald-200' }} shadow-xs focus:outline-hidden block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:ring-2"
                placeholder="{{ tenant_trans('tab_product.text_072') }}" type="text"
                x-model="patternForm.header_rows">
            </div>
          </div>

          {{-- Column builder --}}
          <div class="mt-6 grid grid-cols-3 gap-6">
            <!-- =======================
 左：パレット
 ======================= -->
            <div class="col-span-1">
              <h4 class="mb-2 text-sm font-semibold text-gray-900">{{ tenant_trans('tab_product.text_031') }}</h4>
              <div class="flex flex-col gap-2 text-xs">
                <button @click="addAllProductCols()"
                  class="w-full rounded-md border border-dashed border-emerald-400 px-3 py-2 text-left hover:bg-emerald-50"
                  type="button">
                  <i class="fas fa-magic mr-2"></i>{{ tenant_trans('tab_product.text_032') }}</button>

                <div class="my-2 border-t border-dashed border-gray-300"></div>

                {{-- ★★ 基本情報系 ★★ --}}
                <button @click="addSimpleCol('import_key','No','required|numeric')"
                  class="w-full rounded-md border border-dashed border-gray-300 px-3 py-2 text-left hover:bg-gray-50"
                  type="button">
                  <i class="fas fa-plus mr-2"></i>No (import_key)
                </button>

                <button @click="addSimpleCol('product_name','商品名','required|string')"
                  class="w-full rounded-md border border-dashed border-gray-300 px-3 py-2 text-left hover:bg-gray-50"
                  type="button">
                  <i class="fas fa-plus mr-2"></i>{{ tenant_trans('tab_product.text_033') }}</button>

                <button @click="addSimpleCol('import_size','サイズ','nullable|string')"
                  class="w-full rounded-md border border-dashed border-gray-300 px-3 py-2 text-left hover:bg-gray-50"
                  type="button">
                  <i class="fas fa-plus mr-2"></i>{{ tenant_trans('tab_product.text_034') }}</button>

                <button @click="addSimpleCol('inventory','在庫数','required|numeric')"
                  class="w-full rounded-md border border-dashed border-gray-300 px-3 py-2 text-left hover:bg-gray-50"
                  type="button">
                  <i class="fas fa-plus mr-2"></i>{{ tenant_trans('tab_product.text_035') }}</button>

                <button @click="addSimpleCol('safety_inventory','安全在庫数','required|integer')"
                  class="w-full rounded-md border border-dashed border-gray-300 px-3 py-2 text-left hover:bg-gray-50"
                  type="button">
                  <i class="fas fa-plus mr-2"></i>{{ tenant_trans('tab_product.text_036') }}</button>

                <button @click="addSimpleCol('product_cd','商品コード','required|string')"
                  class="w-full rounded-md border border-dashed border-gray-300 px-3 py-2 text-left hover:bg-gray-50"
                  type="button">
                  <i class="fas fa-plus mr-2"></i>{{ tenant_trans('tab_product.text_037') }}</button>

                <button @click="addSimpleCol('material','材質','nullable|string')"
                  class="w-full rounded-md border border-dashed border-gray-300 px-3 py-2 text-left hover:bg-gray-50"
                  type="button">
                  <i class="fas fa-plus mr-2"></i>{{ tenant_trans('tab_product.text_038') }}</button>

                <button @click="addSimpleCol('lots','ロット数','required|integer')"
                  class="w-full rounded-md border border-dashed border-gray-300 px-3 py-2 text-left hover:bg-gray-50"
                  type="button">
                  <i class="fas fa-plus mr-2"></i>{{ tenant_trans('tab_product.text_039') }}</button>

                <button @click="addSimpleCol('shipping_days','発送日数','nullable|numeric')"
                  class="w-full rounded-md border border-dashed border-gray-300 px-3 py-2 text-left hover:bg-gray-50"
                  type="button">
                  <i class="fas fa-plus mr-2"></i>{{ tenant_trans('tab_product.text_040') }}</button>

                <button @click="addSimpleCol('description','商品説明','nullable|string')"
                  class="w-full rounded-md border border-dashed border-gray-300 px-3 py-2 text-left hover:bg-gray-50"
                  type="button">
                  <i class="fas fa-plus mr-2"></i>{{ tenant_trans('tab_product.text_043') }}</button>

                <button @click="addSimpleCol('note','備考','nullable|string')"
                  class="w-full rounded-md border border-dashed border-gray-300 px-3 py-2 text-left hover:bg-gray-50"
                  type="button">
                  <i class="fas fa-plus mr-2"></i>{{ tenant_trans('tab_product.text_044') }}</button>

                {{-- ★★ 請求設定系 ★★ --}}
                <button @click="addSimpleCol('billing_closing_day[0]','締日','nullable|integer')"
                  class="w-full rounded-md border border-dashed border-gray-300 px-3 py-2 text-left hover:bg-gray-50"
                  type="button">
                  <i class="fas fa-plus mr-2"></i>締日</button>

                <button @click="addSimpleCol('billing_rule_month_offset[0]','請求月(0=当月,1=翌月)','nullable|integer')"
                  class="w-full rounded-md border border-dashed border-gray-300 px-3 py-2 text-left hover:bg-gray-50"
                  type="button">
                  <i class="fas fa-plus mr-2"></i>請求月(0=当月,1=翌月)</button>

                <button @click="addSimpleCol('billing_rule_day[0]','請求日(1-31,99=月末)','nullable|integer')"
                  class="w-full rounded-md border border-dashed border-gray-300 px-3 py-2 text-left hover:bg-gray-50"
                  type="button">
                  <i class="fas fa-plus mr-2"></i>請求日(1-31,99=月末)</button>

                <button
                  @click="addSimpleCol('rental_lead_time','{{ tenant_trans('lang.table_rental_lead_time') }}','nullable|string|json_exists:lead_time_rules,name')"
                  class="w-full rounded-md border border-dashed border-gray-300 px-3 py-2 text-left hover:bg-gray-50"
                  type="button">
                  <i class="fas fa-plus mr-2"></i>{{ tenant_trans('lang.table_rental_lead_time') }}</button>

                {{-- ★★ マスタ系 (専用 helper あり) ★★ --}}
                <button @click="addSupplierCol()"
                  class="w-full rounded-md border border-dashed border-gray-300 px-3 py-2 text-left hover:bg-gray-50"
                  type="button">
                  <i class="fas fa-plus mr-2"></i>{{ tenant_trans('tab_product.text_045') }}</button>

                <button @click="addCategoryCol()"
                  class="w-full rounded-md border border-dashed border-gray-300 px-3 py-2 text-left hover:bg-gray-50"
                  type="button">
                  <i class="fas fa-plus mr-2"></i>{{ tenant_trans('tab_product.text_046') }}</button>

                <button @click="addStoreGroupCols(1)"
                  class="w-full rounded-md border border-dashed border-gray-300 px-3 py-2 text-left hover:bg-gray-50"
                  type="button">
                  <i class="fas fa-plus mr-2"></i>{{ tenant_trans('tab_product.text_047') }}</button>

                <button @click="addSupplierStoreGroupCols(1)"
                  class="w-full rounded-md border border-dashed border-gray-300 px-3 py-2 text-left hover:bg-gray-50"
                  type="button">
                  <i
                    class="fas fa-plus mr-2"></i>{{ tenant_trans('lang.supplier_store_group_label') !== 'lang.supplier_store_group_label' ? tenant_trans('lang.supplier_store_group_label') : 'サプライヤーストアグループ' }}</button>

                <button @click="addDeptCols(1)"
                  class="w-full rounded-md border border-dashed border-gray-300 px-3 py-2 text-left hover:bg-gray-50"
                  type="button">
                  <i class="fas fa-plus mr-2"></i>{{ tenant_trans('tab_product.text_048') }}</button>

                <button @click="addPaperCols(1)"
                  class="w-full rounded-md border border-dashed border-gray-300 px-3 py-2 text-left hover:bg-gray-50"
                  type="button">
                  <i class="fas fa-plus mr-2"></i>{{ tenant_trans('tab_product.text_049') }}</button>

                <button
                  @click="addSimpleCol(
                    'product_status',
                    '注文受付状態',
                    'bail|required|string|exists:product_status,product_status,del_flag,0'
                  )"
                  class="w-full rounded-md border border-dashed border-gray-300 px-3 py-2 text-left hover:bg-gray-50"
                  type="button">
                  <i class="fas fa-plus mr-2"></i>{{ tenant_trans('tab_product.text_050') }}</button>

                {{-- ★★ 価格・画像・フリー・DLファイル系 ★★ --}}
                <button @click="addPriceMaxDayPair()"
                  class="w-full rounded-md border border-dashed border-gray-300 px-3 py-2 text-left hover:bg-gray-50"
                  type="button">
                  <i class="fas fa-plus mr-2"></i>{{ tenant_trans('tab_product.text_051') }}</button>

                <button @click="addImageCol()"
                  class="w-full rounded-md border border-dashed border-gray-300 px-3 py-2 text-left hover:bg-gray-50"
                  type="button">
                  <i class="fas fa-plus mr-2"></i>{{ tenant_trans('tab_product.text_052') }}</button>

                <button
                  @click="addSimpleCol(
                    'dl_file',
                    'ダウンロードファイル',
                    'nullable|string|ends_with:.pdf,.PDF,.zip,.ZIP,.txt,.TXT,.csv,.CSV,.tsv,.TSV,.gif,.GIF,.jpg,.JPG,.jpeg,.JPEG,.png,.PNG,.xlsx,.XLSX,.xlsm,.XLSM,.xls,.XLS,.doc,.DOC,.docx,.DOCX,.ppt,.PPT,.pptx,.PPTX'
                  )"
                  class="w-full rounded-md border border-dashed border-gray-300 px-3 py-2 text-left hover:bg-gray-50"
                  type="button">
                  <i class="fas fa-plus mr-2"></i>{{ tenant_trans('tab_product.text_053') }}</button>

                <button @click="addFreeItemCol()"
                  class="w-full rounded-md border border-dashed border-gray-300 px-3 py-2 text-left hover:bg-gray-50"
                  type="button">
                  <i class="fas fa-plus mr-2"></i>{{ tenant_trans('tab_product.text_054') }}</button>

                <button @click="addFujiSizeItemPair()"
                  class="w-full rounded-md border border-dashed border-emerald-300 bg-emerald-50/30 px-3 py-2 text-left hover:bg-emerald-50"
                  type="button" x-show="window.tenant?.tenant_name === 'fuji'">
                  <i class="fas fa-plus mr-2 text-emerald-600"></i>Fuji: Size & Supplier Code Pair
                </button>
              </div>
            </div>

            <!-- =======================
 右：列一覧テーブル
 ======================= -->
            <div class="col-span-2">
              <h4 class="mb-2 text-sm font-semibold text-gray-900">{{ tenant_trans('tab_product.text_055') }}</h4>
              <div class="max-h-[70vh] overflow-y-auto rounded-md border border-gray-200 bg-white">
                <table class="min-w-full table-fixed text-xs">
                  <thead class="bg-gray-50 text-[11px]">
                    <tr>
                      <th class="px-2 py-1 text-left">#</th>
                      <th class="px-2 py-1 text-left">name</th>
                      <th class="px-2 py-1 text-left">jp_name</th>
                      <th class="px-2 py-1 text-left">validation</th>
                      <th class="px-2 py-1 text-left">kind</th>
                      <th class="px-2 py-1 text-right">{{ tenant_trans('tab_product.text_056') }}</th>
                    </tr>
                  </thead>

                  <tbody>
                    <!-- 0件メッセージ -->
                    <template x-if="!(patternForm && Array.isArray(patternForm.cols) && patternForm.cols.length)">
                      <tr>
                        <td class="px-2 py-4 text-center text-gray-400" colspan="6">
                          {{ tenant_trans('tab_product.text_057') }}</td>
                      </tr>
                    </template>

                    <!-- 列一覧 -->
                    <template :key="col.uid"
                      x-for="(col, idx) in (patternForm && Array.isArray(patternForm.cols) ? patternForm.cols : [])">
                      {{-- 1行目: 基本情報 --}}
                      <tr @dragend="patternDragEnd()" @dragover.prevent="patternDragOver(idx)"
                        @dragstart="patternDragStart($event, idx)" class="border-t border-gray-100 hover:bg-gray-50"
                        draggable="true">
                        <td class="px-2 py-1 align-top text-gray-500">
                          <span class="cursor-move"><i class="fas fa-grip-vertical"></i></span>
                          <span class="ml-1" x-text="idx + 1"></span>
                        </td>

                        <td class="px-2 py-1 align-top">
                          <input class="w-full rounded-sm border border-gray-200 px-1 py-0.5" type="text"
                            x-model="col.name">
                        </td>

                        <td class="px-2 py-1 align-top">
                          <input class="w-full rounded-sm border border-gray-200 px-1 py-0.5" type="text"
                            x-model="col.jp_name">
                        </td>

                        <td class="px-2 py-1 align-top">
                          <textarea
                            class="min-h-10 w-full whitespace-pre-wrap rounded-sm border border-gray-200 px-1 py-0.5 text-[11px] leading-snug"
                            rows="3" x-model="col.validation"></textarea>
                        </td>

                        <td class="px-2 py-1 align-top">
                          <select class="w-full rounded-sm border border-gray-200 px-1 py-0.5" x-model="col.kind">
                            <option value="simple">simple</option>
                            <option value="supplier">supplier</option>
                            <option value="category">category</option>
                            <option value="store_group">store_group</option>
                            <option value="supplier_store_group">supplier_store_group</option>
                            <option value="dept">dept</option>
                            <option value="paper">paper</option>
                            <option value="price_type">price_type</option>
                            <option value="price">price</option>
                            <option value="max_day">max_day</option>
                            <option value="image">image</option>
                            <option value="free">free</option>
                            <option value="dl_file">dl_file</option>
                          </select>
                        </td>

                        <td class="px-2 py-1 text-right align-top">
                          <button
                            @click="
 col.extra_sheet_from_modal = col.extra_sheet_from_modal || {
 class: '',
 class_key: '',
 title: '',
 header_row: 1,
 show_db_hints: true,
 }
 "
                            class="mb-1 block text-xs text-indigo-500 hover:text-indigo-700" type="button">
                            <i class="fas fa-table mr-1"></i>{{ tenant_trans('tab_product.text_058') }}</button>

                          <button @click="removePatternCol(idx)" class="text-xs text-red-500 hover:text-red-700"
                            type="button">
                            <i class="fas fa-trash"></i>
                          </button>
                        </td>
                      </tr>

                      {{-- 2行目: Extra Sheet from Modal --}}
                      <tr class="border-t border-gray-100 bg-gray-50" x-show="col.extra_sheet_from_modal">
                        <td class="px-2 py-2 text-right align-top text-xs text-gray-500">
                          Extra
                        </td>
                        <td class="px-2 py-2" colspan="5">
                          <div class="grid grid-cols-1 gap-2 text-xs md:grid-cols-4">
                            {{-- マスタクラス --}}
                            <div>
                              <label
                                class="mb-1 block text-[11px] text-gray-700">{{ tenant_trans('tab_product.text_059') }}</label>
                              <select
                                class="focus:outline-hidden w-full rounded-sm border border-gray-300 px-2 py-1.5 text-xs focus:border-indigo-500 focus:ring-1 focus:ring-indigo-200"
                                x-model="col.extra_sheet_from_modal.class_key">
                                <option value="">{{ tenant_trans('tab_product.text_060') }}</option>
                                <template :key="key"
                                  x-for="[key, fqcn] in Object.entries(classOptions || {})">
                                  <option :value="key"
                                    x-text="key + ' (' + fqcn.split('\\\\').slice(-1)[0] + ')'">
                                  </option>
                                </template>
                              </select>
                            </div>

                            {{-- シート名 --}}
                            <div>
                              <label
                                class="mb-1 block text-[11px] text-gray-700">{{ tenant_trans('tab_product.text_061') }}</label>
                              <input
                                class="focus:outline-hidden w-full rounded-sm border border-gray-300 px-2 py-1.5 text-xs focus:border-indigo-500 focus:ring-1 focus:ring-indigo-200"
                                placeholder="{{ tenant_trans('tab_product.text_073') }}" type="text"
                                x-model="col.extra_sheet_from_modal.title">
                            </div>

                            {{-- ヘッダー行 --}}
                            <div>
                              <label
                                class="mb-1 block text-[11px] text-gray-700">{{ tenant_trans('tab_product.text_062') }}</label>
                              <input
                                class="focus:outline-hidden w-full rounded-sm border border-gray-300 px-2 py-1.5 text-xs focus:border-indigo-500 focus:ring-1 focus:ring-indigo-200"
                                min="1" type="number" x-model="col.extra_sheet_from_modal.header_row">
                            </div>

                            {{-- DBヒント --}}
                            <div class="flex items-center md:items-end">
                              <label class="inline-flex items-center text-[11px] text-gray-700">
                                <input class="mr-2 rounded-sm border-gray-300 text-indigo-600 focus:ring-indigo-500"
                                  type="checkbox"
                                  x-model="col.extra_sheet_from_modal.show_db_hints">{{ tenant_trans('tab_product.text_063') }}</label>
                              <button @click="col.extra_sheet_from_modal = null"
                                class="ml-3 text-[11px] text-red-500 hover:text-red-700"
                                type="button">{{ tenant_trans('tab_product.text_064') }}</button>
                            </div>
                          </div>
                        </td>
                      </tr>
                    </template>
                  </tbody>
                </table>
              </div>
            </div>
          </div>

          {{-- errors --}}
          <template x-if="Object.keys(patternErrors).length">
            <div class="mt-4 rounded-sm border border-red-200 bg-red-50 p-3 text-xs text-red-700">
              <ul class="list-inside list-disc space-y-1">
                <template :key="key" x-for="(msg, key) in patternErrors">
                  <li x-text="msg"></li>
                </template>
              </ul>
            </div>
          </template>

          <!-- Footer -->
          <div
            class="{{ $neutral['border'] ?? 'border-gray-200' }} flex shrink-0 items-center justify-end gap-3 border-t bg-white px-5 py-4">
            <x-back::button :on-click="'closePatternModal()'" :tone="'neutral'"
              class="{{ $focusRing ?? 'focus-visible:ring-2 focus-visible:ring-offset-2' }} focus:outline-hidden"
              type="button">
              {{ tenant_trans('tab_product.cancel') }}
            </x-back::button>
            <x-back::button :color="true" :loading="'isPatternSaving'" icon="fas fa-save"
              loadingText="{{ tenant_trans('tab_product.loading_saving') }}" on-click="saveNewPattern()">
              {{ tenant_trans('tab_product.save') }}
            </x-back::button>
          </div>
        </div>
      </div>
    </div>
  </template>
</div>
