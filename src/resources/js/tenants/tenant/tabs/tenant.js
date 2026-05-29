// resources/js/your-path/tabs/tenant.js
import { setupGlossary } from './glossary.js';
export default async function ({ $alpine, root, axios, Swal, tenant, progress }) {
  // ───────────────────────────────────────────────────────────────────────────
  // local state
  // ───────────────────────────────────────────────────────────────────────────
  const state = {
    loading: false,
    formErrors: {},
    tenant: {},
    previewUrl: '',
    // Basic Auth
    form: {
      basic_auth_enabled: false,
      basic_auth_username: '', // readonly（取得のみ）
      basic_auth_password: '', // 送信用（取得はしない）
      zoom_enabled: false,
      zoom_webhook_url: '',
      zoom_secret: '',
      teams_enabled: false,
      teams_webhook_url: '',
      notification_enabled: false,
      email_enabled: false,
      use_inventory_management: true,
    },
    ui: {
      basic_auth_show: false,
      basic_auth_strength: 0,
      basic_auth_strengthLabel: '',
      basic_auth_strengthClass: 'bg-red-400',
      basic_auth_strengthTextClass: 'text-red-600',
      basic_auth_lastSavedAt: '',
      basic_auth_dirty: false,
      // === ZOOM CONFIG: state.ui additions ===
      zoom_show: false, // show/hide secret
      zoom_lastSavedAt: '', // timestamp display (optional)
      zoom_dirty: false, // unsaved changes
      teams_lastSavedAt: '',
      teams_dirty: false,
      emails_dirty: false,

      notifications_lastSavedAt: '',
      notifications_dirty: false,
    },
    basicAuthSaving: false,
    _basicAuthSnapshot: null,
    zoomSaving: false,
    _zoomSnapshot: JSON.stringify({ enabled: false, webhook_url: '' }),
    _teamsSnapshot: JSON.stringify({ enabled: false, webhook_url: '' }),
    notifSaving: false,
    _notifSnapshot: JSON.stringify({ enabled: false }),
  };

  // small helpers
  const pick = (o, except = []) => Object.fromEntries(Object.entries(o || {}).filter(([k]) => !except.includes(k)));
  const toBool = (v) => v === true || v === 'true' || v === 1 || v === '1';

  const setPreview = (url) => {
    state.previewUrl = url || '';
    const img =
      root.querySelector('[data-tenant-logo-preview]') || root.querySelector(window.langs('lang.label_49bf8f98'));
    if (img && state.previewUrl) img.src = state.previewUrl;
    syncToAlpine();
  };
  const normalizeZoomResponse = (raw = {}) => ({
    enabled: Boolean(raw.enabled ?? raw.active ?? raw.zoom_active ?? false),
    webhook_url: raw.webhook_url ?? '',
    // keep secrets client-empty unless you truly intend to show it
    secret: raw.secret ?? '', // never fetch back; ignore raw.secret on purpose
  });
  const zoomSnapshot = (obj) => JSON.stringify({ enabled: !!obj.enabled, webhook_url: obj.webhook_url || '' });

  const loadZoomConfig = async () => {
    try {
      const res = await axios.get(`/api/backend/${tenant.tenant_name}/tenants/${tenant.tenant_name}/zoom-config`);
      const data = normalizeZoomResponse(res.data?.data || {});
      state.form.zoom_enabled = !!data.enabled;
      state.form.zoom_webhook_url = data.webhook_url;
      state.form.zoom_secret = ''; // never populate from server

      state._zoomSnapshot = zoomSnapshot({
        enabled: state.form.zoom_enabled,
        webhook_url: state.form.zoom_webhook_url,
      });
      state.ui.zoom_dirty = false;
      syncToAlpine();
    } catch (e) {
      //  Seed defaults so UI can toggle even with no record yet
      state.form.zoom_enabled = false;
      state.form.zoom_webhook_url = '';
      state.form.zoom_secret = '';
      state._zoomSnapshot = zoomSnapshot({
        enabled: state.form.zoom_enabled,
        webhook_url: state.form.zoom_webhook_url,
      });
      state.ui.zoom_dirty = false;
      syncToAlpine();
      console.error('[tenant] loadZoomConfig failed', e);
    }
  };

  // Toggle: only mark as dirty + show/hide; actual persistence happens on Confirm
  const recomputeZoomDirty = () => {
    const now = zoomSnapshot({
      enabled: state.form.zoom_enabled,
      webhook_url: state.form.zoom_webhook_url,
    });
    state.ui.zoom_dirty = now !== state._zoomSnapshot;
  };

  const toggleZoom = () => {
    state.form.zoom_enabled = !state.form.zoom_enabled;
    recomputeZoomDirty();
    syncToAlpine();
  };

  const resetZoomForm = () => {
    try {
      const snap = JSON.parse(state._zoomSnapshot || '{}');
      state.form.zoom_enabled = !!snap.enabled;
      state.form.zoom_webhook_url = snap.webhook_url || '';
      state.form.zoom_secret = ''; // never restore
      state.ui.zoom_dirty = false;
      syncToAlpine();
    } catch {
      // fallback if snapshot missing
      state.form.zoom_enabled = false;
      state.form.zoom_webhook_url = '';
      state.form.zoom_secret = '';
      state.ui.zoom_dirty = false;
      syncToAlpine();
    }
  };

  const saveZoomConfig = async () => {
    state.formErrors = { ...state.formErrors, zoom_webhook_url: undefined, zoom_secret: undefined };

    //  Pull latest from Alpine (source of truth for x-model)
    const f = $alpine && $alpine.form ? $alpine.form : state.form;
    const enabled = !!f.zoom_enabled;
    const webhook_url = f.zoom_webhook_url || '';
    const secret = f.zoom_secret ? f.zoom_secret : undefined;

    state.zoomSaving = true;
    syncToAlpine();

    try {
      const payload = { enabled, webhook_url, secret };
      await axios.post(`/api/backend/${tenant.tenant_name}/tenants/${tenant.tenant_name}/zoom-config`, payload);

      await Swal?.fire(window.langs('lang.label_5cd7afcf'), window.langs('lang.label_5d91538a'), 'success');

      //  write back to state and refresh snapshot from the saved (latest) values
      state.form.zoom_enabled = enabled;
      state.form.zoom_webhook_url = webhook_url;
      state.form.zoom_secret = ''; // never keep secret in memory after save
      state.ui.zoom_lastSavedAt = fmtNow();
      state.ui.zoom_dirty = false;
      state._zoomSnapshot = JSON.stringify({
        enabled: state.form.zoom_enabled,
        webhook_url: state.form.zoom_webhook_url,
      });
    } catch (error) {
      if (error.response?.status === 422) {
        const errs = error.response.data.errors || {};
        state.formErrors.zoom_webhook_url = errs.webhook_url?.[0];
        state.formErrors.zoom_secret = errs.secret?.[0];
        const html = Object.values(errs).flat().join('<br>');
        await Swal?.fire({ icon: 'error', title: window.langs('lang.error_input'), html });
      } else {
        console.error(error);
        await Swal?.fire(window.langs('lang.error_title'), window.langs('lang.label_208ee793'), 'error');
      }
    } finally {
      state.zoomSaving = false;
      syncToAlpine();
    }
  };

  const buildLogoUrl = (logoPath) => {
    if (!logoPath) return '';
    const filename = String(logoPath).split('/').pop();
    return `/tenant/logo/${tenant.tenant_name}/${filename}?dt=${Date.now()}`;
  };

  // keep Alpine bound values in sync with our local state
  const syncToAlpine = () => {
    if (!$alpine) return;
    $alpine.loading = state.loading;
    $alpine.formErrors = state.formErrors;
    $alpine.tenant = state.tenant;
    $alpine.previewUrl = state.previewUrl;

    // Basic Auth bindings used by Blade
    $alpine.form = $alpine.form || {};
    Object.assign($alpine.form, state.form);

    $alpine.ui = $alpine.ui || {};
    Object.assign($alpine.ui, state.ui);

    $alpine.basicAuthSaving = state.basicAuthSaving;
    $alpine.zoomSaving = state.zoomSaving;
  };

  // Soft reload: re-fetch tenant, clear file input, refresh preview, sync Alpine
  const softReloadTenant = async () => {
    await loadTenant(); // re-fetch latest (includes new logo path)
    state.tenant.logo_file = null;

    // clear file input value
    const fileInput = root.querySelector('[data-tenant-logo-input], input[type="file"]');
    if (fileInput) fileInput.value = '';

    // (optional) force cache-bust the preview again
    if (state.tenant.logo) setPreview(buildLogoUrl(state.tenant.logo));

    syncToAlpine();
  };

  // ───────────────────────────────────────────────────────────────────────────
  // HARD GUARDS against accidental navigation to "tenant"
  // (capture phase so we intercept before other handlers)
  // ───────────────────────────────────────────────────────────────────────────
  const stopIfInsideRoot = (e) => root && root.contains(e.target);

  const onClickCapture = (e) => {
    if (!stopIfInsideRoot(e)) return;
    const a = e.target.closest?.('a[href]');
    if (a) {
      const href = a.getAttribute('href') || '';
      if (/^tenant(\?|#|$)/.test(href)) {
        e.preventDefault();
        e.stopPropagation();
        a.setAttribute('href', '#');
      }
    }
    const saveBtn = e.target.closest?.('[data-tenant-save]');
    if (saveBtn) {
      e.preventDefault();
      e.stopPropagation();
      if (saveBtn.tagName === 'BUTTON' && saveBtn.type === 'submit') saveBtn.type = 'button';
      saveTenant();
    }
  };

  const onSubmitCapture = (e) => {
    if (!stopIfInsideRoot(e)) return;
    const form = e.target;
    if (!(form instanceof HTMLFormElement)) return;
    const action = form.getAttribute('action') || '';
    if (/^tenant(\?|#|$)/.test(action)) {
      e.preventDefault();
      e.stopPropagation();
      form.setAttribute('action', '#');
    }
  };

  document.addEventListener('click', onClickCapture, true);
  document.addEventListener('submit', onSubmitCapture, true);

  // ───────────────────────────────────────────────────────────────────────────
  // API: load / save tenant
  // ───────────────────────────────────────────────────────────────────────────
  const loadTenant = async () => {
    state.loading = true;
    syncToAlpine();
    try {
      const { data } = await axios.get(`/api/backend/${tenant.tenant_name}/tenant/1`);
      state.tenant = data?.data || {};
      if (!state.tenant.per_page) state.tenant.per_page = 20;
      if (!state.tenant.dashboard_cut_off_day) state.tenant.dashboard_cut_off_day = 20;
      if (state.tenant.logo) setPreview(buildLogoUrl(state.tenant.logo));
    } catch (err) {
      Swal?.fire(window.langs('lang.error_title'), window.langs('lang.label_89522ae9'), 'error');
      console.error('[tenant] load failed', err);
    } finally {
      state.loading = false;
      syncToAlpine();
    }
  };

  const saveTenant = async () => {
    if (!state.tenant?.id) {
      Swal?.fire(window.langs('lang.error_title'), window.langs('lang.label_46b88b47'), 'error');
      return;
    }
    const fd = new FormData();
    fd.append('_method', 'PUT');

    const body = pick(state.tenant, ['logo', 'logo_file']);
    Object.entries(body).forEach(([k, v]) => {
      if (k !== 'logo') fd.append(k, v ?? '');
    });
    // only send "logo" if it's a File
    if (state.tenant.logo_file instanceof File) {
      fd.append('logo', state.tenant.logo_file);
    }

    try {
      const { data } = await axios.post(`/api/backend/${tenant.tenant_name}/tenant/${state.tenant.id}`, fd);
      state.tenant = data?.data || state.tenant;
      if (state.tenant.logo) setPreview(buildLogoUrl(state.tenant.logo));
      Swal?.fire(window.langs('lang.label_5cd7afcf'), window.langs('lang.label_cfe55a74'), 'success');
      await softReloadTenant();
      root.dispatchEvent(new CustomEvent('tenant:updated', { detail: state.tenant }));
      window.dispatchEvent(new CustomEvent('tenant:updated', { detail: state.tenant }));
    } catch (error) {
      const html =
        error?.response?.status === 422
          ? Object.values(error.response.data.formattedErrors || {})
              .map((e) => e.message)
              .join('<br>')
          : error?.response?.data?.message || window.langs('lang.label_208ee793');
      Swal?.fire({ icon: 'error', title: window.langs('lang.error_title'), html });
      console.error('[tenant] save failed', error);
    } finally {
      syncToAlpine();
    }
  };

  // ───────────────────────────────────────────────────────────────────────────
  // Basic Auth (ported from master_tenants_index.js as-needed)
  // ───────────────────────────────────────────────────────────────────────────
  const fmtNow = () => {
    const d = new Date();
    const z = (n) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${z(d.getMonth() + 1)}-${z(d.getDate())} ${z(d.getHours())}:${z(d.getMinutes())}`;
  };

  const escapeHtml = (s) =>
    String(s ?? '')
      .replaceAll('&', '&amp;')
      .replaceAll('<', '&lt;')
      .replaceAll('>', '&gt;')
      .replaceAll('"', '&quot;');

  const evalPasswordStrength = (pwd) => {
    let score = 0;
    if (pwd.length >= 8) score += 25;
    if (pwd.length >= 12) score += 15;
    if (/[a-z]/.test(pwd) && /[A-Z]/.test(pwd)) score += 20;
    if (/\d/.test(pwd)) score += 20;
    if (/[^A-Za-z0-9]/.test(pwd)) score += 20;
    if (pwd.length >= 20) score += 10;
    score = Math.min(score, 100);
    let label = window.langs('lang.label_af3889af'),
      barClass = 'bg-red-400',
      textClass = 'text-red-600';
    if (score >= 40) {
      label = window.langs('lang.label_35242cff');
      barClass = 'bg-yellow-400';
      textClass = 'text-yellow-600';
    }
    if (score >= 70) {
      label = window.langs('lang.label_2760b52b');
      barClass = 'bg-emerald-500';
      textClass = 'text-emerald-600';
    }
    if (score >= 90) {
      label = window.langs('lang.label_c696c514');
      barClass = 'bg-emerald-600';
      textClass = 'text-emerald-700';
    }
    return { score, label, barClass, textClass };
  };

  const applyPwdStrength = () => {
    const { score, label, barClass, textClass } = evalPasswordStrength(state.form.basic_auth_password || '');
    state.ui.basic_auth_strength = score;
    state.ui.basic_auth_strengthLabel = label;
    state.ui.basic_auth_strengthClass = barClass;
    state.ui.basic_auth_strengthTextClass = textClass;
    syncToAlpine();
  };

  const loadBasicAuth = async () => {
    try {
      const res = await axios.get(`/api/backend/${tenant.tenant_name}/tenants/${tenant.tenant_name}/basic-auth`);
      const data = res.data?.data || {};
      state.form.basic_auth_enabled = !!data.basic_auth_enabled;
      state.form.basic_auth_username = data.basic_auth_username || '';
      state.form.basic_auth_password = ''; // never fetched
      state._basicAuthSnapshot = JSON.stringify({
        enabled: state.form.basic_auth_enabled,
        username: state.form.basic_auth_username,
      });
      state.ui.basic_auth_dirty = false;
      syncToAlpine();
    } catch (e) {
      console.error('[tenant] loadBasicAuth failed', e);
    }
  };

  const resetBasicAuthForm = () => {
    if (!state._basicAuthSnapshot) return;
    const snap = JSON.parse(state._basicAuthSnapshot);
    state.form.basic_auth_enabled = !!snap.enabled;
    state.form.basic_auth_username = snap.username || '';
    state.form.basic_auth_password = '';
    state.ui.basic_auth_dirty = false;
    applyPwdStrength();
  };

  const toggleBasicAuth = async () => {
    const enabled = !!state.form.basic_auth_enabled;

    if (enabled && !state.form.basic_auth_username?.trim()) {
      state.form.basic_auth_enabled = false;
      syncToAlpine();
      await Swal.fire(window.langs('lang.label_a8b53fac'), window.langs('lang.label_ab541f6a'), 'info');
      return;
    }
    if (!enabled) {
      const r = await Swal.fire({
        icon: 'warning',
        title: window.langs('lang.label_5897111e'),
        text: window.langs('lang.label_4a76fe9d'),
        showCancelButton: true,
        confirmButtonText: window.langs('lang.yes'),
        cancelButtonText: window.langs('lang.cancel'),
      });
      if (!r.isConfirmed) {
        state.form.basic_auth_enabled = true;
        syncToAlpine();
        return;
      }
    }

    try {
      await axios.post(`/api/backend/${tenant.tenant_name}/tenants/${tenant.tenant_name}/basic-auth/toggle`, {
        enabled,
      });
      await Swal.fire(
        window.langs('lang.label_5cd7afcf'),
        window.langs('lang.basic_auth_toggle_msg').replace(':status', enabled ? 'ON' : 'OFF'),
        'success',
      );
      state.ui.basic_auth_dirty = false;
      state._basicAuthSnapshot = JSON.stringify({
        enabled: state.form.basic_auth_enabled,
        username: state.form.basic_auth_username,
      });
    } catch (e) {
      console.error(e);
      state.form.basic_auth_enabled = !enabled; // rollback
      await Swal.fire(window.langs('lang.error_title'), window.langs('lang.label_28b3b85d'), 'error');
    } finally {
      syncToAlpine();
    }
  };

  const saveBasicAuth = async () => {
    state.formErrors = {};
    state.basicAuthSaving = true;
    syncToAlpine();
    try {
      const payload = {
        enabled: !!state.form.basic_auth_enabled,
        password: state.form.basic_auth_password ? state.form.basic_auth_password : undefined,
      };
      const res = await axios.post(
        `/api/backend/${tenant.tenant_name}/tenants/${tenant.tenant_name}/basic-auth`,
        payload,
      );

      const once = res.data?.data?.plaintext_password;
      if (once) {
        await Swal.fire({
          icon: 'success',
          title: window.langs('lang.label_e638a744'),
          html: `
            <div style="text-align:left">
              <div><b>ユーザー名</b>: <code>${escapeHtml(state.form.basic_auth_username)}</code></div>
              <div class="mt-2"><b>パスワード（1回のみ表示）</b>:</div>
              <pre style="white-space:pre-wrap;border:1px solid #eee;padding:.5rem;border-radius:.5rem;margin:.25rem 0 0;">${escapeHtml(once)}</pre>
              <div class="mt-2" style="font-size:12px;color:#666">※ このダイアログを閉じると再表示できません。必ずコピーしてください。</div>
            </div>`,
          showCancelButton: true,
          confirmButtonText: window.langs('lang.label_9e646d1a'),
          cancelButtonText: window.langs('lang.close'),
        }).then((r) => {
          if (r.isConfirmed) copyToClipboard(once);
        });
      } else {
        await Swal.fire(window.langs('lang.label_5cd7afcf'), window.langs('lang.label_0d919b75'), 'success');
      }

      state.form.basic_auth_password = '';
      state.ui.basic_auth_lastSavedAt = fmtNow();
      state.ui.basic_auth_dirty = false;
      state._basicAuthSnapshot = JSON.stringify({
        enabled: state.form.basic_auth_enabled,
        username: state.form.basic_auth_username,
      });
    } catch (error) {
      if (error.response?.status === 422) {
        state.formErrors = error.response.data.errors || {};
        const html = Object.values(state.formErrors).flat().join('<br>');
        await Swal.fire({ icon: 'error', title: window.langs('lang.error_input'), html });
      } else {
        await Swal.fire(window.langs('lang.error_title'), window.langs('lang.label_208ee793'), 'error');
        console.error(error);
      }
    } finally {
      state.basicAuthSaving = false;
      syncToAlpine();
    }
  };

  const generateStrongPassword = () => {
    const chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()-_=+[]{};:,.?/|';
    let out = '';
    for (let i = 0; i < 16; i++) out += chars.charAt(Math.floor(Math.random() * chars.length));
    state.form.basic_auth_password = out;
    state.ui.basic_auth_dirty = true;
    applyPwdStrength();
  };

  const copyToClipboard = (text) => {
    if (!text) return;
    if (navigator.clipboard?.writeText) {
      navigator.clipboard.writeText(text).then(() => Swal.fire(window.langs('lang.label_7172a6f4'), '', 'success'));
    } else {
      const ta = document.createElement('textarea');
      ta.value = text;
      document.body.appendChild(ta);
      ta.select();
      document.execCommand('copy');
      document.body.removeChild(ta);
      Swal.fire(window.langs('lang.label_7172a6f4'), '', 'success');
    }
  };

  // ───────────────────────────────────────────────────────────────────────────
  // UI handlers (bubble phase)
  // ───────────────────────────────────────────────────────────────────────────
  // logo input
  root.addEventListener('change', (e) => {
    const t = e.target;
    if (t && t.matches?.('[data-tenant-logo-input], input[type="file"]')) {
      const file = t.files?.[0];
      const maxSize = 5 * 1024 * 1024;
      if (file && file.size > maxSize) {
        Swal?.fire(window.langs('lang.error_title'), window.langs('lang.label_fd4ddb88'), 'error');
        t.value = '';
        return;
      }
      if (file) {
        const reader = new FileReader();
        reader.onload = () => setPreview(reader.result);
        reader.readAsDataURL(file);
        state.tenant.logo_file = file;
      }
    }
  });

  // save button (if any has data-tenant-save)
  root.addEventListener('click', (e) => {
    const btn = e.target.closest?.('[data-tenant-save]');
    if (!btn) return;
    if (btn.tagName === 'BUTTON' && btn.type === 'submit') btn.type = 'button';
    saveTenant();
  });

  // if your Blade uses a form wrapper, prevent native submit here too
  const formEl = root.querySelector('[data-tenant-form]') || root.querySelector('form');
  if (formEl) {
    formEl.setAttribute('novalidate', 'novalidate');
    if (!formEl.getAttribute('action')) formEl.setAttribute('action', '#');
    formEl.addEventListener('submit', (e) => {
      e.preventDefault();
      e.stopPropagation();
      saveTenant();
    });
  }

  // watch password field changes (strength + dirty flag)
  root.addEventListener('input', (e) => {
    const el = e.target;
    if (!el) return;

    //  define xm from x-model (handles x-model.trim etc.)
    const xm = el.getAttribute?.('x-model') || '';

    // Basic Auth watchers
    if (xm.includes('form.basic_auth_password')) {
      state.form.basic_auth_password = el.value;
      state.ui.basic_auth_dirty = true;
      applyPwdStrength();
    }

    if (xm.includes('form.basic_auth_enabled')) {
      state.form.basic_auth_enabled = toBool(el.checked ?? el.value);
      state.ui.basic_auth_dirty = true;
      syncToAlpine();
    }

    // === ZOOM CONFIG: input watchers ===
    if (xm.includes('form.zoom_webhook_url')) {
      state.form.zoom_webhook_url = el.value;
      state.ui.zoom_dirty = true;
      // syncToAlpine();
    }

    if (xm.includes('form.zoom_secret')) {
      state.form.zoom_secret = el.value;
      state.ui.zoom_dirty = true;
      //  syncToAlpine();
    }

    if (xm.includes('form.zoom_enabled')) {
      state.form.zoom_enabled = toBool(el.checked ?? el.value);
      state.ui.zoom_dirty = true;
      // onToggleZoomImmediate();
      recomputeZoomDirty();
      syncToAlpine();
    }

    if (xm.includes('form.teams_webhook_url')) {
      state.form.teams_webhook_url = el.value;
      state.ui.teams_dirty = true;
    }

    if (xm.includes('form.teams_enabled')) {
      state.form.teams_enabled = toBool(el.checked ?? el.value);
      state.ui.teams_dirty = true;
      recomputeTeamsDirty();
      syncToAlpine();
    }
    if (xm.includes('form.notification_enabled')) {
      state.form.notification_enabled = toBool(el.checked ?? el.value);
      recomputeNotificationsDirty();
      syncToAlpine();
    }
    if (xm.includes('form.email_enabled')) {
      state.form.email_enabled = toBool(el.checked ?? el.value);
      recomputeEmailsDirty();
      syncToAlpine();
    }
    if (xm.includes('form.use_inventory_management')) {
      state.form.use_inventory_management = toBool(el.checked ?? el.value);
      syncToAlpine();
    }
  });

  const onToggleZoomImmediate = async () => {
    // The checkbox has already toggled form.zoom_enabled here.
    const enabled = !!state.form.zoom_enabled;

    // Persist using your existing save routine (posts enabled + url + secret)
    state.formErrors = { ...state.formErrors, zoom_webhook_url: undefined, zoom_secret: undefined };

    state.zoomSaving = true;
    syncToAlpine();

    try {
      const payload = { enabled };
      await axios.post(`/api/backend/${tenant.tenant_name}/tenants/${tenant.tenant_name}/zoom-config/toggle`, payload);

      await Swal?.fire(window.langs('lang.label_5cd7afcf'), window.langs('lang.label_5d91538a'), 'success');

      //  write back to state and refresh snapshot from the saved (latest) values
      state.form.zoom_enabled = enabled;
      state._zoomSnapshot = JSON.stringify({
        enabled: state.form.zoom_enabled,
        //   webhook_url: state.form.zoom_webhook_url,
      });
    } catch (error) {
      if (error.response?.status === 422) {
        const errs = error.response.data.errors || {};
        state.formErrors.zoom_webhook_url = errs.webhook_url?.[0];
        state.formErrors.zoom_secret = errs.secret?.[0];
        const html = Object.values(errs).flat().join('<br>');
        await Swal?.fire({ icon: 'error', title: window.langs('lang.error_input'), html });
      } else {
        console.error(error);
        await Swal?.fire(window.langs('lang.error_title'), window.langs('lang.label_208ee793'), 'error');
      }
    } finally {
      state.zoomSaving = false;
      syncToAlpine();
    }
  };

  const teamsSnapshot = (obj) => JSON.stringify({ enabled: !!obj.enabled, webhook_url: obj.webhook_url || '' });

  const normalizeTeamsResponse = (raw = {}) => ({
    enabled: Boolean(raw.enabled ?? raw.active ?? raw.teams_active ?? false),
    webhook_url: raw.webhook_url ?? '',
  });

  const loadTeamsConfig = async () => {
    try {
      const res = await axios.get(`/api/backend/${tenant.tenant_name}/tenants/${tenant.tenant_name}/teams-config`);
      const data = normalizeTeamsResponse(res.data?.data || {});
      state.form.teams_enabled = !!data.enabled;
      state.form.teams_webhook_url = data.webhook_url || '';
      state._teamsSnapshot = teamsSnapshot({
        enabled: state.form.teams_enabled,
        webhook_url: state.form.teams_webhook_url,
      });
      state.ui.teams_dirty = false;
      syncToAlpine();
    } catch (e) {
      state.form.teams_enabled = false;
      state.form.teams_webhook_url = '';
      state._teamsSnapshot = teamsSnapshot({ enabled: false, webhook_url: '' });
      state.ui.teams_dirty = false;
      syncToAlpine();
      console.error('[tenant] loadTeamsConfig failed', e);
    }
  };
  const saveTeamsConfig = async () => {
    // reset only teams-related field errors
    state.formErrors = { ...state.formErrors, teams_webhook_url: undefined };
    const f = $alpine?.form ?? state.form;
    const enabled = !!f.teams_enabled;
    const webhook_url = f.teams_webhook_url || '';

    state.zoomSaving = true; // reuse spinner flag or make a separate one if you prefer
    syncToAlpine();
    try {
      await axios.post(`/api/backend/${tenant.tenant_name}/tenants/${tenant.tenant_name}/teams-config`, {
        enabled,
        webhook_url,
      });
      state.form.teams_enabled = enabled;
      state.form.teams_webhook_url = webhook_url;
      state.ui.teams_lastSavedAt = fmtNow();
      state.ui.teams_dirty = false;
      state._teamsSnapshot = teamsSnapshot({ enabled, webhook_url });
      await Swal?.fire(window.langs('lang.label_5cd7afcf'), window.langs('lang.label_3dd0574f'), 'success');
    } catch (error) {
      if (error.response?.status === 422) {
        const errs = error.response.data.errors || {};
        state.formErrors.teams_webhook_url = errs.webhook_url?.[0];
        const html = Object.values(errs).flat().join('<br>');
        await Swal?.fire({ icon: 'error', title: window.langs('lang.error_input'), html });
      } else {
        console.error(error);
        await Swal?.fire(window.langs('lang.error_title'), window.langs('lang.label_208ee793'), 'error');
      }
    } finally {
      state.zoomSaving = false;
      syncToAlpine();
    }
  };
  const resetTeamsForm = () => {
    try {
      const snap = JSON.parse(state._teamsSnapshot || '{}');
      state.form.teams_enabled = !!snap.enabled;
      state.form.teams_webhook_url = snap.webhook_url || '';
      state.ui.teams_dirty = false;
      syncToAlpine();
    } catch {
      state.form.teams_enabled = false;
      state.form.teams_webhook_url = '';
      state.ui.teams_dirty = false;
      syncToAlpine();
    }
  };

  const recomputeTeamsDirty = () => {
    const now = teamsSnapshot({
      enabled: state.form.teams_enabled,
      webhook_url: state.form.teams_webhook_url,
    });
    state.ui.teams_dirty = now !== state._teamsSnapshot;
  };

  const onToggleTeamsImmediate = async () => {
    if (state.zoomSaving) return; // reuse flag to block double-fire
    const enabled = !!state.form.teams_enabled;
    state.zoomSaving = true;
    syncToAlpine();
    try {
      await axios.post(`/api/backend/${tenant.tenant_name}/tenants/${tenant.tenant_name}/teams-config/toggle`, {
        enabled,
      });
      state.ui.teams_lastSavedAt = fmtNow();
      state._teamsSnapshot = teamsSnapshot({
        enabled,
        webhook_url: state.form.teams_webhook_url || '',
      });
      state.ui.teams_dirty = false;
      await Swal?.fire(
        window.langs('lang.label_5cd7afcf'),
        window.langs('lang.teams_toggle_msg').replace(':status', enabled ? 'ON' : 'OFF'),
        'success',
      );
    } catch (e) {
      console.error('[teams toggle] failed', e);
      state.form.teams_enabled = !enabled; // rollback UI
      await Swal?.fire(window.langs('lang.error_title'), window.langs('lang.label_e29f5fd2'), 'error');
    } finally {
      state.zoomSaving = false;
      syncToAlpine();
    }
  };

  const notifSnapshot = (obj) => JSON.stringify({ enabled: !!obj.enabled });

  const normalizeNotificationResponse = (raw = {}) => ({
    enabled: Boolean(raw.enabled ?? raw.active ?? raw.notifications_active ?? false),
  });

  const loadOrderSettings = async () => {
    try {
      const res = await axios.get(
        `/api/backend/${tenant.tenant_name}/tenants/${tenant.tenant_name}/orders/toggle-settings`,
      );
      const data = res.data?.data || {};
      state.form.use_inventory_management = !!(data.use_inventory_management ?? true);
      syncToAlpine();
    } catch (e) {
      console.error('[tenant] loadOrderSettings failed', e);
    }
  };

  const onToggleInventoryImmediate = async () => {
    const enabled = !!state.form.use_inventory_management;
    try {
      await axios.post(`/api/backend/${tenant.tenant_name}/tenants/${tenant.tenant_name}/orders/toggle-settings`, {
        use_inventory_management: enabled,
      });
      await Swal?.fire(
        window.langs('lang.label_5cd7afcf'),
        window.langs('lang.inventory_toggle_msg').replace(':status', enabled ? 'ON' : 'OFF'),
        'success',
      );
    } catch (e) {
      console.error('[inventory toggle] failed', e);
      state.form.use_inventory_management = !enabled;
      await Swal?.fire(window.langs('lang.error_title'), window.langs('lang.label_208ee793'), 'error');
    } finally {
      syncToAlpine();
    }
  };

  const recomputeNotificationsDirty = () => {
    const now = notifSnapshot({ enabled: state.form.notification_enabled });
    state.ui.notifications_dirty = now !== state._notifSnapshot;
  };
  const recomputeEmailsDirty = () => {
    const now = notifSnapshot({ enabled: state.form.email_enabled });
    state.ui.emails_dirty = now !== state._notifSnapshot;
  };

  const loadNotificationConfig = async () => {
    try {
      const res = await axios.get(
        `/api/backend/${tenant.tenant_name}/tenants/${tenant.tenant_name}/notification-config`,
      );
      const data = normalizeNotificationResponse(res.data?.data || {});
      state.form.notification_enabled = !!data.enabled;

      state._notifSnapshot = notifSnapshot({ enabled: state.form.notification_enabled });
      state.ui.notifications_dirty = false;
      syncToAlpine();
    } catch (e) {
      // seed defaults so UI can still toggle
      state.form.notification_enabled = false;
      state._notifSnapshot = notifSnapshot({ enabled: false });
      state.ui.notifications_dirty = false;
      syncToAlpine();
      console.error('[tenant] loadNotificationConfig failed', e);
    }
  };

  const loadEmailConfig = async () => {
    try {
      const res = await axios.get(`/api/backend/${tenant.tenant_name}/tenants/${tenant.tenant_name}/email-config`);
      const data = normalizeNotificationResponse(res.data?.data || {});
      state.form.email_enabled = !!data.enabled;

      state._notifSnapshot = notifSnapshot({ enabled: state.form.email_enabled });
      state.ui.emails_dirty = false;
      syncToAlpine();
    } catch (e) {
      // seed defaults so UI can still toggle
      state.form.email_enabled = false;
      state._notifSnapshot = notifSnapshot({ enabled: false });
      state.ui.emails_dirty = false;
      syncToAlpine();
      console.error('[tenant] loadNotificationConfig failed', e);
    }
  };

  const onToggleNotification = async () => {
    if (state.notifSaving) return;
    const enabled = !!state.form.notification_enabled; // checkbox already flipped

    state.notifSaving = true;
    syncToAlpine();

    try {
      await axios.post(`/api/backend/${tenant.tenant_name}/tenants/${tenant.tenant_name}/notification-config/toggle`, {
        enabled,
      });

      state.ui.notifications_lastSavedAt = fmtNow();
      state._notifSnapshot = notifSnapshot({ enabled });
      state.ui.notifications_dirty = false;

      await Swal?.fire(window.langs('lang.label_5cd7afcf'), `通知を${enabled ? 'ON' : 'OFF'}にしました。`, 'success');
      window.location.reload();
    } catch (e) {
      console.error('[notification toggle] failed', e);
      // rollback UI
      state.form.notification_enabled = !enabled;
      await Swal?.fire(window.langs('lang.error_title'), window.langs('lang.label_37d4281b'), 'error');
    } finally {
      state.notifSaving = false;
      syncToAlpine();
    }
  };

  const onToggleEmail = async () => {
    if (state.notifSaving) return;
    const enabled = !!state.form.email_enabled; // checkbox already flipped

    state.notifSaving = true;
    syncToAlpine();

    try {
      await axios.post(`/api/backend/${tenant.tenant_name}/tenants/${tenant.tenant_name}/email-config/toggle`, {
        enabled,
      });

      state.ui.notifications_lastSavedAt = fmtNow();
      state._notifSnapshot = notifSnapshot({ enabled });
      state.ui.emails_dirty = false;

      await Swal?.fire(window.langs('lang.label_5cd7afcf'), `メールを${enabled ? 'ON' : 'OFF'}にしました。`, 'success');
      window.location.reload();
    } catch (e) {
      console.error('[email toggle] failed', e);
      // rollback UI
      state.form.email_enabled = !enabled;
      await Swal?.fire(window.langs('lang.error_title'), window.langs('lang.label_a5f2ea4a'), 'error');
    } finally {
      state.notifSaving = false;
      syncToAlpine();
    }
  };

  // ───────────────────────────────────────────────────────────────────────────
  // boot + expose to Alpine (parallelize all independent API calls for faster load)
  // ───────────────────────────────────────────────────────────────────────────
  await Promise.all([
    loadTenant(),
    loadBasicAuth(),
    loadZoomConfig(),
    loadTeamsConfig(),
    loadNotificationConfig(),
    loadEmailConfig(),
    loadOrderSettings(),
  ]);
  setupGlossary(tenant, axios, Swal, $alpine);
  applyPwdStrength(); // initialize gauge

  // expose for Alpine/Blade
  $alpine.saveTenant = saveTenant;
  $alpine.onLogoChange = (ev) => {
    const file = ev?.target?.files?.[0];
    if (!file) return;
    const maxSize = 5 * 1024 * 1024;
    if (file.size > maxSize) {
      Swal?.fire(window.langs('lang.error_title'), window.langs('lang.label_fd4ddb88'), 'error');
      ev.target.value = '';
      return;
    }
    const reader = new FileReader();
    reader.onload = () => setPreview(reader.result);
    reader.readAsDataURL(file);
    state.tenant.logo_file = file;
  };

  // --- cache clear ---
  $alpine.cacheClearing ??= false;

  $alpine.clearCache = async () => {
    // 過剰連打防止
    if ($alpine.cacheClearing) return;

    const result = await Swal.fire({
      icon: 'question',
      title: window.langs('lang.label_07c949f9'),
      text: window.langs('lang.label_218c0182'),
      showCancelButton: true,
      confirmButtonText: window.langs('lang.label_133d86bf'),
      cancelButtonText: window.langs('lang.cancel'),
    });

    if (!result.isConfirmed) return;

    $alpine.cacheClearing = true;

    try {
      // ★ API パスは実際のルートに合わせて変更してください
      await axios.post(`/api/backend/${tenant.tenant_name}/cache/clear`);

      await Swal.fire(window.langs('lang.label_6b2dfe06'), window.langs('lang.label_22bb2c3f'), 'success');
    } catch (error) {
      console.error('cache clear failed', error);

      const msg = error?.response?.data?.message || window.langs('lang.label_8dd748cd');

      await Swal.fire({
        icon: 'error',
        title: window.langs('lang.error_title'),
        text: msg,
      });
    } finally {
      $alpine.cacheClearing = false;
    }
  };

  // Basic Auth methods used by the Blade buttons/toggles
  $alpine.toggleBasicAuth = toggleBasicAuth;
  $alpine.saveBasicAuth = saveBasicAuth;
  $alpine.resetBasicAuthForm = resetBasicAuthForm;
  $alpine.generateStrongPassword = generateStrongPassword;
  $alpine.copyToClipboard = copyToClipboard;

  $alpine.saveZoomConfig = saveZoomConfig;
  $alpine.resetZoomForm = resetZoomForm;
  $alpine.toggleZoom = toggleZoom;
  $alpine.onToggleZoomImmediate = onToggleZoomImmediate;

  $alpine.saveTeamsConfig = saveTeamsConfig;
  $alpine.resetTeamsForm = resetTeamsForm;
  $alpine.onToggleTeamsImmediate = onToggleTeamsImmediate;
  $alpine.onToggleNotification = onToggleNotification;
  $alpine.onToggleEmail = onToggleEmail;
  $alpine.onToggleInventoryImmediate = onToggleInventoryImmediate;

  // optional cleanup on unmount if you wire a lifecycle
  // return () => {
  //   document.removeEventListener('click', onClickCapture, true);
  //   document.removeEventListener('submit', onSubmitCapture, true);
  // };
}
