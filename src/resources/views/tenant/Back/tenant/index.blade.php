{{-- resources/views/tenant/Back/tenant_settings.blade.php --}}
@extends('tenant.Back.layouts.master')

@section('content')
  @php
    /**
     * Theme tokens
     */
    $panelCls =
        ($rounded ?? 'rounded-xl') .
        ' ' .
        ($neutral['border'] ?? 'border-gray-200') .
        ' ' .
        ($surface['panel'] ?? 'bg-white/90') .
        ' border border-gray-200 shadow-xs backdrop-blur-xs';

    // Enhanced sidebar styling
    $textActive = $text['700'] ?? 'text-red-700';
    $textMuted = $text['500'] ?? 'text-gray-500';
    $bgActive = $bg['50'] ?? 'bg-red-50';
    $hoverBg = 'hover:' . ($bg['50'] ?? 'bg-gray-50');

    // Active state: subtle background + colored text + colored border/ring
    $navItemActive = "{$bgActive} {$textActive} font-medium shadow-xs ring-1 ring-black/5";
    $navItemInactive = 'text-gray-600 hover:text-gray-900 hover:bg-gray-50';

    $tabs = [
        ['tenant', tenant_trans('tab_menu.label_tenant'), tenant_trans('tab_menu.tenant_info')],
        ['maintenance_mode', tenant_trans('tab_menu.label_maintenance'), tenant_trans('tab_menu.maintenance_mode')],
        ['tenant_colors', tenant_trans('tab_menu.tenant_color'), tenant_trans('tab_menu.tenant_color')],
        ['homes', tenant_trans('tab_menu.label_homes'), tenant_trans('tab_menu.homes')],
        ['taxes', tenant_trans('tab_menu.label_taxes'), tenant_trans('tab_menu.taxes')],
        ['work_flow', tenant_trans('tab_menu.label_workflow'), tenant_trans('tab_menu.work_flow')],
        [
            'product_main_categories',
            tenant_trans('tab_menu.label_product_main_categories'),
            tenant_trans('tab_menu.product_main_categories'),
        ],
        ['templates', tenant_trans('tab_menu.label_templates'), tenant_trans('tab_menu.templates')],
        ['orders', tenant_trans('tab_menu.orders'), tenant_trans('tab_menu.orders')],
        ['orders_product', tenant_trans('tab_menu.label_orders_product'), tenant_trans('tab_menu.orders_product')],
        ['orders_request', tenant_trans('tab_menu.label_orders_request'), tenant_trans('tab_menu.orders_request')],
        [
            'third_party_order',
            tenant_trans('tab_menu.label_third_party_order'),
            tenant_trans('tab_menu.third_party_order'),
        ],
        ['rental_settings', tenant_trans('tab_menu.label_rental_settings'), tenant_trans('tab_menu.rental_settings')],
        ['carts', tenant_trans('tab_menu.label_carts'), tenant_trans('tab_menu.carts')],
        ['product', tenant_trans('tab_menu.label_product'), tenant_trans('tab_menu.product')],
        ['stores', tenant_trans('tab_menu.label_stores'), tenant_trans('tab_menu.stores')],
        ['store_groups', tenant_trans('tab_menu.label_store_groups'), tenant_trans('tab_menu.store_groups')],
        ['prefectures', tenant_trans('tab_menu.label_prefectures'), tenant_trans('tab_menu.prefectures')],
        ['cities', tenant_trans('tab_menu.label_cities'), tenant_trans('tab_menu.cities')],
        ['login_history', tenant_trans('tab_menu.label_login_history'), tenant_trans('tab_menu.login_history')],
        ['batch_logs', tenant_trans('tab_menu.label_batch_logs'), tenant_trans('tab_menu.batch_logs')],
        ['queue_logs', tenant_trans('tab_menu.label_queue_logs'), tenant_trans('tab_menu.queue_logs')],
        [
            'notification_pattern',
            tenant_trans('tab_menu.label_notification_pattern'),
            tenant_trans('tab_menu.notification_pattern'),
        ],
        [
            'holiday_settings',
            tenant_trans('tab_menu.label_holiday_settings'),
            tenant_trans('tab_menu.holiday_settings'),
        ],
        ['glossary', tenant_trans('tab_menu.glossary_setting'), tenant_trans('tab_menu.glossary_setting_desc')],
    ];

    // Icons refined (same SVGs)
    // ... (keeping existing icons array to save space in this prompt, assuming they are unchanged) ...
    $icons = [
        'tenant' =>
            '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>',
        'maintenance_mode' =>
            '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
        'tenant_colors' =>
            '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"/></svg>',
        'homes' =>
            '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>',
        'taxes' =>
            '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
        'work_flow' =>
            '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/></svg>',
        'product_main_categories' =>
            '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>',
        'templates' =>
            '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7v8a2 2 0 002 2h6M8 7V5a2 2 0 012-2h4.586a1 1 0 01.707.293l4.414 4.414a1 1 0 01.293.707V15a2 2 0 01-2 2h-2M8 7H6a2 2 0 00-2 2v10a2 2 0 002 2h8a2 2 0 002-2v-2"/></svg>',
        'orders' =>
            '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>',
        'orders_product' =>
            '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/></svg>',
        'carts' =>
            '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 110-4 2 2 0 010 4z"/></svg>',
        'product' =>
            '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 8h14M5 8a2 2 0 110-4h14a2 2 0 110 4M5 8v10a2 2 0 002 2h10a2 2 0 002-2V8m-9 4h4"/></svg>',
        'stores' =>
            '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>',
        'third_party_order' =>
            '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/></svg>',
        'prefectures' =>
            '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>',
        'cities' =>
            '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>',
        'login_history' =>
            '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
        'batch_logs' =>
            '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M19.428 15.428a2 2 0 00-1.022-.547l-2.384-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z"/></svg>',
        'queue_logs' =>
            '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 10h16M4 14h16M4 18h16"/></svg>',
        'notification_pattern' =>
            '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>',
        'holiday_settings' =>
            '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>',
        'orders_request' =>
            '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>',
        'glossary' =>
            '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>',
        'rental_settings' =>
            '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>',
        'store_groups' =>
            '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/></svg>',
    ];
    // Map icons to keys
    // (Ensure array keys match exactly)

    $labels = collect($tabs)->mapWithKeys(fn($t) => [$t[0] => $t[1]])->all();
  @endphp

  <div class="{{ $surface['base'] }} h-[calc(100vh-64px)] overflow-hidden" data-tab-labels='@json($labels)'
    x-data="master_tenants_index()">
    @include('tenant.Back.components.global_loading')

    <div class="flex h-full">
      <!-- Sidebar -->
      <aside
        class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['panel'] ?? 'bg-white/80' }} shadow-xs backdrop-blur-xs hidden w-64 flex-none overflow-y-auto border-r md:flex md:flex-col">
        <div
          class="{{ $surface['panel'] ?? 'bg-white/95' }} {{ $neutral['border'] ?? 'border-gray-100' }} sticky top-0 z-10 border-b p-4 backdrop-blur-sm">
          <div class="{{ $neutral['textMuted'] ?? 'text-gray-800' }} flex items-center gap-2">
            <div class="flex h-8 w-8 items-center justify-center rounded-lg bg-gray-900 text-white">
              <svg class="h-5 w-5" fill="none" stroke-width="2" stroke="currentColor" viewBox="0 0 24 24">
                <path
                  d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"
                  stroke-linecap="round" stroke-linejoin="round" />
                <path d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" stroke-linecap="round" stroke-linejoin="round" />
              </svg>
            </div>
            <div>
              <h2 class="{{ $neutral['textMuted'] ?? 'text-gray-900' }} text-sm font-bold tracking-tight">Settings</h2>
              <p class="{{ $neutral['textFaint'] ?? 'text-gray-500' }} text-[10px] font-medium">System Configuration</p>
            </div>
          </div>
        </div>

        <nav class="flex-1 space-y-0.5 p-3">
          @foreach ($tabs as [$key, $label, $desc])
            @php $icon = $icons[$key] ?? $icons['tenant']; @endphp
            <button @click="showTab('{{ $key }}')"
              class="outline-hidden group flex w-full flex-col gap-0.5 rounded-lg px-3 py-2.5 text-left transition-all duration-200 focus-visible:ring-2 focus-visible:ring-indigo-500"
              type="button" x-bind:aria-selected="currentTab === '{{ $key }}'"
              x-bind:class="currentTab === '{{ $key }}' ? '{{ $navItemActive }}' : '{{ $navItemInactive }}'">

              <div class="flex items-center justify-between">
                <span class="flex items-center gap-3">
                  <span
                    :class="currentTab === '{{ $key }}' ? '{{ $text['600'] ?? 'text-red-600' }}' :
                        '{{ $neutral['textFaint'] ?? 'text-gray-400' }} group-hover:{{ $neutral['textMuted'] ?? 'text-gray-500' }}'"
                    class="transition-colors">
                    {!! $icon !!}
                  </span>
                  <span class="text-sm font-medium">{{ $label }}</span>
                </span>
                <svg class="{{ $text['500'] ?? 'text-red-500' }} h-4 w-4" fill="none" stroke-width="2"
                  stroke="currentColor" viewBox="0 0 24 24" x-show="currentTab === '{{ $key }}'">
                  <path d="M9 5l7 7-7 7" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
              </div>
            </button>
          @endforeach
        </nav>
      </aside>

      <!-- Mobile Nav (Horizontal Scroll) -->
      <div
        class="{{ $surface['panel'] ?? 'bg-white' }} {{ $neutral['border'] ?? 'border-gray-200' }} shadow-xs fixed left-0 right-0 top-16 z-20 flex snap-x gap-2 overflow-x-auto border-b px-4 py-2 md:hidden">
        @foreach ($tabs as [$key, $label])
          <button @click="showTab('{{ $key }}')"
            class="snap-start whitespace-nowrap rounded-full border border-gray-200 px-3 py-1.5 text-xs font-medium transition-colors"
            x-bind:class="currentTab === '{{ $key }}' ? 'bg-gray-900 text-white border-transparent' :
                '{{ $surface['panel'] ?? 'bg-white' }} {{ $neutral['textMuted'] ?? 'text-gray-600' }} {{ $neutral['border'] ?? 'border-gray-200' }}'">
            {{ $label }}
          </button>
        @endforeach
      </div>

      <!-- Main content area -->
      <main class="w-full flex-1 overflow-y-auto bg-inherit p-4 pt-[60px] md:p-6 md:pt-6">
        <div class="w-full" x-ref="panelHost">

          <!-- Loading State -->
          <template x-if="!panels[currentTab] && loading">
            <div class="animate-pulse space-y-4">
              <div class="{{ $neutral['bgSoft'] ?? 'bg-gray-200' }} h-8 w-1/3 rounded-sm"></div>
              <div
                class="{{ $surface['card'] ?? 'bg-white' }} {{ $neutral['border'] ?? 'border-gray-100' }} shadow-xs h-64 rounded-xl border">
              </div>
            </div>
          </template>

          <template x-if="panels[currentTab]">
            <div class="animate-fade-in-up">
              <template x-if="currentTab === 'tenant'">
                <div data-tab="tenant">@include('tenant.Back.tabs.tenant.tenant')</div>
              </template>

              <template x-if="currentTab === 'maintenance_mode'">
                <div data-tab="maintenance_mode">@include('tenant.Back.tabs.tenant.maitainence')</div>
              </template>

              <template x-if="currentTab === 'tenant_colors'">
                <div data-tab="tenant_colors">@include('tenant.Back.tabs.tenant.tenant_colors')</div>
              </template>

              <template x-if="currentTab === 'homes'">
                <div data-tab="homes">@include('tenant.Back.tabs.tenant.home')</div>
              </template>

              <template x-if="currentTab === 'taxes'">
                <div data-tab="taxes">@include('tenant.Back.tabs.tenant.tax')</div>
              </template>
              <template x-if="currentTab === 'work_flow'">
                <div data-tab="work_flow">@include('tenant.Back.tabs.tenant.workflow')</div>
              </template>
              <template x-if="currentTab === 'product_main_categories'">
                <div data-tab="product_main_categories">
                  @include('tenant.Back.tabs.tenant.product_main_categories')
                </div>
              </template>

              <template x-if="currentTab === 'templates'">
                <div data-tab="templates">
                  @include('tenant.Back.tabs.tenant.templates')
                </div>
              </template>

              <template x-if="currentTab === 'orders'">
                <div data-tab="orders">@include('tenant.Back.tabs.tenant.order')</div>
              </template>
              <template x-if="currentTab === 'orders_product'">
                <div data-tab="orders_product">@include('tenant.Back.tabs.tenant.order_product')</div>
              </template>
              <template x-if="currentTab === 'orders_request'">
                <div data-tab="orders">@include('tenant.Back.tabs.tenant.order_request')</div>
              </template>

              <template x-if="currentTab === 'carts'">
                <div data-tab="carts">@include('tenant.Back.tabs.tenant.cart')</div>
              </template>

              <template x-if="currentTab === 'product'">
                <div data-tab="product">@include('tenant.Back.tabs.tenant.product')</div>
              </template>

              <template x-if="currentTab === 'stores'">
                <div data-tab="stores">@include('tenant.Back.tabs.tenant.store')</div>
              </template>

              <template x-if="currentTab === 'third_party_order'">
                <div data-tab="third_party_order">@include('tenant.Back.tabs.tenant.third_party_order')</div>
              </template>

              <template x-if="currentTab === 'prefectures'">
                <div data-tab="prefectures">@include('tenant.Back.tabs.tenant.prefecture')</div>
              </template>

              <template x-if="currentTab === 'cities'">
                <div data-tab="cities">@include('tenant.Back.tabs.tenant.city')</div>
              </template>
              <template x-if="currentTab === 'login_history'">
                <div data-tab="login_history">@include('tenant.Back.tabs.tenant.login_history')</div>
              </template>
              <template x-if="currentTab === 'batch_logs'">
                <div data-tab="batch_logs">@include('tenant.Back.tabs.tenant.batch_logs')</div>
              </template>
              <template x-if="currentTab === 'queue_logs'">
                <div data-tab="queue_logs">@include('tenant.Back.tabs.tenant.queue_logs')</div>
              </template>
              <template x-if="currentTab === 'notification_pattern'">
                <div data-tab="notification_pattern">@include('tenant.Back.tabs.tenant.notification_pattern')</div>
              </template>
              <template x-if="currentTab === 'holiday_settings'">
                <div data-tab="holiday_settings">@include('tenant.Back.tabs.tenant.holiday_settings')</div>
              </template>
              <template x-if="currentTab === 'glossary'">
                <div data-tab="glossary">@include('tenant.Back.tabs.tenant.glossary')</div>
              </template>
              <template x-if="currentTab === 'rental_settings'">
                <div data-tab="rental_settings">@include('tenant.Back.tabs.tenant.rental_settings')</div>
              </template>

            </div>
          </template>

          <template x-if="!panels[currentTab] && !loading">
            <div class="{{ $panelCls }} p-8 text-center">
              <div class="mb-4 inline-flex h-12 w-12 items-center justify-center rounded-full bg-gray-100">
                <svg class="h-6 w-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path
                    d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"
                    stroke-linecap="round" stroke-linejoin="round" stroke-width="2" />
                </svg>
              </div>
              <h3 class="text-sm font-medium text-gray-900">{{ tenant_trans('tab_menu.content_unavailable') }}</h3>
              <p class="mt-1 text-sm text-gray-500">{{ tenant_trans('index.text_148') }}</p>
            </div>
          </template>
        </div>
      </main>
    </div>
  </div>

  <style>
    .animate-fade-in-up {
      animation: fadeInUp 0.3s ease-out forwards;
    }

    @keyframes fadeInUp {
      from {
        opacity: 0;
        transform: translateY(10px);
      }

      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    /* Custom scrollbar for sidebar */
    aside::-webkit-scrollbar {
      width: 4px;
    }

    aside::-webkit-scrollbar-track {
      background: transparent;
    }

    aside::-webkit-scrollbar-thumb {
      background-color: #e5e7eb;
      border-radius: 20px;
    }
  </style>
@endsection
