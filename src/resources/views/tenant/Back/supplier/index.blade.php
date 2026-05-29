@extends('tenant.Back.layouts.master')

@section('content')
  <div class="container mx-auto px-4 py-6" x-data="master_suppliers_index()">
    @include('tenant.Back.components.global_loading')
    <div class="space-y-6">
      <!-- Header -->
      <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
          <h1 class="{{ $text['900'] ?? 'text-gray-900' }} text-2xl font-semibold tracking-tight">
            {{ tenant_trans('lang.supplier_master') }}
          </h1>
          <p class="{{ $text['600'] ?? 'text-gray-600' }} mt-1 text-sm">
            {{ tenant_trans('lang.supplier_master_desc') }}
          </p>
        </div>
        @has_any_permission([\App\Enums\Permission::EDIT_SUPPLIER_MASTER])
          <x-back::button :color="true" icon="fas fa-plus" label="{{ tenant_trans('lang.new_registration') }}"
            on-click="isAddDialogOpen = true" />
        @endhas_any_permission
      </div>

      <!-- Filters (theme-aware card) -->
      <div
        class="{{ $rounded ?? 'rounded-md' }} {{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['panel'] ?? 'bg-white/90' }} shadow-xs border">
        <div class="p-6">
          <div class="mb-4 flex items-center justify-between">
            <h2 class="{{ $text['900'] ?? 'text-gray-900' }} text-lg font-semibold">
              {{ tenant_trans('lang.search_conditions') }}</h2>
            <div class="{{ $text['500'] ?? 'text-gray-500' }} text-xs">{{ tenant_trans('index.text_145') }}</div>
          </div>

          <div @keydown.window.enter="loadSuppliers(1)" @keydown.window.escape="searchKeyword=''"
            @keydown.window="
 if ($event.key === '/' && !['INPUT','TEXTAREA','SELECT'].includes($event.target.tagName)) {
 $event.preventDefault(); $refs.kw?.focus()
 }">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
              <div class="md:col-span-2">
                <label class="mb-1 block text-sm font-medium">{{ tenant_trans('lang.search_keyword') }}</label>

                {{-- theme-aware search input component --}}
                <x-back::search-input :rounded="$rounded ?? null"
                  class="{{ $neutral['border'] ?? 'border-gray-300' }} {{ $focusRing200 ?? 'focus:ring-indigo-200' }} {{ $focusBorder500 ?? 'focus:border-indigo-500' }}"
                  placeholder="{{ tenant_trans('index.text_146') }}" x-model="searchKeyword" x-ref="kw" />
              </div>

              <div
                class="mt-1 flex flex-col-reverse items-stretch gap-2 sm:flex-row sm:items-center sm:justify-end md:col-span-2">
                <x-back::button icon="fas fa-eraser" on-click="clear()"
                  type="button">{{ tenant_trans('index.clear') }}</x-back::button>
                <x-back::button :color="true" icon="fas fa-search" on-click="loadSuppliers(1)">
                  {{ tenant_trans('lang.search') }}
                </x-back::button>
              </div>
            </div>

            <!-- Active filter summary -->
            <div class="mt-3 flex flex-wrap gap-2 text-xs" x-show="searchKeyword" x-transition>
              <span class="{{ $text['500'] ?? 'text-gray-500' }}">適用フィルター:</span>
              <span
                class="{{ $neutral['border'] ?? 'border-gray-300' }} rounded-full border border-gray-200 px-2 py-0.5">
                キーワード: <strong x-text="searchKeyword"></strong>
              </span>
            </div>
          </div>
        </div>
      </div>

      <!-- Supplier list card (theme-aware) -->
      <div
        class="{{ $rounded ?? 'rounded-md' }} {{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['panel'] ?? 'bg-white/90' }} shadow-xs border">
        <div class="p-6">
          <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <h2 class="{{ $text['900'] ?? 'text-gray-900' }} text-lg font-semibold">
              {{ tenant_trans('lang.supplier_list') }}</h2>

            {{-- CSV アクションを使う場合はコメント解除 --}}
            {{-- <div class="flex items-center gap-2">
 <x-back::button icon="fas fa-file-upload" label="{{ tenant_trans('lang.csv_import') }}" on-click="isCsvImportOpen = true" />
 <x-back::button icon="fas fa-file-download" label="{{ tenant_trans('lang.csv_export') }}"
 loadingText="{{ tenant_trans('lang.csv_export_loading') }}"
 loading="csvExportLoading" on-click="downloadCsv" />
 </div> --}}
          </div>

          <!-- Metrics -->
          <div class="{{ $text['600'] ?? 'text-gray-600' }} mb-3 flex items-center justify-between text-sm">
            <div>
              <template x-if="loading"><span
                  class="{{ $text['400'] ?? 'text-gray-400' }} ml-1">{{ tenant_trans('index.text_076') }}</span></template>
            </div>
            <div class="{{ $text['500'] ?? 'text-gray-500' }} hidden md:block">{{ tenant_trans('index.text_077') }}
            </div>
          </div>

          <!-- Loading skeleton -->
          <template x-if="loading">
            <div class="space-y-2">
              <div class="{{ $rounded ?? 'rounded-md' }} h-10 animate-pulse bg-gray-100"></div>
              <div class="{{ $rounded ?? 'rounded-md' }} h-10 animate-pulse bg-gray-100"></div>
              <div class="{{ $rounded ?? 'rounded-md' }} h-10 animate-pulse bg-gray-100"></div>
            </div>
          </template>

          <!-- Empty state -->
          <template x-if="!loading && (!suppliers || suppliers.length === 0)">
            <div
              class="{{ $rounded ?? 'rounded-md' }} {{ $neutral['border'] ?? 'border-gray-300' }} flex flex-col items-center justify-center border border-dashed p-10 text-center">
              <svg class="{{ $text['400'] ?? 'text-gray-400' }} mb-3 h-8 w-8" fill="currentColor" viewBox="0 0 24 24">
                <path d="M12 7a5 5 0 100 10 5 5 0 000-10z" />
                <path
                  d="M19 7h-1.18A3 3 0 0015 5h-6a3 3 0 00-2.82 2H5a2 2 0 00-2 2v6a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2z" />
              </svg>
              <p class="{{ $text['700'] ?? 'text-gray-700' }} text-sm">{{ tenant_trans('lang.no_setting') }}</p>
            </div>
          </template>

          <!-- Table -->
          <div class="relative overflow-x-auto" x-show="!loading && suppliers && suppliers.length > 0">
            @php
              $columns = [
                  ['label' => tenant_trans('lang.col_id'), 'field' => 'supplier_id'],
                  ['label' => 'サプライヤー名', 'field' => 'supplier_name'],
                  ['label' => '区分', 'field' => 'category_display', 'width' => '120px'],
                  ['label' => '紐付け本部', 'field' => 'linked_honbu_display', 'width' => '220px'],
                  ['label' => 'キー', 'field' => 'supplier_key'],
                  ['label' => '備考', 'field' => 'note'],
              ];

              $rowActions = [];
              if (has_any_permission([\App\Enums\Permission::EDIT_SUPPLIER_MASTER])) {
                  $rowActions = [
                      [
                          'icon' => 'fas fa-pencil',
                          'class' =>
                              ($text['600'] ?? 'text-indigo-600') .
                              ' hover:' .
                              ($text['700'] ?? 'text-indigo-700') .
                              ' px-2 py-1',
                          'onClick' => 'openEdit(record.supplier_id)',
                      ],
                      [
                          'icon' => 'fas fa-trash',
                          'class' => 'text-red-500 hover:text-red-700 px-2 py-1',
                          'onClick' => 'deleteSupplier(record.supplier_id)',
                      ],
                  ];
              }
            @endphp

            <x-back::table :actions="$rowActions" :columns="$columns" :key="'supplier_id'" :loading="'loading'" :records="'suppliers'">
              <x-slot:caption>
                {{-- Left: totals / range --}}
                <div class="flex flex-wrap items-center gap-2">
                  <span
                    class="{{ $neutral['border'] ?? 'border-gray-200' }} inline-flex items-center gap-1 rounded-full border border-gray-200 px-2.5 py-1 text-gray-700">
                    <i class="fas fa-database"></i>
                    <span>{{ tenant_trans('index.text_078') }}</span>
                    <strong class="text-gray-900" x-text="totalCount?.toLocaleString()"></strong>
                  </span>

                  <span
                    class="{{ $neutral['border'] ?? 'border-gray-200' }} inline-flex items-center gap-1 rounded-full border border-gray-200 px-2.5 py-1 text-gray-700">
                    <i class="fas fa-list-ol"></i>
                    <span>{{ tenant_trans('index.display') }}</span>
                    <strong class="text-gray-900"
                      x-text="`${showingFrom?.toLocaleString()}–${showingTo?.toLocaleString()}`"></strong>
                    <span class="text-gray-500">/</span>
                    <span x-text="totalCount?.toLocaleString()"></span><span>{{ tenant_trans('index.text_080') }}</span>
                  </span>

                  <template x-if="searchKeyword">
                    <span
                      class="{{ $neutral['border'] ?? 'border-gray-200' }} inline-flex items-center gap-1 rounded-full border border-gray-200 px-2.5 py-1 text-gray-700">
                      <i class="fas fa-filter"></i>
                      <span>キーワード:</span>
                      <strong class="text-gray-900" x-text="searchKeyword"></strong>
                    </span>
                  </template>
                </div>

                {{-- Right: progress + reset --}}
                <div class="flex w-full items-center gap-3 md:w-72">
                  <div class="w-full">
                    <div class="{{ $neutral['border'] ?? 'border-gray-200' }} h-2 overflow-hidden rounded-full border">
                      <div :aria-valuenow="percentShownSoFar" :style="`width: ${percentShownSoFar}%`"
                        :title="`${percentShownSoFar}%`" aria-valuemax="100" aria-valuemin="0"
                        class="{{ $bgClass }} h-full transition-all duration-300" role="progressbar"></div>
                    </div>
                    <div class="{{ $text['500'] ?? 'text-gray-500' }} mt-1 text-right text-xs"
                      x-text="`${percentShownSoFar}%`"></div>
                  </div>

                  <button @click="clear()"
                    class="{{ $neutral['border'] ?? 'border-gray-300' }} {{ $text['700'] ?? 'text-gray-700' }} hover:{{ $text['900'] ?? 'text-gray-900' }} {{ $focusRing ?? 'focus-visible:ring-2 focus-visible:ring-emerald-500' }} focus-visible:outline-hidden inline-flex items-center justify-center rounded-md border border-gray-200 px-2.5 py-1.5 text-xs"
                    type="button">
                    <i class="fas fa-rotate-left mr-1"></i>{{ tenant_trans('index.reset') }}</button>
                </div>
              </x-slot:caption>
            </x-back::table>

          </div>

          @include('tenant.Back.layouts.paginate')

          @has_any_permission([\App\Enums\Permission::EDIT_SUPPLIER_MASTER])
            {{-- CSV を使う場合は必要に応じて有効化 --}}
            {{-- @include('tenant.Back.layouts.csv_buttons') --}}
            {{-- @include('tenant.Back.modals.supplier.import') --}}
            @include('tenant.Back.modals.supplier.create')
            @include('tenant.Back.modals.supplier.edit')
          @endhas_any_permission
        </div>
      </div>
    </div>
  </div>
@endsection
