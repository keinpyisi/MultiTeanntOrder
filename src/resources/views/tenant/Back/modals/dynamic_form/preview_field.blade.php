{{-- Single field rendered in Preview mode (no drag/edit UI). Used inside x-for="f in canvasLeft" etc. --}}
<div class="shadow-xs rounded-md border border-gray-100 bg-white p-4">
  <template x-if="!['fieldset','section','divider','note','html'].includes(f.type)">
    <label class="mb-1 block text-sm font-medium text-gray-700">
      <span x-text="f.label || 'Untitled Field'"></span>
      <span class="ml-1 text-red-600" x-show="f.required">*</span>
    </label>
  </template>

  <template
    x-if="f.type === 'text' || f.type === 'number' || f.type === 'email' || f.type === 'url' || f.type === 'date' || f.type === 'month' || f.type === 'color' || f.type === 'tel'">
    <input :placeholder="f.placeholder || ''"
      :type="f.type === 'number' ? 'number' : f.type === 'color' ? 'color' : 'text'"
      class="w-full rounded-md border-gray-300 bg-gray-50 focus:ring-0" disabled>
  </template>

  <template x-if="f.type === 'textarea'">
    <textarea :placeholder="f.placeholder || ''" :rows="(f.meta && f.meta.rows) || 3"
      class="w-full rounded-md border-gray-300 bg-gray-50 focus:ring-0" disabled></textarea>
  </template>

  <template x-if="f.type === 'select'">
    <select class="w-full rounded-md border-gray-300 bg-gray-50 focus:ring-0" disabled>
      <option x-text="f.placeholder || 'Select an option'"></option>
    </select>
  </template>

  <template x-if="['radio', 'checkbox'].includes(f.type)">
    <div class="mt-2 space-y-2">
      <template
        x-for="opt in (f.__optionsText ? f.__optionsText.split(',').map(s=>s.trim()).filter(Boolean) : ['Option 1', 'Option 2'])">
        <div class="flex items-center">
          <input :type="f.type" class="h-4 w-4 border-gray-300 text-emerald-600" disabled>
          <label class="ml-2 block text-sm text-gray-700" x-text="opt"></label>
        </div>
      </template>
    </div>
  </template>

  <template x-if="f.type === 'file'">
    <input class="w-full rounded-md border-gray-300 bg-gray-50 text-sm focus:ring-0" disabled type="file">
  </template>

  <template x-if="f.type === 'switch'">
    <div class="flex items-center gap-2">
      <input class="h-4 w-4 rounded-sm border-gray-300 text-emerald-600" disabled type="checkbox">
      <span class="text-sm text-gray-500" x-text="f.placeholder || f.help || ''"></span>
    </div>
  </template>

  <template x-if="f.type === 'divider'">
    <hr class="my-4 border-gray-300">
  </template>

  {{-- Section and fieldset both render as a group card with children (matches data.blade.php) --}}
  <template x-if="['section', 'fieldset'].includes(f.type)">
    <div class="shadow-xs mt-4 rounded-lg border border-gray-200 bg-gray-50/80 p-4">
      <h3 class="mb-3 text-sm font-semibold leading-tight text-gray-800"
        x-text="f.label || (f.type === 'section' ? 'Section Title' : 'Fieldset Title')"></h3>
      <template x-if="canvasChildren(f.id || f.uid).length">
        <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
          <template :key="child.uid" x-for="child in canvasChildren(f.id || f.uid)">
            <div class="shadow-xs rounded-md border border-gray-100 bg-white p-3">
              <template x-if="!['fieldset','section','divider','note','html'].includes(child.type)">
                <label class="mb-1 block text-sm font-medium text-gray-700">
                  <span x-text="child.label || child.key || 'Untitled Field'"></span>
                  <span class="ml-1 text-red-600" x-show="child.required">*</span>
                </label>
              </template>
              <input :placeholder="child.placeholder || ''" :type="child.type === 'number' ? 'number' : 'text'"
                class="w-full rounded-md border-gray-300 bg-gray-50 text-sm" disabled
                x-show="['text','number','email','url','date','tel'].includes(child.type)">
              <textarea :placeholder="child.placeholder || ''" :rows="(child.meta && child.meta.rows) || 2"
                class="mt-1 w-full rounded-md border-gray-300 bg-gray-50 text-sm" disabled x-show="child.type === 'textarea'"></textarea>
              <select class="mt-1 w-full rounded-md border-gray-300 bg-gray-50 text-sm" disabled
                x-show="child.type === 'select'">
                <option x-text="child.placeholder || (child.meta && child.meta.placeholder) || 'Select'"></option>
              </select>
              <div class="mt-2 space-y-1.5" x-show="['radio','checkbox'].includes(child.type)">
                <template
                  x-for="opt in (child.__optionsText ? child.__optionsText.split(',').map(s=>s.trim()).filter(Boolean) : (child.options && child.options.length ? child.options.map(o=>o.label||o.value) : []))">
                  <div class="flex items-center"><input :type="child.type"
                      class="h-4 w-4 border-gray-300 text-emerald-600" disabled><label
                      class="ml-2 text-sm text-gray-700" x-text="opt"></label></div>
                </template>
              </div>
              <div
                class="mt-1 rounded-md border-2 border-dashed border-gray-200 bg-gray-50 px-3 py-4 text-center text-xs text-gray-500"
                x-show="child.type === 'file'">ファイル選択</div>
              <input class="mt-1 w-full rounded-md border-gray-300 bg-gray-50 text-sm" disabled
                lang="{{ str_replace('_', '-', app()->getLocale()) }}" type="date" x-show="child.type === 'date'">
              <p class="mt-1 text-[10px] text-gray-500" x-show="child.help" x-text="child.help"></p>
            </div>
          </template>
        </div>
      </template>
    </div>
  </template>

  <template x-if="f.type === 'note'">
    <div class="mt-2 rounded-sm bg-blue-50 p-3 text-sm text-blue-800"
      x-html="(f.meta && f.meta.content) || 'Note content...'"></div>
  </template>

  <template x-if="f.type === 'html'">
    <div class="mt-2 text-sm" x-html="(f.meta && f.meta.content) || '<i>Custom HTML...</i>'"></div>
  </template>

  <template x-if="f.help && !['divider','html','section','fieldset'].includes(f.type)">
    <p class="mt-1 text-xs text-gray-500" x-text="f.help"></p>
  </template>
</div>
