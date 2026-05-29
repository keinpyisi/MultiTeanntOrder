<?php

namespace App\Http\Traits;

trait CalculatesTaxTrait
{
    /**
     * Normalize tax input (array/object/model) into array with defaults.
     * Accepts: array|object|null
     */
    protected function normalizeTax($tax): array
    {
        $get = static function ($src, string $key, $default = null) {
            if (is_array($src)) {
                return $src[$key] ?? $default;
            }
            if (is_object($src)) {
                return $src->$key ?? $default;
            }

            return $default;
        };

        return [
            'tax_percentage' => (float) ($get($tax, 'tax_percentage', 0) ?? 0),
            'tax_type' => (string) ($get($tax, 'tax_type', 'exclusive') ?? 'exclusive'), // exclusive|inclusive
            'rounding_mode' => (string) ($get($tax, 'rounding_mode', 'round') ?? 'round'), // round|ceil|floor|bankers
            'rounding_unit' => (int) ($get($tax, 'rounding_unit', 1) ?? 1), // 1|10|100|1000...
            'apply_scope' => (string) ($get($tax, 'apply_scope', 'total') ?? 'total'), // line|total (kept for caller logic)
        ];
    }

    /**
     * Round value to unit by mode.
     * Mode: round|ceil|floor|bankers
     */
    public function roundToUnit(float $value, int $unit = 1, string $mode = 'round'): float
    {
        $u = $unit > 0 ? $unit : 1;
        if (! is_finite($value)) {
            return 0.0;
        }

        $q = $value / $u;

        switch ($mode) {
            case 'ceil':
                return ceil($q) * $u;

            case 'floor':
                return floor($q) * $u;

            case 'bankers':
                // bankers rounding on q then * unit
                $sign = $q < 0 ? -1 : 1;
                $abs = abs($q);
                $floor = floor($abs);
                $frac = $abs - $floor;

                if ($frac > 0.5) {
                    $n = $floor + 1;
                } elseif ($frac < 0.5) {
                    $n = $floor;
                } else {
                    $n = (int) $floor % 2 === 0 ? $floor : $floor + 1;
                }

                return $n * $sign * $u;

            case 'round':
            default:
                // PHP round() is "half away from zero" by default; closest to JS Math.round for positives
                return round($q) * $u;
        }
    }

    /**
     * Tax amount (exclusive/inclusive) + rounding.
     *
     * amount:
     *  - exclusive: amount is base (tax excluded)
     *  - inclusive: amount is total (tax included)
     *
     * $tax supports array/object/model with keys:
     *  tax_percentage, tax_type, rounding_mode, rounding_unit
     */
    public function calcTaxAmount(float $amount, $tax): float
    {
        $t = $this->normalizeTax($tax);

        $baseOrTotal = $amount;
        $rate = ((float) $t['tax_percentage']) / 100.0;

        $taxAmount = 0.0;

        if (($t['tax_type'] ?? 'exclusive') === 'inclusive') {
            // 内税: tax = total - total/(1+rate)
            $total = $baseOrTotal;
            $taxAmount = $rate > 0 ? $total - $total / (1.0 + $rate) : 0.0;
        } else {
            // 外税: tax = base * rate
            $base = $baseOrTotal;
            $taxAmount = $base * $rate;
        }

        return $this->roundToUnit(
            (float) $taxAmount,
            (int) ($t['rounding_unit'] ?? 1),
            (string) ($t['rounding_mode'] ?? 'round'),
        );
    }

    /**
     * Calc breakdown: returns ['base' => float, 'tax' => float, 'total' => float]
     * Mirrors JS calc().
     */
    public function calc(float $amount, $tax): array
    {
        $t = $this->normalizeTax($tax);

        if (($t['tax_type'] ?? 'exclusive') === 'inclusive') {
            // amount is total
            $taxAmount = $this->calcTaxAmount($amount, $t);

            // JS version rounds total by unit=1 + mode=round (optional behavior)
            $total = $this->roundToUnit($amount, 1, 'round');
            $base = $total - $taxAmount;

            return [
                'base' => (float) $base,
                'tax' => (float) $taxAmount,
                'total' => (float) $total,
            ];
        }

        // exclusive: amount is base
        $base = $amount;
        $taxAmount = $this->calcTaxAmount($base, $t);
        $total = $base + $taxAmount;

        return [
            'base' => (float) $base,
            'tax' => (float) $taxAmount,
            'total' => (float) $total,
        ];
    }

    /**
     * Human readable summary (same spirit as JS).
     */
    public function taxRuleSummary($tax): string
    {
        $t = $this->normalizeTax($tax);

        $type = $t['tax_type'] === 'inclusive' ? '内税' : '外税';
        $rMap = [
            'round' => '四捨五入',
            'ceil' => '切上げ',
            'floor' => '切捨て',
            'bankers' => '銀行丸め',
        ];
        $mode = $rMap[$t['rounding_mode']] ?? '四捨五入';
        $unit = (int) ($t['rounding_unit'] ?? 1);

        return "{$type} / {$mode}({$unit}円)";
    }

    /**
     * Build a stable key representing "same tax rule".
     * Used for apply_scope = tax grouping.
     */
    protected function taxSignatureKey($tax): string
    {
        $t = $this->normalizeTax($tax);

        // If your model has tax_id, prefer it to avoid collisions
        $taxId = null;
        if (is_array($tax)) {
            $taxId = $tax['tax_id'] ?? null;
        } elseif (is_object($tax)) {
            $taxId = $tax->tax_id ?? null;
        }

        if ($taxId !== null && $taxId !== '') {
            return (string) $taxId;
        }

        return implode('|', [
            $t['tax_type'] ?? 'exclusive',
            (string) ((float) ($t['tax_percentage'] ?? 0)),
            $t['rounding_mode'] ?? 'round',
            (string) ((int) ($t['rounding_unit'] ?? 1)),
        ]);
    }

    /**
     * Default category key extractor for apply_scope = category.
     * You can override by passing a callback to calcMany().
     */
    protected function defaultCategoryKey($item)
    {
        if (is_array($item)) {
            return $item['category_id'] ?? ($item['categoryId'] ?? 'unknown');
        }
        if (is_object($item)) {
            return $item->category_id ?? ($item->categoryId ?? 'unknown');
        }

        return 'unknown';
    }

    /**
     * Calculate totals for many items with apply_scope:
     *  - line: per item then sum
     *  - total: sum amounts then calc once
     *  - category: group by category then calc once per group
     *  - tax: group by tax rule then calc once per group
     *
     * @param  callable|null  $getAmount  fn($item): float
     * @param  callable|null  $getTax  fn($item)
     * @param  array  $opts
     *                       - defaultScope: 'line'|'total'|'category'|'tax' (fallback if apply_scope missing)
     *                       - getCategoryKey: fn($item): mixed (for category grouping)
     * @return array{base:float,tax:float,total:float,lines:array,groups:array}
     */
    public function calcMany(array $items, ?callable $getAmount = null, ?callable $getTax = null, array $opts = []): array
    {
        $list = array_values($items);

        $defaultScope = (string) ($opts['defaultScope'] ?? 'line');
        $getCategoryKey = $opts['getCategoryKey'] ?? fn ($item) => $this->defaultCategoryKey($item);

        $amountFn =
          $getAmount ??
          function ($item): float {
              // try common keys
              if (is_array($item)) {
                  return (float) ($item['__subtotal__'] ?? ($item['amount'] ?? 0));
              }
              if (is_object($item)) {
                  return (float) ($item->__subtotal__ ?? ($item->amount ?? 0));
              }

              return 0.0;
          };

        $taxFn =
          $getTax ??
          function ($item) {
              if (is_array($item)) {
                  return $item['tax'] ?? null;
              }
              if (is_object($item)) {
                  return $item->tax ?? null;
              }

              return null;
          };

        // normalize rows
        $rows = [];
        foreach ($list as $i => $it) {
            $amount = (float) $amountFn($it);
            $tax = $taxFn($it);
            $t = $this->normalizeTax($tax);
            $scope = (string) ($t['apply_scope'] ?? '' ?: $defaultScope);

            $rows[] = [
                'idx' => $i,
                'raw' => $it,
                'amount' => $amount,
                'tax' => $t,
                'scope' => $scope,
                'categoryKey' => $getCategoryKey($it),
                'taxKey' => $this->taxSignatureKey($tax ?? $t),
            ];
        }

        $add = static function (array $a, array $b): array {
            return [
                'base' => (float) (($a['base'] ?? 0) + ($b['base'] ?? 0)),
                'tax' => (float) (($a['tax'] ?? 0) + ($b['tax'] ?? 0)),
                'total' => (float) (($a['total'] ?? 0) + ($b['total'] ?? 0)),
            ];
        };

        $lineCalc = function (array $rs) use ($add): array {
            $lines = [];
            $sum = ['base' => 0.0, 'tax' => 0.0, 'total' => 0.0];

            foreach ($rs as $r) {
                $b = $this->calc((float) $r['amount'], $r['tax']);
                $lines[] = $r + ['breakdown' => $b];
                $sum = $add($sum, $b);
            }

            return $sum + ['lines' => $lines];
        };

        $totalCalc = function (array $rs): array {
            if (! $rs) {
                return ['base' => 0.0, 'tax' => 0.0, 'total' => 0.0, 'lines' => []];
            }
            $tax = $rs[0]['tax'] ?? $this->normalizeTax(null);
            $sumAmount = 0.0;
            foreach ($rs as $r) {
                $sumAmount += (float) $r['amount'];
            }

            $one = $this->calc($sumAmount, $tax);

            // keep lines for debugging if needed
            $lines = array_map(fn ($r) => $r + ['breakdown' => null], $rs);

            return $one + ['lines' => $lines];
        };

        $groupCalc = function (array $rs, callable $keyFn) use ($add, $totalCalc): array {
            $map = [];
            foreach ($rs as $r) {
                $k = (string) $keyFn($r);
                $map[$k] ??= [];
                $map[$k][] = $r;
            }

            $groups = [];
            $sum = ['base' => 0.0, 'tax' => 0.0, 'total' => 0.0];

            foreach ($map as $k => $bucket) {
                $g = $totalCalc($bucket);
                $groups[] = [
                    'key' => $k,
                    'tax' => $bucket[0]['tax'] ?? $this->normalizeTax(null),
                    'base' => $g['base'],
                    'tax_amount' => $g['tax'],
                    'total' => $g['total'],
                    'lines' => $g['lines'] ?? [],
                ];
                $sum = $add($sum, $g);
            }

            return $sum + ['groups' => $groups];
        };

        // bucket rows by scope (supports mixed scopes if you ever allow it)
        $byScope = [];
        foreach ($rows as $r) {
            $s = $r['scope'] ?: 'line';
            $byScope[$s] ??= [];
            $byScope[$s][] = $r;
        }

        $out = ['base' => 0.0, 'tax' => 0.0, 'total' => 0.0, 'lines' => [], 'groups' => []];

        foreach ($byScope as $scope => $rs) {
            if ($scope === 'total') {
                $part = $totalCalc($rs);
                $out = $add($out, $part) + $out;
                $out['lines'] = array_merge($out['lines'], $part['lines'] ?? []);
            } elseif ($scope === 'category') {
                $part = $groupCalc($rs, fn ($r) => $r['categoryKey']);
                $out = $add($out, $part) + $out;
                $out['groups'] = array_merge($out['groups'], $part['groups'] ?? []);
            } elseif ($scope === 'tax') {
                $part = $groupCalc($rs, fn ($r) => $r['taxKey']);
                $out = $add($out, $part) + $out;
                $out['groups'] = array_merge($out['groups'], $part['groups'] ?? []);
            } else {
                // default: line
                $part = $lineCalc($rs);
                $out = $add($out, $part) + $out;
                $out['lines'] = array_merge($out['lines'], $part['lines'] ?? []);
            }
        }

        // normalize structure
        return [
            'base' => (float) $out['base'],
            'tax' => (float) $out['tax'],
            'total' => (float) $out['total'],
            'lines' => $out['lines'],
            'groups' => $out['groups'],
        ];
    }

    /**
     * Many-lines version respecting apply_scope.
     * Here we only implement the one you actually use: apply_scope = line.
     */
    protected function calcManyFromBaseLines(array $items, ?callable $getBase = null, $tax = null): array
    {
        $getBase = $getBase ?: fn ($it) => (float) ($it['base'] ?? ($it['amount'] ?? 0));

        $sum = ['base' => 0.0, 'tax' => 0.0, 'total' => 0.0];
        $lines = [];

        foreach ($items as $it) {
            $base = (float) $getBase($it);
            $b = $this->calcFromBase($base, $tax);

            $lines[] = $it + ['breakdown' => $b];

            $sum['base'] += $b['base'];
            $sum['tax'] += $b['tax'];
            $sum['total'] += $b['total'];
        }

        return $sum + ['lines' => $lines, 'groups' => []];
    }

    /**
     * Compute breakdown from TAX-EXCLUDED base amount.
     */
    protected function calcFromBase(float $base, array $taxNorm): array
    {
        $rate = ((float) ($taxNorm['tax_percentage'] ?? 0)) / 100.0;

        $taxAmount = $this->roundToUnit(
            $base * $rate,
            (int) ($taxNorm['rounding_unit'] ?? 1),
            (string) ($taxNorm['rounding_mode'] ?? 'round'),
        );

        return [
            'base' => (float) $base,
            'tax' => (float) $taxAmount,
            'total' => (float) ($base + $taxAmount),
        ];
    }

    /**
     * Respect apply_scope: line or total (your config currently uses line).
     * - line: round tax per line then sum
     * - total: sum base then calc once
     */
    protected function calcManyFromBase(array $items, callable $getBase, array $taxNorm): array
    {
        $scope = (string) ($taxNorm['apply_scope'] ?? 'line');
        $scope = $scope ?: 'line';

        if ($scope === 'total') {
            $sumBase = 0.0;
            foreach ($items as $it) {
                $sumBase += (float) $getBase($it);
            }
            $one = $this->calcFromBase($sumBase, $taxNorm);

            return $one + ['lines' => [], 'groups' => []];
        }

        // default: line
        $sum = ['base' => 0.0, 'tax' => 0.0, 'total' => 0.0];
        $lines = [];

        foreach ($items as $it) {
            $base = (float) $getBase($it);
            $b = $this->calcFromBase($base, $taxNorm);

            $lines[] = $it + ['breakdown' => $b];

            $sum['base'] += $b['base'];
            $sum['tax'] += $b['tax'];
            $sum['total'] += $b['total'];
        }

        return $sum + ['lines' => $lines, 'groups' => []];
    }

    /**
     * Calculate "display tax" the same way as the frontend cart:
     * - tax_type inclusive: extract tax from each line amount (as if amount is税込),
     *   apply_scope line => round per line then sum
     * - tax_type exclusive: base * rate (still respects apply_scope)
     *
     * Returns: ['subtotal' => float, 'tax' => float, 'pay_total' => float]
     * Where pay_total = subtotal + tax (matches screenshot UI).
     */
    protected function calcDisplayTaxFromLines(array $lines, callable $getAmount, $tax): array
    {
        $t = $this->normalizeTax($tax);
        $scope = (string) ($t['apply_scope'] ?? 'line');
        $scope = $scope ?: 'line';

        // sum amounts (this is your "合計金額" in UI)
        $subtotal = 0.0;
        foreach ($lines as $it) {
            $subtotal += (float) $getAmount($it);
        }

        // helper: compute one line's tax using your existing calcTaxAmount()
        $lineTax = function (float $amount) use ($t): float {
            // IMPORTANT:
            // - if tax_type inclusive: calcTaxAmount expects "amount is税込 total"
            // - if tax_type exclusive: calcTaxAmount expects "amount is税抜 base"
            return (float) $this->calcTaxAmount($amount, $t);
        };

        $taxSum = 0.0;

        if ($scope === 'total') {
            // calc once then round
            $taxSum = $lineTax($subtotal);
        } else {
            // default: line
            foreach ($lines as $it) {
                $amt = (float) $getAmount($it);
                $taxSum += $lineTax($amt);
            }
        }

        // UI behavior: pay_total = subtotal + tax
        $payTotal = $subtotal + $taxSum;

        return [
            'subtotal' => (float) $subtotal,
            'tax' => (float) $taxSum,
            'pay_total' => (float) $payTotal,
        ];
    }
}
