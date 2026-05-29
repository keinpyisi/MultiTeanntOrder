export default async function ({ $alpine, axios, Swal, tenant, sleep, progress, root }) {
  // ── setup ─────────────────────────────────────────────────────────────────
  const http = axios || window.axios;
  const tn = tenant?.tenant_name || window.tenant?.tenant_name;
  const host = root || $alpine?.$root || document;

  $alpine.queueLogs ??= {};
  const QL = ($alpine.queueLogs = $alpine.queueLogs);

  // ── state ────────────────────────────────────────────────────────────────
  QL.ui ??= { loading: false, usersLoading: false };
  QL.rows ??= [];
  QL.filters ??= {
    keyword: '',
    from_date: '',
    to_date: '',
    user_ids: [],
  };

  QL.pagination ??= {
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
  QL.fmt = (dt) => {
    if (!dt) return '-';
    const d = new Date(dt);
    const z = (n) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${z(d.getMonth() + 1)}-${z(d.getDate())} ${z(d.getHours())}:${z(d.getMinutes())}:${z(d.getSeconds())}`;
  };

  QL.sortIcon = (field) => {
    if (QL.pagination.sort_by !== field) return 'fas fa-sort text-gray-400';
    return QL.pagination.sort_order === 'asc' ? 'fas fa-sort-up' : 'fas fa-sort-down';
  };

  QL.sort = (field) => {
    if (QL.pagination.sort_by === field) {
      QL.pagination.sort_order = QL.pagination.sort_order === 'asc' ? 'desc' : 'asc';
    } else {
      QL.pagination.sort_by = field;
      QL.pagination.sort_order = 'asc';
    }
    QL.refresh(true);
  };

  QL.canPrev = () => QL.pagination.current_page > 1;
  QL.canNext = () => QL.pagination.current_page < (QL.pagination.last_page || 1);
  QL.prev = () => {
    if (QL.canPrev()) {
      QL.pagination.current_page--;
      QL.refresh();
    }
  };
  QL.next = () => {
    if (QL.canNext()) {
      QL.pagination.current_page++;
      QL.refresh();
    }
  };
  QL.goToFirst = () => {
    QL.pagination.current_page = 1;
    QL.refresh();
  };
  QL.goToLast = () => {
    QL.pagination.current_page = QL.pagination.last_page || 1;
    QL.refresh();
  };

  QL.resetFilters = () => {
    QL.filters = { keyword: '', from_date: '', to_date: '', user_ids: [] };
    QL.pagination.current_page = 1;
    QL.refresh(true);
  };

  // ── params builder ────────────────────────────────────────────────────────
  const buildParams = () => ({
    page: QL.pagination.current_page,
    per_page: QL.pagination.per_page,
    sort_by: QL.pagination.sort_by,
    sort_order: QL.pagination.sort_order,
    keyword: QL.filters.keyword || '',
    from_date: QL.filters.from_date || '',
    to_date: QL.filters.to_date || '',
  });

  // ── fetch list ────────────────────────────────────────────────────────────
  QL.refresh = async (resetPage = false) => {
    try {
      if (resetPage) QL.pagination.current_page = 1;
      QL.ui.loading = true;

      const res = await http.get(`/api/backend/${tn}/queue_history`, { params: buildParams() });

      const top = res?.data ?? {};
      const paginator = top?.data && typeof top.data === 'object' && !Array.isArray(top.data) ? top.data : top;

      const rows = paginator?.data ?? paginator?.items ?? [];
      QL.rows = (Array.isArray(rows) ? rows : []).map((x) => {
        return {
          ...x,
          // Normalized, in case your API uses status_text vs status
          status: x.status ?? x.status_text ?? null,
          // Ensure string trims & sensible defaults
          job_class: x.job_class ?? null,
          queue: (x.queue ?? '').toString().trim() || null,
          job_id: (x.job_id ?? '').toString().trim() || null,
          uuid: (x.uuid ?? '').toString().trim() || null,
          attempts: Number(x.attempts ?? 0),
          __open: false,
        };
      });

      QL.pagination.current_page = paginator?.current_page ?? 1;
      QL.pagination.last_page = paginator?.last_page ?? 1;
      QL.pagination.per_page = paginator?.per_page ?? QL.pagination.per_page;
      QL.pagination.total = paginator?.total ?? QL.rows.length;
      QL.pagination.from = paginator?.from ?? (QL.rows.length ? 1 : 0);
      QL.pagination.to = paginator?.to ?? QL.rows.length;
    } catch (e) {
      console.error('[tab:queue_logs] fetch failed', e);
      Swal?.fire?.(window.langs('lang.error_title'), window.langs('lang.label_682be596'), 'error');
    } finally {
      QL.ui.loading = false;
    }
  };

  QL.refreshHard = () => QL.refresh(true);

  // ── CSV export ────────────────────────────────────────────────────────────
  QL.exportCsv = () => {
    if (!QL.rows?.length) return;
    const headers = ['log_id', 'status', 'job_class', 'queue', 'job_id', 'uuid', 'attempts', 'message', 'created_at'];
    const esc = (v) => {
      const s = (v ?? '').toString().replaceAll('"', '""');
      return /[",\n]/.test(s) ? `"${s}"` : s;
    };
    const lines = [
      headers.join(','),
      ...QL.rows.map((r) =>
        [
          r.log_id,
          r.status ?? '',
          r.job_class ?? '',
          r.queue ?? '',
          r.job_id ?? '',
          r.uuid ?? '',
          r.attempts ?? '',
          r.message ?? '',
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
    a.download = `queue_logs_${stamp}.csv`;
    a.click();
    URL.revokeObjectURL(url);
  };

  // ── init ──────────────────────────────────────────────────────────────────
  QL._inited ??= false;
  if (!QL._inited) {
    QL._inited = true;
    try {
      progress?.(10, window.langs('lang.label_125b4c2e'));
      progress?.(40, window.langs('lang.label_87691539'));
      await QL.refresh(true);
      progress?.(90, window.langs('lang.label_6b2dfe06'));
    } catch (e) {
      console.error('[tab:queue_logs] init failed', e);
    }
  }

  // optional DOM event for CSV trigger
  $alpine._queueLogsBoundOnce ??= false;
  if (!$alpine._queueLogsBoundOnce && host?.addEventListener) {
    $alpine._queueLogsBoundOnce = true;
    host.addEventListener('click', (e) => {
      const el = e.target.closest?.('[data-queue-logs-export]');
      if (el) QL.exportCsv();
    });
  }
}
