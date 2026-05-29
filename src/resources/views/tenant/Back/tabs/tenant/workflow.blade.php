{{-- resources/views/tenant/Back/tabs/tenant/work_flow.blade.php --}}
<div class="relative" data-tab="work_flow" x-cloak x-init="$nextTick(() => $refs.search?.setAttribute('autocomplete', 'off'));
$root.loadWorkflows && $root.loadWorkflows();" x-show="currentTab === 'work_flow'">

  {{-- Header --}}
  <header class="mb-5 flex items-center justify-between">
    <div class="flex items-center gap-3">
      <div class="grid h-10 w-10 place-items-center rounded-xl bg-indigo-50 text-indigo-600">
        <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
          <path d="M5 4h10v3H5V4zm0 5h10v3H5V9zm0 5h10v3H5v-3z" />
        </svg>
      </div>
      <div>
        <h2 class="text-xl font-semibold text-gray-900">{{ tenant_trans('workflow.text_001') }}<span
            class="{{ $neutral['textMuted'] ?? 'text-gray-500' }} ml-2 align-middle text-sm"
            x-show="filteredWorkflows.length">
            (<span x-text="filteredWorkflows.length"></span>)
          </span>
        </h2>
        <p class="{{ $neutral['textMuted'] ?? 'text-gray-500' }} mt-1 text-xs">{{ tenant_trans('workflow.text_002') }}
        </p>
      </div>
    </div>

    {{-- Create button --}}
    <div class="flex items-center gap-2">
      <x-back::button :color="true" aria-label="{{ tenant_trans('workflow.text_016') }}"
        on-click="openCreateWorkflow && openCreateWorkflow()" title="{{ tenant_trans('workflow.text_017') }}">
        <span class="mr-1">＋</span>{{ tenant_trans('workflow.text_003') }}</x-back::button>

    </div>
  </header>

  {{-- Search + sort --}}
  <div class="flex flex-wrap items-center gap-3">
    <div class="relative min-w-[200px] flex-1 sm:w-72 sm:flex-none">
      <x-back::input aria-label="{{ tenant_trans('workflow.search') }}"
        placeholder="{{ tenant_trans('workflow.text_019') }}" x-model.debounce.200ms="query" x-ref="search" />
      <svg class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 opacity-50" fill="none"
        stroke-width="2" stroke="currentColor" viewBox="0 0 24 24">
        <circle cx="11" cy="11" r="7"></circle>
        <line x1="21" x2="16.65" y1="21" y2="16.65"></line>
      </svg>
    </div>

    <div class="{{ $neutral['textMuted'] ?? 'text-gray-500' }} flex items-center gap-2 text-xs">
      <span>{{ tenant_trans('workflow.text_004') }}</span>
      <button :class="sortKey === 'name' ? 'font-semibold {{ $neutral['text'] ?? 'text-gray-900' }}' : ''"
        @click="sortKey === 'name' ? (sortAsc = !sortAsc) : (sortKey = 'name', sortAsc = true)"
        class="{{ $focusRing200 ?? 'focus-visible:ring-2 focus-visible:ring-indigo-200' }} focus:outline-hidden inline-flex items-center gap-1 rounded-sm px-2 py-1 hover:bg-gray-100">{{ tenant_trans('workflow.text_005') }}<span
          x-text="sortKey==='name' ? (sortAsc ? '▲' : '▼') : ''"></span>
      </button>
      <button :class="sortKey === 'initial' ? 'font-semibold {{ $neutral['text'] ?? 'text-gray-900' }}' : ''"
        @click="sortKey === 'initial' ? (sortAsc = !sortAsc) : (sortKey = 'initial', sortAsc = true)"
        class="{{ $focusRing200 ?? 'focus-visible:ring-2 focus-visible:ring-indigo-200' }} focus:outline-hidden inline-flex items-center gap-1 rounded-sm px-2 py-1 hover:bg-gray-100">{{ tenant_trans('workflow.text_006') }}<span
          x-text="sortKey==='initial' ? (sortAsc ? '▲' : '▼') : ''"></span>
      </button>
      <button :class="sortKey === 'updated' ? 'font-semibold {{ $neutral['text'] ?? 'text-gray-900' }}' : ''"
        @click="sortKey === 'updated' ? (sortAsc = !sortAsc) : (sortKey = 'updated', sortAsc = false)"
        class="{{ $focusRing200 ?? 'focus-visible:ring-2 focus-visible:ring-indigo-200' }} focus:outline-hidden inline-flex items-center gap-1 rounded-sm px-2 py-1 hover:bg-gray-100">{{ tenant_trans('workflow.updated_at') }}<span
          x-text="sortKey==='updated' ? (sortAsc ? '▲' : '▼') : ''"></span>
      </button>
    </div>
  </div>

  <!-- Live region -->
  <p aria-live="polite" class="sr-only" x-ref="live"></p>

  {{-- Table card --}}
  <section
    class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs mt-4 rounded-xl border border-gray-200 p-0 transition-shadow hover:shadow-md">
    {{-- Header row --}}
    <div
      class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['panel'] ?? 'bg-white/90' }} {{ $neutral['textMuted'] ?? 'text-gray-500' }} sticky top-0 z-[1] grid grid-cols-12 gap-2 border-b px-4 py-2 text-xs font-medium"
      role="row">
      <div class="col-span-3" role="columnheader">{{ tenant_trans('workflow.text_008') }}</div>
      <div class="col-span-3" role="columnheader">{{ tenant_trans('workflow.text_009') }}</div>
      <div class="col-span-2 text-center" role="columnheader">{{ tenant_trans('workflow.text_010') }}</div>
      <div class="col-span-2 text-center" role="columnheader">{{ tenant_trans('workflow.text_011') }}</div>
      <div class="col-span-1 text-center" role="columnheader">{{ tenant_trans('workflow.updated_at') }}</div>
      <div class="col-span-1 text-right" role="columnheader">{{ tenant_trans('workflow.text_012') }}</div>
    </div>

    <div class="relative">
      <div class="pointer-events-none absolute inset-x-0 top-0 h-4 bg-gradient-to-b from-white/80 to-transparent"></div>
      <div class="pointer-events-none absolute inset-x-0 bottom-0 h-4 bg-gradient-to-t from-white/80 to-transparent">
      </div>

      <div aria-label="{{ tenant_trans('workflow.text_020') }}" class="max-h-96 space-y-1 overflow-y-auto p-4"
        role="table">
        {{-- Loading skeleton --}}
        <template x-if="isLoading">
          <div class="space-y-1">
            <template :key="i" x-for="i in 6">
              <div class="grid grid-cols-12 items-center gap-2 rounded-lg p-2">
                <div class="col-span-3 h-4 rounded-sm bg-gray-100"></div>
                <div class="col-span-3 h-4 rounded-sm bg-gray-100"></div>
                <div class="col-span-2 h-4 rounded-sm bg-gray-100"></div>
                <div class="col-span-2 h-4 rounded-sm bg-gray-100"></div>
                <div class="col-span-1 h-4 rounded-sm bg-gray-100"></div>
                <div class="col-span-1 h-6 rounded-sm bg-gray-100"></div>
              </div>
            </template>
          </div>
        </template>

        {{-- Rows --}}
        <template x-if="!isLoading && filteredWorkflows.length">
          <template :key="wf.id ?? idx" x-for="(wf, idx) in filteredWorkflows">
            <div :class="activeIndex === idx ? 'ring-2 {{ $focusRing200 ?? 'ring-indigo-200' }}' : ''"
              @mouseenter="activeIndex = idx" @mouseleave="activeIndex = -1"
              class="hover:{{ $surface['hover'] ?? 'bg-gray-50' }} grid grid-cols-12 items-center gap-2 rounded-lg p-2 transition"
              role="row">
              {{-- name + workflow_type badge --}}
              <div class="col-span-3 flex flex-col" role="cell">
                <div class="flex items-center gap-2">
                  <span class="truncate text-sm font-medium text-gray-900" x-text="wf.name"></span>

                  {{-- ★ workflow_type バッジ（「定番商品」「販促物」） --}}
                  <span
                    class="inline-flex items-center rounded-full bg-sky-50 px-2 py-0.5 text-[10px] font-semibold text-sky-700"
                    x-show="wf.workflows_type"
                    x-text="workflowsTypeLabel && workflowsTypeLabel(wf.workflows_type)"></span>
                </div>

                <span class="mt-0.5 text-[11px] text-gray-500" x-text="wf.description || ''"></span>
              </div>

              {{-- initial status --}}
              <div class="col-span-3 text-sm text-gray-700" role="cell">
                <span
                  class="inline-flex items-center rounded-full bg-indigo-50 px-2 py-0.5 text-xs font-medium text-indigo-700"
                  x-text="statusLabel(wf.initial_status_id) || '未設定'"></span>
              </div>

              {{-- steps count --}}
              <div class="col-span-2 text-center text-sm text-gray-700" role="cell">
                <span x-text="(wf.steps || []).length"></span>{{ tenant_trans('workflow.text_013') }}
              </div>

              {{-- notification pattern name --}}
              <div class="col-span-2 text-center text-sm text-gray-700" role="cell">
                <span
                  x-text="wf.notification_pattern && wf.notification_pattern.name ? wf.notification_pattern.name : '-'"></span>
              </div>

              {{-- updated_at --}}
              <div class="col-span-1 text-center text-xs text-gray-500" role="cell">
                <span x-text="wf.updated_at || '-'"></span>
              </div>

              {{-- actions --}}
              <div class="col-span-1 flex items-center justify-end gap-1" role="cell">
                {{-- Clone --}}
                <button @click="cloneWorkflow(wf)" aria-label="{{ tenant_trans('workflow.text_021') }}"
                  class="{{ $focusRing200 ?? 'focus-visible:ring-indigo-200' }} focus:outline-hidden inline-flex items-center rounded-md px-2 py-1 text-xs text-indigo-600 hover:bg-indigo-50 focus-visible:ring-2"
                  title="{{ tenant_trans('workflow.text_022') }}" type="button">
                  <i class="fas fa-copy"></i>
                </button>

                {{-- Edit --}}
                <button @click="startEditWorkflow(wf)" aria-label="{{ tenant_trans('workflow.edit') }}"
                  class="{{ $focusRing200 ?? 'focus-visible:ring-indigo-200' }} focus:outline-hidden inline-flex items-center rounded-md px-2 py-1 text-xs text-gray-600 hover:bg-gray-100 focus-visible:ring-2"
                  title="{{ tenant_trans('workflow.edit') }}" type="button">
                  <i class="fas fa-edit"></i>
                </button>

                {{-- Delete --}}
                <button @click="deleteWorkflow(wf.id)" aria-label="{{ tenant_trans('workflow.delete') }}"
                  class="focus:outline-hidden inline-flex items-center rounded-md px-2 py-1 text-xs text-red-600 hover:bg-red-50 focus-visible:ring-2 focus-visible:ring-red-200"
                  title="{{ tenant_trans('workflow.delete') }}" type="button">
                  ×
                </button>
              </div>
            </div>
          </template>
        </template>

        {{-- Empty --}}
        <template x-if="!isLoading && !filteredWorkflows.length">
          <div class="py-12 text-center">
            <p class="{{ $neutral['textMuted'] ?? 'text-gray-500' }} mb-3 text-sm">
              {{ tenant_trans('workflow.text_014') }}</p>
            <x-back::button :color="true" aria-label="{{ tenant_trans('workflow.text_025') }}"
              on-click="openCreateWorkflow && openCreateWorkflow()" title="{{ tenant_trans('workflow.text_026') }}">
              <span class="mr-1">＋</span>{{ tenant_trans('workflow.text_015') }}</x-back::button>
          </div>
        </template>

      </div>
    </div>
  </section>

  @include('tenant.Back.modals.workflow.create')
</div>
