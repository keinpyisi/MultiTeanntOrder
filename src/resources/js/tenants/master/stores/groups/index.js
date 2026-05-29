import '../../../bootstrap'; // ← relative to index.js location

export default function master_store_groups_index() {
  return {
    activeModal: 'global_loading',
    isAddDialogOpen: false,
    isEditDialogOpen: false,
    selectedGroup: null,
    searchKeyword: '',
    store_groups: [],
    last_page: 1,
    last_page_paginate: 1,
    per_page: 0,
    current_page: 1,
    availableStores: [],
    loading: false,

    formErrors: {
      group_name: null,
      pricing_rules: null,
      note: null,
    },

    form: {
      group_name: '',
      pricing_rules: {
        store_groups: {
          default: {
            allowed_types: ['flat', 'monthly', 'daily', 'tier', 'sale'],
            priority: ['flat', 'monthly', 'daily', 'tier', 'sale'],
          },
        },
      },
      note: '',
    },
    priceTypeOptions: [
      { value: 'flat', label: '一律料金' },
      { value: 'monthly', label: '月額料金' },
      { value: 'daily', label: '日額料金' },
      { value: 'tier', label: '日額月額併用' },
      { value: 'sale', label: '販売商品' },
    ],

    // CSV states
    isCsvImportOpen: false,
    csvImportFile: null,
    csvImportLoading: false,
    csvImportMessage: '',
    csvImportSuccess: false,
    csvImportSummary: null,
    csvExportLoading: false,

    // Totals / caption metrics
    totalCount: 0,
    pageSize: 0,
    get showingNow() {
      return Array.isArray(this.store_groups) ? this.store_groups.length : 0;
    },
    get showingFrom() {
      if (!this.totalCount || !this.pageSize) return 0;
      return (this.current_page - 1) * this.pageSize + (this.showingNow ? 1 : 0);
    },
    get showingTo() {
      if (!this.totalCount || !this.pageSize) return 0;
      return Math.min(this.current_page * this.pageSize, this.totalCount);
    },
    get percentShownSoFar() {
      if (!this.totalCount) return 0;
      return Math.round((this.showingTo / this.totalCount) * 100);
    },

    // Normalize list responses (supports array, {data:[]}, {data:{data:[]}})
    normalizeListResponse(res) {
      const body = res?.data;

      let items = [];
      if (Array.isArray(body)) items = body;
      else if (Array.isArray(body?.data)) items = body.data;
      else if (Array.isArray(body?.data?.data)) items = body.data.data;

      const metaCandidate =
        body?.data && !Array.isArray(body.data)
          ? body.data
          : body?.meta && typeof body.meta === 'object'
            ? body.meta
            : body && typeof body === 'object' && !Array.isArray(body)
              ? body
              : {};

      const current_page = Number(metaCandidate?.current_page) || 1;
      const last_page = Number(metaCandidate?.last_page) || 1;
      const per_page = Number(metaCandidate?.per_page) || (Array.isArray(items) ? items.length : 0);
      const total = Number(metaCandidate?.total) ?? (Array.isArray(items) ? items.length : 0);

      return { items, current_page, last_page, per_page, total };
    },

    async init() {
      // Loading overlay
      this.loading = true;
      this.loadingMessage = window.langs('lang.label_63d6ed4a');
      this.showProgress = true;
      this.loadingProgress = 0;

      this.activeModal = 'global_loading';
      this.loadingStartTime = Date.now();
      this.loadingTimer = setInterval(() => {
        this.loadingTime = Math.floor((Date.now() - this.loadingStartTime) / 1000);
      }, 1000);

      try {
        this.loadingProgress = 20;

        const results = await Promise.allSettled([
          this.loadStoreGroups().then(() => {
            this.loadingProgress = 80;
          }),
        ]);

        results.forEach((r, i) => {
          if (r.status === 'rejected') console.error(`タスク ${i} が失敗しました:`, r.reason);
        });

        const allSucceeded = results.every((r) => r.status === 'fulfilled');

        const elapsedTime = Date.now() - (this.loadingStartTime || Date.now());
        const remainingTime = Math.max(0, 500 - elapsedTime);
        if (remainingTime > 0) await new Promise((r) => setTimeout(r, remainingTime));

        this.loadingProgress = 100;
        this.loadingMessage = window.langs('lang.label_fe275daf');
        await new Promise((r) => setTimeout(r, 200));

        this.activeModal = allSucceeded ? null : 'global_error';
      } catch (error) {
        console.error(window.langs('lang.label_93bb951d'), error);
        this.activeModal = 'global_error';
      } finally {
        clearInterval(this.loadingTimer);
        this.loading = false;
        this.loadingTime = 0;
        setTimeout(() => {
          this.showProgress = false;
          this.loadingProgress = 0;
        }, 300);
      }
    },

    async loadStoreGroups(page = 1) {
      this.loading = true;
      this.store_groups = [];

      const params = {
        page,
        keyword: this.searchKeyword,
      };

      const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/stores_group?page=${page}`, {
        params,
      });

      const { items, current_page, last_page, per_page, total } = this.normalizeListResponse(response);

      const labelFor = (t) => this.priceTypeOptions.find((o) => o.value === t)?.label || t;
      const buildPriorityLabel = (g) => {
        const rule = g?.pricing_rules?.store_groups?.default;
        const pr = rule?.priority;
        const arr = Array.isArray(pr) ? pr : [];
        return arr.length ? arr.map(labelFor).join(' → ') : '';
      };

      this.store_groups = (items || []).map((g) => ({
        store_group_id: g?.store_group_id,
        group_name: g?.group_name || '',
        pricing_rules: g?.pricing_rules || null,
        priority_label: buildPriorityLabel(g),
        note: g?.note || '',
      }));

      this.current_page = current_page || page;
      this.last_page_paginate = last_page || 1;
      this.per_page = per_page || 0;
      this.pageSize = per_page || this.store_groups.length;
      this.totalCount = total ?? this.store_groups.length;

      this.loading = false;
    },

    get pageNumbers() {
      return Array.from({ length: this.last_page_paginate }, (_, i) => i + 1);
    },

    async addStoreGroup() {
      try {
        this.normalizePricingRules();
        const cleanForm = { ...this.form };
        await window.axios.post(`/api/backend/${tenant.tenant_name}/stores_group`, cleanForm);
        await window.Swal.fire(window.langs('lang.label_0efa980a'), window.langs('lang.label_e5b8bbe9'), 'success');

        this.isAddDialogOpen = false;
        this.resetForm();
        this.totalCount += 1;
        await this.loadStoreGroups();
      } catch (error) {
        if (error.response && error.response.status === 422) {
          this.formErrors = { group_name: null, pricing_rules: null, note: null };
          const errors = error.response.data.formattedErrors || {};
          for (const k in errors) if (k in this.formErrors) this.formErrors[k] = errors[k].message;

          window.Swal.fire({
            icon: 'error',
            title: window.Lang.input_error,
            html: Object.values(errors)
              .map((e) => e.message)
              .join('<br>'),
            confirmButtonText: window.Lang.ok,
          }).then(() => setTimeout(() => (this.isAddDialogOpen = true), 50));
        } else {
          const errorMsg = error.response?.data?.message || window.Lang.unexpected_error;
          window.Swal.fire({
            icon: 'error',
            title: window.Lang.error_title,
            text: errorMsg,
            confirmButtonText: window.Lang.ok,
          }).then(() => setTimeout(() => (this.isAddDialogOpen = true), 50));
          console.error('Error details:', error);
        }
      }
    },

    async editStoreGroup(groupId) {
      try {
        this.resetForm();
        this.formErrors = {};
        const { data } = await window.axios.get(`/api/backend/${tenant.tenant_name}/stores_group/${groupId}`);
        const group = data.data;

        this.form = {
          group_name: group.group_name || '',
          pricing_rules:
            group.pricing_rules && typeof group.pricing_rules === 'object'
              ? group.pricing_rules
              : this.defaultPricingRules(),
          note: group.note || '',
        };
        this.normalizePricingRules();

        this.selectedGroup = group;
        this.isEditDialogOpen = true;
      } catch (error) {
        console.error(window.langs('lang.label_a01d33a2'), error);
        window.Swal.fire(
          window.Lang.error_title,
          window.Lang.fetch_failed.replace(':name', window.langs('lang.label_38855a57')),
          'error',
        );
      }
    },

    async updateStoreGroup() {
      try {
        this.normalizePricingRules();
        const cleanForm = { ...this.form };
        await window.axios.put(
          `/api/backend/${tenant.tenant_name}/stores_group/${this.selectedGroup.store_group_id}`,
          cleanForm,
        );

        await window.Swal.fire(window.langs('lang.label_5cd7afcf'), window.langs('lang.label_c704257d'), 'success');
        this.isEditDialogOpen = false;
        this.resetForm();
        this.loadStoreGroups();
      } catch (error) {
        if (error.response && error.response.status === 422) {
          this.formErrors = {};
          const errors = error.response.data.formattedErrors || {};
          for (const k in errors) this.formErrors[k] = errors[k].message;

          window.Swal.fire({
            icon: 'error',
            title: window.Lang.input_error,
            html: Object.values(errors)
              .map((e) => e.message)
              .join('<br>'),
          }).then(() => setTimeout(() => (this.isEditDialogOpen = true), 50));
        } else {
          window.Swal.fire({
            icon: 'error',
            title: window.Lang.update_error,
            text: error.response?.data?.message || window.Lang.unexpected_error,
          });
          console.error(window.langs('lang.label_bbbc2bf1'), error);
        }
      }
    },

    async deleteStoreGroup(store_group_id) {
      const result = await window.Swal.fire({
        title: window.Lang.delete_question2,
        text: window.Lang.action_cannot_be_undone,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: window.Theme?.btnDanger || '#dc2626',
        confirmButtonText: window.Lang.yes_delete,
        cancelButtonText: window.Lang.cancel,
      });

      if (!result.isConfirmed) return;

      try {
        await window.axios.post(`/api/backend/${tenant.tenant_name}/stores_group/${store_group_id}`, {
          _method: 'DELETE',
        });

        this.store_groups = this.store_groups.filter((u) => u.store_group_id !== store_group_id);
        // Update total and, if page is now empty, go back a page
        this.totalCount = Math.max(0, this.totalCount - 1);

        if (this.showingNow === 0 && this.current_page > 1) {
          // current page became empty — step back a page and reload
          await this.loadStoreGroups(this.current_page - 1);
        } else {
          // Otherwise, reload the same page to fill the gap from the next record
          await this.loadStoreGroups(this.current_page);
        }
        await window.Swal.fire(window.langs('lang.label_30830320'), window.langs('lang.label_1e056e5a'), 'success');
      } catch (error) {
        console.error(window.langs('lang.label_b6544937'), error);
        window.Swal.fire(
          window.Lang.error_title,
          window.Lang.delete_failed.replace(':name', window.langs('lang.store_groups')),
          'error',
        );
      }
    },

    async submitCsvImport() {
      this.csvImportLoading = true;
      this.csvImportMessage = '';
      this.csvImportErrors = {};
      this.csvImportSuccess = null;

      if (!this.csvImportFile) {
        this.csvImportMessage = window.Lang.select_file;
        this.csvImportSuccess = 'validation_error';
        this.csvImportLoading = false;
        return;
      }

      try {
        const formData = new FormData();
        formData.append('import', this.csvImportFile, this.csvImportFile.name);

        const response = await window.axios.post(
          `/api/backend/${tenant.tenant_name}/stores_groups/import_group`,
          formData,
          { headers: { 'Content-Type': 'multipart/form-data' } },
        );

        this.csvImportMessage = window.Lang.import_completed;
        this.csvImportSuccess = true;
        this.csvImportSummary = response.data.data?.summary || null;
        this.csvImportFile = null;
        this.resetForm();
        await this.loadStoreGroups();
      } catch (error) {
        const status = error.response?.status;
        if (status === 422) {
          const payload = error?.response?.data;
          const core = payload?.data ?? {};
          const rawTop = payload?.formattedErrors ?? payload?.errors ?? null;
          const rawData = core?.formattedErrors ?? core?.errors ?? null;
          const raw = rawTop || rawData || {};
          const normalized = Object.entries(raw).reduce((acc, [field, v]) => {
            if (Array.isArray(v)) acc[field] = v;
            else if (v && typeof v === 'object') {
              if ('message' in v && v.message) acc[field] = [String(v.message)];
              else acc[field] = Object.values(v).map(String).filter(Boolean);
              if (!acc[field].length) acc[field] = [window.langs('lang.label_9e7b8af2')];
            } else if (typeof v === 'string') acc[field] = [v];
            else if (v != null) acc[field] = [String(v)];
            else acc[field] = [window.langs('lang.label_9e7b8af2')];
            return acc;
          }, {});
          const firstField = Object.keys(normalized)[0];
          const firstMsg = firstField ? normalized[firstField][0] : null;
          const headline =
            payload?.message ||
            core?.message ||
            firstMsg ||
            window.Lang?.input_error ||
            window.langs('lang.label_f2eefea3');

          this.csvImportMessage = headline;
          this.csvImportErrors = normalized;
          this.csvImportSuccess = 'validation_error';
        } else {
          this.csvImportMessage = window.Lang.import_failed;
          this.csvImportSuccess = false;
        }
      } finally {
        this.csvImportLoading = false;
      }
    },

    async downloadCsv() {
      try {
        this.csvExportLoading = true;
        const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/stores_groups/export-csv`, {
          responseType: 'blob',
          timeout: 180000,
        });

        const blob = new Blob([response.data], { type: 'text/csv;charset=shift_jis' });
        const url = window.URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;

        const disposition = response.headers['content-disposition'] || '';
        let matches = /filename="?([^;"']+)"?/.exec(disposition);
        let filename = matches?.[1];

        if (!filename) {
          matches = /filename\*\s*=\s*UTF-8''([^;]+)/.exec(disposition);
          if (matches) filename = decodeURIComponent(matches[1]);
        }
        filename = filename || 'export.csv';

        link.setAttribute('download', filename);
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        window.URL.revokeObjectURL(url);
      } catch (error) {
        console.error(window.langs('lang.label_ce2b70a2'), error);
        if (error?.code === 'ECONNABORTED' || error?.message?.includes('timeout')) {
          window.Swal.fire(window.langs('lang.error_title') || 'Error', window.langs('export.text_060'), 'error');
        } else {
          window.Swal.fire(window.Lang.error_title, window.Lang.export_failed.replace(':name', 'CSV'), 'error');
        }
      } finally {
        this.csvExportLoading = false;
      }
    },

    resetForm() {
      // Modal flags
      this.isAddDialogOpen = false;
      this.isEditDialogOpen = false;
      this.isCsvImportOpen = false;

      // Form
      this.form = { group_name: '', pricing_rules: this.defaultPricingRules(), note: '' };

      // Errors
      this.formErrors = { group_name: null, pricing_rules: null, note: null };

      // CSV
      this.csvImportFile = null;
      this.csvImportLoading = false;
      this.csvImportMessage = '';
      this.csvImportSuccess = false;
      this.csvImportSummary = null;
      this.csvImportErrors = {};
      this.csvExportLoading = false;
    },

    changePage(page) {
      if (page > 0 && page <= this.last_page_paginate) this.loadStoreGroups(page);
    },

    handleCsvFileChange(event) {
      const file = event.target.files[0];
      this.csvImportFile = null;
      this.csvImportMessage = '';
      this.csvImportSuccess = false;

      if (!file) return;

      const sizeMB = file.size / (1024 * 1024);
      if (sizeMB >= 300) {
        const msg = window.langs('lang.label_d799d3a7');
        window.Swal.fire({
          icon: 'error',
          title: window.langs('lang.label_4ee4b54e'),
          html: msg, // ← use html instead of text to allow <br>
          confirmButtonText: 'はい',
        });
        event.target.value = ''; // reset input
        return;
      }

      this.csvImportFile = file;
    },

    resetCsvModal() {
      this.csvImportFile = null;
      this.csvImportMessage = '';
      this.csvImportSuccess = false;
      this.csvImportSummary = null;
      this.csvImportErrors = {};
      this.csvImportLoading = false;
      this.isCsvImportOpen = false;
    },

    clear() {
      this.searchKeyword = '';
      this.selectedGroup = null;
      this.current_page = 1;

      this.formErrors = {};
      this.csvImportMessage = '';
      this.csvImportSuccess = false;
      this.csvImportSummary = null;
      this.isCsvImportOpen = false;

      this.loadStoreGroups(1);
    },
    defaultPricingRules() {
      return {
        store_groups: {
          default: {
            allowed_types: ['flat', 'monthly', 'daily', 'tier', 'sale'],
            priority: ['flat', 'monthly', 'daily', 'tier', 'sale'],
          },
        },
      };
    },
    normalizePricingRules() {
      if (!this.form.pricing_rules || typeof this.form.pricing_rules !== 'object') {
        this.form.pricing_rules = this.defaultPricingRules();
      }
      if (!this.form.pricing_rules.store_groups || typeof this.form.pricing_rules.store_groups !== 'object') {
        this.form.pricing_rules.store_groups = {};
      }
      if (
        !this.form.pricing_rules.store_groups.default ||
        typeof this.form.pricing_rules.store_groups.default !== 'object'
      ) {
        this.form.pricing_rules.store_groups.default = {};
      }
      const defaults = ['flat', 'monthly', 'daily', 'tier', 'sale'];
      const rule = this.form.pricing_rules.store_groups.default;
      const allowed = Array.isArray(rule.allowed_types) ? rule.allowed_types.filter((t) => defaults.includes(t)) : [];
      rule.allowed_types = allowed.length ? Array.from(new Set(allowed)) : [...defaults];
      const priority = Array.isArray(rule.priority) ? rule.priority.filter((t) => rule.allowed_types.includes(t)) : [];
      rule.priority = priority.length ? Array.from(new Set(priority)) : [...rule.allowed_types];
    },
    isAllowedType(type) {
      this.normalizePricingRules();
      return this.form.pricing_rules.store_groups.default.allowed_types.includes(type);
    },
    toggleAllowedType(type) {
      this.normalizePricingRules();
      const rule = this.form.pricing_rules.store_groups.default;
      if (rule.allowed_types.includes(type)) {
        if (rule.allowed_types.length <= 1) return;
        rule.allowed_types = rule.allowed_types.filter((t) => t !== type);
        rule.priority = rule.priority.filter((t) => t !== type);
      } else {
        rule.allowed_types.push(type);
        if (!rule.priority.includes(type)) {
          rule.priority.push(type);
        }
      }
    },
    movePriority(type, dir) {
      this.normalizePricingRules();
      const rule = this.form.pricing_rules.store_groups.default;
      const idx = rule.priority.indexOf(type);
      if (idx < 0) return;
      const next = idx + dir;
      if (next < 0 || next >= rule.priority.length) return;
      const temp = rule.priority[next];
      rule.priority[next] = rule.priority[idx];
      rule.priority[idx] = temp;
    },
  };
}
