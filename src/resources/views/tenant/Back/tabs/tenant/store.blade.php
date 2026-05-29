{{-- Uses shared theme palette from theme_vars.php + x-back:: components --}}
<div class="space-y-8" data-tab="stores" x-cloak x-show="currentTab === 'stores'">
  <section
    class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs rounded-xl border border-gray-200 p-6 transition-shadow hover:shadow-md">
    <header class="mb-5">
      <h2 class="text-xl font-semibold text-gray-900">{{ tenant_trans('lang.defined_stores') }}</h2>
      <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-1 text-sm">{{ tenant_trans('store.text_001') }}</p>
    </header>

    <div class="{{ $neutral['border'] ?? 'border-gray-200' }} rounded-lg border">
      <!-- Sticky mini header -->
      <div
        class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['panel'] ?? 'bg-white/90' }} {{ $neutral['textMuted'] ?? 'text-gray-500' }} sticky top-0 z-[1] grid grid-cols-12 gap-2 border-b px-4 py-2 text-xs font-medium">
        <div class="col-span-3 md:col-span-2">Key</div>
        <div class="col-span-7 md:col-span-8">Label (JP / EN)</div>
        <div class="col-span-2 text-right md:text-center">{{ tenant_trans('store.display') }}</div>
      </div>

      <!-- Scrollable body -->
      <div class="max-h-96 space-y-2 overflow-y-auto p-4">
        <template :key="key" x-for="[key, label] in Object.entries(availableStore || {})">
          <div
            class="hover:{{ $surface['hover'] ?? 'bg-gray-50' }} grid grid-cols-12 items-center gap-2 rounded-lg p-2">
            <!-- Key -->
            <span class="col-span-3 truncate text-sm font-medium text-gray-700 md:col-span-2" x-text="key"></span>

            <!-- Editable labels (JP / EN) -->
            <div class="col-span-7 grid grid-cols-1 gap-2 md:col-span-8 md:grid-cols-2">
              <x-back::input placeholder="日本語" x-model="availableStore[key].ja" />
              <x-back::input placeholder="English" x-model="availableStore[key].en" />
            </div>

            <!-- Visible toggle -->
            <div class="col-span-2 flex items-center justify-end md:justify-center">
              <label class="relative inline-flex cursor-pointer select-none items-center">
                <input class="peer sr-only" type="checkbox" x-model="availableStoreVisibility[key]" />
                <span
                  class="{{ $neutral['textMuted'] ?? 'text-gray-500' }} mr-2 hidden text-xs sm:inline">{{ tenant_trans('store.hide') }}</span>

                <span
                  class="peer-checked:{{ $bg['500'] ?? 'bg-indigo-500' }} relative inline-flex h-5 w-10 items-center rounded-full bg-gray-300 transition after:absolute after:left-0.5 after:top-0.5 after:h-4 after:w-4 after:rounded-full after:bg-white after:shadow after:transition peer-checked:after:translate-x-5"></span>

                <span class="ml-2 hidden text-xs text-gray-700 sm:inline">{{ tenant_trans('store.display') }}</span>
              </label>
            </div>
          </div>
        </template>
      </div>
    </div>

    <!-- Actions -->
    <div class="mt-4 flex justify-end">
      <x-back::button :color="true" icon="fas fa-save" loadingText="保存中…" on-click="updateStoreDefines()">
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
      <h2 class="text-xl font-semibold text-gray-900">{{ tenant_trans('store.text_004') }}</h2>
      <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-1 text-sm">{{ tenant_trans('store.text_005') }}</p>
    </header>

    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
      <div class="flex flex-col">
        <x-back::select-multi-sortable error="formErrors.store_table_list" label="{{ tenant_trans('store.text_008') }}"
          model="form.store_table_list" optionsVariable="storeTableList" />

      </div>
    </div>

    <div class="mt-4 flex justify-end">
      <x-back::button :color="true" icon="fas fa-save" loadingText="保存中…"
        on-click="updateStatusWithSelection()">{{ tenant_trans('store.update') }}</x-back::button>
    </div>
  </section>

  {{-- Optional debug
 <pre class="mt-2 rounded-sm {{ $surface['bgMuted'] ?? 'bg-gray-50' }} p-3 text-xs text-gray-700"
 x-text="JSON.stringify(availableStoreVisibility, null, 2)"></pre> --}}
</div>
