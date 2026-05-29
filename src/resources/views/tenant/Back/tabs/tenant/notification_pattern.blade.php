{{-- CARD: Notification Rules --}}
@php
  $theme = $theme ?? [];
  $bg = $bg ?? ($theme['bg'] ?? []);
  $text = $text ?? ($theme['text'] ?? []);
  $ring = $ring ?? ($theme['ring'] ?? []);
  $neutral = $neutral ?? ($theme['neutral'] ?? []);
  // ensure others if needed
  $focusRing200 = $focusRing200 ?? ($ring['200'] ?? 'focus:ring-emerald-200');
  $focusBorder500 = $focusBorder500 ?? ($border['500'] ?? 'focus:border-emerald-500');
@endphp
<section
  class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs mt-8 overflow-hidden rounded-xl border">

  {{-- Header --}}
  <div class="flex items-center justify-between gap-4 border-b px-6 py-4">
    <div class="flex items-center gap-3">
      <div class="grid h-9 w-9 place-items-center rounded-lg bg-amber-50 text-amber-600">
        <svg aria-hidden="true" class="h-4 w-4" fill="currentColor" focusable="false" viewBox="0 0 24 24">
          <!-- Bell body -->
          <path d="M12 22a2 2 0 0 0 2-2h-4a2 2 0 0 0 2 2z" />
          <path d="M6 16V11a6 6 0 1 1 12 0v5l2 2H4l2-2z" />
          <!-- Pattern grid (3x2 dots) -->
          <rect height="2" rx="0.5" width="2" x="15.5" y="4" />
          <rect height="2" rx="0.5" width="2" x="19" y="4" />
          <rect height="2" rx="0.5" width="2" x="22.5" y="4" />
          <rect height="2" rx="0.5" width="2" x="15.5" y="7.5" />
          <rect height="2" rx="0.5" width="2" x="19" y="7.5" />
          <rect height="2" rx="0.5" width="2" x="22.5" y="7.5" />
        </svg>
      </div>
      <div>
        <h3 class="text-base font-semibold text-gray-900">{{ tenant_trans('notification_pattern.text_001') }}</h3>
        <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} text-xs">
          {{ tenant_trans('notification_pattern.text_002') }}</p>
      </div>
    </div>

    {{-- Save state chip (only in edit mode) --}}
    <template x-if="ui.notif_mode === 'edit'">
      <span
        :class="ui.notification_rules_dirty ? 'bg-amber-100 text-amber-700' :
            '{{ $bg['100'] ?? 'bg-emerald-100' }} {{ $text['700'] ?? 'text-emerald-700' }}'"
        class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-medium">
        <i :class="ui.notification_rules_dirty ? 'fa-pen' : 'fa-check'" class="fas"></i>
        <span x-text="ui.notification_rules_dirty ? '未保存の変更' : '最新状態'"></span>
      </span>
    </template>
  </div>

  {{-- BODY --}}
  <div class="p-6">

    {{-- =============== LIST MODE =============== --}}
    <template x-if="ui.notif_mode === 'list'">
      <div class="space-y-4">

        {{-- Example list (replace with your real list if you have multiple rule-sets) --}}
        <template x-if="notifRows.length">
          <div class="rounded-lg border">
            <template :key="row.id" x-for="row in notifRows">
              <div class="flex items-center justify-between gap-4 p-4">
                <div>
                  <p class="text-sm font-medium text-gray-900" x-text="row.name || row.title || ''"></p>
                  <p class="text-xs text-gray-600">
                    店舗: <span x-text="row.store_scope === 'all' ? '全店舗対象' : '担当店舗のみ'"></span> /
                    業者: <span x-text="row.supplier_scope === 'all' ? '全業者対象' : '担当業者のみ'"></span>
                  </p>
                </div>
                <div class="flex items-center gap-2">
                  <x-back::button :ghost="true" @click="startEdit(row)"
                    icon="fas fa-pen">{{ tenant_trans('notification_pattern.edit') }}</x-back::button>
                  <x-back::button :ghost="true" @click="deleteNotificationRule(row)"
                    icon="fas fa-trash">{{ tenant_trans('notification_pattern.delete') }}</x-back::button>

                </div>
              </div>
            </template>
          </div>
        </template>

        {{-- Empty state --}}
        <template x-if="!notifRows.length">
          <div class="grid place-items-center rounded-lg border border-dashed border-gray-300 py-12 text-center">
            <div class="space-y-2">
              <p class="text-sm font-medium text-gray-900">{{ tenant_trans('notification_pattern.text_005') }}</p>
              <p class="text-xs text-gray-600">{{ tenant_trans('notification_pattern.text_006') }}</p>
            </div>
          </div>
        </template>

        <div class="flex justify-end">
          <x-back::button :color="true" @click="startCreate()"
            icon="fas fa-plus">{{ tenant_trans('notification_pattern.add') }}</x-back::button>
        </div>
      </div>
    </template>

    {{-- =============== EDIT MODE =============== --}}
    <template x-if="ui.notif_mode === 'edit'">
      <div class="space-y-8" x-cloak>

        {{-- (0) Name field --}}
        <div>
          <h4 class="mb-2 text-sm font-semibold text-gray-900">{{ tenant_trans('notification_pattern.text_008') }}</h4>
          <input @input="ui.notification_rules_dirty = true"
            class="{{ $focusRing200 }} {{ $focusBorder500 }} {{ $neutral['border'] ?? 'border-gray-300' }} shadow-xs focus:outline-hidden w-full rounded-lg border border-gray-200 px-3 py-2 text-sm focus:ring-2"
            placeholder="{{ tenant_trans('notification_pattern.text_030') }}" type="text"
            x-model.trim="form.notification_rules.name" />
          <template x-if="formErrors?.notification_rules?.name">
            <p class="mt-1 text-xs text-red-600" x-text="formErrors.notification_rules.name"></p>
          </template>
        </div>
        {{-- (1) HQ target (radio) --}}
        <div>
          <h4 class="mb-2 text-sm font-semibold text-gray-900">{{ tenant_trans('notification_pattern.text_009') }}</h4>
          <div class="grid gap-3 md:grid-cols-2">
            <label
              class="flex cursor-pointer items-center gap-3 rounded-lg border border-gray-200 p-3 hover:bg-gray-50">
              <input @change="ui.notification_rules_dirty = true"
                class="{{ $text['600'] ?? 'text-emerald-600' }} {{ $focusRing200 }} h-4 w-4" name="hq_scope"
                type="radio" value="assigned" x-model="form.notification_rules.hq_scope">
              <span class="text-sm">{{ tenant_trans('notification_pattern.text_010') }}</span>
            </label>
            <label
              class="flex cursor-pointer items-center gap-3 rounded-lg border border-gray-200 p-3 hover:bg-gray-50">
              <input @change="ui.notification_rules_dirty = true"
                class="{{ $text['600'] ?? 'text-emerald-600' }} {{ $focusRing200 }} h-4 w-4" name="hq_scope"
                type="radio" value="all" x-model="form.notification_rules.hq_scope">
              <span class="text-sm">{{ tenant_trans('notification_pattern.all') }}</span>
            </label>
            <label
              class="flex cursor-pointer items-center gap-3 rounded-lg border border-gray-200 p-3 hover:bg-gray-50">
              <input @change="ui.notification_rules_dirty = true"
                class="{{ $text['600'] ?? 'text-emerald-600' }} {{ $focusRing200 }} h-4 w-4" name="hq_scope"
                type="radio" value="none" x-model="form.notification_rules.hq_scope">
              <span class="text-sm">{{ tenant_trans('notification_pattern.text_012') }}</span>
            </label>
          </div>
        </div>

        {{-- (1) Store target (radio) --}}
        <div>
          <h4 class="mb-2 text-sm font-semibold text-gray-900">{{ tenant_trans('notification_pattern.text_013') }}</h4>
          <div class="grid gap-3 md:grid-cols-2">
            <label
              class="flex cursor-pointer items-center gap-3 rounded-lg border border-gray-200 p-3 hover:bg-gray-50">
              <input @change="ui.notification_rules_dirty = true"
                class="{{ $text['600'] ?? 'text-emerald-600' }} {{ $focusRing200 }} h-4 w-4" name="store_scope"
                type="radio" value="assigned" x-model="form.notification_rules.store_scope">
              <span class="text-sm">{{ tenant_trans('notification_pattern.text_014') }}</span>
            </label>
            <label
              class="flex cursor-pointer items-center gap-3 rounded-lg border border-gray-200 p-3 hover:bg-gray-50">
              <input @change="ui.notification_rules_dirty = true"
                class="{{ $text['600'] ?? 'text-emerald-600' }} {{ $focusRing200 }} h-4 w-4" name="store_scope"
                type="radio" value="all" x-model="form.notification_rules.store_scope">
              <span class="text-sm">{{ tenant_trans('notification_pattern.all') }}</span>
            </label>
            <label
              class="flex cursor-pointer items-center gap-3 rounded-lg border border-gray-200 p-3 hover:bg-gray-50">
              <input @change="ui.notification_rules_dirty = true"
                class="{{ $text['600'] ?? 'text-emerald-600' }} {{ $focusRing200 }} h-4 w-4" name="store_scope"
                type="radio" value="none" x-model="form.notification_rules.store_scope">
              <span class="text-sm">{{ tenant_trans('notification_pattern.text_015') }}</span>
            </label>
          </div>
        </div>

        {{-- (2) Supplier target (radio) --}}
        <div>
          <h4 class="mb-2 text-sm font-semibold text-gray-900">{{ tenant_trans('notification_pattern.text_016') }}
          </h4>
          <div class="grid gap-3 md:grid-cols-2">
            <label
              class="flex cursor-pointer items-center gap-3 rounded-lg border border-gray-200 p-3 hover:bg-gray-50">
              <input @change="ui.notification_rules_dirty = true"
                class="{{ $text['600'] ?? 'text-emerald-600' }} {{ $focusRing200 }} h-4 w-4" name="supplier_scope"
                type="radio" value="assigned" x-model="form.notification_rules.supplier_scope">
              <span class="text-sm">{{ tenant_trans('notification_pattern.text_017') }}</span>
            </label>
            <label
              class="flex cursor-pointer items-center gap-3 rounded-lg border border-gray-200 p-3 hover:bg-gray-50">
              <input @change="ui.notification_rules_dirty = true"
                class="{{ $text['600'] ?? 'text-emerald-600' }} {{ $focusRing200 }} h-4 w-4" name="supplier_scope"
                type="radio" value="all" x-model="form.notification_rules.supplier_scope">
              <span class="text-sm">{{ tenant_trans('notification_pattern.all') }}</span>
            </label>
            <label
              class="flex cursor-pointer items-center gap-3 rounded-lg border border-gray-200 p-3 hover:bg-gray-50">
              <input @change="ui.notification_rules_dirty = true"
                class="{{ $text['600'] ?? 'text-emerald-600' }} {{ $focusRing200 }} h-4 w-4" name="supplier_scope"
                type="radio" value="none" x-model="form.notification_rules.supplier_scope">
              <span class="text-sm">{{ tenant_trans('notification_pattern.text_018') }}</span>
            </label>
          </div>
        </div>

        {{-- (3) Notification kinds --}}
        <div>
          <h4 class="mb-2 text-sm font-semibold text-gray-900">{{ tenant_trans('notification_pattern.text_019') }}
          </h4>

          @php
            $notifKinds = [
                'order_placed' => ['発注時', '発注時のメッセージ…'],
                'store_manager_approved' => ['店長承認時', '店長承認時のメッセージ…'],
                'store_manager_rejected' => ['店長却下時', '店長却下時のメッセージ…'],
                'hq_approved' => ['本部承認時', '本部承認時のメッセージ…'],
                'hq_rejected' => ['本部却下時', '本部却下時のメッセージ…'],
                'supplier_approved' => ['業者承認時', '業者承認時のメッセージ…'],
                'supplier_rejected' => ['業者却下時', '業者却下時のメッセージ…'],
                'force_rejected' => ['強制却下時', '強制却下時のメッセージ…'],
                'shipped' => ['出荷完了時', '出荷完了時のメッセージ…'],
                'shipped_rejected' => ['出荷却下時', '出荷却下時のメッセージ…'],
                'hq_partial_reject' => ['本部一部却下時', '本部一部却下時のメッセージ…'],
                'store_manager_partial_reject' => ['店長一部却下時', '店長一部却下時のメッセージ…'],
                'supplier_partial_reject' => ['業者一部却下時', '業者一部却下時のメッセージ…'],
            ];
          @endphp

          <div class="space-y-4">
            @foreach ($notifKinds as $key => [$label, $ph])
              <div class="rounded-lg border border-gray-200 p-3">
                <label class="flex cursor-pointer items-start gap-3">
                  <input :checked="Boolean(form.notification_rules.kinds.{{ $key }}.enabled)"
                    @change="
 form.notification_rules.kinds.{{ $key }}.enabled = $event.target.checked;
 ui.notification_rules_dirty = true
 "
                    class="{{ $text['600'] ?? 'text-emerald-600' }} {{ $focusRing200 }} mt-1 h-4 w-4"
                    type="checkbox" />
                  <div>
                    <p class="text-sm font-medium text-gray-900">
                      {{ $label }} <span
                        class="text-xs text-gray-500">{{ tenant_trans('notification_pattern.text_020') }}</span>
                    </p>
                    <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-0.5 text-xs">
                      {{ tenant_trans('notification_pattern.text_021') }}</p>
                  </div>
                </label>

                <div class="mt-3"
                  x-show="form.notification_rules.kinds.{{ $key }} && !!form.notification_rules.kinds.{{ $key }}.enabled"
                  x-transition.opacity>
                  <x-back::textarea @input="ui.notification_rules_dirty = true"
                    class="{{ $focusRing200 }} {{ $focusBorder500 }} {{ $neutral['border'] ?? 'border-gray-300' }}"
                    placeholder="{{ $ph }}" rows="3"
                    x-model.trim="form.notification_rules.kinds.{{ $key }}.message" />
                </div>
              </div>
            @endforeach
          </div>
        </div>
        {{-- EDIT MODE actions --}}
        <div class="mt-6 flex items-center justify-end gap-2 border-t bg-white/80 px-0 pt-3">
          <x-back::button :ghost="true" @click="cancelEdit()" icon="fas fa-rotate-left"
            x-bind:disabled="savingNotificationRules">{{ tenant_trans('notification_pattern.cancel') }}</x-back::button>
          <x-back::button :color="true" @click="saveNotificationRules()" icon="fas fa-save"
            x-bind:disabled="savingNotificationRules || !ui.notification_rules_dirty">
            <span x-show="!savingNotificationRules">{{ tenant_trans('notification_pattern.save') }}</span>
            <span x-cloak x-show="savingNotificationRules">{{ tenant_trans('notification_pattern.text_024') }}</span>
          </x-back::button>
        </div>

      </div>
    </template>
    {{-- Pagination --}}
    <template x-if="pagination.total > pagination.per_page">
      <div class="mt-4 flex items-center justify-between text-sm text-gray-700">
        <div>
          <span x-text="`全 ${pagination.total} 件中 ${pagination.from}〜${pagination.to} 件を表示`"></span>
        </div>

        <div class="flex gap-2">
          <button :disabled="!pagination.prev_page_url" @click="changePage(pagination.current_page - 1)"
            class="rounded-sm border border-gray-300 px-3 py-1 hover:bg-gray-100 disabled:opacity-50">
            <i class="fas fa-angle-left mr-1"></i>{{ tenant_trans('notification_pattern.text_025') }}</button>

          <button :disabled="!pagination.next_page_url" @click="changePage(pagination.current_page + 1)"
            class="rounded-sm border border-gray-300 px-3 py-1 hover:bg-gray-100 disabled:opacity-50">{{ tenant_trans('notification_pattern.text_026') }}<i
              class="fas fa-angle-right ml-1"></i>
          </button>
        </div>
      </div>
    </template>
    <template x-if="ui.notif_mode === 'list'">

      {{-- ===== Mermaid preview under LIST (render once) ===== --}}
      <section
        class="{{ $neutral['border'] ?? 'border-gray-200' }} {{ $surface['card'] ?? 'bg-white' }} shadow-xs mt-6 rounded-xl border border-gray-200 p-6">
        <header class="mb-4">
          <h2 class="text-base font-semibold text-gray-900">{{ tenant_trans('notification_pattern.text_027') }}</h2>
          <p class="{{ $neutral['textMuted'] ?? 'text-gray-600' }} mt-1 text-xs">
            {{ tenant_trans('notification_pattern.text_028') }}</p>
        </header>

        <div class="relative">
          <div class="absolute inset-0 grid place-items-center rounded-lg bg-white/60 text-sm text-gray-500"
            x-show="ui.mermaidListPreviewing">{{ tenant_trans('notification_pattern.text_029') }}</div>
          <div class="overflow-x-auto" x-ref="mermaid_list_once"></div>
        </div>
      </section>

    </template>

  </div>
</section>
