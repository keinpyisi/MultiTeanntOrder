{{-- Uses theme_vars.php + x-back:: components: $neutral, $surface, $bg, $text, $focusRing200, $focusBorder500, $rounded, etc. --}}
<!-- Tab: Cities 項目定義 (refined) -->
<div class="space-y-8" data-tab="cities" x-cloak x-show="currentTab === 'cities'">
  <header class="mb-5 flex items-center justify-between">
    <div class="flex items-center gap-3">
      <div class="grid h-10 w-10 place-items-center rounded-xl bg-indigo-50 text-indigo-600">
        <i>
          <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
            <path d="M3 13h6V3h6v10h6v8H3v-8z" />
          </svg>

        </i>
      </div>
      <div>
        <h2 class="text-xl font-semibold text-gray-900">{{ tenant_trans('city.text_001') }}</h2>
        <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-1 text-sm">{{ tenant_trans('city.text_002') }}</p>
      </div>
    </div>
  </header>

  <!-- CARD: 新規追加 -->
  <section
    class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs rounded-xl border border-gray-200 p-6 transition-shadow hover:shadow-md">
    <h3 class="mb-4 text-base font-semibold text-gray-900">{{ tenant_trans('lang.new_registration') }}</h3>

    <div class="grid grid-cols-1 gap-4 md:grid-cols-5">
      <!-- City name -->
      <div class="md:col-span-3">
        <label class="mb-1 block text-sm font-medium text-gray-700"
          for="newCityName">{{ tenant_trans('city.text_003') }}</label>

        <x-back::input id="newCityName" placeholder="{{ tenant_trans('lang.new_registration') }}"
          x-model="newCityName" />
      </div>

      <!-- Prefecture -->
      <div class="md:col-span-2">
        <label class="mb-1 block text-sm font-medium text-gray-700" for="newCityPref">
          {{ tenant_trans('lang.prefecture') ?? '都道府県' }}
        </label>

        <x-back::select id="newCityPref" x-model.number="newCityPrefId">
          <option disabled value="">{{ tenant_trans('lang.select') }}</option>
          <template :key="pref.prefecture_id" x-for="pref in availablePrefectures">
            <option :value="pref.prefecture_id" x-text="pref.prefecture_name"></option>
          </template>
        </x-back::select>
      </div>
    </div>

    <div class="mt-4 flex justify-end">
      <x-back::button :color="true" icon="fas fa-plus" loadingText="{{ tenant_trans('lang.adding') }}"
        on-click="addCity()">
        {{ tenant_trans('lang.add') }}
      </x-back::button>
    </div>
  </section>

  <!-- CARD: 一覧／編集 -->
  <section
    class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs rounded-xl border border-gray-200 p-6 transition-shadow hover:shadow-md">
    <h3 class="mb-4 text-base font-semibold text-gray-900">{{ tenant_trans('lang.edit') ?? '一覧／編集' }}</h3>

    <div class="{{ $neutral['border'] ?? 'border-gray-200' }} rounded-lg border">
      <!-- Sticky header -->
      <div
        class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['panel'] ?? 'bg-white/90' }} {{ $neutral['textMuted'] ?? 'text-gray-500' }} sticky top-0 z-[1] grid grid-cols-12 gap-2 border-b px-4 py-2 text-xs font-medium">
        <div class="col-span-2">ID</div>
        <div class="col-span-5">{{ tenant_trans('city.text_004') }}</div>
        <div class="col-span-3">{{ tenant_trans('city.text_005') }}</div>
        <div class="col-span-2 text-right md:text-center">{{ tenant_trans('city.text_006') }}</div>
      </div>

      <!-- Scroll body -->
      <div class="max-h-96 space-y-2 overflow-y-auto p-4">
        <template :key="city.city_id" x-for="city in availableCities">
          <div
            class="hover:{{ $surface['hover'] ?? 'bg-gray-50' }} grid grid-cols-12 items-center gap-2 rounded-lg p-2">
            <!-- ID -->
            <span class="col-span-2 text-sm font-medium text-gray-700">
              <span class="{{ $surface['bgMuted'] ?? 'bg-gray-100' }} rounded-sm px-2 py-0.5"
                x-text="city.city_id"></span>
            </span>

            <!-- City name -->
            <div class="col-span-5">
              <x-back::input type="text" x-model="city.city_name" />
            </div>

            <!-- Prefecture select (explicit :selected so value shows on load) -->
            <div class="col-span-3">
              <x-back::select x-model="city.prefecture_prefecture_id">
                <option value="">{{ tenant_trans('lang.select') }}</option>
                <template :key="pref.prefecture_id" x-for="pref in availablePrefectures">
                  <option :selected="String(city.prefecture_prefecture_id) === String(pref.prefecture_id)"
                    :value="String(pref.prefecture_id)" x-text="pref.prefecture_name"></option>
                </template>
              </x-back::select>

            </div>

            <!-- Save -->
            <div class="col-span-2 flex items-center justify-end md:justify-center">
              <x-back::button :color="true" icon="fas fa-save" loadingText="{{ tenant_trans('lang.saving') }}"
                on-click="updateCity(city)">
                {{ tenant_trans('lang.save') }}
              </x-back::button>
            </div>
          </div>
        </template>

        <!-- Empty state -->
        <template x-if="!availableCities || availableCities.length === 0">
          <p class="{{ $neutral['textMuted'] ?? 'text-gray-500' }} px-2 py-4 text-sm">
            {{ tenant_trans('city.text_007') }}</p>
        </template>
      </div>
    </div>

    <!-- Footer actions -->
    {{-- <div class="mt-4 flex justify-end">
 <x-back::button :color="true" loadingText="{{ tenant_trans('lang.updating_all') }}"
 on-click="updateAllCities()">
 {{ tenant_trans('lang.update_all') }}
 </x-back::button>
 </div> --}}
  </section>
</div>
