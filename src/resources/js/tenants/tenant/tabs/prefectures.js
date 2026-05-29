// resources/js/your-path/tabs/prefectures.js
export default async function ({ $alpine, axios, Swal, tenant, sleep, progress }) {
  const http = axios || window.axios;
  const tn = tenant?.tenant_name || window.tenant?.tenant_name;

  // ---- ensure reactive fields exist ----
  $alpine.availablePrefectures ??= [];
  $alpine.newPrefName ??= '';
  $alpine.formErrors ??= {};
  $alpine.loading ??= false;

  // ---- helpers ----
  function handle422(err, fallback = window.langs('lang.label_253171c8')) {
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
  }

  // ---- API: list (first page then remaining pages in parallel for faster load) ----
  async function loadPrefectures() {
    $alpine.loading = true;
    try {
      const perPage = 100;
      const { data: firstData } = await http.get(`/api/backend/${tn}/prefectures`, {
        params: { page: 1, per_page: perPage },
      });
      const firstPayload = firstData?.data || {};
      const firstRows = firstPayload?.data ?? firstPayload ?? [];
      let all = Array.isArray(firstRows) ? [...firstRows] : [];
      const last = Number(firstPayload?.last_page ?? 1);

      if (last > 1) {
        const rest = await Promise.all(
          Array.from({ length: last - 1 }, (_, i) =>
            http.get(`/api/backend/${tn}/prefectures`, {
              params: { page: i + 2, per_page: perPage },
            }),
          ),
        );
        rest.forEach((res) => {
          const payload = res?.data?.data ?? res?.data ?? {};
          const rows = Array.isArray(payload) ? payload : (payload?.data ?? []);
          all = all.concat(rows);
        });
      }

      $alpine.availablePrefectures = all.map((p) => ({
        ...p,
        prefecture_id: Number(p.prefecture_id),
      }));
    } catch (e) {
      console.error('loadPrefectures failed', e);
      Swal.fire({ icon: 'error', title: window.langs('lang.error_title'), text: window.langs('lang.label_83533bb2') });
    } finally {
      $alpine.loading = false;
    }
  }

  // ---- API: create ----
  async function addPrefecture() {
    if (!$alpine.newPrefName?.trim()) return;
    $alpine.loading = true;
    try {
      await http.post(`/api/backend/${tn}/prefectures`, {
        prefecture_name: $alpine.newPrefName.trim(),
      });
      $alpine.newPrefName = '';
      await loadPrefectures();
      Swal.fire(window.langs('lang.label_0efa980a'), window.langs('lang.label_8398e12b'), 'success');
    } catch (e) {
      handle422(e, window.langs('lang.label_e4674ab0'));
    } finally {
      $alpine.loading = false;
    }
  }

  // ---- API: update (single row) ----
  async function updatePref(pref) {
    if (!pref?.prefecture_id) return;
    $alpine.loading = true;
    try {
      // gentle debounce feel if needed
      await (typeof sleep === 'function' ? sleep(200) : Promise.resolve());
      await http.put(`/api/backend/${tn}/prefectures/${pref.prefecture_id}`, {
        prefecture_name: pref.prefecture_name,
      });
      Swal.fire(window.langs('lang.update'), window.langs('lang.label_c53b3860'), 'success');
      // no toast spam here; keep quiet on row updates or show a tiny toast if you prefer
    } catch (e) {
      console.error(e);
      Swal.fire(window.langs('lang.error_title'), `更新に失敗しました（ID:${pref.prefecture_id}）`, 'error');
    } finally {
      $alpine.loading = false;
    }
  }

  // ---- API: bulk update ----
  async function updateAllPref() {
    if (!$alpine.availablePrefectures?.length) return;
    $alpine.loading = true;
    try {
      await Promise.all($alpine.availablePrefectures.map((p) => updatePref(p)));
      Swal.fire(
        window.Lang?.bulk_update || window.langs('lang.label_ee876a5a'),
        window.langs('lang.label_c53b3860'),
        'success',
      );
    } finally {
      $alpine.loading = false;
    }
  }

  // ---- expose to Alpine / Blade ----
  $alpine.loadPrefectures = loadPrefectures;
  $alpine.addPrefecture = addPrefecture;
  $alpine.updatePref = updatePref;
  $alpine.updateAllPref = updateAllPref;

  // ---- first load ----
  await loadPrefectures();
}
