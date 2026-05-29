{{-- resources/views/tenant/Back/tabs/security/login_history.blade.php --}}
<div class="space-y-8" data-tab="login_history" x-cloak x-show="currentTab === 'login_history'">
  {{-- CARD: Login History --}}
  <section
    class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs rounded-xl border border-gray-200 p-6 transition-shadow hover:shadow-md">

    {{-- Header --}}
    <header class="mb-5 flex items-center justify-between">
      <div class="flex items-center gap-3">
        <div class="grid h-10 w-10 place-items-center rounded-xl bg-emerald-50 text-emerald-600">
          <i class="fas fa-shield-halved"></i>
        </div>
        <div>
          <h2 class="text-xl font-semibold text-gray-900">{{ tenant_trans('tab_login_history.text_001') }}</h2>
          <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-1 text-sm">
            {{ tenant_trans('tab_login_history.text_002') }}</p>
        </div>
      </div>
    </header>

    {{-- Filters --}}
    <div class="space-y-3 rounded-lg border border-gray-200 p-4">
      <div class="grid grid-cols-1 items-start gap-4 md:grid-cols-12">
        {{-- Users (multiselect only) --}}
        <div class="md:col-span-5">
          <div class="mb-1 flex items-center justify-between">
            <label
              class="block text-xs font-medium text-gray-700">{{ tenant_trans('tab_login_history.text_003') }}</label>
            <button @click.prevent="loginHistory.clearUsers()"
              class="text-xs text-gray-500 underline hover:text-gray-700"
              x-show="(loginHistory.filters.user_ids?.length||0) > 0">{{ tenant_trans('tab_login_history.clear_selection') }}</button>
          </div>

          <div @click.away="loginHistory.ui.userOpen=false" class="relative" x-data>
            {{-- 選択済みチップ --}}
            <div
              class="mb-2 flex min-h-[2rem] flex-wrap gap-1 rounded-md border border-gray-300 bg-white px-2 py-1 focus-within:ring-1 focus-within:ring-emerald-400">
              <template :key="`chip-${uid}`" x-for="uid in loginHistory.filters.user_ids">
                <span
                  class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-xs text-emerald-700 ring-1 ring-emerald-200">
                  <span x-text="loginHistory.userLabel(uid)"></span>
                  <button @click.prevent="loginHistory.removeUser(uid)" class="ml-1"
                    title="{{ tenant_trans('tab_login_history.delete') }}">
                    <i class="fas fa-times"></i>
                  </button>
                </span>
              </template>
              <span class="select-none text-[11px] text-gray-400"
                x-show="(loginHistory.filters.user_ids?.length||0)===0">{{ tenant_trans('tab_login_history.text_005') }}</span>
            </div>

            {{-- 検索入力 --}}
            <input @focus="loginHistory.ui.userOpen=true; loginHistory.ensureUsersLoaded()"
              @input="loginHistory.loadUsers(1)"
              class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm focus:border-emerald-500 focus:ring-1 focus:ring-emerald-200"
              placeholder="{{ tenant_trans('tab_login_history.text_028') }}" type="text"
              x-model.debounce.300ms="loginHistory.userSearch" />

            {{-- 候補ドロップダウン --}}
            <div
              class="absolute z-30 mt-1 max-h-60 w-full overflow-auto rounded-md border border-gray-200 bg-white shadow-lg"
              x-show="loginHistory.ui.userOpen" x-transition>
              <template :key="`opt-${opt.id}`" x-for="opt in loginHistory.userOptions">
                <button @click.prevent="loginHistory.toggleUser(opt)"
                  class="flex w-full items-center gap-2 px-3 py-2 text-left text-sm hover:bg-gray-50">
                  <input :checked="loginHistory.filters.user_ids.includes(opt.id)" class="h-3 w-3" type="checkbox" />
                  <span class="font-mono text-gray-700" x-text="`[${opt.login_id}]`"></span>
                  <span class="text-gray-900" x-text="opt.name"></span>
                </button>
              </template>

              {{-- ローディング / 空 --}}
              <div class="px-3 py-2 text-xs text-gray-500" x-show="loginHistory.ui.usersLoading">
                <i class="fas fa-spinner fa-spin mr-1"></i>{{ tenant_trans('tab_login_history.text_006') }}
              </div>
              <div class="px-3 py-2 text-xs text-gray-500"
                x-show="!loginHistory.ui.usersLoading && (loginHistory.userOptions?.length||0) === 0">
                {{ tenant_trans('tab_login_history.text_007') }}</div>
            </div>
          </div>
        </div>

        {{-- Keyword --}}
        <div class="md:col-span-3">
          <label
            class="mb-1 block text-xs font-medium text-gray-700">{{ tenant_trans('tab_login_history.text_008') }}</label>
          <x-back::input @input="loginHistory.refresh" class="w-full"
            placeholder="{{ tenant_trans('tab_login_history.text_029') }}"
            x-model.debounce.300ms="loginHistory.filters.keyword" />
        </div>

        {{-- From date --}}
        <div class="md:col-span-2">
          <label
            class="mb-1 block text-xs font-medium text-gray-700">{{ tenant_trans('tab_login_history.start_date') }}</label>
          <x-back::input @change="loginHistory.refresh" type="date" x-model="loginHistory.filters.from_date" />
        </div>

        {{-- To date --}}
        <div class="md:col-span-2">
          <label
            class="mb-1 block text-xs font-medium text-gray-700">{{ tenant_trans('tab_login_history.end_date') }}</label>
          <x-back::input @change="loginHistory.refresh" type="date" x-model="loginHistory.filters.to_date" />
        </div>
      </div>

      {{-- Footer --}}
      <div class="mt-3 flex flex-wrap items-center justify-between gap-2">
        <div class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} text-xs">
          <span>{{ tenant_trans('tab_login_history.text_011') }}</span>
          <select @change="loginHistory.refreshHard" class="ml-2 rounded-md border border-gray-200 px-2 py-1 text-xs"
            x-model.number="loginHistory.pagination.per_page">
            <option>10</option>
            <option>20</option>
            <option>50</option>
            <option>100</option>
          </select>
        </div>

        <div class="flex items-center gap-2">
          <x-back::button :ghost="true" @click="loginHistory.resetFilters"
            icon="fas fa-rotate">{{ tenant_trans('tab_login_history.reset') }}</x-back::button>
          <x-back::button :color="true" @click="loginHistory.refreshHard"
            icon="fas fa-magnifying-glass">{{ tenant_trans('tab_login_history.text_013') }}</x-back::button>
        </div>
      </div>
    </div>

    {{-- Table --}}
    <div class="mt-5 max-h-[65vh] overflow-auto rounded-lg border">
      <table class="min-w-full text-sm">
        <thead class="{{ $surface['panel'] ?? 'bg-gray-50' }} sticky top-0 z-10 text-left">
          <tr class="{{ $divideStrong ?? '' }}">
            <th class="px-4 py-3 font-semibold">
              <button @click="loginHistory.sort('logged_in_at')"
                class="inline-flex items-center gap-1">{{ tenant_trans('tab_login_history.text_014') }}<i
                  :class="loginHistory.sortIcon('logged_in_at')"></i>
              </button>
            </th>
            <th class="px-4 py-3 font-semibold">{{ tenant_trans('tab_login_history.user') }}</th>
            <th class="px-4 py-3 font-semibold">
              <button @click="loginHistory.sort('ip_address')" class="inline-flex items-center gap-1">
                {{ tenant_trans('tab_login_history.ip_label') }}
                <i :class="loginHistory.sortIcon('ip_address')"></i>
              </button>
            </th>
            <th class="hidden px-4 py-3 font-semibold lg:table-cell">{{ tenant_trans('tab_login_history.text_016') }}
            </th>
            <th class="px-4 py-3 font-semibold">
              <button @click="loginHistory.sort('sso_accessed_time')"
                class="inline-flex items-center gap-1">{{ tenant_trans('tab_login_history.text_017') }}<i
                  :class="loginHistory.sortIcon('sso_accessed_time')"></i>
              </button>
            </th>
            <th class="px-4 py-3 font-semibold">{{ tenant_trans('tab_login_history.user_agent_label') }}</th>
          </tr>
        </thead>

        <tbody>
          {{-- Loading --}}
          <tr x-show="loginHistory.ui.loading">
            <td class="px-4 py-10 text-center text-gray-500" colspan="6">
              <i class="fas fa-spinner fa-spin mr-2"></i>{{ tenant_trans('tab_login_history.text_018') }}
            </td>
          </tr>

          {{-- Empty --}}
          <tr x-show="!loginHistory.ui.loading && (loginHistory.rows?.length||0) === 0">
            <td class="{{ $neutral['textMuted'] ?? 'text-gray-500' }} px-4 py-10 text-center" colspan="6">
              {{ tenant_trans('tab_login_history.text_019') }}</td>
          </tr>

          {{-- Rows --}}
          <template x-for="row in loginHistory.rows">
            <tr class="hover:bg-gray-50" x-bind:key="row.id">
              <td class="px-4 py-2 font-mono" x-text="loginHistory.fmt(row.logged_in_at)"></td>
              <td class="px-4 py-2">
                <div class="flex flex-col">
                  <span class="font-medium" x-text="row.user?.user_name || '-'"></span>
                  <span class="text-xs text-gray-500"
                    x-text="row.user?.login_id ? `@${row.user.login_id}` : ''"></span>
                </div>
              </td>
              <td class="px-4 py-2">
                <div class="flex items-center gap-2">
                  <span class="font-mono" x-text="row.ip_address"></span>
                  <button @click="loginHistory.copy(row.ip_address)"
                    class="text-xs text-emerald-700 hover:underline">{{ tenant_trans('tab_login_history.text_020') }}</button>
                </div>
              </td>
              <td class="hidden px-4 py-2 lg:table-cell" x-text="row.system_name || '-'"></td>
              <td class="px-4 py-2" x-text="row.sso_accessed_time ? loginHistory.fmt(row.sso_accessed_time) : '-'">
              </td>
              <td class="max-w-[280px] px-4 py-2">
                <div class="flex items-center gap-2">
                  <span :title="row.user_agent" class="line-clamp-1" x-text="row.user_agent || '-'"></span>
                  <button @click="loginHistory.toggleAgent(row)"
                    class="text-xs text-emerald-700 hover:underline">{{ tenant_trans('tab_login_history.details') }}</button>
                </div>
                <div class="mt-1 rounded-sm border border-gray-200 bg-gray-50 p-2 text-xs" x-show="row.__agentOpen"
                  x-transition>
                  <div class="mb-1 font-semibold text-gray-700">
                    {{ tenant_trans('tab_login_history.user_agent_label') }}</div>
                  <pre class="whitespace-pre-wrap break-words" x-text="row.user_agent"></pre>
                </div>
              </td>
            </tr>
          </template>
        </tbody>
      </table>
    </div>

    {{-- Footer / Pagination --}}
    <div class="mt-3 flex items-center justify-between gap-3">
      <div class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} text-xs">
        <span
          x-text="'{{ tenant_trans('tab_login_history.total_count') }}'.replace(':count', loginHistory.pagination.total||0)"></span>
        <span class="ml-2" x-show="(loginHistory.rows?.length||0)">
          （<span
            x-text="`${loginHistory.pagination.from||0} - ${loginHistory.pagination.to||0}`"></span>{{ tenant_trans('tab_login_history.text_022') }}</span>
      </div>
      <div class="flex items-center gap-2">
        <x-back::button :ghost="true" @click="loginHistory.goToFirst" icon="fas fa-angles-left"
          x-bind:disabled="!loginHistory.canPrev()">{{ tenant_trans('tab_login_history.text_023') }}</x-back::button>

        <x-back::button :ghost="true" @click="loginHistory.prev" icon="fas fa-angle-left"
          x-bind:disabled="!loginHistory.canPrev()">{{ tenant_trans('tab_login_history.text_024') }}</x-back::button>

        <span class="text-xs"
          x-text="`${loginHistory.pagination.current_page||1} / ${loginHistory.pagination.last_page||1}`"></span>

        <x-back::button :ghost="true" @click="loginHistory.next" icon="fas fa-angle-right"
          x-bind:disabled="!loginHistory.canNext()">{{ tenant_trans('tab_login_history.text_025') }}</x-back::button>

        <x-back::button :ghost="true" @click="loginHistory.goToLast" icon="fas fa-angles-right"
          x-bind:disabled="!loginHistory.canNext()">{{ tenant_trans('tab_login_history.text_026') }}</x-back::button>
      </div>
    </div>
  </section>
</div>
