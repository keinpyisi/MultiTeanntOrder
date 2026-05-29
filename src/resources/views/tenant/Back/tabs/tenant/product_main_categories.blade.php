{{-- resources/views/tenant/Back/tabs/tenant/product_main_categories.blade.php --}}
@php
  // theme-safe fallbacks
  $theme = $theme ?? [];
  $surface = $surface ?? ($theme['surface'] ?? []);
  $neutral = $neutral ?? ($theme['neutral'] ?? []);
  $bg = $bg ?? ($theme['bg'] ?? []);
  $text = $text ?? ($theme['text'] ?? []);
  $rounded = $rounded ?? 'rounded-md';
  $bgClass = $bgClass ?? ($theme['bgClass'] ?? 'bg-emerald-600');
  $focusRing = $focusRing ?? 'focus-visible:ring-2 focus-visible:ring-emerald-500';
  // Additional theme variables for internal use
  $btnPrimary = $btn ?? ($bg['600'] ?? 'bg-emerald-600') . ' text-white hover:brightness-95';
  $btnGhost = $btnGhost ?? 'border border-gray-300 bg-white text-gray-700 hover:bg-gray-50';
  $textEmerald600 = $text['600'] ?? 'text-emerald-600';
  $bgEmerald50 = $bg['50'] ?? 'bg-emerald-50';
  $textEmerald700 = $text['700'] ?? 'text-emerald-700';
  $focusRingEmerald200 = $ring['200'] ?? 'focus:ring-emerald-200';
  $focusBorderEmerald500 = $border['500'] ?? 'focus:border-emerald-500';
@endphp

<section
  class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs mt-8 overflow-hidden rounded-xl border"
  data-tab="product_main_categories">

  {{-- Header --}}
  <div class="flex items-center justify-between gap-4 border-b px-6 py-4">
    <div class="flex items-start gap-3">
      <div
        class="{{ $bg['50'] ?? 'bg-emerald-50' }} {{ $text['600'] ?? 'text-emerald-600' }} grid h-9 w-9 place-items-center rounded-lg">
        <svg aria-hidden="true" class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
          <path d="M4 4h7v7H4V4Zm9 0h7v4h-7V4ZM4 13h7v7H4v-7Zm9 5h7v2h-7v-2Zm0-5h7v3h-7v-3Z" />
        </svg>
      </div>
      <div>
        <h3 class="text-base font-semibold text-gray-900">{{ tenant_trans('product_main_categories.text_001') }}</h3>
        <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} text-xs">
          {{ tenant_trans('product_main_categories.text_002') }}</p>
      </div>
    </div>
    <x-back::button :color="true" icon="fas fa-plus" label="{{ tenant_trans('lang.new_registration') }}"
      on-click="productMainCategories.openAddModal()" />
  </div>

  {{-- Body --}}
  <div @keydown.window.enter="productMainCategories.loadList(1)"
    @keydown.window.escape="productMainCategories.searchKeyword = ''"
    @keydown.window="
 if ($event.key === '/' && !['INPUT','TEXTAREA'].includes($event.target.tagName)) {
 $event.preventDefault();
 $refs.pmc_kw?.focus()
 }
 "
    class="space-y-6 p-6">

    {{-- Filters --}}
    <div
      class="{{ $rounded }} {{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['panel'] ?? 'bg-white/90' }} shadow-xs border">
      <div class="p-6">
        <div class="mb-4 flex items-center justify-between">
          <h2 class="text-lg font-semibold text-gray-900">{{ tenant_trans('lang.search_conditions') }}</h2>
          <div class="text-xs text-gray-500">{{ tenant_trans('product_main_categories.text_003') }}</div>
        </div>

        <div>
          <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div class="md:col-span-2">
              <x-back::search-input debounce="250" id="pmc_kw" label="{{ tenant_trans('lang.search_keyword') }}"
                model="productMainCategories.searchKeyword"
                placeholder="{{ tenant_trans('product_main_categories.text_042') }}" x-ref="pmc_kw" />
            </div>

            <div class="mt-1 flex items-center justify-end gap-2 md:col-span-2">
              <x-back::button icon="fas fa-eraser" on-click="productMainCategories.clear()"
                type="button">{{ tenant_trans('product_main_categories.clear') }}</x-back::button>

              <x-back::button :color="true" icon="fas fa-search" on-click="productMainCategories.loadList(1)">
                {{ tenant_trans('lang.search') }}
              </x-back::button>
            </div>
          </div>

          {{-- Active filter summary --}}
          <div class="mt-3 flex flex-wrap gap-2 text-xs" x-show="productMainCategories.searchKeyword" x-transition>
            <span class="text-gray-500">適用フィルター:</span>
            <span
              class="{{ $neutral['border'] ?? 'border-gray-300' }} rounded-full border border-gray-200 px-2 py-0.5">
              キーワード:
              <strong x-text="productMainCategories.searchKeyword"></strong>
            </span>
          </div>
        </div>
      </div>
    </div>

    {{-- List card --}}
    <div
      class="{{ $rounded }} {{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['panel'] ?? 'bg-white/90' }} shadow-xs border">
      <div class="p-6">
        <div class="mb-4 flex items-center justify-between">
          <h2 class="text-lg font-semibold text-gray-900">{{ tenant_trans('product_main_categories.text_005') }}</h2>
          <div class="flex items-center gap-2 text-xs text-gray-500">
            {{ tenant_trans('product_main_categories.text_006') }}</div>
        </div>

        {{-- Metrics --}}
        <div class="mb-3 flex items-center justify-between text-sm text-gray-600">
          <div>
            <template x-if="productMainCategories.loading">
              <span class="ml-1 text-gray-400">{{ tenant_trans('product_main_categories.text_007') }}</span>
            </template>
            <template x-if="!productMainCategories.loading">
              <span
                x-text="(() => {
 const s = productMainCategories || {};
 const total = Number(s.totalCount ?? 0);
 const from = Number(s.showingFrom ?? 0);
 const to = Number(s.showingTo ?? 0);
 return `全 ${total.toLocaleString()} 件中、${from.toLocaleString()}–${to.toLocaleString()} 件を表示`;
 })()"></span>

            </template>
          </div>
          <div class="hidden text-gray-500 md:block">{{ tenant_trans('product_main_categories.text_008') }}</div>
        </div>

        {{-- Loading skeleton --}}
        <template x-if="productMainCategories.loading">
          <div class="space-y-2">
            <div class="{{ $rounded }} {{ $neutral['bgSoft'] ?? 'bg-gray-100' }} h-10 animate-pulse"></div>
            <div class="{{ $rounded }} {{ $neutral['bgSoft'] ?? 'bg-gray-100' }} h-10 animate-pulse"></div>
            <div class="{{ $rounded }} {{ $neutral['bgSoft'] ?? 'bg-gray-100' }} h-10 animate-pulse"></div>
          </div>
        </template>

        {{-- Empty state --}}
        <template
          x-if="!productMainCategories.loading && (!productMainCategories.items || productMainCategories.items.length === 0)">
          <div
            class="{{ $rounded }} {{ $neutral['border'] ?? 'border-gray-300' }} flex flex-col items-center justify-center border border-dashed p-10 text-center">
            <svg class="mb-3 h-8 w-8 text-gray-400" fill="currentColor" viewBox="0 0 24 24">
              <path d="M12 7a5 5 0 100 10 5 5 0 000-10z" />
              <path
                d="M19 7h-1.18A3 3 0 0015 5h-6a3 3 0 00-2.82 2H5a2 2 0 00-2 2v6a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2z" />
            </svg>
            <p class="text-sm text-gray-700">{{ tenant_trans('lang.no_setting') }}</p>

            <div class="mt-4">
              <x-back::button :color="true" icon="fas fa-plus" on-click="productMainCategories.openAddModal()">
                {{ tenant_trans('lang.new_registration') }}
              </x-back::button>
            </div>
          </div>
        </template>

        {{-- Table --}}
        <div class="relative overflow-x-auto"
          x-show="!productMainCategories.loading && productMainCategories.items && productMainCategories.items.length > 0">
          @php
            $columns = [
                ['label' => 'ID', 'field' => 'id'],
                ['label' => 'メインカテゴリ名', 'field' => 'name'],
                ['label' => 'コード', 'field' => 'code'],
                ['label' => 'ワークフロー名前', 'field' => 'workflow_name'],
                ['label' => '並び順', 'field' => 'sort_order'],
                ['label' => '有効', 'field' => 'is_active', 'type' => 'bool'],
                ['label' => '説明', 'field' => 'description'],
                [
                    'label' => tenant_trans('product_main_categories.text_043'),
                    'field' => 'import_to_expense',
                    'type' => 'bool',
                ],
            ];
            $rowActions = [];

            $rowActions = [
                [
                    'icon' => 'fas fa-pencil',
                    'class' => 'text-gray-600 hover:text-gray-900 px-2 py-1',
                    'onClick' => 'productMainCategories.openEditModal(record.id)',
                ],
                [
                    'icon' => 'fas fa-trash',
                    'class' => 'text-red-500 hover:text-red-700 px-2 py-1',
                    'onClick' => 'productMainCategories.deleteItem(record.id)',
                ],
            ];

          @endphp

          <x-back::table :actions="$rowActions" :columns="$columns" :key="'id'" :loading="'productMainCategories.loading'" :records="'productMainCategories.items'">
            {{-- ★ Custom cell for "name" column with type badge --}}
            <x-slot:cell_name>
              <div class="flex items-center gap-2">
                {{-- main category name --}}
                <span x-text="record.name"></span>

                {{-- type badge --}}
                <template x-if="record.type_label">
                  <span
                    class="{{ $bg['50'] ?? 'bg-emerald-50' }} {{ $text['700'] ?? 'text-emerald-700' }} inline-flex items-center rounded-full px-2 py-0.5 text-[11px] font-medium">
                    <span x-text="record.type_label"></span>
                  </span>
                </template>
              </div>
            </x-slot:cell_name>
            <x-slot:caption>
              {{-- Left: totals / range --}}
              <div class="flex flex-wrap items-center gap-2">
                <span
                  class="{{ $neutral['border'] ?? 'border-gray-200' }} inline-flex items-center gap-1 rounded-full border border-gray-200 px-2.5 py-1 text-gray-700">
                  <i class="fas fa-database"></i>
                  <span>{{ tenant_trans('product_main_categories.text_009') }}</span>
                  <strong class="text-gray-900"
                    x-text="(() => {
 const s = productMainCategories || {};
 const total = Number(s.totalCount ?? 0);
 const from = Number(s.showingFrom ?? 0);
 const to = Number(s.showingTo ?? 0);

 return `全 ${total.toLocaleString()} 件中、${from.toLocaleString()}–${to.toLocaleString()} 件を表示`;
 })()"></strong>

                </span>

                <span
                  class="{{ $neutral['border'] ?? 'border-gray-200' }} inline-flex items-center gap-1 rounded-full border border-gray-200 px-2.5 py-1 text-gray-700">
                  <i class="fas fa-list-ol"></i>
                  <span>{{ tenant_trans('product_main_categories.display') }}</span>
                  <strong class="text-gray-900"
                    x-text="(() => {
 const s = productMainCategories || {};
 const from = Number(s.showingFrom ?? 0);
 const to = Number(s.showingTo ?? 0);
 return `${from.toLocaleString()}–${to.toLocaleString()}`;
 })()"></strong>
                  <span class="text-gray-500">/</span>
                  <span
                    x-text="(() => {
 const s = productMainCategories || {};
 const total = Number(s.totalCount ?? 0);
 return total.toLocaleString();
 })()"></span><span>{{ tenant_trans('product_main_categories.text_011') }}</span>
                </span>

                <template x-if="productMainCategories.searchKeyword">
                  <span
                    class="{{ $neutral['border'] ?? 'border-gray-200' }} inline-flex items-center gap-1 rounded-full border border-gray-200 px-2.5 py-1 text-gray-700">
                    <i class="fas fa-filter"></i>
                    <span>キーワード:</span>
                    <strong class="text-gray-900" x-text="productMainCategories.searchKeyword"></strong>
                  </span>
                </template>
              </div>

              {{-- Right: progress + reset --}}
              <div class="flex w-full items-center gap-3 md:w-72">
                <div class="w-full">
                  <div class="{{ $neutral['border'] ?? 'border-gray-200' }} h-2 overflow-hidden rounded-full border">
                    <div
                      :aria-valuenow="(() => {
                          const s = productMainCategories || {};
                          const to = Number(s.showingTo ?? 0);
                          const total = Number(s.totalCount ?? 0);
                          const pct = (!total || !to) ?
                              0 :
                              Math.round(Math.min(100, Math.max(0, (to / total) * 100)));
                      
                          return pct;
                      })()"
                      :style="(() => {
                          const s = productMainCategories || {};
                          const to = Number(s.showingTo ?? 0);
                          const total = Number(s.totalCount ?? 0);
                          const pct = (!total || !to) ?
                              0 :
                              Math.round(Math.min(100, Math.max(0, (to / total) * 100)));
                      
                          return `width: ${pct}%`;
                      })()"
                      :title="(() => {
                          const s = productMainCategories || {};
                          const to = Number(s.showingTo ?? 0);
                          const total = Number(s.totalCount ?? 0);
                          const pct = (!total || !to) ?
                              0 :
                              Math.round(Math.min(100, Math.max(0, (to / total) * 100)));
                      
                          return `${pct}%`;
                      })()"
                      aria-valuemax="100" aria-valuemin="0"
                      class="{{ $bgClass }} h-full transition-all duration-300" role="progressbar">
                    </div>
                  </div>

                  <div class="{{ $text['500'] ?? 'text-gray-500' }} mt-1 text-right text-xs"
                    x-text="(() => {
 const s = productMainCategories || {};
 const to = Number(s.showingTo ?? 0);
 const total = Number(s.totalCount ?? 0);
 const pct = (!total || !to)
 ? 0
 : Math.round(Math.min(100, Math.max(0, (to / total) * 100)));

 return `${pct}%`;
 })()">
                  </div>

                </div>

                <button @click="productMainCategories.clear()"
                  class="{{ $neutral['border'] ?? 'border-gray-300' }} {{ $text['700'] ?? 'text-gray-700' }} hover:{{ $text['900'] ?? 'text-gray-900' }} {{ $focusRing }} focus-visible:outline-hidden inline-flex items-center justify-center rounded-md border border-gray-200 px-2.5 py-1.5 text-xs"
                  type="button">
                  <i class="fas fa-rotate-left mr-1"></i>{{ tenant_trans('product_main_categories.reset') }}</button>
              </div>
            </x-slot:caption>
          </x-back::table>
        </div>

        {{-- Pagination (local to productMainCategories) --}}
        <div class="mt-4 flex flex-col items-center justify-between gap-3 text-sm text-gray-700 md:flex-row"
          x-show="productMainCategories.last_page_paginate > 1">
          {{-- Info --}}
          <div>
            <span
              x-text="`ページ ${productMainCategories.current_page_paginate} / ${productMainCategories.last_page_paginate}`"></span>
          </div>

          {{-- Controls --}}
          <div class="flex items-center gap-1">
            <button :disabled="productMainCategories.current_page_paginate <= 1"
              @click="productMainCategories.changePage(Math.max(1, productMainCategories.current_page_paginate - 1))"
              class="h-9 min-w-9 rounded-md border border-gray-300 px-3 text-xs text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40"
              type="button">{{ tenant_trans('product_main_categories.text_013') }}</button>

            <template :key="page" x-for="page in productMainCategories.pageNumbers">
              <button
                :class="page === productMainCategories.current_page_paginate ?
                    'border-{{ explode('-', $bgClass)[1] ?? 'emerald' }}-500 {{ $bg['50'] ?? 'bg-emerald-50' }} {{ $text['700'] ?? 'text-emerald-700' }}' :
                    'border-gray-300 text-gray-700 hover:bg-gray-50'"
                @click="productMainCategories.changePage(page)"
                class="h-9 min-w-9 rounded-md border border-gray-200 px-3 text-xs" type="button" x-text="page">
              </button>
            </template>

            <button :disabled="productMainCategories.current_page_paginate >= productMainCategories.last_page_paginate"
              @click="productMainCategories.changePage(Math.min(productMainCategories.last_page_paginate, productMainCategories.current_page_paginate + 1))"
              class="h-9 min-w-9 rounded-md border border-gray-300 px-3 text-xs text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40"
              type="button">
              次
            </button>
          </div>
        </div>
      </div>
    </div>
    @include('tenant.Back.modals.product_main_category.create')
    @include('tenant.Back.modals.product_main_category.edit')

  </div>
</section>
