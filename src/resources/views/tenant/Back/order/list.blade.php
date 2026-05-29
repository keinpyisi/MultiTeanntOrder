@extends('tenant.Back.layouts.master')

@section('content')
  @php
    use App\Enums\Permission;
    use Illuminate\Support\Str;
    // ===== Theme tokens (safe fallbacks) =====
    $isDark = $theme['is_dark'] ?? false;
    $hue = $neutralHue ?? 'slate';
    $headingText = $neutral['textStrong'] ?? 'text-gray-900';
    $subtleText = $neutral['textSubtle'] ?? 'text-gray-700';
    $mutedText = $neutral['textMuted'] ?? 'text-gray-500';
    $faintText = $neutral['textFaint'] ?? 'text-gray-400';
    $surfaceCard = $surface['card'] ?? 'bg-white';
    $panelBorder = $neutral['border'] ?? 'border-gray-200';
    $bgSoft = $neutral['bgSoft'] ?? 'bg-gray-50';
    $inputBg = $isDark ? "bg-{$hue}-950/40" : 'bg-white';

    // Use theme system variables directly instead of building strings
    $tHull = $theme['color'] ?? 'emerald';
    $focusRing =
        $theme['focus_ring'] ?? 'focus-visible:ring-emerald-500 focus-visible:ring-2 focus-visible:ring-offset-2';
    $focusBorder500 = $border['500'] ?? 'focus:border-emerald-500';
    $focusRing200 = $ring['200'] ?? 'focus:ring-emerald-200';
    $btnPrimary = $btn ?? 'bg-emerald-600 text-white rounded-md px-4 py-2 hover:brightness-95';
    $btnGhostUi = $btnGhost ?? 'rounded-md border border-gray-300 bg-white px-4 py-2 text-gray-700 hover:bg-gray-50';

    $inputBase = "w-full rounded-sm border {$panelBorder} {$inputBg} px-3 py-2 text-sm {$headingText} placeholder:text-gray-400 focus:outline-hidden";
    $inputFocus = $focusBorder500 . ' ' . $focusRing200 . ' focus:ring-2';

    // Pick the first bg-* token from $bgClass and convert it to text-*
    $bgTokens = preg_split('/\s+/', trim($bgClass ?? ''), -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $bgToken = collect($bgTokens)->first(fn($c) => Str::startsWith($c, 'bg-'));
    $brandTextFromBg = $bgToken
        ? Str::replaceFirst('bg-', 'text-', $bgToken)
        : $theme['text600'] ?? "text-{$tHull}-600";

    // ===== テナント翻訳 & 可視設定 =====
    $translations = TenantContext::get(\App\Enums\TenantContextKey::TRANSLATIONS->value);

    // order 用ラベル (item_1〜item_100)
    $orderTenantFields =
        is_array($translations) && isset($translations['ja']['order']) && is_array($translations['ja']['order'])
            ? $translations['ja']['order']
            : [];

    // visibility.order: item_1 => true, item_2 => false, ...
    $visibleOrder = request()->input('visibility.order', []);
    // visibility.product: for カスタム定義 block in product detail (hansoku etc.)
    $visibleProduct = request()->input('visibility.product', []);
    $user = current_user();

    $allowedMainCatIds =
        $user
            ?->productMainCategories()
            ->pluck('code')
            //->map(fn($v) => (int) $v)
            ->unique()
            ->values()
            ->all() ?? [];
  @endphp
  <script>
    window.productVisibility = @json($visibleProduct);
  </script>
  <div class="mx-auto px-4 py-8 sm:px-6 lg:px-8 2xl:max-w-[1800px]" x-data="order_list" x-init="init()">
    <!-- Skeleton Loading -->
    @php
      // show at least 4 blocks to keep grid stable while loading
      $skeletonCount = max(4, count($dashboard_stats ?? []));
      $roundedClass = $rounded ?? 'rounded-md';
    @endphp
    <div aria-busy="true" class="pc:grid-cols-4 pc:gap-6 grid grid-cols-2 gap-4" x-cloak x-show="!dashboardReady">
      @for ($i = 0; $i < $skeletonCount; $i++)
        <div
          class="{{ $rounded ?? 'rounded-md' }} {{ $isDark ? 'bg-gray-800' : 'bg-gray-100' }} h-24 animate-pulse 2xl:h-28">
        </div>
      @endfor
    </div>

    <!-- Loaded Cards -->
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

      // Map your stat keys to permissions
      $statPermissionMap = [
          'monthly_order' => Permission::STAT_THIS_MONTH_ORDER_COUNT,
          'monthly_usage' => Permission::STAT_THIS_MONTH_ORDER_COST,
          'number_of_unprocessed_cases' => Permission::STAT_UNPROCESSED_ORDERS,
          // 'status_1' => Permission::STAT_PENDING_HQ_APPROVAL, // ← if/when you add it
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
      $renderedStats = 0;
      $renderedCharts = 0;
    @endphp

    <div class="pc:grid-cols-4 pc:gap-6 grid grid-cols-2 gap-4" x-cloak x-show="dashboardReady">
      @php $renderedStats = 0; @endphp
      @foreach ($dashboard_stats as $stat)
        @php
          $perm = $statPermissionMap[$stat['keys']] ?? null;
          $permList = is_array($perm) ? array_values(array_filter($perm)) : array_filter([$perm]);

          $derivedStatusKey = $statusKeyByLabel[$stat['label']] ?? null;
          if ($derivedStatusKey) {
              $permList[] = $derivedStatusKey;
          }

          // NEW: main category scope check for monthly_usage_main_category_*
          $mainCatOk = true;
          if (isset($stat['keys']) && str_starts_with($stat['keys'], 'monthly_usage_main_category_')) {
              $mainCatCode = 0;
              if (preg_match('/^monthly_usage_main_category_([A-Za-z0-9]+)$/', (string) $stat['keys'], $m)) {
                  $mainCatCode = $m[1];
              }

              $mainCatOk = in_array($mainCatCode, $allowedMainCatIds, true);
              if ($mainCatOk) {
                  $permList[] = '(統計カード)' . $stat['label'];
              }
          }
        @endphp

        @has_any_permission($permList)
          @php $renderedStats++; @endphp
          <div>
            <x-back::stat-card :label="$stat['label']" :stat-key="$stat['keys']" :type="str_starts_with($stat['keys'], 'monthly_usage_main_category_') ? 'monthly-category' : 'default'" :url="$stat['url']" />
          </div>
        @endhas_any_permission
      @endforeach
    </div>

    <div class="{{ $surface['panel'] ?? 'bg-white' }} mt-8 overflow-hidden rounded-2xl border border-gray-100 shadow-sm">
      {{-- ========================= 検索条件 ========================= --}}
      <div class="p-6 sm:p-8">
        <div class="mb-6 flex items-center justify-between">
          <h2 class="{{ $headingText }} text-xl font-bold tracking-tight">{{ tenant_trans('lang.search_conditions') }}
          </h2>
          <!-- Mobile Filter Toggle -->
          <button @click="isFilterOpen = !isFilterOpen"
            class="flex items-center gap-2 rounded-lg border border-gray-200 bg-white px-4 py-2 text-sm font-medium text-gray-700 shadow-sm transition hover:bg-gray-50 lg:hidden">
            <i :class="isFilterOpen ? 'fa-solid fa-chevron-up' : 'fa-solid fa-filter'"></i>
            <span x-text="isFilterOpen ? '閉じる' : 'フィルターを表示'"></span>
          </button>
        </div>

        <!-- Filter Content -->
        <div class="space-y-6" x-show="isFilterOpen || window.innerWidth >= 1024"
          x-transition:enter-end="opacity-100 translate-y-0" x-transition:enter-start="opacity-0 -translate-y-4"
          x-transition:enter="transition ease-out duration-300">
          <div class="{{ $bgSoft }} mb-4 h-1 w-full overflow-hidden rounded-sm" x-cloak
            x-show="optLoading.areas || optLoading.groups || optLoading.stores || optLoading.categories">
            <div
              class="{{ $isDark ? 'bg-gray-600' : 'bg-gray-300' }} h-full w-1/3 animate-[progress_1.4s_infinite_linear]">
            </div>
          </div>

          {{-- 上段：対象日 + 期間 + ステータス --}}
          <div class="pc:grid-cols-4 grid grid-cols-2 gap-4 lg:gap-6">
            {{-- 対象日種別 --}}
            <div class="col-span-1">
              <label
                class="{{ $subtleText }} mb-1 block text-sm font-medium">{{ tenant_trans('list.text_018') }}</label>
              <x-back::select class="{{ $inputBase }} {{ $inputFocus }}" id="date_field"
                x-model="filters.dateField">
                <!-- 未選択状態（空文字） -->
                <option value="">
                  {{ tenant_trans('lang.none_selected') ?? '選択してください' }}
                </option>

                <!-- 他の候補 -->
                <template :key="opt.value"
                  x-for="opt in [
 { value: 'login_user_approved_at', label: '{{ tenant_trans('export_order.text_026') }}' },
 { value: 'created_at', label: '{{ tenant_trans('export_order.text_027') }}' },
 ]">
                  <option :value="opt.value" x-text="opt.label"></option>
                </template>
              </x-back::select>

            </div>

            <!-- 期間ブロック -->
            <div class="col-span-1" data-range x-cloak x-show="!!filters.dateField" x-transition>
              <label
                class="{{ $subtleText }} mb-1 block text-sm font-medium">{{ tenant_trans('list.text_019') }}</label>

              <div class="relative">
                <i class="fa-regular fa-calendar {{ $faintText }} absolute left-3 top-1/2 -translate-y-1/2"></i>

                <input autocomplete="off" class="datepicker {{ $inputBase }} {{ $inputFocus }} pl-10 pr-10"
                  data-iso-format="Y-m-d" placeholder="{{ tenant_trans('list.text_027') }}" type="text" />
              </div>

              <input name="date_from" type="hidden" x-model="filters.dateFrom">
              <input name="date_to" type="hidden" x-model="filters.dateTo">

              <p class="{{ $mutedText }} mt-1 text-xs">{{ tenant_trans('list.text_020') }}</p>
            </div>

            {{-- ⑧発注全体ステータス --}}
            <div class="col-span-1">
              <x-back::select-multi
                class="{{ $inputFocus }} {{ $panelBorder }} {{ $inputBg }} focus:outline-hidden w-full rounded-sm p-2 text-sm focus:ring-2"
                error="formErrors.status_id" label="{{ tenant_trans('list.text_028') }}" model="form.status_id"
                optionsVariable="availableStatuses" prob="5" x-model="form.status_id" />
            </div>
          </div>

          {{-- 下段：エリア/グループ/店舗/大カテゴリ/フリーワード --}}
          <div class="pc:grid-cols-4 mt-8 grid grid-cols-2 gap-4 lg:gap-6">
            {{-- ③店舗エリア（複数） --}}
            <div class="col-span-1">
              <label class="{{ $subtleText }} mb-1 block text-sm font-medium">{{ tenant_trans('list.text_021') }}<i
                  class="fa-solid fa-spinner fa-spin {{ $faintText }} ml-2" x-cloak x-show="optLoading.areas"></i>
              </label>

              <div :class="optLoading.areas ? 'pointer-events-none opacity-60' : ''">
                <x-back::select-multi
                  class="{{ $inputFocus }} {{ $panelBorder }} {{ $inputBg }} focus:outline-hidden w-full rounded-sm p-2 text-sm focus:ring-2"
                  error="formErrors.area_ids" label="" model="filters.areaIds" optionsVariable="areas"
                  prob="5" x-model="filters.areaIds" />
              </div>

              <!-- 読み込み中は薄いスケルトンも表示 -->
              <div class="{{ $bgSoft }} mt-2 h-8 w-full animate-pulse rounded-sm" x-cloak
                x-show="optLoading.areas">
              </div>
            </div>

            {{-- ④店舗グループ（複数） --}}
            <div class="col-span-1">
              <label class="{{ $subtleText }} mb-1 block text-sm font-medium">{{ tenant_trans('list.text_022') }}<i
                  class="fa-solid fa-spinner fa-spin {{ $faintText }} ml-2" x-cloak x-show="optLoading.groups"></i>
              </label>
              <div :class="optLoading.groups ? 'pointer-events-none opacity-60' : ''">
                <x-back::select-multi
                  class="{{ $inputFocus }} {{ $panelBorder }} {{ $inputBg }} focus:outline-hidden w-full rounded-sm p-2 text-sm focus:ring-2"
                  error="formErrors.group_ids" label="" model="filters.groupIds" optionsVariable="groups"
                  prob="5" x-model="filters.groupIds" />
              </div>
              <div class="{{ $bgSoft }} mt-2 h-8 w-full animate-pulse rounded-sm" x-cloak
                x-show="optLoading.groups">
              </div>
            </div>

            {{-- ⑤店舗（複数） --}}
            <div class="col-span-1">
              <label class="{{ $subtleText }} mb-1 block text-sm font-medium">{{ tenant_trans('list.store') }}<i
                  class="fa-solid fa-spinner fa-spin {{ $faintText }} ml-2" x-cloak x-show="optLoading.stores"></i>
              </label>
              <div :class="optLoading.stores ? 'pointer-events-none opacity-60' : ''">
                <x-back::select-multi
                  class="{{ $inputFocus }} {{ $panelBorder }} {{ $inputBg }} focus:outline-hidden w-full rounded-sm p-2 text-sm focus:ring-2"
                  error="formErrors.store_ids" label="" model="filters.storeIds" optionsVariable="stores"
                  prob="5" x-model="filters.storeIds" />
              </div>
              <div class="{{ $bgSoft }} mt-2 h-8 w-full animate-pulse rounded-sm" x-cloak
                x-show="optLoading.stores">
              </div>
            </div>

            {{-- ⑥カテゴリ（大カテゴリのみ） --}}
            <div class="col-span-1">
              <label class="{{ $subtleText }} mb-1 block text-sm font-medium">{{ tenant_trans('list.text_024') }}<i
                  class="fa-solid fa-spinner fa-spin {{ $faintText }} ml-2" x-cloak
                  x-show="optLoading.categories"></i>
              </label>
              <div :class="optLoading.categories ? 'pointer-events-none opacity-60' : ''">
                <x-back::select-multi
                  class="{{ $inputFocus }} {{ $panelBorder }} {{ $inputBg }} focus:outline-hidden w-full rounded-sm p-2 text-sm focus:ring-2"
                  error="formErrors.category_ids" label="" model="filters.categoryIds"
                  optionsVariable="categories" prob="5" x-model="filters.categoryIds" />
              </div>
              <div class="{{ $bgSoft }} mt-2 h-8 w-full animate-pulse rounded-sm" x-cloak
                x-show="optLoading.categories"></div>
            </div>

            {{-- ⑦フリーワード --}}
            <div class="pc:col-span-4 col-span-2">
              <x-back::search-input label="{{ tenant_trans('list.text_029') }}"
                placeholder="{{ tenant_trans('list.text_030') }}" x-model="filters.keyword"
                x-on:input.debounce.300ms="if (typeof searchKeyword !== 'undefined') searchKeyword = filters.keyword" />
            </div>
          </div>

          {{-- アクション行：適用中フィルタのチップ + 検索/クリア --}}
          <div class="mt-6 flex flex-col-reverse gap-2 md:flex-row md:items-center md:justify-center">

            {{-- 適用中の簡易チップ表示 --}}
            <div class="flex min-w-0 flex-wrap gap-2">
              {{-- 対象日 種別 --}}
              <template x-if="filters.dateField">
                <span
                  class="{{ $bgSoft }} {{ $subtleText }} inline-flex items-center rounded-full px-3 py-1 text-xs">
                  <i class="fa-solid fa-calendar mr-1 opacity-70"></i>
                  <span
                    x-text="({invoice_date:'請求日', created_at: '{{ tenant_trans('export_order.text_027') }}', delivery_date:'納品日', first_approved_at:'初回承認日', final_approved_at:'最終承認日', login_user_approved_at: '{{ tenant_trans('export_order.text_026') }}'})[filters.dateField] || filters.dateField"></span>

                  <button
                    @click="
 filters.dateField='';
 filters.dateFrom='';
 filters.dateTo='';
 document.querySelectorAll('[data-range] .datepicker').forEach(el => el._flatpickr?.clear());
 "
                    class="ml-2 opacity-60 hover:opacity-100">×</button>
                </span>
              </template>

              {{-- 期間 --}}
              <template x-if="filters.dateFrom || filters.dateTo">
                <span
                  class="{{ $bgSoft }} {{ $subtleText }} inline-flex items-center rounded-full px-3 py-1 text-xs">
                  <i class="fa-solid fa-calendar mr-1 opacity-70"></i>
                  <span x-text="(filters.dateFrom || '未指定') + ' ~ ' + (filters.dateTo || '未指定')"></span>
                  <button
                    @click="
 filters.dateFrom='';
 filters.dateTo='';
 document.querySelectorAll('[data-range] .datepicker').forEach(el => el._flatpickr?.clear());
 "
                    class="ml-2 opacity-60 hover:opacity-100">×</button>
                </span>
              </template>

              {{-- ステータス（複数 → 単体） --}}
              <!-- Status pills (supports both single & multi) -->
              <template
                x-if="(() => {
 const hasMulti = Array.isArray(filters.statusIds) && filters.statusIds.length;
 const hasSingle = filters.statusId !== '' && filters.statusId !== null && filters.statusId !== undefined;
 return hasMulti || hasSingle;
})()">
                <div class="flex flex-wrap gap-1">
                  <template :key="`st-${sid}`"
                    x-for="sid in (() => {
 const toInt = v => { const n = Number(v); return Number.isFinite(n) ? n : null };
 const toArr = v => Array.isArray(v) ? v.map(toInt) : (v == null || v === '') ? [] : [toInt(v)];
 const merged = [...toArr(filters.statusIds), ...toArr(filters.statusId)]
 .filter(id => id != null && id !== 0);
 return [...new Set(merged)]; // dedupe
 })()">
                    <span
                      class="{{ $bgSoft }} {{ $subtleText }} inline-flex items-center rounded-full px-3 py-1 text-xs">
                      <i class="fa-solid fa-flag mr-1 opacity-70"></i>
                      <span x-text="availableStatuses?.[sid] ?? String(sid)"></span>

                      <!-- remove pill: updates both statusIds and statusId -->
                      <button
                        @click="
 filters.statusIds = (filters.statusIds || []).filter(id => Number(id) !== Number(sid));
 if (Number(filters.statusId) === Number(sid)) { filters.statusId = '' }
 "
                        aria-label="remove" class="ml-2 opacity-60 hover:opacity-100" type="button">×</button>
                    </span>
                  </template>
                </div>
              </template>

              {{-- 店舗エリア --}}
              <template x-if="Array.isArray(filters.areaIds) && filters.areaIds.length">
                <template :key="'ar' + aid" x-for="aid in filters.areaIds">
                  <span
                    class="{{ $bgSoft }} {{ $subtleText }} inline-flex items-center rounded-full px-3 py-1 text-xs">
                    <i class="fa-solid fa-location-dot mr-1 opacity-70"></i>
                    <span x-text="areas?.[aid] || String(aid)"></span>
                    <button @click="filters.areaIds = (filters.areaIds || []).filter(id => Number(id) !== Number(aid))"
                      class="ml-2 opacity-60 hover:opacity-100">×</button>
                  </span>
                </template>
              </template>

              {{-- 店舗グループ --}}
              <template x-if="Array.isArray(filters.groupIds) && filters.groupIds.length">
                <template :key="'gr' + gid" x-for="gid in filters.groupIds">
                  <span
                    class="{{ $bgSoft }} {{ $subtleText }} inline-flex items-center rounded-full px-3 py-1 text-xs">
                    <i class="fa-solid fa-layer-group mr-1 opacity-70"></i>
                    <span x-text="groups?.[gid] || String(gid)"></span>
                    <button @click="filters.groupIds = (filters.groupIds || []).filter(id => Number(id) !== Number(gid))"
                      class="ml-2 opacity-60 hover:opacity-100">×</button>
                  </span>
                </template>
              </template>

              {{-- 店舗 --}}
              <template x-if="Array.isArray(filters.storeIds) && filters.storeIds.length">
                <template :key="'st' + sid" x-for="sid in filters.storeIds">
                  <span
                    class="{{ $bgSoft }} {{ $subtleText }} inline-flex items-center rounded-full px-3 py-1 text-xs">
                    <i class="fa-solid fa-shop mr-1 opacity-70"></i>
                    <span x-text="stores?.[sid] || String(sid)"></span>
                    <button @click="filters.storeIds = (filters.storeIds || []).filter(id => Number(id) !== Number(sid))"
                      class="ml-2 opacity-60 hover:opacity-100">×</button>
                  </span>
                </template>
              </template>

              {{-- カテゴリ --}}
              <template x-if="Array.isArray(filters.categoryIds) && filters.categoryIds.length">
                <template :key="'ct' + cid" x-for="cid in filters.categoryIds">
                  <span
                    class="{{ $bgSoft }} {{ $subtleText }} inline-flex items-center rounded-full px-3 py-1 text-xs">
                    <i class="fa-solid fa-tags mr-1 opacity-70"></i>
                    <span x-text="categories?.[cid] || String(cid)"></span>
                    <button
                      @click="filters.categoryIds = (filters.categoryIds || []).filter(id => Number(id) !== Number(cid))"
                      class="ml-2 opacity-60 hover:opacity-100">×</button>
                  </span>
                </template>
              </template>

              {{-- フリーワード --}}
              <template x-if="filters.keyword">
                <span
                  class="{{ $bgSoft }} {{ $subtleText }} inline-flex items-center rounded-full px-3 py-1 text-xs">
                  <i class="fa-solid fa-magnifying-glass mr-1 opacity-70"></i>
                  <span x-text="filters.keyword"></span>
                  <button @click="filters.keyword=''; if (typeof searchKeyword !== 'undefined') searchKeyword='';"
                    class="ml-2 opacity-60 hover:opacity-100">×</button>
                </span>
              </template>
            </div>

            {{-- 検索 / クリア --}}
            <div class="flex shrink-0 items-center gap-2 whitespace-nowrap md:mx-4">

              {{-- show spinner while table search is running --}}
              <x-back::button icon="fas fa-rotate-left"
                on-click="
 // Reset all filters
 filters = {
 dateField: '',
 dateFrom: '',
 dateTo: '',
 areaIds: [],
 groupIds: [],
 storeIds: [],
 categoryIds: [],
 keyword: '',
 statusId: '',
 statusIds: []
 };
 form = {
 status_id: [],
 area_ids: [],
 group_ids: [],
 store_ids: [],
 category_ids: []
 };

 if (typeof searchKeyword !== 'undefined') searchKeyword = '';

 // Clear all datepickers
 document.querySelectorAll('[data-range] .datepicker')
 .forEach(el => el._flatpickr?.clear());

 // 🧭 Reset URL parameters (remove ?status_key=... and others)
 const url = new URL(window.location.href);
 url.searchParams.delete('status_key');
 window.history.replaceState({}, '', url.pathname);

 // Optionally re-load data after clearing filters
 if (typeof loadOrders === 'function') loadOrders(1);
 "
                size="lg" type="button"
                x-bind:disabled="loading ||
                    optLoading.areas ||
                    optLoading.groups ||
                    optLoading.stores ||
                    optLoading.categories">
                クリア
              </x-back::button>

              <x-back::button :color="true" icon="fas fa-search"
                on-click="
 if (typeof searchKeyword !== 'undefined') searchKeyword = filters.keyword;
 loadOrders(1, filters);
 "
                size="lg" type="button"
                x-bind:disabled="loading ||
                    optLoading.areas ||
                    optLoading.groups ||
                    optLoading.stores ||
                    optLoading.categories">
                {{ tenant_trans('lang.search') }}
              </x-back::button>

            </div>
          </div>

        </div>
      </div>

      <!-- Recent Orders Section -->
      <div class="{{ $surface['panel'] ?? 'bg-white' }} rounded-md p-6 shadow-sm">
        <div class="mb-4 flex items-center justify-between">
          <h2 class="text-lg font-semibold">{{ tenant_trans('list.text_025') }}</h2>

          <!-- Right-side button group -->
          <div class="flex flex-wrap items-center justify-end gap-2">
            {{-- Hidden input for PDF/Image upload --}}
            <input @change="onBarcodeFileChange($event)" accept="application/pdf,image/*" class="hidden"
              type="file" x-ref="barcodePicker" />

            {{-- バーコード読取（PDF/画像） --}}
            <x-back::button class="w-full sm:w-auto" icon="fas fa-barcode"
              on-click="triggerBarcodePicker">{{ tenant_trans('list.text_026') }}</x-back::button>

            {{-- エクスポート（XLSX） --}}
            <x-back::button :loading="'exportLoading'" class="w-full sm:w-auto" icon="fas fa-file-excel"
              label="{{ tenant_trans('list.text_031') }}" loadingText="{{ tenant_trans('lang.csv_export_loading') }}"
              on-click="openExportModal" />
          </div>
        </div>

        <!-- Mobile Card List (< 1024px) -->
        <div class="grid gap-4 lg:hidden" x-show="orders.length > 0">
          <template :key="record.order_id" x-for="record in orders">
            <div
              :class="(record.products || []).every(p => p.rejected || p.product?.rejected) ? 'bg-gray-100 opacity-70' :
                  'bg-white'"
              class="relative rounded-xl border border-gray-200 p-4 shadow-sm transition hover:shadow-md">

              <!-- Header: Status + Order Number -->
              <div class="mb-3 flex items-start justify-between gap-2">
                <div class="min-w-0 flex-1">
                  <div class="flex items-center gap-2">
                    <span
                      class="inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-medium text-emerald-700 ring-1 ring-inset ring-emerald-600/20"
                      x-text="getLatestStatus(record)"></span>
                    <span class="text-xs font-medium text-gray-500" x-text="record.order_id"></span>
                  </div>
                  <h3 class="mt-1 truncate text-base font-bold text-gray-900"
                    x-text="$store.global.get_table(record, 'order_has_stores.0.store.store_official_name') || $store.global.get_table(record, 'store.store_official_name') || $store.global.get_table(record, 'store.store_name') || '---'">
                  </h3>
                </div>

                <div class="shrink-0 text-right">
                  <p class="text-xs text-gray-400" x-text="fmtDate(record.created_at)"></p>
                </div>
              </div>

              <!-- Content: Products Summary -->
              <div class="mb-4 space-y-1">
                <template x-if="record.products?.length">
                  <div class="flex flex-wrap gap-1">
                    <template x-for="p in record.products.slice(0, 3)">
                      <span
                        class="truncate rounded-md border border-gray-100 bg-gray-50 px-2 py-1 text-[11px] text-gray-600"
                        x-text="p.product?.product_name || p.product_name"></span>
                    </template>
                    <template x-if="record.products.length > 3">
                      <span class="text-[11px] text-gray-400">他 <span
                          x-text="record.products.length - 3"></span>点</span>
                    </template>
                  </div>
                </template>
              </div>

              <!-- Footer: Actions -->
              <div class="flex items-center justify-between border-t border-gray-50 pt-3">
                <div class="flex gap-2">
                  <button @click="openDetail(record)"
                    class="text-sm font-semibold text-emerald-600 hover:text-emerald-700">詳細</button>
                </div>
                <div class="flex gap-2">
                  <!-- Re-order button if applicable -->
                  <button @click="reorder(record)"
                    class="flex items-center gap-1 rounded-lg border border-gray-200 px-3 py-1.5 text-xs font-medium text-gray-700 hover:bg-gray-50">
                    <i class="fa-solid fa-rotate-right"></i> 再注文
                  </button>
                </div>
              </div>
            </div>
          </template>
        </div>

        <!-- Desktop Orders Table (>= 1024px) -->
        <div class="relative hidden max-h-[70vh] overflow-auto lg:block" x-show="orders.length > 0">
          <x-back::table :actions="$table_actions" :columns="$table_cols" :currentUserId="current_user()->id" key="order_id" loading="loading"
            records="orders"
            rowGrayCondition="(() => {
 const products = record?.products || [];

 // 全商品が rejected === true の場合だけ true
 return products.length > 0 && products.every(p =>
 p?.rejected === true ||
 p?.product?.rejected === true
 );
 })()" />
        </div>

        <!-- Empty State (Unified) -->
        <div class="rounded-xl border border-dashed border-gray-200 bg-gray-50/30 py-16 text-center" x-cloak
          x-show="!loading && orders.length === 0">
          <div class="mb-4 inline-flex h-16 w-16 items-center justify-center rounded-full bg-white shadow-sm">
            <i class="fa-solid fa-inbox text-3xl text-gray-200"></i>
          </div>
          <h3 class="text-lg font-medium text-gray-900">{{ tenant_trans('lang.no_data_found') ?? '注文が見つかりませんでした' }}</h3>
          <p class="mt-2 text-sm text-gray-500">検索条件を変更して再度お試しください。</p>
        </div>

        <!-- Loading Skeleton for Card List -->
        <div class="grid gap-4 lg:hidden" x-cloak x-show="loading && orders.length === 0">
          <template x-for="i in 3">
            <div class="h-40 animate-pulse rounded-xl border border-gray-100 bg-gray-50"></div>
          </template>
        </div>

        @include('tenant.Back.layouts.paginate')
        @include('tenant.Back.order.partials.approval_reject_modal')
        @include('tenant.Back.order.partials.order_detail')
        @include('tenant.Back.order.partials.export_order')
      </div>
    </div>
  </div>
@endsection
