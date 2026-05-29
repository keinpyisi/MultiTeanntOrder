@extends('tenant.Back.layouts.master')

@section('content')
  <div class="container mx-auto px-4 py-6" x-data="master_deliveries_index()">
    @include('tenant.Back.components.global_loading')
    <div class="space-y-6">
      <!-- Header -->
      <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
          <h1 class="text-2xl font-semibold tracking-tight text-gray-900">
            {{ tenant_trans('lang.delivery_master') }}
          </h1>
          <p class="mt-1 text-sm text-gray-600">
            {{ tenant_trans('lang.delivery_master_desc') }}
          </p>
        </div>
        @has_any_permission([\App\Enums\Permission::EDIT_OTHER_MASTER])
          {{-- Brand button via component --}}
          <x-back::button :color="true" icon="fas fa-plus" label="{{ tenant_trans('lang.new_registration') }}"
            on-click="isAddDialogOpen = true" />
        @endhas_any_permission
      </div>

      <!-- Filters -->
      <div
        class="{{ $rounded ?? 'rounded-md' }} {{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['panel'] ?? 'bg-white/90' }} shadow-xs border">
        <div class="p-6">
          <div class="mb-4 flex items-center justify-between">
            <h2 class="text-lg font-semibold text-gray-900">{{ tenant_trans('lang.search_conditions') }}</h2>
            <div class="text-xs text-gray-500">{{ tenant_trans('index.text_085') }}</div>
          </div>

          <div @keydown.window.enter="loadDelivery(1)" @keydown.window.escape="searchKeyword = ''"
            @keydown.window="
 if ($event.key === '/' && !['INPUT','TEXTAREA'].includes($event.target.tagName)) {
 $event.preventDefault();
 $refs.kw?.focus()
 }
 ">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
              <div class="md:col-span-2">
                {{-- Themed search input component --}}
                <x-back::search-input debounce="250" id="delivery_kw" label="{{ tenant_trans('lang.search_keyword') }}"
                  model="searchKeyword"
                  placeholder="{{ tenant_trans('lang.col_service_name') }} / {{ tenant_trans('lang.col_description') }} / {{ tenant_trans('lang.col_api_link') }}"
                  x-ref="kw" />
              </div>

              <div
                class="mt-1 flex flex-col-reverse items-stretch gap-2 sm:flex-row sm:items-center sm:justify-end md:col-span-2">
                {{-- Ghost button (default themed) --}}
                <x-back::button icon="fas fa-eraser" on-click="clear()"
                  type="button">{{ tenant_trans('index.clear') }}</x-back::button>

                {{-- Brand button (themed) --}}
                <x-back::button :color="true" icon="fas fa-search" on-click="loadDelivery(1)">
                  {{ tenant_trans('lang.search') }}
                </x-back::button>
              </div>
            </div>

            <!-- Active filter summary -->
            <div class="mt-3 flex flex-wrap gap-2 text-xs" x-show="searchKeyword" x-transition>
              <span class="text-gray-500">適用フィルター:</span>
              <span
                class="{{ $neutral['border'] ?? 'border-gray-300' }} rounded-full border border-gray-200 px-2 py-0.5">
                キーワード: <strong x-text="searchKeyword"></strong>
              </span>
            </div>
          </div>

          <!-- Caution for API testing (warning palette) -->
          <div
            class="{{ $rounded ?? 'rounded-md' }} {{ $warning['bg']['50'] ?? 'bg-amber-50' }} {{ $warning['text']['800'] ?? 'text-amber-800' }} mt-4 border-l-4 p-3"
            style="border-color: var(--tw-border-opacity,1);">
            <strong>注意:</strong>{{ tenant_trans('index.text_086') }}
          </div>
        </div>
      </div>

      <!-- List -->
      <div
        class="{{ $rounded ?? 'rounded-md' }} {{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['panel'] ?? 'bg-white/90' }} shadow-xs border">
        <div class="p-6">
          <div class="mb-4 flex items-center justify-between">
            <h2 class="text-lg font-semibold text-gray-900">{{ tenant_trans('lang.delivery_list') }}</h2>
            <div class="flex items-center gap-2">
              @has_any_permission([\App\Enums\Permission::EDIT_OTHER_MASTER])
                @include('tenant.Back.layouts.csv_buttons')
              @endhas_any_permission
            </div>
          </div>

          <!-- Metrics -->
          <div class="mb-3 flex items-center justify-between text-sm text-gray-600">
            <div>
              <template x-if="loading"><span
                  class="ml-1 text-gray-400">{{ tenant_trans('index.text_076') }}</span></template>
            </div>
            <div class="hidden text-gray-500 md:block">{{ tenant_trans('index.text_087') }}</div>
          </div>

          <!-- Loading skeleton -->
          <template x-if="loading">
            <div class="space-y-2">
              <div class="{{ $rounded ?? 'rounded-md' }} {{ $neutral['bgSoft'] ?? 'bg-gray-100' }} h-10 animate-pulse">
              </div>
              <div class="{{ $rounded ?? 'rounded-md' }} {{ $neutral['bgSoft'] ?? 'bg-gray-100' }} h-10 animate-pulse">
              </div>
              <div class="{{ $rounded ?? 'rounded-md' }} {{ $neutral['bgSoft'] ?? 'bg-gray-100' }} h-10 animate-pulse">
              </div>
            </div>
          </template>

          <!-- Empty state -->
          <template x-if="!loading && (!deliveries || deliveries.length === 0)">
            <div
              class="{{ $rounded ?? 'rounded-md' }} {{ $neutral['border'] ?? 'border-gray-300' }} flex flex-col items-center justify-center border border-dashed p-10 text-center">
              <svg class="mb-3 h-8 w-8 text-gray-400" fill="currentColor" viewBox="0 0 24 24">
                <path d="M12 7a5 5 0 100 10 5 5 0 000-10z" />
                <path
                  d="M19 7h-1.18A3 3 0 0015 5h-6a3 3 0 00-2.82 2H5a2 2 0 00-2 2v6a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2z" />
              </svg>
              <p class="text-sm text-gray-700">{{ tenant_trans('lang.no_setting') }}</p>
            </div>
          </template>

          <!-- Table -->
          <div class="relative overflow-x-auto" x-show="!loading && deliveries && deliveries.length > 0">
            @php
              $columns = [
                  ['label' => tenant_trans('lang.col_id'), 'field' => 'delivery_id'],
                  ['label' => tenant_trans('lang.col_service_name'), 'field' => 'service_name'],
                  ['label' => tenant_trans('lang.col_description'), 'field' => 'description'],
                  ['label' => tenant_trans('lang.col_api_link'), 'field' => 'api'],
                  ['label' => tenant_trans('lang.col_api_method'), 'field' => 'method'],
              ];

              $rowActions = [];
              if (has_any_permission([\App\Enums\Permission::EDIT_OTHER_MASTER])) {
                  $rowActions = [
                      [
                          'icon' => 'fas fa-play',
                          // Brand-ish text for the "Test" action
                          'class' =>
                              ($theme['text']['600'] ?? 'text-indigo-600') .
                              ' hover:' .
                              ($theme['text']['700'] ?? 'text-indigo-700') .
                              ' px-2 py-1',
                          'onClick' => 'testDeliveryApi(record.delivery_id)',
                      ],
                      [
                          'icon' => 'fas fa-pencil',
                          'class' =>
                              ($text['600'] ?? 'text-gray-600') .
                              ' hover:' .
                              ($text['900'] ?? 'text-gray-900') .
                              ' px-2 py-1',
                          'onClick' => 'editDelivery(record.delivery_id)',
                      ],
                      [
                          'icon' => 'fas fa-trash',
                          'class' =>
                              ($danger['text']['500'] ?? 'text-red-500') .
                              ' hover:' .
                              ($danger['text']['700'] ?? 'text-red-700') .
                              ' px-2 py-1',
                          'onClick' => 'deleteDelivery(record.delivery_id)',
                      ],
                  ];
              }
            @endphp

            <x-back::table :actions="$rowActions" :columns="$columns" :key="'delivery_id'" :loading="'loading'" :records="'deliveries'">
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
                    class="{{ $neutral['border'] ?? 'border-gray-300' }} {{ $text['700'] ?? 'text-gray-700' }} hover:{{ $text['900'] ?? 'text-gray-900' }} {{ $theme['focus_ring'] ?? 'focus-visible:ring-2 focus-visible:ring-emerald-500' }} focus-visible:outline-hidden inline-flex items-center justify-center rounded-md border border-gray-200 px-2.5 py-1.5 text-xs"
                    type="button">
                    <i class="fas fa-rotate-left mr-1"></i>{{ tenant_trans('index.reset') }}</button>
                </div>
              </x-slot:caption>
            </x-back::table>
          </div>

          @include('tenant.Back.layouts.paginate')

          @has_any_permission([\App\Enums\Permission::EDIT_OTHER_MASTER])
            @include('tenant.Back.layouts.csv_buttons')
            @include('tenant.Back.modals.delivery.import')
            @include('tenant.Back.modals.delivery.create')
            @include('tenant.Back.modals.delivery.api')
            @include('tenant.Back.modals.delivery.edit')
          @endhas_any_permission
        </div>
      </div>
    </div>
  </div>
@endsection
