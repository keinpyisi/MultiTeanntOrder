{{-- resources/views/tenant/Back/tabs/security/batch_logs.blade.php --}}
<div class="space-y-8" data-tab="batch_logs" x-cloak x-show="currentTab === 'batch_logs'">
  {{-- CARD: Batch Logs --}}
  <section
    class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs rounded-xl border border-gray-200 p-6 transition-shadow hover:shadow-md">

    {{-- Header --}}
    <header class="mb-5 flex items-center justify-between">
      <div class="flex items-center gap-3">
        <div class="grid h-10 w-10 place-items-center rounded-xl bg-emerald-50 text-emerald-600">
          <i class="fas fa-list-check"></i>
        </div>
        <div>
          <h2 class="text-xl font-semibold text-gray-900">{{ tenant_trans('tab_batch_logs.text_001') }}</h2>
          <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-1 text-sm">
            {{ tenant_trans('tab_batch_logs.text_002') }}</p>
        </div>
      </div>

    </header>

    {{-- Filters --}}
    <div class="space-y-3 rounded-lg border border-gray-200 p-4">
      {{-- Footer actions (left: per-page, right: buttons) --}}
      <div class="mt-2 flex flex-wrap items-center justify-between gap-2">
        <div class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} text-xs">
          <span>{{ tenant_trans('tab_batch_logs.text_003') }}</span>
          <select @change="batchLogs.refreshHard" class="ml-2 rounded-md border border-gray-200 px-2 py-1 text-xs"
            x-model.number="batchLogs.pagination.per_page">
            <option>10</option>
            <option>20</option>
            <option>50</option>
            <option>100</option>
          </select>
        </div>
        <div class="flex items-center gap-2">
          <x-back::button :ghost="true" @click="batchLogs.resetFilters()"
            icon="fas fa-rotate">{{ tenant_trans('tab_batch_logs.reset') }}</x-back::button>
          <x-back::button :color="true" @click="batchLogs.refreshHard()"
            icon="fas fa-magnifying-glass">{{ tenant_trans('tab_batch_logs.text_005') }}</x-back::button>
        </div>
      </div>
    </div>

    {{-- Table --}}
    <div class="mt-5 max-h-[65vh] overflow-auto rounded-lg border">
      <table class="min-w-full text-sm">
        <thead class="{{ $surface['panel'] ?? 'bg-gray-50' }} sticky top-0 z-10 text-left">
          <tr class="{{ $divideStrong ?? '' }}">
            <th class="px-4 py-3 font-semibold">
              <button @click="batchLogs.sort('created_at')"
                class="inline-flex items-center gap-1">{{ tenant_trans('tab_batch_logs.text_006') }}<i
                  :class="batchLogs.sortIcon('created_at')"></i>
              </button>
            </th>
            <th class="px-4 py-3 font-semibold">
              <button @click="batchLogs.sort('log_type')"
                class="inline-flex items-center gap-1">{{ tenant_trans('tab_batch_logs.text_007') }}<i
                  :class="batchLogs.sortIcon('log_type')"></i>
              </button>
            </th>
            <th class="px-4 py-3 font-semibold">{{ tenant_trans('tab_batch_logs.text_008') }}</th>
            <th class="hidden px-4 py-3 font-semibold lg:table-cell">{{ tenant_trans('tab_batch_logs.text_009') }}</th>
            <th class="px-4 py-3 font-semibold">
              <button @click="batchLogs.sort('user_id')"
                class="inline-flex items-center gap-1">{{ tenant_trans('tab_batch_logs.user') }}<i
                  :class="batchLogs.sortIcon('user_id')"></i>
              </button>
            </th>
            <th class="px-4 py-3 font-semibold">
              <button @click="batchLogs.sort('data_id')"
                class="inline-flex items-center gap-1">{{ tenant_trans('tab_batch_logs.text_011') }}<i
                  :class="batchLogs.sortIcon('data_id')"></i>
              </button>
            </th>
          </tr>
        </thead>
        <tbody>
          {{-- Loading --}}
          <tr x-show="batchLogs.ui.loading">
            <td class="px-4 py-10 text-center text-gray-500" colspan="6">
              <i class="fas fa-spinner fa-spin mr-2"></i>{{ tenant_trans('tab_batch_logs.text_012') }}
            </td>
          </tr>

          {{-- Empty --}}
          <tr x-show="!batchLogs.ui.loading && (batchLogs.rows?.length||0) === 0">
            <td class="{{ $neutral['textMuted'] ?? 'text-gray-500' }} px-4 py-10 text-center" colspan="6">
              {{ tenant_trans('tab_batch_logs.text_013') }}</td>
          </tr>

          {{-- Rows --}}
          <template :key="row.log_id" x-for="row in batchLogs.rows">
            <tr class="hover:bg-gray-50">
              <td class="px-4 py-2 font-mono" x-text="batchLogs.fmt(row.created_at)"></td>
              <td class="px-4 py-2">
                <span class="inline-flex items-center rounded-md border border-gray-200 px-2 py-0.5 text-xs"
                  x-text="row.log_type || '-'"></span>
              </td>
              <td class="px-4 py-2">
                <div class="flex items-start gap-2">
                  <span :title="row.message" class="line-clamp-2" x-text="row.message || '-'"></span>
                </div>
              </td>
              <td class="hidden px-4 py-2 lg:table-cell" x-text="row.target_table || '-'"></td>
              <td class="px-4 py-2">
                <div class="flex flex-col">
                  <span class="font-medium" x-text="row.user?.user_name || '-'"></span>
                  <span class="text-xs text-gray-500" x-text="row.user?.login_id ? `@${row.user.login_id}` : ''"></span>
                </div>
              </td>
              <td class="px-4 py-2 font-mono" x-text="row.data_id ?? '-'"></td>
            </tr>
          </template>
        </tbody>
      </table>
    </div>

    {{-- Footer / Pagination --}}
    <div class="mt-3 flex items-center justify-between gap-3">
      <div class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} text-xs">
        <span
          x-text="'{{ tenant_trans('tab_batch_logs.total_count') }}'.replace(':count', batchLogs.pagination.total||0)"></span>
        <span class="ml-2" x-show="(batchLogs.rows?.length||0)">
          （<span
            x-text="`${batchLogs.pagination.from||0} - ${batchLogs.pagination.to||0}`"></span>{{ tenant_trans('tab_batch_logs.text_014') }}</span>
      </div>
      <div class="flex items-center gap-2">
        <x-back::button :ghost="true" @click="batchLogs.goToFirst" icon="fas fa-angles-left"
          x-bind:disabled="!batchLogs.canPrev()">{{ tenant_trans('tab_batch_logs.text_015') }}</x-back::button>

        <x-back::button :ghost="true" @click="batchLogs.prev" icon="fas fa-angle-left"
          x-bind:disabled="!batchLogs.canPrev()">{{ tenant_trans('tab_batch_logs.text_016') }}</x-back::button>

        <span class="text-xs"
          x-text="`${batchLogs.pagination.current_page||1} / ${batchLogs.pagination.last_page||1}`"></span>

        <x-back::button :ghost="true" @click="batchLogs.next" icon="fas fa-angle-right"
          x-bind:disabled="!batchLogs.canNext()">{{ tenant_trans('tab_batch_logs.text_017') }}</x-back::button>

        <x-back::button :ghost="true" @click="batchLogs.goToLast" icon="fas fa-angles-right"
          x-bind:disabled="!batchLogs.canNext()">{{ tenant_trans('tab_batch_logs.text_018') }}</x-back::button>
      </div>
    </div>
  </section>
</div>
