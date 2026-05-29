@extends('tenant.Back.layouts.master')

@section('content')
  @php
    use App\Enums\Permission;

    // ===== Theme tokens & fallbacks =====
    $isDark = $theme['is_dark'] ?? false;
    $headingText = $neutral['textStrong'] ?? 'text-gray-900';
    $subtleText = $neutral['textSubtle'] ?? 'text-gray-700';
    $mutedText = $neutral['textMuted'] ?? 'text-gray-500';
    $faintText = $neutral['textFaint'] ?? 'text-gray-400';
    $surfaceBase = $surface['base'] ?? 'bg-gray-50';
    $surfaceCard = $surface['card'] ?? 'bg-white';
    $panelBorder = $neutral['border'] ?? 'border-gray-200';
    $bgSoft = $neutral['bgSoft'] ?? 'bg-gray-100';

    // Use theme system variables instead of parsing
    $brandBg = $bgClass ?? 'bg-emerald-600';
    $brandTextAction = $text['600'] ?? 'text-emerald-600';

    // Tab active states (High contrast for accessibility)
    $tabActiveBg = $isDark ? 'bg-white text-gray-900' : 'bg-gray-900 text-white';
    $tabInactiveText = $isDark ? 'text-gray-300' : 'text-gray-700';
    $tabHoverBg = $neutral['bgSoft'] ?? 'hover:bg-gray-100';
  @endphp

  <style>
    @keyframes moveDeliveryCar {
      0% {
        transform: translateX(-100%);
        opacity: 0;
      }

      10% {
        opacity: 1;
      }

      90% {
        transform: translateX(110%);
        opacity: 1;
      }

      100% {
        opacity: 0;
      }
    }

    .animate-moveDeliveryCar {
      animation: moveDeliveryCar 2s linear infinite;
    }

    @keyframes emptyFloat {

      0%,
      100% {
        transform: translateY(0);
      }

      50% {
        transform: translateY(-6px);
      }
    }

    .animate-emptyFloat {
      animation: emptyFloat 2.4s ease-in-out infinite;
    }
  </style>

  {{-- ===== Outer Page Container ===== --}}
  <div class="{{ $surfaceBase }} flex min-h-[calc(100vh-6rem)] justify-center px-4 py-10">
    <div class="w-full max-w-5xl space-y-6" data-initial-tab="{{ request('tab') ?? '' }}" x-data="dynamic_form_tabs()"
      x-init="init()">

      {{-- ===== Page Title & Subtitle ===== --}}
      <div class="mb-4">
        <h1 class="{{ $headingText }} text-lg font-semibold">{{ tenant_trans('create.text_424') }}</h1>
        <p class="{{ $mutedText }} text-sm">{{ tenant_trans('create.text_425') }}</p>
      </div>

      {{-- ===== タブ & フォームパネル（forms がある時だけ） ===== --}}
      <template x-if="forms.length">
        <div class="space-y-4">
          {{-- Tab Buttons --}}
          <div
            class="{{ $panelBorder }} {{ $surfaceCard }} shadow-xs mb-4 flex rounded-md border border-gray-200 p-1 text-sm"
            x-cloak>
            <template :key="f.id" x-for="f in forms">
              <button
                :class="currentId === f.id ?
                    '{{ $tabActiveBg }}' :
                    'bg-transparent {{ $tabInactiveText }} {{ $tabHoverBg }}'"
                @click="showTab(f.id)" class="flex-1 rounded-sm px-4 py-2 transition" type="button"
                x-text="f.tab_label || f.name || ('Form #' + f.id)">
              </button>
            </template>
          </div>

          {{-- Dynamic Form Panel --}}
          <div class="{{ $surfaceCard }} {{ $panelBorder }} relative rounded-lg border border-gray-200 p-6 shadow-sm"
            x-ref="panel">
            {{-- Loading overlay with delivery truck --}}
            <div class="{{ $surfaceCard }}/70 absolute inset-0 z-10 flex items-center justify-center" x-cloak
              x-show="loading">
              <svg aria-hidden="true" class="animate-moveDeliveryCar {{ $brandTextAction }} h-10 w-20"
                viewBox="0 0 120 60" xmlns="http://www.w3.org/2000/svg">
                <rect fill="currentColor" height="20" rx="5" ry="5" width="80" x="10" y="20" />
                <rect fill="currentColor" height="15" opacity=".35" width="20" x="60" y="10" />
                <circle cx="30" cy="45" fill="currentColor" opacity=".8" r="8" />
                <circle cx="80" cy="45" fill="currentColor" opacity=".8" r="8" />
              </svg>
            </div>

            {{-- Injected form content --}}
            <div x-cloak x-show="panelHtml[currentId]">
              <div x-html="panelHtml[currentId]"></div>
            </div>
          </div>
        </div>
      </template>

      {{-- ===== 空状態（forms が 0 件のとき） ===== --}}
      <div
        class="{{ $surfaceCard }} {{ $panelBorder }} flex flex-col items-center space-y-6 rounded-lg border border-gray-200 p-8 text-center shadow-sm"
        x-cloak x-show="!forms.length && !loading">

        {{-- ふわふわ SVG アイコン --}}
        <svg class="animate-emptyFloat {{ $brandTextAction }} h-24 w-24" viewBox="0 0 160 120"
          xmlns="http://www.w3.org/2000/svg">
          <!-- ノート＆ペン -->
          <rect fill="currentColor" height="72" opacity="0.12" rx="12" ry="12" width="96" x="32"
            y="26" />
          <rect :fill="isDark ? '#374151' : 'white'" height="60" rx="8" ry="8" width="80" x="40"
            y="32" />
          <!-- 行 -->
          <line opacity="0.4" stroke-width="1.5" stroke="currentColor" x1="48" x2="112" y1="44"
            y2="44" />
          <line opacity="0.3" stroke-width="1.5" stroke="currentColor" x1="48" x2="104" y1="54"
            y2="54" />
          <line opacity="0.25" stroke-width="1.5" stroke="currentColor" x1="48" x2="100" y1="64"
            y2="64" />
          <line opacity="0.2" stroke-width="1.5" stroke="currentColor" x1="48" x2="96" y1="74"
            y2="74" />
          <!-- ペン -->
          <g transform="translate(90 70) rotate(-25)">
            <rect fill="currentColor" height="8" rx="4" ry="4" width="28" x="0" y="0" />
            <polygon fill="currentColor" opacity="0.8" points="28,0 36,4 28,8" />
          </g>
          <!-- きらきら -->
          <circle cx="46" cy="32" fill="currentColor" opacity="0.4" r="3" />
          <circle cx="120" cy="40" fill="currentColor" opacity="0.25" r="2" />
          <circle cx="54" cy="88" fill="currentColor" opacity="0.3" r="2.5" />
        </svg>

        <div class="space-y-2">
          <h2 class="{{ $headingText }} text-base font-semibold">{{ tenant_trans('create.text_426') }}</h2>
          <p class="{{ $mutedText }} text-sm">
            {{ tenant_trans('create.text_427') }}<br>{{ tenant_trans('create.text_428') }}</p>
        </div>
        @has_any_permission([Permission::ADMIN, Permission::SUPPLIER])
          <a class="{{ $brandBg }} inline-flex items-center gap-2 rounded-md px-4 py-2 text-sm font-medium text-white shadow-sm transition-all hover:brightness-95"
            href="{{ route('tenant.master.dynamic_form.index', ['tenant' => current_tenant()]) }}">
            <span>{{ tenant_trans('create.text_429') }}</span>
            <i class="fa fa-arrow-right text-xs"></i>
          </a>
        @endhas_any_permission
      </div>
    </div>
  </div>
@endsection
