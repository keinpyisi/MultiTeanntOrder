@php
  // Use theme system variables instead of parsing
  $buttonBgColor = $bgClass ?? 'bg-emerald-600';
  $segBase =
      'inline-flex items-center gap-1 px-4 py-2 text-sm font-medium transition focus:outline-hidden focus-visible:ring-2 focus-visible:ring-offset-2 active:brightness-95';
  $ringClass = $theme['focus_ring'] ?? 'focus-visible:ring-emerald-300';
  $focusBorder = $border['400'] ?? 'focus:border-emerald-400';
  $focusRing = $ring['300'] ?? 'focus:ring-emerald-300';
@endphp

<div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
  {{-- Left: View type segmented control (unchanged) --}}
  <div class="inline-flex overflow-hidden rounded-md border border-gray-300">
    {{-- List --}}
    <button :aria-pressed="viewType === 'list'"
      :class="viewType === 'list' ? '{{ $buttonBgColor }} text-white border-transparent' :
          'bg-white text-gray-700 hover:bg-gray-100'"
      @click="viewType = 'list'" class="{{ $segBase }} {{ $ringClass }}"
      title="{{ tenant_trans('toggles.text_010') }}" type="button">
      <svg aria-hidden="true" class="h-4 w-4" fill="none" stroke-width="2" stroke="currentColor" viewBox="0 0 24 24">
        <path d="M4 6h16M4 10h16M4 14h16M4 18h16" stroke-linecap="round" stroke-linejoin="round" />
      </svg>{{ tenant_trans('toggles.text_001') }}</button>

    {{-- Grid --}}
    <button :aria-pressed="viewType === 'grid'"
      :class="viewType === 'grid' ? '{{ $buttonBgColor }} text-white border-transparent' :
          'bg-white text-gray-700 hover:bg-gray-100'"
      @click="viewType = 'grid'" class="{{ $segBase }} {{ $ringClass }} border-l border-gray-300"
      title="{{ tenant_trans('toggles.text_011') }}" type="button">
      <svg aria-hidden="true" class="h-4 w-4" fill="none" stroke-width="2" stroke="currentColor" viewBox="0 0 24 24">
        <path d="M4 6h7v7H4V6zm9 0h7v7h-7V6zM4 15h7v7H4v-7zm9 0h7v7h-7v-7z" stroke-linecap="round"
          stroke-linejoin="round" />
      </svg>{{ tenant_trans('toggles.text_002') }}</button>
  </div>

  {{-- Right: Sort field + order --}}
  <div class="flex flex-wrap items-center gap-2">
    {{-- Sort field (whitelisted to your backend) --}}
    <label class="sr-only" for="sortBy">{{ tenant_trans('toggles.text_003') }}</label>
    <div class="relative">
      <select
        class="{{ $focusBorder }} {{ $focusRing }} shadow-xs focus:outline-hidden w-44 appearance-none rounded-md border border-gray-300 bg-white px-3 py-2 pr-9 text-sm text-gray-800 focus:ring-2"
        id="sortBy"
        style="appearance: none; -webkit-appearance: none; -moz-appearance: none; background-image: none;"
        x-model="form.sort_by">
        <option value="updated_at">{{ tenant_trans('toggles.text_004') }}</option>
        <option value="created_at">{{ tenant_trans('toggles.text_005') }}</option>
        <option value="product_cd">{{ tenant_trans('toggles.text_006') }}</option>
        <option value="inventory">{{ tenant_trans('toggles.text_007') }}</option>
      </select>
      <svg class="pointer-events-none absolute right-2 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" fill="none"
        stroke-width="2" stroke="currentColor" viewBox="0 0 24 24">
        <path d="M6 9l6 6 6-6" stroke-linecap="round" stroke-linejoin="round" />
      </svg>
    </div>

    {{-- Order segmented: ASC / DESC --}}
    <div class="inline-flex overflow-hidden rounded-md border border-gray-300">
      <button :aria-pressed="form.sort_order === 'asc'"
        :class="form.sort_order === 'asc' ? '{{ $buttonBgColor }} text-white' : 'bg-white text-gray-700 hover:bg-gray-100'"
        @click="form.sort_order = 'asc'" class="{{ $segBase }} {{ $ringClass }}" type="button">
        <svg aria-hidden="true" class="h-4 w-4" fill="none" stroke-width="2" stroke="currentColor"
          viewBox="0 0 24 24">
          <path d="M12 5l-4 4h8l-4-4zM4 15h16" stroke-linecap="round" stroke-linejoin="round" />
        </svg>{{ tenant_trans('toggles.text_008') }}</button>
      <button :aria-pressed="form.sort_order === 'desc'"
        :class="form.sort_order === 'desc' ? '{{ $buttonBgColor }} text-white' : 'bg-white text-gray-700 hover:bg-gray-100'"
        @click="form.sort_order = 'desc'" class="{{ $segBase }} {{ $ringClass }} border-l border-gray-300"
        type="button">
        <svg aria-hidden="true" class="h-4 w-4" fill="none" stroke-width="2" stroke="currentColor"
          viewBox="0 0 24 24">
          <path d="M4 9h16M12 19l4-4H8l4 4z" stroke-linecap="round" stroke-linejoin="round" />
        </svg>{{ tenant_trans('toggles.text_009') }}</button>
    </div>
  </div>
</div>
