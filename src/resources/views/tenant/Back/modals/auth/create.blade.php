@php
  // ===== Theme tokens (safe fallbacks) =====
  $focusRing = $theme['focus_ring'] ?? 'focus-visible:ring-2 focus-visible:ring-offset-2';
  $border500 = $border['500'] ?? 'border-emerald-500';
  $ring200 = $ring['200'] ?? 'ring-emerald-200';

  $surfaceCard = $surface['card'] ?? 'bg-white';
  $neutralBorder = $neutral['border'] ?? 'border-gray-200';
  $neutralText = $neutral['textMuted'] ?? 'text-gray-500';
  $iconBg = $bg['50'] ?? 'bg-emerald-50';
  $iconRing = $ring['100'] ?? 'ring-emerald-100';
  $iconText = $text['600'] ?? 'text-emerald-600';

  $btnPrimary =
      $btn ??
      'inline-flex items-center justify-center rounded-md bg-emerald-600 px-3.5 py-2 text-sm font-medium text-white hover:brightness-95 focus:outline-hidden';
  $btnGhost =
      $btnGhost ??
      'inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-3.5 py-2 text-sm font-medium text-gray-800 hover:bg-gray-50 focus:outline-hidden';

  $dangerText = $danger['text']['600'] ?? 'text-red-500';
  $permChipBg = $bg['50'] ?? 'bg-emerald-50';
  $permChipText = $text['700'] ?? 'text-emerald-700';
  $permChipRing = $ring['100'] ?? 'ring-emerald-100';
  $removeBtnHover = $danger['text']['600'] ?? 'text-red-600';
  $removeBtnBg = $danger['bg']['50'] ?? 'bg-red-50';
  $removeBtnBorder = $danger['border']['200'] ?? 'border-red-200';
  $removeBtnHoverBg = $danger['bg']['100'] ?? 'bg-red-100';
  $removeBtnText = $danger['text']['700'] ?? 'text-red-700';
@endphp
<template x-teleport="body">
  {{-- ロール登録ダイアログ（テーマ反映済み・必須*・実文言） --}}
  <div @keydown.escape.window="isAddDialogOpen = false" aria-labelledby="role-dialog-title" aria-modal="true"
    class="fixed inset-0 z-[12200] flex items-center justify-center bg-black/60 backdrop-blur-[2px]" role="dialog"
    tabindex="-1" x-cloak x-show="isAddDialogOpen" x-transition:enter-end="opacity-100"
    x-transition:enter-start="opacity-0" x-transition:enter="duration-200 ease-out" x-transition:leave-end="opacity-0"
    x-transition:leave-start="opacity-100" x-transition:leave="duration-150 ease-in">
    <!-- Panel -->
    <div @click.away="isAddDialogOpen = false"
      class="{{ $surfaceCard }} max-h-[90vh] w-full max-w-lg origin-center overflow-y-auto rounded-xl p-0 shadow-2xl ring-1 ring-black/5 transition-all will-change-transform motion-reduce:transform-none motion-reduce:transition-none"
      x-transition:enter-end="opacity-100 scale-100" x-transition:enter-start="opacity-0 scale-75"
      x-transition:enter="duration-300 ease-[cubic-bezier(0.175,0.885,0.32,1.275)]"
      x-transition:leave-end="opacity-0 scale-90" x-transition:leave-start="opacity-100 scale-100"
      x-transition:leave="duration-200 ease-in">
      <!-- Header -->
      <div class="{{ $neutralBorder }} flex items-start gap-3 border-b px-6 py-5">
        <div class="{{ $iconBg }} {{ $iconRing }} mt-0.5 rounded-lg p-2 ring-1">
          <svg aria-hidden="true" class="{{ $iconText }} h-5 w-5" fill="currentColor" viewBox="0 0 24 24">
            <path
              d="M12 12a5 5 0 1 0-5-5 5 5 0 0 0 5 5Zm0 2c-4.418 0-8 1.79-8 4v1a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-1c0-2.21-3.582-4-8-4Z" />
          </svg>
        </div>

        <div class="flex-1">
          <h3 class="text-lg font-semibold" id="role-dialog-title">{{ tenant_trans('create.text_026') }}</h3>
          <p class="{{ $neutralText }} mt-1 text-sm">{{ tenant_trans('create.text_027') }}</p>
        </div>

        <!-- Close -->
        <x-back::button :on-click="'isAddDialogOpen = false'" :tone="'neutral'" aria-label="{{ tenant_trans('create.close') }}"
          class="{{ $focusRing }} focus:outline-hidden" type="button">
          <svg aria-hidden="true" class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
            <path
              d="M13.41 12l4.3-4.29a1 1 0 1 0-1.42-1.42L12 10.59 7.71 6.29a1 1 0 1 0-1.42 1.42L10.59 12l-4.3 4.29a1 1 0 1 0 1.42 1.42L12 13.41l4.29 4.3a1 1 0 0 0 1.42-1.42Z" />
          </svg>
        </x-back::button>
      </div>

      <!-- Body -->
      <div class="px-6 py-5">
        <!-- CUTE LOADING STATE -->
        <div class="flex flex-col items-center justify-center space-y-4 py-16" x-cloak x-show="isLoadingModal">
          <div class="flex items-center space-x-2">
            <div class="h-3 w-3 animate-bounce rounded-full bg-emerald-400" style="animation-delay: -0.3s"></div>
            <div class="h-3 w-3 animate-bounce rounded-full bg-emerald-500" style="animation-delay: -0.15s"></div>
            <div class="h-3 w-3 animate-bounce rounded-full bg-emerald-600"></div>
          </div>
          <p class="animate-pulse text-sm font-medium text-emerald-600">{{ tenant_trans('index.text_076') }}</p>
        </div>

        <form @submit.prevent="addRole" aria-live="polite" class="space-y-6" x-cloak x-show="!isLoadingModal">
          <!-- Role name (必須) -->
          <div>
            <label class="mb-1.5 block text-sm font-medium text-gray-700"
              for="role-name">{{ tenant_trans('create.text_028') }}<span class="{{ $dangerText }}">*</span>
            </label>

            <div class="relative">
              <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                <svg aria-hidden="true" class="h-4 w-4 text-gray-400" fill="currentColor" viewBox="0 0 24 24">
                  <path
                    d="M12 12a5 5 0 1 0-5-5 5 5 0 0 0 5 5Zm0 2c-4.418 0-8 1.79-8 4v1a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-1c0-2.21-3.582-4-8-4Z" />
                </svg>
              </span>

              <x-back::input aria-describedby="role-name-help role-name-error" autocomplete="off" autofocus
                class="focus:{{ $border500 }} focus:{{ $ring200 }} pl-9" id="role-name" maxlength="255"
                placeholder="{{ tenant_trans('create.text_035') }}" required x-bind:aria-invalid="!!formErrors.name"
                x-bind:class="formErrors.name ? 'border-red-500 focus:border-red-500 focus:ring-red-200 ring-1 ring-red-400' : ''"
                x-model.trim="form.name" />
            </div>

            <p class="{{ $dangerText }} mt-1 text-sm" id="role-name-error" x-show="formErrors.name"
              x-text="formErrors.name">
            </p>
            <p class="{{ $neutralText }} mt-1 text-xs" id="role-name-help">
              {{ tenant_trans('lang.role_name_help') }}
            </p>
          </div>

          <!-- Permissions (double-click to add) -->
          <template x-if="groupingReady">
            <div class="space-y-3">
              <div class="relative">
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                  <i class="fas fa-search text-sm text-gray-400"></i>
                </span>
                <x-back::input autocomplete="off" class="focus:{{ $border500 }} focus:{{ $ring200 }} pl-9"
                  placeholder="{{ tenant_trans('lang.search_keyword') }}"
                  x-model.debounce.250ms="permissionSearchKeyword" />
              </div>
              <div aria-label="{{ tenant_trans('create.text_036') }}"
                class="max-h-72 overflow-y-auto rounded-md border border-gray-100 p-2 shadow-inner" role="listbox">
                <template x-for="grp in groupedPermissions">
                  <!-- one root element per iteration + put :key here -->
                  <div :key="grp.group" class="mt-3 first:mt-0">
                    <div class="border-t border-gray-100"></div>

                    <div class="mb-2">
                      <!-- Group header: sticky, chip-style, clearly distinct -->
                      <div
                        class="sticky top-0 z-10 -mx-2 flex items-center justify-between border-b bg-white/90 px-2 py-1.5 backdrop-blur-sm">
                        <div class="flex items-center gap-2">
                          <!-- Chip label for the group name -->
                          <span
                            class="{{ $permChipBg }} {{ $permChipText }} {{ $permChipRing }} inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[11px] font-semibold ring-1">
                            <svg aria-hidden="true" class="h-3.5 w-3.5" fill="currentColor" viewBox="0 0 24 24">
                              <path d="M12 3a9 9 0 100 18 9 9 0 000-18ZM7 12h10M12 7v10" />
                            </svg>
                            <span class="tracking-wide" x-text="grp.group"></span>
                          </span>
                          <span class="text-[11px] text-gray-500"
                            x-text="`${grp.items.length}` + @js(tenant_trans('lang.items'))"></span>
                        </div>

                        <!-- Group action -->
                        <button @click="addOrRemoveAllInGroup(grp)"
                          class="text-xs underline decoration-dotted hover:no-underline" type="button"
                          x-text="groupAllSelected(grp) ? @js(tenant_trans('lang.remove_all')) : @js(tenant_trans('lang.add_all'))">
                        </button>
                      </div>

                      <ul class="space-y-0.5">
                        <template :key="p.id" x-for="p in grp.items">
                          <li :title="p.name" @click="togglePermission(p.id)"
                            class="flex items-center justify-between rounded-md px-2 py-1 text-sm hover:bg-gray-50">
                            <span class="truncate" x-text="p.label"></span>
                            <div class="flex items-center gap-2">
                              <template x-if="isSelected(p.id)">
                                <span
                                  class="{{ $permChipBg }} {{ $permChipText }} {{ $permChipRing }} rounded-full px-2 py-0.5 text-xs ring-1">{{ tenant_trans('create.text_029') }}</span>
                              </template>

                              <x-back::button class="rounded-md border border-gray-200 px-2 py-0.5 text-xs"
                                type="button"
                                x-bind:class="isSelected(p.id) ?
                                    '{{ $removeBtnBg }} {{ $removeBtnBorder }} hover:{{ $removeBtnHoverBg }} {{ $removeBtnText }}' :
                                    'bg-white border-gray-300 hover:bg-gray-50 text-gray-800'"
                                x-on:click.stop="togglePermission(p.id)">
                                <span
                                  x-text="isSelected(p.id) ? @js(tenant_trans('create.delete')) : @js(tenant_trans('lang.add'))"></span>
                              </x-back::button>
                            </div>
                          </li>
                        </template>
                      </ul>
                    </div>
                  </div>
                </template>
              </div>
            </div>
          </template>

          <template x-if="!groupingReady">
            <div class="p-4 text-sm text-gray-500">{{ tenant_trans('create.text_030') }}</div>
          </template>

          <!-- Selected permissions -->
          <div x-show="form.permission_ids.length > 0">
            <label
              class="mb-1.5 block text-sm font-medium text-gray-700">{{ tenant_trans('create.text_031') }}</label>

            <div class="{{ $neutralBorder }} rounded-lg bg-gray-50/60 p-3">
              <div class="flex flex-wrap gap-2">
                <template x-for="id in form.permission_ids">
                  <div :key="id"
                    class="{{ $permChipBg }} {{ $permChipText }} {{ $permChipRing }} group flex items-center gap-2 rounded-full px-3 py-1 text-sm ring-1 hover:brightness-95">

                    <!-- Use the helper to compute the final display name -->
                    <span class="truncate" x-text="resolvePermissionLabel(id)"></span>

                    <x-back::button :on-click="'removePermission(id)'" aria-label="{{ tenant_trans('create.delete') }}"
                      class="{{ $permChipText }} hover:{{ $removeBtnHover }} focus:outline-hidden rounded-full p-0.5"
                      type="button">
                      ×
                    </x-back::button>
                  </div>
                </template>
              </div>
            </div>

            <p class="{{ $dangerText }} mt-1 text-sm" x-show="formErrors['permission_ids']"
              x-text="formErrors['permission_ids']"></p>
          </div>

          <!-- Divider -->
          <div class="{{ $neutralBorder }} h-px"></div>

          <!-- Footer -->
          <div
            class="{{ $neutralBorder }} sticky bottom-0 -mx-6 -mb-5 mt-2 border-t bg-white/90 px-6 py-4 backdrop-blur-sm">
            <div class="flex items-center justify-end gap-2">
              <x-back::button :on-click="'isAddDialogOpen = false'" :tone="'neutral'" class="{{ $focusRing }} focus:outline-hidden"
                type="button">{{ tenant_trans('create.cancel') }}</x-back::button>

              <x-back::button class="{{ $btnPrimary }} {{ $focusRing }} px-4 py-2" color type="submit"
                x-bind:disabled="!(form.name && form.name.trim().length)">{{ tenant_trans('create.register') }}</x-back::button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>
