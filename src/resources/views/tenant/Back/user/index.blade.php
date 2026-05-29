@extends('tenant.Back.layouts.master')

@section('content')
  @php
    // Theme tokens from theme_vars.php (bound via View::composer)
    // We build a reusable "panel" class from your palette.
    $panel =
        ($rounded ?? 'rounded-md') .
        ' ' .
        ($neutral['border'] ?? 'border-gray-200') .
        ' ' .
        ($surface['panel'] ?? 'bg-white/90') .
        ' border border-gray-200 shadow-xs';

    // Reusable input styling that respects tenant focus colors
    $inputCls =
        ($rounded ?? 'rounded-md') .
        ' ' .
        ($neutral['border'] ?? 'border-gray-300') .
        ' ' .
        ($focusBorder500 ?? 'focus:border-indigo-500') .
        ' ' .
        ($focusRing200 ?? 'focus:ring-indigo-200') .
        ' w-full';
  @endphp

  <div class="container mx-auto px-4 py-6" x-data="master_users_index()">
    @include('tenant.Back.components.global_loading')
    <div class="space-y-6">
      <!-- Header -->
      <div class="flex items-start justify-between gap-3">
        <div>
          <h1 class="text-2xl font-semibold tracking-tight text-gray-900">{{ tenant_trans('index.text_149') }}</h1>
          <p class="mt-1 text-sm text-gray-600">{{ tenant_trans('index.text_150') }}</p>
        </div>
        @has_any_permission([\App\Enums\Permission::EDIT_USER_MASTER])
          <x-back::button :color="true" icon="fas fa-user-plus" label="{{ tenant_trans('lang.new_registration') }}"
            on-click="openCreate()" />
        @endhas_any_permission
      </div>

      <!-- Filters -->
      <div class="{{ $panel }}">
        <div @keydown.window.enter="loadUsers(1)"
          @keydown.window.escape="searchKeyword='';selectedRole='';selectedPermission='';selectedStore='';selectedSupplier='';selectedMainCategory='';selectedMainForm='';"
          @keydown.window="
 if ($event.key === '/' && !['INPUT','TEXTAREA','SELECT'].includes($event.target.tagName)) {
 $event.preventDefault();
 $refs.kw?.focus();
 }
 "
          class="p-6">
          <div class="mb-4 flex items-center justify-between">
            <h2 class="text-lg font-semibold text-gray-900">{{ tenant_trans('index.text_094') }}</h2>
            <div class="text-xs text-gray-500">{{ tenant_trans('index.text_151') }}</div>
          </div>

          <div class="grid grid-cols-1 items-end gap-5 md:grid-cols-5">
            <div class="md:col-span-2">
              <label class="mb-1 block text-sm font-medium">{{ tenant_trans('index.text_152') }}</label>
              <div class="relative">
                <x-back::input class="{{ $inputCls }}" placeholder="{{ tenant_trans('index.text_162') }}"
                  type="search" x-model="searchKeyword" x-ref="kw" />
                <svg aria-hidden="true"
                  class="pointer-events-none absolute right-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400"
                  fill="currentColor" viewBox="0 0 20 20">
                  <path clip-rule="evenodd"
                    d="M12.9 14.32a8 8 0 111.414-1.414l3.39 3.39a1 1 0 01-1.414 1.414l-3.39-3.39zM8 14a6 6 0 100-12 6 6 0 000 12z"
                    fill-rule="evenodd" />
                </svg>
              </div>
            </div>

            <div>
              <label class="mb-1 block text-sm font-medium">{{ tenant_trans('index.role') }}</label>
              <x-back::select class="{{ $inputCls }}" x-model="selectedRole">
                <option value="">{{ tenant_trans('index.text_154') }}</option>
                <template :key="role.name" x-for="role in availableRoles">
                  <option :value="role.name" x-text="role.name"></option>
                </template>
              </x-back::select>
            </div>

            <div>
              <label class="mb-1 block text-sm font-medium">{{ tenant_trans('index.permission') }}</label>
              <x-back::select class="{{ $inputCls }}" x-model="selectedPermission">
                <option value="">{{ tenant_trans('index.text_156') }}</option>
                <template :key="permission.name" x-for="permission in availablePermissions">
                  <option :value="permission.name" x-text="permission.name"></option>
                </template>
              </x-back::select>
            </div>

            <div>
              <label class="mb-1 block text-sm font-medium">{{ tenant_trans('index.text_157') }}</label>
              <x-back::select class="{{ $inputCls }}" x-model="selectedStore">
                <option value="">{{ tenant_trans('index.text_158') }}</option>
                <template :key="store.store_id" x-for="store in availableStores">
                  <option :value="store.store_id" x-text="store.store_name"></option>
                </template>
              </x-back::select>
            </div>

            <div>
              <label class="mb-1 block text-sm font-medium">{{ tenant_trans('index.supplier') }}</label>
              <x-back::select class="{{ $inputCls }}" x-model="selectedSupplier">
                <option value="">{{ tenant_trans('index.text_159') }}</option>
                <template :key="supplier.supplier_id" x-for="supplier in availableSuppliers">
                  <option :value="supplier.supplier_id" x-text="supplier.supplier_name"></option>
                </template>
              </x-back::select>
            </div>

            <div class="md:col-span-5">
              <div class="grid grid-cols-1 items-end gap-5 md:grid-cols-2">
                <div>
                  <label class="mb-1 block text-sm font-medium">{{ tenant_trans('lang.main_category') }}</label>
                  <x-back::select class="{{ $inputCls }}" x-model="selectedMainCategory">
                    <option value="">{{ tenant_trans('index.text_154') }}</option>
                    <template :key="opt.id" x-for="opt in mainCategoryOptions">
                      <option :value="opt.id" x-text="opt.name"></option>
                    </template>
                  </x-back::select>
                </div>
                <div>
                  <label
                    class="mb-1 block text-sm font-medium">{{ tenant_trans('sidebar.form_main_category_master') }}</label>
                  <x-back::select class="{{ $inputCls }}" x-model="selectedMainForm">
                    <option value="">{{ tenant_trans('index.text_154') }}</option>
                    <template :key="opt.id" x-for="opt in mainFormOptions">
                      <option :value="opt.id" x-text="opt.name"></option>
                    </template>
                  </x-back::select>
                </div>
              </div>
            </div>

            <div class="mt-2 flex items-center justify-end gap-2 md:col-span-5">
              <x-back::button icon="fas fa-eraser"
                on-click="searchKeyword='';selectedRole='';selectedPermission='';selectedStore='';selectedSupplier='';selectedMainCategory='';selectedMainForm='';">{{ tenant_trans('index.clear') }}</x-back::button>

              <x-back::button :color="true" icon="fas fa-search"
                on-click="loadUsers(1)">{{ tenant_trans('lang.search') }}</x-back::button>
            </div>
          </div>

          <!-- Active filter summary -->
          <div class="mt-3 flex flex-wrap gap-2 text-xs"
            x-show="searchKeyword || selectedRole || selectedPermission || selectedStore || selectedSupplier || selectedMainCategory || selectedMainForm"
            x-transition>
            <span class="text-gray-500">適用フィルター:</span>
            <template x-if="searchKeyword">
              <span
                class="{{ $neutral['border'] ?? 'border-gray-300' }} rounded-full border border-gray-200 px-2 py-0.5">
                キーワード: <strong x-text="searchKeyword"></strong>
              </span>
            </template>
            <template x-if="selectedRole">
              <span
                class="{{ $neutral['border'] ?? 'border-gray-300' }} rounded-full border border-gray-200 px-2 py-0.5">
                ロール: <strong x-text="selectedRole"></strong>
              </span>
            </template>
            <template x-if="selectedPermission">
              <span
                class="{{ $neutral['border'] ?? 'border-gray-300' }} rounded-full border border-gray-200 px-2 py-0.5">
                権限: <strong x-text="selectedPermission"></strong>
              </span>
            </template>
            <template x-if="selectedStore">
              <span
                class="{{ $neutral['border'] ?? 'border-gray-300' }} rounded-full border border-gray-200 px-2 py-0.5">
                店舗: <strong x-text="selectedStore"></strong>
              </span>
            </template>
            <template x-if="selectedSupplier">
              <span
                class="{{ $neutral['border'] ?? 'border-gray-300' }} rounded-full border border-gray-200 px-2 py-0.5">
                サプライヤー: <strong x-text="selectedSupplier"></strong>
              </span>
            </template>
            <template x-if="selectedMainCategory">
              <span
                class="{{ $neutral['border'] ?? 'border-gray-300' }} rounded-full border border-gray-200 px-2 py-0.5">
                {{ tenant_trans('lang.main_category') }}: <strong x-text="selectedMainCategoryLabel"></strong>
              </span>
            </template>
            <template x-if="selectedMainForm">
              <span
                class="{{ $neutral['border'] ?? 'border-gray-300' }} rounded-full border border-gray-200 px-2 py-0.5">
                {{ tenant_trans('sidebar.form_main_category_master') }}: <strong x-text="selectedMainFormLabel"></strong>
              </span>
            </template>
          </div>
        </div>
      </div>

      <!-- List -->
      <div class="{{ $panel }}">
        <div class="p-6">
          <!-- List header -->
          <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-lg font-semibold text-gray-900">{{ tenant_trans('index.text_160') }}</h2>
            <div class="flex items-center gap-2">
              @has_any_permission([\App\Enums\Permission::EDIT_USER_MASTER])
                @include('tenant.Back.layouts.csv_buttons')
              @endhas_any_permission
            </div>
          </div>

          <!-- Metrics -->
          <div class="mb-3 flex items-center justify-between text-sm text-gray-600">
            <div>
              <template x-if="loading"><span
                  class="ml-1 text-gray-400">{{ tenant_trans('index.text_076') }}</span></template>
            </div>
            <div class="hidden md:block">ヒント: 行の右端のアイコンから編集・削除できます</div>
          </div>

          <!-- Loading skeleton -->
          <template x-if="loading">
            <div class="space-y-2">
              <div class="{{ $rounded ?? 'rounded-md' }} h-10 animate-pulse bg-gray-100"></div>
              <div class="{{ $rounded ?? 'rounded-md' }} h-10 animate-pulse bg-gray-100"></div>
              <div class="{{ $rounded ?? 'rounded-md' }} h-10 animate-pulse bg-gray-100"></div>
            </div>
          </template>

          <!-- Empty state -->
          <template x-if="!loading && (!users || users.length === 0)">
            <div
              class="{{ $rounded ?? 'rounded-md' }} {{ $neutral['border'] ?? 'border-gray-300' }} flex flex-col items-center justify-center border border-dashed p-10 text-center">
              <svg aria-hidden="true" class="mb-3 h-8 w-8 text-gray-400" fill="currentColor" viewBox="0 0 24 24">
                <path d="M12 7a5 5 0 100 10 5 5 0 000-10z" />
                <path
                  d="M19 7h-1.18A3 3 0 0015 5H9a3 3 0 00-2.82 2H5a2 2 0 00-2 2v6a2 2 0 002 2h14a2 2 0 002-2V9a2 2 0 00-2-2z" />
              </svg>
              <p class="text-sm text-gray-700">{{ tenant_trans('lang.no_setting') }}</p>
            </div>
          </template>

          <!-- Table -->
          <div class="relative overflow-x-auto" x-show="!loading && users && users.length > 0">
            @php
              $columns = [
                  ['label' => 'ID', 'field' => 'id'],
                  ['label' => 'ログインID', 'field' => 'login_id'],
                  ['label' => '氏名', 'field' => 'name'],
                  // ['label' => 'メールアドレス', 'field' => 'email'],
                  ['label' => 'ロール', 'field' => 'roles', 'type' => 'badge', 'classFunction' => 'getRoleClass'],
                  [
                      'label' => '権限',
                      'field' => 'permissions',
                      'type' => 'badge',
                      'classFunction' => 'getPermissionClass',
                  ],
                  ['label' => '所属店舗', 'field' => 'stores', 'type' => 'badge'],
                  ['label' => 'サプライヤー', 'field' => 'suppliers'],
                  ['label' => '備考', 'field' => 'note'],
                  ['label' => '部門', 'field' => 'department'],
                  // ['label' => 'SSOトークン', 'field' => 'sso_token_hash'],
              ];

              $rowActions = [];
              if (has_any_permission([\App\Enums\Permission::EDIT_USER_MASTER])) {
                  $rowActions = [
                      [
                          'icon' => 'fas fa-copy',
                          'class' => 'text-indigo-600 hover:text-indigo-800 px-2 py-1',
                          'onClick' => 'cloneUser(record.id)',
                      ],
                      [
                          'icon' => 'fas fa-pencil',
                          'class' => 'text-gray-600 hover:text-gray-900 px-2 py-1',
                          'onClick' => 'editUser(record.id)',
                      ],
                      [
                          'icon' => 'fas fa-trash',
                          'class' => 'text-red-500 hover:text-red-700 px-2 py-1',
                          'onClick' => 'deleteUser(record.id)',
                      ],
                  ];
              }
            @endphp

            <x-back::table :actions="$rowActions" :columns="$columns" :loading="'loading'" :records="'users'">
              <x-slot:caption>
                {{-- 左側：総件数＆表示レンジ --}}
                <div class="flex flex-wrap items-center gap-2">
                  <span
                    class="{{ $neutral['border'] ?? 'border-gray-200' }} inline-flex items-center gap-1 rounded-full border border-gray-200 px-2.5 py-1 text-gray-700">
                    <i class="fas fa-database"></i>
                    <span>{{ tenant_trans('index.text_078') }}</span>
                    <strong class="text-gray-900" x-text="totalCount?.toLocaleString()"></strong>
                  </span>

                  <span
                    class="{{ $neutral['border'] ?? 'border-gray-200' }} inline-flex items-center gap-1 rounded-full border border-gray-200 px-2.5 py-1 text-gray-700">
                    <i class="fas fa-list-ol"></i>
                    <span>{{ tenant_trans('index.display') }}</span>
                    <strong class="text-gray-900"
                      x-text="`${showingFrom?.toLocaleString()}–${showingTo?.toLocaleString()}`"></strong>
                    <span class="text-gray-500">/</span>
                    <span x-text="totalCount?.toLocaleString()"></span><span>{{ tenant_trans('index.text_080') }}</span>
                  </span>

                  <template
                    x-if="searchKeyword || (selectedRole && selectedRole!=='all') || (selectedPermission && selectedPermission!=='all') || (selectedStore && selectedStore!=='all') || (selectedSupplier && selectedSupplier!=='all') || selectedMainCategory || selectedMainForm">
                    <span
                      class="{{ $neutral['border'] ?? 'border-gray-200' }} inline-flex items-center gap-1 rounded-full border border-gray-200 px-2.5 py-1 text-gray-700">
                      <i class="fas fa-filter"></i>
                      <span>{{ tenant_trans('index.text_161') }}</span>
                    </span>
                  </template>
                </div>

                {{-- Right: subtle progress & reset --}}
                <div class="flex w-full items-center gap-3 md:w-72">
                  <div class="w-full">
                    <div class="{{ $neutral['border'] ?? 'border-gray-200' }} h-2 overflow-hidden rounded-full border">
                      <div :aria-valuenow="percentShownSoFar" :style="`width: ${percentShownSoFar}%`"
                        :title="`${percentShownSoFar}%`" aria-valuemax="100" aria-valuemin="0"
                        class="{{ $bgClass }} h-full transition-all duration-300" role="progressbar"></div>
                    </div>
                    <div class="{{ $text['500'] ?? 'text-gray-500' }} mt-1 text-right text-xs"
                      x-text="`${percentShownSoFar}%`"></div>
                  </div>

                  <button @click="clear()"
                    class="{{ $neutral['border'] ?? 'border-gray-300' }} {{ $text['700'] ?? 'text-gray-700' }} hover:{{ $text['900'] ?? 'text-gray-900' }} {{ $focusRing ?? 'focus-visible:ring-2 focus-visible:ring-emerald-500' }} focus-visible:outline-hidden inline-flex items-center justify-center rounded-md border border-gray-200 px-2.5 py-1.5 text-xs"
                    type="button">
                    <i class="fas fa-rotate-left mr-1"></i>{{ tenant_trans('index.reset') }}</button>
                </div>
              </x-slot:caption>
            </x-back::table>

          </div>

          @include('tenant.Back.layouts.paginate')

          @has_any_permission([\App\Enums\Permission::EDIT_USER_MASTER])
            @include('tenant.Back.layouts.csv_buttons')
            @include('tenant.Back.modals.user.import')
            @include('tenant.Back.modals.user.create')
            @include('tenant.Back.modals.user.edit')
          @endhas_any_permission
        </div>
      </div>
    </div>
  </div>
@endsection
