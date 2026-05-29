{{-- resources/views/tenant/Back/home/index.blade.php --}}
@extends('tenant.Back.layouts.master')

@section('content')
  @php
    use App\Enums\Permission;

    // ==== Theme tokens / panels ====
    $panel =
        ($rounded ?? 'rounded-md') .
        ' ' .
        ($neutral['border'] ?? 'border-gray-200') .
        ' ' .
        ($surface['panel'] ?? 'bg-white/90') .
        ' border border-gray-200 shadow-xs';

    $brandBg = $brandBg ?? ($bgClass ?? ($theme['bg']['600'] ?? 'bg-indigo-600'));
    $text400 = $text['400'] ?? 'text-indigo-400';
    $text600 = $text['600'] ?? 'text-indigo-600';
    $text800 = $text['800'] ?? 'text-indigo-800';

    // Theme-aware text colors for dark mode
    $textStrong = $neutral['textStrong'] ?? 'text-gray-900';
    $textMuted = $neutral['textMuted'] ?? 'text-gray-500';
    $textFaint = $neutral['textFaint'] ?? 'text-gray-400';
    $textSubtle = $neutral['textSubtle'] ?? 'text-gray-600';

    $user = current_user();

    $allowedMainCatIds =
        $user
            ?->productMainCategories()
            ->pluck('code')
            //->map(fn($v) => (int) $v)
            ->unique()
            ->values()
            ->all() ?? [];
    // Check for permissions
    $canViewOnlineUsers = has_any_permission([Permission::VIEW_LOGGED_IN_USERS]);
    $canViewAnnouncements = has_any_permission([Permission::DASHBOARD_SHOW_ANNOUNCEMENT]);
    $canViewActivities = has_any_permission([Permission::DASHBOARD_ACTIVITY_LOG]);
  @endphp

  <div class="container relative z-0 mx-auto px-4 py-6" x-data="home_list({
      canViewOnlineUsers: @js($canViewOnlineUsers),
      canViewAnnouncements: @js($canViewAnnouncements),
      canViewActivities: @js($canViewActivities),
  })">
    <!-- ========== Global dashboard toolbar ========== -->
    <section class="{{ $panel }} mb-4 p-4" x-data="{
        interval: 'daily',
        auto: false,
        t: null,
        setIntervalAll(v) {
            this.interval = v;
            window.dispatchEvent(new CustomEvent('dashboard-interval', { detail: v }))
        },
        toggleAuto() {
            this.auto = !this.auto;
            if (this.auto) {
                // Auto refresh every 60s while tab is visible
                this.t = setInterval(() => {
                    if (!document.hidden) {
                        window.dispatchEvent(new CustomEvent('dashboard-refresh'))
                    }
                }, 60000) // 60 seconds
            } else {
                clearInterval(this.t);
                this.t = null
            }
        },
        refreshAll() { window.dispatchEvent(new CustomEvent('dashboard-refresh')) },
        cleanup() {
            if (this.t) {
                clearInterval(this.t);
                this.t = null
            }
        }
    }" x-on:beforeunload.window="cleanup()"
      x-on:pagehide.window="cleanup()">

      <div>
        <h1 class="text-xl font-semibold text-gray-900">{{ tenant_trans('home.text_001') }}</h1>
        <p class="text-xs text-gray-500">{{ tenant_trans('home.text_002') }}</p>
      </div>

      <div class="mt-3 flex flex-wrap items-center gap-2">
        <!-- Segmented period -->
        {{-- <div
 class="{{ $rounded ?? 'rounded-md' }} {{ $neutral['border'] ?? 'border-gray-200' }} flex items-center gap-1 border border-gray-200 bg-white p-1">
 <x-back::button class="rounded-sm px-3 py-1.5 text-xs font-medium transition-colors"
 on-click="setIntervalAll('daily')" x-bind:class="interval === 'daily' ? '{{ $brandBg }} text-white border-transparent' :
 'border border-gray-200 bg-gray-100 text-gray-800'">{{ tenant_trans('home.text_003')
 }}</x-back::button>

 <x-back::button class="rounded-sm px-3 py-1.5 text-xs font-medium transition-colors"
 on-click="setIntervalAll('weekly')" x-bind:class="interval === 'weekly' ? '{{ $brandBg }} text-white border-transparent' :
 'border border-gray-200 bg-gray-100 text-gray-800'">{{ tenant_trans('home.text_004')
 }}</x-back::button>

 <x-back::button class="rounded-sm px-3 py-1.5 text-xs font-medium transition-colors"
 on-click="setIntervalAll('monthly')" x-bind:class="interval === 'monthly' ? '{{ $brandBg }} text-white border-transparent' :
 'border border-gray-200 bg-gray-100 text-gray-800'">{{ tenant_trans('home.text_005')
 }}</x-back::button>
 </div> --}}

        <!-- Auto refresh toggle -->
        <x-back::button on-click="toggleAuto()">
          <i class="fa fa-refresh mr-1.5" x-bind:class="auto ? 'animate-spin {{ $text600 }}' : 'text-gray-500'"></i>
          <span x-text="auto ? @js(tenant_trans('lang.auto_refresh_on')) : @js(tenant_trans('lang.auto_refresh_off'))"></span>
        </x-back::button>

        <!-- Manual refresh -->
        <x-back::button :color="true" icon="fa fa-sync-alt"
          on-click="refreshAll()">{{ tenant_trans('home.text_006') }}</x-back::button>
      </div>
    </section>

    {{-- === カウンタ初期化（統計/グラフ描画枚数） === --}}
    @php
      $renderedStats = 0;
      $renderedCharts = 0;
    @endphp

    @php
      // Normalize $status_data into: ["本部承認まち" => "ST-0000011", ...]
      $statusKeyByLabel = [];
      $statusesPayload = $status_data; // supports the provided payload shape
      foreach ($statusesPayload as $row) {
          $label = $row['status'] ?? ($row['status_name'] ?? null); // your sample uses "status"
          $key = $row['status_key'] ?? null;
          if ($label && $key) {
              $statusKeyByLabel[$label] = $key; // e.g., "出荷完了" => "ST-0000016"
          }
      }

    @endphp

    <!-- ========== Stat cards ========== -->
    <section aria-live="polite" class="mb-8 space-y-4 md:mb-10 xl:mb-12">
      @php
        $statPermissionMap = [
            'monthly_order' => Permission::STAT_THIS_MONTH_ORDER_COUNT,
            'monthly_usage' => Permission::STAT_THIS_MONTH_ORDER_COST,
            'number_of_unprocessed_cases' => Permission::STAT_UNPROCESSED_ORDERS,
            'assigned_store_monthly_order' => Permission::ASSIGNED_STORE_MONTHLY_ORDER,
            'store_manager_pending_monthly_order' => Permission::STORE_MANAGER_PENDING_MONTHLY_ORDER,
            'hansoku_store_manager_pending_monthly_order' => Permission::HANSOKU_STORE_MANAGER_PENDING_MONTHLY_ORDER,
            'headquarter_pending_monthly_order' => Permission::HEADQUARTER_PENDING_MONTHLY_ORDER,
            'hansoku_headquarter_pending_monthly_order' => Permission::HANSOKU_HEADQUARTER_PENDING_MONTHLY_ORDER,
            'supplier_pending_monthly_order' => Permission::SUPPLIER_PENDING_MONTHLY_ORDER,
            'hansoku_supplier_pending_monthly_order' => Permission::HANSOKU_SUPPLIER_PENDING_MONTHLY_ORDER,
            'delivery_pending_monthly_order' => Permission::DELIVERY_PENDING_MONTHLY_ORDER,
            'hansoku_delivery_pending_monthly_order' => Permission::HANSOKU_DELIVERY_PENDING_MONTHLY_ORDER,
            'unconfirmed_rejected_orders' => Permission::UNCONFIRMED_REJECTED_ORDERS,
            'hansoku_unconfirmed_rejected_orders' => Permission::HANSOKU_UNCONFIRMED_REJECTED_ORDERS,
            'hansoku_monthly_requests_by_promotion_dept' => Permission::HANSOKU_MONTHLY_REQUESTS_BY_PROMOTION_DEPT,
            // 'status_1' => Permission::STAT_PENDING_HQ_APPROVAL,
        ];

        // ユーザー権限を考慮して「表示されうる統計カード」が1つでもあるか事前判定
        // has_permission([...]) ヘルパがある前提（なければ独自ロジックに置換）
        $potentialStatCount = 0;
        foreach ($dashboard_stats ?? [] as $stat) {
            $perm = $statPermissionMap[$stat['keys']] ?? null;
            $permList = is_array($perm) ? array_values(array_filter($perm)) : array_filter([$perm]);

            $derivedStatusKey = $statusKeyByLabel[$stat['label']] ?? null;
            if ($derivedStatusKey) {
                $permList[] = $derivedStatusKey;
            }

            // NEW: main category scope check for monthly_usage_main_category_*
            $mainCatOk = true;
            if (isset($stat['keys']) && str_starts_with($stat['keys'], 'monthly_usage_main_category_')) {
                $mainCatId = 0;
                if (preg_match('/^monthly_usage_main_category_([A-Za-z0-9]+)$/', (string) $stat['keys'], $m)) {
                    $mainCatId = $m[1];
                }
                $mainCatOk = in_array($mainCatId, $allowedMainCatIds, true);
                if ($mainCatOk) {
                    $permList[] = '(統計カード)' . $stat['label'];
                }
            }

            $permOk = empty($permList) || (function_exists('has_permission') && has_permission($permList));
            if ($permOk) {
                $potentialStatCount++;
            }
        }

      @endphp

      <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4" x-cloak x-show="dashboardReady">
        @foreach ($dashboard_stats as $stat)
          @php
            $perm = $statPermissionMap[$stat['keys']] ?? null;
            $permList = is_array($perm) ? array_values(array_filter($perm)) : array_filter([$perm]);

            $derivedStatusKey = $statusKeyByLabel[$stat['label']] ?? null;
            if ($derivedStatusKey) {
                $permList[] = $derivedStatusKey;
            }
            //dd($permList);

            // NEW: main category scope check for monthly_usage_main_category_*
            $mainCatOk = true;
            $labelStr = $stat['label']; // default fallback

            if (isset($stat['keys']) && str_starts_with($stat['keys'], 'monthly_usage_main_category_')) {
                $mainCatCode = 0;
                if (preg_match('/^monthly_usage_main_category_([A-Za-z0-9]+)$/', (string) $stat['keys'], $m)) {
                    $mainCatCode = $m[1];
                }
                $mainCatOk = in_array($mainCatCode, $allowedMainCatIds, true);
                if ($mainCatOk) {
                    $permList[] = '(統計カード)' . $stat['label'];

                    // Logic to extract dynamic parts and translate
                    if (preg_match('/^【(.*?)】今月の発注金額\((.*?)\)$/u', $stat['label'], $matches)) {
                        $rawPrefix = $matches[1];
                        $rawName = $matches[2];

                        $prefixKey = match ($rawPrefix) {
                            '定番商品発注' => 'product',
                            '販促物作成依頼' => 'dynamic_form',
                            default => null,
                        };

                        // Use transPrefix if key found, else raw
                        $transPrefix = $prefixKey ? tenant_trans('home.stat.prefix.' . $prefixKey) : $rawPrefix;
                        $transName = tenant_trans($rawName); // Attempt to translate name or return raw

                        $labelStr = tenant_trans('home.stat.monthly_usage_main_category', [
                            'prefix' => $transPrefix,
                            'name' => $transName,
                        ]);
                    }
                }
            } else {
                $labelStr = tenant_trans('home.stat.' . $stat['keys']);
            }
          @endphp

          @has_any_permission($permList)
            @php $renderedStats++; @endphp
            <x-back::stat-card :label="$labelStr" :stat-key="$stat['keys']" :type="str_starts_with($stat['keys'], 'monthly_usage_main_category_') ? 'monthly-category' : 'default'" :url="$stat['url']" />
          @endhas_any_permission
        @endforeach

      </div>

      @php
        // Keep skeleton predictable on reload: 4 on small, 16 on desktop grid.
        $skeletonCount = 16;
      @endphp
      @has_any_permission([Permission::DASHBOARD_SHOW_ANNOUNCEMENT])
        <!-- ========== Announcements ========== -->
        <template x-if="announcements.length > 0">
          <section class="mb-6" x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:enter-start="opacity-0 -translate-y-2" x-transition:enter="transition ease-out duration-300">
            <div
              class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $brandBg ?? 'ring-indigo-500/20' }} backdrop-blur-xs overflow-hidden rounded-xl border border-gray-200 bg-white/80 shadow-md ring-1">
              <!-- Header -->
              <div
                class="{{ $brandBg ?? 'bg-indigo-50/20' }}/10 flex items-center justify-between border-b bg-white/40 px-4 py-3">
                <div class="flex items-center gap-3">
                  <div
                    class="shadow-soft {{ $brandBg ?? 'bg-indigo-600' }} flex h-8 w-8 items-center justify-center rounded-lg text-white ring-1 ring-indigo-700/10">
                    <i class="fa fa-bullhorn text-xs"></i>
                  </div>
                  <div>
                    <h2 class="text-sm font-bold leading-none tracking-tight text-gray-900">お知らせ</h2>
                    <span class="mt-1 block text-[10px] font-medium text-gray-500">重要事項やアップデートのご案内</span>
                  </div>
                </div>
                <div class="flex items-center gap-3">
                  <button @click="announcements.forEach(a => markAsRead(a.announcement_id || a.id))"
                    class="{{ $text600 ?? 'text-indigo-600' }} hover:{{ $text800 ?? 'text-indigo-800' }} group flex items-center gap-1.5 text-[10px] font-bold uppercase tracking-wider transition-colors">
                    <i class="fa fa-check-double text-[9px] opacity-0 transition-opacity group-hover:opacity-100"></i>
                    すべて既読
                  </button>
                </div>
              </div>

              <!-- List -->
              <div class="bg-white/40">
                <template :key="a.announcement_id || a.id" x-for="a in announcements">
                  <div :class="a.is_read ? 'opacity-60 bg-gray-50/30' : 'bg-white/10'"
                    class="group relative flex items-center justify-between p-4 transition-all hover:bg-indigo-50/40">

                    <div class="flex min-w-0 flex-1 items-start gap-4">
                      <!-- Indicator -->
                      <div class="mt-1.5 shrink-0">
                        <template x-if="!a.is_read">
                          <span
                            :class="{
                                'bg-rose-500 ring-rose-100': a.importance === 'urgent',
                                'bg-amber-500 ring-amber-100': a.importance === 'important',
                                'bg-indigo-500 ring-indigo-100': !['urgent', 'important']
                                    .includes(a.importance)
                            }"
                            class="relative flex h-2 w-2 rounded-full ring-4">
                            <span
                              :class="{
                                  'bg-rose-400': a.importance === 'urgent',
                                  'bg-amber-400': a.importance === 'important',
                                  'bg-indigo-400': !['urgent', 'important'].includes(a
                                      .importance)
                              }"
                              class="absolute inset-0 animate-ping rounded-full opacity-75"></span>
                          </span>
                        </template>
                        <template x-if="a.is_read">
                          <span class="flex h-2 w-2 rounded-full bg-gray-300 ring-4 ring-gray-100"></span>
                        </template>
                      </div>

                      <div class="min-w-0 flex-1">
                        <div class="mb-1 flex items-center gap-3">
                          <span
                            :class="a.importance_color || (a.importance === 'high' ?
                                'bg-rose-50 text-rose-700 ring-rose-600/10' :
                                'bg-indigo-50 text-indigo-700 ring-indigo-600/10')"
                            class="inline-flex items-center gap-1 rounded-md px-1.5 py-0.5 text-[10px] font-bold ring-1 ring-inset">
                            <i :class="a.importance_icon ? 'fas ' + a.importance_icon : (a
                                .importance === 'high' ?
                                'fas fa-exclamation-triangle' : 'fas fa-bullhorn')"
                              class="text-[9px]"></i>
                            <span x-text="a.importance_label"></span>
                          </span>
                          <span class="font-mono text-[10px] font-medium text-gray-400"
                            x-text="a.published_at_human"></span>
                        </div>
                        <h3
                          @click="(() => {
 const startFmt = a.start_date_formatted ? `<div class='flex items-center gap-2 text-xs text-gray-500'><i class='fas fa-calendar-alt text-indigo-300'></i><span>公開開始</span><span class='font-semibold text-gray-700'>${a.start_date_formatted}</span></div>` : '';
 const endFmt = `<div class='flex items-center gap-2 text-xs text-gray-500'><i class='fas fa-calendar-check text-rose-300'></i><span>公開終了</span><span class='font-semibold text-gray-700'>${a.end_date_formatted || '指定なし'}</span></div>`;
 const createdBy = a.created_by ? `<div class='flex items-center gap-2 text-xs text-gray-500'><i class='fas fa-user-plus text-gray-300'></i><span>作成</span><span class='font-semibold text-gray-700'>${a.created_by}</span></div>` : '';
 const updatedBy = a.is_updated_after_start && a.updated_by ? `<div class='flex items-center gap-2 text-xs text-gray-500'><i class='fas fa-user-edit text-amber-300'></i><span>更新</span><span class='font-semibold text-gray-700'>${a.updated_by}</span><span class='text-gray-400'>${a.updated_at_human || ''}</span></div>` : '';
 const metaRows = [startFmt, endFmt, createdBy, updatedBy].filter(Boolean).join('');
 const metaHtml = metaRows ? `<div class='mb-3 space-y-1 rounded-md border border-gray-100 bg-gray-50/70 px-3 py-2'>${metaRows}</div>` : '';
 const contentHtml = `<div class='rounded-lg border border-gray-100 bg-gray-50/50 p-4 text-left text-sm font-normal leading-relaxed text-gray-700'>${a.content}</div>`;
 const attachList = (a.attachment_urls || []).length
 ? `<div class='mt-3 space-y-1'><p class='text-left text-[11px] font-semibold text-gray-500'><i class='fas fa-paperclip mr-1'></i>添付ファイル</p>${(a.attachment_urls||[]).map(f=>`<a class='flex items-center gap-2 rounded-sm bg-white px-2 py-1 text-xs text-indigo-600 ring-1 ring-inset ring-indigo-100 transition-colors hover:bg-indigo-50' href='${f.url}' target='_blank'><i class='fas fa-download text-[10px]'></i>${f.name}</a>`).join('')}</div>`
 : '';
 if (!a.is_read) {
 markAsRead(a.announcement_id || a.id);
 }
 window.Swal.fire({
 title: a.title,
 html: metaHtml + contentHtml + attachList,
 confirmButtonText: '閉じる',
 confirmButtonColor: '#4f46e5',
 width: '36rem',
 customClass: {
 title: 'text-lg font-bold text-gray-900 border-b border-gray-50 pb-4',
 container: 'backdrop-blur-xs',
 htmlContainer: 'swal2-html-container--announcement',
 }
 });
 })()"
                          class="cursor-pointer truncate text-sm font-semibold text-gray-900 transition-colors group-hover:text-indigo-600"
                          x-text="a.title"></h3>
                      </div>
                    </div>

                    <div class="ml-4 shrink-0">
                      <template x-if="!a.is_read">
                        <button @click="markAsRead(a.announcement_id || a.id)"
                          class="shadow-xs rounded-lg bg-white px-3 py-1.5 text-[11px] font-bold text-gray-700 ring-1 ring-inset ring-gray-200 transition-all hover:bg-indigo-600 hover:text-white hover:shadow-md hover:ring-indigo-600 active:scale-95">
                          <i class="fa fa-check mr-1 opacity-60"></i>
                          既読にする
                        </button>
                      </template>
                      <template x-if="a.is_read">
                        <span class="rounded-md bg-gray-100/50 px-2 py-1 text-[10px] font-bold text-gray-400">既読済み</span>
                      </template>
                    </div>
                  </div>
                </template>
              </div>

              <!-- Footer -->
              <div class="flex items-center justify-between border-t border-gray-100/80 bg-gray-50/50 px-4 py-3">

                <!-- Load More -->
                <template x-if="announcementPagination.current_page < announcementPagination.last_page">
                  <button :disabled="announcementPagination.loading_more" @click="loadMoreAnnouncements()"
                    class="shadow-xs group flex items-center gap-2 rounded-full bg-white px-4 py-1.5 text-xs font-bold text-indigo-600 ring-1 ring-inset ring-indigo-200 transition-all hover:bg-indigo-50 hover:shadow active:scale-95 disabled:opacity-50">
                    <span x-show="!announcementPagination.loading_more">もっと見る</span>
                    <span class="flex items-center gap-2" x-show="announcementPagination.loading_more">
                      <i class="fa fa-spinner animate-spin"></i>
                      読み込み中...
                    </span>
                    <i class="fa fa-chevron-down text-[9px] opacity-60 transition-transform group-hover:translate-y-0.5"
                      x-show="!announcementPagination.loading_more"></i>
                  </button>
                </template>
              </div>
            </div>
          </section>
        </template>
      @endhas_any_permission
      {{-- Initial stat-card skeleton: always show while stats API is loading --}}
      <div aria-busy="true" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4" x-cloak x-show="!dashboardReady">
        @for ($i = 0; $i < $skeletonCount; $i++)
          <div :class="{ 'hidden lg:block': {{ $i }} >= 4 }"
            class="{{ $rounded ?? 'rounded-md' }} {{ $panelBorder ?? 'border-gray-200' }} {{ $surfaceCard ?? 'bg-white' }} shadow-xs relative overflow-hidden border p-4">
            <div class="animate-pulse space-y-3">
              <div class="flex items-start justify-between gap-3">
                <div class="flex min-w-0 items-center gap-2">
                  <div class="h-6 w-6 rounded-sm bg-gray-200"></div>
                  <div class="h-3 w-24 rounded bg-gray-200"></div>
                </div>
                <div class="h-3 w-3 rounded-sm bg-gray-200"></div>
              </div>
              <div class="h-7 w-2/3 rounded bg-gray-200"></div>
              <div class="h-2 w-1/2 rounded bg-gray-100"></div>
            </div>
            <div
              class="skeleton-shimmer absolute inset-0 -translate-x-full bg-gradient-to-r from-transparent via-white/40 to-transparent">
            </div>
          </div>
        @endfor
      </div>
    </section>

    <style>
      @keyframes skeleton-shimmer-slide {
        100% {
          transform: translateX(100%);
        }
      }

      .skeleton-shimmer {
        animation: skeleton-shimmer-slide 1.4s ease-in-out infinite;
      }
    </style>

    <!-- ========== Charts + Activity ========== -->
    <div class="mt-2 grid grid-cols-6 gap-4">
      <!-- Charts -->
      @foreach ($dashboard_chart_metrics as $chart)
        @has_any_permission($chart['permission'])
          @php $renderedCharts++; @endphp
          <div class="{{ $panel }} relative z-0 col-span-6 p-4 md:col-span-3 xl:col-span-2" x-data="chartComponent('{{ $chart['keys'] }}', '{{ $chart['duration'] ?? 'monthly' }}', '{{ $chart['type'] ?? 'line' }}')"
            x-on:beforeunload.window="destroy()" x-on:dashboard-interval.window="changeInterval($event.detail)"
            x-on:dashboard-refresh.window="fetchData()" x-on:pagehide.window="destroy()">

            <!-- Header -->
            <div class="mb-2 flex items-start justify-between gap-2">
              <div>
                <h3 class="{{ $textStrong }} text-base font-semibold">
                  @php
                    $__chartKey = (string) ($chart['keys'] ?? '');
                    $__label = tenant_trans('home.chart.' . $__chartKey . '.label');
                    $__desc = tenant_trans('home.chart.' . $__chartKey . '.description');

                    // If translation is missing, tenant_trans() returns the key itself.
                    $__fallbackLabelKey = 'home.chart.' . $__chartKey . '.label';
                    $__fallbackDescKey = 'home.chart.' . $__chartKey . '.description';

                    if ($__label === $__fallbackLabelKey) {
                        $__label = (string) ($chart['label'] ?? $__label);
                    }
                    if ($__desc === $__fallbackDescKey) {
                        $__desc = (string) ($chart['description'] ?? $__desc);
                    }
                  @endphp
                  {{ $__label }}
                </h3>
                <p class="{{ $textMuted }} text-xs">
                  {{ $__desc }}
                </p>

                <div class="{{ $textFaint }} mt-1 flex items-center gap-2 text-[11px]">
                  <p aria-live="polite" x-text="lastUpdatedAt ? @js(tenant_trans('lang.last_updated')) + lastUpdatedAt : ''">
                  </p>

                  <!-- Refresh (icon-only) -->
                  <x-back::button aria-label="{{ tenant_trans('home.text_016') }}" class="rounded-sm p-1"
                    on-click="fetchData()">
                    <i class="fa fa-refresh"
                      x-bind:class="loading ? '{{ $text400 }} animate-spin' :
                          '{{ $text600 }} hover:{{ $text800 }}'"></i>
                  </x-back::button>

                  <!-- Export PNG -->
                  <x-back::button aria-label="{{ tenant_trans('home.text_017') }}"
                    class="rounded-sm p-1 text-gray-500 hover:bg-gray-100 hover:text-gray-700"
                    on-click="exportPng && exportPng()">
                    <i class="fa fa-download"></i>
                  </x-back::button>
                </div>
              </div>

              <!-- Local interval override -->
              <div class="mt-1 flex gap-1">
                <template :key="option" x-for="option in ['daily','weekly','monthly']">
                  <x-back::button class="rounded-sm px-2.5 py-1 text-[11px] transition-colors"
                    on-click="changeInterval(option)"
                    x-bind:class="interval === option ? '{{ $brandBg }} text-white border-transparent' :
                        'border border-gray-200 bg-gray-100 text-gray-800'">
                    <span x-text="optionLabel(option)"></span>
                  </x-back::button>
                </template>
              </div>
            </div>

            <!-- Chart area -->
            <div :style="{ height: type === 'heatmap' ? '660px' : '250px' }"
              class="relative z-0 transition-all duration-300">
              <div :id="'chart_' + key" class="absolute inset-0"></div>

              <!-- Lazy-load: no API until card nears viewport -->
              <div
                class="{{ $textFaint }} pointer-events-none absolute inset-0 flex items-center justify-center rounded-sm border border-dashed border-gray-200/80 bg-gray-50/40 text-xs"
                x-cloak x-show="deferred" x-transition>
                <span class="px-3 text-center text-gray-400">{{ tenant_trans('home.text_027') }}</span>
              </div>

              <!-- Loading overlay -->
              <div class="absolute inset-0 grid place-items-center rounded-sm bg-white/60" x-show="loading" x-transition>
                <div class="flex items-center gap-2 text-gray-500">
                  <svg aria-hidden="true" class="h-5 w-5 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="3"
                      stroke="currentColor">
                    </circle>
                    <path class="opacity-75" d="M4 12a8 8 0 018-8" stroke-width="3" stroke="currentColor"></path>
                  </svg>
                  <span class="text-xs">{{ tenant_trans('home.text_007') }}</span>
                </div>
              </div>

              <!-- Empty state (per chart) -->
              <div
                class="{{ $textFaint }} absolute inset-0 flex items-center justify-center rounded-sm bg-white text-sm"
                x-show="!deferred && !loading && ((Array.isArray(data) ? data.length === 0 : !data) && (!Array.isArray(series) || series.length === 0))"
                x-transition>
                <div class="space-y-1 text-center">
                  <svg class="mx-auto h-8 w-8 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path d="M3 3v18h18M9 17V9a2 2 0 012-2h2a2 2 0 012 2v8m4 0V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10"
                      stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" />
                  </svg>
                  <p class="text-xs">{{ tenant_trans('home.text_008') }}</p>
                </div>
              </div>

              <!-- Error state -->
              <div
                class="{{ $danger['border']['200'] ?? 'border-red-100' }} {{ $danger['bg']['50'] ?? 'bg-red-50' }}/70 {{ $danger['text']['700'] ?? 'text-red-700' }} absolute inset-0 grid place-items-center rounded-sm border border-gray-200 p-3 text-xs"
                x-show="!loading && !!error" x-text="error" x-transition></div>
            </div>
          </div>
        @endhas_any_permission
      @endforeach

      @has_any_permission([Permission::DASHBOARD_ACTIVITY_LOG, Permission::VIEW_LOGGED_IN_USERS])
        <!-- Users & Activity -->
        <div class="col-span-6 grid grid-cols-1 gap-4 md:grid-cols-2 xl:col-span-4">

          <!-- Online Users List -->
          @has_any_permission([Permission::VIEW_LOGGED_IN_USERS])
            <div class="{{ $panel }} flex flex-col p-4">
              <div class="mb-3 flex items-center justify-between">
                <div>
                  <h3 class="{{ $textStrong }} text-base font-semibold">ログイン中のユーザー</h3>
                  <p class="{{ $textMuted }} text-xs">現在システムを利用しているユーザー</p>
                </div>
                <x-back::button class="rounded-sm p-1" on-click="loadOnlineUsers()">
                  <i class="fa fa-refresh"
                    x-bind:class="loadingOnline ? '{{ $text400 }} animate-spin' : '{{ $text600 }}'"></i>
                </x-back::button>
              </div>

              <!-- Search Bar [ENHANCEMENT] -->
              <div class="relative mb-3">
                <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5">
                  <i class="fa fa-search text-[10px] text-gray-400"></i>
                </div>
                <input
                  class="outline-hidden w-full rounded-sm border-gray-200 bg-gray-50/50 py-1.5 pl-8 pr-3 text-xs transition-all focus:border-indigo-500 focus:bg-white focus:ring-1 focus:ring-indigo-500"
                  placeholder="ユーザーを検索..." type="text" x-model="userSearch">
              </div>

              <div class="max-h-[420px] space-y-2 overflow-y-auto pr-1">
                <template :key="u.id"
                  x-for="u in onlineUsers.filter(u => u.user_name.toLowerCase().includes(userSearch.toLowerCase())).slice().sort((a, b) => (b.is_online ? 1 : 0) - (a.is_online ? 1 : 0))">
                  <div
                    class="group flex items-center justify-between gap-2 rounded-lg border border-transparent p-2 transition-all hover:border-gray-100 hover:bg-gray-50">
                    <div class="flex min-w-0 flex-1 items-center gap-3">
                      <!-- Avatar Initials [ENHANCEMENT] -->
                      <div :class="u.is_online ? 'bg-indigo-50 text-indigo-700' : 'bg-gray-100 text-gray-500'"
                        class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-[10px] font-bold">
                        <span x-text="u.user_name.substring(0, 2).toUpperCase()"></span>
                      </div>

                      <div class="flex min-w-0 flex-1 flex-col">
                        <div class="flex items-center gap-1.5">
                          <!-- Pulse Indicator [ENHANCEMENT] -->
                          <div class="relative flex h-2 w-2 shrink-0">
                            <template x-if="u.is_online">
                              <span
                                class="absolute inline-flex h-full w-full animate-ping rounded-full bg-green-400 opacity-75"></span>
                            </template>
                            <span :class="u.is_online ? 'bg-green-500' : 'bg-gray-300'"
                              class="relative inline-flex h-2 w-2 rounded-full"></span>
                          </div>
                          <span :title="u.user_name" class="{{ $textStrong }} truncate text-sm font-medium"
                            x-text="u.user_name"></span>
                        </div>
                        <p class="truncate text-[10px] text-gray-400" x-text="'最終活動: ' + u.last_activity_at_human"></p>
                      </div>
                    </div>

                    <div class="text-right">
                      <span :class="u.is_online ? 'bg-green-50 text-green-700' : 'bg-gray-100 text-gray-500'"
                        class="inline-flex items-center rounded-full px-2 py-0.5 text-[9px] font-medium"
                        x-text="u.is_online ? 'Online' : 'Offline'">
                      </span>
                    </div>
                  </div>
                </template>

                <!-- Enhanced Empty States [ENHANCEMENT] -->
                <div class="py-10 text-center" x-show="onlineUsers.length === 0 && !loadingOnline">
                  <i class="fa fa-users-slash mb-2 text-xl text-gray-200"></i>
                  <p class="text-xs text-gray-400">表示できるユーザーがいません</p>
                </div>

                <div class="py-10 text-center"
                  x-show="onlineUsers.length > 0 && onlineUsers.filter(u => u.user_name.toLowerCase().includes(userSearch.toLowerCase())).length === 0">
                  <i class="fa fa-search mb-2 text-xl text-gray-200"></i>
                  <p class="text-xs text-gray-400">一致するユーザーが見つかりません</p>
                </div>
              </div>
            </div>
          @endhas_any_permission

          <!-- Activity Log -->
          @has_any_permission([Permission::DASHBOARD_ACTIVITY_LOG])
            <div class="{{ $panel }} flex flex-col p-4" x-data="{
                activityTypeConfig(type) {
                        const map = {
                            create: { icon: 'fa-plus-circle', color: 'bg-emerald-50 text-emerald-700 ring-emerald-200', dot: 'bg-emerald-500' },
                            update: { icon: 'fa-pencil', color: 'bg-blue-50 text-blue-700 ring-blue-200', dot: 'bg-blue-500' },
                            delete: { icon: 'fa-trash', color: 'bg-rose-50 text-rose-700 ring-rose-200', dot: 'bg-rose-500' },
                            approve: { icon: 'fa-check-circle', color: 'bg-indigo-50 text-indigo-700 ring-indigo-200', dot: 'bg-indigo-500' },
                            reject: { icon: 'fa-times-circle', color: 'bg-amber-50 text-amber-700 ring-amber-200', dot: 'bg-amber-500' },
                            login: { icon: 'fa-sign-in', color: 'bg-sky-50 text-sky-700 ring-sky-200', dot: 'bg-sky-500' },
                            logout: { icon: 'fa-sign-out', color: 'bg-slate-50 text-slate-600 ring-slate-200', dot: 'bg-slate-400' },
                            export: { icon: 'fa-download', color: 'bg-purple-50 text-purple-700 ring-purple-200', dot: 'bg-purple-500' },
                            import: { icon: 'fa-upload', color: 'bg-orange-50 text-orange-700 ring-orange-200', dot: 'bg-orange-500' },
                            duplicate: { icon: 'fa-copy', color: 'bg-violet-50 text-violet-700 ring-violet-200', dot: 'bg-violet-500' },
                            publish: { icon: 'fa-globe', color: 'bg-teal-50 text-teal-700 ring-teal-200', dot: 'bg-teal-500' },
                            unpublish: { icon: 'fa-eye-slash', color: 'bg-yellow-50 text-yellow-700 ring-yellow-200', dot: 'bg-yellow-500' },
                        };
                        return map[type] || { icon: 'fa-circle', color: 'bg-gray-100 text-gray-500 ring-gray-200', dot: 'bg-gray-400' };
                    },
                    initials(name) {
                        if (!name) return '?';
                        return name.split(/\s+/).map(w => w[0]).join('').substring(0, 2).toUpperCase();
                    }
            }">

              {{-- ── Header ── --}}
              <div class="mb-3 flex items-center justify-between">
                <div>
                  <h3 class="{{ $textStrong }} text-base font-semibold">{{ tenant_trans('home.text_009') }}
                  </h3>
                  <p class="{{ $textMuted }} text-xs">{{ tenant_trans('home.text_010') }}</p>
                </div>
                <div class="flex items-center gap-2">
                  {{-- Activity count badge --}}
                  <span
                    class="inline-flex items-center rounded-full bg-gray-100 px-2 py-0.5 text-[10px] font-bold text-gray-500"
                    x-show="(lastActivities.data || []).length > 0"
                    x-text="(lastActivities.data || []).length + ' 件'"></span>
                  {{-- Refresh --}}
                  <x-back::button class="rounded-sm p-1" on-click="loadMoreActivities && loadMoreActivities()">
                    <i class="fa fa-refresh"
                      x-bind:class="isLoadingMore ? '{{ $text400 }} animate-spin' : '{{ $text600 }}'"></i>
                  </x-back::button>
                </div>
              </div>

              {{-- ── Loading ── --}}
              <div class="flex items-center justify-center gap-2 py-6" x-show="isLoadingMore" x-transition>
                <svg aria-hidden="true" class="{{ $text600 }} h-5 w-5 animate-spin" fill="none"
                  viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="3" stroke="currentColor">
                  </circle>
                  <path class="opacity-75" d="M4 12a8 8 0 018-8" stroke-width="3" stroke="currentColor"></path>
                </svg>
                <span class="{{ $textMuted }} text-xs">{{ tenant_trans('home.text_011') }}</span>
              </div>

              {{-- ── Timeline stream ── --}}
              <div @scroll.passive="observeScroll()" class="relative max-h-[420px] flex-1 space-y-1 overflow-y-auto pr-1"
                x-ref="activityScroll">

                <template :key="(activity.updated_at || '') + '_' + index"
                  x-for="(activity, index) in (lastActivities.data || [])">

                  <div
                    class="group relative flex items-start gap-3 rounded-lg px-2 py-2.5 transition-colors hover:bg-gray-50">

                    {{-- Vertical connector line --}}
                    <div class="absolute bottom-0 left-[18px] top-10 w-px bg-gray-100"
                      x-show="index < (lastActivities.data || []).length - 1"></div>

                    {{-- Action-type icon badge --}}
                    <div class="relative z-10 mt-0.5 shrink-0">
                      <div :class="activityTypeConfig(activity.action_type).color"
                        class="flex h-7 w-7 items-center justify-center rounded-full ring-1">
                        <i :class="'fas ' + activityTypeConfig(activity.action_type).icon" class="text-[10px]"></i>
                      </div>
                    </div>

                    {{-- Content --}}
                    <div class="min-w-0 flex-1">
                      {{-- Message --}}
                      <p class="{{ $textStrong }} line-clamp-2 text-xs font-semibold leading-snug"
                        x-text="activity.message"></p>

                      {{-- Meta row: actor + time --}}
                      <div class="mt-1 flex flex-wrap items-center gap-x-2 gap-y-0.5">

                        {{-- Actor avatar + name (if available) --}}
                        <template x-if="activity.causer_name">
                          <div class="flex items-center gap-1">
                            <div
                              class="flex h-4 w-4 items-center justify-center rounded-full bg-indigo-100 text-[8px] font-bold text-indigo-700">
                              <span x-text="initials(activity.causer_name)"></span>
                            </div>
                            <span class="text-[10px] font-medium text-gray-500" x-text="activity.causer_name"></span>
                          </div>
                        </template>

                        {{-- Separator dot --}}
                        <template x-if="activity.causer_name">
                          <span class="h-0.5 w-0.5 rounded-full bg-gray-300"></span>
                        </template>

                        {{-- Timestamp --}}
                        <span class="font-mono text-[10px] text-gray-400" x-text="activity.updated_at_human"></span>

                        {{-- Subject type badge (model name) --}}
                        <template x-if="activity.subject_type_label || activity.subject_type">
                          <span
                            class="inline-flex items-center rounded-sm bg-gray-100 px-1 py-px text-[9px] font-medium text-gray-500"
                            x-text="activity.subject_type_label || activity.subject_type"></span>
                        </template>
                      </div>
                    </div>

                    {{-- Action type dot accent (right edge) --}}
                    <div class="mt-2 shrink-0">
                      <span :class="activityTypeConfig(activity.action_type).dot"
                        class="block h-1.5 w-1.5 rounded-full opacity-70"></span>
                    </div>
                  </div>
                </template>

                {{-- Empty state --}}
                <div class="{{ $textFaint }} flex h-[200px] items-center justify-center" x-show="hasNoActivities"
                  x-transition>
                  <div class="space-y-2 text-center">
                    <svg class="mx-auto h-8 w-8 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" stroke-linecap="round" stroke-linejoin="round"
                        stroke-width="1.5" />
                    </svg>
                    <p class="text-sm">{{ tenant_trans('home.text_012') }}</p>
                  </div>
                </div>

                <div class="h-1" x-ref="scrollObserver"></div>
              </div>

              {{-- ── Load more (fallback) ── --}}
              <div class="mt-3 flex justify-center border-t border-gray-50 pt-3"
                x-show="!isLoadingMore && !hasNoActivities">
                <x-back::button on-click="loadMoreActivities && loadMoreActivities()">
                  <i class="fa fa-chevron-down mr-1 text-[9px]"></i>
                  {{ tenant_trans('home.text_013') }}
                </x-back::button>
              </div>
            </div>
          @endhas_any_permission
        </div>
      @endhas_any_permission

      {{-- ========== Global Empty State（統計0 & グラフ0のときのみ / ロード完了後のみ表示） ========== --}}
      @if ($renderedStats === 0 && $renderedCharts === 0)
        <div class="{{ $panel }} col-span-6 p-6" x-cloak x-show="dashboardReady">
          <div class="rounded-lg border border-dashed border-gray-300 bg-gray-50/60 py-10 text-center">
            <svg class="{{ $success['text']['400'] ?? 'text-emerald-400' }} mx-auto mb-3 h-10 w-10" fill="none"
              stroke="currentColor" viewBox="0 0 24 24">
              <path d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" stroke-linecap="round" stroke-linejoin="round"
                stroke-width="1.5" />
            </svg>
            <h3 class="text-base font-semibold text-gray-800">{{ tenant_trans('home.text_014') }}</h3>
            <p class="mt-1 text-xs text-gray-500">{{ tenant_trans('home.text_015') }}</p>
          </div>

        </div>
      @endif
      {{-- ========== /Global Empty State ========== --}}

    </div> <!-- /grid -->
  </div> <!-- /container -->
@endsection
