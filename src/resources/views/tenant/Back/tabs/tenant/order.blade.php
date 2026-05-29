<!-- Tab: 定番商品発注定義 (refined, theme + x-back:: components) -->
<div class="space-y-8" data-tab="orders" x-cloak x-show="currentTab === 'orders'">
  <script id="order-all-table-list-data" type="application/json">
 @json(\App\Models\Tenant\Back\Order::allTableList() ?? [])
 </script>

  <!-- CARD: Order項目定義 -->
  <section
    class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs rounded-xl border border-gray-200 p-6 transition-shadow hover:shadow-md">
    <header class="mb-5">
      <h2 class="text-xl font-semibold text-gray-900">{{ tenant_trans('lang.defined_orders') }}</h2>
      <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-1 text-sm">{{ tenant_trans('tab_order.text_001') }}</p>
    </header>

    <div class="{{ $neutral['border'] ?? 'border-gray-200' }} rounded-lg border">
      <!-- sticky subheader -->
      <div
        class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['panel'] ?? 'bg-white/90' }} {{ $neutral['textMuted'] ?? 'text-gray-500' }} sticky top-0 z-[1] grid grid-cols-12 gap-2 border-b px-4 py-2 text-xs font-medium">
        <div class="col-span-2">Key</div>
        <div class="col-span-4">{{ tenant_trans('tab_order.text_052') ?? '日本語' }}</div>
        <div class="col-span-4">{{ tenant_trans('tab_order.text_053') ?? 'English' }}</div>
        <div class="col-span-2 text-right md:text-center">{{ tenant_trans('tab_order.display') }}</div>
      </div>

      <div class="max-h-96 space-y-2 overflow-y-auto p-4">
        <template :key="key" x-for="[key, label] in Object.entries(availableOrder)">
          <div
            class="hover:{{ $surface['hover'] ?? 'bg-gray-50' }} grid grid-cols-12 items-center gap-2 rounded-lg p-2">
            <!-- Key -->
            <span class="col-span-2 truncate text-sm font-medium text-gray-700" x-text="key"></span>

            <!-- Japanese Label -->
            <div class="col-span-4">
              <x-back::input placeholder="{{ tenant_trans('tab_order.text_047') }}" x-model="availableOrder[key].ja" />
            </div>

            <!-- English Label -->
            <div class="col-span-4">
              <x-back::input placeholder="{{ tenant_trans('tab_order.placeholder_english') }}"
                x-model="availableOrder[key].en" />
            </div>

            <!-- Visibility Toggle -->
            <div class="col-span-2 flex items-center justify-end md:justify-center">
              <label class="relative inline-flex cursor-pointer items-center">
                <input class="peer sr-only" type="checkbox" x-model="availableOrderVisibility[key]" />
                <span
                  class="{{ $neutral['textMuted'] ?? 'text-gray-500' }} mr-2 hidden text-xs sm:inline">{{ tenant_trans('tab_order.hide') }}</span>
                <div
                  class="peer-checked:{{ $bg['500'] ?? 'bg-indigo-500' }} relative h-5 w-10 rounded-full bg-gray-300 transition after:absolute after:h-4 after:w-4 after:translate-x-0 after:rounded-full after:bg-white after:shadow after:transition peer-checked:after:translate-x-5">
                </div>
                <span
                  class="ml-2 hidden text-xs text-gray-700 sm:inline">{{ tenant_trans('tab_order.display') }}</span>
              </label>
            </div>
          </div>
        </template>
      </div>
    </div>

    <!-- Actions -->
    <div class="mt-4 flex justify-end">
      <x-back::button :color="true" icon="fas fa-save" loadingText="{{ tenant_trans('tab_order.loading_saving') }}"
        on-click="updateDefines('order', availableOrder, availableOrderVisibility)">
        {{ tenant_trans('lang.update') }}
      </x-back::button>
    </div>
  </section>
  <!-- CARD: 受付期限・最終承認期限 定義 -->
  <section
    class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs rounded-xl border border-gray-200 p-6 transition-shadow hover:shadow-md">
    <header class="mb-5">
      <h2 class="text-xl font-semibold text-gray-900">{{ tenant_trans('tab_order.text_004') }}</h2>
      <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-1 text-sm">
        {{ tenant_trans('tab_order.text_005') }}<code>data_register_end_date</code> /
        <code>final_approval_date</code>{{ tenant_trans('tab_order.text_006') }}
      </p>
    </header>

    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
      <!-- データ受付終了日（本日から何日後） -->
      <div class="flex flex-col">
        <label class="mb-1 text-sm font-medium text-gray-900">{{ tenant_trans('tab_order.text_007') }}</label>
        <input
          class="{{ $neutral['border'] ?? 'border-gray-300' }} {{ $focusRing200 ?? 'focus:ring-emerald-200' }} {{ $focusBorder500 ?? 'focus:border-emerald-500' }} w-full rounded-lg border border-gray-200 px-3 py-2 text-sm"
          min="0" placeholder="7" step="1" type="number" x-model.number="form.data_register_end_days" />
        <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-1 text-xs">
          {{ tenant_trans('tab_order.text_008') }}<span
            class="font-semibold">7</span>{{ tenant_trans('tab_order.text_009') }}<span
            class="font-mono">Carbon::now()->addDays(7)</span>{{ tenant_trans('tab_order.text_010') }}</p>
        <template x-if="formErrors.data_register_end_days">
          <p class="mt-1 text-sm text-red-600" x-text="formErrors.data_register_end_days"></p>
        </template>
      </div>

      <!-- 最終承認期限（本日から何日後） -->
      <div class="flex flex-col">
        <label class="mb-1 text-sm font-medium text-gray-900">{{ tenant_trans('tab_order.text_011') }}</label>
        <input
          class="{{ $neutral['border'] ?? 'border-gray-300' }} {{ $focusRing200 ?? 'focus:ring-emerald-200' }} {{ $focusBorder500 ?? 'focus:border-emerald-500' }} w-full rounded-lg border border-gray-200 px-3 py-2 text-sm"
          min="0" placeholder="14" step="1" type="number" x-model.number="form.final_approval_days" />
        <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-1 text-xs">
          {{ tenant_trans('tab_order.text_012') }}<span
            class="font-semibold">14</span>{{ tenant_trans('tab_order.text_013') }}<span
            class="font-mono">Carbon::now()->addDays(14)</span>{{ tenant_trans('tab_order.text_014') }}</p>
        <template x-if="formErrors.final_approval_days">
          <p class="mt-1 text-sm text-red-600" x-text="formErrors.final_approval_days"></p>
        </template>
      </div>
    </div>

    <div class="mt-4 flex justify-end">
      <x-back::button :color="true" icon="fas fa-save" loadingText="{{ tenant_trans('tab_order.loading_saving') }}"
        on-click="updateOrderTimeSettings()">{{ tenant_trans('tab_order.update') }}</x-back::button>
    </div>
  </section>

  <!-- CARD: カテゴリー / 雛形 -->
  <section
    class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs rounded-xl border border-gray-200 p-6 transition-shadow hover:shadow-md">
    <header class="mb-5">
      <h2 class="text-xl font-semibold text-gray-900">{{ tenant_trans('tab_order.text_016') }}</h2>
      <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-1 text-sm">{{ tenant_trans('tab_order.text_017') }}
      </p>
    </header>

    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
      {{-- 左：雛形選択 + 選択済みカテゴリー表示 --}}
      <div class="flex flex-col rounded-lg border border-gray-200 p-4">
        <label class="mb-1 text-sm font-medium text-gray-700">{{ tenant_trans('tab_order.text_018') }}</label>
        <select
          class="{{ $focusRing200 ?? 'focus:ring-indigo-200' }} {{ $focusBorder500 ?? 'focus:border-indigo-500' }} focus:outline-hidden w-full rounded-sm border border-gray-200 px-3 py-2 text-sm focus:ring-2"
          x-model="form.selected_template_index">
          <option value="">{{ tenant_trans('tab_order.text_019') }}</option>
          <template :key="t.idx" x-for="t in templatesAsArray()">
            <option :value="t.idx" x-text="t.name"></option>
          </template>
        </select>
        <template x-if="formErrors.template_id">
          <p class="mt-1 text-xs text-red-600" x-text="formErrors.template_id"></p>
        </template>

        <div class="mt-4">
          <p class="mb-1 text-sm font-medium text-gray-700">{{ tenant_trans('tab_order.text_020') }}</p>
          <div class="flex flex-wrap gap-2">
            <template :key="cat.id"
              x-for="cat in categoriesList.filter(c => form.selected_category_ids.includes(c.id))">
              <span
                class="{{ $bg['50'] ?? 'bg-emerald-50' }} {{ $text['700'] ?? 'text-emerald-700' }} {{ $ring['100'] ?? 'ring-emerald-100' }} inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs ring-1">
                <span x-text="cat.path || cat.name"></span>
                <button @click="toggleCategorySelect(cat.id, false)"
                  class="hover:{{ $bg['100'] ?? 'bg-emerald-100' }} rounded-full px-1" type="button">✕</button>
              </span>
            </template>
            <span class="text-xs text-gray-500"
              x-show="form.selected_category_ids.length === 0">{{ tenant_trans('tab_order.text_021') }}</span>
          </div>
        </div>
      </div>
      {{-- 右：カテゴリー検索＆チェックリスト --}}
      <div class="flex flex-col rounded-lg border border-gray-200 p-4">
        <div class="flex items-center gap-2">
          <input
            class="{{ $focusRing200 ?? 'focus:ring-indigo-200' }} {{ $focusBorder500 ?? 'focus:border-indigo-500' }} focus:outline-hidden w-full rounded-sm border border-gray-200 px-3 py-2 text-sm focus:ring-2"
            placeholder="{{ tenant_trans('tab_order.text_048') }}" type="text" x-model="categoryQuery" />
          <button @click="selectAllFilteredCategories()"
            class="rounded-sm border border-gray-200 px-3 py-2 text-xs hover:bg-gray-50"
            type="button">{{ tenant_trans('tab_order.text_022') }}</button>
          <button @click="clearAllSelectedCategories()"
            class="rounded-sm border border-gray-200 px-3 py-2 text-xs hover:bg-gray-50"
            type="button">{{ tenant_trans('tab_order.text_023') }}</button>
        </div>

        <div class="mt-3 max-h-72 overflow-auto rounded-sm border">
          <template :key="cat.id" x-for="cat in filteredCategories()">
            <label class="flex cursor-pointer items-center gap-2 border-b px-3 py-2 text-sm last:border-b-0">
              <input :checked="form.selected_category_ids.includes(cat.id)"
                @change="toggleCategorySelect(cat.id, $event.target.checked)" class="h-4 w-4" type="checkbox" />
              <span :style="`padding-left:${(cat.depth ?? 0)*12}px`" class="font-medium"
                x-text="cat.path || cat.name || ('{{ tenant_trans('tab_order.category_prefix') }}' + cat.id)"></span>
            </label>
          </template>
          <div class="px-3 py-2 text-sm text-gray-500" x-show="filteredCategories().length === 0">
            {{ tenant_trans('tab_order.text_024') }}</div>
        </div>

        <p class="mt-2 text-xs text-gray-500">{{ tenant_trans('tab_order.text_025') }}<span
            x-text="filteredCategories().length"></span>{{ tenant_trans('tab_order.text_026') }}<span
            x-text="form.selected_category_ids.length"></span>
        </p>
        <template x-if="formErrors.category_ids">
          <p class="mt-1 text-xs text-red-600" x-text="formErrors.category_ids"></p>
        </template>
      </div>
    </div>

    {{-- 旧UI互換の hidden inputs（必要なら残す） --}}
    <input :value="form.selected_template_index" name="template_id" type="hidden">
    <template :key="id" x-for="id in form.selected_category_ids">
      <input :value="id" name="category_ids[]" type="hidden">
    </template>

    <div class="mt-4 flex justify-end">
      <x-back::button :color="true" @click="updateDefinesWithSelection()" icon="fas fa-save"
        loadingText="{{ tenant_trans('tab_order.loading_saving') }}">{{ tenant_trans('tab_order.update') }}</x-back::button>
    </div>
  </section>

  <!-- CARD: 発注リストテーブル定義 -->
  <section
    class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs rounded-xl border border-gray-200 p-6 transition-shadow hover:shadow-md">
    <header class="mb-5">
      <h2 class="text-xl font-semibold text-gray-900">{{ tenant_trans('tab_order.text_027') }}</h2>
      <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-1 text-sm">{{ tenant_trans('tab_order.text_028') }}
      </p>
    </header>

    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
      <div class="flex flex-col">
        <x-back::select-multi-sortable error="formErrors.order_table_list"
          label="{{ tenant_trans('tab_order.text_027') }}" model="form.order_table_list"
          optionsVariable="orderTableList" />
      </div>
    </div>

    <div class="mt-4 flex justify-end">
      <x-back::button :color="true" icon="fas fa-save"
        loadingText="{{ tenant_trans('tab_order.loading_saving') }}"
        on-click="updateStatusWithSelection()">{{ tenant_trans('tab_order.update') }}</x-back::button>
    </div>
  </section>

  <!-- CARD: 発注リストWidget定義 -->
  <section
    class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs rounded-xl border border-gray-200 p-6 transition-shadow hover:shadow-md">
    <header class="mb-5">
      <h2 class="text-xl font-semibold text-gray-900">{{ tenant_trans('tab_order.text_029') }}</h2>
      <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-1 text-sm">{{ tenant_trans('tab_order.text_030') }}
      </p>
    </header>

    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
      <div class="flex flex-col">
        <x-back::select-multi-sortable error="formErrors.order_widget_list"
          label="{{ tenant_trans('tab_order.text_050') }}" model="form.order_widget_list"
          optionsVariable="orderWidgetList" />

      </div>
    </div>

    <div class="mt-4 flex justify-end">
      <x-back::button :color="true" icon="fas fa-save"
        loadingText="{{ tenant_trans('tab_order.loading_saving') }}"
        on-click="updateWidget('ORDER')">{{ tenant_trans('tab_order.update') }}</x-back::button>
    </div>
  </section>

  <!-- CARD: 請求書 雛形 -->
  <section
    class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs rounded-xl border border-gray-200 p-6 transition-shadow hover:shadow-md">
    <header class="mb-5">
      <h2 class="text-xl font-semibold text-gray-900">{{ tenant_trans('tab_order.text_031') }}</h2>
      <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-1 text-sm">{{ tenant_trans('tab_order.text_032') }}
      </p>
    </header>

    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">

      <div class="flex flex-col">

        <x-back::select label="{{ tenant_trans('tab_order.text_051') }}" x-model="form.invoice_template">
          <option default value="">{{ tenant_trans('lang.none_selected') }}</option>
          <template :key="id" x-for="[id, name] in Object.entries(templates)">
            <option :value="name" x-text="name"></option>
          </template>
        </x-back::select>

        <template x-if="formErrors.invoice_template">
          <p class="mt-1 text-sm text-red-600" x-text="formErrors.invoice_template"></p>
        </template>

      </div>
    </div>

    <div class="mt-4 flex justify-end">
      <x-back::button :color="true" icon="fas fa-save"
        loadingText="{{ tenant_trans('tab_order.loading_saving') }}"
        on-click="updateStatusWithSelection()">{{ tenant_trans('tab_order.update') }}</x-back::button>
    </div>
  </section>

  <!-- CARD: 発注オプション（サプライヤー設定トグル） -->
  <section
    class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs rounded-xl border border-gray-200 p-6 transition-shadow hover:shadow-md">
    <header class="mb-5">
      <h2 class="text-xl font-semibold text-gray-900">{{ tenant_trans('tab_order.text_033') }}</h2>
      <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-1 text-sm">
        {{ tenant_trans('tab_order.text_034') }}</p>
    </header>

    <div class="space-y-4">
      <!-- Default Sidebar Open/Close -->
      <div
        class="{{ $neutral['border'] ?? 'border-gray-200' }} flex items-center justify-between rounded-lg border border-gray-200 p-3">
        <div>
          <p class="text-sm font-medium text-gray-900">サイドバーのデフォルト展開</p>
          <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} text-xs">
            注文画面のカテゴリーサイドバーをデフォルトで展開します
          </p>
        </div>
        <label class="relative inline-flex cursor-pointer items-center">
          <input class="peer sr-only" type="checkbox" x-model="form.default_sidebar_open">
          <div
            class="peer-checked:{{ $bg['500'] ?? 'bg-indigo-500' }} relative h-6 w-11 rounded-full bg-gray-300 transition after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:after:translate-x-5">
          </div>
        </label>
      </div>

      <!-- 納品書の要否 -->
      <div
        class="{{ $neutral['border'] ?? 'border-gray-200' }} flex items-center justify-between rounded-lg border border-gray-200 p-3">
        <div>
          <p class="text-sm font-medium text-gray-900">{{ tenant_trans('tab_order.text_035') }}</p>
          <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} text-xs">
            {{ tenant_trans('tab_order.text_036') }}</p>
        </div>
        <label class="relative inline-flex cursor-pointer items-center">
          <input class="peer sr-only" type="checkbox" x-model="form.supplier_delivery_slip">
          <div
            class="peer-checked:{{ $bg['500'] ?? 'bg-indigo-500' }} relative h-6 w-11 rounded-full bg-gray-300 transition after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:after:translate-x-5">
          </div>
        </label>
      </div>

      <!-- 配送サービスの利用 -->
      <div
        class="{{ $neutral['border'] ?? 'border-gray-200' }} flex items-center justify-between rounded-lg border border-gray-200 p-3">
        <div>
          <p class="text-sm font-medium text-gray-900">{{ tenant_trans('tab_order.text_037') }}</p>
          <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} text-xs">
            {{ tenant_trans('tab_order.text_038') }}
          </p>
        </div>
        <label class="relative inline-flex cursor-pointer items-center">
          <input class="peer sr-only" type="checkbox" x-model="form.supplier_delivery_service">
          <div
            class="peer-checked:{{ $bg['500'] ?? 'bg-indigo-500' }} relative h-6 w-11 rounded-full bg-gray-300 transition after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:after:translate-x-5">
          </div>
        </label>
      </div>

      <!-- 納品時間の指定 -->
      <div
        class="{{ $neutral['border'] ?? 'border-gray-200' }} flex items-center justify-between rounded-lg border border-gray-200 p-3">
        <div>
          <p class="text-sm font-medium text-gray-900">{{ tenant_trans('tab_order.text_039') }}</p>
          <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} text-xs">
            {{ tenant_trans('tab_order.text_040') }}
          </p>
        </div>
        <label class="relative inline-flex cursor-pointer items-center">
          <input class="peer sr-only" type="checkbox" x-model="form.supplier_delivery_time">
          <div
            class="peer-checked:{{ $bg['500'] ?? 'bg-indigo-500' }} relative h-6 w-11 rounded-full bg-gray-300 transition after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:after:translate-x-5">
          </div>
        </label>
      </div>

      <div
        class="{{ $neutral['border'] ?? 'border-gray-200' }} flex items-center justify-between rounded-lg border border-gray-200 p-3">
        <div>
          <p class="text-sm font-medium text-gray-900">{{ tenant_trans('tab_order.text_041') }}</p>
          <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} text-xs">
            {{ tenant_trans('tab_order.text_042') }}
          </p>
        </div>
        <label class="relative inline-flex cursor-pointer items-center">
          <input class="peer sr-only" type="checkbox" x-model="form.hq_delivery_slip">
          <div
            class="peer-checked:{{ $bg['500'] ?? 'bg-indigo-500' }} relative h-6 w-11 rounded-full bg-gray-300 transition after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:after:translate-x-5">
          </div>
        </label>
      </div>

      <!-- 配送サービスの利用 -->
      <div
        class="{{ $neutral['border'] ?? 'border-gray-200' }} flex items-center justify-between rounded-lg border border-gray-200 p-3">
        <div>
          <p class="text-sm font-medium text-gray-900">{{ tenant_trans('tab_order.text_043') }}</p>
          <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} text-xs">
            {{ tenant_trans('tab_order.text_044') }}
          </p>
        </div>
        <label class="relative inline-flex cursor-pointer items-center">
          <input class="peer sr-only" type="checkbox" x-model="form.hq_delivery_service">
          <div
            class="peer-checked:{{ $bg['500'] ?? 'bg-indigo-500' }} relative h-6 w-11 rounded-full bg-gray-300 transition after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:after:translate-x-5">
          </div>
        </label>
      </div>

      <!-- 納品時間の指定 -->
      <div
        class="{{ $neutral['border'] ?? 'border-gray-200' }} flex items-center justify-between rounded-lg border border-gray-200 p-3">
        <div>
          <p class="text-sm font-medium text-gray-900">{{ tenant_trans('tab_order.text_045') }}</p>
          <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} text-xs">
            {{ tenant_trans('tab_order.text_046') }}
          </p>
        </div>
        <label class="relative inline-flex cursor-pointer items-center">
          <input class="peer sr-only" type="checkbox" x-model="form.hq_delivery_time">
          <div
            class="peer-checked:{{ $bg['500'] ?? 'bg-indigo-500' }} relative h-6 w-11 rounded-full bg-gray-300 transition after:absolute after:left-0.5 after:top-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow after:transition peer-checked:after:translate-x-5">
          </div>
        </label>
      </div>
    </div>

    {{-- カート価格ポリシー --}}
    <div class="{{ $neutral['border'] ?? 'border-gray-200' }} rounded-lg border border-gray-200 p-3">
      <p class="text-sm font-medium text-gray-900">カート価格ポリシー</p>
      <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mb-3 text-xs">
        カートに追加した際の価格をどのように扱うかを設定します
      </p>
      <div class="flex flex-col gap-2">
        <label class="flex cursor-pointer items-center gap-2">
          <input class="h-4 w-4" name="order_price_policy" type="radio" value="fixed_at_cart"
            x-model="form.order_price_policy">
          <span class="text-sm">
            <span class="font-medium">カート追加時に価格を固定</span>
            <span class="{{ $neutral['textMuted'] ?? 'text-gray-500' }} ml-1 text-xs">（追加した時点の価格で確定）</span>
          </span>
        </label>
        <label class="flex cursor-pointer items-center gap-2">
          <input class="h-4 w-4" name="order_price_policy" type="radio" value="latest_with_warning"
            x-model="form.order_price_policy">
          <span class="text-sm">
            <span class="font-medium">最新価格を使用（価格変更時に警告）</span>
            <span class="{{ $neutral['textMuted'] ?? 'text-gray-500' }} ml-1 text-xs">（発注時に価格が変わっていた場合、確認を求める）</span>
          </span>
        </label>
      </div>
    </div>

</div>

<!-- Actions -->
<div class="mt-4 flex justify-end">
  <x-back::button :color="true" icon="fas fa-save" loadingText="{{ tenant_trans('tab_order.loading_saving') }}"
    on-click="updateOrderSettings()">{{ tenant_trans('tab_order.update') }}</x-back::button>
</div>
</section>

{{-- =========================
 発注インポート/エクスポートパターン一覧
 ========================== --}}
<section
  class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs rounded-xl border border-gray-200 p-6 transition-shadow hover:shadow-md">
  <header class="mb-5 flex items-center justify-between">
    <div>
      <h2 class="text-xl font-semibold text-gray-900">{{ tenant_trans('tab_order.pattern_management') }}</h2>
      <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-1 text-sm">
        {{ tenant_trans('tab_order.pattern_management_desc') }}
      </p>
    </div>

    <div class="flex items-center gap-2">
      <x-back::button :ghost="true" icon="fas fa-plus"
        on-click="openCreatePattern()">{{ tenant_trans('tab_order.pattern_create_new') }}</x-back::button>
    </div>
  </header>

  {{-- パターン一覧 --}}
  <div class="mb-6 overflow-x-auto">
    <table class="min-w-full text-sm">
      <thead class="bg-gray-50">
        <tr>
          <th class="px-3 py-2 text-left text-xs font-semibold text-gray-700">ID</th>
          <th class="px-3 py-2 text-left text-xs font-semibold text-gray-700">
            {{ tenant_trans('tab_order.pattern_list_name') }}
          </th>
          <th class="px-3 py-2 text-left text-xs font-semibold text-gray-700">
            {{ tenant_trans('tab_order.pattern_list_sheet') }}
          </th>
          <th class="px-3 py-2 text-left text-xs font-semibold text-gray-700">
            {{ tenant_trans('tab_order.pattern_list_start_row') }}
          </th>
          <th class="px-3 py-2 text-left text-xs font-semibold text-gray-700">
            {{ tenant_trans('tab_order.pattern_list_max_cols') }}
          </th>
          <th class="px-3 py-2 text-left text-xs font-semibold text-gray-700">
            {{ tenant_trans('tab_order.pattern_list_sample') }}
          </th>
          <th class="px-3 py-2 text-right text-xs font-semibold text-gray-700">
            {{ tenant_trans('tab_order.pattern_list_action') }}
          </th>
        </tr>
      </thead>
      <tbody class="bg-white">
        <tr x-show="!patternList.length">
          <td class="px-3 py-4 text-center text-xs text-gray-500" colspan="7">
            {{ tenant_trans('tab_order.pattern_list_empty') }}</td>
        </tr>

        <template :key="pattern.pattern_id" x-for="pattern in patternList">
          <tr class="hover:bg-gray-50">
            <td class="px-3 py-2 text-xs" x-text="pattern.pattern_id"></td>
            <td class="px-3 py-2" x-text="pattern.name"></td>
            <td class="px-3 py-2 text-xs" x-text="pattern.sheet"></td>
            <td class="px-3 py-2 text-xs" x-text="pattern.start_row"></td>
            <td class="px-3 py-2 text-xs" x-text="pattern.max_colnumber"></td>
            <td class="px-3 py-2 text-xs">
              <div class="flex items-center gap-2">
                <!-- ファイル名 -->
                <span x-text="pattern.sample_file_name || '—'"></span>

                <!-- ダウンロードボタン（ファイルがあるときだけ表示） -->
                <button @click="downloadSampleFile(pattern)"
                  class="inline-flex items-center rounded-sm border border-gray-300 px-2 py-1 text-[11px] text-gray-700 hover:bg-gray-50"
                  type="button" x-show="pattern.sample_file">
                  <i class="fas fa-download mr-1"></i>
                  DL
                </button>
              </div>
            </td>

            <td class="px-3 py-2 text-right">
              <div class="inline-flex items-center gap-2">
                <x-back::button :ghost="true" icon="fas fa-edit" on-click="openEditPattern(pattern)"
                  size="xs">{{ tenant_trans('tab_order.edit') }}</x-back::button>

                <x-back::button :ghost="true" icon="fas fa-copy" on-click="duplicatePattern(pattern)"
                  size="xs">{{ tenant_trans('tab_order.pattern_duplicate') }}</x-back::button>

                <x-back::button :danger="true" :ghost="true" icon="fas fa-trash"
                  on-click="confirmDeletePattern(pattern)"
                  size="xs">{{ tenant_trans('tab_order.delete') }}</x-back::button>
              </div>
            </td>
          </tr>
        </template>
      </tbody>
    </table>
  </div>
</section>

{{-- =========================
 インポート/エクスポートパターン Add/Edit モーダル
 ========================== --}}
<template x-teleport="body">
  <div @click.self="closePatternModal()" @keydown.escape.window="closePatternModal()"
    aria-labelledby="pattern-modal-title" aria-modal="true"
    class="fixed inset-0 z-[9999] flex items-center justify-center bg-black/40 px-3 pb-8 pt-20 sm:px-6 lg:pl-64 lg:pr-10"
    role="dialog" tabindex="-1" x-cloak x-show="isPatternModalOpen"
    x-transition:enter-end="opacity-100 translate-y-0 translate-x-0"
    x-transition:enter-start="opacity-0 translate-y-2 md:translate-y-0 md:translate-x-4"
    x-transition:enter="duration-200 ease-out"
    x-transition:leave-end="opacity-0 translate-y-2 md:translate-y-0 md:translate-x-4"
    x-transition:leave-start="opacity-100 translate-y-0 translate-x-0" x-transition:leave="duration-150 ease-in"
    x-trap.noscroll="isPatternModalOpen">

    <div
      class="{{ $surface['card'] ?? 'bg-white' }} relative flex max-h-[90vh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl border border-gray-200 shadow-2xl transition-all will-change-transform">
      <div
        class="{{ $neutral['border'] ?? 'border-gray-200' }} flex shrink-0 items-center justify-between border-b bg-white px-5 py-4">
        <div class="flex items-center gap-3">
          <div
            class="{{ $bg['50'] ?? 'bg-emerald-50' }} flex h-10 w-10 shrink-0 items-center justify-center rounded-xl">
            <svg aria-hidden="true" class="{{ $text['600'] ?? 'text-emerald-600' }} h-5 w-5" fill="currentColor"
              viewBox="0 0 24 24">
              <path d="M4 4h7v7H4V4Zm9 0h7v4h-7V4ZM4 13h7v7H4v-7Zm9 5h7v2h-7v-2Zm0-5h7v3h-7v-3Z" />
            </svg>
          </div>
          <div>
            <h2 class="text-base font-semibold text-gray-900" id="pattern-modal-title"
              x-text="patternForm.pattern_id ? '{{ tenant_trans('tab_order.text_074') }}' : '{{ tenant_trans('tab_order.text_073') }}'">
            </h2>
            <p class="{{ $neutral['textMuted'] ?? 'text-gray-500' }} text-xs">
              発注インポート/エクスポートパターンに関する基本情報を入力してください。
            </p>
          </div>
        </div>
        <x-back::button :on-click="'closePatternModal()'" :tone="'neutral'" aria-label="{{ tenant_trans('tab_order.cancel') }}"
          class="{{ $focusRing ?? 'focus-visible:ring-2 focus-visible:ring-offset-2' }} focus:outline-hidden h-9 w-9 shrink-0 rounded-lg p-0"
          type="button">
          <svg aria-hidden="true" class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24">
            <path
              d="M13.41 12l4.3-4.29a1 1 0 1 0-1.42-1.42L12 10.59 7.71 6.29a1 1 0 1 0-1.42 1.42L10.59 12l-4.3 4.29a1 1 0 1 0 1.42 1.42L12 13.41l4.29 4.3a1 1 0 0 0 1.42-1.42Z" />
          </svg>
        </x-back::button>
      </div>

      <div class="min-h-0 flex-1 overflow-y-auto text-sm" style="-webkit-overflow-scrolling: touch;">
        <div class="space-y-5 p-4 lg:p-6">
          {{-- Meta --}}
          <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
              <label class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium">
                {{ tenant_trans('tab_order.pattern_form_id') }}<span class="text-red-500">*</span>
              </label>
              <input
                class="focus:{{ $border['500'] ?? 'focus:border-emerald-500' }} {{ $ring['200'] ?? 'focus:ring-emerald-200' }} shadow-xs focus:outline-hidden block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:ring-2"
                placeholder="{{ tenant_trans('tab_order.text_069') }}" type="text"
                x-model="patternForm.pattern_id" />
              <p class="mt-1 text-xs text-red-600" x-text="patternErrors.pattern_id"></p>
            </div>

            <div>
              <label class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium">
                {{ tenant_trans('tab_order.pattern_form_name') }}<span class="text-red-500">*</span>
              </label>
              <input
                class="focus:{{ $border['500'] ?? 'focus:border-emerald-500' }} {{ $ring['200'] ?? 'focus:ring-emerald-200' }} shadow-xs focus:outline-hidden block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:ring-2"
                placeholder="{{ tenant_trans('tab_order.text_070') }}" type="text" x-model="patternForm.name" />
              <p class="mt-1 text-xs text-red-600" x-text="patternErrors.name"></p>
            </div>

            <div>
              <label class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium">
                {{ tenant_trans('tab_order.pattern_form_sheet') }}
              </label>
              <input
                class="focus:{{ $border['500'] ?? 'focus:border-emerald-500' }} {{ $ring['200'] ?? 'focus:ring-emerald-200' }} shadow-xs focus:outline-hidden block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:ring-2"
                placeholder="{{ tenant_trans('tab_order.text_071') }}" type="text"
                x-model="patternForm.sheet" />
            </div>

            <div class="mt-3">
              <label class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium">
                {{ tenant_trans('tab_order.pattern_form_file') }}
              </label>
              <input @change="patternForm.sample_file = $refs.sampleFile.files[0]" accept=".xlsx,.xls"
                class="mt-1 block w-full text-sm" type="file" x-ref="sampleFile" />
              <p class="mt-1 text-xs text-red-600" x-text="patternErrors.sample_file"></p>
            </div>

            <div class="grid grid-cols-2 gap-2">
              <div>
                <label class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium">
                  {{ tenant_trans('tab_order.pattern_form_start') }}
                </label>
                <input
                  class="focus:{{ $border['500'] ?? 'focus:border-emerald-500' }} {{ $ring['200'] ?? 'focus:ring-emerald-200' }} shadow-xs focus:outline-hidden block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:ring-2"
                  type="number" x-model="patternForm.start_row" />
              </div>
              <div>
                <label class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium">
                  {{ tenant_trans('tab_order.text_029') }}
                </label>
                <input
                  class="focus:{{ $border['500'] ?? 'focus:border-emerald-500' }} {{ $ring['200'] ?? 'focus:ring-emerald-200' }} shadow-xs focus:outline-hidden block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:ring-2"
                  type="number" x-model="patternForm.max_colnumber" />
              </div>
            </div>

            <div>
              <label class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium">
                {{ tenant_trans('tab_order.pattern_form_header') }}
              </label>
              <input
                class="focus:{{ $border['500'] ?? 'focus:border-emerald-500' }} {{ $ring['200'] ?? 'focus:ring-emerald-200' }} shadow-xs focus:outline-hidden block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:ring-2"
                placeholder="{{ tenant_trans('tab_order.text_072') }}" type="text"
                x-model="patternForm.header_rows" />
            </div>
          </div>

          {{-- Column builder --}}
          <div class="mt-6 grid grid-cols-3 gap-6">
            <div class="col-span-1">
              <h4 class="mb-2 text-sm font-semibold text-gray-900">{{ tenant_trans('tab_order.add_order_col') }}</h4>
              <div class="flex max-h-96 flex-col gap-2 overflow-y-auto pr-2 text-xs">
                <button @click="addAllOrderCols()"
                  class="w-full rounded-md border border-dashed border-emerald-400 px-3 py-2 text-left hover:bg-emerald-50"
                  type="button">
                  <i class="fas fa-magic mr-2"></i>{{ tenant_trans('lang.add_all_columns') }}</button>

                <div class="my-2 border-t border-dashed border-gray-300"></div>

                {{-- Order::allTableList() からボタン生成 --}}
                @foreach (\App\Models\Tenant\Back\Order::allTableList() ?? [] as $index => $item)
                  <button @click="addOrderColumn('{{ $item['field'] ?? '' }}', '{{ $item['label'] ?? '' }}')"
                    class="w-full rounded-md border border-dashed border-gray-300 px-3 py-2 text-left hover:bg-gray-50"
                    type="button">
                    <i class="fas fa-plus mr-2"></i>{{ $item['label'] ?? '' }} <span
                      class="ml-1 text-[10px] text-gray-400">({{ $item['field'] ?? '' }})</span>
                  </button>
                @endforeach
              </div>
            </div>

            <div class="col-span-2">
              <h4 class="mb-2 text-sm font-semibold text-gray-900">{{ tenant_trans('tab_order.selected_cols') }}</h4>
              <div class="max-h-[70vh] overflow-y-auto rounded-md border border-gray-200 bg-white">
                <table class="min-w-full table-fixed text-xs">
                  <thead class="bg-gray-50 text-[11px]">
                    <tr>
                      <th class="w-10 px-2 py-1 text-left">#</th>
                      <th class="px-2 py-1 text-left">Internal Name</th>
                      <th class="px-2 py-1 text-left">Header Name</th>
                      <th class="w-16 px-2 py-1 text-right">Remove</th>
                    </tr>
                  </thead>
                  <tbody>
                    <template x-if="!(patternForm && Array.isArray(patternForm.cols) && patternForm.cols.length)">
                      <tr>
                        <td class="px-2 py-4 text-center text-gray-400" colspan="4">
                          {{ tenant_trans('tab_order.no_cols_selected') }}
                        </td>
                      </tr>
                    </template>

                    <template :key="col.uid"
                      x-for="(col, idx) in (patternForm && Array.isArray(patternForm.cols) ? patternForm.cols : [])">
                      <tr @dragend="patternDragEnd()" @dragover.prevent="patternDragOver(idx)"
                        @dragstart="patternDragStart($event, idx)" class="border-t border-gray-100 hover:bg-gray-50"
                        draggable="true">
                        <td class="px-2 py-1 align-top text-gray-500">
                          <span class="cursor-move"><i class="fas fa-grip-vertical"></i></span>
                          <span class="ml-1" x-text="idx + 1"></span>
                        </td>

                        <td class="px-2 py-1 align-top">
                          <input
                            class="focus:{{ $border['500'] ?? 'focus:border-emerald-500' }} {{ $ring['200'] ?? 'focus:ring-emerald-200' }} focus:outline-hidden w-full rounded-sm border border-gray-200 px-1 py-0.5 focus:ring-1"
                            readonly type="text" x-model="col.name">
                        </td>

                        <td class="px-2 py-1 align-top">
                          <input
                            class="focus:{{ $border['500'] ?? 'focus:border-emerald-500' }} {{ $ring['200'] ?? 'focus:ring-emerald-200' }} focus:outline-hidden w-full rounded-sm border border-gray-200 px-1 py-0.5 focus:ring-1"
                            type="text" x-model="col.jp_name">
                        </td>

                        <td class="px-2 py-1 text-right align-top">
                          <button @click="removePatternCol(idx)" class="text-xs text-red-500 hover:text-red-700"
                            type="button">
                            <i class="fas fa-trash"></i>
                          </button>
                        </td>
                      </tr>
                    </template>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
          {{-- errors --}}
          <template x-if="Object.keys(patternErrors).length">
            <div class="mt-4 rounded-sm border border-red-200 bg-red-50 p-3 text-xs text-red-700">
              <ul class="list-inside list-disc space-y-1">
                <template :key="key" x-for="(msg, key) in patternErrors">
                  <li x-text="msg"></li>
                </template>
              </ul>
            </div>
          </template>
        </div>
      </div>

      <div
        class="{{ $neutral['border'] ?? 'border-gray-200' }} flex shrink-0 items-center justify-end gap-3 border-t bg-white px-5 py-4">
        <x-back::button :on-click="'closePatternModal()'" :tone="'neutral'"
          class="{{ $focusRing ?? 'focus-visible:ring-2 focus-visible:ring-offset-2' }} focus:outline-hidden"
          type="button">{{ tenant_trans('tab_order.cancel') }}</x-back::button>
        <x-back::button :color="true" :loading="'isPatternSaving'"
          loadingText="{{ tenant_trans('tab_order.loading_saving') }}"
          on-click="saveNewPattern()">{{ tenant_trans('tab_order.save') }}</x-back::button>
      </div>
    </div>
  </div>
</template>

{{-- =========================
 4) 使用するパターンの選択（エキスパートパターン）
 ========================== --}}
<section
  class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs mt-8 rounded-xl border border-gray-200 p-6 transition-shadow hover:shadow-md">
  <header class="mb-5">
    <h2 class="text-xl font-semibold text-gray-900">{{ tenant_trans('tab_order.text_079') }}</h2>
    <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-1 text-sm">{{ tenant_trans('tab_order.text_080') }}
    </p>
  </header>

  <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
    <div class="flex flex-col">
      <label class="mb-1 text-sm font-medium text-gray-700">{{ tenant_trans('tab_order.text_081') }}</label>
      <select
        class="{{ $focusRing200 ?? 'focus:ring-indigo-200' }} {{ $focusBorder500 ?? 'focus:border-indigo-500' }} focus:outline-hidden w-full rounded-sm border border-gray-200 px-3 py-2 text-sm focus:ring-2"
        x-model="form.expert_pattern_name">
        <option value="">{{ tenant_trans('tab_order.text_082') }}</option>
        <template :key="t.pattern_id" x-for="t in patternList">
          <option :value="t.pattern_id" x-text="t.name"></option>
        </template>
      </select>
      <template x-if="formErrors.expert_pattern_name">
        <p class="mt-1 text-xs text-red-600" x-text="formErrors.expert_pattern_name"></p>
      </template>
    </div>
  </div>

  <div class="mt-4 flex justify-end">
    <x-back::button :color="true" icon="fas fa-save"
      loadingText="{{ tenant_trans('tab_order.loading_saving') }}"
      on-click="updateExpertPattern()">{{ tenant_trans('tab_order.update') }}</x-back::button>
  </div>
</section>
</div>
