@extends('tenant.Back.layouts.master')

@section('content')
  @php
    // theme-safe fallbacks
    $theme = $theme ?? [];
    $isDark = $theme['is_dark'] ?? false;
    $surface = $surface ?? ($theme['surface'] ?? []);
    $neutral = $neutral ?? ($theme['neutral'] ?? []);
    $bg = $bg ?? ($theme['bg'] ?? []);
    $text = $text ?? ($theme['text'] ?? []);

    // IMPORTANT: bring bgClass & textOnBrand from theme
    $bgClass = $bgClass ?? ($theme['bgClass'] ?? 'bg-emerald-600');
    $brandBg = $bgClass; // Map to brandBg for template usage
    $textOnBrand = $textOnBrand ?? ($theme['textOnBrand'] ?? 'text-white');

    // neutral hue fallback
    $neutralHue = $theme['config']['source']['neutral_hue'] ?? 'gray';
    $visible = request()->input('visibility.third_party_order', []);
    $langs = tenant_trans('lang.third_party_order');

    $hasSummaryPermission = !empty($summaryTabs);

    // Theme Variables
    $containerBg = $surface['panel'] ?? 'bg-white/90';
    $headingText = $neutral['textMuted'] ?? 'text-gray-900';
    $labelText = $neutral['textFaint'] ?? 'text-gray-500';
    $inputText = $neutral['textMuted'] ?? 'text-gray-900';
    $inputBg = $surface['card'] ?? 'bg-white';
    $inputBorder = $neutral['border'] ?? 'border-gray-300';
    $panelBorder = $neutral['border'] ?? 'border-gray-200';
    $iconColor = $neutral['textFaint'] ?? 'text-gray-400';
    $hoverBg = $neutral['bgSoft'] ?? 'hover:bg-gray-50';
    $activeBg = $neutral['bgSoft'] ?? 'bg-indigo-50'; // For selected tree item fallback
  @endphp

  <div class="mx-auto max-w-6xl space-y-6 py-6" x-data="expense_dashboard({
      visibility: @js($visible),
      langs: @js($langs),
      summaryTabs: @js($summaryTabs),
      defaultChartTab: @js($hasSummaryPermission ? 'summary' : 'trend'),
      defaultAccountingMonth: @js($header_js_variables['defaultAccountingMonth'] ?? ''),
      cutoffDay: @js($header_js_variables['cutoffDay'] ?? 20),
  })" x-init="init()">

    {{-- ================== Search Conditions ================== --}}
    <section class="{{ $panelBorder }} {{ $containerBg }} shadow-xs rounded-xl border border-gray-200 px-6 py-5">
      <h2 class="{{ $headingText }} mb-4 text-lg font-semibold">{{ tenant_trans('index.text_094') }}</h2>

      <div class="grid gap-4 md:grid-cols-5">
        {{-- accounting_target_month --}}

        <div>
          <label class="{{ $labelText }} mb-1 block text-xs font-medium">{{ tenant_trans('index.text_095') }}</label>

          <div class="monthpicker-wrap relative">
            <input
              class="monthpicker {{ $inputBorder }} {{ $inputBg }} {{ $inputText }} w-full cursor-pointer rounded-md border border-gray-200 px-3 py-2 pr-10 text-sm"
              placeholder="{{ tenant_trans('index.text_119') }}" readonly type="text" x-ref="accountingMonth" />
          </div>

        </div>

        {{-- Category Tree --}}
        <div class="relative">
          <label class="{{ $labelText }} mb-1 block text-xs font-medium">{{ tenant_trans('index.category') }}</label>

          <!-- Trigger -->
          <button @click="toggleCategoryDropdown()"
            class="{{ $inputBorder }} {{ $inputBg }} {{ $inputText }} focus:outline-hidden flex w-full items-center justify-between rounded-md border border-gray-200 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500"
            type="button">
            <span class="truncate" x-text="selectedCategoryLabel || @js(tenant_trans('index.all'))"></span>

            <svg class="{{ $iconColor }} h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
              <path clip-rule="evenodd"
                d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.94a.75.75 0 111.08 1.04l-4.24 4.5a.75.75 0 01-1.08 0l-4.24-4.5a.75.75 0 01.02-1.06z"
                fill-rule="evenodd" />
            </svg>
          </button>

          <!-- Panel -->
          <div @click.outside="categoryTreeOpen = false" @click.stop
            class="{{ $panelBorder }} {{ $inputBg }} absolute z-50 mt-2 w-full rounded-lg border border-gray-200 shadow-lg"
            x-cloak x-show="categoryTreeOpen">

            <!-- Top actions -->
            <div class="{{ $panelBorder }} space-y-2 border-b px-3 py-2">
              <div class="flex items-center justify-between gap-2">
                <button @click="clearCategory()" class="{{ $labelText }} text-xs font-medium hover:text-gray-900"
                  type="button">{{ tenant_trans('index.all') }}</button>

                <!-- Tabs inside dropdown (single control UX) -->
                <div class="{{ $neutral['bgMuted'] ?? 'bg-gray-100' }} inline-flex rounded-lg p-1 text-[11px]">
                  <button
                    :class="categoryFilterMode === 'product'
                        ?
                        '{{ $brandBg }} text-white' :
                        '{{ $neutral['textMuted'] }} hover:text-black'"
                    @click="setCategoryFilterMode('product')" class="rounded-md px-2 py-1 font-medium leading-none"
                    type="button">商品</button>
                  <button
                    :class="categoryFilterMode === 'expense'
                        ?
                        '{{ $brandBg }} text-white' :
                        '{{ $neutral['textMuted'] }} hover:text-black'"
                    @click="setCategoryFilterMode('expense')" class="rounded-md px-2 py-1 font-medium leading-none"
                    type="button">経費</button>
                </div>
              </div>

              <!-- Product-only actions -->
              <div class="flex items-center justify-end gap-2" x-cloak x-show="categoryFilterMode === 'product'">
                <button @click="expandAllCategories()" class="{{ $labelText }} text-xs hover:text-gray-900"
                  type="button">{{ tenant_trans('index.text_098') }}</button>
                <button @click="collapseAllCategories()" class="{{ $labelText }} text-xs hover:text-gray-900"
                  type="button">{{ tenant_trans('index.text_099') }}</button>
              </div>

              <!-- Expense search -->
              <div class="flex items-center gap-2" x-cloak x-show="categoryFilterMode === 'expense'">
                <input @focus="ensureExpenseCategoriesLoaded()"
                  class="{{ $inputBorder }} {{ $inputBg }} {{ $inputText }} focus:outline-hidden w-full rounded-md border border-gray-200 px-3 py-2 text-sm focus:border-indigo-500 focus:ring-1 focus:ring-indigo-500"
                  placeholder="経費カテゴリを検索…" type="text" x-model="expenseCategorySearch" />
                <button @click="clearExpenseCategorySelection()"
                  class="{{ $panelBorder }} {{ $inputBg }} {{ $inputText }} rounded-md border border-gray-200 px-3 py-2 text-sm hover:bg-gray-50"
                  type="button">クリア</button>
              </div>
            </div>

            <!-- Product tree list -->
            <div class="max-h-80 overflow-auto p-1" x-cloak x-show="categoryFilterMode === 'product'">
              <template x-if="categoryTreeLoading">
                <div class="{{ $labelText }} px-3 py-3 text-sm">{{ tenant_trans('index.text_100') }}</div>
              </template>

              <template x-if="!categoryTreeLoading && visibleCategoryNodes.length === 0">
                <div class="{{ $labelText }} px-3 py-3 text-sm">{{ tenant_trans('index.text_101') }}</div>
              </template>

              <template :key="n.key" x-for="n in visibleCategoryNodes">
                <div :class="stripAnyPrefix(String(filters.category)) === String(n.id) ? '{{ $activeBg }}' : ''"
                  class="{{ $hoverBg }} flex w-full items-center gap-2 rounded-md px-2 py-2 text-sm">
                  <!-- indent -->
                  <span :style="`width:${(n.depth * 14)}px`" class="shrink-0"></span>

                  <!-- chevron: expand/collapse ONLY -->
                  <button :aria-label="{{ tenant_trans('index.text_120') }}" @click.stop="toggleCategoryNode(n)"
                    class="{{ $hoverBg }} shrink-0 rounded-sm p-1" type="button" x-show="n.hasChildren">
                    <!-- base icon = DOWN chevron; collapsed shows ">" by rotating left -->
                    <svg :class="expandedCategoryKeys.has(n.key) ? 'rotate-0' : '-rotate-90'"
                      class="{{ $iconColor }} h-4 w-4 transition-transform duration-150" fill="currentColor"
                      viewBox="0 0 20 20">
                      <path clip-rule="evenodd"
                        d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.94a.75.75 0 111.08 1.04l-4.24 4.5a.75.75 0 01-1.08 0l-4.24-4.5a.75.75 0 01.02-1.06z"
                        fill-rule="evenodd" />
                    </svg>
                  </button>

                  <!-- spacer so alignment stays when no children -->
                  <span class="inline-block h-4 w-4 shrink-0" x-show="!n.hasChildren"></span>

                  <!-- label: SELECT (parent or child) -->
                  <button :title="n.name" @click="selectCategoryNode(n)"
                    class="{{ $inputText }} min-w-0 flex-1 truncate text-left" type="button">
                    <span x-text="n.name"></span>
                    <span class="{{ $labelText }} ml-2 text-[10px]"
                      x-show="n.hasChildren">{{ tenant_trans('index.text_102') }}</span>
                  </button>

                  <!-- hint -->
                  <span class="{{ $labelText }} shrink-0 text-xs"
                    x-show="!n.hasChildren">{{ tenant_trans('index.select') }}</span>
                </div>
              </template>
            </div>

            <!-- Expense list -->
            <div class="max-h-80 overflow-auto p-2" x-cloak x-show="categoryFilterMode === 'expense'">
              <div class="{{ $labelText }} px-2 py-2 text-[11px]" x-cloak x-show="expenseCategoryLoading">
                {{ tenant_trans('index.text_100') }}
              </div>
              <template
                x-if="!expenseCategoryLoading && filteredExpenseCategoryOptions.length === 0 && expenseCategoryOptions.length">
                <div class="{{ $labelText }} px-2 py-2 text-[11px]">該当する経費カテゴリがありません</div>
              </template>

              <div class="space-y-1">
                <template :key="opt.id" x-for="opt in filteredExpenseCategoryOptions">
                  <button :class="filters.category === opt.token ? '{{ $activeBg }}' : ''"
                    @click="onExpenseCategorySelect(opt.token); categoryTreeOpen = false"
                    class="{{ $hoverBg }} {{ $inputText }} w-full rounded-md px-2 py-2 text-left text-sm"
                    type="button">
                    <span x-text="opt.name"></span>
                  </button>
                </template>
              </div>
            </div>
          </div>
        </div>
        <div>
          <x-back::select id="search_store" label="{{ tenant_trans('index.store') }}" size="md"
            x-model="filters.store">
            <option value="">{{ tenant_trans('index.all') }}</option>
            @foreach ($stores as $store)
              <option value="{{ $store['store_id'] }}">{{ $store['store_name'] }}</option>
            @endforeach
          </x-back::select>

        </div>
        {{-- Area search --}}
        <div>
          <x-back::select id="search_store_area" label="{{ tenant_trans('index.area') }}" size="md"
            x-model="filters.area">
            <option value="">{{ tenant_trans('index.all') }}</option>
            @foreach ($store_areas as $area)
              <option value="{{ $area['store_area_id'] }}">{{ $area['store_area_name'] }}</option>
            @endforeach
          </x-back::select>
        </div>

        {{-- Store select + search button --}}
        <div class="flex flex-col">
          <x-back::select id="search_store_group" label="{{ tenant_trans('index.text_122') }}" size="md"
            x-model="filters.store_group">
            <option value="">{{ tenant_trans('index.all') }}</option>
            @foreach ($store_groups as $group)
              <option value="{{ $group['store_group_id'] }}">{{ $group['group_name'] }}</option>
            @endforeach
          </x-back::select>

          <div class="mt-2 flex justify-end">
            <x-back::button @click="applyFilters()" icon="fas fa-search" label="{{ tenant_trans('index.search') }}"
              size="sm" x-bind:class="'{{ $brandBg }} text-white border-transparent'" />
          </div>
        </div>
      </div>
    </section>
    {{-- ================== Summary + Monthly Trend (Tabbed Full Width) ================== --}}
    @php
      $canSummary = !empty($summaryTabs);
    @endphp

    <section class="{{ $containerBg }} {{ $panelBorder }} shadow-xs rounded-xl border border-gray-200 px-6 py-5">
      {{-- Header + Tab Switch (LEFT, using x-back::button) --}}
      <div class="flex flex-col gap-3">
        <div class="flex flex-wrap items-center gap-3">
          {{-- === Global Loading Overlay === --}}
          @include('tenant.Back.components.global_loading')
          {{-- <div>
 <h2 class="text-lg font-semibold {{ $headingText }}">{{ tenant_trans('index.text_104') }}</h2>
 <p class="mt-1 text-xs {{ $labelText }}">{{ tenant_trans('index.text_105') }}</p>
 </div> --}}

          {{-- Tabs --}}
          <div class="{{ $neutral['bgMuted'] ?? 'bg-gray-100' }} inline-flex gap-1 rounded-lg p-1 text-xs">
            @if ($canSummary)
              <div :class="chartTab === 'summary' ? '{{ $inputBg }} shadow-sm' : ''"
                class="rounded-md transition">
                <x-back::button
                  class="inline-flex items-center justify-center rounded-md px-3.5 py-2 text-sm font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2"
                  onClick="
chartTab = 'summary';
$nextTick(() => {
if (typeof ensureSummaryRendered === 'function') ensureSummaryRendered();
if (typeof redrawSummaryChart === 'function') redrawSummaryChart();
});
"
                  x-bind:class="chartTab === 'summary'
                      ?
                      '{{ $brandBg }} text-white border border-transparent' :
                      '{{ $inputBg }} text-black border border-zinc-600 hover:bg-gray-100'">
                  {{ tenant_trans('lang.composition_ratio') }}
                </x-back::button>
              </div>
            @endif

            @has_any_permission([\App\Enums\Permission::VIEW_EXPENSE_MONTHLY_GRAPH])
              <div :class="chartTab === 'trend' ? '{{ $inputBg }} shadow-sm' : ''"
                class="rounded-md transition">
                <x-back::button
                  class="inline-flex items-center justify-center rounded-md px-3.5 py-2 text-sm font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2"
                  onClick="
chartTab = 'trend';
$nextTick(() => {
if (typeof ensureTrendRendered === 'function') ensureTrendRendered();
if (typeof redrawTrendChart === 'function') redrawTrendChart();
});
"
                  x-bind:class="chartTab === 'trend'
                      ?
                      '{{ $brandBg }} text-white border border-transparent shadow-xs' :
                      '{{ $inputBg }} text-black border border-zinc-600 hover:bg-gray-100'">
                  {{ tenant_trans('lang.monthly_trend') }}
                </x-back::button>
              </div>
            @endhas_any_permission
          </div>

        </div>
      </div>

      {{-- ===================== TAB: SUMMARY ===================== --}}
      @if ($canSummary)
        <div class="{{ $panelBorder }} {{ $inputBg }} relative mt-5 rounded-xl border" x-cloak
          x-show="chartTab === 'summary'">
          <div class="px-6 py-5">

            <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
              <div>
                <h3 class="{{ $headingText }} text-lg font-semibold">{{ tenant_trans('index.text_106') }}</h3>
                <p class="{{ $labelText }} mt-1 text-xs">{{ tenant_trans('index.text_107') }}</p>
              </div>

              {{-- Summary inner tabs (category/store/area) --}}
              <div class="{{ $neutral['bgMuted'] ?? 'bg-gray-100' }} inline-flex rounded-lg p-1 text-xs">
                <template :key="tab.key" x-for="tab in summaryTabs">
                  <div class="mr-1 last:mr-0">
                    <x-back::button
                      class="inline-flex items-center justify-center rounded-md px-3.5 py-2 text-sm font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2"
                      onClick="changeSummaryTab(tab.key)"
                      x-bind:class="activeSummaryTab === tab.key ?
                          '{{ $brandBg }} text-white border border-transparent shadow-xs' :
                          '{{ $inputBg }} text-black border border-zinc-600 hover:bg-gray-100'"
                      x-cloak>
                      <span x-text="tab.label"></span>
                    </x-back::button>
                  </div>
                </template>
              </div>
            </div>

            {{-- Summary Body --}}
            <div x-show="hasSummaryData">
              {{-- ✅ full width layout: chart + big table --}}
              <div class="grid gap-6 lg:grid-cols-5">
                {{-- Pie chart --}}
                <div class="lg:col-span-2">
                  <div class="{{ $panelBorder }} {{ $inputBg }} rounded-xl border border-gray-200 p-3">
                    <div class="h-80 w-full" x-ref="summaryChart"></div>
                  </div>
                </div>

                {{-- Table --}}
                <div class="overflow-hidden lg:col-span-3">
                  <div class="{{ $panelBorder }} {{ $inputBg }} rounded-xl border">
                    <div class="{{ $panelBorder }} border-b px-4 py-3">
                      <p class="{{ $headingText }} text-sm font-semibold">{{ tenant_trans('index.text_108') }}</p>
                    </div>

                    {{-- ✅ Taller + scroll so it’s clearly readable --}}
                    <div class="max-h-[360px] overflow-y-auto">
                      <div x-show="activeSummaryTab === 'main_category'">
                        <x-back::table :columns="[
                            ['label' => 'メインカテゴリ', 'field' => 'label'],
                            ['label' => '金額', 'field' => 'amount', 'type' => 'currency'],
                            ['label' => '比率', 'field' => 'ratioText'],
                        ]" key="uid" loading="loadingSummary"
                          records="categoryRows" />
                      </div>
                      <div x-show="activeSummaryTab === 'category'">
                        <x-back::table :columns="[
                            ['label' => 'カテゴリ', 'field' => 'label'],
                            ['label' => '金額', 'field' => 'amount', 'type' => 'currency'],
                            ['label' => '比率', 'field' => 'ratioText'],
                        ]" key="uid" loading="loadingSummary"
                          records="categoryRows" />
                      </div>
                      <div x-show="activeSummaryTab === 'parent_category'">
                        <x-back::table :columns="[
                            ['label' => '親カテゴリ', 'field' => 'label'],
                            ['label' => '金額', 'field' => 'amount', 'type' => 'currency'],
                            ['label' => '比率', 'field' => 'ratioText'],
                        ]" key="uid" loading="loadingSummary"
                          records="categoryRows" />
                      </div>

                      <div x-show="activeSummaryTab === 'store'">
                        <x-back::table :columns="[
                            ['label' => '順位', 'field' => 'rank'],
                            ['label' => '店舗名', 'field' => 'label'],
                            ['label' => '発注金額', 'field' => 'amount', 'type' => 'currency'],
                        ]" key="uid" loading="loadingSummary" records="storeRows" />
                      </div>

                      <div x-show="activeSummaryTab === 'area'">
                        <x-back::table :columns="[
                            ['label' => 'エリア', 'field' => 'label'],
                            ['label' => '金額', 'field' => 'amount', 'type' => 'currency'],
                            ['label' => '比率', 'field' => 'ratioText'],
                        ]" key="uid" loading="loadingSummary" records="areaRows" />
                      </div>

                    </div>
                    {{-- ✅ ONE fixed footer (not scrolling) --}}
                    <div
                      class="{{ $panelBorder }} {{ $neutral['bgMuted'] ?? 'bg-gray-50' }} flex justify-end border-t px-4 py-3">
                      <div class="text-right">
                        <p class="{{ $labelText }} text-xs">{{ tenant_trans('index.total') }}</p>
                        <p class="{{ $headingText }} text-lg font-semibold" x-text="summaryTotalAmountFormatted"></p>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            {{-- No data --}}
            <div class="flex items-center justify-center" x-cloak x-show="!hasSummaryData">
              <div
                class="{{ $panelBorder }} {{ $neutral['bgMuted'] ?? 'bg-gray-50' }}/70 {{ $labelText }} w-full rounded-lg border border-dashed px-4 py-10 text-center text-sm">
                <svg class="{{ $iconColor }} mx-auto mb-3 h-9 w-9" fill="none" stroke="currentColor"
                  viewBox="0 0 24 24">
                  <path d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" stroke-linecap="round" stroke-linejoin="round"
                    stroke-width="1.5" />
                </svg>
                <p>{{ tenant_trans('index.text_110') }}</p>
              </div>
            </div>
          </div>
        </div>
      @endif

      {{-- ===================== TAB: TREND ===================== --}}
      @has_any_permission([\App\Enums\Permission::VIEW_EXPENSE_MONTHLY_GRAPH])
        <div class="{{ $panelBorder }} {{ $inputBg }} relative mt-5 rounded-xl border" x-cloak
          x-show="chartTab === 'trend'">

          {{-- ✅ inner padding so content sits nicely inside border --}}
          <div class="px-6 py-5">
            {{-- Header + Toggle --}}
            <div class="flex flex-wrap items-start justify-between gap-3">
              <div>
                <h3 class="{{ $headingText }} text-lg font-semibold">{{ tenant_trans('index.text_111') }}</h3>
                <p class="{{ $labelText }} mt-1 text-xs">{{ tenant_trans('index.text_112') }}</p>
              </div>

              {{-- Toggle --}}
              <div class="flex items-center gap-2">
                <button
                  :class="trendMode === 'main'
                      ?
                      '{{ $brandBg }} text-white' :
                      '{{ $inputBg }} text-black border border-zinc-600 hover:bg-gray-100'"
                  @click="changeTrendMode('main')"
                  class="rounded-lg border border-gray-200 px-3 py-1.5 text-xs font-medium"
                  type="button">{{ tenant_trans('index.text_113') }}</button>

                <button
                  :class="trendMode === 'parent_category'
                      ?
                      '{{ $brandBg }} text-white' :
                      '{{ $inputBg }} text-black border border-zinc-600 hover:bg-gray-100'"
                  @click="changeTrendMode('parent_category')"
                  class="rounded-lg border border-gray-200 px-3 py-1.5 text-xs font-medium" type="button">親カテゴリ別</button>

                <button
                  :class="trendMode === 'category'
                      ?
                      '{{ $brandBg }} text-white' :
                      '{{ $inputBg }} text-black border border-zinc-600 hover:bg-gray-100'"
                  @click="changeTrendMode('category')"
                  class="rounded-lg border border-gray-200 px-3 py-1.5 text-xs font-medium"
                  type="button">{{ tenant_trans('index.text_114') }}</button>
              </div>
            </div>

            {{-- Chart area --}}
            <div class="relative mt-4 h-[360px]">
              <div class="h-full w-full" x-ref="trendChart"></div>

              {{-- Loading overlay --}}
              <div class="absolute inset-0 z-10 flex items-center justify-center" x-cloak x-show="trendLoading">
                <div
                  class="{{ $panelBorder }} {{ $containerBg }} shadow-xs w-full max-w-sm rounded-xl border border-gray-200 p-4">
                  <div class="flex items-center justify-between">
                    <p class="{{ $headingText }} text-sm font-semibold" x-text="trendLoadingMessage || '描画中…'"></p>
                    <p class="{{ $labelText }} text-xs" x-text="`${trendLoadingProgress}%`"></p>
                  </div>

                  <div class="{{ $neutral['bgMuted'] ?? 'bg-gray-200' }} mt-3 h-2 w-full overflow-hidden rounded-full">
                    <div :style="`width:${trendLoadingProgress}%`"
                      class="h-full rounded-full bg-blue-600 transition-all duration-300"></div>
                  </div>
                </div>
              </div>

              {{-- No data overlay --}}
              <div class="absolute inset-0 flex items-center justify-center" x-cloak
                x-show="!trendLoading && !hasTrendData">
                <div
                  class="{{ $panelBorder }} {{ $neutral['bgMuted'] ?? 'bg-gray-50' }}/70 {{ $labelText }} rounded-lg border border-dashed px-4 py-6 text-center text-xs">
                  <svg class="{{ $iconColor }} mx-auto mb-2 h-8 w-8" fill="none" stroke="currentColor"
                    viewBox="0 0 24 24">
                    <path d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" stroke-linecap="round" stroke-linejoin="round"
                      stroke-width="1.5" />
                  </svg>
                  <p>{{ tenant_trans('index.text_115') }}</p>
                </div>
              </div>

            </div>
          </div>
        </div>
      @endhas_any_permission
    </section>

    {{-- ▼▼ サマリー表 ＋ CSV ボタン（独立ブロック） ▼▼ --}}
    <div class="{{ $panelBorder }} {{ $containerBg }} shadow-xs mt-6 rounded-xl border border-gray-200 p-6">
      <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
        <h3 class="{{ $headingText }} text-lg font-semibold">{{ tenant_trans('index.text_116') }}</h3>

        <div class="flex items-center gap-2">
          @has_any_permission([\App\Enums\Permission::IMPORT_EXPENSE_DATA])
            <x-back::button :disabled="'categoryTreeLoading'" icon="fas fa-file-upload" label="{{ tenant_trans('lang.csv_import') }}"
              on-click="isCsvImportOpen = true" />
          @endhas_any_permission

          @has_any_permission([\App\Enums\Permission::EXPORT_EXPENSE_DATA])
            <x-back::button :disabled="'categoryTreeLoading'" icon="fas fa-file-download" label="{{ tenant_trans('lang.csv_export') }}"
              loadingText="{{ tenant_trans('lang.csv_export_loading') }}" loading="csvExportLoading"
              on-click="openCsvExportModal()" />
          @endhas_any_permission
        </div>
      </div>

      <x-back::table :actions="$table_actions" :columns="$table_cols" :currentUserId="current_user()->id" key="expense_id" loading="loading"
        records="availableExpenses" />
    </div>

    {{-- Paginate + Bulk Delete (same row, balanced) --}}
    <div class="mt-6">
      <div class="grid grid-cols-3 items-center">
        {{-- left spacer (keeps center truly centered) --}}
        <div></div>

        {{-- center paginate --}}
        <div class="flex justify-center">
          @include('tenant.Back.layouts.paginate')
        </div>

        {{-- right action --}}
        <div class="flex justify-end">
          <button @click="openBulkDeleteModal()"
            class="{{ $isDark ? 'border-rose-800 bg-rose-950/40 text-rose-400' : 'border-red-200 bg-white text-red-700' }} shadow-xs focus:outline-hidden inline-flex items-center gap-2 rounded-lg border border-gray-200 px-3 py-2 text-sm font-semibold transition-all hover:brightness-105 focus:ring-2 focus:ring-red-200 disabled:cursor-not-allowed disabled:opacity-50"
            type="button">
            <i class="fa-solid fa-trash-can text-[14px]"></i>
            <span class="hidden sm:inline">{{ tenant_trans('index.text_117') }}</span>
            <span class="sm:hidden">{{ tenant_trans('index.text_118') }}</span>
          </button>
        </div>
      </div>
    </div>

    @include('tenant.Back.modals.expense.import')
    @include('tenant.Back.modals.expense.export')
    @include('tenant.Back.modals.expense.detail')
    @include('tenant.Back.modals.expense.bulk_delete_file')
  </div>
@endsection
