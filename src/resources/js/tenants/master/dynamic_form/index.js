import '../../bootstrap';

export function init() {}

function uid() {
  return Math.random().toString(36).slice(2);
}

export default function forms_index() {
  return {
    activeModal: 'global_loading',
    isSubmitting: false,

    // state
    loading: false,
    forms: [],
    searchKeyword: '',
    current_page: 1,
    last_page_paginate: 1,
    per_page: 0,
    totalCount: 0,
    loadingProgress: 0,

    categoryOptions: window.categories || [],
    deptOptions: window.depts || [],

    // modal/form
    isFormModalOpen: false,
    isSupplierSelect: false,
    editingId: null,
    errors: {},
    builderMode: 'builder', // 'builder' | 'preview' — switch in create modal
    previewLayout: 'columns', // 'columns' | 'full' — preview as left/right/bottom or single full-width flow
    form: {
      name: '',
      slug: '',
      description: '',
      fields: [], // [{uid,key,label,type,required,width,placeholder,help,options,rules,meta,role,__optionsText,parent_field_id}]
    },
    selectedFieldIndex: null,

    // dnd
    dragIndex: null,
    availableMainCategories: [],

    // constants
    fieldTypes: [
      // input
      { type: 'text', label: window.langs('lang.label_fe9ebd82') },
      { type: 'textarea', label: window.langs('lang.label_f23cb945') },
      { type: 'number', label: window.langs('lang.label_fbb4b914') },
      { type: 'select', label: window.langs('lang.label_0d7ccce7') },
      { type: 'radio', label: window.langs('lang.label_8655577f') },
      { type: 'checkbox', label: window.langs('lang.label_178be4cb') },
      { type: 'date', label: window.langs('lang.label_14806513') },
      { type: 'email', label: window.langs('lang.label_97a7396e') },
      { type: 'tel', label: window.langs('lang.label_f7e4f10d') },
      { type: 'url', label: 'URL' },
      { type: 'file', label: window.langs('lang.label_1abe2ef1') },
      { type: 'switch', label: window.langs('lang.label_8cb2658f') },
      // group & decor
      { type: 'fieldset', label: window.langs('lang.label_2ad7c6ab') },
      { type: 'section', label: window.langs('lang.label_7ea5cb2f') },
      { type: 'divider', label: window.langs('lang.label_cfe94e9d') },
      { type: 'note', label: window.langs('lang.label_31e6b38a') },
      { type: 'html', label: window.langs('lang.label_9905e2b1') },
    ],
    widths: ['full', '1/2', '1/3', '2/3', '1/4', '3/4'],

    // ── helpers ────────────────────────────────────────────────────────────
    toSlug(s) {
      return String(s)
        .trim()
        .toLowerCase()
        .replace(/\s+/g, '_')
        .replace(/[^\w-]/g, '');
    },
    roleForType(t) {
      if (['fieldset', 'section'].includes(t)) return 'group';
      if (['divider', 'note', 'html'].includes(t)) return 'decor';
      return 'input';
    },
    asOptionObjects(arr) {
      if (!Array.isArray(arr)) return [];
      return arr
        .map((o) => {
          if (o && typeof o === 'object') {
            const label = String(o.label ?? o.value ?? '').trim();
            const value = String(o.value ?? this.toSlug(label));
            return label ? { label, value } : null;
          } else {
            const label = String(o ?? '').trim();
            const value = this.toSlug(label);
            return label ? { label, value } : null;
          }
        })
        .filter(Boolean);
    },
    optionsToCsv(arr) {
      return this.asOptionObjects(arr)
        .map((o) => o.label)
        .join(',');
    },

    // infer placement if missing in DB/CSV
    inferPlacement(field, index, allFields) {
      const t = field?.type || '';
      const k = (field?.key || '').toLowerCase();

      // explicit bottom by key/label
      if (['notes', 'notice'].includes(k) || (field?.label || '') === window.langs('lang.label_b1792de7'))
        return 'bottom';

      // section/fieldset defaults: first left, second right
      if (['section', 'fieldset'].includes(t)) {
        const groups = allFields.filter((ff) => ['section', 'fieldset'].includes(ff.type));
        const meIdx = groups.findIndex((g) => g.id === field.id);
        if (meIdx === 0) return 'left';
        if (meIdx === 1) return 'right';
      }

      return ''; // no preference
    },

    normalizeIncomingField(f, i, all) {
      const meta = f?.meta && typeof f.meta === 'object' ? { ...f.meta } : {};

      // placement は既存を優先、なければ推測
      if (!('placement' in meta) || meta.placement == null || meta.placement === 'NULL') {
        meta.placement = this.inferPlacement(f, i, all);
      }

      // options_source 追加（なければ csv）
      if (!('options_source' in meta) || meta.options_source == null || meta.options_source === 'NULL') {
        meta.options_source = 'csv';
      }

      const clean = (v) => (v === 'NULL' ? '' : v);

      // ソースに応じて元データを決める
      let rawOptions = f.options;
      if (['select', 'radio', 'checkbox'].includes(f.type)) {
        if (meta.options_source === 'categories') {
          rawOptions = this.categoryOptions;
        } else if (meta.options_source === 'depts') {
          rawOptions = this.deptOptions;
        }
      }

      const optsObj = this.asOptionObjects(rawOptions);

      return {
        uid: uid(),
        id: f.id ?? null,
        key: clean(f.key) || `field_${i + 1}`,
        label: clean(f.label) || '',
        type: f.type || 'text',
        role: this.roleForType(f.type || 'text'),
        required: !!f.required,
        width: clean(f.width) || 'full',
        placeholder: clean(f.placeholder) || '',
        help: clean(f.help) || '',
        options: optsObj,
        rules: f.rules && typeof f.rules === 'object' ? f.rules : {},
        meta,
        parent_field_id: f.parent_field_id ?? null,
        __optionsText: this.optionsToCsv(optsObj), // プレビュー用 CSV
        order: Number.isFinite(+f.order) ? +f.order : i,
      };
    },

    // canvas layout getters simulating data.blade.php
    get canvasFields() {
      // Return fields with original index attached so we can reference them directly
      return this.form.fields.map((f, idx) => ({ ...f, _idx: idx }));
    },
    get canvasTopLevel() {
      return this.canvasFields.filter((f) => !f.parent_field_id);
    },
    get canvasBottomIds() {
      return this.canvasTopLevel
        .filter(
          (f) =>
            !['fieldset', 'section'].includes(f.type) &&
            ((f.meta && f.meta.placement === 'bottom') ||
              ['notes', 'notice'].includes(f.key) ||
              f.label === window.langs('lang.label_b1792de7') ||
              f.label === 'その他・要望'),
        )
        .map((f) => f.uid);
    },
    get canvasUpIds() {
      return this.canvasTopLevel.filter((f) => f.meta && f.meta.placement === 'up').map((f) => f.uid);
    },
    get canvasFullIds() {
      return this.canvasTopLevel.filter((f) => f.meta && f.meta.placement === 'full').map((f) => f.uid);
    },
    get canvasLeft() {
      return this.canvasTopLevel.filter(
        (f) => ['fieldset', 'section'].includes(f.type) && ((f.meta && f.meta.placement) || 'left') === 'left',
      );
    },
    get canvasRight() {
      return this.canvasTopLevel.filter(
        (f) => ['fieldset', 'section'].includes(f.type) && ((f.meta && f.meta.placement) || 'left') === 'right',
      );
    },
    get canvasBottom() {
      const bottomIds = this.canvasBottomIds;
      return this.canvasTopLevel.filter((f) => bottomIds.includes(f.uid));
    },
    get canvasUp() {
      const upIds = this.canvasUpIds;
      return this.canvasTopLevel.filter((f) => upIds.includes(f.uid));
    },
    get canvasFull() {
      const fullIds = this.canvasFullIds;
      return this.canvasTopLevel.filter((f) => fullIds.includes(f.uid));
    },
    get canvasLoose() {
      const bottomIds = this.canvasBottomIds;
      const upIds = this.canvasUpIds;
      const fullIds = this.canvasFullIds;
      return this.canvasTopLevel.filter(
        (f) =>
          !['fieldset', 'section'].includes(f.type) &&
          !bottomIds.includes(f.uid) &&
          !upIds.includes(f.uid) &&
          !fullIds.includes(f.uid),
      );
    },
    canvasChildren(parentId) {
      // Find the group's uid/id. Children may have parent_field_id as number or string (from API/CSV).
      const parent = this.form.fields.find((f) => String(f.id) === String(parentId) || f.uid === parentId);
      if (!parent) return [];
      const pid = parent.id != null ? parent.id : parent.uid;
      return this.canvasFields.filter((f) => {
        const pf = f.parent_field_id;
        if (pf == null) return false;
        return String(pf) === String(pid) || pf === pid;
      });
    },
    get topSections() {
      return this.form.fields.filter((f) => ['fieldset', 'section'].includes(f.type));
    },
    // Single-array order for full-width preview: up → left, loose, right → full (no column) → bottom
    get previewOrderedFields() {
      return [
        ...this.canvasUp,
        ...this.canvasLeft,
        ...this.canvasLoose,
        ...this.canvasRight,
        ...this.canvasFull,
        ...this.canvasBottom,
      ];
    },

    // lifecycle
    async init() {
      this.loadingProgress = 0;
      this.loadingMessage = window.langs('lang.label_a17cbeba');
      this.showProgress = true;
      await this.loadForms(1);
      await this.loadMainCategory(1);
      this.loadingProgress = 100;
      setTimeout(() => {
        this.showProgress = false;
        this.loadingProgress = 0;
      }, 300);
    },

    // derived
    get showingNow() {
      return Array.isArray(this.forms) ? this.forms.length : 0;
    },
    get pageSize() {
      return this.per_page || this.showingNow;
    },
    get showingFrom() {
      return this.totalCount ? (this.current_page - 1) * this.pageSize + (this.showingNow ? 1 : 0) : 0;
    },
    get countLabel() {
      // Safely handle totalCount
      const count = typeof this.totalCount === 'number' ? this.totalCount : 0;
      return count.toLocaleString();
    },
    get showingTo() {
      return this.totalCount ? Math.min(this.current_page * this.pageSize, this.totalCount) : 0;
    },
    get showingFromLabel() {
      return (this.showingFrom ?? 0).toLocaleString();
    },
    get showingToLabel() {
      return (this.showingTo ?? 0).toLocaleString();
    },
    get percentShownSoFar() {
      return this.totalCount ? Math.round((this.showingTo / this.totalCount) * 100) : 0;
    },
    get bgClass() {
      return 'bg-emerald-500';
    },

    // api helpers
    normalizeList(res) {
      const body = res?.data?.data;
      const items = Array.isArray(body?.data) ? body.data : Array.isArray(body) ? body : [];
      const meta = body && !Array.isArray(body) ? body : {};
      return {
        items,
        current_page: Number(meta?.current_page) || 1,
        last_page: Number(meta?.last_page) || 1,
        per_page: Number(meta?.per_page) || items.length,
        total: Number(meta?.total) || items.length,
      };
    },
    mapRow(row) {
      const dt = (s) => (s ? new Date(s) : null);
      const toJa = (d) =>
        d
          ? `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')} ${String(d.getHours()).padStart(2, '0')}:${String(d.getMinutes()).padStart(2, '0')}`
          : '';
      return {
        ...row,
        status_label:
          row.status === 'published'
            ? window.langs('lang.label_59af8864')
            : row.status === 'archived'
              ? window.langs('lang.label_567bcfbe')
              : window.langs('lang.label_228b8f2a'),
        updated_at_label: toJa(dt(row.updated_at)),
      };
    },

    // load
    async loadForms(page = 1) {
      try {
        this.activeModal = 'global_loading';
        this.loading = true;
        const res = await window.axios.get(`/api/backend/${tenant.tenant_name}/dynamic_form`, {
          params: { page, keyword: this.searchKeyword },
        });
        const { items, current_page, last_page, per_page, total } = this.normalizeList(res);
        this.forms = items.map(this.mapRow);
        this.current_page = current_page;
        this.last_page_paginate = last_page;
        this.per_page = per_page;
        this.totalCount = total;
        this.activeModal = this.forms ? null : 'global_error';
      } catch (e) {
        console.error('loadForms failed:', e);
        this.forms = [];
        this.current_page = 1;
        this.last_page_paginate = 1;
        this.per_page = 0;
        this.totalCount = 0;
      } finally {
        this.loading = false;
      }
    },

    // pagination
    get pageNumbers() {
      return Array.from({ length: this.last_page_paginate }, (_, i) => i + 1);
    },
    changePage(p) {
      if (p > 0 && p <= this.last_page_paginate) this.loadForms(p);
    },

    // actions
    openAddModal() {
      this.editingId = null;
      this.errors = {};
      this.form = {
        name: '',
        slug: '',
        description: '',
        fields: [],
        dynamic_form_main_categories_id: null,
        supplier_supplier_id: null,
      };
      this.isFormModalOpen = true;
      this.builderMode = 'builder';
      this.previewLayout = 'columns';
      this.selectedFieldIndex = null;
      this.$nextTick(() => this.$refs?.firstField?.focus?.());
    },

    async openEditModal(id) {
      this.isSubmitting = true;
      try {
        this.activeModal = 'global_loading';
        this.errors = {};
        const res = await window.axios.get(`/api/backend/${tenant.tenant_name}/dynamic_form/${id}`);
        const row = res?.data?.data ?? res?.data;
        const fields = Array.isArray(row?.fields) ? row.fields : [];
        // const currentStep = resolveCurrentStep(row);
        // if (currentStep?.permission_type !== 'hq_manager') {
        //   this.isSupplierSelect = true;
        //   console.log('Current step is not hq_manager, cancel edit modal');
        // }
        // normalize & ensure placement
        const normalized = fields
          .sort((a, b) => (a.order ?? 0) - (b.order ?? 0))
          .map((f, i, all) => this.normalizeIncomingField(f, i, fields));
        console.log(row);
        this.form = {
          name: row?.name ?? '',
          slug: row?.slug ?? '',
          description: row?.description ?? '',
          fields: normalized,
          dynamic_form_main_categories_id: row?.product_main_category_id ?? null,
          supplier_supplier_id: row?.supplier_supplier_id ?? null,
        };

        this.editingId = id;
        this.isFormModalOpen = true;
        this.builderMode = 'builder';
        this.previewLayout = 'columns';
        this.selectedFieldIndex = null;
        this.activeModal = null;
        this.$nextTick(() => this.$refs?.firstField?.focus?.());
      } catch (e) {
        this.activeModal = null;
        console.error('openEditModal failed:', e);
        window.Swal?.fire(window.langs('lang.label_d00346ed'), window.langs('lang.label_36f23d92'), 'error');
      } finally {
        this.isSubmitting = false;
      }
    },
    resolveCurrentStep(row) {
      const steps = row?.workflow?.steps || [];
      const latestStatusId = row?.latest_status?.status_id;

      if (!steps.length || !latestStatusId) return null;

      // 🔧 Adjust these keys to your real schema
      // Example patterns:
      //  - step.status_id === latestStatusId
      //  - step.from_status_id === latestStatusId
      //  - step.order_status_blank_id === latestStatusId
      return (
        steps.find((s) => s.status_id === latestStatusId) ||
        steps.find((s) => s.from_status_id === latestStatusId) ||
        steps.find((s) => s.order_status_blank_id === latestStatusId) ||
        null
      );
    },

    closeFormModal() {
      this.isFormModalOpen = false;
      this.isSupplierSelect = false;
      this.editingId = null;
      this.errors = {};
      this.selectedFieldIndex = null;
      this.builderMode = 'builder';
      this.previewLayout = 'columns';
    },
    resolveFieldOptionsForSubmit(f) {
      if (!['select', 'radio', 'checkbox'].includes(f.type)) {
        return [];
      }
      const source = f.meta?.options_source || 'csv';

      if (source === 'categories') {
        return this.asOptionObjects(this.categoryOptions);
      }
      if (source === 'depts') {
        return this.asOptionObjects(this.deptOptions);
      }

      // csv / 手入力
      return this.asOptionObjects(f.options);
    },

    async submitForm() {
      this.isSubmitting = true;
      try {
        this.errors = {};
        // ensure role matches type before submit
        this.form.fields.forEach((f) => {
          f.role = this.roleForType(f.type);
        });

        const payload = {
          name: this.form.name,
          slug: this.form.slug || null,
          description: this.form.description || null,
          dynamic_form_main_categories_id: this.form.dynamic_form_main_categories_id || null,
          supplier_supplier_id: this.form.supplier_supplier_id || null,
          status: 'draft',
          fields: this.form.fields.map((f, idx) => ({
            id: f.id || null,
            key: f.key,
            label: f.label,
            type: f.type,
            role: this.roleForType(f.type),
            required: !!f.required,
            order: idx,
            placeholder: f.placeholder || null,
            help: f.help || null,
            width: f.width || 'full',
            options: this.resolveFieldOptionsForSubmit(f), // ★ ここを変更
            rules: f.rules || {},
            meta: { ...(f.meta || {}) }, // placement / options_source など
            parent_field_id: f.parent_field_id ?? null,
          })),
        };

        if (this.editingId) {
          await window.axios.put(`/api/backend/${tenant.tenant_name}/dynamic_form/${this.editingId}`, payload);
          await window.Swal?.fire(window.langs('lang.label_481f26dd'), window.langs('lang.label_fc400090'), 'success');
        } else {
          await window.axios.post(`/api/backend/${tenant.tenant_name}/dynamic_form`, payload);
          await window.Swal?.fire(window.langs('lang.label_0efa980a'), window.langs('lang.label_3ffd7805'), 'success');
        }

        this.closeFormModal();
        await this.loadForms(this.current_page);
      } catch (error) {
        if (error?.response?.status === 422) {
          const errs = error.response.data?.formattedErrors || error.response.data?.errors || {};
          const normalized = {};
          Object.keys(errs).forEach((k) => {
            const v = errs[k];
            normalized[k] = Array.isArray(v)
              ? v[0]
              : typeof v === 'object'
                ? v.message || JSON.stringify(v)
                : String(v);
          });
          this.errors = normalized;
          window.Swal?.fire(window.langs('lang.input_error'), window.langs('lang.label_f2eefea3'), 'error');
        } else {
          console.error('submitForm failed:', error);
          window.Swal?.fire(
            window.langs('lang.error_title'),
            error?.response?.data?.message || window.langs('lang.label_208ee793'),
            'error',
          );
        }
      } finally {
        this.isSubmitting = false;
      }
    },

    async deleteForm(id) {
      const ok = await window.Swal?.fire({
        title: window.langs('lang.label_1f7282ec'),
        text: window.langs('lang.label_3955a5ee'),
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: window.Theme?.btnDanger || '#dc2626',
        cancelButtonColor: window.Theme?.btnSecondary || '#6b7280',
        confirmButtonText: window.Lang.yes_delete,
        cancelButtonText: window.langs('lang.cancel'),
      });
      if (!ok?.isConfirmed) return;
      this.isSubmitting = true;
      try {
        this.activeModal = 'global_loading';
        await window.axios.post(`/api/backend/${tenant.tenant_name}/dynamic_form/${id}`, { _method: 'DELETE' });
        await this.loadForms(this.current_page);
        this.activeModal = null;
        window.Swal?.fire(window.langs('lang.label_30830320'), window.langs('lang.label_687d9907'), 'success');
      } catch (e) {
        this.activeModal = null;
        console.error('deleteForm failed:', e);
        window.Swal?.fire(window.langs('lang.error_title'), window.langs('lang.label_abccc58f'), 'error');
      } finally {
        this.isSubmitting = false;
      }
    },
    async duplicateForm(id) {
      this.isSubmitting = true;
      try {
        this.activeModal = 'global_loading';
        const res = await window.axios.post(`/api/backend/${tenant.tenant_name}/dynamic_form/${id}/duplicate`);
        if (res.data.success) {
          window.toastr?.success(res.data.message || window.langs('lang.label_c71f0084'));
          this.loadForms(this.current_page);
        }
        this.activeModal = null;
      } catch (e) {
        this.activeModal = null;
        console.error('duplicateForm failed:', e);
        window.Swal?.fire(window.langs('lang.error_title'), window.langs('lang.label_da19d87b'), 'error');
      } finally {
        this.isSubmitting = false;
      }
    },

    async publishToggle(row) {
      this.isSubmitting = true;
      try {
        this.activeModal = 'global_loading';
        if (row.status === 'published') {
          await window.axios.post(`/api/backend/${tenant.tenant_name}/dynamic_form/${row.id}/unpublish`);
          window.Swal?.fire(window.langs('lang.label_383c1329'), window.langs('lang.label_2aaf0192'), 'success');
        } else {
          await window.axios.post(`/api/backend/${tenant.tenant_name}/dynamic_form/${row.id}/publish`);
          window.Swal?.fire(window.langs('lang.label_59af8864'), window.langs('lang.label_5817d10d'), 'success');
        }
        await this.loadForms(this.current_page);
        this.activeModal = null;
      } catch (e) {
        this.activeModal = null;
        console.error('publishToggle failed:', e);
        window.Swal?.fire(window.langs('lang.error_title'), window.langs('lang.label_57610a36'), 'error');
      } finally {
        this.isSubmitting = false;
      }
    },

    // DnD
    dragStart(i) {
      this.dragIndex = i;
    },
    dragEnd() {
      this.dragIndex = null;
    },
    dragOver(overIndex) {
      if (this.dragIndex === null || this.dragIndex === overIndex) return;
      const arr = this.form.fields;
      const [moved] = arr.splice(this.dragIndex, 1);
      arr.splice(overIndex, 0, moved);
      this.dragIndex = overIndex;
    },
    handleDrop() {
      this.dragIndex = null;
    },

    // field ops
    addField(type = 'text') {
      const base = {
        uid: uid(),
        id: null,
        key: `field_${this.form.fields.length + 1}`,
        label: window.langs('lang.label_73942df1'),
        type,
        role: this.roleForType(type),
        required: false,
        width: 'full',
        placeholder: '',
        help: '',
        options: [],
        rules: {},
        meta: {
          placement: ['section', 'fieldset'].includes(type)
            ? this.inferPlacement({ type }, this.form.fields.length, this.form.fields)
            : '',
          options_source: ['select', 'radio', 'checkbox'].includes(type) ? 'csv' : undefined,
        },

        parent_field_id: null,
        __optionsText: '',
      };
      if (['select', 'radio', 'checkbox'].includes(type)) base.__optionsText = 'A,B,C';
      this.syncOptionsFromText(base);
      this.form.fields.push(base);
      this.selectedFieldIndex = this.form.fields.length - 1; // auto-select newly added field
    },
    removeField(idx) {
      this.form.fields.splice(idx, 1);
      if (this.selectedFieldIndex === idx) {
        this.selectedFieldIndex = null;
      }
    },
    duplicateField(idx) {
      const original = this.form.fields[idx];
      if (!original) return;
      const copy = JSON.parse(JSON.stringify(original));
      copy.uid = uid();
      copy.id = null;
      copy.key = copy.key + '_copy';
      this.form.fields.splice(idx + 1, 0, copy);
      this.selectedFieldIndex = idx + 1;
    },

    syncOptionsFromText(f) {
      if (!['select', 'radio', 'checkbox'].includes(f.type)) {
        f.options = [];
        f.__optionsText = '';
        return;
      }

      const source = f.meta?.options_source || 'csv';
      if (source !== 'csv') {
        // マスタ連携の場合はテキストから上書きしない
        return;
      }

      const parts = String(f.__optionsText || '')
        .split(',')
        .map((s) => s.trim())
        .filter(Boolean);

      f.options = parts.map((label) => ({ label, value: this.toSlug(label) }));
    },
    setOptionsSource(f, source) {
      if (!f.meta || typeof f.meta !== 'object') {
        f.meta = {};
      }
      f.meta.options_source = source || 'csv';

      if (!['select', 'radio', 'checkbox'].includes(f.type)) return;

      if (source === 'categories') {
        f.options = this.asOptionObjects(this.categoryOptions);
        f.__optionsText = this.optionsToCsv(f.options);
      } else if (source === 'depts') {
        f.options = this.asOptionObjects(this.deptOptions);
        f.__optionsText = this.optionsToCsv(f.options);
      } else {
        // csv / 手入力に戻したときはテキストから生成
        this.syncOptionsFromText(f);
      }
    },

    // utils
    clear() {
      this.searchKeyword = '';
      this.current_page = 1;
      this.loadForms(1);
    },
    openPreview(id, opts = {}) {
      const readonly = opts.readonly ?? 1;
      const title = encodeURIComponent(opts.title ?? '');
      const qs = new URLSearchParams({ readonly, ...(title ? { title } : {}) }).toString();
      const url = `/backend/${tenant.tenant_name}/master/dynamic_form/${id}/preview` + (qs ? `?${qs}` : '');
      window.open(url, '_blank', 'noopener');
    },
    deriveAutoLabel(f) {
      // For paired numbers, try to use the pair target; otherwise the key.
      if (f.type === 'number') {
        const meta = f.meta || {};
        if (meta.pairWithLabel) return `${meta.pairWithLabel} 数量`;
        if (meta.pairWithValue) return `${meta.pairWithValue.toUpperCase()} 数量`;
        if (meta.pairWith) return `${meta.pairWith} 数量`;
      }
      if (f.type === 'note') return window.langs('lang.label_4fa5ebfc');
      if (f.type === 'divider') return window.langs('lang.label_5a231c92');
      if (f.type === 'html') return 'HTML';
      return (f.key || window.langs('lang.label_f1ae5c17')).toString();
    },
    async loadMainCategory(page = 1) {
      this.loading = true;
      this.showProgress = true;
      this.loadingProgress = 10;

      try {
        const tenantName = window.tenant?.tenant_name;

        const res = await window.axios.get(`/api/backend/${tenantName}/product-main-categories`, {
          params: {
            page: 1,
            per_page: 'all',
            search: this.searchKeyword || '',
            type: 'dynamic_form',
          },
        });

        const items = res?.data?.data || [];
        this.totalCount = items.length;
        this.availableMainCategories = items;
      } catch (e) {
        console.error('Failed to load product main categories:', e);
        window.Swal?.fire(window.langs('lang.error_title'), window.langs('lang.label_d9b3542d'), 'error');
      } finally {
        this.loading = false;
        setTimeout(() => {
          this.showProgress = false;
          this.loadingProgress = 0;
        }, 300);
      }
    },
  };
}
