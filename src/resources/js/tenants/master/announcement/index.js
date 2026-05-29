import '../../bootstrap';

export default function master_announcements_index(initialProductMainCategoryId = null) {
  return {
    activeModal: 'global_loading',
    isAddDialogOpen: false,
    isEditDialogOpen: false,

    // list & paging
    announcements: [],
    last_page: 1,
    last_page_paginate: 1,
    per_page: 0,
    current_page: 1,
    loading: false,

    // filters
    searchKeyword: '',
    productMainCategoryId: initialProductMainCategoryId,

    // caption metrics
    totalCount: 0,
    pageSize: 0,
    get showingNow() {
      return Array.isArray(this.announcements) ? this.announcements.length : 0;
    },
    get showingFrom() {
      if (!this.totalCount || !this.pageSize) return 0;
      return (this.current_page - 1) * this.pageSize + (this.showingNow ? 1 : 0);
    },
    get showingTo() {
      return Math.min(this.current_page * this.pageSize, this.totalCount);
    },
    storeGroups: [],
    users: [],
    filterStoreGroupId: '',
    get filteredUsers() {
      if (!this.filterStoreGroupId || this.filterStoreGroupId === 'all') return this.users;
      return this.users.filter((user) => {
        return (user.stores || []).some(
          (item) => item.store && item.store.store_group_store_group_id == this.filterStoreGroupId,
        );
      });
    },
    get storeGroupOptions() {
      const options = { all: '全て' };
      if (Array.isArray(this.storeGroups)) {
        this.storeGroups.forEach((g) => {
          options[g.store_group_id] = g.group_name;
        });
      }
      return options;
    },
    get storeGroupSelectionOptions() {
      const options = {};
      if (Array.isArray(this.storeGroups)) {
        this.storeGroups.forEach((g) => {
          options[g.store_group_id] = g.group_name;
        });
      }
      return options;
    },
    get userOptions() {
      // Filter the user list by selected store group.
      // IMPORTANT: changing the store group must NOT auto-select users.
      const options = {};
      const targetUsers = this.filteredUsers;
      if (Array.isArray(targetUsers)) {
        targetUsers.forEach((u) => {
          options[u.id] = u.user_name;
        });
      }
      return options;
    },

    // form
    formErrors: {},
    form: {
      title: '',
      content: '',
      importance: 'normal',
      target_type: 'everyone',
      store_group_ids: [],
      user_ids: [],
      is_published: true,
      start_date: '',
      end_date: '',
      send_notification: false,
      deleted_attachment_paths: [],
    },
    selectedAnnouncement: null,

    // ---------- lifecycle ----------
    async init() {
      this.loading = true;
      this.activeModal = 'global_loading';

      try {
        await Promise.all([this.loadAnnouncements(), this.loadStoreGroups(), this.loadUsers()]);
        this.activeModal = null;
      } catch (error) {
        console.error('Failed to initialize announcement master:', error);
        this.activeModal = 'global_error';
      } finally {
        this.loading = false;
      }
    },

    // ---------- API ----------
    async loadAnnouncements(page = 1) {
      this.loading = true;
      const params = {
        page,
        keyword: this.searchKeyword,
        product_main_category_id: this.productMainCategoryId,
        master: true,
      };
      try {
        const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/announcements`, { params });
        const body = response?.data;
        const items = body?.data?.data || body?.data || [];
        const meta = body?.data || body || {};

        this.announcements = items.map((item) => {
          let dateDisplay = '-';
          if (item.start_date || item.end_date) {
            const formatDate = (dateStr) => {
              if (!dateStr) return '...';
              // dateStr is already sent strictly as YYYY-MM-DDTHH:mm:ss in JST
              return String(dateStr).replace('T', ' ').substring(0, 16).replace(/-/g, '/');
            };

            if (item.start_date && item.end_date) {
              dateDisplay = `${formatDate(item.start_date)} ～ ${formatDate(item.end_date)}`;
            } else if (item.start_date) {
              dateDisplay = `${formatDate(item.start_date)} ～`;
            } else {
              dateDisplay = `～ ${formatDate(item.end_date)}`;
            }
          }
          return {
            ...item,
            published_at_display: dateDisplay,
          };
        });

        this.current_page = meta.current_page || page;
        this.last_page_paginate = meta.last_page || 1;
        this.per_page = meta.per_page || items.length;
        this.totalCount = meta.total || items.length;
        this.pageSize = this.per_page;
      } catch (error) {
        console.error('Failed to load announcements:', error);
      } finally {
        this.loading = false;
      }
    },

    async loadStoreGroups() {
      try {
        const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/stores_group?per_page=all`);
        this.storeGroups = response?.data?.data || [];
        //console.log(this.storeGroups);
      } catch (error) {
        console.error('Failed to load store groups:', error);
      }
    },

    async loadUsers() {
      try {
        const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/users?per_page=all`);
        this.users = response?.data?.data || [];
        //console.log(this.users);
      } catch (error) {
        console.error('Failed to load users:', error);
      }
    },

    openAddModal() {
      this.resetForm();
      this.isAddDialogOpen = true;
    },

    // ---------- CRUD ----------
    async saveAnnouncement() {
      this.loading = true;
      try {
        const fd = this._buildFormData(this.$refs.attachmentInput);
        await window.axios.post(`/api/backend/${tenant.tenant_name}/announcements`, fd, {
          headers: { 'Content-Type': 'multipart/form-data' },
        });
        await window.Swal.fire(window.langs('lang.label_0efa980a'), '', 'success');
        this.isAddDialogOpen = false;
        this.resetForm();
        await this.loadAnnouncements(1);
      } catch (error) {
        this.handleError(error, 'add');
      } finally {
        this.loading = false;
      }
    },

    async editAnnouncement(announcementId) {
      try {
        this.resetForm();
        const response = await window.axios.get(`/api/backend/${tenant.tenant_name}/announcements/${announcementId}`);
        const data = response?.data?.data;
        this.form = {
          title: data.title || '',
          content: data.content || '',
          importance: data.importance || 'normal',
          target_type: data.target_type || 'everyone',
          store_group_ids: data.target_type === 'store_group' ? data.store_group_ids || [] : [],
          user_ids: data.target_type === 'user' ? data.user_ids || [] : [],
          is_published: data.is_published,
          start_date: data.start_date ? data.start_date.substring(0, 16).replace('T', ' ') : '',
          end_date: data.end_date ? data.end_date.substring(0, 16).replace('T', ' ') : '',
          send_notification: data.send_notification ?? false,
        };
        this.selectedAnnouncement = data;
        this.isEditDialogOpen = true;
      } catch (error) {
        console.error('Failed to fetch announcement details:', error);
      }
    },

    async updateAnnouncement() {
      this.loading = true;
      try {
        const fd = this._buildFormData(this.$refs.editAttachmentInput);
        fd.append('_method', 'PUT');
        await window.axios.post(
          `/api/backend/${tenant.tenant_name}/announcements/${this.selectedAnnouncement.announcement_id}`,
          fd,
          { headers: { 'Content-Type': 'multipart/form-data' } },
        );
        await window.Swal.fire(window.langs('lang.label_5cd7afcf'), '', 'success');
        this.isEditDialogOpen = false;
        this.resetForm();
        await this.loadAnnouncements(this.current_page);
      } catch (error) {
        this.handleError(error, 'edit');
      } finally {
        this.loading = false;
      }
    },

    async deleteAnnouncement(announcementId) {
      const result = await window.Swal.fire({
        title: window.Lang.delete_question2,
        text: window.Lang.action_cannot_be_undone,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        confirmButtonText: window.Lang.yes_delete,
        cancelButtonText: window.Lang.cancel,
      });
      if (!result.isConfirmed) return;

      try {
        await window.axios.delete(`/api/backend/${tenant.tenant_name}/announcements/${announcementId}`);
        await window.Swal.fire(window.langs('lang.label_30830320'), '', 'success');
        await this.loadAnnouncements(this.current_page);
      } catch (error) {
        console.error('Failed to delete announcement:', error);
      }
    },

    // ---------- Helpers ----------
    resetTargets() {
      this.form.store_group_ids = [];
      this.form.user_ids = [];
      this.filterStoreGroupId = 'all';
    },

    resetForm() {
      if (this.$refs.attachmentInput) this.$refs.attachmentInput.value = '';
      if (this.$refs.fileText) this.$refs.fileText.innerText = '選択されていません';
      if (this.$refs.editAttachmentInput) this.$refs.editAttachmentInput.value = '';
      if (this.$refs.editFileText) this.$refs.editFileText.innerText = '選択されていません';

      this.form = {
        title: '',
        content: '',
        importance: 'normal',
        target_type: 'everyone',
        store_group_ids: [],
        user_ids: [],
        is_published: true,
        start_date: '',
        end_date: '',
        send_notification: false,
        deleted_attachment_paths: [],
      };
      this.formErrors = {};
      this.filterStoreGroupId = 'all';
      this.selectedAnnouncement = null;
    },

    removeExistingAttachment(att) {
      if (!this.form.deleted_attachment_paths) {
        this.form.deleted_attachment_paths = [];
      }
      this.form.deleted_attachment_paths.push(att.path);

      if (this.selectedAnnouncement && this.selectedAnnouncement.attachment_urls) {
        this.selectedAnnouncement.attachment_urls = this.selectedAnnouncement.attachment_urls.filter(
          (a) => a.url !== att.url,
        );
      }
    },

    /**
     * Build a FormData object from the current form state + optional file input ref.
     * @param {HTMLInputElement|undefined} fileInputEl
     */
    _buildFormData(fileInputEl) {
      const fd = new FormData();
      const appendIfDefined = (key, val) => {
        if (val === null || val === undefined) return;
        if (Array.isArray(val)) {
          val.forEach((v) => fd.append(`${key}[]`, v));
        } else {
          fd.append(key, val);
        }
      };
      appendIfDefined('title', this.form.title);
      appendIfDefined('content', this.form.content);
      appendIfDefined('importance', this.form.importance);
      appendIfDefined('target_type', this.form.target_type);
      appendIfDefined('store_group_ids', this.form.store_group_ids);
      appendIfDefined('user_ids', this.form.user_ids);
      fd.append('is_published', this.form.is_published ? '1' : '0');
      fd.append('send_notification', this.form.send_notification ? '1' : '0');
      appendIfDefined('start_date', this.form.start_date || null);
      appendIfDefined('end_date', this.form.end_date || null);
      appendIfDefined('deleted_attachment_paths', this.form.deleted_attachment_paths);

      // Attach files
      if (fileInputEl && fileInputEl.files) {
        Array.from(fileInputEl.files).forEach((file) => fd.append('attachments[]', file));
      }

      return fd;
    },

    handleError(error, type) {
      if (error?.response?.status === 422) {
        this.formErrors = {};
        const errors = error.response.data.formattedErrors || {};
        for (const key in errors) this.formErrors[key] = errors[key].message;

        window.Swal.fire({
          icon: 'error',
          title: window.Lang.input_error,
          html: Object.values(errors)
            .map((e) => e.message)
            .join('<br>'),
        }).then(() =>
          setTimeout(() => {
            if (type === 'add') this.isAddDialogOpen = true;
            else this.isEditDialogOpen = true;
          }, 50),
        );
      } else {
        console.error('An error occurred:', error);
      }
    },

    changePage(page) {
      if (page > 0 && page <= this.last_page_paginate) this.loadAnnouncements(page);
    },

    clear() {
      this.searchKeyword = '';
      this.loadAnnouncements(1);
    },
  };
}
