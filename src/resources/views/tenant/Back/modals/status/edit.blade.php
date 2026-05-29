@php
  // Reusable theme snippets
  $focusRing = $theme['focus_ring'] ?? 'focus-visible:ring-2 focus-visible:ring-offset-2';
  $iconWrap = "{$bg['50']} {$text['600']} {$ring['100']}";
  $inputFocus = "focus:{$border['500']} focus:{$ring['200']}";
@endphp
<template x-teleport="body">
  <!-- ステータス編集モーダル -->
  <div aria-describedby="status-edit-desc" aria-labelledby="status-edit-title" aria-modal="true"
    class="fixed inset-0 z-[12200] flex items-center justify-center bg-black/60 backdrop-blur-[2px]" role="dialog"
    x-cloak x-on:keydown.escape.window="if (!loading) isEditDialogOpen = false" x-show="isEditDialogOpen"
    x-transition:enter-end="opacity-100" x-transition:enter-start="opacity-0" x-transition:enter="duration-150 ease-out"
    x-transition:leave-end="opacity-0" x-transition:leave-start="opacity-100" x-transition:leave="duration-100 ease-in"
    x-trap.noscroll="isEditDialogOpen && !loading">
    <div class="relative w-11/12 max-w-md overflow-hidden rounded-xl bg-white shadow-2xl ring-1 ring-black/5"
      x-init="$nextTick(() => $refs.statusEditClose?.focus())" x-on:click.away="if (!loading) isEditDialogOpen = false"
      x-transition:enter-end="opacity-100 scale-100 translate-y-0"
      x-transition:enter-start="opacity-0 scale-90 translate-y-1"
      x-transition:enter="duration-300 ease-[cubic-bezier(0.175,0.885,0.32,1.275)]"
      x-transition:leave-end="opacity-0 scale-95 translate-y-1"
      x-transition:leave-start="opacity-100 scale-100 translate-y-0" x-transition:leave="duration-200 ease-in">
      <!-- Close button -->
      <button :disabled="loading" aria-label="{{ tenant_trans('edit.close') }}"
        class="{{ $focusRing }} shadow-xs focus:outline-hidden absolute right-3 top-3 inline-flex h-8 w-8 items-center justify-center rounded-md border border-gray-200 bg-white text-gray-500 hover:bg-gray-50 hover:text-gray-700"
        type="button" x-on:click="isEditDialogOpen = false" x-ref="statusEditClose">
        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
          <path
            d="M13.41 12 19 6.41A1 1 0 0 0 17.59 5L12 10.59 6.41 5A1 1 0 0 0 5 6.41L10.59 12 5 17.59A1 1 0 0 0 6.41 19L12 13.41 17.59 19A1 1 0 0 0 19 17.59Z" />
        </svg>
      </button>

      <!-- Header -->
      <div class="flex items-start gap-3 px-6 pt-6">
        <div class="{{ $iconWrap }} mt-0.5 inline-flex h-9 w-9 items-center justify-center rounded-full ring-1">
          <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
            <path d="M3 5a2 2 0 0 1 2-2h9l5 5v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5Zm12 0v3h3" />
          </svg>
        </div>
        <div>
          <h3 class="text-lg font-semibold text-gray-900" id="status-edit-title">{{ tenant_trans('edit.text_173') }}
          </h3>
          <p class="mt-0.5 text-sm text-gray-500" id="status-edit-desc">{{ tenant_trans('edit.text_174') }}</p>
        </div>
      </div>

      <!-- Body -->
      <form @submit.prevent="updateStatus" class="space-y-4 px-6 pb-4 pt-4">
        <!-- ステータス名 -->
        <div class="space-y-1">
          <label class="block text-sm font-medium text-gray-700"
            for="status_name_edit">{{ tenant_trans('edit.text_175') }}</label>
          <input :class="formErrors.status ? 'border-red-500 ring-1 ring-red-400' : 'border-gray-300'"
            aria-describedby="status-error" autocomplete="off"
            class="{{ $inputFocus }} focus:outline-hidden w-full rounded-md border border-gray-200 px-3 py-2 text-sm placeholder:text-gray-400 focus:ring-2"
            id="status_name_edit" placeholder="{{ tenant_trans('edit.text_177') }}" type="text"
            x-bind:aria-invalid="!!formErrors.status" x-init="$nextTick(() => $refs.statusNameEdit?.focus())" x-model="form.status"
            x-ref="statusNameEdit" />
          <p class="mt-1 text-sm text-red-500" id="status-error" x-show="formErrors.status" x-text="formErrors.status">
          </p>
        </div>

        <!-- ステータスタイプ -->
        <div class="space-y-1">
          <div class="flex items-center justify-between">
            <label class="block text-sm font-medium text-gray-700"
              for="status_type_edit">{{ tenant_trans('edit.text_176') }}</label>
            <div class="hidden gap-1 sm:flex">
              <template :key="preset" x-for="preset in ['draft','active','paused','archived']">
                <button
                  class="rounded-full border border-gray-200 bg-gray-50 px-2.5 py-0.5 text-xs text-gray-700 hover:bg-gray-100"
                  type="button" x-on:click="form.status_type = preset" x-text="preset"></button>
              </template>
            </div>
          </div>
          <input :class="formErrors.status_type ? 'border-red-500 ring-1 ring-red-400' : 'border-gray-300'"
            aria-describedby="status-type-error" autocomplete="off"
            class="{{ $inputFocus }} focus:outline-hidden w-full rounded-md border border-gray-200 px-3 py-2 text-sm placeholder:text-gray-400 focus:ring-2"
            id="status_type_edit" list="statusTypeHints" placeholder="{{ tenant_trans('edit.text_178') }}"
            type="text" x-bind:aria-invalid="!!formErrors.status_type" x-model="form.status_type" />
          <datalist id="statusTypeHints">
            <option value="draft"></option>
            <option value="active"></option>
            <option value="paused"></option>
            <option value="archived"></option>
          </datalist>
          <p class="mt-1 text-sm text-red-500" id="status-type-error" x-show="formErrors.status_type"
            x-text="formErrors.status_type"></p>
        </div>

        <!-- Sticky footer actions -->
        <div
          class="sticky bottom-0 -mx-6 mt-6 flex items-center justify-end gap-2 border-t bg-white/90 px-6 py-4 backdrop-blur-sm">
          <x-back::button :tone="'neutral'" class="{{ $focusRing }} focus:outline-hidden"
            on-click="isEditDialogOpen = false" type="button"
            x-bind:disabled="loading">{{ tenant_trans('edit.cancel') }}</x-back::button>

          <x-back::button class="{{ $btn }} disabled:cursor-not-allowed disabled:opacity-60" type="submit"
            x-bind:disabled="loading">
            <svg class="mr-2 h-5 w-5 animate-spin text-white" fill="none" viewBox="0 0 24 24" x-show="loading">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="4" stroke="currentColor">
              </circle>
              <path class="opacity-75" d="M4 12a8 8 0 0 1 8-8v8z" fill="currentColor"></path>
            </svg>{{ tenant_trans('edit.update') }}</x-back::button>
        </div>
      </form>
    </div>
  </div>
</template>
