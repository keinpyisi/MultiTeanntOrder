@php
  $focusRing = $theme['focus_ring'] ?? 'focus-visible:ring-2 focus-visible:ring-offset-2';
@endphp
<template x-teleport="body">
  <!-- Create Service Modal (themed + components + Alpine-safe) -->
  <div @click.away="isAddDialogOpen = false" aria-labelledby="service-create-title" aria-modal="true"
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
        <div>
          <h3 class="text-lg font-semibold" id="service-create-title">{{ tenant_trans('create.text_073') }}</h3>
          <p class="{{ $neutral['textMuted'] ?? 'text-gray-500' }} mt-1 text-sm">
            ※ <span class="font-semibold text-red-600">＊</span>{{ tenant_trans('create.text_074') }}</p>
        </div>
        <x-back::button :tone="'neutral'" aria-label="{{ tenant_trans('create.close') }}"
          class="{{ $focusRing }} focus:outline-hidden" on-click="isAddDialogOpen = false" type="button">
          <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
            <path
              d="M13.41 12 19 6.41A1 1 0 0 0 17.59 5L12 10.59 6.41 5A1 1 0 0 0 5 6.41L10.59 12 5 17.59A1 1 0 0 0 6.41 19L12 13.41 17.59 19A1 1 0 0 0 19 17.59Z" />
          </svg>
        </x-back::button>
      </div>

      <!-- Body -->
      <div class="px-6 py-5">
        <form @submit.prevent="addDelivery" class="space-y-6" novalidate>
          <!-- サービス名（必須） -->
          <div>
            <label class="mb-1 block text-sm font-medium"
              for="svc-service_name">{{ tenant_trans('create.text_075') }}<span class="text-red-600">*</span>
            </label>
            <x-back::input
              class="placeholder:{{ $neutral['textSubtle'] ?? 'text-gray-400' }} focus:{{ $border['500'] ?? 'focus:border-indigo-500' }} focus:{{ $ring['200'] ?? 'focus:ring-indigo-200' }} w-full rounded-md border border-gray-200 px-3 py-2 text-sm"
              id="svc-service_name" maxlength="255" name="service_name"
              placeholder="{{ tenant_trans('create.text_084') }}" required
              x-bind:aria-invalid="!!formErrors.service_name"
              x-bind:class="formErrors.service_name ? 'border-red-500 focus:border-red-500 focus:ring-red-200 ring-1 ring-red-400' :
                  ''"
              x-model="form.service_name" />
            <p class="mt-1 text-sm text-red-500" x-show="formErrors.service_name" x-text="formErrors.service_name"></p>
          </div>

          <!-- 説明 -->
          <div>
            <label class="mb-1 block text-sm font-medium"
              for="svc-description">{{ tenant_trans('create.text_076') }}</label>
            <x-back::input
              class="placeholder:{{ $neutral['textSubtle'] ?? 'text-gray-400' }} focus:{{ $border['500'] ?? 'focus:border-indigo-500' }} focus:{{ $ring['200'] ?? 'focus:ring-indigo-200' }} w-full rounded-md border border-gray-200 px-3 py-2 text-sm"
              id="svc-description" maxlength="255" name="description"
              placeholder="{{ tenant_trans('create.text_085') }}" x-bind:aria-invalid="!!formErrors.description"
              x-bind:class="formErrors.description ? 'border-red-500 focus:border-red-500 focus:ring-red-200 ring-1 ring-red-400' : ''"
              x-model="form.description" />
            <p class="mt-1 text-sm text-red-500" x-show="formErrors.description" x-text="formErrors.description"></p>
          </div>

          <!-- API エンドポイント -->
          <div>
            <label class="mb-1 block text-sm font-medium" for="svc-api">{{ tenant_trans('create.text_077') }}</label>
            <x-back::input
              class="placeholder:{{ $neutral['textSubtle'] ?? 'text-gray-400' }} focus:{{ $border['500'] ?? 'focus:border-indigo-500' }} focus:{{ $ring['200'] ?? 'focus:ring-indigo-200' }} w-full rounded-md border border-gray-200 px-3 py-2 text-sm"
              id="svc-api" maxlength="255" name="api" placeholder="https://api.example.com/v1/deliveries"
              type="url" x-bind:aria-invalid="!!formErrors.api"
              x-bind:class="formErrors.api ? 'border-red-500 focus:border-red-500 focus:ring-red-200 ring-1 ring-red-400' : ''"
              x-model="form.api" />
            <p class="mt-1 text-sm text-red-500" x-show="formErrors.api" x-text="formErrors.api"></p>
          </div>

          <!-- API キー -->
          <div>
            <label class="mb-1 block text-sm font-medium"
              for="svc-request_key">{{ tenant_trans('create.text_078') }}</label>
            <x-back::input
              class="placeholder:{{ $neutral['textSubtle'] ?? 'text-gray-400' }} focus:{{ $border['500'] ?? 'focus:border-indigo-500' }} focus:{{ $ring['200'] ?? 'focus:ring-indigo-200' }} w-full rounded-md border border-gray-200 px-3 py-2 text-sm"
              id="svc-request_key" maxlength="255" name="request_key"
              placeholder="{{ tenant_trans('create.text_086') }}" x-bind:aria-invalid="!!formErrors.request_key"
              x-bind:class="formErrors.request_key ? 'border-red-500 focus:border-red-500 focus:ring-red-200 ring-1 ring-red-400' : ''"
              x-model="form.request_key" />
            <p class="mt-1 text-sm text-red-500" x-show="formErrors.request_key" x-text="formErrors.request_key"></p>
          </div>

          <!-- HTTP メソッド -->
          <div>
            <label class="mb-1 block text-sm font-medium"
              for="http-method">{{ tenant_trans('create.text_079') }}</label>
            <select
              class="{{ $neutral['border'] ?? 'border-gray-300' }} focus:{{ $border['500'] ?? 'focus:border-indigo-500' }} focus:{{ $ring['200'] ?? 'focus:ring-indigo-200' }} w-full rounded-md border border-gray-200 p-2 text-sm"
              id="http-method" name="method" x-model="form.method">
              <option value="">{{ tenant_trans('create.text_080') }}</option>
              <option value="GET">GET</option>
              <option value="POST">POST</option>
              <option value="PUT">PUT</option>
              <option value="DELETE">DELETE</option>
              <option value="OPTIONS">OPTIONS</option>
              <option value="PATCH">PATCH</option>
            </select>
            <p class="mt-1 text-sm text-red-500" x-show="formErrors.method" x-text="formErrors.method"></p>
          </div>

          <!-- 動的パラメータ（任意｜配列） -->
          <div>
            <div class="mb-2 flex items-center justify-between">
              <label class="text-sm font-medium">{{ tenant_trans('create.text_081') }}</label>
              <x-back::button
                class="{{ $text['600'] ?? 'text-indigo-600' }} rounded-md px-2 py-1 text-sm hover:underline"
                on-click="addParam()" type="button">{{ tenant_trans('create.text_082') }}</x-back::button>
            </div>

            <div class="overflow-x-auto">
              <template :key="index" x-for="(entry, index) in paramEntries">
                <div class="mb-2 flex min-w-[420px] items-center gap-2">
                  <!-- キー -->
                  <x-back::input
                    class="{{ $neutral['border'] ?? 'border-gray-300' }} placeholder:{{ $neutral['textSubtle'] ?? 'text-gray-400' }} focus:{{ $border['500'] ?? 'focus:border-indigo-500' }} focus:{{ $ring['200'] ?? 'focus:ring-indigo-200' }} w-1/3 rounded-md border border-gray-200 px-3 py-2 text-sm"
                    placeholder="{{ tenant_trans('create.text_087') }}" x-model="entry.key" />
                  <!-- 値 -->
                  <x-back::input
                    class="{{ $neutral['border'] ?? 'border-gray-300' }} placeholder:{{ $neutral['textSubtle'] ?? 'text-gray-400' }} focus:{{ $border['500'] ?? 'focus:border-indigo-500' }} focus:{{ $ring['200'] ?? 'focus:ring-indigo-200' }} w-2/3 rounded-md border border-gray-200 px-3 py-2 text-sm"
                    placeholder="{{ tenant_trans('create.text_088') }}" x-model="entry.value" />

                  <x-back::button class="rounded-md px-2 py-1 text-sm text-red-600 hover:bg-red-50"
                    on-click="removeParam(index)"
                    type="button">{{ tenant_trans('create.text_083') }}</x-back::button>
                </div>
              </template>
            </div>

            <p class="mt-1 text-sm text-red-500" x-show="formErrors.param" x-text="formErrors.param"></p>
          </div>

          <!-- Divider -->
          <div class="{{ $neutral['border'] ?? 'bg-gray-100' }} h-px"></div>

          <!-- Buttons (sticky-ish footer within modal) -->
          <div
            class="{{ $neutral['border'] ?? 'border-gray-200' }} sticky bottom-0 -mx-6 -mb-5 mt-2 border-t bg-white/90 px-6 py-4 backdrop-blur-sm">
            <div class="flex justify-end gap-2">
              {{-- キャンセル --}}
              <x-back::button :tone="'neutral'" class="{{ $focusRing }} focus:outline-hidden"
                on-click="isAddDialogOpen = false"
                type="button">{{ tenant_trans('create.cancel') }}</x-back::button>

              {{-- 登録 --}}
              <x-back::button
                class="{{ $btn ?? ($bg['600'] ?? 'bg-emerald-600') . ' text-white inline-flex items-center justify-center rounded-md px-3.5 py-2 text-sm font-medium hover:brightness-95 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-offset-2' }} px-4 py-2"
                color type="submit">{{ tenant_trans('create.text_059') }}</x-back::button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>
