@extends('tenant.Back.layouts.master')

@section('content')
  @php
    // --- Theme Variables ---
    $isDark = $theme['is_dark'] ?? false;
    $headingText = $neutral['textStrong'] ?? 'text-gray-900';
    $subtleText = $neutral['textSubtle'] ?? 'text-gray-700';
    $mutedText = $neutral['textMuted'] ?? 'text-gray-500';
    $faintText = $neutral['textFaint'] ?? 'text-gray-400';
    $panelBorder = $neutral['border'] ?? 'border-gray-200';
    $bgSoft = $neutral['bgSoft'] ?? 'bg-gray-50';
    $surfaceCard = $surface['card'] ?? 'bg-white';
    $surfacePanel = $surface['panel'] ?? 'bg-white/90';

    $bgClass = $bgClass ?? ($theme['bgClass'] ?? 'bg-emerald-600');
    $textOnBrand = $textOnBrand ?? ($theme['textOnBrand'] ?? 'text-white');
    $focusRing =
        $theme['focus_ring'] ?? 'focus-visible:ring-emerald-500 focus-visible:ring-2 focus-visible:ring-offset-2';

    // legacy mapping
    $rounded = $rounded ?? ($theme['rounded'] ?? 'rounded-md');

    // Button inactive classes for metric buttons
    $btnInactiveClass = $isDark
        ? '!bg-gray-800 !text-gray-200 border !border-gray-700 px-3 py-2 !rounded-md font-semibold'
        : '!bg-white !text-black border !border-gray-300 px-3 py-2 !rounded-md font-semibold';

    $btnActiveClass = '!bg-emerald-800 !text-white !border-transparent px-3 py-2 !rounded-md font-semibold';
  @endphp

  <style>
    [x-cloak] {
      display: none !important;
    }

    /* ===== Loading overlay (modern) ===== */
    .ux-overlay {
      position: absolute;
      inset: 0;
      display: grid;
      place-items: center;
      background: {{ $isDark ? 'rgba(0, 0, 0, .6)' : 'rgba(255, 255, 255, .72)' }};
      backdrop-filter: blur(6px);
      -webkit-backdrop-filter: blur(6px);
    }

    .ux-card {
      width: min(420px, calc(100% - 2rem));
      border: 1px solid {{ $isDark ? 'rgba(255, 255, 255, .1)' : 'rgba(0, 0, 0, .08)' }};
      background: {{ $isDark ? 'rgba(30, 41, 59, .95)' : 'rgba(255, 255, 255, .88)' }};
      border-radius: 14px;
      box-shadow: 0 10px 30px rgba(0, 0, 0, .2);
      overflow: hidden;
    }

    .ux-card__top {
      display: flex;
      gap: 12px;
      align-items: center;
      padding: 14px 16px;
    }

    .ux-spinner {
      width: 18px;
      height: 18px;
      border-radius: 999px;
      border: 2px solid {{ $isDark ? 'rgba(255, 255, 255, .14)' : 'rgba(0, 0, 0, .14)' }};
      border-top-color: {{ $isDark ? 'rgba(255, 255, 255, .8)' : 'rgba(0, 0, 0, .55)' }};
      animation: uxSpin 0.8s linear infinite;
    }

    @keyframes uxSpin {
      to {
        transform: rotate(360deg);
      }
    }

    .ux-title {
      font-weight: 700;
      font-size: 13px;
      color: {{ $isDark ? 'rgba(226, 232, 240, .9)' : 'rgba(15, 23, 42, .9)' }};
      line-height: 1.2;
    }

    .ux-sub {
      font-size: 11px;
      color: {{ $isDark ? 'rgba(148, 163, 184, .95)' : 'rgba(100, 116, 139, .95)' }};
      margin-top: 2px;
    }

    .ux-skel {
      padding: 0 16px 14px 16px;
    }

    .ux-line {
      height: 10px;
      border-radius: 999px;
      background: rgba(148, 163, 184, .25);
      position: relative;
      overflow: hidden;
      margin-top: 10px;
    }

    .ux-line:nth-child(1) {
      width: 85%;
    }

    .ux-line:nth-child(2) {
      width: 72%;
    }

    .ux-line:nth-child(3) {
      width: 56%;
    }

    .ux-line::after {
      content: "";
      position: absolute;
      inset: 0;
      transform: translateX(-100%);
      background: linear-gradient(90deg, transparent, rgba(255, 255, 255, .65), transparent);
      animation: uxShimmer 1.2s ease-in-out infinite;
    }

    @keyframes uxShimmer {
      100% {
        transform: translateX(100%);
      }
    }
  </style>

  <div class="mx-auto max-w-6xl space-y-6 py-6" x-data="product_expenses(@js([
    'langs' => $langs ?? [],
    'visibility' => $visible ?? [],
    'endpoints' => [
        'categories' => route('tenant.api.categories.tree', ['tenant' => current_tenant()]),
        'summary' => route('tenant.api.third_order.calculate_product_expenses_by_invoice_months', ['tenant' => current_tenant()]),
        'monthly_trend' => route('tenant.api.third_order.calculate_product_expenses_monthly_trend_products_by_invoice_months', ['tenant' => current_tenant()]),
    ],
    'from' => request('from', ''),
    'to' => request('to', ''),
    'category' => request('category', ''),
    'sort_order' => request('sort_order', 'asc'),
    'per_page' => request('per_page', 20),
    'defaultMetric' => 'total_with_tax',
    'brandBg' => $bgClass,
    'brandText' => $textOnBrand,
]))" x-init="init()">

    <section class="{{ $rounded }} {{ $panelBorder }} {{ $surfacePanel }} shadow-xs space-y-5 border">
      <div class="p-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
          <div>
            <h3 class="{{ $headingText }} text-lg font-semibold">{{ tenant_trans('supplier_index.text_001') }}</h3>
            <p class="{{ $mutedText }} mt-1 text-xs">{{ tenant_trans('supplier_index.text_002') }}</p>
          </div>

          {{-- Metric buttons --}}
          <div class="{{ $rounded }} {{ $bgSoft }} inline-flex gap-1 p-1 text-xs">
            <div :class="metric === 'total_with_tax' ? 'shadow-xs' : ''" class="{{ $rounded }} transition">
              <button @click="metric='total_with_tax'; $nextTick(() => redraw())"
                class="rounded-md px-3 py-2 font-semibold" type="button"
                x-bind:class="metric === 'total_with_tax' ? `${brandBg} ${brandText}` :
                    '{{ $surfaceCard }} {{ $subtleText }} border {{ $panelBorder }} hover:{{ $bgSoft }}'">
                {{ tenant_trans('lang.tax_included_total') }}
              </button>
            </div>

            <div :class="metric === 'accounted_total_price' ? 'shadow-xs' : ''" class="{{ $rounded }} transition">
              <button @click="metric='accounted_total_price'; $nextTick(() => redraw())"
                class="rounded-md px-3 py-2 font-semibold" type="button"
                x-bind:class="metric === 'accounted_total_price' ? `${brandBg} ${brandText}` :
                    '{{ $surfaceCard }} {{ $subtleText }} border {{ $panelBorder }} hover:{{ $bgSoft }}'">
                {{ tenant_trans('lang.amount') }}
              </button>
            </div>

            <div :class="metric === 'quantity' ? 'shadow-xs' : ''" class="{{ $rounded }} transition">
              <button @click="metric='quantity'; $nextTick(() => redraw())" class="rounded-md px-3 py-2 font-semibold"
                type="button"
                x-bind:class="metric === 'quantity' ? `${brandBg} ${brandText}` :
                    '{{ $surfaceCard }} {{ $subtleText }} border {{ $panelBorder }} hover:{{ $bgSoft }}'">
                {{ tenant_trans('lang.quantity') }}
              </button>
            </div>
          </div>
        </div>
      </div>

      {{-- ================== Search Conditions ================== --}}
      <div class="{{ $rounded }} {{ $panelBorder }} {{ $surfaceCard }} mt-5 border">
        <div class="p-4">
          <div class="grid gap-4 md:grid-cols-4">
            <div>
              <label
                class="{{ $mutedText }} mb-1 block text-xs font-medium">{{ tenant_trans('supplier_index.text_003') }}</label>
              <input
                class="{{ $rounded }} {{ $panelBorder }} {{ $surfaceCard }} {{ $headingText }} {{ $focusRing }} focus-visible:outline-hidden w-full border border-gray-200 px-3 py-2 text-sm"
                lang="{{ str_replace('_', '-', app()->getLocale()) }}" type="date" x-model="filters.from" />
            </div>

            <div>
              <label
                class="{{ $mutedText }} mb-1 block text-xs font-medium">{{ tenant_trans('supplier_index.text_004') }}</label>
              <input
                class="{{ $rounded }} {{ $panelBorder }} {{ $surfaceCard }} {{ $headingText }} {{ $focusRing }} focus-visible:outline-hidden w-full border border-gray-200 px-3 py-2 text-sm"
                lang="{{ str_replace('_', '-', app()->getLocale()) }}" type="date" x-model="filters.to" />
            </div>

            {{-- Category Tree --}}
            <div class="relative">
              <label
                class="{{ $mutedText }} mb-1 block text-xs font-medium">{{ tenant_trans('supplier_index.category') }}</label>

              <button @click="categoryTreeOpen = !categoryTreeOpen; if(categoryTreeOpen) ensureCategoryTreeLoaded()"
                class="{{ $panelBorder }} {{ $surfaceCard }} {{ $headingText }} {{ $focusRing }} focus:outline-hidden flex w-full items-center justify-between rounded-md border border-gray-200 px-3 py-2 text-sm focus:ring-2"
                type="button">
                <span class="truncate" x-text="selectedCategoryLabel || @js(tenant_trans('supplier_index.all'))"></span>
                <svg class="{{ $faintText }} h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
                  <path clip-rule="evenodd"
                    d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.94a.75.75 0 111.08 1.04l-4.24 4.5a.75.75 0 01-1.08 0l-4.24-4.5a.75.75 0 01.02-1.06z"
                    fill-rule="evenodd" />
                </svg>
              </button>

              <div @click.outside="categoryTreeOpen = false" @click.stop
                class="{{ $panelBorder }} {{ $surfaceCard }} absolute z-50 mt-2 w-full rounded-lg border border-gray-200 shadow-lg"
                x-cloak x-show="categoryTreeOpen">

                <div class="{{ $panelBorder }} flex items-center justify-between border-b px-3 py-2">
                  <button @click="clearCategory()"
                    class="{{ $subtleText }} hover:{{ $headingText }} text-xs font-medium"
                    type="button">{{ tenant_trans('supplier_index.all') }}</button>

                  <div class="flex items-center gap-2">
                    <button @click="expandAllCategories()" class="{{ $mutedText }} hover:{{ $headingText }} text-xs"
                      type="button">{{ tenant_trans('supplier_index.text_007') }}</button>
                    <button @click="collapseAllCategories()"
                      class="{{ $mutedText }} hover:{{ $headingText }} text-xs"
                      type="button">{{ tenant_trans('supplier_index.text_008') }}</button>
                  </div>
                </div>

                <div class="max-h-80 overflow-auto p-1">
                  <template x-if="categoryTreeLoading">
                    <div class="{{ $mutedText }} px-3 py-3 text-sm">{{ tenant_trans('supplier_index.text_009') }}
                    </div>
                  </template>

                  <template x-if="!categoryTreeLoading && visibleCategoryNodes.length === 0">
                    <div class="{{ $mutedText }} px-3 py-3 text-sm">{{ tenant_trans('supplier_index.text_010') }}
                    </div>
                  </template>

                  <template :key="n.key" x-for="n in visibleCategoryNodes">
                    <div :class="stripAnyPrefix(String(filters.category)) === String(n.id) ? '{{ $bgSoft }}' : ''"
                      class="hover:{{ $bgSoft }} flex w-full items-center gap-2 rounded-md px-2 py-2 text-sm">
                      <span :style="`width:${(n.depth * 14)}px`" class="shrink-0"></span>

                      <button :aria-label="{{ tenant_trans('supplier_index.text_043') }}"
                        @click.stop="toggleCategoryNode(n)" class="hover:{{ $bgSoft }} shrink-0 rounded-sm p-1"
                        type="button" x-show="n.hasChildren">
                        <svg :class="expandedCategoryKeys.has(n.key) ? 'rotate-0' : '-90'"
                          class="{{ $faintText }} h-4 w-4 transition-transform duration-150" fill="currentColor"
                          viewBox="0 0 20 20">
                          <path clip-rule="evenodd"
                            d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.94a.75.75 0 111.08 1.04l-4.24 4.5a.75.75 0 01-1.08 0l-4.24-4.5a.75.75 0 01.02-1.06z"
                            fill-rule="evenodd" />
                        </svg>
                      </button>

                      <span class="inline-block h-4 w-4 shrink-0" x-show="!n.hasChildren"></span>

                      <button :title="n.name" @click="selectCategoryNode(n)"
                        class="{{ $headingText }} min-w-0 flex-1 truncate text-left" type="button">
                        <span x-text="n.name"></span>
                        <span class="{{ $faintText }} ml-2 text-[10px]"
                          x-show="n.hasChildren">{{ tenant_trans('supplier_index.text_011') }}</span>
                      </button>

                      <span class="{{ $faintText }} shrink-0 text-xs"
                        x-show="!n.hasChildren">{{ tenant_trans('supplier_index.select') }}</span>
                    </div>
                  </template>
                </div>
              </div>
            </div>

            <div class="flex flex-col">
              <label
                class="{{ $mutedText }} mb-1 block text-xs font-medium">{{ tenant_trans('supplier_index.text_013') }}</label>
              <select
                class="{{ $rounded }} {{ $panelBorder }} {{ $surfaceCard }} {{ $headingText }} {{ $focusRing }} focus-visible:outline-hidden w-full border border-gray-200 px-3 py-2 text-sm"
                x-model="filters.sort_order">
                <option value="asc">{{ tenant_trans('supplier_index.text_014') }}</option>
                <option value="desc">{{ tenant_trans('supplier_index.text_015') }}</option>
              </select>

              <div class="mt-2 flex justify-end gap-2">
                <button @click="resetFilters()"
                  class="{{ $rounded }} {{ $panelBorder }} {{ $surfaceCard }} {{ $subtleText }} hover:{{ $bgSoft }} shadow-xs focus-visible:outline-hidden border border-gray-200 px-3 py-2 text-sm font-semibold transition"
                  type="button">{{ tenant_trans('supplier_index.reset') }}</button>

                <x-back::button icon="fas fa-search" label="{{ tenant_trans('supplier_index.search') }}"
                  onClick="applyFilters()" size="sm"
                  x-bind:class="`${brandBg} ${brandText} border-transparent`" />
              </div>
            </div>
          </div>
        </div>
      </div>

      {{-- ================== Top10 ================== --}}
      <div class="mt-5">
        <div class="{{ $rounded }} {{ $panelBorder }} {{ $surfaceCard }} border">
          <div class="{{ $panelBorder }} flex flex-wrap items-center justify-between gap-3 border-b px-4 py-3">
            <div>
              <p class="{{ $headingText }} text-sm font-semibold">{{ tenant_trans('supplier_index.text_017') }}</p>
              <p class="{{ $mutedText }} text-xs" x-text="metricLabel"></p>
            </div>

            <div class="flex items-center gap-2">
              <div class="{{ $rounded }} {{ $bgSoft }} inline-flex gap-1 p-1 text-xs">
                <button
                  :class="topTab === 'monthly_graph' ? `${brandBg} ${brandText}` :
                      '{{ $surfaceCard }} {{ $subtleText }} border {{ $panelBorder }} hover:{{ $bgSoft }}'"
                  @click="switchTopTab('monthly_graph')"
                  class="{{ $rounded }} px-3 py-2 font-semibold transition"
                  type="button">{{ tenant_trans('supplier_index.text_018') }}</button>

                <button
                  :class="topTab === 'graph' ? `${brandBg} ${brandText}` :
                      '{{ $surfaceCard }} {{ $subtleText }} border {{ $panelBorder }} hover:{{ $bgSoft }}'"
                  @click="switchTopTab('graph')" class="{{ $rounded }} px-3 py-2 font-semibold transition"
                  type="button">{{ tenant_trans('supplier_index.text_019') }}</button>

                <button
                  :class="topTab === 'list' ? `${brandBg} ${brandText}` :
                      '{{ $surfaceCard }} {{ $subtleText }} border {{ $panelBorder }} hover:{{ $bgSoft }}'"
                  @click="switchTopTab('list')" class="{{ $rounded }} px-3 py-2 font-semibold transition"
                  type="button">{{ tenant_trans('supplier_index.list') }}</button>

              </div>

              <template x-if="topTab==='list'">
                <input
                  class="{{ $rounded }} {{ $panelBorder }} {{ $surfaceCard }} {{ $headingText }} {{ $focusRing }} focus-visible:outline-hidden w-56 border border-gray-200 px-3 py-2 text-sm"
                  placeholder="{{ tenant_trans('supplier_index.text_045') }}" type="text"
                  x-model.debounce.250ms="q" />
              </template>
            </div>
          </div>

          <div class="p-3">
            {{-- Graph --}}
            <div class="relative" x-show="topTab==='graph'">
              <div class="mb-2 flex justify-end">
                <select @change="onTopNChange()"
                  class="{{ $panelBorder }} {{ $surfaceCard }} {{ $headingText }} focus:outline-hidden ml-2 rounded-sm border border-gray-200 px-2 py-1 text-sm"
                  x-model.number="topN">
                  <template :key="String(opt)" x-for="opt in topNOptions">
                    <option :value="opt"
                      x-text="@js(tenant_trans('lang.top_n_items')) + opt + @js(tenant_trans('lang.items_suffix'))"></option>
                  </template>
                </select>
              </div>
              <div class="h-80 w-full" x-ref="chart"></div>

              <div class="ux-overlay" x-cloak x-show="top10Loading">
                <div class="ux-card">
                  <div class="ux-card__top">
                    <div class="ux-spinner"></div>
                    <div>
                      <div class="ux-title">{{ tenant_trans('supplier_index.text_021') }}</div>
                      <div class="ux-sub" x-show="top10Slow">{{ tenant_trans('supplier_index.text_022') }}</div>
                    </div>
                  </div>
                  <div class="ux-skel">
                    <div class="ux-line"></div>
                    <div class="ux-line"></div>
                    <div class="ux-line"></div>
                  </div>
                </div>
              </div>

              <template x-if="!top10Loading && rows.length === 0">
                <div
                  class="{{ $rounded }} {{ $panelBorder }} {{ $bgSoft }} {{ $mutedText }} mt-4 border border-dashed px-3 py-4 text-center text-xs">
                  {{ tenant_trans('supplier_index.text_023') }}</div>
              </template>
            </div>

            {{-- List (Top10) --}}
            <div class="relative" x-cloak x-show="topTab==='list'">
              <div class="max-h-[420px] overflow-auto">
                <x-back::table :columns="$table_cols" key="product_product_id" loading="top10Loading" records="top10Rows" />
              </div>

              <div class="ux-overlay" x-cloak x-show="top10Loading">
                <div class="ux-card">
                  <div class="ux-card__top">
                    <div class="ux-spinner"></div>
                    <div>
                      <div class="ux-title">{{ tenant_trans('supplier_index.text_024') }}</div>
                      <div class="ux-sub" x-show="top10Slow">{{ tenant_trans('supplier_index.text_025') }}</div>
                    </div>
                  </div>
                  <div class="ux-skel">
                    <div class="ux-line"></div>
                    <div class="ux-line"></div>
                    <div class="ux-line"></div>
                  </div>
                </div>
              </div>

              <div class="{{ $bgSoft }} {{ $panelBorder }} mt-3 flex justify-end border-t px-4 py-3">
                <div class="text-right">
                  <p class="{{ $mutedText }} text-xs">{{ tenant_trans('supplier_index.text_026') }}</p>
                  <p class="{{ $headingText }} text-lg font-semibold" x-text="money(top10Total)"></p>
                </div>
              </div>

              <div class="flex items-center gap-2 px-1 pt-2">
                <span class="{{ $mutedText }} text-xs">{{ tenant_trans('supplier_index.text_027') }}</span>

                <select @change="onTopNChange()"
                  class="{{ $panelBorder }} {{ $surfaceCard }} {{ $headingText }} focus:outline-hidden ml-2 rounded-sm border border-gray-200 px-2 py-1 text-sm"
                  x-model.number="topN">
                  <template :key="String(opt)" x-for="opt in topNOptions">
                    <option :value="opt"
                      x-text="@js(tenant_trans('lang.top_n_items')) + opt + @js(tenant_trans('lang.items_suffix'))"></option>
                  </template>
                </select>
                <button :disabled="!canTopPrev()" @click="topPrevPage()"
                  class="{{ $panelBorder }} {{ $surfaceCard }} {{ $subtleText }} hover:{{ $bgSoft }} rounded-sm border border-gray-200 px-3 py-1 text-sm disabled:opacity-50"
                  type="button">{{ tenant_trans('supplier_index.text_028') }}</button>
                <button :disabled="!canTopNext()" @click="topNextPage()"
                  class="{{ $panelBorder }} {{ $surfaceCard }} {{ $subtleText }} hover:{{ $bgSoft }} rounded-sm border border-gray-200 px-3 py-1 text-sm disabled:opacity-50"
                  type="button">{{ tenant_trans('supplier_index.text_029') }}</button>
              </div>
            </div>
            {{-- Monthly Trend Graph (NEW TAB) --}}
            <div class="relative" x-cloak x-show="topTab==='monthly_graph'">
              <div class="mb-2 flex items-center justify-between">
                <p class="{{ $mutedText }} text-xs">
                  {{ tenant_trans('lang.monthly_trend_invoice') }} <span x-text="metricLabel"></span>
                </p>

                {{-- optional: show legend hint --}}
                <p class="{{ $faintText }} text-xs">{{ tenant_trans('supplier_index.text_030') }}</p>
              </div>

              <div class="h-80 w-full" x-ref="monthlyChart"></div>

              <div class="ux-overlay" x-cloak x-show="monthlyLoading">
                <div class="ux-card">
                  <div class="ux-card__top">
                    <div class="ux-spinner"></div>
                    <div>
                      <div class="ux-title">{{ tenant_trans('supplier_index.text_031') }}</div>
                      <div class="ux-sub" x-show="monthlySlow">{{ tenant_trans('supplier_index.text_032') }}</div>
                    </div>
                  </div>
                  <div class="ux-skel">
                    <div class="ux-line"></div>
                    <div class="ux-line"></div>
                    <div class="ux-line"></div>
                  </div>
                </div>
              </div>

              <template x-if="!monthlyLoading && (monthly.months.length===0 || monthly.series.length===0)">
                <div
                  class="{{ $rounded }} {{ $panelBorder }} {{ $bgSoft }} {{ $mutedText }} mt-4 border border-dashed px-3 py-4 text-center text-xs">
                  {{ tenant_trans('supplier_index.text_033') }}</div>
              </template>
            </div>

          </div>
        </div>
      </div>

      {{-- ================== Full list ================== --}}
      <div class="mt-6">
        <div class="{{ $rounded }} {{ $panelBorder }} {{ $surfaceCard }} border">
          <div class="{{ $panelBorder }} flex flex-wrap items-center justify-between gap-2 border-b px-4 py-3">
            <p class="{{ $headingText }} text-sm font-semibold">{{ tenant_trans('supplier_index.text_034') }}</p>

            <input
              class="{{ $rounded }} {{ $panelBorder }} {{ $surfaceCard }} {{ $headingText }} {{ $focusRing }} focus-visible:outline-hidden w-56 border border-gray-200 px-3 py-2 text-sm"
              placeholder="{{ tenant_trans('supplier_index.text_046') }}" type="text"
              x-model.debounce.250ms="q" />
          </div>

          <div class="relative">
            <div class="max-h-[70vh] overflow-auto">
              <x-back::table :columns="$table_cols" key="product_product_id" loading="loading" records="filteredRows" />
            </div>

            <div class="ux-overlay" x-cloak x-show="loading">
              <div class="ux-card">
                <div class="ux-card__top">
                  <div class="ux-spinner"></div>
                  <div>
                    <div class="ux-title">{{ tenant_trans('supplier_index.text_035') }}</div>
                    <div class="ux-sub" x-show="slow">{{ tenant_trans('supplier_index.text_036') }}</div>
                  </div>
                </div>
                <div class="ux-skel">
                  <div class="ux-line"></div>
                  <div class="ux-line"></div>
                  <div class="ux-line"></div>
                </div>
              </div>
            </div>
          </div>

          <div class="{{ $bgSoft }} {{ $panelBorder }} flex justify-end border-t px-4 py-3">
            <div class="text-right">
              <p class="{{ $mutedText }} text-xs">{{ tenant_trans('supplier_index.text_037') }}</p>
              <p class="{{ $headingText }} text-lg font-semibold">
                <span x-text="money(footerFilteredOrAllTotal)"></span>
                {{-- <span class="text-gray-400"> / </span>
 <span x-text="money(footerAllTotal)"></span> --}}
              </p>

            </div>
          </div>

          <div
            class="{{ $bgSoft }} {{ $panelBorder }} flex items-center justify-between border-t px-4 py-3 text-sm">
            <div class="{{ $subtleText }}">
              <span x-text="meta.total"></span>{{ tenant_trans('supplier_index.text_038') }}<span
                x-text="meta.page"></span> / <span
                x-text="meta.last_page"></span>{{ tenant_trans('supplier_index.text_039') }}
            </div>

            <div class="flex items-center gap-2">
              <span class="{{ $mutedText }} text-xs">{{ tenant_trans('supplier_index.text_040') }}</span>

              <select @change="onPerPageChange()"
                class="{{ $panelBorder }} {{ $surfaceCard }} {{ $headingText }} focus:outline-hidden ml-2 rounded-sm border border-gray-200 px-2 py-1 text-sm"
                x-model="perPage">
                <template :key="String(opt)" x-for="opt in perPageOptions">
                  <option :value="opt"
                    x-text="opt === 'all' ? @js(tenant_trans('lang.all_items')) : (opt + @js(tenant_trans('lang.items_suffix')))">
                  </option>
                </template>
              </select>

              <button :disabled="!canPrev()" @click="prevPage()"
                class="{{ $panelBorder }} {{ $surfaceCard }} {{ $subtleText }} hover:{{ $bgSoft }} rounded-sm border border-gray-200 px-3 py-1 disabled:opacity-50"
                type="button">{{ tenant_trans('supplier_index.text_041') }}</button>
              <button :disabled="!canNext()" @click="nextPage()"
                class="{{ $panelBorder }} {{ $surfaceCard }} {{ $subtleText }} hover:{{ $bgSoft }} rounded-sm border border-gray-200 px-3 py-1 disabled:opacity-50"
                type="button">{{ tenant_trans('supplier_index.text_042') }}</button>
            </div>
          </div>
        </div>
      </div>

    </section>
  </div>
@endsection
