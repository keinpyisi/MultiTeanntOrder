{{-- resources/views/tenant/Back/layouts/sidebar.blade.php --}}
@php
  // ---- Theme tokens (from theme_vars.php) with safe fallbacks ----
  // Use tenant's brand color instead of hardcoded indigo
$tenantBrandColor =
    \App\Http\Facades\TenantContext::get(\App\Enums\TenantContextKey::BRAND_PRIMARY->value) ??
    (\App\Http\Facades\TenantContext::get(\App\Enums\TenantContextKey::BUTTON_COLOR->value) ?? 'bg-indigo-600');
$brandTile = $brandBg ?? ($bgClass ?? $tenantBrandColor); // brand block
$activeBgSoft = $bg['50'] ?? ($bg50 ?? 'bg-indigo-50');
$activeText = $text['700'] ?? ($text700 ?? 'text-indigo-700');
$activeRing = $ring['100'] ?? ($ring100 ?? 'ring-indigo-100');
$text600Cls = $text['600'] ?? ($text600 ?? 'text-indigo-600');

$borderBase = $neutral['border'] ?? 'border-gray-200';
$borderWeak = $neutral['border'] ?? 'border-gray-100';
$panelBg = $surface['panel'] ?? 'bg-white';
$cardBg = $surface['card'] ?? 'bg-white';
$tenantName = current_tenant();

// Error colors (keep red for errors usually, or use danger palette)
$errBg = $danger['bg']['50'] ?? 'bg-red-50';
$errBorder = $danger['border']['100'] ?? 'border-red-100';
$errText = $danger['text']['700'] ?? 'text-red-700';
$errBtnText = $danger['text']['700'] ?? 'text-red-700';
$errBtnRing = $danger['ring']['200'] ?? 'ring-red-200';
$errBtnHover = $danger['bg']['50'] ?? 'hover:bg-red-50';

$textMuted = $neutral['textMuted'] ?? 'text-gray-500';
$textFaint = $neutral['textFaint'] ?? 'text-gray-400';
$textBase = $neutral['textSubtle'] ?? 'text-gray-700';
$hoverBg = $neutral['bgSoft'] ?? 'hover:bg-gray-50';
$bgWhite = $surface['card'] ?? 'bg-white';
@endphp

{{-- Z-index layering: app content < header/sidebar < mobile drawer < Swal(9999) --}}
<div :class="collapsed ? 'w-16' : 'w-72'" @keydown.escape.window="closeFlyout()"
  class="{{ $borderBase }} {{ $panelBg }} relative z-[12100] flex h-screen flex-col border-r backdrop-blur-sm transition-all duration-300 ease-in-out"
  style="z-index: 12100;" x-data="sidebarData()">
  {{-- Edge handle toggle (always visible, outside edge) --}}
  <button :aria-label="collapsed ? 'Expand sidebar' : 'Collapse sidebar'" :title="collapsed ? 'Expand' : 'Collapse'"
    @click.stop="setCollapsed(!collapsed)"
    class="{{ $borderBase }} {{ $bgWhite }} {{ $textMuted }} focus:outline-hidden group absolute -right-3 top-12 z-[12170] hidden h-7 w-7 place-items-center rounded-full border border-gray-200 shadow-sm lg:grid"
    style="z-index: 12170;" type="button">
    <i :class="collapsed ? 'fa-chevron-right translate-x-[1px]' : 'fa-chevron-left -translate-x-[1px]'"
      class="fas fa-fw transition-transform duration-200"></i>
  </button>

  {{-- Brand / Header --}}
  <div
    class="{{ $borderWeak }} {{ $panelBg }} sticky top-0 z-20 flex items-center justify-between gap-2 border-b px-3 py-3">
    <div :class="collapsed && 'mx-auto'" class="flex items-center gap-2">
      <div class="{{ $brandTile }} shadow-xs grid h-9 w-9 place-items-center rounded-xl text-white">
        <div class="{{ $brandTile }} shadow-xs grid h-9 w-9 place-items-center overflow-hidden rounded-xl">
          <img class="block h-9 w-9"
            src="{{ route('tenant.favicon.svg', ['tenant' => $tenantName]) }}?v={{ now()->timestamp }}">
        </div>
      </div>
      <div class="min-w-0" x-show="!collapsed">
        <div class="{{ $text600Cls }} truncate text-sm font-semibold leading-5">
          {{ config('app.name', 'Laravel') }}
        </div>
        <div class="{{ $textFaint }} text-xs">Dashboard</div>
      </div>
    </div>
  </div>

  {{-- Navigation --}}
  <nav aria-label="Sidebar" class="flex-1 overflow-y-auto px-2 py-2" data-sidebar-scroller x-ref="scroller">
    <ul class="space-y-1">
      {{-- SKELETON --}}
      <template x-if="menuLoading">
        <li class="px-1 py-1">
          <div class="space-y-1">
            <div class="{{ $textFaint }} px-2 pb-2 text-[11px]">
              <span class="inline-flex items-center gap-2">
                <span
                  class="{{ $neutral['bgMuted'] ?? 'bg-gray-300' }} h-2 w-2 animate-pulse rounded-full"></span>{{ tenant_trans('sidebars.text_001') }}</span>
              <span class="ml-2" x-show="menuSlow">{{ tenant_trans('sidebars.text_002') }}</span>
            </div>

            <template :key="i" x-for="i in [1,2,3,4,5,6,7]">
              <div class="flex items-center gap-3 rounded-xl px-3 py-2">
                <div class="{{ $neutral['bgMuted'] ?? 'bg-gray-200' }} h-5 w-5 animate-pulse rounded-sm"></div>
                <div class="{{ $neutral['bgMuted'] ?? 'bg-gray-200' }} h-3 w-40 max-w-[60%] animate-pulse rounded-sm"
                  x-show="!collapsed"></div>
              </div>
            </template>
          </div>
        </li>
      </template>

      {{-- ERROR --}}
      <template x-if="!menuLoading && menuError">
        <li
          class="{{ $errBorder }} {{ $errBg }} {{ $errText }} mx-2 my-2 rounded-xl border border-gray-200 px-3 py-3 text-sm">
          <div class="flex items-start gap-2">
            <i class="fas fa-triangle-exclamation mt-0.5"></i>
            <div class="min-w-0">
              <div class="font-semibold" x-text="menuError"></div>
              <button @click="buildMenu()"
                class="{{ $errBtnText }} {{ $errBtnRing }} {{ $errBtnHover }} {{ $bgWhite }} mt-2 inline-flex items-center gap-2 rounded-md px-2.5 py-1.5 text-xs font-semibold ring-1"
                type="button">
                <i class="fas fa-rotate-right"></i>{{ tenant_trans('sidebars.text_003') }}</button>
            </div>
          </div>
        </li>
      </template>

      {{-- REAL MENU --}}
      <template x-if="!menuLoading && !menuError">
        <template :key="item.title" x-for="item in menuItems">
          <li class="relative">
            @php $activeCls = "{$activeBgSoft} {$activeText} ring-1 {$activeRing}"; @endphp

            <!-- Parent row -->
            <div
              :class="[
                  'group relative flex items-center gap-3 rounded-xl px-3 py-2 transition cursor-pointer',
                  menuLoading ? 'opacity-60 pointer-events-none select-none' : '',
                  isItemActive(item) ? '{{ $activeCls }}' : '{{ $textBase }}'
              ]"
              :data-active="isItemActive(item) ? 'true' : null" :title="collapsed ? item.title : null"
              @click="if (menuLoading) return; item.submenu ? toggleSubmenu(item.title) : go(item.href)"
              @keydown.enter.prevent="if (menuLoading) return; item.submenu ? toggleSubmenu(item.title) : go(item.href)"
              @mouseenter="collapsed && item.submenu && openFlyout($event, item)"
              @mouseleave="collapsed && item.submenu && scheduleCloseFlyout()" role="button" tabindex="0">
              <!-- Left active bar -->
              <span :class="isItemActive(item) ? '{{ $brandTile }}' : 'bg-transparent'" aria-hidden="true"
                class="absolute bottom-1 left-1 top-1 w-1 rounded-full transition"></span>

              <i :class="[item.icon, isItemActive(item) ? '{{ $activeText }}' : '{{ $textMuted }}']"
                class="fas shrink-0 text-[15px] transition-colors"></i>

              <div class="min-w-0 flex-1" x-show="!collapsed">
                <span :class="shouldStrike(item.href) ? 'line-through' : ''" class="block truncate text-sm"
                  x-text="item.title"></span>
              </div>

              <button :aria-controls="`submenu-${item.title}`" :aria-expanded="openSubmenu === item.title"
                class="{{ $textFaint }} group-hover:{{ $textMuted }} grid h-6 w-6 place-items-center rounded-md transition"
                type="button" x-show="!collapsed && item.submenu">
                <i :class="openSubmenu === item.title ? 'rotate-90 {{ $activeText }}' : ''"
                  class="fas fa-chevron-right transition-transform"></i>
              </button>
            </div>

            <!-- Submenu (grouped if provided, otherwise flat) -->
            <div :id="`submenu-${item.title}`"
              class="{{ $borderWeak }} {{ $cardBg }}/70 ml-2 mt-1 rounded-xl border border-gray-200 p-2"
              x-show="!collapsed && item.submenu && openSubmenu === item.title" x-transition>
              <!-- Grouped -->
              <template x-if="item.submenuGroups && item.submenuGroups.length">
                <div class="space-y-3">
                  <template :key="grp.key" x-for="grp in item.submenuGroups">
                    <div>
                      <p class="{{ $textFaint }} px-3 text-[11px] font-semibold uppercase tracking-wide"
                        x-text="grp.label">
                      </p>
                      <ul class="mt-1 space-y-1">
                        <template :key="subItem.title" x-for="subItem in grp.items">
                          <li>
                            <a :aria-current="isActiveExact(subItem.href) ? 'page' : null"
                              :class="[
                                  'flex items-center gap-2 rounded-lg px-3 py-2 text-sm transition cursor-pointer',
                                  isActiveExact(subItem.href) ? '{{ $activeCls }}' :
                                  '{{ $textMuted }}'
                              ]"
                              :data-active="isActiveExact(subItem.href) ? 'true' : null" :href="subItem.href">
                              <i :class="[subItem.icon, isActiveExact(subItem.href) ? '{{ $activeText }}' :
                                  '{{ $textFaint }}'
                              ]"
                                class="fas text-[13px]" x-show="subItem.icon"></i>
                              <span :class="shouldStrike(subItem.href) ? 'line-through' : ''" class="truncate"
                                x-text="subItem.title"></span>
                            </a>
                          </li>
                        </template>
                      </ul>
                    </div>
                  </template>
                </div>
              </template>

              <!-- Flat -->
              <template x-if="!item.submenuGroups || !item.submenuGroups.length">
                <ul class="space-y-1">
                  <template :key="subItem.title" x-for="subItem in item.submenu">
                    <li>
                      <a :aria-current="isActiveExact(subItem.href) ? 'page' : null"
                        :class="[
                            'flex items-center gap-2 rounded-lg px-3 py-2 text-sm transition cursor-pointer',
                            isActiveExact(subItem.href) ? '{{ $activeCls }}' :
                            '{{ $textMuted }}'
                        ]"
                        :data-active="isActiveExact(subItem.href) ? 'true' : null" :href="subItem.href">
                        <i :class="[subItem.icon, isActiveExact(subItem.href) ? '{{ $activeText }}' : '{{ $textFaint }}']"
                          class="fas text-[13px]" x-show="subItem.icon"></i>
                        <span :class="shouldStrike(subItem.href) ? 'line-through' : ''" class="truncate"
                          x-text="subItem.title"></span>

                      </a>
                    </li>
                  </template>
                </ul>
              </template>
            </div>
          </li>
        </template>
      </template>
    </ul>

  </nav>

  {{-- Footer --}}
  <div class="{{ $borderWeak }} {{ $textFaint }} border-t px-3 py-3 text-center text-[11px]">
    © {{ date('Y') }} {{ config('app.name', 'Laravel') }}
  </div>

  <!-- FLY-OUT: appears only when collapsed -->
  <div :style="{ top: flyout.top + 'px' }" @mouseenter="cancelCloseFlyout()" @mouseleave="scheduleCloseFlyout()"
    class="{{ $borderBase }} {{ $bgWhite }} fixed left-20 z-[12150] w-64 overflow-hidden rounded-xl border border-gray-200 shadow-xl"
    style="z-index: 12150;" x-show="collapsed && flyout.open" x-transition>
    <div class="{{ $borderWeak }} {{ $textMuted }} border-b px-3 py-2 text-xs font-semibold"
      x-text="flyout.title">
    </div>
    <ul class="max-h-[60vh] space-y-1 overflow-auto p-2">
      <template :key="sub.href" x-for="sub in flyout.items">
        <li>
          <a :class="isActiveExact(sub.href) ? '{{ $activeBgSoft }} {{ $activeText }} ring-1 {{ $activeRing }}' : ''"
            :data-active="isActiveExact(sub.href) ? 'true' : null" :href="sub.href"
            class="{{ $textBase }} flex cursor-pointer items-center gap-2 rounded-lg px-3 py-2 text-sm">
            <i :class="[sub.icon, isActiveExact(sub.href) ? '{{ $activeText }}' : '{{ $textFaint }}']"
              class="fas text-[13px]" x-show="sub.icon"></i>
            <span :class="shouldStrike(sub.href) ? 'line-through' : ''" class="truncate" x-text="sub.title"></span>

          </a>
        </li>
      </template>
    </ul>
  </div>
</div>
