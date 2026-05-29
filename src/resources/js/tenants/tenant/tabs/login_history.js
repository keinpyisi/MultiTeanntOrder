// resources/js/your-path/tabs/login_history.js
export default async function ({ $alpine, axios, Swal, tenant, sleep, progress, root }) {
  // ── setup ─────────────────────────────────────────────────────────────────
  const http = axios || window.axios;
  const tn = tenant?.tenant_name || window.tenant?.tenant_name;
  const host = root || $alpine?.$root || document;

  // namespace (no x-data on the tab; everything hangs off $alpine)
  $alpine.loginHistory ??= {};
  const LH = ($alpine.loginHistory = $alpine.loginHistory);

  // state
  LH.ui ??= { loading: false };
  LH.rows ??= [];
  LH.filters ??= { user_keyword: '', keyword: '', from_date: '', to_date: '' };
  LH.pagination ??= {
    current_page: 1,
    last_page: 1,
    per_page: 20,
    total: 0,
    from: 0,
    to: 0,
    sort_by: 'logged_in_at',
    sort_order: 'desc',
  };
  LH.filters.user_ids ??= []; // 選択したユーザーID配列
  LH.userSearch ??= ''; // ユーザー検索キーワード
  LH.userOptions ??= []; // 候補（軽量）
  LH.users ??= []; // 生データ（必要なら保持）
  LH.ui.usersLoading ??= false;
  LH.ui.userOpen ??= false;
  // 選択表示用ラベル解決
  LH.userMap ??= new Map();
  LH.userLabel = (id) => {
    const rec = LH.userMap.get(id);
    return rec ? `[${rec.login_id}] ${rec.name}` : `ID:${id}`;
  };

  // 選択操作
  LH.toggleUser = (opt) => {
    const id = opt.id;
    if (!id) return;
    const idx = LH.filters.user_ids.indexOf(id);
    if (idx >= 0) LH.filters.user_ids.splice(idx, 1);
    else LH.filters.user_ids.push(id);
    // キャッシュ
    LH.userMap.set(id, opt);
    // 選択と同時に再検索
    LH.refresh(true);
  };

  LH.removeUser = (id) => {
    const idx = LH.filters.user_ids.indexOf(id);
    if (idx >= 0) LH.filters.user_ids.splice(idx, 1);
    LH.refresh(true);
  };

  LH.clearUsers = () => {
    LH.filters.user_ids = [];
    LH.refresh(true);
  };

  // 初回オープン時に読み込み
  LH.ensureUsersLoaded = async () => {
    if ((LH.userOptions?.length || 0) === 0) {
      await LH.loadUsers(1);
    }
  };

  // あなたの loadUsers を LH に移植（tenant 変数は既存の tn を使用）
  LH.loadUsers = async (page = 1) => {
    try {
      LH.ui.usersLoading = true;
      LH.userOptions = [];

      const params = {
        page,
        keyword: LH.userSearch || '',
        // 必要に応じて以下の絞り込みをバインドしてください
        role: LH.selectedRole || '',
        permission: LH.selectedPermission || '',
        store: LH.selectedStore || '',
        supplier_id: LH.selectedSupplier || '',
      };

      const response = await (axios || window.axios).get(`/api/backend/${tn}/users?page=${page}`, { params });

      const payload = response?.data?.data ?? {};
      const rows = Array.isArray(payload?.data) ? payload.data : [];

      // 軽量オプション + 表示用マップ
      LH.userOptions = rows.map((user) => {
        const opt = {
          id: user?.id,
          login_id: user?.login_id || '',
          name: user?.user_name || user?.name || '',
          email: user?.email || '',
        };
        LH.userMap.set(opt.id, opt);
        return opt;
      });

      // （必要ならページネーション情報を保持）
      LH.users = rows;
    } catch (e) {
      console.error('[login_history] loadUsers failed', e);
    } finally {
      LH.ui.usersLoading = false;
    }
  };
  // ── helpers ───────────────────────────────────────────────────────────────
  LH.fmt = (dt) => {
    if (!dt) return '-';
    const d = new Date(dt);
    const z = (n) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${z(d.getMonth() + 1)}-${z(d.getDate())} ${z(d.getHours())}:${z(d.getMinutes())}:${z(d.getSeconds())}`;
  };

  LH.sortIcon = (field) => {
    if (LH.pagination.sort_by !== field) return 'fas fa-sort text-gray-400';
    return LH.pagination.sort_order === 'asc' ? 'fas fa-sort-up' : 'fas fa-sort-down';
  };

  LH.sort = (field) => {
    if (LH.pagination.sort_by === field) {
      LH.pagination.sort_order = LH.pagination.sort_order === 'asc' ? 'desc' : 'asc';
    } else {
      LH.pagination.sort_by = field;
      LH.pagination.sort_order = 'asc';
    }
    LH.refresh(true);
  };

  LH.canPrev = () => LH.pagination.current_page > 1;
  LH.canNext = () => LH.pagination.current_page < (LH.pagination.last_page || 1);
  LH.prev = () => {
    if (LH.canPrev()) {
      LH.pagination.current_page--;
      LH.refresh();
    }
  };
  LH.next = () => {
    if (LH.canNext()) {
      LH.pagination.current_page++;
      LH.refresh();
    }
  };
  LH.goToFirst = () => {
    LH.pagination.current_page = 1;
    LH.refresh();
  };
  LH.goToLast = () => {
    LH.pagination.current_page = LH.pagination.last_page || 1;
    LH.refresh();
  };

  LH.resetFilters = () => {
    LH.filters = { user_keyword: '', keyword: '', from_date: '', to_date: '' };
    LH.pagination.current_page = 1;
    LH.refresh(true);
  };

  LH.toggleAgent = (row) => {
    row.__agentOpen = !row.__agentOpen;
  };

  LH.copy = (text) => {
    if (!text) return;
    navigator.clipboard
      .writeText(text)
      .then(
        () =>
          toastr?.success?.(window.langs('lang.label_7172a6f4')) ??
          Swal?.fire?.(window.langs('lang.label_9e646d1a'), window.langs('lang.label_7172a6f4'), 'success'),
      )
      .catch(
        () =>
          toastr?.error?.(window.langs('lang.label_a3be8780')) ??
          Swal?.fire?.(window.langs('lang.error_title'), window.langs('lang.label_a3be8780'), 'error'),
      );
  };

  // Build params (aligns with backend index you wrote earlier)
  const buildParams = () => {
    const p = {
      page: LH.pagination.current_page,
      per_page: LH.pagination.per_page,
      sort_by: LH.pagination.sort_by,
      sort_order: LH.pagination.sort_order,
      keyword: LH.filters.keyword || '',
      from_date: LH.filters.from_date || '',
      to_date: LH.filters.to_date || '',
    };

    // If user_keyword is numeric, pass as user_id; otherwise pass it through (backend can ignore if unsupported)
    const uk = (LH.filters.user_keyword || '').trim();
    if (uk) {
      const maybeId = parseInt(uk, 10);
      if (!Number.isNaN(maybeId) && String(maybeId) === uk) {
        p.user_id = maybeId;
      }
      p.user_keyword = uk; // optional fuzzy (login_id / name) if your backend supports it
    }
    if (Array.isArray(LH.filters.user_ids) && LH.filters.user_ids.length > 0) {
      p.user_id = LH.filters.user_ids;
    }
    return p;
  };

  // ── fetch list ────────────────────────────────────────────────────────────
  LH.refresh = async (resetPage = false) => {
    try {
      if (resetPage) LH.pagination.current_page = 1;
      LH.ui.loading = true;

      const res = await http.get(`/api/backend/${tn}/login_history`, { params: buildParams() });

      // Normalize:
      // - top-level wrapped: { status, data: <paginator>, expiration }
      // - plain paginator:   { current_page, data: [...], ... }
      const top = res?.data ?? {};
      const paginator = top?.data && typeof top.data === 'object' && !Array.isArray(top.data) ? top.data : top;

      const rows = paginator?.data ?? paginator?.items ?? [];
      LH.rows = (Array.isArray(rows) ? rows : []).map((x) => ({ ...x, __agentOpen: false }));

      // Pagination fields from the normalized paginator
      LH.pagination.current_page = paginator?.current_page ?? 1;
      LH.pagination.last_page = paginator?.last_page ?? 1;
      LH.pagination.per_page = paginator?.per_page ?? LH.pagination.per_page;
      LH.pagination.total = paginator?.total ?? LH.rows.length;
      LH.pagination.from = paginator?.from ?? (LH.rows.length ? 1 : 0);
      LH.pagination.to = paginator?.to ?? LH.rows.length;

      // (Optional) expose token expiry if you want to show it somewhere
      LH.tokenExpiration = top?.expiration ?? null;
    } catch (e) {
      console.error('[tab:login_history] fetch failed', e);
      Swal?.fire?.(window.langs('lang.error_title'), window.langs('lang.label_3203bb2c'), 'error');
    } finally {
      LH.ui.loading = false;
    }
  };

  LH.refreshHard = () => LH.refresh(true);

  // ── CSV export (client-side over current page; adjust to call server if needed) ─
  LH.exportCsv = () => {
    if (!LH.rows?.length) return;
    const headers = [
      'id',
      'user_id',
      'user_name',
      'login_id',
      'ip_address',
      'system_name',
      'user_agent',
      'logged_in_at',
      'sso_accessed_time',
      'created_at',
    ];
    const esc = (v) => {
      const s = (v ?? '').toString().replaceAll('"', '""');
      return /[",\n]/.test(s) ? `"${s}"` : s;
    };
    const lines = [
      headers.join(','),
      ...LH.rows.map((r) =>
        [
          r.id,
          r.user_id ?? r.user?.id ?? '',
          r.user?.user_name ?? '',
          r.user?.login_id ?? '',
          r.ip_address ?? '',
          r.system_name ?? '',
          r.user_agent ?? '',
          r.logged_in_at ?? '',
          r.sso_accessed_time ?? '',
          r.created_at ?? '',
        ]
          .map(esc)
          .join(','),
      ),
    ];
    const blob = new Blob([lines.join('\n')], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    const ts = new Date();
    const z = (n) => String(n).padStart(2, '0');
    const stamp = `${ts.getFullYear()}${z(ts.getMonth() + 1)}${z(ts.getDate())}_${z(ts.getHours())}${z(ts.getMinutes())}${z(ts.getSeconds())}`;
    a.href = url;
    a.download = `login_history_${stamp}.csv`;
    a.click();
    URL.revokeObjectURL(url);
  };

  // ── init (optional progress hooks) ────────────────────────────────────────
  LH._inited ??= false;
  if (!LH._inited) {
    LH._inited = true;
    try {
      progress?.(10, window.langs('lang.label_3efd7412'));
      progress?.(40, window.langs('lang.label_0fe9d460'));
      await LH.refresh(true);
      progress?.(90, window.langs('lang.label_6b2dfe06'));
    } catch (e) {
      console.error('[tab:login_history] init failed', e);
    }
  }

  // ── (Optional) DOM delegation for buttons if you use data-attrs ──────────
  $alpine._loginHistoryBoundOnce ??= false;
  if (!$alpine._loginHistoryBoundOnce && host?.addEventListener) {
    $alpine._loginHistoryBoundOnce = true;
    host.addEventListener('click', (e) => {
      const el = e.target.closest?.('[data-login-history-export]');
      if (el) LH.exportCsv();
    });
  }
}
