{{-- resources/views/tenant/Back/tabs/security/holiday_settings.blade.php --}}
<div class="space-y-8" data-tab="holiday_settings" x-cloak x-show="currentTab === 'holiday_settings'">
  <section
    class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs rounded-xl border border-gray-200 p-6 transition-shadow hover:shadow-md">

    {{-- Header --}}
    <header class="mb-5 flex items-start justify-between gap-4">
      <div class="flex items-center gap-3">
        <div class="grid h-10 w-10 place-items-center rounded-xl bg-amber-50 text-amber-600">
          <i class="fas fa-calendar-days"></i>
        </div>
        <div>
          <h2 class="text-xl font-semibold text-gray-900">{{ tenant_trans('tab_holiday_settings.text_001') }}</h2>
          <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-1 text-sm">
            {{ tenant_trans('tab_holiday_settings.text_002') }}</p>
        </div>
      </div>
      {{-- Global Warning --}}
      <div
        class="mb-4 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900 ring-1 ring-amber-200">
        <div class="flex items-start gap-3">
          <i class="fas fa-triangle-exclamation mt-0.5 text-amber-600"></i>
          <div>
            <p class="font-semibold">{{ tenant_trans('tab_holiday_settings.text_003') }}</p>
            <p class="mt-1 leading-relaxed">{{ tenant_trans('tab_holiday_settings.text_004') }}<span
                class="font-semibold underline">{{ tenant_trans('tab_holiday_settings.text_005') }}</span>{{ tenant_trans('tab_holiday_settings.text_006') }}<br>{{ tenant_trans('tab_holiday_settings.text_007') }}
            </p>
          </div>
        </div>
      </div>

      {{-- Actions --}}
      <div class="flex flex-wrap items-center gap-2">
        <x-back::button :ghost="true" @click="holidaySettings.openImport()"
          icon="fas fa-file-import">{{ tenant_trans('tab_holiday_settings.text_008') }}</x-back::button>
        <x-back::button :ghost="true" @click="holidaySettings.exportJson()"
          icon="fas fa-file-export">{{ tenant_trans('tab_holiday_settings.text_009') }}</x-back::button>
        <x-back::button :ghost="true" @click="holidaySettings.applyNationalJPNextYear()"
          icon="fas fa-wand-magic-sparkles">
          <span
            x-text="'{{ tenant_trans('tab_holiday_settings.apply_jp_next_year') }}'.replace(':year', holidaySettings.nextYear())"></span>
        </x-back::button>

        <x-back::button :color="true" @click="holidaySettings.save()" icon="fas fa-floppy-disk"
          x-bind:disabled="holidaySettings.ui.saving || !holidaySettings.ui.dirty">{{ tenant_trans('tab_holiday_settings.save') }}</x-back::button>
      </div>
    </header>

    {{-- Meta / Summary --}}
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-12">
      <div class="rounded-lg border border-gray-200 p-4 lg:col-span-4">
        <div class="mb-3 flex items-center justify-between">
          <div class="text-sm font-semibold text-gray-900">{{ tenant_trans('tab_holiday_settings.text_011') }}</div>
          <span class="text-xs text-gray-500" x-show="holidaySettings.ui.dirty">
            <i class="fas fa-circle mr-1 text-amber-500"></i>{{ tenant_trans('tab_holiday_settings.text_012') }}</span>
        </div>

        <div class="grid grid-cols-1 gap-3">
          <div>
            <label
              class="mb-1 block text-xs font-medium text-gray-700">{{ tenant_trans('tab_holiday_settings.text_013') }}</label>
            <input @input="holidaySettings.markDirty()"
              class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm" placeholder="JP"
              x-model="holidaySettings.meta.country" />
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div>
              <label
                class="mb-1 block text-xs font-medium text-gray-700">{{ tenant_trans('tab_holiday_settings.text_014') }}</label>
              <input @input="holidaySettings.markDirty()"
                class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm" type="number"
                x-model.number="holidaySettings.meta.year" />
            </div>
            <div>
              <label class="mb-1 block text-xs font-medium text-gray-700">TZ</label>
              <input @input="holidaySettings.markDirty()"
                class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm" placeholder="Asia/Tokyo"
                x-model="holidaySettings.meta.timezone" />
            </div>
          </div>

          <div>
            <label
              class="mb-1 block text-xs font-medium text-gray-700">{{ tenant_trans('tab_holiday_settings.text_015') }}</label>
            <input @input="holidaySettings.markDirty()"
              class="w-full rounded-md border border-gray-300 px-3 py-2 text-sm" placeholder="YYYY-MM-DD"
              x-model="holidaySettings.meta.date_format" />
          </div>

          <div class="rounded-md bg-gray-50 p-3 text-xs text-gray-700">
            <div class="flex items-center justify-between">
              <span>{{ tenant_trans('tab_holiday_settings.text_016') }}</span>
              <span class="font-semibold" x-text="holidaySettings.count()"></span>
            </div>
            <div class="mt-2 flex items-center justify-between">
              <span>{{ tenant_trans('tab_holiday_settings.text_017') }}</span>
              <span class="font-semibold" x-text="holidaySettings.issues.duplicateDates || 0"></span>
            </div>
            <div class="mt-2 flex items-center justify-between">
              <span>{{ tenant_trans('tab_holiday_settings.text_018') }}</span>
              <span class="font-semibold" x-text="holidaySettings.issues.invalidDates || 0"></span>
            </div>
          </div>
        </div>
      </div>

      {{-- Calendar --}}
      <div class="rounded-lg border border-gray-200 p-4 lg:col-span-8">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
          <div class="flex items-center gap-2">
            <button @click="holidaySettings.calPrev()"
              class="rounded-md border border-gray-200 px-3 py-1.5 text-sm hover:bg-gray-50">
              <i class="fas fa-angle-left mr-1"></i>{{ tenant_trans('tab_holiday_settings.text_019') }}</button>
            <button @click="holidaySettings.calToday()"
              class="rounded-md border border-gray-200 px-3 py-1.5 text-sm hover:bg-gray-50">{{ tenant_trans('tab_holiday_settings.text_020') }}</button>
            <button @click="holidaySettings.calNext()"
              class="rounded-md border border-gray-200 px-3 py-1.5 text-sm hover:bg-gray-50">{{ tenant_trans('tab_holiday_settings.text_021') }}<i
                class="fas fa-angle-right ml-1"></i>
            </button>
          </div>

          <div class="text-sm font-semibold text-gray-900">
            <span x-text="holidaySettings.calLabel()"></span>
          </div>

          <div class="flex items-center gap-2">
            <label class="text-xs text-gray-500">{{ tenant_trans('tab_holiday_settings.text_022') }}</label>
            <input class="h-4 w-4" type="checkbox" x-model="holidaySettings.ui.colorWeekends" />
            <div class="w-px self-stretch bg-gray-200"></div>
            <button @click="holidaySettings.openAdd()"
              class="rounded-md bg-emerald-50 px-3 py-1.5 text-sm font-semibold text-emerald-700 hover:bg-emerald-100">
              <i class="fas fa-plus mr-1"></i>{{ tenant_trans('tab_holiday_settings.add') }}</button>
          </div>
        </div>

        {{-- Calendar Grid --}}
        <div class="grid grid-cols-7 gap-1 text-xs">
          <template :key="d" x-for="d in holidaySettings.weekdays">
            <div class="py-2 text-center font-semibold text-gray-600" x-text="d"></div>
          </template>

          <template :key="cell.key" x-for="cell in holidaySettings.calendarCells()">
            <button :class="holidaySettings.calCellClass(cell)" @click="holidaySettings.onCalClick(cell)"
              class="group relative rounded-md border border-gray-200 px-2 py-2 text-left hover:bg-gray-50"
              type="button">
              <div class="flex items-start justify-between gap-2">
                <div :class="cell.inMonth ? 'text-gray-900' : 'text-gray-400'" class="text-xs font-semibold"
                  x-text="cell.day"></div>

                <template x-if="cell.isHoliday">
                  <span
                    class="inline-flex items-center rounded-full bg-red-50 px-2 py-0.5 text-[10px] font-semibold text-red-700 ring-1 ring-red-200">{{ tenant_trans('tab_holiday_settings.text_024') }}</span>
                </template>
              </div>

              <div class="mt-1">
                <template x-if="cell.isHoliday">
                  <div class="line-clamp-2 text-[11px] text-gray-700" x-text="cell.holiday?.name_ja"></div>
                </template>
                <template x-if="!cell.isHoliday">
                  <div class="text-[11px] text-gray-400 group-hover:text-gray-500">
                    {{ tenant_trans('tab_holiday_settings.text_025') }}</div>
                </template>
              </div>
            </button>
          </template>
        </div>

        <div class="mt-3 text-xs text-gray-500">
          <i class="fas fa-circle mr-1 text-red-500"></i>{{ tenant_trans('tab_holiday_settings.text_026') }}<span
            class="ml-3"><i
              class="fas fa-keyboard mr-1"></i>{{ tenant_trans('tab_holiday_settings.text_027') }}</span>
        </div>
      </div>
    </div>

    {{-- List / Filters --}}
    <div class="mt-6 rounded-lg border border-gray-200 p-4">
      <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-3">
          <div>
            <label
              class="mb-1 block text-xs font-medium text-gray-700">{{ tenant_trans('tab_holiday_settings.search') }}</label>
            <input class="w-72 max-w-full rounded-md border border-gray-300 px-3 py-2 text-sm"
              placeholder="{{ tenant_trans('tab_holiday_settings.text_056') }}"
              x-model.debounce.250ms="holidaySettings.ui.q" />
          </div>

          <div>
            <label
              class="mb-1 block text-xs font-medium text-gray-700">{{ tenant_trans('tab_holiday_settings.text_029') }}</label>
            <select class="rounded-md border border-gray-200 px-3 py-2 text-sm" x-model="holidaySettings.ui.type">
              <option value="">{{ tenant_trans('tab_holiday_settings.all') }}</option>
              <option value="national_holiday">{{ tenant_trans('tab_holiday_settings.text_031') }}</option>
              <option value="substitute_holiday">{{ tenant_trans('tab_holiday_settings.text_032') }}</option>
              <option value="custom">{{ tenant_trans('tab_holiday_settings.text_033') }}</option>
            </select>
          </div>

          <div>
            <label
              class="mb-1 block text-xs font-medium text-gray-700">{{ tenant_trans('tab_holiday_settings.text_034') }}</label>
            <select class="rounded-md border border-gray-200 px-3 py-2 text-sm" x-model="holidaySettings.ui.sort">
              <option value="date_asc">{{ tenant_trans('tab_holiday_settings.text_035') }}</option>
              <option value="date_desc">{{ tenant_trans('tab_holiday_settings.text_036') }}</option>
              <option value="name_ja_asc">{{ tenant_trans('tab_holiday_settings.text_037') }}</option>
              <option value="name_ja_desc">{{ tenant_trans('tab_holiday_settings.text_038') }}</option>
            </select>
          </div>
        </div>

        <div class="flex items-center gap-2">
          <x-back::button :ghost="true" @click="holidaySettings.clearQuery"
            icon="fas fa-eraser">{{ tenant_trans('tab_holiday_settings.clear') }}</x-back::button>
          <x-back::button :ghost="true" @click="holidaySettings.openAdd"
            icon="fas fa-plus">{{ tenant_trans('tab_holiday_settings.add') }}</x-back::button>
        </div>
      </div>

      {{-- Table --}}
      <div class="max-h-[45vh] overflow-auto rounded-lg border">
        <table class="min-w-full text-sm">
          <thead class="{{ $surface['panel'] ?? 'bg-gray-50' }} sticky top-0 z-10 text-left">
            <tr class="{{ $divideStrong ?? '' }}">
              <th class="px-4 py-3 font-semibold">{{ tenant_trans('tab_holiday_settings.date') }}</th>
              <th class="px-4 py-3 font-semibold">{{ tenant_trans('tab_holiday_settings.text_041') }}</th>
              <th class="px-4 py-3 font-semibold">{{ tenant_trans('tab_holiday_settings.name_en_label') }}</th>
              <th class="px-4 py-3 font-semibold">{{ tenant_trans('tab_holiday_settings.type_label') }}</th>
              <th class="px-4 py-3 font-semibold">Rule / Substitute</th>
              <th class="w-[160px] px-4 py-3 font-semibold">{{ tenant_trans('tab_holiday_settings.text_042') }}</th>
            </tr>
          </thead>
          <tbody>
            <tr x-show="(holidaySettings.filteredRows()?.length||0)===0">
              <td class="px-4 py-10 text-center text-gray-500" colspan="6">
                {{ tenant_trans('tab_holiday_settings.text_043') }}</td>
            </tr>

            <template :key="r.date" x-for="r in holidaySettings.filteredRows()">
              <tr class="hover:bg-gray-50">
                <td class="px-4 py-2 font-mono" x-text="r.date"></td>
                <td class="px-4 py-2" x-text="r.name_ja"></td>
                <td class="px-4 py-2 text-gray-700" x-text="r.name_en || '-'"></td>
                <td class="px-4 py-2">
                  <span :class="holidaySettings.typePillClass(r.type)" class="rounded-full px-2 py-0.5 text-xs ring-1"
                    x-text="r.type"></span>
                </td>
                <td class="px-4 py-2 text-xs text-gray-600">
                  <div x-show="!!r.rule">{{ tenant_trans('tab_holiday_settings.rule_label') }} <span
                      class="font-mono" x-text="r.rule"></span></div>
                  <div x-show="!!r.substitute_for">{{ tenant_trans('tab_holiday_settings.for_label') }} <span
                      class="font-mono" x-text="r.substitute_for"></span>
                  </div>
                </td>
                <td class="px-4 py-2">
                  <div class="flex items-center gap-2">
                    <button @click="holidaySettings.openEdit(r.date)"
                      class="text-xs font-semibold text-emerald-700 hover:underline">{{ tenant_trans('tab_holiday_settings.edit') }}</button>
                    <button @click="holidaySettings.remove(r.date)"
                      class="text-xs font-semibold text-red-600 hover:underline">{{ tenant_trans('tab_holiday_settings.delete') }}</button>
                  </div>
                </td>
              </tr>
            </template>
          </tbody>
        </table>
      </div>

      <div class="mt-3 text-xs text-gray-500">
        <i class="fas fa-triangle-exclamation mr-1"></i>{{ tenant_trans('tab_holiday_settings.text_046') }}
      </div>
    </div>

    {{-- Modal: Add/Edit — same UX as workflow create: teleport, header, scrollable body, sticky footer --}}
    @php
      $theme = $theme ?? [];
      $focusRing = $theme['focus_ring'] ?? 'focus-visible:ring-2 focus-visible:ring-offset-2';
      $bg = $bg ?? ($theme['bg'] ?? []);
      $text = $text ?? ($theme['text'] ?? []);
    @endphp
    <template x-teleport="body">
      <div @click.self="holidaySettings.closeModal()" @keydown.escape.window="holidaySettings.closeModal()"
        aria-labelledby="holiday-modal-title" aria-modal="true"
        class="fixed inset-0 z-[9999] flex items-center justify-center px-3 pb-8 pt-20 sm:px-6 lg:pl-64 lg:pr-10"
        role="dialog" tabindex="-1" x-cloak x-show="holidaySettings.ui.modalOpen"
        x-transition:enter-end="opacity-100 translate-y-0 translate-x-0"
        x-transition:enter-start="opacity-0 translate-y-2 md:translate-y-0 md:translate-x-4"
        x-transition:enter="duration-200 ease-out"
        x-transition:leave-end="opacity-0 translate-y-2 md:translate-y-0 md:translate-x-4"
        x-transition:leave-start="opacity-100 translate-y-0 translate-x-0" x-transition:leave="duration-150 ease-in"
        x-trap.noscroll="holidaySettings.ui.modalOpen">

        <div
          class="{{ $surface['card'] ?? 'bg-white' }} relative flex max-h-[90vh] w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-gray-200 shadow-2xl transition-all will-change-transform">

          {{-- Header --}}
          <div
            class="{{ $neutral['border'] ?? 'border-gray-200' }} flex shrink-0 items-center justify-between border-b bg-white px-5 py-4">
            <div class="flex items-center gap-3">
              <div
                class="{{ $bg['50'] ?? 'bg-amber-50' }} flex h-10 w-10 shrink-0 items-center justify-center rounded-xl">
                <svg aria-hidden="true" class="{{ $text['600'] ?? 'text-amber-600' }} h-5 w-5" fill="currentColor"
                  viewBox="0 0 24 24">
                  <path
                    d="M19 4h-1V2h-2v2H8V2H6v2H5c-1.11 0-1.99.9-1.99 2L3 20c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 16H5V9h14v11zM9 11H7v2h2v-2zm4 0h-2v2h2v-2zm4 0h-2v2h2v-2z" />
                </svg>
              </div>
              <div>
                <h2 class="text-base font-semibold text-gray-900" id="holiday-modal-title"
                  x-text="holidaySettings.ui.editingDate ? '{{ tenant_trans('tab_holiday_settings.edit_title') }}' : '{{ tenant_trans('tab_holiday_settings.add_title') }}'">
                </h2>
                <p class="{{ $neutral['textMuted'] ?? 'text-gray-500' }} text-xs">
                  {{ tenant_trans('tab_holiday_settings.text_047') }}</p>
              </div>
            </div>
            <x-back::button :on-click="'holidaySettings.closeModal()'" :tone="'neutral'"
              aria-label="{{ tenant_trans('tab_holiday_settings.cancel') }}"
              class="{{ $focusRing }} focus:outline-hidden h-9 w-9 shrink-0 rounded-lg p-0" type="button">
              <svg aria-hidden="true" class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24">
                <path
                  d="M13.41 12l4.3-4.29a1 1 0 1 0-1.42-1.42L12 10.59 7.71 6.29a1 1 0 1 0-1.42 1.42L10.59 12l-4.3 4.29a1 1 0 0 0 1.42 1.42L12 13.41l4.29 4.3a1 1 0 0 0 1.42-1.42Z" />
              </svg>
            </x-back::button>
          </div>

          {{-- Body (scrollable) --}}
          <div class="min-h-0 flex-1 overflow-y-auto text-sm" style="-webkit-overflow-scrolling: touch;">
            <div class="space-y-5 p-4 lg:p-6">
              <section class="space-y-4 rounded-xl border border-gray-200 bg-gray-50/50 p-4 lg:p-5">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-gray-500">
                  {{ tenant_trans('tab_holiday_settings.text_047') }}</h3>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-12">
                  <div class="md:col-span-4">
                    <label
                      class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium">{{ tenant_trans('tab_holiday_settings.date') }}</label>
                    <x-back::input type="date" x-model="holidaySettings.form.date" />
                    <p class="mt-1 text-xs text-red-600" x-show="holidaySettings.formErrors.date"
                      x-text="holidaySettings.formErrors.date"></p>
                  </div>
                  <div class="md:col-span-4">
                    <label
                      class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium">{{ tenant_trans('tab_holiday_settings.type_label') }}</label>
                    <select
                      class="{{ $focusRing }} h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200"
                      x-model="holidaySettings.form.type">
                      <option value="national_holiday">national_holiday</option>
                      <option value="substitute_holiday">substitute_holiday</option>
                      <option value="custom">custom</option>
                    </select>
                  </div>
                  <div class="md:col-span-4">
                    <label
                      class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium">{{ tenant_trans('tab_holiday_settings.substitute_for_label') }}</label>
                    <x-back::input class="font-mono" placeholder="YYYY-MM-DD"
                      x-model="holidaySettings.form.substitute_for" />
                  </div>
                </div>
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                  <div>
                    <label
                      class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium">{{ tenant_trans('tab_holiday_settings.text_048') }}</label>
                    <x-back::input x-model="holidaySettings.form.name_ja" />
                    <p class="mt-1 text-xs text-red-600" x-show="holidaySettings.formErrors.name_ja"
                      x-text="holidaySettings.formErrors.name_ja"></p>
                  </div>
                  <div>
                    <label
                      class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium">{{ tenant_trans('tab_holiday_settings.name_en_label') }}</label>
                    <x-back::input x-model="holidaySettings.form.name_en" />
                  </div>
                </div>
                <div>
                  <label
                    class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium">{{ tenant_trans('tab_holiday_settings.rule_label') }}</label>
                  <x-back::input class="font-mono" placeholder="e.g. Second Monday of January"
                    x-model="holidaySettings.form.rule" />
                </div>
              </section>
              <div class="rounded-xl border border-gray-200 bg-gray-50/50 p-4 text-xs text-gray-600">
                <div class="mb-1 font-semibold text-gray-700">{{ tenant_trans('tab_holiday_settings.text_049') }}
                </div>
                <pre class="whitespace-pre-wrap break-words" x-text="holidaySettings.previewJson()"></pre>
              </div>
            </div>
          </div>

          {{-- Footer --}}
          <div
            class="{{ $neutral['border'] ?? 'border-gray-200' }} flex shrink-0 items-center justify-end gap-3 border-t bg-white px-5 py-4">
            <x-back::button :on-click="'holidaySettings.closeModal()'" :tone="'neutral'" class="{{ $focusRing }} focus:outline-hidden"
              type="button">
              {{ tenant_trans('tab_holiday_settings.cancel') }}
            </x-back::button>
            <template x-if="holidaySettings.ui.editingDate">
              <x-back::button :on-click="'holidaySettings.remove(holidaySettings.ui.editingDate, true)'" :tone="'danger'" class="{{ $focusRing }} focus:outline-hidden"
                type="button">
                {{ tenant_trans('tab_holiday_settings.delete') }}
              </x-back::button>
            </template>
            <x-back::button :color="true" :on-click="'holidaySettings.submitModal()'" class="{{ $focusRing }} focus:outline-hidden"
              type="button">
              {{ tenant_trans('tab_holiday_settings.text_051') }}
            </x-back::button>
          </div>
        </div>
      </div>
    </template>

    {{-- Modal: Import JSON --}}
    <template x-if="holidaySettings.ui.importOpen">
      <div class="fixed inset-0 z-[70] flex items-center justify-center p-4">
        <div @click="holidaySettings.closeImport()" class="absolute inset-0 bg-black/40"></div>

        <div class="relative w-full max-w-3xl rounded-xl bg-white shadow-xl">
          <div class="flex items-start justify-between border-b p-4">
            <div>
              <div class="text-lg font-semibold text-gray-900">{{ tenant_trans('tab_holiday_settings.text_052') }}
              </div>
              <div class="mt-1 text-xs text-gray-500">{{ tenant_trans('tab_holiday_settings.text_053') }}</div>
            </div>
            <button @click="holidaySettings.closeImport()" class="rounded-md px-2 py-1 hover:bg-gray-50">
              <i class="fas fa-xmark"></i>
            </button>
          </div>

          <div class="space-y-3 p-4">
            <textarea class="h-64 w-full rounded-md border border-gray-300 p-3 font-mono text-xs"
              placeholder='{"meta": {...}, "holidays": {...}}' x-model="holidaySettings.ui.importText"></textarea>

            <div class="rounded-md bg-amber-50 p-3 text-xs text-amber-800 ring-1 ring-amber-200">
              <i class="fas fa-triangle-exclamation mr-1"></i>{{ tenant_trans('tab_holiday_settings.text_054') }}
            </div>
          </div>

          <div class="flex items-center justify-between border-t p-4">
            <button @click="holidaySettings.closeImport()"
              class="rounded-md px-3 py-2 text-sm hover:bg-gray-50">{{ tenant_trans('tab_holiday_settings.cancel') }}</button>
            <button @click="holidaySettings.applyImport()"
              class="rounded-md bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">{{ tenant_trans('tab_holiday_settings.text_055') }}</button>
          </div>
        </div>
      </div>
    </template>

  </section>
</div>
