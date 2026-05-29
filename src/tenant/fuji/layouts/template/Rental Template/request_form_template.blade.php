<!DOCTYPE html>
<html lang="ja">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <meta content="{{ csrf_token() }}" name="csrf-token">
  <title>レンタル器具発注書 - {{ $order['order_no'] ?? config('app.name', 'Laravel') }}</title>
  @vite(['resources/css/tenants/app.css', 'resources/js/tenants/app.js'])

  <style>
    @page {
      size: A4 landscape;
      margin: 8mm;
    }

    html,
    body {
      height: 100%;
      margin: 0;
      padding: 0;
    }

    body {
      background: #f1f5f9;
      font-family: "MS Gothic", "ＭＳ ゴシック", monospace;
      font-size: 10pt;
    }

    .page-wrap {
      width: 297mm;
      background: white;
      margin: 10px auto;
      padding: 8mm;
      box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
      page-break-after: always;
    }

    .page-wrap:last-child {
      page-break-after: auto;
    }

    /* Allow table rows to break across pages naturally */
    tbody tr {
      page-break-inside: avoid;
    }

    /* Style for header/footer rows inside table */
    .page-header-row td,
    .page-footer-row td {
      background: white;
      padding: 0 !important;
    }

    .no-print {
      display: block;
    }

    @media print {
      body {
        background: white;
      }

      .no-print {
        display: none !important;
      }

      .page-wrap {
        box-shadow: none;
        margin: 0;
        padding: 5mm 8mm;
        width: 100%;
        page-break-after: always;
      }

      .page-wrap:last-child {
        page-break-after: auto;
      }

      /* Prevent individual rows from breaking, but allow table to span pages */
      tbody tr {
        page-break-inside: avoid;
        page-break-after: auto;
      }

      /* Repeat header on each page */
      thead {
        display: table-header-group;
      }

      /* Repeat footer on each page */
      tfoot {
        display: table-footer-group;
      }

      /* Style for header/footer rows inside table when printing */
      .page-header-row td,
      .page-footer-row td {
        background: white;
        padding: 0 !important;
        border: none !important;
      }
    }

    /* Layout */
    .header-section {
      display: flex;
      justify-content: space-between;
      margin-bottom: 8px;
      margin-left: 20px;
      margin-right: 20px;
      font-size: 9pt;
    }

    .header-left,
    .header-right {
      line-height: 1.6;
    }

    .title {
      text-align: center;
      font-size: 16pt;
      font-weight: bold;
      margin: 8px 0 12px;
      letter-spacing: 2px;
    }

    /* Table */
    table {
      width: 100%;
      border-collapse: collapse;
      font-size: 10pt;
    }

    th,
    td {
      border: 1px solid #000;
      padding: 2px 4px;
      vertical-align: bottom;
      text-align: center;
    }

    th {
      background-color: #fff;
      font-weight: bold;
      font-size: 9pt;
      line-height: 1.3;
    }

    td {
      height: 16px;
      font-size: 9pt;
    }

    .col-seq {
      width: 25px;
    }

    .col-category {
      flex: 1;
      min-width: 150px;
      width: 200px;
      line-height: 1.2;
      vertical-align: top;
    }

    .col-name-merged {
      min-width: 150px;
      width: 200px;
      line-height: 1.3;
    }

    .col-price {
      width: 65px;
    }

    .col-qty {
      width: 35px;
    }

    .col-amount {
      width: 62px;
    }

    .col-date {
      width: 75px;
    }

    .col-days {
      width: 65px;
    }

    .col-location {
      flex: 1;
    }

    .text-left {
      text-align: left;
    }

    .text-right {
      text-align: right;
    }

    /* Footer */
    .footer-section {
      display: flex;
      justify-content: space-between;
      margin-top: 4px;
      font-size: 9pt;
    }

    .total-row td {
      font-weight: bold;
    }
  </style>
</head>

<body>
  <!-- Screen toolbar -->
  <div class="no-print bg-white/90 sticky top-0 z-10 flex items-center gap-2 p-3 shadow-sm">
    <button class="rounded-lg border border-slate-300 px-3 py-1 text-sm hover:bg-slate-50"
      onclick="window.__printWithFileName(@js($order['order_no'] ?? 'request_form'))">印刷</button>
    <span class="text-xs text-slate-500">印刷時は<strong>ブラウザの印刷設定</strong>で用紙サイズをA4 横向きに設定してください</span>
  </div>

  <!-- Alpine root -->
  <div x-data="requestFormPage(@js($order), @js(current_user()), @js(current_tenant()), @js($validationToken), @js($barcodeValue))" x-init="init()">

    <!-- Loop through each supplier group -->
    <template x-for="(supplierGroup, supplierIdx) in productsBySupplier" :key="supplierGroup.supplier_key">
      <div class="page-wrap">

        <!-- Main Table with repeating header/footer -->
        <table>
          <thead>
            <!-- Page Header Row -->
            <tr class="page-header-row px-5">
              <td colspan="11" style="padding: 0; border: none;">
                <div class="header-section flex items-end">
                  <div class="header-left" style="text-align:left;">
                    取引先 ：<span x-text="supplierGroup.supplier_cd || '-'"></span><br>
                    取引先名：<span x-text="supplierGroup.supplier_name || '-'"></span><br>
                    問い合せ番号：<span x-text="order.order_no"></span>
                  </div>

                  {{-- <div style="text-align: center; flex: 1;">
                    <svg :id="'barcode-' + supplierIdx" style="max-width: 200px; height: 40px;"></svg>
                  </div> --}}
                  <div class="title">レンタル器具発注書</div>

                  <div class="header-right" style="text-align: left;">
                    発注日：<span x-text="fmt(order.order_date || order.created_at).replace(/-/g, '')"></span><br>
                    店番 ：<span x-text="order.order_has_stores?.[0]?.store?.store_cd || '-'"></span><br>
                    店名 ：<span x-text="order.order_has_stores?.[0]?.store?.store_name || '-'"></span><br>
                    担当者：<span x-text="order.tenant_define?.item_2 || user?.user_name || '-'"></span>
                  </div>
                </div>

              </td>
            </tr>

            <!-- Column Header Rows -->
            <tr>
              <th rowspan="1" class="col-seq text-left">SEQ</th>
              <th rowspan="1" class="col-category text-left">区分１<br>区分２</th>
              <th rowspan="1" class="col-name-merged">
                <div class="flex flex-col">
                  <div class="text-start">品名</div>
                  <div class="flex">
                    <div class="flex-1 text-start">品番</div>
                    <div class="flex-1 text-start">規格</div>
                  </div>
                </div>
              </th>
              <th rowspan="1" class="col-price text-left">日額単価<br>月単価</th>
              <th rowspan="1" class="col-qty text-left">数量</th>
              <th rowspan="1" class="col-amount text-left">計算金額</th>
              <th rowspan="1" class="col-date text-left">納品日</th>
              <th rowspan="1" class="col-date text-left">使用開始日</th>
              <th rowspan="1" class="col-date text-left">返却日</th>
              <th rowspan="1" class="col-days text-left">レンタル<br>日数</th>
              <th rowspan="1" class="col-location text-left">納品場所<br>備考</th>
            </tr>
            <tr></tr>
          </thead>

          <tfoot>
                  <!--備考欄-->
            <tr>
              <th colspan="11" style="border:0px;padding:0;margin:0;">
                <div class="w-fill" style="padding-top:10px;">
                  <h4 class="text-start">備考</h4>
                  <div class="w-fill text-start" style="height:5rem; border:solid 1px black;">
                      <span x-text="order?.remarks || ' '"></span>
                  </div>
                </div>
              </th>
            </tr>
            <!-- Footer Row -->
            <tr class="page-footer-row">
              <td colspan="7" style="padding: 0; border: none; text-align: left;">（VOd006 Ver.1.0.0.0）</td>
              <td colspan="4" style="padding: 0; border: none;">
                <div class="footer-section flex items-end">
                  <div>印刷日時 <span x-text="new Date().toLocaleString('ja-JP', {year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', second: '2-digit'}).replace(/\//g, '/').replace(',', ' -')"></span></div>
                  <div>ページ： <span x-text="supplierIdx + 1"></span> / <span x-text="productsBySupplier.length"></span></div>
                </div>
              </td>
            </tr>
          </tfoot>
          <tbody>
            <!-- Product Rows for this supplier -->
            <template x-for="(p, idx) in supplierGroup.products" :key="p.product_order_id">
              <tr>
                <td x-text="idx + 1"></td>
                <td class="text-left" style="vertical-align: top; line-height: 1.3;">
                  <div x-text="p.product?.product_categories?.category1?.category_name || ''"
                    style="margin-bottom: 2px;"></div>
                  <div x-text="p.product?.product_categories?.category2?.category_name || ''"></div>
                </td>
                <td class="text-left" style="vertical-align: top; line-height: 1.3; font-size: 9pt;">
                  <div style="display:flex; flex-direction:column;">
                    <div x-text="p.product?.product_name || ''"
                      style="margin-bottom: 2px; font-weight: 500; width: 100%;"></div>
                    <div style="display:flex; flex-direction:row;">
                      <div x-text="p.product?.product_cd || ''" style="margin-bottom: 2px; width: 50%;"></div>
                      <div x-text="p.product?.size || ''" style="margin-bottom: 2px; width: 50%;"></div>
                    </div>
                  </div>

                </td>
                <td class="text-right" style="padding: 2px; font-size: 9pt; overflow: hidden;">
                  <div style="display: flex; flex-direction: column; height: 100%;">
                    <template x-for="(priceObj, idx) in (p.product?.prices || []).slice(0, 2)" :key="priceObj.product_price_id">
                      <div style="font-size: 9pt; flex: 1; display: flex; align-items: center; justify-content: flex-end; padding-right: 4px; line-height: 1.2;" :style="idx < ((p.product?.prices || []).slice(0, 2).length - 1) ? 'border-bottom: 1px solid #999;' : ''" x-text="num(priceObj.price)"></div>
                    </template>
                  </div>
                </td>
                <td class="text-right" x-text="num(p.quantity || 0)"></td>
                <td class="text-right" x-text="num(getRentalAmount(p))"></td>
                <td x-text="fmt(p.delivery_date).replace(/-/g, '')"></td>
                <td x-text="fmt(p.item_1 || p.defined?.item_1 || '').replace(/-/g, '')"></td>
                <td x-text="fmt(p.item_2 || p.defined?.item_2 || '').replace(/-/g, '')"></td>
                <td class="text-right" x-text="p.rental_fee?.days || 0"></td>
                <td class="text-left" x-text="p.item_8 || p.defined?.item_8 || ' '"></td>
              </tr>
            </template>

            <!-- Empty Rows (only if few items) - reduced to fit A4 landscape -->
            <template x-if="supplierGroup.products.length < 12" x-for="i in Math.max(0, 12 - supplierGroup.products.length)" :key="'empty-' + supplierIdx + '-' + i">
              <tr>
                <td>&nbsp;</td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
                <td></td>
              </tr>
            </template>

            <!-- Subtotal Row -->
            {{-- <tr class="total-row">
              <td colspan="3">小計</td>
              <td colspan="1"></td>
              <td class="text-right" x-text="supplierGroup.totalQuantity"></td>
              <td class="text-right" x-text="num(supplierGroup.totalAmount)"></td>
              <td colspan="5"></td>
            </tr>
            <!-- Tax Row -->
            <tr class="total-row">
              <td colspan="3">消費税</td>
              <td colspan="2"></td>
              <td class="text-right" x-text="num(supplierGroup.totalTax)"></td>
              <td colspan="5"></td>
            </tr> --}}
            <!-- Grand Total Row -->
            <tr class="total-row" style="background-color: #f8fafc;">
              <td colspan="3">(SEQ)合計</td>
              <td colspan="2"></td>
              <td class="text-right" style="font-size: 11pt;" x-text="num(supplierGroup.totalWithTax)"></td>
              <td colspan="5"></td>
            </tr>
          </tbody>
        </table>
      </div>
    </template>

  </div>

  <!-- Inline Alpine factory -->
  <script>
    function requestFormPage(order, current_user, current_tenant, encToken = null, barVal = null) {
      const customFields = {};
      if (order.tenant_define) {
        for (const [k, v] of Object.entries(order.tenant_define)) {
          if (k.startsWith('item_') && v != null && v !== '') customFields[k] = v;
        }
      }
      const tokenForBarcode = barVal || encToken || order.order_no || '-';

      // Group products by supplier
      const supplierGroups = {};
      (order.products || []).forEach(product => {
        const supplierId = product.product?.supplier?.supplier_id || product.supplier?.supplier_id || 'unknown';
        const supplierCd = product.product?.supplier?.supplier_key || product.supplier?.supplier_key || '-';
        const supplierName = product.supplier_name || product.product?.supplier?.supplier_name || product.supplier?.supplier_name || '-';

        const supplierKey = `${supplierId}_${supplierName}`;

        if (!supplierGroups[supplierKey]) {
          supplierGroups[supplierKey] = {
            supplier_key: supplierKey,
            supplier_id: supplierId,
            supplier_cd: supplierCd,
            supplier_name: supplierName,
            products: [],
            totalQuantity: 0,
            totalAmount: 0,
            totalTax: 0,
            totalWithTax: 0
          };
        }

        supplierGroups[supplierKey].products.push(product);
        supplierGroups[supplierKey].totalQuantity += (product.quantity || 0);
        supplierGroups[supplierKey].totalAmount += (product.rental_fee?.base_price || 0);
        supplierGroups[supplierKey].totalTax += (product.rental_fee?.tax_amount || 0);
        supplierGroups[supplierKey].totalWithTax += (product.rental_fee?.total_with_tax || 0);
      });

      const productsBySupplier = Object.values(supplierGroups);

      return {
        order,
        user: current_user || null,
        order_user: order.user || null,
        tenant: current_tenant || null,
        customFields,
        validationCode: tokenForBarcode,
        productsBySupplier,

        init() {
          this.renderAllBarcodes();
        },

        renderBarcode(supplierIdx) {
          // Wait a bit for DOM to be ready
          setTimeout(() => {
            const el = document.getElementById('barcode-' + supplierIdx);

            if (!el) {
              console.warn('Barcode element not found:', 'barcode-' + supplierIdx);
              return;
            }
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
                width,
                height: 40,
                displayValue: false,
                margin: 0,
              });
              console.log('Barcode rendered for supplier', supplierIdx);
            } catch (e) {
              console.error('Barcode render error:', e);
              el.innerHTML = '<text x="0" y="12" font-size="10">BARCODE ERROR</text>';
            }
          }, 100);
        },

        renderAllBarcodes() {
          this.productsBySupplier.forEach((_, idx) => {
            this.renderBarcode(idx);
          });
        },

        fmt(d) {
          if (!d) return '';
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

        getRentalAmount(product) {
          // Use pre-calculated base_price (subtotal) from controller's rental_fee
          return product.rental_fee?.base_price || 0;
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