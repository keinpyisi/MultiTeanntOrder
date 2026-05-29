@php
  use Illuminate\Support\Str;

  // Use theme system variables instead of parsing
  $brandTextFromBg = $text['600'] ?? 'text-emerald-600';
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
  <div @keydown.escape.window="closeDetail()"
    class="fixed inset-0 z-[12200] flex items-center justify-center bg-black/60 p-4" role="dialog" x-cloak
    x-show="isDetailOpen" x-trap.inert.noscroll="isDetailOpen">

    <!-- ===================== MODAL CONTAINER (ENLARGED) ===================== -->
    <div @click.away="if (!window.Swal?.isVisible?.()) closeDetail()"
      class="flex max-h-[90vh] w-full max-w-[90vw] flex-col overflow-hidden rounded-2xl bg-white shadow-2xl"
      x-transition>

      <!-- ===================== HEADER ===================== -->
      <div class="{{ $bgClass }} flex items-start justify-between gap-4 p-5 text-white">
        <div class="min-w-0">
          <p class="text-xs/5 opacity-90">{{ tenant_trans('show.text_071') }}</p>
          <h2 class="mt-1 truncate text-xl font-bold">
            <span x-text="detailRecord?.create_order_no || '―'"></span>
            <span class="mx-1">-</span>
            <span x-text="detailRecord?.form?.name || '依頼詳細'"></span>
          </h2>

          <p class="mt-1 text-sm/5 opacity-90">
            依頼者:
            <span x-text="detailRecord?.user?.user_name || '―'"></span>
          </p>

          {{-- ステータス（強制変更 or 表示） --}}
          <div class="mt-2 flex flex-wrap items-center gap-2">
            <span
              class="rounded-full bg-black/20 px-2 py-0.5 text-xs font-semibold">{{ tenant_trans('show.status') }}</span>
            @has_any_permission([\App\Enums\Permission::FORCE_PROMO_STATUS_CHANGE])
              <x-back::select :label="null" :model="'form.request_status_id'" :options-variable="'availableStatuses'" class="bg-white/95 text-gray-900"
                size="sm" />
            @else
              <span
                class="inline-flex items-center rounded-full bg-emerald-50 px-3 py-0.5 text-xs font-medium text-emerald-700"
                x-text="detailRecord?.latest_status?.status_label || '未設定'">
              </span>
            @endhas_any_permission
          </div>
        </div>

        <button @click="closeDetail()" aria-label="Close"
          class="focus:outline-hidden rounded-sm text-2xl text-white/90 hover:text-white">
          &times;
        </button>
      </div>

      <!-- ===================== BODY WRAPPER, TWO-COLUMN LAYOUT ===================== -->
      <div class="relative flex max-h-[80vh] flex-1 gap-4 overflow-hidden p-4">

        <!-- ローディング中オーバーレイ -->
        <template x-if="detailLoading">
          <div
            class="absolute inset-0 z-10 flex flex-col items-center justify-center gap-4 bg-white/70 text-sm text-gray-500">
            <div class="relative h-10 w-40 overflow-hidden">
              <i class="fas fa-truck animate-moveDeliveryCar {{ $brandText600 }} text-3xl"></i>
            </div>{{ tenant_trans('show.text_073') }}
          </div>
        </template>

        <!-- ========================= LEFT SIDE: META / HISTORY / COMMENT ========================= -->
        <div class="flex w-1/3 flex-col gap-4 overflow-y-auto pr-2">

          {{-- 依頼情報カード --}}
          <section
            class="{{ $surface['panel'] ?? 'bg-white' }} {{ $neutral['border'] ?? 'border-gray-200' }} {{ $rounded ?? 'rounded-md' }} border border-gray-200 p-4">
            <h4 class="mb-3 text-sm font-semibold text-gray-900">{{ tenant_trans('show.text_074') }}</h4>

            <dl class="grid grid-cols-[auto,1fr] gap-x-3 gap-y-2 text-sm">
              <dt class="text-gray-400">{{ tenant_trans('show.text_075') }}</dt>
              <dd class="font-medium text-gray-900" x-text="detailRecord?.create_order_no || '―'"></dd>

              <dt class="text-gray-400">{{ tenant_trans('show.text_076') }}</dt>
              <dd class="font-medium text-gray-900"
                x-text="detailRecord?.title || detailRecord?.form?.description || '―'"></dd>

              <dt class="text-gray-400">{{ tenant_trans('show.text_077') }}</dt>
              <dd class="text-gray-900" x-text="detailRecord?.subtitle || '―'"></dd>

              <dt class="text-gray-400">{{ tenant_trans('show.text_078') }}</dt>
              <dd class="text-gray-900" x-text="detailRecord?.dept?.dept_name || '―'"></dd>

              <dt class="text-gray-400">{{ tenant_trans('show.text_079') }}</dt>
              <dd class="text-gray-900" x-text="detailRecord?.order_date || '―'"></dd>

              <dt class="text-gray-400">{{ tenant_trans('show.text_080') }}</dt>
              <dd class="text-gray-900" x-text="detailRecord?.deliver_date || '―'"></dd>
              <dt class="text-gray-400">{{ tenant_trans('show.text_081') }}</dt>
              <dd class="text-gray-900" x-text="detailRecord?.real_delivery_date || '―'"></dd>

              <dt class="text-gray-400">{{ tenant_trans('show.text_082') }}</dt>
              <dd class="text-gray-900" x-text="detailRecord?.user?.user_name || '―'"></dd>
              <dt class="text-gray-400">{{ tenant_trans('show.text_083') }}</dt>
              <dd class="text-gray-900" x-text="detailRecord?.supplier?.supplier_name || '―'"></dd>
            </dl>
          </section>

          {{-- ステータス履歴 --}}
          <section
            class="{{ $surface['panel'] ?? 'bg-white' }} {{ $neutral['border'] ?? 'border-gray-200' }} {{ $rounded ?? 'rounded-md' }} border border-gray-200 p-3">
            <div class="mb-2 flex items-center justify-between">
              <h4 class="text-sm font-semibold text-gray-900">{{ tenant_trans('show.text_084') }}</h4>
              <span class="text-[11px] text-gray-400" x-text="(detailRecord?.approvals || []).length + ' 件'"></span>
            </div>

            <template x-if="(detailRecord?.approvals || []).length">
              <ul class="max-h-40 space-y-1 overflow-y-auto text-xs text-gray-600">
                <template :key="idx" x-for="(h, idx) in detailRecord.approvals || []">
                  <li class="flex flex-col gap-0.5 rounded-md bg-gray-50 px-2 py-1">
                    <div class="flex items-center justify-between">
                      <!-- ステータス名を表示 -->
                      <div class="flex flex-col">
                        <span class="text-[11px] font-semibold text-gray-700" x-text="h?.user?.name || '―'"></span>

                        <!-- ユーザー名 + 備考(remarks) -->
                        <div class="text-[11px] text-gray-500">

                          <!-- approvals から引いてきた備考がある場合だけ表示 -->
                          <span x-text="h?.status_name || ''"></span>
                        </div>
                      </div>
                      <span class="text-[11px] font-semibold text-gray-700" x-text="h?.remarks || ''"></span>

                      <span class="text-[10px] text-gray-400" x-text="h.created_at || ''"></span>
                    </div>
                  </li>
                </template>
              </ul>
            </template>

            <template x-if="!(detailRecord?.status_history || []).length">
              <p class="text-xs text-gray-500">{{ tenant_trans('show.text_085') }}</p>
            </template>
          </section>

          {{-- @if (has_any_permission([\App\Enums\Permission::SUPPLIER]) || current_user()->supplier_supplier_id != 0) --}}
          {{-- コメント入力欄 --}}
          {{-- <section
 class="{{ $surface['panel'] ?? 'bg-white' }} {{ $neutral['border'] ?? 'border-gray-200' }} {{ $rounded ?? 'rounded-md' }} border border-gray-200 p-4">
 <h4 class="mb-2 text-sm font-semibold text-gray-900">{{ tenant_trans('show.text_086') }}</h4>
 <x-back::textarea label="" rows="3" x-model="form.comment" />
 </section> --}}
          {{-- @endif --}}

        </div>

        <!-- ========================= RIGHT SIDE: DYNAMIC FIELDS / FILES / NOTES ========================= -->
        <div class="w-2/3 overflow-y-auto pl-2">
          <template x-if="!detailLoading && detailRecord">
            <div class="space-y-4">

              {{-- 1) 詳細項目 --}}
              <section
                class="{{ $surface['panel'] ?? 'bg-white' }} {{ $neutral['border'] ?? 'border-gray-200' }} {{ $rounded ?? 'rounded-md' }} border border-gray-200 p-4">
                <h4 class="mb-3 text-sm font-semibold text-gray-900">{{ tenant_trans('show.text_087') }}</h4>

                <template
                  x-if="Object.values(detailRecord?.raw_data?.data?.fields || {}).some(f =>
 f &&
 f.label &&
 f.label !== 'NULL' &&
 !['number','file','textarea','note','html'].includes(f.type)
 )">
                  <dl class="grid grid-cols-[auto,1fr] gap-x-4 gap-y-2 text-sm">
                    <template :key="field.name"
                      x-for="field in Object.values(detailRecord?.raw_data?.data?.fields || {})">
                      <template
                        x-if="
 field &&
 field.label &&
 field.label !== 'NULL' &&
 !['number','file','textarea','note','html'].includes(field.type)
 ">
                        <div class="contents">
                          <dt class="text-gray-400" x-text="field.label"></dt>
                          <dd class="text-gray-900">
                            {{-- 配列値 --}}
                            <template x-if="Array.isArray(field.valueLabel || field.value)">
                              <span
                                x-text="(field.valueLabel || field.value).length
 ? (field.valueLabel || field.value).join('、')
 : '―'">
                              </span>
                            </template>
                            {{-- 単一値 --}}
                            <template x-if="!Array.isArray(field.valueLabel || field.value)">
                              <span x-text="field.valueLabel ?? field.value ?? '―'"></span>
                            </template>
                          </dd>
                        </div>
                      </template>
                    </template>
                  </dl>
                </template>

                <template
                  x-if="!Object.values(detailRecord?.raw_data?.data?.fields || {}).some(f =>
 f &&
 f.label &&
 f.label !== 'NULL' &&
 !['number','file','textarea','note','html'].includes(f.type)
 )">
                  <p class="text-xs text-gray-500">{{ tenant_trans('show.text_088') }}</p>
                </template>
              </section>

              {{-- 2) 数量・数値 --}}
              <section
                class="{{ $surface['panel'] ?? 'bg-white' }} {{ $neutral['border'] ?? 'border-gray-200' }} {{ $rounded ?? 'rounded-md' }} border border-gray-200 p-4"
                x-show="Object.keys(groupedNumberFields(detailRecord)).length">
                <h4 class="mb-3 text-sm font-semibold text-gray-900">{{ tenant_trans('show.text_089') }}</h4>

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                  <template :key="groupKey"
                    x-for="[groupKey, groupFields] in Object.entries(groupedNumberFields(detailRecord))">
                    <div>
                      <h5 class="mb-2 text-xs font-semibold text-gray-500">
                        <span x-text="groupTitle(groupKey,detailRecord)"></span>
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

              {{-- 3) 自由記述 --}}
              <section
                class="{{ $surface['panel'] ?? 'bg-white' }} {{ $neutral['border'] ?? 'border-gray-200' }} {{ $rounded ?? 'rounded-md' }} border border-gray-200 p-4"
                x-show="Object.values(detailRecord?.raw_data?.data?.fields || {}).some(f => f && f.type === 'textarea')">
                <h4 class="mb-3 text-sm font-semibold text-gray-900">{{ tenant_trans('show.text_090') }}</h4>

                <div class="space-y-3 text-sm text-gray-900">
                  <template :key="field.name"
                    x-for="field in Object.values(detailRecord?.raw_data?.data?.fields || {})">
                    <template x-if="field && field.type === 'textarea'">
                      <div>
                        <p class="mb-1 text-xs font-semibold text-gray-500" x-text="field.label || '備考'"></p>
                        <p class="whitespace-pre-wrap" x-text="field.value || '（未入力）'"></p>
                      </div>
                    </template>
                  </template>
                </div>
              </section>

              {{-- 4) 添付ファイル --}}
              <section
                class="{{ $surface['panel'] ?? 'bg-white' }} {{ $neutral['border'] ?? 'border-gray-200' }} {{ $rounded ?? 'rounded-md' }} border border-gray-200 p-4">
                <h4 class="mb-3 text-sm font-semibold text-gray-900">{{ tenant_trans('show.text_091') }}</h4>

                <template
                  x-if="Object.values(detailRecord?.raw_data?.data?.fields || {}).some(f => f && f.type === 'file')">
                  <div class="space-y-2">
                    <template :key="field.name"
                      x-for="field in Object.values(detailRecord?.raw_data?.data?.fields || {})">
                      <template x-if="field && field.type === 'file'">
                        <div class="space-y-2">
                          {{-- 実ファイルあり --}}
                          <template x-if="Array.isArray(field.value) && field.value.length">
                            <template :key="idx" x-for="(file, idx) in field.value">
                              <div
                                class="flex items-center justify-between rounded-md border border-dashed border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-700">
                                <div class="flex items-center gap-3">
                                  <i class="far fa-file-alt text-gray-400"></i>
                                  <div>
                                    <p class="font-medium">
                                      <span x-text="field.label && field.label !== 'NULL'
 ? field.label
 : '添付ファイル'">
                                      </span>
                                      <span class="ml-1 text-xs text-gray-400" x-text="'(' + (idx + 1) + ')'"></span>
                                    </p>

                                    <p class="text-xs text-gray-500">
                                      <span
                                        x-text="
 (() =>{{ tenant_trans('show.text_092') }}< units.length - 1) {
 s = s / 1024;
 u++;
 }
 sizeLabel = (u === 0 ? s.toFixed(0) : s.toFixed(1)) + units[u];
 }

 const typeLabel = file.mime_type || (file.extension ? ('.' + file.extension) : (file.type || ''));
 const meta = [sizeLabel, typeLabel].filter(Boolean).join(' / ');
 return meta ? `${name}（${meta}）` : name;
 })()
 ">
                                      </span>
                                    </p>
                                  </div>
                                </div>

                                <a @click="closeDetail(); manualFileDownload(field, idx);"
                                  class="text-xs font-semibold text-emerald-600 hover:text-emerald-700 hover:underline"
                                  href="javascript:void(0)">{{ tenant_trans('show.download') }}</a>
                              </div>
                            </template>
                          </template>

                          {{-- ファイルなし --}}
                          <template x-if="!(Array.isArray(field.value) && field.value.length)">
                            <div
                              class="rounded-md border border-dashed border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-500">
                              {{ tenant_trans('show.text_094') }}</div>
                          </template>
                        </div>
                      </template>
                    </template>
                  </div>
                </template>

                <template
                  x-if="!Object.values(detailRecord?.raw_data?.data?.fields || {}).some(f => f && f.type === 'file')">
                  <div
                    class="rounded-md border border-dashed border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-500">
                    {{ tenant_trans('show.text_095') }}</div>
                </template>
              </section>

              {{-- 5) 注意事項 --}}
              <section
                class="{{ $surface['panel'] ?? 'bg-white' }} {{ $neutral['border'] ?? 'border-gray-200' }} {{ $rounded ?? 'rounded-md' }} border border-gray-200 p-4"
                x-show="Object.values(detailRecord?.raw_data?.data?.fields || {}).some(f => f && f.type === 'note')">
                <h4 class="mb-2 text-sm font-semibold text-gray-900">{{ tenant_trans('show.text_096') }}</h4>

                <div class="space-y-2 text-xs leading-relaxed text-gray-600">
                  <template :key="field.name"
                    x-for="field in Object.values(detailRecord?.raw_data?.data?.fields || {})">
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

      {{-- ===================== FOOTER ===================== --}}
      @php
        $actions = $footer_actions ?? ($table_actions ?? []);

        // record -> detailRecord に変換
        $actions = array_map(function ($action) {
            if (!empty($action['onClick'])) {
                $action['onClick'] = preg_replace('/\brecord\b/', 'detailRecord', $action['onClick']);
            }
            if (!empty($action['showIf'])) {
                $action['showIf'] = preg_replace('/\brecord\b/', 'detailRecord', $action['showIf']);
            }
            return $action;
        }, $actions);
      @endphp

      <div class="flex flex-wrap items-center justify-end gap-2 border-t bg-gray-50 p-4">
        @foreach ($actions as $action)
          @php $on = $action['onClick'] ?? ''; @endphp
          @continue(isset($on) && str_contains($on, 'openDetail('))
 @php $condition = trim($action['showIf'] ?? '') ?: 'true'; @endphp

 <div x-cloak x-show="{{ $condition }}">
 <x-back::button
 :class="$action['class'] ?? ''"
 :icon="!empty($action['icon']) ? $action['icon'] : null"
 :label="$action['label'] ?? ''"
 :on-click="$action['onClick'] ?? null"
 />
 </div>
 @endforeach

 <x-back::button class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-gray-800 hover:bg-gray-100"
 label="{{ tenant_trans('show.close') }}" on-click="closeDetail()" />
 </div>

 </div>
 </div>
</template>
