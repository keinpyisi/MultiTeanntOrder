@extends('tenant.Back.layouts.master')

@section('content')
  @php
    // Request-derived values (kept)
    $input = request()->input('translations.ja.product', []);
    $normal = [];
    $visible = request()->input('visibility.product', []);
    foreach ($input as $key => $value) {
        $normal[$key] = $value;
    }
    $productCount = count($normal);

    // ===== Theme tokens (safe fallbacks) =====
    $isDark = $theme['is_dark'] ?? false;
    $hue = $neutralHue ?? 'slate';
    $headingText = $neutral['textStrong'] ?? 'text-gray-900';
    $subtleText = $neutral['textSubtle'] ?? 'text-gray-700';
    $mutedText = $neutral['textMuted'] ?? 'text-gray-500';
    $faintText = $neutral['textFaint'] ?? 'text-gray-400';
    $surfaceCard = $surface['card'] ?? 'bg-white';
    $panelBorder = $neutral['border'] ?? 'border-gray-200';
    $bgSoft = $neutral['bgSoft'] ?? 'bg-gray-50';
    $inputBg = $isDark ? "bg-{$hue}-950/40" : 'bg-white';

    $themeColor = $theme['name'] ?? 'emerald';
    $focusRing =
        $theme['focus_ring'] ?? "focus-visible:ring-{$themeColor}-500 focus-visible:ring-2 focus-visible:ring-offset-2";
    $focusBorder500 = "focus:border-{$themeColor}-500";
    $focusRing200 = "focus:ring-{$themeColor}-200";

    $inputStyle = "w-full rounded-md border {$panelBorder} {$inputBg} px-3 py-2 text-sm {$headingText} placeholder:text-gray-400 focus:outline-hidden focus:ring-2 {$focusRing200} {$focusBorder500}";
    $spinnerColor = "text-{$themeColor}-600";
  @endphp
  <script>
    window.productVisibility = @json($visible);
  </script>
  <div class="mx-auto max-w-7xl px-4 py-6" x-data="master_products_index()" x-init="init()">
    @include('tenant.Back.modals.product.edit')
    @include('tenant.Back.modals.product.detail')

    @include('tenant.Back.components.global_loading')

    <div class="{{ $panelBorder }} {{ $surface['panel'] ?? 'bg-white/90' }} shadow-xs rounded-xl border">
      <div class="p-6">
        <!-- Header -->
        <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
          <div>
            <h2 class="{{ $headingText }} text-2xl font-semibold tracking-tight">{{ tenant_trans('index.text_134') }}</h2>
          </div>
          <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
            <div class="flex items-center gap-2">
              <x-back::button :disabled="'categoryTreeLoading'" icon="fas fa-file-upload" label="{{ tenant_trans('lang.csv_import') }}"
                on-click="isCsvImportOpen = true" />
              <x-back::button :disabled="'categoryTreeLoading'" icon="fas fa-file-download" label="{{ tenant_trans('lang.csv_export') }}"
                loadingText="{{ tenant_trans('lang.csv_export_loading') }}" loading="csvExportLoading"
                on-click="confirmCsvExport()" />
            </div>
            @has_any_permission([\App\Enums\Permission::EDIT_PRODUCT_MASTER])
              <x-back::button :color="true" :disabled="'categoryTreeLoading'" icon="fas fa-plus"
                label="{{ tenant_trans('lang.new_registration') }}" on-click="openAdd()" />
            @endhas_any_permission
          </div>
        </div>

        <!-- Search (置き換え) -->
        <div @keydown.window.enter="applySearch()" @keydown.window.escape="clear()"
          @keydown.window="
 if ($event.key === '/' && !['INPUT','TEXTAREA','SELECT'].includes($event.target.tagName)) {
 $event.preventDefault(); $refs.pcd?.focus()
 }">
          <!-- 1行目：フリーワード（AND） -->
          <div class="pc:grid-cols-3 grid grid-cols-2 gap-3">
            <div class="pc:col-span-1 col-span-2">
              <label
                class="{{ $subtleText }} mb-1 block text-xs font-medium">{{ tenant_trans('index.text_135') }}</label>
              <input class="{{ $inputStyle }}" placeholder="{{ tenant_trans('index.text_140') }}" type="search"
                x-model="ft.product_cd" x-ref="pcd" />
            </div>
            <div>
              <label
                class="{{ $subtleText }} mb-1 block text-xs font-medium">{{ tenant_trans('index.text_136') }}</label>
              <input class="{{ $inputStyle }}" placeholder="{{ tenant_trans('index.text_141') }}" type="search"
                x-model="ft.product_name" />
            </div>
            <div>
              <label
                class="{{ $subtleText }} mb-1 block text-xs font-medium">{{ tenant_trans('index.text_036') }}</label>
              <input class="{{ $inputStyle }}" placeholder="{{ tenant_trans('index.text_142') }}" type="search"
                x-model="ft.size" />
            </div>
          </div>

          <!-- 2行目：プルダウン（AND） -->
          <div class="pc:grid-cols-4 mt-3 grid grid-cols-2 gap-3">
            <div>
              <label
                class="{{ $subtleText }} mb-1 block text-xs font-medium">{{ tenant_trans('index.supplier') }}</label>
              <select class="{{ $inputStyle }}" x-model="filters.supplier_id">
                <option value="">{{ tenant_trans('index.all') }}</option>
                <template :key="id" x-for="(name, id) in suppliers">
                  <option :value="id" x-text="name"></option>
                </template>
              </select>
            </div>

            <div>
              <label
                class="{{ $subtleText }} mb-1 block text-xs font-medium">{{ tenant_trans('index.text_138') }}</label>
              <select class="{{ $inputStyle }}" x-model="filters.dept_id">
                <option value="">{{ tenant_trans('index.all') }}</option>
                <template :key="id" x-for="(name, id) in depts">
                  <option :value="id" x-text="name"></option>
                </template>
              </select>
            </div>

            <div class="relative">
              <label
                class="{{ $subtleText }} mb-1 block text-xs font-medium">{{ tenant_trans('index.text_139') }}</label>

              <!-- Trigger -->
              <button @click="categoryTreeOpen = !categoryTreeOpen; if(categoryTreeOpen) ensureCategoryTreeLoaded()"
                class="{{ $inputStyle }} flex items-center justify-between" type="button">
                <span class="truncate" x-text="selectedCategoryLabel || @js(tenant_trans('index.all'))"></span>

                <svg class="h-4 w-4 opacity-50" fill="currentColor" viewBox="0 0 20 20">
                  <path clip-rule="evenodd"
                    d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.94a.75.75 0 111.08 1.04l-4.24 4.5a.75.75 0 01-1.08 0l-4.24-4.5a.75.75 0 01.02-1.06z"
                    fill-rule="evenodd" />
                </svg>
              </button>

              <!-- Panel -->
              <div @click.outside="categoryTreeOpen = false" @click.stop
                class="{{ $panelBorder }} {{ $inputBg }} absolute z-50 mt-1 max-h-64 w-full overflow-y-auto rounded-lg border border-gray-200 shadow-xl"
                x-cloak x-show="categoryTreeOpen">
                <div class="p-1">
                  <!-- Tree Content -->
                  <div
                    class="flex items-center justify-between border-b p-2 pb-1 text-xs font-semibold opacity-70 grayscale">
                    <span>{{ tenant_trans('index.category') }}</span>
                    <button @click="clearCategoryFilter()" class="text-xs decoration-dotted hover:underline"
                      type="button">
                      {{ tenant_trans('index.clear') }}
                    </button>
                  </div>

                  <div class="mt-1 space-y-0.5">
                    <template x-if="categoryTreeLoading">
                      <div class="p-4 text-center text-xs italic text-gray-400">
                        <i class="fas fa-circle-notch fa-spin mr-1"></i> Loading...
                      </div>
                    </template>

                    <template :key="n.key" x-for="n in visibleCategoryNodes">
                      <div :class="filters.category_id === n.token ? 'bg-indigo-50 text-indigo-700' : 'hover:bg-gray-100'"
                        :style="`padding-left: ${n.depth * 1}rem`"
                        class="group flex items-center gap-1 rounded-sm px-2 py-1.5 transition-colors">

                        <!-- Toggle -->
                        <div class="flex h-4 w-4 items-center justify-center">
                          <template x-if="n.hasChildren">
                            <button @click.stop="toggleCategoryNode(n)"
                              class="flex h-full w-full items-center justify-center rounded-sm hover:bg-gray-200/50"
                              type="button">
                              <svg :class="expandedCategoryKeys.has(n.key) ? 'rotate-90' : ''"
                                class="h-3 w-3 transition-transform" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path d="M9 5l7 7-7 7" stroke-linecap="round" stroke-linejoin="round"
                                  stroke-width="2.5" />
                              </svg>
                            </button>
                          </template>
                        </div>

                        <!-- Node Label -->
                        <button :title="n.name" @click="selectCategoryNode(n)"
                          class="flex-1 truncate text-left text-sm" type="button">
                          <span x-text="n.name"></span>
                        </button>

                        <!-- Active check -->
                        <template x-if="filters.category_id === n.token">
                          <svg class="h-4 w-4 text-indigo-500" fill="currentColor" viewBox="0 0 20 20">
                            <path clip-rule="evenodd"
                              d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z"
                              fill-rule="evenodd" />
                          </svg>
                        </template>
                      </div>
                    </template>
                  </div>
                </div>
              </div>
            </div>

            <div>
              <label
                class="{{ $subtleText }} mb-1 block text-xs font-medium">{{ tenant_trans('index.text_122') }}</label>
              <select class="{{ $inputStyle }}" x-model="filters.store_group_id">
                <option value="">{{ tenant_trans('index.all') }}</option>
                <template :key="id" x-for="(name, id) in store_groups">
                  <option :value="id" x-text="name"></option>
                </template>
              </select>
            </div>

            {{-- <div>
              <label
                class="{{ $subtleText }} mb-1 block text-xs font-medium">{{ tenant_trans('lang.supplier_store_group_label') !== 'lang.supplier_store_group_label' ? tenant_trans('lang.supplier_store_group_label') : 'サプライヤーストアグループ' }}</label>
              <select class="{{ $inputStyle }}" x-model="filters.supplier_store_group_id">
                <option value="">{{ tenant_trans('index.all') }}</option>
                <template :key="id" x-for="(name, id) in supplier_store_groups">
                  <option :value="id" x-text="name"></option>
                </template>
              </select>
            </div>
          </div> --}}

            <!-- 操作ボタン -->
            <div class="mt-3 flex flex-col gap-2 sm:flex-row sm:items-center">
              <x-back::button icon="fas fa-eraser" on-click="clear()"
                type="button">{{ tenant_trans('index.clear') }}</x-back::button>
              <x-back::button :color="true" :loading="'loading'" icon="fas fa-search" loading="loading"
                on-click="applySearch()">
                {{ tenant_trans('lang.search') }}
              </x-back::button>
            </div>

            <!-- 有効フィルタのチップ表示 -->
            <div class="mt-2 flex flex-wrap items-center gap-2 text-xs"
              x-show="ft.product_cd || ft.product_name || ft.size || filters.supplier_id || filters.dept_id || filters.category_id || filters.store_group_id || filters.supplier_store_group_id"
              x-transition>
              <span class="{{ $mutedText }}">{{ tenant_trans('lang.applied_filters') }}:</span>
              <template x-if="ft.product_cd"><span
                  class="rounded-full border border-gray-200 px-2 py-0.5">{{ tenant_trans('lang.product_code') }}:
                  <strong x-text="ft.product_cd"></strong></span></template>
              <template x-if="ft.product_name"><span
                  class="{{ $panelBorder }} {{ $subtleText }} rounded-full border border-gray-200 px-2 py-0.5">{{ tenant_trans('lang.product_name') }}:
                  <strong x-text="ft.product_name"></strong></span></template>
              <template x-if="ft.size"><span
                  class="{{ $panelBorder }} {{ $subtleText }} rounded-full border border-gray-200 px-2 py-0.5">{{ tenant_trans('lang.size') }}:
                  <strong x-text="ft.size"></strong></span></template>
              <template x-if="filters.supplier_id"><span
                  class="rounded-full border border-gray-200 px-2 py-0.5">{{ tenant_trans('lang.supplier') }}: <strong
                    x-text="suppliers[filters.supplier_id]"></strong></span></template>
              <template x-if="filters.dept_id"><span
                  class="rounded-full border border-gray-200 px-2 py-0.5">{{ tenant_trans('lang.dept') }}: <strong
                    x-text="depts[filters.dept_id]"></strong></span></template>
              <template x-if="filters.category_id"><span
                  class="rounded-full border border-gray-200 px-2 py-0.5">{{ tenant_trans('lang.category') }}: <strong
                    x-text="selectedCategoryLabel"></strong></span></template>
              <template x-if="filters.store_group_id"><span
                  class="{{ $panelBorder }} {{ $subtleText }} rounded-full border border-gray-200 px-2 py-0.5">{{ tenant_trans('lang.store_group') }}:
                  <strong x-text="store_groups[filters.store_group_id]"></strong></span></template>
              <template x-if="filters.supplier_store_group_id"><span
                  class="{{ $panelBorder }} {{ $subtleText }} rounded-full border border-gray-200 px-2 py-0.5">{{ tenant_trans('lang.supplier_store_group_label') !== 'lang.supplier_store_group_label' ? tenant_trans('lang.supplier_store_group_label') : 'サプライヤーストアグループ' }}:
                  <strong x-text="supplier_store_groups[filters.supplier_store_group_id]"></strong></span></template>
            </div>
          </div>
          {{-- <div class="mb-4 border-b border-gray-200">
  <nav aria-label="Tabs" class="-mb-px flex snap-x snap-mandatory gap-6 overflow-x-auto px-1 pb-1">
  <button :aria-current='currentTab.id === "all" ? "page" : undefined'
  :class='currentTab.id === "all" ?
  "border-b-2 {{ \Illuminate\Support\Str::of($bgClass)->replace('bg-', 'border-') }} text-gray-900" :
  "border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300"'
  @click='showTab("all","all")'
  class="snap-start whitespace-nowrap border-b-2 px-1 py-3 text-sm font-medium">
  {{ tenant_trans('lang.all') }}
  </button>

  @foreach ($categories as $category)
  @php
  $catId = $category['category_id'];
  $catName = $category['category_name'];
  @endphp

  <button :aria-current="currentTab.id === @js($catId) ? 'page' : undefined"
  :class="currentTab.id === @js($catId) ?
  'border-b-2 {{ \Illuminate\Support\Str::of($bgClass)->replace('bg-', 'border-') }} text-gray-900' :
  'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'"
  @click="showTab(@js($catId), @js($catName))"
  class="snap-start whitespace-nowrap border-b-2 px-1 py-3 text-sm font-medium">
  {{ $catName }}
  </button>
  @endforeach

  </nav>
  </div> --}}

          <!-- Tab context hint -->
          <div class="{{ $subtleText }} mb-3 text-sm">
            {{ tenant_trans('lang.displaying') }}: <span class="{{ $headingText }} font-medium"
              x-text="(currentTab && currentTab.name) ? currentTab.name : 'all'"></span>
          </div>

          <!-- Loading skeleton -->
          <template x-if="loading">
            <div class="space-y-2">
              <div class="{{ $isDark ? 'bg-gray-800' : 'bg-gray-100' }} h-10 animate-pulse rounded-md"></div>
              <div class="{{ $isDark ? 'bg-gray-800' : 'bg-gray-100' }} h-10 animate-pulse rounded-md"></div>
              <div class="{{ $isDark ? 'bg-gray-800' : 'bg-gray-100' }} h-10 animate-pulse rounded-md"></div>
            </div>
          </template>

          <!-- Table -->
          <div x-show="!loading">
            @include('tenant.Back.tabs.product.table')
          </div>

          <!-- Pagination -->
          @include('tenant.Back.layouts.paginate')

          <!-- Actions row -->
          <div class="mt-4 flex flex-wrap items-center justify-between gap-2">
            @has_any_permission([\App\Enums\Permission::EDIT_PRODUCT_MASTER])
              <div class="flex items-center gap-2">
                <x-back::button :disabled="'categoryTreeLoading'" icon="fas fa-file-upload" label="{{ tenant_trans('lang.csv_import') }}"
                  on-click="isCsvImportOpen = true" />
                <x-back::button :disabled="'categoryTreeLoading'" icon="fas fa-file-download"
                  label="{{ tenant_trans('lang.csv_export') }}"
                  loadingText="{{ tenant_trans('lang.csv_export_loading') }}" loading="csvExportLoading"
                  on-click="confirmCsvExport()" />
              </div>
            @endhas_any_permission
            @has_any_permission([\App\Enums\Permission::EDIT_PRODUCT_MASTER])
              <x-back::button :color="true" :disabled="'categoryTreeLoading'" icon="fas fa-plus"
                label="{{ tenant_trans('lang.new_registration') }}" on-click="openAdd()" />
            @endhas_any_permission
          </div>

          <!-- Modals -->

        </div>

      </div>
      @include('tenant.Back.modals.product.import')
      @include('tenant.Back.modals.product.create')
      @include('tenant.Back.modals.product.export')

      @include('tenant.Back.modals.product.confirmation')
    </div>
  @endsection
