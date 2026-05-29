@php
  $theme = include resource_path('views/tenant/Back/layouts/theme_vars.php');
  $isDark = $theme['theme']['is_dark'] ?? false;

  // Colors - use gradient-compatible variables
  $brandBg = $bgClass ?? ($theme['brandBg'] ?? 'bg-emerald-600');
  $successBg = $theme['btnSuccess'] ?? 'bg-green-600';
  $dangerBg = $theme['btnDanger'] ?? 'bg-red-600';
  $btnGhost = $theme['btnGhost'] ?? 'bg-gray-100';

  $successColor = $theme['success']['bgClass'] ?? 'bg-green-600';
  $dangerColor = $theme['danger']['bgClass'] ?? 'bg-red-600';

  // Use theme variables that support gradients
  $focusRingBrand200 = $theme['ring']['200'] ?? 'focus:ring-emerald-200';

  // Active/press helpers (nice touch feedback)
  $pressAll = $pressAll ?? 'active:brightness-95 active:scale-[.99]';
@endphp

<template x-teleport="body">
  <div @click.self="closeApprovalModal()" @keydown.escape.window="closeApprovalModal()"
    class="fixed inset-x-0 bottom-0 top-16 z-[12200] flex items-start justify-center bg-black/50 p-0 sm:inset-0 sm:items-center sm:p-4"
    x-cloak x-data="{
        // Per-item decisions for supplier processing
        supplierItems: [],
    
        // ===== Reject reason state (new) =====
        rejectReasons: [
            '金額・内容が予算と合わない',
            '内容に不備がある（枚数・期間・対象など）',
            '販促企画の意図と異なる',
            'スケジュールに間に合わない',
            '店舗情報に誤りがある',
            'その他',
        ],
        selectedRejectReasons: [],
        otherReasonText: '',
    
        initFromOrder() {
            const defaultStatus = {{ (int) ($default_supplier_status ?? 0) }};
    
            const list = (selectedOrder?.products ?? selectedOrder?.items ?? []).map((it, idx) => {
                const row = {
                    key: it?.product?.product_id ?? it?.id ?? idx,
                    name: it?.product?.product_name ?? it?.product_name ?? '-',
                    qty: Number(it?.quantity ?? it?.qty ?? 0),
                    desired: it?.desired_delivery_date ?? it?.delivery_date ?? '',
    
                    // unified confirmed date field
                    confirmed_delivery_date: it?.confirmed_delivery_date ??
                        it?.delivery_date_confirmed ??
                        it?.desired_delivery_date ??
                        it?.delivery_date ??
                        it?.confirmed_date ??
                        '',
    
                    supplier_status_id: Number(it?.supplier_status_id ?? defaultStatus),
                    status_name: '',
                    delivery_id: it?.delivery_id ?? '',
                    delivery_time_id: it?.delivery_time_id ?? '',
                    delivery_slip_id: it?.delivery_slip_id ?? '',
                    rejected: Boolean(it?.rejected),
                };
                // ★ rejected の場合は自動で却下ステータス(stepRejectValue)をセット
                if (row.rejected && this.stepRejectValue) {
                    row.status_name = this.stepRejectValue;
                }
    
                return row;
            });
    
            this.supplierItems = list;
    
            if (dialogMode === 'reject') {
                this.selectedRejectReasons = [];
                this.otherReasonText = '';
            }
            // After this.supplierItems = list;
            if (this.isManagerRole()) {
                // default to approve if not set
                const decision = this.orderDecision || 'approve';
                this.applyManagerDecisionToItems(decision);
            }
    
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
                second: '2-digit',
            });
        },
    
        // Combine selected reasons + その他 text for preview / payload
        finalRemark() {
            const parts = [...this.selectedRejectReasons];
    
            if (parts.includes('その他') && this.otherReasonText?.trim()) {
                const idx = parts.indexOf('その他');
                parts[idx] = `その他：${this.otherReasonText.trim()}`;
            }
    
            const commentText = (this.remark || '').trim();
            if (commentText) {
                parts.push(commentText);
            }
    
            return parts.join('／');
        },
    }" x-init="$watch('isApproveDialogOpen', v => { if (v) initFromOrder() });
    $watch('isRejectDialogOpen', v => { if (v) initFromOrder() });
    if (isApproveDialogOpen || isRejectDialogOpen) initFromOrder();" x-show="isApproveDialogOpen || isRejectDialogOpen"
    x-transition.opacity>
    <!-- Modal container -->
    <div :aria-labelledby="dialogMode === 'reject' ? 'sup-reject-title' : 'sup-approve-title'" aria-modal="true"
      class="flex h-full max-h-full w-full max-w-2xl flex-col overflow-hidden rounded-none bg-white shadow-2xl ring-1 ring-gray-200 sm:h-auto sm:max-h-[85vh] sm:rounded-lg"
      role="dialog" x-transition.scale>
      <!-- Header -->
      <div class="p-6">
        <h2 :id="dialogMode === 'reject' ? 'sup-reject-title' : 'sup-approve-title'"
          class="text-lg font-bold text-gray-900"
          x-text="process_type === 'delivery' ? '出荷処理' : (dialogMode === 'approve' ? '承認・却下処理' : '承認・却下処理')"></h2>
        <p class="mt-1 text-sm text-gray-600">
          発注番号:
          <span class="font-medium" x-text="selectedOrder?.order_no || '-'"></span><span
            x-text="process_type === 'delivery' ? '{{ tenant_trans('approval_reject_modal.text_082') }}' : '{{ tenant_trans('approval_reject_modal.text_001') }}'"></span>
        </p>
      </div>

      <!-- Body (scrollable) -->
      <div class="flex-1 overflow-y-auto overscroll-contain px-6 pb-6">
        <!-- 発注概要 -->
        <div class="rounded-lg border border-gray-200 bg-gray-50">
          <div class="border-b border-gray-200 p-3 text-sm font-semibold text-gray-700">
            {{ tenant_trans('approval_reject_modal.text_002') }}</div>
          <div class="grid grid-cols-1 gap-x-6 gap-y-3 p-4 text-sm sm:grid-cols-2">
            <div>
              <div class="text-gray-500">{{ tenant_trans('approval_reject_modal.text_003') }}</div>
              <div class="rounded-sm bg-white p-2" x-text="fmtDate(selectedOrder?.created_at) || '-'"></div>
            </div>

            <!-- 店舗（複数） -->
            <div class="sm:col-span-2">
              <div class="mb-1 text-gray-500">{{ tenant_trans('approval_reject_modal.store') }}</div>

              <div class="mb-2 flex flex-wrap items-center gap-2 text-xs text-gray-600">
                <span
                  x-text="Array.isArray(selectedOrder?.order_has_stores)
 ? `合計: ${(() => {
 const stores = selectedOrder.order_has_stores;
 const seen = new Set();
 return stores.filter(s => {
 const cd = s?.store?.store_cd;
 if (!cd || seen.has(cd)) return false;
 seen.add(cd);
 return true;
 }).length;
 })()}店舗`
 : '—'"></span>

                <template :key="i"
                  x-for="(grp, i) in (() => {
 const g = {};
 (selectedOrder?.order_has_stores || []).forEach(s => {
 const name = s?.store?.prefecture?.prefecture_name
 ?? s?.store?.city?.city_name
 ?? '—';
 g[name] = (g[name] || 0) + 1;
 });
 return Object.entries(g).map(([name, count]) => ({ name, count }));
 })()">
                  <span class="inline-flex items-center rounded-full bg-slate-100 px-2 py-0.5">
                    <span x-text="grp.name"></span>
                    <span class="ml-1 text-slate-500" x-text="`(${grp.count})`"></span>
                  </span>
                </template>
              </div>

              <div class="rounded-sm border border-gray-200 bg-white p-2">
                <div class="overflow-x-auto">
                  <table class="w-full text-sm">
                    <thead class="sticky top-0 bg-gray-50 text-gray-600">
                      <tr>
                        <th class="px-2 py-2 text-left font-medium">
                          {{ tenant_trans('approval_reject_modal.text_005') }}
                        </th>
                        <th class="px-2 py-2 text-left font-medium">
                          {{ tenant_trans('approval_reject_modal.text_006') }}
                        </th>
                        <th class="px-2 py-2 text-left font-medium">
                          {{ tenant_trans('approval_reject_modal.address') }}
                        </th>
                        <th class="px-2 py-2 text-left font-medium">
                          {{ tenant_trans('approval_reject_modal.text_008') }}
                        </th>
                      </tr>
                    </thead>
                    <tbody>
                      <template :key="it.order_store_id ?? idx"
                        x-for="(it, idx) in (() => {
 const stores = selectedOrder?.order_has_stores || [];
 const seen = new Set();
 return stores.filter(s => {
 const cd = s?.store?.store_cd;
 if (!cd || seen.has(cd)) return false;
 seen.add(cd);
 return true;
 });
 })()">
                        <tr class="border-t border-gray-100">
                          <td class="px-2 py-1.5" x-text="it?.store?.store_name ?? '-'"></td>
                          <td class="px-2 py-1.5" x-text="it?.store?.store_cd ?? '-'"></td>
                          <td class="px-2 py-1.5" x-text="it?.address ?? it?.store?.address ?? '-'"></td>
                          <td class="px-2 py-1.5" x-text="it?.store?.phone_no ?? '-'"></td>
                        </tr>
                      </template>
                      <template x-if="!(selectedOrder?.order_has_stores?.length)">
                        <tr>
                          <td class="px-2 py-2 text-gray-400" colspan="4">
                            {{ tenant_trans('approval_reject_modal.text_009') }}</td>
                        </tr>
                      </template>
                    </tbody>
                  </table>
                </div>
              </div>
            </div>

            <div>
              <div class="text-gray-500">{{ tenant_trans('approval_reject_modal.text_010') }}</div>
              <div class="rounded-sm bg-white p-2"
                x-text="Array.isArray(selectedOrder?.products ?? selectedOrder?.items)
 ? `${(selectedOrder?.products ?? selectedOrder?.items).length}点` : '-'">
              </div>
            </div>

            <div>
              <div class="text-gray-500">{{ tenant_trans('approval_reject_modal.text_011') }}</div>
              <div class="rounded-sm bg-white p-2"
                x-text="(() => {
 const base = Number(selectedOrder?.filtered_amount ?? 0);
 let deliveryCost = 0;

 (supplierItems || []).forEach(row => {
 const times = timesFor?.(row.delivery_id) || [];
 const t = times.find(tt => String(tt.delivery_time_id) === String(row.delivery_time_id));
 if (t) deliveryCost += Number(t.delivery_time_cost || 0);
 });

 const total = base + deliveryCost;
 const baseStr = base.toLocaleString('ja-JP', { style: 'currency', currency: 'JPY' });
 const addStr = deliveryCost > 0
 ? ` + ¥${deliveryCost.toLocaleString()}`
 : '';
 return `${baseStr}${addStr}`;
 })()">
              </div>
            </div>

            <div class="sm:col-span-2">
              <div class="text-gray-500">{{ tenant_trans('approval_reject_modal.text_012') }}</div>
              <div class="rounded-sm bg-white p-2"
                x-text="(() => {
 const list = (selectedOrder?.products ?? selectedOrder?.items ?? [])
 .map(i => i?.desired_delivery_date ?? i?.delivery_date)
 .filter(Boolean);
 if (!list.length) return '—';
 return list.sort()[0]; // earliest
 })()">
              </div>
            </div>
          </div>
        </div>

        <!-- 商品ごとの承認設定（既存） -->
        {{-- =========================
 商品承認UI（Role-based）
 - store_manager / hq_manager => ORDER-level approve/reject
 - supplier => item-level approve/reject + bulk actions
========================= --}}

        <div class="mt-6">
          <div class="mb-2 flex items-center justify-between">
            <div class="text-sm font-semibold text-gray-700" x-text="isManagerRole() ? '発注単位の承認' : '商品ごとの承認・出荷'"></div>

            {{-- Tiny hint --}}
            <div class="text-xs text-gray-500">
              <template x-if="isManagerRole()">
                <span>{{ tenant_trans('approval_reject_modal.text_013') }}</span>
              </template>
              <template x-if="!isManagerRole()">
                <span>{{ tenant_trans('approval_reject_modal.text_014') }}</span>
              </template>
            </div>
          </div>

          {{-- ========== ORDER LEVEL (Manager/HQ) ========== --}}
          <template x-if="isManagerRole()">
            <div class="rounded-lg border border-gray-200 bg-white p-4">
              <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div class="text-sm text-gray-700">
                  発注番号:
                  <span class="font-semibold" x-text="selectedOrder?.order_no || '-'"></span>
                </div>
              </div>

              <div class="mt-3 rounded-md bg-gray-50 p-3 text-xs text-gray-600">
                <!-- ===== Summary numbers ===== -->
                <div class="flex flex-wrap gap-x-6 gap-y-1">
                  <div>
                    商品点数:
                    <span class="font-semibold"
                      x-text="Array.isArray(selectedOrder?.products ?? selectedOrder?.items)
 ? (selectedOrder?.products ?? selectedOrder?.items).length
 : 0"></span>
                  </div>

                  <div>
                    店舗数:
                    <span class="font-semibold"
                      x-text="Array.isArray(selectedOrder?.order_has_stores)
 ? (() => {
 const stores = selectedOrder.order_has_stores;
 const seen = new Set();
 return stores.filter(s => {
 const cd = s?.store?.store_cd;
 if (!cd || seen.has(cd)) return false;
 seen.add(cd);
 return true;
 }).length;
 })()
 : 0"></span>
                  </div>

                  <div>
                    合計金額:
                    <span class="font-semibold"
                      x-text="(() => {
 const base = Number(selectedOrder?.filtered_amount ?? 0);
 return base.toLocaleString('ja-JP', { style: 'currency', currency: 'JPY' });
 })()"></span>
                  </div>
                </div>

                <!-- ===== Product list ===== -->
                <div class="mt-2 border-t border-gray-200 pt-2">
                  <div class="mb-1 font-semibold text-gray-700">
                    {{ tenant_trans('approval_reject_modal.text_015') }}
                  </div>

                  <ul class="space-y-0.5">
                    <template :key="it?.product?.product_id ?? it?.id ?? idx"
                      x-for="(it, idx) in (selectedOrder?.products ?? selectedOrder?.items ?? [])">
                      <li class="flex justify-between gap-2">
                        <span class="truncate text-gray-800"
                          x-text="it?.product?.product_name ?? it?.product_name ?? '—'"></span>
                        <span class="shrink-0 font-semibold text-gray-700"
                          x-text="`× ${Number(it?.quantity ?? it?.qty ?? 0)}`"></span>
                      </li>
                    </template>

                    <template x-if="!(selectedOrder?.products ?? selectedOrder?.items)?.length">
                      <li class="text-gray-400">{{ tenant_trans('approval_reject_modal.text_016') }}
                      </li>
                    </template>
                  </ul>

                  <!-- ✅ MOVE HERE: centered segmented buttons -->
                  <div class="mt-4 flex justify-center">
                    <div class="shadow-xs inline-flex overflow-hidden rounded-md border border-gray-300 bg-white">
                      <button
                        :class="orderDecision === 'approve'
                            ?
                            '{{ $brandBg }} text-white hover:brightness-95' :
                            'bg-white text-gray-700 hover:bg-gray-50'"
                        @click="setOrderDecision('approve')"
                        class="focus:outline-hidden px-6 py-2 text-sm font-semibold"
                        type="button">{{ tenant_trans('approval_reject_modal.text_017') }}</button>

                      <div class="w-px bg-gray-200"></div>

                      <button
                        :class="orderDecision === 'reject'
                            ?
                            '{{ $dangerColor }} text-white hover:brightness-95' :
                            'bg-white text-gray-700 hover:bg-gray-50'"
                        @click="setOrderDecision('reject')"
                        class="focus:outline-hidden px-6 py-2 text-sm font-semibold"
                        type="button">{{ tenant_trans('approval_reject_modal.text_018') }}</button>

                    </div>
                  </div>
                </div>
              </div>
            </div>
          </template>

          {{-- ========== ITEM LEVEL (Supplier + Shipping) ========== --}}
          <template x-if="!isManagerRole()">
            <div class="rounded-lg border border-gray-200 bg-white">

              {{-- Bulk action bar --}}
              <div class="border-b border-gray-200 p-4">
                <div class="flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
                  <div class="flex flex-wrap items-end gap-3">
                    <template x-if="user_type === 'supplier' && process_type != 'delivery'">
                      <div>
                        <div class="mb-1 text-xs font-semibold text-gray-600">
                          {{ tenant_trans('approval_reject_modal.text_019') }}</div>
                        <div class="inline-flex overflow-hidden rounded-md border border-gray-300 bg-white">
                          <button
                            :class="bulkApprovalDecision === 'approve'
                                ?
                                '{{ $brandBg }} text-white hover:brightness-95' :
                                'bg-white text-gray-700 hover:bg-gray-50'"
                            @click="bulkSetApproval('approve')"
                            class="focus:outline-hidden px-3 py-1.5 text-sm font-semibold transition active:scale-[0.98] active:brightness-95"
                            type="button">{{ tenant_trans('approval_reject_modal.text_020') }}</button>

                          <div class="w-px bg-gray-200"></div>

                          <button
                            :class="bulkApprovalDecision === 'reject'
                                ?
                                '{{ $dangerColor }} text-white hover:brightness-95' :
                                'bg-white text-gray-700 hover:bg-gray-50'"
                            @click="bulkSetApproval('reject')"
                            class="focus:outline-hidden px-3 py-1.5 text-sm font-semibold transition active:scale-[0.98] active:brightness-95"
                            type="button">{{ tenant_trans('approval_reject_modal.text_021') }}</button>
                        </div>

                      </div>

                    </template>
                    <template x-if="process_type === 'delivery'">
                      {{-- Shipping bulk (you can map these to your actual supplier statuses or shipping statuses) --}}
                      <div>
                        <div class="mb-1 text-xs font-semibold text-gray-600">
                          {{ tenant_trans('approval_reject_modal.text_022') }}</div>
                        <div class="inline-flex overflow-hidden rounded-md border border-gray-300 bg-white">
                          <button
                            :class="bulkShippingDecision === 'shipped'
                                ?
                                '{{ $brandBg }} text-white hover:brightness-95' :
                                'bg-white text-gray-700 hover:bg-gray-50'"
                            @click="bulkSetShipping('shipped')"
                            class="focus:outline-hidden px-3 py-1.5 text-sm font-semibold transition active:scale-[0.98] active:brightness-95"
                            type="button">{{ tenant_trans('approval_reject_modal.text_023') }}</button>
                          <div class="w-px bg-gray-200"></div>
                          <button
                            :class="bulkShippingDecision === 'canceled'
                                ?
                                '{{ $dangerColor }} text-white hover:brightness-95' :
                                'bg-white text-gray-700 hover:bg-gray-50'"
                            @click="bulkSetShipping('canceled')"
                            class="focus:outline-hidden px-3 py-1.5 text-sm font-semibold transition active:scale-[0.98] active:brightness-95"
                            type="button">{{ tenant_trans('approval_reject_modal.text_024') }}</button>
                        </div>
                      </div>
                    </template>
                    <template x-if="user_type === 'supplier'">
                      <div>
                        <div class="mb-1 text-xs font-semibold text-gray-600">
                          {{ tenant_trans('approval_reject_modal.text_025') }}</div>
                        <input
                          class="focus:outline-hidden w-44 rounded-md border border-gray-300 px-2 py-1 text-sm focus:ring-2 focus:ring-blue-200"
                          lang="{{ str_replace('_', '-', app()->getLocale()) }}" type="date"
                          x-model="bulkConfirmedDate" />
                        <button @click="bulkApplyConfirmedDate()"
                          class="ml-2 rounded-md border border-gray-300 bg-white px-3 py-1.5 text-sm font-semibold hover:bg-gray-50"
                          type="button">{{ tenant_trans('approval_reject_modal.text_026') }}</button>
                      </div>
                    </template>
                    {{-- Optional: carrier/time/slip bulk if tenant feature enabled --}}
                    @if (TenantContext::get(App\Enums\TenantContextKey::SUPPLIER_DELIVERY_SERVICE->value))
                      <div>
                        <div class="mb-1 text-xs font-semibold text-gray-600">
                          {{ tenant_trans('approval_reject_modal.text_027') }}</div>
                        <select
                          class="focus:outline-hidden w-40 rounded-md border border-gray-300 bg-white px-2 py-1 text-sm focus:ring-2 focus:ring-blue-200"
                          x-model="bulkDeliveryId">
                          <option value="">
                            {{ tenant_trans('approval_reject_modal.text_028') }}</option>
                          @foreach ($deliveries as $delivery)
                            <option value="{{ $delivery['delivery_id'] }}">
                              {{ $delivery['service_name'] }}</option>
                          @endforeach
                        </select>
                        <button @click="bulkApplyCarrier()"
                          class="ml-2 rounded-md border border-gray-300 bg-white px-3 py-1.5 text-sm font-semibold hover:bg-gray-50"
                          type="button">{{ tenant_trans('approval_reject_modal.text_029') }}</button>
                      </div>
                    @endif

                    @if (TenantContext::get(App\Enums\TenantContextKey::SUPPLIER_DELIVERY_SLIP->value))
                      <div>
                        <div class="mb-1 text-xs font-semibold text-gray-600">
                          {{ tenant_trans('approval_reject_modal.text_030') }}</div>
                        <input
                          class="focus:outline-hidden w-48 rounded-md border border-gray-300 px-2 py-1 text-sm focus:ring-2 focus:ring-blue-200"
                          placeholder="{{ tenant_trans('approval_reject_modal.text_049') }}" type="text"
                          x-model="bulkSlipId" />
                        <button @click="bulkApplySlipId()"
                          class="ml-2 rounded-md border border-gray-300 bg-white px-3 py-1.5 text-sm font-semibold hover:bg-gray-50"
                          type="button">{{ tenant_trans('approval_reject_modal.text_031') }}</button>
                      </div>
                    @endif
                  </div>

                  <div class="text-xs text-gray-500">
                    対象: 表示中の全アイテム（却下済みは除外）
                  </div>
                </div>
              </div>

              {{-- Item table (your existing table kept) --}}
              <div class="overflow-x-auto">
                <table class="w-full text-sm">
                  <thead class="sticky top-0 bg-gray-50 text-gray-600">
                    <tr>
                      <th class="w-[18rem] px-4 py-2 text-left font-medium">
                        {{ tenant_trans('approval_reject_modal.text_032') }}</th>
                      <th class="w-20 px-3 py-2 text-right font-medium">
                        {{ tenant_trans('approval_reject_modal.quantity') }}</th>
                      <th class="w-32 px-3 py-2 text-right font-medium">
                        <span
                          x-text="process_type === 'delivery' ? '確定日' : '{{ tenant_trans('approval_reject_modal.text_034') }}'"></span>
                      </th>
                      <th class="w-32 px-3 py-2 text-right font-medium">
                        <span
                          x-text="process_type === 'delivery' ? '出荷日' : '{{ tenant_trans('approval_reject_modal.text_035') }}'"></span>
                      </th>
                      <th class="w-36 px-3 py-2 text-left font-medium">
                        <span
                          x-text="process_type === 'delivery' ? '出荷状況' : '{{ tenant_trans('approval_reject_modal.text_036') }}'"></span>
                      </th>

                      @if (TenantContext::get(App\Enums\TenantContextKey::SUPPLIER_DELIVERY_SLIP->value))
                        <th class="w-44 px-3 py-2 text-left font-medium">
                          {{ tenant_trans('approval_reject_modal.text_037') }}</th>
                      @endif
                      @if (TenantContext::get(App\Enums\TenantContextKey::SUPPLIER_DELIVERY_SERVICE->value))
                        <th class="w-40 px-3 py-2 text-left font-medium">
                          {{ tenant_trans('approval_reject_modal.text_038') }}</th>
                      @endif
                      @if (TenantContext::get(App\Enums\TenantContextKey::SUPPLIER_DELIVERY_TIME->value))
                        <th class="w-48 px-3 py-2 text-left font-medium">
                          {{ tenant_trans('approval_reject_modal.text_039') }}</th>
                      @endif
                    </tr>
                  </thead>

                  <tbody>
                    <template :key="row.key" x-for="(row, idx) in supplierItems">
                      <tr :class="row.rejected ? 'bg-gray-300 text-gray-400' : 'hover:bg-gray-50'"
                        class="border-t border-gray-100 transition-colors">

                        <td :class="row.rejected ? 'text-gray-500' : 'text-gray-800'" :title="row.name"
                          class="px-4 py-2 text-left align-top font-medium">
                          <div class="flex flex-wrap items-start gap-2">
                            <span class="break-words" x-text="row.name"></span>
                            <template x-if="row.rejected">
                              <span
                                class="inline-flex h-6 shrink-0 items-center justify-center whitespace-nowrap rounded-full border border-red-300 bg-white px-3 text-xs font-semibold text-red-600">{{ tenant_trans('approval_reject_modal.text_040') }}</span>
                            </template>
                          </div>
                        </td>

                        <td class="px-3 py-2 text-right" x-text="row.qty"></td>
                        <td class="px-3 py-2 text-right text-gray-700" x-text="row.desired || '-'"></td>

                        <td class="px-3 py-2 text-right">
                          <input :disabled="row.rejected"
                            class="focus:outline-hidden w-44 rounded-md border border-gray-300 px-2 py-1 text-sm focus:ring-2 focus:ring-blue-200 disabled:cursor-not-allowed disabled:bg-gray-100 disabled:text-gray-400"
                            lang="{{ str_replace('_', '-', app()->getLocale()) }}" type="date"
                            x-model="row.confirmed_delivery_date" />
                        </td>

                        <td class="px-3 py-2 text-left">
                          <select :disabled="row.rejected"
                            class="focus:outline-hidden w-32 rounded-md border border-gray-300 bg-white px-2 py-1 text-sm focus:ring-2 focus:ring-blue-200 disabled:cursor-not-allowed disabled:bg-gray-100 disabled:text-gray-400"
                            x-model="row.status_name">
                            <option value="">
                              {{ tenant_trans('approval_reject_modal.text_028') }}
                            </option>
                            <template :key="idx" x-for="(label, idx) in product_select_fields">
                              <option :value="label" x-text="label"></option>
                            </template>
                          </select>
                        </td>

                        @if (TenantContext::get(App\Enums\TenantContextKey::SUPPLIER_DELIVERY_SLIP->value))
                          <td class="px-3 py-2 text-left">
                            <input :disabled="row.rejected"
                              class="focus:outline-hidden w-44 rounded-md border border-gray-300 px-2 py-1 text-sm focus:ring-2 focus:ring-blue-200 disabled:bg-gray-100"
                              type="text" x-model="row.delivery_slip_id" />
                          </td>
                        @endif

                        @if (TenantContext::get(App\Enums\TenantContextKey::SUPPLIER_DELIVERY_SERVICE->value))
                          <td class="px-3 py-2 text-left">
                            <select :disabled="row.rejected" @change="onCarrierChange(row)"
                              class="focus:outline-hidden w-32 rounded-md border border-gray-300 bg-white px-2 py-1 text-sm focus:ring-2 focus:ring-blue-200 disabled:bg-gray-100"
                              x-model="row.delivery_id">
                              <option value="">
                                {{ tenant_trans('approval_reject_modal.text_041') }}
                              </option>
                              @foreach ($deliveries as $delivery)
                                <option value="{{ $delivery['delivery_id'] }}">
                                  {{ $delivery['service_name'] }}</option>
                              @endforeach
                            </select>
                          </td>
                        @endif

                        @if (TenantContext::get(App\Enums\TenantContextKey::SUPPLIER_DELIVERY_TIME->value))
                          <td class="px-3 py-2 text-left">
                            <select
                              :disabled="row.rejected || !row.delivery_id || timesFor(row.delivery_id)
                                  .length === 0"
                              class="delivery-time-select focus:outline-hidden mt-1 min-w-48 rounded-md border border-gray-300 bg-white px-2 py-1 text-sm focus:ring-2 focus:ring-blue-200 disabled:bg-gray-100"
                              x-model="row.delivery_time_id">
                              <option value="">
                                {{ tenant_trans('approval_reject_modal.text_042') }}
                              </option>
                              <template :key="t.delivery_time_id" x-for="t in timesFor(row.delivery_id)">
                                <option :value="t.delivery_time_id"
                                  x-text="`${t.delivery_time}（¥${Number(t.delivery_time_cost).toLocaleString()}）`">
                                </option>
                              </template>
                            </select>
                          </td>
                        @endif
                      </tr>
                    </template>

                    <template x-if="!supplierItems.length">
                      <tr>
                        <td class="px-3 py-3 text-center text-gray-400" colspan="8">
                          {{ tenant_trans('approval_reject_modal.text_043') }}</td>
                      </tr>
                    </template>
                  </tbody>
                </table>
              </div>
            </div>
          </template>
        </div>

        <!-- ▼ 却下理由（reject only） -->
        <div class="mt-5" x-show="hasAnyReject" x-transition>
          <label
            class="mb-2 block text-sm font-semibold text-gray-700">{{ tenant_trans('approval_reject_modal.text_044') }}<span
              class="text-red-500">*</span>
          </label>

          <div class="space-y-2">
            <template :key="i" x-for="(label, i) in rejectReasons">
              <label class="flex items-start gap-2 text-sm text-gray-800">
                <input :value="label"
                  class="mt-0.5 h-4 w-4 rounded-sm border-gray-300 text-red-600 focus:ring-red-500" type="checkbox"
                  x-model="selectedRejectReasons" />
                <span x-text="label"></span>
              </label>
            </template>

            <!-- 『その他』が選ばれたら追加入力 -->
            <div class="pl-6" x-show="selectedRejectReasons.includes('その他')">
              <div class="mb-1 flex items-center justify-between">
                <label class="text-xs text-gray-600">{{ tenant_trans('approval_reject_modal.text_045') }}</label>
                <span :class="(otherReasonText?.length || 0) > 255 ? 'text-red-600 font-semibold' : 'text-gray-500'"
                  class="text-xs" x-text="`${otherReasonText?.length || 0} / 255`"></span>
              </div>
              <input
                @input="if ((otherReasonText?.length || 0) > 255) { 
 otherReasonText = otherReasonText.substring(0, 255); 
 window.Swal && window.Swal.fire({
 icon: 'warning',
 title: '文字数制限',
 text: 'その他の理由は255文字以内で入力してください。',
 confirmButtonText: 'はい'
 });
 }"
                class="focus:outline-hidden mt-1 w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-red-500 focus:ring-2 focus:ring-red-200"
                maxlength="255" placeholder="{{ tenant_trans('approval_reject_modal.text_051') }}" type="text"
                x-model.trim="otherReasonText" />
            </div>
          </div>

          <!-- 送信プレビュー -->
          <p class="mt-2 text-xs text-gray-500">{{ tenant_trans('approval_reject_modal.text_046') }}<span
              class="font-medium" x-text="finalRemark() || '—'"></span>
          </p>
        </div>
        <!-- ▲ 却下理由 -->

        <!-- コメント（既存） -->
        <div class="mt-5" x-show="orderDecision === 'approve'">
          <div class="mb-1 flex items-center justify-between">
            <label
              class="block text-sm font-medium text-gray-700">{{ tenant_trans('approval_reject_modal.text_047') }}</label>
            <span :class="(remark?.length || 0) > 255 ? 'text-red-600 font-semibold' : 'text-gray-500'"
              class="text-xs" x-text="`${remark?.length || 0} / 255`"></span>
          </div>
          <textarea
            @input="if ((remark?.length || 0) > 255) { 
 remark = remark.substring(0, 255); 
 window.Swal && window.Swal.fire({
 icon: 'warning',
 title: '文字数制限',
 text: 'コメントは255文字以内で入力してください。',
 confirmButtonText: 'はい'
 });
 }"
            class="focus:outline-hidden w-full rounded-md border border-gray-300 px-3 py-2 text-sm text-gray-900 placeholder-gray-400 focus:border-blue-500 focus:ring-2 focus:ring-blue-200"
            maxlength="255" placeholder="{{ tenant_trans('approval_reject_modal.text_052') }}" rows="3"
            x-model="remark"></textarea>
        </div>
      </div>

      <!-- Footer -->
      <div class="flex justify-end gap-3 border-t p-4">
        <button @click="isApproveDialogOpen = false; isRejectDialogOpen = false"
          class="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50"
          type="button">{{ tenant_trans('approval_reject_modal.cancel') }}</button>

        <button
          :class="[
              '{{ $brandBg }}',
              '{{ $pressAll }}',
              '{{ $focusRingBrand200 }}',
              'rounded-md px-4 py-2 text-sm font-semibold text-white',
              'focus:outline-hidden focus:ring-2 focus:ring-offset-2',
              'disabled:cursor-not-allowed disabled:opacity-50'
          ]"
          :disabled="hasAnyReject && !finalRemark()?.trim()" @click="submitApprovalRejectAction()" type="button">
          <span x-text="'確定'"></span>
        </button>

      </div>
    </div>
  </div>
</template>
