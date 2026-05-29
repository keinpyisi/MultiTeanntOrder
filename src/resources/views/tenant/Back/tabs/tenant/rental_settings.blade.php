<div data-tab="rental_settings" x-cloak x-show="currentTab === 'rental_settings'">
  <div
    class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs space-y-8 rounded-xl border border-gray-200 p-6">
    <header class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
      <div class="flex items-start gap-3">
        <div class="grid h-10 w-10 place-items-center rounded-xl bg-indigo-50 text-indigo-600">
          <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" stroke-linecap="round" stroke-linejoin="round"
              stroke-width="2" />
          </svg>
        </div>
        <div>
          <h2 class="text-xl font-semibold text-gray-900">
            {{ tenant_trans('tab_rental_settings.title') }}
          </h2>
          <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-1 text-sm">
            {{ tenant_trans('tab_rental_settings.desc') }}
          </p>
        </div>
      </div>
    </header>

    <form @submit.prevent="rentalSettings.saveRentalSettings()" class="space-y-6" x-data="rentalSettings"
      x-init="translations = {{ json_encode(tenant_trans('tab_rental_settings')) }}">
      <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
        <!-- Enable Rental System -->
        {{-- <div class="col-span-1 md:col-span-2">
 <label class="flex items-center gap-3">
 <input class="h-4 w-4 rounded-sm border-gray-300 text-indigo-600 focus:ring-indigo-500" type="checkbox"
 x-model="settings.enable_rental_system">
 <span
 class="text-sm font-medium text-gray-700">{{ tenant_trans('tab_rental_settings.enable_system') }}</span>
 </label>
 </div> --}}

        <!-- Default Rental Lead Time -->
        {{-- <div>
 <label
 class="mb-1 block text-sm font-medium text-gray-700">{{ tenant_trans('tab_rental_settings.lead_time_default') }}</label>
 <x-back::input min="0" step="1" type="number"
 x-model.number="settings.rental_lead_time_default" />
 <p class="text-muted mt-1 text-xs text-gray-500">
 {{ tenant_trans('tab_rental_settings.lead_time_default_help') }}</p>
 </div> --}}

        <!-- Rental Lead Time Buffer -->
        {{-- <div>
 <label
 class="mb-1 block text-sm font-medium text-gray-700">{{ tenant_trans('tab_rental_settings.lead_time_buffer') }}</label>
 <x-back::input min="0" step="1" type="number"
 x-model.number="settings.rental_lead_time_buffer" />
 <p class="text-muted mt-1 text-xs text-gray-500">
 {{ tenant_trans('tab_rental_settings.lead_time_buffer_help') }}</p>
 </div> --}}

        <!-- Rental Delivery Days -->
        {{-- <div class="col-span-1 md:col-span-2">
 <label
 class="mb-1 block text-sm font-medium text-gray-700">{{ tenant_trans('tab_rental_settings.delivery_days') }}</label>
 <div class="flex flex-wrap gap-4">
 <template
 @php $days = tenant_trans('tab_rental_settings.delivery_days_list'); @endphp
 x-for="(day, index) in {{ is_array($days) ? json_encode($days) : json_encode(['Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday']) }}">
 <label class="flex items-center gap-2">
 <input :value="index"
 class="h-4 w-4 rounded-sm border-gray-300 text-indigo-600 focus:ring-indigo-500" type="checkbox"
 x-model="settings.rental_delivery_days">
 <span class="text-sm text-gray-600" x-text="day"></span>
 </label>
 </template>
 </div>
 </div> --}}

        <!-- HQ Order Allowed Weekdays -->
        <div class="col-span-1 md:col-span-2">
          <label
            class="mb-1 block text-sm font-medium text-gray-700">{{ tenant_trans('tab_rental_settings.hq_order_weekdays_label') }}</label>
          <div class="flex flex-wrap gap-4">
            <template @php $days = tenant_trans('tab_rental_settings.delivery_days_list'); @endphp
              x-for="(day, index) in {{ is_array($days) ? json_encode($days) : json_encode([__('create.sunday'), __('create.monday'), __('create.tuesday'), __('create.wednesday'), __('create.thursday'), __('create.friday'), __('create.saturday')]) }}">
              <label class="flex items-center gap-2">
                <input :value="index"
                  class="h-4 w-4 rounded-sm border-gray-300 text-indigo-600 focus:ring-indigo-500" type="checkbox"
                  x-model="settings.rental_hq_order_weekdays">
                <span class="text-sm text-gray-600" x-text="day"></span>
              </label>
            </template>
          </div>
          <p class="text-muted mt-1 text-xs text-gray-500">
            {{ tenant_trans('tab_rental_settings.hq_order_weekdays_help') }}</p>
        </div>

        <!-- Lead Time Rules -->
        <div class="col-span-1 mt-4 border-t pt-6 md:col-span-2">
          <div class="mb-4 flex items-center justify-between">
            <h3 class="text-lg font-medium text-gray-900">{{ tenant_trans('tab_rental_settings.lead_time_rules') }}
            </h3>
            <button @click="rentalSettings.addRule()"
              class="shadow-xs focus:outline-hidden inline-flex items-center rounded-full border border-transparent bg-indigo-600 px-3 py-1.5 text-xs font-medium text-white hover:bg-indigo-700 focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2"
              type="button">
              <i class="fas fa-plus mr-1"></i> {{ tenant_trans('tab_rental_settings.add_rule') }}
            </button>
          </div>

          <div class="space-y-6">
            <template :key="ruleIndex" x-for="(rule, ruleIndex) in settings.lead_time_rules">
              <div class="space-y-4 rounded-lg border border-gray-200 bg-gray-50 p-4">
                <div class="flex items-start justify-between">
                  <div class="max-w-md flex-1">
                    <label
                      class="mb-1 block text-xs font-medium uppercase tracking-wider text-gray-500">{{ tenant_trans('tab_rental_settings.rule_name') }}</label>
                    <div class="flex items-center gap-4">
                      <div class="flex-1">
                        <x-back::input placeholder="{{ tenant_trans('tab_rental_settings.rule_placeholder') }}"
                          type="text" x-model="rule.name" />
                      </div>
                      {{-- <div class="flex items-center gap-2">
 <label class="flex cursor-pointer items-center gap-2">
 <input :value="rule.name"
 class="h-4 w-4 border-gray-300 text-indigo-600 focus:ring-indigo-500" name="default_rule"
 type="radio" x-model="settings.default_lead_time_rule">
 <span
 :class="settings.default_lead_time_rule === rule.name ? 'font-bold text-indigo-600' : ''"
 class="text-xs text-gray-600">
 {{ tenant_trans('tab_rental_settings.set_default') }}
 </span>
 </label>
 </div> --}}
                      <button @click="rentalSettings.removeRule(ruleIndex)"
                        class="px-2 py-1 text-red-400 hover:text-red-600" type="button">
                        <i class="fas fa-trash"></i>
                      </button>
                    </div>
                  </div>
                  <template x-if="settings.default_lead_time_rule === rule.name && rule.name">
                    <span
                      class="inline-flex items-center rounded-full bg-indigo-100 px-2.5 py-0.5 text-xs font-medium text-indigo-800">
                      <i class="fas fa-check-circle mr-1"></i> {{ tenant_trans('tab_rental_settings.is_default') }}
                    </span>
                  </template>
                </div>

                <div class="space-y-3">
                  <h4 class="text-xs font-semibold uppercase tracking-tight text-gray-400">
                    {{ tenant_trans('tab_rental_settings.qty_ranges') }}</h4>
                  <div class="mb-2 grid grid-cols-12 items-end gap-4">
                    <div class="col-span-3 px-1 text-xs text-gray-500">
                      {{ tenant_trans('tab_rental_settings.min_qty') }}</div>
                    <div class="col-span-3 px-1 text-xs text-gray-500">
                      {{ tenant_trans('tab_rental_settings.max_qty') }}</div>
                    <div class="col-span-4 px-1 text-xs text-gray-500">
                      {{ tenant_trans('tab_rental_settings.lead_time') }}</div>
                    <div class="col-span-2"></div>
                  </div>

                  <template :key="rangeIndex" x-for="(range, rangeIndex) in rule.ranges">
                    <div class="grid grid-cols-12 items-center gap-4">
                      <div class="col-span-3">
                        <x-back::input min="0" step="1" type="number" x-model.number="range.min" />
                      </div>
                      <div class="col-span-3">
                        <x-back::input min="0" placeholder="∞" step="1" type="number"
                          x-model.number="range.max" />
                      </div>
                      <div class="col-span-4">
                        <x-back::input min="0" step="1" type="number" x-model.number="range.days" />
                      </div>
                      <div class="col-span-2 flex justify-end">
                        <button @click="rentalSettings.removeRange(ruleIndex, rangeIndex)"
                          class="text-gray-400 hover:text-red-600" type="button">
                          <span class="mr-1 text-xs">{{ tenant_trans('tab_rental_settings.remove_range') }}</span>
                        </button>
                      </div>
                    </div>
                  </template>

                  <div class="pt-2">
                    <button @click="rentalSettings.addRange(ruleIndex)"
                      class="text-xs font-medium text-indigo-600 hover:text-indigo-900" type="button">
                      <i class="fas fa-plus-circle mr-1"></i> {{ tenant_trans('tab_rental_settings.add_range') }}
                    </button>
                  </div>
                </div>
              </div>
            </template>
          </div>
        </div>
      </div>

      <div class="flex justify-end pt-4">
        <x-back::button :color="true" icon="fas fa-save" loadingText="Saving..."
          x-on:click="rentalSettings.saveRentalSettings()">
          {{ tenant_trans('lang.update') }}
        </x-back::button>
      </div>
    </form>
  </div>
</div>
