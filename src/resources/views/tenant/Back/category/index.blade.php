@extends('tenant.Back.layouts.master')

@section('content')
  <div class="container mx-auto px-4 py-6" x-data="master_categories_index()">
    @include('tenant.Back.components.global_loading')
    <div class="space-y-6">
      <!-- Header -->
      <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
          <h1 class="text-2xl font-semibold tracking-tight text-gray-900">{{ tenant_trans('index.text_082') }}</h1>
          <p class="mt-1 text-sm text-gray-600">{{ tenant_trans('index.text_083') }}</p>
        </div>
        @has_any_permission([\App\Enums\Permission::EDIT_OTHER_MASTER])
          {{-- Brand button via component --}}
          <x-back::button :color="true" icon="fas fa-plus" label="{{ tenant_trans('lang.new_registration') }}"
            on-click="openAddModal()" />
        @endhas_any_permission
      </div>

      <!-- Filters -->
      <div
        class="{{ $rounded ?? 'rounded-md' }} {{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['panel'] ?? 'bg-white/90' }} shadow-xs border">
        <div class="p-6">
          <div class="mb-4 flex items-center justify-between">
            <h2 class="text-lg font-semibold text-gray-900">{{ tenant_trans('lang.search_conditions') }}</h2>
            <div class="text-xs text-gray-500">{{ tenant_trans('index.text_074') }}</div>
          </div>

          <div @keydown.window.enter="loadCategories(1)" @keydown.window.escape="searchKeyword = ''"
            @keydown.window="
 if ($event.key === '/' && !['INPUT','TEXTAREA'].includes($event.target.tagName)) {
 $event.preventDefault();
 $refs.kw?.focus()
 }
 ">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
              <div class="md:col-span-2">
                {{-- Themed search input component --}}
                <x-back::search-input debounce="250" id="category_kw" label="{{ tenant_trans('lang.search_keyword') }}"
                  model="searchKeyword"
                  placeholder="{{ tenant_trans('lang.col_category_code') }} / {{ tenant_trans('lang.col_category_name') }}"
                  x-ref="kw" />
              </div>

              <div
                class="mt-1 flex flex-col-reverse items-stretch gap-2 sm:flex-row sm:items-center sm:justify-end md:col-span-2">
                {{-- Ghost button (default themed) --}}
                <x-back::button icon="fas fa-eraser" on-click="clear()"
                  type="button">{{ tenant_trans('index.clear') }}</x-back::button>

                {{-- Brand button (themed) --}}
                <x-back::button :color="true" icon="fas fa-search" on-click="loadCategories(1)">
                  {{ tenant_trans('lang.search') }}
                </x-back::button>
              </div>
            </div>

            <!-- Active filter summary -->
            <div class="mt-3 flex flex-wrap gap-2 text-xs" x-show="searchKeyword" x-transition>
              <span class="text-gray-500">{{ tenant_trans('index.applied_filters') }}:</span>
              <span
                class="{{ $neutral['border'] ?? 'border-gray-300' }} rounded-full border border-gray-200 px-2 py-0.5">
                {{ tenant_trans('lang.search_keyword') }}: <strong x-text="searchKeyword"></strong>
              </span>
            </div>
          </div>
        </div>
      </div>

      <!-- List -->
      <div
        class="{{ $rounded ?? 'rounded-md' }} {{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['panel'] ?? 'bg-white/90' }} shadow-xs border">
        <div class="p-6">
          <div class="mb-4 flex items-center justify-between">
            <h2 class="text-lg font-semibold text-gray-900">{{ tenant_trans('index.text_084') }}</h2>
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
            <div class="hidden text-gray-500 md:block">{{ tenant_trans('index.text_077') }}</div>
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
          <template x-if="!loading && (!categories || categories.length === 0)">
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
          <div class="relative overflow-x-auto" x-show="!loading && categories && categories.length > 0">
            @php
              $columns = [
                  ['label' => tenant_trans('lang.col_id'), 'field' => 'category_id'],
                  ['label' => tenant_trans('lang.main_category'), 'field' => 'main_category_name'],
                  ['label' => tenant_trans('lang.col_category_code'), 'field' => 'category_cd'],
                  // ['label' => tenant_trans('lang.col_category_name'), 'field' => 'category_name'],
                  // ['label' => tenant_trans('index.display_order'), 'field' => 'display_order'],
                  // ['label' => tenant_trans('lang.price_type'), 'field' => 'category_type_label'],
                  ['label' => tenant_trans('lang.col_category_name'), 'field' => 'category_name'],
                  ['label' => tenant_trans('index.display_order'), 'field' => 'display_order'],
                  ['label' => tenant_trans('lang.price_type'), 'field' => 'category_type_label'],
                  [
                      'label' => tenant_trans('lang.col_parents'),
                      'field' => 'parents',
                      'type' => 'list',
                      'textKey' => 'category_name',
                      'empty' => '-',
                      'markerClass' => 'marker:text-sm marker:' . ($danger['text']['500'] ?? 'text-red-500'),
                  ],
                  ['label' => tenant_trans('lang.col_note'), 'field' => 'note'],
              ];
              $rowActions = [];
              if (has_any_permission([\App\Enums\Permission::EDIT_OTHER_MASTER])) {
                  $rowActions = [
                      [
                          'icon' => 'fas fa-pencil',
                          'class' =>
                              ($text['600'] ?? 'text-gray-600') .
                              ' hover:' .
                              ($text['900'] ?? 'text-gray-900') .
                              ' px-2 py-1',
                          'onClick' => 'openEditModal(record.category_id)',
                      ],
                      [
                          'icon' => 'fas fa-trash',
                          'class' =>
                              ($danger['text']['500'] ?? 'text-red-500') .
                              ' hover:' .
                              ($danger['text']['700'] ?? 'text-red-700') .
                              ' px-2 py-1',
                          'onClick' => 'deleteCategory(record.category_id)',
                      ],
                  ];
              }
            @endphp

            <x-back::table :actions="$rowActions" :columns="$columns" :key="'category_id'" :loading="'loading'" :records="'categories'">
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
                      <span>{{ tenant_trans('lang.search_keyword') }}:</span>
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
                    class="{{ $neutral['border'] ?? 'border-gray-300' }} {{ $text['700'] ?? 'text-gray-700' }} hover:{{ $text['900'] ?? 'text-gray-900' }} {{ $theme['focus_ring'] ?? ($focusRing ?? 'focus-visible:ring-2 focus-visible:ring-emerald-500') }} focus-visible:outline-hidden inline-flex items-center justify-center rounded-md border border-gray-200 px-2.5 py-1.5 text-xs"
                    type="button">
                    <i class="fas fa-rotate-left mr-1"></i>{{ tenant_trans('index.reset') }}</button>
                </div>
              </x-slot:caption>
            </x-back::table>
          </div>

          @include('tenant.Back.layouts.paginate')

          @has_any_permission([\App\Enums\Permission::EDIT_OTHER_MASTER])
            @include('tenant.Back.layouts.csv_buttons')
            @include('tenant.Back.modals.category.import')
            @include('tenant.Back.modals.category.create')
            @include('tenant.Back.modals.category.edit')
            @include('tenant.Back.modals.category.confrim')
          @endhas_any_permission
        </div>
      </div>
    </div>
  </div>
@endsection
