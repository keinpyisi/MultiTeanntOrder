@extends('tenant.Back.layouts.master')

@section('content')
  @php
    $user = current_user();
    $pmcId = $user ? $user->productMainCategories()->first()?->id : null;
  @endphp
  <div class="container mx-auto px-4 py-6" x-data="master_announcements_index({{ json_encode($pmcId) }})">
    @include('tenant.Back.components.global_loading')
    <div class="space-y-6">
      <!-- Header -->
      <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
          <h1 class="{{ $text['900'] ?? 'text-gray-900' }} text-2xl font-semibold tracking-tight">
            {{ tenant_trans('lang.announcement_master') }}
          </h1>
          <p class="{{ $text['600'] ?? 'text-gray-600' }} mt-1 text-sm">
            {{-- {{ tenant_trans('lang.announcement_master_desc') }} --}}
            お知らせの管理を行います。
          </p>
        </div>
        @has_any_permission([\App\Enums\Permission::EDIT_ANNOUNCEMENT_MASTER])
          <x-back::button :color="true" icon="fas fa-plus" label="{{ tenant_trans('lang.new_registration') }}"
            on-click="openAddModal()" />
        @endhas_any_permission
      </div>

      <!-- Filters -->
      <div
        class="{{ $rounded ?? 'rounded-md' }} {{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['panel'] ?? 'bg-white/90' }} shadow-xs border">
        <div class="p-6">
          <div class="mb-4 flex items-center justify-between">
            <h2 class="{{ $text['900'] ?? 'text-gray-900' }} text-lg font-semibold">
              {{ tenant_trans('lang.search_conditions') }}
            </h2>
          </div>

          <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div class="md:col-span-2">
              <label class="mb-1 block text-sm font-medium">
                {{ tenant_trans('lang.search_keyword') }}
              </label>
              <x-back::search-input :placeholder="tenant_trans('lang.announcement_title')" :rounded="$rounded ?? null"
                class="{{ $neutral['border'] ?? 'border-gray-300' }} {{ $focusRing200 ?? 'focus:ring-indigo-200' }} {{ $focusBorder500 ?? 'focus:border-indigo-500' }}"
                x-model="searchKeyword" x-ref="kw" />
            </div>

            <div
              class="mt-1 flex flex-col-reverse items-stretch gap-2 sm:flex-row sm:items-center sm:justify-end md:col-span-2">
              <x-back::button icon="fas fa-eraser" on-click="clear()"
                type="button">{{ tenant_trans('index.clear') }}</x-back::button>
              <x-back::button :color="true" icon="fas fa-search" on-click="loadAnnouncements(1)">
                {{ tenant_trans('lang.search') }}
              </x-back::button>
            </div>
          </div>
        </div>
      </div>

      <!-- List -->
      <div
        class="{{ $rounded ?? 'rounded-md' }} {{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['panel'] ?? 'bg-white/90' }} shadow-xs border">
        <div class="p-6">
          <div class="mb-4 flex items-center justify-between">
            <h2 class="{{ $text['900'] ?? 'text-gray-900' }} text-lg font-semibold">
              {{ tenant_trans('lang.announcement_list') }}
            </h2>
          </div>

          <!-- Loading state -->
          <template x-if="loading">
            <div class="space-y-2">
              <div class="{{ $rounded ?? 'rounded-md' }} h-12 animate-pulse bg-gray-100"></div>
              <div class="{{ $rounded ?? 'rounded-md' }} h-12 animate-pulse bg-gray-100"></div>
              <div class="{{ $rounded ?? 'rounded-md' }} h-12 animate-pulse bg-gray-100"></div>
            </div>
          </template>

          <template x-if="!loading && announcements.length === 0">
            <p class="py-10 text-center text-gray-500">{{ tenant_trans('lang.no_setting') }}</p>
          </template>

          <div class="relative overflow-x-auto" x-show="!loading && announcements.length > 0">
            @php
              $columns = [
                  ['label' => tenant_trans('lang.announcement_title'), 'field' => 'title'],
                  ['label' => tenant_trans('lang.announcement_period'), 'field' => 'published_at_display'],
                  ['label' => tenant_trans('lang.importance') ?? '重要度', 'field' => 'importance_label'],
                  ['label' => tenant_trans('lang.announcement_is_published'), 'field' => 'is_published'],
              ];
              $rowActions = [];
              if (has_any_permission([\App\Enums\Permission::EDIT_ANNOUNCEMENT_MASTER])) {
                  $rowActions = [
                      [
                          'icon' => 'fas fa-pencil',
                          'class' => 'text-indigo-600 hover:text-indigo-700 px-2 py-1',
                          'onClick' => 'editAnnouncement(record.announcement_id)',
                      ],
                      [
                          'icon' => 'fas fa-trash',
                          'class' => 'text-red-500 hover:text-red-700 px-2 py-1',
                          'onClick' => 'deleteAnnouncement(record.announcement_id)',
                      ],
                  ];
              } elseif (has_any_permission([\App\Enums\Permission::VIEW_ANNOUNCEMENT_MASTER])) {
                  $rowActions = [
                      [
                          'icon' => 'fas fa-eye',
                          'class' => 'text-indigo-600 hover:text-indigo-700 px-2 py-1',
                          'onClick' => 'editAnnouncement(record.announcement_id)',
                      ],
                  ];
              }
            @endphp
            <x-back::table :actions="$rowActions" :columns="$columns" :key="'announcement_id'" :loading="'loading'" :records="'announcements'">
              <x-slot:cell_importance_label>
                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium"
                  x-bind:class="record.importance_color">
                  <span x-text="record.importance_label"></span>
                </span>
              </x-slot:cell_importance_label>
              <x-slot:cell_is_published>
                <template x-if="record.is_published">
                  <span
                    class="inline-flex items-center rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-800">
                    {{ tenant_trans('lang.published') ?? '公開中' }}
                  </span>
                </template>
                <template x-if="!record.is_published">
                  <span
                    class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-800">
                    {{ tenant_trans('lang.not_published') ?? '未公開' }}
                  </span>
                </template>
              </x-slot:cell_is_published>
            </x-back::table>
          </div>

          @include('tenant.Back.layouts.paginate')
        </div>
      </div>
    </div>
    @if (has_any_permission([\App\Enums\Permission::EDIT_ANNOUNCEMENT_MASTER]))
      @include('tenant.Back.modals.announcement.create')
    @endif
    @if (has_any_permission([
            \App\Enums\Permission::VIEW_ANNOUNCEMENT_MASTER,
            \App\Enums\Permission::EDIT_ANNOUNCEMENT_MASTER,
        ]))
      @include('tenant.Back.modals.announcement.edit')
    @endif
  </div>
@endsection
