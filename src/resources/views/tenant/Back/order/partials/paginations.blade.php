@php
  // Use theme system variables instead of parsing
  $brandBg = $bgClass ?? 'bg-emerald-600';
  $brandRing = $ring['600'] ?? 'ring-emerald-600';
  $brandText = $text['600'] ?? 'text-emerald-600';

  // Active/inactive bundles to avoid quote hell inside x-bind:class
  $activePageClasses = "{$brandBg} text-white font-bold ring-1 {$brandRing} ring-offset-1";
  $inactivePageClasses = 'text-gray-700 hover:bg-gray-200';
@endphp

<!-- Pagination -->
<div class="mt-6 flex items-center justify-center gap-2"
  x-show="pagination?.last_page_paginate && pagination.last_page_paginate > 1">
  <!-- Prev -->
  <button :disabled="pagination.current_page <= 1" @click="loadProducts(Math.max(1, (pagination.current_page || 1) - 1))"
    aria-label="{{ tenant_trans('paginations.text_006') }}"
    class="h-9 w-12 shrink-0 rounded-sm border border-gray-200 px-2 py-1 text-sm transition disabled:cursor-not-allowed disabled:opacity-50"
    type="button">{{ tenant_trans('paginations.text_001') }}</button>

  <!-- Page numbers (smart pagination with ellipsis) -->
  <div class="no-scrollbar flex max-w-full overflow-x-auto rounded-sm border border-gray-200 px-1 py-1">
    <template :key="`page-${idx}-${page}`"
      x-for="(page, idx) in (() => {
 const p = pagination || {};
 const total = Number(p.last_page_paginate) || 1;
 const current = Number(p.current_page) || 1;
 const delta = 2;
 const range = [];

 if (total <= 1) return [1];

 if (total <= 7) {
 for (let i = 1; i <= total; i++) range.push(i);
 return range;
 }

 range.push(1);

 const left = Math.max(2, current - delta);
 const right = Math.min(total - 1, current + delta);

 if (left > 2) range.push(-1); // -1 indicates ellipsis

 for (let i = left; i <= right; i++) range.push(i);

 if (right < total - 1) range.push(-1);

 range.push(total);
 return range;
 })()">
      <div class="contents">
        <template x-if="page !== -1">
          <button :aria-current="pagination.current_page === page ? 'page' : null"
            :class="pagination.current_page === page ? '{{ $activePageClasses }}' : '{{ $inactivePageClasses }}'"
            @click="loadProducts(page)"
            class="focus:outline-hidden mx-1 flex h-9 w-9 shrink-0 items-center justify-center rounded-sm text-sm transition focus-visible:ring-2 focus-visible:ring-offset-2"
            type="button">
            <span x-text="page"></span>
          </button>
        </template>
        <template x-if="page === -1">
          <span class="mx-1 flex h-9 w-9 shrink-0 items-center justify-center text-sm text-gray-400">...</span>
        </template>
      </div>
    </template>
  </div>

  <!-- Next -->
  <button :disabled="pagination.current_page >= pagination.last_page_paginate"
    @click="loadProducts(Math.min(pagination.last_page_paginate, (pagination.current_page || 1) + 1))"
    aria-label="{{ tenant_trans('paginations.text_007') }}"
    class="h-9 w-12 shrink-0 rounded-sm border border-gray-200 px-2 py-1 text-sm transition disabled:cursor-not-allowed disabled:opacity-50"
    type="button">
    次
  </button>
</div>

<!-- Info -->
<div class="mt-2 text-center text-sm text-gray-500" x-show="pagination?.total">
  {{ tenant_trans('paginations.text_002') }}<span
    x-text="pagination.total"></span>{{ tenant_trans('paginations.text_003') }}<span
    x-text="pagination.from || 0"></span>{{ tenant_trans('paginations.text_004') }}<span
    x-text="pagination.to || 0"></span>{{ tenant_trans('paginations.text_005') }}</div>
