<div data-tab="glossary">
  <!-- Glossary Tab Content -->
  <div class="flex h-full flex-col overflow-hidden bg-white">

    <!-- Header -->
    <div class="flex items-center justify-between border-b bg-gray-50 px-6 py-4">
      <div>
        <h2 class="text-xl font-bold text-gray-800">{{ tenant_trans('tab_menu.glossary_setting') }}</h2>
        <p class="text-sm text-gray-500">{{ tenant_trans('tab_menu.glossary_setting_desc') }}</p>
      </div>
    </div>

    <!-- Toolbar -->
    <div class="flex items-center gap-4 border-b bg-white px-6 py-3">
      <div class="relative max-w-md flex-1">
        <i class="fas fa-search absolute left-3 top-1/2 -translate-y-1/2 text-gray-400"></i>
        <input
          class="w-full rounded-lg border border-gray-200 py-2 pl-10 pr-4 focus:border-indigo-500 focus:ring-2 focus:ring-indigo-500"
          placeholder="{{ tenant_trans('tab_menu.glossary_search_placeholder') }}" type="text"
          x-model="glossary.search">
      </div>
      <div class="flex-1"></div>
      <button @click="fetchGlossary()" class="rounded-sm px-3 py-2 text-gray-600 hover:text-indigo-600">
        <i :class="{ 'animate-spin': glossary.loading }" class="fas fa-sync-alt"></i>
        {{ tenant_trans('tab_menu.glossary_refresh') }}
      </button>
      <button :disabled="glossary.loading || !glossary.hasChanges" @click="saveGlossary()"
        class="rounded-lg bg-indigo-600 px-6 py-2 text-white hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50">
        <i class="fas fa-save mr-2"></i> {{ tenant_trans('tab_menu.glossary_save') }}
      </button>
    </div>

    <!-- Content -->
    <div class="relative flex flex-1 overflow-hidden p-0">
      <!-- Sidebar: File List -->
      <div class="w-64 shrink-0 overflow-y-auto border-r bg-gray-50">
        <div class="sticky top-0 z-10 border-b bg-gray-50 p-3 text-xs font-bold uppercase tracking-wider text-gray-500">
          {{ tenant_trans('tab_menu.glossary_files') }}
        </div>
        <ul class="">
          <template :key="file" x-for="file in glossary.files">
            <li
              :class="{
                  'bg-white !border-indigo-500 font-bold text-indigo-700': glossary.selectedFile ===
                      file,
                  'text-gray-600': glossary.selectedFile !== file
              }"
              @click="selectGlossaryFile(file)"
              class="cursor-pointer border-l-4 border-transparent px-4 py-3 transition-colors hover:bg-white">
              <i class="far fa-file-code mr-2 opacity-50"></i>
              <span x-text="file"></span>
            </li>
          </template>
          <li class="px-4 py-8 text-center text-xs text-gray-400" x-show="!glossary.files.length">
            {{ tenant_trans('tab_menu.glossary_no_files') }}
          </li>
        </ul>
      </div>

      <!-- Main Content: Table -->
      <div class="relative flex-1 overflow-auto bg-white">
        <div class="absolute inset-0 z-20 flex items-center justify-center bg-white/80" x-show="glossary.loading">
          <div class="flex flex-col items-center">
            <i class="fas fa-circle-notch fa-spin mb-2 text-4xl text-indigo-500"></i>
            <span class="text-gray-500">{{ tenant_trans('tab_menu.glossary_loading') }}</span>
          </div>
        </div>

        <table class="w-full border-collapse text-left text-sm">
          <thead class="shadow-xs sticky top-0 z-10 bg-gray-50 font-medium text-gray-600">
            <tr>
              <th class="w-1/4 border-b px-4 py-3">{{ tenant_trans('tab_menu.glossary_key') }}</th>
              <th class="w-1/3 border-b px-4 py-3">{{ tenant_trans('tab_menu.glossary_japanese') }}</th>
              <th class="w-1/3 border-b px-4 py-3">{{ tenant_trans('tab_menu.glossary_english') }}</th>
            </tr>
          </thead>
          <tbody class="">
            <template :key="item.id" x-for="item in getFilteredGlossaryItems()">
              <tr class="group hover:bg-gray-50">
                <td class="break-all px-4 py-3 align-top font-mono text-xs text-gray-500">
                  <span class="font-mono font-bold text-gray-700" x-text="item.key"></span>
                  <div class="mt-1 text-[10px] text-gray-400" x-text="item.file"></div>
                </td>
                <td class="px-4 py-2 align-top">
                  <textarea @input="markGlossaryChanged(item)"
                    class="shadow-xs w-full resize-y rounded-sm border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                    rows="2" x-model="item.ja"></textarea>
                </td>
                <td class="px-4 py-2 align-top">
                  <textarea @input="markGlossaryChanged(item)"
                    class="shadow-xs w-full resize-y rounded-sm border-gray-300 focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm"
                    rows="2" x-model="item.en"></textarea>
                </td>
              </tr>
            </template>
            <tr
              x-show="!glossary.loading && (!glossary.items.length || (glossary.search && !getFilteredGlossaryItems().length))">
              <td class="px-6 py-10 text-center text-gray-500" colspan="3">
                {{ tenant_trans('tab_menu.glossary_no_items') }}
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Footer -->
    <div class="flex justify-between border-t bg-gray-50 px-6 py-3 text-xs text-gray-500">
      <span>{{ tenant_trans('tab_menu.glossary_total') }}: <span x-text="glossary.items.length"></span>
        {{ tenant_trans('tab_menu.glossary_items') }}</span>
      <span class="font-bold text-amber-600"
        x-show="glossary.hasChanges">{{ tenant_trans('tab_menu.glossary_unsaved') }}</span>
    </div>

  </div>
</div>
