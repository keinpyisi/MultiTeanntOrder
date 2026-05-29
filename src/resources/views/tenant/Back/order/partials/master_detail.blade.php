{{-- ===== Build maps once (type → first layout, id → layout) ===== --}}
@php
  $layoutById = [];
  $layoutByType = [];

  foreach ($category_layout ?? [] as $L) {
      $cid = $L['category_id'] ?? null;
      $ctype = $L['category_type'] ?? null;

      if ($cid !== null) {
          $layoutById[$cid] = $L;
      }
      if ($ctype && !isset($layoutByType[$ctype])) {
          $layoutByType[$ctype] = $L; // first seen per type
      }
  }

  $knownCategoryIds = array_map('intval', array_keys($layoutById));
  $knownCategoryTypes = array_keys($layoutByType);

  $views = function (array $layout) {
      $list = 'tenant_custom_layout::' . ($layout['list_layout']['layout'] ?? '');
      $grid = 'tenant_custom_layout::' . ($layout['grid_layout']['layout'] ?? '');
      $detail = isset($layout['detail_layout']['layout'])
          ? 'tenant_custom_layout::' . $layout['detail_layout']['layout']
          : null;
      return [$list, $grid, $detail];
  };
@endphp

@if (!empty($category_layout))

  {{-- 1) TYPE-FIRST: render when current form.category_type has a layout --}}
  @foreach ($layoutByType as $type => $layout)
    @php [$listView, $gridView, $detailView] = $views($layout); @endphp

    <template x-if="form.category_type === @js($type) && viewType === 'list'">
      <div>
        @include($listView)
      </div>
    </template>

    <template x-if="form.category_type === @js($type) && viewType === 'grid'">
      <div>
        @include($gridView)
      </div>
    </template>

    <template x-if="form.category_type === @js($type)">
      <div>
        @if ($detailView)
          @include($detailView)
        @else
          @include('tenant.Back.order.partials.detail')
        @endif
      </div>
    </template>
  @endforeach

  {{-- 2) ID-FALLBACK: only when NO type layout matched --}}
  @foreach ($layoutById as $cid => $layout)
    @php [$listView, $gridView, $detailView] = $views($layout); @endphp

    <template
      x-if="(!@js($knownCategoryTypes).includes(form.category_type)) && (Number(form.category_id) === @js((int) $cid)) && viewType === 'list'">
      <div>
        @include($listView)
      </div>
    </template>

    <template
      x-if="(!@js($knownCategoryTypes).includes(form.category_type)) && (Number(form.category_id) === @js((int) $cid)) && viewType === 'grid'">
      <div>
        @include($gridView)
      </div>
    </template>

    <template
      x-if="(!@js($knownCategoryTypes).includes(form.category_type)) && (Number(form.category_id) === @js((int) $cid))">
      <div>
        @if ($detailView)
          @include($detailView)
        @else
          @include('tenant.Back.order.partials.detail')
        @endif
      </div>
    </template>
  @endforeach

@endif

{{-- 3) DEFAULT: neither type nor id has a layout --}}
<template
  x-if="
 !@js($knownCategoryTypes).includes(form.category_type) &&
 !@js($knownCategoryIds).includes(Number(form.category_id))
 ">
  <div x-cloak>
    <div x-show="viewType === 'list'">
      @include('tenant.Back.order.partials.list')
    </div>

    <div x-show="viewType === 'grid'">
      @include('tenant.Back.order.partials.grid')
    </div>

    @include('tenant.Back.order.partials.detail')
  </div>
</template>
