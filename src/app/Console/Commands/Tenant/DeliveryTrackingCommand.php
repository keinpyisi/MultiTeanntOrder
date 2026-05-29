<?php

namespace App\Console\Commands\Tenant;

use App\Http\Jobs\DeliveryTrackingJob;
use App\Models\Base\Tenant;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class DeliveryTrackingCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tenant:delivery-tracking {--tenant= : Specific tenant slug to run for}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Dispatch delivery tracking jobs for all tenants';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        // Skip in testing unless forced?
        // Logic says: "Skip database switching for SQLite (used in testing)"
        // But here we are dispatching jobs. The job itself handles tenant switching.

        $this->info('Starting Delivery Tracking Dispatch...');

        $targetTenant = $this->option('tenant');

        if ($targetTenant) {
            $tenants = Tenant::where('database', $targetTenant)->orWhere('domain', $targetTenant)->activeWith()->get();
        } else {
            $tenants = Tenant::activeWith()->get();
        }

        if ($tenants->isEmpty()) {
            $this->warn('No active tenants found.');

            return;
        }

        $count = 0;
        foreach ($tenants as $tenant) {
            $this->comment("Dispatching for tenant: {$tenant->client_name} ({$tenant->database})");

            try {
                // TenantBaseJob constructor:
                // __construct(string $tenant, ?int $tenantId = null, ?string $schema = null)
                // We pass $tenant->database as the slug/schema identifier.

                DeliveryTrackingJob::dispatch($tenant->database, $tenant->id, $tenant->database);

                $count++;
            } catch (\Exception $e) {
                $this->error("Failed to dispatch for {$tenant->database}: ".$e->getMessage());
                Log::error("DeliveryTrackingCommand Failed for {$tenant->database}", ['error' => $e->getMessage()]);
            }
        }

        $this->info("Dispatched jobs for {$count} tenants.");
    }
}
