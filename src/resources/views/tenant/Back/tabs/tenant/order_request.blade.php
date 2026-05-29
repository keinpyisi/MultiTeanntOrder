<!-- Tab: 定番発注定義 (refined, theme + x-back:: components) -->
@php
  $theme = $theme ?? [];
  $bg = $bg ?? ($theme['bg'] ?? []);
  $text = $text ?? ($theme['text'] ?? []);
  $ring = $ring ?? ($theme['ring'] ?? []);
  $neutral = $neutral ?? ($theme['neutral'] ?? []);
  // ensure others if needed
  $focusRing200 = $focusRing200 ?? ($ring['200'] ?? 'focus:ring-emerald-200');
  $focusBorder500 = $focusBorder500 ?? ($border['500'] ?? 'focus:border-emerald-500');
@endphp
<div class="space-y-8" data-tab="orders_request" x-cloak x-show="currentTab === 'orders_request'">

  <!-- CARD: Order項目定義 -->
  <section
    class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs rounded-xl border border-gray-200 p-6 transition-shadow hover:shadow-md">
    <header class="mb-5">
      <h2 class="text-xl font-semibold text-gray-900">{{ tenant_trans('order_request.text_001') }}</h2>
      <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-1 text-sm">{{ tenant_trans('order_request.text_002') }}
      </p>
    </header>
  </section>

  <!-- CARD: 販促物発注リストテーブル定義 -->
  <section
    class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs rounded-xl border border-gray-200 p-6 transition-shadow hover:shadow-md">
    <header class="mb-5">
      <h2 class="text-xl font-semibold text-gray-900">{{ tenant_trans('order_request.text_017') }}</h2>
      <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-1 text-sm">{{ tenant_trans('order.text_028') }}</p>
    </header>

    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
      <div class="flex flex-col">
        <x-back::select-multi-sortable error="formErrors.order_request_table_list"
          label="{{ tenant_trans('order_request.text_017') }}" model="form.order_request_table_list"
          optionsVariable="availableOrderRequestTable" />
      </div>
    </div>

    <div class="mt-4 flex justify-end">
      <x-back::button :color="true" icon="fas fa-save" loadingText="保存中…"
        on-click="updateStatusWithSelection()">{{ tenant_trans('order.update') }}</x-back::button>
    </div>
  </section>

  <!-- CARD: 販促物発注リストタブ定義 -->
  {{-- <section
 class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} rounded-xl border border-gray-200 p-6 shadow-xs transition-shadow hover:shadow-md">
 <header class="mb-5">
 <h2 class="text-xl font-semibold text-gray-900">{{ tenant_trans('order_request.text_003') }}</h2>
 <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-1 text-sm">{{ tenant_trans('order_request.text_004') }}</p>
 </header>

 <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
 <div class="flex flex-col">
 <x-back::select-multi
 class="{{ $focusRing200 ?? 'focus:ring-indigo-200' }} {{ $focusBorder500 ?? 'focus:border-indigo-500' }} {{ $neutral['border'] ?? 'border-gray-300' }} w-full rounded-sm p-2 text-sm focus:outline-hidden focus:ring-2"
 error="formErrors.request_list_status_id" label="{{ tenant_trans('order_request.text_014') }}" model="form.request_list_status_id"
 optionsVariable="availableStatuses" />
 </div>
 </div>

 <div class="mt-4 flex justify-end">
 <x-back::button :color="true" icon="fas fa-save" loadingText="保存中…" on-click="updateStatusWithSelection()">{{ tenant_trans('order_request.update') }}</x-back::button>
 </div>
 </section> --}}

  <!-- CARD: 販促物発注リストWidget定義 -->
  {{-- <section
 class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} rounded-xl border border-gray-200 p-6 shadow-xs transition-shadow hover:shadow-md">
 <header class="mb-5">
 <h2 class="text-xl font-semibold text-gray-900">{{ tenant_trans('order_request.text_006') }}</h2>
 <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-1 text-sm">{{ tenant_trans('order_request.text_007') }}</p>
 </header>

 <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
 <div class="flex flex-col">
 <x-back::select-multi
 class="{{ $focusRing200 ?? 'focus:ring-indigo-200' }} {{ $focusBorder500 ?? 'focus:border-indigo-500' }} {{ $neutral['border'] ?? 'border-gray-300' }} w-full rounded-sm p-2 text-sm focus:outline-hidden focus:ring-2"
 error="formErrors.order_widget_list" label="{{ tenant_trans('order_request.text_015') }}" model="form.order_widget_list"
 optionsVariable="orderWidgetList" />
 </div>
 </div>

 <div class="mt-4 flex justify-end">
 <x-back::button :color="true" icon="fas fa-save" loadingText="保存中…" on-click="updateWidget('ORDER')">{{ tenant_trans('order_request.update') }}</x-back::button>
 </div>
 </section> --}}

  <!-- CARD: 発注承認者ステータス定義 -->
  {{-- <section
 class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} rounded-xl border border-gray-200 p-6 shadow-xs transition-shadow hover:shadow-md">
 <header class="mb-5">
 <h2 class="text-xl font-semibold text-gray-900">{{ tenant_trans('order_request.text_008') }}</h2>
 <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-1 text-sm">{{ tenant_trans('order_request.text_009') }}</p>
 </header>

 <div class="grid grid-cols-1 gap-6 md:grid-cols-3">

 <div class="flex flex-col">
 <x-back::select label="{{ tenant_trans('order_request.text_016') }}" x-model="form.request_start_status_id">
 <option disabled value="">{{ tenant_trans('lang.none_selected') }}</option>
 <template :key="status.status_id" x-for="status in statuses">
 <option :value="status.status_id" x-text="status.status"></option>
 </template>
 </x-back::select>
 <template x-if="formErrors.request_start_status_id">
 <p class="mt-1 text-sm text-red-600" x-text="formErrors.request_start_status_id"></p>
 </template>
 </div>
 </div>

 <div class="mt-4 flex justify-end">
 <x-back::button :color="true" icon="fas fa-save" loadingText="保存中…" on-click="updateStatusWithSelection()">{{ tenant_trans('order_request.update') }}</x-back::button>
 </div>
 </section> --}}

  <!-- CARD: ステータス関係図 (Mermaidプレビュー) -->
  {{-- <section
 class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} rounded-xl border border-gray-200 p-8 shadow-md transition-shadow hover:shadow-lg">

 <header class="mb-4">
 <h2 class="text-2xl font-bold text-gray-900">{{ tenant_trans('order_request.text_010') }}</h2>
 <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-1 text-base">{{ tenant_trans('order_request.text_011') }}</p>
 </header>

 <!-- Zoom toolbar -->
 <div class="mb-3 flex flex-wrap items-center gap-2 text-sm">
 <button @click="zoomFit('mermaid')" class="rounded-md border border-gray-200 px-3 py-1 hover:bg-gray-50">{{ tenant_trans('order_request.text_012') }}</button>
 <button @click="zoomIn('mermaid')" class="rounded-md border border-gray-200 px-3 py-1 hover:bg-gray-50">＋</button>
 <button @click="zoomOut('mermaid')" class="rounded-md border border-gray-200 px-3 py-1 hover:bg-gray-50">－</button>
 <button @click="zoomReset('mermaid')" class="rounded-md border border-gray-200 px-3 py-1 hover:bg-gray-50">100%</button>
 <span class="ml-2 text-gray-600" x-text="Math.round((zoom.mermaid?.scale ?? 1) * 100) + '%'"></span>
 </div>

 <div class="relative">
 <!-- Loading Overlay -->
 <div class="absolute inset-0 grid place-items-center rounded-lg bg-white/70 text-lg text-gray-600"
 x-show="mermaidRendering">{{ tenant_trans('order_request.text_013') }}</div>

 <!-- コンテナはスクロール可、内側はtransformで拡大縮小 -->
 <div class="overflow-auto rounded-lg border border-gray-200 bg-white" style="max-height: 78vh; min-height: 360px;"
 x-ref="mermaidContainer">
 <div @pointerdown="onPointerDown('mermaid', $event)" @wheel.passive="onWheel('mermaid', $event)"
 class="min-h-[420px] min-w-[900px]" x-ref="mermaid">
 <!-- svg をここへ挿入 -->
 </div>
 </div>
 </div>
 </section> --}}

  </section>

</div>
