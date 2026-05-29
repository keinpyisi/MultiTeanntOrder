@php
  // Theme/tenant tokens with safe fallbacks
  $focusRing = $theme['focus_ring'] ?? 'focus-visible:ring-2 focus-visible:ring-offset-2';
  $btnPrimary = $btn ?? 'bg-emerald-600 text-white rounded-sm px-4 py-2 hover:brightness-95';
  $btnGhostUi = $btnGhost ?? 'rounded-md border border-gray-300 bg-white px-4 py-2 text-gray-700 hover:bg-gray-50';
  $inputFocus =
      (isset($ring['200']) ? "focus:{$ring['200']}" : 'focus:ring-indigo-200') .
      ' ' .
      (isset($border['500']) ? "focus:{$border['500']}" : 'focus:border-indigo-500');
@endphp
<template x-teleport="body">
  <!-- ストアグループ登録モーダル -->
  <div @keydown.escape.window="isAddDialogOpen = false;resetForm();" aria-labelledby="store-group-title" aria-modal="true"
    class="fixed inset-0 z-[12200] flex items-center justify-center bg-black/60 backdrop-blur-[2px]" role="dialog"
    x-cloak x-show="isAddDialogOpen" x-transition:enter-end="opacity-100" x-transition:enter-start="opacity-0"
    x-transition:enter="ease-out duration-200" x-transition:leave-end="opacity-0" x-transition:leave-start="opacity-100"
    x-transition:leave="ease-in duration-150">
    <div @click.away="isAddDialogOpen = false;resetForm();"
      class="flex max-h-[90vh] w-full max-w-md flex-col overflow-hidden rounded-lg bg-white shadow-xl transition-all"
      x-init="$nextTick(() => $refs.groupName?.focus())" x-transition:enter-end="opacity-100 scale-100"
      x-transition:enter-start="opacity-0 scale-95" x-transition:enter="ease-out duration-300"
      x-transition:leave-end="opacity-0 scale-95" x-transition:leave-start="opacity-100 scale-100"
      x-transition:leave="ease-in duration-200">
      <!-- Header -->
      <div class="border-b px-6 py-4">
        <h3 class="text-lg font-semibold" id="store-group-title">{{ tenant_trans('create.text_336') }}</h3>
      </div>

      <!-- Body (only scroll area) -->
      <div class="flex-1 overflow-y-auto px-6 py-4" style="-webkit-overflow-scrolling: touch;">
        <form @submit.prevent="addStoreGroup" class="space-y-4" novalidate>
          <!-- Group Name (required) -->
          <div>
            <label class="mb-1 block text-sm font-medium" for="group_name">{{ tenant_trans('create.text_337') }}<span
                class="text-red-500">*</span>
            </label>
            <input :class="formErrors.group_name ? 'border-red-500 ring-1 ring-red-400' : 'border-gray-300'"
              aria-describedby="group-name-error group-name-help" autocomplete="off"
              class="{{ $inputFocus }} focus:outline-hidden w-full rounded-md border border-gray-200 px-3 py-2 text-sm placeholder:text-gray-400 focus:ring-2"
              id="group_name" maxlength="255" placeholder="{{ tenant_trans('create.text_339') }}" type="text"
              x-model.trim="form.group_name" x-ref="groupName" />
            <div class="mt-1 flex items-center justify-between">
              <p class="text-sm text-red-500" id="group-name-error" x-show="formErrors.group_name"
                x-text="formErrors.group_name"></p>
              <p class="text-xs text-gray-400" x-text="(form.group_name?.length || 0) + '/255'"></p>
            </div>
            <p class="mt-1 text-xs text-gray-500" id="group-name-help">{{ tenant_trans('create.text_338') }}</p>
          </div>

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

          <!-- 備考（任意） using component -->
          <x-back::textarea :error="'formErrors.note'" label="{{ tenant_trans('create.text_062') }}"
            placeholder="{{ tenant_trans('create.text_063') }}" x-model="form.note" />

          <!-- (Optional) live counter/help for textarea -->
          <div class="mt-1 flex items-center justify-between">
            <p class="text-sm text-red-500" x-text="formErrors.note"></p>
            <p class="text-xs text-gray-400" x-text="(form.note?.length || 0) + '/255'"></p>
          </div>

          <!-- Spacer so last field isn't under the footer -->
          <div class="h-2"></div>
        </form>
      </div>

      <!-- Footer (outside scroll; always visible) -->
      <div class="border-t bg-white/90 px-6 py-4 backdrop-blur-sm">
        <div class="flex justify-end gap-2">
          {{-- キャンセル --}}
          <x-back::button :tone="'neutral'" class="{{ $focusRing }} focus:outline-hidden"
            on-click="isAddDialogOpen = false;resetForm();"
            type="button">{{ tenant_trans('create.cancel') }}</x-back::button>

          {{-- 登録 --}}
          <x-back::button
            class="{{ $btnPrimary }} {{ $focusRing }} focus:outline-hidden disabled:cursor-not-allowed disabled:opacity-60"
            color
            on-click="$el.closest('[role=dialog]')?.querySelector('form')?.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }))"
            type="submit"
            x-bind:disabled="!(form.group_name && form.group_name.trim().length)">{{ tenant_trans('create.register') }}</x-back::button>
        </div>
      </div>
    </div>
  </div>
</template>
