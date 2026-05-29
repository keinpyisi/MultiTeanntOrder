@php
  // Theme variables (provided by theme_vars.php shared data)
  $containerBg = $surface['card'] ?? 'bg-white';
  $headingText = $neutral['textStrong'] ?? 'text-gray-900';
  $labelText = $neutral['textSubtle'] ?? 'text-gray-600';
  $inputText = $neutral['textStrong'] ?? 'text-gray-900';
  $inputBg = $surface['card'] ?? 'bg-white';
  $inputBorder = $neutral['border'] ?? 'border-gray-300';
  $itemHover = '';
  $panelBorder = $neutral['border'] ?? 'border-gray-200';
  $faintText = $neutral['textFaint'] ?? 'text-gray-400';
  $mutedText = $neutral['textMuted'] ?? 'text-gray-500';

  // Use theme system variables instead of parsing
  $brandBg = $bgClass ?? 'bg-emerald-600';
  $brandTextAction = $text['700'] ?? 'text-emerald-700';
  $brandBgActive = $bg['50'] ?? 'bg-emerald-50';
  $brandBorderActive = $border['200'] ?? 'border-emerald-200';

  // Use theme variables that support gradients
  $buttonBgColor = $brandBg;
  $buttonRingColor = $ring['300'] ?? 'ring-emerald-300';

  $activeGrandChildHover = $theme['is_dark'] ?? false ? 'hover:bg-emerald-900/40' : 'hover:bg-emerald-100';
@endphp

<aside
  class="{{ $containerBg }} {{ $panelBorder }} pc:sticky pc:top-6 pc:max-h-[calc(100vh-3rem)] w-full overflow-auto rounded-xl border border-gray-200 p-4 shadow-sm"
  x-cloak>
  <h2 class="{{ $headingText }} text-base font-semibold">{{ tenant_trans('sidebar.text_054') }}</h2>

  <form @submit.prevent="onSubmit" class="space-y-4" x-show="!loading">
    <!-- 商品カテゴリツリーの選択結果 -->
    <input :value="selectedNode" name="category_id" type="hidden" />

    <!-- Loading / initializing -->
    <div class="{{ $containerBg }}/80 backdrop-blur-xs flex items-center justify-center rounded-lg"
      style="height: 100%; min-height: 200px;" x-cloak x-show="!initialized" x-transition.opacity>
      <div class="loading">
        <svg aria-label="loading" class="{{ $brandTextAction }}" height="48" role="img" width="64">
          <polyline id="back" points="0.157 23.954, 14 23.954, 21.843 48, 43 0, 50 24, 64 24"
            stroke="currentColor"></polyline>
          <polyline id="front" points="0.157 23.954, 14 23.954, 21.843 48, 43 0, 50 24, 64 24"
            stroke="currentColor"></polyline>
          <polyline id="front2" points="0.157 23.954, 14 23.954, 21.843 48, 43 0, 50 24, 64 24"
            stroke="currentColor"></polyline>
        </svg>
      </div>
    </div>

    <!-- Filters -->
    <div x-show="initialized">
      <!-- 店舗グループ -->
      <div class="mb-4">
        <x-back::select-multi error="formErrors.store_group_id" label="{{ tenant_trans('sidebar.text_058') }}"
          model="form.store_group_id" optionsVariable="store_groups" />
      </div>

      <!-- 部門 -->
      <div class="mb-4">
        <x-back::select-multi error="formErrors.dept_id" label="{{ tenant_trans('sidebar.text_059') }}"
          model="form.dept_id" optionsVariable="depts" />
      </div>

      <!-- キーワード検索 -->
      <div class="mb-6">
        <label class="{{ $labelText }} mb-1 block text-xs font-medium"
          for="keyword">{{ tenant_trans('sidebar.text_055') }}</label>

        <div class="flex items-center gap-3">
          <!-- input wrapper -->
          <div class="relative grow">
            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3">
              <svg class="{{ $faintText }} h-5 w-5" fill="none" stroke-width="1.5" stroke="currentColor"
                viewBox="0 0 24 24">
                <path d="M21 21l-4.35-4.35M10.5 18a7.5 7.5 0 1 1 0-15 7.5 7.5 0 0 1 0 15z" stroke-linecap="round"
                  stroke-linejoin="round" />
              </svg>
            </span>
            <input @keydown.enter.prevent="loadProducts(1)"
              class="focus-visible:{{ $buttonRingColor }} {{ $inputBg }} {{ $inputText }} {{ $inputBorder }} focus:outline-hidden w-full rounded-md border border-gray-200 py-2 pl-10 text-sm focus:ring-2 focus-visible:ring-offset-2"
              id="keyword" placeholder="{{ tenant_trans('sidebar.text_060') }}" type="text"
              x-model="form.keyword" />
          </div>

          <!-- button not full-height, inline like second photo -->
          <button @click="loadProducts(1)"
            class="{{ $buttonBgColor }} focus-visible:{{ $buttonRingColor }} focus:outline-hidden whitespace-nowrap rounded-md px-4 py-2 text-sm text-white hover:brightness-95 focus-visible:ring-2 focus-visible:ring-offset-2"
            type="button">{{ tenant_trans('sidebar.search') }}</button>

        </div>
      </div>

      <!-- 商品カテゴリツリー -->
      <label class="{{ $labelText }} mb-1 block text-xs font-medium"
        for="storeGroup">{{ tenant_trans('sidebar.text_057') }}</label>
      <div class="{{ $inputBorder }} mb-4 rounded-lg border">
        <div class="{{ $inputText }} w-full text-sm">
          <template :key="category.unique_key" x-for="category in roots">
            <div class="{{ $inputBorder }} mb-1 border-b last:border-b-0">
              <template x-if="category.children.length > 0">
                <div>
                  <button
                    :class="selectedPathNodes.has(category.unique_key) ?
                        'font-semibold {{ $brandTextAction }} {{ $brandBgActive }}' : ''"
                    @click="toggleNode(category.unique_key); selectNode(category.unique_key)"
                    class="focus-visible:{{ $buttonRingColor }} {{ $itemHover }} focus:outline-hidden flex w-full items-center justify-between px-3 py-2 text-left focus-visible:ring-2 focus-visible:ring-offset-2"
                    type="button">
                    <span class="pc:text-lg text-base" x-text="category.category_name"></span>
                    <svg :class="{ 'rotate-90 {{ $brandTextAction }}': isOpen(category.unique_key) }"
                      class="{{ $faintText }} h-4 w-4 transition-transform duration-200" fill="none"
                      stroke-width="2" stroke="currentColor" viewBox="0 0 24 24">
                      <path d="M9 5l7 7-7 7" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                  </button>

                  <div class="{{ $inputBorder }} mt-1 border-l pl-4" x-show="isOpen(category.unique_key)">
                    <template :key="child.unique_key" x-for="child in sortedChildren(category)">
                      <div class="{{ $inputBorder }} ml-4 mt-1 border-b last:border-b-0">
                        <template x-if="child.children.length > 0">
                          <div>
                            <button
                              :class="selectedPathNodes.has(child.unique_key) ?
                                  'font-semibold {{ $brandTextAction }} {{ $brandBgActive }}' : ''"
                              @click="toggleNode(child.unique_key); selectNode(child.unique_key)"
                              class="focus-visible:{{ $buttonRingColor }} {{ $itemHover }} focus:outline-hidden flex w-full items-center justify-between px-3 py-2 text-left focus-visible:ring-2 focus-visible:ring-offset-2"
                              type="button">
                              <span class="pc:text-base text-sm" x-text="child.category_name"></span>
                              <svg :class="{ 'rotate-90 {{ $brandTextAction }}': isOpen(child.unique_key) }"
                                class="{{ $faintText }} h-4 w-4 transition-transform duration-200" fill="none"
                                stroke-width="2" stroke="currentColor" viewBox="0 0 24 24">
                                <path d="M9 5l7 7-7 7" stroke-linecap="round" stroke-linejoin="round" />
                              </svg>
                            </button>

                            <div class="{{ $inputBorder }} mt-1 border-l pl-4" x-show="isOpen(child.unique_key)">
                              <template :key="grandChild.unique_key" x-for="grandChild in child.children">
                                <div
                                  :class="selectedPathNodes.has(grandChild.unique_key) ?
                                      'font-semibold {{ $brandTextAction }} {{ $brandBgActive }}' : ''"
                                  @click="selectNode(grandChild.unique_key)"
                                  class="{{ $activeGrandChildHover }} {{ $inputBorder }} pc:text-sm cursor-pointer rounded-sm border-b px-3 py-2 text-xs last:border-b-0"
                                  x-text="grandChild.category_name"></div>
                              </template>
                            </div>
                          </div>
                        </template>

                        <template x-if="child.children.length === 0">
                          <div
                            :class="selectedPathNodes.has(child.unique_key) ?
                                'font-semibold {{ $brandTextAction }} {{ $brandBgActive }}' : ''"
                            @click="selectNode(child.unique_key)"
                            class="{{ $itemHover }} {{ $inputBorder }} pc:text-base cursor-pointer rounded-sm border-b px-3 py-2 text-sm last:border-b-0">
                            <span x-text="child.category_name"></span>
                          </div>

                        </template>
                      </div>
                    </template>
                  </div>
                </div>
              </template>

              <template x-if="category.children.length === 0">
                <div
                  :class="selectedPathNodes.has(category.unique_key) ?
                      'font-semibold {{ $brandTextAction }} {{ $brandBgActive }}' : ''"
                  @click="selectNode(category.unique_key)"
                  class="{{ $itemHover }} {{ $inputBorder }} pc:text-lg cursor-pointer rounded-sm border-b px-3 py-2 text-base font-semibold last:border-b-0"
                  x-text="category.category_name"></div>
              </template>
            </div>
          </template>
        </div>
      </div>

    </div>
  </form>
</aside>
