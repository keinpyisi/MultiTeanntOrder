@php
  // Brand helpers (safe defaults) - use proper theme variables for gradient support
  $themeColor = $theme['name'] ?? 'emerald';

  // Extract background class from button theme, preserving full gradient classes
  $extractBgFromBtn = function ($btnClasses) {
      if (!$btnClasses) {
          return null;
      }
      // Match full gradient patterns or single bg- classes
      if (
          preg_match(
              '/\bbg-gradient-[\w\-]+(?: from-[\w\-]+)?(?: via-[\w\-]+)?(?: to-[\w\-]+)?/',
              $btnClasses,
              $matches,
          )
      ) {
          return $matches[0];
      }
      if (preg_match('/\bbg-[\w\-]+/', $btnClasses, $matches)) {
          return $matches[0];
      }
      return null;
  };

  $brandBg = $theme['active_bg'] ?? ($bgClass ?? ($extractBgFromBtn($btn) ?? "bg-{$themeColor}-600"));
  $brandRing = $theme['ring_base'] ?? "ring-{$themeColor}-600";
  $isDark = $theme['is_dark'] ?? false;
  // Neutral styles
  $headingText = $neutral['textStrong'] ?? 'text-gray-900';
  $subtleText = $neutral['textSubtle'] ?? 'text-gray-700';
  $faintText = $neutral['textFaint'] ?? 'text-gray-400';
  $panelBorder = $neutral['border'] ?? 'border-gray-200';
  $surfaceCard = $surface['card'] ?? 'bg-white';
  $hoverBg = $neutral['bgSoft'] ?? 'hover:bg-gray-100';

  // Consistent pill sizes
  $pill =
      'h-9 min-w-[36px] px-3 flex items-center justify-center rounded-md border transition-all text-sm font-medium focus:outline-hidden focus:ring-2 focus:ring-offset-2';
  $navBtn = "{$pill} {$panelBorder} {$surfaceCard} text-gray-700 hover:bg-gray-100 disabled:opacity-30 disabled:cursor-not-allowed";
  $activeBtn = "{$pill} {$brandBg} text-white border-transparent shadow-xs hover:brightness-105";
@endphp

<nav aria-label="Pagination" class="select-none py-4">
  <div class="flex w-full justify-center">
    <div class="inline-flex items-center gap-1.5 sm:hidden">
      <!-- Mobile: compact paginator -->
      <button :disabled="current_page <= 1" @click="changePage(Math.max(1, (Number(current_page)||1) - 1))"
        class="{{ $navBtn }} min-w-[52px] px-2" type="button">
        {{ tenant_trans('lang.previous') ?? '前' }}
      </button>

      <div
        class="{{ $panelBorder }} {{ $surfaceCard }} {{ $headingText }} flex min-w-[108px] items-center justify-center rounded-md border px-2 py-2 text-xs font-semibold">
        <span x-text="Number(current_page) || 1"></span>
        <span class="{{ $faintText }} mx-1">/</span>
        <span x-text="Number(last_page_paginate) || 1"></span>
      </div>

      <button :disabled="Number(current_page) >= Number(last_page_paginate)"
        @click="changePage(Math.min(Number(last_page_paginate)||1, (Number(current_page)||1) + 1))"
        class="{{ $navBtn }} min-w-[52px] px-2" type="button">
        {{ tenant_trans('lang.next') ?? '次' }}
      </button>
    </div>

    <div class="hidden items-center gap-1.5 sm:inline-flex">

      <!-- Prev -->
      <button :disabled="current_page <= 1" @click="changePage(Math.max(1, (Number(current_page)||1) - 1))"
        class="{{ $navBtn }}" type="button">
        {{ tenant_trans('lang.previous') ?? '前' }}
      </button>

      <!-- Optional jump -10 for large pagers -->
      <button :disabled="Number(current_page) <= 10" @click="changePage(Math.max(1, (Number(current_page)||1) - 10))"
        class="{{ $navBtn }}" title="Jump back 10 pages" type="button"
        x-show="(Number(last_page_paginate)||1) >= 50">
        -10
      </button>

      <!-- Page numbers: centered group -->
      <div class="inline-flex items-center gap-1.5">
        <template :key="'pg-' + index" x-for="(it, index) in window.makePager(current_page, last_page_paginate, 2)">
          <div class="contents">
            <!-- Ellipsis -->
            <span class="{{ $faintText }} px-1 text-sm" x-show="it === '…'">…</span>

            <!-- Page -->
            <template x-if="it !== '…'">
              <div class="contents">
                <!-- Active -->
                <button @click="changePage(Number(it))" aria-current="page" class="{{ $activeBtn }}"
                  x-show="Number(it) === Number(current_page)">
                  <span x-text="it"></span>
                </button>

                <!-- Inactive -->
                <button @click="changePage(Number(it))" class="{{ $navBtn }}"
                  x-show="Number(it) !== Number(current_page)">
                  <span x-text="it"></span>
                </button>
              </div>
            </template>
          </div>
        </template>
      </div>

      <!-- Optional +10 jump -->
      <button @click="changePage(Math.min((Number(last_page_paginate)||1), (Number(current_page)||1) + 10))"
        class="{{ $navBtn }}" title="Jump forward 10 pages" type="button"
        x-show="(Number(last_page_paginate)||1) >= 50">
        +10
      </button>

      <!-- Next -->
      <button :disabled="Number(current_page) >= Number(last_page_paginate)"
        @click="changePage(Math.min(Number(last_page_paginate)||1, (Number(current_page)||1) + 1))"
        class="{{ $navBtn }}" type="button">
        {{ tenant_trans('lang.next') ?? '次' }}
      </button>

    </div>
  </div>
</nav>
