@php
  $focusRing = $theme['focus_ring'] ?? 'focus-visible:ring-2 focus-visible:ring-offset-2';
  $focusBorder500 = $border['500'] ?? 'focus:border-emerald-500';
  $focusRing200 = $ring['200'] ?? 'focus:ring-emerald-200';

  $btnPrimary = $btn ?? 'bg-emerald-600 text-white rounded-md px-4 py-2 hover:brightness-95';
  $btnGhostUi = $btnGhost ?? 'rounded-md border border-gray-300 bg-white px-4 py-2 text-gray-700 hover:bg-gray-50';
@endphp
<template x-teleport="body">
  <!-- サプライヤー編集モーダル -->
  <div @click.self="isEditDialogOpen = false" @keydown.escape.window="isEditDialogOpen = false"
    aria-labelledby="supplier-edit-title" aria-modal="true"
    class="fixed inset-0 z-[12200] flex items-center justify-center bg-black/60 backdrop-blur-[2px]" role="dialog"
    x-cloak x-show="isEditDialogOpen" x-trap.noscroll="isEditDialogOpen">
    <div @click.away="isEditDialogOpen = false"
      class="w-full max-w-md rounded-lg bg-white p-6 shadow-2xl ring-1 ring-black/5 transition-all"
      x-transition:enter-end="opacity-100 scale-100 translate-y-0"
      x-transition:enter-start="opacity-0 scale-95 translate-y-1" x-transition:enter="ease-out duration-300"
      x-transition:leave-end="opacity-0 scale-95 translate-y-1"
      x-transition:leave-start="opacity-100 scale-100 translate-y-0" x-transition:leave="ease-in duration-200">
      <!-- Header -->
      <div class="mb-4 flex items-center justify-between">
        <h3 class="text-lg font-semibold" id="supplier-edit-title">{{ tenant_trans('edit.text_257') }}</h3>
        <x-back::button :tone="'neutral'" @click="isEditDialogOpen = false"
          aria-label="{{ tenant_trans('edit.close') }}" class="{{ $focusRing }} focus:outline-hidden" type="button">
          ×
        </x-back::button>
      </div>

      <!-- Form -->
      <form @submit.prevent="updateSupplier()" class="space-y-4" id="supplierEditForm" novalidate>
        <input type="hidden" x-model="formEdit.supplier_key">
        <input type="hidden" x-model="formEdit.supplier_id">

        <div>
          <label class="mb-1 block text-sm font-medium"
            for="supplier_name_edit">{{ tenant_trans('edit.text_258') }}<span aria-hidden="true"
              class="text-red-600">*</span>
          </label>
          <input :aria-invalid="!!formErrorsEdit?.supplier_name"
            :class="formErrorsEdit?.supplier_name ? 'border-red-500 ring-1 ring-red-400' : 'border-gray-300'"
            autocomplete="name"
            class="{{ $focusBorder500 }} {{ $focusRing200 }} focus:outline-hidden w-full rounded-md border border-gray-200 p-2 placeholder:text-gray-400 focus:ring-2"
            id="supplier_name_edit" maxlength="255" required type="text" x-model.trim="formEdit.supplier_name" />
          <div class="mt-1 flex items-center justify-between">
            <p class="text-sm text-red-500" x-show="formErrorsEdit?.supplier_name"
              x-text="formErrorsEdit.supplier_name">
            </p>
            <p class="text-xs text-gray-400" x-text="(formEdit.supplier_name?.length || 0) + '/255'"></p>
          </div>
        </div>

        <!-- 区分（本部 / 営業部） -->
        <div class="border-t pt-4">
          <span class="mb-1 block text-sm font-medium">区分</span>
          <p class="mb-2 text-xs text-gray-500">営業部を選ぶと、本部のみのサプライヤーから紐付けを複数選べます。</p>
          <div aria-label="区分" class="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:gap-6" role="radiogroup">
            <label class="{{ $focusRing }} inline-flex cursor-pointer items-center gap-2 rounded-md py-1 text-sm">
              <input @change="onCategoryKindChange('edit')"
                class="{{ $focusBorder500 }} {{ $focusRing200 }} text-emerald-600 focus:ring-2"
                name="supplier_category_kind_edit" type="radio" value="honbu" x-model="formEdit.category_kind" />
              <span>本部</span>
            </label>
            <label class="{{ $focusRing }} inline-flex cursor-pointer items-center gap-2 rounded-md py-1 text-sm">
              <input @change="onCategoryKindChange('edit')"
                class="{{ $focusBorder500 }} {{ $focusRing200 }} text-emerald-600 focus:ring-2"
                name="supplier_category_kind_edit" type="radio" value="eigyoubu" x-model="formEdit.category_kind" />
              <span>営業部</span>
            </label>
          </div>

          <div class="mt-3" x-show="formEdit.category_kind === 'eigyoubu'" x-transition>
            <p class="mb-2 text-xs text-gray-500">区分が「本部のみ」のサプライヤーのみ表示されます。</p>
            <x-back::select-multi :prob="5" error="formErrorsEdit.linked_honbu_supplier_ids"
              label="紐付け本部（サプライヤー・複数選択）" model="formEdit.linked_honbu_supplier_ids"
              options-variable="honbuParentOptionsById" />
          </div>
        </div>

        <!-- 計上設定 -->
        <div class="border-t pt-4">
          <h4 class="mb-2 text-sm font-semibold text-gray-700">{{ tenant_trans('edit.text_128') }}</h4>

          <label class="mb-1 block text-sm font-medium">{{ tenant_trans('edit.text_259') }}</label>
          <select class="w-full rounded-md border border-gray-300 p-2" x-model="formEdit.billing_closing_day">
            <option value="">{{ tenant_trans('edit.text_129') }}</option>
            <option value="99">{{ tenant_trans('edit.text_134') }}</option>
            @for ($d = 1; $d <= 31; $d++)
              <option value="{{ $d }}">{{ $d }}日</option>
            @endfor
          </select>

          <div class="mt-3 grid grid-cols-2 gap-3">
            <div>
              <label class="mb-1 block text-sm font-medium">{{ tenant_trans('edit.text_161') }}</label>
              <select class="w-full rounded-md border border-gray-300 p-2" x-model="formEdit.billing_rule_month_offset">
                <option value="0">{{ tenant_trans('edit.text_131') }}</option>
                <option value="1">{{ tenant_trans('edit.text_132') }}</option>
              </select>
            </div>

            <div>
              <label class="mb-1 block text-sm font-medium">{{ tenant_trans('edit.text_162') }}</label>
              <select class="w-full rounded-md border border-gray-300 p-2" x-model="formEdit.billing_rule_day">
                <option value="">{{ tenant_trans('edit.text_129') }}</option>
                <option value="99">{{ tenant_trans('edit.text_134') }}</option>
                @for ($d = 1; $d <= 31; $d++)
                  <option value="{{ $d }}">{{ $d }}日</option>
                @endfor
              </select>
            </div>
          </div>
        </div>

        <div>
          <label class="mb-1 block text-sm font-medium"
            for="supplier_note_edit">{{ tenant_trans('edit.remarks') }}</label>
          <textarea :aria-invalid="!!formErrorsEdit?.note"
            :class="formErrorsEdit?.note ? 'border-red-500 ring-1 ring-red-400' : 'border-gray-300'"
            class="{{ $focusBorder500 }} {{ $focusRing200 }} focus:outline-hidden w-full rounded-md border border-gray-200 p-2 focus:ring-2"
            id="supplier_note_edit" maxlength="255" rows="3" x-model.trim="formEdit.note"></textarea>

          <div class="mt-1 flex items-center justify-between">
            <p class="text-sm text-red-500" x-show="formErrorsEdit?.note" x-text="formErrorsEdit.note"></p>
            <p class="text-xs text-gray-400" x-text="(formEdit.note?.length || 0) + '/255'"></p>
          </div>
        </div>

        <div class="mt-6 flex justify-end gap-2">
          <x-back::button :tone="'neutral'" @click="isEditDialogOpen = false"
            class="{{ $focusRing }} focus:outline-hidden"
            type="button">{{ tenant_trans('edit.cancel') }}</x-back::button>
          <x-back::button class="{{ $btnPrimary }}"
            type="submit">{{ tenant_trans('edit.update') }}</x-back::button>
        </div>
      </form>
    </div>
  </div>
</template>
