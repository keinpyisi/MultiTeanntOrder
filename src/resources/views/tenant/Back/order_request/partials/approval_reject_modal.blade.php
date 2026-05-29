@php
  use Illuminate\Support\Str;

  // Use theme system variables instead of parsing
  $brandBg = $bgClass ?? 'bg-emerald-600';
  $brandTextFromBg = $text['600'] ?? 'text-emerald-600';
  $focusRingBrand200 = $ring['200'] ?? 'focus:ring-emerald-200';

  // Press helper
  $pressAll = $pressAll ?? 'active:brightness-95 active:scale-[.99]';

  // Panels (fallbacks)
  $panel = $surface['panel'] ?? 'bg-white';
  $border = $neutral['border'] ?? 'border-gray-200';
  $rounded = $rounded ?? 'rounded-md';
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

<!-- Lock body scroll when approve/reject modal is open -->
<div x-init="const watchOpen = () => (isApproveDialogOpen || isRejectDialogOpen);
$watch('isApproveDialogOpen', v => document.body.classList.toggle('modal-open', watchOpen()));
$watch('isRejectDialogOpen', v => document.body.classList.toggle('modal-open', watchOpen()));"></div>

<!-- =================== Request Approve / Reject Modal (Detail layout) =================== -->
<template x-teleport="body">
  <div @click.self="isApproveDialogOpen = false; isRejectDialogOpen = false"
    @keydown.escape.window="isApproveDialogOpen = false; isRejectDialogOpen = false" aria-modal="true"
    class="fixed inset-x-0 bottom-0 top-16 z-[12200] flex items-start justify-center bg-black/60 p-0 sm:inset-0 sm:items-center sm:p-4"
    role="dialog" x-cloak x-show="isApproveDialogOpen || isRejectDialogOpen" x-transition.opacity>
    <!-- Modal container (match detail modal sizing) -->
    <div @click.away="if (!window.Swal?.isVisible?.()) { isApproveDialogOpen = false; isRejectDialogOpen = false; }"
      class="flex h-full max-h-full w-full max-w-[90vw] flex-col overflow-hidden rounded-none bg-white shadow-2xl sm:h-auto sm:max-h-[90vh] sm:rounded-2xl"
      x-transition>
      <!-- ===================== HEADER (match detail) ===================== -->
      <div class="{{ $brandBg }} flex items-start justify-between gap-4 p-5 text-white">
        <div class="min-w-0">
          <p class="text-xs/5 opacity-90" x-text="dialogMode === 'approve' ? '承認' : '却下'">
          </p>

          <h2 class="mt-1 truncate text-xl font-bold">
            <span x-text="selectedOrder?.create_order_no || '-'"></span>
            <span class="mx-1">-</span>
            <span x-text="selectedOrder?.form?.name || '-'"></span>
          </h2>

          <p class="mt-1 text-sm/5 opacity-90">
            {{ tenant_trans('approval_reject_modal.text_067') }}:
            <span x-text="selectedOrder?.user?.user_name || '-'"></span>
          </p>
        </div>

        <button @click="isApproveDialogOpen = false; isRejectDialogOpen = false" aria-label="Close"
          class="focus:outline-hidden rounded-sm text-2xl text-white/90 hover:text-white"
          type="button">&times;</button>
      </div>

      <!-- ===================== BODY WRAPPER (same two-column layout) ===================== -->
      <div class="relative flex max-h-[80vh] flex-1 gap-4 overflow-hidden p-4">
        <!-- Loading overlay (same) -->
        <template x-if="detailLoading">
          <div
            class="absolute inset-0 z-10 flex flex-col items-center justify-center gap-4 bg-white/70 text-sm text-gray-500">
            <div class="relative h-10 w-40 overflow-hidden">
              <i class="fas fa-truck animate-moveDeliveryCar text-3xl"></i>
            </div>{{ tenant_trans('approval_reject_modal.text_053') }}
          </div>
        </template>

        <!-- ========================= LEFT SIDE: META / HISTORY / ACTION INPUTS ========================= -->
        <div class="flex w-1/3 flex-col gap-4 overflow-y-auto pr-2">
          <section class="{{ $border }} {{ $rounded }} {{ $brandBg }} border border-gray-200 p-4">
            <h4 class="mb-3 text-sm font-semibold text-white" x-text="dialogMode === 'approve' ? '承認' : '却下'">
            </h4>

            <!-- １．ステータス選択（データのこと・コメントの前） -->
            <div>
              <label
                class="mb-1 block text-sm font-medium text-white">{{ tenant_trans('approval_reject_modal.text_054') }}<span
                  class="text-red-500">*</span>
              </label>

              <select
                class="{{ $focusRingBrand200 }} focus:outline-hidden w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm focus:ring-2"
                x-model="status_name">
                <option value="">{{ tenant_trans('approval_reject_modal.please_select') }}</option>
                <template :key="idx" x-for="(label, idx) in product_select_fields">
                  <option :value="label" x-text="label"></option>
                </template>
              </select>
            </div>

            <!-- １．５ 業者を選択 -->
            <div class="mt-4"
              x-show="suppliers && Array.isArray(suppliers) && suppliers.length && haveSupplierData && isHqStep && isApproveSelection"
              x-transition>
              <label
                class="mb-1 block text-sm font-medium text-white">{{ tenant_trans('approval_reject_modal.text_056') }}<span
                  class="text-red-500">*</span>
              </label>

              <select
                class="{{ $focusRingBrand200 }} focus:outline-hidden w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm focus:ring-2"
                x-model="supplier_id">
                <option value="">{{ tenant_trans('approval_reject_modal.please_select') }}</option>
                <template :key="sup.supplier_id" x-for="sup in suppliers">
                  <option :value="sup.supplier_id" x-text="sup.supplier_name">
                  </option>
                </template>
              </select>

              <p class="mt-1 text-xs text-white">{{ tenant_trans('approval_reject_modal.text_057') }}<span
                  class="font-medium" x-text="supplier_id || '-'"></span>
              </p>
            </div>

            <!-- １．８ 納品予定日 -->
            <div class="mt-4" x-show="isSupplierStep && isApproveSelection" x-transition>
              <label
                class="mb-1 block text-sm font-medium text-white">{{ tenant_trans('approval_reject_modal.text_058') }}<span
                  class="text-red-500">*</span>
              </label>

              <input
                class="{{ $focusRingBrand200 }} focus:outline-hidden w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 placeholder-gray-400 focus:ring-2"
                lang="{{ str_replace('_', '-', app()->getLocale()) }}" name="real_delivery_date" type="date"
                x-model="real_delivery_date" />

              <p class="mt-1 text-xs text-gray-500">{{ tenant_trans('approval_reject_modal.text_059') }}</p>
            </div>

            <!-- ２．却下理由 -->
            <div class="mt-4" x-show="isRejectStatusSelection" x-transition>
              <label
                class="mb-2 block text-sm font-semibold text-white">{{ tenant_trans('approval_reject_modal.text_044') }}<span
                  class="text-red-500">*</span>
              </label>

              <div class="space-y-2">
                <template :key="i" x-for="(label, i) in rejectReasons">
                  <label class="flex items-start gap-2 text-sm text-white">
                    <input :value="label"
                      class="mt-0.5 h-4 w-4 rounded-sm border-gray-300 text-red-600 focus:ring-red-500" type="checkbox"
                      x-model="selectedRejectReasons" />
                    <span x-text="label"></span>
                  </label>
                </template>

                <div class="pl-6" x-show="selectedRejectReasons.includes('その他')">
                  <div class="mb-1 flex items-center justify-between">
                    <label class="text-[10px] text-white/80">理由の詳細（2000文字以内）</label>
                    <span :class="(otherReasonText?.length || 0) > 2000 ? 'text-yellow-300 font-bold' : 'text-white/60'"
                      class="text-[10px]" x-text="(otherReasonText?.length || 0) + ' / 2000'"></span>
                  </div>
                  <textarea
                    @input="if ((otherReasonText?.length || 0) > 2000) { 
 otherReasonText = otherReasonText.substring(0, 2000); 
 window.Swal && window.Swal.fire({
 icon: 'warning',
 title: '文字数制限',
 text: '却下理由は2000文字以内で入力してください。',
 confirmButtonText: 'はい'
 });
 }"
                    class="focus:outline-hidden mt-1 w-full rounded-md border border-gray-300 px-3 py-2 text-sm text-gray-900 focus:border-red-500 focus:ring-2 focus:ring-red-200"
                    placeholder="その他の理由を入力してください" rows="3" x-model.trim="otherReasonText"></textarea>
                </div>
              </div>

              <p class="mt-2 text-xs text-white">{{ tenant_trans('approval_reject_modal.text_046') }}<span
                  class="font-medium" x-text="finalRemark() || '-'"></span>
              </p>
            </div>

            <!-- ３．コメント -->
            <div class="mt-4" x-show="isApproveSelection" x-transition>
              <div class="mb-1 flex items-center justify-between">
                <label
                  class="block text-sm font-medium text-white">{{ tenant_trans('approval_reject_modal.text_047') }}</label>
                <span :class="(remark?.length || 0) > 2000 ? 'text-yellow-300 font-bold' : 'text-white/60'"
                  class="text-[10px]" x-text="(remark?.length || 0) + ' / 2000'"></span>
              </div>
              <textarea
                @input="if ((remark?.length || 0) > 2000) { 
 remark = remark.substring(0, 2000); 
 window.Swal && window.Swal.fire({
 icon: 'warning',
 title: '文字数制限',
 text: 'コメントは2000文字以内で入力してください。',
 confirmButtonText: 'はい'
 });
 }"
                class="{{ $focusRingBrand200 }} focus:outline-hidden w-full rounded-md border border-gray-300 px-3 py-2 text-sm text-gray-900 placeholder-gray-400 focus:ring-2"
                placeholder="{{ tenant_trans('approval_reject_modal.text_052') }}" rows="3" x-model="remark"></textarea>
            </div>
          </section>
          <!-- 発注依頼詳細（左側のカード） -->
          <section class="{{ $panel }} {{ $border }} {{ $rounded }} border border-gray-200 p-4">
            <h4 class="mb-3 text-sm font-semibold text-gray-900">{{ tenant_trans('approval_reject_modal.text_060') }}
            </h4>

            <dl class="grid grid-cols-[auto,1fr] gap-x-3 gap-y-2 text-sm">
              <dt class="text-gray-400">{{ tenant_trans('approval_reject_modal.text_061') }}</dt>
              <dd class="font-medium text-gray-900" x-text="selectedOrder?.create_order_no || '-'"></dd>

              <dt class="text-gray-400">{{ tenant_trans('approval_reject_modal.text_062') }}</dt>
              <dd class="font-medium text-gray-900"
                x-text="selectedOrder?.title || selectedOrder?.form?.description || '-'"></dd>

              <dt class="text-gray-400">{{ tenant_trans('approval_reject_modal.text_063') }}</dt>
              <dd class="text-gray-900" x-text="selectedOrder?.subtitle || '-'"></dd>

              <dt class="text-gray-400">{{ tenant_trans('approval_reject_modal.text_064') }}</dt>
              <dd class="text-gray-900" x-text="selectedOrder?.dept?.dept_name || '-'"></dd>

              <dt class="text-gray-400">{{ tenant_trans('approval_reject_modal.text_065') }}</dt>
              <dd class="text-gray-900" x-text="selectedOrder?.order_date || '-'"></dd>

              <dt class="text-gray-400">{{ tenant_trans('approval_reject_modal.text_034') }}</dt>
              <dd class="text-gray-900" x-text="selectedOrder?.deliver_date || '-'"></dd>

              <dt class="text-gray-400">{{ tenant_trans('approval_reject_modal.text_066') }}</dt>
              <dd class="text-gray-900" x-text="selectedOrder?.real_delivery_date || '-'"></dd>

              <dt class="text-gray-400">{{ tenant_trans('approval_reject_modal.text_067') }}:</dt>
              <dd class="text-gray-900" x-text="selectedOrder?.user?.user_name || '-'"></dd>

              <dt class="text-gray-400">{{ tenant_trans('approval_reject_modal.text_068') }}</dt>
              <dd class="text-gray-900" x-text="selectedOrder?.supplier?.supplier_name || '-'"></dd>
            </dl>
          </section>

          <!-- 承認状況（左側のカード） -->
          <section class="{{ $panel }} {{ $border }} {{ $rounded }} border border-gray-200 p-3">
            <div class="mb-2 flex items-center justify-between">
              <h4 class="text-sm font-semibold text-gray-900">{{ tenant_trans('approval_reject_modal.text_069') }}
              </h4>
              <span class="text-[11px] text-gray-400" x-text="(selectedOrder?.approvals || []).length + ' 件'"></span>
            </div>

            <template x-if="(selectedOrder?.approvals || []).length">
              <ul class="max-h-40 space-y-1 overflow-y-auto text-xs text-gray-600">
                <template :key="idx" x-for="(h, idx) in selectedOrder.approvals || []">
                  <li class="flex flex-col gap-0.5 rounded-md bg-gray-50 px-2 py-1">
                    <div class="flex items-center justify-between">
                      <div class="flex flex-col">
                        <span class="text-[11px] font-semibold text-gray-700" x-text="h?.user?.name || '-'"></span>
                        <div class="text-[11px] text-gray-500">
                          <span x-text="h?.status_name || ''"></span>
                        </div>
                      </div>

                      <span class="text-[11px] font-semibold text-gray-700" x-text="h?.remarks || ''"></span>
                      <span class="text-[10px] text-gray-400" x-text="h?.created_at || ''"></span>
                    </div>
                  </li>
                </template>
              </ul>
            </template>

            <template x-if="!(selectedOrder?.approvals || []).length">
              <p class="text-xs text-gray-500">{{ tenant_trans('approval_reject_modal.text_070') }}</p>
            </template>
          </section>

          <!-- 承認・却下入力（左側のカラムにまとめる）ステータス、コメントの表示 -->

        </div>

        <!-- ========================= RIGHT SIDE: SAME SECTIONS AS DETAIL MODAL ========================= -->
        <div class="w-2/3 overflow-y-auto pl-2">
          <template x-if="!detailLoading && selectedOrder">
            <div class="space-y-4">

              <!-- 1) 詳細内容 -->
              <section
                class="{{ $panel }} {{ $border }} {{ $rounded }} border border-gray-200 p-4">
                <h4 class="mb-3 text-sm font-semibold text-gray-900">
                  {{ tenant_trans('approval_reject_modal.text_071') }}</h4>

                <template
                  x-if="Object.values(selectedOrder?.raw_data?.data?.fields || {}).some(f =>
 f && f.label && f.label !== 'NULL' && !['number','file','textarea','note','html'].includes(f.type)
 )">
                  <dl class="grid grid-cols-[auto,1fr] gap-x-4 gap-y-2 text-sm">
                    <template :key="field.name"
                      x-for="field in Object.values(selectedOrder?.raw_data?.data?.fields || {})">
                      <template
                        x-if="field && field.label && field.label !== 'NULL' && !['number','file','textarea','note','html'].includes(field.type)">
                        <div class="contents">
                          <dt class="text-gray-400" x-text="field.label"></dt>
                          <dd class="text-gray-900">
                            <template x-if="Array.isArray(field.valueLabel || field.value)">
                              <span
                                x-text="(field.valueLabel || field.value).length
 ? (field.valueLabel || field.value).join('、')
 : '-'"></span>
                            </template>
                            <template x-if="!Array.isArray(field.valueLabel || field.value)">
                              <span x-text="field.valueLabel ?? field.value ?? '-'"></span>
                            </template>
                          </dd>
                        </div>
                      </template>
                    </template>
                  </dl>
                </template>

                <template
                  x-if="!Object.values(selectedOrder?.raw_data?.data?.fields || {}).some(f =>
 f && f.label && f.label !== 'NULL' && !['number','file','textarea','note','html'].includes(f.type)
 )">
                  <p class="text-xs text-gray-500">{{ tenant_trans('approval_reject_modal.text_072') }}</p>
                </template>
              </section>

              <!-- 2) 数量・規格 -->
              <section
                class="{{ $panel }} {{ $border }} {{ $rounded }} border border-gray-200 p-4"
                x-show="Object.keys(groupedNumberFields(selectedOrder)).length">
                <h4 class="mb-3 text-sm font-semibold text-gray-900">
                  {{ tenant_trans('approval_reject_modal.text_073') }}</h4>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                  <template :key="groupKey"
                    x-for="[groupKey, groupFields] in Object.entries(groupedNumberFields(selectedOrder))">
                    <div>
                      <h5 class="mb-2 text-xs font-semibold text-gray-500">
                        <span x-text="groupTitle(groupKey, selectedOrder)"></span>
                        <span x-text="'（' + groupFields.length + '件）'"></span>
                      </h5>

                      <ul class="space-y-1 text-sm text-gray-900">
                        <template :key="field.name" x-for="field in groupFields">
                          <li class="flex items-center gap-2">
                            <span class="inline-flex w-32 text-gray-500" x-text="field.label"></span>
                            <span x-text="(field.value || 0) + (field.unit || '')"></span>
                          </li>
                        </template>
                      </ul>
                    </div>
                  </template>
                </div>
              </section>

              <!-- 3) 自由記述 -->
              <section
                class="{{ $panel }} {{ $border }} {{ $rounded }} border border-gray-200 p-4"
                x-show="Object.values(selectedOrder?.raw_data?.data?.fields || {}).some(f => f && f.type === 'textarea')">
                <h4 class="mb-3 text-sm font-semibold text-gray-900">
                  {{ tenant_trans('approval_reject_modal.text_074') }}</h4>

                <div class="space-y-3 text-sm text-gray-900">
                  <template :key="field.name"
                    x-for="field in Object.values(selectedOrder?.raw_data?.data?.fields || {})">
                    <template x-if="field && field.type === 'textarea'">
                      <div>
                        <p class="mb-1 text-xs font-semibold text-gray-500" x-text="field.label || '-'"></p>
                        <p class="whitespace-pre-wrap" x-text="field.value || '-'"></p>
                      </div>
                    </template>
                  </template>
                </div>
              </section>

              <!-- 4) 添付ファイル -->
              <section
                class="{{ $panel }} {{ $border }} {{ $rounded }} border border-gray-200 p-4">
                <h4 class="mb-3 text-sm font-semibold text-gray-900">
                  {{ tenant_trans('approval_reject_modal.text_075') }}</h4>

                <template
                  x-if="Object.values(selectedOrder?.raw_data?.data?.fields || {}).some(f => f && f.type === 'file')">
                  <div class="space-y-2">
                    <template :key="field.name"
                      x-for="field in Object.values(selectedOrder?.raw_data?.data?.fields || {})">
                      <template x-if="field && field.type === 'file'">
                        <div class="space-y-2">
                          <!-- 添付ファイル一覧 -->
                          <template x-if="Array.isArray(field.value) && field.value.length">
                            <template :key="idx" x-for="(file, idx) in field.value">
                              <div
                                class="flex items-center justify-between rounded-md border border-dashed border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-700">
                                <div class="flex items-center gap-3">
                                  <i class="far fa-file-alt text-gray-400"></i>
                                  <div>
                                    <p class="font-medium">
                                      <span
                                        x-text="field.label && field.label !== 'NULL' ? field.label : '添付ファイル'"></span>
                                      <span class="ml-1 text-xs text-gray-400" x-text="'（' + (idx + 1) + '）'"></span>
                                    </p>

                                    <p class="text-xs text-gray-500">
                                      <span
                                        x-text="(() => {
 const name = file.original_name || file.filename || file.name || '{{ tenant_trans('lang.file') }}';

 const sizeRaw = Number(file.size || 0);
 let sizeLabel = '';
 if (sizeRaw > 0) {
 const units = ['B','KB','MB','GB'];
 let s = sizeRaw;
 let u = 0;
 while (s >= 1024 && u < units.length - 1) { s = s / 1024; u++; }
 sizeLabel = (u === 0 ? s.toFixed(0) : s.toFixed(1)) + units[u];
 }

 const typeLabel = file.mime_type || (file.extension ? ('.' + file.extension) : (file.type || ''));
 const meta = [sizeLabel, typeLabel].filter(Boolean).join(' / ');
 return meta ? `${name}（${meta}）` : name;
 })()"></span>
                                    </p>
                                  </div>
                                </div>

                                <a @click="isApproveDialogOpen = false; isRejectDialogOpen = false; manualFileDownload(field, idx);"
                                  class="{{ $brandTextFromBg }} text-xs font-semibold hover:underline"
                                  href="javascript:void(0)">{{ tenant_trans('approval_reject_modal.download') }}</a>
                              </div>
                            </template>
                          </template>

                          <!-- ファイルなし -->
                          <template x-if="!(Array.isArray(field.value) && field.value.length)">
                            <div
                              class="rounded-md border border-dashed border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-500">
                              {{ tenant_trans('approval_reject_modal.text_078') }}</div>
                          </template>
                        </div>
                      </template>
                    </template>
                  </div>
                </template>

                <template
                  x-if="!Object.values(selectedOrder?.raw_data?.data?.fields || {}).some(f => f && f.type === 'file')">
                  <div
                    class="rounded-md border border-dashed border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-500">
                    {{ tenant_trans('approval_reject_modal.text_079') }}</div>
                </template>
              </section>

              <!-- 5) 注意事項 -->
              <section
                class="{{ $panel }} {{ $border }} {{ $rounded }} border border-gray-200 p-4"
                x-show="Object.values(selectedOrder?.raw_data?.data?.fields || {}).some(f => f && f.type === 'note')">
                <h4 class="mb-2 text-sm font-semibold text-gray-900">
                  {{ tenant_trans('approval_reject_modal.text_080') }}</h4>

                <div class="space-y-2 text-xs leading-relaxed text-gray-600">
                  <template :key="field.name"
                    x-for="field in Object.values(selectedOrder?.raw_data?.data?.fields || {})">
                    <template x-if="field && field.type === 'note'">
                      <p x-html="field.meta?.content || field.value || ''"></p>
                    </template>
                  </template>
                </div>
              </section>

            </div>
          </template>
        </div>
      </div>

      <!-- ===================== FOOTER (same behavior) ===================== -->
      <div class="flex flex-wrap items-center justify-end gap-3 border-t bg-gray-50 p-4">
        <button @click="isApproveDialogOpen = false; isRejectDialogOpen = false"
          class="rounded-md border border-gray-300 bg-white px-4 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100"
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
          :disabled="isRejectStatusSelection && (!finalRemark()?.trim())" @click="submitApprovalRejectAction()"
          type="button">
          <span x-text="'確定'"></span>
        </button>
      </div>
    </div>
  </div>
</template>
<!-- / Request Approve / Reject Modal -->
