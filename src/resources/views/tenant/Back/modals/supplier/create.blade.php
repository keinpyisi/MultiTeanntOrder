@php
  // ===== Theme tokens (safe fallbacks) =====
  $focusRing = $theme['focus_ring'] ?? 'focus-visible:ring-2 focus-visible:ring-offset-2';
  $focusBorder500 = $border['500'] ?? 'focus:border-emerald-500';
  $focusRing200 = $ring['200'] ?? 'focus:ring-emerald-200';

  $btnPrimary = $btn ?? 'bg-emerald-600 text-white rounded-md px-4 py-2 hover:brightness-95';
  $btnGhostUi = $btnGhost ?? 'rounded-md border border-gray-300 bg-white px-4 py-2 text-gray-700 hover:bg-gray-50';

  $dangerText = $danger['text']['600'] ?? 'text-red-600';
  $dangerTextSm = $danger['text']['500'] ?? 'text-red-500';
  $errClass = ($danger['border']['500'] ?? 'border-red-500') . ' ring-1 ' . ($danger['ring']['400'] ?? 'ring-red-400');
@endphp
<template x-teleport="body">
  <!-- サプライヤー登録モーダル -->
  <div @click.self="isAddDialogOpen = false" @keydown.escape.window="isAddDialogOpen = false"
    aria-labelledby="supplier-add-title" aria-modal="true"
    class="fixed inset-0 z-[12200] flex items-center justify-center bg-black/60 backdrop-blur-[2px]" role="dialog"
    x-cloak x-show="isAddDialogOpen" x-trap.noscroll="isAddDialogOpen">
    <div @click.away="isAddDialogOpen = false"
      class="w-full max-w-md rounded-lg bg-white p-6 shadow-2xl ring-1 ring-black/5 transition-all"
      x-transition:enter-end="opacity-100 scale-100 translate-y-0"
      x-transition:enter-start="opacity-0 scale-95 translate-y-1" x-transition:enter="ease-out duration-300"
      x-transition:leave-end="opacity-0 scale-95 translate-y-1"
      x-transition:leave-start="opacity-100 scale-100 translate-y-0" x-transition:leave="ease-in duration-200">
      <!-- Header -->
      <div class="mb-4 flex items-center justify-between">
        <h3 class="text-lg font-semibold" id="supplier-add-title">{{ tenant_trans('create.text_340') }}</h3>
        <x-back::button :tone="'neutral'" aria-label="{{ tenant_trans('create.close') }}"
          class="{{ $focusRing }} focus:outline-hidden" type="button" x-on:click="isAddDialogOpen = false">
          ×
        </x-back::button>
      </div>

      <!-- Form -->
      <form @submit.prevent="addSupplier()" class="space-y-4" id="supplierAddForm" novalidate>
        <!-- サプライヤー名（必須） -->
        <div>
          <label class="mb-1 block text-sm font-medium"
            for="supplier_name_add">{{ tenant_trans('create.text_341') }}<span aria-hidden="true"
              class="{{ $dangerText }}">*</span>
          </label>

          <input :aria-invalid="!!(formErrorsAdd?.supplier_name)"
            :class="formErrorsAdd?.supplier_name ? '{{ $errClass }}' : 'border-gray-300'"
            aria-describedby="supplier_name_add_err" autocomplete="name"
            class="{{ $focusBorder500 }} {{ $focusRing200 }} focus:outline-hidden w-full rounded-md border border-gray-200 p-2 placeholder:text-gray-400 focus:ring-2"
            id="supplier_name_add" maxlength="255" name="supplier_name"
            placeholder="{{ tenant_trans('create.text_343') }}" required type="text"
            x-model.trim="formAdd.supplier_name" />

          <div class="mt-1 flex items-center justify-between">
            <p class="{{ $dangerTextSm }} text-sm" id="supplier_name_add_err" x-show="formErrorsAdd?.supplier_name"
              x-text="formErrorsAdd.supplier_name"></p>
            <p class="text-xs text-gray-400" x-text="(formAdd.supplier_name?.length || 0) + '/255'"></p>
          </div>
        </div>

        <!-- 区分（本部 / 営業部） -->
        <div class="border-t pt-4">
          <span class="mb-1 block text-sm font-medium">区分<span aria-hidden="true"
              class="{{ $dangerText }}">*</span></span>
          <p class="mb-2 text-xs text-gray-500">初期値は「本部」。営業部を選ぶと、本部のみのサプライヤーから紐付けを複数選べます。</p>
          <div aria-label="区分" class="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:gap-6" role="radiogroup">
            <label class="{{ $focusRing }} inline-flex cursor-pointer items-center gap-2 rounded-md py-1 text-sm">
              <input @change="onCategoryKindChange('add')"
                class="{{ $focusBorder500 }} {{ $focusRing200 }} text-emerald-600 focus:ring-2"
                name="supplier_category_kind_add" type="radio" value="honbu" x-model="formAdd.category_kind" />
              <span>本部</span>
            </label>
            <label class="{{ $focusRing }} inline-flex cursor-pointer items-center gap-2 rounded-md py-1 text-sm">
              <input @change="onCategoryKindChange('add')"
                class="{{ $focusBorder500 }} {{ $focusRing200 }} text-emerald-600 focus:ring-2"
                name="supplier_category_kind_add" type="radio" value="eigyoubu" x-model="formAdd.category_kind" />
              <span>営業部</span>
            </label>
          </div>

          <div class="mt-3" x-show="formAdd.category_kind === 'eigyoubu'" x-transition>
            <p class="mb-2 text-xs text-gray-500">区分が「本部のみ」のサプライヤーのみ表示されます。</p>
            <x-back::select-multi :prob="5" error="formErrorsAdd.linked_honbu_supplier_ids"
              label="紐付け本部（サプライヤー・複数選択）" model="formAdd.linked_honbu_supplier_ids"
              options-variable="honbuParentOptionsById" />
          </div>
        </div>

        <!-- 計上設定 -->
        <div class="border-t pt-4">
          <h4 class="mb-2 text-sm font-semibold text-gray-700">{{ tenant_trans('create.text_211') }}</h4>

          <!-- 締日 -->
          <label class="mb-1 block text-sm font-medium">{{ tenant_trans('create.text_342') }}</label>
          <select class="w-full rounded-md border border-gray-300 p-2" x-model="formAdd.billing_closing_day">
            <option value="">{{ tenant_trans('create.text_212') }}</option>
            <option value="99">{{ tenant_trans('create.text_217') }}</option>
            @for ($d = 1; $d <= 31; $d++)
              <option value="{{ $d }}">{{ $d }}日</option>
            @endfor
          </select>

          <!-- 計上日 -->
          <div class="mt-3 grid grid-cols-2 gap-3">
            <div>
              <label class="mb-1 block text-sm font-medium">{{ tenant_trans('create.text_247') }}</label>
              <select class="w-full rounded-md border border-gray-300 p-2" x-model="formAdd.billing_rule_month_offset">
                <option value="0">{{ tenant_trans('create.text_214') }}</option>
                <option value="1">{{ tenant_trans('create.text_215') }}</option>
              </select>
            </div>

            <div>
              <label class="mb-1 block text-sm font-medium">{{ tenant_trans('create.text_248') }}</label>
              <select class="w-full rounded-md border border-gray-300 p-2" x-model="formAdd.billing_rule_day">
                <option value="">{{ tenant_trans('create.text_212') }}</option>
                <option value="99">{{ tenant_trans('create.text_217') }}</option>
                @for ($d = 1; $d <= 31; $d++)
                  <option value="{{ $d }}">{{ $d }}日</option>
                @endfor
              </select>
            </div>
          </div>
        </div>

        <!-- 備考 -->
        <div>
          <label class="mb-1 block text-sm font-medium"
            for="supplier_note_add">{{ tenant_trans('create.remarks') }}</label>
          <textarea :class="formErrorsAdd?.note ? '{{ $errClass }}' : 'border-gray-300'"
            aria-describedby="supplier_note_add_err"
            class="{{ $focusBorder500 }} {{ $focusRing200 }} focus:outline-hidden w-full rounded-md border border-gray-200 p-2 focus:ring-2"
            id="supplier_note_add" maxlength="255" name="note" placeholder="{{ tenant_trans('create.text_344') }}"
            rows="3" x-model.trim="formAdd.note"></textarea>

          <div class="mt-1 flex items-center justify-between">
            <p class="{{ $dangerTextSm }} text-sm" id="supplier_note_add_err" x-show="formErrorsAdd?.note"
              x-text="formErrorsAdd.note"></p>
            <p class="text-xs text-gray-400" x-text="(formAdd.note?.length || 0) + '/255'"></p>
          </div>
        </div>

        <!-- Buttons -->
        <div class="mt-6 flex justify-end gap-2">
          <x-back::button :tone="'neutral'" class="{{ $focusRing }} focus:outline-hidden" type="button"
            x-on:click="isAddDialogOpen = false">{{ tenant_trans('create.cancel') }}</x-back::button>
          <x-back::button class="{{ $btnPrimary }}" type="submit"
            x-bind:disabled="!(formAdd.supplier_name && formAdd.supplier_name.trim().length)">{{ tenant_trans('create.register') }}</x-back::button>
        </div>
      </form>
    </div>
  </div>
</template>
