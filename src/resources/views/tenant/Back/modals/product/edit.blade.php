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
  $modalFooterBg = $isDark ? 'bg-gray-900/90' : 'bg-white/90';

  $themeColor = $theme['name'] ?? 'emerald';

  // Use proper theme button classes that handle both solid colors and gradients
  $btnPrimary = $btn ?? "bg-{$themeColor}-600 hover:bg-{$themeColor}-700 text-white";
  $ringPrimary = "ring-{$themeColor}-300";
  $borderPrimary = "border-{$themeColor}-600";
  $focusRing = "focus-visible:ring-{$themeColor}-400";
  $textPrimary = "text-{$themeColor}-600";
  $bgPrimaryLight = "bg-{$themeColor}-50";

  // Extract just the classes we need from the full button theme
  $btnCls = $btn ?? "{$btnPrimary} hover:brightness-95";
  $dropActive = $isDark
      ? "border-{$themeColor}-500/50 bg-{$themeColor}-950/20"
      : "border-{$themeColor}-500 bg-{$themeColor}-50";
  $spinnerColor = "text-{$themeColor}-600";
  $thumbActive = "border-{$themeColor}-600 {$surfaceCard} text-{$themeColor}-700";

  // Brand-safe fallbacks
  $brandBg =
      $brandBg ??
      ($bgClass ?? (TenantContext::get(App\Enums\TenantContextKey::BUTTON_COLOR->value) ?? "bg-{$themeColor}-600"));
  $buttonBgColor = $buttonBgColor ?? $brandBg;
  $buttonRingColor = $theme['focus_ring'] ?? "focus:ring-{$themeColor}-200";

  // 必須マーク
  $req = '<span aria-hidden="true" class="' . ($danger['text']['600'] ?? 'text-red-500') . '">*</span>';
@endphp
<template x-teleport="body">
  <div @click.away="if (!$event.target.closest('.swal2-container')) activeModal = 'null';"
    @keydown.escape.window="activeModal = 'null';" aria-labelledby="add-product-title" aria-modal="true"
    class="fixed inset-x-0 bottom-0 top-16 z-[12200] flex items-start justify-center overflow-y-auto bg-black/60 p-0 backdrop-blur-[2px] sm:inset-0 sm:items-center sm:p-4"
    role="dialog" tabindex="-1" x-cloak x-show="activeModal === 'edit'" x-transition:enter-end="opacity-100"
    x-transition:enter-start="opacity-0" x-transition:enter="duration-200 ease-out" x-transition:leave-end="opacity-0"
    x-transition:leave-start="opacity-100" x-transition:leave="duration-150 ease-in">
    <form @submit.prevent="updateProduct"
      class="{{ $surfaceCard }} relative mx-auto flex h-full max-h-full w-full max-w-6xl flex-col overflow-hidden rounded-none shadow-2xl ring-1 ring-black/5 motion-reduce:transform-none motion-reduce:transition-none sm:my-0 sm:rounded-xl"
      novalidate x-init="$nextTick(() => $refs.firstField?.focus())" x-transition:enter-end="opacity-100 scale-100 translate-y-0"
      x-transition:enter-start="opacity-0 scale-75 translate-y-1"
      x-transition:enter="duration-300 ease-[cubic-bezier(0.175,0.885,0.32,1.275)]"
      x-transition:leave-end="opacity-0 scale-90 translate-y-1"
      x-transition:leave-start="opacity-100 scale-100 translate-y-0" x-transition:leave="duration-200 ease-in">
      <!-- Close button -->
      <x-back::button :tone="'neutral'" aria-label="{{ tenant_trans('edit.close') }}"
        class="{{ $focusRing }} focus:outline-hidden absolute right-4 top-4 z-10" on-click="activeModal = 'null';"
        type="button">
        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
          <path
            d="M13.41 12 19 6.41A1 1 0 0 0 17.59 5L12 10.59 6.41 5A1 1 0 0 0 5 6.41L10.59 12 5 17.59A1 1 0 0 0 6.41 19L12 13.41 17.59 19A1 1 0 0 0 19 17.59Z" />
        </svg>
      </x-back::button>

      <div class="flex min-h-0 flex-1 flex-col overflow-hidden md:flex-row">
        <!-- Left Panel -->
        <div :class="form.chirashi_thumbnail || existingChirashiThumbnail ? 'justify-start' : 'justify-center'"
          class="{{ $bgSoft }} {{ $panelBorder }} flex max-h-[42vh] w-full shrink-0 flex-col items-center space-y-3 overflow-y-auto border-b p-3 text-center sm:max-h-none sm:space-y-6 sm:p-6 md:max-h-[88dvh] md:w-1/2 md:border-b-0 md:border-r lg:w-2/5">

          <!-- Chirashi Preview (new or existing) -->
          <template x-if="form.chirashi_thumbnail || existingChirashiThumbnail">
            <div class="relative">
              <p class="{{ $subtleText }} mb-2 text-sm font-semibold">{{ tenant_trans('edit.text_119') }}</p>

              <!-- Delete Button -->
              <button @click="clearChirashiImage()"
                class="{{ $isDark ? 'bg-gray-800' : 'bg-white' }} absolute right-0 top-0 z-10 rounded-full p-1 shadow-sm hover:bg-red-100"
                title="{{ tenant_trans('edit.delete') }}" type="button">
                <svg class="h-4 w-4 text-red-600" fill="none" stroke-width="3" stroke="currentColor"
                  viewBox="0 0 24 24">
                  <path d="M6 18L18 6M6 6l12 12" stroke-linecap="round" stroke-linejoin="round" />
                </svg>
              </button>

              <!-- Image (new or existing) -->
              <img
                :src="form.chirashi_thumbnail ? URL.createObjectURL(form.chirashi_thumbnail) : existingChirashiThumbnail"
                alt="{{ tenant_trans('edit.text_157') }}"
                class="{{ $panelBorder }} {{ $surfaceCard }} shadow-xs mx-auto h-24 w-24 rounded-sm border border-gray-200 object-contain sm:h-48 sm:w-48" />
            </div>
          </template>

          <!-- Unified Product Image Preview -->
          <template x-if="uiImages.length && previewImageIndex !== null">
            <div class="flex w-full max-w-md flex-col items-center space-y-4">
              <!-- Main Preview -->
              <img :src="uiImages[previewImageIndex]?.path" alt="{{ tenant_trans('edit.text_159') }}"
                class="{{ $panelBorder }} {{ $surfaceCard }} shadow-xs h-32 w-32 rounded-sm border border-gray-200 object-contain sm:h-64 sm:w-64" />

              <p class="{{ $subtleText }} text-sm font-medium">
                {{ tenant_trans('edit.text_122') }}
                <span x-text="uiImages.length"></span>
                {{ tenant_trans('edit.text_123') }}
              </p>

              <!-- Thumbnails -->
              <div class="mt-2 grid max-h-48 grid-cols-6 gap-2 overflow-y-auto">
                <template :key="i" x-for="(img, i) in uiImages">
                  <div class="relative">
                    <button @click.stop="removeUnifiedImage(i)"
                      class="{{ $isDark ? 'bg-gray-800' : 'bg-white' }} absolute -right-1 -top-1 z-10 rounded-full p-1 shadow-sm hover:bg-red-100"
                      title="{{ tenant_trans('edit.delete') }}" type="button">
                      <svg class="h-3 w-3 text-red-600" fill="none" stroke-width="3" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path d="M6 18L18 6M6 6l12 12" stroke-linecap="round" stroke-linejoin="round" />
                      </svg>
                    </button>

                    <button
                      :class="previewImageIndex === i ? '{{ $thumbActive }}' :
                          '{{ $isDark ? 'bg-gray-800 hover:bg-gray-700' : 'bg-gray-100 hover:bg-gray-200' }}'"
                      @click="previewImageIndex = i" class="{{ $panelBorder }} rounded-sm border border-gray-200 p-1"
                      type="button">
                      <img :src="img.path" alt=""
                        class="{{ $panelBorder }} h-8 w-8 rounded-sm border border-gray-200 object-cover sm:h-12 sm:w-12" />
                    </button>
                  </div>
                </template>
              </div>
            </div>
          </template>

          <!-- Placeholder -->
          <template x-if="!uiImages.length">
            <div
              class="{{ $panelBorder }} flex h-32 w-32 items-center justify-center rounded-sm border border-dashed border-gray-200 sm:h-64 sm:w-64">
              <span class="{{ $mutedText }} text-sm">{{ tenant_trans('edit.text_124') }}</span>
            </div>
          </template>

        </div>

        <!-- Right Panel -->
        <div
          class="{{ $subtleText }} flex min-h-0 w-full flex-1 flex-col overflow-y-auto p-3 text-sm sm:p-6 md:max-h-[88dvh] md:w-1/2 lg:w-3/5">
          <h2 class="{{ $headingText }} mb-1 text-lg font-bold" id="edit-product-title">
            {{ tenant_trans('edit.text_125') }}</h2>
          <p class="{{ $mutedText }} mb-4 text-sm">
            <span class="text-red-600">*</span>{{ tenant_trans('edit.text_126') }}
          </p>

          <div class="space-y-3">
            <!-- Core required fields -->
            <x-back::input :error="'formErrors.product_name'" :labelHtml="tenant_trans('lang.product_name_label') . ' ' . $req" aria-required="true" required x-model="form.product_name"
              x-ref="firstField" />
            <x-back::input :error="'formErrors.product_cd'" :labelHtml="tenant_trans('lang.product_code_label') . ' ' . $req" aria-required="true" required
              x-model="form.product_cd" />
            @php
              $fujiTranslations = TenantContext::get(App\Enums\TenantContextKey::TRANSLATIONS->value);
              $fujiTenantFields =
                  is_array($fujiTranslations) &&
                  ($fujiTranslations['ja']['product'] ?? false) &&
                  is_array($fujiTranslations['ja']['product'])
                      ? $fujiTranslations['ja']['product']
                      : [];
              $item1Label = $fujiTenantFields['item_1'] ?? 'item_1';
            @endphp
            {{-- Size inputs with dynamic add/remove --}}
            <div>
              <label class="{{ $subtleText }} mb-2 block text-sm font-medium">
                {{ tenant_trans('lang.size_label') }}
              </label>

              <template :key="idx" x-for="(sizeItem, idx) in form.sizes">
                <div class="mb-2 flex gap-2">
                  <x-back::input class="flex-1" error="formErrors['sizes.' + idx]" type="text"
                    x-model="form.sizes[idx].value" />
                  {{-- Fuji: Supplier Management Code per size --}}
                  <template x-if="isFuji">
                    <input :placeholder="$item1Label"
                      class="flex-1 rounded-md border border-gray-200 bg-white px-3 py-2 text-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-200"
                      type="text" x-model="form.item_1[idx]" />
                  </template>
                  <button :disabled="form.sizes.length <= 1" @click="removeSizeInput(idx)"
                    class="{{ $danger['bg']['50'] ?? 'bg-red-50' }} {{ $danger['text']['600'] ?? 'text-red-600' }} {{ $focusRing }} focus:outline-hidden rounded-sm px-3 py-2 transition hover:brightness-95 focus:ring-2 disabled:cursor-not-allowed disabled:opacity-40"
                    type="button" x-show="form.sizes.length > 1">
                    <i class="fa fa-trash"></i>
                  </button>
                </div>
              </template>

              <button @click="addSizeInput()" class="text-sm text-blue-600 transition hover:text-blue-800"
                type="button">
                <i class="fa fa-plus"></i> {{ tenant_trans('lang.add_size') }}
              </button>
            </div>

            <x-back::input :error="'formErrors.material'" :labelHtml="tenant_trans('lang.material_label') . ' '" aria-required="true" required
              x-model="form.material" />

            <!-- Optional fields -->
            <x-back::select :error="'formErrors.supplier_supplier_id'"
              labelHtml="{{ tenant_trans('lang.supplier_label') }} {!! $req !!}"
              x-model="form.supplier_supplier_id">
              <option selected value="">{{ tenant_trans('edit.please_select') }}</option>
              <template :key="id" x-for="(label, id) in suppliers">
                <option :value="id" x-text="label"></option>
              </template>
            </x-back::select>
            {{-- ===========================
 Billing (締日 / 計上設定)
 =========================== --}}
            <div class="{{ $panelBorder }} mt-6 border-t pt-4">
              <h3 class="{{ $headingText }} mb-3 text-base font-semibold">{{ tenant_trans('edit.text_128') }}</h3>

              {{-- 締日 --}}
              <x-back::select :error="'formErrors.billing_closing_day'" label="{{ tenant_trans('edit.text_160') }}"
                x-model="form.billing_closing_day">
                <option value="">{{ tenant_trans('edit.text_129') }}</option>
                <option value="99">{{ tenant_trans('edit.text_130') }}</option>
                @for ($d = 1; $d <= 31; $d++)
                  <option value="{{ $d }}">
                    {{ $d }}{{ tenant_trans('lang.closing_day_suffix') }}
                  </option>
                @endfor
              </x-back::select>

              {{-- 計上設定（当月/翌月 + 日） --}}
              <div class="grid gap-4 sm:grid-cols-2">
                <x-back::select :error="'formErrors.billing_rule_month_offset'" label="{{ tenant_trans('edit.text_161') }}"
                  x-model="form.billing_rule_month_offset">
                  <option value="0">{{ tenant_trans('edit.text_131') }}</option>
                  <option value="1">{{ tenant_trans('edit.text_132') }}</option>
                </x-back::select>

                <x-back::select :error="'formErrors.billing_rule_day'" label="{{ tenant_trans('edit.text_162') }}"
                  x-model="form.billing_rule_day">
                  <option value="">{{ tenant_trans('edit.text_133') }}</option>
                  <option value="99">{{ tenant_trans('edit.text_134') }}</option>
                  @for ($d = 1; $d <= 31; $d++)
                    <option value="{{ $d }}">{{ $d }}{{ tenant_trans('lang.day_suffix') }}
                    </option>
                  @endfor
                </x-back::select>
              </div>

              <p class="{{ $mutedText }} mt-2 text-xs">{{ tenant_trans('edit.text_135') }}</p>
            </div>

            <div class="mt-6 border-t pt-4" x-init="if (Array.isArray(form.prices) && form.prices.length) {
                form.prices = form.prices.map((r, i) => withRowKey(r, i));
                // Optional: keep current order but normalize values once
                form.prices.forEach(r => {
                    r.price = normalizePrice(r.price);
                    r.max_day = normalizeDay(r.max_day, r);
                });
            } else {
                form.prices = [withRowKey({ price: null, max_day: 1 }, 0)];
            }">

              <div class="mb-2 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <h3 class="{{ $headingText }} text-base font-semibold">
                  {{ tenant_trans('lang.product_price_label') }}
                  {!! $req !!}（{{ tenant_trans('lang.multiple_rows') }}）</h3>
                <div class="flex flex-wrap items-center gap-2">
                  <x-back::button class="{{ $btnCls }} px-3 py-1.5" on-click="addPriceTier()"
                    type="button">{{ tenant_trans('edit.text_136') }}</x-back::button>
                  <x-back::button
                    class="{{ $panelBorder }} {{ $surfaceCard }} {{ $subtleText }} hover:{{ $bgSoft }} border border-gray-200 px-3 py-1.5"
                    on-click="sortPriceTiers()" type="button">{{ tenant_trans('edit.text_137') }}</x-back::button>
                </div>
              </div>

              <div class="{{ $panelBorder }} overflow-hidden rounded-lg border">
                <table class="min-w-full text-sm">
                  <thead class="{{ $bgSoft }}">
                    <tr class="{{ $panelBorder }} border-b">
                      <th class="{{ $subtleText }} w-44 px-3 py-2 text-left font-medium">料金種別</th>
                      <th class="{{ $subtleText }} px-3 py-2 text-left font-medium">
                        {{ tenant_trans('edit.text_138') }}</th>
                      <th class="{{ $subtleText }} w-32 px-3 py-2 text-left font-medium">
                        {{ tenant_trans('edit.text_139') }}</th>
                      <th class="{{ $subtleText }} px-3 py-2 text-right font-medium">
                        {{ tenant_trans('edit.text_140') }}
                      </th>
                    </tr>
                  </thead>
                  <tbody class="{{ $panelBorder }}">
                    <template x-if="!form.prices?.length">
                      <tr>
                        <td class="{{ $mutedText }} px-3 py-3" colspan="4">{{ tenant_trans('edit.text_141') }}
                        </td>
                      </tr>
                    </template>

                    <template :key="row.__key" x-for="(row, idx) in form.prices">
                      <tr class="{{ $surfaceCard }}">
                        <td class="w-44 px-3 py-2">
                          <select @change="onProductPriceTypeChange(row)"
                            class="{{ $panelBorder }} {{ $isDark ? 'bg-gray-800' : 'bg-white' }} {{ $headingText }} {{ $buttonRingColor }} focus:outline-hidden w-full rounded-md border border-gray-200 px-2 py-1.5 focus:ring-2"
                            x-model="row.price_type">
                            <option value="flat">一律料金</option>
                            <option value="monthly">月額料金</option>
                            <option value="daily">日額料金</option>
                            <option value="sale">販売商品</option>
                          </select>
                        </td>
                        <!-- 価格 -->
                        <td class="w-32 px-3 py-2">
                          <input :aria-describedby="`price-error-${idx}`"
                            @blur="row.price = normalizePrice(row.price)" @input="onPriceTierInput($event, row)"
                            @keydown.enter.prevent aria-label="{{ tenant_trans('edit.text_163') }}"
                            class="{{ $panelBorder }} {{ $isDark ? 'bg-gray-800' : 'bg-white' }} {{ $headingText }} {{ $buttonRingColor }} focus:outline-hidden w-full rounded-md border border-gray-200 px-2 py-1.5 focus:ring-2"
                            inputmode="decimal" placeholder="{{ tenant_trans('edit.text_164') }}" type="text"
                            x-model="row.price" />
                          <p :id="`price-error-${idx}`" class="mt-1 text-xs text-red-500"
                            x-text="row.errors?.price || formErrors[`prices.${idx}.price`]"></p>
                        </td>

                        <!-- レンタル期間 (max_day) -->
                        <td class="px-3 py-2">
                          <input :aria-describedby="`day-error-${idx}`" :disabled="row.price_type === 'sale'"
                            @blur="row.max_day = normalizeDay(row.max_day, row)"
                            @input="$event.target.value = $event.target.value.replace(/[^0-9]/g, ''); row.max_day = $event.target.value === '' ? null : Number($event.target.value)"
                            @keydown.enter.prevent aria-label="{{ tenant_trans('edit.period') }}"
                            class="{{ $panelBorder }} {{ $isDark ? 'bg-gray-800' : 'bg-white' }} {{ $headingText }} {{ $buttonRingColor }} focus:outline-hidden w-full rounded-md border border-gray-200 px-2 py-1.5 focus:ring-2"
                            inputmode="numeric" pattern="[0-9]*" placeholder="{{ tenant_trans('edit.text_166') }}"
                            type="text" x-model="row.max_day" />
                          <p :id="`day-error-${idx}`" class="mt-1 text-xs text-red-500"
                            x-text="row.errors?.max_day || formErrors[`prices.${idx}.max_day`]"></p>
                        </td>

                        <!-- 操作 -->
                        <!-- prettier-ignore-start -->
 <td class="px-3 py-2 text-right">
 <div class="inline-flex items-center gap-1">
 <x-back::button icon="fa-regular fa-copy" on-click="duplicatePriceTier(idx)" size="sm"
 tone="neutral" type="button" variant="ghost">
 </x-back::button>

 <x-back::button x-bind:disabled="idx === 0" class="disabled:opacity-40" icon="fa-solid fa-arrow-up"
 on-click="moveUp(idx)" size="sm" tone="brand" type="button" variant="solid">
 </x-back::button>

 <x-back::button x-bind:disabled="idx === form.prices.length - 1" class="disabled:opacity-40" icon="fa-solid fa-arrow-down"
 on-click="moveDown(idx)" size="sm" tone="brand" type="button" variant="solid">
 </x-back::button>

 <x-back::button x-bind:disabled='form.prices.length <= 1' class="disabled:opacity-40"
 icon="fa-regular fa-trash-can" on-click="removePriceTier(idx)" size="sm"
 tone="danger" type="button" variant="soft">
 </x-back::button>
 </div>
 </td>
 <!-- prettier-ignore-end -->
                      </tr>
                    </template>
                  </tbody>
                </table>
              </div>

              <p class="{{ $mutedText }} mt-2 text-xs">
                {{ tenant_trans('edit.text_142') }}<br>{{ tenant_trans('edit.text_143') }}<span
                  class="font-medium">{{ tenant_trans('edit.text_144') }}</span>{{ tenant_trans('edit.text_145') }}<br>{{ tenant_trans('edit.text_146') }}
              </p>
              <p class="mt-1 text-sm text-red-500" x-text="formErrors.prices_json"></p>
            </div>

            <div class="{{ $panelBorder }} border-t">
              <x-back::input :error="'formErrors.shipping_days'"
                @input="$event.target.value = $event.target.value.replace(/[^0-9]/g, ''); form.shipping_days = $event.target.value === '' ? '' : Number($event.target.value)"
                inputmode="numeric" label="{{ tenant_trans('edit.text_169') }}" pattern="[0-9]*" type="text"
                x-model="form.shipping_days" />

              <x-back::select :error="'formErrors.rental_lead_time'" label="{{ tenant_trans('lang.table_rental_lead_time') }}"
                x-model="form.rental_lead_time">
                <option value="">{{ tenant_trans('edit.please_select') }}</option>
                @foreach ($rentalLeadTimeRules ?? [] as $rule)
                  <option value="{{ $rule['name'] }}">{{ $rule['name'] }}</option>
                @endforeach
              </x-back::select>

              <x-back::input :error="'formErrors.lots'"
                @input="$event.target.value = $event.target.value.replace(/[^0-9]/g, ''); form.lots = $event.target.value === '' ? '' : Number($event.target.value)"
                inputmode="numeric" labelHtml="{{ tenant_trans('lang.lot_number') }} {!! $req !!}"
                pattern="[0-9]*" type="text" x-model="form.lots" />
              @if (App\Http\Facades\TenantContext::get(App\Enums\TenantContextKey::USE_INVENTORY_MANAGEMENT->value))
                <x-back::input :error="'formErrors.inventory'"
                  @input="$event.target.value = $event.target.value.replace(/[^0-9]/g, ''); form.inventory = $event.target.value === '' ? '' : Number($event.target.value)"
                  inputmode="numeric" labelHtml="{{ tenant_trans('lang.inventory_label') }} {!! $req !!}"
                  pattern="[0-9]*" type="text" x-model="form.inventory" />
                <x-back::input :error="'formErrors.safety_inventory'"
                  @input="$event.target.value = $event.target.value.replace(/[^0-9]/g, ''); form.safety_inventory = $event.target.value === '' ? '' : Number($event.target.value)"
                  inputmode="numeric"
                  labelHtml="{{ tenant_trans('lang.safety_inventory_label') }} {!! $req !!}"
                  pattern="[0-9]*" type="text" x-model="form.safety_inventory" />
              @endif
              {{-- Price Reservations --}}
              <div class="{{ $panelBorder }} mt-6 border-t pt-4">
                <div class="mb-2 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                  <h3 class="{{ $headingText }} text-base font-semibold">
                    {{ tenant_trans('lang.product_price_reservation_label') }}
                  </h3>
                  <x-back::button class="{{ $btnCls }} px-3 py-1.5" on-click="addPriceReservation()"
                    type="button">
                    {{ tenant_trans('lang.add_reservation') }}
                  </x-back::button>
                </div>

                <template x-if="!form.reservations?.length">
                  <p class="{{ $mutedText }} text-sm italic">{{ tenant_trans('edit.no_reservations') }}</p>
                </template>

                <div class="space-y-4">
                  <template :key="resIdx" x-for="(res, resIdx) in form.reservations">
                    <div class="{{ $panelBorder }} {{ $bgSoft }} rounded-lg border border-gray-200 p-4">
                      <div class="mb-3 flex items-center justify-between">
                        <div class="flex items-center gap-4">
                          <div class="w-48">
                            <x-back::input label="{{ tenant_trans('lang.apply_start_date') }}" type="date"
                              x-model="res.apply_start_date" />
                          </div>
                        </div>
                        <x-back::button @click="removePriceReservation(resIdx)" icon="fa-regular fa-trash-can"
                          size="sm" tone="danger" type="button" variant="soft">
                        </x-back::button>
                      </div>

                      <div class="{{ $panelBorder }} overflow-hidden rounded-lg border">
                        <table class="min-w-full text-sm">
                          <thead class="bg-white/50">
                            <tr class="{{ $panelBorder }} border-b">
                              <th class="{{ $subtleText }} px-3 py-2 text-left font-medium">
                                {{ tenant_trans('edit.text_138') }}</th>
                              <th class="{{ $subtleText }} px-3 py-2 text-left font-medium">
                                {{ tenant_trans('edit.text_139') }}</th>
                              <th class="px-3 py-2"></th>
                            </tr>
                          </thead>
                          <tbody class="bg-white/30">
                            <template :key="tierIdx" x-for="(tier, tierIdx) in res.tiers">
                              <tr>
                                <td class="px-3 py-2">
                                  <input @blur="tier.price = normalizePrice(tier.price)"
                                    @input="onPriceTierInput($event, tier)"
                                    class="{{ $panelBorder }} {{ $isDark ? 'bg-gray-800' : 'bg-white' }} w-full rounded-md border border-gray-200 px-2 py-1 focus:ring-2"
                                    inputmode="decimal" type="text" x-model="tier.price" />
                                </td>
                                <td class="px-3 py-2">
                                  <input @blur="tier.max_day = normalizeDay(tier.max_day)"
                                    @input="$event.target.value = $event.target.value.replace(/[^0-9]/g, ''); tier.max_day = $event.target.value === '' ? null : Number($event.target.value)"
                                    class="{{ $panelBorder }} {{ $isDark ? 'bg-gray-800' : 'bg-white' }} w-full rounded-md border border-gray-200 px-2 py-1 focus:ring-2"
                                    type="text" x-model="tier.max_day" />
                                </td>
                                <td class="px-3 py-2 text-right">
                                  <button @click="removeTierFromReservation(resIdx, tierIdx)"
                                    class="text-red-500 hover:text-red-700" type="button"
                                    x-show="res.tiers.length > 1">
                                    <i class="fa fa-times"></i>
                                  </button>
                                </td>
                              </tr>
                            </template>
                          </tbody>
                        </table>
                        <div class="bg-white/50 p-2">
                          <button @click="addTierToReservation(resIdx)"
                            class="text-xs text-blue-600 hover:text-blue-800" type="button">
                            <i class="fa fa-plus"></i> {{ tenant_trans('edit.text_136') }}
                          </button>
                        </div>
                      </div>
                    </div>
                  </template>
                </div>
              </div>

              <x-back::textarea :error="'formErrors.description'" label="{{ tenant_trans('edit.text_054') }}"
                x-model="form.description" />

              <x-back::select :error="'formErrors.product_status_id'"
                labelHtml="{{ tenant_trans('lang.product_status_label') }} {!! $req !!}"
                x-model="form.product_status_id">
                <option selected value="">{{ tenant_trans('edit.please_select') }}</option>
                <template :key="id" x-for="(label, id) in status">
                  <option :value="id" x-text="label"></option>
                </template>
              </x-back::select>

            </div>
            <!-- Upload Area (product_images: 任意) -->
            <div class="mt-4">
              <label
                class="{{ $subtleText }} block text-sm font-medium">{{ tenant_trans('edit.text_148') }}</label>
              <!-- Upload Area (product_images: 任意) -->
              <div
                :class="dragging ? '{{ $dropActive }}' : (dragging ? '{{ $dropActive }}' : '{{ $panelBorder }}')"
                @dragleave.prevent="dragging = false" @dragover.prevent="dragging = true"
                @drop.prevent="
 dragging = false;
 handleNewFiles({ target: { files: $event.dataTransfer.files, value: '' } });
 previewImageIndex = 0;
 $refs.productImagesInput.files = $event.dataTransfer.files;
 "
                aria-label="{{ tenant_trans('edit.text_170') }}"
                class="{{ $surfaceCard }} relative mt-1 w-full rounded-lg border-2 border-dashed border-gray-200 p-6 text-center transition-all"
                x-data="{ dragging: false }">
                <!-- Hidden file input for both modes -->
                <input @change="handleNewFiles($event)" accept=".jpg,.jpeg,.png" class="hidden" multiple
                  type="file" x-ref="productImagesInput" />

                <!-- Empty -->
                <template x-if="!uiImages.length">
                  <div class="flex flex-col items-center space-y-2">
                    <svg class="{{ $faintText }} h-8 w-8" fill="none" stroke-width="1.5"
                      stroke="currentColor" viewBox="0 0 24 24">
                      <path
                        d="M3 16.5V19a2.5 2.5 0 002.5 2.5h13a2.5 2.5 0 002.5-2.5v-2.5M16.5 10.5L12 6m0 0L7.5 10.5M12 6v13"
                        stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    <p class="{{ $subtleText }} text-sm">{{ tenant_trans('edit.text_149') }}<br><span
                        class="{{ $mutedText }} text-xs">{{ tenant_trans('edit.text_150') }}</span>
                    </p>
                    <label @click="$refs.productImagesInput.click()"
                      class="{{ $btnCls }} cursor-pointer rounded-sm px-4 py-2">
                      {{ tenant_trans('edit.text_151') }}
                    </label>
                    <p class="{{ $faintText }} mt-1 text-xs">{{ tenant_trans('edit.text_152') }}</p>
                  </div>
                </template>

                <!-- Thumbs grid -->
                <template x-if="uiImages.length">
                  <div class="grid grid-cols-4 gap-2 sm:grid-cols-6 lg:grid-cols-8">
                    <template :key="i" x-for="(img, i) in uiImages">
                      <div class="group relative">
                        <!-- Delete Button -->
                        <button @click.stop="removeUnifiedImage(i)"
                          class="{{ $isDark ? 'bg-gray-800' : 'bg-white' }} absolute bottom-0 right-0 z-10 hidden rounded-full p-0.5 shadow-sm hover:bg-red-100 group-hover:block"
                          title="{{ tenant_trans('edit.delete') }}" type="button">
                          <svg class="h-4 w-4 text-red-600" fill="none" stroke-width="2" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path d="M6 18L18 6M6 6l12 12" stroke-linecap="round" stroke-linejoin="round" />
                          </svg>
                        </button>

                        <!-- Move Left Button -->
                        <button @click.stop="moveUnifiedImage(i, -1)"
                          class="{{ $isDark ? 'bg-gray-800' : 'bg-white' }} absolute left-0 top-0 z-10 hidden rounded-full p-0.5 shadow-sm hover:bg-blue-100 group-hover:block"
                          title="{{ tenant_trans('lang.move_left') }}" type="button" x-show="i > 0">
                          <svg class="h-4 w-4 text-blue-600" fill="none" stroke-width="1.5" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path d="M15.75 19.5L8.25 12l7.5-7.5" stroke-linecap="round" stroke-linejoin="round" />
                          </svg>
                        </button>

                        <!-- Move Right Button -->
                        <button @click.stop="moveUnifiedImage(i, 1)"
                          class="{{ $isDark ? 'bg-gray-800' : 'bg-white' }} absolute left-6 top-0 z-10 hidden rounded-full p-0.5 shadow-sm hover:bg-blue-100 group-hover:block"
                          title="{{ tenant_trans('lang.move_right') }}" type="button"
                          x-show="i < uiImages.length - 1">
                          <svg class="h-4 w-4 text-blue-600" fill="none" stroke-width="1.5" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path d="M8.25 4.5l7.5 7.5-7.5 7.5" stroke-linecap="round" stroke-linejoin="round" />
                          </svg>
                        </button>

                        <img :src="img.path" alt=""
                          class="{{ $panelBorder }} h-14 w-14 rounded-sm border border-gray-200 object-cover sm:h-20 sm:w-20" />
                      </div>
                    </template>

                    <!-- Add More Button (as grid item) -->
                    <button @click="$refs.productImagesInput.click()"
                      class="{{ $panelBorder }} flex h-14 w-14 flex-col items-center justify-center rounded-sm border-2 border-dashed hover:bg-gray-100 sm:h-20 sm:w-20"
                      type="button">
                      <svg class="h-6 w-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path d="M12 4v16m8-8H4" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" />
                      </svg>
                      <span class="text-[10px] text-gray-500">{{ tenant_trans('lang.add') }}</span>
                    </button>
                  </div>
                </template>
              </div>
              <p class="mt-1 text-sm text-red-500"
                x-text="formErrors['product_images.*'] || formErrors.product_images">
              </p>
            </div>
            <div>
              <label
                class="{{ $subtleText }} block text-sm font-medium">{{ tenant_trans('edit.text_153') }}</label>
              <input @change="e => form.dl_file = e.target.files[0]" accept=".zip,.pdf,.xls,.xlsx,.xlsm,.xlsb"
                class="{{ $mutedText }}" type="file" x-ref="dlInput" />
              <p class="text-sm text-red-500" x-text="formErrors.dl_file"></p>
            </div>

            <div class="{{ $panelBorder }} border-t pt-4">
              {{-- Hierarchical Category Tree Select --}}
              <div class="mb-4" x-data="{
                  get filteredNodes() {
                      return this.visibleCategoryNodes;
                  }
              }">
                <label class="{{ $subtleText }} mb-1 block text-sm font-medium">
                  {{ tenant_trans('lang.product_category_label') }} {!! $req !!}
                </label>
                <div class="relative">
                  <button @click="formCategoryTreeOpen = !formCategoryTreeOpen"
                    class="{{ $surfaceCard }} {{ $panelBorder }} {{ $headingText }} {{ $focusRing }} shadow-xs focus:outline-hidden flex w-full items-center justify-between rounded-md border border-gray-200 px-3 py-2 text-left focus:ring-2"
                    type="button">
                    <span :class="selectedFormCategoryLabel ? '{{ $headingText }}' : '{{ $mutedText }}'"
                      x-text="selectedFormCategoryLabel || @js(tenant_trans('edit.please_select'))"></span>
                    <svg :class="{ 'rotate-180': formCategoryTreeOpen }"
                      class="h-4 w-4 transition-transform duration-200" fill="none" stroke-width="2"
                      stroke="currentColor" viewBox="0 0 24 24">
                      <path d="M19 9l-7 7-7-7" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                  </button>

                  {{-- Dropdown Tree --}}
                  <div @click.away="formCategoryTreeOpen = false"
                    class="{{ $surfaceCard }} {{ $panelBorder }} absolute left-0 z-[100] mt-1 max-h-64 w-full overflow-y-auto rounded-md border border-gray-200 shadow-xl"
                    x-cloak x-show="formCategoryTreeOpen" x-transition>
                    <div class="p-1">
                      <template :key="node.key" x-for="node in filteredNodes">
                        <div :style="`padding-left: ${node.level * 1}rem`"
                          class="hover:{{ $bgSoft }} flex items-center rounded-md px-2 py-1.5 transition-colors">
                          <button @click.stop="toggleCategoryNode(node)"
                            class="mr-1 flex h-6 w-6 items-center justify-center rounded-sm hover:bg-black/5"
                            type="button" x-show="node.hasChildren">
                            <svg :class="{ 'rotate-90': expandedCategoryKeys.has(String(node.key)) }"
                              class="h-3 w-3 text-gray-400 transition-transform" fill="currentColor"
                              viewBox="0 0 20 20">
                              <path d="M6 6l6 6-6 6V6z" />
                            </svg>
                          </button>
                          <div class="w-6" x-show="!node.hasChildren"></div>
                          <button @click="selectCategoryNode(node, true)"
                            class="{{ $subtleText }} flex-1 text-left text-sm" type="button">
                            <span
                              :class="form.category_id.includes(node.id) ? 'font-bold text-{{ $themeColor }}-600' : ''"
                              x-text="node.name"></span>
                          </button>
                        </div>
                      </template>
                    </div>
                  </div>
                </div>
              </div>
              <p class="{{ $danger['text']['500'] ?? 'text-red-500' }} mt-1 text-xs"
                x-text="formErrors.category_id">
              </p>
            </div>

            <x-back::select-multi :labelHtml="tenant_trans('lang.store_group_label') . ' ' . $req" error="formErrors.store_group_id" model="form.store_group_id"
              optionsVariable="store_groups" />
            <x-back::select-multi :labelHtml="(tenant_trans('lang.supplier_store_group_label') !== 'lang.supplier_store_group_label' ? tenant_trans('lang.supplier_store_group_label') : 'サプライヤーストアグループ') . ' '" error="formErrors.supplier_store_group"
              model="form.supplier_store_group" optionsVariable="supplier_store_groups" />
            <x-back::select-multi :labelHtml="tenant_trans('lang.dept_label') . ' ' . $req" error="formErrors.dept_id" model="form.dept_id"
              optionsVariable="depts" />

            {{-- Tenant-defined Fields (no dropdown, above 備考) --}}
            @if (in_array(true, $visible, true))
              <div class="space-y-2">
                @php
                  $translations = TenantContext::get(App\Enums\TenantContextKey::TRANSLATIONS->value);
                  $tenantFields =
                      is_array($translations) &&
                      ($translations['ja']['product'] ?? false) &&
                      is_array($translations['ja']['product'])
                          ? $translations['ja']['product']
                          : [];
                @endphp
                @for ($i = 1; $i <= count($tenantFields); $i++)
                  @php $field = "item_{$i}"; @endphp
                  @if (!empty($visible[$field]))
                    @php $label = $tenantFields[$field] ?? "item_{$i}"; @endphp
                    @if (!($field === 'item_1' && current_tenant() === \App\Enums\Tenant::FUJI->value))
                      <x-back::input :error="'formErrors.' . $field" :label="$label" :x-model="'form.' . $field" />
                    @endif
                  @endif
                @endfor
              </div>
            @endif

            {{-- 備考（任意） --}}
            <x-back::textarea :error="'formErrors.note'" label="{{ tenant_trans('edit.text_037') }}"
              placeholder="{{ tenant_trans('edit.text_172') }}" x-model="form.note" />
          </div>
        </div>
      </div>

      <div
        class="{{ $panelBorder }} {{ $modalFooterBg }} shrink-0 border-t px-3 py-3 backdrop-blur-sm sm:px-6 sm:py-4">
        <div class="flex flex-col gap-2 sm:flex-row sm:justify-end sm:space-x-2">
          <x-back::button :tone="'neutral'" class="{{ $focusRing }} focus:outline-hidden"
            on-click="activeModal = 'null';" type="button">{{ tenant_trans('edit.cancel') }}</x-back::button>
          <button class="{{ $btnCls }} rounded-sm px-4 py-2"
            type="submit">{{ tenant_trans('edit.update') }}</button>
        </div>
      </div>

      <!-- Modal-local Loading Overlay -->
      <div aria-live="polite"
        class="{{ $surfaceCard }} absolute inset-0 z-50 flex items-center justify-center opacity-70"
        x-show="loading || add_loading" x-transition.opacity>
        <div class="flex flex-col items-center space-y-2">
          <svg class="{{ $spinnerColor }} h-6 w-6 animate-spin" fill="none" stroke-width="2"
            stroke="currentColor" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" />
            <path class="opacity-75" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z" fill="currentColor" />
          </svg>
          <span class="{{ $subtleText }} text-sm"
            x-text="loadingMessage || '{{ tenant_trans('edit.text_155') }}'"></span>
        </div>
      </div>

    </form>
  </div>
</template>
