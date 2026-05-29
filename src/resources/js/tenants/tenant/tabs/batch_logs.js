// resources/js/your-path/tabs/batch_logs.js
export default async function ({ $alpine, axios, Swal, tenant, sleep, progress, root }) {
  // ── setup ─────────────────────────────────────────────────────────────────
  const http = axios || window.axios;
  const tn = tenant?.tenant_name || window.tenant?.tenant_name;
  const host = root || $alpine?.$root || document;

  // namespace
  $alpine.batchLogs ??= {};
  const BL = ($alpine.batchLogs = $alpine.batchLogs);

  // ── state ────────────────────────────────────────────────────────────────
  BL.ui ??= { loading: false, usersLoading: false, userOpen: false };
  BL.rows ??= [];
  BL.userOptions ??= [];
  BL.userSearch ??= '';
  BL.userMap ??= new Map();

  BL.filters ??= {
    log_type: 'all', // e.g. 'import' | 'export' | 'error' | 'all'
    keyword: '',
    from_date: '',
    to_date: '',
    user_ids: [], // multiselect
  };

  BL.pagination ??= {
    current_page: 1,
    last_page: 1,
    per_page: 20,
    total: 0,
    from: 0,
    to: 0,
    sort_by: 'created_at',
    sort_order: 'desc',
  };

  // ── helpers ───────────────────────────────────────────────────────────────
  BL.fmt = (dt) => {
    if (!dt) return '-';
    const d = new Date(dt);
    const z = (n) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${z(d.getMonth() + 1)}-${z(d.getDate())} ${z(d.getHours())}:${z(d.getMinutes())}:${z(d.getSeconds())}`;
  };

  BL.sortIcon = (field) => {
    if (BL.pagination.sort_by !== field) return 'fas fa-sort text-gray-400';
    return BL.pagination.sort_order === 'asc' ? 'fas fa-sort-up' : 'fas fa-sort-down';
  };

  BL.sort = (field) => {
    if (BL.pagination.sort_by === field) {
      BL.pagination.sort_order = BL.pagination.sort_order === 'asc' ? 'desc' : 'asc';
    } else {
      BL.pagination.sort_by = field;
      BL.pagination.sort_order = 'asc';
    }
    BL.refresh(true);
  };

  BL.canPrev = () => BL.pagination.current_page > 1;
  BL.canNext = () => BL.pagination.current_page < (BL.pagination.last_page || 1);
  BL.prev = () => {
    if (BL.canPrev()) {
      BL.pagination.current_page--;
      BL.refresh();
    }
  };
  BL.next = () => {
    if (BL.canNext()) {
      BL.pagination.current_page++;
      BL.refresh();
    }
  };
  BL.goToFirst = () => {
    BL.pagination.current_page = 1;
    BL.refresh();
  };
  BL.goToLast = () => {
    BL.pagination.current_page = BL.pagination.last_page || 1;
    BL.refresh();
  };

  BL.resetFilters = () => {
    BL.filters = { log_type: 'all', keyword: '', from_date: '', to_date: '', user_ids: [] };
    BL.pagination.current_page = 1;
    BL.refresh(true);
  };

  // chips helpers
  BL.userLabel = (id) => {
    const rec = BL.userMap.get(id);
    return rec ? `[${rec.login_id}] ${rec.name}` : `ID:${id}`;
  };
  BL.toggleUser = (opt) => {
    const id = opt?.id;
    if (!id) return;
    const i = BL.filters.user_ids.indexOf(id);
    if (i >= 0) BL.filters.user_ids.splice(i, 1);
    else BL.filters.user_ids.push(id);
    BL.userMap.set(id, opt);
    BL.refresh(true);
  };
  BL.removeUser = (id) => {
    const i = BL.filters.user_ids.indexOf(id);
    if (i >= 0) BL.filters.user_ids.splice(i, 1);
    BL.refresh(true);
  };
  BL.clearUsers = () => {
    BL.filters.user_ids = [];
    BL.refresh(true);
  };

  // ── users loader (compact) ────────────────────────────────────────────────
  BL.ensureUsersLoaded = async () => {
    if ((BL.userOptions?.length || 0) === 0) await BL.loadUsers(1);
  };

  BL.loadUsers = async (page = 1) => {
    try {
      BL.ui.usersLoading = true;
      BL.userOptions = [];
      const params = { page, keyword: BL.userSearch || '' };
      const resp = await http.get(`/api/backend/${tn}/users?page=${page}`, { params });
      const payload = resp?.data?.data ?? {};
      const rows = Array.isArray(payload?.data) ? payload.data : [];
      BL.userOptions = rows.map((u) => {
        const opt = {
          id: u?.id,
          login_id: u?.login_id || '',
          name: u?.user_name || u?.name || '',
          email: u?.email || '',
        };
        BL.userMap.set(opt.id, opt);
        return opt;
      });
    } catch (e) {
      console.error('[batch_logs] loadUsers failed', e);
    } finally {
      BL.ui.usersLoading = false;
    }
  };

  // ── params builder ────────────────────────────────────────────────────────
  const buildParams = () => {
    const p = {
      page: BL.pagination.current_page,
      per_page: BL.pagination.per_page,
      sort_by: BL.pagination.sort_by,
      sort_order: BL.pagination.sort_order,
      keyword: BL.filters.keyword || '',
      from_date: BL.filters.from_date || '',
      to_date: BL.filters.to_date || '',
    };
    if (BL.filters.log_type && BL.filters.log_type !== 'all') p.log_type = BL.filters.log_type;
    if (Array.isArray(BL.filters.user_ids) && BL.filters.user_ids.length > 0) p.user_id = BL.filters.user_ids;
    return p;
  };

  // ── fetch list ────────────────────────────────────────────────────────────
  BL.refresh = async (resetPage = false) => {
    try {
      if (resetPage) BL.pagination.current_page = 1;
      BL.ui.loading = true;

      const res = await http.get(`/api/backend/${tn}/cron_history`, { params: buildParams() });

      // Normalize { status, data: paginator } OR plain paginator
      const top = res?.data ?? {};
      const paginator = top?.data && typeof top.data === 'object' && !Array.isArray(top.data) ? top.data : top;

      const rows = paginator?.data ?? paginator?.items ?? [];
      BL.rows = (Array.isArray(rows) ? rows : []).map((x) => ({ ...x, __open: false }));

      BL.pagination.current_page = paginator?.current_page ?? 1;
      BL.pagination.last_page = paginator?.last_page ?? 1;
      BL.pagination.per_page = paginator?.per_page ?? BL.pagination.per_page;
      BL.pagination.total = paginator?.total ?? BL.rows.length;
      BL.pagination.from = paginator?.from ?? (BL.rows.length ? 1 : 0);
      BL.pagination.to = paginator?.to ?? BL.rows.length;
    } catch (e) {
      console.error('[tab:batch_logs] fetch failed', e);
      Swal?.fire?.(window.langs('lang.error_title'), window.langs('lang.label_92092aad'), 'error');
    } finally {
      BL.ui.loading = false;
    }
  };

  BL.refreshHard = () => BL.refresh(true);

  // ── CSV export (current page) ─────────────────────────────────────────────
  BL.exportCsv = () => {
    if (!BL.rows?.length) return;
    const headers = [
      'log_id',
      'data_id',
      'log_type',
      'message',
      'target_table',
      'user_id',
      'user_login_id',
      'user_name',
      'created_at',
      'updated_at',
    ];
    const esc = (v) => {
      const s = (v ?? '').toString().replaceAll('"', '""');
      return /[",\n]/.test(s) ? `"${s}"` : s;
    };
    const lines = [
      headers.join(','),
      ...BL.rows.map((r) =>
        [
          r.log_id,
          r.data_id ?? '',
          r.log_type ?? '',
          r.message ?? '',
          r.target_table ?? '',
          r.user_id ?? r.user?.id ?? '',
          r.user?.login_id ?? '',
          r.user?.user_name ?? '',
          r.created_at ?? '',
          r.updated_at ?? '',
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
    a.download = `batch_logs_${stamp}.csv`;
    a.click();
    URL.revokeObjectURL(url);
  };

  // ── init ──────────────────────────────────────────────────────────────────
  BL._inited ??= false;
  if (!BL._inited) {
    BL._inited = true;
    try {
      progress?.(10, window.langs('lang.label_f814c078'));
      progress?.(40, window.langs('lang.label_87691539'));
      await BL.refresh(true);
      progress?.(90, window.langs('lang.label_6b2dfe06'));
    } catch (e) {
      console.error('[tab:batch_logs] init failed', e);
    }
  }

  // Optional: DOM delegation for a generic data attribute export trigger
  $alpine._batchLogsBoundOnce ??= false;
  if (!$alpine._batchLogsBoundOnce && host?.addEventListener) {
    $alpine._batchLogsBoundOnce = true;
    host.addEventListener('click', (e) => {
      const el = e.target.closest?.('[data-batch-logs-export]');
      if (el) BL.exportCsv();
    });
  }
}
