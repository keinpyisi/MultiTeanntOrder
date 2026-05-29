<?php

namespace Database\Seeders\Tenant;

use App\Http\Traits\DBTraits;
use App\Models\Base\Tenant;
use App\Models\Tenant\Back\Category;
use App\Models\Tenant\Back\ExpenseHasProduct;
use App\Models\Tenant\Back\ExpenseHasStore;
use App\Models\Tenant\Back\ExpensesOrder;
use App\Models\Tenant\Back\ExpensesOrderCategory;
use App\Models\Tenant\Back\Store;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ExpenseMonthlyDummySeeder extends Seeder
{
    use DBTraits;

    public static array $cliOptions = [];

    public static ?string $targetTenantName = null;

    public function run(): void
    {
        $opts = self::$cliOptions;

        $today = Carbon::now('Asia/Tokyo');

        $seedMonth = $opts['month'] ?? '2026-01';
        $months = (int) ($opts['months'] ?? 6);
        $ordersPerMonth = (int) ($opts['orders'] ?? 40);
        $dryRun = (bool) ($opts['dryRun'] ?? false);
        $force = (bool) ($opts['force'] ?? false);

        if (! empty($opts['tenant'])) {
            self::$targetTenantName = $opts['tenant'];
        }

        $seedBatchKey = "expense-dummy:{$seedMonth}:{$months}:{$ordersPerMonth}";

        $this->command?->info('ExpenseMonthlyDummySeeder starting');
        $this->command?->line("  today: {$today->toDateString()} JST");
        $this->command?->line("  seedBatchKey: {$seedBatchKey}");
        $this->command?->line('  mode: '.($dryRun ? 'DRY-RUN' : 'WRITE'));

        try {
            $this->changeDB('common');

            $tenants = Tenant::query()
                ->when(self::$targetTenantName, fn ($q) => $q->where('client_name', self::$targetTenantName))
                ->get();

            if ($tenants->isEmpty()) {
                $this->command?->warn('No tenants found.');

                return;
            }

            $bar = $this->command?->getOutput()?->createProgressBar($tenants->count());
            $bar?->start();

            foreach ($tenants as $tenant) {
                $bar?->setMessage($tenant->client_name);

                $this->seedTenant(
                    tenant: $tenant,
                    seedMonth: $seedMonth,
                    months: $months,
                    ordersPerMonth: $ordersPerMonth,
                    seedBatchKey: $seedBatchKey,
                    dryRun: $dryRun,
                    force: $force,
                );

                $bar?->advance();
            }

            $bar?->finish();
            $this->command?->newLine(2);
            $this->command?->info('Seeding finished.');
        } catch (Exception $ex) {
            $this->command?->error($ex->getMessage());
            logger()->error($ex);
        } finally {
            $this->changeDB('common');
        }
    }

    private function seedTenant(
        Tenant $tenant,
        string $seedMonth,
        int $months,
        int $ordersPerMonth,
        string $seedBatchKey,
        bool $dryRun,
        bool $force,
    ): void {
        $this->changeDB($tenant->database);

        $categories = Category::active()
            ->whereIn('category_name', ['B8POP', 'B9TPOP', '買物カゴ・カート', '陳列備品'])
            ->pluck('category_id')
            ->all();

        if (empty($categories)) {
            $this->command?->warn("{$tenant->client_name}: no categories, skipped");

            return;
        }
        if (count($categories) < 1) {
            throw new \RuntimeException("{$tenant->client_name}: expected categories not found");
        }

        $stores = Store::active()->pluck('store_id')->all();
        if (empty($stores)) {
            $this->command?->warn("{$tenant->client_name}: no stores, skipped");

            return;
        }

        if (! $dryRun) {
            DB::beginTransaction();
        }

        try {
            $anchor = Carbon::createFromFormat('Y-m', $seedMonth, 'Asia/Tokyo')->startOfMonth();

            for ($m = 0; $m < $months; $m++) {
                $month = $anchor->copy()->subMonths($m);

                for ($i = 0; $i < $ordersPerMonth; $i++) {
                    $date = $month->copy()->day(rand(1, 28));

                    $expense = $dryRun
                      ? null
                      : ExpensesOrder::create([
                          'expense_date' => $date->format('Y-m-d'),
                          'total_cost' => 0,
                          'del_flag' => ExpensesOrder::STATUS_ACTIVE,
                          // 'seed_batch_key' => $seedBatchKey,
                      ]);

                    // ✅ REQUIRED: link expense to a store
                    if (! $dryRun) {
                        ExpenseHasStore::create([
                            'expense_expense_id' => $expense->expense_id,
                            'store_store_id' => $stores[array_rand($stores)],
                        ]);
                        ExpensesOrderCategory::create([
                            'expense_expense_id' => $expense->expense_id,
                            'category_id' => $categories[array_rand($categories)],
                            'del_flag' => false,
                        ]);
                    }

                    $lines = rand(1, 3);
                    $total = 0;

                    for ($l = 0; $l < $lines; $l++) {
                        $qty = rand(1, 5);
                        $price = rand(1000, 8000);
                        $line = $qty * $price;
                        $total += $line;

                        if (! $dryRun) {
                            ExpenseHasProduct::create([
                                'expense_expense_id' => $expense->expense_id,
                                'product_name' => 'Dummy Expense Item',
                                'quantity' => $qty,
                                'price' => $price,
                                'category_1' => $categories[array_rand($categories)],
                            ]);
                        }
                    }

                    if (! $dryRun) {
                        $expense->update(['total_cost' => $total]);
                    }
                }
            }

            if (! $dryRun) {
                DB::commit();
            }

            $this->command?->line("✓ {$tenant->client_name} seeded");
        } catch (Exception $ex) {
            if (! $dryRun) {
                DB::rollBack();
            }
            throw $ex;
        }
    }
}
