<?php

namespace App\Http\Jobs;

use App\Http\Jobs\System\TenantJob;
use App\Http\Services\Tenant\Back\Json\SupplierService;
use App\Models\Tenant\Back\Product;
use Exception;
use Illuminate\Support\Facades\Log;

/**
 * SupplierInsertJob processes supplier and product assignments in a tenant context.
 *
 * @example
 * $jobs[] = new SupplierInsertJob(1, [['supplier_name' => 'ABC', 'product_cd' => 'XYZ']]);
 * $batch = $this->job_dispatch($jobs, 'Insert Supplier Batch');
 */
class SupplierInsertJob extends TenantJob
{
    /**
     * @var int User ID executing the batch
     */
    protected int $userId;

    /**
     * @var array Data payload (supplier + product info)
     */
    protected array $data;

    /**
     * Create a new job instance.
     *
     * @param  int  $userId  ID of the user initiating the job
     * @param  array  $data  Data payload (array of suppliers/products)
     */
    public function __construct($userId, $data)
    {
        // バッチジョブの使い方
        // $jobs[] = new SimpleTestJob(1, ['DATA' => 'ARRAY']);
        // $batch = $this->job_dispatch($jobs, 'User Data Processing Batch');
        // Log::info($batch->id);

        // Always call parent constructor first to set up tenant context
        parent::__construct();

        $this->userId = $userId;
        $this->data = $data;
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

                return;
            }

            // Access tenant context
            $tenant = app('tenant');
            $supplierService = app(SupplierService::class);
            // Your job logic here
            // For example:
            foreach ($this->data as $item) {
                $supplier_name = $item->supplier_name ?? null;
                $note = $item->note ?? null;
                $data = $supplierService->store($item);
                if (! is_array($data) || ! isset($data['supplier_id'])) {
                    log_message('Invalid supplier store return', ['item' => $item, 'data' => $data]);

                    continue; // or throw if you want to abort
                }

                // Optional: handle product_cd mapping
                if (! empty($item->product_cd)) {
                    Product::updateOrCreate(
                        ['product_cd' => $item['product_cd']],
                        ['supplier_supplier_id' => $data['supplier_id']],
                    );
                    log_message('Product processed', $item->product_cd);
                }

                log_message('Supplier created', $data);
            }
        } catch (Exception $e) {
            log_message('Error in supplierInsertJob', [
                'exception' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }
}
