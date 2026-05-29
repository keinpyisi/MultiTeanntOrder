@php
  // Safe brand bg for this view (uses shared theme var if present)
  $buttonBgColor =
      $buttonBgColor ??
      ($brandBg ?? (TenantContext::get(App\Enums\TenantContextKey::BUTTON_COLOR->value) ?? 'bg-emerald-600'));
@endphp

<div class="flex flex-col items-center justify-center gap-6 rounded-2xl p-12 text-center shadow-lg"
  style="min-height: 200px; background: transparent;" x-cloak x-show="!productLoading && products.length === 0">
  <svg class="animate-bounce-slow mx-auto h-20 w-20 stroke-black" fill="none" stroke-linecap="round"
    stroke-linejoin="round" stroke-width="1.5" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
    <circle cx="11" cy="11" r="7" />
    <line x1="21" x2="16.65" y1="21" y2="16.65" />
  </svg>

  <h3 class="drop-shadow-xs text-3xl font-extrabold text-black">{{ tenant_trans('not_found.text_001') }}</h3>

  <p class="max-w-md text-base leading-relaxed text-black/80">{{ tenant_trans('not_found.text_002') }}</p>

  <x-back::button
    class="{{ $buttonBgColor }} mt-6 rounded-sm px-6 py-2 text-sm font-semibold text-white hover:opacity-90"
    on-click="loadProducts()">{{ tenant_trans('not_found.text_003') }}</x-back::button>

</div>

<style>
  @keyframes bounce-slow {

    0%,
    100% {
      transform: translateY(0);
    }

    50% {
      transform: translateY(-10%);
    }
  }

  .animate-bounce-slow {
    animation: bounce-slow 3s ease-in-out infinite;
  }
</style>
