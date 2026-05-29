<!-- Tab: Home 項目定義 (refined) -->
<div class="space-y-8" data-tab="homes" x-cloak x-show="currentTab === 'homes'">

  <!-- CARD: TopページWidget定義 -->
  <section
    class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs rounded-xl border border-gray-200 p-6 transition-shadow hover:shadow-md">
    <header class="mb-5 flex items-center justify-between">
      <div class="flex items-center gap-3">
        <div class="grid h-10 w-10 place-items-center rounded-xl bg-indigo-50 text-indigo-600">
          <i>
            <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
              <path
                d="M10.707 1.293a1 1 0 00-1.414 0L2 8.586V18a2 2 0 002 2h4v-6h4v6h4a2 2 0 002-2V8.586l-8.293-7.293z" />
            </svg>

          </i>
        </div>
        <div>
          <h2 class="text-xl font-semibold text-gray-900">{{ tenant_trans('home.text_018') }}</h2>
          <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-1 text-sm">{{ tenant_trans('home.text_019') }}</p>

        </div>
      </div>
    </header>
    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
      <div class="flex flex-col">
        <x-back::select-multi-sortable error="formErrors.home_widget_list" label="{{ tenant_trans('home.text_025') }}"
          model="form.home_widget_list" optionsVariable="orderWidgetList" prob="5" />

        <p class="{{ $neutral['textMuted'] ?? 'text-gray-500' }} mt-1 text-xs">{{ tenant_trans('home.text_020') }}</p>
      </div>
    </div>

    <div class="mt-4 flex justify-end">
      <x-back::button :color="true" icon="fas fa-save" loadingText="保存中…"
        on-click="updateWidget('HOME')">{{ tenant_trans('home.update') }}</x-back::button>
    </div>
  </section>

  <!-- CARD: TopページCharts定義 -->
  <section
    class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs rounded-xl border border-gray-200 p-6 transition-shadow hover:shadow-md">
    <header class="mb-5 flex items-center justify-between">
      <div class="flex items-center gap-3">
        <div class="grid h-10 w-10 place-items-center rounded-xl bg-indigo-50 text-indigo-600">
          <i>
            <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
              <path
                d="M10.707 1.293a1 1 0 00-1.414 0L2 8.586V18a2 2 0 002 2h4v-6h4v6h4a2 2 0 002-2V8.586l-8.293-7.293z" />
            </svg>

          </i>
        </div>
        <div>
          <h2 class="text-xl font-semibold text-gray-900">{{ tenant_trans('home.text_022') }}</h2>
          <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-1 text-sm">{{ tenant_trans('home.text_023') }}
          </p>
        </div>
      </div>

      <div class="flex items-center gap-2">
        <x-back::button :ghost="true" data-queue-logs-export icon="fas fa-file-export">CSV</x-back::button>
      </div>
    </header>

    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
      <div class="flex flex-col">
        <x-back::select-multi-sortable error="formErrors.home_chart_list" label="{{ tenant_trans('home.text_026') }}"
          model="form.home_chart_list" optionsVariable="metrics" prob="5" />

        <p class="{{ $neutral['textMuted'] ?? 'text-gray-500' }} mt-1 text-xs">{{ tenant_trans('home.text_024') }}</p>
      </div>
    </div>

    <div class="mt-4 flex justify-end">
      <x-back::button :color="true" icon="fas fa-save" loadingText="保存中…"
        on-click="updateChart()">{{ tenant_trans('home.update') }}</x-back::button>
    </div>
  </section>

</div>
