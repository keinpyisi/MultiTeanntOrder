<!-- Tab: Tax 設定 (theme + x-back:: components) -->
<div @keydown.window="onKey($event)" class="space-y-8" data-tab="taxes" x-cloak x-data="{
    // --- UI state ---
    query: '',
    sortKey: 'name', // 'name' | 'rate'
    sortAsc: true,
    activeIndex: -1,
    isLoading: false, // ← loadTaxes内で適宜切替
    // --- derived / helpers ---
    get filtered() {
        const list = (this.availableTaxes || []).slice();
        // filter
        const q = this.query.trim().toLowerCase();
        const filtered = q ? list.filter(t =>
            (t.tax_name || '').toLowerCase().includes(q) ||
            String(t.tax_percentage ?? '').includes(q)
        ) : list;
        // sort
        const k = this.sortKey;
        filtered.sort((a, b) => {
            const av = k === 'name' ? (a.tax_name || '').toLowerCase() : Number(a.tax_percentage) || 0;
            const bv = k === 'name' ? (b.tax_name || '').toLowerCase() : Number(b.tax_percentage) || 0;
            if (av < bv) return this.sortAsc ? -1 : 1;
            if (av > bv) return this.sortAsc ? 1 : -1;
            return 0;
        });
        return filtered;
    },
    // keyboard
    onKey(e) {
        if (e.key === '/' && !e.ctrlKey && !e.metaKey) {
            e.preventDefault();
            this.$refs.search?.focus();
            return;
        }
        if (e.key === 'n' || e.key === 'N') {
            e.preventDefault();
            this.isAddTaxOpen = true;
            this.resetTaxForm();
            return;
        }
        if (!this.filtered.length) return;
        if (['ArrowDown', 'j'].includes(e.key)) {
            e.preventDefault();
            this.activeIndex = Math.min(this.activeIndex + 1, this.filtered.length - 1);
            return;
        }
        if (['ArrowUp', 'k'].includes(e.key)) {
            e.preventDefault();
            this.activeIndex = Math.max(this.activeIndex - 1, 0);
            return;
        }
        if (e.key === 'Enter' && this.activeIndex >= 0) {
            e.preventDefault();
            this.startEditTax(this.filtered[this.activeIndex]);
            return;
        }
        if ((e.key === 'Delete' || e.key === 'Backspace') && this.activeIndex >= 0) {
            const t = this.filtered[this.activeIndex];
            if (!this.isDefault(t)) this.deleteTax(t.tax_id);
        }
    },
    // accessibility live region helper
    announce(msg) {
        this.$refs.live.textContent = '';
        setTimeout(() => this.$refs.live.textContent = msg, 10);
    },
}"
  x-init="$nextTick(() => $refs.search?.setAttribute('autocomplete', 'off'))" x-show="currentTab === 'taxes'">
  <!-- Header -->

  <header class="mb-5 flex items-center justify-between">
    <div class="flex items-center gap-3">
      <div class="grid h-10 w-10 place-items-center rounded-xl bg-indigo-50 text-indigo-600">
        <i>
          <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 20 20">
            <path d="M3 4a2 2 0 012-2h10a2 2 0 012 2v2H3V4zm0 4h14v8a2 2 0 01-2 2H5a2 2 0 01-2-2V8z" />
          </svg>

        </i>
      </div>
      <div>
        <h2 class="text-xl font-semibold text-gray-900">{{ tenant_trans('tab_tax.text_001') }}<span
            class="{{ $neutral['textMuted'] ?? 'text-gray-500' }} ml-2 align-middle text-sm" x-show="filtered.length">
            (<span x-text="filtered.length"></span>)
          </span>
        </h2>

      </div>
    </div>
  </header>
  <div class="flex w-full items-center gap-2 sm:w-auto">
    <!-- Search -->

    <x-back::input aria-label="{{ tenant_trans('tab_tax.search') }}"
      placeholder="{{ tenant_trans('lang.search_placeholder') ?? '検索 ( / )' }}" x-model.debounce.200ms="query"
      x-ref="search" />
    <svg class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 opacity-50" fill="none"
      stroke-width="2" stroke="currentColor" viewBox="0 0 24 24">
      <circle cx="11" cy="11" r="7"></circle>
      <line x1="21" x2="16.65" y1="21" y2="16.65"></line>
    </svg>

    {{-- Primary (tenant-colored) --}}
    <x-back::button :color="true" aria-label="{{ tenant_trans('tab_tax.new_registration') }}"
      on-click="isAddTaxOpen = true; resetTaxForm()" title="{{ tenant_trans('tab_tax.text_017') }}">
      <span class="mr-1">＋</span>{{ tenant_trans('lang.new_registration') }}
    </x-back::button>
  </div>
  <!-- Sort controls -->
  <div class="{{ $neutral['textMuted'] ?? 'text-gray-500' }} flex items-center gap-2 text-xs">
    <span>{{ tenant_trans('tab_tax.text_002') }}</span>
    <button :class="sortKey === 'name' ? 'font-semibold {{ $neutral['text'] ?? 'text-gray-900' }}' : ''"
      @click="sortKey='name'; sortAsc = (sortKey==='name') ? !sortAsc : true"
      class="{{ $focusRing200 ?? 'focus-visible:ring-2 focus-visible:ring-indigo-200' }} focus:outline-hidden inline-flex items-center gap-1 rounded-sm px-2 py-1 hover:bg-gray-100">{{ tenant_trans('tab_tax.text_003') }}<span
        x-text="sortKey==='name' ? (sortAsc ? '▲' : '▼') : ''"></span>
    </button>
    <button :class="sortKey === 'rate' ? 'font-semibold {{ $neutral['text'] ?? 'text-gray-900' }}' : ''"
      @click="sortKey='rate'; sortAsc = (sortKey==='rate') ? !sortAsc : true"
      class="{{ $focusRing200 ?? 'focus-visible:ring-2 focus-visible:ring-indigo-200' }} focus:outline-hidden inline-flex items-center gap-1 rounded-sm px-2 py-1 hover:bg-gray-100">{{ tenant_trans('tab_tax.text_004') }}<span
        x-text="sortKey==='rate' ? (sortAsc ? '▲' : '▼') : ''"></span>
    </button>
  </div>

  <!-- Live region for announcements -->
  <p aria-live="polite" class="sr-only" x-ref="live"></p>

  <!-- List Card -->
  <section
    class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs rounded-xl border border-gray-200 p-0 transition-shadow hover:shadow-md">

    <!-- Header row -->
    <div
      class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['panel'] ?? 'bg-white/90' }} {{ $neutral['textMuted'] ?? 'text-gray-500' }} sticky top-0 z-[1] grid grid-cols-12 gap-2 border-b px-4 py-2 text-xs font-medium"
      role="row">
      <div class="col-span-6" role="columnheader">{{ tenant_trans('tab_tax.text_005') }}</div>
      <div class="col-span-3" role="columnheader">{{ tenant_trans('tab_tax.text_006') }}</div>
      <div class="col-span-3" role="cell">
        <div class="text-sm text-gray-700"
          x-text="(Number(tax.tax_percentage) || 0).toLocaleString(undefined,{maximumFractionDigits:2}) + '%'"></div>
        <div class="mt-0.5 text-[11px] text-gray-400" x-text="taxRuleSummary(tax)"></div>
      </div>

      <div class="col-span-3 text-right md:text-center" role="columnheader">{{ tenant_trans('tab_tax.text_007') }}
      </div>
    </div>

    <!-- Scroll container with top/bottom fade mask -->
    <div class="relative">
      <div class="pointer-events-none absolute inset-x-0 top-0 h-4 bg-gradient-to-b from-white/80 to-transparent"></div>
      <div class="pointer-events-none absolute inset-x-0 bottom-0 h-4 bg-gradient-to-t from-white/80 to-transparent">
      </div>

      <div aria-label="{{ tenant_trans('tab_tax.text_018') }}" class="max-h-96 space-y-1 overflow-y-auto p-4"
        role="table">
        <!-- Loading skeleton -->
        <template x-if="isLoading">
          <div class="space-y-1">
            <template :key="i" x-for="i in 6">
              <div class="grid grid-cols-12 items-center gap-2 rounded-lg p-2">
                <div class="col-span-6 h-4 rounded-sm bg-gray-100"></div>
                <div class="col-span-3 h-4 rounded-sm bg-gray-100"></div>
                <div class="col-span-3 h-6 rounded-sm bg-gray-100"></div>
              </div>
            </template>
          </div>
        </template>

        <!-- Rows -->
        <template x-if="!isLoading && filtered.length">
          <template :key="tax?.tax_id ?? idx" x-for="(tax, idx) in filtered">
            <div :class="activeIndex === idx ? 'ring-2 {{ $focusRing200 ?? 'ring-indigo-200' }}' : ''"
              @mouseenter="activeIndex = idx" @mouseleave="activeIndex = -1"
              class="hover:{{ $surface['hover'] ?? 'bg-gray-50' }} grid grid-cols-12 items-center gap-2 rounded-lg p-2 transition"
              role="row">

              <!-- 名称 + Default pill -->
              <div class="col-span-6 flex items-center gap-2" role="cell">
                <div class="truncate text-sm font-medium text-gray-900" x-text="tax.tax_name"></div>
                <span
                  class="{{ $surface['bgMuted'] ?? 'bg-emerald-50' }} {{ $neutral['text'] ?? 'text-emerald-700' }} {{ $ring['200'] ?? 'ring-emerald-200' }} inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-[10px] font-semibold ring-1"
                  title="{{ tenant_trans('tab_tax.text_019') }}" x-show="isDefault(tax)">
                  <svg class="h-3 w-3" fill="currentColor" viewBox="0 0 20 20">
                    <path
                      d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.922-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.176 0l-2.8 2.034c-.785.57-1.84-.196-1.54-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.462a1 1 0 00.95-.69l1.07-3.292z" />
                  </svg>{{ tenant_trans('tab_tax.text_008') }}</span>
              </div>

              <!-- 税率 -->
              <div class="col-span-3 text-sm text-gray-700" role="cell"
                x-text="(Number(tax.tax_percentage) || 0).toLocaleString(undefined,{maximumFractionDigits:2}) + '%'">
              </div>

              <!-- 操作 -->
              <div class="col-span-3 flex items-center justify-end gap-1 sm:gap-2" role="cell">
                <!-- Default toggle (star) -->
                <button
                  :class="isDefault(tax) ?
                      'opacity-60 cursor-not-allowed {{ $neutral['text'] ?? 'text-yellow-600' }}' :
                      '{{ $neutral['textMuted'] ?? 'text-gray-400' }} hover:text-yellow-500'"
                  :disabled="isDefault(tax)"
                  @click="if(!isDefault(tax)){ setDefaultTax(tax); announce('{{ tenant_trans('tab_tax.default_updated_announce') }}'); }"
                  aria-label="{{ tenant_trans('tab_tax.text_020') }}"
                  class="{{ $focusRing200 ?? 'focus-visible:ring-indigo-200' }} focus:outline-hidden inline-flex rounded-full p-1 focus-visible:ring-2"
                  title="{{ tenant_trans('tab_tax.text_021') }}">
                  <svg class="h-5 w-5" viewBox="0 0 20 20">
                    <path
                      d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.922-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.176 0l-2.8 2.034c-.785.57-1.84-.196-1.54-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.462a1 1 0 00.95-.69l1.07-3.292z"
                      fill="currentColor" x-show="isDefault(tax)" />
                    <path
                      d="M10 15l-5.878 3.09L5.5 11.545 1 7.41l6.061-.882L10 1l2.939 5.528L19 7.41l-4.5 4.135 1.378 6.545z"
                      fill="none" stroke-width="1.5" stroke="currentColor" x-show="!isDefault(tax)" />
                  </svg>
                </button>

                <!-- Edit -->
                <button @click="startEditTax(tax)" aria-label="{{ tenant_trans('tab_tax.edit') }}"
                  class="{{ $focusRing200 ?? 'focus-visible:ring-indigo-200' }} focus:outline-hidden inline-flex items-center rounded-md px-2 py-1 text-sm text-gray-600 hover:bg-gray-100 focus-visible:ring-2"
                  title="{{ tenant_trans('tab_tax.edit') }}">
                  <svg class="mr-1 h-4 w-4" fill="none" stroke-width="2" stroke="currentColor"
                    viewBox="0 0 24 24">
                    <path d="M16.862 3.487a2.5 2.5 0 1 1 3.535 3.535L8.5 19.92l-4 1 1-4L16.862 3.487z"
                      stroke-linecap="round" stroke-linejoin="round" />
                  </svg>{{ tenant_trans('tab_tax.edit') }}</button>

                <!-- Delete -->
                <button :disabled="isDefault(tax)"
                  @click="if(confirm('{{ tenant_trans('tab_tax.delete_confirm_msg') }}'.replace(':name', tax.tax_name))){ deleteTax(tax.tax_id); announce('{{ tenant_trans('tab_tax.deleted_announce') }}'); }"
                  aria-label="{{ tenant_trans('tab_tax.delete') }}"
                  class="focus:outline-hidden inline-flex items-center rounded-md px-2 py-1 text-sm text-red-600 hover:bg-red-50 focus-visible:ring-2 focus-visible:ring-red-200 disabled:pointer-events-none disabled:opacity-50"
                  title="{{ tenant_trans('tab_tax.delete') }}"
                  x-show="!isDefault(tax)">{{ tenant_trans('tab_tax.delete') }}</button>
              </div>
            </div>
          </template>
        </template>

        <!-- Empty -->
        <template x-if="!isLoading && !filtered.length">
          <div class="py-12 text-center">
            <p class="{{ $neutral['textMuted'] ?? 'text-gray-500' }} mb-3 text-sm">
              {{ tenant_trans('lang.no_setting') }} / {{ tenant_trans('tab_tax.no_match') }}
            </p>
            <x-back::button :color="true" on-click="isAddTaxOpen = true; resetTaxForm()">
              ＋ {{ tenant_trans('lang.new_registration') }}
            </x-back::button>
          </div>
        </template>
      </div>
    </div>
  </section>

  @include('tenant.Back.modals.tax.edit')
</div>
