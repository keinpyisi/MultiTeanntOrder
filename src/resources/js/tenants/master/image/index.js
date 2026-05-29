import '../../bootstrap';

export function init() {}

export default function master_images_index() {
  return {
    activeModal: null, // 'create' | 'edit' | null
    fullscreenImage: null, // Image object for full screen view
    loading: false,
    images: [],

    // Pagination & Sorting
    totalCount: 0,
    pageSize: 10,
    current_page: 1,
    last_page: 1,
    sortCol: 'created_at',
    sortAsc: false, // desc by default

    // Filters
    ft: {
      keyword: '',
    },

    // Form Data
    form: {
      image_id: null,
      image_filename: '',
      image_file: null,
      // Display only helpers
      previewUrl: null,
      existingPath: null,
    },
    formErrors: {},
    processing: false,

    async init() {
      await this.fetchImages();
    },

    async fetchImages(page = 1) {
      this.loading = true;
      try {
        const params = {
          page,
          //per_page: this.pageSize,
          keyword: this.ft.keyword,
          sort_by: this.sortCol,
          sort_order: this.sortAsc ? 'asc' : 'desc',
        };

        const res = await window.axios.get(`/api/backend/${tenant.tenant_name}/images`, { params });

        const data = res.data.data; // Paginator structure
        this.images = data.data;
        this.totalCount = data.total;
        this.current_page = data.current_page;
        this.last_page = data.last_page;
      } catch (e) {
        console.error('Failed to fetch images', e);
        window.Swal.fire({
          icon: 'error',
          title: window.langs('lang.label_1749cc80'),
          showConfirmButton: false,
          timer: 3000,
        });
      } finally {
        this.loading = false;
      }
    },

    applySearch() {
      this.fetchImages(1);
    },

    clearSearch() {
      this.ft.keyword = '';
      this.fetchImages(1);
    },

    openFullscreen(image) {
      this.fullscreenImage = image;
    },

    closeFullscreen() {
      this.fullscreenImage = null;
    },

    // Modal Operations
    openAdd() {
      this.resetForm();
      this.activeModal = 'create'; // Using 'create' implies same modal structure as 'edit' usually
    },

    openEdit(image) {
      this.resetForm();
      this.form.image_id = image.image_id;
      this.form.image_filename = image.image_filename;
      this.form.existingPath = image.dl_file; // or main_img

      // Determine preview URL
      // If dl_file starts with db:, it's sqlite virtual path, we need to construct url
      // If it's http/https/relative, use as is.
      // The API usually returns a full_path or similar if we asked for it, but here we might just use /tenant/path logic
      this.form.previewUrl = this.getImageUrl(image);

      this.activeModal = 'edit';
    },

    closeModal() {
      this.activeModal = null;
      this.resetForm();
    },

    resetForm() {
      this.form = {
        image_id: null,
        image_filename: '',
        image_file: null,
        previewUrl: null,
        existingPath: null,
      };
      this.formErrors = {};

      // Reset file input if exists
      if (this.$refs.fileInput) {
        this.$refs.fileInput.value = '';
      }
    },

    // File Handling
    handleFileChange(e) {
      const file = e.target.files[0];
      if (!file) return;

      this.form.image_file = file;
      this.form.previewUrl = URL.createObjectURL(file);

      // Auto-fill filename if empty
      if (!this.form.image_filename) {
        const name = file.name.substring(0, file.name.lastIndexOf('.')) || file.name;
        this.form.image_filename = name;
      }
    },

    handleDrop(e) {
      const file = e.dataTransfer.files[0];
      if (!file) return;

      this.form.image_file = file;
      this.form.previewUrl = URL.createObjectURL(file);

      if (!this.form.image_filename) {
        const name = file.name.substring(0, file.name.lastIndexOf('.')) || file.name;
        this.form.image_filename = name;
      }
    },

    removeFile() {
      this.form.image_file = null;
      // Clear preview to show dropzone, allowing user to upload new file.
      // Note: If saved empty, backend keeps existing image.
      this.form.previewUrl = null;
      if (this.$refs.fileInput) this.$refs.fileInput.value = '';
    },

    // CRUD Interactions
    async save() {
      this.processing = true;
      this.formErrors = {};

      const formData = new FormData();
      formData.append('image_filename', this.form.image_filename);

      if (this.form.image_file) {
        formData.append('image_file', this.form.image_file);
      }

      try {
        let url = `/api/backend/${tenant.tenant_name}/images`;

        if (this.activeModal === 'edit' && this.form.image_id) {
          // Update
          url += `/${this.form.image_id}`;
          // Method spoofing for Laravel
          formData.append('_method', 'POST');
          // Wait, Controller register update as POST or PUT?
          // In my implementation: Route::post('images/{id}', 'update')
          // So plain POST is fine for update route.

          await window.axios.post(url, formData);
        } else {
          // Create
          await window.axios.post(url, formData);
        }

        this.closeModal();
        this.fetchImages(this.current_page);
        window.Swal.fire({
          icon: 'success',
          title: window.langs('lang.label_e638a744'),
          showConfirmButton: false,
          timer: 3000,
        });
      } catch (e) {
        if (e.response && e.response.status === 422) {
          this.formErrors = e.response.data.errors;
          window.Swal.fire({
            icon: 'error',
            title: window.langs('lang.label_253171c8'),
            showConfirmButton: false,
            timer: 3000,
          });
        } else {
          console.error('Save failed', e);
          window.Swal.fire({
            icon: 'error',
            title: window.langs('label_208ee793'),
            showConfirmButton: false,
            timer: 3000,
          });
        }
      } finally {
        this.processing = false;
      }
    },

    async confirmDelete(image) {
      const result = await window.Swal.fire({
        title: window.langs('lang.image_delete_confirm'),
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: window.Theme?.btnDanger || '#dc2626',
        confirmButtonText: window.Lang.yes_delete,
        cancelButtonText: window.langs('no'),
      });

      if (!result.isConfirmed) return;

      try {
        await window.axios.delete(`/api/backend/${tenant.tenant_name}/images/${image.image_id}`);
        this.fetchImages(this.current_page);
        window.Swal.fire({
          icon: 'success',
          title: window.langs('lang.label_ed28e457'),
          showConfirmButton: false,
          timer: 3000,
        });
      } catch (e) {
        console.error('Delete failed', e);
        window.Swal.fire({
          icon: 'error',
          title: window.langs('lang.label_2c1d744d'),
          showConfirmButton: false,
          timer: 3000,
        });
      }
    },

    // Helper
    getImageUrl(image) {
      if (!image) return '/tenant/no-image.png';
      // Prioritize thumbnail_path but fallback if needed. User changed it to thumbnail_path only in step 589.
      // But for main image we might need main_img.
      // Let's stick to the logic that handles both or is generic key.
      // The calling code might pass the string path directly or the object.
      // But here it seems designed to take the image object.

      // For thumbnail grid:
      const path = image.thumbnail_path || image.dl_file || image.image_path;
      if (!path) return '/tenant/no-image.png';

      if (path.startsWith('http')) return path;
      if (path.startsWith('db:')) return `/tenant/${path}`;
      if (!path.startsWith('/')) return `/${path}`;
      return path;
    },

    getFullImageUrl(image) {
      if (!image) return '';
      const path = image.main_img || image.dl_file || image.image_path;
      if (!path) return '/tenant/no-image.png';

      if (path.startsWith('http')) return path;
      if (path.startsWith('db:')) return `/tenant/${path}`;
      if (!path.startsWith('/')) return `/${path}`;
      return path;
    },

    changePage(page) {
      if (page < 1 || page > this.last_page) return;
      this.current_page = page;
      this.fetchImages(page);
    },

    get last_page_paginate() {
      return this.last_page;
    },

    // Pagination Helpers
    get showingFrom() {
      return (this.current_page - 1) * this.pageSize + 1;
    },
    get showingTo() {
      return Math.min(this.current_page * this.pageSize, this.totalCount);
    },
  };
}
