@php
  $focusRing = $theme['focus_ring'] ?? 'focus-visible:ring-2 focus-visible:ring-offset-2';
@endphp
<template x-teleport="body">
  {{-- Department Add Dialog (themed + components + Alpine-safe) --}}
  <div @click.self="isAddDialogOpen = false" @keydown.escape.window="isAddDialogOpen = false"
    aria-labelledby="dept-add-title" aria-modal="true"
    class="fixed inset-0 z-[12200] flex items-center justify-center bg-black/60 backdrop-blur-[2px]" role="dialog"
    tabindex="-1" x-cloak x-show="isAddDialogOpen" x-transition:enter-end="opacity-100"
    x-transition:enter-start="opacity-0" x-transition:enter="duration-200 ease-out" x-transition:leave-end="opacity-0"
    x-transition:leave-start="opacity-100" x-transition:leave="duration-150 ease-in">
    <!-- Card -->
    <div
      class="{{ $surface['card'] ?? 'bg-white' }} flex max-h-[90vh] w-full max-w-md origin-center flex-col rounded-xl p-0 shadow-2xl ring-1 ring-black/5 transition-all will-change-transform motion-reduce:transform-none motion-reduce:transition-none"
      x-transition:enter-end="opacity-100 scale-100 translate-y-0"
      x-transition:enter-start="opacity-0 scale-75 translate-y-1"
      x-transition:enter="duration-300 ease-[cubic-bezier(0.175,0.885,0.32,1.275)]"
      x-transition:leave-end="opacity-0 scale-90 translate-y-1"
      x-transition:leave-start="opacity-100 scale-100 translate-y-0" x-transition:leave="duration-200 ease-in">
      <!-- Header -->
      <div class="{{ $neutral['border'] ?? 'border-gray-200' }} flex items-start gap-3 border-b px-6 py-5">
        <div
          class="{{ $bg['50'] ?? 'bg-indigo-50' }} {{ $ring['100'] ?? 'ring-indigo-100' }} mt-0.5 rounded-lg p-2 ring-1">
          <svg aria-hidden="true" class="{{ $text['600'] ?? 'text-indigo-600' }} h-5 w-5" fill="currentColor"
            viewBox="0 0 24 24">
            <path d="M3 21V5a2 2 0 0 1 2-2h6l2 2h6a2 2 0 0 1 2 2v14h-3v-3H6v3H3Zm5-8h2V9H8v4Zm6 0h2V9h-2v4Z" />
          </svg>
        </div>
        <div class="flex-1">
          <h3 class="text-lg font-semibold" id="dept-add-title">{{ tenant_trans('create.text_098') }}</h3>
          <p class="{{ $neutral['textMuted'] ?? 'text-gray-500' }} mt-1 text-sm">
            <span class="font-semibold text-red-600">*</span>{{ tenant_trans('create.text_039') }}
          </p>
        </div>

        <!-- Close -->
        <x-back::button :on-click="'isAddDialogOpen = false'" :tone="'neutral'" aria-label="{{ tenant_trans('create.close') }}"
          class="{{ $focusRing }} focus:outline-hidden" type="button">
          <svg aria-hidden="true" class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
            <path
              d="M13.41 12 19 6.41A1 1 0 0 0 17.59 5L12 10.59 6.41 5A1 1 0 0 0 5 6.41L10.59 12 5 17.59A1 1 0 0 0 6.41 19L12 13.41 17.59 19A1 1 0 0 0 19 17.59Z" />
          </svg>
        </x-back::button>
      </div>

      <!-- Body (scrollable) -->
      <div class="flex-1 overflow-y-auto px-6 py-5" style="-webkit-overflow-scrolling: touch;">
        <form @submit.prevent="addDept" class="space-y-6" novalidate>
          <!-- Dept Code (REQUIRED) -->
          <div>
            <label class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium"
              for="dept-cd">{{ tenant_trans('create.text_099') }}<span class="text-red-600">*</span>
            </label>
            <div class="relative">
              <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                <svg aria-hidden="true" class="{{ $neutral['iconMuted'] ?? 'text-gray-400' }} h-4 w-4"
                  fill="currentColor" viewBox="0 0 24 24">
                  <path d="M20.59 13.41 12 22l-9-9V4h9l8.59 8.59a2 2 0 0 1 0 2.82ZM7 7a2 2 0 1 0 0 4 2 2 0 0 0 0-4Z" />
                </svg>
              </span>
              <x-back::input aria-describedby="dept-cd-error" autocomplete="off"
                class="focus:{{ $border['500'] ?? 'focus:border-indigo-500' }} focus:{{ $ring['200'] ?? 'focus:ring-indigo-200' }} pl-9 uppercase tracking-wider"
                id="dept-cd" inputmode="text" maxlength="255" name="dept_cd" pattern="[A-Za-z0-9\-]+"
                placeholder="{{ tenant_trans('create.text_103') }}" required title="A–Z, 0–9, -"
                x-bind:aria-invalid="!!formErrors.dept_cd"
                x-bind:class="formErrors.dept_cd ? 'border-red-500 focus:border-red-500 focus:ring-red-200 ring-1 ring-red-400' : ''"
                x-model="form.dept_cd" />
            </div>
            <p class="mt-1 text-sm text-red-500" id="dept-cd-error" x-show="formErrors.dept_cd"
              x-text="formErrors.dept_cd"></p>
            <p class="{{ $neutral['textSubtle'] ?? 'text-gray-400' }} mt-1 text-xs">
              {{ tenant_trans('create.text_100') }}</p>
          </div>

          <!-- Dept Name (REQUIRED) -->
          <div>
            <label class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium"
              for="dept-name">{{ tenant_trans('create.text_101') }}<span class="text-red-600">*</span>
            </label>
            <div class="relative">
              <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                <svg aria-hidden="true" class="{{ $neutral['iconMuted'] ?? 'text-gray-400' }} h-4 w-4"
                  fill="currentColor" viewBox="0 0 24 24">
                  <path d="M4 4h9l2 2h5v14H4V4Zm6 7H7V8h3v3Zm7 0h-4V8h4v3Z" />
                </svg>
              </span>
              <x-back::input aria-describedby="dept-name-error" autocomplete="off"
                class="focus:{{ $border['500'] ?? 'focus:border-indigo-500' }} focus:{{ $ring['200'] ?? 'focus:ring-indigo-200' }} pl-9"
                id="dept-name" maxlength="255" name="dept_name" placeholder="{{ tenant_trans('create.text_104') }}"
                required x-bind:aria-invalid="!!formErrors.dept_name"
                x-bind:class="formErrors.dept_name ? 'border-red-500 focus:border-red-500 focus:ring-red-200 ring-1 ring-red-400' : ''"
                x-model="form.dept_name" />
            </div>
            <p class="mt-1 text-sm text-red-500" id="dept-name-error" x-show="formErrors.dept_name"
              x-text="formErrors.dept_name"></p>
            <p class="{{ $neutral['textSubtle'] ?? 'text-gray-400' }} mt-1 text-xs">
              {{ tenant_trans('create.text_102') }}</p>
          </div>
          <x-back::textarea :error="'formErrors.note'" label="{{ tenant_trans('create.text_062') }}"
            placeholder="{{ tenant_trans('create.text_063') }}" x-model="form.note" />
          <!-- Spacer so last field isn't hidden behind footer -->
          <div class="h-2"></div>
        </form>
      </div>

      <!-- Footer (outside scroll area) -->
      <div class="{{ $neutral['border'] ?? 'border-gray-200' }} border-t bg-white/90 px-6 py-4 backdrop-blur-sm">
        <div class="flex justify-end gap-2">
          <x-back::button :on-click="'isAddDialogOpen = false'" :tone="'neutral'" class="{{ $focusRing }} focus:outline-hidden"
            type="button">{{ tenant_trans('create.cancel') }}</x-back::button>

          <x-back::button
            class="{{ $btn ?? ($bg['600'] ?? 'bg-emerald-600') . ' text-white inline-flex items-center justify-center rounded-md px-3.5 py-2 text-sm font-medium hover:brightness-95 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-offset-2' }} px-4 py-2"
            color
            on-click="$el.closest('[role=dialog]')?.querySelector('form')?.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }))"
            type="submit">{{ tenant_trans('create.text_059') }}</x-back::button>
        </div>
      </div>
    </div>
  </div>
</template>
