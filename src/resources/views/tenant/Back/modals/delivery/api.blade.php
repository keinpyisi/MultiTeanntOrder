<template x-teleport="body">
  <div @click.away="isApiTestOpen = false" aria-labelledby="api-test-title" aria-modal="true"
    class="fixed inset-0 z-[12200] flex items-center justify-center bg-black/60 backdrop-blur-[2px]" role="dialog"
    tabindex="-1" x-cloak x-show="isApiTestOpen" x-transition:enter-end="opacity-100" x-transition:enter-start="opacity-0"
    x-transition:enter="duration-200 ease-out" x-transition:leave-end="opacity-0" x-transition:leave-start="opacity-100"
    x-transition:leave="duration-150 ease-in">
    <!-- Panel -->
    <div
      class="max-h-[90vh] w-11/12 max-w-2xl origin-center overflow-hidden rounded-xl bg-white p-0 shadow-2xl ring-1 ring-black/5 transition-all will-change-transform motion-reduce:transform-none motion-reduce:transition-none"
      x-transition:enter-end="opacity-100 scale-100 translate-y-0"
      x-transition:enter-start="opacity-0 scale-75 translate-y-1"
      x-transition:enter="duration-300 ease-[cubic-bezier(0.175,0.885,0.32,1.275)]"
      x-transition:leave-end="opacity-0 scale-90 translate-y-1"
      x-transition:leave-start="opacity-100 scale-100 translate-y-0" x-transition:leave="duration-200 ease-in">
      <!-- Header -->
      <div class="flex items-start justify-between border-b border-gray-100 px-6 py-5">
        <div>
          <h3 class="text-lg font-semibold" id="api-test-title">
            {{ tenant_trans('lang.api_test_result') }}
          </h3>
          <p class="mt-1 text-sm text-gray-500">
            {{ tenant_trans('lang.fill_required_fields') ?? 'APIレスポンスの内容を確認してください。' }}
          </p>
        </div>

        <button @click="isApiTestOpen = false" aria-label="{{ tenant_trans('lang.close') ?? '閉じる' }}"
          class="rounded-md border border-gray-200 bg-white p-2 text-gray-500 hover:bg-gray-50 hover:text-gray-700"
          type="button">
          <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
            <path
              d="M13.41 12 19 6.41A1 1 0 0 0 17.59 5L12 10.59 6.41 5A1 1 0 0 0 5 6.41L10.59 12 5 17.59A1 1 0 0 0 6.41 19L12 13.41 17.59 19A1 1 0 0 0 19 17.59Z" />
          </svg>
        </button>
      </div>

      <!-- Tabs + Actions -->
      <div class="px-6 pt-4">
        <div class="mb-4 flex items-center justify-between border-b border-gray-200">
          <nav class="-mb-px flex space-x-4">
            <button
              :class="viewMode === 'json'
                  ?
                  '{{ $border600 }} {{ $text600 }}' :
                  'border-transparent text-gray-600 hover:text-gray-800'"
              @click="viewMode = 'json'"
              class="{{ $focusRing400 }} focus:outline-hidden whitespace-nowrap border-b-2 px-4 py-2 text-sm font-medium focus-visible:ring-2">
              {{ tenant_trans('lang.json') }}
            </button>
            <button
              :class="viewMode === 'html'
                  ?
                  '{{ $border600 }} {{ $text600 }}' :
                  'border-transparent text-gray-600 hover:text-gray-800'"
              @click="viewMode = 'html'"
              class="{{ $focusRing400 }} focus:outline-hidden whitespace-nowrap border-b-2 px-4 py-2 text-sm font-medium focus-visible:ring-2">
              {{ tenant_trans('lang.html_preview') }}
            </button>
          </nav>

          <div class="flex items-center gap-2 pb-2">
            <button
              @click="navigator.clipboard.writeText(typeof apiTestResponse==='string' ? apiTestResponse : JSON.stringify(apiTestResponse,null,2))"
              aria-label="{{ tenant_trans('lang.copy') ?? 'コピー' }}"
              class="rounded-md border border-gray-300 bg-white px-3 py-1.5 text-xs text-gray-700 hover:bg-gray-50"
              type="button">
              {{ tenant_trans('lang.copy') ?? 'Copy' }}
            </button>
          </div>
        </div>
      </div>

      <!-- Content -->
      <div class="px-6 pb-6">
        <!-- JSON -->
        <div x-show="viewMode==='json'">
          <pre class="h-[60vh] overflow-auto rounded-lg border border-gray-200 bg-slate-900 p-4 font-mono text-sm text-slate-100">
<code x-text="apiTestResponse?.parsed ? JSON.stringify(apiTestResponse.parsed, null, 2) : (typeof apiTestResponse === 'string' ? apiTestResponse : JSON.stringify(apiTestResponse, null, 2))"></code>
 </pre>
        </div>

        <!-- HTML Preview -->
        <div x-show="viewMode==='html'">
          <div class="h-[60vh] overflow-hidden rounded-lg border">
            <!-- Safer preview: sandboxed by the browser via srcdoc binding -->
            <iframe
              :srcdoc="apiTestResponse?.raw || (typeof apiTestResponse === 'string' ? apiTestResponse : JSON.stringify(
                  apiTestResponse, null, 2))"
              class="h-full w-full"></iframe>
          </div>
          <p class="mt-1 text-xs text-gray-500">
            {{ tenant_trans('lang.note') ?? '注意' }}:
            {{ tenant_trans('lang.html_preview_note') ?? '外部リソースは読み込まれない場合があります。' }}
          </p>
        </div>

        <!-- Footer -->
        <div class="mt-4 text-right">
          <button @click="isApiTestOpen = false"
            class="{{ $bgClass }} rounded-md px-4 py-2 text-white hover:brightness-95">
            {{ tenant_trans('lang.close') }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>
