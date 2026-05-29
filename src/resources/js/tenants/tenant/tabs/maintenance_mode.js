// resources/js/tenants/tenant/tabs/maintenance_mode.js
// Enhanced maintenance mode with three-state support (off/on/scheduled)

export default async function ({ $alpine, axios, Swal, tenant, sleep, progress, root }) {
  const http = axios || window.axios;
  const tn = tenant?.tenant_name || window.tenant?.tenant_name;
  const host = root || $alpine?.$root || document;

  // --- ensure shared state ---
  $alpine.form ??= {
    front_site: false,
    back_site: false,
    maintenance: 'off', // 'off' | 'on' | 'scheduled'
    maintenance_term_start: '',
    maintenance_term_end: '',
    allow_ip: '', //  newline-separated text
    front_main_message: '',
    back_main_message: '',
  };
  $alpine.formErrors ??= {};
  $alpine.loading ??= false;

  // --- helpers (only define if missing) ---
  if (!$alpine.formatDate) {
    $alpine.formatDate = (d) => {
      const z = (n) => String(n).padStart(2, '0');
      return `${d.getFullYear()}-${z(d.getMonth() + 1)}-${z(d.getDate())} ${z(d.getHours())}:${z(d.getMinutes())}:${z(d.getSeconds())}`;
    };
  }

  if (!$alpine.parseJapaneseDateTime) {
    // window.langs('lang.label_0b7c024a')
    $alpine.parseJapaneseDateTime = (s) => {
      const m = String(s || '').match(/(\d{4})年(\d{1,2})月(\d{1,2})日 (\d{1,2}):(\d{2})/);
      if (!m) return null;
      const [, Y, M, D, h, mm] = m;
      return new Date(+Y, +M - 1, +D, +h, +mm, 0);
    };
  }

  // --- allow_ip helpers ---
  const ipv4Part = '(25[0-5]|2[0-4]\\d|[01]?\\d?\\d)'; // 0-255
  const ipv4 = new RegExp(`^${ipv4Part}\\.${ipv4Part}\\.${ipv4Part}\\.${ipv4Part}$`);
  const cidr = new RegExp(`^${ipv4Part}\\.${ipv4Part}\\.${ipv4Part}\\.${ipv4Part}\\/(3[0-2]|[12]?\\d)$`);

  const normalizeAllowIpToArray = (text) => {
    const arr = String(text || '')
      .split('\n')
      .map((s) => s.trim())
      .filter(Boolean);

    // dedupe
    const uniq = [...new Set(arr)];

    // validate: keep only IPv4 or IPv4/CIDR
    const valid = uniq.filter((s) => ipv4.test(s) || cidr.test(s));

    return valid;
  };

  const stringifyAllowIp = (val) => {
    if (Array.isArray(val)) return val.join('\n');
    return String(val || '');
  };

  // --- datepicker init (uses x-ref="maintenanceTermInput" in Blade) ---
  $alpine.initMaintenanceDatepicker = () => {
    const input = host.querySelector?.('[x-ref="maintenanceTermInput"]') || $alpine.$refs?.maintenanceTermInput || null;
    if (!input || !window.flatpickr) return;

    if ($alpine.fpInstance) {
      $alpine.fpInstance.destroy();
      $alpine.fpInstance = null;
    }

    // Parse existing dates if any
    const start = $alpine.form.maintenance_term_start
      ? new Date(String($alpine.form.maintenance_term_start).replace(' ', 'T'))
      : null;

    const end = $alpine.form.maintenance_term_end
      ? new Date(String($alpine.form.maintenance_term_end).replace(' ', 'T'))
      : null;

    const defaults = start && end ? [start, end] : null;

    $alpine.fpInstance = window.flatpickr(input, {
      mode: 'range',
      enableTime: true,
      time_24hr: true,
      dateFormat: 'Y-m-d H:i:S',
      defaultDate: defaults,
      minDate: 'today', // Prevent past dates
      onChange: (sel) => {
        if (sel.length === 2) {
          $alpine.form.maintenance_term_start = $alpine.formatDate(sel[0]);
          $alpine.form.maintenance_term_end = $alpine.formatDate(sel[1]);
        } else {
          $alpine.form.maintenance_term_start = '';
          $alpine.form.maintenance_term_end = '';
        }
      },
    });
  };

  // --- helpers ---
  const toOnOffScheduled = (v) => {
    if (v === 'on' || v === 'off' || v === 'scheduled') return v;
    const s = String(v).trim().toLowerCase();
    if (s === 'on' || s === 'true' || s === '1' || s === 'yes') return 'on';
    if (s === 'scheduled' || s === 'schedule') return 'scheduled';
    return 'off';
  };

  const isTruthy = (v) => ['true', '1', 'on', 'yes'].includes(String(v).trim().toLowerCase());

  // --- load (GET) ---
  $alpine.loadMaintenance = async () => {
    $alpine.loading = true;
    progress?.(10, window.langs('lang.label_c0ffe82b'));
    try {
      const { data } = await http.get(`/api/backend/${tn}/tenant/${tn}/maitainence`);
      const d = data?.data || {};

      progress?.(40, window.langs('lang.label_57c07c99'));

      $alpine.form.front_site = isTruthy(d.front_site);
      $alpine.form.back_site = isTruthy(d.back_site);
      $alpine.form.maintenance = toOnOffScheduled(d.maintenance ?? d.maintenance_0 ?? 'off');

      const term = d.maintenance_term || d.maintanance_term || {};
      $alpine.form.maintenance_term_start =
        term.maintenance_term_start ?? term.maintanance_term_start ?? term.start ?? '';
      $alpine.form.maintenance_term_end = term.maintenance_term_end ?? term.maintanance_term_end ?? term.end ?? '';

      //  allow_ip: array or string → textarea string
      $alpine.form.allow_ip = stringifyAllowIp(d.allow_ip);

      $alpine.form.front_main_message = d.front_main_message ?? '';
      $alpine.form.back_main_message = d.back_main_message ?? '';

      queueMicrotask($alpine.initMaintenanceDatepicker);
      progress?.(85, window.langs('lang.label_a90cf872'));
    } catch (e) {
      console.error('Failed to load maintenance settings:', e);
      await Swal?.fire(window.langs('lang.error_title'), 'Failed to load maintenance settings.', 'error');
    } finally {
      $alpine.loading = false;
      progress?.(100, window.langs('lang.label_537d0f47'));
    }
  };

  // --- submit (POST) ---
  $alpine.submitMaintenanceForm = async () => {
    $alpine.formErrors = {};
    $alpine.loading = true;
    progress?.(15, window.langs('lang.label_2a33020e'));

    try {
      // Validation
      if ($alpine.form.maintenance === 'scheduled') {
        if (!$alpine.form.maintenance_term_start || !$alpine.form.maintenance_term_end) {
          await Swal?.fire({
            icon: 'warning',
            title: window.langs('lang.label_07be1670'),
            text: window.langs('lang.label_c818a70a'),
          });
          $alpine.loading = false;
          return;
        }

        // Validate dates
        const start = new Date($alpine.form.maintenance_term_start);
        const end = new Date($alpine.form.maintenance_term_end);

        if (end <= start) {
          await Swal?.fire({
            icon: 'warning',
            title: window.langs('lang.label_3b56adec'),
            text: window.langs('lang.label_fedffead'),
          });
          $alpine.loading = false;
          return;
        }
      }

      // normalize & validate IPs
      const allowIps = normalizeAllowIpToArray($alpine.form.allow_ip);
      const originalCount = String($alpine.form.allow_ip || '')
        .split('\n')
        .filter(Boolean).length;

      // (optional) warn if some lines were dropped as invalid
      if (allowIps.length < originalCount) {
        await Swal?.fire({
          icon: 'warning',
          title: window.langs('lang.label_28a99e27'),
          html: window.langs('lang.label_dad29c93'),
        });
      }

      const payload = {
        front_site: !!$alpine.form.front_site,
        back_site: !!$alpine.form.back_site,
        maintenance: toOnOffScheduled($alpine.form.maintenance ?? 'off'),
        maintenance_term: {
          // keep legacy keys for compatibility (and add correct ones)
          maintanance_term_start: $alpine.form.maintenance_term_start || '',
          maintanance_term_end: $alpine.form.maintenance_term_end || '',
          maintenance_term_start: $alpine.form.maintenance_term_start || '',
          maintenance_term_end: $alpine.form.maintenance_term_end || '',
          start: $alpine.form.maintenance_term_start || '',
          end: $alpine.form.maintenance_term_end || '',
        },
        //  array for the API
        allow_ip: allowIps,
        front_main_message: $alpine.form.front_main_message || '',
        back_main_message: $alpine.form.back_main_message || '',
      };

      await http.post(`/api/backend/${tn}/tenant/${tn}/maitainence`, payload);
      progress?.(90, window.langs('lang.label_481f26dd'));

      await Swal?.fire({
        icon: 'success',
        title: window.langs('lang.label_0efa980a'),
        text: window.langs('lang.label_fae532d5'),
        timer: 2000,
        showConfirmButton: false,
      });

      // Reload to reflect changes
      await $alpine.loadMaintenance();
    } catch (error) {
      if (error?.response?.status === 422) {
        $alpine.formErrors = error.response.data.errors || {};
        const html = Object.values($alpine.formErrors).flat().join('<br>');
        await Swal?.fire({ icon: 'error', title: window.langs('lang.error_input'), html });
      } else {
        console.error(error);
        await Swal?.fire(window.langs('lang.error_title'), 'Failed to save maintenance settings.', 'error');
      }
    } finally {
      $alpine.loading = false;
      progress?.(100, window.langs('lang.label_465e9dd8'));
    }
  };

  // Watch maintenance mode changes to auto-init datepicker
  if ($alpine.$watch) {
    $alpine.$watch('form.maintenance', (newVal) => {
      if (newVal === 'scheduled') {
        queueMicrotask($alpine.initMaintenanceDatepicker);
      }
    });
  }

  // If the tab is already visible when mounted, set up the picker (safe if hidden)
  queueMicrotask($alpine.initMaintenanceDatepicker);

  //  Fire the initial load once the module is attached
  queueMicrotask(() => {
    if (typeof $alpine.loadMaintenance === 'function') {
      $alpine.loadMaintenance();
    }
  });
}
