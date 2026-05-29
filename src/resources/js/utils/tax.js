/**
 * Global Tax Calculator Utility
 * Handles consistent tax calculations and rounding across the application.
 * Merged from local utils/tax.js and tenants/utils/alpine-tax.js.
 *
 * All calculations now prefer the server-side API: /api/backend/{tenant}/tax/calculate
 */

const TaxCalculator = {
  /**
   * Internal cache for API-based calculations to avoid redundant requests.
   * Key: JSON string of input items + tax config
   */
  _cache: new Map(),
  _pending: new Map(),

  /**
   * Round a value based on the specified mode and unit.
   *
   * @param {number} value - The value to round.
   * @param {string} mode - Rounding mode: 'round', 'floor', 'ceil', 'bankers'.
   * @param {number} unit - The rounding unit (e.g., 1 for whole numbers).
   * @returns {number}
   */
  roundByMode(value, mode = 'round', unit = 1) {
    const u = Number(unit) || 1;
    const v = Number(value) || 0;
    if (!Number.isFinite(v) || !Number.isFinite(u) || u <= 0) return 0;

    const q = v / u;
    switch (mode) {
      case 'ceil':
        return Math.ceil(q) * u;
      case 'floor':
        return Math.floor(q) * u;
      case 'bankers': {
        const sign = q < 0 ? -1 : 1;
        const abs = Math.abs(q);
        const floor = Math.floor(abs);
        const frac = abs - floor;

        let n;
        if (frac > 0.5) n = floor + 1;
        else if (frac < 0.5) n = floor;
        else n = floor % 2 === 0 ? floor : floor + 1;

        return n * sign * u;
      }
      case 'round':
      default:
        return Math.round(q) * u;
    }
  },

  /**
   * Calculate tax server-side using the backend API.
   *
   * @param {Array} items  - Array of { amount, quantity, tax? }
   * @param {Object} [taxOverride] - Global tax settings override
   * @param {string} [scope]       - apply_scope ('total'|'line'|'category')
   * @returns {Promise<Object>}    - { base, tax, total, lines, groups }
   */
  async calculateViaApi(items, taxOverride = null, scope = null) {
    const tenant = window.tenant?.tenant_name || window.location.pathname.split('/')[2] || 'default';

    // Normalize items for API (only send necessary fields)
    const normalizedItems = (items || []).map((it) => ({
      amount: Number(it.amount) || 0,
      quantity: Number(it.quantity) || 1,
      category_id: it.category_id || null,
      tax: it.tax || null,
    }));

    const body = { items: normalizedItems };
    if (taxOverride) body.tax = taxOverride;
    if (scope) body.scope = scope;

    const cacheKey = JSON.stringify(body);
    if (this._cache.has(cacheKey)) return this._cache.get(cacheKey);
    if (this._pending.has(cacheKey)) return this._pending.get(cacheKey);

    const promise = (async () => {
      try {
        const { data } = await window.axios.post(`/api/backend/${tenant}/tax/calculate`, body);
        const result = data?.data || { base: 0, tax: 0, total: 0, lines: [], groups: [] };
        this._cache.set(cacheKey, result);
        return result;
      } finally {
        this._pending.delete(cacheKey);
      }
    })();

    this._pending.set(cacheKey, promise);
    return promise;
  },

  /**
   * Calculate multiple items.
   * Redirects to API calculation. Returns a Promise.
   */
  async calculateMany(items, getAmount, getTax, opts = {}) {
    // Map raw items to API format
    const apiItems = (items || []).map((it) => {
      const amount = typeof getAmount === 'function' ? getAmount(it) : (it.amount ?? 0);
      const tax = typeof getTax === 'function' ? getTax(it) : (it.tax ?? null);
      return {
        amount,
        quantity: it.quantity ?? 1,
        tax: typeof tax === 'object' ? tax : { tax_percentage: Number(tax) || 0 },
      };
    });

    return await this.calculateViaApi(apiItems, opts.tax, opts.defaultScope || 'total');
  },

  /**
   * Summary text for a tax rule.
   */
  taxRuleSummary(tax) {
    if (!tax) return '';
    const pct = Number(tax.tax_percentage) || 0;
    const type = tax.tax_type === 'inclusive' ? '税込' : '税別';
    const modeMap = { round: '四捨五入', floor: '切捨て', ceil: '切上げ', bankers: '偶数丸め' };
    const mode = modeMap[tax.rounding_mode] || '四捨五入';
    const unit = Number(tax.rounding_unit) || 1;
    const unitText = unit === 1 ? '円単位' : `${unit}円単位`;

    return `${pct}% ${type} (${mode}/${unitText})`;
  },
};

/**
 * Register Alpine.js magic $tax property
 */
export function registerAlpineTax(Alpine) {
  if (!Alpine) return;
  if (Alpine.__taxMagicRegistered) return;
  Alpine.__taxMagicRegistered = true;

  Alpine.magic('tax', () => {
    return {
      roundByMode: (v, m, u) => TaxCalculator.roundByMode(v, m, u),
      roundToUnit: (v, u, m) => TaxCalculator.roundByMode(v, m, u), // Alias for old alpine-tax.js

      /**
       * Async calculation via API.
       * Component should await this or handle the Promise.
       */
      async calcMany(items, getAmount, getTax, opts = {}) {
        return await TaxCalculator.calculateMany(items, getAmount, getTax, opts);
      },

      /**
       * Synchronous tax calculation (local fallback).
       * returns { base, tax, total }
       */
      calc(subtotal, tax) {
        const base = Number(subtotal) || 0;
        const tx = this.calcTaxAmount(base, tax);
        return {
          base,
          tax: tx,
          total: tax?.tax_type === 'inclusive' ? base : base + tx,
        };
      },

      /**
       * Simple tax amount calculation (local fallback).
       */
      calcTaxAmount(subtotal, tax) {
        const base = Number(subtotal) || 0;
        const rate = (Number(tax?.tax_percentage) || 0) / 100;
        let taxAmount = 0;
        if (tax?.tax_type === 'inclusive') {
          taxAmount = base - base / (1 + rate);
        } else {
          taxAmount = base * rate;
        }
        return TaxCalculator.roundByMode(taxAmount, tax?.rounding_mode, tax?.rounding_unit);
      },

      ruleSummary: (t) => TaxCalculator.taxRuleSummary(t),
    };
  });
}

export default TaxCalculator;
