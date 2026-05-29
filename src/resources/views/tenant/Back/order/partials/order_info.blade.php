@php
  $user = current_user()->load(['stores.store']);
  $allowedStoreIds = null;

  // ADMIN / SUPPLIER 以外のユーザーは「担当店舗」のみ発注店舗として選択可
  if (!has_any_permission([\App\Enums\Permission::ADMIN, \App\Enums\Permission::SUPPLIER])) {
      $allowedStoreIds = $user->stores
          ->pluck('store_store_id')
          ->map(fn($id) => (int) $id) // normalize to int
          ->unique()
          ->values()
          ->toArray();
  }

  $isDark = $theme['is_dark'] ?? false;
  $hue = $neutralHue ?? 'slate';
  $headingText = $neutral['textStrong'] ?? 'text-gray-900';
  $subtleText = $neutral['textSubtle'] ?? 'text-gray-700';
  $mutedText = $neutral['textMuted'] ?? 'text-gray-500';
  $inputBg = $isDark ? "bg-{$hue}-900" : 'bg-white';
  $inputBorder = $neutral['border'] ?? 'border-gray-300';
  $inputText = $neutral['textStrong'] ?? 'text-gray-800';
  $focusRing = $theme['focus_ring'] ?? 'focus:ring-blue-400';
@endphp

<h2 class="{{ $headingText }} text-xl font-semibold">
  {{ tenant_trans('order_info.text_001') }}</h2>
<p class="{{ $mutedText }} text-sm">{{ tenant_trans('order_info.text_002') }}</p>

<div class="mt-4 space-y-6">
  <!-- 発注店舗 / 納品先店舗 -->
  <div x-data="{
      allowed: @json($allowedStoreIds),
  
      // 発注店舗用（担当店舗のみ許可）
      get orderStores() {
          const list = Array.isArray(availableStores) ? availableStores : [];
          if (this.allowed === null) return list; // ADMIN / SUPPLIER は全店舗
          if (Array.isArray(this.allowed)) {
              return list.filter(s => this.allowed.includes(Number(s.store_id)));
          }
          return [];
      },
  
      // 納品先店舗用（常に全店舗から選択可）
      get deliverStores() {
          const list = Array.isArray(availableStores) ? availableStores : [];
          return list;
      },
  }">
    <!-- 発注店舗 -->
    <label class="{{ $subtleText }} mb-2 block text-sm font-semibold"
      for="orderStore">{{ tenant_trans('order_info.text_003') }}</label>

    <select
      class="{{ $inputBorder }} {{ $inputBg }} {{ $inputText }} {{ $focusRing }} focus:outline-hidden w-full rounded-md border border-gray-200 px-4 py-2 transition focus:border-blue-500 focus:ring-2"
      id="orderStore" x-init="// 発注店舗デフォルト：担当店舗（orderStores の先頭）を優先
      setDefaultOrder = () => {
          const list = orderStores;
          if (!orderStore && list.length) {
              orderStore = Number(list[0].store_id);
          } else if (
              orderStore &&
              Array.isArray(allowed) &&
              allowed.length > 0 &&
              !allowed.includes(Number(orderStore))
          ) {
              // 担当外が何かの都合で入っていたらクリア
              orderStore = null;
          }
      };
      setDefaultOrder();
      $watch('availableStores', () => setDefaultOrder());" x-model.number="orderStore">
      <option selected value="">{{ tenant_trans('order_info.select') }}</option>
      <template :key="store.store_id" x-for="store in orderStores">
        <option :value="Number(store.store_id)"
          x-text="`${(store.group_name ?? store.group?.group_name) ? `[${store.group_name ?? store.group?.group_name}] ` : ''}${store.store_cd ?? ''} ${store.store_name ?? ''}`.trim()">
        </option>
      </template>
    </select>

    <!-- 納品先店舗 -->
    <label class="{{ $subtleText }} mb-2 mt-4 block text-sm font-semibold"
      for="deliverStore">{{ tenant_trans('order_info.text_005') }}</label>

    <select
      class="{{ $inputBorder }} {{ $inputBg }} {{ $inputText }} {{ $focusRing }} focus:outline-hidden w-full rounded-md border border-gray-200 px-4 py-2 transition focus:border-blue-500 focus:ring-2"
      id="deliverStore" x-effect="
 if (deliverStore && !orderStore) {
 orderStore = deliverStore;
 }
 "
      x-init="setDefaultDeliver = () => {
          // デフォルトは担当店舗（orderStores）があればそれを優先
          const base = orderStores.length ? orderStores : deliverStores;
          if (!deliverStore && base.length) {
              deliverStore = Number(base[0].store_id);
              // 初期状態では発注店舗も同じにしておく
              if (!orderStore) {
                  orderStore = deliverStore;
              }
          }
          // ※ 担当外を選んでもここではクリアしない（自由に選べる）
      };
      setDefaultDeliver();
      $watch('availableStores', () => setDefaultDeliver());" x-model.number="deliverStore">
      <option selected value="">{{ tenant_trans('order_info.select') }}</option>
      <template :key="store.store_id" x-for="store in deliverStores">
        <option :value="Number(store.store_id)"
          x-text="`${(store.group_name ?? store.group?.group_name) ? `[${store.group_name ?? store.group?.group_name}] ` : ''}${store.store_cd ?? ''} ${store.store_name ?? ''}`.trim()">
        </option>
      </template>
    </select>
  </div>
  @php
    $translations = TenantContext::get(App\Enums\TenantContextKey::TRANSLATIONS->value);
    $visibleOrder = $visibleOrder ?? request()->input('visibility.order', []);
    $tenantFields =
        is_array($translations) && ($translations['ja']['order'] ?? false) && is_array($translations['ja']['order'])
            ? $translations['ja']['order']
            : [];
    // ASCON and FUJI: order.item_1 and item_2 are required (show red *)
    $tenantSlug = strtolower((string) (TenantContext::get(App\Enums\TenantContextKey::TENANT_NAME->value) ?? ''));
    $orderItem1Item2Required = in_array(
        $tenantSlug,
        [\App\Enums\Tenant::ASCON->value, \App\Enums\Tenant::FUJI->value],
        true,
    );
  @endphp
  <!-- 注文テナント定義（発注店舗・納品先と同じ見た目で並列表示） -->
  @if (!empty($visibleOrder) && in_array(true, $visibleOrder, true))
    @for ($i = 1; $i <= 100; $i++)
      @php
        $field = "item_{$i}";
        $isRequired = $orderItem1Item2Required && ($i === 1 || $i === 2);
      @endphp
      @if (!empty($visibleOrder[$field]))
        @php $label = $tenantFields[$field] ?? tenant_trans("lang.order.{$field}") ?: "item_{$i}"; @endphp
        <div>
          <label class="{{ $subtleText }} mb-2 mt-4 block text-sm font-semibold"
            for="order_item_{{ $i }}">{{ $label }}@if ($isRequired)
              <span class="text-red-500">*</span>
            @endif
          </label>
          <input autocomplete="off"
            class="{{ $inputBorder }} {{ $inputBg }} {{ $inputText }} {{ $focusRing }} focus:outline-hidden w-full rounded-md border border-gray-200 px-4 py-2 placeholder-gray-400 transition focus:border-blue-500 focus:ring-2"
            id="order_item_{{ $i }}" placeholder="{{ tenant_trans('order_info.text_007') }}" type="text"
            x-model="form.item_{{ $i }}" />
        </div>
      @endif
    @endfor
  @endif

  <!-- 備考 -->
  <div>
    <label class="{{ $subtleText }} mb-2 block text-sm font-semibold"
      for="remarks">{{ tenant_trans('order_info.remarks') }}</label>
    <textarea
      class="{{ $inputBorder }} {{ $inputBg }} {{ $inputText }} {{ $focusRing }} focus:outline-hidden w-full resize-y rounded-md border border-gray-200 px-4 py-3 placeholder-gray-400 transition focus:border-blue-500 focus:ring-2"
      id="remarks" placeholder="{{ tenant_trans('order_info.text_008') }}" rows="5" x-model="remarks"></textarea>
  </div>
</div>
