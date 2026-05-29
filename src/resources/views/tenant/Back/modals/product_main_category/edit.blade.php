@php
  $theme = $theme ?? [];
  $surface = $surface ?? ($theme['surface'] ?? []);
  $neutral = $neutral ?? ($theme['neutral'] ?? []);
  $bg = $bg ?? ($theme['bg'] ?? []);
  $text = $text ?? ($theme['text'] ?? []);
  $ring = $ring ?? ($theme['ring'] ?? []);
  $border = $border ?? ($theme['border'] ?? []);
  $focusRing = $focusRing ?? ($theme['focus_ring'] ?? 'focus-visible:ring-2 focus-visible:ring-offset-2');
  $btnPrimary = $btn ?? ($bg['600'] ?? 'bg-emerald-600') . ' text-white hover:brightness-95';
  $btnGhost = $btnGhost ?? 'border border-gray-300 bg-white text-gray-700 hover:bg-gray-50';
@endphp
{{-- Product Main Category Edit Modal — workflow-style: teleport, header, scrollable body, sticky footer --}}
<template x-teleport="body">
  <div @click.self="!productMainCategories.isBlockingClose && productMainCategories.closeEditModal()"
    @keydown.escape.window="!productMainCategories.isBlockingClose && productMainCategories.closeEditModal()"
    aria-labelledby="pmc-edit-title" aria-modal="true"
    class="fixed inset-0 z-[9999] flex items-center justify-center px-3 pb-8 pt-20 sm:px-6 lg:pl-64 lg:pr-10"
    role="dialog" tabindex="-1" x-cloak x-show="productMainCategories.isEditDialogOpen"
    x-transition:enter-end="opacity-100 translate-y-0 translate-x-0"
    x-transition:enter-start="opacity-0 translate-y-2 md:translate-y-0 md:translate-x-4"
    x-transition:enter="duration-200 ease-out"
    x-transition:leave-end="opacity-0 translate-y-2 md:translate-y-0 md:translate-x-4"
    x-transition:leave-start="opacity-100 translate-y-0 translate-x-0" x-transition:leave="duration-150 ease-in"
    x-trap.noscroll="productMainCategories.isEditDialogOpen && !productMainCategories.isBlockingClose">

    <div
      class="{{ $surface['card'] ?? 'bg-white' }} relative flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-gray-200 shadow-2xl transition-all will-change-transform">
      <div
        class="{{ $neutral['border'] ?? 'border-gray-200' }} flex shrink-0 items-center justify-between border-b bg-white px-5 py-4">
        <div class="flex items-center gap-3">
          <div
            class="{{ $bg['50'] ?? 'bg-emerald-50' }} flex h-10 w-10 shrink-0 items-center justify-center rounded-xl">
            <svg aria-hidden="true" class="{{ $text['600'] ?? 'text-emerald-600' }} h-5 w-5" fill="currentColor"
              viewBox="0 0 24 24">
              <path d="M16.862 3.487a2.5 2.5 0 1 1 3.535 3.535L8.5 19.92l-4 1 1-4L16.862 3.487z" fill="none"
                stroke-linecap="round" stroke-linejoin="round" stroke-width="2" stroke="currentColor" />
            </svg>
          </div>
          <div>
            <h2 class="text-base font-semibold text-gray-900" id="pmc-edit-title">
              {{ tenant_trans('product_main_categories.text_029') }}</h2>
            <p class="{{ $neutral['textMuted'] ?? 'text-gray-500' }} text-xs">
              {{ tenant_trans('product_main_categories.text_030') }}</p>
          </div>
        </div>
        <x-back::button :on-click="'productMainCategories.closeEditModal()'" :tone="'neutral'"
          aria-label="{{ tenant_trans('product_main_categories.close') }}"
          class="{{ $focusRing }} focus:outline-hidden h-9 w-9 shrink-0 rounded-lg p-0" type="button">
          <svg aria-hidden="true" class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24">
            <path
              d="M13.41 12l4.3-4.29a1 1 0 1 0-1.42-1.42L12 10.59 7.71 6.29a1 1 0 1 0-1.42 1.42L10.59 12l-4.3 4.29a1 1 0 1 0 1.42 1.42L12 13.41l4.29 4.3a1 1 0 0 0 1.42-1.42Z" />
          </svg>
        </x-back::button>
      </div>

      <div class="min-h-0 flex-1 overflow-y-auto text-sm" style="-webkit-overflow-scrolling: touch;">
        <form @submit.prevent="productMainCategories.updateItem()" class="space-y-5 p-4 lg:p-6" novalidate>
          <div>
            <label
              class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium">{{ tenant_trans('product_main_categories.text_031') }}<span
                class="text-red-500">*</span></label>
            <input
              class="focus:{{ $border['500'] ?? 'focus:border-emerald-500' }} {{ $ring['200'] ?? 'focus:ring-emerald-200' }} shadow-xs focus:outline-hidden block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:ring-2"
              maxlength="255" required type="text" x-model="productMainCategories.form.name"
              x-ref="firstEditField" />
            <p class="mt-1 text-xs text-red-600" x-show="productMainCategories.formErrors.name"
              x-text="productMainCategories.formErrors.name"></p>
          </div>
          <div>
            <label
              class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium">{{ tenant_trans('product_main_categories.text_032') }}</label>
            <input
              class="focus:{{ $border['500'] ?? 'focus:border-emerald-500' }} {{ $ring['200'] ?? 'focus:ring-emerald-200' }} shadow-xs focus:outline-hidden block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:ring-2"
              maxlength="100" type="text" x-model="productMainCategories.form.code" />
            <p class="mt-1 text-xs text-red-600" x-show="productMainCategories.formErrors.code"
              x-text="productMainCategories.formErrors.code"></p>
          </div>
          <div>
            <label
              class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium">{{ tenant_trans('product_main_categories.text_033') }}</label>
            <select
              class="focus:{{ $border['500'] ?? 'focus:border-emerald-500' }} {{ $ring['200'] ?? 'focus:ring-emerald-200' }} focus:outline-hidden block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm focus:ring-2"
              x-model="productMainCategories.form.workflow_id">
              <option value="">{{ tenant_trans('product_main_categories.text_034') }}</option>
              <template :key="wf.id" x-for="wf in productMainCategories.availableWorkflows">
                <option :value="wf.id" x-text="wf.name"></option>
              </template>
            </select>
            <p class="mt-1 text-xs text-red-600" x-show="productMainCategories.formErrors.workflow_id"
              x-text="productMainCategories.formErrors.workflow_id"></p>
          </div>
          <div>
            <label
              class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium">{{ tenant_trans('product_main_categories.text_035') }}<span
                class="text-red-500">*</span></label>
            <select
              class="focus:{{ $border['500'] ?? 'focus:border-emerald-500' }} {{ $ring['200'] ?? 'focus:ring-emerald-200' }} focus:outline-hidden block w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 text-sm focus:ring-2"
              x-model="productMainCategories.form.type_data">
              <option value="product">{{ tenant_trans('product_main_categories.text_036') }}</option>
              <option value="dynamic_form">{{ tenant_trans('product_main_categories.text_037') }}</option>
            </select>
            <p class="mt-1 text-xs text-red-600" x-show="productMainCategories.formErrors.type_data"
              x-text="productMainCategories.formErrors.type_data"></p>
          </div>
          <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
              <label
                class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium">{{ tenant_trans('product_main_categories.text_038') }}</label>
              <input
                class="focus:{{ $border['500'] ?? 'focus:border-emerald-500' }} {{ $ring['200'] ?? 'focus:ring-emerald-200' }} focus:outline-hidden block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:ring-2"
                min="0" type="number" x-model.number="productMainCategories.form.sort_order" />
              <p class="mt-1 text-xs text-red-600" x-show="productMainCategories.formErrors.sort_order"
                x-text="productMainCategories.formErrors.sort_order"></p>
            </div>
            <div class="flex flex-col justify-end gap-3 md:pt-0">
              <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                <input
                  class="{{ $text['600'] ?? 'text-emerald-600' }} {{ $ring['200'] ?? 'focus:ring-emerald-200' }} h-4 w-4 rounded-sm border-gray-300"
                  type="checkbox" x-model="productMainCategories.form.is_active" />
                <span>{{ tenant_trans('product_main_categories.text_039') }}</span>
              </label>
              <label class="inline-flex items-center gap-2 text-sm text-gray-700">
                <input
                  class="{{ $text['600'] ?? 'text-emerald-600' }} {{ $ring['200'] ?? 'focus:ring-emerald-200' }} h-4 w-4 rounded-sm border-gray-300"
                  type="checkbox" x-model="productMainCategories.form.import_to_expense" />
                <span>{{ tenant_trans('product_main_categories.text_043') }}</span>
              </label>
            </div>
          </div>
          <div>
            <label
              class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium">{{ tenant_trans('product_main_categories.text_040') }}</label>
            <textarea
              class="focus:{{ $border['500'] ?? 'focus:border-emerald-500' }} {{ $ring['200'] ?? 'focus:ring-emerald-200' }} focus:outline-hidden block w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:ring-2"
              rows="3" x-model="productMainCategories.form.description"></textarea>
            <p class="mt-1 text-xs text-red-600" x-show="productMainCategories.formErrors.description"
              x-text="productMainCategories.formErrors.description"></p>
          </div>
        </form>
      </div>

      <div
        class="{{ $neutral['border'] ?? 'border-gray-200' }} flex shrink-0 items-center justify-end gap-3 border-t bg-white px-5 py-4">
        <x-back::button :on-click="'productMainCategories.closeEditModal()'" :tone="'neutral'" class="{{ $focusRing }} focus:outline-hidden"
          type="button">{{ tenant_trans('product_main_categories.cancel') }}</x-back::button>
        <x-back::button
          class="{{ $btnPrimary }} focus:outline-hidden rounded-lg px-4 py-2.5 text-sm font-medium focus-visible:ring-2 focus-visible:ring-offset-2"
          color
          on-click="$el.closest('[role=dialog]')?.querySelector('form')?.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }))"
          type="button">{{ tenant_trans('product_main_categories.text_041') }}</x-back::button>
      </div>
    </div>
  </div>
</template>
