@php
  // ===== Theme tokens (safe fallbacks) =====
  $focusRing = $theme['focus_ring'] ?? 'focus-visible:ring-2 focus-visible:ring-offset-2';
  $focusBorder500 = $border['500'] ?? 'focus:border-emerald-500';
  $focusRing200 = $ring['200'] ?? 'focus:ring-emerald-200';

  $chipBg = $bg['50'] ?? 'bg-emerald-50';
  $chipText = $text['600'] ?? 'text-emerald-600';
  $chipRing = $ring['100'] ?? 'ring-emerald-100';

  $btnPrimary = $btn ?? 'bg-emerald-600 text-white rounded-md px-4 py-2 hover:brightness-95';
  $btnGhostUi = $btnGhost ?? 'rounded-md border border-gray-300 bg-white px-4 py-2 text-gray-700 hover:bg-gray-50';
  // Danger button reuses the primary theme palette (tenant colour, not hardcoded red)
  $btnDanger =
      'rounded border border-gray-200 px-2 py-1 text-xs ' .
      ($border['200'] ?? 'border-emerald-200') .
      ' ' .
      ($text['600'] ?? 'text-emerald-600') .
      ' ' .
      'hover:' .
      ($bg['50'] ?? 'bg-emerald-50');
  // Day toggle button states (theme-aware)
  $daySelected =
      ($bgClass ?? 'bg-emerald-600') . ' text-white ' . ($border['600'] ?? 'border-emerald-600') . ' shadow-md';
  $dayUnselected =
      'bg-white text-gray-700 border-gray-300 hover:' .
      ($border['400'] ?? 'border-emerald-400') .
      ' hover:' .
      ($bg['50'] ?? 'bg-emerald-50');
  $dayFocusRing = 'focus:ring-2 focus:ring-offset-2 ' . ($ring['500'] ?? 'focus:ring-emerald-500');
@endphp
<template x-teleport="body">
  <!-- ストア編集モーダル -->
  <div @keydown.escape.window="if (!loading) isEditDialogOpen = false" aria-labelledby="store-edit-title" aria-modal="true"
    class="fixed inset-0 z-[12200] flex items-center justify-center bg-black/60 p-4 backdrop-blur-[2px]" role="dialog"
    x-cloak x-show="isEditDialogOpen" x-transition:enter-end="opacity-100" x-transition:enter-start="opacity-0"
    x-transition:enter="duration-150 ease-out" x-transition:leave-end="opacity-0" x-transition:leave-start="opacity-100"
    x-transition:leave="duration-100 ease-in" x-trap.noscroll="isEditDialogOpen && !loading">
    <div @click.away="if (!loading) isEditDialogOpen = false"
      class="relative max-h-[90vh] w-full max-w-4xl overflow-hidden rounded-xl bg-white shadow-2xl ring-1 ring-black/5"
      x-init="$nextTick(() => $refs.storeEditCloseBtn?.focus())" x-transition:enter-end="opacity-100 scale-100 translate-y-0"
      x-transition:enter-start="opacity-0 scale-90 translate-y-1"
      x-transition:enter="duration-300 ease-[cubic-bezier(0.175,0.885,0.32,1.275)]"
      x-transition:leave-end="opacity-0 scale-95 translate-y-1"
      x-transition:leave-start="opacity-100 scale-100 translate-y-0" x-transition:leave="duration-200 ease-in">
      <!-- Header (sticky) -->
      <div
        class="sticky top-0 z-10 flex items-center justify-between gap-3 border-b bg-white/95 px-6 py-4 backdrop-blur-sm">
        <div class="flex items-center gap-3">
          <div
            class="{{ $chipBg }} {{ $chipText }} {{ $chipRing }} inline-flex h-9 w-9 items-center justify-center rounded-full ring-1">
            <svg aria-hidden="true" class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24">
              <path d="M3 5a2 2 0 0 1 2-2h9l5 5v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5Zm12 0v3h3" />
            </svg>
          </div>
          <div>
            <h3 class="text-lg font-semibold" id="store-edit-title">{{ tenant_trans('edit.text_197') }}</h3>
            <p class="text-sm text-gray-500">
              ※ <span class="font-semibold text-red-600">＊</span>{{ tenant_trans('edit.text_198') }}</p>
          </div>
        </div>

        <x-back::button aria-label="{{ tenant_trans('edit.close') }}" class="{{ $focusRing }} focus:outline-hidden"
          on-click="isEditDialogOpen = false" type="button" x-bind:disabled="loading" x-ref="storeEditCloseBtn">
          <svg aria-hidden="true" class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
            <path
              d="M13.41 12 19 6.41A1 1 0 0 0 17.59 5L12 10.59 6.41 5A1 1 0 0 0 5 6.41L10.59 12 5 17.59A1 1 0 0 0 6.41 19L12 13.41 17.59 19A1 1 0 0 0 19 17.59Z" />
          </svg>
        </x-back::button>
      </div>

      {{-- 本体フォーム（フッターも内包して submit 確実化） --}}
      <form :aria-busy="loading ? 'true' : 'false'" @submit.prevent="updateStore(selectedStore.store_id)"
        aria-describedby="store-edit-help" class="flex max-h-[calc(90vh-4rem)] flex-col text-sm text-gray-700"
        id="storeEditForm" novalidate>
        <p class="sr-only" id="store-edit-help">{{ tenant_trans('edit.text_199') }}</p>

        <!-- Body (scroll) -->
        <div class="space-y-6 overflow-y-auto px-6 py-4">
          <!-- 基本情報 -->
          <fieldset class="rounded-lg border border-gray-200 p-4">
            <legend class="px-2 text-base font-medium">{{ tenant_trans('edit.text_200') }}</legend>
            <div class="mt-3 grid grid-cols-1 gap-4 md:grid-cols-2">
              <!-- 店舗コード（任意／重複不可・自動ユニーク制御） -->
              <div>
                <label class="mb-1 block text-sm font-medium" for="store_cd">{{ tenant_trans('edit.text_201') }}</label>
                <x-back::input :error="'formErrors.store_cd'" class="{{ $focusBorder500 }} {{ $focusRing200 }}" id="store_cd"
                  maxlength="32" name="store_cd" placeholder="{{ tenant_trans('edit.text_241') }}"
                  x-model="form.store_cd" />
              </div>

              <!-- 店舗名 -->
              <div>
                <label class="mb-1 block text-sm font-medium"
                  for="store_name">{{ tenant_trans('edit.text_202') }}</label>
                <x-back::input :error="'formErrors.store_name'" autocomplete="organization"
                  class="{{ $focusBorder500 }} {{ $focusRing200 }}" id="store_name" maxlength="64" name="store_name"
                  placeholder="{{ tenant_trans('edit.text_242') }}" x-model="form.store_name" />
              </div>

              <!-- 公式店舗名 -->
              <div class="md:col-span-2">
                <label class="mb-1 block text-sm font-medium"
                  for="store_official_name">{{ tenant_trans('edit.text_203') }}</label>
                <x-back::input :error="'formErrors.store_official_name'" autocomplete="organization"
                  class="{{ $focusBorder500 }} {{ $focusRing200 }}" id="store_official_name" maxlength="128"
                  name="store_official_name" placeholder="{{ tenant_trans('edit.text_243') }}"
                  x-model="form.store_official_name" />
              </div>
            </div>
          </fieldset>

          <!-- 住所／位置情報 -->
          <fieldset class="rounded-lg border border-gray-200 p-4" x-data="{ lookupTimer: null }">
            <legend class="px-2 text-base font-medium">{{ tenant_trans('edit.text_204') }}</legend>
            <div class="mt-3 grid grid-cols-1 gap-4 md:grid-cols-3">
              <!-- 郵便番号（任意｜999-9999） -->
              <!-- 郵便番号（必須） -->
              <div>
                <label class="mb-1 block text-sm font-medium">{{ tenant_trans('edit.text_205') }}<span
                    class="text-red-600">*</span>
                </label>

                <div class="flex items-center gap-2">
                  <x-back::input :error="'formErrors.postal_code'" class="{{ $focusBorder500 }} {{ $focusRing200 }}"
                    inputmode="numeric" name="postal_code" pattern="^\d{3}-?\d{4}$"
                    placeholder="{{ tenant_trans('edit.text_244') }}" required x-model="form.postal_code" />

                  <!-- ⬇ デザイン済みボタン（有効/無効 & スピナー対応） -->
                  <x-back::button
                    class="{{ $focusRing }} flex h-9 items-center gap-2 whitespace-nowrap px-3 text-sm"
                    icon="fa-solid fa-map-location-dot" on-click="handleZipAutoFill"
                    title="{{ tenant_trans('edit.text_245') }}" tone="neutral" type="button" variant="ghost"
                    x-bind:aria-busy="loadingZip ? 'true' : 'false'"
                    x-bind:class="{ 'opacity-60 cursor-not-allowed': loadingZip }"
                    x-bind:disabled="loading || loadingZip || !zipValid">
                    <template x-if="loadingZip">
                      <svg class="mr-2 h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="4"
                          stroke="currentColor"></circle>
                        <path class="opacity-75" d="M4 12a8 8 0 018-8v8z" fill="currentColor"></path>
                      </svg>
                    </template>{{ tenant_trans('edit.text_206') }}</x-back::button>

                </div>

                <!-- 郵便番号のエラー表示 -->
                <p class="mt-1 text-xs text-red-600" x-text="zipError"></p>
              </div>

              <!-- 都道府県名（必須） -->
              <div>
                <label class="mb-1 block text-sm font-medium"
                  for="prefecture_name">{{ tenant_trans('edit.text_207') }}<span class="text-red-600">*</span>
                </label>
                <x-back::input :error="'formErrors.prefecture_name'" class="{{ $focusBorder500 }} {{ $focusRing200 }}"
                  id="prefecture_name" name="prefecture_name" placeholder="{{ tenant_trans('edit.text_246') }}"
                  required x-model="form.prefecture_name" />
              </div>

              <!-- 住所（市区町村 + 住所） -->
              <div class="md:col-span-3">
                <label class="mb-1 block text-sm font-medium"
                  for="address_merged">{{ tenant_trans('edit.text_208') }}<span class="text-red-600">*</span>
                </label>
                <input @input="onAddressMergedInput"
                  class="{{ $focusBorder500 }} {{ $focusRing200 }} block w-full rounded-md border border-gray-200 px-3 py-2"
                  id="address_merged" name="address_merged" placeholder="{{ tenant_trans('edit.text_247') }}"
                  required type="text" x-model="address_merged" />
                <template x-if="formErrors.address">
                  <p class="mt-1 text-xs text-red-600" x-text="formErrors.address"></p>
                </template>
              </div>

              <!-- city_name は hidden のまま送る -->
              <input name="city_name" type="hidden" x-model="form.city_name" />
              <!-- address も hidden で送る（上の merged から分解される） -->
              <input name="address" type="hidden" x-model="form.address" />

              <!-- 緯度 -->
              <div>
                <label class="mb-1 block text-sm font-medium"
                  for="latitude">{{ tenant_trans('edit.text_209') }}</label>
                <x-back::input :error="'formErrors.latitude'" class="{{ $focusBorder500 }} {{ $focusRing200 }}" id="latitude"
                  max="90" min="-90" name="latitude" placeholder="35.6895" step="0.000001"
                  type="number" x-model.number="form.latitude" />
              </div>

              <!-- 経度 -->
              <div>
                <label class="mb-1 block text-sm font-medium"
                  for="longitude">{{ tenant_trans('edit.text_210') }}</label>
                <x-back::input :error="'formErrors.longitude'" class="{{ $focusBorder500 }} {{ $focusRing200 }}" id="longitude"
                  max="180" min="-180" name="longitude" placeholder="139.6917" step="0.000001"
                  type="number" x-model.number="form.longitude" />
              </div>

              <!-- 電話番号（任意｜10〜11桁・ハイフン可） -->
              <div>
                <label class="mb-1 block text-sm font-medium"
                  for="phone_no">{{ tenant_trans('edit.text_211') }}</label>
                <x-back::input :error="'formErrors.phone_no'" class="{{ $focusBorder500 }} {{ $focusRing200 }}" id="phone_no"
                  inputmode="tel" name="phone_no" pattern="^[0-9-]+$"
                  placeholder="{{ tenant_trans('edit.text_248') }}" x-model="form.phone_no" />
              </div>
            </div>
          </fieldset>

          <!-- 価格・営業時間・メインカテゴリ別予算 -->
          <fieldset class="rounded-lg border border-gray-200 p-4">
            <legend class="px-2 text-base font-medium">{{ tenant_trans('edit.text_212') }}</legend>
            <div class="mt-3 grid grid-cols-1 gap-4 md:grid-cols-2">
              <!-- 営業時間 -->
              <div>
                <label class="mb-1 block text-sm font-medium"
                  for="store_hours">{{ tenant_trans('edit.text_215') }}</label>
                <x-back::input :error="'formErrors.store_hours'" class="{{ $focusBorder500 }} {{ $focusRing200 }}" id="store_hours"
                  name="store_hours" placeholder="{{ tenant_trans('edit.text_250') }}" x-model="form.store_hours" />
              </div>
            </div>
            <!-- メインカテゴリ別予算 -->
            <div class="mt-4">
              <div class="mb-2 flex items-center justify-between">
                <label
                  class="block text-sm font-medium">{{ tenant_trans('lang.main_category') ?? 'メインカテゴリ' }}別予算</label>
                <button
                  @click="form.store_main_category_prices.push({ product_main_category_id: '', price: 0, year: '', month: '', used_monthly_price: 0 })"
                  class="rounded-sm border border-gray-300 px-2 py-1 text-xs text-gray-700 hover:bg-gray-50"
                  type="button">＋ 行を追加</button>
              </div>
              <template :key="'smcp-row-' + idx" x-for="(row, idx) in form.store_main_category_prices">
                <div class="mb-2 flex flex-wrap items-end gap-2">
                  <div class="flex items-center gap-1">
                    <div class="w-24">
                      <select :name="'store_main_category_prices[' + idx + '][year]'"
                        class="{{ $focusBorder500 }} {{ $focusRing200 }} block w-full rounded-md border border-gray-300 px-2 py-2 text-sm"
                        x-model="row.year">
                        <option value="">年</option>
                        <template :key="y" x-for="y in yearOptions">
                          <option :selected="y === row.year" :value="y" x-text="y + '年'"></option>
                        </template>
                      </select>
                    </div>
                    <div class="w-20">
                      <select :name="'store_main_category_prices[' + idx + '][month]'"
                        class="{{ $focusBorder500 }} {{ $focusRing200 }} block w-full rounded-md border border-gray-300 px-2 py-2 text-sm"
                        x-model="row.month">
                        <option value="">月</option>
                        <template :key="m"
                          x-for="m in ['1','2','3','4','5','6','7','8','9','10','11','12']">
                          <option :selected="m === row.month" :value="m" x-text="m + '月'"></option>
                        </template>
                      </select>
                    </div>
                  </div>
                  <div class="min-w-[180px] flex-1">
                    <select :name="'store_main_category_prices[' + idx + '][product_main_category_id]'"
                      class="{{ $focusBorder500 }} {{ $focusRing200 }} block w-full rounded-md border border-gray-300 px-3 py-2 text-sm"
                      x-model="row.product_main_category_id">
                      <option value="">選択してください</option>
                      <template :key="'mc-' + mc.id" x-for="mc in getMainCategoryOptionsForRow(row)">
                        <option :selected="String(mc.id) === row.product_main_category_id" :value="String(mc.id)"
                          x-text="mc.name + (mc.code ? ' ('+mc.code+')' : '')"></option>
                      </template>
                    </select>
                  </div>
                  <div class="w-28">
                    <input :name="'store_main_category_prices[' + idx + '][price]'"
                      class="{{ $focusBorder500 }} {{ $focusRing200 }} block w-full rounded-md border border-gray-300 px-3 py-2 text-sm"
                      inputmode="numeric" min="0" placeholder="予算" step="1" type="number"
                      x-model.number="row.price" />
                  </div>
                  <button @click="form.store_main_category_prices.splice(idx, 1)" class="{{ $btnDanger }}"
                    type="button">削除</button>
                  <template x-if="row.used_monthly_price > 0">
                    <div class="mt-1 w-full text-xs text-blue-600">
                      実績あり ({{ number_format(0) }}円) ※削除すると予算が0円として保存されます。
                      <span x-text="'実績: ' + Number(row.used_monthly_price).toLocaleString() + '円'"></span>
                    </div>
                  </template>
                </div>
              </template>
            </div>
          </fieldset>

          <!-- グループ -->
          <fieldset class="rounded-lg border border-gray-200 p-4">
            <legend class="px-2 text-base font-medium">{{ tenant_trans('edit.group') }}</legend>
            <div class="mt-3 grid grid-cols-1 gap-4 md:grid-cols-3">
              <!-- 店舗グループ -->
              <div>
                <label class="mb-1 block text-sm font-medium"
                  for="store_group_id">{{ tenant_trans('edit.text_217') }}</label>
                <x-back::select :error="'formErrors.store_group_id'" class="{{ $focusBorder500 }} {{ $focusRing200 }}"
                  id="store_group_id" name="store_group_id" x-model="form.store_group_id">
                  <option disabled value="">{{ tenant_trans('edit.text_021') }}</option>
                  <template :key="group.store_group_id" x-for="group in availableGroups">
                    <option :value="group.store_group_id" x-text="group.group_name"></option>
                  </template>
                </x-back::select>
              </div>

              <!-- 店舗配送料 -->
              <div>
                <label class="mb-1 block text-sm font-medium"
                  for="store_delivery_price">{{ tenant_trans('edit.text_218') }}</label>
                <x-back::input :error="'formErrors.store_delivery_price'" class="{{ $focusBorder500 }} {{ $focusRing200 }}"
                  id="store_delivery_price" min="0" name="store_delivery_price"
                  placeholder="{{ tenant_trans('edit.text_251') }}" step="1" type="number"
                  x-model.number="form.store_delivery_price" />
              </div>

              <!-- 納品曜日 (複数選択可能) -->
              <div class="md:col-span-3">
                <div class="mb-2 flex items-center justify-between">
                  <label class="block text-sm font-medium"
                    for="rental_delivery_day">{{ tenant_trans('edit.rental_delivery_day') }}</label>
                  <div class="flex items-center gap-2">
                    <span class="text-xs text-gray-500" x-show="form.rental_delivery_day.length > 0">
                      <span x-text="form.rental_delivery_day.length"></span>
                      {{ tenant_trans('edit.selected') || '選択中' }}
                    </span>
                    <button @click="form.rental_delivery_day = []"
                      class="rounded-sm border border-gray-300 px-2 py-1 text-xs text-gray-600 transition-colors hover:border-emerald-500 hover:bg-gray-50 hover:text-emerald-600"
                      type="button" x-show="form.rental_delivery_day.length > 0">
                      {{ tenant_trans('edit.clear_all') || 'クリア' }}
                    </button>
                  </div>
                </div>
                <div class="flex flex-wrap gap-2">
                  @php
                    $weekdays = [
                        ['value' => '0', 'label' => tenant_trans('edit.sunday'), 'short' => '日'],
                        ['value' => '1', 'label' => tenant_trans('edit.monday'), 'short' => '月'],
                        ['value' => '2', 'label' => tenant_trans('edit.tuesday'), 'short' => '火'],
                        ['value' => '3', 'label' => tenant_trans('edit.wednesday'), 'short' => '水'],
                        ['value' => '4', 'label' => tenant_trans('edit.thursday'), 'short' => '木'],
                        ['value' => '5', 'label' => tenant_trans('edit.friday'), 'short' => '金'],
                        ['value' => '6', 'label' => tenant_trans('edit.saturday'), 'short' => '土'],
                    ];
                  @endphp
                  @foreach ($weekdays as $day)
                    <button
                      :class="form.rental_delivery_day.includes('{{ $day['value'] }}') ?
                          '{{ $daySelected }}' :
                          '{{ $dayUnselected }}'"
                      @click="
 if (form.rental_delivery_day.includes('{{ $day['value'] }}')) {
 form.rental_delivery_day = form.rental_delivery_day.filter(d => d !== '{{ $day['value'] }}')
 } else {
 form.rental_delivery_day.push('{{ $day['value'] }}')
 }
 "
                      class="{{ $dayFocusRing }} focus:outline-hidden min-w-[4rem] rounded-lg border-2 px-4 py-2.5 text-sm font-medium transition-all duration-200 ease-in-out"
                      type="button">
                      <span class="hidden md:inline">{{ $day['label'] }}</span>
                      <span class="md:hidden">{{ $day['short'] }}</span>
                    </button>
                  @endforeach
                </div>
                <!-- Hidden inputs for form submission -->
                <template :key="day" x-for="day in form.rental_delivery_day">
                  <input :value="day" name="rental_delivery_day[]" type="hidden" />
                </template>
              </div>
            </div>
          </fieldset>

          <!-- エリア -->
          <fieldset class="rounded-lg border border-gray-200 p-4">
            <legend class="px-2 text-base font-medium">{{ tenant_trans('edit.area') }}</legend>
            <div class="mt-3 grid grid-cols-1 gap-4 md:grid-cols-2">
              <!-- 店舗エリア -->
              <div>
                <label class="mb-1 block text-sm font-medium"
                  for="store_area_id">{{ tenant_trans('edit.text_220') }}</label>
                <x-back::select :error="'formErrors.store_area_id'" class="{{ $focusBorder500 }} {{ $focusRing200 }}"
                  id="store_area_id" name="store_area_id" x-model="form.store_area_id">
                  <option disabled value="">{{ tenant_trans('edit.text_021') }}</option>
                  <template :key="area.store_area_id" x-for="area in availableAreas">
                    <option :value="area.store_area_id" x-text="area.store_area_name"></option>
                  </template>
                </x-back::select>
              </div>
            </div>
          </fieldset>

          <!-- 投稿エリア (検索 + 選択) ※任意 -->
          <fieldset class="rounded-lg border border-gray-200 p-4" x-data="{ qPosting: '' }">
            <legend class="px-2 text-base font-medium">{{ tenant_trans('edit.text_221') }}</legend>
            <div class="mt-3 grid grid-cols-1 gap-4 md:grid-cols-2">
              <!-- 候補 -->
              <div>
                <div class="mb-2 flex items-center justify-between">
                  <label class="block font-medium">{{ tenant_trans('edit.text_222') }}<span
                      class="block text-xs text-gray-500">{{ tenant_trans('edit.text_223') }}</span>
                  </label>
                  <input
                    class="{{ $focusBorder500 }} {{ $focusRing200 }} focus:outline-hidden h-8 w-40 rounded-md border border-gray-300 px-2 text-xs"
                    placeholder="{{ tenant_trans('edit.search') }}" type="text" x-model="qPosting" />
                </div>

                <ul class="h-48 overflow-auto rounded-sm border" role="listbox">
                  <template :key="area.posting_area_id"
                    x-for="area in availablePostingAreas.filter(a => !qPosting || a.area_name.toLowerCase().includes(qPosting.toLowerCase()))">
                    <li
                      @dblclick="if (!form.posting_area_array.includes(area.posting_area_id)) form.posting_area_array.push(area.posting_area_id)"
                      @keydown.enter.prevent="if (!form.posting_area_array.includes(area.posting_area_id)) form.posting_area_array.push(area.posting_area_id)"
                      @keydown.space.prevent="if (!form.posting_area_array.includes(area.posting_area_id)) form.posting_area_array.push(area.posting_area_id)"
                      class="focus:outline-hidden flex items-center justify-between gap-2 px-2 py-1 hover:bg-gray-50 focus:bg-gray-50"
                      role="option" tabindex="0">
                      <span class="truncate" x-text="area.area_name"></span>
                      <button
                        @click="if (!form.posting_area_array.includes(area.posting_area_id)) form.posting_area_array.push(area.posting_area_id)"
                        class="{{ $focusRing }} focus:outline-hidden rounded-sm border border-gray-200 bg-white px-2 py-0.5 text-xs text-gray-700 hover:bg-gray-100"
                        type="button">＋</button>
                    </li>
                  </template>
                </ul>
                <p class="mt-1 text-xs text-gray-500" x-text="'候補: ' + availablePostingAreas.length + '件'"></p>
              </div>

              <!-- 選択済み -->
              <div>
                <div class="mb-2 flex items-center justify-between">
                  <label class="block font-medium">{{ tenant_trans('edit.text_224') }}<span
                      class="block text-xs text-gray-500">{{ tenant_trans('edit.text_225') }}</span>
                  </label>
                  <button @click="form.posting_area_array = []"
                    class="{{ $focusRing }} focus:outline-hidden h-8 rounded-sm border border-gray-200 bg-white px-2 text-xs text-gray-700 hover:bg-gray-100"
                    type="button">{{ tenant_trans('edit.text_226') }}</button>
                </div>

                <ul aria-multiselectable="true" class="h-48 overflow-auto rounded-sm border" role="listbox">
                  <template :key="id" x-for="id in form.posting_area_array">
                    <li @dblclick="form.posting_area_array = form.posting_area_array.filter(x => x !== id)"
                      @keydown.backspace.prevent="form.posting_area_array = form.posting_area_array.filter(x => x !== id)"
                      @keydown.delete.prevent="form.posting_area_array = form.posting_area_array.filter(x => x !== id)"
                      class="focus:outline-hidden flex items-center justify-between gap-2 px-2 py-1 hover:bg-gray-50 focus:bg-gray-50"
                      role="option" tabindex="0">
                      <span class="truncate"
                        x-text="(availablePostingAreas.find(a => a.posting_area_id === id) || { area_name: '(削除済)' }).area_name"></span>
                      <button @click="form.posting_area_array = form.posting_area_array.filter(x => x !== id)"
                        class="{{ $focusRing }} focus:outline-hidden rounded-sm border border-gray-200 bg-white px-2 py-0.5 text-xs text-gray-700 hover:bg-gray-100"
                        type="button">－</button>
                    </li>
                  </template>
                </ul>
                <p class="mt-1 text-xs text-gray-500" x-text="'選択: ' + (form.posting_area_array?.length || 0) + '件'">
                </p>
              </div>
            </div>

            <!-- Hidden -->
            <template :key="id" x-for="id in form.posting_area_array">
              <input :value="id" name="posting_area_array[]" type="hidden" />
            </template>
          </fieldset>

          <!-- 店舗とユーザー紐付け -->
          <fieldset class="rounded-lg border border-gray-200 p-4" x-data="{ qUser: '' }">
            <legend class="px-2 text-base font-medium">{{ tenant_trans('edit.text_227') }}</legend>

            <div class="mt-3 grid grid-cols-1 gap-4 md:grid-cols-2">
              <!-- 候補 -->
              <div>
                <div class="mb-2 flex items-center justify-between">
                  <label class="block font-medium">{{ tenant_trans('edit.text_228') }}<span
                      class="block text-xs text-gray-500">{{ tenant_trans('edit.text_229') }}</span>
                  </label>
                  <input
                    class="{{ $focusBorder500 }} {{ $focusRing200 }} focus:outline-hidden h-8 w-40 rounded-md border border-gray-300 px-2 text-xs"
                    placeholder="{{ tenant_trans('edit.search') }}" type="text" x-model="qUser" />
                </div>

                <ul class="h-48 overflow-auto rounded-sm border" role="listbox">
                  <template :key="user.id"
                    x-for="user in availableUsers.filter(u => {
 const s = `[${u.login_id}] ${u.user_name}`.toLowerCase();
 return !qUser || s.includes(qUser.toLowerCase());
 })">
                    <li @dblclick="if (!form.store_user_array.includes(user.id)) form.store_user_array.push(user.id)"
                      @keydown.enter.prevent="if (!form.store_user_array.includes(user.id)) form.store_user_array.push(user.id)"
                      @keydown.space.prevent="if (!form.store_user_array.includes(user.id)) form.store_user_array.push(user.id)"
                      class="focus:outline-hidden flex items-center justify-between gap-2 px-2 py-1 hover:bg-gray-50 focus:bg-gray-50"
                      role="option" tabindex="0">
                      <span class="truncate" x-text="`[${user.login_id}] ${user.user_name}`"></span>
                      <button
                        @click="if (!form.store_user_array.includes(user.id)) form.store_user_array.push(user.id)"
                        class="{{ $focusRing }} focus:outline-hidden rounded-sm border border-gray-200 bg-white px-2 py-0.5 text-xs text-gray-700 hover:bg-gray-100"
                        type="button">＋</button>
                    </li>
                  </template>
                </ul>
                <p class="mt-1 text-xs text-gray-500" x-text="'候補: ' + availableUsers.length + '件'"></p>
              </div>

              <!-- 選択済み -->
              <div>
                <div class="mb-2 flex items-center justify-between">
                  <label class="block font-medium">{{ tenant_trans('edit.text_230') }}<span
                      class="block text-xs text-gray-500">{{ tenant_trans('edit.text_231') }}</span>
                  </label>
                  <button @click="form.store_user_array = []"
                    class="{{ $focusRing }} focus:outline-hidden h-8 rounded-sm border border-gray-200 bg-white px-2 text-xs text-gray-700 hover:bg-gray-100"
                    type="button">{{ tenant_trans('edit.text_232') }}</button>
                </div>

                <ul aria-multiselectable="true" class="h-48 overflow-auto rounded-sm border" role="listbox">
                  <template :key="userId" x-for="userId in form.store_user_array">
                    <li @dblclick="form.store_user_array = form.store_user_array.filter(id => id !== userId)"
                      @keydown.backspace.prevent="form.store_user_array = form.store_user_array.filter(id => id !== userId)"
                      @keydown.delete.prevent="form.store_user_array = form.store_user_array.filter(id => id !== userId)"
                      class="focus:outline-hidden flex items-center justify-between gap-2 px-2 py-1 hover:bg-gray-50 focus:bg-gray-50"
                      role="option" tabindex="0">
                      <span class="truncate"
                        x-text="(() => {
 const u = availableUsers.find(u => u.id === userId) || { login_id:'', user_name:'(deleted)' };
 return `[${u.login_id}] ${u.user_name}`;
 })()"></span>
                      <button @click="form.store_user_array = form.store_user_array.filter(id => id !== userId)"
                        class="{{ $focusRing }} focus:outline-hidden rounded-sm border border-gray-200 bg-white px-2 py-0.5 text-xs text-gray-700 hover:bg-gray-100"
                        type="button">－</button>
                    </li>
                  </template>
                </ul>
                <p class="mt-1 text-xs text-gray-500" x-text="'選択: ' + (form.store_user_array?.length || 0) + '件'">
                </p>
              </div>
            </div>

            <!-- Hidden -->
            <template :key="id" x-for="id in form.store_user_array">
              <input :value="id" name="store_user_array[]" type="hidden" />
            </template>
          </fieldset>

          <!-- 承認ユーザー -->
          <fieldset class="rounded-lg border border-gray-200 p-4" x-data="{ qApprover: '' }">
            <legend class="px-2 text-base font-medium">{{ tenant_trans('edit.text_233') }}</legend>
            <div class="mt-3 grid grid-cols-1 gap-4 md:grid-cols-2">
              <!-- 候補 -->
              <div>
                <div class="mb-2 flex items-center justify-between">
                  <label class="block font-medium">{{ tenant_trans('edit.text_234') }}<span
                      class="block text-xs text-gray-500">{{ tenant_trans('edit.text_235') }}</span>
                  </label>
                  <input
                    class="{{ $focusBorder500 }} {{ $focusRing200 }} focus:outline-hidden h-8 w-40 rounded-md border border-gray-300 px-2 text-xs"
                    placeholder="{{ tenant_trans('edit.search') }}" type="text" x-model="qApprover" />
                </div>

                <ul class="h-48 overflow-auto rounded-sm border" role="listbox">
                  <template :key="user.id"
                    x-for="user in availableUsers.filter(u => {
 const s = `[${u.login_id}] ${u.user_name}`.toLowerCase();
 return !qApprover || s.includes(qApprover.toLowerCase());
 })">
                    <li @dblclick="if (!form.user_id_array.includes(user.id)) form.user_id_array.push(user.id)"
                      @keydown.enter.prevent="if (!form.user_id_array.includes(user.id)) form.user_id_array.push(user.id)"
                      @keydown.space.prevent="if (!form.user_id_array.includes(user.id)) form.user_id_array.push(user.id)"
                      class="focus:outline-hidden flex items-center justify-between gap-2 px-2 py-1 hover:bg-gray-50 focus:bg-gray-50"
                      role="option" tabindex="0">
                      <span class="truncate" x-text="`[${user.login_id}] ${user.user_name}`"></span>
                      <button @click="if (!form.user_id_array.includes(user.id)) form.user_id_array.push(user.id)"
                        class="{{ $focusRing }} focus:outline-hidden rounded-sm border border-gray-200 bg-white px-2 py-0.5 text-xs text-gray-700 hover:bg-gray-100"
                        type="button">＋</button>
                    </li>
                  </template>
                </ul>
              </div>

              <!-- 選択済み -->
              <div>
                <div class="mb-2 flex items-center justify-between">
                  <label class="block font-medium">{{ tenant_trans('edit.text_236') }}<span
                      class="block text-xs text-gray-500">{{ tenant_trans('edit.text_237') }}</span>
                  </label>
                  <button @click="form.user_id_array = []"
                    class="{{ $focusRing }} focus:outline-hidden h-8 rounded-sm border border-gray-200 bg-white px-2 text-xs text-gray-700 hover:bg-gray-100"
                    type="button">{{ tenant_trans('edit.text_238') }}</button>
                </div>

                <ul aria-multiselectable="true" class="h-48 overflow-auto rounded-sm border" role="listbox">
                  <template :key="userId" x-for="userId in form.user_id_array">
                    <li @dblclick="form.user_id_array = form.user_id_array.filter(id => id !== userId)"
                      @keydown.backspace.prevent="form.user_id_array = form.user_id_array.filter(id => id !== userId)"
                      @keydown.delete.prevent="form.user_id_array = form.user_id_array.filter(id => id !== userId)"
                      class="focus:outline-hidden flex items-center justify-between gap-2 px-2 py-1 hover:bg-gray-50 focus:bg-gray-50"
                      role="option" tabindex="0">
                      <span class="truncate"
                        x-text="(() => {
 const u = availableUsers.find(u => u.id === userId) || { login_id:'', user_name:'(deleted)' };
 return `[${u.login_id}] ${u.user_name}`;
 })()"></span>
                      <button @click="form.user_id_array = form.user_id_array.filter(id => id !== userId)"
                        class="{{ $focusRing }} focus:outline-hidden rounded-sm border border-gray-200 bg-white px-2 py-0.5 text-xs text-gray-700 hover:bg-gray-100"
                        type="button">－</button>
                    </li>
                  </template>
                </ul>
              </div>
            </div>

            <!-- Hidden -->
            <template :key="id" x-for="id in form.user_id_array">
              <input :value="id" name="user_id_array[]" type="hidden" />
            </template>
          </fieldset>

          <!-- 追加項目（テナント定義・ドロップダウンなし、備考の上に配置） -->
          @if (in_array(true, $visible, true))
            <fieldset class="rounded-lg border border-gray-200 p-4">
              <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                @foreach (range(1, $storeCount) as $i)
                  @if (isset($visible["item_{$i}"]) && $visible["item_{$i}"] === true)
                    <div>
                      <label class="mb-1 block text-sm font-medium">項目 {{ $i }}</label>
                      <x-back::input :error="'formErrors.item_' . $i" class="{{ $focusBorder500 }} {{ $focusRing200 }}"
                        name="item_{{ $i }}" x-model="form.item_{{ $i }}" />
                    </div>
                  @endif
                @endforeach
              </div>
            </fieldset>
          @endif

          <!-- 備考 -->
          <fieldset class="rounded-lg border border-gray-200 p-4">
            <legend class="px-2 text-base font-medium">{{ tenant_trans('edit.remarks') }}</legend>
            <div class="mt-3">
              <label class="mb-1 block text-sm font-medium">{{ tenant_trans('edit.text_239') }}</label>
              <textarea
                class="{{ $focusBorder500 }} {{ $focusRing200 }} block w-full rounded-md border border-gray-200 px-3 py-2 text-sm"
                name="note" placeholder="{{ tenant_trans('edit.text_253') }}" rows="4" x-model="form.note"></textarea>
              <template x-if="formErrors.note">
                <p class="mt-1 text-xs text-red-600" x-text="formErrors.note"></p>
              </template>
            </div>
          </fieldset>
        </div><!-- /Body -->

        <!-- Footer (sticky / inside form so submit always works) -->
        <div
          class="sticky bottom-0 z-10 flex items-center justify-end gap-2 border-t bg-white/90 px-6 py-4 backdrop-blur-sm">
          <x-back::button :tone="'neutral'" class="{{ $focusRing }} focus:outline-hidden"
            on-click="closeEditModal()" type="button"
            x-bind:disabled="loading">{{ tenant_trans('edit.cancel') }}</x-back::button>

          <x-back::button class="{{ $btnPrimary }} {{ $focusRing }} focus:outline-hidden" type="submit"
            x-bind:disabled="loading">{{ tenant_trans('edit.text_034') }}</x-back::button>
        </div>
      </form>

      <!-- Loading overlay (Premium UI) -->
      <div aria-busy="true" aria-live="polite"
        class="absolute inset-0 z-[60] flex flex-col items-center justify-center bg-white/60 backdrop-blur-[1px]"
        x-show="loading" x-transition:enter-end="opacity-100" x-transition:enter-start="opacity-0"
        x-transition:enter="transition ease-out duration-300" x-transition:leave-end="opacity-0"
        x-transition:leave-start="opacity-100" x-transition:leave="transition ease-in duration-200">
        <div class="flex flex-col items-center gap-4">
          <div class="relative">
            <svg class="{{ $text['600'] ?? 'text-emerald-600' }} h-10 w-10 animate-spin" fill="none"
              viewBox="0 0 24 24">
              <circle class="opacity-20" cx="12" cy="12" r="10" stroke-width="3"
                stroke="currentColor">
              </circle>
              <path class="opacity-90" d="M4 12a8 8 0 0 1 8-8v4a4 4 0 0 0-4 4H4z" fill="currentColor"></path>
            </svg>
          </div>
          <div class="flex flex-col items-center gap-1">
            <span class="text-base font-semibold text-gray-800">{{ tenant_trans('global_loading.text_001') }}</span>
            <span
              class="animate-pulse text-xs text-gray-500">{{ tenant_trans('global_loading.data_loading') }}</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
