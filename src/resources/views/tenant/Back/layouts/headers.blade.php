@php
  use App\Enums\TenantContextKey;
  use App\Http\Facades\TenantContext;
  // ---------- User / data (fail-safe) ----------
  $user = function_exists('current_user') ? current_user() : null;

  // Only attempt eager-loading when we actually have a user instance
  try {
      $user?->load([
          'stores' => function ($q) {
              $q->with([
                  'store' => function ($sq) {
                      $sq->select(['store_id', 'store_name', 'store_cd', 'del_flag'])->with([
                          'storeMainCategoryPrices' => function ($ssq) {
                              $ssq->select([
                                  'id',
                                  'store_store_id',
                                  'product_main_category_id',
                                  'year_month',
                                  'price',
                                  'used_monthly_price',
                              ]);
                          },
                      ]);
                  },
              ]);
          },
          'depts.dept:dept_id,dept_name,dept_cd',
      ]);
  } catch (\Throwable $e) {
      // Swallow silently or log if you prefer:
      // \Log::warning('Failed to eager load user relations', ['message' => $e->getMessage()]);
  }

  // Collections default to empty when user or relation missing
  $userStoresPivot = $user?->stores ?? collect();

  // Store names as array
  $stores = $userStoresPivot
      ->filter(fn($pivot) => optional($pivot)->store) // safe check
      ->pluck('store.store_name')
      ->filter() // drop null/empty
      ->values()
      ->all();

  // Role names (safe even if null)
  $roles = implode(', ', $user?->getRoleNames()?->unique()?->values()?->all() ?? []);

  // ---------- Theme helpers (fail-safe) ----------
  $theme = $theme ?? [];
  $focusRing = $theme['focus_ring'] ?? 'focus-visible:ring-emerald-500';
  $roundedCls = $rounded ?? 'rounded-md';
  $btn = $theme['btn'] ?? null;

  // ---------- Settings & logo (fail-safe) ----------
  $settingsInput = request()->input('settings', []);
  $settings = is_array($settingsInput) ? $settingsInput : [];

  $logoPath = $settings['logo'] ?? null;
  $tenantName = $tenant_name ?? ''; // may be undefined in some views
  $logoName = $logoPath ? basename($logoPath) : null;

  // --- Theme Variables ---
  $isDark = $theme['is_dark'] ?? false;
  $headingText = $neutral['textStrong'] ?? 'text-gray-900';
  $subtleText = $neutral['textSubtle'] ?? 'text-gray-700';
  $mutedText = $neutral['textMuted'] ?? 'text-gray-500';
  $faintText = $neutral['textFaint'] ?? 'text-gray-400';
  $panelBorder = $neutral['border'] ?? 'border-gray-200';
  $bgSoft = $neutral['bgSoft'] ?? 'bg-gray-50';
  $surfaceCard = $surface['card'] ?? 'bg-white';
  $surfacePanel = $surface['panel'] ?? 'bg-white/90';
  $surfaceModal = $surface['modal'] ?? 'bg-white';
  $modalHeaderBg = $surface['modalHeader'] ?? 'bg-gray-50/50';

  $dPal = $danger ?? [];
  $sPal = $success ?? [];
  $wPal = $warning ?? [];
  $iPal = $info ?? [];

  // Cache-bust once per render
  $dt = now()->format('His');

  // Public logo URL only when we have both tenant and file name
  $logoUrl = $logoName && $tenantName ? "/tenant/logo/{$tenantName}/{$logoName}?dt={$dt}" : null;
  $initialLogoUrl = $logoUrl ?? '';

  $noti_toggle = TenantContext::get(TenantContextKey::NOTI_AUTH_TOGGLE->value);
@endphp

@php
  use App\Enums\Permission as P;

  // ---- Permission flags (safe if helper missing) ----
  $can = fn(array $ps) => function_exists('has_permission') ? has_permission($ps) : false;
  $isAdmin = $can([P::ADMIN]);
  $isSupplier = $can([P::SUPPLIER]);
  $canHQApprove = $can([P::HEADQUARTER_APPROVAL, P::PROMO_HEADQUARTER_APPROVAL]);
  $canSupplierApprove = $can([P::SUPPLIER_APPROVAL, P::PROMO_SUPPLIER_APPROVAL]);
  $canStoreManagerApprove = $can([P::STORE_MANAGER_APPROVAL]);

  // If the login user is attached to a supplier row
  $isVendorLinked = (bool) (optional($user)->supplier_supplier_id ?? false);

  // ---- Theme-ish fallbacks (use your tokens if available) ----
  // Use tenant's brand colors for brand icon
$brandIconBg = $surface['chip'] ?? ($bg['50'] ?? ($isDark ? 'bg-emerald-500/10' : 'bg-emerald-50'));
$brandIconRing = $ring['100'] ?? ($isDark ? 'ring-emerald-500/20' : 'ring-emerald-100');
$brandIconText = $text['600'] ?? ($isDark ? 'text-emerald-400' : 'text-emerald-600');

$adminIconBg = $isDark ? 'bg-amber-500/10' : 'bg-amber-50';
$adminIconRing = $isDark ? 'ring-amber-500/20' : 'ring-amber-100';
$adminIconText = $isDark ? 'text-amber-400' : 'text-amber-600';

$hqIconBg = $isDark ? 'bg-indigo-500/10' : 'bg-indigo-50';
$hqIconRing = $isDark ? 'ring-indigo-500/20' : 'ring-indigo-100';
$hqIconText = $isDark ? 'text-indigo-400' : 'text-indigo-600';

$suppIconBg = $isDark ? 'bg-teal-500/10' : 'bg-teal-50';
$suppIconRing = $isDark ? 'ring-teal-500/20' : 'ring-teal-100';
$suppIconText = $isDark ? 'text-teal-400' : 'text-teal-600';

$defaultIconBg = $isDark ? 'bg-white/10' : 'bg-white';
$defaultIconRing = $isDark ? 'ring-white/20' : 'ring-white/50';
$defaultIconText = $isDark ? 'text-white/80' : 'text-gray-600';

$staffIconBg = $isDark ? 'bg-slate-500/10' : 'bg-slate-50';
$staffIconRing = $isDark ? 'ring-slate-500/20' : 'ring-slate-100';
$staffIconText = $isDark ? 'text-slate-400' : 'text-slate-600';

$storeIconBg = $isDark ? 'bg-blue-500/10' : 'bg-blue-50';
$storeIconRing = $isDark ? 'ring-blue-500/20' : 'ring-blue-100';
$storeIconText = $isDark ? 'text-blue-400' : 'text-blue-600';

/**
 * Resolve icon config by priority:
 * 1) ADMIN
 * 2) HQ approver
 * 3) Supplier approver
 * 4) Supplier (permission) or vendor-linked
 * 5) Default user
 *
 * Returns: ['fa' => 'fa-xxx', 'bg' => '...', 'ring' => '...', 'text' => '...', 'label' => '...']
 */
$icon = (function () use (
    $isAdmin,
    $canHQApprove,
    $canSupplierApprove,
    $isSupplier,
    $isVendorLinked,
    $brandIconBg,
    $brandIconRing,
    $brandIconText,
    $adminIconBg,
    $adminIconRing,
    $adminIconText,
    $hqIconBg,
    $hqIconRing,
    $hqIconText,
    $suppIconBg,
    $suppIconRing,
    $suppIconText,
    $defaultIconBg,
    $defaultIconRing,
    $defaultIconText,
    $staffIconBg,
    $staffIconRing,
    $staffIconText,
    $canStoreManagerApprove,
    $storeIconBg,
    $storeIconRing,
    $storeIconText,
) {
    if ($isAdmin) {
        return [
            'fa' => 'fa-crown', // or 'fa-user-shield' / 'fa-user-gear'
            'bg' => $adminIconBg,
            'ring' => $adminIconRing,
            'text' => $adminIconText,
            'label' => '管理者（Admin）',
            'badge' => '',
            'badgeBg' => $wPal['bgClass'] ?? ($warning['bgClass'] ?? 'bg-amber-500'),
        ];
    }
    if ($canHQApprove) {
        return [
            'fa' => 'fa-gavel', // or 'fa-shield-halved', 'fa-clipboard-check'
            'bg' => $hqIconBg,
            'ring' => $hqIconRing,
            'text' => $hqIconText,
            'label' => '本部承認権限',
            'badge' => '',
            'badgeBg' => $iPal['bgClass'] ?? ($info['bgClass'] ?? 'bg-indigo-600'),
        ];
    }
    if ($canSupplierApprove) {
        return [
            'fa' => 'fa-handshake', // or 'fa-clipboard-check'
            'bg' => $suppIconBg,
            'ring' => $suppIconRing,
            'text' => $suppIconText,
            'label' => '業者承認権限',
            'badge' => '',
            'badgeBg' => $accent['bgClass'] ?? ($bgClass ?? 'bg-teal-600'),
        ];
    }
    if ($isSupplier || $isVendorLinked) {
        return [
            'fa' => 'fa-truck', // or 'fa-warehouse', 'fa-industry'
            'bg' => $brandIconBg,
            'ring' => $brandIconRing,
            'text' => $brandIconText,
            'label' => $isVendorLinked ? '業者紐付けあり' : 'サプライヤー権限',
            'badge' => '',
            'badgeBg' => $sPal['bgClass'] ?? ($success['bgClass'] ?? ($bgClass ?? 'bg-emerald-600')),
        ];
    }
    if ($canStoreManagerApprove) {
        return [
            'fa' => 'fa-store', // or 'fa-shop', 'fa-id-badge'
            'bg' => $storeIconBg,
            'ring' => $storeIconRing,
            'text' => $storeIconText,
            'label' => '店長承認権限（Store Manager）',
            'badge' => '',
            'badgeBg' => $iPal['bgClass'] ?? ($info['bgClass'] ?? 'bg-blue-600'),
        ];
    }
    return [
        'fa' => 'fa-user-tie',
        'bg' => $staffIconBg,
        'ring' => $staffIconRing,
        'text' => $staffIconText,
        'label' => 'スタッフ',
        'badge' => '',
        'badgeBg' => $neutral['bgMuted'] ?? 'bg-slate-600',
      ];
  })();
@endphp

<!-- ヘッダー（テーマ適用） -->
<header
  class="{{ $headerBg }} shadow-xs sticky top-0 z-[12000] flex h-16 items-center justify-between border-b border-white/10 px-4"
  style="z-index: 12000;">
  <!-- Left: Client -->
  <div @tenant:updated.window="if ($event.detail?.logo) setLogo($event.detail.logo)"
    class="flex min-w-0 items-center gap-3" x-data="{
        logoUrl: @js($initialLogoUrl),
        setLogo(path) {
            if (!path) return;
            const file = String(path).split('/').pop();
            this.logoUrl = `/tenant/logo/{{ $tenantName ?? '' }}/${file}?dt=${Date.now()}`;
        }
    }">
    <button @click="$dispatch('back:toggle-mobile-sidebar')" aria-label="Toggle menu"
      class="{{ $headerTextOnBrand }} mr-1 inline-flex h-9 w-9 items-center justify-center rounded-md border border-white/20 lg:hidden"
      type="button">
      <i class="fas fa-bars"></i>
    </button>
    <template x-if="logoUrl">
      <img :src="logoUrl" alt="{{ $clientName ?? '' }} Logo" class="h-8 w-auto shrink-0" data-tenant-logo />
    </template>
    <template x-if="!logoUrl">
      <h2 class="{{ $headerTextOnBrand }} truncate text-lg font-semibold">{{ $clientName ?? '' }}</h2>
    </template>
  </div>

  {{-- @if (!empty($stores))
 <p class="{{ $headerTextSubtle }} mt-0.5 line-clamp-1 text-xs">
 {{ implode(' / ', $stores) }}
 </p>
 @endif --}}

  <!-- Right: Account -->
  <div class="flex items-center gap-2 sm:gap-4" x-data="{
      open: false,
      langOpen: false,
      pwdOpen: false,
      pwdSubmitting: false,
      pwdForm: { current_password: '', password: '', password_confirmation: '' },
      pwdErrors: {},
      async submitPwd() {
          this.pwdSubmitting = true;
          this.pwdErrors = {};
          try {
              const url = '{{ route('tenant.api.users.reset_passsword', ['tenant' => current_tenant()]) }}'; // ← ルート名を正に
              // CSRF を axios デフォルトにセット（未設定の場合のみ）
              if (window.axios && !window.axios.defaults.headers.common['X-CSRF-TOKEN']) {
                  const m = document.querySelector('meta[name=csrf-token]');
                  if (m) window.axios.defaults.headers.common['X-CSRF-TOKEN'] = m.getAttribute('content');
              }
              const res = await window.axios.put(
                  url, {
                      current_password: this.pwdForm.current_password,
                      password: this.pwdForm.password,
                      password_confirmation: this.pwdForm.password_confirmation,
                  }, { headers: { 'Accept': 'application/json' }, withCredentials: true }
              );
  
              // 成功
              this.pwdOpen = false;
              this.pwdForm = { current_password: '', password: '', password_confirmation: '' };
              if (window.Swal) { await window.Swal.fire({ icon: 'success', title: '成功', text: 'パスワードを更新しました。' }); } else if (window.toastr) { toastr.success('パスワードを更新しました。'); }
          } catch (error) {
              const data = error?.response?.data || {};
              this.pwdErrors = data.errors ?? {};
              if (data.message && window.Swal) { await window.Swal.fire({ icon: 'error', title: 'エラー', text: data.message }); }
          } finally {
              this.pwdSubmitting = false;
          }
      },
      async switchLang(locale) {
          const current = '{{ app()->getLocale() }}';
          if (locale === current) return;
  
          let confirmed = false;
          if (window.Swal) {
              const result = await window.Swal.fire({
                  title: '{{ tenant_trans('lang.confirmed') }}',
                  text: '{{ tenant_trans('lang.lang_switch_warning') }}',
                  icon: 'warning',
                  showCancelButton: true,
                  text: '{{ tenant_trans('lang.lang_switch_warning') }}',
                  icon: 'warning',
                  showCancelButton: true,
                  confirmButtonColor: '{{ $theme['hex']['600'] ?? '#10b981' }}',
                  cancelButtonColor: '{{ $danger['hex']['600'] ?? '#ef4444' }}',
                  confirmButtonText: '{{ tenant_trans('lang.yes') }}',
                  confirmButtonText: '{{ tenant_trans('lang.yes') }}',
                  cancelButtonText: '{{ tenant_trans('lang.cancel') }}'
              });
              confirmed = result.isConfirmed;
          } else {
              confirmed = confirm('{{ tenant_trans('lang.lang_switch_warning') }}');
          }
  
          if (confirmed) {
              const tenant = '{{ $tenant_name ?? 'admin' }}';
              window.location.href = `/backend/${tenant}/lang/${locale}`;
          }
      }
  }">
    <!-- Language Switcher -->
    <div @click.away="langOpen = false" @keydown.escape.window="langOpen = false" class="relative">
      <button @click="langOpen = !langOpen" class="flex items-center gap-2 rounded-lg p-2 transition hover:bg-white/10">
        <i class="fas fa-globe {{ $headerTextOnBrand }}"></i>
        <span class="{{ $headerTextOnBrand }} text-sm font-medium uppercase">{{ app()->getLocale() }}</span>
      </button>

      <div
        class="{{ $surfacePanel }} {{ $panelBorder }} absolute right-0 z-50 mt-2 w-40 rounded-lg py-1 shadow-xl ring-1 ring-black/5"
        x-cloak x-show="langOpen" x-transition>

        <a @click.prevent="switchLang('ja')"
          class="{{ $subtleText }} hover:{{ $bgSoft }} flex items-center justify-between px-4 py-2 text-sm transition"
          href="#">
          <span>日本語</span>
          @if (app()->getLocale() === 'ja')
            <i class="fas fa-check {{ $isDark ? 'text-emerald-400' : 'text-emerald-600' }}"></i>
          @endif
        </a>

        <a @click.prevent="switchLang('en')"
          class="{{ $subtleText }} hover:{{ $bgSoft }} flex items-center justify-between px-4 py-2 text-sm transition"
          href="#">
          <span>English</span>
          @if (app()->getLocale() === 'en')
            <i class="fas fa-check {{ $isDark ? 'text-emerald-400' : 'text-emerald-600' }}"></i>
          @endif
        </a>

      </div>
    </div>
    @if ($noti_toggle)
      <x-back::notifications :btn="$btn" :focus-ring="$focusRing" :header-text-on-brand="$headerTextOnBrand" :rounded-cls="$roundedCls" />
    @endif

    <!-- ※ 二重の x-data を削除（open は外側だけで管理） -->
    <div @keydown.escape.window="open = false" class="relative">
      <button :aria-expanded="open" @click="open = !open" aria-haspopup="menu"
        class="outline-hidden group flex items-center gap-2 rounded-lg px-1.5 py-1.5 transition sm:gap-4 sm:px-3 sm:py-2">
        <div class="{{ $headerTextOnBrand }} hidden text-right text-sm md:block">
          <p class="font-medium">{{ current_user()->user_name ?? 0 }}</p>
          <p class="{{ $headerTextSubtle }}">{{ $roles }}</p>

        </div>

        <div class="relative">
          <div
            class="{{ $icon['bg'] }} {{ $icon['ring'] }} flex h-10 w-10 items-center justify-center rounded-full ring-1 transition group-hover:ring-white"
            title="{{ $icon['label'] }}">
            <i class="fas {{ $icon['fa'] }} {{ $icon['text'] }}"></i>
          </div>

          @if ($icon['badge'])
            <span
              class="{{ $icon['badgeBg'] }} pointer-events-none absolute -right-1 -top-1 select-none rounded-full px-1.5 py-0.5 text-[10px] font-bold leading-none text-white shadow-sm">
              {{ $icon['badge'] }}
            </span>
          @endif
        </div>
      </button>

      <!-- Dropdown -->
      <div @click.away="open = false"
        class="{{ $surfacePanel }} {{ $panelBorder }} absolute right-0 mt-2 w-72 overflow-hidden rounded-xl shadow-2xl ring-1 ring-black/5"
        role="menu" tabindex="-1" x-cloak x-show="open"
        x-transition:enter-end="opacity-100 translate-y-0 scale-100"
        x-transition:enter-start="opacity-0 translate-y-1 scale-95" x-transition:enter="duration-200 ease-out"
        x-transition:leave-end="opacity-0 translate-y-1 scale-95"
        x-transition:leave-start="opacity-100 translate-y-0 scale-100" x-transition:leave="duration-150 ease-in">

        <div class="{{ $panelBorder }} flex items-center gap-3 border-b px-4 py-3">

          <!-- New: dynamic icon matches the header avatar -->
          <div class="{{ $icon['bg'] }} {{ $icon['ring'] }} relative rounded-lg p-2 ring-1"
            title="{{ $icon['label'] }}">
            <i class="fas {{ $icon['fa'] }} {{ $icon['text'] }} text-[18px] leading-none"></i>

            @if ($icon['badge'])
              <span
                class="{{ $icon['badgeBg'] }} pointer-events-none absolute -right-1 -top-1 select-none rounded-full px-1.5 py-0.5 text-[10px] font-bold leading-none text-white shadow-sm">
                {{ $icon['badge'] }}
              </span>
            @endif
          </div>

          <div class="min-w-0">
            <p class="{{ $headingText }} truncate text-sm font-medium">
              {{ current_user()->user_name ?? 0 }}</p>
            <p class="{{ $subtleText }} truncate text-sm">
              {{ current_user()->login_id ?? 0 }}</p>
            <p class="{{ $mutedText }} truncate text-xs">{{ $roles }}</p>
          </div>

        </div>

        <!-- Stores Section -->
        <x-back::dropdown-section :items="$user->stores ?? []" empty-message="{{ tenant_trans('lang.no_store_assigned') }}"
          icon="store" item-key="store.store_name" title="{{ tenant_trans('lang.your_stores') }}" />

        <!-- Departments Section -->
        <x-back::dropdown-section :items="$user->depts ?? []" empty-message="{{ tenant_trans('lang.no_depts_assigned') }}"
          icon="sitemap" item-key="dept.dept_name" title="{{ tenant_trans('lang.your_depts') }}" />

        <!-- Divider -->
        <div class="{{ $panelBorder }} border-t"></div>

        <!-- Actions -->
        <div class="space-y-2 px-4 py-3">
          <x-back::button @click="pwdOpen = true; open = false;" block icon="fas fa-key"
            label="{{ tenant_trans('headers.text_001') }}" />

          <form action="{{ route('tenant.users.logout', ['tenant' => current_tenant()]) }}" method="POST">
            @csrf
            <x-back::button block icon="fas fa-sign-out-alt" label="{{ __('lang.logout') }}" type="submit"
              variant="ghost" />
          </form>
        </div>
      </div>
    </div>

    <div @keydown.escape.window="if(!pwdSubmitting) pwdOpen=false" aria-modal="true"
      class="fixed inset-0 z-[9990] flex items-center justify-center p-4 transition-all" role="dialog" x-cloak
      x-show="pwdOpen">
      <!-- backdrop -->
      <div @click="if(!pwdSubmitting) pwdOpen=false"
        class="absolute inset-0 bg-black/60 backdrop-blur-md transition-opacity"></div>

      <!-- dialog -->
      <div class="{{ $surfaceModal }} relative w-full max-w-md rounded-xl shadow-xl ring-1 ring-black/5">
        <div
          class="{{ $panelBorder }} {{ $modalHeaderBg }} flex items-center justify-between rounded-t-xl border-b px-4 py-3">
          <h3 class="{{ $headingText }} text-base font-semibold">{{ tenant_trans('headers.text_002') }}</h3>
          <button @click="if(!pwdSubmitting) pwdOpen=false" aria-label="{{ tenant_trans('headers.close') }}"
            class="{{ $mutedText }} hover:{{ $subtleText }} rounded-md p-1 transition">
            <i class="fas fa-times"></i>
          </button>
        </div>

        <form @submit.prevent="submitPwd" class="space-y-4 px-4 py-4">
          <x-back::input :error="'pwdErrors.current_password?.[0]'" autocomplete="current-password"
            label="{{ tenant_trans('headers.text_003') }}" type="password" x-model="pwdForm.current_password" />

          <x-back::input :error="'pwdErrors.password?.[0]'" autocomplete="new-password" label="{{ tenant_trans('headers.text_004') }}"
            type="password" x-model="pwdForm.password" />

          <x-back::input autocomplete="new-password" label="{{ tenant_trans('headers.text_005') }}" type="password"
            x-model="pwdForm.password_confirmation" />

          <div class="flex gap-2 pt-2">
            <x-back::button :loading="'pwdSubmitting'" icon="fas fa-save" label="{{ tenant_trans('headers.text_006') }}"
              type="submit" />

            <x-back::button @click="if(!pwdSubmitting) pwdOpen=false" label="{{ tenant_trans('headers.cancel') }}"
              variant="ghost" />
          </div>
        </form>
      </div>
    </div>
  </div>
</header>
