@php
  // Use theme button classes for consistent styling
  $brandBg = $bg['600'] ?? ($btn ? preg_replace('/\s.*/', '', $btn) : 'bg-emerald-600');
  $brandHover = $bg['700'] ?? ($btn ? $brandBg . ' hover:brightness-95' : 'hover:bg-emerald-700');
@endphp
<template x-teleport="body">
  <!-- ============= Add/Edit Modal (grouping + meta-ready) ============= -->
  <div @click.self="closeFormModal()" @keydown.escape="closeFormModal()"
    class="fixed inset-0 z-[12200] flex items-center justify-center bg-black/40 p-4" x-cloak x-show="isFormModalOpen">
    <div
      class="{{ $surface['card'] ?? 'bg-white' }} flex h-[95vh] max-h-[95vh] w-[95vw] max-w-[1280px] flex-col rounded-xl shadow-xl">

      <!-- Sticky header -->
      <div class="sticky top-0 z-10 flex items-center justify-between border-b border-gray-200 bg-inherit px-6 py-4">
        <div class="flex items-center gap-4">
          <h3 class="text-lg font-semibold text-gray-900"
            x-text="editingId ? '{{ tenant_trans('create.edit_form') }}' : '{{ tenant_trans('create.new_form') }}'"></h3>
          <!-- Builder / Preview tabs (only when form has name or fields) -->
          <div class="flex rounded-lg border border-gray-200 bg-gray-50/80 p-0.5" role="tablist">
            <button
              :class="builderMode === 'builder' ? 'bg-white {{ $text['700'] ?? 'text-emerald-700' }} shadow-xs' :
                  'text-gray-600 hover:text-gray-900'"
              @click="builderMode = 'builder'" class="rounded-md px-3 py-1.5 text-sm font-medium transition-colors"
              role="tab" type="button">
              <i class="fas fa-pencil-alt mr-1.5 text-[10px]"></i>{{ tenant_trans('create.text_111') }}
            </button>
            <button
              :class="builderMode === 'preview' ? 'bg-white {{ $text['700'] ?? 'text-emerald-700' }} shadow-xs' :
                  'text-gray-600 hover:text-gray-900'"
              @click="builderMode = 'preview'" class="rounded-md px-3 py-1.5 text-sm font-medium transition-colors"
              role="tab" type="button">
              <i class="fas fa-eye mr-1.5 text-[10px]"></i>{{ tenant_trans('image.preview') ?? 'Preview' }}
            </button>
          </div>
        </div>
        <button @click="closeFormModal()" class="text-gray-500 hover:text-gray-800"><i
            class="fas fa-times"></i></button>
      </div>

      <!-- Scrollable body -->
      <div class="flex min-h-0 flex-1 flex-col overflow-hidden">
        <div class="custom-scrollbar flex-1 overflow-y-auto px-6 pb-6 pt-4" style="overscroll-behavior: contain;">
          <!-- Form meta -->
          <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
              <label class="block text-sm text-gray-700">{{ tenant_trans('create.text_105') }}<span
                  class="ml-0.5 text-red-600">*</span>
              </label>
              <input class="mt-1 w-full rounded-md border-gray-300" placeholder="{{ tenant_trans('create.text_151') }}"
                type="text" x-model="form.name" x-ref="firstField" />
              <p class="mt-1 text-xs text-red-600" x-text="errors.name"></p>
            </div>

            <div>
              <label class="block text-sm text-gray-700">{{ tenant_trans('create.text_106') }}</label>
              <input class="mt-1 w-full rounded-md border-gray-300" placeholder="{{ tenant_trans('create.text_152') }}"
                type="text" x-model="form.slug" />
              <p class="mt-1 text-xs text-gray-500">{{ tenant_trans('create.text_107') }}</p>
              <p class="mt-1 text-xs text-red-600" x-text="errors.slug"></p>
            </div>

            {{-- メインカテゴリ紐付け --}}
            <div class="md:col-span-2">
              <label class="block text-sm text-gray-700">{{ tenant_trans('create.text_108') }}<span
                  class="ml-0.5 text-red-600">*</span>
              </label>

              <select {{-- ★ 親カテゴリが選ばれているときは選択不可 --}} class="mt-1 w-full rounded-md border-gray-300 text-sm"
                id="dynamic-main-category" name="dynamic_form_main_categories_id" x-bind:disabled="!!form.parent_cat_id"
                x-model="form.dynamic_form_main_categories_id">
                <option value="">{{ tenant_trans('create.text_046') }}</option>
                <template :key="mc.id" x-for="mc in availableMainCategories">
                  <option :value="mc.id" x-text="mc.name"></option>
                </template>
              </select>

              <p class="mt-1 text-xs text-gray-500">{{ tenant_trans('create.text_109') }}</p>
            </div>

            <div class="md:col-span-2">
              <label class="block text-sm text-gray-700">{{ tenant_trans('create.text_076') }}</label>
              <textarea class="mt-1 w-full rounded-md border-gray-300" rows="2" x-model="form.description"></textarea>
              <p class="mt-1 text-xs text-red-600" x-text="errors.description"></p>
            </div>
          </div>

          <!-- Live Preview (end-user view, no builder UI) -->
          <div class="mt-6" x-show="builderMode === 'preview'" x-transition>
            <div class="shadow-xs rounded-lg border border-gray-200 bg-white">
              <div
                class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-100 bg-gray-50/80 px-4 py-2">
                <span class="text-xs font-semibold uppercase tracking-wider text-gray-500">
                  <i class="fas fa-eye mr-2"></i>{{ tenant_trans('image.preview') ?? 'Preview' }} —
                  {{ tenant_trans('create.text_112') }}
                </span>
                <div class="flex rounded-md border border-gray-200 bg-white p-0.5 text-xs" role="tablist">
                  <button
                    :class="previewLayout === 'columns' ? 'bg-emerald-100 text-emerald-800' : 'text-gray-600 hover:bg-gray-50'"
                    @click="previewLayout = 'columns'" class="rounded-sm px-2.5 py-1 font-medium transition-colors"
                    type="button">
                    <i class="fas fa-columns mr-1"></i>Columns
                  </button>
                  <button
                    :class="previewLayout === 'full' ? 'bg-emerald-100 text-emerald-800' : 'text-gray-600 hover:bg-gray-50'"
                    @click="previewLayout = 'full'" class="rounded-sm px-2.5 py-1 font-medium transition-colors"
                    type="button">
                    <i class="fas fa-expand-alt mr-1"></i>Full width
                  </button>
                </div>
              </div>
              <div :class="{ 'max-h-[75vh]': previewLayout === 'full' }"
                class="custom-scrollbar max-h-[55vh] overflow-y-auto p-6">
                <template x-if="!form.fields.length">
                  <div class="flex flex-col items-center justify-center py-12 text-gray-400">
                    <i class="fas fa-file-alt text-4xl opacity-50"></i>
                    <p class="mt-2 text-sm">Add fields in Builder to see preview.</p>
                  </div>
                </template>
                {{-- Columns layout (up / left / right / full / bottom) --}}
                <template x-if="form.fields.length && previewLayout === 'columns'">
                  <div class="space-y-6">
                    <template x-if="canvasUp.length">
                      <div>
                        <div
                          class="border-b border-amber-200 pb-1 text-xs font-bold uppercase tracking-widest text-amber-700">
                          Up (Top)</div>
                        <div class="mt-4 space-y-4">
                          <template :key="f.uid" x-for="f in canvasUp">
                            @include('tenant.Back.modals.dynamic_form.preview_field')
                          </template>
                        </div>
                      </div>
                    </template>
                    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                      <div class="space-y-4">
                        <div
                          class="border-b border-gray-200 pb-1 text-xs font-bold uppercase tracking-widest text-gray-400">
                          Left Column</div>
                        <template :key="f.uid" x-for="f in canvasLeft">
                          @include('tenant.Back.modals.dynamic_form.preview_field')
                        </template>
                        <template x-if="canvasLoose.length">
                          <div class="space-y-4 pt-2">
                            <div class="text-[10px] uppercase text-gray-400">Ungrouped</div>
                            <template :key="f.uid" x-for="f in canvasLoose">
                              @include('tenant.Back.modals.dynamic_form.preview_field')
                            </template>
                          </div>
                        </template>
                      </div>
                      <div class="space-y-4">
                        <div
                          class="border-b border-gray-200 pb-1 text-xs font-bold uppercase tracking-widest text-gray-400">
                          Right Column</div>
                        <template :key="f.uid" x-for="f in canvasRight">
                          @include('tenant.Back.modals.dynamic_form.preview_field')
                        </template>
                      </div>
                    </div>
                    <template x-if="canvasFull.length">
                      <div>
                        <div
                          class="border-b border-sky-200 pb-1 text-xs font-bold uppercase tracking-widest text-sky-700">
                          Full width (no column)</div>
                        <div class="mt-4 space-y-4">
                          <template :key="f.uid" x-for="f in canvasFull">
                            @include('tenant.Back.modals.dynamic_form.preview_field')
                          </template>
                        </div>
                      </div>
                    </template>
                  </div>
                </template>
                {{-- Full-width layout: single column, no left/right/bottom labels --}}
                <template x-if="form.fields.length && previewLayout === 'full'">
                  <div class="mx-auto max-w-2xl space-y-6">
                    <template :key="f.uid" x-for="f in previewOrderedFields">
                      @include('tenant.Back.modals.dynamic_form.preview_field')
                    </template>
                  </div>
                </template>
                <template x-if="form.fields.length && previewLayout === 'columns' && canvasBottom.length">
                  <div class="mt-6 border-t border-gray-200 pt-6">
                    <div
                      class="border-b border-gray-200 pb-1 text-xs font-bold uppercase tracking-widest text-gray-400">
                      Bottom Area</div>
                    <div class="mt-4 space-y-4">
                      <template :key="f.uid" x-for="f in canvasBottom">
                        @include('tenant.Back.modals.dynamic_form.preview_field')
                      </template>
                    </div>
                  </div>
                </template>
              </div>
            </div>
          </div>

          <!-- Builder (3-column layout with internal scroll) -->
          <div class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-12" style="min-height: 55vh; max-height: 55vh;"
            x-show="builderMode === 'builder'" x-transition>

            <!-- ============================ -->
            <!-- 1. Left Panel (Toolbox) -->
            <!-- ============================ -->
            <div class="flex min-h-0 flex-col border-r border-gray-200 pb-4 pr-4 md:col-span-2">
              <h4 class="mb-3 shrink-0 text-sm font-semibold text-gray-900"><i
                  class="fas fa-boxes mr-2 text-gray-500"></i>{{ tenant_trans('create.text_110') }}</h4>
              <div class="custom-scrollbar min-h-0 flex-1 space-y-2 overflow-y-auto pr-2">
                <template :key="t.type" x-for="t in fieldTypes">
                  <button @click="addField(t.type)"
                    class="shadow-xs group w-full rounded-sm border border-gray-200 bg-white px-3 py-2 text-left text-xs text-gray-700 transition-all hover:border-emerald-500 hover:text-emerald-700 hover:shadow">
                    <i class="fas fa-grip-vertical mr-2 text-gray-300 group-hover:text-emerald-400"></i>
                    <span x-text="t.label"></span>
                  </button>
                </template>
              </div>
            </div>

            <!-- ============================ -->
            <!-- 2. Central Canvas (Live) -->
            <!-- ============================ -->
            <div
              class="drop-shadow-xs flex min-h-0 flex-col rounded-lg border border-gray-100 bg-gray-50/50 p-4 md:col-span-6">
              <div class="mb-3 flex shrink-0 items-center justify-between">
                <h4 class="text-sm font-semibold text-gray-900"><i
                    class="fas fa-desktop mr-2 text-gray-500"></i>{{ tenant_trans('create.text_111') }}</h4>
                <div class="text-[10px] uppercase tracking-wider text-gray-400">{{ tenant_trans('create.text_112') }}
                </div>
              </div>

              <!-- Canvas Form Wrapper (scrollable) -->
              <div @dragover.prevent @drop="handleDrop"
                class="custom-scrollbar relative min-h-0 flex-1 overflow-y-auto rounded-md border-2 border-dashed border-gray-200 bg-white p-4">

                <template x-if="!form.fields.length">
                  <div class="flex h-full flex-col items-center justify-center space-y-3 text-gray-400">
                    <i class="fas fa-mouse-pointer text-3xl opacity-50"></i>
                    <p class="text-sm font-medium">{{ tenant_trans('create.text_113') }}</p>
                    <p class="text-xs">Click a field in the toolbox to add it here.</p>
                  </div>
                </template>

                <!-- Render Fields in Canvas -->
                @php
                  $fieldTemplate = <<<'HTML'
                  <div @click.stop="selectedFieldIndex = f._idx"
                  @dragend.stop="dragEnd" @dragover.prevent.stop="dragOver(f._idx)" @dragstart.stop="dragStart(f._idx)"
                  class="group relative mb-4 rounded-md border border-gray-200 p-4 transition-all hover:border-emerald-400"
                  :class="{ 'border-emerald-500 bg-emerald-50/30 shadow-xs ring-1 ring-emerald-500': selectedFieldIndex === f._idx, 'border-gray-200 bg-white': selectedFieldIndex !== f._idx }"
                  draggable="true">

                  <!-- Canvas Controls (Drag, Dup, Delete) -->
                  <div class="absolute -right-2 -top-2 z-10 hidden gap-1 group-hover:flex" :class="{ 'flex': selectedFieldIndex === f._idx }">
                  <div class="cursor-grab rounded-sm bg-gray-600 p-1.5 text-white shadow-sm hover:bg-gray-800" title="Drag to reorder">
                  <i class="fas fa-grip-lines text-xs"></i>
                  </div>
                  <button @click.stop="duplicateField(f._idx)" class="{{ $brandBg }} {{ $brandHover }} rounded-sm p-1.5 text-white shadow-sm" title="Duplicate">
                  <i class="fas fa-copy text-xs"></i>
                  </button>
                  <button @click.stop="removeField(f._idx); if(selectedFieldIndex === f._idx) selectedFieldIndex = null;" class="rounded-sm bg-red-600 p-1.5 text-white shadow-sm hover:bg-red-700" title="Delete">
                  <i class="fas fa-trash text-xs"></i>
                  </button>
                  </div>

                  <!-- Visual Field Rendering based on Type -->
                  <div class="pointer-events-none cursor-pointer">
                  <template x-if="!['fieldset','section','divider','note','html'].includes(f.type)">
                  <label class="mb-1 block text-sm font-medium text-gray-700">
                  <span x-text="f.label || 'Untitled Field'"></span>
                  <span class="ml-1 text-red-600" x-show="f.required">*</span>
                  </label>
                  </template>

                  <template x-if="f.type === 'text' || f.type === 'number' || f.type === 'email' || f.type === 'url' || f.type === 'date' || f.type === 'month' || f.type === 'color'">
                  <input :type="f.type === 'number' ? 'number' : f.type === 'color' ? 'color' : 'text'" class="w-full rounded-md border-gray-300 bg-gray-50 focus:ring-0" :placeholder="f.placeholder || ''" disabled>
                  </template>

                  <template x-if="f.type === 'textarea'">
                  <textarea class="w-full rounded-md border-gray-300 bg-gray-50 focus:ring-0" :rows="(f.meta && f.meta.rows) || 3" :placeholder="f.placeholder || ''" disabled></textarea>
                  </template>

                  <template x-if="f.type === 'select'">
                  <select class="w-full rounded-md border-gray-300 bg-gray-50 focus:ring-0" disabled>
                  <option x-text="f.placeholder || 'Select an option'"></option>
                  </select>
                  </template>

                  <template x-if="['radio', 'checkbox'].includes(f.type)">
                  <div class="mt-2 space-y-2">
                  <template x-for="opt in (f.__optionsText ? f.__optionsText.split(',').map(s=>s.trim()).filter(Boolean) : ['Option 1', 'Option 2'])">
                  <div class="flex items-center">
                  <input :type="f.type" class="h-4 w-4 border-gray-300 text-emerald-600" disabled>
                  <label class="ml-2 block text-sm text-gray-700" x-text="opt"></label>
                  </div>
                  </template>
                  </div>
                  </template>

                  <template x-if="f.type === 'divider'">
                  <hr class="my-4 border-gray-300">
                  </template>

                  <template x-if="f.type === 'section'">
                  <h2 class="mt-4 flex justify-between border-b pb-1 text-lg font-bold text-gray-800">
                  <span x-text="f.label || 'Section Title'"></span>
                  <span class="text-[10px] font-normal text-gray-400">Section</span>
                  </h2>
                  </template>

                  <template x-if="f.type === 'fieldset'">
                  <div class="mt-4 rounded-sm border border-gray-200 bg-gray-50 p-3">
                  <h3 class="mb-2 flex justify-between font-semibold text-gray-700">
                  <span x-text="f.label || 'Fieldset Title'"></span>
                  <span class="text-[10px] font-normal text-gray-400">Fieldset</span>
                  </h3>
                  <div class="text-xs italic text-gray-400" x-show="canvasChildren(f.id || f.uid).length === 0">Drop items here by assigning their Parent Group.</div>
                  </div>
                  </template>

                  <template x-if="f.type === 'note'">
                  <div class="mt-2 rounded-sm bg-blue-50 p-3 text-sm text-blue-800" x-html="(f.meta && f.meta.content) || 'Note content block...'"></div>
                  </template>

                  <template x-if="f.type === 'html'">
                  <div class="mt-2 text-sm" x-html="(f.meta && f.meta.content) || '<i>Custom HTML rendered here...</i>'"></div>
                  </template>

                  <template x-if="f.help">
                  <p class="mt-1 text-xs text-gray-500" x-text="f.help"></p>
                  </template>
                  </div>

                  <!-- Children Rendering (only for groups) -->
                  <template x-if="['fieldset', 'section'].includes(f.type)">
                  <div class="mt-4 cursor-default border-t border-gray-200 pt-4" @click.stop>
                  <template :key="child.uid" x-for="child in canvasChildren(f.id || f.uid)">
                  <div class="border-l-2 border-gray-200 pl-4" x-data="{ f: child }">
                  <div class="group relative mb-3 cursor-pointer rounded-md border border-gray-200 bg-white p-3 hover:border-emerald-400"
                  draggable="true" @dragstart.stop="dragStart(f._idx)" @dragover.prevent.stop="dragOver(f._idx)" @dragend.stop="dragEnd"
                  :class="{ '{{ $border['500'] ?? 'border-emerald-500' }} {{ $bg['50'] ?? 'bg-emerald-50' }}/20 ring-1 {{ $ring['500'] ?? 'ring-emerald-500' }}': selectedFieldIndex === f._idx }"
                  @click.stop="selectedFieldIndex = f._idx">

                  <div class="absolute -right-2 -top-2 z-10 hidden gap-1 group-hover:flex" :class="{ 'flex': selectedFieldIndex === f._idx }">
                  <div class="{{ $brandBg }} {{ str_replace('700', '800', $brandHover) }} cursor-grab rounded-sm p-1 text-white shadow-sm" title="Drag to reorder"><i class="fas fa-grip-lines text-[10px]"></i></div>
                  <button @click.stop="duplicateField(f._idx)" class="{{ $brandBg }} {{ $brandHover }} rounded-sm p-1 text-white shadow-sm" title="Duplicate"><i class="fas fa-copy text-[10px]"></i></button>
                  <button @click.stop="removeField(f._idx); if(selectedFieldIndex === f._idx) selectedFieldIndex = null;" class="rounded-sm bg-red-600 p-1 text-white shadow-sm hover:bg-red-700" title="Delete"><i class="fas fa-trash text-[10px]"></i></button>
                  </div>

                  <div class="mb-1 flex items-center justify-between">
                  <span class="text-sm font-medium text-gray-700" x-text="f.label || f.key || 'Untitled'"></span>
                  <span class="rounded-sm bg-gray-100 px-1 text-[10px] text-gray-500" x-text="f.type"></span>
                  </div>
                  <div class="text-[10px] text-gray-400">Click to edit properties in sidebar</div>
                  </div>
                  </div>
                  </template>
                  </div>
                  </template>

                  </div>
                  HTML;
                @endphp

                <!-- Render Fields in Canvas layout -->
                <div class="pb-12">
                  <!-- Up Column (top full-width) -->
                  <template x-if="canvasUp.length">
                    <div class="mb-6">
                      <div
                        class="mb-2 border-b border-amber-200 pb-1 text-xs font-bold uppercase tracking-widest text-amber-700">
                        Up (Top) — 上段</div>
                      <template :key="f.uid" x-for="f in canvasUp">
                        {!! $fieldTemplate !!}
                      </template>
                    </div>
                  </template>

                  <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    <!-- Left Column -->
                    <div>
                      <div class="mb-2 border-b pb-1 text-xs font-bold uppercase tracking-widest text-gray-400">Left
                        Column
                      </div>
                      <template :key="f.uid" x-for="f in canvasLeft">
                        {!! $fieldTemplate !!}
                      </template>

                      <template x-if="canvasLoose.length">
                        <div class="shadow-xs mt-6 rounded-lg border border-gray-200 bg-white p-4">
                          <div class="mb-2 text-[10px] uppercase text-gray-400">Ungrouped Fields</div>
                          <template :key="f.uid" x-for="f in canvasLoose">
                            {!! $fieldTemplate !!}
                          </template>
                        </div>
                      </template>
                    </div>

                    <!-- Right Column -->
                    <div>
                      <div class="mb-2 border-b pb-1 text-xs font-bold uppercase tracking-widest text-gray-400">Right
                        Column
                      </div>
                      <template :key="f.uid" x-for="f in canvasRight">
                        {!! $fieldTemplate !!}
                      </template>
                    </div>
                  </div>

                  <!-- Full width (no column — e.g. images) -->
                  <template x-if="canvasFull.length">
                    <div class="mt-6">
                      <div
                        class="mb-2 border-b border-sky-200 pb-1 text-xs font-bold uppercase tracking-widest text-sky-700">
                        Full width (no column) — 全幅</div>
                      <template :key="f.uid" x-for="f in canvasFull">
                        {!! $fieldTemplate !!}
                      </template>
                    </div>
                  </template>

                  <!-- Bottom Column -->
                  <template x-if="canvasBottom.length">
                    <div class="mt-6">
                      <div class="mb-2 border-b pb-1 text-xs font-bold uppercase tracking-widest text-gray-400">Bottom
                        Area
                      </div>
                      <template :key="f.uid" x-for="f in canvasBottom">
                        {!! $fieldTemplate !!}
                      </template>
                    </div>
                  </template>
                </div>

              </div>
            </div>

            <!-- ============================ -->
            <!-- 3. Right Panel (Properties) -->
            <!-- ============================ -->
            <div class="flex min-h-0 flex-col border-l pb-4 pl-4 md:col-span-4">
              <h4 class="mb-3 shrink-0 text-sm font-semibold text-gray-900"><i
                  class="fas fa-sliders-h mr-2 text-gray-500"></i>Field
                Properties</h4>

              <div
                class="custom-scrollbar shadow-xs min-h-0 flex-1 overflow-y-auto rounded-md border border-gray-200 bg-white">
                <template x-if="selectedFieldIndex === null || !form.fields[selectedFieldIndex]">
                  <div class="flex h-48 flex-col items-center justify-center space-y-2 p-6 text-center text-gray-400">
                    <i class="fas fa-hand-pointer text-2xl opacity-40"></i>
                    <p class="text-sm">Select a field in the canvas to edit its properties.</p>
                  </div>
                </template>

                <!-- Properties Form (Active Field) -->
                <template x-if="selectedFieldIndex !== null && form.fields[selectedFieldIndex]">
                  <div class="custom-scrollbar space-y-4 overflow-y-auto p-4">
                    <div class="mb-2 flex items-center justify-between border-b pb-2">
                      <div class="text-xs font-bold uppercase tracking-wide text-emerald-700"
                        x-text="form.fields[selectedFieldIndex].type + ' Field'"></div>
                      <div class="rounded-sm bg-gray-100 px-2 py-1 text-[10px] text-gray-400"
                        x-text="form.fields[selectedFieldIndex].role"></div>
                    </div>

                    <!-- Basic Settings -->
                    <div class="space-y-3">

                      <!-- Label -->
                      <div>
                        <label
                          class="block text-xs font-medium text-gray-700">{{ tenant_trans('create.text_115') }}</label>
                        <input
                          class="mt-1 w-full rounded-md border-gray-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                          type="text" x-model="form.fields[selectedFieldIndex].label" />
                      </div>

                      <!-- Key -->
                      <div
                        x-show="!['fieldset','section','divider','note','html'].includes(form.fields[selectedFieldIndex].type)">
                        <label class="block text-xs font-medium text-gray-700">{{ tenant_trans('create.text_087') }}
                          (DB
                          Key)<span class="ml-0.5 text-red-600">*</span></label>
                        <input
                          class="mt-1 w-full rounded-md border-gray-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                          type="text" x-model="form.fields[selectedFieldIndex].key" />
                      </div>

                      <!-- Placeholder -->
                      <div
                        x-show="!['fieldset','section','divider','note','html','radio','checkbox'].includes(form.fields[selectedFieldIndex].type)">
                        <label
                          class="block text-xs font-medium text-gray-700">{{ tenant_trans('create.text_124') }}</label>
                        <input
                          class="mt-1 w-full rounded-md border-gray-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                          type="text" x-model="form.fields[selectedFieldIndex].placeholder" />
                      </div>

                      <!-- Help Text -->
                      <div x-show="!['divider','html'].includes(form.fields[selectedFieldIndex].type)">
                        <label
                          class="block text-xs font-medium text-gray-700">{{ tenant_trans('create.text_125') }}</label>
                        <input
                          class="mt-1 w-full rounded-md border-gray-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                          type="text" x-model="form.fields[selectedFieldIndex].help" />
                      </div>

                    </div>

                    <!-- Validation Section -->
                    <div class="mt-3 space-y-3 border-t pt-3"
                      x-show="!['fieldset','section','divider','note','html'].includes(form.fields[selectedFieldIndex].type)">
                      <h5 class="text-xs font-bold uppercase tracking-wider text-gray-500">Validation</h5>
                      <div class="flex items-center gap-2">
                        <input :id="'req_' + selectedFieldIndex"
                          class="h-4 w-4 rounded-sm border-gray-300 text-emerald-600 focus:ring-emerald-500"
                          type="checkbox" x-model="form.fields[selectedFieldIndex].required" />
                        <label :for="'req_' + selectedFieldIndex"
                          class="cursor-pointer text-sm font-medium text-gray-700">{{ tenant_trans('create.required') }}</label>
                      </div>
                    </div>

                    <!-- Choices / Options Section -->
                    <div class="mt-3 space-y-3 border-t pt-3"
                      x-show="['select','radio','checkbox'].includes(form.fields[selectedFieldIndex].type)">
                      <h5 class="text-xs font-bold uppercase tracking-wider text-gray-500">Options</h5>
                      <!-- Simple CSV fallback for now -->
                      <div>
                        <label class="block text-xs text-gray-600">Comma-separated options</label>
                        <textarea @change="syncOptionsFromText(form.fields[selectedFieldIndex])"
                          class="mt-1 w-full rounded-md border-gray-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                          placeholder="Option A, Option B" rows="3" x-model="form.fields[selectedFieldIndex].__optionsText"></textarea>
                      </div>
                    </div>

                    <!-- Pairing (checkbox + quantity): number field as quantity for a checkbox option -->
                    <div class="mt-3 space-y-3 border-t pt-3" x-init="form.fields[selectedFieldIndex].meta = form.fields[selectedFieldIndex].meta || {}"
                      x-show="form.fields[selectedFieldIndex].type === 'number'">
                      <h5 class="text-xs font-bold uppercase tracking-wider text-gray-500">
                        {{ tenant_trans('create.text_pairing_section') }}</h5>
                      <p class="text-[11px] text-gray-500">{{ tenant_trans('create.text_pairing_help') }}</p>
                      <div>
                        <label class="block text-xs text-gray-600">{{ tenant_trans('create.text_144') }}</label>
                        <input
                          class="mt-1 w-full rounded-md border-gray-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                          placeholder="e.g. pop_size" type="text"
                          x-model="form.fields[selectedFieldIndex].meta.source" />
                      </div>
                      <div>
                        <label class="block text-xs text-gray-600">{{ tenant_trans('create.text_145') }}</label>
                        <input
                          class="mt-1 w-full rounded-md border-gray-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                          placeholder="Option value to match" type="text"
                          x-model="form.fields[selectedFieldIndex].meta.pairWithValue" />
                      </div>
                      <div>
                        <label class="block text-xs text-gray-600">{{ tenant_trans('create.text_146') }}</label>
                        <input
                          class="mt-1 w-full rounded-md border-gray-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                          placeholder="Option label to match" type="text"
                          x-model="form.fields[selectedFieldIndex].meta.pairWithLabel" />
                      </div>
                      <div>
                        <label class="block text-xs text-gray-600">{{ tenant_trans('create.text_147') }}</label>
                        <input
                          class="mt-1 w-full rounded-md border-gray-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                          placeholder="Value or label (loose)" type="text"
                          x-model="form.fields[selectedFieldIndex].meta.pairWith" />
                      </div>
                      <div>
                        <label
                          class="block text-xs text-gray-600">{{ tenant_trans('create.text_pairing_unit') }}</label>
                        <input
                          class="mt-1 w-full rounded-md border-gray-300 text-sm focus:border-emerald-500 focus:ring-emerald-500"
                          placeholder="枚" type="text" x-model="form.fields[selectedFieldIndex].meta.unit" />
                      </div>
                    </div>

                    <!-- Content/HTML Editor Section -->
                    <div class="mt-3 space-y-3 border-t pt-3"
                      x-show="['note','html'].includes(form.fields[selectedFieldIndex].type)">
                      <h5 class="text-xs font-bold uppercase tracking-wider text-gray-500">Content</h5>
                      <div x-init="form.fields[selectedFieldIndex].meta ??= {}">
                        <label class="block text-xs text-gray-600"
                          x-text="form.fields[selectedFieldIndex].type === 'note' ? 'Note Text' : 'HTML Content'"></label>
                        <textarea
                          class="mt-1 w-full rounded-md border-gray-300 font-mono text-sm focus:border-emerald-500 focus:ring-emerald-500"
                          rows="6" x-model="form.fields[selectedFieldIndex].meta.content"></textarea>
                      </div>
                    </div>

                    <!-- Advanced/Grid Section -->
                    <div class="relative mt-3 space-y-3 border-t pt-3">
                      <h5 @click="$el.nextElementSibling.classList.toggle('hidden')"
                        class="flex cursor-pointer items-center justify-between text-xs font-bold uppercase tracking-wider text-gray-500">
                        Advanced Settings <i class="fas fa-chevron-down text-[10px]"></i>
                      </h5>
                      <div class="hidden space-y-3 pt-2">
                        <!-- Width -->
                        <div
                          x-show="!['fieldset','section','divider','note','html'].includes(form.fields[selectedFieldIndex].type)">
                          <label class="block text-xs text-gray-600">{{ tenant_trans('create.text_123') }}</label>
                          <select class="mt-1 w-full rounded-md border-gray-300 text-sm"
                            x-model="form.fields[selectedFieldIndex].width">
                            <template :key="w" x-for="w in widths">
                              <option :value="w" x-text="w"></option>
                            </template>
                          </select>
                        </div>

                        <!-- Parent Group -->
                        <div x-show="!['fieldset','section'].includes(form.fields[selectedFieldIndex].type)">
                          <label class="block text-xs text-gray-600">Parent Group</label>
                          <select class="mt-1 w-full rounded-md border-gray-300 text-sm"
                            x-model="form.fields[selectedFieldIndex].parent_field_id">
                            <option :value="null">-- None (Top Level) --</option>
                            <template :key="g.uid" x-for="g in topSections">
                              <option :value="g.id || g.uid" x-text="g.label || g.key"></option>
                            </template>
                          </select>
                        </div>

                        <!-- Placement -->
                        <div x-init="form.fields[selectedFieldIndex].meta ??= {}">
                          <label class="block text-xs text-gray-600">Placement (Layout)</label>
                          <select class="mt-1 w-full rounded-md border-gray-300 text-sm"
                            x-model="form.fields[selectedFieldIndex].meta.placement">
                            <option value="">Auto / Default</option>
                            <option value="up">Up (Top) — 上段</option>
                            <option value="left">Left Column — 左カラム</option>
                            <option value="right">Right Column — 右カラム</option>
                            <option value="full">Full width (no column) — 全幅（画像等）</option>
                            <option value="bottom">Bottom Full Width — 下段</option>
                          </select>
                        </div>

                        <!-- Type Switcher -->
                        <div>
                          <label class="block text-xs text-gray-600">Field Type Override</label>
                          <select @change="syncOptionsFromText(form.fields[selectedFieldIndex])"
                            class="mt-1 w-full rounded-md border-gray-300 text-sm"
                            x-model="form.fields[selectedFieldIndex].type">
                            <template :key="t.type" x-for="t in fieldTypes">
                              <option :value="t.type" x-text="t.label"></option>
                            </template>
                          </select>
                        </div>

                        <!-- ID display -->
                        <div class="pt-2">
                          <label class="block text-[10px] text-gray-400">Internal UID</label>
                          <code class="rounded-sm bg-gray-100 px-1 py-0.5 text-[10px] text-gray-600"
                            x-text="form.fields[selectedFieldIndex].uid"></code>
                        </div>
                      </div>
                    </div>

                  </div>
                </template>
              </div>
            </div>

          </div>

        </div>
      </div>

      <!-- Sticky footer -->
      <div
        class="sticky bottom-0 z-10 mt-0 flex items-center justify-end gap-2 border-t border-gray-200 bg-inherit px-6 py-4">
        <button @click="closeFormModal()"
          class="focus:outline-hidden inline-flex items-center justify-center rounded-md border border-gray-300 bg-white px-3.5 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
          type="button">
          <i class="fas fa-times mr-2"></i>{{ tenant_trans('create.cancel') }}
        </button>
        <button @click="submitForm()"
          class="focus:outline-hidden inline-flex items-center justify-center rounded-md bg-emerald-800 px-3.5 py-2 text-sm font-medium text-white hover:brightness-95 focus-visible:ring-2 focus-visible:ring-emerald-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50"
          type="button"
          x-text="editingId ? '{{ tenant_trans('create.save') }}' : '{{ tenant_trans('create.create') }}'">
          <i class="fas fa-save mr-2"></i>
        </button>
      </div>
    </div>
  </div>
  <!-- /Modal -->
</template>
