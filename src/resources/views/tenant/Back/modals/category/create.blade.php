@php
  $focusRing = $theme['focus_ring'] ?? 'focus-visible:ring-2 focus-visible:ring-offset-2';
@endphp
<template x-teleport="body">
  {{-- Category Add Dialog (themed + components + Alpine-safe) --}}
  <div @click.away="!isBlockingClose && (isAddDialogOpen = false)"
    @keydown.escape.window="!isBlockingClose && (isAddDialogOpen = false)" aria-labelledby="category-add-title"
    aria-modal="true" class="fixed inset-0 z-[12200] flex items-center justify-center bg-black/60 backdrop-blur-[2px]"
    role="dialog" tabindex="-1" x-cloak x-show="isAddDialogOpen" x-transition:enter-end="opacity-100"
    x-transition:enter-start="opacity-0" x-transition:enter="duration-200 ease-out" x-transition:leave-end="opacity-0"
    x-transition:leave-start="opacity-100" x-transition:leave="duration-150 ease-in"
    x-trap.inert.noscroll="isAddDialogOpen && !isBlockingClose">
    <!-- Dialog -->
    <div
      class="{{ $surface['card'] ?? 'bg-white' }} flex max-h-[90vh] w-full max-w-md origin-center flex-col overflow-hidden rounded-xl p-0 shadow-2xl ring-1 ring-black/5 transition-all will-change-transform motion-reduce:transform-none motion-reduce:transition-none"
      x-transition:enter-end="opacity-100 scale-100 translate-y-0"
      x-transition:enter-start="opacity-0 scale-75 translate-y-1"
      x-transition:enter="duration-300 ease-[cubic-bezier(0.175,0.885,0.32,1.275)]"
      x-transition:leave-end="opacity-0 scale-90 translate-y-1"
      x-transition:leave-start="opacity-100 scale-100 translate-y-0" x-transition:leave="duration-200 ease-in">
      <!-- Header (fixed) -->
      <div class="{{ $neutral['border'] ?? 'border-gray-200' }} flex items-start gap-3 border-b px-6 py-5">
        <div
          class="{{ $bg['50'] ?? 'bg-indigo-50' }} {{ $ring['100'] ?? 'ring-indigo-100' }} mt-0.5 rounded-lg p-2 ring-1">
          <svg aria-hidden="true" class="{{ $text['600'] ?? 'text-indigo-600' }} h-5 w-5" fill="currentColor"
            viewBox="0 0 24 24">
            <path
              d="M12 12a5 5 0 1 0-5-5 5 5 0 0 0 5 5Zm0 2c-4.418 0-8 1.79-8 4v1a1 1 0 0 0 1 1h14a1 1 0 0 0 1-1v-1c0-2.21-3.582-4-8-4Z" />
          </svg>
        </div>
        <div class="flex-1">
          <h3 class="text-lg font-semibold" id="category-add-title">{{ tenant_trans('create.text_038') }}</h3>
          <p class="{{ $neutral['textMuted'] ?? 'text-gray-500' }} mt-1 text-sm">
            ※ <span
              class="{{ $danger['text']['600'] ?? 'text-red-600' }} font-semibold">＊</span>{{ tenant_trans('create.text_039') }}
          </p>
        </div>

        <!-- Close -->
        <x-back::button :on-click="'!isBlockingClose && (isAddDialogOpen = false)'" :tone="'neutral'" aria-label="{{ tenant_trans('create.close') }}"
          class="{{ $focusRing }} focus:outline-hidden" type="button">
          <svg aria-hidden="true" class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
            <path
              d="M13.41 12l4.3-4.29a1 1 0 1 0-1.42-1.42L12 10.59 7.71 6.29a1 1 0 1 0-1.42 1.42L10.59 12l-4.3 4.29a1 1 0 1 0 1.42 1.42L12 13.41l4.29 4.3a1 1 0 0 0 1.42-1.42Z" />
          </svg>
        </x-back::button>
      </div>

      <!-- Body (scrolls) -->
      <div class="flex-1 overflow-y-auto px-6 py-5" style="-webkit-overflow-scrolling: touch;">
        <form @submit.prevent="addCategory" class="space-y-6" novalidate>
          <!-- Category Name (REQUIRED) -->
          <div>
            <label class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium"
              for="category-name">{{ tenant_trans('create.text_040') }}<span
                class="{{ $danger['text']['600'] ?? 'text-red-600' }}">*</span>
            </label>
            <div class="relative">
              <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                <svg aria-hidden="true" class="{{ $neutral['iconMuted'] ?? 'text-gray-400' }} h-4 w-4"
                  fill="currentColor" viewBox="0 0 24 24">
                  <path
                    d="M3 6a1 1 0 0 1 1-1h7a1 1 0 1 1 0 2H5v11a1 1 0 0 1-2 0V6Zm13-1a1 1 0 0 0 0 2h2v11a1 1 0 1 0 2 0V7h2a1 1 0 1 0 0-2h-6Z" />
                </svg>
              </span>
              <x-back::input aria-describedby="cat-name-error" autocomplete="off"
                class="focus:{{ $border['500'] ?? 'focus:border-indigo-500' }} focus:{{ $ring['200'] ?? 'focus:ring-indigo-200' }} pl-9"
                id="category-name" maxlength="255" name="category_name"
                placeholder="{{ tenant_trans('create.text_060') }}" required
                x-bind:aria-invalid="!!formErrors.category_name"
                x-bind:class="formErrors.category_name ?
                    '{{ $danger['border']['500'] ?? 'border-red-500' }} {{ $danger['ring']['200'] ?? 'focus:ring-red-200' }} ring-1 {{ $danger['ring']['400'] ?? 'ring-red-400' }}' :
                    ''"
                x-model="form.category_name" x-ref="firstAddField" />
            </div>
            <p class="{{ $danger['text']['500'] ?? 'text-red-500' }} mt-1 text-sm" id="cat-name-error"
              x-show="formErrors.category_name" x-text="formErrors.category_name"></p>
            <p class="{{ $neutral['textSubtle'] ?? 'text-gray-400' }} mt-1 text-xs">
              {{ tenant_trans('create.text_041') }}</p>
          </div>

          <!-- Category Code (REQUIRED) -->
          <div>
            <label class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium"
              for="category-code">{{ tenant_trans('create.text_042') }}<span
                class="{{ $danger['text']['600'] ?? 'text-red-600' }}">*</span>
            </label>
            <div class="relative">
              <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                <svg aria-hidden="true" class="{{ $neutral['iconMuted'] ?? 'text-gray-400' }} h-4 w-4"
                  fill="currentColor" viewBox="0 0 24 24">
                  <path
                    d="M4 5a2 2 0 0 1 2-2h5l2 2h5a2 2 0 0 1 2 2v2H4V5Zm16 6H4v8a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-8Z" />
                </svg>
              </span>
              <x-back::input aria-describedby="cat-code-error" autocomplete="off"
                class="focus:{{ $border['500'] ?? 'focus:border-indigo-500' }} focus:{{ $ring['200'] ?? 'focus:ring-indigo-200' }} pl-9 uppercase tracking-wider"
                id="category-code" maxlength="255" name="category_cd"
                placeholder="{{ tenant_trans('create.text_061') }}" required
                x-bind:aria-invalid="!!formErrors.category_cd"
                x-bind:class="formErrors.category_cd ?
                    '{{ $danger['border']['500'] ?? 'border-red-500' }} {{ $danger['ring']['200'] ?? 'focus:ring-red-200' }} ring-1 {{ $danger['ring']['400'] ?? 'ring-red-400' }}' :
                    ''"
                x-model="form.category_cd" />
            </div>
            <p class="{{ $danger['text']['500'] ?? 'text-red-500' }} mt-1 text-sm" id="cat-code-error"
              x-show="formErrors.category_cd" x-text="formErrors.category_cd"></p>
            <p class="{{ $neutral['textSubtle'] ?? 'text-gray-400' }} mt-1 text-xs">
              {{ tenant_trans('create.text_043') }}</p>
          </div>

          <!-- Display Order -->
          <div>
            <label class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium"
              for="display-order">{{ tenant_trans('index.display_order') }}</label>
            <div class="relative">
              <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
                <svg aria-hidden="true" class="{{ $neutral['iconMuted'] ?? 'text-gray-400' }} h-4 w-4"
                  fill="currentColor" viewBox="0 0 24 24">
                  <path d="M8 10h8V8H8v2zm0 6h8v-2H8v2z" />
                </svg>
              </span>
              <x-back::input autocomplete="off"
                class="focus:{{ $border['500'] ?? 'focus:border-indigo-500' }} focus:{{ $ring['200'] ?? 'focus:ring-indigo-200' }} pl-9"
                id="display-order" name="display_order" placeholder="0" type="number"
                x-model="form.display_order" />
            </div>
          </div>

          {{-- Category Type (enum) --}}
          {{-- <div x-data="{
              typeMap: window.categoryTypes || {},
              labelOf(name) { return this.typeMap?.[name] ?? name ?? ''; },
              parentTypeName() {
                  const pid = form.parent_cat_id;
                  if (!pid) return null;
                  const parent = (availableCategories || []).find(c => String(c.category_id) === String(pid));
                  if (!parent) return null;
                  if (parent.category_type && this.typeMap[parent.category_type]) return parent.category_type;
                  const found = Object.entries(this.typeMap).find(([, label]) => label === parent.category_type);
                  return found ? found[0] : null;
              },
              parentTypeLabel() {
                  const n = this.parentTypeName();
                  return n ? (this.typeMap[n] ?? n) : '';
              },
              isTypeLocked() { return !!form.parent_cat_id; }
          }" x-init="() => {
              if (!form.parent_cat_id && !form.category_type) {
                  const first = Object.keys(typeMap)[0];
                  if (first) form.category_type = first;
              }
          }">
            <label class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium"
              for="category-type">{{ tenant_trans('create.text_044') }}</label>

            <template x-if="isTypeLocked()">
              <div class="{{ $neutral['border'] ?? 'border-gray-200' }} rounded-lg border border-gray-200 p-3">
                <div class="flex items-center gap-2">
                  <svg aria-hidden="true" class="{{ $text['600'] ?? 'text-indigo-600' }} h-4 w-4"
                    fill="currentColor" viewBox="0 0 24 24">
                    <path d="M12 2a10 10 0 1 0 10 10A10.011 10.011 0 0 0 12 2Zm1 5h-2v6h6v-2h-4Z" />
                  </svg>
                  <span
                    class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} text-sm">{{ tenant_trans('create.text_045') }}<strong
                      x-text="parentTypeLabel() || '未設定'"></strong>
                  </span>
                </div>
                <input name="category_type" type="hidden"
                  x-effect="(() => { const pn = parentTypeName(); if (pn) form.category_type = pn; })()"
                  x-model="form.category_type">
              </div>
            </template>

            <template x-if="!isTypeLocked()">
              <select :disabled="isTypeLocked()"
                class="{{ $neutral['border'] ?? 'border-gray-200' }} focus:{{ $border['500'] ?? 'focus:border-indigo-500' }} focus:{{ $ring['200'] ?? 'focus:ring-indigo-200' }} w-full rounded-md border border-gray-200 p-2 text-sm"
                id="category-type" name="category_type" x-model="form.category_type">
                <option value="">{{ tenant_trans('create.text_046') }}</option>
                <template :key="name" x-for="(label, name) in typeMap">
                  <option :value="name" x-text="label"></option>
                </template>
              </select>
            </template>

            <p class="{{ $neutral['textSubtle'] ?? 'text-gray-400' }} mt-1 text-xs">
              {{ tenant_trans('create.text_047') }}</p>
          </div> --}}

          <!-- Product Main Category (親がいれば選択不可) -->
          <div>
            <label class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium"
              for="product-main-category">{{ tenant_trans('create.text_048') }}</label>

            <div
              class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} rounded-lg border">
              <div
                class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $neutral['textMuted'] ?? 'text-gray-500' }} border-b px-3 py-2 text-xs">
                {{ tenant_trans('create.text_049') }}</div>
              <div class="p-3">
                <select {{-- ★ 親カテゴリが選ばれているときは選択不可 --}}
                  class="{{ $neutral['border'] ?? 'border-gray-200' }} focus:{{ $border['500'] ?? 'focus:border-indigo-500' }} focus:{{ $ring['200'] ?? 'focus:ring-indigo-200' }} w-full rounded-md border border-gray-200 p-2 text-sm"
                  id="product-main-category" name="product_main_category_id" x-bind:disabled="!!form.parent_cat_id"
                  x-model="form.product_main_category_id">
                  <option value="">{{ tenant_trans('create.text_050') }}</option>
                  <template :key="mc.id" x-for="mc in availableMainCategories">
                    <option :value="mc.id" x-text="mc.name"></option>
                  </template>
                </select>
              </div>
            </div>

            <p class="{{ $neutral['textSubtle'] ?? 'text-gray-400' }} mt-1 text-xs">
              {{ tenant_trans('create.text_051') }}</p>

            {{-- バリデーションエラー --}}
            <p class="{{ $danger['text']['500'] ?? 'text-red-500' }} mt-1 text-sm"
              x-show="formErrors.product_main_category_id" x-text="formErrors.product_main_category_id"></p>
          </div>
          {{-- Visibility (親がいれば継承してロック) --}}
          <div x-data="{
              options: [
                  { value: 'all', label: '表示（全員に見せる）', hint: '一覧・検索・選択に表示されます。' },
                  { value: 'hidden', label: '非表示', hint: '通常の一覧から隠し、必要な場合のみ管理側で扱います。' },
              ],
              parentVisibility() {
                  const pid = form.parent_cat_id;
                  if (!pid) return null;
                  const parent = (totalCat || []).find(c => String(c.category_id) === String(pid));
                  return parent?.visibility ?? null;
              },
              isLocked() { return !!form.parent_cat_id; },
          }" x-init="() => {
              if (!form.visibility_flag) form.visibility_flag = 'all';
          }">
            <label class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium"
              for="visibility-add">{{ tenant_trans('create.text_052') }}</label>

            <!-- Locked (inherit) -->
            <template x-if="isLocked()">
              <div class="{{ $neutral['border'] ?? 'border-gray-200' }} rounded-lg border border-gray-200 p-3">
                <div class="flex items-start gap-2">
                  <svg aria-hidden="true" class="{{ $text['600'] ?? 'text-indigo-600' }} mt-0.5 h-4 w-4"
                    fill="currentColor" viewBox="0 0 24 24">
                    <path d="M12 2a10 10 0 1 0 10 10A10.011 10.011 0 0 0 12 2Zm1 5h-2v6h6v-2h-4Z" />
                  </svg>
                  <div class="min-w-0">
                    <div class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} text-sm">
                      {{ tenant_trans('create.text_053') }}<strong
                        x-text="parentVisibility() === 'hidden' ? '非表示' : '表示（全員に見せる）'"></strong>
                    </div>
                    <div class="{{ $neutral['textSubtle'] ?? 'text-gray-400' }} mt-1 text-xs">
                      {{ tenant_trans('create.text_054') }}</div>
                  </div>
                </div>

                <input name="visibility_flag" type="hidden"
                  x-effect="(() => { const pv = parentVisibility(); if (pv) form.visibility_flag = pv; })()"
                  x-model="form.visibility_flag">
              </div>
            </template>

            <!-- Manual -->
            <template x-if="!isLocked()">
              <div
                class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} rounded-lg border">
                <div
                  class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $neutral['textMuted'] ?? 'text-gray-500' }} border-b px-3 py-2 text-xs">
                  {{ tenant_trans('create.text_055') }}</div>
                <div class="space-y-2 p-3">
                  <select
                    class="{{ $neutral['border'] ?? 'border-gray-200' }} focus:{{ $border['500'] ?? 'focus:border-indigo-500' }} focus:{{ $ring['200'] ?? 'focus:ring-indigo-200' }} w-full rounded-md border border-gray-200 p-2 text-sm"
                    id="visibility-add" name="visibility" x-bind:aria-invalid="!!formErrors.visibility_flag"
                    x-bind:class="formErrors.visibility ?
                        '{{ $danger['border']['500'] ?? 'border-red-500' }} {{ $danger['ring']['200'] ?? 'focus:ring-red-200' }} ring-1 {{ $danger['ring']['400'] ?? 'ring-red-400' }}' :
                        ''"
                    x-model="form.visibility_flag">
                    <template :key="o.value" x-for="o in options">
                      <option :value="o.value" x-text="o.label"></option>
                    </template>
                  </select>

                  <p class="{{ $neutral['textSubtle'] ?? 'text-gray-400' }} text-xs"
                    x-text="(options.find(o => o.value === form.visibility_flag) || options[0]).hint"></p>

                  <p class="{{ $danger['text']['500'] ?? 'text-red-500' }} mt-1 text-sm"
                    x-show="formErrors.visibility_flag" x-text="formErrors.visibility_flag_flag">
                  </p>
                </div>
              </div>
            </template>
          </div>

          <!-- Parent Category -->
          <div>
            <label class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium"
              for="parent-category">{{ tenant_trans('create.text_056') }}</label>
            <div
              class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} rounded-lg border">
              <div
                class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $neutral['textMuted'] ?? 'text-gray-500' }} border-b px-3 py-2 text-xs">
                {{ tenant_trans('create.text_057') }}</div>
              <div class="p-3">
                <select
                  class="{{ $neutral['border'] ?? 'border-gray-200' }} focus:{{ $border['500'] ?? 'focus:border-indigo-500' }} focus:{{ $ring['200'] ?? 'focus:ring-indigo-200' }} w-full rounded-md border border-gray-200 p-2 text-sm"
                  id="parent-category" name="parent_cat_id" x-model="form.parent_cat_id">
                  <option value="">{{ tenant_trans('create.text_058') }}</option>
                  <template :key="category.category_id" x-for="category in totalCat">
                    <option :value="category.category_id" x-text="category.category_name"></option>
                  </template>
                </select>
              </div>
            </div>
          </div>

          {{-- 備考（任意） --}}
          <x-back::textarea :error="'formErrors.note'" label="{{ tenant_trans('create.text_062') }}"
            placeholder="{{ tenant_trans('create.text_063') }}" x-model="form.note" />

          <!-- Spacer to ensure last field isn't under the footer on small screens -->
          <div class="h-2"></div>
        </form>
      </div>

      <!-- Footer (fixed, outside scroll area) -->
      <div class="{{ $neutral['border'] ?? 'border-gray-200' }} border-t bg-white/90 px-6 py-4 backdrop-blur-sm">
        <div class="flex items-center justify-end gap-2">
          <x-back::button :on-click="'!isBlockingClose && (isAddDialogOpen = false)'" :tone="'neutral'" class="{{ $focusRing }} focus:outline-hidden"
            type="button">{{ tenant_trans('create.cancel') }}</x-back::button>

          <x-back::button
            class="{{ $btn ?? ($bg['600'] ?? 'bg-emerald-600') . ' text-white inline-flex items-center justify-center rounded-md px-3.5 py-2 text-sm font-medium hover:brightness-95 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-offset-2' }} px-4 py-2"
            color
            on-click="$el.closest('[role=dialog]')?.querySelector('form')?.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }))"
            type="submit">{{ tenant_trans('create.text_059') }}</x-back::button>
        </div>
      </div>
    </div>
  </div>
</template>
