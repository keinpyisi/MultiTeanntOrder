@php
  // Theme snippets (safe to echo anywhere)
  $focusRing = $theme['focus_ring'] ?? "focus-visible:{$ring[500]}";
  $iconWrap = "{$bg[50]} {$text[600]} {$ring[100]}";
  $inputFocus = "focus:{$border[500]} focus:{$ring[200]}";
@endphp
<template x-teleport="body">
  <!-- ステータス追加モーダル -->
  <div @keydown.escape.window="if (!loading) isAddDialogOpen = false" aria-describedby="status-add-desc"
    aria-labelledby="status-add-title" aria-modal="true"
    class="fixed inset-0 z-[12200] flex items-center justify-center bg-black/60 backdrop-blur-[2px]" role="dialog"
    x-cloak x-show="isAddDialogOpen" x-transition:enter-end="opacity-100" x-transition:enter-start="opacity-0"
    x-transition:enter="duration-150 ease-out" x-transition:leave-end="opacity-0" x-transition:leave-start="opacity-100"
    x-transition:leave="duration-100 ease-in" x-trap.noscroll="isAddDialogOpen && !loading">
    <div @click.away="if (!loading) isAddDialogOpen = false"
      class="relative w-11/12 max-w-md overflow-hidden rounded-xl bg-white shadow-2xl ring-1 ring-black/5"
      x-init="$nextTick(() => $refs.statusAddClose?.focus())" x-transition:enter-end="opacity-100 scale-100 translate-y-0"
      x-transition:enter-start="opacity-0 scale-90 translate-y-1"
      x-transition:enter="duration-300 ease-[cubic-bezier(0.175,0.885,0.32,1.275)]"
      x-transition:leave-end="opacity-0 scale-95 translate-y-1"
      x-transition:leave-start="opacity-100 scale-100 translate-y-0" x-transition:leave="duration-200 ease-in">
      <!-- Close button -->
      <button :disabled="loading" @click="isAddDialogOpen = false" aria-label="{{ tenant_trans('create.close') }}"
        class="{{ $focusRing }} shadow-xs focus:outline-hidden absolute right-3 top-3 inline-flex h-8 w-8 items-center justify-center rounded-md border border-gray-200 bg-white text-gray-500 hover:bg-gray-50 hover:text-gray-700 focus-visible:ring-2 focus-visible:ring-offset-2"
        type="button" x-ref="statusAddClose">
        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
          <path
            d="M13.41 12 19 6.41A1 1 0 0 0 17.59 5L12 10.59 6.41 5A1 1 0 0 0 5 6.41L10.59 12 5 17.59A1 1 0 0 0 6.41 19L12 13.41 17.59 19A1 1 0 0 0 19 17.59Z" />
        </svg>
      </button>

      <!-- Header -->
      <div class="flex items-start gap-3 px-6 pt-6">
        <div class="{{ $iconWrap }} mt-0.5 inline-flex h-9 w-9 items-center justify-center rounded-full ring-1">
          <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
            <path
              d="M5 4h14a2 2 0 0 1 2 2v8h-2V6H5v12h7v2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2Zm13 10 1.79 1.79-4.79 4.8H13v-2.99l4.79-4.8L18 14Z" />
          </svg>
        </div>
        <div>
          <h3 class="text-lg font-semibold text-gray-900" id="status-add-title">{{ tenant_trans('create.text_259') }}
          </h3>
          <p class="mt-0.5 text-sm text-gray-500" id="status-add-desc">{{ tenant_trans('create.text_165') }}</p>
        </div>
      </div>

      <!-- Body -->
      <form @submit.prevent="addStatus" class="space-y-4 px-6 pb-4 pt-4">
        <!-- Status name (required) -->
        <div class="space-y-1">
          <label class="block text-sm font-medium text-gray-700"
            for="status_name">{{ tenant_trans('create.text_260') }}<span aria-hidden="true"
              class="text-red-500">*</span>
          </label>
          <input :class="formErrors.status ? 'border-red-500 ring-1 ring-red-400' : 'border-gray-300'"
            aria-describedby="status-name-error" aria-required="true" autocomplete="off"
            class="{{ $inputFocus }} focus:outline-hidden w-full rounded-md border border-gray-200 px-3 py-2 text-sm placeholder:text-gray-400 focus:ring-2"
            id="status_name" name="status" placeholder="{{ tenant_trans('create.text_263') }}" required type="text"
            x-bind:aria-invalid="!!formErrors.status" x-init="$nextTick(() => $refs.statusName?.focus())" x-model="form.status"
            x-ref="statusName" />
          <p class="text-xs text-gray-500">{{ tenant_trans('create.text_261') }}</p>
          <p class="mt-1 text-sm text-red-500" id="status-name-error" x-show="formErrors.status"
            x-text="formErrors.status"></p>
        </div>

        <!-- Status type (required) -->
        <div class="space-y-1">
          <label class="block text-sm font-medium text-gray-700"
            for="status_type">{{ tenant_trans('create.text_262') }}<span aria-hidden="true"
              class="text-red-500">*</span>
          </label>
          <input :class="formErrors.status_type ? 'border-red-500 ring-1 ring-red-400' : 'border-gray-300'"
            aria-describedby="status-type-error" aria-required="true" autocomplete="off"
            class="{{ $inputFocus }} focus:outline-hidden w-full rounded-md border border-gray-200 px-3 py-2 text-sm placeholder:text-gray-400 focus:ring-2"
            id="status_type" list="statusTypeHints" name="status_type"
            placeholder="{{ tenant_trans('create.text_264') }}" required type="text"
            x-bind:aria-invalid="!!formErrors.status_type" x-model="form.status_type" />
          <datalist id="statusTypeHints">
            <option value="{{ tenant_trans('create.text_265') }}"></option>
            <option value="{{ tenant_trans('create.text_266') }}"></option>
            <option value="{{ tenant_trans('create.text_267') }}"></option>
            <option value="{{ tenant_trans('create.text_268') }}"></option>
          </datalist>
          <p class="mt-1 text-sm text-red-500" id="status-type-error" x-show="formErrors.status_type"
            x-text="formErrors.status_type"></p>
        </div>

        <!-- Sticky footer actions -->
        <div
          class="sticky bottom-0 -mx-6 mt-6 flex items-center justify-end gap-2 border-t bg-white/90 px-6 py-4 backdrop-blur-sm">
          <x-back::button :tone="'neutral'" class="{{ $focusRing }} focus:outline-hidden"
            on-click="isAddDialogOpen = false" type="button"
            x-bind:disabled="loading">{{ tenant_trans('create.cancel') }}</x-back::button>

          <x-back::button class="{{ $btn }}" type="submit" x-bind:disabled="loading">
            <svg class="mr-2 h-5 w-5 animate-spin text-white" fill="none" viewBox="0 0 24 24" x-show="loading">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="4"
                stroke="currentColor">
              </circle>
              <path class="opacity-75" d="M4 12a8 8 0 018-8v8z" fill="currentColor"></path>
            </svg>{{ tenant_trans('create.register') }}</x-back::button>
        </div>
      </form>
    </div>
  </div>
</template>
