export function setupGlossary(tenant, axios, Swal, $alpine) {
  // Helpers
  const flattenData = (rawGroups) => {
    const items = [];
    for (const [file, keys] of Object.entries(rawGroups)) {
      for (const [key, langs] of Object.entries(keys)) {
        if (key.endsWith('_visible')) continue;
        items.push({
          id: `${file}.${key}`,
          file: file,
          key: key,
          ja: langs.ja || '',
          en: langs.en || '',
          originalJa: langs.ja || '',
          originalEn: langs.en || '',
          changed: false,
        });
      }
    }
    return items;
  };

  // Methods attached to $alpine
  $alpine.openGlossary = async () => {
    $alpine.glossary.isOpen = true;
    if ($alpine.glossary.items.length === 0) {
      await $alpine.fetchGlossary();
    }
  };

  $alpine.closeGlossary = () => {
    if ($alpine.glossary.hasChanges) {
      if (!confirm(window.langs('lang.label_63abee27'))) return;
    }
    $alpine.glossary.isOpen = false;
  };

  $alpine.fetchGlossary = async () => {
    $alpine.glossary.loading = true;
    $alpine.glossary.hasChanges = false;
    try {
      const tenantName = tenant.tenant_name || 'default';
      const id = tenant.id || 0;
      // Uses standard backend route
      const url = `/api/backend/${tenantName}/tenant/${id}/langs`;

      const res = await axios.get(url);
      $alpine.glossary.rawGroups = res.data.data;
      $alpine.glossary.items = flattenData(res.data.data);

      const files = Object.keys(res.data.data).sort((a, b) => a.localeCompare(b));
      $alpine.glossary.files = files;

      if (files.length > 0) {
        $alpine.glossary.selectedFile = files[0];
      }
    } catch (e) {
      console.error(e);
      Swal?.fire(window.langs('lang.error_title'), window.langs('lang.label_48d027e8'), 'error');
    } finally {
      $alpine.glossary.loading = false;
    }
  };

  $alpine.markGlossaryChanged = (item) => {
    item.changed = item.ja !== item.originalJa || item.en !== item.originalEn;
    $alpine.glossary.hasChanges = $alpine.glossary.items.some((i) => i.changed);
  };

  $alpine.selectGlossaryFile = (file) => {
    $alpine.glossary.selectedFile = file;
  };

  // Getter for filtered items logic (re-implemented as method or just computed property in blade? or helper)
  // Alpine x-for can use a function.
  $alpine.getFilteredGlossaryItems = () => {
    const search = $alpine.glossary.search;
    const selectedFile = $alpine.glossary.selectedFile;
    let items = $alpine.glossary.items;

    // Filter by selected file first
    if (selectedFile) {
      items = items.filter((i) => i.file === selectedFile);
    }

    if (!search) return items;
    const lower = search.toLowerCase();
    return items.filter(
      (item) =>
        item.id.toLowerCase().includes(lower) ||
        item.ja.toLowerCase().includes(lower) ||
        item.en.toLowerCase().includes(lower),
    );
  };

  $alpine.saveGlossary = async () => {
    if (!$alpine.glossary.hasChanges) return;
    $alpine.glossary.loading = true; // or saving
    try {
      const changes = {};
      $alpine.glossary.items.forEach((item) => {
        if (item.changed || item.ja !== item.originalJa || item.en !== item.originalEn) {
          if (!changes[item.file]) changes[item.file] = {};
          changes[item.file][item.key] = {
            ja: item.ja,
            en: item.en,
          };
        }
      });

      const tenantName = tenant.tenant_name || 'default';
      const id = tenant.id || 0;
      const url = `/api/backend/${tenantName}/tenant/${id}/langs`;

      await axios.put(url, { update: changes });

      Swal?.fire(window.langs('lang.label_6b2dfe06'), window.langs('lang.label_e638a744'), 'success');
      await $alpine.fetchGlossary(); // Reload
    } catch (e) {
      console.error(e);
      Swal?.fire(window.langs('lang.error_title'), window.langs('lang.label_50a3e237'), 'error');
    } finally {
      $alpine.glossary.loading = false;
    }
  };
}

export default async function initGlossary({ $alpine, root, axios, tenant }) {
  const Swal = window.Swal;

  // Setup all glossary methods
  setupGlossary(tenant, axios, Swal, $alpine);

  // Auto-fetch glossary data when tab loads
  await $alpine.fetchGlossary();
}
