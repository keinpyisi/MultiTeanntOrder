// resources/js/your-path/tabs/cities.js
export default async function ({ $alpine, axios, Swal, tenant, sleep, progress }) {
  const http = axios || window.axios;
  const tn = tenant?.tenant_name || window.tenant?.tenant_name;

  // ---- reactive fields (tab-scoped) ----
  $alpine.availableCities ??= [];
  $alpine.availablePrefectures ??= [];
  $alpine.newCityName ??= '';
  $alpine.newCityPrefId ??= '';
  $alpine.formErrors ??= {};
  $alpine.ui ??= {};
  $alpine.ui.citiesLoading ??= false; // <-- tab-scoped, doesn't affect global loader
  $alpine._citiesInitInProgress ??= false;
  $alpine._citiesInitDone ??= false;

  // Abort running requests when switching tabs fast
  $alpine._citiesAbort?.abort?.();
  $alpine._citiesAbort = new AbortController();
  const { signal } = $alpine._citiesAbort;

  const toNullOrInt = (v) => {
    if (v === '' || v == null) return null;
    if (typeof v === 'string' && v.toLowerCase() === 'null') return null;
    const n = Number(v);
    return Number.isNaN(n) ? null : parseInt(n, 10);
  };

  const handle422 = (err, fallback = window.langs('lang.label_253171c8')) => {
    if (err?.name === 'CanceledError' || err?.message === 'canceled') return; // request canceled
    if (signal.aborted) return;

    if (err?.response?.status === 422) {
      const errors = err.response.data?.formattedErrors || err.response.data?.errors || {};
      $alpine.formErrors = errors;
      const html = Object.values(errors)
        .flat()
        .map((e) => (e?.message ? e.message : String(e)))
        .join('<br>');
      Swal.fire({ icon: 'error', title: window.Lang?.input_error || window.langs('lang.input_error'), html });
    } else {
      const msg = err?.response?.data?.message || fallback;
      Swal.fire({ icon: 'error', title: window.Lang?.error_title || window.langs('lang.error_title'), text: msg });
    }
  };

  // ---- API: load prefectures (local) ----
  async function fetchPrefecturesLocal() {
    const all = [];
    let page = 1;
    let last = 1;
    do {
      const { data } = await http.get(`/api/backend/${tn}/prefectures`, {
        params: { page, per_page: 300 }, // bigger page size
        signal,
      });
      const payload = data?.data || {};
      const rows = payload?.data || payload || [];
      all.push(...rows);
      last = payload?.last_page ?? 1;
      const pct = 20 + Math.min(10, (page / Math.max(1, last)) * 10);
      progress?.(pct, `都道府県を取得中 (${page}/${last})...`);
      page++;
    } while (!signal.aborted && page <= last);

    if (signal.aborted) return;
    $alpine.availablePrefectures = all.map((p) => {
      const id = p.prefecture_id ?? p.prefecture_prefecture_id ?? p.id;
      return { ...p, prefecture_id: id != null && id !== '' ? String(Number(id)) : '' };
    });
    progress?.(32, `${window.langs('lang.entity_prefectures')} ${all.length} ${window.langs('lang.loaded_items')}`);
  }

  // ---- API: load cities (single request with per_page=all) ----
  async function loadCities() {
    $alpine.loading = true;
    try {
      progress?.(35, window.langs('lang.label_a933bffc'));
      const { data } = await http.get(`/api/backend/${tn}/cities`, {
        params: { page: 1, per_page: 'all' },
        signal,
      });
      const payload = data?.data || {};
      const rows = payload?.data || payload || [];
      progress?.(90, `市区町村 ${rows.length} 件を取得しました`);

      $alpine.availableCities = rows.map((c) => {
        const raw = c.prefecture_prefecture_id ?? c.prefecture?.prefecture_id;
        const normalized =
          raw === 0 || raw === '0' || raw === null || raw === '' || raw === undefined ? '' : String(Number(raw));
        return { ...c, city_id: Number(c.city_id), prefecture_prefecture_id: normalized };
      });

      await ($alpine.$nextTick?.() || Promise.resolve());
      $alpine.availableCities.forEach((c) => {
        if (c.prefecture_prefecture_id === 0 || c.prefecture_prefecture_id === '0') c.prefecture_prefecture_id = '';
      });

      progress?.(95, `市区町村 ${rows.length} 件を整形しました`);
    } catch (e) {
      console.error('loadCities failed', e);
      Swal.fire({ icon: 'error', title: window.langs('lang.error_title'), text: window.langs('lang.label_ce507b22') });
    } finally {
      $alpine.loading = false;
    }
  }

  // ---- API: create city ----
  async function addCity() {
    if (!$alpine.newCityName?.trim() || !$alpine.newCityPrefId) return;
    $alpine.ui.citiesLoading = true;
    try {
      await http.post(
        `/api/backend/${tn}/cities`,
        { city_name: $alpine.newCityName.trim(), prefecture_id: toNullOrInt($alpine.newCityPrefId) },
        { signal },
      );
      if (signal.aborted) return;
      $alpine.newCityName = '';
      $alpine.newCityPrefId = '';
      await loadCities();
      if (!signal.aborted)
        Swal.fire(window.langs('lang.label_0efa980a'), window.langs('lang.label_29ced6c9'), 'success');
    } catch (e) {
      handle422(e, window.langs('lang.label_811fe34f'));
    } finally {
      $alpine.ui.citiesLoading = false;
    }
  }

  // ---- API: update single city (quiet) ----
  async function updateCity(city) {
    if (!city?.city_id) return;
    try {
      await (typeof sleep === 'function' ? sleep(120) : Promise.resolve());
      await http.put(
        `/api/backend/${tn}/cities/${city.city_id}`,
        {
          city_name: city.city_name,
          prefecture_id: toNullOrInt(city.prefecture_prefecture_id),
        },
        { signal },
      );
      Swal.fire(window.langs('lang.update'), window.langs('lang.label_c53b3860'), 'success');
    } catch (e) {
      if (signal.aborted) return;
      console.error(e);
      Swal.fire(
        window.Lang?.error_title || window.langs('lang.error_title'),
        `更新に失敗しました（ID:${city.city_id}）`,
        'error',
      );
    }
  }

  // ---- API: bulk update ----
  async function updateAllCities() {
    if (!$alpine.availableCities?.length) return;
    $alpine.ui.citiesLoading = true;
    try {
      // throttle a bit to avoid hammering the server
      for (const c of $alpine.availableCities) {
        if (signal.aborted) break;
        // fire-and-wait to stay gentle; change to Promise.all if server is OK with burst
        await updateCity(c);
        await (typeof sleep === 'function' ? sleep(30) : Promise.resolve());
      }
      if (!signal.aborted) {
        Swal.fire(
          window.Lang?.bulk_update || window.langs('lang.label_ee876a5a'),
          window.Lang?.all_update?.replace?.(':name', window.langs('lang.col_prefecture')) ||
            window.langs('lang.label_c53b3860'),
          'success',
        );
      }
    } finally {
      $alpine.ui.citiesLoading = false;
    }
  }

  // ---- expose for Blade ----
  $alpine.loadCities = loadCities;
  if (typeof $alpine.loadPrefectures !== 'function') {
    $alpine.loadPrefectures = fetchPrefecturesLocal;
  }
  $alpine.addCity = addCity;
  $alpine.updateCity = updateCity;
  $alpine.updateAllCities = updateAllCities;

  // ---- init when tab mounts (prefectures first so select options exist before city list) ----
  $alpine.initCities = async function initCities() {
    if ($alpine._citiesInitInProgress || $alpine._citiesInitDone) return;
    $alpine._citiesInitInProgress = true;
    $alpine.ui.citiesLoading = true;
    try {
      const loadPrefs = typeof $alpine.loadPrefectures === 'function' ? $alpine.loadPrefectures : fetchPrefecturesLocal;
      await loadPrefs();
      if (signal.aborted) return;
      await loadCities();
      if (!signal.aborted) $alpine._citiesInitDone = true;
    } catch (e) {
      // handled individually in loaders
    } finally {
      $alpine.ui.citiesLoading = false;
      $alpine._citiesInitInProgress = false;
      progress?.(98, window.langs('lang.label_278d6b8b'));
    }
  };

  // Safe eager-load (guarded)
  await $alpine.initCities();
}
