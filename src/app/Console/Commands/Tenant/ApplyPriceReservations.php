<?php

namespace App\Console\Commands\Tenant;

use App\Console\Commands\System\AllTenant;
use App\Http\Services\Tenant\Back\Json\ProductService;
use App\Models\Base\Tenant;
use Exception;

class ApplyPriceReservations extends AllTenant
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'tenants:apply-price-reservations '.self::TENANT_OPTIONS;

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Apply pending price reservations for today across matching tenants';

    private ProductService $productService;

    public function __construct(ProductService $productService)
    {
        parent::__construct();
        $this->productService = $productService;
    }

    /**
     * Execute the console command for a single tenant.
     */
    protected function handleTenant(Tenant $tenant): void
    {
        $today = now()->format('Y-m-d');
        try {
            $count = $this->productService->applyPendingReservations($today);
            if ($count > 0) {
                $this->info("Processed {$count} pending reservations for tenant: {$tenant->database}");
            }
        } catch (Exception $e) {
            $this->error('Error applying reservations: '.$e->getMessage());
            throw $e;
        }
    }
}
