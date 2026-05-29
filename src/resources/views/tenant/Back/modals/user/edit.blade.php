@php
  // ===== Theme tokens (safe fallbacks) =====
  $focusRing = $theme['focus_ring'] ?? 'focus-visible:ring-2 focus-visible:ring-offset-2';
  $focusBorder500 = $border['500'] ?? 'focus:border-emerald-500';
  $focusRing200 = $ring['200'] ?? 'focus:ring-emerald-200';

  $btnPrimary = $btn ?? 'bg-emerald-600 text-white rounded-md px-4 py-2 hover:brightness-95';
  $btnGhostUi = $btnGhost ?? 'rounded-md border border-gray-300 bg-white px-4 py-2 text-gray-700 hover:bg-gray-50';
  $req = '<span aria-hidden="true" class="text-red-600">*</span>';
@endphp
<template x-teleport="body">
  <!-- ユーザー編集モーダル -->
  <div
    @click.away="if (!submitting && !window.__swalOpenCount && !document.body.classList.contains('swal2-shown')) isEditDialogOpen = false"
    @keydown.escape.window="if (!submitting && !window.__swalOpenCount && !document.body.classList.contains('swal2-shown')) isEditDialogOpen = false"
    aria-labelledby="user-edit-title" aria-modal="true"
    class="fixed inset-0 z-[12200] grid place-items-center bg-black/50 p-4 backdrop-blur-[2px] sm:p-6" role="dialog"
    tabindex="-1" x-cloak x-data="{ submitting: false, showPwd: false, showPwdHash: false, showZoomToken: false }" x-show="isEditDialogOpen"
    x-trap.noscroll="isEditDialogOpen && !submitting">
    <!-- Panel -->
    <div
      class="relative flex max-h-[90vh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl bg-white text-sm shadow-xl ring-1 ring-black/5 sm:text-sm"
      x-init="$nextTick(() => $refs.userName?.focus())" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
      x-transition:enter-start="opacity-0 translate-y-3 sm:translate-y-0 sm:scale-95"
      x-transition:enter="ease-out duration-200 motion-reduce:duration-0"
      x-transition:leave-end="opacity-0 translate-y-3 sm:translate-y-0 sm:scale-95"
      x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
      x-transition:leave="ease-in duration-150 motion-reduce:duration-0">
      <!-- Header (sticky inside scroll container) -->
      <div
        class="drop-shadow-xs sticky top-0 z-10 border-b bg-white/90 px-6 py-4 backdrop-blur-sm supports-[backdrop-filter]:bg-white/70">
        <div class="mb-1 flex items-start justify-between gap-3">
          <div class="min-w-0">
            <div class="flex items-center gap-2">
              <span class="grid h-9 w-9 place-items-center rounded-lg bg-indigo-50 text-indigo-600">
                <svg aria-hidden="true" class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
                  <path d="M3 6h18v2H3zm2 4h14v10H5zM9 2h6v2H9z" />
                </svg>
              </span>
              <h3 class="text-lg font-semibold leading-6 text-gray-900" id="user-edit-title">
                {{ tenant_trans('edit.text_260') }}</h3>
            </div>
            <p class="mt-1 text-sm text-gray-500">{{ tenant_trans('edit.text_261') }}</p>
          </div>

          <x-back::button :tone="'neutral'" aria-label="{{ tenant_trans('edit.close') }}"
            class="{{ $focusRing }} focus:outline-hidden" type="button" x-bind:disabled="submitting"
            x-on:click="isEditDialogOpen = false">
            <svg aria-hidden="true" class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
              <path
                d="M13.41 12 19 6.41A1 1 0 0 0 17.59 5L12 10.59 6.41 5A1 1 0 0 0 5 6.41L10.59 12 5 17.59A1 1 0 0 0 6.41 19L12 13.41 17.59 19A1 1 0 0 0 19 17.59Z" />
            </svg>
          </x-back::button>
        </div>
      </div>

      <!-- Scrollable content (Header + Form + Footer) -->
      <div class="flex-1 overflow-y-auto">
        <form :aria-busy="submitting ? 'true' : 'false'"
          @submit.prevent="
 submitting = true;
 Promise.resolve(updateUser()).finally(() => submitting = false)
 "
          class="px-6 py-5 text-sm sm:px-7" novalidate>
          <input :value="formMode" name="_mode" type="hidden">
          <input :value="editDirty ? '1' : '0'" name="_edited" type="hidden">

          <div class="space-y-6">
            <!-- ユーザーID（参照のみ） -->
            <x-back::input class="{{ $focusBorder500 }} {{ $focusRing200 }} w-full bg-gray-50 text-gray-600"
              id="user_login_id" label="{{ tenant_trans('edit.text_289') }}" readonly x-model="form.user_login_id" />

            <!-- SSOトークン（参照のみ・目アイコンで表示切替） -->
            <div>
              <label class="mb-1 block font-medium text-gray-800"
                for="sso_token_hash">{{ tenant_trans('edit.text_262') }}</label>
              <div class="relative">
                <x-back::input :error="'formErrors.sso_token_hash'" autocomplete="off"
                  class="{{ $focusBorder500 }} {{ $focusRing200 }} w-full pr-10 transition placeholder:text-gray-400/80 read-only:cursor-default read-only:bg-gray-50 read-only:text-gray-600 focus-visible:ring-2 focus-visible:ring-offset-1"
                  id="sso_token_hash" maxlength="100" minlength="8" placeholder="{{ tenant_trans('edit.text_290') }}"
                  readonly x-bind:disabled="submitting" x-bind:type="showPwdHash ? 'text' : 'password'"
                  x-model="form.sso_token_hash" />
                <button :aria-label="{{ tenant_trans('edit.text_291') }}" :aria-pressed="showPwdHash.toString()"
                  class="focus:outline-hidden absolute inset-y-0 right-2 inline-flex items-center rounded-sm px-1.5 text-gray-500 hover:text-gray-700"
                  type="button" x-bind:disabled="submitting" x-on:click="showPwdHash = !showPwdHash">
                  <!-- eye (hidden) -->
                  <svg aria-hidden="true" class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24" x-show="!showPwdHash">
                    <path d="M12 5c-7 0-10 7-10 7s3 7 10 7 10-7 10-7-3-7-10-7Zm0 12a5 5 0 1 1 0-10 5 5 0 0 1 0 10Z" />
                  </svg>
                  <!-- eye-off (shown) -->
                  <svg aria-hidden="true" class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24" x-show="showPwdHash">
                    <path
                      d="M2.3 1.3 1 2.6l3.3 3.3C2.5 7.3 1.3 9 1 12c0 0 3 7 11 7 2.7 0 4.9-.7 6.6-1.8l3.4 3.4 1.3-1.3L2.3 1.3ZM12 17c-5.5 0-8-5-8-5 .4-.7 1.3-2 2.8-3.2l2.1 2.1A5 5 0 0 0 12 17Zm0-10c5.5 0 8 5 8 5-.3.6-1 1.7-2.2 2.8l-2.2-2.2A5 5 0 0 0 12 7Z" />
                  </svg>
                </button>
              </div>
              <div class="mt-1 flex items-center justify-between">
                <p class="text-sm text-red-600" x-show="formErrors?.sso_token_hash" x-text="formErrors.sso_token_hash">
                </p>
                <p class="text-xs text-gray-500" x-show="!formErrors?.sso_token_hash">
                  {{ tenant_trans('edit.text_263') }}
                </p>
              </div>
            </div>

            <!-- 氏名（任意） -->
            <div>
              <x-back::input :error="'formErrors.user_name'"
                class="{{ $focusBorder500 }} {{ $focusRing200 }} w-full transition placeholder:text-gray-400/80 focus-visible:ring-2 focus-visible:ring-offset-1"
                id="user_name" label="{{ tenant_trans('edit.name') }}" maxlength="255" x-bind:disabled="submitting"
                x-model.trim="form.user_name" x-ref="userName" />
              <div class="mt-1 flex items-center justify-between">
                <p class="text-sm text-red-600" x-show="formErrors?.user_name" x-text="formErrors.user_name"></p>
                <p class="text-xs tabular-nums text-gray-400" x-text="(form.user_name?.length || 0) + '/255'"></p>
              </div>
              <p class="mt-1 text-xs text-gray-500">{{ tenant_trans('edit.text_264') }}</p>
            </div>

            <!-- メールアドレス（任意） -->
            <div>
              <x-back::input :error="'formErrors.email'" autocomplete="email"
                class="{{ $focusBorder500 }} {{ $focusRing200 }} w-full transition placeholder:text-gray-400/80 focus-visible:ring-2 focus-visible:ring-offset-1"
                id="email" label="{{ tenant_trans('edit.email') }}" maxlength="255" x-bind:disabled="submitting"
                x-model.trim="form.email" />
              <p class="mt-1 text-sm text-red-600" x-show="formErrors?.email" x-text="formErrors.email"></p>
            </div>

            <!-- パスワード（任意） -->
            <div>
              <label class="mb-1 block font-medium text-gray-800"
                for="password">{{ tenant_trans('edit.password') }}</label>
              <div class="relative">
                <x-back::input :error="'formErrors.password'" autocomplete="new-password"
                  class="{{ $focusBorder500 }} {{ $focusRing200 }} w-full pr-10 transition placeholder:text-gray-400/80 focus-visible:ring-2 focus-visible:ring-offset-1"
                  id="password" maxlength="100" minlength="8" placeholder="{{ tenant_trans('edit.text_294') }}"
                  x-bind:disabled="submitting" x-bind:type="showPwd ? 'text' : 'password'" x-model="form.password" />
                <button :aria-label="{{ tenant_trans('edit.text_295') }}" :aria-pressed="showPwd.toString()"
                  class="focus:outline-hidden absolute inset-y-0 right-2 inline-flex items-center rounded-sm px-1.5 text-gray-500 hover:text-gray-700"
                  type="button" x-bind:disabled="submitting" x-on:click="showPwd = !showPwd">
                  <svg aria-hidden="true" class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24"
                    x-show="!showPwd">
                    <path d="M12 5c-7 0-10 7-10 7s3 7 10 7 10-7 10-7-3-7-10-7Zm0 12a5 5 0 1 1 0-10 5 5 0 0 1 0 10Z" />
                  </svg>
                  <svg aria-hidden="true" class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24" x-show="showPwd">
                    <path
                      d="M2.3 1.3 1 2.6l3.3 3.3C2.5 7.3 1.3 9 1 12c0 0 3 7 11 7 2.7 0 4.9-.7 6.6-1.8l3.4 3.4 1.3-1.3L2.3 1.3ZM12 17c-5.5 0-8-5-8-5 .4-.7 1.3-2 2.8-3.2l2.1 2.1A5 5 0 0 0 12 17Zm0-10c5.5 0 8 5 8 5-.3.6-1 1.7-2.2 2.8l-2.2-2.2A5 5 0 0 0 12 7Z" />
                  </svg>
                </button>
              </div>
              <div class="mt-1 flex items-center justify-between">
                <p class="text-sm text-red-600" x-show="formErrors?.password" x-text="formErrors.password"></p>
                <p class="text-xs text-gray-500" x-show="!formErrors?.password">{{ tenant_trans('edit.text_266') }}
                </p>
              </div>
            </div>

            <!-- 通知連携（Teams / Zoom） -->
            @if (TenantContext::get(App\Enums\TenantContextKey::ZOOM_AUTH_TOGGLE->value) ||
                    TenantContext::get(App\Enums\TenantContextKey::TEAMS_AUTH_TOGGLE->value) ||
                    TenantContext::get(App\Enums\TenantContextKey::EMAIL_AUTH_TOGGLE->value))
              <section class="shadow-xs rounded-xl border border-gray-200">
                <div class="flex items-center justify-between border-b px-4 py-3">
                  <div class="flex items-center gap-2">
                    <span class="grid h-7 w-7 place-items-center rounded-md bg-amber-50 text-amber-600">
                      <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
                        <path d="M12 22a2 2 0 0 0 2-2H10a2 2 0 0 0 2 2Zm7-6V11a7 7 0 1 0-14 0v5L3 18v2h18v-2Z" />
                      </svg>
                    </span>
                    <h4 class="text-sm font-semibold text-gray-900">{{ tenant_trans('edit.text_267') }}</h4>
                  </div>
                  <span class="text-xs text-gray-400">{{ tenant_trans('edit.text_268') }}</span>
                </div>

                <div class="grid gap-5 p-4 text-sm">
                  {{-- ===== Teams Block ===== --}}
                  @if (TenantContext::get(App\Enums\TenantContextKey::TEAMS_AUTH_TOGGLE->value))
                    <div class="rounded-lg border border-gray-200">
                      <div class="flex items-center justify-between border-b px-3 py-2">
                        <p class="text-sm font-medium text-gray-900">{{ tenant_trans('edit.text_269') }}</p>
                        <div class="flex items-center gap-2">
                          <button :disabled="submitting || testLoading.teams" @click="testTeams()"
                            class="shadow-xs rounded-md border border-gray-300 bg-white px-3 py-1.5 text-xs text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-60"
                            type="button">
                            <span x-show="!testLoading.teams">{{ tenant_trans('edit.text_270') }}</span>
                            <span x-show="testLoading.teams">{{ tenant_trans('edit.text_271') }}</span>
                          </button>
                        </div>
                      </div>

                      <!-- Teams: ユーザーUUID -->
                      <div class="grid grid-cols-1 gap-2 px-3 py-3 sm:grid-cols-4 sm:items-center sm:gap-3">
                        <label class="text-sm font-medium text-gray-800 sm:text-right"
                          for="create_teams_guid">{{ tenant_trans('edit.text_272') }}</label>
                        <div class="sm:col-span-3">
                          <input :aria-describedby="formErrors.teams_guid ? 'create_teams_guid_error' : null"
                            :aria-invalid="!!formErrors.teams_guid" :data-invalid="!!formErrors.teams_guid"
                            autocomplete="off"
                            class="{{ $focusBorder500 }} {{ $focusRing200 }} w-full rounded-md border border-gray-200 p-2 transition placeholder:text-gray-400/80 focus-visible:ring-2 focus-visible:ring-offset-1 disabled:cursor-not-allowed disabled:bg-gray-50 disabled:text-gray-500 data-[invalid=true]:border-red-500 data-[invalid=true]:ring-1 data-[invalid=true]:ring-red-400"
                            id="create_teams_guid" inputmode="text" maxlength="64"
                            placeholder="{{ tenant_trans('edit.text_296') }}" x-bind:disabled="submitting"
                            x-model.trim="form.teams_guid" />
                          <div class="mt-1 flex items-center justify-between">
                            <p class="text-sm text-red-600" id="create_teams_guid_error"
                              x-show="formErrors.teams_guid" x-text="formErrors.teams_guid"></p>
                            <p class="text-xs tabular-nums text-gray-400"
                              x-text="(form.teams_guid?.length || 0) + '/64'"></p>
                          </div>
                          <p class="mt-1 text-xs text-gray-500">{{ tenant_trans('edit.text_273') }}</p>
                        </div>
                      </div>

                      <!-- Teams: チャンネルID -->
                      <div class="grid grid-cols-1 gap-2 px-3 pb-3 sm:grid-cols-4 sm:items-center sm:gap-3">
                        <label class="text-sm font-medium text-gray-800 sm:text-right"
                          for="create_teams_channel_id">{{ tenant_trans('edit.text_274') }}</label>
                        <div class="sm:col-span-3">
                          <input
                            :aria-describedby="formErrors.teams_channel_id ? 'create_teams_channel_id_error' : null"
                            :aria-invalid="!!formErrors.teams_channel_id"
                            :data-invalid="!!formErrors.teams_channel_id" autocomplete="off"
                            class="{{ $focusBorder500 }} {{ $focusRing200 }} w-full rounded-md border border-gray-200 p-2 transition placeholder:text-gray-400/80 focus-visible:ring-2 focus-visible:ring-offset-1 disabled:cursor-not-allowed disabled:bg-gray-50 disabled:text-gray-500 data-[invalid=true]:border-red-500 data-[invalid=true]:ring-1 data-[invalid=true]:ring-red-400"
                            id="create_teams_channel_id" inputmode="text" maxlength="255"
                            placeholder="{{ tenant_trans('edit.text_297') }}" x-bind:disabled="submitting"
                            x-model.trim="form.teams_channel_id" />
                          <div class="mt-1 flex items-center justify-between">
                            <p class="text-sm text-red-600" id="create_teams_channel_id_error"
                              x-show="formErrors.teams_channel_id" x-text="formErrors.teams_channel_id"></p>
                            <p class="text-xs tabular-nums text-gray-400"
                              x-text="(form.teams_channel_id?.length || 0) + '/255'"></p>
                          </div>
                          <p class="mt-1 text-xs text-gray-500">
                            {{ tenant_trans('edit.text_275') }}<code>19:…@thread.tacv2</code>{{ tenant_trans('edit.text_276') }}
                          </p>
                        </div>
                      </div>
                    </div>
                  @endif

                  {{-- ===== Zoom Block ===== --}}
                  @if (TenantContext::get(App\Enums\TenantContextKey::ZOOM_AUTH_TOGGLE->value))
                    <div class="rounded-lg border border-gray-200">
                      <div class="flex items-center justify-between border-b px-3 py-2">
                        <p class="text-sm font-medium text-gray-900">{{ tenant_trans('edit.text_277') }}</p>
                        <div class="flex items-center gap-2">
                          <button :disabled="submitting || testLoading.zoom" @click="testZoom()"
                            class="shadow-xs rounded-md border border-gray-300 bg-white px-3 py-1.5 text-xs text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-60"
                            type="button">
                            <span x-show="!testLoading.zoom">{{ tenant_trans('edit.text_278') }}</span>
                            <span x-show="testLoading.zoom">{{ tenant_trans('edit.text_279') }}</span>
                          </button>
                        </div>
                      </div>

                      <!-- Zoom: Webhook URL -->
                      <div class="grid grid-cols-1 gap-2 px-3 py-3 sm:grid-cols-4 sm:items-center sm:gap-3">
                        <label class="text-sm font-medium text-gray-800 sm:text-right" for="create_zooms_webhook_url">
                          Zoom Webhook URL
                        </label>
                        <div class="sm:col-span-3">
                          <input
                            :aria-describedby="formErrors.zooms_webhook_url ? 'create_zooms_webhook_url_error' : null"
                            :aria-invalid="!!formErrors.zooms_webhook_url"
                            :data-invalid="!!formErrors.zooms_webhook_url" autocomplete="off"
                            class="{{ $focusBorder500 }} {{ $focusRing200 }} w-full rounded-md border border-gray-200 p-2 transition placeholder:text-gray-400/80 focus-visible:ring-2 focus-visible:ring-offset-1 disabled:cursor-not-allowed disabled:bg-gray-50 disabled:text-gray-500 data-[invalid=true]:border-red-500 data-[invalid=true]:ring-1 data-[invalid=true]:ring-red-400"
                            id="create_zooms_webhook_url" inputmode="url" maxlength="512"
                            placeholder="{{ tenant_trans('edit.text_298') }}" type="url"
                            x-bind:disabled="submitting" x-model.trim="form.zooms_webhook_url" />
                          <div class="mt-1 flex items-center justify-between">
                            <p class="text-sm text-red-600" id="create_zooms_webhook_url_error"
                              x-show="formErrors.zooms_webhook_url" x-text="formErrors.zooms_webhook_url"></p>
                            <p class="text-xs tabular-nums text-gray-400"
                              x-text="(form.zooms_webhook_url?.length || 0) + '/512'"></p>
                          </div>
                          <p class="mt-1 text-xs text-gray-500">{{ tenant_trans('edit.text_280') }}</p>
                        </div>
                      </div>

                      <!-- Zoom: APIトークン -->
                      <div class="grid grid-cols-1 gap-2 px-3 pb-3 sm:grid-cols-4 sm:items-start sm:gap-3">
                        <label class="pt-2 text-sm font-medium text-gray-800 sm:text-right"
                          for="create_zooms_token_code">{{ tenant_trans('edit.text_281') }}</label>
                        <div class="sm:col-span-3">
                          <div class="relative">
                            <input
                              :aria-describedby="formErrors.zooms_token_code ? 'create_zooms_token_code_error' :
                                  'create_zooms_token_code_hint'"
                              :aria-invalid="!!formErrors.zooms_token_code"
                              :data-invalid="!!formErrors.zooms_token_code"
                              :type="showZoomToken ? 'text' : 'password'" autocomplete="off"
                              class="{{ $focusBorder500 }} {{ $focusRing200 }} w-full rounded-md border border-gray-200 p-2 pr-10 transition placeholder:text-gray-400/80 focus-visible:ring-2 focus-visible:ring-offset-1 disabled:cursor-not-allowed disabled:bg-gray-50 disabled:text-gray-500 data-[invalid=true]:border-red-500 data-[invalid=true]:ring-1 data-[invalid=true]:ring-red-400"
                              id="create_zooms_token_code" maxlength="255"
                              placeholder="{{ tenant_trans('edit.text_299') }}" x-bind:disabled="submitting"
                              x-model="form.zooms_token_code" />
                            <button :aria-label="{{ tenant_trans('edit.text_300') }}"
                              :aria-pressed="showZoomToken.toString()" @click="showZoomToken=!showZoomToken"
                              class="focus:outline-hidden absolute inset-y-0 right-2 inline-flex items-center rounded-sm px-1.5 text-gray-500 hover:text-gray-700"
                              type="button" x-bind:disabled="submitting">
                              <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24" x-show="!showZoomToken">
                                <path
                                  d="M12 5c-7 0-10 7-10 7s3 7 10 7 10-7 10-7-3-7-10-7Zm0 12a5 5 0 1 1 0-10 5 5 0 0 1 0 10Z" />
                              </svg>
                              <svg class="h-5 w-5" fill="currentColor" viewBox="0 0 24 24" x-show="showZoomToken">
                                <path
                                  d="M2.3 1.3 1 2.6l3.3 3.3C2.5 7.3 1.3 9 1 12c0 0 3 7 11 7 2.7 0 4.9-.7 6.6-1.8l3.4 3.4 1.3-1.3L2.3 1.3ZM12 17c-5.5 0-8-5-8-5 .4-.7 1.3-2 2.8-3.2l2.1 2.1A5 5 0 0 0 12 17Zm0-10c5.5 0 8 5 8 5-.3.6-1 1.7-2.2 2.8l-2.2-2.2A5 5 0 0 0 12 7Z" />
                              </svg>
                            </button>
                          </div>
                          <div class="mt-1 flex items-center justify-between">
                            <p class="text-sm text-red-600" id="create_zooms_token_code_error"
                              x-show="formErrors.zooms_token_code" x-text="formErrors.zooms_token_code"></p>
                            <p class="text-xs text-gray-500" id="create_zooms_token_code_hint"
                              x-show="!formErrors.zooms_token_code">{{ tenant_trans('edit.text_282') }}</p>
                          </div>
                        </div>
                      </div>
                    </div>
                  @endif
                </div>
              </section>

            @endif

            <!-- 備考 -->
            <div>
              <label class="mb-1 block font-medium text-gray-800"
                for="note">{{ tenant_trans('edit.remarks') }}</label>
              <div class="relative">
                <textarea :aria-describedby="formErrors.note ? 'note_error' : null" :aria-invalid="!!formErrors.note"
                  :data-invalid="!!formErrors.note"
                  class="{{ $focusBorder500 }} {{ $focusRing200 }} max-h-40 w-full overflow-auto rounded-md border border-gray-200 p-2 transition placeholder:text-gray-400/80 focus-visible:ring-2 focus-visible:ring-offset-1 disabled:cursor-not-allowed disabled:bg-gray-50 disabled:text-gray-500 data-[invalid=true]:border-red-500 data-[invalid=true]:ring-1 data-[invalid=true]:ring-red-400"
                  id="note" maxlength="255" name="note" placeholder="{{ tenant_trans('edit.text_301') }}" rows="4"
                  x-bind:disabled="submitting" x-model.trim="form.note"></textarea>
                <div class="mt-1 flex items-center justify-between">
                  <p class="text-sm text-red-600" id="note_error" x-show="formErrors.note" x-text="formErrors.note">
                  </p>
                  <p class="text-xs tabular-nums text-gray-400" x-text="(form.note?.length || 0) + '/255'"></p>
                </div>
              </div>
            </div>

            <!-- 権限（必須） -->
            <div>
              <div class="relative">
                <x-back::select :error="'formErrors.role_id'"
                  class="{{ $focusBorder500 }} {{ $focusRing200 }} w-full rounded-md border border-gray-300 bg-white p-2 pr-10 transition focus-visible:ring-2 focus-visible:ring-offset-1"
                  id="role_id" labelHtml="{{ tenant_trans('edit.role') }} {!! $req !!}"
                  x-bind:aria-busy="anyOptLoading ? 'true' : 'false'" x-bind:disabled="anyOptLoading || submitting"
                  x-model="form.role_id">
                  <option value="">{{ tenant_trans('edit.text_283') }}</option>
                  <template :key="role.id" x-for="role in availableRoles">
                    <option :value="String(role.id)" x-text="role.name"></option>
                  </template>
                  <option disabled x-show="anyOptLoading">{{ tenant_trans('edit.text_284') }}</option>
                  <option disabled x-show="!anyOptLoading && availableRoles.length === 0">
                    {{ tenant_trans('edit.text_285') }}</option>
                </x-back::select>

                <svg aria-hidden="true"
                  class="pointer-events-none absolute right-2 top-1/2 h-4 w-4 -translate-y-1/2 animate-spin text-gray-400"
                  fill="none" viewBox="0 0 24 24" x-show="anyOptLoading">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="4"
                    stroke="currentColor"></circle>
                  <path class="opacity-75" d="M4 12a8 8 0 0 1 8-8V4" fill="currentColor"></path>
                </svg>
              </div>
              <p class="mt-1 text-sm text-red-600" x-show="formErrors?.role_id" x-text="formErrors.role_id"></p>
            </div>

            <!-- 商品メインカテゴリ（複数） -->
            <div>
              <div class="relative">
                <x-back::select-multi
                  class="{{ $focusRing200 ?? 'focus:ring-indigo-200' }} {{ $focusBorder500 ?? 'focus:border-indigo-500' }} {{ $neutral['border'] ?? 'border-gray-300' }} focus:outline-hidden w-full rounded-sm p-2 pr-10 text-sm focus:ring-2"
                  error="formErrors.product_main_category_id" label="{{ tenant_trans('edit.text_302') }}"
                  model="form.product_main_category_id" optionsVariable="availableMainCategory"
                  x-bind:aria-busy="anyOptLoading ? 'true' : 'false'" x-bind:disabled="anyOptLoading || submitting"
                  x-model="form.product_main_category_id" />
                <svg aria-hidden="true"
                  class="pointer-events-none absolute right-2 top-1/2 h-4 w-4 -translate-y-1/2 animate-spin text-gray-400"
                  fill="none" viewBox="0 0 24 24" x-show="anyOptLoading">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="4"
                    stroke="currentColor"></circle>
                  <path class="opacity-75" d="M4 12a8 8 0 0 1 8-8V4" fill="currentColor"></path>
                </svg>
              </div>
              <p class="mt-1 text-sm text-red-600" x-show="formErrors.product_main_category_id"
                x-text="formErrors.product_main_category_id"></p>
            </div>

            <!-- 担当店舗（複数） -->
            <div>
              <div class="relative">
                <x-back::select-multi
                  class="{{ $focusRing200 ?? 'focus:ring-indigo-200' }} {{ $focusBorder500 ?? 'focus:border-indigo-500' }} {{ $neutral['border'] ?? 'border-gray-300' }} focus:outline-hidden w-full rounded-sm p-2 pr-10 text-sm focus:ring-2"
                  error="formErrors.store_id" label="{{ tenant_trans('edit.text_303') }}" model="form.store_id"
                  optionsVariable="multiStores" x-bind:aria-busy="anyOptLoading ? 'true' : 'false'"
                  x-bind:disabled="anyOptLoading || submitting" x-model="form.store_id" />
                <svg aria-hidden="true"
                  class="pointer-events-none absolute right-2 top-1/2 h-4 w-4 -translate-y-1/2 animate-spin text-gray-400"
                  fill="none" viewBox="0 0 24 24" x-show="anyOptLoading">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="4"
                    stroke="currentColor"></circle>
                  <path class="opacity-75" d="M4 12a8 8 0 0 1 8-8V4" fill="currentColor"></path>
                </svg>
              </div>
              <p class="mt-1 text-sm text-red-600" x-show="formErrors?.store_id" x-text="formErrors.store_id"></p>
            </div>

            <!-- 担当部門（複数） -->
            <div>
              <div class="relative">
                <x-back::select-multi
                  class="{{ $focusRing200 ?? 'focus:ring-indigo-200' }} {{ $focusBorder500 ?? 'focus:border-indigo-500' }} {{ $neutral['border'] ?? 'border-gray-300' }} focus:outline-hidden w-full rounded-sm p-2 pr-10 text-sm focus:ring-2"
                  error="formErrors.dept_id" label="{{ tenant_trans('edit.text_304') }}" model="form.dept_id"
                  optionsVariable="multiDepartments" x-bind:aria-busy="anyOptLoading ? 'true' : 'false'"
                  x-bind:disabled="anyOptLoading || submitting" x-model="form.dept_id" />
                <svg aria-hidden="true"
                  class="pointer-events-none absolute right-2 top-1/2 h-4 w-4 -translate-y-1/2 animate-spin text-gray-400"
                  fill="none" viewBox="0 0 24 24" x-show="anyOptLoading">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="4"
                    stroke="currentColor"></circle>
                  <path class="opacity-75" d="M4 12a8 8 0 0 1 8-8V4" fill="currentColor"></path>
                </svg>
              </div>
              <p class="mt-1 text-sm text-red-600" x-show="formErrors?.dept_id" x-text="formErrors.dept_id"></p>
            </div>

            <!-- サプライヤー -->
            <div>
              <div class="relative">
                <x-back::select :error="'formErrors.supplier_id'"
                  class="{{ $focusBorder500 }} {{ $focusRing200 }} w-full rounded-md border border-gray-300 bg-white p-2 pr-10 transition focus-visible:ring-2 focus-visible:ring-offset-1"
                  id="supplier_id" label="{{ tenant_trans('edit.supplier') }}"
                  x-bind:aria-busy="anyOptLoading ? 'true' : 'false'" x-bind:disabled="anyOptLoading || submitting"
                  x-model="form.supplier_id">
                  <option value="">{{ tenant_trans('edit.text_286') }}</option>
                  <template :key="supplier.supplier_id" x-for="supplier in availableSuppliers">
                    <option :value="String(supplier.supplier_id)"
                      x-text="'[' + (supplier.supplier_key ?? '') + '] ' + (supplier.supplier_name ?? '')"></option>
                  </template>
                  <option disabled x-show="anyOptLoading">{{ tenant_trans('edit.text_287') }}</option>
                  <option disabled x-show="!anyOptLoading && availableSuppliers.length === 0">
                    {{ tenant_trans('edit.text_288') }}</option>
                </x-back::select>

                <svg aria-hidden="true"
                  class="pointer-events-none absolute right-2 top-1/2 h-4 w-4 -translate-y-1/2 animate-spin text-gray-400"
                  fill="none" viewBox="0 0 24 24" x-show="anyOptLoading">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="4"
                    stroke="currentColor"></circle>
                  <path class="opacity-75" d="M4 12a8 8 0 0 1 8-8V4" fill="currentColor"></path>
                </svg>
              </div>
              <p class="mt-1 text-sm text-red-600" x-show="formErrors?.supplier_id" x-text="formErrors.supplier_id">
              </p>
            </div>
          </div>

          <!-- Footer (sticky inside scroll) -->
          <div
            class="drop-shadow-xs sticky bottom-0 z-10 -mx-6 mt-6 border-t bg-white/90 px-6 py-4 backdrop-blur-sm supports-[backdrop-filter]:bg-white/70">
            <div class="flex items-center justify-end gap-2">
              <x-back::button :tone="'neutral'"
                class="{{ $focusRing }} focus:outline-hidden active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-60"
                type="button" x-bind:disabled="submitting"
                x-on:click="isEditDialogOpen = false">{{ tenant_trans('edit.cancel') }}</x-back::button>

              <x-back::button
                class="{{ $btnPrimary }} {{ $focusRing }} focus:outline-hidden inline-flex items-center gap-2 shadow-sm hover:brightness-[.97] active:scale-[0.99] disabled:cursor-not-allowed disabled:opacity-50"
                type="submit" x-bind:disabled="submitting || anyOptLoading">
                <svg aria-hidden="true" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24"
                  x-show="submitting">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke-width="4"
                    stroke="currentColor"></circle>
                  <path class="opacity-75" d="M4 12a8 8 0 0 1 8-8V4" fill="currentColor"></path>
                </svg>
                <span>{{ tenant_trans('edit.update') }}</span>
              </x-back::button>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>
