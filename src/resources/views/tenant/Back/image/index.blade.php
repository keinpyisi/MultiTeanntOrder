@extends('tenant.Back.layouts.master')

@section('content')
  @php
    // Theme tokens
    $isDark = $theme['is_dark'] ?? false;
    $headingText = $neutral['textStrong'] ?? 'text-gray-900';
    $subtleText = $neutral['textSubtle'] ?? 'text-gray-700';
    $mutedText = $neutral['textMuted'] ?? 'text-gray-500';
    $panelBorder = $neutral['border'] ?? 'border-gray-200';
    $surfaceCard = $surface['card'] ?? 'bg-white';
    $inputBg = $isDark ? 'bg-slate-950/40' : 'bg-white';
    $themeColor = $theme['name'] ?? 'emerald';

    $inputStyle = "w-full rounded-md border {$panelBorder} {$inputBg} px-3 py-2 text-sm {$headingText} placeholder:text-gray-400 focus:outline-hidden focus:ring-2 focus:ring-{$themeColor}-200 focus:border-{$themeColor}-500";
  @endphp

  <div class="mx-auto max-w-7xl px-4 py-6" x-data="master_images_index()" x-init="init()">
    @include('tenant.Back.modals.image.edit')

    <div class="{{ $panelBorder }} {{ $surface['panel'] ?? 'bg-white/90' }} shadow-xs rounded-xl border">
      <div class="p-6">
        <!-- Header -->
        <div class="mb-4 flex flex-wrap items-start justify-between gap-3">
          <div>
            <h2 class="{{ $headingText }} text-2xl font-semibold tracking-tight">{{ tenant_trans('image.title') }}</h2>
            @if (config('tenant.filesystem.use_sqlite_storage'))
              <span
                class="ml-2 inline-flex items-center rounded-md bg-blue-50 px-2 py-1 text-xs font-medium text-blue-700 ring-1 ring-inset ring-blue-700/10">Mode:
                SQLITE</span>
            @endif
          </div>
          <div class="flex items-center gap-2">
            <x-back::button :color="true" icon="fas fa-plus" label="{{ tenant_trans('image.upload_new') }}"
              on-click="openAdd()" />
          </div>
        </div>

        <!-- Search -->
        <div class="mb-6 grid grid-cols-1 gap-3 sm:grid-cols-3">
          <div>
            <label class="{{ $subtleText }} mb-1 block text-xs font-medium">{{ tenant_trans('image.keywords') }}</label>
            <input @keydown.enter="applySearch()" class="{{ $inputStyle }}"
              placeholder="{{ tenant_trans('image.filename') }}" type="search" x-model="ft.keyword" />
          </div>
          <div class="flex items-end gap-2">
            <x-back::button :color="true" icon="fas fa-search" on-click="applySearch()">
              {{ tenant_trans('image.search') }}
            </x-back::button>
            <x-back::button icon="fas fa-eraser" on-click="clearSearch()">
              {{ tenant_trans('image.clear') }}
            </x-back::button>
          </div>
        </div>

        <!-- Loading -->
        <div class="py-10 text-center" x-show="loading">
          <i class="fas fa-circle-notch fa-spin text-3xl text-gray-400"></i>
        </div>

        <!-- content -->
        <div x-show="!loading">

          <!-- Grid View -->
          <div class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5">
            <template :key="image.image_id" x-for="image in images">
              <div
                class="{{ $surfaceCard }} {{ $panelBorder }} shadow-xs group relative flex flex-col overflow-hidden rounded-lg border transition hover:shadow-md">
                <!-- Image -->
                <div @click="openFullscreen(image)"
                  class="relative flex aspect-square w-full cursor-zoom-in items-center justify-center overflow-hidden bg-gray-100">
                  <img :src="getImageUrl(image)" alt="" class="h-full w-full object-contain">

                  <!-- Overlay Actions (prevent bubbling to fullscreen) -->
                  <div
                    class="absolute inset-0 flex items-center justify-center gap-2 bg-black/40 opacity-0 transition-opacity group-hover:opacity-100">
                    <button @click.stop="openEdit(image)"
                      class="rounded-full bg-white p-2 text-gray-800 hover:bg-gray-100"
                      title="{{ tenant_trans('image.edit_image') }}">
                      <i class="fas fa-pen"></i>
                    </button>
                    <button @click.stop="confirmDelete(image)"
                      class="rounded-full bg-red-500 p-2 text-white hover:bg-red-600"
                      title="{{ tenant_trans('lang.delete') }}">
                      <i class="fas fa-trash"></i>
                    </button>
                  </div>
                </div>

                <!-- Info -->
                <div class="p-3">
                  <h3 class="{{ $headingText }} truncate text-sm font-medium" x-text="image.image_filename"></h3>
                  <div class="{{ $mutedText }} mt-1 flex items-center justify-between text-xs">
                    <span x-text="image.image_fileext"></span>
                    <span x-text="image.image_size"></span>
                    <span x-text="Math.round(image.image_filesize / 1024) + ' KB'"></span>
                  </div>
                </div>
              </div>
            </template>
          </div>

          <div class="{{ $mutedText }} py-10 text-center" x-show="images.length === 0">
            {{ tenant_trans('image.no_images') }}
          </div>

          <div class="mt-4">
            @include('tenant.Back.layouts.paginate')
          </div>
        </div>

      </div>
    </div>
    <template x-teleport="body">
      <div @keydown.escape.window="closeFullscreen()"
        class="fixed inset-0 z-[9999] flex items-center justify-center bg-black/90 p-4" role="dialog" x-cloak
        x-show="fullscreenImage" x-transition.opacity>

        <div @click.away="closeFullscreen()" class="relative max-h-[90vh] max-w-[90vw]">
          <button @click="closeFullscreen()"
            class="focus:outline-hidden absolute -right-4 -top-10 text-xl text-white hover:text-gray-300">
            <i class="fas fa-times"></i>
          </button>

          <img :src="getFullImageUrl(fullscreenImage)" alt=""
            class="max-h-[85vh] max-w-full rounded-sm object-contain shadow-2xl">

          <div class="mt-2 text-center text-white">
            <p class="text-lg font-semibold" x-text="fullscreenImage?.image_filename"></p>
          </div>
        </div>
      </div>
    </template>
  </div>
@endsection
