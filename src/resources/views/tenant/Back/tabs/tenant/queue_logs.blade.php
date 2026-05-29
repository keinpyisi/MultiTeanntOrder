{{-- resources/views/tenant/Back/tabs/security/queue_logs.blade.php --}}
<div class="space-y-8" data-tab="queue_logs" x-cloak x-show="currentTab === 'queue_logs'">
  {{-- CARD: Queue Logs --}}
  <section
    class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs rounded-xl border border-gray-200 p-6 transition-shadow hover:shadow-md">

    {{-- Header --}}
    <header class="mb-5 flex items-center justify-between">
      <div class="flex items-center gap-3">
        <div class="grid h-10 w-10 place-items-center rounded-xl bg-indigo-50 text-indigo-600">
          <i>
            <svg class="h-4 w-4" fill="none" stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              stroke="currentColor" viewBox="0 0 24 24">
              <rect height="4" rx="1" width="18" x="3" y="4" />
              <rect height="4" rx="1" width="18" x="3" y="10" />
              <rect height="4" rx="1" width="18" x="3" y="16" />
              <circle cx="19" cy="19" r="2" />
              <path d="M19 18v1l1 1" />
            </svg>

          </i>
        </div>
        <div>
          <h2 class="text-xl font-semibold text-gray-900">{{ tenant_trans('tab_queue_logs.text_001') }}</h2>
          <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-1 text-sm">
            {{ tenant_trans('tab_queue_logs.text_002') }}</p>
        </div>
      </div>

      <div class="flex items-center gap-2">
        <x-back::button :ghost="true" data-queue-logs-export
          icon="fas fa-file-export">{{ tenant_trans('tab_queue_logs.csv_export') }}</x-back::button>
      </div>
    </header>

    {{-- Filters --}}
    <div class="space-y-3 rounded-lg border border-gray-200 p-4">
      <div class="grid grid-cols-1 gap-3 md:grid-cols-4">
        {{-- Keyword --}}
        <div class="flex items-center gap-2">
          <label
            class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} w-16 text-sm">{{ tenant_trans('tab_queue_logs.text_003') }}</label>
          <input class="flex-1 rounded-md border border-gray-200 px-2 py-1 text-sm"
            placeholder="{{ tenant_trans('tab_queue_logs.text_019') }}" type="text"
            x-model.trim="queueLogs.filters.keyword" />
        </div>

        {{-- From --}}
        <div class="flex items-center gap-2">
          <label
            class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} w-16 text-sm">{{ tenant_trans('tab_queue_logs.from_label') }}</label>
          <input class="datetimepicker-queue flex-1 rounded-md border border-gray-200 px-2 py-1 text-sm" data-from
            placeholder="YYYY-MM-DDTHH:mm" type="datetime-local" x-model="queueLogs.filters.from_date" />
        </div>

        {{-- To --}}
        <div class="flex items-center gap-2">
          <label
            class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} w-16 text-sm">{{ tenant_trans('tab_queue_logs.to_label') }}</label>
          <input class="datetimepicker-queue flex-1 rounded-md border border-gray-200 px-2 py-1 text-sm" data-to
            placeholder="YYYY-MM-DDTHH:mm" type="datetime-local" x-model="queueLogs.filters.to_date" />
        </div>

        {{-- Per-page + actions --}}
        <div class="flex items-center justify-end gap-2">
          <div class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} text-xs">
            <span>{{ tenant_trans('tab_queue_logs.text_004') }}</span>
            <select @change="queueLogs.refreshHard" class="ml-2 rounded-md border border-gray-200 px-2 py-1 text-xs"
              x-model.number="queueLogs.pagination.per_page">
              <option>10</option>
              <option>20</option>
              <option>50</option>
              <option>100</option>
            </select>
          </div>
          <x-back::button :ghost="true" @click="queueLogs.resetFilters()"
            icon="fas fa-rotate">{{ tenant_trans('tab_queue_logs.reset') }}</x-back::button>
          <x-back::button :color="true" @click="queueLogs.refreshHard()"
            icon="fas fa-magnifying-glass">{{ tenant_trans('tab_queue_logs.text_006') }}</x-back::button>
        </div>
      </div>
    </div>

    {{-- Table --}}
    <div class="mt-5 max-h-[65vh] overflow-auto rounded-lg border">
      <table class="min-w-full text-sm">
        <thead class="{{ $surface['panel'] ?? 'bg-gray-50' }} sticky top-0 z-10 text-left">
          <tr class="{{ $divideStrong ?? '' }}">
            <th class="px-4 py-3 font-semibold">
              <button @click="queueLogs.sort('created_at')"
                class="inline-flex items-center gap-1">{{ tenant_trans('tab_queue_logs.text_007') }}<i
                  :class="queueLogs.sortIcon('created_at')"></i>
              </button>
            </th>
            <th class="px-4 py-3 font-semibold">
              <button @click="queueLogs.sort('message')"
                class="inline-flex items-center gap-1">{{ tenant_trans('tab_queue_logs.status') }}<i
                  :class="queueLogs.sortIcon('message')"></i>
              </button>
            </th>
            <th class="px-4 py-3 font-semibold">{{ tenant_trans('tab_queue_logs.text_009') }}</th>
            <th class="px-4 py-3 font-semibold">
              <button @click="queueLogs.sort('data_id')" class="inline-flex items-center gap-1">
                {{ tenant_trans('tab_queue_logs.job_id_label') }}
                <i :class="queueLogs.sortIcon('data_id')"></i>
              </button>
            </th>
            <th class="px-4 py-3 font-semibold">{{ tenant_trans('tab_queue_logs.uuid_label') }}</th>
            <th class="px-4 py-3 font-semibold">{{ tenant_trans('tab_queue_logs.queue_label') }}</th>
            <th class="px-4 py-3 font-semibold">{{ tenant_trans('tab_queue_logs.attempts_label') }}</th>
            <th class="px-4 py-3 font-semibold">{{ tenant_trans('tab_queue_logs.text_010') }}</th>
            <th class="px-4 py-3 font-semibold">
              <button @click="queueLogs.sort('user_id')"
                class="inline-flex items-center gap-1">{{ tenant_trans('tab_queue_logs.user') }}<i
                  :class="queueLogs.sortIcon('user_id')"></i>
              </button>
            </th>
          </tr>
        </thead>
        <tbody>
          {{-- Loading --}}
          <tr x-show="queueLogs.ui.loading">
            <td class="px-4 py-10 text-center text-gray-500" colspan="9">
              <i class="fas fa-spinner fa-spin mr-2"></i>{{ tenant_trans('tab_queue_logs.text_012') }}
            </td>
          </tr>

          {{-- Empty --}}
          <tr x-show="!queueLogs.ui.loading && (queueLogs.rows?.length||0) === 0">
            <td class="{{ $neutral['textMuted'] ?? 'text-gray-500' }} px-4 py-10 text-center" colspan="9">
              {{ tenant_trans('tab_queue_logs.text_013') }}</td>
          </tr>

          {{-- Rows --}}
          <template :key="row.log_id" x-for="row in queueLogs.rows">
            <tr class="hover:bg-gray-50">
              <td class="px-4 py-2 font-mono" x-text="queueLogs.fmt(row.created_at)"></td>

              {{-- Status badge --}}
              <td class="px-4 py-2">
                <span
                  :class="{
                      'bg-amber-50 text-amber-700 border-amber-200': (row.status || '').toLowerCase() === 'queued',
                      'bg-sky-50 text-sky-700 border-sky-200': (row.status || '').toLowerCase() === 'processing',
                      'bg-emerald-50 text-emerald-700 border-emerald-200': (row.status || '')
                          .toLowerCase() ===
 'processed' || (row.status || '')
                          .toLowerCase() === 'completed',
                      'bg-rose-50 text-rose-700 border-rose-200': (row.status || '').toLowerCase() === 'failed' || (
                          row
                          .status || '').toLowerCase() === 'exception',
                      'bg-indigo-50 text-indigo-700 border-indigo-200': (row.status || '')
                          .toLowerCase() ===
 'attempted' || (row.status || '')
                          .toLowerCase() === 'retry_requested',
                      'bg-gray-50 text-gray-700 border-gray-200': !(row.status)
                  }"
                  class="inline-flex items-center rounded-md border border-gray-200 px-2 py-0.5 text-xs"
                  x-text="row.status || '-'"></span>
              </td>

              {{-- Job class --}}
              <td class="px-4 py-2">
                <div class="flex items-start gap-2">
                  <span :title="row.job_class" class="line-clamp-2" x-text="row.job_class || '-'"></span>
                </div>
              </td>

              {{-- jobId (also available as row.data_id from DB) --}}
              <td class="px-4 py-2 font-mono" x-text="row.job_id || row.data_id || '-'"></td>

              {{-- uuid --}}
              <td class="px-4 py-2 font-mono" x-text="row.uuid || '-'"></td>

              {{-- queue --}}
              <td class="px-4 py-2" x-text="row.queue || '-'"></td>

              {{-- attempts --}}
              <td class="px-4 py-2 font-mono" x-text="(row.attempts ?? '') === '' ? '-' : row.attempts"></td>

              {{-- full message (clamped) --}}
              <td class="px-4 py-2">
                <div class="flex items-start gap-2">
                  <span :title="row.message" class="line-clamp-2" x-text="row.message || '-'"></span>
                </div>
              </td>

              {{-- user --}}
              <td class="px-4 py-2">
                <div class="flex flex-col">
                  <span class="font-medium" x-text="row.user?.user_name || '-'"></span>
                  <span class="text-xs text-gray-500"
                    x-text="row.user?.login_id ? `@${row.user.login_id}` : ''"></span>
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
          x-text="'{{ tenant_trans('tab_queue_logs.total_count') }}'.replace(':count', queueLogs.pagination.total||0)"></span>
        <span class="ml-2" x-show="(queueLogs.rows?.length||0)">
          （<span
            x-text="`${queueLogs.pagination.from||0} - ${queueLogs.pagination.to||0}`"></span>{{ tenant_trans('tab_queue_logs.text_014') }}</span>
      </div>
      <div class="flex items-center gap-2">
        <x-back::button :ghost="true" @click="queueLogs.goToFirst" icon="fas fa-angles-left"
          x-bind:disabled="!queueLogs.canPrev()">{{ tenant_trans('tab_queue_logs.text_015') }}</x-back::button>

        <x-back::button :ghost="true" @click="queueLogs.prev" icon="fas fa-angle-left"
          x-bind:disabled="!queueLogs.canPrev()">{{ tenant_trans('tab_queue_logs.text_016') }}</x-back::button>

        <span class="text-xs"
          x-text="`${queueLogs.pagination.current_page||1} / ${queueLogs.pagination.last_page||1}`"></span>

        <x-back::button :ghost="true" @click="queueLogs.next" icon="fas fa-angle-right"
          x-bind:disabled="!queueLogs.canNext()">{{ tenant_trans('tab_queue_logs.text_017') }}</x-back::button>

        <x-back::button :ghost="true" @click="queueLogs.goToLast" icon="fas fa-angles-right"
          x-bind:disabled="!queueLogs.canNext()">{{ tenant_trans('tab_queue_logs.text_018') }}</x-back::button>
      </div>
    </div>
  </section>
</div>
