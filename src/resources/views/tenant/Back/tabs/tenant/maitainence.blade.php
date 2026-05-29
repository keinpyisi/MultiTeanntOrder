{{-- Maintenance Mode Settings - Enhanced UI --}}
<div data-tab="maintenance_mode" x-cloak x-show="currentTab === 'maintenance_mode'">
  <div
    class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs space-y-6 rounded-xl border border-gray-200 p-6">

    {{-- Header --}}
    <header class="mb-6 flex items-center justify-between border-b pb-4">
      <div class="flex items-center gap-3">
        <div
          class="grid h-12 w-12 place-items-center rounded-xl bg-gradient-to-br from-indigo-500 to-purple-600 text-white shadow-lg">
          <svg class="h-6 w-6" fill="none" stroke-width="2" stroke="currentColor" viewBox="0 0 24 24">
            <path
              d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.066 2.573c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.573 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"
              stroke-linecap="round" stroke-linejoin="round" />
            <path d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" stroke-linecap="round" stroke-linejoin="round" />
          </svg>
        </div>
        <div>
          <h2 class="text-xl font-semibold text-gray-900">{{ tenant_trans('maitainence.text_001') }}</h2>
          <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-1 text-sm">
            {{ tenant_trans('maitainence.text_002') }}
          </p>
        </div>
      </div>

      {{-- Current Status Badge --}}
      <div x-data="{ status: form.maintenance || 'off' }" x-init="$watch('form.maintenance', val => status = val)">
        <div
          :class="{
              'border-green-200 bg-green-50': status === 'off',
              'border-yellow-200 bg-yellow-50': status === 'scheduled',
              'border-red-200 bg-red-50': status === 'on'
          }"
          class="flex items-center gap-2 rounded-lg border border-gray-200 px-4 py-2">
          <div
            :class="{
                'bg-green-500': status === 'off',
                'bg-yellow-500 animate-pulse': status === 'scheduled',
                'bg-red-500 animate-pulse': status === 'on'
            }"
            class="h-2 w-2 rounded-full"></div>
          <span
            :class="{
                'text-green-700': status === 'off',
                'text-yellow-700': status === 'scheduled',
                'text-red-700': status === 'on'
            }"
            class="text-sm font-medium"
            x-text="status === 'off' ? 'Running' : (status === 'scheduled' ? 'Scheduled' : 'Maintenance')"></span>
        </div>
      </div>
    </header>

    {{-- Global Warning --}}
    <div class="rounded-lg border-l-4 border-red-400 bg-red-50 p-4">
      <div class="flex items-start gap-3">
        <svg class="mt-0.5 h-5 w-5 shrink-0 text-red-600" fill="currentColor" viewBox="0 0 20 20">
          <path clip-rule="evenodd"
            d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z"
            fill-rule="evenodd" />
        </svg>
        <p class="text-sm font-medium text-red-700">{{ tenant_trans('maitainence.text_004') }}</p>
      </div>
    </div>

    <form @submit.prevent="submitMaintenanceForm" enctype="multipart/form-data" id="maintenance-form" method="POST">

      {{-- Maintenance Mode Selection --}}
      <section
        class="{{ $neutral['softBorder'] ?? 'border-gray-100' }} {{ $surface['panel'] ?? 'bg-white' }} rounded-xl border border-gray-200 p-6">
        <h3 class="mb-4 text-lg font-semibold text-gray-900">メンテナンスモード</h3>

        <div class="space-y-3">
          {{-- OFF Option --}}
          <label
            :class="form.maintenance === 'off' ? 'border-green-500 bg-green-50 ring-2 ring-green-200' : 'border-gray-200'"
            class="flex cursor-pointer items-center gap-4 rounded-lg border-2 p-4 transition-all hover:border-green-200 hover:bg-green-50">
            <input class="text-green-600 focus:ring-green-500" name="maintenance" type="radio" value="off"
              x-model="form.maintenance">
            <div class="flex-1">
              <div class="flex items-center gap-2">
                <span class="text-2xl">○</span>
                <span class="font-semibold text-gray-900">OFF (通常運用)</span>
              </div>
              <p class="ml-8 mt-1 text-sm text-gray-600">サイトは正常に稼働しています</p>
            </div>
          </label>

          {{-- SCHEDULED Option --}}
          <label
            :class="form.maintenance === 'scheduled' ? 'border-yellow-500 bg-yellow-50 ring-2 ring-yellow-200' :
                'border-gray-200'"
            class="flex cursor-pointer items-center gap-4 rounded-lg border-2 p-4 transition-all hover:border-yellow-200 hover:bg-yellow-50">
            <input class="text-yellow-600 focus:ring-yellow-500" name="maintenance" type="radio" value="scheduled"
              x-model="form.maintenance">
            <div class="flex-1">
              <div class="flex items-center gap-2">
                <span class="text-2xl">🕐</span>
                <span class="font-semibold text-gray-900">SCHEDULED (期間指定)</span>
              </div>
              <p class="ml-8 mt-1 text-sm text-gray-600">指定した期間のみメンテナンスモードになります</p>
            </div>
          </label>

          {{-- ON Option --}}
          <label
            :class="form.maintenance === 'on' ? 'border-red-500 bg-red-50 ring-2 ring-red-200' : 'border-gray-200'"
            class="flex cursor-pointer items-center gap-4 rounded-lg border-2 p-4 transition-all hover:border-red-200 hover:bg-red-50">
            <input class="text-red-600 focus:ring-red-500" name="maintenance" type="radio" value="on"
              x-model="form.maintenance">
            <div class="flex-1">
              <div class="flex items-center gap-2">
                <span class="text-2xl">🔴</span>
                <span class="font-semibold text-gray-900">ON (即座にメンテナンス)</span>
              </div>
              <p class="ml-8 mt-1 text-sm text-gray-600">すぐにメンテナンスモードになります</p>
            </div>
          </label>
        </div>

        {{-- Scheduled Maintenance Period --}}
        <div class="mt-6 rounded-lg border border-yellow-200 bg-yellow-50 p-4" x-show="form.maintenance === 'scheduled'"
          x-transition>
          <label class="mb-2 block text-sm font-medium text-gray-900">メンテナンス期間</label>
          <input
            class="shadow-xs w-full cursor-pointer rounded-lg border-gray-300 bg-white px-4 py-2.5 text-sm focus:border-yellow-500 focus:ring-2 focus:ring-yellow-200"
            placeholder="期間を選択してください..." readonly type="text" x-ref="maintenanceTermInput" />
          <p class="mt-2 text-xs text-yellow-700">
            <span class="font-medium">期間:</span>
            <span
              x-text="form.maintenance_term_start && form.maintenance_term_end 
 ? form.maintenance_term_start + ' ～ ' + form.maintenance_term_end 
 : '未設定'"></span>
          </p>
        </div>
      </section>

      {{-- Target Sites --}}
      <section
        class="{{ $neutral['softBorder'] ?? 'border-gray-100' }} {{ $surface['panel'] ?? 'bg-white' }} rounded-xl border border-gray-200 p-6">
        <h3 class="mb-4 text-lg font-semibold text-gray-900">{{ tenant_trans('maitainence.text_006') }}</h3>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
          {{-- Frontend Site --}}
          <label :class="form.front_site ? 'border-indigo-500 bg-indigo-50' : ''"
            class="flex cursor-pointer items-center justify-between rounded-lg border border-gray-200 p-4 transition-all hover:bg-gray-50">
            <div class="flex items-center gap-3">
              <span class="text-2xl">🌐</span>
              <div>
                <div class="font-medium text-gray-900">{{ tenant_trans('maitainence.text_007') }}</div>
                <div class="text-xs text-gray-500">一般ユーザー向けサイト</div>
              </div>
            </div>
            <input class="h-5 w-5 rounded-sm border-gray-300 text-indigo-600 focus:ring-2 focus:ring-indigo-500"
              type="checkbox" x-model="form.front_site">
          </label>

          {{-- Backend Site --}}
          <label :class="form.back_site ? 'border-indigo-500 bg-indigo-50' : ''"
            class="flex cursor-pointer items-center justify-between rounded-lg border border-gray-200 p-4 transition-all hover:bg-gray-50">
            <div class="flex items-center gap-3">
              <span class="text-2xl">⚙️</span>
              <div>
                <div class="font-medium text-gray-900">{{ tenant_trans('maitainence.text_008') }}</div>
                <div class="text-xs text-gray-500">管理者向けサイト</div>
              </div>
            </div>
            <input class="h-5 w-5 rounded-sm border-gray-300 text-indigo-600 focus:ring-2 focus:ring-indigo-500"
              type="checkbox" x-model="form.back_site">
          </label>
        </div>
      </section>

      {{-- Messages --}}
      <section class="space-y-4">
        {{-- Frontend Message --}}
        <div
          class="{{ $neutral['softBorder'] ?? 'border-gray-100' }} {{ $surface['panel'] ?? 'bg-white' }} rounded-xl border border-gray-200 p-6">
          <label class="mb-2 block text-sm font-medium text-gray-900">
            {{ tenant_trans('maitainence.text_009') }}
          </label>
          <x-back::textarea placeholder="例: ただいまメンテナンス中です。&#10;期間: {start|Y/m/d (w) H:i} ～ {end|Y/m/d (w) H:i}"
            rows="5" x-model="form.front_main_message" />
          <div class="mt-2 flex items-center justify-between">
            <p class="text-xs text-gray-500">
              プレースホルダー: <code class="rounded-sm bg-gray-100 px-1">{start|Y/m/d (w) H:i}</code>
              <code class="rounded-sm bg-gray-100 px-1">{end|Y/m/d (w) H:i}</code>
            </p>
            <p :class="(form.front_main_message || '').length > 900 ? 'text-red-600 font-semibold' : 'text-gray-400'"
              class="text-xs">
              <span x-text="(form.front_main_message || '').length"></span> / 1000
            </p>
          </div>
        </div>

        {{-- Backend Message --}}
        <div
          class="{{ $neutral['softBorder'] ?? 'border-gray-100' }} {{ $surface['panel'] ?? 'bg-white' }} rounded-xl border border-gray-200 p-6">
          <label class="mb-2 block text-sm font-medium text-gray-900">
            {{ tenant_trans('maitainence.text_010') }}
          </label>
          <x-back::textarea placeholder="例: システムメンテナンスのため一時的に利用できません。&#10;{start|Y/m/d (w) H:i} ～ {end|Y/m/d (w) H:i}"
            rows="5" x-model="form.back_main_message" />
          <div class="mt-2 flex items-center justify-between">
            <p class="text-xs text-gray-500">
              プレースホルダー: <code class="rounded-sm bg-gray-100 px-1">{start|Y/m/d (w) H:i}</code>
              <code class="rounded-sm bg-gray-100 px-1">{end|Y/m/d (w) H:i}</code>
            </p>
            <p :class="(form.back_main_message || '').length > 900 ? 'text-red-600 font-semibold' : 'text-gray-400'"
              class="text-xs">
              <span x-text="(form.back_main_message || '').length"></span> / 1000
            </p>
          </div>
        </div>
      </section>

      {{-- IP Allow List --}}
      <section
        class="{{ $neutral['softBorder'] ?? 'border-gray-100' }} {{ $surface['panel'] ?? 'bg-white' }} rounded-xl border border-gray-200 p-6">
        <div class="mb-3 flex items-center justify-between">
          <label class="text-sm font-medium text-gray-900" for="allow_ip">
            許可IPアドレス
          </label>
          <button @click="form.allow_ip = (form.allow_ip ? form.allow_ip + '\n' : '') + '{{ request()->ip() }}'"
            class="rounded-lg bg-indigo-50 px-3 py-1.5 text-xs font-medium text-indigo-700 transition-colors hover:bg-indigo-100"
            type="button">
            <svg class="mr-1 inline-block h-3 w-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path d="M12 4v16m8-8H4" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" />
            </svg>
            現在のIPを追加
          </button>
        </div>

        <x-back::textarea class="font-mono text-sm" id="allow_ip" name="allow_ip"
          placeholder="例:&#10;203.0.113.1&#10;192.0.2.0/24" rows="6" x-model="form.allow_ip" />

        <div class="mt-3 flex items-center justify-between">
          <div class="flex items-center gap-2 text-xs text-gray-500">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" stroke-linecap="round"
                stroke-linejoin="round" stroke-width="2" />
            </svg>
            <span>現在のIP: <code
                class="rounded-sm bg-gray-100 px-1.5 py-0.5 font-mono text-gray-700">{{ request()->ip() }}</code></span>
          </div>
          <p class="text-xs text-red-600" x-text="formErrors.allow_ip ?? ''"></p>
        </div>

        <div class="mt-3 rounded-lg bg-blue-50 p-3">
          <p class="text-xs text-blue-700">
            <strong>形式:</strong> 1行に1つのIPアドレスまたはCIDR範囲を入力<br>
            <strong>例:</strong> <code class="rounded-sm bg-white px-1">203.0.113.1</code> または <code
              class="rounded-sm bg-white px-1">192.0.2.0/24</code>
          </p>
        </div>
      </section>

      {{-- Save Button --}}
      <div class="flex justify-end gap-3">
        <x-back::button :color="true" icon="fas fa-save" loadingText="保存中…" type="submit">
          {{ tenant_trans('maitainence.save') }}
        </x-back::button>
      </div>

    </form>
  </div>
</div>
