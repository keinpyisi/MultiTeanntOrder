@php
  $focusRing = $theme['focus_ring'] ?? 'focus-visible:ring-2 focus-visible:ring-offset-2';
@endphp
<template x-teleport="body">
  {{-- Delivery Time Edit Dialog (themed + components + Alpine-safe) --}}
  <div @click.away="isEditDialogOpen = false" aria-labelledby="delivery-time-edit-title" aria-modal="true"
    class="fixed inset-0 z-[12200] flex items-center justify-center bg-black/60 backdrop-blur-[2px]" role="dialog"
    tabindex="-1" x-cloak x-show="isEditDialogOpen" x-transition:enter-end="opacity-100"
    x-transition:enter-start="opacity-0" x-transition:enter="duration-200 ease-out" x-transition:leave-end="opacity-0"
    x-transition:leave-start="opacity-100" x-transition:leave="duration-150 ease-in">
    <!-- Dialog -->
    <div
      class="{{ $surface['card'] ?? 'bg-white' }} max-h-[90vh] w-full max-w-md origin-center overflow-y-auto rounded-xl p-0 shadow-2xl ring-1 ring-black/5 transition-all will-change-transform motion-reduce:transform-none motion-reduce:transition-none"
      x-transition:enter-end="opacity-100 scale-100 translate-y-0"
      x-transition:enter-start="opacity-0 scale-75 translate-y-1"
      x-transition:enter="duration-300 ease-[cubic-bezier(0.175,0.885,0.32,1.275)]"
      x-transition:leave-end="opacity-0 scale-90 translate-y-1"
      x-transition:leave-start="opacity-100 scale-100 translate-y-0" x-transition:leave="duration-200 ease-in">
      <!-- Header -->
      <div class="{{ $neutral['border'] ?? 'border-gray-200' }} flex items-start gap-3 border-b px-6 py-5">
        <div
          class="{{ $bg['50'] ?? 'bg-indigo-50' }} {{ $ring['100'] ?? 'ring-indigo-100' }} mt-0.5 rounded-lg p-2 ring-1">
          <!-- clock icon -->
          <svg aria-hidden="true" class="{{ $text['600'] ?? 'text-indigo-600' }} h-5 w-5" fill="currentColor"
            viewBox="0 0 24 24">
            <path
              d="M12 2a10 10 0 1 0 10 10A10.011 10.011 0 0 0 12 2Zm1 11h5a1 1 0 0 0 0-2h-4V7a1 1 0 0 0-2 0v5a1 1 0 0 0 1 1Z" />
          </svg>
        </div>
        <div class="flex-1">
          <h3 class="text-lg font-semibold" id="delivery-time-edit-title">{{ tenant_trans('edit.text_068') }}</h3>
          <p class="{{ $neutral['textMuted'] ?? 'text-gray-500' }} mt-1 text-sm">
            <span class="font-semibold text-red-600">＊</span>{{ tenant_trans('edit.text_069') }}
          </p>
        </div>

        <!-- Close -->
        <x-back::button :on-click="'isEditDialogOpen = false'" :tone="'neutral'" aria-label="{{ tenant_trans('edit.close') }}"
          class="{{ $focusRing }} focus:outline-hidden" type="button">
          <svg aria-hidden="true" class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
            <path
              d="M13.41 12l4.3-4.29a1 1 0 1 0-1.42-1.42L12 10.59 7.71 6.29a1 1 0 1 0-1.42 1.42L10.59 12l-4.3 4.29a1 1 0 1 0 1.42 1.42L12 13.41l4.29 4.3a1 1 0 0 0 1.42-1.42Z" />
          </svg>
        </x-back::button>
      </div>

      <!-- Body -->
      <div class="px-6 py-5">
        <!-- Edit Form -->
        <form @submit.prevent="updateDeliveryTimes" class="space-y-6" novalidate>
          <!-- Delivery Time (REQUIRED) -->
          <div>
            <label class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium"
              for="delivery-time-edit">{{ tenant_trans('edit.text_070') }}<span class="text-red-600">*</span>
            </label>
            <div class="relative">
              <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                <!-- time icon -->
                <svg aria-hidden="true" class="{{ $neutral['iconMuted'] ?? 'text-gray-400' }} h-4 w-4"
                  fill="currentColor" viewBox="0 0 24 24">
                  <path
                    d="M12 2a10 10 0 1 0 10 10A10.011 10.011 0 0 0 12 2Zm1 11h4a1 1 0 0 0 0-2h-3V7a1 1 0 0 0-2 0v5a1 1 0 0 0 1 1Z" />
                </svg>
              </span>

              <x-back::input aria-describedby="delivery-time-edit-error" autocomplete="off"
                class="focus:{{ $border['500'] ?? 'focus:border-indigo-500' }} focus:{{ $ring['200'] ?? 'focus:ring-indigo-200' }} pl-9"
                id="delivery-time-edit" maxlength="255" name="delivery_time"
                placeholder="{{ tenant_trans('edit.text_075') }}" required
                x-bind:aria-invalid="!!formErrors.delivery_time"
                x-bind:class="formErrors.delivery_time ?
                    'border-red-500 focus:border-red-500 focus:ring-red-200 ring-1 ring-red-400' :
                    ''"
                x-model="form.delivery_time" />
            </div>
            <p class="mt-1 text-sm text-red-500" id="delivery-time-edit-error" x-show="formErrors.delivery_time"
              x-text="formErrors.delivery_time"></p>
            <p class="{{ $neutral['textSubtle'] ?? 'text-gray-400' }} mt-1 text-xs">例：09:00–12:00、13:00–15:00</p>
          </div>

          <!-- Delivery Time Cost (REQUIRED, integer) -->
          <div>
            <label class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium"
              for="delivery-time-cost-edit">{{ tenant_trans('edit.text_071') }}<span class="text-red-600">*</span>
            </label>
            <div class="relative">
              <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                <!-- currency icon -->
                <svg aria-hidden="true" class="{{ $neutral['iconMuted'] ?? 'text-gray-400' }} h-4 w-4"
                  fill="currentColor" viewBox="0 0 24 24">
                  <path
                    d="M12 3a1 1 0 0 1 1 1v1.055a5 5 0 0 1 4 4.945h-2a3 3 0 0 0-3-3 3.5 3.5 0 0 0 0 7 3 3 0 0 1 3 3h-2a1 1 0 0 1-2 0h-1a3 3 0 0 1 0-6 1 1 0 0 0 0-2h-1a1 1 0 0 1 0-2h1a1 1 0 0 1 1-1Z" />
                </svg>
              </span>

              <x-back::input aria-describedby="delivery-cost-edit-error" autocomplete="off"
                class="focus:{{ $border['500'] ?? 'focus:border-indigo-500' }} focus:{{ $ring['200'] ?? 'focus:ring-indigo-200' }} pl-9"
                id="delivery-time-cost-edit" inputmode="numeric" name="delivery_time_cost" pattern="[0-9]*"
                placeholder="{{ tenant_trans('edit.text_076') }}" required step="1" type="number"
                x-bind:aria-invalid="!!formErrors.delivery_time_cost"
                x-bind:class="formErrors.delivery_time_cost ?
                    'border-red-500 focus:border-red-500 focus:ring-red-200 ring-1 ring-red-400' : ''"
                x-model.number="form.delivery_time_cost" />
            </div>
            <p class="mt-1 text-sm text-red-500" id="delivery-cost-edit-error" x-show="formErrors.delivery_time_cost"
              x-text="formErrors.delivery_time_cost"></p>
            <p class="{{ $neutral['textSubtle'] ?? 'text-gray-400' }} mt-1 text-xs">
              {{ tenant_trans('edit.text_072') }}
            </p>
          </div>

          <!-- Service Select (optional) -->
          <div>
            <label class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium"
              for="service-select-edit">{{ tenant_trans('edit.text_073') }}<span class="text-red-600">*</span>
            </label>
            <div
              class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} rounded-lg border">
              <div
                class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $neutral['textMuted'] ?? 'text-gray-500' }} border-b px-3 py-2 text-xs">
                {{ tenant_trans('edit.text_074') }}</div>
              <div class="p-3">
                <select
                  class="{{ $neutral['border'] ?? 'border-gray-200' }} focus:{{ $border['500'] ?? 'focus:border-indigo-500' }} focus:{{ $ring['200'] ?? 'focus:ring-indigo-200' }} w-full rounded-md border border-gray-200 p-2 text-sm"
                  id="service-select-edit" name="delivery_id" x-model="form.delivery_id">
                  <option value="">{{ tenant_trans('edit.text_021') }}</option>
                  <template :key="delivery.delivery_id" x-for="delivery in availableDeliveries">
                    <option :value="delivery.delivery_id" x-text="delivery.service_name"></option>
                  </template>
                </select>
              </div>
            </div>
          </div>

          <!-- Divider -->
          <div class="{{ $neutral['border'] ?? 'bg-gray-100' }} h-px"></div>

          <!-- Actions (sticky footer) -->
          <div
            class="{{ $neutral['border'] ?? 'border-gray-200' }} sticky bottom-0 -mx-6 -mb-5 mt-2 border-t bg-white/90 px-6 py-4 backdrop-blur-sm">
            <div class="flex items-center justify-end gap-2">
              {{-- Cancel --}}
              <x-back::button :on-click="'isEditDialogOpen = false'" :tone="'neutral'" class="{{ $focusRing }} focus:outline-hidden"
                type="button">{{ tenant_trans('edit.cancel') }}</x-back::button>

              {{-- Update --}}
              <x-back::button
                class="{{ $btn ?? ($bg['600'] ?? 'bg-emerald-600') . ' text-white inline-flex items-center justify-center rounded-md px-3.5 py-2 text-sm font-medium hover:brightness-95 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-offset-2' }} px-4 py-2"
                color type="submit">{{ tenant_trans('edit.text_034') }}</x-back::button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>
