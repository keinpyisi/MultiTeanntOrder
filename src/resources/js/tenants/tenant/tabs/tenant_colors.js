// resources/js/your-path/tabs/tenant_colors.js
// Works with the ctx { $alpine, root, axios, tenant, Swal } your loader passes in.
export default async function ({ $alpine, root, axios, tenant, Swal, progress }) {
  if (!root) root = document; // safety

  // --- helpers --------------------------------------------------------------
  const saveHeaderBgClass = (cls) => {
    const headerEl = document.querySelector('header');
    if (!headerEl) return;
    // remove previous Tailwind bg-* and gradient classes (bg-*, from-*, to-*, via-*)
    [...headerEl.classList].forEach((c) => {
      if (c.startsWith('bg-') || c.startsWith('from-') || c.startsWith('to-') || c.startsWith('via-')) {
        headerEl.classList.remove(c);
      }
    });
    // Split space-separated classes and add each one (for gradients)
    const classes = cls.trim().split(/\s+/).filter(Boolean);
    headerEl.classList.add(...classes);
  };

  const putColor = async (value) => {
    // Server expects PUT override in FormData
    const fd = new FormData();
    fd.append('_method', 'PUT');
    // Some endpoints accept a single token (e.g., primary) or just one color.
    // Your API looks like it takes `tenant_color` from the older code.
    fd.append('tenant_color', value);

    await axios.post(`/api/backend/${tenant.tenant_name}/tenant/1/colors`, fd);
  };

  // --- 1) Alpine event from your Blade (`$dispatch('color-selected', { token, value })`) ----
  const onColorSelected = async (e) => {
    const { token, value } = e.detail || {};
    if (!value) return;

    try {
      await putColor(value);

      // If they edited the dedicated "header" token, live-apply it
      if (token === 'header') saveHeaderBgClass(String(value));

      await Swal?.fire(window.langs('lang.label_0efa980a'), window.langs('lang.label_45dc7505'), 'success');
      // No full reload; UI already reflects selected color
    } catch (err) {
      console.error(err);
      await Swal?.fire(window.langs('lang.error_title'), window.langs('lang.label_e3a504c7'), 'error');
    }
  };

  // --- 2) Fallback: plain buttons with [data-tenant-color] ------------------
  const onClick = async (e) => {
    const btn = e.target.closest('[data-tenant-color]');
    if (!btn) return;
    const value = btn.getAttribute('data-tenant-color');
    if (!value) return;

    try {
      await putColor(value);
      saveHeaderBgClass(String(value));
      await Swal?.fire(window.langs('lang.label_0efa980a'), window.langs('lang.label_45dc7505'), 'success');
    } catch (err) {
      console.error(err);
      await Swal?.fire(window.langs('lang.error_title'), window.langs('lang.label_e3a504c7'), 'error');
    }
  };

  // --- wire up (scoped to the tab root to avoid duplicate global listeners) --
  root.addEventListener('color-selected', onColorSelected);
  root.addEventListener('click', onClick);

  // (optional) return a tiny disposer Alpine can call if you remove the panel
  return () => {
    root.removeEventListener('color-selected', onColorSelected);
    root.removeEventListener('click', onClick);
  };
}
