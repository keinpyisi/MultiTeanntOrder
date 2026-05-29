@php
  use Illuminate\Support\Str;

  // Pick the first bg-* token from $bgClass and convert it to text-*
  $bgTokens = preg_split('/\s+/', trim($bgClass ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: [];
  $bgToken = collect($bgTokens)->first(fn($c) => Str::startsWith($c, 'bg-'));
  $brandTextFromBg = $bgToken ? Str::replaceFirst('bg-', 'text-', $bgToken) : 'text-emerald-600';

  // --- Theme Variables ---
  $isDark = $theme['is_dark'] ?? false;
  $headingText = $neutral['textStrong'] ?? 'text-gray-900';
  $subtleText = $neutral['textSubtle'] ?? 'text-gray-700';
  $mutedText = $neutral['textMuted'] ?? 'text-gray-500';
  $faintText = $neutral['textFaint'] ?? 'text-gray-400';
  $panelBorder = $neutral['border'] ?? 'border-gray-200';
  $bgSoft = $neutral['bgSoft'] ?? 'bg-gray-50';
  $surfaceCard = $surface['card'] ?? 'bg-white';
  $modalFooterBg = $isDark ? 'bg-gray-900/90' : 'bg-white/90';

  $focusRing =
      $theme['focus_ring'] ?? 'focus-visible:ring-emerald-500 focus-visible:ring-2 focus-visible:ring-offset-2';

  $sPal = $success ?? [];
  $dPal = $danger ?? [];

  // visibility arrays (optional)
  // $visibleExpense = $visibility['expense'] ?? [];
  // $expenseTenantFields = $expenseTenantFields ?? []; // label map item_1..item_100

@endphp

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

  .modal-open {
    overflow: hidden;
  }

  .modal-open .sidebar {
    pointer-events: none;
  }

  @media (prefers-reduced-motion: reduce) {
    .animate-moveDeliveryCar {
      animation: none;
    }
  }
</style>

<!-- Lock body scroll when modal is open -->
<div x-init="$watch('isDetailOpen', v => document.body.classList.toggle('modal-open', v))"></div>

<template x-teleport="body">
  <div @keydown.escape.window="closeDetail?.() ?? (isDetailOpen = false)"
    class="fixed inset-0 z-[12200] flex items-center justify-center bg-black/60 p-4" role="dialog" x-cloak
    x-show="isDetailOpen" x-transition x-trap.inert.noscroll="isDetailOpen">
    <!-- ===================== MODAL CONTAINER ===================== -->
    <div @click.away="if (!window.Swal?.isVisible?.()) closeDetail?.() ?? (isDetailOpen = false)"
      class="{{ $surfaceCard }} flex max-h-[90vh] w-full max-w-[90vw] flex-col overflow-hidden rounded-2xl shadow-2xl"
      x-transition>
      <!-- ===================== HEADER ===================== -->
      <div class="{{ $bgClass }} flex items-start justify-between gap-4 p-5 text-white">
        <div class="min-w-0">
          <h2 class="truncate text-xl font-bold">
            <span x-text="detailExpense?.expense_no ?? ''"></span>
            <span> - </span>
            <span x-text="detailExpense?.title ?? ''"></span>
          </h2>

          <p class="mt-0.5 text-sm/5 opacity-90">
            作成者:
            <span x-text="detailExpense?.user?.user_name ?? detailExpense?.user?.name ?? '-'"></span>
          </p>

          <!-- FORCE STATUS CHANGE -->
          <div class="mt-1 flex flex-wrap gap-2">
            <template :key="st?.status_status_id" x-for="st in (detailExpense?.expense_has_status ?? [])">
              <span
                class="{{ $sPal['bgSoft'] ?? 'bg-green-100' }} {{ $sPal['text700'] ?? 'text-green-800' }} rounded-full px-2 py-0.5 text-xs font-semibold"
                x-text="st?.status?.status ?? st?.status_name ?? ''"></span>
            </template>
          </div>
        </div>

        <button @click="closeDetail?.() ?? (isDetailOpen = false)" aria-label="Close"
          class="focus:outline-hidden rounded-sm text-2xl text-white/90 hover:text-white">&times;</button>
      </div>

      <!-- ===================== BODY (2 columns) ===================== -->
      <div class="relative max-h-[80vh] flex-1 overflow-y-auto p-4">

        <!-- ===================== RIGHT: ALL EXPENSE DATA ===================== -->
        <div class="w-full">

          <!-- ===== Summary cards ===== -->
          <div class="grid grid-cols-1 gap-4 md:grid-cols-2">

            <section class="{{ $panelBorder }} {{ $surfaceCard }} rounded-xl border border-gray-200 p-5">
              <h3 class="{{ $headingText }} mb-3 flex items-center gap-2 text-base font-semibold">
                <i class="fas fa-receipt"></i><span>{{ tenant_trans('detail.text_001') }}</span>
              </h3>
              <div class="{{ $subtleText }} space-y-2 text-sm">
                <div class="flex justify-between">
                  <span class="{{ $mutedText }}">{{ tenant_trans('detail.text_002') }}</span>
                  <span class="font-medium" x-text="detailExpense?.expense_no ?? '-'"></span>
                </div>
                <div class="flex justify-between">
                  <span class="{{ $mutedText }}">{{ tenant_trans('detail.text_003') }}</span>
                  <span class="font-medium"
                    x-text="detailExpense?.expense_date ?? detailExpense?.created_at ?? '-'"></span>
                </div>
                <div class="flex justify-between">
                  <span class="{{ $mutedText }}">{{ tenant_trans('detail.category') }}</span>
                  <span class="font-medium" x-text="detailExpense?.main_category?.name ?? '-'"></span>
                </div>
              </div>
            </section>

            <section class="{{ $panelBorder }} {{ $surfaceCard }} rounded-xl border border-gray-200 p-5">
              <h3 class="{{ $headingText }} mb-3 flex items-center gap-2 text-base font-semibold">
                <i class="fas fa-hourglass-half"></i><span>{{ tenant_trans('detail.text_005') }}</span>
              </h3>
              <div class="{{ $subtleText }} space-y-2 text-sm">
                <div class="flex justify-between">
                  <span class="{{ $mutedText }}">{{ tenant_trans('detail.text_006') }}</span>
                  <span class="font-medium" x-text="detailExpense?.first_time_approval_date ?? '-'"></span>
                </div>
                <div class="flex justify-between">
                  <span class="{{ $mutedText }}">{{ tenant_trans('detail.text_007') }}</span>
                  <span class="font-medium" x-text="detailExpense?.final_approval_date ?? '-'"></span>
                </div>
                <div class="flex justify-between">
                  <span class="{{ $mutedText }}">{{ tenant_trans('detail.text_008') }}</span>
                  <span class="font-medium" x-text="detailExpense?.data_register_end_date ?? '-'"></span>
                </div>
              </div>
            </section>

            <!-- 発注店舗 -->
            <section class="{{ $panelBorder }} {{ $surfaceCard }} rounded-xl border border-gray-200 p-5">
              <h3 class="{{ $headingText }} mb-3 flex items-center gap-2 text-base font-semibold">
                <i class="fas fa-store"></i><span>{{ tenant_trans('detail.text_009') }}</span>
                <span class="{{ $bgSoft }} {{ $mutedText }} ml-2 rounded-full px-2 py-0.5 text-xs"
                  x-text="(detailExpense?.expense_has_stores?.length ?? 0) + ' 件'"></span>
              </h3>

              <template x-if="!detailExpense?.expense_has_stores || detailExpense.expense_has_stores.length === 0">
                <p class="{{ $mutedText }} text-sm">{{ tenant_trans('detail.text_010') }}</p>
              </template>

              <div class="space-y-3" x-show="detailExpense?.expense_has_stores?.length">
                <template :key="es?.store_store_id ?? i" x-for="(es, i) in detailExpense?.expense_has_stores">
                  <dl
                    class="{{ $panelBorder }} grid grid-cols-[auto,1fr] gap-x-4 gap-y-1 rounded-lg border border-gray-200 p-3">
                    <dt class="{{ $mutedText }}">{{ tenant_trans('detail.text_011') }}</dt>
                    <dd class="{{ $subtleText }} truncate text-right font-medium"
                      x-text="es?.store?.store_name ?? '-'"></dd>

                    <dt class="{{ $mutedText }}">{{ tenant_trans('detail.text_012') }}</dt>
                    <dd class="{{ $subtleText }} truncate text-right font-medium"
                      x-text="es?.store?.store_group?.group_name ?? es?.store?.store_area?.store_area_name ?? '-'">
                    </dd>

                    <dt class="{{ $mutedText }}">{{ tenant_trans('detail.text_013') }}</dt>
                    <dd class="{{ $subtleText }} truncate text-right font-medium"
                      x-text="es?.store?.store_cd ?? '-'"></dd>
                  </dl>
                </template>
              </div>
            </section>

            <!-- 納品先店舗 -->
            <section class="{{ $panelBorder }} {{ $surfaceCard }} rounded-xl border border-gray-200 p-5">
              <h3 class="{{ $headingText }} mb-3 flex items-center gap-2 text-base font-semibold">
                <i class="fas fa-truck"></i><span>{{ tenant_trans('detail.text_014') }}</span>
                <span class="{{ $bgSoft }} {{ $mutedText }} ml-2 rounded-full px-2 py-0.5 text-xs"
                  x-text="(detailExpense?.expense_has_stores_delivery?.length ?? 0) + ' 件'"></span>
              </h3>

              <template x-if="(detailExpense?.expense_has_stores_delivery?.length ?? 0) === 0">
                <p class="{{ $mutedText }} text-sm">{{ tenant_trans('detail.text_015') }}</p>
              </template>

              <div class="space-y-3" x-show="detailExpense?.expense_has_stores_delivery?.length">
                <template :key="ds?.store_store_id ?? i" x-for="(ds, i) in detailExpense?.expense_has_stores_delivery">
                  <dl
                    class="{{ $panelBorder }} grid grid-cols-[auto,1fr] gap-x-4 gap-y-1 rounded-lg border border-gray-200 p-3">
                    <dt class="{{ $mutedText }}">{{ tenant_trans('detail.text_016') }}</dt>
                    <dd class="{{ $subtleText }} truncate text-right font-medium"
                      x-text="ds?.store?.store_name ?? '-'"></dd>

                    <dt class="{{ $mutedText }}">{{ tenant_trans('detail.text_017') }}</dt>
                    <dd class="{{ $subtleText }} truncate text-right font-medium"
                      x-text="ds?.store?.store_group?.group_name ?? ds?.store?.store_area?.store_area_name ?? '-'">
                    </dd>

                    <dt class="{{ $mutedText }}">{{ tenant_trans('detail.text_018') }}</dt>
                    <dd class="{{ $subtleText }} truncate text-right font-medium"
                      x-text="ds?.store?.store_cd ?? '-'"></dd>
                  </dl>
                </template>
              </div>
            </section>
          </div>

          <!-- ===== TENANT DEFINE (Expense) ===== -->
          @if (!empty($visibleExpense) && in_array(true, $visibleExpense, true))
            <section class="{{ $panelBorder }} {{ $surfaceCard }} mt-6 rounded-xl border">
              <div class="{{ $panelBorder }} flex items-center justify-between border-b px-5 py-3">
                <h3 class="{{ $headingText }} text-base font-semibold">{{ tenant_trans('detail.text_019') }}</h3>

                <button @click="showExpenseTenantFields = !showExpenseTenantFields"
                  class="{{ $mutedText }} hover:{{ $subtleText }} text-sm font-medium" type="button" x-data>
                  <span x-text="showExpenseTenantFields ? '閉じる' : '開く'"></span>
                </button>
              </div>

              <div class="px-5 py-4" x-data="{ showExpenseTenantFields: true }" x-show="showExpenseTenantFields" x-transition>
                <div class="grid grid-cols-1 gap-3 md:grid-cols-5">
                  @for ($i = 1; $i <= 100; $i++)
                    @php $field = "item_{$i}"; @endphp

                    @if (!empty($visibleExpense[$field]))
                      @php $label = $expenseTenantFields[$field] ?? "item_{$i}"; @endphp

                      <div
                        class="{{ $panelBorder }} {{ $bgSoft }} rounded-lg border border-gray-200 px-3 py-2">
                        <div class="{{ $mutedText }} truncate text-xs font-semibold">{{ $label }}</div>
                        <div class="{{ $headingText }} mt-1 break-all text-sm"
                          x-text="(detailExpense?.tenant_define || {})['{{ $field }}'] ?? '-'"></div>
                      </div>
                    @endif
                  @endfor
                </div>
              </div>
            </section>
          @endif

          <!-- ===== PRODUCTS TABLE ===== -->
          <section class="{{ $panelBorder }} {{ $surfaceCard }} mt-5 rounded-xl border">
            <div class="{{ $panelBorder }} flex items-center justify-between gap-3 border-b px-5 py-3">
              <h3 class="{{ $headingText }} text-base font-semibold">{{ tenant_trans('detail.text_020') }}</h3>

              <div class="ml-auto flex flex-wrap gap-2 text-white">
                <div class="{{ $bgClass }} rounded-lg px-3 py-1 text-right ring-1 ring-white/10">
                  <span class="mr-1 text-xs opacity-70">{{ tenant_trans('detail.text_021') }}</span>
                  <span class="text-lg font-bold"
                    x-text="Number(detailExpense?.total_tax ?? 0).toLocaleString('ja-JP',{style:'currency',currency:'JPY'})"></span>
                </div>

                <div class="{{ $bgClass }} rounded-lg px-3 py-1 text-right ring-1 ring-white/10">
                  <span class="mr-1 text-xs opacity-70">{{ tenant_trans('detail.text_022') }}</span>
                  <span class="text-lg font-bold"
                    x-text="Number(detailExpense?.total_cost ?? 0).toLocaleString('ja-JP',{style:'currency',currency:'JPY'})"></span>
                </div>
              </div>
            </div>

            <div class="overflow-x-auto scroll-smooth">
              <table class="{{ $panelBorder }} min-w-full text-sm">
                <thead class="{{ $bgSoft }} {{ $subtleText }}">
                  <tr>
                    <template :key="i" x-for="(col, i) in allColumns">
                      <th :class="col._alignRight ? 'text-right' : 'text-left'"
                        :style="colWidths?.[i] ? `width:${colWidths[i]}px` : ''" class="px-4 py-2 font-medium"
                        x-text="col.label"></th>
                    </template>
                  </tr>
                </thead>

                <tbody class="{{ $panelBorder }} {{ $subtleText }}">
                  <template :key="product?.product_expense_id ?? product?.product_product_id ?? rIdx"
                    x-for="(product, rIdx) in (typeof products !== 'undefined' && Array.isArray(products) ? products : [])">
                    <tr class="hover:bg-gray-50/70">
                      <template :key="i" x-for="(col, i) in allColumns">
                        {{-- IMPORTANT: this partial must read "product" + "col" --}}
                        @include('tenant.Back.tabs.product.dynamic_product')
                      </template>
                    </tr>
                  </template>

                  <template x-if="!tableLoading && (!products || !products.length)">
                    <tr>
                      <td :colspan="(allColumns?.length || 1)" class="{{ $mutedText }} px-4 py-6 text-center">
                        {{ tenant_trans('detail.text_023') }}</td>
                    </tr>
                  </template>
                </tbody>
              </table>
            </div>
          </section>

          <!-- ===== ALL FIELDS (FLAT RENDER, NO EXPAND) ===== -->
          <section class="{{ $panelBorder }} {{ $surfaceCard }} mt-6 rounded-xl border">
            <div class="{{ $panelBorder }} flex items-center justify-between border-b px-5 py-3">
              <h3 class="{{ $headingText }} text-base font-semibold">{{ tenant_trans('detail.text_024') }}</h3>
              <div class="{{ $mutedText }} text-xs">{{ tenant_trans('detail.text_025') }}</div>
            </div>

            <div class="px-5 py-4">
              <template x-if="groupedExpense.length === 0">
                <p class="{{ $mutedText }} text-sm">{{ tenant_trans('detail.text_026') }}</p>
              </template>

              <div class="space-y-6" x-show="groupedExpense.length">
                <template :key="grp.key" x-for="grp in groupedExpense">
                  <!-- ================== GROUP CARD ================== -->
                  <section class="{{ $panelBorder }} {{ $bgSoft }}/40 rounded-2xl border">

                    <!-- header -->
                    <div
                      class="{{ $panelBorder }} {{ $surfaceCard }} flex items-center justify-between border-b px-5 py-3">
                      <h4 class="{{ $headingText }} text-base font-semibold" x-text="grp.title"></h4>
                      <span class="{{ $mutedText }} text-xs" x-text="(grp.rows?.length ?? 0) + ' 件'"></span>
                    </div>

                    <!-- body : BIG ONE SECTION -->
                    <div class="{{ $surfaceCard }} px-5 py-4">
                      <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                        <template :key="row.path" x-for="row in (grp.rows || [])">
                          <div
                            class="{{ $panelBorder }} {{ $bgSoft }}/60 rounded-xl border border-gray-200 p-4">
                            <div class="grid grid-cols-[40%,60%] items-start gap-3">
                              <div class="{{ $mutedText }} text-xs font-semibold" x-text="row.label"></div>
                              <div class="{{ $headingText }} whitespace-pre-wrap break-words text-sm font-medium"
                                x-text="row.value"></div>
                            </div>
                          </div>
                        </template>
                      </div>
                    </div>

                  </section>
                </template>
              </div>

            </div>
          </section>

        </div>
      </div>

      <!-- ===================== FOOTER ===================== -->
      @php
        $actions = $footer_actions ?? ($table_actions ?? []);
        $actions = array_map(function ($action) {
            foreach (['onClick', 'showIf'] as $key) {
                if (!empty($action[$key])) {
                    $action[$key] = preg_replace('/\brecord\b/', 'detailExpense', $action[$key]);
                }
            }
            return $action;
        }, $actions);
      @endphp

      <div
        class="{{ $panelBorder }} {{ $modalFooterBg }} flex flex-wrap items-center justify-end gap-2 border-t p-4">
        @foreach ($actions as $action)
          @php $on = $action['onClick'] ?? ''; @endphp
          @continue(isset($on) && str_contains($on,'openDetail('))
 @php $condition = trim($action['showIf'] ?? '') ?: 'true'; @endphp

 <div x-cloak x-show="{{ $condition }}">
 <x-back::button
 :class="($action['class'] ?? '') . ' rounded-lg'"
 :icon="!empty($action['icon']) ? $action['icon'] : null"
 :label="$action['label'] ?? ''"
 :on-click="$action['onClick'] ?? null"
 />
 </div>
 @endforeach

 <button @click="closeDetail?.() ?? (isDetailOpen = false)"
 class="{{ $panelBorder }} {{ $surfaceCard }} {{ $subtleText }} hover:{{ $bgSoft }} {{ $focusRing }} px-4 py-2 text-sm rounded-lg border border-gray-200 shadow-xs">
 {{ tenant_trans('detail.close') }}
 </button>
 </div>
 </div>
 </div>
</template>
