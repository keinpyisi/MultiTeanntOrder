@php
  // Centralize tenant theme tokens/classes
  $focusRing = $theme['focus_ring'] ?? 'focus-visible:ring-2 focus-visible:ring-offset-2';
  $inputFocus = "focus:{$ring['200']} focus:{$border['500']}";
@endphp
<template x-teleport="body">
  <!-- ストアエリア追加モーダル -->
  <div @click.away="isAddDialogOpen = false; resetForm()" @keydown.escape.window="isAddDialogOpen = false; resetForm()"
    aria-labelledby="store-area-add-title" aria-modal="true"
    class="fixed inset-0 z-[12200] flex items-center justify-center bg-black/60 backdrop-blur-[2px]" role="dialog"
    tabindex="-1" x-cloak x-show="isAddDialogOpen" x-transition:enter-end="opacity-100"
    x-transition:enter-start="opacity-0" x-transition:enter="ease-out duration-200" x-transition:leave-end="opacity-0"
    x-transition:leave-start="opacity-100" x-transition:leave="ease-in duration-150">
    <div class="w-full max-w-md rounded-lg bg-white p-6 shadow-xl transition-all" x-data="{ submitting: false }"
      x-init="$nextTick(() => $refs.areaName?.focus())" x-transition:enter-end="opacity-100 scale-100"
      x-transition:enter-start="opacity-0 scale-95" x-transition:enter="ease-out duration-300"
      x-transition:leave-end="opacity-0 scale-95" x-transition:leave-start="opacity-100 scale-100"
      x-transition:leave="ease-in duration-200">
      <!-- Header -->
      <div class="mb-4 flex items-center justify-between">
        <h3 class="text-lg font-semibold" id="store-area-add-title">{{ tenant_trans('create.text_277') }}</h3>

        <x-back::button :tone="'neutral'" aria-label="{{ tenant_trans('create.close') }}"
          class="{{ $focusRing }} focus:outline-hidden" on-click="isAddDialogOpen = false" type="button">
          <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
            <path
              d="M13.41 12 19 6.41A1 1 0 0 0 17.59 5L12 10.59 6.41 5A1 1 0 0 0 5 6.41L10.59 12 5 17.59A1 1 0 0 0 6.41 19L12 13.41 17.59 19A1 1 0 0 0 19 17.59Z" />
          </svg>
        </x-back::button>
      </div>

      <!-- Description -->
      <p class="mb-3 text-sm text-gray-500">{{ tenant_trans('create.text_278') }}</p>

      <!-- Form -->
      <form
        @submit.prevent="submitting = true; (typeof addStoreArea === 'function' ? addStoreArea() : (addStoreGroup?.()))"
        aria-describedby="store-area-help" class="space-y-4">
        <!-- エリア名（必須） -->
        <div>
          <label class="mb-1 block text-sm font-medium" for="store_area_name">{{ tenant_trans('create.text_189') }}<span
              aria-hidden="true" class="ml-1 align-middle text-red-600">*</span>
          </label>

          <input :class="formErrors.store_area_name ? 'border-red-500 ring-1 ring-red-400' : 'border-gray-300'"
            aria-describedby="store-area-name-error store-area-help" aria-required="true"
            class="{{ $inputFocus }} focus:outline-hidden w-full rounded-md border border-gray-200 p-2 placeholder:text-gray-400 focus:ring-2"
            id="store_area_name" maxlength="255" placeholder="{{ tenant_trans('create.text_280') }}" required
            type="text" x-model.trim="form.store_area_name" x-ref="areaName" />

          <div class="mt-1 flex items-center justify-between">
            <p class="text-sm text-red-500" id="store-area-name-error" x-show="formErrors.store_area_name"
              x-text="formErrors.store_area_name"></p>
            <p class="text-xs text-gray-400" x-text="(form.store_area_name?.length || 0) + '/255'"></p>
          </div>

          <p class="mt-1 text-xs text-gray-500" id="store-area-help">{{ tenant_trans('create.text_279') }}</p>
          <!-- 備考（任意） — component textarea -->
          <x-back::textarea :error="'formErrors.note'" id="store_area_note" label="{{ tenant_trans('create.text_062') }}"
            maxlength="255" placeholder="{{ tenant_trans('create.text_063') }}" x-model="form.note" />
        </div>

        <!-- Buttons -->
        <div class="mt-6 flex justify-end gap-2">
          {{-- キャンセル --}}
          <x-back::button :on-click="'isAddDialogOpen = false'" :tone="'neutral'" class="{{ $focusRing }} focus:outline-hidden"
            type="button">{{ tenant_trans('create.cancel') }}</x-back::button>

          {{-- 登録 --}}
          <x-back::button class="{{ $btn ?? 'bg-emerald-600 text-white' }} shadow-xs inline-flex items-center" color
            type="submit"
            x-bind:disabled="submitting || (form.store_area_name != null && !form.store_area_name.trim().length)">
            <svg class="mr-2 h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" x-show="submitting">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="4" stroke="currentColor">
              </circle>
              <path class="opacity-75" d="M4 12a8 8 0 0 1 8-8v6H4z" fill="currentColor"></path>
            </svg>
            <span x-text="submitting ? '保存中…' : '{{ tenant_trans('create.register') }}'"></span>
          </x-back::button>
        </div>
      </form>
    </div>
  </div>
</template>
