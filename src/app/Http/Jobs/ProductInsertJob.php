<?php

namespace App\Http\Jobs;

use App\Http\Jobs\System\TenantJob;
use App\Http\Services\Tenant\Back\Json\ProductService;
use Exception;
use Illuminate\Support\Facades\Log;

/**
 * SupplierInsertJob processes supplier and product assignments in a tenant context.
 *
 * @example
 * $jobs[] = new SupplierInsertJob(1, [['supplier_name' => 'ABC', 'product_cd' => 'XYZ']]);
 * $batch = $this->job_dispatch($jobs, 'Insert Supplier Batch');
 */
class ProductInsertJob extends TenantJob
{
    /**
     * @var int User ID executing the batch
     */
    protected int $userId;

    /**
     * @var array Data payload (supplier + product info)
     */
    protected array $data;

    protected string $path;

    /**
     * Create a new job instance.
     *
     * @param  int  $userId  ID of the user initiating the job
     * @param  array  $data  Data payload (array of suppliers/products)
     */
    public function __construct($userId, $data, $path)
    {
        // バッチジョブの使い方
        // $jobs[] = new SimpleTestJob(1, ['DATA' => 'ARRAY']);
        // $batch = $this->job_dispatch($jobs, 'User Data Processing Batch');
        // Log::info($batch->id);

        // Always call parent constructor first to set up tenant context
        parent::__construct();

        $this->userId = $userId;
        $this->data = $data;
        $this->path = $path;
    }

    /**
     * {@inheritdoc}
     *
     * Processes supplier creation and updates product-supplier mapping.
     *
     * @return void
     *
     * @throws Exception
     */
    public function execute()
    {
        try {
            // Check if tenant is available
            if (! app()->has('tenant')) {
                Log::error('Tenant not available in job execution');
                log_message('Tenant not available in job execution');

                return;
            }

            // Access tenant context
            $tenant = app('tenant');
            // log_message("Tenant Init : {$tenant}");
            //   log_message("Tenant Data :",$this->data);
            $productService = app(ProductService::class);
            $success_count = $productService->importProduct($this->data, $this->path, $tenant->domain);
            log_message("Product Inserted {$success_count}");
        } catch (Exception $e) {
            log_message('Error in ProductInsertJob', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }
}
