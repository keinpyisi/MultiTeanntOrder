@extends('tenant.Back.layouts.master')

@section('content')
  @php
    $headingText = $neutral['textStrong'] ?? 'text-gray-900';
    $subtleText = $neutral['textSubtle'] ?? 'text-gray-600';
    $mutedText = $neutral['textMuted'] ?? 'text-gray-500';
    $faintText = $neutral['textFaint'] ?? 'text-gray-400';
    $panelBg = $surface['panel'] ?? 'bg-white/90';
    $panelBorder = $neutral['border'] ?? 'border-gray-200';
    $bgSoft = $neutral['bgMuted'] ?? 'bg-gray-100';
  @endphp
  <div class="container mx-auto px-4 py-6" x-data="forms_index()">
    @include('tenant.Back.components.global_loading')

    <div class="space-y-6">
      <!-- Header -->
      <div class="flex items-start justify-between gap-3">
        <div>
          <h1 class="{{ $headingText }} text-2xl font-semibold tracking-tight">{{ tenant_trans('index.text_089') }}</h1>
          <p class="{{ $subtleText }} mt-1 text-sm">{{ tenant_trans('index.text_090') }}</p>
        </div>
        @has_any_permission([\App\Enums\Permission::EDIT_OTHER_MASTER])
          <x-back::button :color="true" :loading="'isSubmitting'" icon="fas fa-plus"
            label="{{ tenant_trans('lang.new_registration') }}" on-click="openAddModal()" />
        @endhas_any_permission
      </div>

      <!-- Filters -->
      <div class="{{ $rounded ?? 'rounded-md' }} {{ $panelBorder }} {{ $panelBg }} shadow-xs border">
        <div class="p-6">
          <div class="mb-4 flex items-center justify-between">
            <h2 class="{{ $headingText }} text-lg font-semibold">{{ tenant_trans('lang.search_conditions') }}</h2>
            <div class="{{ $mutedText }} text-xs">{{ tenant_trans('index.text_074') }}</div>
          </div>

          <div @keydown.window.enter="loadForms(1)" @keydown.window.escape="searchKeyword = ''"
            @keydown.window="
 if ($event.key === '/' && !['INPUT','TEXTAREA'].includes($event.target.tagName)) {
 $event.preventDefault(); $refs.kw?.focus()
 }">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
              <div class="md:col-span-2">
                <x-back::search-input debounce="250" id="forms_kw" label="{{ tenant_trans('lang.search_keyword') }}"
                  model="searchKeyword" placeholder="{{ tenant_trans('index.text_093') }}" x-ref="kw" />
              </div>
              <div class="flex items-center justify-end gap-2 md:col-span-2">
                <x-back::button icon="fas fa-eraser" on-click="clear()"
                  type="button">{{ tenant_trans('index.clear') }}</x-back::button>
                <x-back::button :color="true" icon="fas fa-search" on-click="loadForms(1)">
                  {{ tenant_trans('lang.search') }}
                </x-back::button>
              </div>
            </div>

            <div class="mt-3 flex flex-wrap gap-2 text-xs" x-show="searchKeyword" x-transition>
              <span class="{{ $mutedText }}">{{ tenant_trans('index.applied_filters') }}:</span>
              <span class="{{ $panelBorder }} rounded-full border border-gray-200 px-2 py-0.5">
                {{ tenant_trans('lang.keyword') }}: <strong x-text="searchKeyword"></strong>
              </span>
            </div>
          </div>
        </div>
      </div>

      <!-- List -->
      <div class="{{ $rounded ?? 'rounded-md' }} {{ $panelBorder }} {{ $panelBg }} shadow-xs border">
        <div class="p-6">
          <div class="mb-4 flex items-center justify-between">
            <h2 class="{{ $headingText }} text-lg font-semibold">{{ tenant_trans('index.text_091') }}</h2>
            <div class="flex items-center gap-2">
              <!-- (Optional) CSV buttons or other utilities -->
            </div>
          </div>

          <div class="{{ $subtleText }} mb-3 flex items-center justify-between text-sm">
            <div>
              <template x-if="loading"><span
                  class="{{ $faintText }} ml-1">{{ tenant_trans('index.text_076') }}</span></template>
            </div>
            <div class="{{ $mutedText }} hidden md:block">{{ tenant_trans('index.text_092') }}</div>
          </div>

          <!-- Loading skeleton -->
          <template x-if="loading">
            <div class="space-y-2">
              <div class="{{ $rounded ?? 'rounded-md' }} {{ $bgSoft }} h-10 animate-pulse">
              </div>
              <div class="{{ $rounded ?? 'rounded-md' }} {{ $bgSoft }} h-10 animate-pulse">
              </div>
              <div class="{{ $rounded ?? 'rounded-md' }} {{ $bgSoft }} h-10 animate-pulse">
              </div>
            </div>
          </template>

          <!-- Empty -->
          <template x-if="!loading && (!forms || forms.length === 0)">
            <div
              class="{{ $rounded ?? 'rounded-md' }} {{ $panelBorder }} flex flex-col items-center justify-center border border-dashed p-10 text-center">
              <svg class="{{ $faintText }} mb-3 h-8 w-8" fill="currentColor" viewBox="0 0 24 24">
                <path d="M7 4h10a2 2 0 012 2v3H5V6a2 2 0 012-2z" />
                <path d="M5 11h14v7a2 2 0 01-2 2H7a2 2 0 01-2-2v-7z" />
              </svg>
              <p class="{{ $headingText }} text-sm">{{ tenant_trans('lang.no_setting') }}</p>
            </div>
          </template>

          <!-- Table -->
          <div class="relative overflow-x-auto" x-show="!loading && forms && forms.length > 0">
            @php
              $columns = [
                  ['label' => 'ID', 'field' => 'id'],
                  ['label' => tenant_trans('index.form_name'), 'field' => 'name'],
                  ['label' => tenant_trans('index.slug'), 'field' => 'slug'],
                  ['label' => tenant_trans('index.status'), 'field' => 'status_label'],
                  ['label' => tenant_trans('index.version'), 'field' => 'version'],
                  ['label' => tenant_trans('index.updated_at'), 'field' => 'updated_at_label'],
              ];
              $rowActions = [];
              if (has_any_permission([\App\Enums\Permission::EDIT_OTHER_MASTER])) {
                  $rowActions = [
                      [
                          'icon' => 'fas fa-pencil',
                          'class' => ($neutral['textStrong'] ?? 'text-gray-600') . ' hover:brightness-90 px-2 py-1',
                          'onClick' => 'openEditModal(record.id)',
                          'loading' => 'isSubmitting',
                      ],
                      [
                          'icon' => 'fas fa-copy',
                          'class' => ($theme['text']['600'] ?? 'text-indigo-600') . ' hover:brightness-90 px-2 py-1',
                          'onClick' => 'duplicateForm(record.id)',
                          'loading' => 'isSubmitting',
                      ],
                      [
                          'icon' => 'js:record?.status === "published" ? "fas fa-toggle-on" : "fas fa-toggle-off"',
                          'class' =>
                              'js:record?.status === "published"
 ? "' .
                              ($success['text']['600'] ?? 'text-emerald-600') .
                              ' hover:brightness-90 px-2 py-1"
 : "' .
                              ($neutral['textMuted'] ?? 'text-gray-400') .
                              ' hover:brightness-90 px-2 py-1"',
                          'onClick' => 'publishToggle(record)',
                          'loading' => 'isSubmitting',
                      ],

                      [
                          'icon' => 'fas fa-trash',
                          'class' => ($danger['text']['500'] ?? 'text-red-500') . ' hover:brightness-90 px-2 py-1',
                          'onClick' => 'deleteForm(record.id)',
                          'loading' => 'isSubmitting',
                      ],
                      [
                          'icon' => 'fas fa-eye',
                          'class' => ($info['text']['600'] ?? 'text-teal-600') . ' hover:brightness-90 px-2 py-1',
                          'onClick' => 'openPreview(record.id)',
                      ],
                  ];
              }
            @endphp

            <x-back::table :actions="$rowActions" :columns="$columns" :key="'id'" :loading="'loading'" :records="'forms'">
              <x-slot:caption>
                <div class="flex flex-wrap items-center gap-2">
                  <template x-if="searchKeyword">
                    <span
                      class="{{ $panelBorder }} {{ $subtleText }} inline-flex items-center gap-1 rounded-full border border-gray-200 px-2.5 py-1">
                      <i class="fas fa-filter"></i><span>{{ tenant_trans('lang.keyword') }}:</span>
                      <strong class="{{ $headingText }}" x-text="searchKeyword"></strong>
                    </span>
                  </template>
                </div>
              </x-slot:caption>
            </x-back::table>

            <div class="mt-4">
              @include('tenant.Back.layouts.paginate')
            </div>
          </div>

        </div>
      </div>
    </div>
    @include('tenant.Back.modals.dynamic_form.create')

  </div>
@endsection
