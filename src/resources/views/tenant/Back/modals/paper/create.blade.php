@php
  $focusRing = $theme['focus_ring'] ?? 'focus-visible:ring-2 focus-visible:ring-offset-2';
@endphp
<template x-teleport="body">
  {{-- Add Paper Modal (themed + components + Alpine-safe) --}}
  <div @click.away="isAddDialogOpen = false" aria-labelledby="paper-add-title" aria-modal="true"
    class="fixed inset-0 z-[12200] flex items-center justify-center bg-black/60 backdrop-blur-[2px]" role="dialog"
    tabindex="-1" x-cloak x-show="isAddDialogOpen" x-transition:enter-end="opacity-100"
    x-transition:enter-start="opacity-0" x-transition:enter="duration-200 ease-out" x-transition:leave-end="opacity-0"
    x-transition:leave-start="opacity-100" x-transition:leave="duration-150 ease-in">
    <div
      class="{{ $surface['card'] ?? 'bg-white' }} max-h-[90vh] w-full max-w-md origin-center overflow-y-auto rounded-xl p-0 shadow-2xl ring-1 ring-black/5 transition-all will-change-transform motion-reduce:transform-none motion-reduce:transition-none"
      x-transition:enter-end="opacity-100 scale-100 translate-y-0"
      x-transition:enter-start="opacity-0 scale-75 translate-y-1"
      x-transition:enter="duration-300 ease-[cubic-bezier(0.175,0.885,0.32,1.275)]"
      x-transition:leave-end="opacity-0 scale-90 translate-y-1"
      x-transition:leave-start="opacity-100 scale-100 translate-y-0" x-transition:leave="duration-200 ease-in">
      <!-- Header -->
      <div class="{{ $neutral['border'] ?? 'border-gray-200' }} flex items-start justify-between border-b px-6 py-5">
        <div class="flex items-start gap-3">
          <div
            class="{{ $bg['50'] ?? 'bg-indigo-50' }} {{ $ring['100'] ?? 'ring-indigo-100' }} mt-0.5 rounded-lg p-2 ring-1">
            <!-- paper/document icon -->
            <svg aria-hidden="true" class="{{ $text['600'] ?? 'text-indigo-600' }} h-5 w-5" fill="currentColor"
              viewBox="0 0 24 24">
              <path d="M6 2h7l5 5v13a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2Zm7 1v4h4" />
            </svg>
          </div>
          <div>
            <h3 class="text-lg font-semibold" id="paper-add-title">{{ tenant_trans('create.text_164') }}</h3>
            <p class="{{ $neutral['textMuted'] ?? 'text-gray-500' }} mt-1 text-sm">{{ tenant_trans('create.text_165') }}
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
        <form @submit.prevent="addPaper" class="space-y-6">
          <!-- 用紙名（必須） -->
          <div>
            <label class="mb-1.5 block text-sm font-medium" for="paper_name">{{ tenant_trans('create.text_166') }}<span
                aria-hidden="true" class="text-red-600">*</span>
              <span class="sr-only">{{ tenant_trans('create.text_167') }}</span>
            </label>
            <div class="relative">
              <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                <svg aria-hidden="true" class="{{ $neutral['iconMuted'] ?? 'text-gray-400' }} h-4 w-4"
                  fill="currentColor" viewBox="0 0 24 24">
                  <path d="M20.59 13.41 12 22l-9-9V4h9l8.59 8.59a2 2 0 0 1 0 2.82Z" />
                </svg>
              </span>
              <x-back::input aria-describedby="paper-name-error" aria-required="true" autocomplete="off"
                class="placeholder:{{ $neutral['textSubtle'] ?? 'text-gray-400' }} focus:{{ $border['500'] ?? 'focus:border-indigo-500' }} focus:{{ $ring['200'] ?? 'focus:ring-indigo-200' }} pl-9"
                id="paper_name" placeholder="{{ tenant_trans('create.text_180') }}" required
                x-bind:aria-invalid="!!formErrors.paper_name"
                x-bind:class="formErrors.paper_name ? 'border-red-500 focus:border-red-500 focus:ring-red-200 ring-1 ring-red-400' :
                    ''"
                x-model="form.paper_name" />
            </div>
            <p class="mt-1 text-sm text-red-500" id="paper-name-error" x-show="formErrors.paper_name"
              x-text="formErrors.paper_name"></p>
            <p class="{{ $neutral['textSubtle'] ?? 'text-gray-400' }} mt-1 text-xs">
              {{ tenant_trans('create.text_168') }}</p>
          </div>

          <!-- 用紙タイプ -->
          <div>
            <label class="mb-1.5 block text-sm font-medium"
              for="paper_type">{{ tenant_trans('create.text_169') }}</label>
            <div class="relative">
              <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                <svg aria-hidden="true" class="{{ $neutral['iconMuted'] ?? 'text-gray-400' }} h-4 w-4"
                  fill="currentColor" viewBox="0 0 24 24">
                  <path d="M4 5h16v4H4zM4 11h10v8H4z" />
                </svg>
              </span>
              <x-back::input aria-describedby="paper-type-error" autocomplete="off"
                class="placeholder:{{ $neutral['textSubtle'] ?? 'text-gray-400' }} focus:{{ $border['500'] ?? 'focus:border-indigo-500' }} focus:{{ $ring['200'] ?? 'focus:ring-indigo-200' }} pl-9"
                id="paper_type" placeholder="{{ tenant_trans('create.text_181') }}"
                x-bind:aria-invalid="!!formErrors.paper_type"
                x-bind:class="formErrors.paper_type ? 'border-red-500 focus:border-red-500 focus:ring-red-200 ring-1 ring-red-400' :
                    ''"
                x-model="form.paper_type" />
            </div>
            <p class="mt-1 text-sm text-red-500" id="paper-type-error" x-show="formErrors.paper_type"
              x-text="formErrors.paper_type"></p>
            <p class="{{ $neutral['textSubtle'] ?? 'text-gray-400' }} mt-1 text-xs">
              {{ tenant_trans('create.text_170') }}</p>
          </div>

          <!-- 用紙サイズ -->
          <div>
            <label class="mb-1.5 block text-sm font-medium"
              for="paper_size">{{ tenant_trans('create.text_171') }}</label>
            <div class="relative">
              <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                <svg aria-hidden="true" class="{{ $neutral['iconMuted'] ?? 'text-gray-400' }} h-4 w-4"
                  fill="currentColor" viewBox="0 0 24 24">
                  <path d="M3 7h18v4H3zM3 13h10v4H3z" />
                </svg>
              </span>
              <x-back::input aria-describedby="paper-size-error" autocomplete="off"
                class="placeholder:{{ $neutral['textSubtle'] ?? 'text-gray-400' }} focus:{{ $border['500'] ?? 'focus:border-indigo-500' }} focus:{{ $ring['200'] ?? 'focus:ring-indigo-200' }} pl-9"
                id="paper_size" placeholder="{{ tenant_trans('create.text_182') }}"
                x-bind:aria-invalid="!!formErrors.paper_size"
                x-bind:class="formErrors.paper_size ? 'border-red-500 focus:border-red-500 focus:ring-red-200 ring-1 ring-red-400' :
                    ''"
                x-model="form.paper_size" />
            </div>
            <p class="mt-1 text-sm text-red-500" id="paper-size-error" x-show="formErrors.paper_size"
              x-text="formErrors.paper_size"></p>
            <p class="{{ $neutral['textSubtle'] ?? 'text-gray-400' }} mt-1 text-xs">
              {{ tenant_trans('create.text_172') }}</p>
          </div>

          <!-- 表面印刷色 -->
          <div>
            <label class="mb-1.5 block text-sm font-medium"
              for="printing_color_front">{{ tenant_trans('create.text_173') }}</label>
            <div class="relative">
              <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                <svg aria-hidden="true" class="{{ $neutral['iconMuted'] ?? 'text-gray-400' }} h-4 w-4"
                  fill="currentColor" viewBox="0 0 24 24">
                  <path
                    d="M12 3a9 9 0 1 0 0 18h1a2 2 0 0 0 0-4h-2a1 1 0 0 1 0-2h3a2 2 0 1 0 0-4h-1a1 1 0 0 1 0-2h1a2 2 0 1 0 0-4h-2Z" />
                </svg>
              </span>
              <x-back::input aria-describedby="color-front-error" autocomplete="off"
                class="placeholder:{{ $neutral['textSubtle'] ?? 'text-gray-400' }} focus:{{ $border['500'] ?? 'focus:border-indigo-500' }} focus:{{ $ring['200'] ?? 'focus:ring-indigo-200' }} pl-9"
                id="printing_color_front" placeholder="{{ tenant_trans('create.text_183') }}"
                x-bind:aria-invalid="!!formErrors.printing_color_front"
                x-bind:class="formErrors.printing_color_front ?
                    'border-red-500 focus:border-red-500 focus:ring-red-200 ring-1 ring-red-400' : ''"
                x-model="form.printing_color_front" />
            </div>
            <p class="mt-1 text-sm text-red-500" id="color-front-error" x-show="formErrors.printing_color_front"
              x-text="formErrors.printing_color_front"></p>
            <p class="{{ $neutral['textSubtle'] ?? 'text-gray-400' }} mt-1 text-xs">
              {{ tenant_trans('create.text_174') }}</p>
          </div>

          <!-- 裏面印刷色 -->
          <div>
            <label class="mb-1.5 block text-sm font-medium"
              for="printing_color_back">{{ tenant_trans('create.text_175') }}</label>
            <div class="relative">
              <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                <svg aria-hidden="true" class="{{ $neutral['iconMuted'] ?? 'text-gray-400' }} h-4 w-4"
                  fill="currentColor" viewBox="0 0 24 24">
                  <path
                    d="M12 3a9 9 0 1 0 0 18h1a2 2 0 0 0 0-4h-2a1 1 0 0 1 0-2h3a2 2 0 1 0 0-4h-1a1 1 0 0 1 0-2h1a2 2 0 1 0 0-4h-2Z" />
                </svg>
              </span>
              <x-back::input aria-describedby="color-back-error" autocomplete="off"
                class="placeholder:{{ $neutral['textSubtle'] ?? 'text-gray-400' }} focus:{{ $border['500'] ?? 'focus:border-indigo-500' }} focus:{{ $ring['200'] ?? 'focus:ring-indigo-200' }} pl-9"
                id="printing_color_back" placeholder="{{ tenant_trans('create.text_184') }}"
                x-bind:aria-invalid="!!formErrors.printing_color_back"
                x-bind:class="formErrors.printing_color_back ?
                    'border-red-500 focus:border-red-500 focus:ring-red-200 ring-1 ring-red-400' : ''"
                x-model="form.printing_color_back" />
            </div>
            <p class="mt-1 text-sm text-red-500" id="color-back-error" x-show="formErrors.printing_color_back"
              x-text="formErrors.printing_color_back"></p>
          </div>

          <!-- 印刷機 -->
          <div>
            <label class="mb-1.5 block text-sm font-medium"
              for="printing_machine">{{ tenant_trans('create.text_176') }}</label>
            <div class="relative">
              <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                <svg aria-hidden="true" class="{{ $neutral['iconMuted'] ?? 'text-gray-400' }} h-4 w-4"
                  fill="currentColor" viewBox="0 0 24 24">
                  <path d="M7 3h10v4H7zM5 9h14a2 2 0 0 1 2 2v5h-4v4H7v-4H3v-5a2 2 0 0 1 2-2Z" />
                </svg>
              </span>
              <x-back::input aria-describedby="machine-error" autocomplete="off"
                class="placeholder:{{ $neutral['textSubtle'] ?? 'text-gray-400' }} focus:{{ $border['500'] ?? 'focus:border-indigo-500' }} focus:{{ $ring['200'] ?? 'focus:ring-indigo-200' }} pl-9"
                id="printing_machine" placeholder="{{ tenant_trans('create.text_185') }}"
                x-bind:aria-invalid="!!formErrors.printing_machine"
                x-bind:class="formErrors.printing_machine ?
                    'border-red-500 focus:border-red-500 focus:ring-red-200 ring-1 ring-red-400' : ''"
                x-model="form.printing_machine" />
            </div>
            <p class="mt-1 text-sm text-red-500" id="machine-error" x-show="formErrors.printing_machine"
              x-text="formErrors.printing_machine"></p>
          </div>

          <!-- 単価 (円)（必須） -->
          <div>
            <label class="mb-1.5 block text-sm font-medium"
              for="printing_unit_price">{{ tenant_trans('create.text_177') }}<span aria-hidden="true"
                class="text-red-600">*</span>
              <span class="sr-only">{{ tenant_trans('create.text_178') }}</span>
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
                id="printing_unit_price" inputmode="decimal" min="0"
                placeholder="{{ tenant_trans('create.text_186') }}" required step="0.01" type="number"
                x-bind:aria-invalid="!!formErrors.printing_unit_price"
                x-bind:class="formErrors.printing_unit_price ?
                    'border-red-500 focus:border-red-500 focus:ring-red-200 ring-1 ring-red-400' : ''"
                x-model.number="form.printing_unit_price" />
            </div>
            <p class="mt-1 text-sm text-red-500" id="unit-price-error" x-show="formErrors.printing_unit_price"
              x-text="formErrors.printing_unit_price"></p>
            <p class="{{ $neutral['textSubtle'] ?? 'text-gray-400' }} mt-1 text-xs">
              {{ tenant_trans('create.text_179') }}</p>
          </div>

          <!-- Divider -->
          <div class="{{ $neutral['border'] ?? 'bg-gray-100' }} h-px"></div>

          <!-- Actions (sticky footer) -->
          <div
            class="{{ $neutral['border'] ?? 'border-gray-200' }} sticky bottom-0 -mx-6 -mb-5 mt-2 border-t bg-white/90 px-6 py-4 backdrop-blur-sm">
            <div class="flex justify-end gap-2">
              {{-- キャンセル --}}
              <x-back::button :on-click="'isAddDialogOpen = false'" :tone="'neutral'" class="{{ $focusRing }} focus:outline-hidden"
                type="button">{{ tenant_trans('create.cancel') }}</x-back::button>

              {{-- 登録 --}}
              <x-back::button
                class="{{ $btn ?? ($bg['600'] ?? 'bg-emerald-600') . ' text-white inline-flex items-center justify-center rounded-md px-3.5 py-2 text-sm font-medium hover:brightness-95 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-offset-2' }} px-4 py-2"
                color type="submit">{{ tenant_trans('create.register') }}</x-back::button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>
