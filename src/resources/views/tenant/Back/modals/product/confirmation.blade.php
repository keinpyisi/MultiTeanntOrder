@php
  $isDark = $theme['is_dark'] ?? false;
  $hue = $neutralHue ?? 'slate';
  $headingText = $neutral['textStrong'] ?? 'text-gray-900';
  $subtleText = $neutral['textSubtle'] ?? 'text-gray-700';
  $mutedText = $neutral['textMuted'] ?? 'text-gray-500';
  $panelBorder = $neutral['border'] ?? 'border-gray-200';
  $bgSoft = $neutral['bgSoft'] ?? 'bg-gray-50';
  $surfaceCard = $surface['card'] ?? 'bg-white';

  $themeColor = $theme['name'] ?? 'emerald';
  $btn = "bg-{$themeColor}-600 hover:bg-{$themeColor}-700 text-white px-4 py-2 rounded-md shadow-xs transition-colors";
  $btnGhost = "border border-{$themeColor}-200 bg-white text-{$themeColor}-700 px-4 py-2 rounded-md hover:bg-{$themeColor}-50 transition-colors";
@endphp

<div @click.away="existingProductDialogOpen = false" @keydown.escape.window="existingProductDialogOpen = false"
  aria-describedby="overwrite-desc" aria-labelledby="overwrite-title" aria-modal="true"
  class="fixed inset-0 z-[9999] flex items-center justify-center bg-black/60 backdrop-blur-[2px] transition-opacity"
  role="dialog" x-cloak x-show="existingProductDialogOpen" x-transition:enter-end="opacity-100"
  x-transition:enter-start="opacity-0" x-transition:enter="duration-200 ease-out" x-transition:leave-end="opacity-0"
  x-transition:leave-start="opacity-100" x-transition:leave="duration-150 ease-in">
  <div
    class="{{ $surfaceCard }} {{ $isDark ? 'ring-white/10' : 'ring-black/5' }} w-full max-w-md origin-center rounded-xl p-6 shadow-2xl ring-1 transition-all will-change-transform motion-reduce:transform-none motion-reduce:transition-none"
    x-transition:enter-end="opacity-100 scale-100 translate-y-0"
    x-transition:enter-start="opacity-0 scale-75 translate-y-1"
    x-transition:enter="duration-300 ease-[cubic-bezier(0.175,0.885,0.32,1.275)]"
    x-transition:leave-end="opacity-0 scale-90 translate-y-1"
    x-transition:leave-start="opacity-100 scale-100 translate-y-0" x-transition:leave="duration-200 ease-in">
    <h2 class="{{ $headingText }} mb-3 text-lg font-semibold" id="overwrite-title">
      {{ tenant_trans('lang.existing_found', ['data' => '商品コート']) }}
    </h2>

    <p class="{{ $subtleText }} mb-4 text-sm" id="overwrite-desc">
      {{ tenant_trans('lang.overwrite_confirm_note') ?? '以下のコードは既に存在します。上書きしてもよろしいですか？' }}
    </p>

    <div
      class="{{ $panelBorder }} {{ $bgSoft }} {{ $subtleText }} {{ $isDark ? 'ring-white/5' : 'ring-gray-100' }} max-h-[300px] overflow-y-auto rounded-sm border border-gray-200 p-4 text-sm ring-1">
      <ul aria-label="Existing product codes" class="list-disc pl-5">
        <template :key="code" x-for="code in existingProductCodes">
          <li x-text="code"></li>
        </template>
      </ul>
    </div>

    <div class="mt-6 flex justify-end gap-2">
      <button @click="existingProductDialogOpen = false" class="{{ $btnGhost }}" type="button">
        {{ tenant_trans('lang.cancel') }}
      </button>

      <button @click="confirmOverwriteImport" class="{{ $btn }}" type="button">
        {{ tenant_trans('lang.yes_overwrite_it') }}
      </button>
    </div>
  </div>
</div>
