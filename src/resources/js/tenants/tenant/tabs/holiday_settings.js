// resources/js/your-path/tabs/holiday_settings.js
export default async function ({ $alpine, axios, Swal, tenant, sleep, progress, root }) {
  const http = axios || window.axios;
  const tn = tenant?.tenant_name || window.tenant?.tenant_name;

  $alpine.holidaySettings ??= {};
  const HS = ($alpine.holidaySettings = $alpine.holidaySettings);

  // -------------------------
  // state
  // -------------------------
  HS.ui ??= {
    loading: false,
    saving: false,
    dirty: false,

    // list ui
    q: '',
    type: '',
    sort: 'date_asc',
    colorWeekends: true,

    // modal
    modalOpen: false,
    editingDate: null,

    // import
    importOpen: false,
    importText: '',
  };

  HS.issues ??= { invalidDates: 0, duplicateDates: 0 };

  HS.meta ??= {
    country: 'JP',
    year: new Date().getFullYear(),
    timezone: 'Asia/Tokyo',
    date_format: 'YYYY-MM-DD',
    notes: [],
  };

  // canonical map storage: { "YYYY-MM-DD": { name_ja, name_en, type, ... } }
  HS.holidays ??= {};

  HS.form ??= {
    date: '',
    name_ja: '',
    name_en: '',
    type: 'national_holiday',
    rule: '',
    substitute_for: '',
  };
  HS.formErrors ??= {};

  // calendar
  HS.weekdays ??= [
    window.langs('lang.label_3edddd85'),
    window.langs('lang.label_e42b99d5'),
    window.langs('lang.label_df3bbd52'),
    window.langs('lang.label_eab619fb'),
    window.langs('lang.label_e0a5e08a'),
    window.langs('lang.label_9c418985'),
    window.langs('lang.label_06da773f'),
  ];
  HS.cal ??= { y: new Date().getFullYear(), m: new Date().getMonth() + 1 }; // 1-12
  HS.currentYear = () => {
    // Priority:
    // 1) meta.year (if user edited)
    // 2) system year
    return Number(HS.meta?.year) || new Date().getFullYear();
  };

  HS.nextYear = () => HS.currentYear() + 1;

  // -------------------------
  // helpers
  // -------------------------
  const pad2 = (n) => String(n).padStart(2, '0');

  HS.markDirty = () => {
    HS.ui.dirty = true;
  };

  HS.isValidDateKey = (s) => /^\d{4}-\d{2}-\d{2}$/.test(String(s || ''));

  HS.count = () => Object.keys(HS.holidays || {}).length;

  HS.typePillClass = (type) => {
    switch (type) {
      case 'national_holiday':
        return 'bg-emerald-50 text-emerald-700 ring-emerald-200';
      case 'substitute_holiday':
        return 'bg-amber-50 text-amber-800 ring-amber-200';
      case 'custom':
        return 'bg-sky-50 text-sky-700 ring-sky-200';
      default:
        return 'bg-gray-50 text-gray-700 ring-gray-200';
    }
  };

  // flatten to rows for table
  HS.rows = () => {
    const map = HS.holidays || {};
    return Object.keys(map)
      .sort()
      .map((date) => {
        const h = map[date] || {};
        return {
          date,
          name_ja: h.name_ja || '',
          name_en: h.name_en || '',
          type: h.type || 'custom',
          rule: h.rule || '',
          substitute_for: h.substitute_for || '',
        };
      });
  };

  HS.filteredRows = () => {
    let rows = HS.rows();

    // filter type
    if (HS.ui.type) rows = rows.filter((r) => r.type === HS.ui.type);

    // query
    const q = (HS.ui.q || '').trim().toLowerCase();
    if (q) {
      rows = rows.filter((r) => {
        const blob = [r.date, r.name_ja, r.name_en, r.type, r.rule, r.substitute_for].join(' ').toLowerCase();
        return blob.includes(q);
      });
    }

    // sort
    switch (HS.ui.sort) {
      case 'date_desc':
        rows = rows.slice().sort((a, b) => (a.date < b.date ? 1 : -1));
        break;
      case 'name_ja_asc':
        rows = rows.slice().sort((a, b) => (a.name_ja || '').localeCompare(b.name_ja || '', 'ja'));
        break;
      case 'name_ja_desc':
        rows = rows.slice().sort((a, b) => (b.name_ja || '').localeCompare(a.name_ja || '', 'ja'));
        break;
      case 'date_asc':
      default:
        rows = rows.slice().sort((a, b) => (a.date > b.date ? 1 : -1));
        break;
    }

    // issues compute (cheap)
    HS.computeIssues();
    return rows;
  };

  HS.clearQuery = () => {
    HS.ui.q = '';
    HS.ui.type = '';
    HS.ui.sort = 'date_asc';
  };

  HS.computeIssues = () => {
    const keys = Object.keys(HS.holidays || {});
    let invalid = 0;
    let dup = 0;

    // keys are unique by definition in object, but we keep dup for future-proof if you switch to array
    const seen = new Set();
    keys.forEach((k) => {
      if (!HS.isValidDateKey(k)) invalid++;
      if (seen.has(k)) dup++;
      seen.add(k);
    });

    HS.issues.invalidDates = invalid;
    HS.issues.duplicateDates = dup;
  };

  // -------------------------
  // calendar (label follows header language)
  // -------------------------
  const monthNamesEn = [
    'January',
    'February',
    'March',
    'April',
    'May',
    'June',
    'July',
    'August',
    'September',
    'October',
    'November',
    'December',
  ];
  HS.calLabel = () => {
    if (window.Laravel?.lang === 'en') {
      return `${monthNamesEn[(HS.cal.m || 1) - 1]} ${HS.cal.y}`;
    }
    return `${HS.cal.y}年 ${HS.cal.m}月`;
  };

  const toDateKey = (y, m, d) => `${y}-${pad2(m)}-${pad2(d)}`;

  const daysInMonth = (y, m) => new Date(y, m, 0).getDate(); // m:1-12

  HS.calendarCells = () => {
    const y = HS.cal.y;
    const m = HS.cal.m;

    const first = new Date(y, m - 1, 1);
    const startDow = first.getDay(); // 0..6 (Sun..Sat)
    const dim = daysInMonth(y, m);

    // previous month
    const pm = m === 1 ? 12 : m - 1;
    const py = m === 1 ? y - 1 : y;
    const pdim = daysInMonth(py, pm);

    const cells = [];
    // leading
    for (let i = 0; i < startDow; i++) {
      const day = pdim - (startDow - 1 - i);
      const key = toDateKey(py, pm, day);
      cells.push({
        key,
        y: py,
        m: pm,
        day,
        inMonth: false,
        isHoliday: !!HS.holidays?.[key],
        holiday: HS.holidays?.[key] || null,
        dow: i,
      });
    }

    // current month
    for (let d = 1; d <= dim; d++) {
      const key = toDateKey(y, m, d);
      const dt = new Date(y, m - 1, d);
      const dow = dt.getDay();
      cells.push({
        key,
        y,
        m,
        day: d,
        inMonth: true,
        isHoliday: !!HS.holidays?.[key],
        holiday: HS.holidays?.[key] || null,
        dow,
      });
    }

    // trailing to fill 6 rows (42)
    while (cells.length < 42) {
      const idx = cells.length - (startDow + dim);
      const day = idx + 1;
      const nm = m === 12 ? 1 : m + 1;
      const ny = m === 12 ? y + 1 : y;
      const key = toDateKey(ny, nm, day);
      const dt = new Date(ny, nm - 1, day);
      cells.push({
        key,
        y: ny,
        m: nm,
        day,
        inMonth: false,
        isHoliday: !!HS.holidays?.[key],
        holiday: HS.holidays?.[key] || null,
        dow: dt.getDay(),
      });
    }

    return cells;
  };

  HS.calCellClass = (cell) => {
    const weekend = cell.dow === 0 || cell.dow === 6;
    const holiday = cell.isHoliday;

    const parts = [];
    if (!cell.inMonth) parts.push('opacity-70');
    if (HS.ui.colorWeekends && weekend && !holiday) {
      parts.push(cell.dow === 0 ? 'bg-rose-50 border-rose-100' : 'bg-sky-50 border-sky-100');
    }
    if (holiday) parts.push('bg-red-50 border-red-200 ring-1 ring-red-200');
    return parts.join(' ');
  };

  HS.calPrev = () => {
    if (HS.cal.m === 1) {
      HS.cal.m = 12;
      HS.cal.y--;
    } else HS.cal.m--;
  };

  HS.calNext = () => {
    if (HS.cal.m === 12) {
      HS.cal.m = 1;
      HS.cal.y++;
    } else HS.cal.m++;
  };

  HS.calToday = () => {
    const t = new Date();
    HS.cal.y = t.getFullYear();
    HS.cal.m = t.getMonth() + 1;
  };

  HS.onCalClick = (cell) => {
    // edit existing or quick-add
    if (cell?.key) {
      HS.openEdit(cell.key, /*fromCalendar*/ true);
      if (!HS.holidays?.[cell.key]) {
        // if not exists, prefill date
        HS.form.date = cell.key;
      }
    }
  };

  // -------------------------
  // modal operations
  // -------------------------
  HS.openAdd = () => {
    HS.formErrors = {};
    HS.ui.editingDate = null;
    HS.form = {
      date: '',
      name_ja: '',
      name_en: '',
      type: 'national_holiday',
      rule: '',
      substitute_for: '',
    };
    HS.ui.modalOpen = true;
  };

  HS.openEdit = (dateKey) => {
    HS.formErrors = {};
    HS.ui.editingDate = dateKey || null;

    const h = HS.holidays?.[dateKey] || {};
    HS.form = {
      date: dateKey || '',
      name_ja: h.name_ja || '',
      name_en: h.name_en || '',
      type: h.type || 'custom',
      rule: h.rule || '',
      substitute_for: h.substitute_for || '',
    };
    HS.ui.modalOpen = true;
  };

  HS.closeModal = () => {
    HS.ui.modalOpen = false;
    HS.ui.editingDate = null;
  };

  HS.validateForm = () => {
    const e = {};
    const date = String(HS.form.date || '').trim();
    if (!HS.isValidDateKey(date)) e.date = window.langs('lang.label_d497b494');
    if (!String(HS.form.name_ja || '').trim()) e.name_ja = window.langs('lang.label_5f0a950e');
    HS.formErrors = e;
    return Object.keys(e).length === 0;
  };

  HS.submitModal = () => {
    if (!HS.validateForm()) return;

    const newKey = String(HS.form.date).trim();
    const oldKey = HS.ui.editingDate;

    // if date changed, move record
    if (oldKey && oldKey !== newKey) delete HS.holidays[oldKey];

    HS.holidays[newKey] = {
      name_ja: String(HS.form.name_ja || '').trim(),
      name_en: String(HS.form.name_en || '').trim(),
      type: HS.form.type || 'custom',
      ...(HS.form.rule ? { rule: String(HS.form.rule).trim() } : {}),
      ...(HS.form.substitute_for ? { substitute_for: String(HS.form.substitute_for).trim() } : {}),
    };

    HS.markDirty();
    HS.closeModal();
  };

  HS.remove = async (dateKey, silent = false) => {
    if (!dateKey) return;

    if (!silent) {
      const ok = await Swal?.fire?.({
        title: window.langs('lang.label_1f7282ec'),
        text: `${dateKey} の祝日を削除します。`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: window.langs('lang.delete'),
        cancelButtonText: window.langs('lang.cancel'),
      });
      if (!ok?.isConfirmed) return;
    }

    delete HS.holidays[dateKey];
    HS.markDirty();
    if (silent) HS.closeModal();
  };

  HS.previewJson = () => {
    const key = String(HS.form.date || '').trim() || 'YYYY-MM-DD';
    const sample = {
      [key]: {
        name_ja: HS.form.name_ja || '',
        name_en: HS.form.name_en || '',
        type: HS.form.type || 'custom',
        ...(HS.form.rule ? { rule: HS.form.rule } : {}),
        ...(HS.form.substitute_for ? { substitute_for: HS.form.substitute_for } : {}),
      },
    };
    return JSON.stringify(sample, null, 2);
  };

  // -------------------------
  // import/export
  // -------------------------
  HS.openImport = () => {
    HS.ui.importText = '';
    HS.ui.importOpen = true;
  };
  HS.closeImport = () => {
    HS.ui.importOpen = false;
  };

  HS.applyImport = () => {
    try {
      const obj = JSON.parse(HS.ui.importText || '{}');
      const meta = obj?.meta || {};
      const holidays = obj?.holidays || {};

      if (typeof holidays !== 'object' || Array.isArray(holidays)) {
        throw new Error('holidays must be an object map');
      }

      HS.meta = {
        country: meta.country || HS.meta.country || 'JP',
        year: meta.year || HS.meta.year || new Date().getFullYear(),
        timezone: meta.timezone || HS.meta.timezone || 'Asia/Tokyo',
        date_format: meta.date_format || HS.meta.date_format || 'YYYY-MM-DD',
        notes: Array.isArray(meta.notes) ? meta.notes : [],
      };

      HS.holidays = holidays;
      HS.markDirty();
      HS.closeImport();

      Swal?.fire?.('OK', window.langs('lang.label_083344e3'), 'success');
    } catch (e) {
      console.error('[holiday_settings] import failed', e);
      Swal?.fire?.(window.langs('lang.error_title'), window.langs('lang.label_59f8b4b4'), 'error');
    }
  };

  HS.exportJson = () => {
    const payload = {
      meta: HS.meta,
      holidays: HS.holidays,
    };
    const text = JSON.stringify(payload, null, 2);

    const blob = new Blob([text], { type: 'application/json;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    const ts = new Date();
    const stamp = `${ts.getFullYear()}${pad2(ts.getMonth() + 1)}${pad2(ts.getDate())}_${pad2(ts.getHours())}${pad2(ts.getMinutes())}${pad2(ts.getSeconds())}`;
    a.href = url;
    a.download = `holidays_${HS.meta?.country || 'XX'}_${HS.meta?.year || 'YYYY'}_${stamp}.json`;
    a.click();
    URL.revokeObjectURL(url);
  };

  // -------------------------
  // preset: your JP 2026 example
  // -------------------------
  HS.resetToNationalJP2026 = async () => {
    const ok = await Swal?.fire?.({
      title: window.langs('lang.label_80984405'),
      text: window.langs('lang.label_73e0ed04'),
      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: window.langs('lang.label_fbaf41a5'),
      cancelButtonText: window.langs('lang.cancel'),
    });
    if (!ok?.isConfirmed) return;

    HS.meta = {
      country: 'JP',
      year: 2026,
      timezone: 'Asia/Tokyo',
      date_format: 'YYYY-MM-DD',
      notes: [window.langs('lang.label_f87efaa2'), window.langs('lang.label_1634a498')],
    };

    HS.holidays = {
      '2026-01-01': {
        name_ja: window.langs('lang.label_27be7b70'),
        name_en: "New Year's Day",
        type: 'national_holiday',
      },
      '2026-01-12': {
        name_ja: window.langs('lang.label_42156586'),
        name_en: 'Coming of Age Day',
        type: 'national_holiday',
        rule: 'Second Monday of January',
      },
      '2026-02-11': {
        name_ja: window.langs('lang.label_ba882408'),
        name_en: 'National Foundation Day',
        type: 'national_holiday',
      },
      '2026-02-23': {
        name_ja: window.langs('lang.label_d98e3ddf'),
        name_en: "Emperor's Birthday",
        type: 'national_holiday',
      },
      '2026-03-20': {
        name_ja: window.langs('lang.label_ef1b7cab'),
        name_en: 'Vernal Equinox Day',
        type: 'national_holiday',
      },
      '2026-04-29': { name_ja: window.langs('lang.label_8669cc2e'), name_en: 'Showa Day', type: 'national_holiday' },
      '2026-05-03': {
        name_ja: window.langs('lang.label_d30f4a12'),
        name_en: 'Constitution Memorial Day',
        type: 'national_holiday',
      },
      '2026-05-04': { name_ja: window.langs('lang.label_3a52b4c3'), name_en: 'Greenery Day', type: 'national_holiday' },
      '2026-05-05': {
        name_ja: window.langs('lang.label_40940583'),
        name_en: "Children's Day",
        type: 'national_holiday',
      },
      '2026-05-06': {
        name_ja: window.langs('lang.label_d8dc6936'),
        name_en: 'Substitute Holiday',
        type: 'substitute_holiday',
        substitute_for: '2026-05-03',
      },
      '2026-07-20': {
        name_ja: window.langs('lang.label_8cce7a2a'),
        name_en: 'Marine Day',
        type: 'national_holiday',
        rule: 'Third Monday of July',
      },
      '2026-08-11': { name_ja: window.langs('lang.label_8ad24926'), name_en: 'Mountain Day', type: 'national_holiday' },
      '2026-09-21': {
        name_ja: window.langs('lang.label_e5bee87b'),
        name_en: 'Respect for the Aged Day',
        type: 'national_holiday',
        rule: 'Third Monday of September',
      },
      '2026-09-23': {
        name_ja: window.langs('lang.label_dc5aaf14'),
        name_en: 'Autumnal Equinox Day',
        type: 'national_holiday',
      },
      '2026-10-12': {
        name_ja: window.langs('lang.label_fba7ccf7'),
        name_en: 'Sports Day',
        type: 'national_holiday',
        rule: 'Second Monday of October',
      },
      '2026-11-03': { name_ja: window.langs('lang.label_282b12e4'), name_en: 'Culture Day', type: 'national_holiday' },
      '2026-11-23': {
        name_ja: window.langs('lang.label_6b0b7b8d'),
        name_en: 'Labor Thanksgiving Day',
        type: 'national_holiday',
      },
    };

    HS.markDirty();
    Swal?.fire?.('OK', window.langs('lang.label_60ff80f0'), 'success');
  };

  // -------------------------
  // API (load/save)
  // -------------------------
  // You can change endpoints to match your backend.
  // Expect:
  // GET  /api/backend/{tenant}/holiday_settings -> { data: { meta, holidays } } or { meta, holidays }
  // POST /api/backend/{tenant}/holiday_settings -> accepts { meta, holidays }
  HS.load = async () => {
    try {
      HS.ui.loading = true;
      const res = await http.get(`/api/backend/${tn}/holiday_settings`);
      const top = res?.data ?? {};
      const payload = top?.data && typeof top.data === 'object' ? top.data : top;

      if (payload?.meta) HS.meta = { ...HS.meta, ...payload.meta };
      if (payload?.holidays && typeof payload.holidays === 'object' && !Array.isArray(payload.holidays)) {
        HS.holidays = payload.holidays;
      }

      HS.ui.dirty = false;
    } catch (e) {
      console.error('[holiday_settings] load failed', e);
      // fallback: just keep defaults
    } finally {
      HS.ui.loading = false;
    }
  };
  HS.applyNationalJPNextYear = async () => {
    const currentYear = Number(HS.meta?.year) || new Date().getFullYear();
    const year = currentYear + 1;

    const ok = await (window.Swal || Swal)?.fire?.({
      title: `JP ${year} を適用します`,
      html: `
  <div class="text-left text-sm leading-relaxed">
    <div class="font-semibold text-amber-700">
      ⚠ 一度保存すると全テナントに適用されます
    </div>

    <div class="mt-2">
      日本の国民の祝日(${year})を自動生成して現在の内容へ反映します。<br/>
      （保存は別ボタンです）
    </div>

    <div class="mt-2 rounded-md bg-amber-50 p-2 text-xs text-amber-800 ring-1 ring-amber-200">
      <i class="fas fa-info-circle mr-1"></i>
      計算式で生成するため、祝日が実際の公布内容と <span class="font-semibold">ずれる場合があります</span>。
      適用後に必ず内容をご確認ください。
    </div>
  </div>
`,

      icon: 'warning',
      showCancelButton: true,
      confirmButtonText: window.langs('lang.label_d9e9895f'),
      cancelButtonText: window.langs('lang.cancel'),
    });

    if (!ok?.isConfirmed) return;

    // ---- Generate holiday map for year ----
    const payload = buildNationalJPHolidayPayload(year);

    // Apply to UI state
    HS.meta = payload.meta;
    HS.holidays = payload.holidays; // map keyed by YYYY-MM-DD
    HS.markDirty?.();

    window.toastr?.success?.(`JP ${year} を反映しました`) ??
      (window.Swal || Swal)?.fire?.(window.langs('lang.label_6b2dfe06'), `JP ${year} を反映しました`, 'success');
  };

  /**
   * Library-first generator (recommended)
   * Output format: { meta, holidays: { "YYYY-MM-DD": {name_ja,name_en,type,rule,substitute_for} } }
   */
  function buildNationalJPHolidayPayload(year) {
    const meta = {
      country: 'JP',
      year,
      timezone: 'Asia/Tokyo',
      date_format: 'YYYY-MM-DD',
      notes: [window.langs('lang.label_f87efaa2'), 'Generated by japanese-holidays-js when available.'],
    };

    // 1) Prefer japanese-holidays-js if loaded
    if (window.JapaneseHolidays?.getHolidaysOf) {
      const pad2 = (n) => String(n).padStart(2, '0');
      const toKey = (y, m, d) => `${y}-${pad2(m)}-${pad2(d)}`;

      const holidaysArr = window.JapaneseHolidays.getHolidaysOf(year) || [];
      const map = {};

      for (const h of holidaysArr) {
        // typical: { month: 1..12, day: 1..31, name: '...' }
        const m = Number(h?.month);
        const d = Number(h?.day);
        const name = String(h?.name || '').trim();
        if (!m || !d || !name) continue;

        const key = toKey(year, m, d);

        // Library usually returns official holiday days already (includes substitute/citizen’s in many implementations)
        // We store all as national_holiday unless the lib provides extra classification (most don’t).
        map[key] = {
          name_ja: name,
          name_en: '',
          type: 'national_holiday',
        };
      }

      return { meta, holidays: map };
    }

    // 2) Fallback to your calculation (less accurate)
    return buildNationalJPHolidayPayloadFallback(year, meta);
  }

  /**
   * Fallback calculation (your old idea), but FIXED:
   * - removes incorrect "Sep 20..24 => equinox" broad match
   * - removes invalid Dec rules (no Dec national holiday currently)
   * - still not perfect, but safer than before
   */
  function buildNationalJPHolidayPayloadFallback(year, meta) {
    const pad2 = (n) => String(n).padStart(2, '0');
    const toKey = (y, m, d) => `${y}-${pad2(m)}-${pad2(d)}`;

    const M_LIST = { JAN: 0, FEB: 1, MAR: 2, APR: 3, MAY: 4, JUN: 5, JUL: 6, AUG: 7, SEP: 8, OCT: 9, NOV: 10, DEC: 11 };
    const W_LIST = { SUN: 0, MON: 1, TUE: 2, WED: 3, THU: 4, FRI: 5, SAT: 6 };

    const mdays = [31, 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
    mdays[M_LIST.FEB] = isLeapYear(year) ? 29 : 28;

    // Rules table (modern, simplified)
    // NOTE: this still won't capture "Citizen’s Holiday".
    const rulesTbl = [
      [1, -2, 0, 0], // Jan: Jan 1, 2nd Mon
      [11, 23, 0, 0], // Feb: Feb 11, Feb 23
      [0, 0, 0, 0], // Mar: Equinox is computed separately
      [29, 0, 0, 0], // Apr: Apr 29
      [3, 4, 5, 0], // May: May 3,4,5
      [0, 0, 0, 0], // Jun
      [-3, 0, 0, 0], // Jul: 3rd Mon
      [11, 0, 0, 0], // Aug: Aug 11
      [-3, 0, 0, 0], // Sep: 3rd Mon, Equinox computed separately
      [-2, 0, 0, 0], // Oct: 2nd Mon
      [3, 23, 0, 0], // Nov: Nov 3, Nov 23
      [0, 0, 0, 0], // Dec: none (modern)
    ];

    const springEQ = calcVernalEquinoxDay(year);
    const fallEQ = calcAutumnEquinoxDay(year);

    const map = {};

    for (let month0 = 0; month0 < 12; month0++) {
      const month = month0 + 1;
      let mondayCount = 0;

      for (let day = 1; day <= mdays[month0]; day++) {
        const dow = new Date(year, month0, day).getDay();
        if (dow === W_LIST.MON) mondayCount++;

        // equinox exact days only
        if (month === 3 && day === springEQ) {
          map[toKey(year, month, day)] = {
            name_ja: window.langs('lang.label_ef1b7cab'),
            name_en: 'Vernal Equinox Day',
            type: 'national_holiday',
          };
          continue;
        }
        if (month === 9 && day === fallEQ) {
          map[toKey(year, month, day)] = {
            name_ja: window.langs('lang.label_dc5aaf14'),
            name_en: 'Autumnal Equinox Day',
            type: 'national_holiday',
          };
          continue;
        }

        const rules = rulesTbl[month0] || [];
        for (const r of rules) {
          if (!r) continue;

          // fixed day
          if (r > 0 && r === day) {
            const h = nameByFixedDate(month, day);
            if (h) map[toKey(year, month, day)] = { ...h, type: 'national_holiday' };
          }

          // nth monday
          if (r < 0 && dow === W_LIST.MON && mondayCount === Math.abs(r)) {
            const h = nameByNthMonday(month, Math.abs(r));
            if (h) map[toKey(year, month, day)] = { ...h, type: 'national_holiday', rule: h.rule };
          }
        }
      }
    }

    // simple substitute rule
    addSubstituteHolidays(map);

    meta.notes = [...(meta.notes || []), 'Fallback calculation used (may be inaccurate).'];
    return { meta, holidays: map };

    function isLeapYear(y) {
      if (y % 400 === 0) return true;
      if (y % 100 === 0) return false;
      return y % 4 === 0;
    }

    function calcVernalEquinoxDay(y) {
      // same formula but return exact day
      if (y <= 2099) return Math.floor(20.8357 + 0.242194 * (y - 1980.0) - (y - 1980.0) / 4.0);
      return Math.floor(21.851 + 0.242194 * (y - 1980.0) - (y - 1980.0) / 4.0);
    }

    function calcAutumnEquinoxDay(y) {
      if (y <= 2099) return Math.floor(23.2588 + 0.242194 * (y - 1980.0) - (y - 1980.0) / 4.0);
      return Math.floor(24.2488 + 0.242194 * (y - 1980.0) - (y - 1980.0) / 4.0);
    }

    function nameByFixedDate(m, d) {
      const fixed = {
        '1-1': { name_ja: window.langs('lang.label_27be7b70'), name_en: "New Year's Day" },
        '2-11': { name_ja: window.langs('lang.label_ba882408'), name_en: 'National Foundation Day' },
        '2-23': { name_ja: window.langs('lang.label_d98e3ddf'), name_en: "Emperor's Birthday" },
        '4-29': { name_ja: window.langs('lang.label_8669cc2e'), name_en: 'Showa Day' },
        '5-3': { name_ja: window.langs('lang.label_d30f4a12'), name_en: 'Constitution Memorial Day' },
        '5-4': { name_ja: window.langs('lang.label_3a52b4c3'), name_en: 'Greenery Day' },
        '5-5': { name_ja: window.langs('lang.label_40940583'), name_en: "Children's Day" },
        '8-11': { name_ja: window.langs('lang.label_8ad24926'), name_en: 'Mountain Day' },
        '11-3': { name_ja: window.langs('lang.label_282b12e4'), name_en: 'Culture Day' },
        '11-23': { name_ja: window.langs('lang.label_6b0b7b8d'), name_en: 'Labor Thanksgiving Day' },
      };
      return fixed[`${m}-${d}`] || null;
    }

    function nameByNthMonday(m, nth) {
      if (m === 1 && nth === 2)
        return {
          name_ja: window.langs('lang.label_42156586'),
          name_en: 'Coming of Age Day',
          rule: 'Second Monday of January',
        };
      if (m === 7 && nth === 3)
        return { name_ja: window.langs('lang.label_8cce7a2a'), name_en: 'Marine Day', rule: 'Third Monday of July' };
      if (m === 9 && nth === 3)
        return {
          name_ja: window.langs('lang.label_e5bee87b'),
          name_en: 'Respect for the Aged Day',
          rule: 'Third Monday of September',
        };
      if (m === 10 && nth === 2)
        return {
          name_ja: window.langs('lang.label_fba7ccf7'),
          name_en: 'Sports Day',
          rule: 'Second Monday of October',
        };
      return null;
    }

    function addSubstituteHolidays(map) {
      const keys = Object.keys(map).sort();
      const set = new Set(keys);

      for (const k of keys) {
        const [yy, mm, dd] = k.split('-').map((n) => parseInt(n, 10));
        const dow = new Date(yy, mm - 1, dd).getDay();
        if (dow !== 0) continue; // Sunday holiday

        // next day until non-holiday
        let dt = new Date(yy, mm - 1, dd);
        while (true) {
          dt.setDate(dt.getDate() + 1);
          const nk = `${dt.getFullYear()}-${pad2(dt.getMonth() + 1)}-${pad2(dt.getDate())}`;
          if (!set.has(nk)) {
            map[nk] = {
              name_ja: window.langs('lang.label_d8dc6936'),
              name_en: 'Substitute Holiday',
              type: 'substitute_holiday',
              substitute_for: k,
            };
            set.add(nk);
            break;
          }
        }
      }
    }
  }
  HS.save = async () => {
    try {
      HS.ui.saving = true;

      // basic validation before save
      HS.computeIssues();
      if (HS.issues.invalidDates > 0) {
        Swal?.fire?.(window.langs('lang.error_title'), window.langs('lang.label_b723a1ab'), 'error');
        return;
      }

      const payload = { meta: HS.meta, holidays: HS.holidays };

      await http.post(`/api/backend/${tn}/holiday_settings`, payload);

      // Invalidate and refresh global tenant holiday cache used by date pickers
      try {
        const year = Number(HS.meta?.year) || new Date().getFullYear();
        const cacheKey = `tenantHolidays:${tn}:${year}`;
        window.localStorage?.removeItem(cacheKey);
        window.TenantHolidayMap = HS.holidays || {};
      } catch {}

      HS.ui.dirty = false;
      Swal?.fire?.(window.langs('lang.label_481f26dd'), window.langs('lang.label_5ca3a014'), 'success');
    } catch (e) {
      console.error('[holiday_settings] save failed', e);
      Swal?.fire?.(window.langs('lang.error_title'), window.langs('lang.label_208ee793'), 'error');
    } finally {
      HS.ui.saving = false;
    }
  };

  // init once
  HS._inited ??= false;
  if (!HS._inited) {
    HS._inited = true;
    try {
      progress?.(10, window.langs('lang.label_e5fa88aa'));
      progress?.(40, window.langs('lang.label_69a02763'));
      await HS.load();
      progress?.(90, window.langs('lang.label_6b2dfe06'));
    } catch (e) {
      console.error('[holiday_settings] init failed', e);
    }
  }
}
