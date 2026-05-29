<?php

namespace App\Http\Jobs;

use App\Http\Jobs\System\TenantBaseJob;
use App\Http\Traits\DBTraits;
use App\Http\Traits\DeliveryTrackingTrait;
use App\Models\Tenant\Back\Delivery;
use App\Models\Tenant\Back\OrderHasInvoice;
use App\Models\Tenant\Back\OrderHasProduct;
use Illuminate\Support\Facades\Log;

class DeliveryTrackingJob extends TenantBaseJob
{
    use DBTraits;
    use DeliveryTrackingTrait;

    protected $deliveryConfigs = [];

    /**
     * Create a new job instance.
     */
    public function __construct(string $tenant, ?int $tenantId = null, ?string $schema = null)
    {
        parent::__construct($tenant, $tenantId, $schema);
    }

    /**
     * Execute the job.
     */
    protected function run(): void
    {
        // Force DB switch to tenant
        $this->changeDB($this->tenant);

        Log::info("DeliveryTrackingJob started for tenant: {$this->tenant}");

        // 1. Process OrderHasInvoice
        $this->processTable(OrderHasInvoice::class);

        // 2. Process OrderHasProduct
        $this->processTable(OrderHasProduct::class);

        Log::info("DeliveryTrackingJob finished for tenant: {$this->tenant}");
    }

    protected function processTable($modelClass)
    {
        // 1. Select records to track
        // - Must have delivery_slip_id (tracking code)
        // - Must have delivery_delivery_id (to know which API to use)
        // - Must NOT be delivered yet

        $instance = new $modelClass;
        $keyName = $instance->getKeyName();

        $query = $modelClass::whereNotNull('delivery_slip_id')
            ->whereNotNull('delivery_delivery_id')
            ->where('is_delivered', false);

        // del_flag might not exist on all pivot tables
        if (\Schema::hasColumn($instance->getTable(), 'del_flag')) {
            $query->where('del_flag', false);
        }

        // Count for logging
        $count = $query->count();
        Log::info("Found {$count} records to track for model: {$modelClass}");

        if ($count === 0) {
            return;
        }

        // Use cursor() to iterate without chunking by ID
        foreach ($query->cursor() as $record) {
            try {
                $this->processRecord($record, $keyName);
            } catch (\Exception $e) {
                // If key is composite or missing, handle gracefully
                $id = $record->{$keyName} ?? 'unknown';
                Log::error("DeliveryTrackingJob Error processing {$modelClass} ID {$id}: ".$e->getMessage());

                // Update error column
                $record->tracking_error = substr($e->getMessage(), 0, 255);
                $record->save();
            }
        }
    }

    protected function processRecord($record, $keyName)
    {
        $trackingCode = $record->delivery_slip_id;
        $deliveryId = $record->delivery_delivery_id;

        if (empty($trackingCode) || empty($deliveryId)) {
            return;
        }

        // Cache delivery config in property to reduce DB hits in loop?
        if (! isset($this->deliveryConfigs[$deliveryId])) {
            $this->deliveryConfigs[$deliveryId] = Delivery::find($deliveryId);
        }
        $delivery = $this->deliveryConfigs[$deliveryId];

        if (! $delivery || ! $delivery->api) {
            $record->tracking_error = 'Delivery settings or API URL not found.';
            $record->save();

            return;
        }

        // Prepare API Request
        $placeholders = ['{{$code}}', '{{code}}'];

        $url = $delivery->api;
        foreach ($placeholders as $p) {
            $url = str_replace($p, $trackingCode, $url);
        }

        $method = $delivery->method ?? 'get';
        $params = $delivery->param ?? [];
        $requestKey = $delivery->request_key;

        // Replace placeholders in params
        array_walk_recursive($params, function (&$value) use ($trackingCode, $placeholders) {
            if (is_string($value)) {
                foreach ($placeholders as $p) {
                    $value = str_replace($p, $trackingCode, $value);
                }
            }
        });

        // Execute Request (using Trait)
        $result = $this->executeTrackingRequest($url, $method, $params, $requestKey);

        if (isset($result['error'])) {
            $record->tracking_error = substr($result['error'], 0, 255);
            $record->save();

            return;
        }

        // Parse Result
        $summary = null;
        if (isset($result['parsed']['tracking_summary'])) {
            $summary = $result['parsed']['tracking_summary'];
        } elseif (isset($result['json']['tracking_summary'])) {
            $summary = $result['json']['tracking_summary'];
        }

        if ($summary) {
            $record->tracking_status = $summary['current_status'] ?? null;
            $record->is_delivered = $summary['is_delivered'] ?? false;
            $record->service_name = $summary['service_name'] ?? null;
            $record->tracking_history = isset($summary['history']) ? $summary['history'] : null;
            $record->tracking_error = $summary['error'] ?? null;
            $record->save();

            Log::info("Tracking updated for {$trackingCode} (ID: {$record->{$keyName}}): ".($record->tracking_status ?? 'Unknown'));
        } else {
            // Could not parse summary
            $record->tracking_error = 'Could not parse tracking summary from response.';
            $record->save();
        }
    }
}
