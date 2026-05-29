<?php

namespace App\Console\Commands\Tenant;

use App\Console\Commands\System\AllTenant;
use App\Models\Base\Tenant;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Throwable;

class ResetOrderData extends AllTenant
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tenants:order:reset'.
        self::TENANT_OPTIONS.
        ' {--no-restart : Do NOT reset identity/auto-increment (pg only)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Reset all Order, Cart, Expense, Announcement, and Dynamic Form data for tenants';

    /**
     * Tables to truncate.
     *
     * @var array
     */
    protected $tables = [
        'batch_log',
        'cart',
        'cart_tenant_define',
        'announcements',
        'dynamic_form_data',
        'dynamic_form_has_approve',
        'dynamic_form_main',
        'dynamic_form_main_status',
        'expense',
        'expense_has_category',
        'expense_has_invoice',
        'expense_has_posting_area',
        'expense_has_product',
        'expense_has_product_customized_defined',
        'expense_has_product_defined',
        'expense_has_product_has_dept',
        'expense_has_status',
        'expense_has_store',
        'expense_supplier',
        'expense_tenant_define',
        'order',
        'order_approve_histories',
        'order_has_approve',
        'order_has_invoice',
        'order_has_posting_area',
        'order_has_product',
        'order_has_product_customized_defined',
        'order_has_product_defined',
        'order_has_status',
        'order_has_store',
        'order_log',
        'order_tenant_define',
        'tenant_notifications',
        'tenant_notification_reads',
        'recent_activities',
        'tenant_login_histories',
        'user_announcements',
    ];

    /**
     * Resolve tenants from the input options.
     * Supports matching by ID, Domain, or Database (Schema) name.
     */
    protected function resolveTenants()
    {
        $tenantOpt = $this->option('tenant');
        $only = $this->normalizeListOption('only');
        $except = $this->normalizeListOption('except');

        $explicit = $tenantOpt ? $this->splitCsv($tenantOpt) : [];

        $query = Tenant::query()->select(['id', 'domain', 'database']);

        if ($explicit) {
            $query->where(function ($q) use ($explicit) {
                $q->whereIn('database', $explicit)
                    ->orWhereIn('domain', $explicit)
                    ->orWhereIn('id', $explicit);
            });
        }

        if ($only) {
            $query->whereIn('database', $only);
        }

        if ($except) {
            $query->whereNotIn('database', $except);
        }

        return $query->orderBy('database')->get();
    }

    /**
     * Execute the console command for a single tenant.
     */
    protected function handleTenant(Tenant $tenant): void
    {
        $conn = DB::getDefaultConnection();
        $noRestart = (bool) $this->option('no-restart');
        $isDry = (bool) $this->option('dry-run');

        $this->info("[Schema: {$tenant->database}] Resetting order data for tenant: {$tenant->domain} (ID: {$tenant->id})...");

        try {
            $driver = DB::connection($conn)->getDriverName();
            $schema = $this->getDefaultSchema($conn, $driver);

            if ($isDry) {
                $this->comment('[DRY-RUN] Would TRUNCATE: '.implode(', ', $this->tables));

                return;
            }

            $this->warn("[{$tenant->database}] TRUNCATING Tables...");

            $this->truncateTables($conn, $driver, $schema, $this->tables, $noRestart);

            $this->info("[{$tenant->database}] Done.");
        } catch (Throwable $e) {
            $this->error("[{$tenant->database}] ERROR: ".$e->getMessage());
        }
    }

    /**
     * Get default schema.
     */
    private function getDefaultSchema(string $conn, string $driver): string
    {
        if ($driver === 'pgsql') {
            return (string) (DB::connection($conn)->selectOne('select current_schema() as s')->s ?? 'public');
        }

        return 'public';
    }

    /**
     * Truncate the specified tables.
     */
    private function truncateTables(string $conn, string $driver, string $schema, array $tables, bool $noRestart): void
    {
        if ($driver === 'pgsql') {
            $quoted = array_map(function ($t) use ($schema) {
                $qs = '"'.str_replace('"', '""', $schema).'"';
                $qt = '"'.str_replace('"', '""', $t).'"';

                return "{$qs}.{$qt}";
            }, $tables);

            $restart = $noRestart ? '' : ' RESTART IDENTITY';
            $sql = 'TRUNCATE TABLE '.implode(', ', $quoted).$restart.' CASCADE';

            DB::connection($conn)->statement($sql);

            return;
        }

        if ($driver === 'mysql') {
            DB::connection($conn)->statement('SET FOREIGN_KEY_CHECKS=0');
            try {
                foreach ($tables as $t) {
                    DB::connection($conn)->table($t)->truncate();
                }
            } finally {
                DB::connection($conn)->statement('SET FOREIGN_KEY_CHECKS=1');
            }

            return;
        }

        if ($driver === 'sqlite') {
            DB::connection($conn)->statement('PRAGMA foreign_keys = OFF');
            try {
                foreach ($tables as $t) {
                    DB::connection($conn)->table($t)->delete();
                }
            } finally {
                DB::connection($conn)->statement('PRAGMA foreign_keys = ON');
            }

            return;
        }

        throw new \RuntimeException("Unsupported driver: {$driver}");
    }

    /**
     * Actions to perform after all tenants have been processed.
     *
     * @param  Collection  $tenants
     */
    protected function afterAll($tenants): void
    {
        $this->newLine();
        $this->info('Triggering cache pruning...');

        $options = [];
        if ($this->option('dry-run')) {
            $options['--dry-run'] = true;
        }

        // If a single tenant was specified in the original command, pass it along.
        $tenantOpt = $this->option('tenant');
        if ($tenantOpt && ! str_contains($tenantOpt, ',')) {
            $options['--tenant'] = $tenantOpt;
        }

        try {
            Artisan::call('tenants:prune-caches', $options, $this->output);
        } catch (Throwable $e) {
            $this->error('Failed to trigger cache pruning: '.$e->getMessage());
        }
    }
}
