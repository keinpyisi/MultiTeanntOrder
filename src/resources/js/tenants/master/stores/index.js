import '../../bootstrap'; // ← relative to index.js location

export function init() {
  // your initialization logic
}

// 既存の郵便番号 → 住所自動入力
// 住所ノイズ（ZipCloud などにある「以下に公開がない場合」）を除去
function cleanTownName(s) {
  if (!s) return '';
  return String(s)
    .replace(/以下に公開がない場合/g, '')
    .trim();
}

export default function master_stores_index({ storeCount }) {
  // tenant 名を一箇所で取得（window.tenant 前提）
  const tn = window.tenant?.tenant_name || '';

  return {
    activeModal: null,
    isAddDialogOpen: false,
    isEditDialogOpen: false,
    searchKeyword: '',
    selectedStore: 'all',
    stores: [],
    last_page: 1,
    last_page_paginate: 1,
    per_page: 0,
    current_page: 1,
    availableStores: [],
    availableGroups: [],
    availableAreas: [],
    availableMainCategories: [],
    availableUsers: [],
    availablePostingAreas: [],
    loading: false,
    formErrors: [],
    items: Array.from({ length: storeCount }, (_, i) => i + 1),
    form: {
      store_id: '',
      store_cd: '',
      store_name: '',
      store_official_name: '',
      store_area_id: '',
      store_area_name: '',
      postal_code: '',
      prefecture_id: '',
      city_id: '',
      prefecture_name: '',
      city_name: '',
      address: '',
      latitude: '',
      longitude: '',
      phone_no: '',
      store_main_category_prices: [{ product_main_category_id: '', price: 0, year: '', month: '' }],
      store_hours: '',
      store_group_id: '',
      store_group_name: '',
      store_delivery_price: '',
      rental_delivery_day: [], // Array for multiple delivery days
      ...Array.from({ length: storeCount }, (_, i) => ({ [`item_${i + 1}`]: '' })).reduce(
        (acc, curr) => Object.assign(acc, curr),
        {},
      ),
      user_id_array: [],
      posting_area_array: [],
      store_user_array: [],
    },
    zipError: '',
    address_merged: '',
    loadingZip: false,

    totalCount: 0, //  overall total from API
    pageSize: 0, //  per_page from API (for clean math)

    // --- helpers (getters) ---
    get showingNow() {
      return Array.isArray(this.stores) ? this.stores.length : 0;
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

    get yearOptions() {
      const currentYear = new Date().getFullYear();
      const start = currentYear - 5;
      const end = currentYear + 10;
      return Array.from({ length: end - start + 1 }, (_, i) => String(start + i));
    },

    // 正規化された Zip（getter 的に関数で）
    get zipNormalized() {
      const raw = typeof this.form.postal_code === 'string' ? this.form.postal_code : '';
      return raw.replace(/-/g, '').trim();
    },

    // 7桁か判定
    get zipValid() {
      return /^\d{7}$/.test(this.zipNormalized);
    },

    // 市区町村 or 住所が変わったら、結合文字列を再構築
    rebuildAddressMerged() {
      const city = (this.form.city_name || '').trim();
      const addr = (this.form.address || '').trim();
      this.address_merged = [city, addr].filter(Boolean).join(' ').trim();
    },

    // 結合入力が編集されたら、先頭の city_name を尊重して address を再計算
    onAddressMergedInput(e) {
      const v = (e?.target?.value || '').trim();
      const city = (this.form.city_name || '').trim();

      // 入力が city_name + スペースで始まるなら、その後ろを address に採用
      if (city && (v === city || v.startsWith(city + ' '))) {
        const rest = v.slice(city.length).trimStart();
        this.form.address = rest;
      } else {
        // city_name が先頭にない場合は、ユーザーが全体を書き換えたとみなし、
        // 1 単語目を city_name に、残りを address に割り当てる戦略もあり得るが、
        // ここでは city は変更せず、全体を address に採用
        this.form.address = v;
      }
    },

    // 既存の郵便番号 → 住所自動入力（差し替え版）
    async fetchAddress(zip) {
      this.zipError = '';
      try {
        const res = await window.axios.get(`/api/backend/${tn}/home/${zip}`);
        // いくつかのAPI形状を吸収:
        // 1) { data: { addresses: [ { ja: { prefecture, address1, address2, address3 } } ] } }
        // 2) { results: [ { address1, address2, address3 } ] } (ZipCloud互換)
        // 3) { data: { address1, address2, address3 } } など
        const d = res?.data;

        // —— 共通化して抽出するヘルパ —— //
        const pick = () => {
          // 形状1
          const a0 = d?.data?.addresses?.[0]?.ja;
          if (a0) {
            return {
              pref: a0.prefecture ?? '',
              city: a0.address1 ?? '',
              town: cleanTownName([a0.address2, a0.address3].filter(Boolean).join('')),
            };
          }
          // 形状2 (ZipCloud)
          const z0 = d?.results?.[0];
          if (z0) {
            return {
              pref: z0.address1 ?? '',
              city: z0.address2 ?? '',
              town: cleanTownName([z0.address3].filter(Boolean).join('')),
            };
          }
          // 形状3
          const b = d?.data ?? d;
          if (b && (b.address1 || b.address2 || b.address3)) {
            return {
              pref: b.address1 ?? '',
              city: b.address2 ?? '',
              town: cleanTownName([b.address3].filter(Boolean).join('')),
            };
          }
          return null;
        };

        const result = pick();

        if (result) {
          // 都道府県・市区町村をセット
          this.form.prefecture_name = result.pref || '';
          this.form.city_name = result.city || '';

          // 町名（港町など）を address に反映（番地は自動入力しない）
          this.form.address = result.town || '';

          // 表示の結合更新
          this.rebuildAddressMerged();

          // 成功時は zipError を空にしておく
          this.zipError = '';
        } else {
          this.zipError = window.Lang?.address_not_found || window.langs('lang.label_625dc9b8');
        }
      } catch (e) {
        this.zipError = (window.Lang?.fetch_failed || window.langs('lang.fetch_failed')).replace(
          ':name',
          window.langs('lang.col_address'),
        );
        console.error(e);
      }
    },

    // 住所→緯度経度は現行のまま（必要なら別ボタン化も可能）
    async fetchCoordinates(address) {
      this.zipError = '';
      try {
        const res = await window.axios.get(`/api/backend/${tn}/home/${address}`);
        const result = res.data.data?.[0];
        if (result) {
          const longitude = result.geometry.coordinates[0];
          const latitude = result.geometry.coordinates[1];
          this.form.longitude = longitude;
          this.form.latitude = latitude;
        } else {
          this.zipError = window.Lang.address_not_found;
        }
      } catch (e) {
        this.zipError = window.Lang.fetch_failed.replace(':name', window.langs('lang.col_address'));
        console.error(e);
      }
    },

    //  ボタン用：郵便番号を正規化→7桁チェック→fetchAddress()
    async handleZipAutoFill() {
      this.zipError = '';
      if (!this.zipValid) {
        this.zipError = window.Lang?.zip_code_invalid || window.langs('lang.label_47c77a50');
        return;
      }
      this.loadingZip = true;
      try {
        await this.fetchAddress(this.zipNormalized); // prefecture_name / city_name を更新
        this.rebuildAddressMerged(); // 表示も同期
      } finally {
        this.loadingZip = false;
      }
    },

    isCsvImportOpen: false,
    csvImportFile: null,
    csvImportLoading: false,
    csvImportMessage: '',
    csvImportSuccess: false,
    csvImportSummary: null,
    csvExportLoading: false,

    initialForm() {
      return {
        store_id: '',
        store_cd: '',
        store_name: '',
        store_official_name: '',
        store_area_id: '',
        store_area_name: '',
        postal_code: '',
        prefecture_id: '',
        city_id: '',
        prefecture_name: '',
        city_name: '',
        address: '',
        latitude: '',
        longitude: '',
        phone_no: '',
        store_main_category_prices: [{ product_main_category_id: '', price: 0, year: '', month: '' }],
        store_hours: '',
        store_group_id: '',
        store_group_name: '',
        store_delivery_price: '',
        rental_delivery_day: [],
        ...Array.from({ length: this.items.length }, (_, i) => ({ [`item_${i + 1}`]: '' })).reduce(
          (a, c) => Object.assign(a, c),
          {},
        ),
        user_id_array: [],
        posting_area_array: [],
        store_user_array: [],
      };
    },

    initialErrors() {
      return {
        store_cd: null,
        store_name: null,
        store_official_name: null,
        store_area_id: null,
        store_area_name: null,
        postal_code: null,
        prefecture_id: null,
        prefecture_name: null,
        city_id: null,
        city_name: null,
        address: null,
        latitude: null,
        longitude: null,
        phone_no: null,
        store_main_category_prices: null,
        store_hours: null,
        store_delivery_price: null,
        ...Array.from({ length: this.items.length }, (_, i) => ({ [`item_${i + 1}`]: null })).reduce(
          (a, c) => Object.assign(a, c),
          {},
        ),
        user_id_array: null,
        posting_area_array: null,
        store_user_array: null,
      };
    },

    async fetchAll() {
      const allGroups = [];
      let page = 1;
      let lastPage = 1;

      do {
        const response = await window.axios.get(`/api/backend/${tn}/stores_group`, {
          params: {
            page,
            per_page: 100,
          },
        });

        const data = response.data.data;

        allGroups.push(...(data.data || [])); // data.data is the actual items
        lastPage = data.last_page;
        page++;
      } while (page <= lastPage);

      this.availableGroups = allGroups;
    },

    async fetchAllArea() {
      const allAreas = [];
      let page = 1;
      let lastPage = 1;

      do {
        const response = await window.axios.get(`/api/backend/${tn}/store_areas`, {
          params: {
            page,
            per_page: 100,
          },
        });

        const data = response.data.data;

        allAreas.push(...(data.data || [])); // data.data is the actual items
        lastPage = data.last_page;
        page++;
      } while (page <= lastPage);

      this.availableAreas = allAreas;
    },

    async fetchAllUser() {
      const response = await window.axios.get(`/api/backend/${tn}/users`, {
        params: { per_page: 'all', search: '', page: 1 },
      });
      const data = response?.data?.data ?? {};
      const items = data.data ?? (Array.isArray(data) ? data : []);
      this.availableUsers = Array.isArray(items) ? items : [];
    },

    async fetchAllPostingArea() {
      const allPostingAreas = [];
      let page = 1;
      let lastPage = 1;

      do {
        const response = await window.axios.get(`/api/backend/${tn}/posting_areas`, {
          params: {
            page,
            per_page: 100,
          },
        });

        const data = response.data.data;
        allPostingAreas.push(...(data.data || [])); // data.data is the actual items
        lastPage = data.last_page;
        page++;
      } while (page <= lastPage);

      this.availablePostingAreas = allPostingAreas;
    },

    /** Fetch product main categories for メインカテゴリー別予算 dropdown (uses api.product_main_category.index) */
    async fetchMainCategories() {
      const response = await window.axios.get(`/api/backend/${tn}/product-main-categories`, {
        params: { per_page: 'all', search: '', page: 1 },
      });
      // API may return paginator or collection
      const raw = response?.data?.data ?? response?.data ?? {};
      let items = raw.data ?? (Array.isArray(raw) ? raw : null);

      if (items == null && raw && typeof raw === 'object' && !Array.isArray(raw)) {
        // Handle object with numeric keys (often happens with collections)
        items = Object.keys(raw)
          .filter((k) => String(Number(k)) === k)
          .sort((a, b) => Number(a) - Number(b))
          .map((k) => raw[k]);
      }
      this.availableMainCategories = Array.isArray(items) ? items : [];
    },

    /** Options for main category select: availableMainCategories + row's category if not in list (so edit modal can show current value) */
    getMainCategoryOptionsForRow(row) {
      const list = [...(this.availableMainCategories || [])];
      const cat = row?.product_main_category;
      const rowId =
        row?.product_main_category_id != null && row?.product_main_category_id !== ''
          ? Number(row.product_main_category_id)
          : null;
      if (rowId != null && cat && !list.some((mc) => Number(mc.id) === rowId)) {
        list.unshift({ id: rowId, name: cat.name || '', code: cat.code || '' });
      }
      return list;
    },

    async init() {
      // ローディング状態の初期化
      this.loading = true;
      this.loadingMessage = window.langs('lang.label_f817fe0a');
      this.showProgress = true;
      this.loadingProgress = 0;

      // グローバルローダーを表示
      this.activeModal = 'global_loading';
      this.loadingStartTime = Date.now();
      this.loadingTimer = setInterval(() => {
        this.loadingTime = Math.floor((Date.now() - this.loadingStartTime) / 1000);
      }, 1000);

      try {
        // 非同期タスクの実行（5つのタスク）
        const results = await Promise.allSettled([
          this.fetchAllUser().then(() => {
            this.loadingMessage = window.langs('lang.label_97543ab1');
            this.loadingProgress = 20;
          }),
          this.loadStores(1).then(() => {
            this.loadingMessage = window.langs('lang.label_81d798dc');
            this.loadingProgress = 40;
          }),
          this.fetchAll().then(() => {
            this.loadingMessage = window.langs('lang.label_adcde523');
            this.loadingProgress = 60;
          }),
          this.fetchAllArea().then(() => {
            this.loadingMessage = window.langs('lang.label_e3fdd99f');
            this.loadingProgress = 80;
          }),
          this.fetchAllPostingArea().then(() => {
            this.loadingMessage = window.langs('lang.label_1b5a5dcc');
            this.loadingProgress = 90;
          }),
          this.fetchMainCategories().then(() => {
            this.loadingProgress = 92;
          }),
        ]);

        // デバッグ用のログ記録
        results.forEach((r, i) => {
          if (r.status === 'rejected') {
            console.error(`タスク ${i} が失敗しました:`, r.reason);
          }
        });

        // 成功または失敗を判断
        const allSucceeded = results.every((r) => r.status === 'fulfilled');

        // UIの初期化
        this.loadingMessage = window.langs('lang.label_7ddef8fc');
        this.loadingProgress = 95;

        // 住所（座標自動取得）の既存デバウンスはそのまま
        let debounceTimer;
        this.$watch('form.address', (value) => {
          clearTimeout(debounceTimer);
          const raw = (typeof value === 'string' ? value : '').trim();
          debounceTimer = setTimeout(() => {
            if (raw !== '') this.fetchCoordinates(raw);
          }, 500);
        });

        // ▶ 市区町村・住所の変更で結合UIを再構築
        this.$watch('form.city_name', () => this.rebuildAddressMerged());
        this.$watch('form.address', () => this.rebuildAddressMerged());

        // 初期構築
        this.rebuildAddressMerged();

        // ちらつき防止のためのローダーの最小表示時間を確保
        const elapsedTime = Date.now() - (this.loadingStartTime || Date.now());
        const remainingTime = Math.max(0, 700 - elapsedTime); // 多数のタスクのため少し長めに

        if (remainingTime > 0) {
          await new Promise((resolve) => setTimeout(resolve, remainingTime));
        }

        // 完了アニメーション
        this.loadingProgress = 100;
        this.loadingMessage = window.langs('lang.label_46f58c04');

        // 少し遅延を入れて100%の表示を見せる
        await new Promise((resolve) => setTimeout(resolve, 200));

        // モーダルの状態を更新
        this.activeModal = allSucceeded ? null : 'global_error';
      } catch (error) {
        console.error(window.langs('lang.label_bc690ecf'), error);
        this.activeModal = 'global_error';
      } finally {
        // クリーンアップ
        clearInterval(this.loadingTimer);
        this.loading = false;
        this.loadingTime = 0;

        // プログレスバーをリセット（少し遅延させて）
        setTimeout(() => {
          this.showProgress = false;
          this.loadingProgress = 0;
        }, 300);
      }
    },

    async loadStores(page = 1) {
      this.loading = true; //  Start loading
      this.stores = [];
      const params = {
        page: page,
        keyword: this.searchKeyword,
      };
      const response = await window.axios.get(`/api/backend/${tn}/stores?page=${page}`, {
        params,
      });

      // 生データをそのまま格納 → created_at, city_city_id, store_has_users など全部使える
      this.stores = response.data.data.data || [];

      this.current_page = response.data.data.current_page || 1;
      this.last_page_paginate = response.data.data.last_page || 1;
      this.per_page = response.data.data.per_page || 0;
      this.pageSize = response.data.data.per_page || 0; //  keep for math clarity
      this.totalCount = response.data.data.total || 0; //  NEW
      this.loading = false; //  End loading
    },

    get pageNumbers() {
      return Array.from({ length: this.last_page_paginate }, (_, i) => i + 1);
    },

    async addStore() {
      try {
        const storeMainCategoryPrices = (this.form.store_main_category_prices || [])
          .filter((r) => r.product_main_category_id && Number(r.product_main_category_id) > 0)
          .map((r) => ({
            product_main_category_id: Number(r.product_main_category_id),
            price: Math.max(0, Math.floor(Number(r.price) || 0)),
            year_month: r.year && r.month ? `${r.year}-${String(r.month).padStart(2, '0')}` : null,
          }));
        const cleanForm = {
          ...this.form,
          store_area_id: this.form.store_area_id ? Number(this.form.store_area_id) : null,
          prefecture_id: this.form.prefecture_id ? Number(this.form.prefecture_id) : null,
          city_id: this.form.city_id ? Number(this.form.city_id) : null,
          latitude: this.form.latitude ? String(this.form.latitude) : '',
          longitude: this.form.longitude ? String(this.form.longitude) : '',
          store_main_category_prices: storeMainCategoryPrices,
          store_delivery_price: this.form.store_delivery_price ? Number(this.form.store_delivery_price) : 0,
          user_id_array: this.form.user_id_array,
          posting_area_array: this.form.posting_area_array,
          store_user_array: this.form.store_user_array,
        };
        await window.axios.post(`/api/backend/${tn}/stores`, cleanForm);
        await window.Swal.fire(window.langs('lang.label_0efa980a'), window.langs('lang.label_013d3e82'), 'success');

        //  Only close modal after success
        this.isAddDialogOpen = false;
        this.resetForm();
        // Optionally reset form
        this.form = { ...this.initialForm() };
        this.totalCount += 1;
        await this.loadStores();
      } catch (error) {
        if (error.response && error.response.status === 422) {
          // Clear previous errors
          this.formErrors = {
            store_cd: null,
            store_name: null,
            store_official_name: null,
            store_area_id: null,
            store_area_name: null,
            postal_code: null,
            prefecture_id: null,
            prefecture_name: null,
            city_id: null,
            city_name: null,
            address: null,
            latitude: null,
            longitude: null,
            phone_no: null,
            store_main_category_prices: null,
            store_hours: null,
            store_delivery_price: null,
            note: null,

            // Add dynamic item_1 to item_100 error placeholders
            ...Array.from({ length: 100 }, (_, i) => ({ [`item_${i + 1}`]: null })).reduce(
              (acc, curr) => Object.assign(acc, curr),
              {},
            ),
            user_id_array: null,
            posting_area_array: null,
            store_user_array: null,
          };

          // Laravel validation messages
          const errors = error.response.data.formattedErrors;

          // Assign messages to each field
          for (const key in errors) {
            if (this.formErrors.hasOwnProperty(key)) {
              this.formErrors[key] = errors[key].message;
            }
          }

          // Show SweetAlert
          window.Swal.fire({
            icon: 'error',
            title: window.Lang.error_title,
            html: Object.values(errors)
              .map((e) => e.message)
              .join('<br>'),
            confirmButtonText: window.Lang.confirm,
          }).then(() => {
            setTimeout(() => {
              this.isAddDialogOpen = true;
            }, 50);
          });
        } else {
          // Handle 500 or any other error
          const errorMsg = error.response?.data?.message || window.Lang.unexpected_error;
          window.Swal.fire({
            icon: 'error',
            title: window.Lang.error_title,
            text: errorMsg,
            confirmButtonText: window.Lang.confirm,
          }).then(() => {
            setTimeout(() => {
              this.isAddDialogOpen = true;
            }, 50);
          });
          console.error('Error details:', error);
        }
      }
    },

    // Renamed from editStore to match UI call
    async openEditModal(storeId) {
      this.form = this.initialForm();
      this.formErrors = this.initialErrors();

      this.isEditDialogOpen = true;
      this.loading = true;

      try {
        // 指定IDの店舗データを取得
        const response = await window.axios.get(`/api/backend/${tn}/stores/${storeId}`);
        const store = response.data.data;

        // store_main_category_prices: API may return array or object with numeric keys; normalize to array
        const rawPrices = store?.store_main_category_prices;
        const pricesArray = Array.isArray(rawPrices)
          ? rawPrices
          : rawPrices && typeof rawPrices === 'object'
            ? Object.keys(rawPrices)
                .filter((k) => String(Number(k)) === k)
                .sort((a, b) => Number(a) - Number(b))
                .map((k) => rawPrices[k])
            : [];

        // 取得した店舗データをフォームにセット
        this.form = {
          store_cd: store?.store_cd || '',
          store_name: store?.store_name || '',
          store_official_name: store?.store_official_name || '',
          note: store?.note || '',

          // ネストされたオブジェクトからIDと名前を取得
          store_area_id: store.store_area?.store_area_id || '',
          store_area_name: store.store_area?.store_area_name || '',

          prefecture_id: store.prefecture?.prefecture_id || '',
          prefecture_name: store.prefecture?.prefecture_name || '',

          city_id: store.city?.city_id || '',
          city_name: store.city?.city_name || '',

          postal_code: store?.postal_code || '',
          address: store?.address || '',
          latitude: store?.latitude || '',
          longitude: store?.longitude || '',
          phone_no: store?.phone_no || '',
          store_main_category_prices:
            pricesArray.length > 0
              ? pricesArray.map((r) => {
                  const catId = r.product_main_category_id ?? r.productMainCategory?.id ?? '';
                  const cat = r.product_main_category || r.productMainCategory;
                  const [y, m] = (r.year_month || '').split('-');

                  // Ensure all keys used for select models are STRINGS for robust matching
                  return {
                    product_main_category_id: catId != null && catId !== '' ? String(catId) : '',
                    price: Number(r.price) || 0,
                    year: y ? String(y) : '',
                    month: m ? String(Number(m)) : '', // Normalize "05" to "5" but keep as string
                    used_monthly_price: Number(r.used_monthly_price) || 0,
                    product_main_category: cat
                      ? { id: Number(cat.id), name: cat.name || '', code: cat.code || '' }
                      : null,
                  };
                })
              : [],
          store_hours: store?.store_hours || '',
          store_delivery_price: store?.store_delivery_price || '',
          rental_delivery_day: store?.rental_delivery_day ?? [],
          store_group_id: store?.group?.store_group_id || '',

          // tenant_define 以下の item_1～item_100 を展開
          ...Object.fromEntries(
            Object.entries(store?.tenant_define || {})
              .filter(([key]) => key.startsWith('item_'))
              .map(([key, val]) => [key, val ?? '']),
          ),
        };

        this.form.user_id_array = (store.approved_users || []).map((a) => a.user_id);
        this.form.posting_area_array = (store.posting_areas || []).map((a) => a.posting_area_posting_area_id);
        this.form.store_user_array = (store.store_has_users || []).map((a) => a.user_id);

        this.rebuildAddressMerged();
        this.selectedStore = store;
        // Ensure form is applied before showing content
        await this.$nextTick();
        this.loading = false;
      } catch (error) {
        this.loading = false;
        console.error(window.langs('lang.label_c1cea9d4'), error);
        window.Swal.fire(
          window.Lang.error_title,
          window.Lang.fetch_failed.replace(':name', window.langs('lang.label_51f46d39')),
          'error',
        ).then(() => {
          // モーダルを再表示
          this.isEditDialogOpen = true;
        });
      }
    },

    async updateStore(storeId) {
      if (this.loading) return;
      this.loading = true;
      try {
        const storeMainCategoryPrices = (this.form.store_main_category_prices || [])
          .filter((r) => r.product_main_category_id && Number(r.product_main_category_id) > 0)
          .map((r) => ({
            product_main_category_id: Number(r.product_main_category_id),
            price: Math.max(0, Math.floor(Number(r.price) || 0)),
            year_month: r.year && r.month ? `${r.year}-${String(r.month).padStart(2, '0')}` : null,
          }));
        const cleanForm = {
          ...this.form,
          store_area_id: this.form.store_area_id ? Number(this.form.store_area_id) : null,
          prefecture_id: this.form.prefecture_id ? Number(this.form.prefecture_id) : null,
          city_id: this.form.city_id ? Number(this.form.city_id) : null,
          latitude: this.form.latitude ? String(this.form.latitude) : '',
          longitude: this.form.longitude ? String(this.form.longitude) : '',
          store_main_category_prices: storeMainCategoryPrices,
          store_delivery_price: this.form.store_delivery_price ? Number(this.form.store_delivery_price) : 0,
          ...Object.fromEntries(Object.entries(this.form).filter(([k]) => k.startsWith('item_'))),
          user_id_array: this.form.user_id_array,
          store_user_array: this.form.store_user_array,
          posting_area_array: this.form.posting_area_array,
        };

        // PUT リクエストを stores エンドポイントに
        await window.axios.put(`/api/backend/${tn}/stores/${storeId}`, cleanForm);

        await window.Swal.fire(window.langs('lang.label_5cd7afcf'), window.langs('lang.label_1032f423'), 'success');

        // モーダルを閉じてリセット・再読込
        this.isEditDialogOpen = false;
        this.resetForm();
        await this.loadStores(this.current_page);
      } catch (error) {
        if (error.response?.status === 422) {
          // バリデーションエラー時のセットアップ
          this.formErrors = {
            store_cd: null,
            store_name: null,
            store_official_name: null,
            store_area_id: null,
            prefecture_id: null,
            city_id: null,
            postal_code: null,
            address: null,
            latitude: null,
            longitude: null,
            phone_no: null,
            store_main_category_prices: null,
            store_hours: null,
            store_delivery_price: null,
            note: null,
            ...Array.from({ length: 100 }, (_, i) => ({ [`item_${i + 1}`]: null })).reduce(
              (a, c) => Object.assign(a, c),
              {},
            ),
            user_id_array: null,
            posting_area_array: null,
            store_user_array: null,
          };
          const errors = error.response.data.formattedErrors || {};
          for (const key in errors) {
            if (key in this.formErrors) {
              this.formErrors[key] = errors[key].message;
            }
          }
          await window.Swal.fire({
            icon: 'error',
            title: window.Lang.error_title,
            html: Object.values(errors)
              .map((e) => e.message)
              .join('<br>'),
          });
          // モーダルを開き直す
          setTimeout(() => {
            this.isEditDialogOpen = true;
          }, 50);
        } else {
          await window.Swal.fire({
            icon: 'error',
            title: window.Lang.error_title,
            text: error.response?.data?.message || window.Lang.unexpected_error,
          });
          console.error(window.langs('lang.label_bbbc2bf1'), error);
        }
      } finally {
        this.loading = false;
      }
    },

    async deleteStore(storeId) {
      const result = await window.Swal.fire({
        title: window.Lang.delete_question2,
        text: window.Lang.action_cannot_be_undone,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: window.Theme?.btnDanger || '#dc2626',
        confirmButtonText: window.Lang.yes_delete,
        cancelButtonText: window.Lang.cancel,
      });

      if (result.isConfirmed) {
        try {
          await window.axios.post(`/api/backend/${tn}/stores/${storeId}`, {
            _method: 'DELETE',
          });

          this.stores = this.stores.filter((u) => u.store_id !== storeId);
          // Update total and, if page is now empty, go back a page
          this.totalCount = Math.max(0, this.totalCount - 1);

          if (this.showingNow === 0 && this.current_page > 1) {
            // current page became empty — step back a page and reload
            await this.loadStores(this.current_page - 1);
          } else {
            // Otherwise, reload the same page to fill the gap from the next record
            await this.loadStores(this.current_page);
          }
          await window.Swal.fire(window.langs('lang.label_30830320'), window.langs('lang.label_3b8fad23'), 'success');
        } catch (error) {
          console.error(window.langs('lang.label_ae17ac26'), error);
          window.Swal.fire(
            window.Lang.error_title,
            window.Lang.fetch_failed.replace(':name', window.langs('lang.label_bc597649')),
            'error',
          );
        }
      }
    },

    async submitCsvImport() {
      this.csvImportLoading = true;
      this.csvImportMessage = '';
      this.csvImportErrors = {}; // reset error map
      this.csvImportSuccess = null;

      if (!this.csvImportFile) {
        this.csvImportMessage = window.Lang.required_filled.replace(':attribute', window.langs('lang.label_1abe2ef1'));
        this.csvImportSuccess = 'validation_error';
        this.csvImportLoading = false;
        return;
      }

      try {
        const formData = new FormData();
        formData.append('import', this.csvImportFile, this.csvImportFile.name);

        const response = await window.axios.post(`/api/backend/${tn}/store/import`, formData, {
          headers: { 'Content-Type': 'multipart/form-data' },
        });

        this.csvImportMessage = window.Lang.import_completed;
        this.csvImportSuccess = true;
        this.csvImportSummary = response.data.data?.summary || null;
        this.csvImportFile = null;
        await this.loadStores();
      } catch (error) {
        const status = error.response?.status;
        if (status === 422) {
          const payload = error?.response?.data;
          // Some APIs put errors at top-level, others under .data — handle both.
          const core = payload?.data ?? {}; // keep .data only for fallback fields

          //  read from BOTH locations; top-level wins, then .data
          const rawTop = payload?.formattedErrors ?? payload?.errors ?? null;
          const rawData = core?.formattedErrors ?? core?.errors ?? null;
          const raw = rawTop || rawData || {};

          //  Normalize into: { field: [ 'message1', ... ] }
          const normalized = Object.entries(raw).reduce((acc, [field, v]) => {
            if (Array.isArray(v)) {
              acc[field] = v;
            } else if (v && typeof v === 'object') {
              if ('message' in v && v.message) acc[field] = [String(v.message)];
              else acc[field] = Object.values(v).map(String).filter(Boolean);
              if (!acc[field].length) acc[field] = [window.langs('lang.label_9e7b8af2')];
            } else if (typeof v === 'string') {
              acc[field] = [v];
            } else if (v != null) {
              acc[field] = [String(v)];
            } else {
              acc[field] = [window.langs('lang.label_9e7b8af2')];
            }
            return acc;
          }, {});

          // Headline preference: API message → first field message → fallback
          const firstField = Object.keys(normalized)[0];
          const firstMsg = firstField ? normalized[firstField][0] : null;
          const headline =
            payload?.message ||
            core?.message ||
            firstMsg ||
            window.Lang?.input_error ||
            window.langs('lang.label_f2eefea3');

          this.csvImportMessage = headline;
          this.csvImportErrors = normalized; // your x-for will render now
          this.csvImportSuccess = 'validation_error';
        } else {
          // Network / 5xx / unexpected
          const fallback =
            error?.response?.data?.message ||
            error?.message ||
            window.Lang?.import_failed ||
            window.langs('lang.label_502addf3');
          this.csvImportMessage = fallback;
          this.csvImportErrors = { file: [fallback] };
          this.csvImportSuccess = 'validation_error';
        }
      } finally {
        this.csvImportLoading = false;

        // Allow picking the same filename again
        this.$nextTick(() => {
          if (this.$refs?.csvInput) this.$refs.csvInput.value = '';
        });
      }
    },

    async downloadCsv() {
      try {
        this.csvExportLoading = true;
        const response = await window.axios.get(`/api/backend/${tn}/store/export-csv`, {
          responseType: 'blob',
          timeout: 180000,
        });

        const blob = new Blob([response.data], { type: 'text/csv;charset=shift_jis' });
        const url = window.URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        const disposition = response.headers['content-disposition'] || '';

        // 1) Try ASCII filename=
        let matches = /filename="?([^;"']+)"?/.exec(disposition);
        let filename = matches?.[1];

        // 2) Otherwise try RFC5987 filename*=
        if (!filename) {
          matches = /filename\*\s*=\s*UTF-8''([^;]+)/.exec(disposition);
          if (matches) {
            filename = decodeURIComponent(matches[1]);
          }
        }

        // 3) Fallback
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
          window.Swal.fire(window.Lang.error_title, window.Lang.import_failed, 'error');
        }
      } finally {
        this.csvExportLoading = false;
      }
    },

    resetForm() {
      // cancel any pending debounce for address->coords
      if (this._addrDebounce) clearTimeout(this._addrDebounce);

      this.form = this.initialForm();
      this.formErrors = this.initialErrors();

      // UI helpers / flags
      this.zipError = '';
      this.address_merged = '';
      this.loadingZip = false;

      // rebuild merged display
      this.rebuildAddressMerged();
    },

    openAddModal() {
      // fully reset before opening
      this.resetForm();
      this.selectedStore = null;
      this.isEditDialogOpen = false;
      this.isAddDialogOpen = true;
    },

    closeAddModal() {
      this.isAddDialogOpen = false;
      this.resetForm();
    },

    closeEditModal() {
      this.isEditDialogOpen = false;
      this.resetForm();
    },

    changePage(page) {
      if (page > 0 && page <= this.last_page_paginate) {
        this.loadStores(page);
      }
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

    closeAddModal() {
      this.isAddDialogOpen = false;
      this.form = this.initialForm();
      this.formErrors = this.initialErrors();
      this.address_merged = '';
    },

    closeEditModal() {
      this.isEditDialogOpen = false;
      this.form = this.initialForm();
      this.formErrors = this.initialErrors();
      this.address_merged = '';
    },

    clear() {
      // Reset search text to an empty string (not null)
      this.searchKeyword = '';

      // Reset pagination to the first page
      this.current_page = 1;

      // Optionally clear any displayed validation/messages (safe no-op if unused)
      this.formErrors = {};

      // If you use a selected tab/filter, normalize it too
      this.selectedStore = 'all';

      // Reload the list with a clean query
      this.loadStores(1);

      // (Optional) If you attach a ref to the input, you can focus it:
      this.$nextTick(() => this.$refs.searchInput?.focus());
    },
  };
}
