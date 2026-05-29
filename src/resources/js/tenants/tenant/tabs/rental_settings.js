export default async function ({ $alpine, axios, Swal, tenant, progress }) {
  const http = axios || window.axios;
  const tn = tenant?.tenant_name || window.tenant?.tenant_name;

  Object.assign($alpine.rentalSettings, {
    loading: false,

    async init() {
      await this.loadRentalSettings();
    },

    addRule() {
      const id = window.crypto?.randomUUID
        ? window.crypto.randomUUID()
        : `rule_${Date.now()}_${Math.random().toString(36).substr(2, 9)}`;
      this.settings.lead_time_rules.push({
        id,
        name: '',
        ranges: [{ min: 1, max: null, days: 0 }],
      });
    },

    removeRule(index) {
      const ruleName = this.settings.lead_time_rules[index].name;
      if (this.settings.default_lead_time_rule === ruleName) {
        this.settings.default_lead_time_rule = null;
      }
      this.settings.lead_time_rules.splice(index, 1);
    },

    setDefaultRule(name) {
      this.settings.default_lead_time_rule = name;
    },

    addRange(ruleIndex) {
      this.settings.lead_time_rules[ruleIndex].ranges.push({ min: 1, max: null, days: 0 });
    },

    removeRange(ruleIndex, rangeIndex) {
      this.settings.lead_time_rules[ruleIndex].ranges.splice(rangeIndex, 1);
    },

    async loadRentalSettings() {
      this.loading = true;
      try {
        const tenantName = tn || window.location.pathname.split('/')[2];
        const response = await http.get(`/api/backend/${tn}/tenants/${tenantName}/rental-settings`);
        if (response.data && response.data.data) {
          this.settings = { ...this.settings, ...response.data.data };
          // Safeguard: Ensure rental_hq_order_weekdays is an array for Alpine.js checkboxes
          if (!Array.isArray(this.settings.rental_hq_order_weekdays)) {
            this.settings.rental_hq_order_weekdays = [];
          }
        }
      } catch (error) {
        console.error('Failed to load rental settings', error);
      } finally {
        this.loading = false;
      }
    },

    async saveRentalSettings() {
      this.loading = true;
      try {
        const tenantName = tn || window.location.pathname.split('/')[2];
        await http.post(`/api/backend/${tn}/tenants/${tenantName}/rental-settings`, this.settings);
        window.Swal.fire({
          icon: 'success',
          title: this.translations?.save_success || window.langs('lang.label_5cd7afcf') || 'Saved',
          showConfirmButton: false,
          timer: 3000,
        });
      } catch (error) {
        console.error('Failed to save rental settings', error);
        window.Swal.fire({
          icon: 'error',
          title: window.langs('lang.error_title') || 'Error',
          text: this.translations?.save_error || 'Failed to update rental settings.',
        });
      } finally {
        this.loading = false;
      }
    },
  });

  // Initial load: await so tab overlay stays until data is ready (single API call - no parallelization possible)
  progress?.(15, window.langs('lang.label_f04ac4c2'));
  await $alpine.rentalSettings.init();
  progress?.(90, window.langs('lang.label_afe489f6'));
}
