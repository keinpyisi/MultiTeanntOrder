@php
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
@endphp
<div class="relative" x-data="{ metricH: 0, measure() { this.$nextTick(() => this.metricH = this.$refs.metric?.offsetHeight || 0) } }" x-init="measure();
window.addEventListener('resize', measure)">

  <!-- overlay loader -->
  <div class="{{ $isDark ? 'bg-black/60' : 'bg-white/60' }} absolute inset-0 z-30 flex items-center justify-center"
    x-show="tableLoading" x-transition:enter-end="opacity-100" x-transition:enter-start="opacity-0"
    x-transition:enter="transition-opacity duration-300" x-transition:leave-end="opacity-0"
    x-transition:leave-start="opacity-100" x-transition:leave="transition-opacity duration-300">
    <svg class="{{ $isDark ? 'text-gray-400' : 'text-gray-500' }} h-10 w-10 animate-spin" fill="none"
      viewBox="0 0 24 24">
      <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="4" stroke="currentColor"></circle>
      <path class="opacity-75" d="M4 12a8 8 0 018-8v8H4z" fill="currentColor"></path>
    </svg>
  </div>

  <!-- Sticky metrics bar -->
  <div
    class="{{ $panelBorder }} {{ $isDark ? 'bg-gray-900/95' : 'bg-white/95' }} supports-[backdrop-filter]:{{ $isDark ? 'bg-gray-900/70' : 'bg-white/70' }} shadow-xs sticky top-0 z-20 border-b backdrop-blur-sm"
    x-ref="metric">
    <div
      class="{{ $subtleText }} mb-0 flex flex-col gap-3 px-4 py-2 text-sm md:flex-row md:items-center md:justify-between">
      <div class="flex flex-wrap items-center gap-2">
        <span
          class="{{ $panelBorder }} inline-flex items-center gap-1 rounded-full border border-gray-200 px-2.5 py-1">
          <i class="fas fa-database"></i>
          <span>{{ tenant_trans('table.text_003') }}</span>
          <strong class="{{ $headingText }}" x-text="totalCount?.toLocaleString()"></strong>
        </span>

        <span
          class="{{ $panelBorder }} inline-flex items-center gap-1 rounded-full border border-gray-200 px-2.5 py-1">
          <i class="fas fa-list-ol"></i>
          <span>{{ tenant_trans('table.display') }}</span>
          <strong class="{{ $headingText }}"
            x-text="`${showingFrom?.toLocaleString()}–${showingTo?.toLocaleString()}`"></strong>
          <span class="{{ $mutedText }}">/</span>
          <span x-text="totalCount?.toLocaleString()"></span><span>{{ tenant_trans('table.text_005') }}</span>
        </span>

        <template
          x-if="ft.product_cd || ft.product_name || ft.size || filters.supplier_id || filters.dept_id || filters.category_id || filters.store_group_id">
          <span
            class="{{ $panelBorder }} inline-flex items-center gap-1 rounded-full border border-gray-200 px-2.5 py-1">
            <i class="fas fa-filter"></i>
            <span>{{ tenant_trans('table.text_006') }}</span>
          </span>
        </template>
      </div>

      <div class="flex w-full items-center gap-3 md:w-72">
        <div class="w-full">
          <div class="{{ $panelBorder }} h-2 overflow-hidden rounded-full border">
            <div :aria-valuenow="percentShownSoFar" :style="`width:${percentShownSoFar}%`"
              :title="`${percentShownSoFar}%`" aria-valuemax="100" aria-valuemin="0"
              class="{{ $bgClass }} h-full transition-all duration-300" role="progressbar"></div>
          </div>
          <div class="{{ $mutedText }} mt-1 text-right text-xs" x-text="`${percentShownSoFar}%`"></div>
        </div>

        <button @click="clear()"
          class="{{ $panelBorder }} {{ $subtleText }} hover:{{ $headingText }} focus-visible:outline-hidden inline-flex items-center justify-center rounded-md border border-gray-200 px-2.5 py-1.5 text-xs focus-visible:ring-2 focus-visible:ring-emerald-500"
          type="button">
          <i class="fas fa-rotate-left mr-1"></i>{{ tenant_trans('table.reset') }}</button>
      </div>
    </div>
  </div>

  <!-- Scrollable table -->
  <div class="max-h-[70vh] overflow-x-auto overflow-y-auto">
    <table class="{{ $panelBorder }} min-w-full table-auto text-sm">
      <thead class="{{ $isDark ? 'bg-gray-800' : 'bg-gray-50' }} {{ $subtleText }} sticky top-0 z-10">
        <tr>
          <th class="{{ $mutedText }} px-6 py-3 text-right text-xs font-medium uppercase tracking-wider">
            {{ tenant_trans('lang.col_actions') }}
          </th>
          <template :key="i" x-for="(col, i) in allColumns">
            <th :data-col-idx="i" :style="colWidths?.[i] ? `width:${colWidths[i]}px` : ''"
              class="{{ $mutedText }} px-6 py-3 text-left text-xs font-medium uppercase tracking-wider">
              <div class="flex items-center justify-between">
                <span x-text="col.label"></span>
                <div @mousedown="startResize($event, i)"
                  class="{{ $isDark ? 'bg-gray-700' : 'bg-gray-300' }} hover:{{ $isDark ? 'bg-gray-500' : 'bg-gray-600' }} h-full min-h-[20px] w-1 cursor-col-resize">
                </div>
              </div>
            </th>
          </template>
        </tr>
      </thead>

      <tbody class="{{ $panelBorder }} {{ $isDark ? 'bg-gray-900' : 'bg-white' }} {{ $headingText }}">
        <template :key="product?.product_id ?? index"
          x-for="(product, index) in (typeof products !== 'undefined' && Array.isArray(products) ? products : [])">
          <tr class="{{ $isDark ? 'hover:bg-gray-800/70' : 'hover:bg-gray-50/70' }}">
            <td class="whitespace-nowrap px-6 py-3 text-right">

              <x-back::button :icon="'fas fa-eye'" class="{{ $subtleText }} hover:{{ $headingText }} mr-2"
                on-click="openDetail(product.product_id)"></x-back::button>
              @has_any_permission([\App\Enums\Permission::EDIT_PRODUCT_MASTER])
                <x-back::button :icon="'fas fa-pencil'" class="{{ $subtleText }} hover:{{ $headingText }} mr-2"
                  on-click="openEdit(product.product_id)"></x-back::button>
                <button @click="deleteProduct(product.product_id)" class="text-red-600 hover:text-red-900">
                  <i class="fas fa-trash h-4 w-4"></i>
                </button>
              @endhas_any_permission
            </td>

            <template :key="i" x-for="(col, i) in allColumns">
              @include('tenant.Back.tabs.product.dynamic_product')
            </template>
          </tr>
        </template>
      </tbody>
    </table>
  </div>
</div>
