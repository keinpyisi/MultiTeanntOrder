<template x-teleport="body">
  <!-- ===================================================== -->
  <!-- =============== Export Condition Modal ============ -->
  <!-- ===================================================== -->
  <div @keydown.escape.window="resetExportModal" class="fixed inset-0 z-[12200]" role="presentation" x-cloak x-data
    x-show="isExportModalOpen" x-trap.noscroll="isExportModalOpen">

    <!-- Backdrop -->
    <div @click="resetExportModal" aria-hidden="true" class="absolute inset-0 bg-black/60 backdrop-blur-[2px]"
      x-show="isExportModalOpen" x-transition.opacity></div>

    <!-- Panel -->
    <div class="absolute inset-0 flex items-center justify-center p-4">
      <div aria-describedby="export-modal-desc" aria-labelledby="export-modal-title" aria-modal="true"
        class="outline-hidden w-full max-w-6xl rounded-2xl bg-white shadow-2xl ring-1 ring-black/5" role="dialog"
        x-init="$nextTick(() => {
            // 初期フォーカス（最初のセレクトへ）
            document.getElementById('export_date_field')?.focus();
            // 依存ウォッチャー起動
            ensureExportWatchers?.();
        })" x-show="isExportModalOpen" x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:enter-start="opacity-0 translate-y-2 scale-95"
        x-transition:enter="transition ease-out duration-200 motion-reduce:transition-none"
        x-transition:leave-end="opacity-0 translate-y-2 scale-95"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100"
        x-transition:leave="transition ease-in duration-150 motion-reduce:transition-none">

        <!-- Header: stickyで操作しやすく -->
        <div
          class="sticky top-0 z-10 flex items-center justify-between border-b bg-white/95 px-6 py-4 backdrop-blur-sm">
          <div>
            <div class="flex items-center space-x-2">
              <h2 class="text-lg font-semibold" id="export-modal-title">
                {{ tenant_trans('export_order.text_001') }}
              </h2>
              <span
                class="inline-flex items-center rounded-md bg-amber-50 px-2 py-1 text-xs font-medium text-amber-800 ring-1 ring-inset ring-amber-600/20"
                title="一覧画面の検索条件から変更されています" x-cloak x-show="hasExportFiltersChanged">
                <i class="fas fa-info-circle mr-1"></i>
                {{ tenant_trans('export_order.text_manual_changed') ?? '検索条件から変更されています' }}
              </span>
            </div>
            <p class="mt-1 text-xs text-gray-500" id="export-modal-desc">
              {{ tenant_trans('export_order.text_002') }}（最大1000件）
            </p>
          </div>
          <button @click="resetExportModal" aria-label="{{ tenant_trans('export_order.text_013') }}"
            class="focus:outline-hidden inline-flex h-8 w-8 items-center justify-center rounded-full text-gray-500 hover:bg-gray-100 hover:text-gray-700 focus-visible:ring-2 focus-visible:ring-emerald-500"
            type="button">
            ×
          </button>
        </div>

        <!-- Body (scrollable) -->
        <div class="max-h-[70vh] overflow-y-auto px-6 py-5">

          <!-- progress bar (A11y対応) -->
          <div aria-busy="true" aria-live="polite" class="mb-4 h-1 w-full overflow-hidden rounded-sm bg-gray-100"
            role="progressbar" x-cloak
            x-show="optLoading.areas || optLoading.groups || optLoading.stores || optLoading.categories">
            <div class="h-full w-1/3 animate-[progress_1.4s_infinite_linear] bg-gray-300"></div>
          </div>

          {{-- 上段：対象日 + 期間 + ステータス --}}
          <div class="grid gap-4 md:grid-cols-12">
            {{-- 対象日種別 --}}
            <div class="md:col-span-3">
              <label class="mb-1 block text-sm font-medium text-gray-700"
                for="export_date_field">{{ tenant_trans('export_order.text_003') }}</label>
              <x-back::select {{-- 注意：<x-back::select> に model が必要ならそちらを使い、x-model は二重バインド回避のため外します --}} {{-- model="exportFilters.dateField" --}}
                class="{{ $inputBase }} {{ $inputFocus }} bg-white" id="export_date_field"
                x-model="exportFilters.dateField">
                <option value="">{{ tenant_trans('lang.none_selected') ?? '選択してください' }}</option>
                <template :key="opt.value"
                  x-for="opt in [
 { value: 'login_user_approved_at', label: '{{ tenant_trans('export_order.text_026') }}' },
 { value: 'created_at', label: '{{ tenant_trans('export_order.text_027') }}' },
 ]">
                  <option :value="opt.value" x-text="opt.label"></option>
                </template>
              </x-back::select>
            </div>

            <!-- 期間ブロック (export-only selectors) -->
            <div class="md:col-span-5" data-range-export x-cloak x-show="!!exportFilters.dateField" x-transition>
              <label
                class="mb-1 block text-sm font-medium text-gray-700">{{ tenant_trans('export_order.text_004') }}</label>
              <div class="relative">
                <i aria-hidden="true"
                  class="fa-regular fa-calendar absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
                <input aria-describedby="export-date-help" autocomplete="off"
                  class="datepicker-export {{ $inputBase }} {{ $inputFocus }} bg-white pl-10 pr-10"
                  data-iso-format="Y-m-d" placeholder="{{ tenant_trans('export_order.text_014') }}" type="text" />
              </div>
              <input name="export_date_from" type="hidden" x-model="exportFilters.dateFrom">
              <input name="export_date_to" type="hidden" x-model="exportFilters.dateTo">
              <p class="mt-1 text-xs text-gray-500" id="export-date-help">
                {{ tenant_trans('export_order.text_005') }}</p>
            </div>

            {{-- 発注全体ステータス（exportForm専用） --}}
            <div class="md:col-span-4">
              <x-back::select-multi {{-- 二重バインドを避ける：componentの model を使うなら x-model は付けない --}}
                class="{{ $focusRing200 ?? 'focus:ring-indigo-200' }} {{ $focusBorder500 ?? 'focus:border-indigo-500' }} {{ $neutral['border'] ?? 'border-gray-300' }} focus:outline-hidden w-full rounded-sm p-2 text-sm focus:ring-2"
                disabledIdsExpr="window.order_status_all_rejected_ids || []" error="formErrors.status_ids"
                label="{{ tenant_trans('export_order.text_015') }}" model="exportForm.status_ids"
                optionsVariable="availableStatuses" prob="5" />
            </div>
          </div>

          {{-- 下段：エリア/グループ/店舗/大カテゴリ/フリーワード --}}
          <div class="mt-4 grid gap-4 md:grid-cols-12">
            <div class="md:col-span-3">
              <label class="mb-1 block text-sm font-medium text-gray-700">{{ tenant_trans('export_order.text_006') }}<i
                  aria-hidden="true" class="fa-solid fa-spinner fa-spin ml-2 text-gray-400" x-cloak
                  x-show="optLoading.areas"></i>
              </label>
              <div :class="optLoading.areas ? 'pointer-events-none opacity-60' : ''">
                <x-back::select-multi
                  class="{{ $focusRing200 ?? 'focus:ring-indigo-200' }} {{ $focusBorder500 ?? 'focus:border-indigo-500' }} {{ $neutral['border'] ?? 'border-gray-300' }} focus:outline-hidden w-full rounded-sm p-2 text-sm focus:ring-2"
                  error="formErrors.area_ids" model="exportForm.area_ids" optionsVariable="areas" prob="5" />
              </div>
              <div class="mt-2 h-8 w-full animate-pulse rounded-sm bg-gray-100" x-cloak x-show="optLoading.areas"></div>
            </div>

            <div class="md:col-span-3">
              <label class="mb-1 block text-sm font-medium text-gray-700">{{ tenant_trans('export_order.text_007') }}<i
                  aria-hidden="true" class="fa-solid fa-spinner fa-spin ml-2 text-gray-400" x-cloak
                  x-show="optLoading.groups"></i>
              </label>
              <div :class="optLoading.groups ? 'pointer-events-none opacity-60' : ''">
                <x-back::select-multi
                  class="{{ $focusRing200 ?? 'focus:ring-indigo-200' }} {{ $focusBorder500 ?? 'focus:border-indigo-500' }} {{ $neutral['border'] ?? 'border-gray-300' }} focus:outline-hidden w-full rounded-sm p-2 text-sm focus:ring-2"
                  error="formErrors.group_ids" model="exportForm.group_ids" optionsVariable="groups"
                  prob="5" />
              </div>
              <div class="mt-2 h-8 w-full animate-pulse rounded-sm bg-gray-100" x-cloak x-show="optLoading.groups">
              </div>
            </div>

            <div class="md:col-span-3">
              <label class="mb-1 block text-sm font-medium text-gray-700">{{ tenant_trans('export_order.store') }}<i
                  aria-hidden="true" class="fa-solid fa-spinner fa-spin ml-2 text-gray-400" x-cloak
                  x-show="optLoading.stores"></i>
              </label>
              <div :class="optLoading.stores ? 'pointer-events-none opacity-60' : ''">
                <x-back::select-multi
                  class="{{ $focusRing200 ?? 'focus:ring-indigo-200' }} {{ $focusBorder500 ?? 'focus:border-indigo-500' }} {{ $neutral['border'] ?? 'border-gray-300' }} focus:outline-hidden w-full rounded-sm p-2 text-sm focus:ring-2"
                  error="formErrors.store_ids" model="exportForm.store_ids" optionsVariable="stores"
                  prob="5" />
              </div>
              <div class="mt-2 h-8 w-full animate-pulse rounded-sm bg-gray-100" x-cloak x-show="optLoading.stores">
              </div>
            </div>

            <div class="md:col-span-3">
              <label
                class="mb-1 block text-sm font-medium text-gray-700">{{ tenant_trans('export_order.text_009') }}<i
                  aria-hidden="true" class="fa-solid fa-spinner fa-spin ml-2 text-gray-400" x-cloak
                  x-show="optLoading.categories"></i>
              </label>
              <div :class="optLoading.categories ? 'pointer-events-none opacity-60' : ''">
                <x-back::select-multi
                  class="{{ $focusRing200 ?? 'focus:ring-indigo-200' }} {{ $focusBorder500 ?? 'focus:border-indigo-500' }} {{ $neutral['border'] ?? 'border-gray-300' }} focus:outline-hidden w-full rounded-sm p-2 text-sm focus:ring-2"
                  error="formErrors.category_ids" model="exportForm.category_ids" optionsVariable="categories"
                  prob="5" />
              </div>
              <div class="mt-2 h-8 w-full animate-pulse rounded-sm bg-gray-100" x-cloak
                x-show="optLoading.categories">
              </div>
            </div>

            {{-- フリーワード --}}
            <div class="md:col-span-12">
              <x-back::search-input label="{{ tenant_trans('export_order.text_016') }}"
                placeholder="{{ tenant_trans('export_order.text_017') }}" x-model="exportFilters.keyword" />
            </div>
          </div>

          {{-- 選択チップ（A11y & 操作性UP） --}}
          <div class="mt-6 flex flex-col-reverse gap-2 md:flex-row md:items-center md:justify-center">
            <div class="flex min-w-0 flex-wrap gap-2">
              <!-- 日付種別 -->
              <template x-if="exportFilters.dateField">
                <span class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-xs text-gray-700"
                  role="status">
                  <i aria-hidden="true" class="fa-solid fa-calendar mr-1"></i>
                  <span
                    x-text="({ login_user_approved_at: '{{ tenant_trans('export_order.text_026') }}', created_at: '{{ tenant_trans('export_order.text_027') }}' })[exportFilters.dateField] || exportFilters.dateField"></span>
                  <button
                    @click="
 exportFilters.dateField='';
 exportFilters.dateFrom='';
 exportFilters.dateTo='';
 document.querySelectorAll('.datepicker-export').forEach(el => el._flatpickr?.clear());
 "
                    aria-label="{{ tenant_trans('export_order.text_018') }}"
                    class="ml-2 opacity-60 hover:opacity-100" type="button">×</button>
                </span>
              </template>

              <!-- 期間 -->
              <template x-if="exportFilters.dateFrom || exportFilters.dateTo">
                <span class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-xs text-gray-700"
                  role="status">
                  <i aria-hidden="true" class="fa-solid fa-calendar mr-1"></i>
                  <span x-text="(exportFilters.dateFrom || '未指定') + ' ~ ' + (exportFilters.dateTo || '未指定')"></span>
                  <button
                    @click="
 exportFilters.dateFrom='';
 exportFilters.dateTo='';
 document.querySelectorAll('.datepicker-export').forEach(el => el._flatpickr?.clear());
 "
                    aria-label="{{ tenant_trans('export_order.text_019') }}"
                    class="ml-2 opacity-60 hover:opacity-100" type="button">×</button>
                </span>
              </template>

              <!-- 以下、配列系フィルタ（共通：押すと対象IDだけ除外） -->
              <template x-if="Array.isArray(exportFilters.statusIds) && exportFilters.statusIds.length">
                <template :key="'st' + sid" x-for="sid in exportFilters.statusIds">
                  <span class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-xs text-gray-700">
                    <i aria-hidden="true" class="fa-solid fa-flag mr-1"></i>
                    <span x-text="availableStatuses?.[sid] || String(sid)"></span>
                    <button
                      @click="exportFilters.statusIds = (exportFilters.statusIds || []).filter(id => Number(id) !== Number(sid))"
                      aria-label="{{ tenant_trans('export_order.text_020') }}"
                      class="ml-2 opacity-60 hover:opacity-100" type="button">×</button>
                  </span>
                </template>
              </template>

              <template x-if="Array.isArray(exportFilters.areaIds) && exportFilters.areaIds.length">
                <template :key="'ar' + aid" x-for="aid in exportFilters.areaIds">
                  <span class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-xs text-gray-700">
                    <i aria-hidden="true" class="fa-solid fa-location-dot mr-1"></i>
                    <span x-text="areas?.[aid] || String(aid)"></span>
                    <button
                      @click="exportFilters.areaIds = (exportFilters.areaIds || []).filter(id => Number(id) !== Number(aid))"
                      aria-label="{{ tenant_trans('export_order.text_021') }}"
                      class="ml-2 opacity-60 hover:opacity-100" type="button">×</button>
                  </span>
                </template>
              </template>

              <template x-if="Array.isArray(exportFilters.groupIds) && exportFilters.groupIds.length">
                <template :key="'gr' + gid" x-for="gid in exportFilters.groupIds">
                  <span class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-xs text-gray-700">
                    <i aria-hidden="true" class="fa-solid fa-layer-group mr-1"></i>
                    <span x-text="groups?.[gid] || String(gid)"></span>
                    <button
                      @click="exportFilters.groupIds = (exportFilters.groupIds || []).filter(id => Number(id) !== Number(gid))"
                      aria-label="{{ tenant_trans('export_order.text_022') }}"
                      class="ml-2 opacity-60 hover:opacity-100" type="button">×</button>
                  </span>
                </template>
              </template>

              <template x-if="Array.isArray(exportFilters.storeIds) && exportFilters.storeIds.length">
                <template :key="'st' + sid" x-for="sid in exportFilters.storeIds">
                  <span class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-xs text-gray-700">
                    <i aria-hidden="true" class="fa-solid fa-shop mr-1"></i>
                    <span x-text="stores?.[sid] || String(sid)"></span>
                    <button
                      @click="exportFilters.storeIds = (exportFilters.storeIds || []).filter(id => Number(id) !== Number(sid))"
                      aria-label="{{ tenant_trans('export_order.text_023') }}"
                      class="ml-2 opacity-60 hover:opacity-100" type="button">×</button>
                  </span>
                </template>
              </template>

              <template x-if="Array.isArray(exportFilters.categoryIds) && exportFilters.categoryIds.length">
                <template :key="'ct' + cid" x-for="cid in exportFilters.categoryIds">
                  <span class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-xs text-gray-700">
                    <i aria-hidden="true" class="fa-solid fa-tags mr-1"></i>
                    <span x-text="categories?.[cid] || String(cid)"></span>
                    <button
                      @click="exportFilters.categoryIds = (exportFilters.categoryIds || []).filter(id => Number(id) !== Number(cid))"
                      aria-label="{{ tenant_trans('export_order.text_024') }}"
                      class="ml-2 opacity-60 hover:opacity-100" type="button">×</button>
                  </span>
                </template>
              </template>

              <template x-if="exportFilters.keyword">
                <span class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-xs text-gray-700">
                  <i aria-hidden="true" class="fa-solid fa-magnifying-glass mr-1"></i>
                  <span x-text="exportFilters.keyword"></span>
                  <button @click="exportFilters.keyword=''" aria-label="{{ tenant_trans('export_order.text_025') }}"
                    class="ml-2 opacity-60 hover:opacity-100" type="button">×</button>
                </span>
              </template>
            </div>

            {{-- クリア --}}
            <div class="flex shrink-0 items-center gap-2 whitespace-nowrap md:mx-4">
              <x-back::button class="px-4" icon="fas fa-rotate-left"
                on-click="
 exportFilters = defaultExportFilters();
 exportForm = { status_ids: [], area_ids: [], group_ids: [], store_ids: [], category_ids: [] };
 document.querySelectorAll('.datepicker-export').forEach(el => el._flatpickr?.clear());
 "
                x-bind:disabled="exportLoading ||
                    optLoading.areas ||
                    optLoading.groups ||
                    optLoading.stores ||
                    optLoading.categories">
                クリア
              </x-back::button>
            </div>
          </div>
        </div>

        <!-- Footer (export actions): stickyで常に見える -->
        <div
          class="sticky bottom-0 z-10 flex items-center justify-end gap-2 border-t bg-white/95 px-6 py-4 backdrop-blur-sm">
          <button @click="resetExportModal"
            class="focus:outline-hidden rounded-md border border-gray-300 bg-white px-4 py-2 text-gray-700 hover:bg-gray-50 focus-visible:ring-2 focus-visible:ring-emerald-500"
            type="button">{{ tenant_trans('export_order.cancel') }}</button>

          <button :aria-busy="exportLoading ? 'true' : 'false'" :disabled="exportLoading" @click="confirmExport"
            class="{{ $bgClass }} focus:outline-hidden inline-flex items-center rounded-md px-4 py-2 font-medium text-white hover:brightness-95 focus-visible:ring-2 focus-visible:ring-emerald-500 disabled:opacity-60"
            type="button">
            <i aria-hidden="true" class="fa-solid fa-file-excel mr-2"></i>
            <span x-show="!exportLoading">{{ tenant_trans('export_order.export') }}</span>
            <span x-show="exportLoading">{{ tenant_trans('export_order.text_012') }}</span>
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
