@php
  use Illuminate\Support\Str;

  // Pick the first bg-* token from $bgClass and convert it to text-*
  $bgTokens = preg_split('/\s+/', trim($bgClass ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: [];
  $bgToken = collect($bgTokens)->first(fn($c) => Str::startsWith($c, 'bg-'));
  $brandTextFromBg = $bgToken ? Str::replaceFirst('bg-', 'text-', $bgToken) : $theme['text600'] ?? 'text-emerald-600';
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
    z-index: 1 !important;
  }

  /* On narrower screens, auto-hide sidebar while modal is open */
  @media (max-width: 1400px) {
    .modal-open .hidden.lg\:flex {
      display: none !important;
    }

    .modal-open .sidebar {
      transform: translateX(-100%) !important;
      opacity: 0 !important;
      visibility: hidden !important;
    }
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
  <div @keydown.escape.window="isDetailOpen = false"
    class="fixed inset-0 z-[2147483000] flex items-start justify-center overflow-y-auto bg-black/60 p-2 sm:items-center sm:p-4"
    role="dialog" x-cloak x-show="isDetailOpen" x-transition x-trap.inert.noscroll="isDetailOpen">

    <!-- ===================== MODAL CONTAINER (ENLARGED) ===================== -->
    <div @click.away="if (!window.Swal?.isVisible?.()) isDetailOpen = false"
      class="my-2 flex max-h-[96dvh] w-full max-w-6xl flex-col overflow-hidden rounded-xl bg-white shadow-2xl sm:my-0 sm:rounded-2xl"
      x-transition>

      <!-- ===================== HEADER ===================== -->
      <div class="{{ $bgClass }} flex items-start justify-between gap-3 p-3 text-white sm:gap-4 sm:p-5">
        <div class="min-w-0">
          <h2 class="truncate text-lg font-bold sm:text-xl">
            <span x-text="detailOrder?.order_no ?? ''"></span>
            <span> - </span>
            <span x-text="detailOrder?.title ?? ''"></span>
          </h2>

          <p class="mt-0.5 text-xs/5 opacity-90 sm:text-sm/5">
            作成者:
            <span x-text="detailOrder?.user?.user_name ?? detailOrder?.user?.name ?? '-'"></span>
          </p>

          <!-- FORCE STATUS CHANGE -->
          @has_any_permission([\App\Enums\Permission::FORCE_STATUS_CHANGE])
            <div class="mt-1 flex flex-wrap gap-2">
              <x-back::select @change="$nextTick(() => forceStatusChange())"
                class="{{ $inputBase ?? 'rounded-md border border-gray-300' }} {{ $inputFocus ?? 'focus:border-' . ($themeColor ?? 'emerald') . '-500 focus:ring-' . ($themeColor ?? 'emerald') . '-200' }} bg-white text-gray-900"
                id="order_status_id" x-model.number="selectedStatusId">

                <option :selected="selectedStatusId == null" value="">
                  {{ tenant_trans('lang.none_selected') ?? '未選択' }}
                </option>

                <template :key="id" x-for="[id, name] of Object.entries(availableStatuses)">
                  <option :value="Number(id)" x-text="name"></option>
                </template>
              </x-back::select>
            </div>
          @else
            <div class="mt-1 flex flex-wrap gap-2">
              <template :key="st?.order_status_id" x-for="st in (detailOrder?.order_has_status ?? [])">
                <span
                  class="bg-{{ $themeColor ?? 'emerald' }}-200 text-{{ $themeColor ?? 'emerald' }}-800 rounded-full px-2 py-0.5 text-xs font-semibold"
                  x-text="st?.status?.status ?? ''"></span>
              </template>
            </div>
          @endhas_any_permission

        </div>

        <button @click="isDetailOpen = false" aria-label="Close"
          class="focus:outline-hidden rounded-sm text-2xl text-white/90 hover:text-white">&times;</button>
      </div>

      <!-- ===================== BODY WRAPPER, TWO-COLUMN LAYOUT ===================== -->
      <div
        class="relative flex max-h-[84dvh] flex-1 flex-col gap-3 overflow-hidden p-2 sm:max-h-[80vh] sm:gap-4 sm:p-4 lg:flex-row">

        <!-- Loading Overlay -->
        <template x-if="detailLoading">
          <div
            class="absolute inset-0 z-10 flex flex-col items-center justify-center gap-4 bg-white/70 text-sm text-gray-500">
            <div class="relative h-10 w-40 overflow-hidden">
              <i class="fas fa-truck animate-moveDeliveryCar {{ $brandTextFromBg }} text-3xl"></i>
            </div>
            {{ tenant_trans('lang.processing_data') }}
          </div>
        </template>

        <!-- ================================================================================= -->
        <!-- ========================= LEFT SIDE: APPROVAL USERS ============================= -->
        <!-- ================================================================================= -->
        <!-- ================= LEFT SIDE : MERGED APPROVAL LIST ================= -->
        <div class="flex w-full flex-col gap-3 overflow-y-auto pr-0 sm:gap-4 sm:pr-2 lg:w-1/3" x-data="{
            // ===== MERGED LIST =====
            get mergedApprovals() {
                const arr = detailOrder?.approval_users ?? [];
        
                return [...arr] // ✅ clone first (don’t mutate original)
                    .sort((a, b) => {
                        const da = Date.parse(String(a?.updated_at ?? a?.created_at ?? '').replace(' ', 'T')) || 0;
                        const db = Date.parse(String(b?.updated_at ?? b?.created_at ?? '').replace(' ', 'T')) || 0;
                        return da - db; // ✅ oldest first
                    })
                    .map(a => {
                        let type = 'hq';
        
                        // HQ = supplier null or 0
                        if (a?.supplier_supplier_id == null || Number(a?.supplier_supplier_id) === 0) {
                            if (Number(a?.store_manager_confirmed) === 1) {
                                type = 'store';
                            } else if (Number(a?.hq_confirmed) === 1) {
                                type = 'hq';
                            } else {
                                type = 'crew';
                            }
                        } else {
                            type = 'vendor';
                        }
        
                        return { ...a, _type: type };
                    });
            },
        
            canForceChange: {{ has_any_permission([\App\Enums\Permission::FORCE_STATUS_CHANGE]) ? 'true' : 'false' }},
        
            initials(u) {
                const s = (u?.user_name || u?.name || u?.login_id || '').trim();
                if (!s) return '??';
                const m = s.match(/[A-Za-z]+/g);
                if (m && m.length >= 2) return (m[0][0] + m[1][0]).toUpperCase();
                return s.slice(0, 2).toUpperCase();
            },
        
            fmtDate(dt) {
                if (!dt) return '-';
                const iso = dt.replace(' ', 'T');
                const d = new Date(iso);
                if (isNaN(d.getTime())) return dt;
                return d.toLocaleString('ja-JP', {
                    year: 'numeric',
                    month: '2-digit',
                    day: '2-digit',
                    hour: '2-digit',
                    minute: '2-digit',
                });
            },
        
            statusText(ap) {
                return ap?.status_name ?? String(ap?.status_status_id ?? '-');
            },
        
            typeLabel(type) {
                return {
                    hq: '本部',
                    vendor: '業者',
                    store: '店長',
                    crew: 'スタッフ',
                } [type] ?? '-';
            },
        
            typeColor(type) {
                return {
                    hq: 'bg-blue-100 text-blue-800 border-blue-200',
                    vendor: 'bg-emerald-100 text-emerald-800 border-emerald-200',
                    store: 'bg-amber-100 text-amber-800 border-amber-200',
                    crew: 'bg-purple-100 text-purple-800 border-purple-200',
                } [type] ?? 'bg-gray-100 text-gray-700 border-gray-200';
            }
        }">

          <section class="rounded-lg border border-gray-200 bg-gray-50/60 p-3 sm:rounded-xl sm:p-5">
            <h3 class="mb-3 text-base font-semibold text-gray-900">{{ tenant_trans('order_detail.text_001') }}</h3>

            <div class="mb-3">
              <span
                class="inline-flex items-center rounded-full bg-gray-200 px-2.5 py-1 text-xs font-semibold text-gray-800"
                x-text="mergedApprovals.length + ' 件'"></span>
            </div>

            <template x-if="mergedApprovals.length === 0">
              <p class="text-sm text-gray-600">{{ tenant_trans('order_detail.text_002') }}</p>
            </template>

            <ul class="space-y-3" x-show="mergedApprovals.length">
              <template :key="ap.order_approve_id" x-for="(ap, idx) in mergedApprovals">
                <li :class="typeColor(ap._type)"
                  class="shadow-xs rounded-xl border border-gray-200 bg-white p-4 transition hover:shadow">

                  <!-- 上段：ユーザー情報 -->
                  <div class="flex items-center justify-between gap-3">
                    <div class="flex min-w-0 items-center gap-3">
                      <!-- Avatar -->
                      <div
                        :class="{
                            'text-blue-700': ap._type === 'hq',
                            'text-emerald-700': ap._type === 'vendor',
                            'text-amber-700': ap._type === 'store'
                        }"
                        class="grid h-9 w-9 place-items-center rounded-full bg-white/70 text-sm font-semibold">
                        <span x-text="initials(ap.user)"></span>
                      </div>

                      <!-- User info -->
                      <div class="min-w-0">
                        <div class="truncate text-sm font-semibold text-gray-900"
                          x-text="ap.user?.user_name ?? ap.user?.name ?? ap.user?.login_id ?? '-'"></div>

                        <div class="mt-0.5 flex flex-wrap items-center gap-x-1 gap-y-0.5 text-xs text-gray-600">
                          <span>ID:</span>
                          <span x-text="ap.user?.login_id ?? '-'"></span>
                          <span class="text-gray-300">•</span>
                          <span class="whitespace-nowrap" x-text="fmtDate(ap?.created_at)"></span>
                        </div>
                      </div>
                    </div>

                    <!-- 承認タイプ -->
                    <span :class="typeColor(ap._type)"
                      class="rounded-full border border-gray-200 px-2 py-0.5 text-xs font-semibold"
                      x-text="typeLabel(ap._type)">
                    </span>
                  </div>

                  <!-- ステータス -->
                  <div class="mt-3">
                    {{-- <template x-if="canForceChange">
 <select @change="updateApprovalUserStatus(ap, ap._type)"
 class="w-full rounded-md border border-gray-300 bg-white px-2 py-1 text-sm"
 x-model="ap.status_status_id">
 <option value="">{{ tenant_trans('order_detail.text_003') }}</option>
 <template x-for="[id, name] in Object.entries(availableStatuses)">
 <option :value="id" x-text="name"></option>
 </template>
 </select>
 </template> --}}

                    <span
                      class="inline-flex items-center rounded-full bg-white/70 px-2.5 py-1 text-xs font-semibold text-gray-800"
                      x-text="statusText(ap)"></span>
                  </div>

                  <!-- 備考 -->
                  <div class="mt-3 rounded-lg border border-gray-200 bg-gray-50 px-3 py-2">
                    <div class="text-[11px] text-gray-600">{{ tenant_trans('order_detail.remarks') }}</div>
                    <div class="whitespace-pre-wrap break-words text-sm font-medium text-gray-900"
                      x-text="ap?.remarks ?? '-'">
                    </div>
                  </div>

                </li>
              </template>
            </ul>

          </section>

          {{-- ===== Approval History (immutable log) ===== --}}
          <section class="rounded-lg border border-gray-200 bg-gray-50/60 p-3 sm:rounded-xl sm:p-5"
            x-data="{ histOpen: false }">

            <button @click="histOpen = !histOpen" class="flex w-full items-center justify-between text-left">
              <h3 class="text-base font-semibold text-gray-900">
                承認履歴（全記録）
              </h3>
              <span class="text-xs text-gray-500" x-text="histOpen ? '▲ 閉じる' : '▼ 開く'"></span>
            </button>

            <div x-collapse x-show="histOpen">
              <template x-if="!(detailOrder?.approve_histories?.length)">
                <p class="mt-3 text-sm text-gray-500">履歴はまだありません。</p>
              </template>

              <ul class="mt-3 space-y-2" x-show="detailOrder?.approve_histories?.length">
                <template :key="i" x-for="(h, i) in (detailOrder?.approve_histories ?? [])">
                  <li class="shadow-xs rounded-lg border border-gray-200 bg-white px-3 py-2 text-sm">
                    <div class="flex items-center justify-between gap-2">
                      <span class="font-semibold text-gray-800"
                        x-text="h.user?.user_name ?? h.user?.login_id ?? '-'"></span>
                      <span
                        class="inline-flex items-center rounded-full bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-700"
                        x-text="h.status_name ?? '-'"></span>
                    </div>
                    <div class="mt-0.5 text-xs text-gray-500" x-text="fmtDate(h.created_at)"></div>
                    <template x-if="h.remarks">
                      <div
                        class="mt-1.5 whitespace-pre-wrap break-words rounded-sm bg-gray-50 px-2 py-1 text-xs text-gray-700"
                        x-text="h.remarks"></div>
                    </template>
                  </li>
                </template>
              </ul>
            </div>
          </section>

        </div>

        <!-- ================================================================================= -->
        <!-- ========================= RIGHT SIDE: ALL ORDER DATA ============================ -->
        <!-- ================================================================================= -->
        <div class="w-full overflow-y-auto pl-0 sm:pl-2 lg:w-2/3">

          <!-- ===================== SUMMARY CARDS / DEADLINES / STORES ===================== -->
          <div class="grid grid-cols-1 gap-3 sm:gap-4 md:grid-cols-2">

            <!-- 注文概要 -->
            <section class="rounded-lg border border-gray-200 bg-white p-3 sm:rounded-xl sm:p-5">
              <h3 class="mb-3 flex items-center gap-2 text-base font-semibold text-gray-900">
                <i class="fas fa-receipt"></i><span>{{ tenant_trans('order_detail.text_005') }}</span>
              </h3>
              <div class="space-y-2 text-sm text-gray-700">
                <div class="flex justify-between">
                  <span class="text-gray-500">{{ tenant_trans('order_detail.text_006') }}</span>
                  <span class="font-medium" x-text="detailOrder?.order_no ?? '-'"></span>
                </div>
                <div class="flex justify-between">
                  <span class="text-gray-500">{{ tenant_trans('order_detail.text_007') }}</span>
                  <span class="font-medium" x-text="detailOrder?.ordered_at ?? detailOrder?.created_at ?? '-'"></span>
                </div>
              </div>
            </section>

            @if (!in_array(current_tenant(), [\App\Enums\Tenant::FUJI->value]))
              <!-- 承認期限 -->
              <section class="rounded-lg border border-gray-200 bg-white p-3 sm:rounded-xl sm:p-5">
                <h3 class="mb-3 flex items-center gap-2 text-base font-semibold text-gray-900">
                  <i class="fas fa-hourglass-half"></i><span>{{ tenant_trans('order_detail.text_008') }}</span>
                </h3>
                <div class="space-y-2 text-sm text-gray-700">
                  <div class="flex justify-between">
                    <span class="text-gray-500">{{ tenant_trans('order_detail.text_009') }}</span>
                    <span class="font-medium" x-text="detailOrder?.final_approval_date ?? '-'"></span>
                  </div>
                  <div class="flex justify-between">
                    <span class="text-gray-500">{{ tenant_trans('order_detail.text_010') }}</span>
                    <span class="font-medium" x-text="detailOrder?.data_register_end_date ?? '-'"></span>
                  </div>
                </div>
              </section>
            @endif

            <!-- 発注店舗 -->
            <section class="rounded-lg border border-gray-200 bg-white p-3 sm:rounded-xl sm:p-5">
              <h3 class="mb-3 flex items-center gap-2 text-base font-semibold text-gray-900">
                <i class="fas fa-store"></i><span>{{ tenant_trans('order_detail.text_011') }}</span>
                <span class="ml-2 rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-600"
                  x-text="(detailOrder?.order_has_stores?.length ?? 0) + ' 件'"></span>
              </h3>

              <template x-if="!detailOrder?.order_has_stores || detailOrder.order_has_stores.length === 0">
                <p class="text-sm text-gray-500">{{ tenant_trans('order_detail.text_012') }}</p>
              </template>

              <div class="space-y-3" x-show="detailOrder?.order_has_stores?.length">
                <template :key="os?.order_store_id ?? i" x-for="(os, i) in detailOrder?.order_has_stores">
                  <dl class="grid grid-cols-[auto,1fr] gap-x-4 gap-y-1 rounded-lg border border-gray-200 p-3">
                    <dt class="text-gray-500">{{ tenant_trans('order_detail.text_013') }}</dt>
                    <dd class="truncate text-right font-medium" x-text="os?.store?.store_name ?? '-'"></dd>

                    <dt class="text-gray-500">{{ tenant_trans('order_detail.text_014') }}</dt>
                    <dd class="truncate text-right font-medium"
                      x-text="os?.store?.store_group?.name ??
 os?.store?.store_area?.store_area_name ?? '-'">
                    </dd>

                    <dt class="text-gray-500">{{ tenant_trans('order_detail.text_015') }}</dt>
                    <dd class="truncate text-right font-medium" x-text="os?.store?.store_cd ?? '-'"></dd>
                  </dl>
                </template>
              </div>
            </section>

            <!-- 納品先店舗 -->
            <section class="rounded-lg border border-gray-200 bg-white p-3 sm:rounded-xl sm:p-5">
              <h3 class="mb-3 flex items-center gap-2 text-base font-semibold text-gray-900">
                <i class="fas fa-truck"></i><span>{{ tenant_trans('order_detail.text_016') }}</span>
                <span class="ml-2 rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-600"
                  x-text="(detailOrder?.order_has_stores_delivery?.length ?? 0) + ' 件'"></span>
              </h3>

              <template x-if="(detailOrder?.order_has_stores_delivery?.length ?? 0) === 0">
                <p class="text-sm text-gray-500">{{ tenant_trans('order_detail.text_017') }}</p>
              </template>

              <div class="space-y-3" x-show="detailOrder?.order_has_stores_delivery?.length">
                <template :key="ds?.order_store_id ?? i" x-for="(ds, i) in detailOrder?.order_has_stores_delivery">
                  <dl class="grid grid-cols-[auto,1fr] gap-x-4 gap-y-1 rounded-lg border border-gray-200 p-3">
                    <dt class="text-gray-500">{{ tenant_trans('order_detail.text_018') }}</dt>
                    <dd class="truncate text-right font-medium" x-text="ds?.store?.store_name ?? '-'"></dd>

                    <dt class="text-gray-500">{{ tenant_trans('order_detail.text_019') }}</dt>
                    <dd class="truncate text-right font-medium"
                      x-text="ds?.store?.store_group?.name ??
 ds?.store?.store_area?.store_area_name ?? '-'">
                    </dd>

                    <dt class="text-gray-500">{{ tenant_trans('order_detail.text_020') }}</dt>
                    <dd class="truncate text-right font-medium" x-text="ds?.store?.store_cd ?? '-'"></dd>
                  </dl>
                </template>
              </div>
            </section>

          </div> <!-- end summary grid -->

          @if (TenantContext::get(App\Enums\TenantContextKey::SUPPLIER_DELIVERY_SLIP->value))
            <!-- 配送状況 -->
            <section class="mt-3 rounded-lg border border-gray-200 bg-white sm:mt-4 sm:rounded-xl"
              x-data="{
                  get groupedInvoices() {
                      if (!detailOrder?.invoices) return [];
                      const groups = {};
                      detailOrder.invoices.forEach(inv => {
                          const id = inv.invoice_invoice_id;
                          if (!groups[id]) {
                              groups[id] = {
                                  ...inv,
                                  products: []
                              };
                          }
                          // Find product name from products array
                          const prod = detailOrder.products?.find(p => (p.product_product_id ?? p.id) === inv.product_product_id);
                          if (prod) {
                              groups[id].products.push(prod.product?.product_name ?? prod.product_name ?? '-');
                          }
                      });
                      return Object.values(groups);
                  }
              }" x-show="groupedInvoices.length">
              <div class="flex items-center justify-between border-b px-5 py-3">
                <h3 class="text-base font-semibold text-gray-900">配送状況</h3>
                <span class="rounded-full bg-gray-100 px-2 py-0.5 text-xs text-gray-600"
                  x-text="groupedInvoices.length + ' 件'"></span>
              </div>

              <div class="space-y-3 p-3 sm:space-y-4 sm:p-5">
                <template :key="inv.invoice_invoice_id" x-for="inv in groupedInvoices">
                  <div class="shadow-xs rounded-xl border border-gray-100 bg-gray-50/30 p-4">
                    <div class="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
                      <div class="flex-1 space-y-2">
                        <!-- 商品名リスト -->
                        <div class="flex items-start gap-2">
                          <span class="text-xs font-semibold text-gray-500">配送商品:</span>
                          <span class="text-sm font-medium text-gray-900" x-text="inv.products.join(' / ')"></span>
                        </div>

                        <!-- 配送業者 & 伝票番号 -->
                        <div class="flex flex-wrap items-center gap-x-4 gap-y-1">
                          <div class="flex items-center gap-1.5">
                            <i class="fas fa-truck text-gray-400"></i>
                            <span class="text-sm font-semibold text-gray-700"
                              x-text="inv.service_name ?? inv.invoice?.delivery?.service_name ?? '-'"></span>
                          </div>
                          <div class="flex items-center gap-1.5">
                            <span class="text-xs text-gray-500">伝票番号:</span>
                            <span class="font-mono text-sm font-bold text-gray-900"
                              x-text="inv.delivery_slip_id ?? '-'"></span>
                          </div>
                        </div>
                      </div>

                      <!-- 配送ステータス -->
                      <div class="flex flex-col items-end gap-2">
                        <template x-if="inv.is_delivered">
                          <span
                            class="inline-flex items-center rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-bold text-emerald-700">
                            <i class="fas fa-check-circle mr-1"></i>配達完了
                          </span>
                        </template>
                        <template x-if="!inv.is_delivered && inv.delivery_slip_id">
                          <span
                            class="inline-flex items-center rounded-full bg-blue-100 px-2.5 py-1 text-xs font-bold text-blue-700">
                            <i class="fas fa-shipping-fast mr-1"></i>配送中
                          </span>
                        </template>
                        <div class="text-xs font-semibold text-gray-600" x-text="inv.tracking_status ?? ''"></div>
                      </div>
                    </div>

                    <!-- 追跡エラー表示 -->
                    <template x-if="inv.tracking_error">
                      <div class="mt-1 flex items-center justify-end gap-1 text-xs font-bold text-red-600">
                        <i class="fas fa-exclamation-triangle"></i>
                        <span x-text="inv.tracking_error"></span>
                      </div>
                    </template>
                    <!-- トラッキング履歴 (タイムライン風) -->
                    <template x-if="inv.tracking_history && inv.tracking_history.length > 0">
                      <div class="mt-4 overflow-hidden rounded-lg border border-gray-100 bg-white">
                        <div
                          class="bg-gray-50 px-3 py-1.5 text-[11px] font-bold uppercase tracking-wider text-gray-500">
                          追跡履歴</div>
                        <div class="max-h-48 overflow-y-auto p-3">
                          <div class="relative ml-2 border-l-2 border-gray-200 py-2">
                            <template :key="idx" x-for="(history, idx) in inv.tracking_history">
                              <div class="relative mb-4 pl-8">

                                <!-- Vertical line (optional, if you have timeline line) -->
                                <div class="absolute bottom-0 left-2 top-0 w-px bg-gray-200"></div>

                                <!-- Dot -->
                                <div
                                  class="bg-{{ $themeColor ?? 'emerald' }}-500 shadow-xs absolute left-0 top-1.5 h-4 w-4 rounded-full border-2 border-white">
                                </div>

                                <!-- Content -->
                                <div>
                                  <div class="flex flex-col sm:flex-row sm:items-center sm:gap-3">
                                    <span class="whitespace-nowrap text-xs font-bold text-gray-900"
                                      x-text="history.date"></span>
                                    <span
                                      class="inline-flex rounded-sm bg-gray-100 px-1.5 py-0.5 text-[10px] font-bold text-gray-700"
                                      x-text="history.status"></span>
                                  </div>
                                  <div class="mt-0.5 text-xs text-gray-600" x-text="history.location"></div>
                                </div>

                              </div>

                            </template>
                          </div>
                        </div>
                      </div>
                    </template>
                  </div>
                </template>
              </div>
            </section>
          @endif

          <!-- ===================== TENANT DEFINED FIELDS ===================== -->
          @if (!empty($visibleOrder) && in_array(true, $visibleOrder, true))
            <section class="mt-4 rounded-lg border border-gray-200 bg-white sm:mt-6 sm:rounded-xl">
              <div class="flex items-center justify-between border-b px-5 py-3">
                <h3 class="text-base font-semibold text-gray-900">{{ tenant_trans('order_detail.text_021') }}</h3>

                <button @click="showOrderTenantFields = !showOrderTenantFields"
                  class="text-sm font-medium text-gray-600 hover:text-gray-900" type="button" x-data>
                  <span x-text="showOrderTenantFields ? '閉じる' : '開く'"></span>
                </button>
              </div>

              <div class="px-3 py-3 sm:px-5 sm:py-4" x-data="{ showOrderTenantFields: true }" x-show="showOrderTenantFields"
                x-transition>
                <div class="grid grid-cols-1 gap-3 md:grid-cols-5">

                  @for ($i = 1; $i <= 100; $i++)
                    @php $field = "item_{$i}"; @endphp

                    @if (!empty($visibleOrder[$field]))
                      @php
                        $label = $orderTenantFields[$field] ?? "item_{$i}";
                      @endphp

                      <div class="rounded-lg border border-gray-200 bg-gray-50 px-3 py-2">
                        <div class="truncate text-xs font-semibold text-gray-500">{{ $label }}</div>

                        <div class="mt-1 break-all text-sm text-gray-900"
                          x-text="(detailOrder?.tenant_define || {})['{{ $field }}'] ?? '-'"></div>
                      </div>
                    @endif
                  @endfor

                </div>
              </div>
            </section>
          @endif

          <!-- ===================== PRODUCTS TABLE ===================== -->
          <section class="mt-4 rounded-lg border border-gray-200 bg-white sm:mt-5 sm:rounded-xl">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b px-3 py-3 sm:px-5">
              <h3 class="text-base font-semibold text-gray-900">{{ tenant_trans('order_detail.text_022') }}</h3>

              <div
                class="bg-{{ $themeColor ?? 'emerald' }}-50 text-{{ $themeColor ?? 'emerald' }}-700 ring-{{ $themeColor ?? 'emerald' }}-100 rounded-lg px-2 py-1 text-right ring-1 sm:px-3">
                <span
                  class="text-{{ $themeColor ?? 'emerald' }}-700/70 mr-1 text-xs">{{ tenant_trans('order_detail.text_023') }}</span>
                <span class="text-lg font-bold"
                  x-text="detailOrder?.total_tax?.toLocaleString('ja-JP',{style:'currency',currency:'JPY'})"></span>
              </div>

              <div
                class="bg-{{ $themeColor ?? 'emerald' }}-50 text-{{ $themeColor ?? 'emerald' }}-700 ring-{{ $themeColor ?? 'emerald' }}-100 rounded-lg px-2 py-1 text-right ring-1 sm:px-3">
                <span
                  class="text-{{ $themeColor ?? 'emerald' }}-700/70 mr-1 text-xs">{{ tenant_trans('order_detail.text_024') }}</span>
                <span class="text-lg font-bold"
                  x-text="detailOrder?.filtered_amount?.toLocaleString('ja-JP',{style:'currency',currency:'JPY'})"></span>
              </div>
            </div>

            <div class="overflow-x-auto scroll-smooth">
              <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-gray-700">
                  <tr>
                    <template :key="i" x-for="(col, i) in allColumns">
                      <th :class="col._alignRight ? 'text-right' : 'text-left'"
                        :style="colWidths[i] ? `width:${colWidths[i]}px` : ''" class="px-4 py-2 font-medium"
                        x-text="col.label"></th>
                    </template>
                  </tr>
                </thead>

                <tbody class="text-gray-800">
                  <template :key="product?.product?.product_id ?? product?.product_id ?? product?.id ?? rIdx"
                    x-for="(product, rIdx) in (typeof products !== 'undefined' && Array.isArray(products) ? products : [])">
                    <tr class="hover:bg-gray-50/70">
                      <template :key="i" x-for="(col, i) in allColumns">
                        @include('tenant.Back.tabs.product.dynamic_product')
                      </template>
                    </tr>
                  </template>

                  <template x-if="!tableLoading && (!products || !products.length)">
                    <tr>
                      <td :colspan="(allColumns?.length || 1)" class="px-4 py-6 text-center text-gray-500">
                        {{ tenant_trans('order_detail.text_025') }}</td>
                    </tr>
                  </template>
                </tbody>
              </table>
            </div>
          </section>

        </div> <!-- END RIGHT COLUMN -->
      </div> <!-- END BODY WRAPPER -->

      <!-- ===================== FOOTER ===================== -->
      @php
        $actions = $footer_actions ?? ($table_actions ?? []);

        $actions = array_map(function ($action) {
            foreach (['onClick', 'showIf'] as $key) {
                if (!empty($action[$key])) {
                    $action[$key] = preg_replace('/\brecord\b/', 'detailOrder', $action[$key]);
                }
            }
            return $action;
        }, $actions);
      @endphp

      <div
        class="sticky bottom-0 flex flex-col gap-2 border-t bg-gray-50 p-3 sm:flex-row sm:flex-wrap sm:items-center sm:justify-end sm:p-4">
        @foreach ($actions as $action)
          @php $on = $action['onClick'] ?? ''; @endphp
          @continue(isset($on) && str_contains($on,'openDetail('))
 @php $condition = trim($action['showIf'] ?? '') ?: 'true'; @endphp

<div class="w-full sm:w-auto" x-cloak x-show="{{ $condition }}">
 <x-back::button
:class="trim(($action['class'] ?? '') . ' w-full sm:w-auto')"
 :icon="!empty($action['icon']) ? $action['icon'] : null"
 :label="$action['label'] ?? ''"
 :on-click="$action['onClick'] ?? null"
 />
 </div>
 @endforeach

<x-back::button class="w-full rounded-lg border border-gray-300 bg-white px-4 py-2 text-gray-800 hover:bg-gray-100 sm:w-auto"
 label="{{ tenant_trans('order_detail.close') }}" on-click="() => { isDetailOpen = false }" />
 </div>

 </div> <!-- END MODAL CONTAINER -->
 </div>
</template>
