// resources/js/tenant/dynamic_form/preview_form_tabs.js
import '../bootstrap';

export default function dynamic_form_tabs() {
  const cache = new Map(); // id -> HTML string

  return {
    // state
    forms: [], // [{id,name,slug,description,meta:{...}}...]
    currentId: null,
    panelHtml: {}, // { [id]: '<div>...</div>' }
    loading: false,
    _submitListenerBound: false,
    _previewBoundForId: new Set(),
    __apiSuccess: false,
    isSubmitting: false,

    // derived headers
    get activeForm() {
      return this.forms.find((f) => f.id === this.currentId) || null;
    },
    get activeTitle() {
      return this.activeForm?.meta?.title || this.activeForm?.name || 'Preview';
    },
    get activeSubtitle() {
      return this.activeForm?.meta?.subtitle || this.activeForm?.description || '';
    },

    async init() {
      // 1) load forms list (your existing API)
      await this.fetchForms();

      // pick initial tab
      const initialFromHash = this.getTabFromHash(); // e.g. #123
      const initialFromAttr = this.$root.dataset.initialTab;
      const pick = Number(initialFromHash || initialFromAttr) || this.forms?.[0]?.id || null;

      if (pick) await this.showTab(pick);
      // === NEW: set up one global delegated listener for the submit button ===
      this.bindSubmitHandler();
    },

    // --- API calls ---
    async fetchForms(page = 1) {
      try {
        this.loading = true;
        const res = await window.axios.get(`/api/backend/${tenant.tenant_name}/dynamic_form`, {
          params: {
            page,
            status: 'published',
            per_page: 'all',
            dynamic_form_main_categories_id: window.main_category_id,
          },
        });

        // normalize (you already have a normalizer in forms_index; here we keep it concise)
        const body = res?.data?.data;
        const items = Array.isArray(body?.data) ? body.data : Array.isArray(body) ? body : [];

        // Optional: add UI labels from meta or slug
        this.forms = items.map((row) => ({
          ...row,
          // prefer meta.tab_label, else slug/name fallbacks
          tab_label: row?.meta?.tab_label || row?.name || `Form #${row.id}`,
        }));
      } finally {
        this.loading = false;
      }
    },

    async fetchFragment(id) {
      this.loading = true;

      if (cache.has(id)) return cache.get(id);

      const url = `/api/backend/${tenant.tenant_name}/dynamic_form/${id}/fragment`;

      const res = await window.axios.get(url, {
        responseType: 'text',
        params: { status: 'published' }, // ✅ correctly nested inside config
      });

      const html = String(res?.data ?? '');
      cache.set(id, html);
      this.panelHtml = { ...this.panelHtml, [id]: html }; // reactive update
      this.loading = false;
      return html;
    },
    resetSubmissionState() {
      this.isSubmitting = false;
      this.__apiSuccess = false;
      this.loading = false;

      // Re-enable any submit buttons that might have been left busy/disabled
      this.$root?.querySelectorAll('.js-submit-request')?.forEach((b) => {
        b.dataset.busy = '0';
        b.disabled = false;
      });
    },

    // --- tab helpers ---
    async showTab(id) {
      this.currentId = id;
      this.setHash(id);

      if (!cache.has(id)) {
        this.loading = true;
        try {
          await this.fetchFragment(id);
        } finally {
          this.loading = false;
        }
      }
      this.resetSubmissionState();
      // ✨ ファイルプレビュー + POP サイズ用チェックボックス連動
      queueMicrotask(() => {
        const panel = this.getActivePanelEl();
        this.bindFilePreview(panel);
        this.bindCheckboxQtyPairs(panel);
      });
    },

    // --- URL hash (deep link by ID) ---
    getTabFromHash() {
      const raw = (window.location.hash || '').replace(/^#/, '').trim();
      const n = Number(raw);
      return Number.isFinite(n) && n > 0 ? n : null;
    },
    setHash(id) {
      const hash = `#${encodeURIComponent(id)}`;
      if (window.location.hash !== hash) {
        history.replaceState(null, '', hash);
      }
    },
    resetActiveFormUI(scope) {
      const root = scope || this.getActivePanelEl();
      if (!root) return;

      // 1) Inputs (text/number/date/email/tel/url/hidden)
      root.querySelectorAll('input').forEach((el) => {
        const t = (el.type || '').toLowerCase();

        // skip submit buttons and such
        if (['button', 'submit', 'reset'].includes(t)) return;

        if (t === 'checkbox' || t === 'radio') {
          el.checked = false;
          return;
        }

        if (t === 'file') {
          // clear files
          try {
            el.value = '';
          } catch (_) {
            // fallback (rare older browsers)
            const dt = new DataTransfer();
            el.files = dt.files;
          }
          // clear preview zone if any
          const preview = root.querySelector(`.js-file-preview[data-input="${CSS.escape(el.name)}"]`);
          if (preview) {
            preview.innerHTML = `<p class="text-xs text-gray-500">選択されたファイルはありません。</p>`;
          }
          return;
        }

        // text-like & date/number etc.
        el.value = '';
      });

      // 2) Textareas
      root.querySelectorAll('textarea').forEach((ta) => (ta.value = ''));

      // 3) Selects (single & multiple)
      root.querySelectorAll('select').forEach((sel) => {
        if (sel.multiple) {
          Array.from(sel.options).forEach((opt) => (opt.selected = false));
        } else {
          sel.selectedIndex = 0; // move back to first option (placeholder/default)
        }
        // trigger change for any listeners (optional)
        sel.dispatchEvent(new Event('change', { bubbles: true }));
      });

      // 4) Remove any red highlight rings added by validation
      root.querySelectorAll('.ring-red-500').forEach((el) => {
        el.classList.remove('ring-2', 'ring-red-500', 'ring-offset-2');
      });
      // 6) POPサイズ用：チェックボックスと数量 input の状態をリセット
      root.querySelectorAll('.js-paired-checkbox[data-qty-target]').forEach((cb) => {
        cb.checked = false;
        this.syncCheckboxQtyPair(cb, root);
      });

      // 5) If you keep any local caches of serialized data, clear if necessary
      // (no-op here since we're not storing form values in Alpine state)
    },
    resolveFieldLabel(input, root) {
      const scope = root || this.getActivePanelEl();
      let label = '';

      // 1) <label for="input.id"> を探す
      if (input.id) {
        // idそのまま
        let lab = scope.querySelector(`label[for="${CSS.escape(input.id)}"]`);
        if (!lab && input.id.endsWith('_file')) {
          // df_17_275_file -> df_17_275 も試す
          const baseId = input.id.replace(/_file$/, '');
          lab = scope.querySelector(`label[for="${CSS.escape(baseId)}"]`);
        }
        if (lab) {
          label = (lab.textContent || '').trim();
        }
      }

      // 2) input が <label> の中に入っているケース
      if (!label) {
        const wrap = input.closest('label');
        if (wrap) {
          label = (wrap.textContent || '').trim();
        }
      }

      // 3) 親方向に登って最初の <label> を探す
      if (!label) {
        let parent = input.parentElement;
        while (parent && parent !== scope) {
          const lab = parent.querySelector('label');
          if (lab) {
            label = (lab.textContent || '').trim();
            break;
          }
          parent = parent.parentElement;
        }
      }

      // 4) まだ何も取れない場合、name から [] を削ったものを代用
      if (!label && input.name) {
        label = input.name.replace(/\[\]$/, '');
      }

      // 「対象店舗リスト *」→「対象店舗リスト」にする
      label = label.replace(/\s*\*\s*$/, '').trim();

      return label || window.langs('lang.label_1abe2ef1');
    },

    // ===== ファイル型 & 合計サイズチェック =====
    validateFiles(scope) {
      const root = scope || this.getActivePanelEl();
      if (!root) return true;

      const MAX_TOTAL = 300 * 1024 * 1024; // 300MB
      const inputs = root.querySelectorAll('input[type="file"]');
      const errors = [];
      let totalBytes = 0;

      inputs.forEach((input) => {
        // 選択されたファイル
        const files = Array.from(input.files || []);
        if (!files.length) return; // 何も選んでなければスキップ（必須チェックは validateRequired でやる）

        const label = this.resolveFieldLabel(input, root);

        // 許可されている拡張子（meta.accept → Blade 経由で accept 属性に出している想定）
        const acceptAttr = (input.getAttribute('accept') || '').trim(); // 例: ".csv,.xlsx,.xls"
        const allowedExts = acceptAttr
          .split(',')
          .map((s) => s.trim().toLowerCase())
          .filter(Boolean); // [".csv", ".xlsx", ".xls"]

        files.forEach((file) => {
          const size = Number(file.size || 0);
          totalBytes += size;

          // 拡張子（.csv など）を取得
          const dotIdx = file.name.lastIndexOf('.');
          const ext = dotIdx >= 0 ? file.name.slice(dotIdx).toLowerCase() : '';

          // 許可されている場合のみチェック
          if (allowedExts.length && !allowedExts.includes(ext)) {
            errors.push(
              `「${label}」に許可されていないファイル形式が含まれています: ${file.name}（許可: ${allowedExts.join(', ')}）`,
            );
          }
        });
      });

      // 合計サイズチェック
      if (totalBytes > MAX_TOTAL) {
        const mb = (totalBytes / (1024 * 1024)).toFixed(1);
        errors.push(`選択されたファイルの合計サイズが上限（300MB）を超えています（現在: 約 ${mb}MB）。`);
      }

      if (!errors.length) {
        return true;
      }

      // エラーがある場合 → SweetAlert でまとめて表示
      const html =
        '<ul style="text-align:left;margin:0;padding-left:1.1rem">' +
        errors.map((e) => `<li>${this.escapeHtml(e)}</li>`).join('') +
        '</ul>';

      if (window.Swal?.fire) {
        window.Swal.fire({
          icon: 'error',
          title: window.langs('lang.label_f4a0b327'),
          html,
          confirmButtonText: 'はい',
        });
      } else {
        alert(errors.join('\n'));
      }

      return false;
    },

    isFileAccepted(file, rules) {
      if (!rules.length) return true;
      const name = (file.name || '').toLowerCase();
      const type = (file.type || '').toLowerCase();
      const extMatch = name.includes('.') ? '.' + name.split('.').pop() : '';

      return rules.some((ruleRaw) => {
        const rule = ruleRaw.toLowerCase();

        if (rule === '*/*') return true;

        // 例: image/*, application/*
        if (rule.endsWith('/*')) {
          const prefix = rule.replace('/*', '');
          return type.startsWith(prefix + '/');
        }

        // 例: ".csv", ".xlsx"
        if (rule.startsWith('.')) {
          return extMatch === rule;
        }

        // 例: "text/csv", "application/pdf"
        if (rule.includes('/')) {
          return type === rule;
        }

        // よく分からない形式はゆるく許可 or 拒否。ここでは保守的に「一致しない」とする
        return false;
      });
    },

    validateNumbers(scope) {
      const root = scope || this.getActivePanelEl();
      if (!root) return true;

      const numberInputs = root.querySelectorAll('input[type="number"]');
      const errors = [];
      let firstInvalidWrap = null;

      numberInputs.forEach((input) => {
        if (input.disabled || !input.value) return;

        const minAttr = input.getAttribute('min');
        if (minAttr !== null && minAttr !== '') {
          const val = Number(input.value);
          const minVal = Number(minAttr);

          if (val < minVal) {
            const label = this.resolveFieldLabel(input, root);
            errors.push(`「${label}」は${minVal}以上の数値を入力してください。`);
            const fieldWrap = input.closest('div');
            if (!firstInvalidWrap) firstInvalidWrap = fieldWrap || input;
            this.highlightInvalid(fieldWrap || input);
          }
        }
      });

      if (!errors.length) {
        return true;
      }

      if (firstInvalidWrap) {
        this.scrollIntoViewSmooth(firstInvalidWrap);
      }

      const html =
        '<ul style="text-align:left;margin:0;padding-left:1.1rem">' +
        errors.map((e) => `<li>${this.escapeHtml(e)}</li>`).join('') +
        '</ul>';

      if (window.Swal?.fire) {
        window.Swal.fire({
          icon: 'error',
          title: window.langs('lang.label_111e7f8a') || 'Error',
          html,
          confirmButtonText: 'はい',
        });
      } else {
        alert(errors.join('\n'));
      }

      return false;
    },

    /**
     * チェックボックス＋数量のペア（.js-paired-checkbox[data-qty-target]）用バリデーション。
     * チェック済みの場合は、対応する数量が必須。最小値は数量 input の min 属性に従う（未指定時は 1）。
     * 他の種類のフォームでも同じマークアップを使えば同じルールが適用され、min を変えれば 0 以上などに変更可能。
     */
    validateCheckboxQtyPairs(scope) {
      const root = scope || this.getActivePanelEl();
      if (!root) return true;

      const checkboxes = root.querySelectorAll('.js-paired-checkbox[data-qty-target]');
      const errors = [];
      let firstInvalidWrap = null;

      checkboxes.forEach((cb) => {
        if (!cb.checked) return;

        const targetId = cb.getAttribute('data-qty-target');
        if (!targetId) return;

        const qtyEl = root.querySelector('#' + CSS.escape(targetId));
        if (!qtyEl) return;

        const minAttr = qtyEl.getAttribute('min');
        const minVal = minAttr !== null && minAttr !== '' && !Number.isNaN(Number(minAttr)) ? Number(minAttr) : 1;

        const raw = (qtyEl.value ?? '').trim();
        const num = raw === '' ? NaN : Number(raw);
        if (raw === '' || Number.isNaN(num) || num < minVal) {
          const label = this.resolveFieldLabel(cb, root);
          const minText = minVal === 1 ? '1以上' : `${minVal}以上`;
          errors.push(`「${label}」にチェックを入れた場合は数量を${minText}で入力してください。`);
          const fieldWrap = qtyEl.closest('div');
          if (!firstInvalidWrap) firstInvalidWrap = fieldWrap || qtyEl;
          this.highlightInvalid(fieldWrap || qtyEl);
        }
      });

      if (!errors.length) return true;

      if (firstInvalidWrap) {
        this.scrollIntoViewSmooth(firstInvalidWrap);
      }

      const html =
        '<ul style="text-align:left;margin:0;padding-left:1.1rem">' +
        errors.map((e) => `<li>${this.escapeHtml(typeof e === 'string' ? e : String(e))}</li>`).join('') +
        '</ul>';

      if (window.Swal?.fire) {
        window.Swal.fire({
          icon: 'error',
          title: window.langs('lang.label_111e7f8a') || 'Error',
          html,
          confirmButtonText: 'はい',
        });
      } else {
        alert(errors.join('\n'));
      }

      return false;
    },

    // ===== NEW: submit handling (no extra Alpine scopes) =====
    bindSubmitHandler() {
      if (this._submitListenerBound) return;
      this._submitListenerBound = true;

      this._onSubmitClick = async (e) => {
        const btn = e.target.closest('.js-submit-request');
        if (!btn || !this.$root.contains(btn)) return;

        if (btn.dataset.busy === '1') return;
        btn.dataset.busy = '1';
        btn.disabled = true;
        this.isSubmitting = true;
        this.__apiSuccess = false;

        try {
          const scope = btn.closest('form') || this.getActivePanelEl();

          // ① 必須チェック
          if (!this.validateRequired(scope)) {
            return;
          }

          // ② ファイルチェック（型 & 合計サイズ）
          if (!this.validateFiles(scope)) {
            return;
          }

          // ③ 数値チェック（最小値）
          if (this.validateNumbers && !this.validateNumbers(scope)) {
            return;
          }

          // ④ POPサイズ・販促物：チェック済みの場合は数量1以上必須
          if (this.validateCheckboxQtyPairs && !this.validateCheckboxQtyPairs(scope)) {
            return;
          }

          const payload = {
            formId: this.currentId,
            title: this.activeTitle,
            subtitle: this.activeSubtitle,
            data: this.serializeInputs(scope),
          };

          await window.axios.post(`/api/backend/${tenant.tenant_name}/dynamic_form_request`, payload, {
            headers: { 'Content-Type': 'multipart/form-data' },
          });

          this.__apiSuccess = true;
          this.resetActiveFormUI(scope);

          if (window.Swal?.fire) {
            window.Swal.fire(window.langs('lang.label_6b2dfe06'), window.langs('lang.label_7d0b2df0'), 'success');
          }
          window.location.href = window.toUrl;
        } catch (error) {
          this.__apiSuccess = false;
          const data = error?.response?.data;
          const status = error?.response?.status;

          if (window.Swal?.fire) {
            if (status === 422 && data?.formattedErrors && typeof data.formattedErrors === 'object') {
              const errors = data.formattedErrors;
              const messages = Object.values(errors)
                .map((e) => (e && e.message) || '')
                .filter(Boolean);
              const detailHtml = messages.length
                ? messages.map((m) => `<div class="text-left">・${this.escapeHtml(m)}</div>`).join('')
                : this.escapeHtml(data?.message || window.langs('lang.label_21e81b63'));
              window.Swal.fire({
                icon: 'error',
                title: window.Lang?.input_error || window.langs('lang.error_input') || 'バリデーションエラー',
                html: detailHtml,
                confirmButtonText: window.Lang?.ok || 'OK',
              });
            } else {
              const msg = data?.message || window.langs('lang.label_21e81b63');
              window.Swal.fire({
                icon: 'error',
                title: window.langs('lang.error_title'),
                text: msg,
                confirmButtonText: 'はい',
              });
            }
          }
          console.error('Submit error:', error);
        } finally {
          this.isSubmitting = false;
          btn.dataset.busy = '0';
          btn.disabled = false;
        }
      };

      this.$root.addEventListener('click', this._onSubmitClick);
    },

    // optional: call this in a teardown you control (e.g., before re-rendering/remounting)
    unbindSubmitHandler() {
      if (this._submitListenerBound && this._onSubmitClick) {
        this.$root.removeEventListener('click', this._onSubmitClick);
        this._submitListenerBound = false;
      }
    },

    getActivePanelEl() {
      // We gave the wrapper x-ref="panel" in Blade
      return this.$refs?.panel || this.$root;
    },
    // One merged structure: { fields: [...] }
    serializeInputs(container) {
      const root = container || this.$root;
      const els = root.querySelectorAll('input, select, textarea');

      const getLabelFor = (el) => {
        let label = '';
        if (el.id) {
          const lab = root.querySelector(`label[for="${CSS.escape(el.id)}"]`);
          if (lab) label = lab.textContent.trim();
        }
        if (!label) {
          const wrap = el.closest('label');
          if (wrap) label = wrap.textContent.trim();
        }
        if (!label && el.getAttribute('aria-label')) label = el.getAttribute('aria-label').trim();
        if (!label && el.placeholder) label = el.placeholder.trim();
        return label.replace(/\s*\*\s*$/, '');
      };

      const getGroupLegend = (el) => {
        const fs = el.closest('fieldset, [role="group"], [data-group], [data-fieldset]');
        if (!fs) return '';
        const legendEl = fs.querySelector('legend, [data-legend], [aria-label]');
        if (!legendEl) return '';
        return (
          legendEl.getAttribute('data-legend') ||
          legendEl.getAttribute('aria-label') ||
          legendEl.textContent ||
          ''
        ).trim();
      };

      const inferType = (el) => {
        const explicit = el.dataset?.fieldType?.toLowerCase();
        if (explicit) return explicit;
        const tag = el.tagName.toLowerCase();
        const t = (el.type || '').toLowerCase();
        if (tag === 'textarea') return 'textarea';
        if (tag === 'select') return 'select';
        if (t === 'checkbox') return 'checkbox';
        if (t === 'radio') return 'radio';
        if (t === 'file') return 'file';
        if (['date', 'email', 'tel', 'url', 'number', 'text'].includes(t)) return t;
        return 'text';
      };

      // --- merged structure ---
      const byName = Object.create(null);
      const ensure = (name, base) => {
        if (!byName[name]) {
          byName[name] = {
            name,
            type: base.type,
            group: base.group || '',
            label: base.fieldLabel || '',
            value: null,
            valueLabel: null,
            items: [],
            files: [],
          };
        }
        return byName[name];
      };

      els.forEach((el) => {
        if (!el.name) return;
        if (el.disabled) return;

        const type = inferType(el);
        const optLabel = getLabelFor(el);
        const getFieldLabelFor = (elem) => {
          const wrap = elem.closest('[data-field-label]');
          if (wrap)
            return wrap
              .getAttribute('data-field-label')
              .trim()
              .replace(/\s*\*\s*$/, '');
          return optLabel;
        };
        const fieldLabel = getFieldLabelFor(el);
        const group = getGroupLegend(el);
        const tag = el.tagName.toLowerCase();

        // ===== FILE =====
        if (type === 'file') {
          const files = Array.from(el.files || []);
          if (!files.length) return;

          const metas = files.map((f) => ({
            name: f.name,
            size: f.size,
            type: f.type,
            lastModified: f.lastModified,
          }));

          const entry = ensure(el.name, { type, group, fieldLabel });
          entry.label ||= fieldLabel;
          entry.files = entry.files.concat(files);
          entry.items = metas.map((m) => ({
            label: fieldLabel,
            value: m.name,
            valueLabel: m.name,
          }));
          entry.value = metas;
          entry.valueLabel = metas.map((m) => m.name);
          return;
        }

        // ===== CHECKBOX =====
        if (type === 'checkbox') {
          if (!el.checked) return;
          const entry = ensure(el.name, { type, group, fieldLabel });
          entry.label ||= fieldLabel;
          entry.items.push({ label: fieldLabel, value: el.value || 'on', valueLabel: optLabel });
          if (!Array.isArray(entry.value)) entry.value = [];
          if (!Array.isArray(entry.valueLabel)) entry.valueLabel = [];
          entry.value.push(el.value || 'on');
          entry.valueLabel.push(optLabel);
          return;
        }

        // ===== RADIO =====
        if (type === 'radio') {
          if (!el.checked) return;
          const entry = ensure(el.name, { type, group, fieldLabel });
          entry.label ||= fieldLabel;
          entry.items = [{ label: fieldLabel, value: el.value, valueLabel: optLabel }];
          entry.value = el.value;
          entry.valueLabel = optLabel;
          return;
        }

        // ===== SELECT =====
        if (tag === 'select') {
          const entry = ensure(el.name, { type, group, fieldLabel });
          entry.label ||= fieldLabel;

          if (el.multiple) {
            const selected = Array.from(el.selectedOptions || []);
            const values = selected.map((o) => o.value);
            const labels = selected.map((o) => (o.textContent || '').trim());
            entry.items = selected.map((o) => ({
              label: fieldLabel,
              value: o.value,
              valueLabel: (o.textContent || '').trim(),
            }));
            entry.value = values;
            entry.valueLabel = labels;
          } else {
            const opt = el.selectedOptions?.[0];
            entry.items = opt
              ? [{ label: fieldLabel, value: el.value ?? '', valueLabel: (opt.textContent || '').trim() }]
              : [];
            entry.value = el.value ?? '';
            entry.valueLabel = opt ? (opt.textContent || '').trim() : null;
          }
          return;
        }

        // ===== TEXTAREA / INPUT (text, number, date, etc.) =====
        const entry = ensure(el.name, { type, group, fieldLabel });
        entry.label ||= fieldLabel;
        entry.items = [{ label: fieldLabel, value: el.value ?? '', valueLabel: null }];
        entry.value = el.value ?? '';
        entry.valueLabel = null;
      });

      // Stable order by DOM
      const fields = [];
      const seen = new Set();
      els.forEach((el) => {
        if (!el.name || seen.has(el.name)) return;
        seen.add(el.name);
        fields.push(byName[el.name]);
      });

      return { fields };
    },
    // ✨ NEW: build FormData (supports arrays and multiple files)
    buildFormData(serialized, container) {
      const fd = new FormData();
      const root = container || this.getActivePanelEl();

      for (const field of serialized.fields) {
        const name = field.name;
        const el = root.querySelector(`[name="${CSS.escape(name)}"]`);
        const isMultipleFiles = el?.multiple && field.type === 'file';
        const isArray = Array.isArray(field.value);

        if (field.type === 'file') {
          const files = field.files || [];
          if (!files.length) continue;
          if (isMultipleFiles) {
            for (const f of files) fd.append(`${name}[]`, f, f.name);
          } else {
            fd.append(name, files[0], files[0].name);
          }
          continue;
        }

        if (isArray) {
          for (const v of field.value) fd.append(`${name}[]`, v ?? '');
        } else {
          fd.append(name, field.value ?? '');
        }
      }

      return fd;
    },

    // ====== FILE PREVIEW / DRAG & DROP ======
    // Add inside your return { ... } object

    openHiddenFileInput(input) {
      if (!input || input.disabled) return;

      // 1) Prefer native showPicker when available (Chromium, new Safari)
      if (typeof input.showPicker === 'function') {
        try {
          input.showPicker();
          return;
        } catch (_) {
          // fallthrough
        }
      }

      // 2) Programmatic click requires the element to be visible & in DOM
      const cs = getComputedStyle(input);
      const isInvisible = cs.display === 'none' || cs.visibility === 'hidden' || input.offsetParent === null;

      let restore = null;
      if (isInvisible) {
        const prev = {
          position: input.style.position,
          left: input.style.left,
          top: input.style.top,
          width: input.style.width,
          height: input.style.height,
          opacity: input.style.opacity,
          pointerEvents: input.style.pointerEvents,
          zIndex: input.style.zIndex,
          display: input.style.display,
          visibility: input.style.visibility,
        };
        restore = () => {
          Object.assign(input.style, prev);
        };
        // make it visually hidden but *not* display:none
        Object.assign(input.style, {
          position: 'fixed',
          left: '-9999px',
          top: '0',
          width: '1px',
          height: '1px',
          opacity: '0',
          pointerEvents: 'auto',
          zIndex: '2147483647',
          display: 'block',
          visibility: 'visible',
        });

        // restore after the picker finishes
        const onDone = () => {
          restore && restore();
          input.removeEventListener('change', onDone);
          input.removeEventListener('click', onDone);
        };
        input.addEventListener('change', onDone, { once: true });
        input.addEventListener('click', onDone, { once: true });
      }

      // 3) Focus then click to help iOS/Safari
      try {
        input.focus({ preventScroll: true });
      } catch (_) {}
      input.click();
    },

    bindFilePreview(scope) {
      const root = scope || this.getActivePanelEl();
      if (!root) return;

      // A) Delegated CLICK for any .js-dropzone[data-input]
      //    This survives DOM re-renders and avoids rebinding per-zone.
      const onZoneClick = (e) => {
        const zone = e.target.closest('.js-dropzone[data-input]');
        if (!zone || !root.contains(zone)) return;

        const key = zone.getAttribute('data-input'); // e.g. "store_list"
        // find the matching <input type="file"> (support name, name[], and prefixed/indexed)
        let input =
          root.querySelector(`input[type="file"][name="${CSS.escape(key)}"]`) ||
          root.querySelector(`input[type="file"][name="${CSS.escape(key)}[]"]`) ||
          root.querySelector(`input[type="file"][name^="${CSS.escape(key)}"]`);

        if (!input) {
          console.warn('[dropzone] file input not found for', key);
          return;
        }
        this.openHiddenFileInput(input);
      };

      // B) Drag & drop visuals + file assignment (as you had)
      const onOver = (e) => {
        const zone = e.target.closest('.js-dropzone[data-input]');
        if (!zone || !root.contains(zone)) return;
        e.preventDefault();
        zone.classList.add('ring-2', 'ring-emerald-500');
      };
      const onLeave = (e) => {
        const zone = e.target.closest('.js-dropzone[data-input]');
        if (!zone || !root.contains(zone)) return;
        e.preventDefault();
        zone.classList.remove('ring-2', 'ring-emerald-500');
      };
      const onDrop = (e) => {
        const zone = e.target.closest('.js-dropzone[data-input]');
        if (!zone || !root.contains(zone)) return;
        e.preventDefault();
        zone.classList.remove('ring-2', 'ring-emerald-500');

        const key = zone.getAttribute('data-input');
        let input =
          root.querySelector(`input[type="file"][name="${CSS.escape(key)}"]`) ||
          root.querySelector(`input[type="file"][name="${CSS.escape(key)}[]"]`) ||
          root.querySelector(`input[type="file"][name^="${CSS.escape(key)}"]`);
        if (!input) return;

        const dt = new DataTransfer();
        const incoming = Array.from(e.dataTransfer?.files || []);
        const filesToSet = input.multiple ? incoming : incoming.slice(0, 1);
        filesToSet.forEach((f) => dt.items.add(f));
        input.files = dt.files;
        this.updatePreviewForInput(input);
      };

      // attach delegated listeners once per panel root
      // store them on root so you can unbind if needed
      root.__dzHandlers?.forEach?.(([evt, fn]) => root.removeEventListener(evt, fn));
      root.__dzHandlers = [
        ['click', onZoneClick],
        ['dragover', onOver],
        ['dragenter', onOver],
        ['dragleave', onLeave],
        ['drop', onDrop],
      ];
      root.__dzHandlers.forEach(([evt, fn]) => root.addEventListener(evt, fn, false));

      // Also keep your change-handler for real inputs (previews)
      root.querySelectorAll('input[type="file"]').forEach((input) => {
        input.addEventListener('change', () => this.updatePreviewForInput(input));
        if (input.files?.length) this.updatePreviewForInput(input);
      });
    },

    updatePreviewForInput(input) {
      const root = this.getActivePanelEl();
      const name = input.name;
      const preview = root.querySelector(`.js-file-preview[data-input="${CSS.escape(name)}"]`);
      if (!preview) return;

      const files = Array.from(input.files || []);
      preview.innerHTML = '';

      if (!files.length) {
        preview.insertAdjacentHTML(
          'beforeend',
          `<p class="text-xs text-gray-500">選択されたファイルはありません。</p>`,
        );
        return;
      }

      files.forEach((file, idx) => {
        const isImg = this.isImageFile(file);
        const url = isImg ? URL.createObjectURL(file) : '';
        const size = this.formatBytes(file.size);

        const row = document.createElement('div');
        row.className = 'flex items-center gap-3 rounded-md border p-2 mb-2 bg-white';

        const thumb = document.createElement(isImg ? 'img' : 'div');
        if (isImg) {
          thumb.src = url;
          thumb.alt = file.name;
          thumb.className = 'h-12 w-12 object-cover rounded border';
          thumb.onload = () => URL.revokeObjectURL(url);
        } else {
          thumb.className = 'h-12 w-12 flex items-center justify-center rounded border';
          thumb.innerHTML = `<span class="text-xs">FILE</span>`;
        }

        const meta = document.createElement('div');
        meta.className = 'flex-1 min-w-0';
        meta.innerHTML = `
          <div class="truncate text-sm font-medium text-gray-900" title="${this.escapeHtml(file.name)}">${this.escapeHtml(file.name)}</div>
          <div class="text-xs text-gray-500">${this.escapeHtml(file.type || 'unknown')} • ${size}</div>
        `;

        const removeBtn = document.createElement('button');
        removeBtn.type = 'button';
        removeBtn.className = 'shrink-0 text-xs px-2 py-1 rounded border hover:bg-gray-50';
        removeBtn.textContent = window.langs('lang.delete');
        removeBtn.addEventListener('click', () => this.removeFileAt(input, idx));

        row.appendChild(thumb);
        row.appendChild(meta);
        row.appendChild(removeBtn);
        preview.appendChild(row);
      });
    },

    removeFileAt(input, index) {
      const files = Array.from(input.files || []);
      if (!files.length) return;
      const dt = new DataTransfer();
      files.forEach((f, i) => {
        if (i !== index) dt.items.add(f);
      });
      input.files = dt.files;
      this.updatePreviewForInput(input);
    },

    isImageFile(file) {
      return (file?.type || '').startsWith('image/') || /\.(png|jpe?g|gif|webp|bmp|svg)$/i.test(file?.name || '');
    },

    formatBytes(bytes) {
      const thresh = 1024;
      if (Math.abs(bytes) < thresh) return bytes + ' B';
      const units = ['KB', 'MB', 'GB', 'TB'];
      let u = -1;
      do {
        bytes /= thresh;
        ++u;
      } while (Math.abs(bytes) >= thresh && u < units.length - 1);
      return bytes.toFixed(1) + ' ' + units[u];
    },
    // helpers (inside the return { ... } of dynamic_form_tabs)
    validateRequired(scope) {
      const root = scope || this.getActivePanelEl();
      const errorItems = [];

      // find labels that show the red star
      const starSpans = root.querySelectorAll('label .text-red-600');
      const seenLabels = new Set(); // avoid duplicates if any

      starSpans.forEach((star) => {
        const label = star.closest('label');
        if (!label || seenLabels.has(label)) return;
        seenLabels.add(label);

        const fieldWrap = label.closest('div'); // your label + controls share the same wrapper div
        if (!fieldWrap) return;

        // all editable elements in this wrapper
        const controls = Array.from(fieldWrap.querySelectorAll('input, select, textarea')).filter(
          (el) => !el.disabled && el.type !== 'hidden',
        );

        if (!controls.length) return;

        // validation per type/group
        const byName = new Map();
        for (const el of controls) {
          const name = el.name || el.id || '(no-name)';
          if (!byName.has(name)) byName.set(name, []);
          byName.get(name).push(el);
        }

        let thisFieldValid = false;
        let focusEl = controls[0];

        for (const [, groupEls] of byName) {
          // infer group type: radio/checkbox/file/select/misc
          const types = new Set(
            groupEls.map((e) => (e.tagName === 'SELECT' ? 'select' : (e.type || '').toLowerCase())),
          );
          const isRadio = types.has('radio');
          const isCheckbox = types.has('checkbox') && !isRadio;
          const isFile = types.has('file');
          const isSelect = types.has('select');

          if (isRadio) {
            if (groupEls.some((e) => e.checked)) {
              thisFieldValid = true;
              break;
            }
            focusEl = groupEls[0];
          } else if (isCheckbox) {
            if (groupEls.some((e) => e.checked)) {
              thisFieldValid = true;
              break;
            }
            focusEl = groupEls[0];
          } else if (isFile) {
            // any of the file inputs must have at least one file
            if (groupEls.some((e) => e.files && e.files.length > 0)) {
              thisFieldValid = true;
              break;
            }
            focusEl = groupEls[0];
          } else if (isSelect) {
            // single/multi select
            const sel = groupEls[0];
            if (sel.multiple) {
              const hasVal = Array.from(sel.selectedOptions || []).length > 0;
              if (hasVal) {
                thisFieldValid = true;
                break;
              }
              focusEl = sel;
            } else {
              const val = (sel.value ?? '').trim();
              if (val !== '') {
                thisFieldValid = true;
                break;
              }
              focusEl = sel;
            }
          } else {
            // text/textarea/number/date/url/email/tel etc.
            if (groupEls.some((e) => (e.value ?? '').trim() !== '')) {
              thisFieldValid = true;
              break;
            }
            focusEl = groupEls[0];
          }
        }

        if (!thisFieldValid) {
          const labelText = label.textContent.replace(/\*\s*$/, '').trim();
          errorItems.push({ label, fieldWrap, focusEl, labelText });
        }
      });

      if (errorItems.length) {
        const first = errorItems[0];
        this.highlightInvalid(first.fieldWrap);
        this.scrollIntoViewSmooth(first.fieldWrap);

        const listHtml = `
    <ul style="text-align:left;margin:0;padding-left:1.1rem">
      ${errorItems
        .slice(0, 6)
        .map((e) => `<li>${this.escapeHtml(e.labelText || window.langs('lang.label_26c884fa'))}</li>`)
        .join('')}
      ${errorItems.length > 6 ? `<li>…他 ${errorItems.length - 6} 件の必須項目があります</li>` : ''}
    </ul>
  `;

        if (window.Swal?.fire) {
          window.Swal.fire({
            icon: 'error',
            title: window.langs('lang.label_111e7f8a'),
            html: listHtml,
            confirmButtonText: 'はい',
          });
        } else {
          alert(
            window.langs('lang.label_c0daa401') +
              errorItems.map((e) => e.labelText || window.langs('lang.label_26c884fa')).join('\n- '),
          );
        }
        return false;
      }

      return true;
    },

    highlightInvalid(el) {
      if (!el) return;
      el.classList.add('ring-2', 'ring-red-500', 'ring-offset-2');
      setTimeout(() => {
        el.classList.remove('ring-2', 'ring-red-500', 'ring-offset-2');
      }, 1600);
    },

    scrollIntoViewSmooth(el) {
      try {
        el.scrollIntoView({ behavior: 'smooth', block: 'center' });
      } catch (_) {
        el.scrollIntoView();
      }
    },

    escapeHtml(s) {
      return String(s || '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#39;');
    },
    // ===== POP サイズ用：チェックボックスと「枚数」input の連動 =====
    syncCheckboxQtyPair(cb, root) {
      if (!cb) return;
      const scope = root || this.getActivePanelEl();
      const targetId = cb.getAttribute('data-qty-target');
      if (!targetId) return;

      const qty = scope.querySelector('#' + CSS.escape(targetId));
      if (!qty) return;

      const checked = cb.checked;
      qty.disabled = !checked;
      if (!checked) {
        qty.value = '';
      }
    },
    bindCheckboxQtyPairs(scope) {
      const root = scope || this.getActivePanelEl();
      if (!root) return;

      const checkboxes = root.querySelectorAll('.js-paired-checkbox[data-qty-target]');
      checkboxes.forEach((cb) => {
        // 初期状態を同期
        this.syncCheckboxQtyPair(cb, root);

        // change イベントで連動
        cb.removeEventListener('change', cb.__qtyHandler || (() => {}));
        cb.__qtyHandler = () => this.syncCheckboxQtyPair(cb, root);
        cb.addEventListener('change', cb.__qtyHandler);
      });
    },

    // ===== END submit handling =====
  };
}
