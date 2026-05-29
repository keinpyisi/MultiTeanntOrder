// resources/js/tenant/back/master_auths_index.js
import '../../bootstrap'; // ← relative to index.js location
export function init() {
  // your initialization logic
}

export default function master_auths_index() {
  return {
    activeModal: 'global_loading',
    isAddDialogOpen: false,
    isEditDialogOpen: false,
    isLoadingModal: false,

    // filters
    searchKeyword: '',
    permissionSearchKeyword: '',
    selectedRole: 'all',
    selectedPermission: 'all',

    // listing
    roles: [],
    loading: false,
    current_page: 1,
    last_page_paginate: 1,
    per_page: 0,
    // declare these so Alpine tracks them
    _fromMeta: 0,
    _toMeta: 0,

    // caption metrics
    totalCount: 0,
    pageSize: 0,
    showing_from: 0,
    showing_to: 0,
    metricsReady: false, // gate the UI
    get showingNow() {
      return Array.isArray(this.roles) ? this.roles.length : 0;
    },
    // --- tweak your getters to prefer server from/to when present ---
    // concrete array the dropdown will read
    availablePermissionsForFilter: [],

    recomputePermissionsForFilter() {
      const src = Array.isArray(this.availablePermissions) ? this.availablePermissions : [];
      this.availablePermissionsForFilter = src
        .map((p) => ({ ...p, display: this.prettyPermissionName(String(p?.name || '')) }))
        .sort((a, b) => a.display.localeCompare(b.display, 'ja'));
    },

    percentShownSoFar() {
      if (!this.metricsReady) return 0;
      const total = Number(this.totalCount) || 0;
      const to = Number(this.showing_to) || 0;
      if (!total) return 0;
      const pct = Math.round((to / total) * 100);
      console.log(pct);
      return Math.max(0, Math.min(100, pct));
    },

    // refs
    availableRoles: [],
    availablePermissions: [],

    // forms
    formErrors: [],
    form: { name: '', permission_ids: [] },

    // csv (not currently used in UI but kept)
    isCsvImportOpen: false,
    csvImportFile: null,
    csvImportLoading: false,
    csvImportMessage: '',
    csvImportSuccess: false,
    csvImportSummary: null,
    csvExportLoading: false,
    groupedPermissions: [], // array of { group, items: [...] }
    groupingReady: false,
    suppliers: [],
    statuses: [],

    // split helper (unchanged)
    splitPermissionName(name = '') {
      const m = String(name).match(/^\s*[（(]\s*([^）)]+)\s*[）)]\s*(.+)$/);
      return m
        ? { group: m[1].trim(), label: m[2].trim() }
        : { group: window.langs('lang.label_02e915b7'), label: name.trim() };
    },
    async fetchAllSuppliers() {
      try {
        const allSuppliers = [];
        let page = 1;
        let lastPage = 1;

        do {
          const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/suppliers`, {
            params: {
              page,
              per_page: 100,
            },
          });

          const responseData = response.data.data;
          const items = responseData.data || [];

          allSuppliers.push(...items);
          lastPage = responseData.last_page || 1;
          page++;
        } while (page <= lastPage);

        // Save categories as a dictionary for x-for in <select>
        this.suppliers = allSuppliers;
        this.recomputePermissionsForFilter();
      } catch (error) {
        console.error(window.langs('lang.label_8a44988c'), error);
        //window.Swal.fire(window.langs('lang.label_d00346ed'), window.langs('lang.label_28698f89'), 'error');
      }
    },
    async fetchAllStatus() {
      try {
        const allStatus = [];
        let page = 1;
        let lastPage = 1;

        do {
          const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/statuses`, {
            params: {
              page,
              per_page: 100,
            },
          });

          const responseData = response.data.data;
          const items = responseData.data || [];

          allStatus.push(...items);
          lastPage = responseData.last_page || 1;
          page++;
        } while (page <= lastPage);

        // Save categories as a dictionary for x-for in <select>
        this.statuses = allStatus;
        this.recomputePermissionsForFilter();
      } catch (error) {
        console.error(window.langs('lang.label_315b40af'), error); // ← fixed message
        //window.Swal.fire(window.langs('lang.label_d00346ed'), window.langs('lang.label_28698f89'), 'error');
      }
    },

    // ---------- Prefix helpers ----------
    isSupplierPermission(name = '') {
      // No parentheses and begins with "S_"
      return !/[（(].+[）)]/.test(name) && /^S_/.test(name);
    },
    isStatusPermission(name = '') {
      // No parentheses and begins with "ST-"
      return !/[（(].+[）)]/.test(name) && /^ST-/.test(name);
    },
    extractSupplierKey(name = '') {
      // from "S_<supplierKey>_..." take "<supplierKey>"
      return String(name).replace(/^S_/, '').split('_')[0] || '';
    },
    extractStatusKeyToken(name = '') {
      // capture the leading token like "ST-0000011"
      const m = String(name).match(/^ST-[A-Za-z0-9]+/);
      return m ? m[0] : String(name).split('_')[0]; // fallback if format varies
    },
    findSupplierByKey(supplierKey, suppliers = []) {
      const needle = String(supplierKey).toLowerCase();
      return (
        suppliers.find((s) => {
          const key = String(s?.supplier_key || '').toLowerCase();
          const id = String(s?.supplier_id ?? '');
          return key.includes(needle) || id === supplierKey;
        }) || null
      );
    },
    findStatusByToken(statusKeyToken, statuses = []) {
      const needle = String(statusKeyToken).toLowerCase();
      return (
        statuses.find((st) => {
          const key = String(st?.status_key || '').toLowerCase();
          const idStr = String(st?.status_id ?? '');
          const nm1 = String(st?.status_name || '').toLowerCase(); // if present
          const nm2 = String(st?.status || '').toLowerCase(); // your API sample
          // prefer exact key match; accept loose matches as backup
          return (
            key === needle ||
            key.includes(needle) ||
            idStr === statusKeyToken ||
            nm1.includes(needle) ||
            nm2.includes(needle)
          );
        }) || null
      );
    },
    statusDisplayName(st) {
      // prefer status_name, else status, else empty
      return st?.status_name || st?.status || '';
    },
    prettyPermissionName(name = '') {
      // ✅ Stats card: normalize + remove 今月の only when suffix exists
      if (this.isStatsCardPermission(name) || String(name ?? '').startsWith(window.langs('lang.label_7e813b31'))) {
        return this.cleanStatsCardText(name);
      }

      // Supplier label
      if (this.isSupplierPermission(name)) {
        const key = this.extractSupplierKey(name);
        const sm = this.findSupplierByKey(key, this.suppliers || []);
        return sm?.supplier_name || key || name;
      }

      // Status label
      if (this.isStatusPermission(name)) {
        const token = this.extractStatusKeyToken(name);
        const st = this.findStatusByToken(token, this.statuses || []);
        return this.statusDisplayName(st) || token || name;
      }

      // Parentheses style
      const m = String(name).match(/^\s*[（(]\s*([^）)]+)\s*[）)]\s*(.+)$/);
      return m ? m[2].trim() : name;
    },

    normalizeStatsCardPrefix(text) {
      let s = String(text ?? '').trim();

      // Fix broken prefix: window.langs('lang.label_7a24ac4f') -> window.langs('lang.label_aaa58df9')
      if (s.startsWith(window.langs('lang.label_d19a4ab8'))) s = '(' + s;

      // Fix broken prefix: window.langs('lang.label_2254c53c') -> window.langs('lang.label_c214e6b5')
      if (s.startsWith(window.langs('lang.label_00a3725e'))) s = '（' + s;

      // (optional) if someone removed the closing bracket
      if (s.startsWith(window.langs('lang.label_019b55f2')) && !s.startsWith(window.langs('lang.label_d2343d13'))) {
        s = s.replace(/^\(統計カード\s*/, window.langs('lang.label_d2343d13'));
      }
      if (s.startsWith(window.langs('lang.label_25c87a25')) && !s.startsWith(window.langs('lang.label_78bd0117'))) {
        s = s.replace(/^（統計カード\s*/, window.langs('lang.label_78bd0117'));
      }

      return s;
    },

    isStatsCardPermission(rawName) {
      const s = this.normalizeStatsCardPrefix(rawName);
      return s.startsWith(window.langs('lang.label_d2343d13')) || s.startsWith(window.langs('lang.label_78bd0117'));
    },

    cleanThisMonthOnlyWhenHasSuffix(text) {
      const s = String(text ?? '').trim();
      const hasSuffixParen = /\(.+\)$/.test(s) || /（.+）$/.test(s);
      return hasSuffixParen ? s.replace(/今月の/g, '').trim() : s;
    },

    cleanStatsCardText(text) {
      // ✅ IMPORTANT: normalize first, THEN remove 今月の (only when suffix exists)
      const s = this.normalizeStatsCardPrefix(text);
      return this.cleanThisMonthOnlyWhenHasSuffix(s);
    },

    // build cache from availablePermissions (no fetch)
    buildGroupedPermissions() {
      this.groupingReady = false;

      const list = Array.isArray(this.availablePermissions) ? this.availablePermissions : [];
      const kw = (this.permissionSearchKeyword || '').trim().toLowerCase();

      const map = {};
      const suppliers = Array.isArray(this.suppliers) ? this.suppliers : [];
      const statuses = Array.isArray(this.statuses) ? this.statuses : [];

      for (const p of list) {
        const rawName = String(p?.name || '');
        const normalizedName = this.normalizeStatsCardPrefix(rawName);

        // ✅ normalize BEFORE split
        let { group, label } = this.splitPermissionName(normalizedName);
        let finalGroup = group;

        // ✅ Stats card: remove 今月の only when suffix exists
        if (this.isStatsCardPermission(normalizedName) || rawName.startsWith(window.langs('lang.label_7e813b31'))) {
          label = this.cleanThisMonthOnlyWhenHasSuffix(label);
          finalGroup = this.cleanStatsCardText(finalGroup);
        }

        // ✅ also ensure label itself is normalized (prevents window.langs('lang.label_d19a4ab8') from leaking)
        label = this.normalizeStatsCardPrefix(label);
        finalGroup = this.normalizeStatsCardPrefix(finalGroup);

        // --- Supplier: S_ ---
        if (this.isSupplierPermission(rawName)) {
          finalGroup = window.langs('lang.supplier');
          const supplierKey = this.extractSupplierKey(rawName);
          const sm = this.findSupplierByKey(supplierKey, suppliers);
          label = sm?.supplier_name || supplierKey || rawName;
        }

        // --- Status: ST- ---
        if (this.isStatusPermission(rawName)) {
          finalGroup = window.langs('lang.label_ab0d3104');
          const token = this.extractStatusKeyToken(rawName);
          const st = this.findStatusByToken(token, statuses);
          label = this.statusDisplayName(st) || token || rawName;
        }

        if (!finalGroup) finalGroup = window.langs('lang.label_02e915b7');

        if (kw) {
          const searchTarget = (rawName + ' ' + label + ' ' + finalGroup).toLowerCase();
          if (!searchTarget.includes(kw)) {
            continue;
          }
        }

        (map[finalGroup] ||= []).push({ ...p, label });
      }

      for (const g in map) {
        map[g].sort((a, b) => a.label.localeCompare(b.label, 'ja'));
      }

      this.groupedPermissions = Object.keys(map)
        .sort((a, b) => a.localeCompare(b, 'ja'))
        .reverse()
        .map((g) => ({ group: g, items: map[g] }));

      this.groupingReady = true;
    },
    resolvePermissionLabel(id) {
      const list = Array.isArray(this.availablePermissions) ? this.availablePermissions : [];
      const p = list.find((x) => Number(x?.id) === Number(id));
      if (!p) return window.langs('lang.unknown_permission');

      const raw = String(p.name || '');
      const normalized = this.normalizeStatsCardPrefix(raw);

      // ✅ Stats card: normalize + remove 今月の only when suffix exists
      if (this.isStatsCardPermission(normalized) || raw.startsWith(window.langs('lang.label_7e813b31'))) {
        return this.cleanStatsCardText(normalized);
      }

      // Supplier: S_
      if (this.isSupplierPermission(raw)) {
        const suppliers = Array.isArray(this.suppliers) ? this.suppliers : [];
        const key = this.extractSupplierKey(raw);
        const sm = this.findSupplierByKey(key, suppliers);
        return sm?.supplier_name || key || raw;
      }

      // Status: ST-
      if (this.isStatusPermission(raw)) {
        const statuses = Array.isArray(this.statuses) ? this.statuses : [];
        const token = this.extractStatusKeyToken(raw);
        const st = this.findStatusByToken(token, statuses);
        return this.statusDisplayName(st) || token || raw;
      }

      return normalized;
    },

    // optional: clear when modal closes
    clearGroupedPermissions() {
      this.groupingReady = false;
      this.groupedPermissions = [];
      this.permissionSearchKeyword = '';
    },
    // selection helpers (safe + fast)
    isSelected(id) {
      const arr = this.form?.permission_ids;
      if (!Array.isArray(arr)) return false;
      const needle = Number(id);
      return arr.some((v) => Number(v) === needle);
    },
    togglePermission(id) {
      const nid = Number(id);
      if (!Array.isArray(this.form.permission_ids)) this.form.permission_ids = [];
      const idx = this.form.permission_ids.findIndex((v) => Number(v) === nid);
      if (idx === -1) this.form.permission_ids.push(nid);
      else this.form.permission_ids.splice(idx, 1);
    },
    addOrRemoveAllInGroup(grp) {
      if (!grp?.items) return;
      const current = new Set((this.form.permission_ids || []).map((v) => Number(v)));
      if (this.groupAllSelected(grp)) {
        for (const it of grp.items) current.delete(Number(it.id));
      } else {
        for (const it of grp.items) current.add(Number(it.id));
      }
      this.form.permission_ids = Array.from(current);
    },
    groupAllSelected(grp) {
      if (!Array.isArray(grp?.items) || grp.items.length === 0) return false;
      const current = new Set((this.form.permission_ids || []).map((v) => Number(v)));
      return grp.items.every((it) => current.has(Number(it.id)));
    },

    // ------------ helpers ------------
    // --- replace your normalizeListResponse with this ---
    normalizeListResponse(res) {
      const body = res?.data;

      // items extraction
      let items = [];
      if (Array.isArray(body)) items = body;
      else if (Array.isArray(body?.data)) items = body.data;
      else if (Array.isArray(body?.data?.data)) items = body.data.data;

      // meta extraction (supports several shapes)
      const meta =
        body?.data && !Array.isArray(body.data)
          ? body.data
          : typeof body?.meta === 'object'
            ? body.meta
            : typeof body === 'object'
              ? body
              : {};

      // common paginator fields (Laravel: current_page, last_page, per_page, total, from, to)
      const current_page = Number(meta?.current_page) || 1;
      const last_page = Number(meta?.last_page) || 1;

      // per_page fallback = items on this page (works if API omits per_page)
      const per_page = Number(meta?.per_page) || (Array.isArray(items) ? items.length : 0);
      // total fallbacks across common shapes
      const total =
        Number(meta?.total) ??
        Number(meta?.total_count) ??
        Number(meta?.pagination?.total) ??
        (Array.isArray(items) ? items.length : 0);

      // from/to (prefer server; compute if missing)
      const hasFromTo = meta?.from != null && meta?.to != null;
      const from = hasFromTo
        ? Number(meta.from)
        : per_page && total
          ? (current_page - 1) * per_page + (items.length ? 1 : 0)
          : 0;
      const to = hasFromTo ? Number(meta.to) : per_page && total ? Math.min(current_page * per_page, total) : 0;

      return { items, current_page, last_page, per_page, total, from, to };
    },

    async fetchAllPermissions() {
      const allPermissions = [];
      let page = 1,
        lastPage = 1;
      do {
        const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/guard/permissions`, {
          params: { page, per_page: 100 },
        });
        const data = response?.data?.data;
        allPermissions.push(...(data?.data || []));
        lastPage = data?.last_page || 1;
        page++;
      } while (page <= lastPage);
      this.availablePermissions = allPermissions;
      this.recomputePermissionsForFilter();
    },

    async init() {
      this.metricsReady = false;
      const loaderTimeout = setTimeout(() => {
        this.activeModal = 'global_loading';
        this.loadingStartTime = Date.now();
        this.loadingTimer = setInterval(() => {
          this.loadingTime = Math.floor((Date.now() - this.loadingStartTime) / 1000);
        }, 1000);
      }, 300);

      this.loading = true;
      this.loadingMessage = window.langs('lang.label_efe0cb14');
      this.showProgress = true;
      this.loadingProgress = 0;

      try {
        const results = await Promise.allSettled([
          this.fetchAllSuppliers().then(() => {
            this.loadingMessage = window.langs('lang.label_42b7ba59');
            this.loadingProgress = 35;
          }),
          this.fetchAllStatus().then(() => {
            this.loadingMessage = window.langs('lang.label_f0f258fe');
          }),
          this.fetchAllPermissions().then(() => {
            this.buildGroupedPermissions();
            this.loadingMessage = window.langs('lang.label_67bd6922');
            this.loadingProgress = 50;
          }),
          this.loadRoles(1).then(() => {
            this.loadingMessage = window.langs('lang.label_11ec5e9a');
            this.loadingProgress = 85;
          }),
        ]);

        if (!this._modalWatchersBound) {
          this._modalWatchersBound = true;

          const ensureBuilt = () => {
            // build only when we have source data
            if (Array.isArray(this.availablePermissions) && this.availablePermissions.length) {
              this.buildGroupedPermissions();
            } else {
              // wait until availablePermissions arrives, then build once
              const stop = this.$watch('availablePermissions', (v) => {
                if (Array.isArray(v) && v.length) {
                  this.buildGroupedPermissions();
                  if (typeof stop === 'function') stop();
                }
              });
            }
          };

          this.$watch('isAddDialogOpen', (open) => {
            if (open) ensureBuilt();
            else this.clearGroupedPermissions();
          });
          this.$watch('isEditDialogOpen', (open) => {
            if (open) ensureBuilt();
            else this.clearGroupedPermissions();
          });
          this.$watch('permissionSearchKeyword', () => {
            if (this.isAddDialogOpen || this.isEditDialogOpen) {
              this.buildGroupedPermissions();
            }
          });
        }

        const allSucceeded = results.every((r) => r.status === 'fulfilled');
        // ensure dropdown has data after all sources loaded
        this.recomputePermissionsForFilter();
        const elapsedTime = Date.now() - (this.loadingStartTime || Date.now());
        const remainingTime = Math.max(0, 500 - elapsedTime);
        if (remainingTime > 0) await new Promise((r) => setTimeout(r, remainingTime));

        this.loadingProgress = 100;
        await new Promise((r) => setTimeout(r, 200));
        this.activeModal = allSucceeded ? null : 'global_error';
      } catch (e) {
        console.error(window.langs('lang.label_1e038053'), e);
        this.activeModal = 'global_error';
      } finally {
        clearTimeout(loaderTimeout);
        clearInterval(this.loadingTimer);
        this.loading = false;
        this.loadingTime = 0;
        setTimeout(() => {
          this.showProgress = false;
          this.loadingProgress = 0;
        }, 300);
      }
    },

    async loadRoles(page = 1) {
      this.loading = true;
      this.roles = [];

      const params = {
        page,
        keyword: this.searchKeyword,
        permission_name: this.selectedPermission,
      };
      this.metricsReady = false;
      const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/guards?page=${page}`, { params });

      // --- in loadRoles(), after calling normalizeListResponse ---
      const { items, current_page, last_page, per_page, total, from, to } = this.normalizeListResponse(response);

      this.roles = (items || []).map((role) => {
        const perms = Array.isArray(role?.permissions) ? role.permissions : [];

        // build a supplier dictionary for fast lookup
        const suppliers = Array.isArray(this.suppliers) ? this.suppliers : [];

        // map each permission name
        // inside loadRoles() when building permissionLabels:
        const permissionLabels = perms.map((r) => {
          const name = String(r?.name || '');

          const normalized = this.normalizeStatsCardPrefix(name);

          if (this.isStatsCardPermission(normalized) || name.startsWith(window.langs('lang.label_7e813b31'))) {
            return this.cleanStatsCardText(normalized);
          }

          if (this.isSupplierPermission(name)) {
            const key = this.extractSupplierKey(name);
            const sm = this.findSupplierByKey(key, this.suppliers || []);
            return sm?.supplier_name || key;
          }

          if (this.isStatusPermission(name)) {
            const token = this.extractStatusKeyToken(name);
            const st = this.findStatusByToken(token, this.statuses || []);
            return this.statusDisplayName(st) || token;
          }

          return name;
        });

        return {
          no: Number(role?.id) || 0,
          id: Number(role?.id) || 0,
          name: role?.name ?? '',
          permissions: [...new Set(permissionLabels)], // unique
        };
      });

      this.current_page = current_page || page;
      this.last_page_paginate = last_page || 1;
      this.per_page = per_page || 0;

      // caption/progress
      this.pageSize = Number(per_page) > 0 ? Number(per_page) : (items?.length ?? this.roles.length);
      this.totalCount = Number(total) > 0 ? Number(total) : (items?.length ?? this.roles.length);

      // prefer server meta, else compute
      const computedFrom = (this.current_page - 1) * this.pageSize + ((this.roles?.length ?? 0) ? 1 : 0);
      const computedTo = Math.min(this.current_page * this.pageSize, this.totalCount);

      this.showing_from = Number(from) > 0 ? Number(from) : this.totalCount && this.pageSize ? computedFrom : 0;
      this.showing_to = Number(to) > 0 ? Number(to) : this.totalCount && this.pageSize ? computedTo : 0;

      this.loading = false;
      this.metricsReady = true;
    },

    get pageNumbers() {
      return Array.from({ length: this.last_page_paginate }, (_, i) => i + 1);
    },

    async cloneRole(roleId) {
      const result = await window.Swal.fire({
        title: window.langs('lang.label_502fabe3'),
        text: window.langs('lang.label_d9e01ee9'),
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: window.langs('lang.label_b25b160c'),
        cancelButtonText: window.langs('lang.cancel'),
      });
      if (!result.isConfirmed) return;

      try {
        const resp = await window.axios.get(`/api/backend/${tenant.tenant_name}/guards/${roleId}`);
        const role = resp.data?.data || {};
        const payload = {
          name: `${role.name || ''} (コピー)`.trim(),
          permission_ids: (role.permissions || []).map((p) => Number(p.id)).filter(Boolean),
        };
        await window.axios.post(`/api/backend/${tenant.tenant_name}/guards`, payload);
        await window.Swal.fire(window.langs('lang.label_9577ea49'), window.langs('lang.label_ec2fb5ef'), 'success');
        await this.loadRoles(this.current_page || 1);
      } catch (error) {
        if (error?.response?.status === 422) {
          this.formErrors = { permission_ids: null, name: null };
          const errors = error.response.data.errors || {};
          for (const k in errors) this.formErrors[k] = Array.isArray(errors[k]) ? errors[k][0] : errors[k];
          window.Swal.fire({
            icon: 'error',
            title: window.Lang.input_error,
            html: Object.values(errors)
              .map((e) => (Array.isArray(e) ? e[0] : e))
              .join('<br>'),
            confirmButtonText: 'はい',
          });
        } else {
          const errorMsg = error?.response?.data?.message || window.Lang.unexpected_error;
          window.Swal.fire({
            icon: 'error',
            title: window.Lang.error_title,
            text: errorMsg,
            confirmButtonText: 'はい',
          });
          console.error('Error details:', error);
        }
      }
    },

    async addRole() {
      try {
        const cleanForm = { ...this.form, permission_ids: this.form.permission_ids };
        await window.axios.post(`/api/backend/${tenant.tenant_name}/guards`, cleanForm);
        await window.Swal.fire(window.langs('lang.label_0efa980a'), window.langs('lang.label_0f81ca84'), 'success');
        this.isAddDialogOpen = false;
        this.resetForm();
        this.totalCount += 1;
        await this.loadRoles(this.current_page || 1);
      } catch (error) {
        if (error?.response?.status === 422) {
          this.formErrors = { permission_ids: null, name: null };
          const errors = error.response.data.errors || {};
          for (const k in errors) this.formErrors[k] = Array.isArray(errors[k]) ? errors[k][0] : errors[k];
          window.Swal.fire({
            icon: 'error',
            title: window.Lang.input_error,
            html: Object.values(errors)
              .map((e) => (Array.isArray(e) ? e[0] : e))
              .join('<br>'),
            confirmButtonText: 'はい',
          }).then(() => setTimeout(() => (this.isAddDialogOpen = true), 50));
        } else {
          const errorMsg = error?.response?.data?.message || window.Lang.unexpected_error;
          window.Swal.fire({
            icon: 'error',
            title: window.Lang.error_title,
            text: errorMsg,
            confirmButtonText: 'はい',
          }).then(() => setTimeout(() => (this.isAddDialogOpen = true), 50));
          console.error('Error details:', error);
        }
      }
    },

    openAddDialog() {
      this.resetForm();
      this.isAddDialogOpen = true;
      this.isLoadingModal = true;
      setTimeout(() => {
        this.isLoadingModal = false;
      }, 400); // Cute artificial delay to show the nice skeleton/spinner
    },

    async editRole(roleId) {
      try {
        this.resetForm();
        this.formErrors = {};
        this.isEditDialogOpen = true; // Open early!
        this.isLoadingModal = true; // Start loading state

        // Wait at least 400ms to show the cute spinner (Promise.all with the actual request)
        const [response] = await Promise.all([
          window.axios.get(`/api/backend/${tenant.tenant_name}/guards/${roleId}`),
          new Promise((r) => setTimeout(r, 400)),
        ]);

        const role = response.data.data;
        this.form = {
          name: role?.name || '',
          permission_ids: (role?.permissions || []).map((p) => p.id),
        };
        this.selectedRole = role;
        this.isLoadingModal = false;
      } catch (error) {
        this.isLoadingModal = false;
        this.isEditDialogOpen = false;
        console.error(window.langs('lang.label_c56e3850'), error);
        window.Swal.fire(
          window.langs('lang.error_title'),
          window.Lang.fetch_failed.replace(':name', window.langs('lang.role')),
          'error',
        );
      }
    },

    async updateRole() {
      try {
        const cleanForm = { ...this.form, permission_ids: this.form.permission_ids, _method: 'PUT' };
        await window.axios.post(`/api/backend/${tenant.tenant_name}/guards_role/${this.selectedRole.id}`, cleanForm);
        await window.Swal.fire(window.langs('lang.label_5cd7afcf'), window.langs('lang.label_9475fb8f'), 'success');
        this.isEditDialogOpen = false;
        this.resetForm();
        this.loadRoles(this.current_page || 1);
      } catch (error) {
        if (error?.response?.status === 422) {
          this.formErrors = { permission_ids: null, name: null };
          const errors = error.response.data.errors || {};
          for (const k in errors) this.formErrors[k] = Array.isArray(errors[k]) ? errors[k][0] : errors[k];
          window.Swal.fire({
            icon: 'error',
            title: window.Lang.input_error,
            html: Object.values(errors)
              .map((e) => (Array.isArray(e) ? e[0] : e))
              .join('<br>'),
            confirmButtonText: 'はい',
          }).then(() => setTimeout(() => (this.isEditDialogOpen = true), 50));
        } else {
          const errorMsg = error?.response?.data?.message || window.Lang.unexpected_error;
          window.Swal.fire({ icon: 'error', title: window.Lang.update_error, text: errorMsg });
          console.error(window.langs('lang.label_bbbc2bf1'), error);
        }
      }
    },

    async deleteRole(roleId) {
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
        await window.axios.post(`/api/backend/${tenant.tenant_name}/guards/${roleId}`, { _method: 'DELETE' });
        this.roles = this.roles.filter((u) => u.id !== roleId);
        // Update total and, if page is now empty, go back a page
        this.totalCount = Math.max(0, this.totalCount - 1);

        if (this.showingNow === 0 && this.current_page > 1) {
          // current page became empty — step back a page and reload
          await this.loadRoles(this.current_page - 1);
        } else {
          // Otherwise, reload the same page to fill the gap from the next record
          await this.loadRoles(this.current_page);
        }
        await window.Swal.fire(window.langs('lang.label_30830320'), window.langs('lang.label_d6003c83'), 'success');
      } catch (error) {
        console.error(window.langs('lang.label_261a3b03'), error);
        window.Swal.fire(window.langs('lang.error_title'), window.Lang.unexpected_error, 'error');
      }
    },

    resetForm() {
      this.form = { name: '', permission_ids: [] };
      this.formErrors = { name: null, permission_ids: null };
    },

    getRoleClass(role) {
      return (
        {
          管理者: 'bg-purple-100 text-purple-800',
          サプライヤー: 'bg-blue-100 text-blue-800',
          USER: 'bg-gray-100 text-gray-800',
        }[role] || 'bg-gray-100 text-gray-800'
      );
    },

    getPermissionClass(permission) {
      const p = String(permission ?? '');

      // exact matches first
      const exact = {
        管理者: 'bg-purple-100 text-purple-800',
        サプライヤー: 'bg-red-100 text-red-800',
        USER: 'bg-blue-100 text-blue-800',
        マスター: 'bg-gray-100 text-gray-800',
      };
      if (exact[p]) return exact[p];

      // pattern-based categories
      if (p.includes(window.langs('lang.label_2634413c'))) {
        // ✅ Approval-related
        return 'bg-amber-100 text-amber-800';
      }

      // (optional) other useful patterns
      if (p.includes(window.langs('lang.col_status'))) return 'bg-sky-100 text-sky-800';
      if (p.includes(window.langs('lang.label_be3cfd5c')) || p.includes('DL')) return 'bg-emerald-100 text-emerald-800';
      if (p.includes(window.langs('lang.csv_import'))) return 'bg-lime-100 text-lime-800';

      return 'bg-gray-100 text-gray-800';
    },

    changePage(page) {
      if (page > 0 && page <= this.last_page_paginate) this.loadRoles(page);
    },

    addPermission(id) {
      if (!this.form.permission_ids.includes(id)) this.form.permission_ids.push(id);
    },
    removePermission(id) {
      this.form.permission_ids = this.form.permission_ids.filter((p) => p !== id);
    },

    clear() {
      this.searchKeyword = '';
      this.selectedRole = 'all';
      this.selectedPermission = 'all';
      this.current_page = 1;

      this.formErrors = {};
      this.csvImportMessage = '';
      this.csvImportSuccess = false;
      this.csvImportSummary = null;
      this.csvImportFile = null;

      this.loadRoles(1);
    },
  };
}
