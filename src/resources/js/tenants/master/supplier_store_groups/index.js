// resources/js/tenant/back/master_supplier_store_groups_index.js
// import '../../bootstrap';

export function init() {
  // reserved for later
}

// Default form structures
const addDefaults = () => ({
  supplier_id: '',
  group_name: '',
  note: '',
  store_ids_array: [],
});

const editDefaults = () => ({
  supplier_store_group_id: '',
  supplier: null,
  group_name: '',
  note: '',
  store_ids_array: [],
});

export default function master_supplier_store_groups_index() {
  return {
    activeModal: 'global_loading',
    // ===== UI flags =====
    isAddDialogOpen: false,
    isEditDialogOpen: false,
    isCsvImportOpen: false,
    csvInputKey: 0,

    // ===== List/Paging/Search =====
    searchKeyword: '',
    groups: [],
    suppliers: [],
    stores: [],
    storeSearchAdd: '',
    storeSearchEdit: '',
    last_page: 1,
    per_page: 15,
    current_page: 1,
    last_page_paginate: 1,
    loading: false,

    // ===== Forms =====
    formAdd: addDefaults(),
    formEdit: editDefaults(),
    formErrorsAdd: {},
    formErrorsEdit: {},

    // ===== CSV =====
    csvFile: null,
    csvPreview: false,
    csvUploading: false,
    csvUploadStatus: null,
    csvExportLoading: false,

    // ===== Pagination computed =====
    totalCount: 0,
    pageSize: 0,

    normalizeStoreSearchText(v) {
      return String(v ?? '')
        .trim()
        .toLowerCase();
    },
    get filteredStoresAdd() {
      const q = this.normalizeStoreSearchText(this.storeSearchAdd);
      if (!q) return this.stores || [];
      return (this.stores || []).filter((s) => {
        const hay = `${s?.store_cd ?? ''} ${s?.store_name ?? ''}`.toLowerCase();
        return hay.includes(q);
      });
    },
    get filteredStoresEdit() {
      const q = this.normalizeStoreSearchText(this.storeSearchEdit);
      if (!q) return this.stores || [];
      return (this.stores || []).filter((s) => {
        const hay = `${s?.store_cd ?? ''} ${s?.store_name ?? ''}`.toLowerCase();
        return hay.includes(q);
      });
    },

    get showingNow() {
      return Array.isArray(this.groups) ? this.groups.length : 0;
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

    // ===== Lifecycle =====
    async init() {
      this.loading = true;
      this.loadingMessage = window.langs('lang.label_4e797f9d') || 'データを読み込んでいます...';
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
          this.loadGroups(1).then(() => {
            this.loadingProgress = 40;
          }),
          this.loadSuppliers().then(() => {
            this.loadingProgress = 60;
          }),
          this.loadStores().then(() => {
            this.loadingProgress = 80;
          }),
        ]);

        const allSucceeded = results.every((r) => r.status === 'fulfilled');

        results.forEach((r, i) => {
          if (r.status === 'rejected') {
            console.error(`タスク ${i} が失敗しました:`, r.reason);
          }
        });

        this.loadingMessage = window.langs('lang.label_7ddef8fc') || '初期化中...';
        this.loadingProgress = 90;

        // Watch modals
        this.$watch('isAddDialogOpen', (v) => {
          if (v) {
            this.formAdd = addDefaults();
            this.formErrorsAdd = {};
            this.storeSearchAdd = '';
          }
        });
        this.$watch('isEditDialogOpen', (v) => {
          if (!v) {
            this.formEdit = editDefaults();
            this.formErrorsEdit = {};
            this.storeSearchEdit = '';
          }
        });
        this.$watch('isCsvImportOpen', (v) => {
          if (!v) {
            this.csvFile = null;
            this.csvPreview = false;
            this.csvUploading = false;
            this.csvUploadStatus = null;
            this.csvInputKey++;
          }
        });

        const elapsedTime = Date.now() - (this.loadingStartTime || Date.now());
        const remainingTime = Math.max(0, 500 - elapsedTime);

        if (remainingTime > 0) {
          await new Promise((resolve) => setTimeout(resolve, remainingTime));
        }

        this.loadingProgress = 100;
        this.loadingMessage = window.langs('lang.label_46f58c04') || '完了';

        await new Promise((resolve) => setTimeout(resolve, 200));

        this.activeModal = allSucceeded ? null : 'global_error';
      } catch (error) {
        console.error(window.langs('lang.label_181038ff') || '初期化エラー', error);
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

    // ===== API: List Groups =====
    async loadGroups(page = 1) {
      this.loading = true;
      try {
        const params = {
          page,
          keyword: this.searchKeyword || '',
          _t: Date.now(),
        };
        const url = `/api/backend/${tenant.tenant_name}/supplier-store-groups`;
        const res = await window.axios.get(url, { params });

        const p = res?.data?.data || {};
        const rows = Array.isArray(p) ? p : (p?.data || []);

        this.groups = rows.map((g) => ({
          supplier_store_group_id: g?.supplier_store_group_id,
          supplier: g?.supplier || {},
          group_name: g?.group_name ?? '',
          stores_count: g?.stores_count ?? 0,
          note: g?.note ?? '',
        }));

        this.current_page = Number(p?.current_page ?? 1);
        this.last_page_paginate = Number(p?.last_page ?? 1);
        this.per_page = Number(p?.per_page ?? 0);

        this.pageSize = this.per_page || rows.length;
        this.totalCount = Number(p?.total ?? 0) || rows.length;
      } catch (error) {
        console.error('Failed to load groups:', error);

        await window.Swal.fire({
          icon: 'error',
          title: 'エラー',
          text: 'グループの読み込みに失敗しました',
          confirmButtonText: 'OK',
        });
      } finally {
        this.loading = false;
      }
    },

    // ===== API: Load Suppliers =====
    async loadSuppliers() {
      try {
        // Load all suppliers
        const url = `/api/backend/${tenant.tenant_name}/suppliers`;
        const res = await window.axios.get(url, { params: { per_page: 'all' } });

        const p = res?.data?.data || {};
        const rows = p?.data || p || [];

        // Load all existing groups to find which suppliers already have groups
        const groupsUrl = `/api/backend/${tenant.tenant_name}/supplier-store-groups`;
        const groupsRes = await window.axios.get(groupsUrl, { params: { per_page: 'all' } });

        const groupsData = groupsRes?.data?.data || {};
        const groups = groupsData?.data || groupsData || [];

        // Create a Set of supplier IDs that already have groups
        const usedSupplierIds = new Set(
          groups.map((g) => g?.supplier?.supplier_id || g?.supplier_supplier_id).filter(Boolean),
        );

        // Filter out suppliers that already have groups
        this.suppliers = rows
          .filter((s) => !usedSupplierIds.has(s?.supplier_id))
          .map((s) => ({
            supplier_id: s?.supplier_id,
            supplier_name: s?.supplier_name ?? '',
          }));
      } catch (error) {
        console.error('Failed to load suppliers:', error);
      }
    },

    // ===== API: Load Stores =====
    async loadStores() {
      try {
        const url = `/api/backend/${tenant.tenant_name}/stores`;
        const res = await window.axios.get(url, { params: { per_page: 'all' } });

        const p = res?.data?.data || {};
        const rows = p?.data || p || [];

        this.stores = rows.map((s) => ({
          store_id: s?.store_id,
          store_cd: s?.store_cd ?? '',
          store_name: s?.store_name ?? '',
        }));
      } catch (error) {
        console.error('Failed to load stores:', error);
      }
    },

    // ===== API: Add Group =====
    async addGroup() {
      this.formErrorsAdd = {};

      // Validation
      if (!this.formAdd.supplier_id) {
        this.formErrorsAdd.supplier_id = '業者を選択してください';
        return;
      }
      if (!this.formAdd.group_name || this.formAdd.group_name.trim() === '') {
        this.formErrorsAdd.group_name = 'グループ名を入力してください';
        return;
      }

      try {
        const url = `/api/backend/${tenant.tenant_name}/supplier-store-groups`;
        const payload = {
          supplier_id: this.formAdd.supplier_id,
          group_name: this.formAdd.group_name.trim(),
          note: this.formAdd.note?.trim() || '',
          store_ids_array: this.formAdd.store_ids_array || [],
        };

        await window.axios.post(url, payload);

        this.isAddDialogOpen = false;
        await this.loadGroups(this.current_page);

        await window.Swal.fire({
          icon: 'success',
          title: '登録完了',
          text: '納品先店舗グループを登録しました',
          confirmButtonText: 'OK',
          timer: 2000,
        });
      } catch (error) {
        console.error('Failed to add group:', error);

        const errors = error?.response?.data?.errors || {};
        if (Object.keys(errors).length > 0) {
          this.formErrorsAdd = errors;
        } else {
          const message = error?.response?.data?.message || 'グループの登録に失敗しました';

          await window.Swal.fire({
            icon: 'error',
            title: 'エラー',
            text: message,
            confirmButtonText: 'OK',
          });
        }
      }
    },

    // ===== API: Open Edit =====
    async openEdit(groupId) {
      try {
        const url = `/api/backend/${tenant.tenant_name}/supplier-store-groups/${groupId}`;
        const res = await window.axios.get(url);

        const group = res?.data?.data || {};

        // Map store assignments to array of store IDs
        const storeIds = (group?.store_assignments || [])
          .filter((sa) => sa?.store_store_id)
          .map((sa) => sa.store_store_id);

        this.formEdit = {
          supplier_store_group_id: group?.supplier_store_group_id,
          supplier: group?.supplier || {},
          group_name: group?.group_name ?? '',
          note: group?.note ?? '',
          store_ids_array: storeIds,
        };
        this.formErrorsEdit = {};
        this.isEditDialogOpen = true;
      } catch (error) {
        console.error('Failed to load group:', error);

        await window.Swal.fire({
          icon: 'error',
          title: 'エラー',
          text: 'グループの読み込みに失敗しました',
          confirmButtonText: 'OK',
        });
      }
    },

    // ===== API: Update Group =====
    async updateGroup() {
      this.formErrorsEdit = {};

      if (!this.formEdit.group_name || this.formEdit.group_name.trim() === '') {
        this.formErrorsEdit.group_name = 'グループ名を入力してください';
        return;
      }

      try {
        const url = `/api/backend/${tenant.tenant_name}/supplier-store-groups/${this.formEdit.supplier_store_group_id}`;
        const payload = {
          group_name: this.formEdit.group_name.trim(),
          note: this.formEdit.note?.trim() || '',
          store_ids_array: this.formEdit.store_ids_array || [],
        };

        await window.axios.put(url, payload);

        this.isEditDialogOpen = false;
        await this.loadGroups(this.current_page);

        await window.Swal.fire({
          icon: 'success',
          title: '更新完了',
          text: '納品先店舗グループを更新しました',
          confirmButtonText: 'OK',
          timer: 2000,
        });
      } catch (error) {
        console.error('Failed to update group:', error);
        const errors = error?.response?.data?.errors || {};
        if (Object.keys(errors).length > 0) {
          this.formErrorsEdit = errors;
        } else {
          const message = error?.response?.data?.message || 'グループの更新に失敗しました';

          await window.Swal.fire({
            icon: 'error',
            title: 'エラー',
            text: message,
            confirmButtonText: 'OK',
          });
        }
      }
    },

    // ===== API: Delete Group =====
    async deleteGroup(groupId) {
      const result = await window.Swal.fire({
        title: '確認',
        text: '本当にこの納品先店舗グループを削除しますか？',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'はい、削除します',
        cancelButtonText: 'キャンセル',
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#6b7280',
      });

      if (!result.isConfirmed) {
        return;
      }

      try {
        const url = `/api/backend/${tenant.tenant_name}/supplier-store-groups/${groupId}`;
        await window.axios.delete(url);

        await window.Swal.fire({
          icon: 'success',
          title: '削除完了',
          text: '納品先店舗グループを削除しました',
          confirmButtonText: 'OK',
        });

        await this.loadGroups(this.current_page);
      } catch (error) {
        console.error('Failed to delete group:', error);
        const message = error?.response?.data?.message || 'グループの削除に失敗しました';

        await window.Swal.fire({
          icon: 'error',
          title: 'エラー',
          text: message,
          confirmButtonText: 'OK',
        });
      }
    },

    // ===== CSV: Upload =====
    async uploadCsv() {
      if (!this.csvFile) {
        await window.Swal.fire({
          icon: 'warning',
          title: '警告',
          text: 'CSVファイルを選択してください',
          confirmButtonText: 'OK',
        });
        return;
      }

      this.csvUploading = true;
      this.csvUploadStatus = null;

      try {
        const formData = new FormData();
        formData.append('import_supplier_store_group', this.csvFile);
        if (this.csvPreview) {
          formData.append('preview', '1');
        }

        const url = `/api/backend/${tenant.tenant_name}/supplier-store-group/import_supplier_store_group`;
        const res = await window.axios.post(url, formData, {
          headers: { 'Content-Type': 'multipart/form-data' },
        });

        const data = res?.data?.data || {};

        this.csvUploadStatus = {
          success: true,
          summary: data?.summary || {},
          skipped_details: data?.skipped_details || [],
        };

        if (!this.csvPreview) {
          await window.Swal.fire({
            icon: 'success',
            title: 'インポート完了',
            text: 'CSVインポートが完了しました',
            confirmButtonText: 'OK',
            timer: 2000,
          });
          await this.loadGroups(1);
          this.isCsvImportOpen = false;
        } else {
          await window.Swal.fire({
            icon: 'info',
            title: 'プレビューモード',
            text: 'データは保存されていません',
            confirmButtonText: 'OK',
          });
        }
      } catch (error) {
        console.error('CSV upload failed:', error);
        const message = error?.response?.data?.message || 'CSVインポートに失敗しました';

        this.csvUploadStatus = {
          success: false,
          message: message,
        };

        await window.Swal.fire({
          icon: 'error',
          title: 'エラー',
          text: message,
          confirmButtonText: 'OK',
        });
      } finally {
        this.isCsvImportOpen = false;
        this.csvUploading = false;
      }
    },

    // ===== CSV: Export =====
    async downloadCsv() {
      this.csvExportLoading = true;
      try {
        const params = {
          keyword: this.searchKeyword || '',
        };
        const url = `/api/backend/${tenant.tenant_name}/supplier-store-group/export-csv`;

        const res = await window.axios.get(url, {
          params,
          responseType: 'blob',
        });

        const blob = new Blob([res.data], { type: 'text/csv; charset=Shift_JIS' });
        const link = document.createElement('a');
        link.href = window.URL.createObjectURL(blob);
        link.download = `supplier_store_groups_${new Date().toISOString().slice(0, 10)}.csv`;
        link.click();

        await window.Swal.fire({
          icon: 'success',
          title: 'エクスポート完了',
          text: 'CSVエクスポートが完了しました',
          confirmButtonText: 'OK',
          timer: 2000,
        });
      } catch (error) {
        console.error('CSV export failed:', error);

        await window.Swal.fire({
          icon: 'error',
          title: 'エラー',
          text: 'CSVエクスポートに失敗しました',
          confirmButtonText: 'OK',
        });
      } finally {
        this.csvExportLoading = false;
      }
    },

    // ===== Utility: Clear filters =====
    clear() {
      this.searchKeyword = '';
      this.loadGroups(1);
    },

    // ===== Pagination (layouts/paginate.blade.php calls `changePage`) =====
    async changePage(page) {
      const p = Number(page);
      if (p < 1 || p > this.last_page_paginate) return;
      await this.loadGroups(p);
    },
  };
}

// Auto-register
if (typeof window !== 'undefined') {
  window.master_supplier_store_groups_index = master_supplier_store_groups_index;
}
