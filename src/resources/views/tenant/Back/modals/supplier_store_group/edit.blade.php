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
  <!-- 納品先店舗グループ編集モーダル -->
  <div @click.self="isEditDialogOpen = false" @keydown.escape.window="isEditDialogOpen = false"
    aria-labelledby="group-edit-title" aria-modal="true"
    class="fixed inset-0 z-[12200] flex items-center justify-center bg-black/60 backdrop-blur-[2px]" role="dialog"
    x-cloak x-show="isEditDialogOpen" x-trap.noscroll="isEditDialogOpen">
    <div @click.away="isEditDialogOpen = false"
      class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-lg bg-white p-6 shadow-2xl ring-1 ring-black/5 transition-all"
      x-transition:enter-end="opacity-100 scale-100 translate-y-0"
      x-transition:enter-start="opacity-0 scale-95 translate-y-1" x-transition:enter="ease-out duration-300"
      x-transition:leave-end="opacity-0 scale-95 translate-y-1"
      x-transition:leave-start="opacity-100 scale-100 translate-y-0" x-transition:leave="ease-in duration-200">
      <!-- Header -->
      <div class="mb-4 flex items-center justify-between">
        <h3 class="text-lg font-semibold" id="group-edit-title">{{ tenant_trans('lang.supplier_store_group_edit') }}
        </h3>
        <x-back::button :tone="'neutral'" aria-label="{{ tenant_trans('create.close') }}"
          class="{{ $focusRing }} focus:outline-hidden" type="button" x-on:click="isEditDialogOpen = false">
          ×
        </x-back::button>
      </div>

      <!-- Form -->
      <form @submit.prevent="updateGroup()" class="space-y-4" id="groupEditForm" novalidate>
        <!-- 業者（表示のみ） -->
        <div>
          <label
            class="mb-1 block text-sm font-medium">{{ tenant_trans('lang.supplier_store_group_select_supplier') }}</label>
          <div class="rounded-md border border-gray-300 bg-gray-50 p-2 text-sm text-gray-700"
            x-text="formEdit.supplier?.supplier_name || '-'"></div>
          <p class="mt-1 text-xs text-gray-500">{{ tenant_trans('lang.supplier_store_group_supplier_readonly') }}</p>
        </div>

        <!-- グループ名（必須） -->
        <div>
          <label class="mb-1 block text-sm font-medium"
            for="group_name_edit">{{ tenant_trans('lang.supplier_store_group_group_name') }}<span aria-hidden="true"
              class="{{ $dangerText }}">*</span>
          </label>

          <input :aria-invalid="!!(formErrorsEdit?.group_name)"
            :class="formErrorsEdit?.group_name ? '{{ $errClass }}' : 'border-gray-300'"
            aria-describedby="group_name_edit_err"
            class="{{ $focusBorder500 }} {{ $focusRing200 }} focus:outline-hidden w-full rounded-md border border-gray-200 p-2 placeholder:text-gray-400 focus:ring-2"
            id="group_name_edit" maxlength="255" name="group_name"
            placeholder="{{ tenant_trans('lang.supplier_store_group_group_name') }}" required type="text"
            x-model.trim="formEdit.group_name" />

          <div class="mt-1 flex items-center justify-between">
            <p class="{{ $dangerTextSm }} text-sm" id="group_name_edit_err" x-show="formErrorsEdit?.group_name"
              x-text="formErrorsEdit.group_name"></p>
            <p class="text-xs text-gray-400" x-text="(formEdit.group_name?.length || 0) + '/255'"></p>
          </div>
        </div>

        <!-- 店舗選択 -->
        <div>
          <label class="mb-1 block text-sm font-medium">{{ tenant_trans('lang.supplier_store_group_stores') }}</label>

          <div class="max-h-64 overflow-y-auto rounded-md border border-gray-300 p-3">
            <div class="mb-2">
              <label class="sr-only" for="store_search_edit">{{ tenant_trans('lang.search_keyword') }}</label>
              <div class="flex items-center gap-2">
                <input
                  class="{{ $focusBorder500 }} {{ $focusRing200 }} focus:outline-hidden w-full rounded-md border border-gray-200 p-2 text-sm placeholder:text-gray-400 focus:ring-2"
                  id="store_search_edit" placeholder="{{ tenant_trans('lang.search_keyword') }}" type="text"
                  x-model.debounce.200ms="storeSearchEdit" />
                <x-back::button :tone="'neutral'" class="{{ $focusRing }} focus:outline-hidden" type="button"
                  x-on:click="storeSearchEdit = ''" x-show="storeSearchEdit">
                  {{ tenant_trans('index.clear') }}
                </x-back::button>
              </div>
              <p class="mt-1 text-xs text-gray-500">
                <span x-text="filteredStoresEdit?.length || 0"></span> / <span x-text="stores?.length || 0"></span>
              </p>
            </div>

            <template x-if="stores.length === 0">
              <p class="text-sm text-gray-500">{{ tenant_trans('lang.supplier_store_group_no_stores') }}</p>
            </template>

            <template x-if="stores.length > 0 && filteredStoresEdit.length === 0">
              <p class="text-sm text-gray-500">{{ tenant_trans('lang.no_setting') }}</p>
            </template>

            <template x-if="stores.length > 0 && filteredStoresEdit.length > 0">
              <div class="space-y-2">
                <template :key="store.store_id" x-for="store in filteredStoresEdit">
                  <label class="flex cursor-pointer items-center space-x-2 rounded p-2 hover:bg-gray-50">
                    <input :value="store.store_id"
                      class="rounded border-gray-300 text-emerald-600 focus:ring-emerald-500" type="checkbox"
                      x-model="formEdit.store_ids_array" />
                    <span class="text-sm" x-text="`${store.store_cd} - ${store.store_name}`"></span>
                  </label>
                </template>
              </div>
            </template>
          </div>

          <p class="mt-1 text-xs text-gray-500">
            <span x-text="formEdit.store_ids_array?.length || 0"></span>
            {{ tenant_trans('lang.supplier_store_group_stores_selected') }}
          </p>
        </div>

        <!-- 備考 -->
        <div>
          <label class="mb-1 block text-sm font-medium"
            for="group_note_edit">{{ tenant_trans('create.remarks') }}</label>
          <textarea :class="formErrorsEdit?.note ? '{{ $errClass }}' : 'border-gray-300'"
            aria-describedby="group_note_edit_err"
            class="{{ $focusBorder500 }} {{ $focusRing200 }} focus:outline-hidden w-full rounded-md border border-gray-200 p-2 focus:ring-2"
            id="group_note_edit" maxlength="255" name="note" placeholder="備考を入力" rows="3" x-model.trim="formEdit.note"></textarea>

          <div class="mt-1 flex items-center justify-between">
            <p class="{{ $dangerTextSm }} text-sm" id="group_note_edit_err" x-show="formErrorsEdit?.note"
              x-text="formErrorsEdit.note"></p>
            <p class="text-xs text-gray-400" x-text="(formEdit.note?.length || 0) + '/255'"></p>
          </div>
        </div>

        <!-- Buttons -->
        <div class="mt-6 flex justify-end gap-2">
          <x-back::button :tone="'neutral'" class="{{ $focusRing }} focus:outline-hidden" type="button"
            x-on:click="isEditDialogOpen = false">{{ tenant_trans('create.cancel') }}</x-back::button>
          <x-back::button class="{{ $btnPrimary }}" type="submit"
            x-bind:disabled="!(formEdit.group_name && formEdit.group_name.trim().length)">
            {{ tenant_trans('create.update') }}
          </x-back::button>
        </div>
      </form>
    </div>
  </div>
</template>
