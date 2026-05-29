<?php

namespace App\Http\Services\Tenant\Back;

use App\Http\Traits\AccountingMonthHelper;
use App\Models\Tenant\Back\Order;
use App\Models\Tenant\Back\StoreMainCategoryPrice;
use Illuminate\Support\Facades\DB;

class StoreMainCategoryPriceService
{
    use AccountingMonthHelper;

    /**
     * Recalculate used_monthly_price for all stores and categories based on approved orders.
     *
     * Only non-rejected products (rejected = false) are summed via price * quantity.
     * The accounting month is derived from the order's final_approval_date
     * using the Dashboard cut-off day (締日).
     *
     * @param  string|null  $tenantDb  If null, uses current tenant connection.
     */
    /**
     * Incrementally update used_monthly_price for only the stores/categories
     * affected by a single order.
     *
     * This is much faster than recalculateUsedMonthlyPrices() for per-approve calls.
     * Strategy: find the (store_id, main_category_id) pairs touched by this order,
     * then re-sum ALL orders for only those pairs and write the result.
     *
     * @param  int  $orderId  The order that was just approved/rejected.
     * @param  string|null  $tenantDb  Tenant DB name (defaults to current tenant).
     */
    public function updateForOrder(int $orderId, ?string $tenantDb = null): void
    {
        $dbName = $tenantDb ?? current_tenant();
        $cutOffDay = $this->getDashboardCutOffDay($dbName);

        // --- 1. Load the triggering order to discover affected (store, category) pairs ---
        $triggerOrder = Order::active()
            ->where('order_id', $orderId)
            ->with([
                'order_has_stores',
            ])
            ->first();

        if (! $triggerOrder) {
            return;
        }

        $mainCatId = (int) ($triggerOrder->product_main_category_id ?? 0);
        if ($mainCatId <= 0) {
            return;
        }

        $affectedStoreIds = $triggerOrder->order_has_stores
            ->pluck('store_store_id')
            ->unique()
            ->values()
            ->all();

        if (empty($affectedStoreIds)) {
            return;
        }

        // --- 2. Re-sum ALL approved orders for the affected (store, category) pairs only ---
        $orders = Order::active()
            ->whereNotNull('final_approval_date')
            ->where('total_cost', '>', 0)
            ->where('product_main_category_id', $mainCatId)
            ->whereHas('order_has_stores', function ($q) use ($affectedStoreIds) {
                $q->where('store_delivery', false)
                    ->whereIn('store_store_id', $affectedStoreIds);
            })
            ->with([
                'order_has_stores' => fn ($q) => $q->whereIn('store_store_id', $affectedStoreIds),
                'products' => fn ($q) => $q->where('rejected', false),
            ])
            ->get();

        // [store_id][year_month] = total_cost
        $totals = [];

        foreach ($orders as $order) {
            $budgetStoreIds = $order->order_has_stores
                ->pluck('store_store_id')
                ->unique()
                ->values();

            if ($budgetStoreIds->isEmpty()) {
                continue;
            }

            foreach ($order->products as $ohp) {
                $sourceDate = ! empty($ohp->confirmed_delivery_date)
                    ? $ohp->confirmed_delivery_date
                    : $order->final_approval_date;
                $accountingMonth = $this->resolveAccountingMonth($sourceDate, $cutOffDay);

                $qty = (int) ($ohp->quantity ?? 0);
                $price = (float) ($ohp->price ?? 0);
                $productCost = $qty > 0 ? $qty * $price : $price;

                if ($productCost <= 0) {
                    continue;
                }

                $costPerStore = $productCost / (float) $budgetStoreIds->count();

                foreach ($budgetStoreIds as $storeId) {
                    if (! in_array($storeId, $affectedStoreIds, false)) {
                        continue; // only update affected stores
                    }
                    $totals[$storeId][$accountingMonth] =
                        ($totals[$storeId][$accountingMonth] ?? 0) + $costPerStore;
                }
            }
        }

        // --- 3. Write only the affected rows ---
        DB::transaction(function () use ($totals, $affectedStoreIds, $mainCatId) {
            // Zero out existing rows for these exact (store, category) pairs
            StoreMainCategoryPrice::where('product_main_category_id', $mainCatId)
                ->whereIn('store_store_id', $affectedStoreIds)
                ->update(['used_monthly_price' => 0]);

            foreach ($totals as $storeId => $months) {
                foreach ($months as $ym => $totalCost) {
                    StoreMainCategoryPrice::updateOrCreate(
                        [
                            'store_store_id' => $storeId,
                            'product_main_category_id' => $mainCatId,
                            'year_month' => $ym,
                        ],
                        [
                            'used_monthly_price' => (int) round($totalCost),
                        ]
                    );
                }
            }
        });
    }

    /**
     * Full recalculation of used_monthly_price for ALL stores and categories.
     * Use this for periodic jobs or admin resets — not on every approve action.
     *
     * @param  string|null  $tenantDb  If null, uses current tenant connection.
     */
    public function recalculateUsedMonthlyPrices(?string $tenantDb = null): void
    {
        $dbName = $tenantDb ?? current_tenant();
        $cutOffDay = $this->getDashboardCutOffDay($dbName);

        // Fetch all finally approved orders that still have cost.
        // Budget stores only (store_delivery = false).
        $orders = Order::active()
            ->whereNotNull('final_approval_date')
            ->where('total_cost', '>', 0)
            ->with([
                'order_has_stores' => function ($q) {
                    $q->where('store_delivery', false);
                },
                // Eager-load ONLY non-rejected products (price * qty is the budget hit)
                'products' => function ($q) {
                    $q->where('rejected', false);
                },
            ])
            ->get();

        // Data structure: [store_id][main_category_id][year_month] = total_cost
        $totals = [];

        foreach ($orders as $order) {
            $mainCatId = (int) ($order->product_main_category_id ?? 0);
            if ($mainCatId <= 0) {
                continue;
            }

            // Get unique budget store IDs
            $budgetStoreIds = $order->order_has_stores->pluck('store_store_id')->unique()->values();
            if ($budgetStoreIds->isEmpty()) {
                continue;
            }

            foreach ($order->products as $ohp) {
                // Use product's confirmed delivery date if available, otherwise fallback to order's final approval date
                $sourceDate = ! empty($ohp->confirmed_delivery_date) ? $ohp->confirmed_delivery_date : $order->final_approval_date;
                $accountingMonth = $this->resolveAccountingMonth($sourceDate, $cutOffDay);

                $qty = (int) ($ohp->quantity ?? 0);
                $price = (float) ($ohp->price ?? 0);
                $productCost = $qty > 0 ? $qty * $price : $price;

                if ($productCost <= 0) {
                    continue;
                }

                // Split product cost evenly across budget stores
                $costPerStore = $productCost / (float) $budgetStoreIds->count();

                foreach ($budgetStoreIds as $storeId) {
                    $totals[$storeId][$mainCatId][$accountingMonth] =
                        ($totals[$storeId][$mainCatId][$accountingMonth] ?? 0) + $costPerStore;
                }
            }
        }

        DB::transaction(function () use ($totals) {
            // Reset all used_monthly_price to 0 before applying current totals
            StoreMainCategoryPrice::query()->update(['used_monthly_price' => 0]);

            foreach ($totals as $storeId => $categories) {
                foreach ($categories as $mainCatId => $months) {
                    foreach ($months as $ym => $totalCost) {
                        StoreMainCategoryPrice::updateOrCreate(
                            [
                                'store_store_id' => $storeId,
                                'product_main_category_id' => $mainCatId,
                                'year_month' => $ym,
                            ],
                            [
                                'used_monthly_price' => (int) round($totalCost),
                            ]
                        );
                    }
                }
            }
        });
    }
}
