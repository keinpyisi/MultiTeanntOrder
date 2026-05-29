@php
  // Small helpers so we don't sprinkle array lookups everywhere
$focusRing = $theme['focus_ring'] ?? 'focus-visible:ring-2 focus-visible:ring-offset-2';
$iconWrap =
    ($bg['50'] ?? 'bg-emerald-50') .
    ' ' .
    ($text['600'] ?? 'text-emerald-600') .
    ' ' .
    ($ring['100'] ?? 'ring-emerald-100');
$inputFocus = 'focus:' . ($ring['200'] ?? 'ring-emerald-200') . ' focus:' . ($border['500'] ?? 'border-emerald-500');

// Safe fallbacks for CTA styles (if your layout already defines $btn / $btnGhost those will be used)
$btnSolid = $btn ?? 'rounded-md bg-emerald-600 px-4 py-2 text-white hover:brightness-95';
$btnGhostUi = $btnGhost ?? 'rounded-md border border-gray-300 bg-white px-4 py-2 text-gray-700 hover:bg-gray-50';
$req = '<span aria-hidden="true" class="text-red-600">*</span>';
@endphp
<template x-teleport="body">
  <!-- 商品ステータス登録モーダル -->
  <div @keydown.escape.window="isAddDialogOpen = false" aria-describedby="ps-desc" aria-labelledby="ps-title"
    aria-modal="true" class="fixed inset-0 z-[12200] flex items-center justify-center bg-black/60 backdrop-blur-[2px]"
    role="dialog" x-cloak x-show="isAddDialogOpen" x-transition:enter-end="opacity-100"
    x-transition:enter-start="opacity-0" x-transition:enter="duration-150 ease-out" x-transition:leave-end="opacity-0"
    x-transition:leave-start="opacity-100" x-transition:leave="duration-100 ease-in" x-trap.noscroll="isAddDialogOpen">
    <div @click.away="isAddDialogOpen = false"
      class="relative w-11/12 max-w-md overflow-hidden rounded-xl bg-white shadow-2xl ring-1 ring-black/5"
      x-init="$nextTick(() => $refs.psName?.focus())" x-transition:enter-end="opacity-100 scale-100 translate-y-0"
      x-transition:enter-start="opacity-0 scale-90 translate-y-1"
      x-transition:enter="duration-300 ease-[cubic-bezier(0.175,0.885,0.32,1.275)]"
      x-transition:leave-end="opacity-0 scale-95 translate-y-1"
      x-transition:leave-start="opacity-100 scale-100 translate-y-0" x-transition:leave="duration-200 ease-in">
      <!-- 閉じるボタン -->
      <button @click="isAddDialogOpen = false" aria-label="{{ tenant_trans('create.close') }}"
        class="{{ $focusRing }} shadow-xs focus:outline-hidden absolute right-3 top-3 inline-flex h-8 w-8 items-center justify-center rounded-md border border-gray-200 bg-white text-gray-500 hover:bg-gray-50 hover:text-gray-700"
        type="button" x-ref="psClose">
        <svg aria-hidden="true" class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
          <path
            d="M13.41 12 19 6.41A1 1 0 0 0 17.59 5L12 10.59 6.41 5A1 1 0 0 0 5 6.41L10.59 12 5 17.59A1 1 0 0 0 6.41 19L12 13.41 17.59 19A1 1 0 0 0 19 17.59Z" />
        </svg>
      </button>

      <!-- ヘッダー -->
      <div class="flex items-start gap-3 px-6 pt-6">
        <div class="{{ $iconWrap }} mt-0.5 inline-flex h-9 w-9 items-center justify-center rounded-full ring-1">
          <svg aria-hidden="true" class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24">
            <path
              d="M5 4h14a2 2 0 0 1 2 2v8h-2V6H5v12h7v2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2Zm13 10 1.79 1.79-4.79 4.8H13v-2.99l4.79-4.8L18 14Z" />
          </svg>
        </div>
        <div>
          <h3 class="text-lg font-semibold text-gray-900" id="ps-title">{{ tenant_trans('create.text_269') }}</h3>
          <p class="mt-0.5 text-sm text-gray-500" id="ps-desc">{{ tenant_trans('create.text_165') }}</p>
        </div>
      </div>

      <!-- 本文 -->
      <form @submit.prevent="addProductStatus" class="space-y-4 px-6 pb-4 pt-4" novalidate>
        <!-- ステータス名（必須） -->
        <div class="space-y-1">
          <label class="block text-sm font-medium text-gray-700"
            for="product_status">{{ tenant_trans('create.text_260') }}<span aria-hidden="true"
              class="text-red-500">*</span>
          </label>

          <input :aria-describedby="formErrors.product_status ? 'product_status_error' : 'product_status_hint'"
            :aria-invalid="!!formErrors.product_status"
            :class="formErrors.product_status ? 'border-red-500 ring-1 ring-red-400' : 'border-gray-300'"
            aria-required="true"
            class="{{ $inputFocus }} focus:outline-hidden w-full rounded-md border border-gray-200 px-3 py-2 text-sm placeholder:text-gray-400 focus:ring-2"
            id="product_status" maxlength="255" name="product_status"
            placeholder="{{ tenant_trans('create.text_276') }}" required type="text"
            x-model.trim="form.product_status" x-ref="psName" />

          <p class="text-xs text-gray-500" id="product_status_hint" x-show="!formErrors.product_status">
            {{ tenant_trans('create.text_270') }}</p>
          <p class="mt-1 text-sm text-red-500" id="product_status_error" x-show="formErrors.product_status"
            x-text="formErrors.product_status"></p>
        </div>

        {{-- 種別（公開/非公開 → 公開なら 発注/DL を設定） --}}
        <div class="space-y-3" x-data="{
            // default for Add
            get visibility() { return (this.form?.typeFlags?.PUBLIC ?? true) ? 'PUBLIC' : 'PRIVATE' },
            set visibility(val) {
                if (!this.form.typeFlags) this.form.typeFlags = { PUBLIC: true, ORDERABLE: true, DOWNLOADABLE: true };
                this.form.typeFlags.PUBLIC = (val === 'PUBLIC');
                if (val === 'PRIVATE') {
                    this.form.typeFlags.ORDERABLE = false;
                    this.form.typeFlags.DOWNLOADABLE = false;
                }
            },
        }">
          <label class="block text-sm font-medium text-gray-700">{{ tenant_trans('create.text_271') }}<span
              class="text-red-500">*</span></label>

          {{-- 1) 公開状態 --}}
          <fieldset class="rounded-md border border-gray-200 p-3">
            <legend class="mb-1 text-sm font-medium text-gray-700">{{ tenant_trans('create.text_272') }}</legend>
            <div class="grid grid-cols-2 gap-2">
              <label class="flex items-center gap-2 rounded-md border border-gray-200 p-2 hover:bg-gray-50">
                <input
                  class="{{ $text['600'] ?? 'text-emerald-600' }} focus:ring-{{ explode('-', $text['600'] ?? 'text-emerald-600')[1] }}-500 h-4 w-4"
                  name="add_visibility" type="radio" value="PUBLIC" x-model="visibility" />
                <span class="text-sm">{{ tenant_trans('edit.text_184') }}</span>
              </label>
              <label class="flex items-center gap-2 rounded-md border border-gray-200 p-2 hover:bg-gray-50">
                <input
                  class="{{ $text['600'] ?? 'text-emerald-600' }} focus:ring-{{ explode('-', $text['600'] ?? 'text-emerald-600')[1] }}-500 h-4 w-4"
                  name="add_visibility" type="radio" value="PRIVATE" x-model="visibility" />
                <span class="text-sm">{{ tenant_trans('edit.text_185') }}</span>
              </label>
            </div>
            <p class="mt-1 text-xs text-gray-500">{{ tenant_trans('create.text_273') }}</p>
          </fieldset>

          {{-- 2) 公開時のみ：発注可否 --}}
          <div x-show="form?.typeFlags?.PUBLIC" x-transition>
            <fieldset class="mt-3 rounded-md border border-gray-200 p-3">
              <legend class="mb-1 text-sm font-medium text-gray-700">{{ tenant_trans('create.text_274') }}</legend>
              <div class="grid grid-cols-2 gap-2">
                <label class="flex items-center gap-2 rounded-md border border-gray-200 p-2 hover:bg-gray-50">
                  <input :value="true"
                    class="{{ $text['600'] ?? 'text-emerald-600' }} focus:ring-{{ explode('-', $text['600'] ?? 'text-emerald-600')[1] }}-500 h-4 w-4"
                    name="add_orderable" type="radio" x-model="form.typeFlags.ORDERABLE" />
                  <span class="text-sm">{{ tenant_trans('edit.text_188') }}</span>
                </label>
                <label class="flex items-center gap-2 rounded-md border border-gray-200 p-2 hover:bg-gray-50">
                  <input :value="false"
                    class="{{ $text['600'] ?? 'text-emerald-600' }} focus:ring-{{ explode('-', $text['600'] ?? 'text-emerald-600')[1] }}-500 h-4 w-4"
                    name="add_orderable" type="radio" x-model="form.typeFlags.ORDERABLE" />
                  <span class="text-sm">{{ tenant_trans('edit.text_189') }}</span>
                </label>
              </div>
            </fieldset>

            {{-- 3) 公開時のみ：DL可否 --}}
            <fieldset class="mt-3 rounded-md border border-gray-200 p-3">
              <legend class="mb-1 text-sm font-medium text-gray-700">{{ tenant_trans('create.text_275') }}</legend>
              <div class="grid grid-cols-2 gap-2">
                <label class="flex items-center gap-2 rounded-md border border-gray-200 p-2 hover:bg-gray-50">
                  <input :value="true"
                    class="{{ $text['600'] ?? 'text-emerald-600' }} focus:ring-{{ explode('-', $text['600'] ?? 'text-emerald-600')[1] }}-500 h-4 w-4"
                    name="add_downloadable" type="radio" x-model="form.typeFlags.DOWNLOADABLE" />
                  <span class="text-sm">{{ tenant_trans('edit.text_191') }}</span>
                </label>
                <label class="flex items-center gap-2 rounded-md border border-gray-200 p-2 hover:bg-gray-50">
                  <input :value="false"
                    class="{{ $text['600'] ?? 'text-emerald-600' }} focus:ring-{{ explode('-', $text['600'] ?? 'text-emerald-600')[1] }}-500 h-4 w-4"
                    name="add_downloadable" type="radio" x-model="form.typeFlags.DOWNLOADABLE" />
                  <span class="text-sm">{{ tenant_trans('edit.text_192') }}</span>
                </label>
              </div>
            </fieldset>
          </div>

          {{-- submit JSON flags --}}
          <input :value="JSON.stringify(form.typeFlags || { PUBLIC: true, ORDERABLE: true, DOWNLOADABLE: true })"
            name="type" type="hidden" />

          {{-- validation message (optional) --}}
          <p class="mt-1 text-sm text-red-500" x-show="formErrors.type" x-text="formErrors.type"></p>
        </div>

        <!-- フッターアクション -->
        <div
          class="sticky bottom-0 -mx-6 mt-6 flex items-center justify-end gap-2 border-t bg-white/90 px-6 py-4 backdrop-blur-sm">
          <x-back::button :tone="'neutral'" class="{{ $focusRing }} focus:outline-hidden"
            on-click="isAddDialogOpen = false" type="button">{{ tenant_trans('create.cancel') }}</x-back::button>

          <x-back::button class="{{ $btnSolid }} shadow-xs inline-flex items-center" color type="submit">
            <svg aria-hidden="true" class="mr-2 h-5 w-5 animate-spin text-white" fill="none" viewBox="0 0 24 24"
              x-show="loading">
              <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="4"
                stroke="currentColor">
              </circle>
              <path class="opacity-75" d="M4 12a8 8 0 0 1 8-8v8z" fill="currentColor"></path>
            </svg>{{ tenant_trans('create.register') }}</x-back::button>
        </div>
      </form>
    </div>
  </div>
</template>
