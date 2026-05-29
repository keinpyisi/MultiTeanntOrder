@php
  // Re-use theme tokens from parent or define defaults
  $isDark = $theme['is_dark'] ?? false;
  $headingText = $neutral['textStrong'] ?? 'text-gray-900';
  $subtleText = $neutral['textSubtle'] ?? 'text-gray-700';
  $mutedText = $neutral['textMuted'] ?? 'text-gray-500';
  $panelBorder = $neutral['border'] ?? 'border-gray-200';
  $surfaceCard = $surface['card'] ?? 'bg-white';

  $themeColor = $theme['name'] ?? 'emerald';

  // Use proper theme button classes that handle both solid colors and gradients
  $btnPrimary = $btn ?? "bg-{$themeColor}-600 hover:bg-{$themeColor}-700 text-white";
  $focusRing = "focus-visible:ring-{$themeColor}-400";
@endphp
<template x-teleport="body">
  <div @click.self="closeModal()" @keydown.escape.window="closeModal()" aria-modal="true"
    class="fixed inset-0 z-[12200] flex items-center justify-center bg-black/60 backdrop-blur-[2px]" role="dialog"
    x-cloak x-show="activeModal === 'create' || activeModal === 'edit'">

    <form @submit.prevent="save"
      class="{{ $surfaceCard }} relative mx-auto flex w-full max-w-2xl flex-col overflow-hidden rounded-xl shadow-2xl ring-1 ring-black/5"
      x-transition:enter-end="opacity-100 scale-100" x-transition:enter-start="opacity-0 scale-95"
      x-transition:enter="duration-300 ease-out" x-transition:leave-end="opacity-0 scale-95"
      x-transition:leave-start="opacity-100 scale-100" x-transition:leave="duration-200 ease-in">

      <!-- Header -->
      <div class="{{ $panelBorder }} flex items-center justify-between border-b px-6 py-4">
        <h3 class="{{ $headingText }} text-lg font-semibold">
          <span x-show="activeModal === 'create'">{{ tenant_trans('image.upload_new') }}</span>
          <span x-show="activeModal === 'edit'">{{ tenant_trans('image.edit_image') }}</span>
        </h3>
        <button @click="closeModal()" class="{{ $mutedText }} hover:{{ $headingText }}" type="button">
          <i class="fas fa-times"></i>
        </button>
      </div>

      <!-- Body -->
      <div class="space-y-4 overflow-y-auto p-6" style="max-height: 80vh;">

        <!-- Preview / Dropzone -->
        <div class="flex flex-col items-center justify-center">

          <!-- Has Preview -->
          <template x-if="form.previewUrl">
            <div class="group relative">
              <img :src="form.previewUrl" @click="$refs.fileInput.click()" alt="{{ tenant_trans('image.preview') }}"
                class="{{ $panelBorder }} max-h-64 cursor-pointer rounded-sm border border-gray-200 object-contain hover:opacity-80">
              <button @click="removeFile()"
                class="absolute -right-2 -top-2 rounded-full bg-red-500 p-1 text-white shadow-sm hover:bg-red-600"
                title="{{ tenant_trans('image.remove_reset') }}" type="button">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path d="M6 18L18 6M6 6l12 12" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path>
                </svg>
              </button>
            </div>
          </template>

          <!-- No Preview (Dropzone) -->
          <template x-if="!form.previewUrl">
            <div @click="$refs.fileInput.click()"
              @dragleave.prevent="$el.classList.remove('border-blue-500', 'bg-blue-50')"
              @dragover.prevent="$el.classList.add('border-blue-500', 'bg-blue-50')"
              @drop.prevent="$el.classList.remove('border-blue-500', 'bg-blue-50'); handleDrop($event)"
              class="{{ $panelBorder }} flex h-48 w-full cursor-pointer flex-col items-center justify-center rounded-lg border-2 border-dashed transition-colors hover:bg-gray-50">

              <i class="fas fa-cloud-upload-alt {{ $mutedText }} mb-2 text-4xl"></i>
              <p class="{{ $subtleText }} font-medium">{{ tenant_trans('image.drag_drop') }}</p>
              <p class="{{ $mutedText }} mt-1 text-xs">{{ tenant_trans('image.file_requirements') }}</p>
            </div>
          </template>

          <input @change="handleFileChange" accept="image/*" class="hidden" type="file" x-ref="fileInput">
          <p class="mt-1 text-sm text-red-500" x-text="formErrors.image_file"></p>
        </div>

        <!-- Metadata Inputs -->
        <div>
          <x-back::input :error="'formErrors.image_filename'" label="{{ tenant_trans('image.filename') }}" required
            x-model="form.image_filename" />
          <p class="{{ $mutedText }} mt-1 text-xs">{{ tenant_trans('image.leave_empty') }}</p>
        </div>

      </div>

      <!-- Footer -->
      <div class="{{ $panelBorder }} flex justify-end gap-3 border-t bg-gray-50/50 px-6 py-4">
        <x-back::button :tone="'neutral'" on-click="closeModal()"
          type="button">{{ tenant_trans('image.cancel') }}</x-back::button>
        <x-back::button :loading="'processing'"
          class="{{ $btnPrimary }} shadow-xs focus:outline-hidden inline-flex items-center justify-center rounded-md border border-transparent px-4 py-2 text-sm font-medium focus:ring-2 focus:ring-offset-2"
          type="submit">{{ tenant_trans('image.save') }}</x-back::button>
      </div>

    </form>
  </div>
</template>
