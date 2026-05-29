<?php

namespace App\Console\Commands\Tenant;

use App\Console\Commands\System\AllTenant;
use App\Enums\DISK;
use App\Http\Traits\AccountingMonthHelper;
use App\Models\Base\Tenant;
use App\Models\Tenant\Back\Store;
use App\Models\Tenant\Back\StoreMainCategoryPrice;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ResetAllShopBudgets extends AllTenant
{
    /**
     * Build full signature at definition time.
     *
     * Options:
     *  --dry       : Do not update; just show what would change
     *  --preview   : Print BEFORE/AFTER tables to console (may be large)
     */
    protected $signature =
        'tenants:reset-shop-budgets '.self::TENANT_OPTIONS.' {--preview : Show BEFORE/AFTER tables}';

    protected $description = '全テナントの有効な店舗について、ダッシュボードの締め日に合わせて使用済み月額料金をリセットします。';

    protected function handleTenant(Tenant $tenant): void
    {
        $conn = DB::getDefaultConnection(); // AllTenant already configured default

        // Per-tenant contextual logging
        log_message([
            'tenant' => $tenant->database,
            'cmd' => 'tenants:reset-shop-budgets',
        ]);
        $def = $this->getDefinition();
        $isDry = $def->hasOption('dry') ? (bool) $this->option('dry') : false;
        $preview = $def->hasOption('preview') ? (bool) $this->option('preview') : false;

        $cutOffDay = $this->getDashboardCutOffDay($tenant->database);
        $todayDay = (int) now()->format('d');
        if ($todayDay !== $cutOffDay) {
            $this->info("Skipping {$tenant->database}: today (day {$todayDay}) is not ダッシュボードの締め日 (day {$cutOffDay}).");
            log_message('Skipped: today != dashboard_cut_off_day', ['today' => $todayDay, 'cut_off' => $cutOffDay]);

            return;
        }

        try {
            // BEFORE snapshot: store_main_category_prices (used vs price) and store.this_month_used_amount
            $before = StoreMainCategoryPrice::on($conn)
                ->join('store', 'store_main_category_prices.store_store_id', '=', 'store.store_id')
                ->where('store.del_flag', Store::STATUS_ACTIVE)
                ->select(['store_main_category_prices.id', 'store_main_category_prices.store_store_id', 'store_main_category_prices.product_main_category_id', 'store_main_category_prices.price', 'store_main_category_prices.used_monthly_price'])
                ->get();

            $storeCount = Store::on($conn)->where('del_flag', Store::STATUS_ACTIVE)->count();
            if ($storeCount === 0) {
                $this->warn("No active stores found for {$tenant->database}");
                log_message('No active stores found.');

                return;
            }

            log_message('Reset budgets — BEFORE snapshot', [
                'price_rows' => $before->count(),
            ]);

            if ($preview && $before->isNotEmpty()) {
                $this->info("BEFORE — {$tenant->database}");
                $this->table(
                    ['Price ID', 'Store ID', 'Main Cat ID', 'Budget (price)', 'Used'],
                    $before->map(fn ($s) => [$s->id, $s->store_store_id, $s->product_main_category_id, (string) $s->price, (string) $s->used_monthly_price])->toArray(),
                );
            }

            if ($isDry) {
                $this->comment('[DRY RUN] Skipping updates.');
                log_message('Dry run: no updates applied.');

                return;
            }

            // Transaction: reset used_monthly_price = price on store_main_category_prices; reset store.this_month_used_amount
            DB::connection($conn)->transaction(function () use ($conn) {
                $affectedPrices = StoreMainCategoryPrice::on($conn)
                    ->join('store', 'store_main_category_prices.store_store_id', '=', 'store.store_id')
                    ->where('store.del_flag', Store::STATUS_ACTIVE)
                    ->where('year_month', AccountingMonthHelper::resolveAccountingMonth(now(), $this->getDashboardCutOffDay($tenant->database)))
                    ->update([
                        'used_monthly_price' => DB::raw('price'),
                        'updated_at' => now(),
                    ]);

                $affectedStores = Store::on($conn)
                    ->where('del_flag', Store::STATUS_ACTIVE)
                    ->update([
                        'this_month_used_amount' => 0,
                        'updated_at' => now(),
                    ]);

                log_message('Reset budgets applied.', ['price_rows' => $affectedPrices, 'stores' => $affectedStores]);
                $this->info("Updated store_main_category_prices: {$affectedPrices}, stores (this_month_used_amount): {$affectedStores}");
            });

            if ($preview) {
                $after = StoreMainCategoryPrice::on($conn)
                    ->join('store', 'store_main_category_prices.store_store_id', '=', 'store.store_id')
                    ->where('store.del_flag', Store::STATUS_ACTIVE)
                    ->select(['store_main_category_prices.id', 'store_main_category_prices.store_store_id', 'store_main_category_prices.product_main_category_id', 'store_main_category_prices.price', 'store_main_category_prices.used_monthly_price'])
                    ->get();

                $this->info("AFTER — {$tenant->database}");
                $this->table(
                    ['Price ID', 'Store ID', 'Main Cat ID', 'Budget (price)', 'Used'],
                    $after->map(fn ($s) => [$s->id, $s->store_store_id, $s->product_main_category_id, (string) $s->price, (string) $s->used_monthly_price])->toArray(),
                );
            }
        } catch (Throwable $e) {
            // Explicitly log and keep going to next tenant
            log_message('Reset budgets failed.', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            $this->error("Failed for tenant {$tenant->database}: {$e->getMessage()}");
        }
    }

    /**
     * Get ダッシュボードの締め日 (dashboard cut-off day) from tenant settings.json (1–28).
     * Default 20 if not set.
     */
    private function getDashboardCutOffDay(string $tenantDatabase): int
    {
        $path = $tenantDatabase.'/settings/settings.json';
        try {
            if (! Storage::disk(DISK::SETTING->value)->exists($path)) {
                return 20;
            }
            $json = Storage::disk(DISK::SETTING->value)->get($path);
            $settings = json_decode($json, true);
            $day = isset($settings['dashboard_cut_off_day']) ? (int) $settings['dashboard_cut_off_day'] : 20;

            return $day >= 1 && $day <= 28 ? $day : 20;
        } catch (Throwable $e) {
            return 20;
        }
    }
}
