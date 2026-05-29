<!-- Tab: 定番発注定義 (refined, theme + x-back:: components) -->
@php
  // theme-safe fallbacks
  $theme = $theme ?? [];
  $bg = $bg ?? ($theme['bg'] ?? []);
  $bg500 = $bg['500'] ?? 'bg-indigo-500';
@endphp
<div class="space-y-8" data-tab="orders_product" x-cloak x-show="currentTab === 'orders_product'">

  <!-- CARD: Order項目定義 -->
  <section
    class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs rounded-xl border border-gray-200 p-6 transition-shadow hover:shadow-md">
    <header class="mb-5">
      <h2 class="text-xl font-semibold text-gray-900">{{ tenant_trans('order_product.text_001') }}</h2>
      <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-1 text-sm">{{ tenant_trans('order_product.text_002') }}
      </p>
    </header>

    <div class="{{ $neutral['border'] ?? 'border-gray-200' }} rounded-lg border">
      <!-- sticky subheader -->
      <div
        class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['panel'] ?? 'bg-white/90' }} {{ $neutral['textMuted'] ?? 'text-gray-500' }} sticky top-0 z-[1] grid grid-cols-12 gap-2 border-b px-4 py-2 text-xs font-medium">
        <div class="col-span-2">Key</div>
        <div class="col-span-4">{{ '日本語' }}</div>
        <div class="col-span-4">{{ 'English' }}</div>
        <div class="col-span-2 text-right md:text-center">{{ tenant_trans('order_product.display') }}</div>
      </div>

      <div class="max-h-96 space-y-2 overflow-y-auto p-4">
        <template :key="key" x-for="[key, label] in Object.entries(availableOrder)">
          <div
            class="hover:{{ $surface['hover'] ?? 'bg-gray-50' }} grid grid-cols-12 items-center gap-2 rounded-lg p-2">
            <!-- Key -->
            <span class="col-span-2 truncate text-sm font-medium text-gray-700" x-text="key"></span>

            <!-- Japanese Label -->
            <div class="col-span-4">
              <x-back::input placeholder="{{ tenant_trans('order_product.text_010') }}"
                x-model="availableOrder[key].ja" />
            </div>

            <!-- English Label -->
            <div class="col-span-4">
              <x-back::input placeholder="English label" x-model="availableOrder[key].en" />
            </div>

            <!-- Visibility Toggle -->
            <div class="col-span-2 flex items-center justify-end md:justify-center">
              <label class="relative inline-flex cursor-pointer items-center">
                <input class="peer sr-only" type="checkbox" x-model="availableOrderVisibility[key]" />
                <span
                  class="{{ $neutral['textMuted'] ?? 'text-gray-500' }} mr-2 hidden text-xs sm:inline">{{ tenant_trans('order_product.hide') }}</span>
                <div
                  class="peer-checked:{{ $bg500 }} relative h-5 w-10 rounded-full bg-gray-300 transition after:absolute after:h-4 after:w-4 after:translate-x-0 after:rounded-full after:bg-white after:shadow after:transition peer-checked:after:translate-x-5">
                </div>
                <span
                  class="ml-2 hidden text-xs text-gray-700 sm:inline">{{ tenant_trans('order_product.display') }}</span>
              </label>
            </div>
          </div>
        </template>
      </div>
    </div>

    <!-- Actions -->
    <div class="mt-4 flex justify-end">
      <x-back::button :color="true" icon="fas fa-save" loadingText="保存中…"
        on-click="updateDefines('order_product', availableOrder, availableOrderVisibility)">
        {{ tenant_trans('lang.update') }}
      </x-back::button>
    </div>
  </section>

  <!-- CARD: Order Product Customized項目定義 -->
  <section
    class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs rounded-xl border border-gray-200 p-6 transition-shadow hover:shadow-md">
    <header class="mb-5">
      <h2 class="text-xl font-semibold text-gray-900">{{ tenant_trans('order_product.text_005') }}</h2>
      <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-1 text-sm">
        {{ tenant_trans('order_product.text_006') }}</p>
    </header>

    <div class="{{ $neutral['border'] ?? 'border-gray-200' }} rounded-lg border">
      <!-- sticky subheader -->
      <div
        class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['panel'] ?? 'bg-white/90' }} {{ $neutral['textMuted'] ?? 'text-gray-500' }} sticky top-0 z-[1] grid grid-cols-12 gap-2 border-b px-4 py-2 text-xs font-medium">
        <div class="col-span-2">Key</div>
        <div class="col-span-4">{{ '日本語' }}</div>
        <div class="col-span-4">{{ 'English' }}</div>
        <div class="col-span-2 text-right md:text-center">{{ tenant_trans('order_product.display') }}</div>
      </div>

      <div class="max-h-96 space-y-2 overflow-y-auto p-4">
        <template :key="key" x-for="[key, label] in Object.entries(availableOrderCustomized)">
          <div
            class="hover:{{ $surface['hover'] ?? 'bg-gray-50' }} grid grid-cols-12 items-center gap-2 rounded-lg p-2">
            <!-- Key -->
            <span class="col-span-2 truncate text-sm font-medium text-gray-700" x-text="key"></span>

            <!-- Japanese Label -->
            <div class="col-span-4">
              <x-back::input placeholder="{{ tenant_trans('order_product.text_011') }}"
                x-model="availableOrderCustomized[key].ja" />
            </div>

            <!-- English Label -->
            <div class="col-span-4">
              <x-back::input placeholder="English label" x-model="availableOrderCustomized[key].en" />
            </div>

            <!-- Visibility Toggle -->
            <div class="col-span-2 flex items-center justify-end md:justify-center">
              <label class="relative inline-flex cursor-pointer items-center">
                <input class="peer sr-only" type="checkbox" x-model="availableOrderCustomizedVisibility[key]" />
                <span
                  class="{{ $neutral['textMuted'] ?? 'text-gray-500' }} mr-2 hidden text-xs sm:inline">{{ tenant_trans('order_product.hide') }}</span>
                <div
                  class="peer-checked:{{ $bg500 }} relative h-5 w-10 rounded-full bg-gray-300 transition after:absolute after:h-4 after:w-4 after:translate-x-0 after:rounded-full after:bg-white after:shadow after:transition peer-checked:after:translate-x-5">
                </div>
                <span
                  class="ml-2 hidden text-xs text-gray-700 sm:inline">{{ tenant_trans('order_product.display') }}</span>
              </label>
            </div>
          </div>
        </template>
      </div>
    </div>

    <!-- Actions -->
    <div class="mt-4 flex justify-end">
      <x-back::button :color="true" icon="fas fa-save" loadingText="保存中…"
        on-click="updateDefines('order_product_customized', availableOrderCustomized, availableOrderCustomizedVisibility)">
        {{ tenant_trans('lang.update') }}
      </x-back::button>
    </div>
  </section>

  <!-- CARD: 発注詳細商品リストテーブル定義 -->
  <section
    class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs rounded-xl border border-gray-200 p-6 transition-shadow hover:shadow-md">
    <header class="mb-5">
      <h2 class="text-xl font-semibold text-gray-900">{{ tenant_trans('order_product.text_007') }}</h2>
      <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-1 text-sm">
        {{ tenant_trans('order_product.text_008') }}</p>
    </header>

    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
      <div class="flex flex-col">
        <x-back::select-multi-sortable error="formErrors.order_product_table_list"
          label="{{ tenant_trans('order_product.text_012') }}" model="form.order_product_table_list"
          optionsVariable="orderProductTableList" />
      </div>
    </div>

    <div class="mt-4 flex justify-end">
      <x-back::button :color="true" icon="fas fa-save" loadingText="保存中…"
        on-click="updateStatusWithSelection()">{{ tenant_trans('order_product.update') }}</x-back::button>
    </div>
  </section>

</div>
