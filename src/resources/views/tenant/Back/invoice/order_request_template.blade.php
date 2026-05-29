<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
  <meta charset="utf-8">
  <meta content="width=device-width, initial-scale=1.0" name="viewport">
  <meta content="{{ csrf_token() }}" name="csrf-token">
  <title>{{ config('app.name', 'Laravel') }}</title>
  @vite(['resources/css/tenants/app.css', 'resources/js/tenants/app.js'])

  <style>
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

    @media print {
      body {
        background: white;
      }

      .no-print {
        display: none !important;
      }

      .a4-wrap {
        box-shadow: none !important;
        margin: 0 auto !important;
        padding-top: 30mm;
        /* ここは今のままでOK */
        padding-bottom: 20mm;
        overflow: visible !important;
      }

      .only-print {
        display: block;
      }

      .print-header,
      .print-footer {
        position: fixed;
        left: 0;
        right: 0;
        width: 100%;
        transform: none;
        z-index: 10;
      }

      .print-header {
        top: 0;
        height: 18mm;
        padding: 3mm 12mm 0;
      }

      .print-footer {
        bottom: 0;
        height: 12mm;
        padding: 0 12mm 3mm;
      }

      .page-current::after {
        content: counter(page);
      }

      #invoice-barcode {
        width: 90mm;
        height: 14mm;
      }

      .print-section {
        page-break-inside: avoid;
        break-inside: avoid;
      }

      /* ★ ここだけ変更：2ページ目の「数量・サイズ」をバーコードの下まで下げる */
      .break-before-page {
        page-break-before: always;
        break-before: page;
        margin-top: 18mm;
        /* 必要ならここを微調整 */
      }

      < !-- Alpine root --><div class="a4-wrap mx-auto my-6 overflow-y-auto rounded-xl bg-white p-8 shadow-2xl ring-1 ring-black/5" x-data="dynamicFormInvoicePage(
          @js($form),
          @js(current_user()),
          @js(current_tenant()),
          @js($validationToken),
          @js($barcodeValue)
      )" x-init="renderBarcode()">< !-- PRINT HEADER（印刷時は1ページ目先頭にそのまま出る） --><div class="only-print print-header"><div class="flex items-center justify-between px-4 pt-2 text-xs"><div class="font-medium">{{ tenant_trans('order_request_template.text_005') }}</div><div class="flex items-center gap-3"><svg aria-label="validation barcode" id="invoice-barcode"></svg></div></div></div>< !-- Header --><header class="print-section mt-2 flex items-start justify-between gap-6 border-b pb-4"><div><h1 class="text-2xl font-extrabold tracking-wide">{{ tenant_trans('order_request_template.text_006') }}</h1><template x-if="tenant"><p class="mt-1 text-xs text-slate-500">テナント: <span x-text="tenant"></span></p></template><template x-if="user"><p class="mt-1 text-xs text-slate-500">作成ユーザー: <span x-text="user.login_id || user.user_name"></span></p></template><template x-if="formPayload.user"><p class="mt-1 text-xs text-slate-500">依頼ユーザー: <span x-text="formPayload.user.user_name || formPayload.user.id"></span></p></template></div><div class="text-right"><dl class="text-sm"><div class="grid grid-cols-[auto,1fr] gap-x-3 gap-y-1"><dt class="text-slate-500">{{ tenant_trans('order_request_template.text_007') }}</dt><dd class="font-medium" x-text="formPayload.create_order_no || '—'"></dd><dt class="text-slate-500">{{ tenant_trans('order_request_template.text_008') }}</dt><dd class="font-medium" x-text="formPayload.form?.name || '—'"></dd><dt class="text-slate-500">{{ tenant_trans('order_request_template.text_009') }}</dt><dd class="font-medium" x-text="formPayload.title || '—'"></dd><dt class="text-slate-500">{{ tenant_trans('order_request_template.text_010') }}</dt><dd class="font-medium" x-text="formPayload.subtitle || '—'"></dd><dt class="text-slate-500">{{ tenant_trans('order_request_template.text_011') }}</dt><dd class="font-medium" x-text="fmt(formPayload.order_date)"></dd><dt class="text-slate-500">{{ tenant_trans('order_request_template.text_012') }}</dt><dd class="font-medium" x-text="fmt(formPayload.deliver_date)"></dd><dt class="text-slate-500">{{ tenant_trans('order_request_template.text_013') }}</dt><dd class="font-medium" x-text="formPayload.latest_status?.status_label || formPayload.latest_status?.status_code || '—'"></dd></div></dl></div></header>< !-- Form meta --><section class="print-section mt-6 grid grid-cols-2 gap-6 text-sm"><div class="rounded-lg border border-gray-200 p-4"><h2 class="mb-2 font-semibold">{{ tenant_trans('order_request_template.text_014') }}</h2><dl class="grid grid-cols-[auto,1fr] gap-x-3 gap-y-1"><dt class="text-slate-500">{{ tenant_trans('order_request_template.text_015') }}</dt><dd class="font-medium" x-text="formPayload.dynamic_form_id ?? '—'"></dd><dt class="text-slate-500">{{ tenant_trans('order_request_template.text_016') }}</dt><dd class="font-medium" x-text="formPayload.form?.version ?? '—'"></dd><dt class="text-slate-500">{{ tenant_trans('order_request_template.text_017') }}</dt><dd class="whitespace-pre-wrap font-medium" x-text="formPayload.form?.description ?? '—'"></dd></dl></div><div class="rounded-lg border border-gray-200 p-4"><h2 class="mb-2 font-semibold">{{ tenant_trans('order_request_template.text_018') }}</h2><template x-if="formPayload.status_history?.length"><ul class="list-inside list-disc space-y-1"><template :key="st.dynamic_form_main_status_id" x-for="st in formPayload.status_history"><li><span x-text="fmt(st.created_at)"></span><span class="mx-1">—</span><span class="font-medium" x-text="st.status_label || '—'"></span><span class="text-slate-500" x-text="st.status_code ? '('+st.status_code+')' : ''"></span><span class="ml-2 text-xs text-slate-500" x-text="st.user_name || ''"></span></li></template></ul></template><template x-if="!(formPayload.status_history?.length)"><p class="text-slate-500">—</p></template></div></section>< !-- 1) 詳細項目 --><section class="print-section mt-6 rounded-lg border border-gray-200 p-4 text-sm"><h2 class="mb-3 text-base font-semibold text-gray-900">{{ tenant_trans('order_request_template.text_019') }}</h2><template x-if="detailFields().length"><dl class="grid grid-cols-[auto,1fr] gap-x-4 gap-y-2"><template :key="fieldKey(f)" x-for="f in detailFields()"><div class="contents"><dt class="text-gray-400" x-text="f.label"></dt><dd class="text-gray-900"><template x-if="Array.isArray(fieldValue(f))"><span x-text="fieldValue(f).length ? fieldValue(f).join('、') : '―'"></span></template><template x-if="!Array.isArray(fieldValue(f))"><span x-text="fieldValue(f) || '―'"></span></template></dd></div></template></dl></template><template x-if="!detailFields().length"><p class="text-xs text-gray-500">{{ tenant_trans('order_request_template.text_020') }}</p></template></section>< !-- 2) 数量・サイズ --><section class="print-section mt-6 break-before-page rounded-lg border border-gray-200 p-4 text-sm" x-show="Object.keys(groupedNumberFields()).length"><h2 class="mb-3 text-base font-semibold text-gray-900">{{ tenant_trans('order_request_template.text_021') }} </h2><div class="grid grid-cols-1 gap-4 md:grid-cols-2"><template :key="groupKey" x-for="[groupKey, groupFields] in Object.entries(groupedNumberFields())"><div><h5 class="mb-2 text-xs font-semibold text-gray-500"><span x-text="groupTitle(groupKey)"></span><span x-text="'（' + groupFields.length + '件）'"></span></h5><ul class="space-y-1 text-sm text-gray-900"><template :key="fieldKey(field)" x-for="field in groupFields"><li class="flex items-center gap-2"><span class="inline-flex w-32 text-gray-500" x-text="field.label"></span><span x-text="(field.value || 0) + (field.unit || field.meta?.unit || '')"></span></li></template></ul></div></template></div></section>< !-- 3) 自由記述 --><section class="print-section mt-6 rounded-lg border border-gray-200 p-4 text-sm" x-show="textareaFields().length"><h2 class="mb-3 text-base font-semibold text-gray-900">{{ tenant_trans('order_request_template.text_022') }} </h2><div class="space-y-3 text-sm text-gray-900"><template :key="fieldKey(f)" x-for="f in textareaFields()"><div><p class="mb-1 text-xs font-semibold text-gray-500" x-text="f.label || '備考'"></p><p class="whitespace-pre-wrap" x-text="fieldValue(f) || '（未入力）'"></p></div></template></div></section>< !-- 4) 添付ファイル --><section class="print-section mt-6 rounded-lg border border-gray-200 p-4 text-sm"><h2 class="mb-3 text-base font-semibold text-gray-900">{{ tenant_trans('order_request_template.text_023') }} </h2><template x-if="fileFields().length"><div class="space-y-2"><template :key="fieldKey(f)" x-for="f in fileFields()"><div><template x-if="Array.isArray(f.value) && f.value.length && (f.value[0].full_path || f.value[0].path)"><div class="flex flex-col rounded-md border border-dashed border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-700"><p class="mb-1 font-medium"><span x-text="f.label && f.label !== 'NULL' ? f.label : '添付ファイル'"></span></p><ul class="space-y-1 text-xs text-gray-600"><template :key="idx" x-for="(file, idx) in f.value"><li><span x-text="fileLabel(file)"></span></li></template></ul></div></template><template x-if="!(Array.isArray(f.value) && f.value.length && (f.value[0].full_path || f.value[0].path))"><div class="rounded-md border border-dashed border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-500">{{ tenant_trans('order_request_template.text_024') }}</div></template></div></template></div></template><template x-if="!fileFields().length"><div class="rounded-md border border-dashed border-gray-200 bg-gray-50 px-4 py-3 text-sm text-gray-500">{{ tenant_trans('order_request_template.text_025') }}</div></template></section>< !-- 5) 注意事項 --><section class="print-section mt-6 rounded-lg border border-gray-200 p-4 text-sm" x-show="noteFields().length"><h2 class="mb-2 text-base font-semibold text-gray-900">{{ tenant_trans('order_request_template.text_026') }} </h2><div class="space-y-2 text-xs leading-relaxed text-gray-600"><template :key="fieldKey(f)" x-for="f in noteFields()"><p x-html="f.meta?.content || fieldValue(f) || ''"></p></template></div></section>< !-- Meta info / validation --><section class="print-section mt-6 grid grid-cols-2 gap-6 text-sm"><div class="rounded-lg border border-gray-200 p-4"><h2 class="mb-2 font-semibold">{{ tenant_trans('order_request_template.text_027') }}</h2><p class="min-h-[3rem] whitespace-pre-wrap"><span x-text="remarksValue() || '—'"></span></p></div><div class="rounded-lg border border-gray-200 p-4"><h2 class="mb-2 font-semibold">{{ tenant_trans('order_request_template.text_028') }}</h2><dl class="grid grid-cols-[auto,1fr] gap-x-3 gap-y-1"><dt class="text-slate-500">{{ tenant_trans('order_request_template.text_029') }}</dt><dd class="text-right" x-text="fmt(formPayload.raw_data?.created_at || formPayload.order_date)"></dd><dt class="text-slate-500">{{ tenant_trans('order_request_template.text_030') }}</dt><dd class="text-right" x-text="fmt(formPayload.raw_data?.updated_at || formPayload.deliver_date)"></dd><dt class="text-slate-500">{{ tenant_trans('order_request_template.text_031') }}</dt><dd class="text-right text-xs" x-text="validationCode"></dd></dl></div></section>< !-- Footer --><footer class="print-section mt-8 border-t pt-3 text-xs text-slate-500"><div class="flex items-center justify-between"><span>作成日時: <span x-text="fmt(formPayload.order_date)"></span></span><span>更新日時: <span x-text="fmt(formPayload.deliver_date)"></span></span></div></footer></div>< !-- Alpine factory for DynamicForm invoice --><script>
        function dynamicFormInvoicePage(formPayload, current_user, current_tenant, encToken = null, barVal = null) {
          const tokenForBarcode = barVal || encToken || formPayload.create_order_no || '-';

          return {
            formPayload,
            user: current_user || null,
            tenant: current_tenant || null,
            validationCode: tokenForBarcode,

            fieldsMap() {
              return this.formPayload?.raw_data?.data?.fields ||
                this.formPayload?.raw_data?.fields || {};
            },

            fieldKey(f) {
              return f.name || f.key || f.id || f.slug || f.__key || Math.random().toString(36).slice(2);
            },

            fieldValue(f) {
              return f.valueLabel ?? f.value ?? '';
            },

            detailFields() {
              const ignoreTypes = ['number', 'file', 'textarea', 'note', 'html', 'section'];
              return Object.values(this.fieldsMap())
                .filter(f =>
                  f &&
                  f.label &&
                  f.label !== 'NULL' &&
                  !ignoreTypes.includes(f.type)
                );
            },

            groupedNumberFields() {
              const record = this.formPayload;
              const rawFields = record?.raw_data?.data?.fields || {};
              const formFields = record?.fields || [];

              const formByKey = {};
              formFields.forEach((f) => {
                if (!f || !f.key) return;
                formByKey[f.key] = f;
              });

              const groups = {};

              Object.values(rawFields).forEach((rf) => {
                if (!rf || rf.type !== 'number') return;

                const name = rf.name || '';
                const m = name.match(/^(.+)_qty$/);
                const baseKey = m ? m[1] : name;

                const spec = formByKey[baseKey] || {};
                const meta = spec.meta || {};

                const source = (meta.source || '数量').trim();

                let label =
                  meta.pairWithLabel ||
                  meta.pair_with_label ||
                  meta.pairLabel ||
                  meta.pair_label ||
                  null;

                if (!label || label === 'NULL') {
                  if (spec.label && spec.label !== 'NULL') {
                    label = spec.label;
                  } else if (rf.label && rf.label !== 'NULL') {
                    label = rf.label;
                  } else {
                    label = baseKey;
                  }
                }

                const unit = meta.unit || '';

                if (!groups[source]) groups[source] = [];

                groups[source].push({
                  name,
                  value: rf.value,
                  label,
                  unit,
                  meta,
                });
              });

              return groups;
            },

            groupTitle(sourceKey) {
              return sourceKey || '数量';
            },

            textareaFields() {
              return Object.values(this.fieldsMap())
                .filter(f => f && f.type === 'textarea');
            },

            fileFields() {
              return Object.values(this.fieldsMap())
                .filter(f => f && f.type === 'file');
            },

            noteFields() {
              return Object.values(this.fieldsMap())
                .filter(f => f && f.type === 'note');
            },

            fileLabel(file) {
              if (!file) return '';
              const name = file.original_name || file.filename || file.name || 'ファイル';

              const sizeRaw = Number(file.size || 0);
              let sizeLabel = '';
              if (sizeRaw > 0) {
                const units = ['B', 'KB', 'MB', 'GB'];
                let s = sizeRaw;
                let u = 0;
                while (s >= 1024 && u < units.length - 1) {
                  s = s / 1024;
                  u++;
                }
                sizeLabel = (u === 0 ? s.toFixed(0) : s.toFixed(1)) + units[u];
              }

              const typeLabel = file.mime_type || (file.extension ? ('.' + file.extension) : '');
              const meta = [sizeLabel, typeLabel].filter(Boolean).join(' / ');
              return meta ? `${name}（${meta}）` : name;
            },

            remarksValue() {
              const targetKey = 'remarks';
              const fm = this.fieldsMap();
              const list = Object.values(fm);

              const hit =
                list.find(f => f.key === targetKey || f.name === targetKey) ||
                list.find(f => f.label === '備考');

              return hit ? (hit.valueLabel ?? hit.value ?? '') : '';
            },

            renderBarcode() {
              const el = document.getElementById('invoice-barcode');
              if (!el) return;
              if (!window.JsBarcode) {
                console.warn('JsBarcode not found. Expose it in Vite as window.JsBarcode.');
                return;
              }
              const token = String(this.validationCode || '');
              const len = token.length;
              const width = len > 150 ? 0.6 : len > 100 ? 0.8 : len > 50 ? 1.0 : 1.2;

              try {
                window.JsBarcode(el, token, {
                  format: 'CODE128',
                  width,
                  height: 40,
                  displayValue: false,
                  margin: 0,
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
              const y = t.getFullYear();
              const m = String(t.getMonth() + 1).padStart(2, '0');
              const day = String(t.getDate()).padStart(2, '0');
              return `${y}-${m}-${day}`;
            },
          };
        }
      </script><script>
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
      </script></body></html>
