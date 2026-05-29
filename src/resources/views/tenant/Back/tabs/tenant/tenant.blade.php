<div data-tab="tenant" x-cloak x-show="currentTab === 'tenant'">
  <div
    class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs space-y-8 rounded-xl border border-gray-200 p-6">
    <header class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
      {{-- Left: icon + title + description --}}
      <div class="flex items-start gap-3">
        <div class="grid h-10 w-10 place-items-center rounded-xl bg-indigo-50 text-indigo-600">
          <i>
            <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
              <path
                d="M10 2a6 6 0 016 6v2h1a1 1 0 110 2h-1v3a3 3 0 11-6 0v-3H9v3a3 3 0 11-6 0v-3H2a1 1 0 110-2h1V8a6 6 0 016-6z" />
            </svg>
          </i>
        </div>
        <div>
          <h2 class="text-xl font-semibold text-gray-900">
            {{ tenant_trans('lang.tenant_info') }}
          </h2>
          <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-1 text-sm">
            {{ tenant_trans('tab_tenant.text_001') }}
          </p>
        </div>
      </div>

      {{-- Right: cache clear button --}}
      <div class="flex items-center gap-2">
        <x-back::button :ghost="true" icon="fas fa-broom"
          x-on:click="clearCache">{{ tenant_trans('tab_tenant.text_002') }}</x-back::button>
      </div>
    </header>

    <form @submit.prevent="saveTenant()" class="grid grid-cols-1 gap-6 md:grid-cols-2">
      <!-- ID（編集不可） -->
      <div>
        <label class="mb-1 block text-sm font-medium text-gray-700">{{ tenant_trans('lang.field_id') }}</label>
        <x-back::input class="cursor-not-allowed bg-gray-100 text-gray-500" disabled type="text"
          x-model="tenant.id" />
      </div>

      <!-- テナントキー（編集不可） -->
      <div>
        <label
          class="mb-1 block text-sm font-medium text-gray-700">{{ tenant_trans('lang.field_tenant_unique_key') }}</label>
        <!-- NOTE: バインド名 tenent_unique_key はそのまま維持 -->
        <x-back::input class="cursor-not-allowed bg-gray-100 text-gray-500" disabled type="text"
          x-model="tenant.tenent_unique_key" />
      </div>

      <!-- クライアント名 -->
      <div>
        <label class="mb-1 block text-sm font-medium text-gray-700">{{ tenant_trans('lang.field_client_name') }}</label>
        <x-back::input autocomplete="organization" type="text" x-model="tenant.client_name" />
      </div>

      <!-- アカウント名 -->
      <div>
        <label
          class="mb-1 block text-sm font-medium text-gray-700">{{ tenant_trans('lang.field_account_name') }}</label>
        <x-back::input autocomplete="username" type="text" x-model="tenant.account_name" />
      </div>

      <!-- ドメイン（編集不可） -->
      <div>
        <label class="mb-1 block text-sm font-medium text-gray-700">{{ tenant_trans('lang.field_domain') }}</label>
        <x-back::input class="cursor-not-allowed bg-gray-100 text-gray-500" disabled type="text"
          x-model="tenant.domain" />
      </div>

      <!-- データベース（編集不可） -->
      <div>
        <label class="mb-1 block text-sm font-medium text-gray-700">{{ tenant_trans('lang.field_database') }}</label>
        <x-back::input class="cursor-not-allowed bg-gray-100 text-gray-500" disabled type="text"
          x-model="tenant.database" />
      </div>

      <!-- カナ -->
      <div>
        <label class="mb-1 block text-sm font-medium text-gray-700">{{ tenant_trans('lang.field_kana') }}</label>
        <x-back::input inputmode="kana" type="text" x-model="tenant.kana" />
      </div>

      <!-- ジャンル -->
      <div>
        <label class="mb-1 block text-sm font-medium text-gray-700">{{ tenant_trans('lang.field_genre') }}</label>
        <x-back::input type="text" x-model="tenant.genre" />
      </div>

      <!-- 担当者 -->
      <div>
        <label
          class="mb-1 block text-sm font-medium text-gray-700">{{ tenant_trans('lang.field_person_in_charge') }}</label>
        <x-back::input autocomplete="name" type="text" x-model="tenant.person_in_charge" />
      </div>

      <!-- 電話番号 -->
      <div>
        <label class="mb-1 block text-sm font-medium text-gray-700">{{ tenant_trans('lang.field_tel') }}</label>
        <x-back::input autocomplete="tel" inputmode="tel" type="tel" x-model="tenant.tel" />
      </div>

      <!-- 住所 -->
      <div>
        <label class="mb-1 block text-sm font-medium text-gray-700">{{ tenant_trans('lang.field_address') }}</label>
        <x-back::input autocomplete="street-address" type="text" x-model="tenant.address" />
      </div>

      <!-- 郵便番号 -->
      <div>
        <label class="mb-1 block text-sm font-medium text-gray-700">{{ tenant_trans('lang.field_post_code') }}</label>
        <x-back::input autocomplete="postal-code" class="font-mono" inputmode="numeric" type="text"
          x-model="tenant.post_code" />
      </div>

      <!-- FAX番号 -->
      <div>
        <label class="mb-1 block text-sm font-medium text-gray-700">{{ tenant_trans('lang.field_fax_number') }}</label>
        <x-back::input inputmode="tel" type="text" x-model="tenant.fax_number" />
      </div>

      <!-- 一ページで何個表示 -->
      <div>
        <label class="mb-1 block text-sm font-medium text-gray-700">{{ tenant_trans('lang.field_how_many') }}</label>
        <x-back::input class="font-mono" max="100" min="1" type="number"
          x-model.number="tenant.per_page" />
        <p class="{{ $neutral['textMuted'] ?? 'text-gray-500' }} mt-1 text-xs">
          {{ tenant_trans('tab_tenant.text_003') }}
        </p>
      </div>

      <!-- E-メール -->
      <div>
        <label class="mb-1 block text-sm font-medium text-gray-700">{{ tenant_trans('lang.field_e_mail') }}</label>
        <x-back::input autocomplete="email" type="email" x-model="tenant.e_mail" />
      </div>

      <!-- ホームページ -->
      <div>
        <label class="mb-1 block text-sm font-medium text-gray-700">{{ tenant_trans('lang.field_homepage') }}</label>
        <x-back::input autocomplete="url" inputmode="url" placeholder="https://" type="url"
          x-model="tenant.homepage" />
      </div>

      <!-- ロゴプレビュー -->
      <div class="space-y-2 md:col-span-2">
        <label class="mb-1 block text-sm font-medium text-gray-700">{{ tenant_trans('lang.field_logo') }}</label>
        <div class="flex items-center gap-4">
          <img :src="previewUrl" alt="{{ tenant_trans('lang.field_logo') }}"
            class="h-16 w-16 rounded-sm border border-gray-200 object-contain">
          <input @change="onLogoChange" accept="image/*"
            class="{{ $neutral['text'] ?? 'text-gray-700' }} block w-full text-sm file:mr-3 file:rounded-md file:border-0 file:bg-gray-100 file:px-3 file:py-2 file:text-sm file:font-medium hover:file:bg-gray-200"
            type="file">
        </div>
        <p class="{{ $neutral['textMuted'] ?? 'text-gray-500' }} text-xs">{{ tenant_trans('tab_tenant.text_004') }}
        </p>
      </div>

      <!-- サポートメール -->
      <div>
        <label
          class="mb-1 block text-sm font-medium text-gray-700">{{ tenant_trans('lang.field_support_mail') }}</label>
        <x-back::input autocomplete="email" type="email" x-model="tenant.support_mail" />
      </div>

      <!-- 備考 -->
      <div class="md:col-span-2">
        <label class="mb-1 block text-sm font-medium text-gray-700">{{ tenant_trans('lang.field_note') }}</label>
        <x-back::textarea rows="3" x-model="tenant.note" />
      </div>

      {{-- 保存ボタン（tenant color） --}}
      <div class="flex justify-end md:col-span-2">
        <x-back::button :color="true" icon="fas fa-save" loadingText="{{ tenant_trans('tab_tenant.text_020') }}"
          type="submit">
          {{ tenant_trans('lang.save') }}
        </x-back::button>
      </div>
    </form>
    {{-- CARD: Basic Auth（状態・トグル・開閉・固定アクションバー付き） --}}
    <section
      class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs mt-8 overflow-hidden rounded-xl border">

      {{-- Header --}}
      <div class="flex items-center justify-between gap-4 border-b px-6 py-4">
        <div class="flex items-center gap-3">
          <div class="grid h-9 w-9 place-items-center rounded-lg bg-emerald-50 text-emerald-600">
            <i class="fas fa-lock"></i>
          </div>
          <div>
            <h3 class="text-base font-semibold text-gray-900">{{ tenant_trans('tab_tenant.text_005') }}</h3>
            <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} text-xs">
              {{ tenant_trans('tab_tenant.text_006') }}<strong>{{ tenant_trans('tab_tenant.text_007') }}</strong>{{ tenant_trans('tab_tenant.text_008') }}
            </p>
          </div>
        </div>

        <div class="flex items-center gap-3">
          {{-- 状態チップ --}}

          <x-back::chip :active="'form.basic_auth_enabled'" :btnGhost="$btnGhost" :btn="$btn" :chipSoft="$chipSoft" tone="brand"
            variant="solid" />

          {{-- ON/OFFトグル --}}

          <x-back::toggle :btnGhost="$btnGhost" :btn="$btn" :chipSoft="$chipSoft" :neutral="$neutral"
            model="form.basic_auth_enabled" name="basic_auth_enabled" onChange="toggleBasicAuth()" tone="brand"
            variant="solid" />
        </div>
      </div>

      {{-- Body（有効時のみ開く／ふわっと表示） --}}
      <div x-show="form.basic_auth_enabled" x-transition.duration.200ms x-transition.opacity>
        <div class="grid grid-cols-1 gap-6 p-6 md:grid-cols-2">
          {{-- Username --}}
          <div>
            <label
              class="mb-1 block text-sm font-medium text-gray-800">{{ tenant_trans('tab_tenant.text_009') }}</label>
            <x-back::input @input="ui.basic_auth_dirty = true" autocomplete="off"
              class="{{ $focusRing200 }} {{ $focusBorder500 }} {{ $neutral['border'] ?? 'border-gray-300' }}"
              placeholder="{{ tenant_trans('tab_tenant.text_036') }}" readonly
              x-model.trim="form.basic_auth_username" />
            <p class="{{ $neutral['textMuted'] ?? 'text-gray-500' }} mt-1 text-xs">
              {{ tenant_trans('tab_tenant.text_010') }}</p>
            <template x-if="formErrors.basic_auth_username">
              <p class="text-xs text-red-600" x-text="formErrors.basic_auth_username"></p>
            </template>
          </div>

          {{-- Password（入力欄。保存後は都度クリア） --}}
          <div>
            <label class="mb-1 block text-sm font-medium text-gray-800">{{ tenant_trans('tab_tenant.password') }}<span
                class="ml-1 rounded-sm bg-gray-100 px-1.5 py-0.5 text-[10px] text-gray-600">{{ tenant_trans('tab_tenant.text_012') }}</span>
            </label>
            <div class="relative">
              {{-- Bladeコンポ属性は Alpine の `:` ではなく x-bind を使う --}}
              <x-back::input @input="ui.basic_auth_dirty = true" autocomplete="new-password"
                class="{{ $focusRing200 }} {{ $focusBorder500 }} {{ $neutral['border'] ?? 'border-gray-300' }} pr-10"
                placeholder="{{ tenant_trans('tab_tenant.text_037') }}"
                x-bind:type="ui.basic_auth_show ? 'text' : 'password'" x-model="form.basic_auth_password" />
              <button @click="ui.basic_auth_show = !ui.basic_auth_show"
                class="absolute right-2 top-1/2 -translate-y-1/2 text-gray-500 hover:text-gray-700" type="button">
                <i :class="ui.basic_auth_show ? 'fas fa-eye-slash' : 'fas fa-eye'"></i>
              </button>
            </div>

            {{-- 強度ゲージ --}}
            <div class="mt-2 h-1.5 w-full overflow-hidden rounded-sm bg-gray-100">
              <div :class="ui.basic_auth_strengthClass" :style="`width:${ui.basic_auth_strength}%`"
                class="h-full transition-all"></div>
            </div>
            <p :class="ui.basic_auth_strengthTextClass" class="mt-1 text-xs" x-text="ui.basic_auth_strengthLabel"></p>

            <div class="mt-2 flex flex-wrap gap-2">
              <x-back::button :ghost="true" @click="generateStrongPassword()"
                icon="fas fa-wand-magic-sparkles">{{ tenant_trans('tab_tenant.text_013') }}</x-back::button>
              <x-back::button :ghost="true" @click="copyToClipboard(form.basic_auth_password)"
                icon="far fa-copy">{{ tenant_trans('tab_tenant.text_014') }}</x-back::button>
            </div>
            <template x-if="formErrors.basic_auth_password">
              <p class="text-xs text-red-600" x-text="formErrors.basic_auth_password"></p>
            </template>
          </div>
        </div>

        {{-- Sticky action bar（カード下辺に吸着） --}}
        <div class="sticky bottom-0 z-10 border-t bg-white/80 px-6 py-3 backdrop-blur-sm">
          <div class="flex items-center justify-between">
            <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} text-xs">
              <span class="mr-2" x-show="ui.basic_auth_lastSavedAt">{{ tenant_trans('tab_tenant.text_015') }}<span
                  x-text="ui.basic_auth_lastSavedAt"></span>
              </span>
              <span class="text-emerald-700"
                x-show="!ui.basic_auth_dirty">{{ tenant_trans('tab_tenant.text_016') }}</span>
              <span class="text-amber-700"
                x-show="ui.basic_auth_dirty">{{ tenant_trans('tab_tenant.text_017') }}</span>
            </p>
            <div class="flex items-center gap-2">
              <x-back::button :ghost="true" @click="resetBasicAuthForm()" icon="fas fa-rotate-left"
                x-show="ui.basic_auth_dirty">{{ tenant_trans('tab_tenant.text_018') }}</x-back::button>
              <x-back::button :color="true" @click="saveBasicAuth()" icon="fas fa-save"
                x-bind:disabled="basicAuthSaving || !ui.basic_auth_dirty">
                <span x-show="!basicAuthSaving">{{ tenant_trans('tab_tenant.update') }}</span>
                <span x-cloak x-show="basicAuthSaving">{{ tenant_trans('tab_tenant.text_020') }}</span>
              </x-back::button>
            </div>
          </div>
        </div>
      </div>
    </section>

    {{-- CARD: Dashboard Cut Off Day --}}
    <section
      class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs mt-8 overflow-hidden rounded-xl border">

      {{-- Header --}}
      <div class="flex items-center justify-between gap-4 border-b px-6 py-4">
        <div class="flex items-center gap-3">
          <div class="grid h-9 w-9 place-items-center rounded-lg bg-indigo-50 text-indigo-600">
            <i class="fas fa-calendar-alt"></i>
          </div>
          <div>
            <h3 class="text-base font-semibold text-gray-900">{{ tenant_trans('tab_tenant.text_021') }}</h3>
            <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} text-xs">
              {{ tenant_trans('tab_tenant.text_022') }}
            </p>
          </div>
        </div>

        <div class="flex items-center gap-3">
          <x-back::input class="w-24 text-center font-mono" max="27" min="1" type="number"
            x-model.number="tenant.dashboard_cut_off_day" />
        </div>
      </div>

      {{-- Footer (Actions) --}}
      <div class="border-t bg-white/80 px-6 py-3">
        <div class="flex items-center justify-end">
          <x-back::button :color="true" data-tenant-save icon="fas fa-save">
            {{ tenant_trans('lang.save') }}
          </x-back::button>
        </div>
      </div>
    </section>

    {{-- CARD: Notifications --}}
    <section
      class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs mt-8 overflow-hidden rounded-xl border">

      {{-- Header --}}
      <div class="flex items-center justify-between gap-4 border-b px-6 py-4">
        <div class="flex items-center gap-3">
          <div class="grid h-9 w-9 place-items-center rounded-lg bg-amber-50 text-amber-600">
            <i class="fas fa-bell"></i>
          </div>
          <div>
            <h3 class="text-base font-semibold text-gray-900">{{ tenant_trans('tab_tenant.text_023') }}</h3>
            <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} text-xs">
              {{ tenant_trans('tab_tenant.text_024') }}
            </p>
          </div>
        </div>

        <div class="flex items-center gap-3">
          {{-- 状態チップ --}}
          <x-back::chip :active="'form.notification_enabled'" :btnGhost="$btnGhost" :btn="$btn" :chipSoft="$chipSoft" tone="brand"
            variant="solid" />

          {{-- ON/OFFトグル --}}
          <x-back::toggle :btnGhost="$btnGhost" :btn="$btn" :chipSoft="$chipSoft" :neutral="$neutral"
            model="form.notification_enabled" name="notification_enabled" onChange="onToggleNotification()"
            tone="brand" variant="solid" />
        </div>
      </div>
    </section>

    <!-- Email Notification Section -->
    <section
      class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs mt-6 overflow-hidden rounded-xl border">
      <!-- Header -->
      <div class="flex items-center justify-between gap-4 border-b px-6 py-4">
        <div class="flex items-center gap-3">
          <div class="grid h-9 w-9 place-items-center rounded-lg bg-sky-50 text-sky-600">
            <i class="fas fa-envelope"></i>
          </div>
          <div>
            <h3 class="text-base font-semibold text-gray-900">{{ tenant_trans('tab_tenant.text_025') }}</h3>
            <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} text-xs">
              {{ tenant_trans('tab_tenant.text_026') }}
            </p>
          </div>
        </div>

        <div class="flex items-center gap-3">
          <!-- 状態チップ -->

          <x-back::chip :active="'form.email_enabled'" :btnGhost="$btnGhost" :btn="$btn" :chipSoft="$chipSoft" tone="brand"
            variant="solid" />

          <x-back::toggle :btnGhost="$btnGhost" :btn="$btn" :chipSoft="$chipSoft" :neutral="$neutral"
            model="form.email_enabled" name="email_enabled" onChange="onToggleEmail()" tone="brand"
            variant="solid" />
        </div>
      </div>
    </section>

    {{-- CARD: Zoom Config（Webhook URL & Secret Key / ON-OFF） --}}
    <section
      class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs mt-8 overflow-hidden rounded-xl border">

      {{-- Header --}}
      <div class="flex items-center justify-between gap-4 border-b px-6 py-4">
        <div class="flex items-center gap-3">
          <div class="grid h-9 w-9 place-items-center rounded-lg bg-sky-50 text-sky-600">
            <i class="fas fa-video"></i>
          </div>
          <div>
            <h3 class="text-base font-semibold text-gray-900">{{ tenant_trans('tab_tenant.text_027') }}</h3>
            <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} text-xs">
              {{ tenant_trans('tab_tenant.text_028') }}
            </p>
          </div>
        </div>

        <div class="flex items-center gap-3">
          {{-- 状態チップ --}}

          <x-back::chip :active="'form.zoom_enabled'" :btnGhost="$btnGhost" :btn="$btn" :chipSoft="$chipSoft" tone="brand"
            variant="solid" />

          {{-- ON/OFFトグル --}}
          <x-back::toggle :btnGhost="$btnGhost" :btn="$btn" :chipSoft="$chipSoft" :neutral="$neutral"
            model="form.zoom_enabled" name="zoom_enabled" onChange="onToggleZoomImmediate()" tone="brand"
            variant="solid" />
        </div>
      </div>
    </section>

    {{-- CARD: Microsoft Teams (Power Automate) Webhook --}}
    <section
      class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs mt-8 overflow-hidden rounded-xl border">

      {{-- Header --}}
      <div class="flex items-center justify-between gap-4 border-b px-6 py-4">
        <div class="flex items-center gap-3">
          <div class="grid h-9 w-9 place-items-center rounded-lg bg-indigo-50 text-indigo-600">
            <i class="fas fa-users"></i>
          </div>
          <div>
            <h3 class="text-base font-semibold text-gray-900">{{ tenant_trans('tab_tenant.text_029') }}</h3>
            <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} text-xs">
              {{ tenant_trans('tab_tenant.text_030') }}<strong>{{ tenant_trans('tab_tenant.text_031') }}</strong>{{ tenant_trans('tab_tenant.text_032') }}
            </p>
          </div>
        </div>

        <div class="flex items-center gap-3">
          {{-- 状態チップ --}}
          <x-back::chip :active="'form.teams_enabled'" :btnGhost="$btnGhost" :btn="$btn" :chipSoft="$chipSoft" tone="brand"
            variant="solid" />
          {{-- ON/OFFトグル --}}
          <x-back::toggle :btnGhost="$btnGhost" :btn="$btn" :chipSoft="$chipSoft" :neutral="$neutral"
            model="form.teams_enabled" name="teams_enabled" onChange="onToggleTeamsImmediate()" tone="brand"
            variant="solid" />
        </div>
      </div>

      {{-- Body（有効時のみ表示） --}}
      <div x-show="form.teams_enabled" x-transition.duration.200ms x-transition.opacity>
        <div class="grid grid-cols-1 gap-6 p-6 md:grid-cols-2">
          {{-- Webhook URL --}}
          <div class="md:col-span-2">
            <label
              class="mb-1 block text-sm font-medium text-gray-800">{{ tenant_trans('tab_tenant.text_033') }}</label>
            <x-back::input autocomplete="url"
              class="{{ $focusRing200 }} {{ $focusBorder500 }} {{ $neutral['border'] ?? 'border-gray-300' }}"
              inputmode="url" placeholder="https://.../powerautomate/automations/.../triggers/manual/paths/invoke?..."
              type="url" x-model.trim="form.teams_webhook_url" />
            <template x-if="formErrors.teams_webhook_url">
              <p class="mt-1 text-xs text-red-600" x-text="formErrors.teams_webhook_url"></p>
            </template>
          </div>
        </div>

        {{-- Actions（Confirmのみ） --}}
        <div class="border-t bg-white/80 px-6 py-3">
          <div class="flex items-center justify-end gap-2">
            <x-back::button :ghost="true" @click="resetTeamsForm()"
              icon="fas fa-rotate-left">{{ tenant_trans('tab_tenant.text_034') }}</x-back::button>
            <x-back::button :color="true" @click="saveTeamsConfig()"
              icon="fas fa-check">{{ tenant_trans('tab_tenant.save') }}</x-back::button>
          </div>
        </div>
      </div>
    </section>
    {{-- CARD: Inventory Management (Toggle) --}}
    <section
      class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs mt-8 overflow-hidden rounded-xl border">
      {{-- Header --}}
      <div class="flex items-center justify-between gap-4 border-b px-6 py-4">
        <div class="flex items-center gap-3">
          <div class="grid h-9 w-9 place-items-center rounded-lg bg-orange-50 text-orange-600">
            <i class="fas fa-boxes"></i>
          </div>
          <div>
            <h3 class="text-base font-semibold text-gray-900">{{ tenant_trans('tab_tenant.text_035') }}</h3>
            <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} text-xs">
              {{ tenant_trans('tab_tenant.text_038') }}
            </p>
          </div>
        </div>

        <div class="flex items-center gap-3">
          {{-- 状態チップ --}}
          <x-back::chip :active="'form.use_inventory_management'" :btnGhost="$btnGhost" :btn="$btn" :chipSoft="$chipSoft" tone="brand"
            variant="solid" />
          {{-- ON/OFFトグル --}}
          <x-back::toggle :btnGhost="$btnGhost" :btn="$btn" :chipSoft="$chipSoft" :neutral="$neutral"
            model="form.use_inventory_management" name="use_inventory_management"
            onChange="onToggleInventoryImmediate()" tone="brand" variant="solid" />
        </div>
      </div>
    </section>
  </div>

</div>
