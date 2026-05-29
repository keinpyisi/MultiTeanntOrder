{{-- resources/views/tenant/Back/order/details.blade.php --}}
@extends('tenant.Back.layouts.master')

@section('content')
  @php
    // Prefer: compute these in controller and pass in to avoid TenantContext in Blade.
    $tenantName = TenantContext::get(App\Enums\TenantContextKey::TENANT_NAME->value);
    // Prefer controller-passed visibility (tenant-specific); fallback to request merge (middleware)
    $visible = $visibleCart ?? request()->input('visibility.cart', []);
    $visibleOrder = $visibleOrder ?? request()->input('visibility.order', []);
    $visibleProduct = request()->input('visibility.product', []);

    // ===== Theme tokens & fallbacks =====
    $headingText = $neutral['textStrong'] ?? 'text-gray-900';
    $subtleText = $neutral['textSubtle'] ?? 'text-gray-700';
    $mutedText = $neutral['textMuted'] ?? 'text-gray-500';
    $faintText = $neutral['textFaint'] ?? 'text-gray-400';
    $surfaceBase = $surface['base'] ?? 'bg-gray-50';
    $surfaceCard = $surface['card'] ?? 'bg-white';
    $surfacePanel = $surface['panel'] ?? 'bg-white/90';
    $panelBorder = $neutral['border'] ?? 'border-gray-200';
    $bgSoft = $neutral['bgSoft'] ?? 'bg-gray-100';
    $bgMuted = $surface['muted'] ?? 'bg-gray-50';

    // ---- translations (keep minimal) ----
    $translations = TenantContext::get(App\Enums\TenantContextKey::TRANSLATIONS->value);
    $tenantFields = is_array($translations) ? $translations['ja']['cart'] ?? [] : [];
    $orderFieldLabels =
        is_array($translations) && isset($translations['ja']['order']) && is_array($translations['ja']['order'])
            ? $translations['ja']['order']
            : [];

    // ---- Brand button helpers (gradient-aware) ----
    // Use theme system instead of parsing colors manually
    $brandBgClass = $bgClass ?? 'bg-emerald-600';
    $brandRing = $theme['focus_ring'] ?? 'focus-visible:ring-emerald-300';
    $btnBrand =
        $btn ??
        implode(' ', [
            $brandBgClass,
            'inline-flex items-center justify-center rounded-md px-4 py-2 text-sm font-semibold text-white',
            'hover:brightness-95 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-offset-2',
            $brandRing,
            'disabled:opacity-50 disabled:cursor-not-allowed',
            'active:scale-[.99] active:brightness-95',
        ]);
    $pressNeutral = 'active:scale-[.98]';

    // Template bank removed - layouts now server-rendered via standard_products_init

  @endphp

  <script>
    window.productVisibility = @json($visibleProduct);
    window.orderFieldLabels = @json($orderFieldLabels);
    window.orderPricePolicy = @json(TenantContext::get(App\Enums\TenantContextKey::ORDER_PRICE_POLICY->value) ?? 'fixed_at_cart');
  </script>

  <style>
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
  </style>

  <div class="pc:py-10 container mx-auto py-6" x-data="order_details({
      defaultTax: @js(\App\Http\Facades\TenantContext::get(\App\Enums\TenantContextKey::DEFAULT_TAX->value)),
  })" x-init="$watch('orderStore', () => refreshSummaryBudget());
  $nextTick(() => { if (orderStore) refreshSummaryBudget(); })"
    x-on:cart-metrics.window="handleCartMetrics($event)" x-on:tier-updated.window="receiveTierUpdated($event)">

    @include('tenant.Back.components.global_loading')

    {{-- Layout JSON for type/id precedence in JS (optional, you already have maps above) --}}
    <input id="categoryLayoutsJson" type="hidden" value="{{ json_encode($category_layout) }}">

    {{-- Redirect URL --}}
    <input id="redirectUrl" type="hidden"
      value="{{ route('tenant.order.standard_products', ['tenant' => $tenantName, 'code' => $main_category_code]) }}">

    {{-- Template bank removed - layouts now server-rendered via standard_products_init --}}

    <div class="pc:px-6 space-y-6 px-4">
      {{-- Header --}}
      <div class="mb-6 flex items-center gap-4">
        <button
          @click="window.location='{{ route('tenant.order.standard_products', ['tenant' => $tenantName, 'code' => $main_category_code]) }}'"
          class="{{ $pressNeutral }} {{ $surfaceCard }} {{ $panelBorder }} {{ $subtleText }} flex items-center gap-1 rounded-md border border-gray-200 px-3 py-1 text-sm hover:brightness-95"
          type="button">
          <svg class="inline-block h-4 w-4" fill="none" stroke-width="2" stroke="currentColor" viewBox="0 0 24 24">
            <path d="M15 19l-7-7 7-7" stroke-linecap="round" stroke-linejoin="round" />
          </svg>{{ tenant_trans('cart_detail.text_001') }}</button>
        <div>
          <h1 class="{{ $headingText }} text-lg font-semibold">{{ tenant_trans('cart_detail.text_002') }}</h1>
          <p class="{{ $mutedText }} text-xs">{{ tenant_trans('cart_detail.text_003') }}</p>
        </div>
      </div>

      <div class="pc:flex-row flex flex-col gap-6">
        {{-- Left --}}
        <div class="space-y-6">
          <section class="{{ $surfaceCard }} {{ $panelBorder }} shadow-xs rounded-md border border-gray-200 p-6">
            <div>
              <h2 class="{{ $headingText }} mb-1 text-base font-semibold">
                {{ tenant_trans('cart_detail.text_004') }}
              </h2>
              <p class="{{ $mutedText }} mb-4 text-xs">{{ tenant_trans('cart_detail.text_005') }}</p>
            </div>

            {{-- Price Change Banner (latest_with_warning policy) --}}
            <template x-if="hasPriceChangedItems">
              <div class="mb-4 rounded-lg border border-amber-300 bg-amber-50 p-4">
                <div class="flex items-start gap-3">
                  <svg class="mt-0.5 h-5 w-5 shrink-0 text-amber-500" fill="none" stroke-width="2"
                    stroke="currentColor" viewBox="0 0 24 24">
                    <path
                      d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"
                      stroke-linecap="round" stroke-linejoin="round" />
                  </svg>
                  <div class="flex-1">
                    <p class="font-semibold text-amber-800">{{ tenant_trans('cart_detail.price_change_title') }}</p>
                    <ul class="mt-2 space-y-2 text-sm text-amber-700">
                      <template :key="p.product_id" x-for="p in priceChangedProducts">
                        <li class="rounded border border-amber-200 bg-amber-50/50 p-2">
                          {{-- Product name: always shown for identification --}}
                          <div class="font-medium">
                            <template x-if="p.name_changed">
                              <span>
                                <span class="line-through" x-text="p.product_name"></span>
                                &rarr; <span class="font-semibold" x-text="p.new_product_name"></span>
                              </span>
                            </template>
                            <template x-if="!p.name_changed">
                              <span x-text="p.product_name"></span>
                            </template>
                          </div>
                          {{-- Product code: only if changed --}}
                          <template x-if="p.cd_changed">
                            <div class="mt-1 text-xs text-amber-600">
                              <span>商品コード: <span class="line-through" x-text="p.product_cd"></span></span>
                              &rarr; <span class="font-semibold" x-text="p.new_product_cd"></span>
                            </div>
                          </template>
                          {{-- Lots: only if changed --}}
                          <template x-if="p.lots_changed">
                            <div class="mt-1 text-xs text-amber-600">
                              <span class="line-through" x-text="'ロット: ' + p.lots"></span>
                              &rarr; <span class="font-semibold" x-text="'ロット: ' + p.new_lots"></span>
                            </div>
                          </template>
                          {{-- Size: only if changed --}}
                          <template x-if="p.size_changed">
                            <div class="mt-1 text-xs text-amber-600">
                              <span class="line-through" x-text="'サイズ: ' + p.size"></span>
                              &rarr; <span class="font-semibold" x-text="'サイズ: ' + p.new_size"></span>
                            </div>
                          </template>
                          {{-- Max day: only if changed, guard null --}}
                          <template x-if="p.max_day_changed">
                            <div class="mt-1 text-xs text-amber-600">
                              <template x-if="p.old_max_day !== null && p.old_max_day !== undefined">
                                <span class="line-through" x-text="'レンタル期間: ' + p.old_max_day + '日'"></span>
                              </template>
                              <template x-if="p.old_max_day === null || p.old_max_day === undefined">
                                <span class="line-through">レンタル期間: &mdash;</span>
                              </template>
                              &rarr;
                              <template x-if="p.new_max_day !== null && p.new_max_day !== undefined">
                                <span class="font-semibold" x-text="'レンタル期間: ' + p.new_max_day + '日'"></span>
                              </template>
                              <template x-if="p.new_max_day === null || p.new_max_day === undefined">
                                <span class="font-semibold">レンタル期間: &mdash;</span>
                              </template>
                            </div>
                          </template>
                          {{-- Price: only if changed --}}
                          <template x-if="p.price_changed">
                            <div class="mt-1 flex items-center gap-2 text-xs text-amber-600">
                              <span class="line-through" x-text="'&yen;' + Number(p.old_price).toLocaleString()"></span>
                              &rarr; <span class="font-semibold"
                                x-text="'&yen;' + Number(p.new_price).toLocaleString()"></span>
                            </div>
                          </template>
                        </li>
                      </template>
                    </ul>
                    <div class="mt-3 flex gap-2">
                      <button @click="acceptNewPrices()"
                        class="{{ $warning['btn'] ?? 'bg-amber-600 hover:bg-amber-700' }} focus:outline-hidden {{ $warning['focusRing400'] ?? 'focus:ring-amber-400' }} inline-flex items-center rounded-md px-4 py-2 text-sm font-semibold text-white focus:ring-2"
                        type="button">
                        {{ tenant_trans('cart_detail.accept_prices') }}
                      </button>
                      <button
                        @click="window.location='{{ route('tenant.order.standard_products', ['tenant' => $tenantName, 'code' => $main_category_code]) }}'"
                        class="focus:outline-hidden inline-flex items-center rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 hover:brightness-95 focus:ring-2 focus:ring-gray-300"
                        type="button">
                        {{ tenant_trans('cart_detail.return_to_list') }}
                      </button>
                    </div>
                  </div>
                </div>
              </div>
            </template>
            {{-- Refresh --}}
            <div class="mb-4 flex justify-end">
              <button :disabled="loading" @click="syncCartPrices()"
                class="{{ $pressNeutral }} {{ $surfaceCard }} {{ $panelBorder }} {{ $subtleText }} focus:outline-hidden inline-flex items-center gap-2 rounded-sm border border-gray-200 px-4 py-2 text-sm hover:brightness-95 focus:ring-2 focus:ring-blue-400 disabled:opacity-50"
                type="button">
                <i class="fa fa-sync-alt mr-2 h-4 w-4"></i>{{ tenant_trans('cart_detail.text_006') }}</button>
            </div>

            {{-- Bulk delivery date --}}
            <div
              class="{{ $panelBorder }} {{ $bgSoft }} flex w-full select-none flex-col gap-3 rounded-md border border-gray-200 p-4 sm:flex-row sm:items-center">
              <div class="flex shrink-0 items-center gap-3">
                <label class="{{ $subtleText }} whitespace-nowrap font-medium"
                  for="bulkDeliveryDate">{{ tenant_trans('cart_detail.text_007') }}</label>

                <input @change="ensureBulkDeliveryValid()"
                  class="{{ $surfaceCard }} {{ $panelBorder }} {{ $subtleText }} w-full rounded-sm border border-gray-200 px-3 py-1 sm:w-auto"
                  id="bulkDeliveryDate" lang="{{ str_replace('_', '-', app()->getLocale()) }}" type="date"
                  x-bind:min="bulkMinDeliveryISO()" x-model="bulkDeliveryDate" />
              </div>

              <div class="flex items-center gap-3">
                <button @click="applyBulkDate()"
                  class="{{ $pressNeutral }} {{ $surfaceCard }} {{ $panelBorder }} {{ $subtleText }} flex shrink-0 select-none items-center gap-1 rounded-sm border border-gray-200 px-3 py-1 text-sm hover:brightness-95"
                  type="button">
                  <i class="fa-solid fa-check"></i>{{ tenant_trans('cart_detail.text_008') }}</button>

                <span class="{{ $faintText }} ml-auto select-text whitespace-nowrap text-[10px] sm:text-xs">
                  {{ tenant_trans('cart_detail.text_009') }}
                </span>
              </div>
            </div>

            {{-- List --}}
            <div class="relative">
              <div class="{{ $surfaceCard }}/70 absolute inset-0 z-10 grid place-items-center" x-cloak
                x-show="detailLoading">
                <svg aria-hidden="true" class="animate-moveDeliveryCar h-10 w-20 text-blue-500" viewBox="0 0 120 60">
                  <rect fill="currentColor" height="20" rx="5" ry="5" width="80" x="10"
                    y="20" />
                  <rect fill="currentColor" height="15" opacity=".35" width="20" x="60" y="10" />
                  <circle cx="30" cy="45" fill="currentColor" opacity=".85" r="8" />
                  <circle cx="80" cy="45" fill="currentColor" opacity=".85" r="8" />
                </svg>
              </div>

              {{-- ✅Only mount ONE chosen layout per category (no @include in loop) --}}
              <template :key="category.id" x-for="category in (carts.length ? carts : [{ id: -1, products: [] }])">
                <div class="mt-4 first:mt-0 md:mt-8" x-html="resolvedCartHtml(category)"></div>
              </template>
            </div>
          </section>

          {{-- Mobile/Tablet Order Summary & Instructions --}}
          <div class="pc:hidden space-y-6">
            <section
              class="{{ $surfaceCard }} {{ $panelBorder }} shadow-xs rounded-md border border-gray-200 p-6 text-sm">
              @include('tenant.Back.order.partials.order_summary')
            </section>

            <section
              class="{{ $surfaceCard }} {{ $panelBorder }} shadow-xs rounded-md border border-gray-200 p-6 text-sm">
              <h2 class="{{ $headingText }} text-lg font-semibold">{{ tenant_trans('cart_detail.text_010') }}</h2>
              <div class="{{ $bgMuted }} {{ $subtleText }} mt-2 space-y-2 rounded-sm p-3">
                <p>{{ tenant_trans('cart_detail.text_011') }}</p>
                <p>{{ tenant_trans('cart_detail.text_012') }}</p>
                <p>{{ tenant_trans('cart_detail.text_013') }}</p>
              </div>
            </section>
          </div>

          <section class="{{ $surfaceCard }} {{ $panelBorder }} shadow-xs rounded-md border border-gray-200 p-6">
            @include('tenant.Back.order.partials.order_info')
          </section>
        </div>

        {{-- Right (Desktop Sidebar) --}}
        <aside :style="`--summary-h:${summaryH}px;`" class="pc:block hidden w-80 shrink-0 space-y-6"
          x-data="{ summaryH: 0 }" x-init="const el = $refs.summaryCard;
          const update = () => summaryH = el?.offsetHeight || 0;
          update();
          new ResizeObserver(update).observe(el);
          window.addEventListener('resize', update);">

          <section
            class="{{ $surfaceCard }} {{ $panelBorder }} shadow-xs top-16 rounded-md border border-gray-200 p-6 text-sm md:sticky"
            x-ref="summaryCard">
            @include('tenant.Back.order.partials.order_summary')
          </section>

          <section
            class="{{ $surfaceCard }} {{ $panelBorder }} shadow-xs rounded-md border border-gray-200 p-6 text-sm md:sticky"
            style="top: calc(4rem + var(--summary-h) + 1.5rem);">
            <h2 class="{{ $headingText }} text-lg font-semibold">{{ tenant_trans('cart_detail.text_010') }}
            </h2>

            <div class="{{ $bgMuted }} {{ $subtleText }} space-y-2 rounded-sm p-3">
              <p>{{ tenant_trans('cart_detail.text_011') }}</p>
              <p>{{ tenant_trans('cart_detail.text_012') }}</p>
              <p>{{ tenant_trans('cart_detail.text_013') }}</p>
            </div>

            <template x-if="!confirmed">
              <div class="select-none rounded-sm border border-red-300 bg-red-100 p-2 text-center text-sm text-red-700">
                {{ tenant_trans('cart_detail.text_014') }}</div>
            </template>

            <button :aria-busy="confirming ? 'true' : 'false'" :disabled="!canConfirm || confirming"
              @click="if (!confirming && canConfirm) confirmOrder()" class="{{ $btnBrand }} w-full"
              type="button">
              <template x-if="confirming">
                <span class="inline-flex items-center gap-2">
                  <svg aria-hidden="true" class="h-4 w-4 animate-spin" fill="none" stroke-width="2"
                    stroke="currentColor" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="9" stroke-opacity=".25"></circle>
                    <path d="M21 12a9 9 0 0 0-9-9" stroke-linecap="round"></path>
                  </svg>{{ tenant_trans('cart_detail.text_015') }}</span>
              </template>
              <template x-if="!confirming">
                <span>{{ tenant_trans('cart_detail.text_016') }}</span>
              </template>
            </button>
          </section>
        </aside>
      </div>

      {{-- Mobile Sticky Action Bar --}}
      <div
        class="{{ $surfaceCard }} {{ $panelBorder }} pc:-mx-6 pc:px-6 pc:hidden sticky bottom-0 z-40 -mx-4 border-t px-4 py-4 shadow-[0_-4px_6px_-1px_rgba(0,0,0,0.1)]"
        x-cloak x-show="carts.length > 0">
        <div class="flex items-center justify-between gap-4">
          <div class="flex-1">
            <div class="{{ $mutedText }} text-xs">{{ tenant_trans('cart_detail.text_total_count') ?? '合計点数' }}:
              <span class="font-bold text-gray-900" x-text="(totalItemCount || 0) + '点'"></span>
            </div>
            <div class="text-lg font-bold text-green-700">
              ¥<span x-text="(totalPaymentSum || 0).toLocaleString()"></span>
            </div>
          </div>
          <div class="flex-1">
            <button :aria-busy="confirming ? 'true' : 'false'" :disabled="!canConfirm || confirming"
              @click="if (!confirming && canConfirm) confirmOrder()"
              class="{{ $btnBrand }} w-full shadow-lg transition-transform active:scale-95" type="button">
              <template x-if="confirming">
                <span class="inline-flex items-center gap-2">
                  <svg aria-hidden="true" class="h-4 w-4 animate-spin" fill="none" stroke-width="2"
                    stroke="currentColor" viewBox="0 0 24 24">
                    <circle cx="12" cy="12" r="9" stroke-opacity=".25"></circle>
                    <path d="M21 12a9 9 0 0 0-9-9" stroke-linecap="round"></path>
                  </svg>{{ tenant_trans('cart_detail.text_015') }}</span>
              </template>
              <template x-if="!confirming">
                <span>{{ tenant_trans('cart_detail.text_016') }}</span>
              </template>
            </button>
          </div>
        </div>
      </div>
    </div>

    {{-- ✅Detail modal: mount only chosen layout (no @include loops) --}}
    <div class="backdrop-blur-xs fixed inset-0 z-50 flex items-center justify-center bg-black/60 px-4" x-cloak
      x-show="isDetailOpen" x-transition:enter-end="opacity-100" x-transition:enter-start="opacity-0"
      x-transition:enter="transition ease-out duration-300" x-transition:leave-end="opacity-0"
      x-transition:leave-start="opacity-100" x-transition:leave="transition ease-in duration-200">
      <div aria-modal="true"
        class="{{ $surfaceCard }} {{ $panelBorder }} relative max-h-[90vh] w-full max-w-4xl overflow-y-auto rounded-xl border border-gray-200 p-6 shadow-2xl"
        role="dialog" x-html="renderDetailLayout()" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
        x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
        x-transition:enter="transition ease-out duration-300"
        x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave="transition ease-in duration-200">
      </div>
    </div>

  </div>
@endsection
