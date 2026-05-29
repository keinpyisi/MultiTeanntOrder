@php
  // テーマ／テナント用トークン（安全なフォールバック付き）
  $focusRing = $theme['focus_ring'] ?? 'focus-visible:ring-2 focus-visible:ring-offset-2';
  $btnPrimary = $btn ?? 'bg-emerald-600 text-white rounded-sm px-4 py-2 hover:brightness-95';
  $btnGhostUi = $btnGhost ?? 'rounded-md border border-gray-300 bg-white px-4 py-2 text-gray-700 hover:bg-gray-50';
@endphp
<template x-teleport="body">
  <!-- ストアグループ編集モーダル -->
  <div @keydown.escape.window="isEditDialogOpen = false;resetForm();" aria-labelledby="store-group-edit-title"
    aria-modal="true" class="fixed inset-0 z-[12200] flex items-center justify-center bg-black/60 backdrop-blur-[2px]"
    role="dialog" x-cloak x-show="isEditDialogOpen" x-transition:enter-end="opacity-100"
    x-transition:enter-start="opacity-0" x-transition:enter="ease-out duration-200" x-transition:leave-end="opacity-0"
    x-transition:leave-start="opacity-100" x-transition:leave="ease-in duration-150">
    <div @click.away="isEditDialogOpen = false"
      class="flex max-h-[90vh] w-full max-w-md flex-col overflow-hidden rounded-lg bg-white shadow-xl transition-all"
      x-init="$nextTick(() => $refs.groupName?.focus())" x-transition:enter-end="opacity-100 scale-100"
      x-transition:enter-start="opacity-0 scale-95" x-transition:enter="ease-out duration-300"
      x-transition:leave-end="opacity-0 scale-95" x-transition:leave-start="opacity-100 scale-100"
      x-transition:leave="ease-in duration-200">
      <!-- Header -->
      <div class="flex items-center justify-between border-b px-6 py-4">
        <h3 class="text-lg font-semibold" id="store-group-edit-title">{{ tenant_trans('edit.text_254') }}</h3>

        <x-back::button :tone="'neutral'" aria-label="{{ tenant_trans('edit.close') }}"
          class="{{ $focusRing }} focus:outline-hidden" on-click="isEditDialogOpen = false;resetForm();"
          type="button">
          <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
            <path
              d="M13.41 12 19 6.41A1 1 0 0 0 17.59 5L12 10.59 6.41 5A1 1 0 0 0 5 6.41L10.59 12 5 17.59A1 1 0 0 0 6.41 19L12 13.41 17.59 19A1 1 0 0 0 19 17.59Z" />
          </svg>
        </x-back::button>
      </div>

      <!-- Form (body scrolls, footer sticks) -->
      <form @submit.prevent="updateStoreGroup" class="flex-1 overflow-hidden">
        <!-- Body scroll area -->
        <div class="flex-1 space-y-4 overflow-y-auto px-6 py-4" style="-webkit-overflow-scrolling: touch;">
          <!-- Group Name (optional) -->
          <x-back::input :error="'formErrors.group_name'" id="edit_group_name" label="{{ tenant_trans('edit.text_255') }}"
            maxlength="255" placeholder="{{ tenant_trans('edit.text_256') }}" x-model="form.group_name"
            x-ref="groupName" />

          <!-- Pricing Rules -->
          <div class="space-y-3">
            <label class="mb-1 block text-sm font-medium">料金体系（店舗グループ）</label>
            <p class="text-xs text-gray-500">利用可能タイプと優先順を設定します。</p>
            <div class="grid grid-cols-2 gap-2">
              <template :key="opt.value" x-for="opt in priceTypeOptions">
                <label class="inline-flex items-center gap-2 text-sm">
                  <input :checked="isAllowedType(opt.value)" @change="toggleAllowedType(opt.value)"
                    class="h-4 w-4 border-gray-300 text-emerald-600 focus:ring-emerald-500" type="checkbox">
                  <span x-text="opt.label"></span>
                </label>
              </template>
            </div>

            <div class="rounded-md border border-gray-200 p-3">
              <p class="mb-2 text-xs text-gray-500">優先順（上ほど優先）</p>
              <template :key="`prio-${idx}-${type}`"
                x-for="(type, idx) in (form.pricing_rules?.store_groups?.default?.priority || [])">
                <div class="mb-1 flex items-center justify-between rounded bg-gray-50 px-2 py-1 text-sm">
                  <span x-text="(priceTypeOptions.find(o => o.value === type)?.label || type)"></span>
                  <div class="flex gap-1">
                    <button @click="movePriority(type, -1)" class="rounded border px-2 py-0.5 text-xs"
                      type="button">↑</button>
                    <button @click="movePriority(type, 1)" class="rounded border px-2 py-0.5 text-xs"
                      type="button">↓</button>
                  </div>
                </div>
              </template>
            </div>
            <p class="mt-1 text-sm text-red-500" x-show="formErrors.pricing_rules" x-text="formErrors.pricing_rules">
            </p>
          </div>

          <!-- 備考（任意） — component textarea -->
          <x-back::textarea :error="'formErrors.note'" id="group_note" label="{{ tenant_trans('edit.text_037') }}"
            maxlength="255" placeholder="{{ tenant_trans('edit.text_038') }}" x-model="form.note" />

          <!-- little spacer so last field isn't flush with sticky footer -->
          <div class="h-2"></div>
        </div>

        <!-- Sticky footer -->
        <div class="sticky bottom-0 border-t bg-white/90 px-6 py-4 backdrop-blur-sm">
          <div class="flex justify-end gap-2">
            {{-- キャンセル --}}
            <x-back::button :tone="'neutral'" class="{{ $focusRing }} focus:outline-hidden"
              on-click="isEditDialogOpen = false;resetForm();"
              type="button">{{ tenant_trans('edit.cancel') }}</x-back::button>

            {{-- 更新 --}}
            <x-back::button class="{{ $btnPrimary }} {{ $focusRing }} focus:outline-hidden" color
              type="submit">{{ tenant_trans('edit.update') }}</x-back::button>
          </div>
        </div>
      </form>
    </div>
  </div>
</template>
