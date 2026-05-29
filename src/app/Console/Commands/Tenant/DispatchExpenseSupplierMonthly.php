<?php

namespace App\Console\Commands\Tenant;

use App\Console\Commands\System\AllTenant;
use App\Enums\TenantContextKey;
use App\Http\Facades\TenantContext;
use App\Http\Jobs\ExpenseSupplierMonthlyJob;
use App\Models\Base\Tenant;
use Illuminate\Support\Facades\DB;
use Throwable;

class DispatchExpenseSupplierMonthly extends AllTenant
{
    /**
     * Options:
     *  --dry       : Do not dispatch; just show what would dispatch
     */
    protected $signature =
        'tenants:dispatch-expense-supplier-monthly '.self::TENANT_OPTIONS.' {--dry : Do not dispatch jobs}';

    protected $description = '全テナント: 先月・今月・来月の注文を対象に ExpenseSupplierMonthlyJob をディスパッチします。（毎月 1/10/20 実行想定）';

    protected function handleTenant(Tenant $tenant): void
    {
        $conn = DB::getDefaultConnection(); // AllTenant already configured default

        log_message([
            'tenant' => $tenant->database,
            'cmd' => 'tenants:dispatch-expense-supplier-monthly',
        ]);

        $def = $this->getDefinition();
        $isDry = $def->hasOption('dry') ? (bool) $this->option('dry') : false;
        TenantContext::set(TenantContextKey::TENANT_NAME->value, $tenant->database);
        TenantContext::set(TenantContextKey::TENANT_ID->value, $tenant->id);
        try {
            if ($isDry) {
                $this->comment("[DRY RUN] would dispatch ExpenseSupplierMonthlyJob for tenant {$tenant->database}");
                log_message('Dry run: skip dispatch.', [
                    'tenant' => $tenant->database,
                ]);

                return;
            }

            // ✅ Dispatch ONE job per tenant (the job itself loops orders)
            ExpenseSupplierMonthlyJob::dispatch(
                $tenant->database, // tenant slug
                1, // userId (system/admin). adjust if needed
                (int) ($tenant->tenant_id ?? 0) ?: null,
                $tenant->database, // schema (adjust if you use different schema naming)
            );

            $this->info("Dispatched ExpenseSupplierMonthlyJob for tenant {$tenant->database}");
            log_message('Dispatched ExpenseSupplierMonthlyJob.', [
                'tenant' => $tenant->database,
            ]);
        } catch (Throwable $e) {
            log_message('DispatchExpenseSupplierMonthly failed.', [
                'tenant' => $tenant->database,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            $this->error("Failed for tenant {$tenant->database}: {$e->getMessage()}");
        }
    }
}
