@php
  $theme = $theme ?? [];
  $focusRing = $theme['focus_ring'] ?? 'focus-visible:ring-2 focus-visible:ring-offset-2';
  $bg = $bg ?? ($theme['bg'] ?? []);
  $text = $text ?? ($theme['text'] ?? []);
@endphp
{{-- Tax Add/Edit Modal — same UX pattern as workflow create: teleport, header, scrollable body, sticky footer --}}
<template x-teleport="body">
  <div @click.self="isAddTaxOpen = false; isEditTaxOpen = false"
    @keydown.escape.window="isAddTaxOpen = false; isEditTaxOpen = false" aria-labelledby="tax-modal-title"
    aria-modal="true"
    class="fixed inset-0 z-[9999] flex items-center justify-center px-3 pb-8 pt-20 sm:px-6 lg:pl-64 lg:pr-10"
    role="dialog" tabindex="-1" x-cloak x-show="isAddTaxOpen || isEditTaxOpen"
    x-transition:enter-end="opacity-100 translate-y-0 translate-x-0"
    x-transition:enter-start="opacity-0 translate-y-2 md:translate-y-0 md:translate-x-4"
    x-transition:enter="duration-200 ease-out"
    x-transition:leave-end="opacity-0 translate-y-2 md:translate-y-0 md:translate-x-4"
    x-transition:leave-start="opacity-100 translate-y-0 translate-x-0" x-transition:leave="duration-150 ease-in"
    x-trap.noscroll="isAddTaxOpen || isEditTaxOpen">

    <div
      class="{{ $surface['card'] ?? 'bg-white' }} relative flex max-h-[90vh] w-full max-w-lg flex-col overflow-hidden rounded-2xl border border-gray-200 shadow-2xl transition-all will-change-transform">

      <!-- Header -->
      <div
        class="{{ $neutral['border'] ?? 'border-gray-200' }} flex shrink-0 items-center justify-between border-b bg-white px-5 py-4">
        <div class="flex items-center gap-3">
          <div class="{{ $bg['50'] ?? 'bg-indigo-50' }} flex h-10 w-10 shrink-0 items-center justify-center rounded-xl">
            <svg aria-hidden="true" class="{{ $text['600'] ?? 'text-indigo-600' }} h-5 w-5" fill="currentColor"
              viewBox="0 0 20 20">
              <path d="M3 4a2 2 0 012-2h10a2 2 0 012 2v2H3V4zm0 4h14v8a2 2 0 01-2 2H5a2 2 0 01-2-2V8z" />
            </svg>
          </div>
          <div>
            <h2 class="text-base font-semibold text-gray-900" id="tax-modal-title"
              x-text="isEditTaxOpen ? '{{ tenant_trans('tab_tax.tax_rate_edit_title') }}' : '{{ tenant_trans('tab_tax.tax_rate_add_title') }}'">
            </h2>
            <p class="{{ $neutral['textMuted'] ?? 'text-gray-500' }} text-xs">{{ tenant_trans('tab_tax.text_001') }}</p>
          </div>
        </div>
        <x-back::button :on-click="'isAddTaxOpen = false; isEditTaxOpen = false'" :tone="'neutral'" aria-label="{{ tenant_trans('lang.cancel') }}"
          class="{{ $focusRing }} focus:outline-hidden h-9 w-9 shrink-0 rounded-lg p-0" type="button">
          <svg aria-hidden="true" class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24">
            <path
              d="M13.41 12l4.3-4.29a1 1 0 1 0-1.42-1.42L12 10.59 7.71 6.29a1 1 0 1 0-1.42 1.42L10.59 12l-4.3 4.29a1 1 0 1 0 1.42 1.42L12 13.41l4.29 4.3a1 1 0 0 0 1.42-1.42Z" />
          </svg>
        </x-back::button>
      </div>

      <!-- Body (scrollable) -->
      <div class="min-h-0 flex-1 overflow-y-auto text-sm" style="-webkit-overflow-scrolling: touch;">
        <form @submit.prevent="isEditTaxOpen ? updateTax() : addTax()" class="space-y-5 p-4 lg:p-6" novalidate>

          <section class="space-y-4 rounded-xl border border-gray-200 bg-gray-50/50 p-4 lg:p-5">
            <h3 class="text-xs font-semibold uppercase tracking-wider text-gray-500">
              {{ tenant_trans('tab_tax.text_001') }}</h3>

            <div>
              <label
                class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium">{{ tenant_trans('lang.col_tax') }}<span
                  class="text-red-500">*</span></label>
              <x-back::input class="w-full" placeholder="{{ tenant_trans('lang.col_tax') }}" x-model="form.tax_name" />
              <p class="mt-1 text-xs text-red-600" x-text="formErrors?.tax_name || ''"></p>
            </div>

            <div>
              <label
                class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium">{{ tenant_trans('lang.col_tax_percentage') }}
                (%)<span class="text-red-500">*</span></label>
              <div class="relative">
                <x-back::input class="w-full pr-10" min="0" placeholder="0" step="0.01" type="number"
                  x-model.number="form.tax_percentage" />
                <span
                  class="{{ $neutral['textMuted'] ?? 'text-gray-400' }} pointer-events-none absolute right-3 top-1/2 -translate-y-1/2 text-sm">%</span>
              </div>
              <p class="{{ $neutral['textMuted'] ?? 'text-gray-500' }} mt-1 text-xs">
                {{ tenant_trans('tab_tax.percentage_example') }}</p>
              <p class="mt-1 text-xs text-red-600" x-text="formErrors?.tax_percentage || ''"></p>
            </div>

            <div>
              <label
                class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium">{{ tenant_trans('tab_tax.text_011') }}</label>
              <select
                class="{{ $focusRing }} h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200"
                x-model="form.tax_type">
                <template :key="o.value" x-for="o in taxTypeOptions">
                  <option :value="o.value" x-text="o.label"></option>
                </template>
              </select>
              <p class="mt-1 text-xs text-red-600" x-text="formErrors?.tax_type || ''"></p>
            </div>

            <div>
              <label
                class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium">{{ tenant_trans('tab_tax.text_012') }}</label>
              <select
                class="{{ $focusRing }} h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200"
                x-model="form.rounding_mode">
                <template :key="o.value" x-for="o in roundingModeOptions">
                  <option :value="o.value" x-text="o.label"></option>
                </template>
              </select>
              <p class="mt-1 text-xs text-red-600" x-text="formErrors?.rounding_mode || ''"></p>
            </div>

            <div>
              <label
                class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium">{{ tenant_trans('tab_tax.text_013') }}</label>
              <select
                class="{{ $focusRing }} h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200"
                x-model.number="form.rounding_unit">
                <template :key="o.value" x-for="o in roundingUnitOptions">
                  <option :value="o.value" x-text="o.label"></option>
                </template>
              </select>
              <p class="mt-1 text-xs text-red-600" x-text="formErrors?.rounding_unit || ''"></p>
            </div>

            <div>
              <label
                class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium">{{ tenant_trans('tab_tax.text_014') }}</label>
              <select
                class="{{ $focusRing }} h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200"
                x-model="form.apply_scope">
                <template :key="o.value" x-for="o in applyScopeOptions">
                  <option :value="o.value" x-text="o.label"></option>
                </template>
              </select>
              <p class="mt-1 text-xs text-red-600" x-text="formErrors?.apply_scope || ''"></p>
              <p class="{{ $neutral['textMuted'] ?? 'text-gray-500' }} mt-2 text-xs">
                {{ tenant_trans('tab_tax.setting_example') }} <span class="font-medium"
                  x-text="taxRuleSummary(form)"></span>
              </p>
            </div>
          </section>
        </form>
      </div>

      <!-- Footer -->
      <div
        class="{{ $neutral['border'] ?? 'border-gray-200' }} flex shrink-0 items-center justify-end gap-3 border-t bg-white px-5 py-4">
        <x-back::button :on-click="'isAddTaxOpen = false; isEditTaxOpen = false'" :tone="'neutral'" class="{{ $focusRing }} focus:outline-hidden"
          type="button">
          {{ tenant_trans('lang.cancel') }}
        </x-back::button>
        <x-back::button
          class="{{ $btn ?? ($bg['600'] ?? 'bg-indigo-600') }} shadow-xs focus:outline-hidden inline-flex items-center justify-center rounded-lg px-4 py-2.5 text-sm font-medium text-white hover:brightness-95 focus-visible:ring-2 focus-visible:ring-offset-2"
          color
          on-click="$el.closest('[role=dialog]')?.querySelector('form')?.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }))"
          type="button">
          <span
            x-text="isEditTaxOpen ? '{{ tenant_trans('lang.update') }}' : '{{ tenant_trans('lang.save') }}'"></span>
        </x-back::button>
      </div>
    </div>
  </div>
</template>
