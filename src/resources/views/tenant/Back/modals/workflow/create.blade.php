@php
  $focusRing = $theme['focus_ring'] ?? 'focus-visible:ring-2 focus-visible:ring-offset-2';
@endphp
{{-- Teleport to body so modal stacks above the app header (z-30). Must use <template> for x-teleport. --}}
<template x-teleport="body">
  <!-- Create / Edit Workflow Modal -->
  <div @click.self="if (!isWorkflowFormLoading) { closeWorkflowDialog && closeWorkflowDialog() }"
    @keydown.escape.window="if (!isWorkflowFormLoading) { closeWorkflowDialog && closeWorkflowDialog() }"
    aria-labelledby="workflow-dialog-title" aria-modal="true"
    class="fixed inset-0 z-[9999] flex items-center justify-center px-3 pb-8 pt-20 sm:px-6 lg:pl-64 lg:pr-10"
    role="dialog" tabindex="-1" x-cloak x-show="isWorkflowDialogOpen"
    x-transition:enter-end="opacity-100 translate-y-0 translate-x-0"
    x-transition:enter-start="opacity-0 translate-y-2 md:translate-y-0 md:translate-x-4"
    x-transition:enter="duration-200 ease-out"
    x-transition:leave-end="opacity-0 translate-y-2 md:translate-y-0 md:translate-x-4"
    x-transition:leave-start="opacity-100 translate-y-0 translate-x-0" x-transition:leave="duration-150 ease-in"
    x-trap.noscroll="isWorkflowDialogOpen && !isWorkflowFormLoading">

    <!-- Dialog sheet: fixed height, header/footer sticky, body scrolls -->
    <div :key="workflowDialogKey"
      class="{{ $surface['card'] ?? 'bg-white' }} relative flex h-[calc(100vh-2rem)] max-h-[90vh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl border border-gray-200 shadow-2xl ring-0 transition-all will-change-transform">

      <!-- Header (sticky): compact, clear title -->
      <div
        class="{{ $neutral['border'] ?? 'border-gray-200' }} flex shrink-0 items-center justify-between border-b bg-white px-5 py-4">
        <div class="flex items-center gap-3">
          <div class="{{ $bg['50'] ?? 'bg-indigo-50' }} flex h-10 w-10 shrink-0 items-center justify-center rounded-xl">
            <svg aria-hidden="true" class="{{ $text['600'] ?? 'text-indigo-600' }} h-5 w-5" fill="currentColor"
              viewBox="0 0 24 24">
              <path d="M5 4h10v4H5zM5 10h8v4H5zM5 16h12v4H5z" />
            </svg>
          </div>
          <div>
            <h2 class="text-base font-semibold text-gray-900" id="workflow-dialog-title"
              x-text="isWorkflowEditing ? 'ワークフロー編集' : 'ワークフロー作成'"></h2>
            <p class="{{ $neutral['textMuted'] ?? 'text-gray-500' }} text-xs">
              {{ tenant_trans('create.text_383') }}<span
                class="font-medium text-indigo-600">Mermaid</span>{{ tenant_trans('create.text_384') }}</p>
          </div>
        </div>
        <x-back::button :on-click="'closeWorkflowDialog && closeWorkflowDialog()'" :tone="'neutral'" aria-label="{{ tenant_trans('create.close') }}"
          class="{{ $focusRing }} focus:outline-hidden h-9 w-9 shrink-0 rounded-lg p-0" data-workflow-close
          type="button">
          <svg aria-hidden="true" class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24">
            <path
              d="M13.41 12l4.3-4.29a1 1 0 1 0-1.42-1.42L12 10.59 7.71 6.29a1 1 0 1 0-1.42 1.42L10.59 12l-4.3 4.29a1 1 0 1 0 1.42 1.42L12 13.41l4.29 4.3a1 1 0 0 0 1.42-1.42Z" />
          </svg>
        </x-back::button>
      </div>

      {{-- 🔹 オーバーレイ（読み込み中） --}}
      <div class="backdrop-blur-xs absolute inset-0 z-20 flex items-center justify-center bg-white/70"
        x-show="isWorkflowFormLoading" x-transition.opacity>
        <div class="flex items-center gap-2 text-xs text-gray-600">
          <svg class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="4" stroke="currentColor">
            </circle>
            <path class="opacity-75" d="M4 12a 8 8 0 018-8v4a4 4 0 00-4 4H4z" fill="currentColor"></path>
          </svg>
          <span>{{ tenant_trans('create.text_385') }}</span>
        </div>
      </div>

      <!-- Body (scrollable): flex-1 min-h-0 so overflow-y-auto works inside flex -->
      <div class="min-h-0 flex-1 overflow-y-auto text-sm" style="-webkit-overflow-scrolling: touch;">
        <div class="grid gap-0 lg:grid-cols-[minmax(0,1fr)_320px] lg:gap-6">
          <!-- LEFT: Form (scrolls) -->
          <div class="min-w-0 px-4 py-5 lg:px-6">
            <form @submit.prevent="saveWorkflow && saveWorkflow()" class="space-y-8" novalidate>

              {{-- Section: 基本設定 --}}
              <section class="space-y-4">
                <h3 class="text-xs font-semibold uppercase tracking-wider text-gray-500">基本設定</h3>
                <div class="space-y-4 rounded-xl border border-gray-200 bg-gray-50/50 p-4 lg:p-5">
                  <div>
                    <label class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium">
                      {{ tenant_trans('create.text_386') }}<span class="text-red-500">*</span>
                    </label>
                    <x-back::input class="w-full" placeholder="{{ tenant_trans('create.text_419') }}"
                      x-bind:class="workflowFormErrors.name ? 'border-red-500 ring-1 ring-red-200' : ''"
                      x-model="workflowForm.name" />
                    <p class="mt-1 text-xs text-red-500" x-text="workflowFormErrors.name || ''"></p>
                  </div>
                  <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                      <label class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium">
                        {{ tenant_trans('create.text_387') }}<span class="text-red-500">*</span>
                      </label>
                      <select
                        class="h-10 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-900 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-200"
                        x-model="workflowForm.workflows_type">
                        <option value="">{{ tenant_trans('create.please_select') }}</option>
                        <option value="teiban_shouhin">{{ tenant_trans('create.text_265') }}</option>
                        <option value="hansoku_butsu">{{ tenant_trans('create.text_267') }}</option>
                      </select>
                      <p class="mt-1 text-xs text-red-500" x-text="workflowFormErrors.workflows_type || ''"></p>
                    </div>
                    <div>
                      <label class="mb-1.5 block text-sm font-medium text-gray-700"
                        for="workflow-pattern_id">{{ tenant_trans('create.text_388') }}</label>
                      <x-back::select :error="'workflowFormErrors.notification_pattern_id'" @change="renderWorkflowMermaid && renderWorkflowMermaid()"
                        class="{{ $focusBorder500 }} {{ $focusRing200 }} h-10 w-full rounded-lg border border-gray-200 bg-white px-3 text-sm transition"
                        id="workflow-pattern_id" x-model="workflowForm.notification_pattern_id">
                        <option value="">{{ tenant_trans('create.text_364') }}</option>
                        <template :key="pattern.id" x-for="pattern in notificationPatterns">
                          <option :value="String(pattern.id)" x-text="pattern.name ?? ''"></option>
                        </template>
                        <option disabled x-show="!notificationPatterns.length">{{ tenant_trans('create.text_366') }}
                        </option>
                      </x-back::select>
                      <p class="mt-1 text-xs text-red-500" x-text="workflowFormErrors.notification_pattern_id || ''">
                      </p>
                    </div>
                  </div>
                  <div>
                    <label
                      class="{{ $neutral['textMuted'] ?? 'text-gray-700' }} mb-1.5 block text-sm font-medium">{{ tenant_trans('create.text_389') }}</label>
                    <x-back::textarea class="min-h-[80px] resize-y" placeholder="{{ tenant_trans('create.text_420') }}"
                      x-model="workflowForm.description" />
                  </div>
                </div>
              </section>

              {{-- Info callout --}}
              <div
                class="rounded-xl border border-indigo-200 bg-indigo-50/80 px-4 py-3 text-xs leading-relaxed text-indigo-900">
                <p class="font-semibold text-indigo-800">{{ tenant_trans('create.text_390') }}</p>
                <ul class="mt-1.5 list-disc space-y-0.5 pl-4 text-indigo-800/90">
                  <li>{{ tenant_trans('create.text_391') }}</li>
                  @env('local')
                    <li><span class="font-semibold">{{ tenant_trans('create.text_392') }}</span></li>
                    <li>{{ tenant_trans('create.text_393') }}</li>
                  @endenv
                </ul>
              </div>

              {{-- Section: 承認ステップ --}}
              <section class="space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                  <div>
                    <h3 class="text-sm font-semibold text-gray-900">{{ tenant_trans('create.text_394') }}<span
                        class="text-red-500">*</span></h3>
                    <p class="mt-0.5 text-xs text-gray-500">{{ tenant_trans('create.text_395') }}</p>
                  </div>
                  <x-back::button :color="true" class="shrink-0 text-xs"
                    on-click="addWorkflowStep && addWorkflowStep()" type="button">
                    <span class="mr-1">+</span>{{ tenant_trans('create.text_396') }}
                  </x-back::button>
                </div>

                <template x-if="!(workflowForm.steps && workflowForm.steps.length)">
                  <div
                    class="rounded-lg border border-dashed border-gray-300 bg-gray-50 p-4 text-center text-xs text-gray-500">
                    {{ tenant_trans('create.text_397') }}<br>{{ tenant_trans('create.text_398') }}</div>
                </template>

                <template :key="si" x-for="(step, si) in (workflowForm.steps || [])">
                  <div
                    class="shadow-xs mt-4 space-y-4 rounded-xl border border-gray-200 bg-white p-5 ring-1 ring-black/5 transition hover:border-gray-300">

                    <!-- Step header row -->
                    <div class="flex flex-wrap items-end gap-3">
                      <span
                        class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-sm font-semibold text-indigo-700"
                        x-text="si + 1"></span>
                      <div class="min-w-0 flex-1 space-y-1 sm:min-w-[200px]">
                        <label
                          class="block text-xs font-medium text-gray-600">{{ tenant_trans('create.text_399') }}<span
                            class="text-red-500">*</span></label>
                        <x-back::input class="h-9 w-full text-sm" placeholder="{{ tenant_trans('create.text_421') }}"
                          x-model="step.name" />
                      </div>
                      <div class="w-full space-y-1 sm:w-36">
                        <label
                          class="block text-xs font-medium text-gray-600">{{ tenant_trans('create.text_400') }}<span
                            class="text-red-500">*</span></label>
                        <select
                          class="h-9 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-900"
                          x-model="step.step_type">
                          <option value="">{{ tenant_trans('create.please_select') }}</option>
                          @foreach ($stepTypes as $pt)
                            <option value="{{ $pt['value'] }}">{{ $pt['label'] }}</option>
                          @endforeach
                        </select>
                      </div>
                      <div class="w-full space-y-1 sm:w-36">
                        <label
                          class="block text-xs font-medium text-gray-600">{{ tenant_trans('create.text_401') }}<span
                            class="text-red-500">*</span></label>
                        <select
                          class="h-9 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-900"
                          x-model="step.permission_type">
                          <option value="">{{ tenant_trans('create.please_select') }}</option>
                          @foreach ($permissionTypes as $pt)
                            <option value="{{ $pt['value'] }}">{{ $pt['label'] }}</option>
                          @endforeach
                        </select>
                      </div>
                      <div class="flex shrink-0 items-center gap-1">
                        <button :disabled="si === 0" @click="moveWorkflowStep && moveWorkflowStep(si, -1)"
                          aria-label="上へ"
                          class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-600 disabled:opacity-40"
                          type="button">
                          <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path d="M5 15l7-7 7 7" stroke-linecap="round" stroke-linejoin="round"
                              stroke-width="2" />
                          </svg>
                        </button>
                        <button :disabled="si >= (workflowForm.steps || []).length - 1"
                          @click="moveWorkflowStep && moveWorkflowStep(si, 1)" aria-label="下へ"
                          class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-600 disabled:opacity-40"
                          type="button">
                          <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path d="M19 9l-7 7-7-7" stroke-linecap="round" stroke-linejoin="round"
                              stroke-width="2" />
                          </svg>
                        </button>
                        <button @click="removeWorkflowStep && removeWorkflowStep(si)"
                          class="rounded-lg px-3 py-2 text-xs text-gray-500 hover:bg-red-50 hover:text-red-600"
                          type="button">{{ tenant_trans('create.delete') }}</button>
                      </div>
                    </div>

                    <div class="border-t border-gray-100"></div>

                    <!-- Approve config -->
                    <div class="space-y-4">
                      <p class="text-xs font-semibold text-gray-700">{{ tenant_trans('create.text_402') }}</p>
                      <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                          <label class="mb-1 block text-xs text-gray-600">{{ tenant_trans('create.text_403') }}<span
                              class="text-red-500">*</span></label>
                          <x-back::input class="h-9 w-full text-sm"
                            placeholder="{{ tenant_trans('create.text_422') }}"
                            x-model="step.approve.field_value_approve" />
                        </div>
                        <div>
                          <label class="mb-1 block text-xs text-gray-600">{{ tenant_trans('create.text_404') }}<span
                              class="text-red-500">*</span></label>
                          <x-back::input class="h-9 w-full text-sm"
                            placeholder="{{ tenant_trans('create.text_423') }}"
                            x-model="step.approve.field_value_reject" />
                        </div>
                      </div>

                      <p class="pt-2 text-xs font-semibold text-gray-700">{{ tenant_trans('create.text_405') }}</p>
                      <div class="grid gap-3 sm:grid-cols-2">
                        <div class="space-y-1">
                          <label class="block text-xs text-gray-600">{{ tenant_trans('create.text_406') }}<span
                              class="text-red-500">*</span>
                            <span
                              class="ml-1 rounded-sm bg-gray-100 px-1.5 py-0.5 text-[10px] text-gray-500">{{ tenant_trans('create.text_407') }}</span>
                          </label>
                          <select
                            class="h-9 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-900"
                            x-model="step.approve.order_status_blank">
                            <option value="">{{ tenant_trans('create.text_408') }}</option>
                            @foreach ($statusRegular as $st)
                              <option value="{{ $st['id'] }}">{{ $st['name'] }}</option>
                            @endforeach
                          </select>
                        </div>

                        <div class="space-y-1">
                          <label class="block text-xs text-gray-600">{{ tenant_trans('create.text_409') }}<span
                              class="text-red-500">*</span>
                            <span
                              class="ml-1 rounded-sm bg-gray-100 px-1.5 py-0.5 text-[10px] text-gray-500">{{ tenant_trans('create.text_410') }}</span>
                          </label>
                          <select
                            class="h-9 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-900"
                            x-model="step.approve.order_status_any_approved">
                            <option value="">{{ tenant_trans('create.text_411') }}</option>
                            @foreach ($statusRegular as $st)
                              <option value="{{ $st['id'] }}">{{ $st['name'] }}</option>
                            @endforeach
                          </select>
                        </div>

                        <div class="space-y-1">
                          <label class="block text-xs text-gray-600">{{ tenant_trans('create.text_412') }}<span
                              class="text-red-500">*</span>
                            <span
                              class="ml-1 rounded-sm bg-gray-100 px-1.5 py-0.5 text-[10px] text-gray-500">{{ tenant_trans('create.text_413') }}</span>
                          </label>
                          <select
                            class="h-9 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-900"
                            x-model="step.approve.order_status_all_rejected">
                            <option value="">{{ tenant_trans('create.text_414') }}</option>
                            @foreach ($statusRegular as $st)
                              <option value="{{ $st['id'] }}">{{ $st['name'] }}</option>
                            @endforeach
                          </select>
                        </div>

                        <div class="space-y-1 sm:col-span-2">
                          <label class="block text-xs text-gray-600">{{ tenant_trans('create.text_430') }}<span
                              class="text-red-500">*</span>
                            <span
                              class="ml-1 rounded-sm bg-gray-100 px-1.5 py-0.5 text-[10px] text-gray-500">{{ tenant_trans('create.text_431') }}</span>
                          </label>
                          <select
                            class="h-9 w-full rounded-lg border border-gray-300 bg-white px-3 text-sm text-gray-900"
                            x-model="step.approve.field_value_partial">
                            <option value="">{{ tenant_trans('create.text_414') }}</option>
                            @foreach ($statusRegular as $st)
                              <option value="{{ $st['id'] }}">{{ $st['name'] }}</option>
                            @endforeach
                          </select>
                          <p class="text-[11px] text-gray-500">{{ tenant_trans('create.text_432') }}</p>
                        </div>
                      </div>

                    </div>
                  </div>
                </template>

              </section>
            </form>
          </div>

          <!-- RIGHT: Mermaid preview (below form on mobile; sticky sidebar on lg) -->
          <div
            class="border-t border-gray-200 bg-gray-50/50 px-4 py-5 lg:sticky lg:top-0 lg:max-h-[calc(100vh-8rem)] lg:overflow-y-auto lg:border-l lg:border-t-0 lg:px-5"
            x-data="{ showSource: false }">
            <div class="space-y-3">
              <div>
                <h3 class="text-xs font-semibold uppercase tracking-wider text-gray-500">
                  {{ tenant_trans('create.text_415') }}</h3>
                <p class="mt-1 text-xs text-gray-600">{{ tenant_trans('create.text_416') }}
                  {{ tenant_trans('create.text_417') }}</p>
              </div>
              <div class="shadow-xs rounded-xl border border-gray-200 bg-white p-4">
                <div class="min-h-[120px] text-xs" x-ref="workflowMermaidBox"></div>
              </div>
              @env('local')
                <div class="rounded-xl border border-gray-200 bg-white p-3">
                  <button @click="showSource = !showSource"
                    class="mb-2 text-xs font-medium text-gray-600 hover:text-gray-900" type="button"
                    x-text="showSource ? 'ソースを隠す' : 'ソースを表示'"></button>
                  <pre class="max-h-40 overflow-auto whitespace-pre rounded-sm bg-gray-50 p-2 text-[11px] text-gray-700"
                    x-ref="workflowMermaidRaw" x-show="showSource" x-text="mermaidTextForCurrentWorkflow()"></pre>
                </div>
              @endenv
            </div>
          </div>

        </div>
      </div>

      <!-- Footer (sticky): clear actions -->
      <div
        class="{{ $neutral['border'] ?? 'border-gray-200' }} flex shrink-0 items-center justify-end gap-3 border-t bg-white px-5 py-4">
        <x-back::button :on-click="'closeWorkflowDialog && closeWorkflowDialog()'" :tone="'neutral'" class="{{ $focusRing }} focus:outline-hidden"
          type="button">
          {{ tenant_trans('create.cancel') }}
        </x-back::button>
        <x-back::button
          class="{{ $btn ?? ($bg['600'] ?? 'bg-indigo-600') }} shadow-xs focus:outline-hidden inline-flex items-center justify-center rounded-lg px-4 py-2.5 text-sm font-medium text-white hover:brightness-95 focus-visible:ring-2 focus-visible:ring-offset-2"
          color
          on-click="$el.closest('[role=dialog]')?.querySelector('form')?.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }))"
          type="submit">
          <span x-text="isWorkflowEditing ? '更新する' : '登録する'"></span>
        </x-back::button>
      </div>

    </div>
  </div>
</template>
