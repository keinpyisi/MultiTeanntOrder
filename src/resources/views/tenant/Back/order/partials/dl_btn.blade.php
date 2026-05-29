@php
  // Use theme system variables instead of parsing
  $buttonBgColor = $bgClass ?? 'bg-emerald-600';
  $badgeTextColor = $text['600'] ?? 'text-emerald-600';
  $pressAll = $pressAll ?? 'active:brightness-95 active:scale-[.99]';
@endphp

<button
  :class="downloadCart.length === 0 ?
      'bg-gray-300 text-gray-700 cursor-not-allowed pointer-events-none' :
      '{{ $buttonBgColor }} text-white hover:brightness-95'"
  :disabled="downloadCart.length === 0" @click="openDownloadList()"
  class="{{ $pressAll }} focus:outline-hidden relative flex items-center gap-2 rounded-full px-4 py-2 text-sm transition focus-visible:ring-2 focus-visible:ring-offset-2"
  type="button">
  <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
    <path d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 4v12" stroke-linecap="round" stroke-linejoin="round"
      stroke-width="2" />
  </svg>{{ tenant_trans('dl_btn.download') }}<span
    class="{{ $badgeTextColor }} absolute -right-1 -top-1 flex h-5 w-5 items-center justify-center rounded-full bg-white text-xs"
    x-text="downloadCart.length"></span>
</button>
