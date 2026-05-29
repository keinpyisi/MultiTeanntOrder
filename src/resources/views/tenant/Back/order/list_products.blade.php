{{-- resources/views/tenant/Back/order/index.blade.php --}}
@extends('tenant.Back.layouts.master')

@section('content')
  @php
    // ---- Theme (from theme_vars.php) + safe fallbacks -----------------------------------------
    // Example shared keys (if you View::share the result of theme_vars.php):
    // $bgClass, $text, $ring, $btn, $btnGhost, $pressAll, etc.
    // Use theme system variables that support gradients
    $brandBg = $bgClass ?? 'bg-emerald-600';
    $brandText600 = $text['600'] ?? 'text-emerald-600'; // Use theme text, don't convert from bg
$brandRing300 = $ring['300'] ?? 'ring-emerald-300'; // Use theme ring, don't convert from bg

    // Primary/ghost buttons (prefer shared; fall back to computed)
    $btnBrand =
        $btn ??
        implode(' ', [
            $brandBg,
            'inline-flex items-center justify-center rounded-md px-3 py-2 text-sm font-medium text-white',
            'hover:brightness-95 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-offset-2',
            $brandRing300,
            'disabled:opacity-50 disabled:cursor-not-allowed',
        ]);

    $btnGhostBase =
        $btnGhost ??
        'inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-3 py-2 text-sm font-medium text-gray-800 hover:bg-gray-50 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-offset-2';

    // Pressed feedback (if not shared)
    $pressAll = $pressAll ?? 'active:brightness-95 active:scale-[.99]';

    // -------------------------------------------------------------------------------------------

    // translations.ja.product が無い場合は空配列として扱う
    $input = request()->input('translations.ja.product', []);
    $normal = [];
    $visible = request()->input('visibility.product', []);
    foreach ($input as $key => $value) {
        $normal[$key] = $value;
    }
    $productCount = count($normal);

    $translations = TenantContext::get(App\Enums\TenantContextKey::TRANSLATIONS->value);
    $tenantFields = is_array($translations['ja']['product'] ?? null) ? $translations['ja']['product'] : [];
  @endphp

  <style>
    .loading svg polyline {
      fill: none;
      stroke-width: 3;
      stroke-linecap: round;
      stroke-linejoin: round;
    }

    .loading svg polyline#front,
    .loading svg polyline#front2 {
      stroke-dasharray: 48, 144;
      stroke-dashoffset: 192;
      animation: dash_682 2s linear infinite;
    }

    .loading svg polyline#front2 {
      animation-delay: 1s;
    }

    @keyframes dash_682 {
      72.5% {
        opacity: 0;
      }

      to {
        stroke-dashoffset: 0;
      }
    }

    @keyframes moveDeliveryCar {
      0% {
        transform: translateX(-100%);
        opacity: 0;
      }

      10% {
        opacity: 1;
      }

      90% {
        transform: translateX(110%);
        opacity: 1;
      }

      100% {
        opacity: 0;
      }
    }

    .animate-moveDeliveryCar {
      animation: moveDeliveryCar 2s linear infinite;
    }

    .no-scrollbar::-webkit-scrollbar {
      display: none;
    }

    .no-scrollbar {
      -ms-overflow-style: none;
      scrollbar-width: none;
    }
  </style>
  @php
    $knownCategoryIds = $layoutIndex['knownCategoryIds'] ?? [];
    $knownCategoryTypes = $layoutIndex['knownCategoryTypes'] ?? [];
  @endphp

  <script>
    window.__knownCategoryIds = @js($knownCategoryIds);
    window.__knownCategoryTypes = @js($knownCategoryTypes);
    window.productVisibility = @json($visible);
  </script>

  <div
    @tier-updated="
 if ($event.detail?.item?.product && $event.detail?.tier) {
 const it = $event.detail.item, t = $event.detail.tier;
 it.product = { ...it.product, default_price: Number(t.price||0), default_price_max_day: Number(t.max_day||0) };
 }
"
    class="container mx-auto px-4 py-6" x-data="order_index({
        defaultTax: @js(\App\Http\Facades\TenantContext::get(\App\Enums\TenantContextKey::DEFAULT_TAX->value))
    })" x-on:tier-updated.window="receiveTierUpdated($event)">
    @include('tenant.Back.components.global_loading')
    <input id="categoryLayoutsJson" type="hidden" value='@json($category_layout)'>
    <span x-cloak x-show="window.UserPermissions && window.UserPermissions.DL_STANDARD_ORDER_DATA">
      {{-- Always in DOM; opening is only via dl_btn which is shown only when UserPermissions.DL_STANDARD_ORDER_DATA is true. API still enforces permission. --}}
      @include('tenant.Back.modals.order.dl')
      @include('tenant.Back.modals.order.dl_cart')
    </span>

    <div class="mb-4 flex flex-wrap items-center justify-between gap-4">
      {{-- Mobile Toggle --}}
      <button @click="isSidebarOpen = !isSidebarOpen"
        class="pc:hidden flex items-center gap-2 rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm transition hover:bg-gray-50">
        <i :class="isSidebarOpen ? 'fa-solid fa-chevron-up' : 'fa-solid fa-filter'"></i>
        <span
          x-text="isSidebarOpen ? '{{ tenant_trans('lang.close') ?? '閉じる' }}' : '{{ tenant_trans('lang.filter') ?? 'フィルター' }}'"></span>
      </button>

      <div class="ml-auto flex items-center gap-2">
        {{-- Same source of truth as product list: window.UserPermissions (set by middleware). Staff/HQ with DL_STANDARD_ORDER_DATA can open the modal. --}}
        <div class="inline-flex" style="display: none;" x-cloak
          x-show="window.UserPermissions && window.UserPermissions.DL_STANDARD_ORDER_DATA"
          x-transition:enter-end="opacity-100" x-transition:enter-start="opacity-0"
          x-transition:enter="transition ease-out duration-150">
          @include('tenant.Back.order.partials.dl_btn')
        </div>

        @has_any_permission([\App\Enums\Permission::CREATE_STANDARD_ORDER])
          {{-- Cart button -> x-back::button + brand + pressed color --}}
          <x-back::button class="{{ $btnBrand }} {{ $pressAll }} relative rounded-full px-4 py-2"
            x-on:click="openCartModal()">
            {{-- Icon inherits current color (white on brand bg) --}}
            <svg class="h-5 w-5" fill="none" stroke-width="2" stroke="currentColor" viewBox="0 0 24 24"
              xmlns="http://www.w3.org/2000/svg">
              <path
                d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13l-1.6 8h13.2M7 13L5.4 5 M16 17a2 2 0 100 4 2 2 0 000-4zM8 17a2 2 0 100 4 2 2 0 000-4z"
                stroke-linecap="round" stroke-linejoin="round" />
            </svg>
            <span class="ml-1.5">{{ tenant_trans('list_products.text_001') }}</span>

            {{-- Count badge uses brand text color on white background --}}
            <span
              class="{{ $brandText600 }} absolute -right-1 -top-1 flex h-5 w-5 items-center justify-center rounded-full bg-white text-xs"
              x-show="cartCount > 0" x-text="cartCount">
            </span>
          </x-back::button>
        @endhas_any_permission
      </div>
    </div>

    <div class="pc:flex-row flex flex-col gap-6">
      {{-- Sidebar --}}
      <div class="pc:w-72 pc:shrink-0 w-full" x-show="isSidebarOpen" x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter="transition ease-out duration-200">
        @include('tenant.Back.order.partials.sidebar')
      </div>

      {{-- Main --}}
      <section class="{{ $surface['panel'] ?? 'bg-white' }} flex-1 overflow-hidden rounded-lg p-6 shadow-sm">
        <h2 class="mb-2 text-lg font-semibold" x-text="headingTitle || '一覧'"></h2>
        <p class="mb-6 text-sm text-gray-500">{{ tenant_trans('list_products.text_002') }}</p>

        {{-- View toggles --}}
        @include('tenant.Back.order.partials.toggles')

        {{-- Product List/Grid + Loading --}}
        <div class="relative min-h-[200px]">

          {{-- Not found --}}
          <div x-cloak x-show="!productLoading && (!products || products.length === 0)">
            @include('tenant.Back.order.partials.not_found')
          </div>

          @has_any_permission([\App\Enums\Permission::VIEW_STANDARD_ORDER])
            {{-- ✅ Render server HTML returned by standard_products_init --}}
            <div x-cloak x-html="resolvedLayoutHtml" x-show="!productLoading && resolvedLayoutHtml"></div>

            {{-- Fallback if something went wrong --}}
            <div x-cloak x-show="!productLoading && !resolvedLayoutHtml">
              @include('tenant.Back.order.partials.master_detail')
            </div>
          @else
            @include('tenant.Back.order.partials.not_found')
          @endhas_any_permission

          {{-- Loading overlay (keep yours) --}}
          <div class="{{ $surface['panel'] ?? 'bg-white' }}/70 absolute inset-0 z-10 flex items-center justify-center"
            x-cloak x-show="productLoading">
            <svg aria-hidden="true" class="animate-moveDeliveryCar {{ $brandText600 }} h-10 w-20" role="img"
              viewBox="0 0 120 60" xmlns="http://www.w3.org/2000/svg">
              <rect fill="currentColor" height="20" rx="5" ry="5" width="80" x="10" y="20" />
              <rect fill="currentColor" height="15" opacity=".35" width="20" x="60" y="10" />
              <circle cx="30" cy="45" fill="currentColor" opacity=".8" r="8" />
              <circle cx="80" cy="45" fill="currentColor" opacity=".8" r="8" />
            </svg>
          </div>

          @has_any_permission([\App\Enums\Permission::VIEW_STANDARD_ORDER])
            @include('tenant.Back.order.partials.paginations')
          @endhas_any_permission
        </div>

      </section>
    </div>

    @has_any_permission([\App\Enums\Permission::CREATE_STANDARD_ORDER])
      @include('tenant.Back.modals.order.cart')
      @include('tenant.Back.modals.order.confirm')
    @endhas_any_permission
  </div>
@endsection
