@php
  // Theme snippets
  $focusRing = $theme['focus_ring'] ?? "focus-visible:{$ring[500]}";
  $iconWrap = "{$bg[50]} {$text[600]} {$ring[100]}";
  $inputFocus = "focus:{$border[500]} focus:{$ring[200]}";
@endphp
<template x-teleport="body">
  <!-- お知らせ編集モーダル -->
  <div @keydown.escape.window="if (!loading) isEditDialogOpen = false" aria-describedby="announcement-edit-desc"
    aria-labelledby="announcement-edit-title" aria-modal="true"
    class="fixed inset-0 z-[12200] flex items-center justify-center bg-black/60 backdrop-blur-[2px]" role="dialog"
    x-cloak x-show="isEditDialogOpen" x-transition:enter-end="opacity-100" x-transition:enter-start="opacity-0"
    x-transition:enter="duration-150 ease-out" x-transition:leave-end="opacity-0" x-transition:leave-start="opacity-0"
    x-transition:leave="duration-100 ease-in">
    <div class="relative w-11/12 max-w-2xl overflow-hidden rounded-xl bg-white shadow-2xl ring-1 ring-black/5"
      x-init="$nextTick(() => $refs.announcementEditClose?.focus())" x-transition:enter-end="opacity-100 scale-100 translate-y-0"
      x-transition:enter-start="opacity-0 scale-90 translate-y-1"
      x-transition:enter="duration-300 ease-[cubic-bezier(0.175,0.885,0.32,1.275)]"
      x-transition:leave-end="opacity-0 scale-95 translate-y-1"
      x-transition:leave-start="opacity-100 scale-100 translate-y-0" x-transition:leave="duration-200 ease-in">
      <!-- Close button -->
      <button :disabled="loading" @click="isEditDialogOpen = false" aria-label="{{ tenant_trans('create.close') }}"
        class="{{ $focusRing }} shadow-xs focus:outline-hidden absolute right-3 top-3 inline-flex h-8 w-8 items-center justify-center rounded-md border border-gray-200 bg-white text-gray-500 hover:bg-gray-50 hover:text-gray-700 focus-visible:ring-2 focus-visible:ring-offset-2"
        type="button" x-ref="announcementEditClose">
        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
          <path
            d="M13.41 12 19 6.41A1 1 0 0 0 17.59 5L12 10.59 6.41 5A1 1 0 0 0 5 6.41L10.59 12 5 17.59A1 1 0 0 0 6.41 19L12 13.41 17.59 19A1 1 0 0 0 19 17.59Z" />
        </svg>
      </button>

      <!-- Header -->
      <div class="flex items-start gap-3 px-6 pt-6">
        <div class="{{ $iconWrap }} mt-0.5 inline-flex h-9 w-9 items-center justify-center rounded-full ring-1">
          <i class="fas fa-pencil text-lg"></i>
        </div>
        <div>
          <h3 class="text-lg font-semibold text-gray-900" id="announcement-edit-title">
            {{ tenant_trans('lang.announcement_edit') ?? 'お知らせ編集' }}
          </h3>
          <p class="mt-0.5 text-sm text-gray-500" id="announcement-edit-desc">お知らせを編集します。</p>
        </div>
      </div>

      <!-- Body -->
      <form @submit.prevent="updateAnnouncement" class="max-h-[80vh] space-y-4 overflow-y-auto px-6 pb-4 pt-4"
        enctype="multipart/form-data">
        <!-- Title -->
        <div class="space-y-1">
          <label class="block text-sm font-medium text-gray-700"
            for="edit_title">{{ tenant_trans('lang.announcement_title') }}<span aria-hidden="true"
              class="text-red-500">*</span>
          </label>
          <input :class="formErrors.title ? 'border-red-500 ring-1 ring-red-400' : 'border-gray-300'"
            aria-describedby="edit-title-error" aria-required="true" autocomplete="off"
            class="{{ $inputFocus }} focus:outline-hidden w-full rounded-md border border-gray-200 px-3 py-2 text-sm placeholder:text-gray-400 focus:ring-2"
            id="edit_title" name="title" required type="text" x-bind:aria-invalid="!!formErrors.title"
            x-model="form.title" />
          <p class="mt-1 text-sm text-red-500" id="edit-title-error" x-show="formErrors.title"
            x-text="formErrors.title">
          </p>
        </div>

        <!-- Targeting -->
        <div class="space-y-2">
          <label class="block text-sm font-medium text-gray-700">
            {{ tenant_trans('lang.announcement_target_user_drilldown_store_group') ?? '送信先の指定' }}
          </label>
          <div class="flex items-center gap-4">
            <label class="flex cursor-pointer items-center gap-2">
              <input @change="resetTargets()" class="text-emerald-500 focus:ring-emerald-400" type="radio"
                value="everyone" x-model="form.target_type">
              <span class="text-sm">全員</span>
            </label>
            <label class="flex cursor-pointer items-center gap-2">
              <input @change="resetTargets()" class="text-emerald-500 focus:ring-emerald-400" type="radio"
                value="store_group" x-model="form.target_type">
              <span class="text-sm">店舗グループ指定</span>
            </label>
            <label class="flex cursor-pointer items-center gap-2">
              <input @change="resetTargets()" class="text-emerald-500 focus:ring-emerald-400" type="radio"
                value="user" x-model="form.target_type">
              <span class="text-sm">ユーザー指定</span>
            </label>
          </div>
        </div>

        <!-- Store Group Selection -->
        <div x-cloak x-show="form.target_type === 'store_group'">
          <x-back::select-multi :label="'店舗グループを選択'" :model="'form.store_group_ids'" :optionsVariable="'storeGroupSelectionOptions'" />
          <p class="mt-1 text-sm text-red-500" x-show="formErrors.store_group_ids" x-text="formErrors.store_group_ids">
          </p>
        </div>

        <!-- User Selection -->
        <div class="space-y-4 rounded-lg bg-gray-50/50 p-4 ring-1 ring-gray-200" x-cloak
          x-show="form.target_type === 'user'">
          <div>
            <x-back::select label="店舗グループで絞り込み" model="filterStoreGroupId" options-variable="storeGroupOptions" />
          </div>

          <div>
            <x-back::select-multi label="ユーザーを選択" model="form.user_ids" options-variable="userOptions" />
            <p class="mt-1 text-sm text-red-500" x-show="formErrors.user_ids" x-text="formErrors.user_ids"></p>
          </div>
        </div>

        <!-- Importance -->
        <div class="space-y-1">
          <label class="block text-sm font-medium text-gray-700" for="edit_importance">
            重要度<span aria-hidden="true" class="text-red-500">*</span>
          </label>
          <select :class="formErrors.importance ? 'border-red-500 ring-1 ring-red-400' : 'border-gray-300'"
            class="{{ $inputFocus }} focus:outline-hidden w-full rounded-md border border-gray-200 px-3 py-2 text-sm focus:ring-2"
            id="edit_importance" name="importance" required x-model="form.importance">
            <option value="urgent">🔴 緊急</option>
            <option value="important">🟡 重要</option>
            <option value="normal">🔵 通常</option>
          </select>
          <p class="mt-1 text-sm text-red-500" id="edit-importance-error" x-show="formErrors.importance"
            x-text="formErrors.importance"></p>
        </div>

        <!-- Date Range -->
        <div class="grid grid-cols-2 gap-4">
          <div class="space-y-1">
            <label class="block text-sm font-medium text-gray-700"
              for="edit_start_date">{{ tenant_trans('lang.announcement_start_date') ?? '開始日時' }}
            </label>
            <input :class="formErrors.start_date ? 'border-red-500 ring-1 ring-red-400' : 'border-gray-300'"
              class="{{ $inputFocus }} focus:outline-hidden w-full rounded-md border border-gray-200 px-3 py-2 text-sm placeholder:text-gray-400 focus:ring-2"
              id="edit_start_date" name="start_date" type="datetime-local" x-model="form.start_date" />
            <p class="mt-1 text-sm text-red-500" x-show="formErrors.start_date" x-text="formErrors.start_date"></p>
          </div>
          <div class="space-y-1">
            <label class="block text-sm font-medium text-gray-700"
              for="edit_end_date">{{ tenant_trans('lang.announcement_end_date') ?? '終了日時' }}
            </label>
            <input :class="formErrors.end_date ? 'border-red-500 ring-1 ring-red-400' : 'border-gray-300'"
              class="{{ $inputFocus }} focus:outline-hidden w-full rounded-md border border-gray-200 px-3 py-2 text-sm placeholder:text-gray-400 focus:ring-2"
              id="edit_end_date" name="end_date" type="datetime-local" x-model="form.end_date" />
            <p class="mt-1 text-sm text-red-500" x-show="formErrors.end_date" x-text="formErrors.end_date"></p>
          </div>
        </div>

        <!-- Is Published -->
        <div class="flex flex-wrap items-center gap-6">
          <label class="inline-flex cursor-pointer items-center">
            <input class="hidden" type="checkbox" x-model="form.is_published">
            <div :class="form.is_published ? 'bg-emerald-500 border-emerald-500' : 'bg-gray-200'"
              class="{{ $neutral['border'] ?? 'border-gray-300' }} relative h-6 w-11 rounded-full border transition-colors duration-200">
              <div :class="form.is_published ? 'translate-x-5' : 'translate-x-0'"
                class="shadow-xs absolute inset-y-0 left-0.5 my-auto h-5 w-5 rounded-full bg-white transition-transform duration-200">
              </div>
            </div>
            <span
              class="ml-3 text-sm font-medium text-gray-700">{{ tenant_trans('lang.announcement_is_published') }}</span>
          </label>

          {{-- 通知する (デフォルトOFF) --}}
          <label class="inline-flex cursor-pointer items-center">
            <input class="hidden" type="checkbox" x-model="form.send_notification">
            <div :class="form.send_notification ? 'bg-indigo-500 border-indigo-500' : 'bg-gray-200'"
              class="{{ $neutral['border'] ?? 'border-gray-300' }} relative h-6 w-11 rounded-full border transition-colors duration-200">
              <div :class="form.send_notification ? 'translate-x-5' : 'translate-x-0'"
                class="shadow-xs absolute inset-y-0 left-0.5 my-auto h-5 w-5 rounded-full bg-white transition-transform duration-200">
              </div>
            </div>
            <span class="ml-3 text-sm font-medium text-gray-700">
              <i class="fas fa-bell mr-1 text-indigo-400" x-show="form.send_notification"></i>
              <i class="fas fa-bell-slash mr-1 text-gray-400" x-show="!form.send_notification"></i>
              通知する
            </span>
          </label>
        </div>

        {{-- 添付ファイル --}}
        <div class="space-y-1">
          <label class="block text-sm font-medium text-gray-700">添付ファイル <span
              class="text-xs text-gray-400">(最大5件・10MB/件)</span></label>
          <div
            class="relative overflow-hidden rounded-md border border-dashed border-gray-300 bg-gray-50/40 px-4 py-3 transition-colors hover:border-indigo-400">
            <input
              @change="$refs.editFileText.innerText = $el.files.length ? Array.from($el.files).map(f => f.name).join(', ') : '選択されていません'"
              accept=".pdf,.jpg,.jpeg,.png,.xlsx,.xls,.docx,.doc,.zip,.csv"
              class="absolute inset-0 h-full w-full cursor-pointer opacity-0" multiple name="attachments[]"
              type="file" x-ref="editAttachmentInput">
            <div class="pointer-events-none flex flex-col gap-1">
              <div class="flex items-center gap-3">
                <span
                  class="shadow-xs shrink-0 rounded-sm bg-white px-2.5 py-1.5 text-xs font-semibold text-gray-700 ring-1 ring-inset ring-gray-300">ファイルを選択</span>
                <span class="truncate text-sm text-gray-500" x-ref="editFileText">選択されていません</span>
              </div>
              <p class="mt-1 text-[10px] text-gray-400">PDF, 画像, Excel, Word, ZIP, CSV</p>
            </div>
          </div>
          {{-- Show existing attachments --}}
          <template x-if="selectedAnnouncement && (selectedAnnouncement.attachment_urls || []).length > 0">
            <div class="mt-2 space-y-1">
              <p class="text-xs font-medium text-gray-500">既存の添付ファイル</p>
              <template :key="att.url" x-for="att in (selectedAnnouncement.attachment_urls || [])">
                <div class="flex items-center gap-2 rounded-sm bg-gray-50 px-2 py-1 text-xs text-gray-600">
                  <i class="fas fa-paperclip text-gray-400"></i>
                  <a :href="att.url" class="hover:underline" target="_blank" x-text="att.name"></a>
                  <button @click="removeExistingAttachment(att)"
                    class="focus:outline-hidden ml-auto text-gray-400 hover:text-red-500" title="削除"
                    type="button">
                    <i class="fas fa-times"></i>
                  </button>
                </div>
              </template>
            </div>
          </template>
          <p class="mt-1 text-sm text-red-500" x-show="formErrors.attachments" x-text="formErrors.attachments"></p>
        </div>

        <!-- Content -->
        <x-back::wysiwyg :label="tenant_trans('lang.announcement_content')" error="formErrors.content" x-model="form.content" />

        <!-- Footer actions -->
        <div class="mt-6 flex items-center justify-end gap-2 pt-4">
          <x-back::button :tone="'neutral'" class="{{ $focusRing }} focus:outline-hidden"
            on-click="isEditDialogOpen = false" type="button"
            x-bind:disabled="loading">{{ tenant_trans('create.cancel') }}</x-back::button>

          @has_any_permission([\App\Enums\Permission::EDIT_ANNOUNCEMENT_MASTER])
            <x-back::button class="{{ $btn }}" type="submit" x-bind:disabled="loading">
              <svg class="mr-2 h-5 w-5 animate-spin text-white" fill="none" viewBox="0 0 24 24" x-show="loading">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="4"
                  stroke="currentColor">
                </circle>
                <path class="opacity-75" d="M4 12a8 8 0 018-8v8z" fill="currentColor"></path>
              </svg>{{ tenant_trans('lang.update') ?? '更新' }}</x-back::button>
          @endhas_any_permission
        </div>
      </form>
    </div>
  </div>
</template>
