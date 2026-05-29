<?php

namespace App\Console\Commands\Tenant;

use App\Console\Commands\System\AllTenant;
use App\Http\Jobs\OrderToExpenseJob;
use App\Http\Services\Tenant\Back\StoreMainCategoryPriceService;
use App\Http\Traits\AccountingMonthHelper;
use App\Models\Base\Tenant;
use App\Models\Tenant\Back\ExpensesOrder;
use App\Models\Tenant\Back\Order;
use App\Models\Tenant\Back\OrderHasProduct;
use App\Models\Tenant\Back\WorkflowStep;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Manually process orders to expense conversion
 *
 * Converts orders to expenses when the main category has import_to_expense enabled and
 * at least one line is importable: 業者承認 (supplier_confirmed), not rejected / rejection-pending,
 * and has 確定納期. importExpense copies only those lines (same rules as OrderRepository::importExpense).
 * Workflow position is logged for support only — it does not block import.
 *
 * Usage:
 *   php artisan tenants:process-order-to-expense                  # Process all tenants
 *   php artisan tenants:process-order-to-expense --tenant=fuji    # Process specific tenant
 *   php artisan tenants:process-order-to-expense --order=123      # Process specific order (all tenants)
 *   php artisan tenants:process-order-to-expense --dry-run        # Preview without executing
 */
class ProcessOrderToExpenseCommand extends AllTenant
{
    use AccountingMonthHelper;

    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tenants:process-order-to-expense '.
        self::TENANT_OPTIONS.
        ' {--order= : Specific order ID to process}'.
        ' {--user=1 : User ID to associate with the expense creation (default: 1)}'.
        ' {--update-prices : Also update store main category prices (usually not needed)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Process orders to expense when import_to_expense is on and lines are supplier-confirmed with 確定納期 (partial import supported)';

    /**
     * Execute for each tenant.
     */
    protected function handleTenant(Tenant $tenant): void
    {
        $this->info("🔄 Processing: {$tenant->database}");

        // Set PostgreSQL search path for tenant schema
        DB::connection('tenant')->statement("SET search_path TO {$tenant->database}, public");

        $orderId = $this->option('order');
        $userId = (int) $this->option('user');
        $updatePrices = $this->option('update-prices');

        try {
            $query = Order::with(['mainCategory', 'products', 'latestActiveStatus'])
                ->whereHas('mainCategory', function ($q) {
                    $q->where('import_to_expense', true);
                });

            if ($orderId) {
                $query->where('order_id', $orderId);
            }

            $orders = $query->get();

            if ($orders->isEmpty()) {
                $this->warn('No orders found with import_to_expense enabled');

                return;
            }

            $this->info("Found {$orders->count()} order(s) with import_to_expense flag enabled");
            if ($this->option('dry-run')) {
                $this->info('Mode: dry-run (no commits / limited side effects per AllTenant)');
            }
            $this->info("Options: user_id={$userId}".($updatePrices ? ', update-prices=yes' : ', update-prices=no'));

            $processed = 0;
            $skipped = 0;

            foreach ($orders as $order) {
                $result = $this->processOrder($order, $userId, $updatePrices, $tenant->database);

                if ($result) {
                    $processed++;
                } else {
                    $skipped++;
                }
            }

            $this->newLine();
            $this->info("✅ Summary for {$tenant->database}:");
            $this->info("  - Processed: {$processed}");
            $this->info("  - Skipped: {$skipped}");
            $this->newLine();

        } catch (\Throwable $e) {
            $this->error("❌ Error in {$tenant->database}: ".$e->getMessage());
            throw $e; // Let AllTenant handle error continuation logic
        } finally {
            // Disconnect to prevent connection buildup
            DB::connection('tenant')->disconnect();
        }
    }

    /**
     * Process a single order
     */
    private function processOrder(Order $order, int $userId, bool $updatePrices, string $tenantDb): bool
    {
        $orderId = $order->order_id;

        $this->info("📦 Order #{$orderId} - {$order->order_no}");
        $this->info("   Main Category: {$order->mainCategory->name} ({$order->mainCategory->code})");
        $pmcWorkflowId = (int) ($order->mainCategory->workflow_id ?? 0);
        $this->info('   Order: product_main_category_id='.(int) ($order->product_main_category_id ?? 0)
            .', main_category_workflow_id='.$pmcWorkflowId
            .', order_date='.($this->formatScalarForLog($order->order_date ?? null)));

        // Check 1: Main category exists and has import_to_expense enabled
        if (! $order->mainCategory || ! $order->mainCategory->import_to_expense) {
            $this->warn('   ⏭️  SKIP: import_to_expense is disabled');
            $this->newLine();

            return false;
        }

        // Check 2: Lines that importExpense can copy (業者承認 + not rejected + 確定納期)
        $products = OrderHasProduct::where('order_order_id', $orderId)->get();
        $total = $products->count();

        if ($total === 0) {
            $this->warn('   ⏭️  SKIP: No products in order');
            $this->newLine();

            return false;
        }

        $eligibleProducts = $products->filter(function (OrderHasProduct $p) {
            if ($this->isOrderLineExcludedFromExpense($p)) {
                return false;
            }

            return ! empty($p->confirmed_delivery_date);
        });

        if ($eligibleProducts->isEmpty()) {
            $this->warn('   ⏭️  SKIP: No importable lines (need 業者承認, not rejected / rejection-pending, and 確定納期)');
            $this->newLine();

            return false;
        }

        // Workflow: informational only (does not gate import)
        $workflowId = $order->mainCategory->workflow_id ?? null;
        if ($workflowId) {
            $steps = WorkflowStep::where('workflow_id', $workflowId)->orderBy('position')->get();
            if ($steps->isNotEmpty()) {
                $this->info("   Workflow (informational): id={$workflowId}, step_count={$steps->count()}");
                $latestStatus = $order->latestActiveStatus;
                $currentStatusId = $latestStatus->status_status_id ?? null;
                if ($currentStatusId) {
                    $currentStep = null;
                    foreach ($steps as $step) {
                        $stepStatusIds = array_filter([
                            $step->order_status_blank_id ?? null,
                            $step->order_status_any_approved_id ?? null,
                            $step->order_status_all_approved_id ?? null,
                            $step->order_status_all_rejected_id ?? null,
                        ]);
                        if (in_array($currentStatusId, $stepStatusIds)) {
                            $currentStep = $step;
                            break;
                        }
                    }
                    if ($currentStep) {
                        $nextStep = $steps->where('position', '>', $currentStep->position)->first();
                        $isLastStep = empty($nextStep);
                        $this->info('   Workflow step: position '.(int) $currentStep->position.($isLastStep ? ' (LAST STEP)' : ''));
                        $this->info('   Latest order status: status_status_id='.(int) $currentStatusId);
                    } else {
                        $this->info('   Latest order status: status_status_id='.(int) $currentStatusId.' (step not resolved — import still allowed if lines qualify)');
                    }
                }
            }
        }

        $eligibleTotal = $eligibleProducts->count();
        $this->info("   Importable lines: {$eligibleTotal} of {$total} (業者承認 + 確定納期; partial import OK)");

        $excludedProducts = $products->filter(
            fn (OrderHasProduct $p) => ! $eligibleProducts->contains('product_order_id', $p->product_order_id),
        );
        if ($excludedProducts->isNotEmpty()) {
            $this->info("   Excluded / not yet importable: {$excludedProducts->count()}");
            foreach ($excludedProducts->sortBy('product_order_id') as $xp) {
                $reasons = $this->isOrderLineExcludedFromExpense($xp)
                    ? $this->exclusionReasonsForLog($xp)
                    : (empty($xp->confirmed_delivery_date) ? 'no confirmed_delivery_date' : 'unknown');
                $this->info('     product_order_id='.$xp->product_order_id
                    .' product_id='.$xp->product_product_id
                    .' reasons='.$reasons);
            }
        }

        $this->info('   Importable line detail (product_order_id | product_id | category | parent_cat | delivery | qty | unit_price | line_total):');
        foreach ($eligibleProducts->sortBy('product_order_id') as $bp) {
            $lineTotal = (float) ($bp->quantity ?? 0) * (float) ($bp->price ?? 0);
            $this->info(sprintf(
                '     po=%s pid=%s cat=%s parent=%s delivery=%s qty=%s price=%s line_total=%s',
                $bp->product_order_id,
                $bp->product_product_id,
                $this->truncateForLog((string) ($bp->category_name ?? ''), 40),
                $this->truncateForLog((string) ($bp->parent_category_name ?? ''), 40),
                $this->formatScalarForLog($bp->confirmed_delivery_date),
                $this->formatScalarForLog($bp->quantity),
                $this->formatScalarForLog($bp->price),
                $this->formatScalarForLog($lineTotal),
            ));
        }

        $this->info('   ✅ Importable lines found — dispatching import (OrderRepository::importExpense applies splits/fees)');

        // Billable lines (hasMany) can each carry a different confirmed_delivery_date — compute month per date.
        $confirmedDates = $eligibleProducts
            ->pluck('confirmed_delivery_date')
            ->filter(fn ($d) => ! empty($d))
            ->map(fn ($d) => Carbon::parse($d)->toDateString())
            ->unique()
            ->values();

        if ($confirmedDates->isEmpty()) {
            $this->warn('   ⏭️  SKIP: No confirmed_delivery_date found on confirmed products');
            $this->newLine();

            return false;
        }

        $cutOffDay = $this->getDashboardCutOffDay($tenantDb);
        $sortedDates = $confirmedDates->sort()->values();

        $this->info("   Confirmed delivery date → accounting month (cutoff day {$cutOffDay}):");
        foreach ($sortedDates as $dateStr) {
            $month = $this->resolveAccountingMonth($dateStr, $cutOffDay);
            $this->info("     {$dateStr} → {$month}");
        }

        // Earliest date: single-line summary for this command only; importExpense uses per-line dates/groups.
        $accountingDate = (string) $sortedDates->first();
        $accountingMonth = $this->resolveAccountingMonth($accountingDate, $cutOffDay);
        $this->info("   Summary (earliest delivery among billable lines): {$accountingDate} → {$accountingMonth}");

        if ($sortedDates->count() > 1) {
            $this->info('   Note: Expense rows are built per line/split in OrderRepository::importExpense (not from this summary alone).');
        }

        // Note: --dry-run is handled by AllTenant base class
        // If dry-run mode, AllTenant will not commit the transaction
        try {
            if ($updatePrices) {
                $this->info('   📊 Updating store main category prices...');
                app(StoreMainCategoryPriceService::class)
                    ->updateForOrder((int) $orderId, $tenantDb);
            }

            $this->info("   Dispatch: OrderToExpenseJob::dispatchSync(tenant={$tenantDb}, order_id={$orderId}, user_id={$userId})");

            // Dispatch the job synchronously (execute immediately instead of queuing)
            OrderToExpenseJob::dispatchSync($tenantDb, $orderId, $userId);

            $this->info('   🚀 Executed OrderToExpenseJob');

            // importExpense uses log_message() → `tenant` channel, not stdout; mirror key fields here
            $orderNo = (string) ($order->order_no ?? '');
            if ($orderNo !== '') {
                $expenses = ExpensesOrder::query()
                    ->where(function ($q) use ($orderNo) {
                        $q->where('expense_no', $orderNo)
                            ->orWhere('expense_no', 'like', $orderNo.'##SPLIT##%');
                    })
                    ->orderBy('expense_id')
                    ->get([
                        'expense_id',
                        'expense_no',
                        'title',
                        'expense_date',
                        'product_main_category_id',
                        'posting_cost',
                        'printing_cost',
                        'delivery_cost',
                        'total_product_cost',
                        'total_tax',
                        'total_cost',
                    ]);

                if ($expenses->isEmpty()) {
                    $this->warn('   ⚠️  No expense rows matched this order_no after import (file log: channel `tenant` in storage/logs).');
                } else {
                    $this->info("   Expense record(s) linked to order_no «{$orderNo}»: {$expenses->count()}");
                    foreach ($expenses as $ex) {
                        $this->info('     expense_id='.$ex->expense_id
                            .' expense_no='.$this->truncateForLog((string) $ex->expense_no, 90));
                        $this->info('       title='.$this->truncateForLog((string) ($ex->title ?? ''), 120));
                        $this->info('       expense_date='.$this->formatScalarForLog($ex->expense_date)
                            .' product_main_category_id='.(int) ($ex->product_main_category_id ?? 0));
                        $this->info('       posting='.($ex->posting_cost ?? 'null')
                            .' printing='.($ex->printing_cost ?? 'null')
                            .' delivery='.($ex->delivery_cost ?? 'null')
                            .' product_cost='.($ex->total_product_cost ?? 'null')
                            .' tax='.($ex->total_tax ?? 'null')
                            .' total_cost='.($ex->total_cost ?? 'null'));
                    }
                }
            } else {
                $this->warn('   ⚠️  order_no is empty; skipped post-import expense listing.');
            }
        } catch (\Throwable $e) {
            $this->error('   ❌ Failed: '.$e->getMessage());

            return false;
        }

        $this->newLine();

        return true;
    }

    /**
     * Lines rejected, pending rejection confirm, or not supplier-confirmed are not posted to the expense table.
     */
    private function isOrderLineExcludedFromExpense(OrderHasProduct $line): bool
    {
        if ($line->rejected) {
            return true;
        }

        if ($line->rejected_confirm) {
            return true;
        }

        if (! $line->supplier_confirmed) {
            return true;
        }

        return false;
    }

    private function exclusionReasonsForLog(OrderHasProduct $line): string
    {
        $r = [];
        if ($line->rejected) {
            $r[] = 'rejected';
        }
        if ($line->rejected_confirm) {
            $r[] = 'rejected_confirm';
        }
        if (! $line->supplier_confirmed) {
            $r[] = 'supplier_confirmed=false';
        }

        return $r === [] ? '(unknown)' : implode(', ', $r);
    }

    private function truncateForLog(string $value, int $maxLen = 80): string
    {
        $value = str_replace(["\r", "\n"], ' ', $value);

        return mb_strlen($value) > $maxLen ? mb_substr($value, 0, $maxLen).'…' : $value;
    }

    private function formatScalarForLog(mixed $value): string
    {
        if ($value === null) {
            return 'null';
        }
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        return (string) $value;
    }
}
