<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <meta content="{{ csrf_token() }}" name="csrf-token">
  <title>{{ config('app.name', 'Laravel') }}</title>
  @vite(['resources/css/tenants/app.css', 'resources/js/tenants/app.js'])

  <style>
    /* --- A4 print sizing + on-screen scroll --- */
    @page {
      size: A4;
      margin: 12mm;
    }

    html,
    body {
      height: 100%;
    }

    body {
      background: #f1f5f9;
    }

    .a4-wrap {
      width: 210mm;
      min-height: 297mm;
    }

    .only-print {
      display: none;
    }

    /* hidden on screen */
    @media print {
      body {
        background: white;
      }

      .no-print {
        display: none !important;
      }

      /* Keep content clear of header/footer */
      .a4-wrap {
        box-shadow: none !important;
        margin: 0 !important;
        padding-top: 28mm;
        /* header = 20mm + breathing room */
        padding-bottom: 18mm;
        /* footer = 12mm + breathing room */
      }

      /* Repeating header/footer aligned to the 210mm page width */
      .only-print {
        display: block;
      }

      .print-header,
      .print-footer {
        position: fixed;
        left: 50%;
        transform: translateX(-50%);
        width: 210mm;
      }

      .print-header {
        top: 0;
        height: 20mm;
      }

      .print-footer {
        bottom: 0;
        height: 12mm;
      }

      /* Page counter: most reliable is current page only */
      .page-current::after {
        content: counter(page);
      }

      /* Barcode size for print */
      /* give the barcode more width & a bit more height */
      #invoice-barcode {
        width: 96mm;
        height: 18mm;
      }
    }
  </style>
</head>

<body class="text-slate-900">
  <!-- Screen toolbar -->
  <div class="no-print {{ $surface['panel'] ?? 'bg-white/90' }} sticky top-0 z-10 flex items-center gap-2 p-3 shadow-sm">
    <button class="rounded-lg border border-slate-300 px-3 py-1 text-sm hover:bg-slate-50"
      onclick="window.__printWithFileName(@js($order['order_no'] ?? 'document'))">{{ tenant_trans('template.text_001') }}</button>
    <span
      class="text-xs text-slate-500">{{ tenant_trans('template.text_002') }}<strong>{{ tenant_trans('template.text_003') }}</strong>{{ tenant_trans('template.text_004') }}</span>
  </div>

  <!-- Alpine root -->
  <div class="a4-wrap mx-auto my-6 overflow-y-auto rounded-xl bg-white p-8 shadow-2xl ring-1 ring-black/5"
    x-data="invoicePage(@js($order), @js(current_user()), @js(current_tenant()), @js($validationToken), @js($barcodeValue))" x-init="renderBarcode()">

    <!-- PRINT HEADER/FOOTER (inside Alpine scope) -->
    <div class="only-print print-header">
      <div class="flex items-center justify-between px-6 pt-2 text-xs">
        <div class="font-medium">{{ tenant_trans('template.text_005') }}</div>
        <div class="flex items-center gap-3">
          <svg aria-label="validation barcode" id="invoice-barcode"></svg>
        </div>
      </div>
    </div>

    <div class="only-print print-footer">
      <div class="flex items-center justify-between px-6 pb-2 text-xs">
        <!-- If you really need total pages and your browser supports it, add: / <span class="page-total"></span>
 And in @media print add: .page-total::after { content: counter(pages); } -->
      </div>
    </div>
    <!-- /PRINT HEADER/FOOTER -->

    <!-- Header -->
    <header class="flex items-start justify-between gap-6 border-b border-gray-200 pb-4">
      <div>
        <h1 class="text-2xl font-extrabold tracking-wide">{{ tenant_trans('template.text_006') }}</h1>
        <template x-if="tenant">
          <p class="mt-1 text-xs text-slate-500">テナント: <span x-text="tenant"></span></p>
        </template>
        <template x-if="user">
          <p class="mt-1 text-xs text-slate-500">作成ユーザー: <span x-text="user.login_id"></span></p>
        </template>
        <template x-if="order_user">
          <p class="mt-1 text-xs text-slate-500">発注ユーザー: <span x-text="order_user.login_id"></span></p>
        </template>
      </div>
      <div class="text-right">
        <dl class="text-sm">
          <div class="grid grid-cols-[auto,1fr] gap-x-3 gap-y-1">
            <dt class="text-slate-500">{{ tenant_trans('template.text_007') }}</dt>
            <dd class="font-medium" x-text="invoice?.invoice_cd ?? '—'"></dd>
            <dt class="text-slate-500">{{ tenant_trans('template.text_008') }}</dt>
            <dd class="font-medium" x-text="order.order_no"></dd>
            <dt class="text-slate-500">{{ tenant_trans('template.text_009') }}</dt>
            <dd class="font-medium" x-text="fmt(order.created_at)"></dd>
            <dt class="text-slate-500">{{ tenant_trans('template.text_010') }}</dt>
            <dd class="font-medium" x-text="fmt(order.data_register_end_date)"></dd>
            <dt class="text-slate-500">{{ tenant_trans('template.text_011') }}</dt>
            <dd class="font-medium" x-text="fmt(order.final_approval_date)"></dd>
          </div>
        </dl>
      </div>
    </header>

    <!-- Parties -->
    <section class="mt-6 grid grid-cols-2 gap-6 text-sm">
      <div class="rounded-lg border border-gray-200 p-4">
        <h2 class="mb-2 font-semibold">{{ tenant_trans('template.text_012') }}</h2>
        <template x-if="order.order_has_stores?.length">
          <div class="space-y-3">
            <template :key="s.order_store_id" x-for="s in order.order_has_stores">
              <address class="not-italic">
                <div class="font-medium" x-text="s.store?.store_official_name || s.store?.store_name"></div>
                <div><span class="text-slate-500">店舗CD:</span> <span x-text="s.store?.store_cd"></span></div>
                <div x-text="s.address"></div>
                <div><span class="text-slate-500">TEL:</span> <span x-text="s.store?.phone_no"></span></div>
                <div class="text-slate-500" x-text="prefCityLabel(s.store)"></div>
              </address>
            </template>
          </div>
        </template>
        <template x-if="!(order.order_has_stores?.length)">
          <p class="text-slate-500">—</p>
        </template>
      </div>

      <div class="rounded-lg border border-gray-200 p-4">
        <h2 class="mb-2 font-semibold">{{ tenant_trans('template.text_013') }}</h2>
        <template x-if="order.order_has_stores_delivery?.length">
          <div class="space-y-3">
            <template :key="sd.order_store_id" x-for="sd in order.order_has_stores_delivery">
              <address class="not-italic">
                <div class="font-medium" x-text="sd.store?.store_official_name || sd.store?.store_name"></div>
                <div x-text="sd.address"></div>
                <div><span class="text-slate-500">TEL:</span> <span x-text="sd.store?.phone_no"></span></div>
                <div class="text-slate-500" x-text="prefCityLabel(sd.store)"></div>
              </address>
            </template>
          </div>
        </template>
        <template x-if="!(order.order_has_stores_delivery?.length)">
          <p class="text-slate-500">—</p>
        </template>
      </div>
    </section>

    <!-- Statuses / Flags -->
    <section class="mt-6 grid grid-cols-2 gap-6 text-sm">
      <div class="rounded-lg border border-gray-200 p-4">
        <h2 class="mb-2 font-semibold">{{ tenant_trans('template.text_014') }}</h2>
        <template x-if="order.order_has_status?.length">
          <ul class="list-inside list-disc space-y-1">
            <template :key="st.order_status_id" x-for="st in order.order_has_status">
              <li>
                <span x-text="fmt(st.created_at)"></span>
                <span class="mx-1">—</span>
                <span class="font-medium" x-text="st.status?.status"></span>
                <span class="text-slate-500"
                  x-text="st.status?.status_type ? '('+st.status.status_type+')' : ''"></span>
              </li>
            </template>
          </ul>
        </template>
        <template x-if="!(order.order_has_status?.length)">
          <p class="text-slate-500">—</p>
        </template>
      </div>

      <div class="rounded-lg border border-gray-200 p-4">
        <h2 class="mb-2 font-semibold">{{ tenant_trans('template.text_015') }}</h2>
        <dl class="grid grid-cols-[auto,1fr] gap-x-3 gap-y-1">
          <dt class="text-slate-500">{{ tenant_trans('template.text_016') }}</dt>
          <dd class="font-medium" x-text="order.will_do_posting ? '実施' : 'なし'"></dd>
          <dt class="text-slate-500">{{ tenant_trans('template.text_017') }}</dt>
          <dd class="font-medium" x-text="order.delivery_time?.name ?? '—'"></dd>
        </dl>
      </div>
    </section>

    <!-- Items Table -->
    <section class="mt-6">
      <div class="mb-2 flex items-center justify-between">
        <h2 class="text-base font-semibold">{{ tenant_trans('template.text_018') }}</h2>
        <div class="text-xs text-slate-500">{{ tenant_trans('template.text_019') }}</div>
      </div>
      <div class="overflow-hidden rounded-lg border">
        <table class="min-w-full text-sm">
          <thead class="bg-slate-50 text-slate-700">
            <tr>
              <th class="px-3 py-2 text-left font-medium">{{ tenant_trans('template.image') }}</th>
              <th class="px-3 py-2 text-left font-medium">{{ tenant_trans('template.text_021') }}</th>
              <th class="px-3 py-2 text-left font-medium">{{ tenant_trans('template.text_022') }}</th>
              <th class="px-3 py-2 text-right font-medium">{{ tenant_trans('template.price') }}</th>
              <th class="px-3 py-2 text-right font-medium">{{ tenant_trans('template.quantity') }}</th>
              <th class="px-3 py-2 text-left font-medium">{{ tenant_trans('template.category') }}</th>
              <th class="px-3 py-2 text-right font-medium">{{ tenant_trans('template.text_026') }}</th>
              <th class="px-3 py-2 text-right font-medium">{{ tenant_trans('template.status') }}</th>
            </tr>
          </thead>
          <tbody class="">
            <template :key="p.product_order_id" x-for="p in order.products">
              <tr>
                <td class="px-3 py-2">
                  <img :src="imageUrl(p.product?.images?.[0]?.image)" alt="thumb"
                    class="h-12 w-12 rounded-sm object-cover ring-1 ring-black/5" />
                </td>
                <td class="px-3 py-2">
                  <div class="font-medium" x-text="p.product?.product_name"></div>
                  <div class="text-xs text-slate-500" x-text="p.product?.size ? `Size: ${p.product.size}`: ''"></div>
                </td>
                <td class="px-3 py-2" x-text="p.product?.product_cd"></td>
                <td class="px-3 py-2">
                  <span x-text="yen(p.price)"></span>
                </td>
                <td class="px-3 py-2 text-right" x-text="num(p.quantity)"></td>
                <td class="px-3 py-2">
                  <span x-text="p.product?.product_categories?.category1?.category_name ?? '—'"></span>
                </td>

                <td class="px-3 py-2 text-right" x-text="fmt(p.delivery_date)"></td>
                <td class="px-3 py-2 text-right" x-text="p.status?.status ?? '—'"></td>
              </tr>
            </template>
            <template x-if="!(order.products?.length)">
              <tr>
                <td class="px-3 py-6 text-center text-slate-500" colspan="7">
                  {{ tenant_trans('template.text_028') }}</td>
              </tr>
            </template>
          </tbody>
        </table>
      </div>
    </section>

    <!-- Totals -->
    <section class="mt-6 grid grid-cols-2 gap-6 text-sm">
      <div class="rounded-lg border border-gray-200 p-4">
        <h2 class="mb-2 font-semibold">{{ tenant_trans('template.remarks') }}</h2>
        <p class="min-h-[3rem] whitespace-pre-wrap" x-text="order.remarks || '—'"></p>
      </div>
      <div class="rounded-lg border border-gray-200 p-4">
        <h2 class="mb-2 font-semibold">{{ tenant_trans('template.total') }}</h2>
        <dl class="grid grid-cols-[auto,1fr] gap-x-3 gap-y-1">
          <dt class="text-slate-500">{{ tenant_trans('template.text_031') }}</dt>
          <dd class="text-right" x-text="yen(order.estimate_posting_cost)"></dd>
          <dt class="text-slate-500">{{ tenant_trans('template.text_032') }}</dt>
          <dd class="text-right" x-text="yen(order.estimate_printing_cost)"></dd>
          <dt class="text-slate-500">{{ tenant_trans('template.text_033') }}</dt>
          <dd class="text-right" x-text="yen(order.estimate_delivery_cost)"></dd>
          <dt class="text-slate-500">{{ tenant_trans('template.text_034') }}</dt>
          <dd class="text-right" x-text="yen(order.estimate_product_cost)"></dd>
          <dt class="text-slate-500">{{ tenant_trans('template.text_035') }}</dt>
          <dd class="text-right" x-text="yen(order.total_estimate_cost)"></dd>
          <dt class="text-slate-500">{{ tenant_trans('template.text_036') }}</dt>
          <dd class="text-right" x-text="yen(order.posting_cost)"></dd>
          <dt class="text-slate-500">{{ tenant_trans('template.text_037') }}</dt>
          <dd class="text-right" x-text="yen(order.printing_cost)"></dd>
          <dt class="text-slate-500">{{ tenant_trans('template.text_038') }}</dt>
          <dd class="text-right" x-text="yen(order.delivery_cost)"></dd>
          <dt class="text-slate-500">{{ tenant_trans('template.text_039') }}</dt>
          <dd class="text-right" x-text="yen(order.total_product_cost)"></dd>
          <dt class="mt-2 border-t border-gray-200 pt-2 font-semibold">{{ tenant_trans('template.text_040') }}</dt>
          <dd class="mt-2 border-t border-gray-200 pt-2 text-right text-lg font-bold" x-text="yen(order.total_cost)">
          </dd>
          <dt class="text-slate-500">{{ tenant_trans('template.text_041') }}</dt>
          <dd class="text-right" x-text="order.total_tax ?? '—'"></dd>
        </dl>
      </div>
    </section>

    <!-- Custom tenant fields -->
    <section class="mt-6" x-show="Object.keys(customFields).length">
      <h2 class="mb-2 text-base font-semibold">{{ tenant_trans('template.text_042') }}</h2>
      <div class="grid grid-cols-2 gap-3 text-sm">
        <template :key="key" x-for="(val,key) in customFields">
          <div class="grid grid-cols-[auto,1fr] items-start gap-3 rounded-sm border border-gray-200 p-2">
            <div class="text-slate-500" x-text="key"></div>
            <div class="font-medium" x-text="val"></div>
          </div>
        </template>
      </div>
      <p class="text-sm text-slate-500" x-show="!Object.keys(customFields).length">—</p>
    </section>

    <!-- Footer -->
    <footer class="mt-8 border-t border-gray-200 pt-3 text-xs text-slate-500">
      <div class="flex items-center justify-between">
        <span>作成日時: <span x-text="fmt(order.created_at)"></span></span>
        <span>更新日時: <span x-text="fmt(order.updated_at)"></span></span>
      </div>
    </footer>
  </div>

  <!-- Inline Alpine factory -->
  <script>
    function invoicePage(order, current_user, current_tenant, encToken = null, barVal = null) {
      const invoice = (() => {
        const list = Array.isArray(order.invoices) ? order.invoices : [];
        if (!list.length) return null;
        const row = list[0] || {};
        const inv = row.invoice || {};
        const code = inv.invoice_cd ?? row.invoice_cd ?? row.delivery_slip_id ?? null;
        return {
          ...inv,
          invoice_cd: code || '-'
        };
      })();

      const customFields = {};
      if (order.tenant_define) {
        for (const [k, v] of Object.entries(order.tenant_define)) {
          if (k.startsWith('item_') && v != null && v !== '') customFields[k] = v;
        }
      }
      const tokenForBarcode = barVal || encToken || order.order_no || '-';

      return {
        order,
        user: current_user || null,
        order_user: order.user || null,
        tenant: current_tenant || null,
        invoice,
        customFields,
        validationCode: tokenForBarcode,

        renderBarcode() {
          const el = document.getElementById('invoice-barcode');
          if (!el) return;
          if (!window.JsBarcode) {
            console.warn('JsBarcode not found. Expose it in Vite as window.JsBarcode.');
            return;
          }

          const token = String(this.validationCode || '');
          const len = token.length;

          // auto-narrow for long payloads (pixels per bar)
          const width = len > 150 ? 0.6 : len > 100 ? 0.8 : len > 50 ? 1.0 : 1.2;

          try {
            window.JsBarcode(el, token, {
              format: 'CODE128',
              width, // <-- correct option name
              height: 40, // px; overall SVG scales via CSS (mm) at print
              displayValue: false,
              margin: 0,
              // flat: true, // uncomment if some drivers add gaps
            });
          } catch (e) {
            console.error('Barcode render error:', e);
            el.innerHTML = '<text x="0" y="12" font-size="10">BARCODE ERROR</text>';
          }
        },
        fmt(d) {
          if (!d) return '—';
          const t = new Date(String(d).replace(' ', 'T'));
          if (isNaN(t)) return d;
          const y = t.getFullYear(),
            m = String(t.getMonth() + 1).padStart(2, '0'),
            day = String(t.getDate()).padStart(2, '0');
          return `${y}-${m}-${day}`;
        },
        num(n) {
          return Number(n ?? 0).toLocaleString();
        },
        yen(n) {
          return Number(n ?? 0).toLocaleString('ja-JP', {
            style: 'currency',
            currency: 'JPY'
          });
        },
        prefCityLabel(store) {
          if (!store) return '—';
          const pref = store.prefecture?.prefecture_name || '';
          const city = store.city?.city_name || '';
          return [pref, city].filter(Boolean).join(' / ') || '—';
        },
        imageUrl(img) {
          if (!img) return '/tenant/404.jpg';
          const p = img.thumbnail_path || img.main_img || img.dl_file || '';
          return p ? (p.startsWith('/') ? p : '/tenant/' + p) : '/tenant/404.jpg';
        },


      };
    }
  </script>
  <script>
    window.__printWithFileName = function(orderNo) {
      const original = document.title;
      const safe = String(orderNo).replace(/[\\\/:*?"<>|]/g, '-').replace(/\s+/g, '_');
      document.title = safe;

      const restore = () => {
        document.title = original;
        window.removeEventListener('afterprint', restore);
      };
      window.addEventListener('afterprint', restore);
      window.print();
      setTimeout(restore, 3000);
    };
  </script>
</body>

</html>
