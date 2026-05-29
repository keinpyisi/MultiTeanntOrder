@php
  $focusRing = $theme['focus_ring'] ?? 'focus-visible:ring-2 focus-visible:ring-offset-2';
@endphp
<template x-teleport="body">
  {{-- Add Posting Area Modal (themed + components, with Prefecture→City filtering) --}}
  <div aria-labelledby="posting-area-add-title" aria-modal="true"
    class="fixed inset-0 z-[12200] flex items-center justify-center bg-black/60 backdrop-blur-[2px]" role="dialog"
    x-cloak x-on:keydown.escape.window="isAddDialogOpen = false" x-show="isAddDialogOpen"
    x-transition:enter-end="opacity-100" x-transition:enter-start="opacity-0" x-transition:enter="duration-200 ease-out"
    x-transition:leave-end="opacity-0" x-transition:leave-start="opacity-100" x-transition:leave="duration-150 ease-in">
    <!-- Panel -->
    <div @click.outside="isAddDialogOpen = false" @click.stop
      class="{{ $surface['card'] ?? 'bg-white' }} max-h-[90vh] w-full max-w-md origin-center overflow-y-auto rounded-xl p-0 shadow-2xl ring-1 ring-black/5 transition-all will-change-transform motion-reduce:transform-none motion-reduce:transition-none"
      x-data="{
          // ===== Provided by parent =====
          // availablePrefectures, availableCities, form, formErrors, addPostingArea
      
          // ===== State flags =====
          prefectureDirty: false, // becomes true only after user changes prefecture
          citiesReady: false, // becomes true when availableCities is loaded
      
          // ===== Helpers =====
          toNum(v) { if (v === '' || v == null) return null; const n = Number(v); return Number.isFinite(n) ? n : null; },
      
          // Computed: City list filtered by selected prefecture
          get filteredCities() {
              const pid = this.toNum(this.form?.prefecture_id);
              if (pid == null) return this.availableCities || [];
              return (this.availableCities || []).filter(
                  c => this.toNum(c.prefecture_prefecture_id) === pid
              );
          },
      
          // Clear city only if it doesn't belong to selected prefecture
          reconcileCityWithPrefecture() {
              if (!this.citiesReady) return;
              const cid = this.toNum(this.form.city_id);
              const list = this.filteredCities || [];
              const ok = list.some(c => this.toNum(c.city_id) === cid);
              if (!ok) this.form.city_id = list.length ? this.toNum(list[0].city_id) : '';
          },
      }"
      x-effect="
 // ① prefecture_name 同期
 (() => {
 const pid = toNum(form.prefecture_id);
 const pref = (availablePrefectures || []).find(p => toNum(p.prefecture_id) === pid);
 form.prefecture_name = pref ? pref.prefecture_name : '';
 })();

 // ② city_name 同期
 (() => {
 const cid = toNum(form.city_id);
 const city = (availableCities || []).find(c => toNum(c.city_id) === cid);
 form.city_name = city ? city.city_name : '';
 })();

 // ③ Prefecture変更時のクリアは「ユーザーが変えた」かつ「citiesReady」のときだけ
 (() => {
 if (!prefectureDirty || !citiesReady) return;
 const cid = toNum(form.city_id);
 const ok = (filteredCities || []).some(c => toNum(c.city_id) === cid);
 if (!ok) form.city_id = '';
 })();
 "
      x-init="// Mark citiesReady once cities arrive (runs immediately too)
      $watch('availableCities', () => { citiesReady = Array.isArray(availableCities); });
      // If availableCities is already present at init:
      citiesReady = Array.isArray(availableCities);" x-transition:enter-end="opacity-100 scale-100 translate-y-0"
      x-transition:enter-start="opacity-0 scale-75 translate-y-1"
      x-transition:enter="duration-300 ease-[cubic-bezier(0.175,0.885,0.32,1.275)]"
      x-transition:leave-end="opacity-0 scale-90 translate-y-1"
      x-transition:leave-start="opacity-100 scale-100 translate-y-0" x-transition:leave="duration-200 ease-in">
      <!-- Header -->
      <div class="{{ $neutral['border'] ?? 'border-gray-100' }} flex items-start justify-between border-b px-6 py-5">
        <div class="flex items-start gap-3">
          <div
            class="{{ $bg['50'] ?? 'bg-indigo-50' }} {{ $ring['100'] ?? 'ring-indigo-100' }} mt-0.5 rounded-lg p-2 ring-1">
            <svg aria-hidden="true" class="{{ $text['600'] ?? 'text-indigo-600' }} h-5 w-5" fill="currentColor"
              viewBox="0 0 24 24">
              <path
                d="M12 2a7 7 0 0 0-7 7c0 5.25 7 13 7 13s7-7.75 7-13a7 7 0 0 0-7-7Zm0 9.5A2.5 2.5 0 1 1 14.5 9 2.5 2.5 0 0 1 12 11.5Z" />
            </svg>
          </div>
          <div>
            <h3 class="text-lg font-semibold" id="posting-area-add-title">{{ tenant_trans('create.text_187') }}</h3>
            <p class="{{ $neutral['textMuted'] ?? 'text-gray-500' }} mt-1 text-sm">
              <span class="text-red-600">*</span>{{ tenant_trans('create.text_188') }}
            </p>
          </div>
        </div>

        <x-back::button :on-click="'isAddDialogOpen = false'" :tone="'neutral'" aria-label="{{ tenant_trans('create.close') }}"
          class="{{ $focusRing }} focus:outline-hidden" type="button">
          <svg aria-hidden="true" class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
            <path
              d="M13.41 12 19 6.41A1 1 0 0 0 17.59 5L12 10.59 6.41 5A1 1 0 0 0 5 6.41L10.59 12 5 17.59A1 1 0 0 0 6.41 19L12 13.41 17.59 19A1 1 0 0 0 19 17.59Z" />
          </svg>
        </x-back::button>
      </div>

      <!-- Body -->
      <div class="px-6 py-5">
        <form @submit.prevent="addPostingArea" class="space-y-6">
          <input type="hidden" x-model="form.posting_area_id" />

          <!-- Area Name (required) -->
          <div>
            <label class="mb-1.5 block text-sm font-medium" for="area_name">{{ tenant_trans('create.text_189') }}<span
                class="text-red-600">*</span>
            </label>
            <div class="relative">
              <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                <svg aria-hidden="true" class="{{ $neutral['iconMuted'] ?? 'text-gray-400' }} h-4 w-4"
                  fill="currentColor" viewBox="0 0 24 24">
                  <path d="M20.59 13.41 12 22l-9-9V4h9l8.59 8.59a2 2 0 0 1 0 2.82Z" />
                </svg>
              </span>
              <x-back::input aria-describedby="area-name-error" aria-required="true" autocomplete="off"
                class="placeholder:{{ $neutral['textSubtle'] ?? 'text-gray-400' }} focus:{{ $border['500'] ?? 'focus:border-indigo-500' }} focus:{{ $ring['200'] ?? 'focus:ring-indigo-200' }} pl-9"
                id="area_name" placeholder="{{ tenant_trans('create.text_199') }}"
                x-bind:aria-invalid="!!formErrors.area_name"
                x-bind:class="formErrors.area_name ? 'border-red-500 focus:border-red-500 focus:ring-red-200 ring-1 ring-red-400' : ''"
                x-model="form.area_name" />
            </div>
            <p class="mt-1 text-sm text-red-500" id="area-name-error" x-show="formErrors.area_name"
              x-text="formErrors.area_name"></p>
            <p class="{{ $neutral['textSubtle'] ?? 'text-gray-400' }} mt-1 text-xs">
              {{ tenant_trans('create.text_190') }}</p>
          </div>

          <!-- Prefecture (optional) -->
          <div>
            <label class="mb-1.5 block text-sm font-medium"
              for="prefecture_id">{{ tenant_trans('create.text_191') }}</label>
            <div class="relative">
              <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                <svg aria-hidden="true" class="{{ $neutral['iconMuted'] ?? 'text-gray-400' }} h-4 w-4"
                  fill="currentColor" viewBox="0 0 24 24">
                  <path d="M15 3 9 5 3 3v14l6 2 6-2 6 2V5Z" />
                </svg>
              </span>
              <select @change="prefectureDirty = true; reconcileCityWithPrefecture()"
                class="{{ $focusBorder500 ?? '' }} {{ $focusRing200 ?? '' }} w-full rounded-md border border-gray-200 bg-white px-3 py-2 pl-9 text-sm"
                id="prefecture_id"
                x-bind:class="formErrors.prefecture_id ?
                    'border-red-500 focus:border-red-500 focus:ring-red-200 ring-1 ring-red-400' :
                    'border-gray-300'"
                x-model.number="form.prefecture_id">
                <option disabled value="" x-bind:selected="form.prefecture_id == null">
                  {{ tenant_trans('create.text_192') }}</option>
                <template :key="pref.prefecture_id" x-for="pref in availablePrefectures">
                  <option :value="+pref.prefecture_id" x-text="pref.prefecture_name"></option>
                </template>
              </select>
            </div>
            <p class="mt-1 text-sm text-red-500" x-show="formErrors.prefecture_id" x-text="formErrors.prefecture_id">
            </p>
          </div>

          <!-- City (optional, filtered by Prefecture) -->
          <div>
            <label class="mb-1.5 block text-sm font-medium"
              for="city_id">{{ tenant_trans('create.text_193') }}</label>
            <div class="relative">
              <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                <svg aria-hidden="true" class="{{ $neutral['iconMuted'] ?? 'text-gray-400' }} h-4 w-4"
                  fill="currentColor" viewBox="0 0 24 24">
                  <path d="M4 3h8v6h8v12H4zM6 9h4v2H6zm0 4h4v2H6z" />
                </svg>
              </span>
              <select
                class="{{ $focusBorder500 ?? '' }} {{ $focusRing200 ?? '' }} w-full rounded-md border border-gray-200 bg-white px-3 py-2 pl-9 text-sm"
                id="city_id"
                x-bind:class="formErrors.city_id ? 'border-red-500 focus:border-red-500 focus:ring-red-200 ring-1 ring-red-400' :
                    'border-gray-300'"
                x-model.number="form.city_id">
                <option disabled value="" x-bind:selected="form.city_id == null">
                  {{ tenant_trans('create.text_194') }}</option>
                <template :key="city.city_id" x-for="city in filteredCities">
                  <option :value="+city.city_id" x-text="city.city_name"></option>
                </template>
              </select>
            </div>
            <p class="mt-1 text-sm text-red-500" x-show="formErrors.city_id" x-text="formErrors.city_id"></p>
          </div>

          <!-- Household Count (required) -->
          <div>
            <label class="mb-1.5 block text-sm font-medium"
              for="household_count">{{ tenant_trans('create.text_195') }}<span class="text-red-600">*</span>
            </label>
            <div class="relative">
              <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                <svg aria-hidden="true" class="{{ $neutral['iconMuted'] ?? 'text-gray-400' }} h-4 w-4"
                  fill="currentColor" viewBox="0 0 24 24">
                  <path d="M12 3 2 12h3v8h6v-5h2v5h6v-8h3z" />
                </svg>
              </span>
              <x-back::input aria-describedby="household-error" aria-required="true" autocomplete="off"
                class="placeholder:{{ $neutral['textSubtle'] ?? 'text-gray-400' }} focus:{{ $border['500'] ?? 'focus:border-indigo-500' }} focus:{{ $ring['200'] ?? 'focus:ring-indigo-200' }} pl-9"
                id="household_count" inputmode="numeric" min="0"
                placeholder="{{ tenant_trans('create.text_200') }}" step="1" type="number"
                x-bind:aria-invalid="!!formErrors.household_count"
                x-bind:class="formErrors.household_count ?
                    'border-red-500 focus:border-red-500 focus:ring-red-200 ring-1 ring-red-400' : ''"
                x-model.number="form.household_count" />
            </div>
            <p class="mt-1 text-sm text-red-500" id="household-error" x-show="formErrors.household_count"
              x-text="formErrors.household_count"></p>
          </div>

          <!-- Latitude (optional) -->
          <div>
            <label class="mb-1.5 block text-sm font-medium"
              for="latitude">{{ tenant_trans('create.text_196') }}</label>
            <div class="relative">
              <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                <svg aria-hidden="true" class="{{ $neutral['iconMuted'] ?? 'text-gray-400' }} h-4 w-4"
                  fill="currentColor" viewBox="0 0 24 24">
                  <path
                    d="M12 2a10 10 0 1 0 10 10A10.011 10.011 0 0 0 12 2Zm0 2c1.38 0 2.63.35 3.74.96C15.6 7.27 14 10 12 10s-3.6-2.73-3.74-5.04A7.96 7.96 0 0 1 12 4Z" />
                </svg>
              </span>
              <x-back::input aria-describedby="lat-error" autocomplete="off"
                class="placeholder:{{ $neutral['textSubtle'] ?? 'text-gray-400' }} focus:{{ $border['500'] ?? 'focus:border-indigo-500' }} focus:{{ $ring['200'] ?? 'focus:ring-indigo-200' }} pl-9"
                id="latitude" inputmode="decimal" max="90" min="-90"
                placeholder="{{ tenant_trans('create.text_201') }}" step="0.000001" type="number"
                x-bind:aria-invalid="!!formErrors.latitude"
                x-bind:class="formErrors.latitude ? 'border-red-500 focus:border-red-500 focus:ring-red-200 ring-1 ring-red-400' : ''"
                x-model.number="form.latitude" />
            </div>
            <p class="mt-1 text-sm text-red-500" id="lat-error" x-show="formErrors.latitude"
              x-text="formErrors.latitude"></p>
          </div>

          <!-- Longitude (optional) -->
          <div>
            <label class="mb-1.5 block text-sm font-medium"
              for="longitude">{{ tenant_trans('create.text_197') }}</label>
            <div class="relative">
              <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                <svg aria-hidden="true" class="{{ $neutral['iconMuted'] ?? 'text-gray-400' }} h-4 w-4"
                  fill="currentColor" viewBox="0 0 24 24">
                  <path
                    d="M12 2a10 10 0 1 0 10 10A10.011 10.011 0 0 0 12 2Zm4 10c0 3.31-1.79 6-4 6s-4-2.69-4-6 1.79-6 4-6 4 2.69 4 6Z" />
                </svg>
              </span>
              <x-back::input aria-describedby="lng-error" autocomplete="off"
                class="placeholder:{{ $neutral['textSubtle'] ?? 'text-gray-400' }} focus:{{ $border['500'] ?? 'focus:border-indigo-500' }} focus:{{ $ring['200'] ?? 'focus:ring-indigo-200' }} pl-9"
                id="longitude" inputmode="decimal" max="180" min="-180"
                placeholder="{{ tenant_trans('create.text_202') }}" step="0.000001" type="number"
                x-bind:aria-invalid="!!formErrors.longitude"
                x-bind:class="formErrors.longitude ? 'border-red-500 focus:border-red-500 focus:ring-red-200 ring-1 ring-red-400' : ''"
                x-model.number="form.longitude" />
            </div>
            <p class="mt-1 text-sm text-red-500" id="lng-error" x-show="formErrors.longitude"
              x-text="formErrors.longitude"></p>
          </div>

          <!-- Posting Unit Price (required) -->
          <div>
            <label class="mb-1.5 block text-sm font-medium"
              for="posting_unit_price">{{ tenant_trans('create.text_198') }}<span class="text-red-600">*</span>
            </label>
            <div class="relative">
              <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                <svg aria-hidden="true" class="{{ $neutral['iconMuted'] ?? 'text-gray-400' }} h-4 w-4"
                  fill="currentColor" viewBox="0 0 24 24">
                  <path
                    d="M12 3a1 1 0 0 1 1 1v1.055a5 5 0 0 1 4 4.945h-2a3 3 0 0 0-3-3 3.5 3.5 0 0 0 0 7 3 3 0 0 1 3 3h-2a1 1 0 0 1-2 0h-1a3 3 0 0 1 0-6 1 1 0 0 0 0-2h-1a1 1 0 0 1 0-2h1a1 1 0 0 1 1-1Z" />
                </svg>
              </span>
              <x-back::input aria-describedby="unit-price-error" aria-required="true" autocomplete="off"
                class="placeholder:{{ $neutral['textSubtle'] ?? 'text-gray-400' }} focus:{{ $border['500'] ?? 'focus:border-indigo-500' }} focus:{{ $ring['200'] ?? 'focus:ring-indigo-200' }} pl-9"
                id="posting_unit_price" inputmode="numeric" min="0"
                placeholder="{{ tenant_trans('create.text_203') }}" step="1" type="number"
                x-bind:aria-invalid="!!formErrors.posting_unit_price"
                x-bind:class="formErrors.posting_unit_price ?
                    'border-red-500 focus:border-red-500 focus:ring-red-200 ring-1 ring-red-400' : ''"
                x-model.number="form.posting_unit_price" />
            </div>
            <p class="mt-1 text-sm text-red-500" id="unit-price-error" x-show="formErrors.posting_unit_price"
              x-text="formErrors.posting_unit_price"></p>
          </div>

          <!-- Divider -->
          <div class="{{ $neutral['border'] ?? 'bg-gray-100' }} h-px"></div>

          <!-- Actions -->
          <div
            class="{{ $neutral['border'] ?? 'border-gray-100' }} sticky bottom-0 -mx-6 -mb-5 mt-2 border-t bg-white/90 px-6 py-4 backdrop-blur-sm">
            <div class="flex justify-end gap-2">
              <x-back::button :on-click="'isAddDialogOpen = false'" :tone="'neutral'" class="{{ $focusRing }} focus:outline-hidden"
                type="button">{{ tenant_trans('create.cancel') }}</x-back::button>
              <x-back::button class="{{ $btn }}" color
                type="submit">{{ tenant_trans('create.register') }}</x-back::button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>
