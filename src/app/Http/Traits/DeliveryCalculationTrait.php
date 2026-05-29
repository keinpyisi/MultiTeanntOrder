<?php

namespace App\Http\Traits;

use App\Enums\TenantContextKey;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\ProductInput;
use App\Http\Services\Tenant\Back\Json\ProductService;
use App\Models\Tenant\Back\Product;
use App\Models\Tenant\Back\ProductPrice;
use Carbon\Carbon;
use Illuminate\Support\Collection;

trait DeliveryCalculationTrait
{
    use CalculatesTaxTrait;

    /**
     * Calculate Rental Delivery & Start Dates
     */
    public function calculateRentalDelivery($product, int $quantity, array $allowedWeekdays, $desiredStartDate, $stores): array
    {
        // Resolve Product if ID passed
        if (! ($product instanceof Product)) {
            $productService = app(ProductService::class);
            $inputs = new ProductInput([]);
            $tenantName = current_tenant() ?? 'default';
            $product = $productService->show($inputs, $tenantName, (string) $product);
        }

        // 1. Determine HQ Order Date
        $rentalSettings = TenantContext::get(TenantContextKey::RENTAL_SETTINGS->value) ?? [];
        $hqAllowedWeekdays = $rentalSettings['rental_hq_order_weekdays'] ?? [];

        if (empty($hqAllowedWeekdays)) {
            $hqAllowedWeekdays = [Carbon::MONDAY, Carbon::THURSDAY];
        }

        $hqAllowedWeekdays = array_map('intval', $hqAllowedWeekdays);
        $appDate = Carbon::today();
        $hqOrderDate = $appDate->copy()->addDay();

        for ($i = 0; $i < 14; $i++) {
            if (in_array($hqOrderDate->dayOfWeek, $hqAllowedWeekdays)) {
                break;
            }
            $hqOrderDate->addDay();
        }

        // 2. Get Lead Time Days
        $rentalRule = $product->rental_rule ?? null;
        $leadTimeDays = $this->getRentalLeadTimeDays($rentalRule, $quantity);

        // 3. Calculate MV Shortest Delivery Date
        $mvShortestDelivery = $hqOrderDate->copy()->addDays($leadTimeDays);

        if (! empty($allowedWeekdays)) {
            for ($i = 0; $i < 31; $i++) {
                if (in_array($mvShortestDelivery->dayOfWeek, $allowedWeekdays)) {
                    break;
                }
                $mvShortestDelivery->addDay();
            }
        }

        // 4. Calculate MV Earliest Start Date
        $mvEarliestStart = $mvShortestDelivery->copy()->addDay();

        // 5. Handle Desired Start Date
        $estimatedDelivery = null;
        if ($desiredStartDate) {
            $desiredStart = Carbon::parse($desiredStartDate)->startOfDay();
            $estimatedDelivery = $desiredStart->copy()->subDay();

            if (! empty($allowedWeekdays)) {
                for ($i = 0; $i < 31; $i++) {
                    if (in_array($estimatedDelivery->dayOfWeek, $allowedWeekdays)) {
                        break;
                    }
                    $estimatedDelivery->subDay();
                }
            }
        }

        // Localize weekdays
        $weekDaysMap = [
            0 => __('create.sunday'),
            1 => __('create.monday'),
            2 => __('create.tuesday'),
            3 => __('create.wednesday'),
            4 => __('create.thursday'),
            5 => __('create.friday'),
            6 => __('create.saturday'),
        ];
        $localizedWeekdays = array_map(function ($day) use ($weekDaysMap) {
            return $weekDaysMap[$day] ?? $day;
        }, $allowedWeekdays);

        // Format stores
        $storeNames = [];
        if ($stores instanceof Collection) {
            $storeNames = $stores->map(function ($s) {
                return $s->store->store_name ?? $s->store_name ?? null;
            })->filter()->values()->toArray();
        } elseif (is_object($stores)) {
            $storeNames = [$stores->store_name ?? null];
        } elseif (is_array($stores)) {
            $storeNames = $stores;
        }

        return [
            'application_date' => $appDate,
            'hq_order_date' => $hqOrderDate,
            'lead_time_days' => $leadTimeDays,
            'mv_shortest_delivery' => $mvShortestDelivery,
            'mv_earliest_start' => $mvEarliestStart,
            'desired_start_date' => $desiredStartDate,
            'estimated_delivery' => $estimatedDelivery,
            'params' => [
                'application_date' => $appDate,
                'product' => $product,
                'quantity' => $quantity,
                'allowed_weekdays' => $localizedWeekdays,
                'desired_start_date' => $desiredStartDate,
                'stores' => $storeNames,
            ],
        ];
    }

    /**
     * Get Rental Lead Time based on Rule & Quantity
     */
    protected function getRentalLeadTimeDays($rentalRule, int $quantity): int
    {
        $defaultDays = 0;
        if (empty($rentalRule) || ! isset($rentalRule['ranges']) || ! is_array($rentalRule['ranges'])) {
            return $defaultDays;
        }

        foreach ($rentalRule['ranges'] as $range) {
            $min = $range['min'] ?? 0;
            $max = $range['max'];
            $days = $range['days'] ?? $defaultDays;

            if ($quantity < $min) {
                continue;
            }

            if ($max !== null && $quantity > $max) {
                continue;
            }

            return (int) $days;
        }

        return $defaultDays;
    }

    /**
     * Calculate rental fee with store group-based pricing rules
     *
     * @param  Carbon|string|null  $startDate
     * @param  Carbon|string|null  $endDate
     * @param  mixed  $product
     * @param  mixed  $stores
     */
    public function calculateRentalFee($startDate, $endDate, $product, int $quantity, ?array $taxSettings = null, $stores = null): array
    {
        // Return empty result if dates are missing
        if (! $startDate || ! $endDate) {
            return $this->getEmptyRentalFeeResult();
        }

        // Resolve Product if ID passed
        if (! ($product instanceof Product)) {
            $productService = app(ProductService::class);
            $inputs = new ProductInput([]);
            $tenantName = current_tenant() ?? 'default';
            $product = $productService->show($inputs, $tenantName, (string) $product);
        }

        // Calculate days (inclusive)
        $start = $startDate instanceof Carbon ? $startDate : Carbon::parse($startDate);
        $end = $endDate instanceof Carbon ? $endDate : Carbon::parse($endDate);
        $start = $start->copy()->startOfDay();
        $end = $end->copy()->startOfDay();
        $days = (int) $start->diffInDays($end) + 1;

        if ($days < 1) {
            $days = 1;
        }

        // Determine store group
        $storeGroup = $this->determineStoreGroup($stores);

        // Categorize pricing entries based on store group rules
        $pricingEntries = $this->categorizePricingEntries($product, $storeGroup);

        // Calculate with special pricing
        $result = $this->calculateWithSpecialPricing($days, $pricingEntries, $quantity, $taxSettings, $stores, $product);

        // Add store group info to result
        $result['store_group'] = $storeGroup;
        $result['allowed_price_types'] = $product->getAllowedPriceTypes($storeGroup);
        $result['price_type_priority'] = $product->getPriceTypePriority($storeGroup);

        return $result;
    }

    /**
     * Categorize pricing entries based on store group rules
     */
    protected function categorizePricingEntries($product, ?string $storeGroup = null): array
    {
        $categories = [
            ProductPrice::TYPE_FLAT => [],    // 一律料金
            ProductPrice::TYPE_MONTHLY => [], // 月額料金
            ProductPrice::TYPE_DAILY => [],   // 日額料金
            ProductPrice::TYPE_TIER => [],    // 通常の日額月額併用
            ProductPrice::TYPE_SALE => [],    // 販売商品
        ];

        // Get allowed price types for this store group
        $allowedTypes = $product->getAllowedPriceTypes($storeGroup);

        $legacyTierCandidates = [];

        // Analyze product->prices with store group filtering
        if (isset($product->prices) && (is_array($product->prices) || $product->prices instanceof Collection)) {
            foreach ($product->prices as $priceObj) {
                $price = $this->normalizePriceObject($priceObj);
                $unitPrice = (float) ($price['price'] ?? 0);
                $maxDay = (int) ($price['max_day'] ?? 0);
                $priceType = $price['price_type'] ?? ProductPrice::TYPE_TIER; // Default to tier pricing

                if ($unitPrice <= 0) {
                    continue;
                }
                if ($priceType !== ProductPrice::TYPE_SALE && $maxDay <= 0) {
                    continue;
                }

                // Keep legacy tier rows for backward-compat fallback.
                if ($priceType === ProductPrice::TYPE_TIER) {
                    $legacyTierCandidates[] = [
                        'price' => $unitPrice,
                        'max_day' => $maxDay,
                        'price_type' => ProductPrice::TYPE_TIER,
                        'original' => $price,
                    ];
                }

                // Check if this price type is allowed for the store group
                if (! in_array($priceType, $allowedTypes)) {
                    continue; // Skip this price entry
                }

                $entry = [
                    'price' => $unitPrice,
                    'max_day' => $maxDay,
                    'price_type' => $priceType,
                    'original' => $price,
                ];

                // Validate price_type and add to appropriate category
                if (isset($categories[$priceType])) {
                    $categories[$priceType][] = $entry;
                } else {
                    // Unknown price_type, default to tier if tier is allowed
                    if (in_array(ProductPrice::TYPE_TIER, $allowedTypes, true)) {
                        $categories[ProductPrice::TYPE_TIER][] = $entry;
                    }
                }
            }
        }

        // Backward compatibility:
        // If new typed pricing has no usable entries, fallback to legacy tier rows
        // so old products don't calculate to 0 just because store-group rules exclude tier.
        $hasTypedEntries = ! empty($categories[ProductPrice::TYPE_FLAT])
            || ! empty($categories[ProductPrice::TYPE_MONTHLY])
            || ! empty($categories[ProductPrice::TYPE_DAILY])
            || ! empty($categories[ProductPrice::TYPE_SALE]);
        if (! $hasTypedEntries && ! empty($legacyTierCandidates)) {
            $categories[ProductPrice::TYPE_TIER] = $legacyTierCandidates;
        }

        return $categories;
    }

    /**
     * Calculate with special pricing logic using store group priority
     */
    protected function calculateWithSpecialPricing(int $days, array $pricingEntries, int $quantity, ?array $taxSettings, $stores, ?Product $product = null): array
    {
        $calculationDetails = [];
        $totalSubtotal = 0.0;
        $pricingType = null;
        $usedEntries = [];

        // Get store group and priority
        $storeGroup = $this->determineStoreGroup($stores);

        // Get priority order from store-group/product rules.
        $priorityOrder = $product ? $product->getPriceTypePriority($storeGroup) : [
            ProductPrice::TYPE_FLAT,
            ProductPrice::TYPE_MONTHLY,
            ProductPrice::TYPE_DAILY,
            ProductPrice::TYPE_SALE,
        ];
        // Ensure tier fallback is always available for legacy products.
        if (! in_array(ProductPrice::TYPE_TIER, $priorityOrder, true)) {
            $priorityOrder[] = ProductPrice::TYPE_TIER;
        }

        foreach ($priorityOrder as $type) {
            // Special-case tier: it is computed from monthly+daily combo (or legacy tier),
            // so it must be considered even when the TYPE_TIER bucket itself is empty.
            if ($type === ProductPrice::TYPE_TIER) {
                $monthlyEntries = $pricingEntries[ProductPrice::TYPE_MONTHLY] ?? [];
                $dailyEntries = $pricingEntries[ProductPrice::TYPE_DAILY] ?? [];
                $legacyTierEntries = $pricingEntries[ProductPrice::TYPE_TIER] ?? [];

                // 日額月額併用: only run greedy combo when both monthly and daily rows exist.
                // Otherwise monthly-only / daily-only is handled by their own priority steps (or flat before them).
                $sourceEntries = [];
                if (! empty($monthlyEntries) && ! empty($dailyEntries)) {
                    $sourceEntries = array_merge($monthlyEntries, $dailyEntries);
                } elseif (! empty($legacyTierEntries)) {
                    $sourceEntries = $legacyTierEntries;
                }

                if (empty($sourceEntries)) {
                    continue;
                }

                $tierResult = $this->calculateWithTierPricing($days, $sourceEntries, $quantity, $taxSettings, $stores);
                if ($tierResult && $tierResult['base_price'] > 0) {
                    return $tierResult;
                }

                continue;
            }

            if (! empty($pricingEntries[$type])) {
                switch ($type) {
                    case ProductPrice::TYPE_FLAT:
                        $applicableFlatRate = $this->findApplicableFlatRate($days, $pricingEntries[ProductPrice::TYPE_FLAT]);
                        if ($applicableFlatRate) {
                            $pricingType = ProductPrice::TYPE_FLAT;
                            $unitPrice = (float) ($applicableFlatRate['price'] ?? 0);
                            $totalSubtotal = $unitPrice;
                            $usedEntries[] = $applicableFlatRate;

                            $calculationDetails[] = [
                                'pricing_type' => ProductPrice::TYPE_FLAT,
                                'days' => $days,
                                'threshold' => $applicableFlatRate['max_day'],
                                'unit_price' => $unitPrice,
                                'applicable_count' => 1,
                                'subtotal' => $totalSubtotal,
                                'note' => "Flat rate for {$days} days (≤ {$applicableFlatRate['max_day']} days)",
                            ];
                            break 2; // Exit both switch and foreach
                        }
                        break;

                    case ProductPrice::TYPE_MONTHLY:
                        $bestMonthly = $this->findBestMonthlyRate($days, $pricingEntries[ProductPrice::TYPE_MONTHLY]);
                        if ($bestMonthly) {
                            $pricingType = ProductPrice::TYPE_MONTHLY;
                            $monthlyCount = ceil($days / $bestMonthly['max_day']);

                            $unitPrice = (float) ($bestMonthly['price'] ?? 0);
                           
                            $totalSubtotal = $unitPrice * $monthlyCount;
                            $usedEntries[] = $bestMonthly;

                            $calculationDetails[] = [
                                'pricing_type' => ProductPrice::TYPE_MONTHLY,
                                'days' => $days,
                                'monthly_unit_days' => $bestMonthly['max_day'],
                                'unit_price' => $unitPrice,
                                'applicable_count' => $monthlyCount,
                                'subtotal' => $totalSubtotal,
                                'calculation_method' => "ceil({$days} ÷ {$bestMonthly['max_day']}) = {$monthlyCount}",
                                'note' => "Monthly rate for {$days} days using {$bestMonthly['max_day']}-day units",
                            ];
                            break 2;
                        }
                        break;

                    case ProductPrice::TYPE_DAILY:
                        $dailyRate = $this->findBestDailyRate($days, $pricingEntries[ProductPrice::TYPE_DAILY]);
                        if ($dailyRate) {
                            $pricingType = ProductPrice::TYPE_DAILY;
                            $unitPrice = (float) ($dailyRate['price'] ?? 0);
                            $totalSubtotal = $unitPrice * $days;
                            $usedEntries[] = $dailyRate;

                            $calculationDetails[] = [
                                'pricing_type' => ProductPrice::TYPE_DAILY,
                                'days' => $days,
                                'unit_price' => $unitPrice,
                                'applicable_count' => $days,
                                'subtotal' => $totalSubtotal,
                                'calculation_method' => "{$unitPrice} × {$days} = {$totalSubtotal}",
                                'note' => "Daily rate for {$days} days",
                            ];
                            break 2;
                        }
                        break;

                    case ProductPrice::TYPE_SALE:
                        $saleRate = $this->findSaleRate($pricingEntries[ProductPrice::TYPE_SALE]);
                        if ($saleRate) {
                            $pricingType = ProductPrice::TYPE_SALE;
                            $totalSubtotal = $saleRate['price']; // 日数関係なく固定
                            $usedEntries[] = $saleRate;

                            $calculationDetails[] = [
                                'pricing_type' => ProductPrice::TYPE_SALE,
                                'days' => $days, // 参考情報として
                                'unit_price' => $saleRate['price'],
                                'applicable_count' => 1, // 販売は常に1個分
                                'subtotal' => $saleRate['price'],
                                'note' => 'Sale product - fixed price regardless of rental period',
                            ];
                            break 2;
                        }
                        break;
                }
            }
        }

        // If no pricing method worked, return empty result
        if ($pricingType === null) {
            return $this->getEmptyRentalFeeResult($days);
        }

        // Determine if any used price entries are > 1
        $hasPriceGreaterThanOne = false;
        foreach ($usedEntries as $entry) {
            if ((float) ($entry['price'] ?? 0) >= 1) {
                $hasPriceGreaterThanOne = true;
                break;
            }
        }

        // Rounding: only floor the unit subtotal if the defined price is >= 1.
        if ($hasPriceGreaterThanOne) {
            $totalSubtotal = floor($totalSubtotal);
        }

        // Apply quantity and calculate total base price
        $basePrice = $totalSubtotal * $quantity;

        // Rounding: Always floor the total base price.
        $basePrice = floor($basePrice);

        if (! $taxSettings) {
            $taxSettings = [
                'tax_percentage' => 10.0,
                'tax_type' => 'exclusive',
                'rounding_mode' => 'round',
                'rounding_unit' => 1,
            ];
        }

        $taxAmount = $this->calcTaxAmount($basePrice, $taxSettings);
        $totalWithTax = $basePrice + $taxAmount;

        return [
            'days' => $days,
            'pricing_type' => $pricingType,
            'used_entries' => $usedEntries,
            'available_pricing_types' => array_keys(array_filter($pricingEntries, fn ($entries) => ! empty($entries))),
            'calculation_details' => $calculationDetails,
            'base_price_per_unit' => $totalSubtotal,
            'base_price' => (float) $basePrice,
            'tax_amount' => (float) $taxAmount,
            'total_with_tax' => (float) $totalWithTax,
        ];
    }

    /**
     * Find applicable flat rate
     */
    protected function findApplicableFlatRate(int $days, array $flatRates): ?array
    {
        $applicable = array_filter($flatRates, fn ($rate) => $days <= $rate['max_day']);

        if (empty($applicable)) {
            return null;
        }

        // Select the one with smallest max_day that covers the days
        usort($applicable, fn ($a, $b) => $a['max_day'] - $b['max_day']);

        return reset($applicable) ?: null;
    }

    /**
     * Find best monthly rate
     */
    protected function findBestMonthlyRate(int $days, array $monthlyRates): ?array
    {
        if (empty($monthlyRates)) {
            return null;
        }

        $bestRate = null;
        $bestCostPerDay = PHP_FLOAT_MAX;

        foreach ($monthlyRates as $rate) {
            $unitsNeeded = ceil($days / $rate['max_day']);
            $totalCost = $rate['price'] * $unitsNeeded;
            $costPerDay = $totalCost / $days;

            if ($costPerDay < $bestCostPerDay) {
                $bestCostPerDay = $costPerDay;
                $bestRate = $rate;
            }
        }

        return $bestRate;
    }

    /**
     * Find best daily rate
     */
    protected function findBestDailyRate(int $days, array $dailyRates): ?array
    {
        if (empty($dailyRates)) {
            return null;
        }

        // Select cheapest daily rate
        usort($dailyRates, fn ($a, $b) => $a['price'] <=> $b['price']);

        return reset($dailyRates) ?: null;
    }

    /**
     * Find sale rate
     */
    protected function findSaleRate(array $saleRates): ?array
    {
        // 販売商品は通常1つの価格のみ
        return ! empty($saleRates) ? reset($saleRates) : null;
    }

    /**
     * 階層（tier）: 日額＋月額 併用（Greedy pack）
     *
     * 仕様:
     * - product の価格行から「月額」「日額」だけ使う（呼び出し側で monthly/daily を渡す）
     * - max_day を大きい順に並べ、残日数に入る最大 max_day を繰り返し適用する
     *   例) 31 = 30 + 1 / 16 = 15 + 1 / 45 = 30 + 15
     */
    protected function calculateWithTierPricing(int $days, array $tierEntries, int $quantity, ?array $taxSettings, $stores): array
    {
        if (empty($tierEntries)) {
            return $this->getEmptyRentalFeeResult($days);
        }

        // Store group determination (now returns store_group_id or null)
        $storeGroup = $this->determineStoreGroup($stores);

        // Normalize to { unit_price, applicable_duration }
        $priceEntries = [];
        foreach ($tierEntries as $entry) {
            $unit = (float) ($entry['price'] ?? 0);
            $dur = (int) ($entry['max_day'] ?? 0);
            if ($unit <= 0 || $dur <= 0) {
                continue;
            }
            $priceEntries[] = [
                'unit_price' => $unit,
                'applicable_duration' => $dur,
            ];
        }

        if (empty($priceEntries)) {
            return $this->getEmptyRentalFeeResult($days);
        }

        // Sort by duration desc (big -> small)
        usort($priceEntries, fn ($a, $b) => ((int) $b['applicable_duration']) <=> ((int) $a['applicable_duration']));

        $remainingDays = $days;
        $calculationDetails = [];
        $totalSubtotal = 0.0;
        $step = 0;

        while ($remainingDays > 0) {
            $step++;
            $picked = null;

            foreach ($priceEntries as $entry) {
                if ((int) $entry['applicable_duration'] <= $remainingDays) {
                    $picked = $entry;
                    break;
                }
            }
            if (! $picked) {
                // No duration fits (e.g. only 30-day exists but remaining is 15).
                // Fallback: use the smallest duration with ceiling.
                $smallest = $priceEntries[count($priceEntries) - 1];
                $dur = max(1, (int) $smallest['applicable_duration']);
                $packs = (int) ceil($remainingDays / $dur);

                $unitPrice = (float) ($smallest['unit_price'] ?? 0);
               
                $subtotal = $unitPrice * $packs;
                $totalSubtotal += $subtotal;

                $calculationDetails[] = [
                    'tier_index' => "fallback_ceiling_{$step}",
                    'unit_price' => (float) $smallest['unit_price'],
                    'applicable_duration' => $dur,
                    'applicable_count' => $packs,
                    'subtotal' => $subtotal,
                    'remaining_days_after' => 0,
                    'note' => 'Fallback ceiling pack (no duration <= remaining)',
                    'calculation_method' => "ceil({$remainingDays} ÷ {$dur}) = {$packs}",
                ];

                $remainingDays = 0;
                break;
            }

            $dur = (int) $picked['applicable_duration'];
            $unitPrice = (float) ($picked['unit_price'] ?? 0);

           
            $subtotal = $unitPrice;
            $totalSubtotal += $subtotal;
            $remainingDays -= $dur;

            $calculationDetails[] = [
                'tier_index' => "pack_{$step}",
                'unit_price' => (float) $picked['unit_price'],
                'applicable_duration' => $dur,
                'applicable_count' => 1,
                'subtotal' => $subtotal,
                'remaining_days_after' => $remainingDays,
                'note' => 'Greedy pack (daily+monthly combo)',
            ];
        }

        // Determine if the product has any price setting > 1
        $hasPriceGreaterThanOne = false;
        foreach ($tierEntries as $entry) {
            if ((float) ($entry['price'] ?? 0) >= 1) {
                $hasPriceGreaterThanOne = true;
                break;
            }
        }

        // Rounding: only floor the unit subtotal if the product price setting is >= 1.
        // If the product price is < 1 (e.g. 0.33), we keep decimals to accumulate.
        if ($hasPriceGreaterThanOne) {
            $totalSubtotal = floor($totalSubtotal);
        }

        // Apply quantity and calculate total base price
        $basePrice = $totalSubtotal * $quantity;

        // Rounding: Always floor the total base price.
        $basePrice = floor($basePrice);

        if (! $taxSettings) {
            $taxSettings = [
                'tax_percentage' => 10.0,
                'tax_type' => 'exclusive',
                'rounding_mode' => 'round',
                'rounding_unit' => 1,
            ];
        }

        $taxAmount = $this->calcTaxAmount($basePrice, $taxSettings);
        $totalWithTax = $basePrice + $taxAmount;

        return [
            'days' => $days,
            'pricing_type' => ProductPrice::TYPE_TIER,
            'store_group' => $storeGroup,
            'price_entries_used' => $priceEntries,
            'calculation_details' => $calculationDetails,
            'base_price_per_unit' => $totalSubtotal,
            'base_price' => (float) $basePrice,
            'tax_amount' => (float) $taxAmount,
            'total_with_tax' => (float) $totalWithTax,
            'remaining_uncalculated_days' => $remainingDays,
        ];
    }

    /**
     * Normalize price object to array
     */
    protected function normalizePriceObject($priceObj): array
    {
        if (is_object($priceObj) && method_exists($priceObj, 'toArray')) {
            return $priceObj->toArray();
        } elseif (is_array($priceObj)) {
            return $priceObj;
        } else {
            return (array) $priceObj;
        }
    }

    /**
     * Determine store group
     */
    protected function determineStoreGroup($stores): ?string
    {
        if (! $stores) {
            return null;
        }

        if ($stores instanceof Collection) {
            $firstStore = $stores->first()?->store ?? $stores->first();
            $storeGroup = $firstStore->group?->store_group_id
                ?? $firstStore->store_group_store_group_id
                ?? $firstStore->store_group_id
                ?? $firstStore->store_group
                ?? null;
        } elseif (is_object($stores)) {
            $storeGroup = $stores->group?->store_group_id
                ?? $stores->store_group_store_group_id
                ?? $stores->store_group_id
                ?? $stores->store_group
                ?? null;
        } elseif (is_array($stores) && ! empty($stores)) {
            // Check if it's a single store array or a collection of stores
            if (isset($stores['store_id']) || isset($stores['store_group_id'])) {
                $first = $stores;
            } else {
                $first = reset($stores);
            }

            $storeGroup = $first['group']['store_group_id']
                ?? $first['store_group_store_group_id']
                ?? $first['store_group_id']
                ?? $first['store_group']
                ?? null;
        } else {
            return null;
        }

        return $storeGroup !== null ? (string) $storeGroup : null;
    }

    /**
     * Check if entries contain 30-day entry
     */
    protected function hasThirtyDayEntry(array $entries): bool
    {
        foreach ($entries as $entry) {
            if ($entry['max_day'] >= 30) {
                return true;
            }
        }

        return false;
    }

    /**
     * Get empty rental fee result
     */
    protected function getEmptyRentalFeeResult($days = 0): array
    {
        return [
            'days' => $days,
            'pricing_type' => null,
            'price_entries' => [],
            'calculation_details' => [],
            'base_price' => 0.0,
            'tax_amount' => 0.0,
            'total_with_tax' => 0.0,
        ];
    }
}
