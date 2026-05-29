{{-- Uses theme palette & components: $neutral, $surface, $bg, $text, $focusRing200, $focusBorder500, etc. --}}
<!-- Carts Tab (both sections wrapped once) -->
<div class="space-y-8" data-tab="carts" x-cloak x-show="currentTab === 'carts'">

  <!-- SECTION 1: 定番商品発注カート定義 -->
  <section
    class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs rounded-xl border border-gray-200 p-6 transition-shadow hover:shadow-md">
    <header class="mb-5">
      <h2 class="text-xl font-semibold text-gray-900">{{ tenant_trans('lang.defined_carts') }}</h2>
      <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-1 text-sm">{{ tenant_trans('cart.text_010') }}</p>
    </header>

    <div class="{{ $neutral['border'] ?? 'border-gray-200' }} rounded-lg border">
      <!-- Sticky mini header -->
      <div
        class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['panel'] ?? 'bg-white/90' }} {{ $neutral['textMuted'] ?? 'text-gray-500' }} sticky top-0 z-[1] grid grid-cols-12 gap-2 border-b px-4 py-2 text-xs font-medium">
        <div class="col-span-3 md:col-span-2">Key</div>
        <div class="col-span-7 md:col-span-8">Label (JP / EN)</div>
        <div class="col-span-2 text-right md:text-center">{{ tenant_trans('cart.display') }}</div>
      </div>

      <!-- Scroll body -->
      <div class="max-h-96 space-y-2 overflow-y-auto p-4">
        <template :key="key" x-for="[key, label] in Object.entries(availableCart)">
          <div
            class="hover:{{ $surface['hover'] ?? 'bg-gray-50' }} grid grid-cols-12 items-center gap-2 rounded-lg p-2">
            <!-- Key -->
            <span class="col-span-3 truncate text-sm font-medium text-gray-700 md:col-span-2" x-text="key"></span>

            <!-- Editable labels (JP / EN) -->
            <div class="col-span-7 grid grid-cols-1 gap-2 md:col-span-8 md:grid-cols-2">
              <x-back::input placeholder="日本語" x-model="availableCart[key].ja" />
              <x-back::input placeholder="English" x-model="availableCart[key].en" />
            </div>

            <!-- Visible toggle -->
            <div class="col-span-2 flex items-center justify-end md:justify-center">
              <label class="relative inline-flex cursor-pointer items-center">
                <input class="peer sr-only" type="checkbox" x-model="availableCartVisibility[key]" />
                <span
                  class="{{ $neutral['textMuted'] ?? 'text-gray-500' }} mr-2 hidden text-xs sm:inline">{{ tenant_trans('cart.hide') }}</span>
                <div
                  class="{{ 'peer-checked:' . ($bg['500'] ?? 'bg-indigo-500') }} relative h-5 w-10 rounded-full bg-gray-300 transition after:absolute after:left-0.5 after:top-0.5 after:h-4 after:w-4 after:rounded-full after:bg-white after:shadow after:transition peer-checked:after:translate-x-5">
                </div>
                <span class="ml-2 hidden text-xs text-gray-700 sm:inline">{{ tenant_trans('cart.display') }}</span>
              </label>
            </div>
          </div>
        </template>
      </div>
    </div>

    <!-- Actions -->
    <div class="mt-4 flex justify-end">
      <x-back::button :color="true" icon="fas fa-save" loadingText="保存中…"
        on-click="updateDefines('cart', availableCart, availableCartVisibility)">
        {{ tenant_trans('lang.update') }}
      </x-back::button>
    </div>
  </section>

  <!-- SECTION 2: Category Formulas -->
  <section
    class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs rounded-xl border border-gray-200 p-6 transition-shadow hover:shadow-md">
    <header class="mb-5">
      <h2 class="text-xl font-semibold text-gray-900">{{ tenant_trans('cart.text_013') }}</h2>
      <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-1 text-sm">{{ tenant_trans('cart.text_014') }}</p>
    </header>

    <!-- Select + Note -->
    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
      <div class="max-w-md">
        {{-- Category selector --}}
        <x-back::select id="categorySelect" label="{{ tenant_trans('cart.category') }}">
          <option disabled selected value="">{{ tenant_trans('lang.none_selected') }}</option>
          <template :key="categoryId" x-for="(categoryName, categoryId) in categories">
            <option :value="Number(categoryId)" x-text="categoryName"></option>
          </template>
        </x-back::select>
        <p class="{{ $neutral['textMuted'] ?? 'text-gray-500' }} mt-1 text-xs">{{ tenant_trans('cart.text_015') }}</p>
      </div>

      <div class="rounded-sm border-l-4 border-yellow-400 bg-yellow-50 p-4 text-sm text-yellow-800">
        <strong class="font-semibold">注意:</strong>{{ tenant_trans('cart.text_016') }}<code
          class="font-mono">items</code>{{ tenant_trans('cart.text_017') }}
      </div>
    </div>

    <!-- Formulas -->
    <template x-if="selectedCategoryId && categoryFormulas['category_id_' + selectedCategoryId]">
      <div class="mt-4 max-w-3xl space-y-4">
        <template :key="key"
          x-for="(formula, key) in categoryFormulas['category_id_' + selectedCategoryId]">
          <div>
            <label :for="'formula-' + key" class="mb-1 block text-sm font-medium text-gray-700"
              x-text="(formulaLabels && formulaLabels[key]) || key"></label>

            <x-back::input class="font-mono" placeholder="{{ tenant_trans('cart.text_023') }}" type="text"
              x-bind:id="'formula-' + key" x-model="categoryFormulas['category_id_' + selectedCategoryId][key]" />
          </div>
        </template>
      </div>
    </template>
    <template x-if="!selectedCategoryId">
      <p class="{{ $neutral['textMuted'] ?? 'text-gray-500' }} mt-3 text-sm">{{ tenant_trans('cart.text_018') }}</p>
    </template>

    <!-- Actions -->
    <div class="mt-6 flex items-center justify-end gap-3">
      <x-back::button :color="true" icon="fas fa-save" loadingText="{{ tenant_trans('lang.update') }}…"
        on-click="updateCategoryFormulas(selectedCategoryId, categoryFormulas['category_id_' + selectedCategoryId])">{{ tenant_trans('cart.update') }}</x-back::button>

      {{-- Preview button using warning tone from theme --}}
      <x-back::button icon="fas fa-eye" on-click="showJson = !showJson; getDummyCartDataAndFormulas()" tone="warning"
        type="button" variant="solid">{{ tenant_trans('cart.text_020') }}</x-back::button>
    </div>

    <!-- JSON Viewers -->
    <div class="mx-auto mt-4 grid max-w-7xl grid-cols-1 gap-6 md:grid-cols-2" x-show="showJson" x-transition>
      <div>
        <h3 class="mb-2 font-semibold">Categories JSON</h3>
        <pre
          class="{{ $neutral['border'] ?? 'border-gray-300' }} {{ $surface['bgMuted'] ?? 'bg-gray-50' }} max-h-96 overflow-auto whitespace-pre-wrap rounded-sm border border-gray-200 p-4 text-xs"
          x-text="jsonCarts"></pre>
      </div>
      <div>
        <h3 class="mb-2 font-semibold">Category Formulas JSON</h3>
        <pre
          class="{{ $neutral['border'] ?? 'border-gray-300' }} {{ $surface['bgMuted'] ?? 'bg-gray-50' }} max-h-96 overflow-auto whitespace-pre-wrap rounded-sm border border-gray-200 p-4 text-xs"
          x-text="jsonCategoryFormulas"></pre>
      </div>
    </div>
  </section>

</div>
