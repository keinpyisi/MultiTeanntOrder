@php
  $isDark = $theme['is_dark'] ?? false;
  $hue = $neutralHue ?? 'slate';
  $headingText = $neutral['textStrong'] ?? 'text-gray-900';
  $subtleText = $neutral['textSubtle'] ?? 'text-gray-700';
  $mutedText = $neutral['textMuted'] ?? 'text-gray-500';
  $faintText = $neutral['textFaint'] ?? 'text-gray-400';
  $panelBorder = $neutral['border'] ?? 'border-gray-200';
  $bgSoft = $neutral['bgSoft'] ?? 'bg-gray-50';
  $surfaceCard = $surface['card'] ?? 'bg-white';

  // ===== Theme tokens (safe fallbacks) =====
  $focusRing =
      $theme['focus_ring'] ?? 'focus-visible:ring-emerald-500 focus-visible:ring-2 focus-visible:ring-offset-2';
  $panelRing = $theme['ring']['300'] ?? 'ring-emerald-300';

  $brandHue = $theme['name'] ?? 'emerald';
  $gradFrom = "from-{$brandHue}-200";
  $gradVia = "via-{$brandHue}-400";
  $gradTo = "to-{$brandHue}-600";
  $barFrom = "from-{$brandHue}-600";
  $barVia = "via-{$brandHue}-700";
  $barTo = "to-{$brandHue}-800";
@endphp

<!-- Product Download Modal (TOP / Progress) -->
<div
  :class="[
      'fixed inset-0 bg-black/70 backdrop-blur-xs flex items-center justify-center',
      isDownloadListOpen ? 'pointer-events-none z-[900]' : 'z-[900]'
      {{-- lower than list --}}
  ]"
  :inert="isDownloadListOpen ? '' : null" @keydown.escape.window="if (!isDownloading) isDownloadModalOpen = false"
  {{-- disable when list is on top --}} {{-- trap only if topmost --}} aria-labelledby="download-title" aria-modal="true" role="dialog" x-cloak
  x-show="isDownloadModalOpen" x-trap.noscroll="isDownloadModalOpen && !isDownloadListOpen">
  <div @click.away="if (!isDownloading && !isDownloadListOpen) isDownloadModalOpen = false"
    class="{{ $panelRing }} {{ $surfaceCard }} w-full max-w-md overflow-hidden rounded-2xl p-8 shadow-2xl ring-1">
    <h2 class="{{ $headingText }} mb-6 flex items-center gap-3 text-2xl font-extrabold" id="download-title">
      <span>{{ tenant_trans('dl.text_001') }}</span>
    </h2>

    <p class="{{ $subtleText }} mb-8 text-sm leading-relaxed tracking-wide">{{ tenant_trans('dl.text_002') }}</p>

    <!-- Progress -->
    <template x-if="isDownloading">
      <div class="mb-6">
        <div :aria-valuenow="Math.round(downloadProgress)" aria-valuemax="100" aria-valuemin="0"
          class="{{ $gradFrom }} {{ $gradVia }} {{ $gradTo }} {{ $isDark ? 'bg-gray-800' : 'bg-gray-100' }} relative h-5 w-full overflow-hidden rounded-full bg-gradient-to-r shadow-inner"
          role="progressbar">
          <div :style="{ width: Math.max(0, Math.min(100, downloadProgress)) + '%' }"
            class="{{ $barFrom }} {{ $barVia }} {{ $barTo }} absolute inset-y-0 left-0 rounded-full bg-gradient-to-r transition-all duration-500 ease-in-out">
          </div>
        </div>

        <div class="{{ $headingText }} mt-2 flex select-none justify-between text-xs font-medium tracking-wider">
          <span x-text="formatBytes(downloadLoadedBytes)"></span>
          <template x-if="downloadTotalBytes > 0">
            <span>/ <span x-text="formatBytes(downloadTotalBytes)"></span></span>
          </template>
          <span><span x-text="Math.round(downloadProgress)"></span>%</span>
        </div>

        <p aria-live="polite" class="sr-only">{{ tenant_trans('dl.text_003') }}<span
            x-text="Math.round(downloadProgress)"></span>{{ tenant_trans('dl.text_004') }}</p>
      </div>
    </template>

    <!-- Actions -->
    <div class="flex justify-end gap-3">
      <x-back::button
        class="{{ $border['600'] ?? ($btn ? 'border-current' : 'border-emerald-600') }} {{ $text['600'] ?? ($btn ? 'text-white' : 'text-emerald-600') }} {{ $btn ? str_replace('text-white', '', $btn) : 'hover:bg-emerald-600' }} {{ $focusRing }} focus:outline-hidden rounded-full border px-5 py-2 text-sm font-semibold shadow-md transition-colors duration-300 hover:text-white"
        on-click="cancelDownload()" type="button"
        x-bind:disabled="!isDownloading">{{ tenant_trans('dl.cancel') }}</x-back::button>

      <x-back::button
        class="{{ $btnGhost ?? 'rounded-md border ' . $panelBorder . ' ' . $surfaceCard . ' px-4 py-2 ' . $subtleText . ' hover:' . $bgSoft }} {{ $focusRing }}"
        on-click="isDownloadModalOpen = false" type="button"
        x-bind:disabled="isDownloading">{{ tenant_trans('dl.close') }}</x-back::button>
    </div>
  </div>
</div>
