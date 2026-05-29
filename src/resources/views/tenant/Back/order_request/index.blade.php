@extends('tenant.Back.layouts.master')

@section('content')
  @php
    use App\Enums\Permission;
    // Use theme system variables instead of parsing
    $brandBg = $bgClass ?? 'bg-emerald-600';
    $brandText600 = $text['600'] ?? 'text-emerald-600';
    $focusRing200 = $ring['200'] ?? 'focus:ring-emerald-200';
    $focusBorder500 = $border['500'] ?? 'focus:border-emerald-500';
  @endphp

  <style>
    /* トラックアニメーション（既存） */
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
        transform: translateX(0);
        opacity: 0;
      }
    }

    .animate-moveDeliveryCar {
      animation: moveDeliveryCar 2s linear infinite;
    }

    /* SweetAlert 用 バーコード走査ライン */
    @keyframes barcode-scan-line {
      0% {
        transform: translateY(0);
        opacity: 0;
      }

      10% {
        opacity: 1;
      }

      50% {
        transform: translateY(2.5rem);
        opacity: 1;
      }

      90% {
        opacity: 1;
      }

      100% {
        transform: translateY(0);
        opacity: 0;
      }
    }

    .animate-scan {
      animation: barcode-scan-line 1.2s linear infinite;
    }
  </style>

  @php
    // ===== Theme tokens & fallbacks =====
    // Variables already defined above - no need to redeclare

    // ===== Surface & Neutral tokens =====
    $cardBg = $surface['card'] ?? 'bg-white';
    $borderCls = $neutral['border'] ?? 'border-gray-200';
    $textMuted = $neutral['textMuted'] ?? 'text-gray-600';
    $textStrong = $neutral['textStrong'] ?? 'text-gray-900';
    $inputBase =
        'w-full rounded-sm border border-gray-300 px-3 py-2 text-sm placeholder:text-gray-400 focus:outline-hidden';
    $inputFocus = $focusBorder500 . ' ' . $focusRing200 . ' focus:ring-2';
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
  </style>
  @php
    $initialStatusId = (int) request()->input('filters.statusId', 0);
  @endphp
  <div class="px-6 py-8" x-data="dynamic_form_data_list()" x-init="activeTab = [{{ $initialStatusId }}];
  filters.statusId = {{ $initialStatusId }};">
    @include('tenant.Back.components.global_loading')

    {{-- タイトル --}}
    <h2 class="text-lg font-semibold">{{ tenant_trans('index.text_123') }}</h2>
    <p class="{{ $textMuted }} mt-1 text-sm">{{ tenant_trans('index.text_124') }}</p>

    {{-- ========================= 検索条件（①のカードUI） ========================= --}}
    <div class="{{ $borderCls }} {{ $cardBg }} shadow-xs mt-4 rounded-lg border">
      <div class="{{ $borderCls }} border-b p-6">
        <h3 class="text-base font-semibold">{{ tenant_trans('index.text_094') }}</h3>
      </div>

      <div class="md:grid-cols-16 grid gap-5 p-6">
        {{-- ⑧発注全体ステータス --}}
        <div class="md:col-span-4">
          <x-back::select-multi
            class="{{ $focusRing200 ?? 'focus:ring-indigo-200' }} {{ $focusBorder500 ?? 'focus:border-indigo-500' }} {{ $neutral['border'] ?? 'border-gray-300' }} focus:outline-hidden w-full rounded-sm p-2 text-sm focus:ring-2"
            label="{{ tenant_trans('index.text_131') }}" model="filters.statusIds" optionsVariable="availableStatuses"
            prob="5" x-model="filters.statusIds" />
        </div>
        {{-- 依頼番号 --}}
        <div class="md:col-span-4">
          <label class="mb-1 block text-sm font-medium text-gray-700">{{ tenant_trans('index.text_125') }}</label>
          <input class="{{ $inputBase }} {{ $inputFocus }}" placeholder="{{ tenant_trans('index.text_132') }}"
            type="text" x-model="filters.requestNo">
        </div>

        {{-- 依頼者 --}}
        <div class="md:col-span-4">
          <label class="mb-1 block text-sm font-medium text-gray-700">{{ tenant_trans('index.text_126') }}</label>
          <input class="{{ $inputBase }} {{ $inputFocus }}" placeholder="{{ tenant_trans('index.text_133') }}"
            type="text" x-model="filters.requester">
        </div>

        {{-- キーワード検索 --}}
        <div class="md:col-span-4">
          <label class="mb-1 block text-sm font-medium text-gray-700">キーワード</label>
          <input class="{{ $inputBase }} {{ $inputFocus }}" placeholder="キーワードで検索" type="text"
            x-model="filters.keyword">
        </div>

        {{-- 期間 From-To --}}
        <div class="md:col-span-4">
          <label class="mb-1 block text-sm font-medium text-gray-700">{{ tenant_trans('index.period') }}</label>
          <div class="flex items-center gap-2">
            <div class="relative grow">
              <input autocomplete="off"
                class="datepicker {{ $inputBase }} {{ $inputFocus }} {{ $surface['input'] ?? 'bg-white' }} pl-10"
                data-iso-format="Y-m-d" placeholder="yyyy-mm-dd" type="text" x-ref="fromPicker">
            </div>

          </div>
        </div>

        {{-- 検索ボタン --}}
        <div class="flex justify-end md:col-span-12">
          <x-back::button :color="true" icon="fas fa-search" on-click="searchWithLoading()"
            x-bind:disabled="loading">
            {{ tenant_trans('lang.search') }}
          </x-back::button>
        </div>
      </div>
    </div>

    {{-- ========================= 依頼一覧（①のタブ＋簡潔な表） ========================= --}}
    <div class="{{ $borderCls }} {{ $cardBg }} shadow-xs mt-6 rounded-lg border">
      {{-- ヘッダ＋タブ --}}
      <div class="{{ $borderCls }} border-b p-6">
        <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
          <div>
            <h3 class="text-base font-semibold">{{ tenant_trans('index.text_127') }}</h3>
            <p class="mt-1 text-xs text-gray-500">{{ tenant_trans('index.text_128') }}</p>
          </div>

          <div class="flex gap-2">
            {{-- バーコード読取ボタン --}}
            <x-back::button icon="fas fa-barcode"
              on-click="triggerBarcodePicker">{{ tenant_trans('index.text_129') }}</x-back::button>

            {{-- 非表示のファイル入力（画像 / PDF） --}}
            <input @change="onBarcodeFileChange($event)" accept="image/*,application/pdf" class="hidden" type="file"
              x-ref="barcodePicker" />
            @has_any_permission([\App\Enums\Permission::CREATE_PROMO_REQUEST])
              <x-back::button icon="fas fa-file-excel" on-click="openExportModal()"
                x-bind:disabled="loading">{{ tenant_trans('index.export') }}</x-back::button>
            @endhas_any_permission

          </div>

        </div>

        {{-- ステータスタブ --}}
        <div class="mt-4 overflow-x-auto pb-4">
          <div class="inline-flex gap-3">
            @foreach ($status_tabs as $tab)
              @php
                $statusId = $tab['status_id'];
              @endphp

              <x-back::button :onClick="'selectTab(' . $statusId . ')'"
                class="shrink-0 rounded-sm px-3 py-1 text-sm transition active:scale-[.98]"
                x-bind:class="activeTab.includes({{ $statusId }}) ?
                    '{{ $brandBg }} text-white' :
                    '{{ $surface['bgSoft'] ?? 'bg-gray-100' }} text-gray-700 hover:bg-gray-200'">
                {{ $tab['status_name'] }}
              </x-back::button>
            @endforeach
          </div>
        </div>
      </div>

      {{-- テーブル以下はそのまま --}}
      <div class="overflow-x-auto p-6">
        <x-back::table :actions="$table_actions" :columns="$table_cols" :currentUserId="current_user()->id" :key="'dynamic_form_main_id'" :loading="'loading'"
          records="form_orders"
          rowGrayCondition="(() => {
 const reject = record?.rejected || false;

 // 全商品が rejected === true の場合だけ true
 return reject;
 })()" />
      </div>
      @has_any_permission([\App\Enums\Permission::VIEW_PROMO_HISTORY])
        @include('tenant.Back.order_request.partials.approval_reject_modal')
        @include('tenant.Back.order_request.partials.show')
        @include('tenant.Back.layouts.paginate')
      @endhas_any_permission
      @has_any_permission([\App\Enums\Permission::CREATE_PROMO_REQUEST])
        @include('tenant.Back.order_request.partials.export')
        @include('tenant.Back.modals.order.dl')
      @endhas_any_permission

    </div>

  </div>

  </div>
@endsection
