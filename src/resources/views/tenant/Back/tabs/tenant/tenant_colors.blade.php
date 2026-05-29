{{-- カラープレビュー（直接キー & 日本語UI｜自動保存 / axios 版） --}}
<div data-tab="tenant_colors" x-cloak x-show="currentTab === 'tenant_colors'">
  @php
    use App\Enums\TenantContextKey as TCK;
    use App\Http\Facades\TenantContext;

    // 現在値（直接キー）。BUTTON_COLOR は primary のフォールバックとして使用。
    $initial = [
        'primary' =>
            TenantContext::get(TCK::BRAND_PRIMARY->value) ??
            (TenantContext::get(TCK::BUTTON_COLOR->value) ?? 'bg-emerald-600'),
        'accent' => TenantContext::get(TCK::BRAND_ACCENT->value) ?? 'bg-indigo-500',
        'success' => TenantContext::get(TCK::STATUS_SUCCESS->value) ?? 'bg-emerald-600',
        'warning' => TenantContext::get(TCK::STATUS_WARNING->value) ?? 'bg-amber-500',
        'danger' => TenantContext::get(TCK::STATUS_DANGER->value) ?? 'bg-rose-600',
        'info' => TenantContext::get(TCK::STATUS_INFO->value) ?? 'bg-sky-600',
        'surface' => TenantContext::get(TCK::UI_SURFACE_BASE->value) ?? 'bg-white',
        'header' =>
            TenantContext::get(TCK::UI_HEADER_BG->value) ??
            (TenantContext::get(TCK::BRAND_PRIMARY->value) ??
                (TenantContext::get(TCK::BUTTON_COLOR->value) ?? 'bg-emerald-600')),
    ];

    // セグメント（編集対象）
    $segments = [
        [
            'key' => 'primary',
            'label' => tenant_trans('tab_tenant_colors.segment_primary_label'),
            'desc' => tenant_trans('tab_tenant_colors.segment_primary_desc'),
        ],
        [
            'key' => 'accent',
            'label' => tenant_trans('tab_tenant_colors.segment_accent_label'),
            'desc' => tenant_trans('tab_tenant_colors.segment_accent_desc'),
        ],
        [
            'key' => 'success',
            'label' => tenant_trans('tab_tenant_colors.segment_success_label'),
            'desc' => tenant_trans('tab_tenant_colors.segment_success_desc'),
        ],
        [
            'key' => 'warning',
            'label' => tenant_trans('tab_tenant_colors.segment_warning_label'),
            'desc' => tenant_trans('tab_tenant_colors.segment_warning_desc'),
        ],
        [
            'key' => 'danger',
            'label' => tenant_trans('tab_tenant_colors.segment_danger_label'),
            'desc' => tenant_trans('tab_tenant_colors.segment_danger_desc'),
        ],
        [
            'key' => 'info',
            'label' => tenant_trans('tab_tenant_colors.segment_info_label'),
            'desc' => tenant_trans('tab_tenant_colors.segment_info_desc'),
        ],
        [
            'key' => 'surface',
            'label' => tenant_trans('tab_tenant_colors.segment_surface_label'),
            'desc' => tenant_trans('tab_tenant_colors.segment_surface_desc'),
        ],
        [
            'key' => 'header',
            'label' => tenant_trans('tab_tenant_colors.segment_header_label'),
            'desc' => tenant_trans('tab_tenant_colors.segment_header_desc'),
        ],
    ];

    // カラーパレット定義（グループ化用）
    $colorGroups = [
        'Grayscale' => ['slate', 'gray', 'zinc', 'neutral', 'stone'],
        'Red & Orange' => ['red', 'orange', 'amber'],
        'Yellow & Lime' => ['yellow', 'lime'],
        'Green & Teal' => ['green', 'emerald', 'teal'],
        'Cyan & Blue' => ['cyan', 'sky', 'blue'],
        'Indigo & Violet' => ['indigo', 'violet', 'purple'],
        'Pink & Rose' => ['fuchsia', 'pink', 'rose'],
        'Gradients' => ['gradient'],
        'Base' => ['white', 'black', 'transparent'],
    ];

    // Gradient definitions
    $gradients = [
        'bg-gradient-to-r from-purple-400 via-pink-500 to-red-500',
        'bg-gradient-to-r from-green-400 to-blue-500',
        'bg-gradient-to-r from-pink-500 via-red-500 to-yellow-500',
        'bg-gradient-to-r from-indigo-500 via-purple-500 to-pink-500',
        'bg-gradient-to-r from-cyan-400 to-blue-500',
        'bg-gradient-to-r from-sky-400 to-indigo-500',
        'bg-gradient-to-r from-emerald-400 to-cyan-500',
        'bg-gradient-to-r from-yellow-400 to-orange-500',
        'bg-gradient-to-r from-red-500 to-pink-500',
        'bg-gradient-to-r from-blue-500 to-cyan-500',
        'bg-gradient-to-r from-violet-500 to-purple-500',
        'bg-gradient-to-r from-teal-400 to-emerald-500',
        'bg-gradient-to-br from-purple-600 via-pink-600 to-blue-600',
        'bg-gradient-to-br from-green-300 via-blue-500 to-purple-600',
        'bg-gradient-to-br from-red-200 via-red-300 to-yellow-200',
        'bg-gradient-to-tl from-indigo-900 via-indigo-400 to-indigo-900',
        'bg-gradient-to-tr from-rose-400 via-fuchsia-500 to-indigo-500',
        'bg-gradient-to-bl from-amber-200 via-orange-300 to-red-400',
    ];

    // フラットなリストも生成（検索用など）
    $defaultBg = ['bg-inherit', 'bg-current', 'bg-transparent', 'bg-black', 'bg-white'];
    $steps = ['50', '100', '200', '300', '400', '500', '600', '700', '800', '900', '950'];

    // 全色生成
    foreach ($colorGroups as $group => $hues) {
        foreach ($hues as $hue) {
            if (in_array($hue, ['white', 'black', 'transparent', 'gradient'])) {
                continue;
            }
            foreach ($steps as $step) {
                $defaultBg[] = "bg-{$hue}-{$step}";
            }
        }
    }

    // Add gradients to the list
    foreach ($gradients as $gradient) {
        $defaultBg[] = $gradient;
    }

    $generated = [];
    $bgColors = $defaultBg;

    // 保存先 URL
    $tenantId = isset($id) ? $id : 1;
    $saveUrl = url("/api/backend/{$tenant_name}/tenant/{$tenantId}/colors");
  @endphp

  <div class="space-y-8 p-6" x-data="{
      q: '',
      filterHue: '',
      colorGroups: @js($colorGroups),
      gradients: @js($gradients),
      hues: ['red', 'orange', 'amber', 'yellow', 'lime', 'green', 'emerald', 'teal', 'cyan', 'sky', 'blue', 'indigo', 'violet', 'purple', 'fuchsia', 'pink', 'rose', 'slate', 'gray', 'zinc', 'neutral', 'stone', 'black', 'white', 'custom', 'transparent', 'current', 'inherit', 'gradient'],
      segments: @js($segments),
      values: @js($initial),
      currentToken: 'primary',
      selectedColor: @js($initial['primary']),
      saving: false,
      saveMsg: '',
      saveUrl: @js($saveUrl),
      debounceId: null,
  
      hueFrom(c) { const m = String(c).match(/^bg-([a-z0-9-]+)/i); return m ? m[1] : (String(c).includes('custom') ? 'custom' : ''); },
      stepFrom(c) { const m = String(c).match(/-(\d{2,3})$/); return m ? m[1] : ''; },
      isLight(c) { if (!c) return true; if (/^bg-black$/.test(c)) return false; if (/white|transparent|inherit|current/.test(c)) return true; return ['', '50', '100', '200', '300', '400'].includes(this.stepFrom(c)); },
      textClassFor(c) { return this.isLight(c) ? 'text-gray-900' : 'text-white'; },
      ringClassFor(c) { const h = this.hueFrom(c); return (/^(white|black|transparent|current|inherit|custom)/.test(h)) ? 'focus-visible:ring-indigo-500' : `focus-visible:ring-${h}-500`; },
      matches(c) { const h = this.hueFrom(c); if (this.filterHue && h !== this.filterHue) return false; if (this.q && !String(c).toLowerCase().includes(this.q.toLowerCase())) return false; return true; },
  
      // グループ内の色を生成するヘルパー
      colorsInGroup(groupName) {
          const hues = this.colorGroups[groupName];
          let colors = [];
  
          if (groupName === 'Base') {
              return ['bg-white', 'bg-black', 'bg-transparent', 'bg-inherit', 'bg-current'];
          }
  
          if (groupName === 'Gradients') {
              return this.gradients.filter(c => this.matches(c));
          }
  
          hues.forEach(hue => {
              ['50', '100', '200', '300', '400', '500', '600', '700', '800', '900', '950'].forEach(step => {
                  colors.push(`bg-${hue}-${step}`);
              });
          });
          return colors.filter(c => this.matches(c));
      },
  
      async pushSave(token, value) {
          if (!window.axios) { this.saveMsg = window.langs('tab_tenant_colors.axios_not_loaded'); return; }
          try {
              this.saving = true;
              this.saveMsg = '';
              await window.axios.post(
                  this.saveUrl, { token, value, _method: 'PUT', }, {
                      headers: {
                          'Content-Type': 'application/json',
                          'X-Requested-With': 'XMLHttpRequest',
                      },
                  }
              );
              this.values[token] = value;
              if (token === 'header') {
                  const headerEl = document.querySelector('header');
                  if (headerEl) {
                      [...headerEl.classList].forEach(c => { if (c.startsWith('bg-')) headerEl.classList.remove(c); });
                      headerEl.classList.add(value);
                  }
              }
              this.saveMsg = window.langs('tab_tenant_colors.saved_msg');
              setTimeout(() => { this.saveMsg = ''; }, 1500);
          } catch (e) {
              const msg = e?.response?.data?.message ?? e?.message ?? window.langs('tab_tenant_colors.save_failed_msg');
              this.saveMsg = msg;
          } finally {
              this.saving = false;
          }
      },
  
      queueSave() {
          clearTimeout(this.debounceId);
          this.debounceId = setTimeout(() => this.pushSave(this.currentToken, this.selectedColor), 500); // デバウンスを少し長めに
      },
  
      select(c) {
          this.selectedColor = c;
          this.$dispatch('color-selected', { token: this.currentToken, value: c });
          this.queueSave();
      },
      switchToken(t) {
          this.currentToken = t;
          this.selectedColor = this.values[t] || 'bg-emerald-600';
      },
      applySelectedToToken(t) {
          // 他トークンへ適用 → すぐ保存
          this.pushSave(t, this.selectedColor);
      }
  }">

    {{-- ヘッダーエリア --}}
    <div class="flex flex-col gap-4 border-b border-gray-100 pb-6 md:flex-row md:items-start md:justify-between">
      <div>
        <h2 class="text-2xl font-bold tracking-tight text-gray-900">{{ tenant_trans('lang.tenant_color') }}</h2>
        <p class="mt-2 max-w-2xl text-sm text-gray-500">{{ tenant_trans('tab_tenant_colors.text_001') }}</p>
      </div>

      <div class="flex items-center gap-4 rounded-lg bg-gray-50 p-2">
        <div class="text-right">
          <div class="text-xs font-semibold uppercase tracking-wider text-gray-500">
            {{ tenant_trans('tab_tenant_colors.status_label') }}</div>
          <div class="flex h-6 items-center justify-end">
            <span class="text-sm font-medium text-emerald-600 transition-opacity duration-300" style="display: none;"
              x-show="saveMsg" x-text="saveMsg"></span>
            <span class="flex items-center gap-2 text-sm font-medium text-blue-600" style="display: none;"
              x-show="saving">
              <svg class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="4" stroke="currentColor">
                </circle>
                <path class="opacity-75"
                  d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                  fill="currentColor"></path>
              </svg>
              {{ tenant_trans('tab_tenant_colors.saving_label') }}
            </span>
            <span class="text-sm text-gray-400"
              x-show="!saving && !saveMsg">{{ tenant_trans('tab_tenant_colors.ready_label') }}</span>
          </div>
        </div>
        <button @click="selectedColor='bg-emerald-600'; queueSave();"
          class="shadow-xs focus:outline-hidden rounded-md border border-transparent p-2 text-gray-400 transition hover:border-gray-200 hover:bg-white hover:text-gray-600"
          title="{{ tenant_trans('tab_tenant_colors.text_002') }}" type="button">
          <svg class="h-5 w-5" fill="none" stroke-width="2" stroke="currentColor" viewBox="0 0 24 24"
            xmlns="http://www.w3.org/2000/svg">
            <path
              d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"
              stroke-linecap="round" stroke-linejoin="round" />
          </svg>
        </button>
      </div>
    </div>

    <div class="grid grid-cols-1 gap-8 lg:grid-cols-12">
      {{-- 左カラム：セレクターとプレビュー --}}
      <div class="space-y-6 lg:col-span-4">

        {{-- トークン選択 --}}
        <div class="shadow-xs overflow-hidden rounded-xl border border-gray-200 bg-white">
          <div class="border-b border-gray-200 bg-gray-50 px-4 py-3">
            <h3 class="text-sm font-semibold text-gray-900">
              {{ tenant_trans('tab_tenant_colors.edit_element_selection') }}</h3>
          </div>
          <div class="grid grid-cols-1 gap-1 p-2">
            <template :key="seg.key" x-for="seg in segments">
              <button
                :class="currentToken === seg.key ? 'bg-indigo-50 text-indigo-700 font-medium ring-1 ring-indigo-200' :
                    'text-gray-600 hover:bg-gray-50 hover:text-gray-900'"
                @click="switchToken(seg.key)"
                class="group relative flex w-full items-center gap-3 overflow-hidden rounded-lg px-3 py-2.5 text-left text-sm transition-all duration-200"
                type="button">
                {{-- カラーインジケーター --}}
                <div :class="values[seg.key]"
                  class="shadow-xs relative h-6 w-6 shrink-0 rounded-md border border-black/5 transition-transform duration-300 group-hover:scale-110">
                </div>

                <div class="min-w-0 flex-1">
                  <div class="flex items-center justify-between">
                    <span x-text="seg.label"></span>
                    <svg class="h-4 w-4 text-indigo-600" fill="none" stroke-width="2" stroke="currentColor"
                      viewBox="0 0 24 24" x-show="currentToken === seg.key">
                      <path d="M5 13l4 4L19 7" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                  </div>
                  <p class="mt-0.5 truncate text-[10px] text-gray-400" x-text="seg.desc"></p>
                </div>
              </button>
            </template>
          </div>
        </div>

        {{-- ライブプレビュー --}}
        <div
          class="shadow-xs relative overflow-hidden rounded-xl border border-gray-200 bg-gradient-to-br from-gray-50 to-white p-4">
          <div class="pointer-events-none absolute right-0 top-0 p-4 opacity-10">
            <svg class="h-32 w-32 text-gray-900" fill="currentColor" viewBox="0 0 24 24">
              <path
                d="M12 22C6.477 22 2 17.523 2 12S6.477 2 12 2s10 4.477 10 10-4.477 10-10 10zm0-2a8 8 0 1 0 0-16 8 8 0 0 0 0 16zm-5-6h10v2H7v-2zm0-4h10v2H7v-2z" />
            </svg>
          </div>

          <h3 class="relative z-10 mb-4 text-sm font-semibold text-gray-900">
            {{ tenant_trans('tab_tenant_colors.preview_label') }} <span x-text="selectedColor"></span>
          </h3>

          <div class="relative z-10 space-y-4">
            <div class="flex items-center gap-4">
              <div :class="selectedColor || 'bg-gray-200'"
                class="flex h-16 w-16 items-center justify-center rounded-2xl text-white shadow-lg ring-1 ring-black/5 transition-all duration-300">
                <svg class="h-8 w-8 opacity-90" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path
                    d="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01"
                    stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path>
                </svg>
              </div>
              <div>
                <div class="mb-1 font-mono text-xs text-gray-500">
                  {{ tenant_trans('tab_tenant_colors.background_class_label') }}</div>
                <div class="text-lg font-bold tracking-tight text-gray-800" x-text="selectedColor || 'None'"></div>
              </div>
            </div>

            <div class="grid grid-cols-2 gap-3">
              <button
                :class="[selectedColor || 'bg-gray-300', textClassFor(selectedColor || ''), ringClassFor(selectedColor || ''),
                    'w-full rounded-lg px-4 py-2.5 shadow-xs font-medium text-sm hover:brightness-95 active:scale-95 transition-all focus:outline-hidden focus-visible:ring-2 focus-visible:ring-offset-2'
                ]"
                type="button">{{ tenant_trans('tab_tenant_colors.text_006') }}</button>

              <div :class="[selectedColor || 'bg-gray-200', textClassFor(selectedColor || '')]"
                class="flex w-full items-center justify-center rounded-lg px-4 py-2.5 text-sm font-medium opacity-90 shadow-inner">
                {{ tenant_trans('tab_tenant_colors.badge_label') }}
              </div>
            </div>

            <button @click="navigator.clipboard.writeText(selectedColor || '')"
              class="inline-flex w-full items-center justify-center gap-2 rounded-lg border border-gray-200 bg-white px-3 py-2 text-xs font-medium text-gray-600 transition-colors hover:bg-gray-50 hover:text-gray-900"
              type="button">
              <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path
                  d="M8 5H6a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2v-1M8 5a2 2 0 002 2h2a2 2 0 002-2M8 5a2 2 0 012-2h2a2 2 0 012 2m0 0h2a2 2 0 012 2v3m2 4H10m0 0l3-3m-3 3l3 3"
                  stroke-linecap="round" stroke-linejoin="round" stroke-width="2"></path>
              </svg>
              {{ tenant_trans('tab_tenant_colors.text_008') }}
            </button>

            {{-- クイック適用 --}}
            <div class="border-t border-gray-200 pt-4">
              <label
                class="mb-2 block text-[10px] font-semibold uppercase tracking-wider text-gray-500">{{ tenant_trans('tab_tenant_colors.apply_to_others') }}</label>
              <div class="flex flex-wrap gap-1.5">
                <template :key="'apply-' + seg.key" x-for="seg in segments">
                  <button @click="applySelectedToToken(seg.key)"
                    class="rounded-md border border-gray-200 bg-white px-2 py-1 text-xs text-gray-600 transition-colors hover:border-indigo-100 hover:bg-indigo-50 hover:text-indigo-600"
                    type="button" x-show="currentToken !== seg.key">
                    <span x-text="seg.label"></span>
                  </button>
                </template>
              </div>
            </div>
          </div>
        </div>

      </div>

      {{-- 右カラム：カラーパレット --}}
      <div class="space-y-6 lg:col-span-8">
        {{-- 検索バー --}}
        <div class="flex gap-3">
          <div class="relative flex-1">
            <div class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
              <svg aria-hidden="true" class="h-5 w-5 text-gray-400" fill="currentColor" viewBox="0 0 20 20"
                xmlns="http://www.w3.org/2000/svg">
                <path clip-rule="evenodd"
                  d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z"
                  fill-rule="evenodd" />
              </svg>
            </div>
            <input
              class="focus:outline-hidden block w-full rounded-md border border-gray-300 bg-white py-2 pl-10 pr-3 leading-5 placeholder-gray-500 transition duration-150 ease-in-out focus:border-indigo-500 focus:placeholder-gray-400 focus:ring-1 focus:ring-indigo-500 sm:text-sm"
              id="color-search" placeholder="{{ tenant_trans('tab_tenant_colors.text_009') }}" type="text"
              x-model.debounce.200ms="q" />
          </div>
          <div class="w-1/3 max-w-[200px]">
            <select
              class="focus:outline-hidden block w-full rounded-md border-gray-300 py-2 pl-3 pr-10 text-base focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
              id="hue-filter" x-model="filterHue">
              <option value="">{{ tenant_trans('tab_tenant_colors.all_hues') }}</option>
              <template :key="h" x-for="h in hues">
                <option :value="h" x-text="h"></option>
              </template>
            </select>
          </div>
        </div>

        <div class="space-y-8">
          <template :key="groupName" x-for="(hues, groupName) in colorGroups">
            <div
              x-show="!filterHue || hues.includes(filterHue) || (groupName==='Base' && ['white','black','transport'].includes(filterHue)) || (q && colorsInGroup(groupName).length > 0)">
              <h4 class="mb-3 border-b border-gray-100 pb-1 text-sm font-bold uppercase tracking-wider text-gray-900"
                x-text="groupName"></h4>
              <div class="grid grid-cols-6 gap-2 sm:grid-cols-9 md:grid-cols-11 lg:grid-cols-12">
                <template :key="colorClass" x-for="colorClass in colorsInGroup(groupName)">
                  <div class="group flex flex-col items-center">
                    <button
                      :class="[selectedColor === colorClass ? 'ring-2 ring-indigo-600 ring-offset-2 scale-110 z-10' :
                          'hover:scale-110 hover:shadow-md hover:ring-2 hover:ring-gray-300',
                          colorClass
                      ]"
                      :title="colorClass" @click="select(colorClass)"
                      class="focus:outline-hidden h-8 w-8 rounded-md border border-gray-300 transition-all duration-200 sm:h-9 sm:w-9"
                      type="button">
                    </button>
                    <span
                      class="pointer-events-none mt-1 select-none font-mono text-[9px] text-gray-400 opacity-0 transition-opacity group-hover:opacity-100"
                      x-text="stepFrom(colorClass)"></span>
                  </div>
                </template>
              </div>
            </div>
          </template>
        </div>
      </div>
    </div>

    {{-- Hidden Inputs --}}
    <template :key="'hidden-' + seg.key" x-for="seg in segments">
      <input :name="`colors[${seg.key}]`" :value="values[seg.key]" type="hidden">
    </template>
  </div>
</div>
