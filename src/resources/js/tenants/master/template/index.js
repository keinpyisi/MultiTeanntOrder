export default function master_templates() {
  return {
    // Loading / modal props
    activeModal: 'global_loading',
    loadingMessage: '',
    showProgress: false,
    loadingProgress: 0,

    // Template / editor fields
    listLayoutContent: '<!-- Write your HTML here -->\n',
    gridLayoutContent: '<!-- Write your HTML here -->\n',
    detailLayoutContent: '<!-- Write your HTML here -->\n',
    CartDetailLayoutContent: '<!-- Write your HTML here -->\n',
    InvoiceLayoutContent: '<!-- Write your HTML here -->\n',
    CartModalLayout: '<!-- Write your HTML here -->\n',

    // Errors
    name: '',
    nameError: '',
    listLayoutError: '',
    gridLayoutError: '',
    detailLayoutError: '',
    CartDetailLayoutError: '',
    invoiceLayoutError: '',
    CartModalLayoutError: '',
    _applying: false,

    formErrors: {
      supplier_name: null,
      note: null,
    },

    // Data list
    templates: [],
    loading: false,

    // Labels
    buttonLabel: window.langs('lang.label_4853ec22'),
    titleLabel: window.langs('lang.label_a632ab19'),

    // Filtering / paging
    q: '',
    sort: 'name',
    dir: 'asc',
    page: 1,
    pageSize: 25,

    // Derived getters
    get source() {
      return Array.isArray(this.templates) ? this.templates : [];
    },
    get filtered() {
      const term = this.q.toLowerCase().trim();
      let out = this.source;
      if (term) {
        out = out.filter((r) => (r?.name ?? '').toLowerCase().includes(term));
      }
      out = [...out].sort((a, b) => {
        const A = (a?.[this.sort] ?? '').toString().toLowerCase();
        const B = (b?.[this.sort] ?? '').toString().toLowerCase();
        return (A > B ? 1 : A < B ? -1 : 0) * (this.dir === 'asc' ? 1 : -1);
      });
      return out;
    },
    get total() {
      return this.filtered.length;
    },
    get pages() {
      return Math.max(1, Math.ceil(this.total / this.pageSize));
    },
    get start() {
      return (this.page - 1) * this.pageSize;
    },
    get end() {
      return Math.min(this.start + this.pageSize, this.total);
    },
    get paged() {
      return this.filtered.slice(this.start, this.end);
    },
    resetPage() {
      this.page = 1;
    },

    // Editor state
    currentEditor: 'list',
    editorContent: '',
    editorError: '',
    editorView: null,

    // Helper mappings
    getContentKey(editor) {
      switch (editor) {
        case 'list':
          return 'listLayoutContent';
        case 'grid':
          return 'gridLayoutContent';
        case 'detail':
          return 'detailLayoutContent';
        case 'cart_detail':
          return 'CartDetailLayoutContent';
        case 'invoice':
          return 'InvoiceLayoutContent';
        case 'cart_modal':
          return 'CartModalLayout';
        default:
          return 'listLayoutContent';
      }
    },
    getErrorKey(editor) {
      switch (editor) {
        case 'list':
          return 'listLayoutError';
        case 'grid':
          return 'gridLayoutError';
        case 'detail':
          return 'detailLayoutError';
        case 'cart_detail':
          return 'CartDetailLayoutError';
        case 'invoice':
          return 'invoiceLayoutError';
        case 'cart_modal':
          return 'CartModalLayoutError';
        default:
          return 'listLayoutError';
      }
    },

    async init() {
      this._resetDraftsOnFreshOpen();
      // Begin loading overlay
      this.activeModal = 'global_loading';
      this.showProgress = true;
      this.loadingMessage = window.langs('lang.label_cb12e057');
      this.loadingProgress = 0;

      // watchers
      this.$watch('q', () => this.resetPage());
      this.$watch('templates', () => this.resetPage());

      // Load template or list
      this.name = this.getTemplateNameFromUrl();
      if (this.name && this.name !== 'create') {
        try {
          const url = `/api/backend/${tenant.tenant_name}/tenants/${tenant.tenant_name}/template/show/${encodeURIComponent(this.name)}?name=${encodeURIComponent(this.name)}`;
          const resp = await window.axios.get(url);
          const data = resp?.data?.data ?? {};

          // Set content
          this.listLayoutContent = data.default_list ?? '';
          this.gridLayoutContent = data.default_grid ?? '';
          this.detailLayoutContent = data.default_detail ?? '';
          this.CartDetailLayoutContent = data.default_detail_cart ?? '';
          this.InvoiceLayoutContent = data.default_invoice_layout ?? '';
          this.CartModalLayout = data.default_cart_modal_layout ?? '';

          this.buttonLabel = window.langs('lang.label_50b3cd4e');
          this.titleLabel = window.langs('lang.label_a1a82915');
        } catch (err) {
          console.error('Error loading template:', err);
        }
      } else {
        await this.loadTemplates();
        this.buttonLabel = window.langs('lang.label_ee6fd91b');
        this.titleLabel = window.langs('lang.label_a632ab19');
      }
      // After your fetch (both in edit and create paths), *before* initEditor()
      [
        'listLayoutContent',
        'gridLayoutContent',
        'detailLayoutContent',
        'CartDetailLayoutContent',
        'InvoiceLayoutContent',
        'CartModalLayout',
      ].forEach((field) => {
        const draft = this.loadDraft(field);
        if (draft !== null && draft.trim().length > 0) {
          this[field] = draft; // use draft only when it has content
        }
      });

      this._onBeforeUnload = () => {
        if (this.editorView) {
          const currentKey = this.getContentKey(this.currentEditor);
          this[currentKey] = this.editorView.state.doc.toString();
          this.saveDraft(currentKey, this[currentKey]);
        }
      };
      window.addEventListener('beforeunload', this._onBeforeUnload);
      await this.$nextTick(); // allow next tick
      // Initialize editor
      this.initEditor();
      this.applyCurrentToEditor();

      // Hide loading overlay
      this.activeModal = null;
      this.showProgress = false;
      this.loadingProgress = 0;
    },
    setEditor(next) {
      if (!next || next === this.currentEditor) return;

      if (this.editorView) {
        const prevKey = this.getContentKey(this.currentEditor);
        this[prevKey] = this.editorView.state.doc.toString();
      }
      this.currentEditor = next;

      // wait for Alpine DOM patch, then set state safely
      queueMicrotask(() => this.applyCurrentToEditor());
    },
    initEditor() {
      const el = this.$refs.editor;
      if (!el || !document.body.contains(el)) return;

      // reset
      if (this.editorView) {
        try {
          this.editorView.destroy();
        } catch (_) {}
      }
      el.textContent = '';
      this._langExt = window.codemirror_php({ base: window.codemirror_html() });

      this.editorView = new window.EditorView({
        state: window.EditorState.create({
          doc: '',
          extensions: [
            window.languageConf.of(window.codemirror_html()),
            window.autoLanguage,
            window.basicSetup,
            window.cobalt2,
          ],
        }),
        parent: el,
      });
    },
    applyCurrentToEditor() {
      if (!this.editorView) return;

      const content = this[this.getContentKey(this.currentEditor)] ?? '';
      this._langExt = window.codemirror_php({ base: window.codemirror_html() });
      const newState = window.EditorState.create({
        doc: content,
        extensions: [
          window.languageConf.of(window.codemirror_html()),
          window.autoLanguage,
          window.basicSetup,
          window.cobalt2,
        ],
      });

      this._applying = true;
      this.editorView.setState(newState);
      this._applying = false;

      this.editorContent = content;
      this.editorError = this[this.getErrorKey(this.currentEditor)] || '';
    },

    validateCurrent() {
      const v = this.editorContent;
      this.editorError = '';
      if (v.length > 500000) {
        this.editorError = window.langs('lang.label_f93e3f8f');
      }
      const key = this.getContentKey(this.currentEditor);
      const errKey = this.getErrorKey(this.currentEditor);
      this[key] = v;
      this[errKey] = this.editorError;
    },

    validateManual(errorKey, content) {
      const parser = new DOMParser();
      const doc = parser.parseFromString(content, 'text/html');
      const errNode = doc.querySelector('parsererror');
      this[errorKey] = errNode ? window.langs('lang.label_506ad0ab') + errNode.textContent : '';
    },

    async loadTemplates() {
      try {
        const resp = await window.axios.get(
          `/api/backend/${tenant.tenant_name}/tenants/${tenant.tenant_name}/templates`,
        );
        const listRaw = resp?.data?.data?.list ?? {};
        this.templates = Array.isArray(listRaw)
          ? listRaw
          : Object.entries(listRaw).map(([nm, v]) => ({ name: nm, ...(v || {}) }));

        this.listLayoutContent = resp?.data?.data?.default_list ?? '';
        this.gridLayoutContent = resp?.data?.data?.default_grid ?? '';
        this.detailLayoutContent = resp?.data?.data?.default_detail ?? '';
        this.CartDetailLayoutContent = resp?.data?.data?.default_detail_cart ?? '';
        this.InvoiceLayoutContent = resp?.data?.data?.default_invoice_layout ?? '';
        this.CartModalLayout = resp?.data?.data?.default_cart_modal_layout ?? '';
      } catch (err) {
        console.error('Error loading templates:', err);
      }
    },

    async submitManualTemplates() {
      if (this.editorView) {
        const key = this.getContentKey(this.currentEditor);
        this[key] = this.editorView.state.doc.toString();
      }
      if (!this.name.trim()) {
        this.nameError = window.langs('lang.label_63673aa7');
        return;
      } else {
        this.nameError = '';
      }

      this.validateManual('listLayoutError', this.listLayoutContent);
      this.validateManual('gridLayoutError', this.gridLayoutContent);
      this.validateManual('detailLayoutError', this.detailLayoutContent);
      this.validateManual('CartDetailLayoutError', this.CartDetailLayoutContent);
      this.validateManual('invoiceLayoutError', this.InvoiceLayoutContent);
      this.validateManual('CartModalLayoutError', this.CartModalLayout);

      if (
        this.listLayoutError ||
        this.gridLayoutError ||
        this.detailLayoutError ||
        this.CartDetailLayoutError ||
        this.invoiceLayoutError ||
        this.CartModalLayoutError
      ) {
        await window.Swal.fire(window.langs('lang.label_2537f168'), window.langs('lang.label_776d3c00'), 'warning');
        return;
      }

      const payload = {
        name: this.name,
        list_layout: this.listLayoutContent,
        grid_layout: this.gridLayoutContent,
        detail_layout: this.detailLayoutContent,
        cart_detail_layout: this.CartDetailLayoutContent,
        invoice_layout: this.InvoiceLayoutContent,
        cart_modal_layout: this.CartModalLayout,
      };

      try {
        await window.axios.post(`/api/backend/${tenant.tenant_name}/tenants/${tenant.tenant_name}/template`, payload);
        await window.Swal.fire(window.langs('lang.label_0efa980a'), window.langs('lang.label_4e232f64'), 'success');
        this.clearDraftAll();
        window.location.href = `${window.location.origin}/backend/${tenant.tenant_name}/master/template`;
      } catch (err) {
        console.error('Submit error:', err);
        if (err.response && err.response.status === 422) {
          const errors = err.response.data.formattedErrors || {};
          for (const k in errors) {
            if (Object.prototype.hasOwnProperty.call(this.formErrors, k)) {
              this.formErrors[k] = errors[k].message;
            }
          }
          await window.Swal.fire({
            icon: 'error',
            title: window.Lang.error_title,
            html: Object.values(errors)
              .map((e) => e.message)
              .join('<br>'),
            confirmButtonText: window.Lang.ok,
          });
        } else {
          await window.Swal.fire({
            icon: 'error',
            title: window.Lang.error_title,
            text: err.response?.data?.message || window.Lang.unexpected_error,
            confirmButtonText: window.Lang.ok,
          });
        }
      }
    },
    editTemplate(name) {
      // Navigate to edit page; let controller/view handle data fetching
      window.location.href = `${window.location.origin}/backend/${tenant.tenant_name}/master/template/${encodeURIComponent(name)}/edit`;
    },

    getTemplateNameFromUrl() {
      // 1) Prefer explicit query param if present
      try {
        const url = new URL(window.location.href);
        const q = url.searchParams.get('name');
        if (q) return decodeURIComponent(q);
      } catch (_) {
        /* ignore */
      }

      // 2) Parse path segments robustly
      const parts = window.location.pathname
        .replace(/\/+$/, '') // strip trailing slash
        .split('/')
        .filter(Boolean);

      // We expect something like:
      // /backend/{tenant}/master/template/{name?}/{action?}
      // Find the "template" segment and take the next one as the name (if any)
      const tIdx = parts.findIndex((s) => s.toLowerCase() === 'template');
      let name = '';
      if (tIdx !== -1 && parts[tIdx + 1]) {
        name = parts[tIdx + 1];
      } else {
        // legacy fallback if structure differs; matches your old seg[4]
        name = parts[4] || '';
      }

      // 3) Normalize “create/new” to empty (no existing template to fetch)
      const lower = (name || '').toLowerCase();
      if (lower === 'create' || lower === 'new') return '';

      return decodeURIComponent(name || '');
    },
    copyToClipboard(text) {
      if (navigator.clipboard?.writeText) {
        navigator.clipboard.writeText(text).catch(() => this._fallbackCopy(text));
      } else {
        this._fallbackCopy(text);
      }
    },
    _fallbackCopy(text) {
      const el = document.createElement('textarea');
      el.value = text;
      document.body.appendChild(el);
      el.select();
      try {
        document.execCommand('copy');
      } catch (_) {}
      document.body.removeChild(el);
    },
    _debounce(fn, wait = 400) {
      let t;
      return (...args) => {
        clearTimeout(t);
        t = setTimeout(() => fn.apply(this, args), wait);
      };
    },
    _saveKey(field) {
      const n = this.name || '_creating_';
      return `templates:${tenant?.tenant_name || 'tenant'}:${n}:${field}`;
    },
    // replace your loadDraft/saveDraft helpers
    _loadKey(field) {
      const n = this.name || '_creating_';
      return `templates:${tenant?.tenant_name || 'tenant'}:${n}:${field}`;
    },
    saveDraft(field, value) {
      try {
        const key = this._loadKey(field);
        const v = (value ?? '').toString();
        if (v.trim().length === 0) {
          // empty text is not a valid draft → delete so API values show
          localStorage.removeItem(key);
        } else {
          localStorage.setItem(key, v);
        }
      } catch (_) {}
    },
    _safeSetState(newState) {
      if (!this.editorView) return;
      // cancel any in-flight frame
      if (this._raf) cancelAnimationFrame(this._raf);

      this._raf = requestAnimationFrame(() => {
        this._raf = 0;
        // still mounted & attached?
        if (!this.editorView) return;
        const attached = this.editorView.dom && document.body.contains(this.editorView.dom);
        if (!attached) return;

        this._applying = true;
        try {
          this.editorView.setState(newState);
        } finally {
          this._applying = false;
        }
      });
    },
    loadDraft(field) {
      try {
        const key = this._loadKey(field);
        const v = localStorage.getItem(key);
        return v; // returns string or null
      } catch (_) {
        return null;
      }
    },

    clearDraftAll() {
      const prefix = `templates:${tenant?.tenant_name || 'tenant'}:${this.name || '_creating_'}:`;
      try {
        Object.keys(localStorage).forEach((k) => {
          if (k.startsWith(prefix)) localStorage.removeItem(k);
        });
      } catch (_) {}
    },

    destroy() {
      if (this._raf) cancelAnimationFrame(this._raf);
      if (this._onBeforeUnload) window.removeEventListener('beforeunload', this._onBeforeUnload);
      if (this.editorView) this.editorView.destroy();
      this.editorView = null;
    },
    _isFreshOpen() {
      try {
        // Modern: PerformanceNavigationTiming
        const nav = performance.getEntriesByType('navigation')[0];
        if (nav && nav.type) {
          // 'navigate' | 'reload' | 'back_forward' | 'prerender'
          return nav.type === 'navigate';
        }
      } catch (_) {}

      // Fallback: deprecated performance.navigation
      if (performance && performance.navigation) {
        // 0 = TYPE_NAVIGATE, 1 = RELOAD, 2 = BACK_FORWARD, 255 = RESERVED
        return performance.navigation.type === 0;
      }

      // Extra guard using sessionStorage (first page in this tab/session)
      const k = 'templates:session:cold-open';
      if (!sessionStorage.getItem(k)) {
        sessionStorage.setItem(k, '1');
        return true;
      }
      return false;
    },

    /** Remove ALL draft keys for the current tenant, across all template names. */
    _clearAllDraftsForTenant() {
      const prefix = `templates:${tenant?.tenant_name || 'tenant'}:`;
      try {
        // Collect first to avoid mutating during iteration
        const toDelete = [];
        for (let i = 0; i < localStorage.length; i++) {
          const key = localStorage.key(i);
          if (key && key.startsWith(prefix)) toDelete.push(key);
        }
        toDelete.forEach((k) => localStorage.removeItem(k));
      } catch (_) {}
    },

    /** Clear tenant drafts only on fresh open. Safe to call multiple times. */
    _resetDraftsOnFreshOpen() {
      // Avoid clearing twice in the same tab session
      const guardKey = `templates:${tenant?.tenant_name || 'tenant'}:cleared-on-fresh`;
      if (this._isFreshOpen() && !sessionStorage.getItem(guardKey)) {
        this._clearAllDraftsForTenant();
        sessionStorage.setItem(guardKey, '1');
      }
    },
  };
}
