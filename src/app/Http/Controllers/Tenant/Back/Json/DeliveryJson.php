<?php

namespace App\Http\Controllers\Tenant\Back\Json;

use App\Enums\DISK;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Inputs\DeliveryInput;
use App\Http\Interfaces\Tenant\Back\Json\DeliveryInterface;
use App\Http\Requests\Tenant\Back\Json\DeliveryRequest;
use App\Http\Services\Tenant\Back\Json\DeliveryService;
use App\Http\Traits\DeliveryTrackingTrait;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\Delivery;
use App\Models\Tenant\Back\DeliveryTime;
use Exception;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Class DeliveryJson
 *
 * Handles JSON-based operations related to delivery services and delivery times
 * in a tenant-specific context. Includes CRUD functionality and CSV import support.
 */
class DeliveryJson extends Controller
{
    use DeliveryTrackingTrait, UtalityTraits;

    private DeliveryService $deliveryService;

    private DeliveryInterface $deliveryInterface;

    /**
     * Inject delivery service and interface dependencies.
     */
    public function __construct(DeliveryService $deliveryService, DeliveryInterface $deliveryInterface)
    {
        $this->deliveryService = $deliveryService;
        $this->deliveryInterface = $deliveryInterface;
    }

    /**
     * Get a list of delivery services.
     *
     * @return JsonResponse
     */
    public function index(DeliveryRequest $requests)
    {
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = DeliveryInput::fromRequest($requests);
        //
        $data = $this->deliveryService->index($input);

        return $this->deliveryInterface->index($requests, $data);
    }

    /**
     * Create a new delivery service.
     *
     * @return JsonResponse
     */
    public function store(DeliveryRequest $requests)
    {
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = DeliveryInput::fromRequest($requests);
        $data = $this->deliveryService->store($input);

        //
        return $this->deliveryInterface->store($requests, $data);
    }

    /**
     * Show details of a specific delivery service.
     *
     * @return JsonResponse
     */
    public function show(DeliveryRequest $requests, string $tenant_name, string $id)
    {
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = DeliveryInput::fromRequest($requests);
        $data = $this->deliveryService->show($input, $tenant_name, $id);

        //
        return $this->deliveryInterface->show($requests, $id, $data);
    }

    /**
     * Update a delivery service.
     *
     * @return JsonResponse
     */
    public function update(DeliveryRequest $requests, string $tenant_name, string $id)
    {
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = DeliveryInput::fromRequest($requests);
        $data = $this->deliveryService->update($input, $tenant_name, $id);

        //
        return $this->deliveryInterface->update($requests, $id, $data);
    }

    /**
     * Delete a delivery service.
     *
     * @return JsonResponse
     */
    public function destroy(DeliveryRequest $requests, string $tenant_name, string $id)
    {
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = DeliveryInput::fromRequest($requests);
        $data = $this->deliveryService->destroy($input, $tenant_name, $id);

        //
        return $this->deliveryInterface->destroy($requests, $id, $data);
    }

    /**
     * Get a list of delivery times for a specific delivery service.
     *
     * @param  string  $tenant_name
     * @param  string  $delivery_id
     * @return JsonResponse
     */
    public function delivery_time_index(DeliveryRequest $requests)
    {
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = DeliveryInput::fromRequest($requests);
        //
        $data = $this->deliveryService->delivery_time_index($input);

        return $this->deliveryInterface->delivery_time_index($requests, $data);
    }

    /**
     * Show details of a specific delivery service.
     *
     * @return JsonResponse
     */
    public function delivery_time_show(DeliveryRequest $requests, string $tenant_name, string $id)
    {
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = DeliveryInput::fromRequest($requests);
        $data = $this->deliveryService->delivery_time_show($input, $tenant_name, $id);

        //
        return $this->deliveryInterface->delivery_time_show($requests, $id, $data);
    }

    /**
     * Store a delivery time related to a delivery service.
     *
     * @return JsonResponse
     */
    public function delivery_time_store(DeliveryRequest $requests, string $tenant_name, string $delivery_id)
    {
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = DeliveryInput::fromRequest($requests);
        $data = $this->deliveryService->delivery_time_store($input, $tenant_name, $delivery_id);

        //
        return $this->deliveryInterface->delivery_time_store($requests, $delivery_id, $data);
    }

    /**
     * Update a specific delivery time.
     *
     * @return JsonResponse
     */
    public function delivery_time_update(DeliveryRequest $requests, string $tenant_name, string $time_id)
    {
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = DeliveryInput::fromRequest($requests);
        $data = $this->deliveryService->delivery_time_update($input, $tenant_name, $time_id);

        //
        return $this->deliveryInterface->delivery_time_update($requests, $time_id, $data);
    }

    /**
     * Delete a specific delivery time entry.
     *
     * @return JsonResponse
     */
    public function delivery_time_delete(DeliveryRequest $requests, string $tenant_name, string $time_id)
    {
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = DeliveryInput::fromRequest($requests);
        $data = $this->deliveryService->delivery_time_delete($input, $tenant_name, $time_id);

        //
        return $this->deliveryInterface->delivery_time_delete($requests, $time_id, $data);
    }

    /**
     * Import delivery services from a CSV file.
     *
     * @return JsonResponse
     */
    public function import_delivery(DeliveryRequest $requests, string $tenant_name)
    {
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $path = [];
        // Single file upload
        if (! is_array($requests->file('import'))) {
            $file = $requests->file('import');
            $uploaded_json = $this->upload($file, 'imports/delivery', disk: DISK::BACKEND->value, bypassSqlite: true);
            if (
                is_array($uploaded_json) &&
                isset($uploaded_json['path']) &&
                is_string($uploaded_json['path']) &&
                ! empty($uploaded_json['path'])
            ) {
                $path[] = $uploaded_json['path'];
            }
        }
        $inputs = [];
        foreach ($path as $csv_file) {
            $csv = $this->parseCsv($csv_file, Delivery::class);
            $errors = [];
            $rowNumber = 2; // Assuming header is row 1
            if ($csv) {
                $rules = $this->getCsvRules(Delivery::class);
                foreach ($csv as $record) {
                    $validator = validator($record, $rules);

                    if ($validator->fails()) {
                        $errors[$rowNumber] = $validator->errors()->toArray();
                    } else {
                        $inputs[] = DeliveryInput::fromArray($record);
                    }
                    $rowNumber++;
                }
            } else {
                return $this->error_send(422, new Exception('CSVファイルの解析に失敗しました。'));
            }
            if (! empty($errors)) {
                return $this->error_send(422, $errors);
            }
        }
        $imported = $this->deliveryService->bulk_import($inputs);

        return $this->deliveryInterface->import_delivery($requests, $imported);
    }

    /**
     * Import delivery time entries from a CSV file.
     *
     * @return JsonResponse
     */
    public function import_delivery_time(DeliveryRequest $requests, string $tenant_name)
    {
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $path = [];
        // Single file upload
        if (! is_array($requests->file('import'))) {
            $file = $requests->file('import');
            $uploaded_json = $this->upload($file, 'imports/delivery/time', disk: DISK::BACKEND->value, bypassSqlite: true);
            if (
                is_array($uploaded_json) &&
                isset($uploaded_json['path']) &&
                is_string($uploaded_json['path']) &&
                ! empty($uploaded_json['path'])
            ) {
                $path[] = $uploaded_json['path'];
            }
        }
        foreach ($path as $csv_file) {
            $csv = $this->parseCsv($csv_file, DeliveryTime::class);
            $errors = [];
            $rowNumber = 2; // Assuming header is row 1
            if ($csv) {
                $rules = $this->getCsvRules(DeliveryTime::class);
                foreach ($csv as $record) {
                    $validator = validator($record, $rules);

                    if ($validator->fails()) {
                        $errors[$rowNumber] = $validator->errors()->toArray();
                    } else {
                        $catData[] = [
                            'service_name' => $record['service_name'] ?? '',
                            'delivery_time' => $record['delivery_time'] ?? '',
                            'delivery_time_cost' => $record['delivery_time_cost'] ?? 0,
                            'method' => $record['method'] ?? 'GET',
                        ];
                        $inputs[] = DeliveryInput::fromArray($record);
                    }
                    $rowNumber++;
                }
            } else {
                return $this->error_send(422, new Exception('CSVファイルの解析に失敗しました。'));
            }
            if (! empty($errors)) {
                return $this->error_send(422, $errors);
            }
        }
        $imported = $this->deliveryService->bulk_import_time($inputs);

        return $this->deliveryInterface->import_delivery_time($requests, $imported);
    }

    /**
     * Export filtered delivery data as a CSV file.
     *
     * This method fetches all matching deliveries and streams a CSV response.
     *
     * CSV format:
     * - Columns: Based on Delivery model's CSV mapping
     * - Rows: All filtered deliveries (no pagination)
     *
     * This endpoint is designed to be used by frontend apps (e.g., Alpine.js) via Axios/fetch
     * with responseType: 'blob' for automatic download.
     *
     * @return StreamedResponse|JsonResponse
     *
     * @throws \Throwable If the export fails
     */
    public function exportCsv(DeliveryRequest $requests)
    {
        set_time_limit(180);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $inputs = DeliveryInput::fromRequest($requests);

        return $this->deliveryService->exportCsv($inputs);
    }

    /**
     * Export filtered delivery time data as a CSV file.
     *
     * This method fetches all matching delivery times and streams a CSV response.
     *
     * CSV format:
     * - Columns: ID, Login ID, Name, Email, Roles, Permissions, Stores, Supplier, Note, Created At, Updated At
     * - Rows: All filtered users (no pagination)
     *
     * This endpoint is designed to be used by frontend apps (e.g., Alpine.js) via Axios/fetch
     * with responseType: 'blob' for automatic download.
     *
     * @return StreamedResponse|JsonResponse
     *
     * @throws \Throwable If the export fails
     */
    public function exportCsvTime(DeliveryRequest $requests)
    {
        set_time_limit(180);
        if (! has_any_permission([Permission::ADMIN])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $inputs = DeliveryInput::fromRequest($requests);

        return $this->deliveryService->exportCsvTime($inputs);
    }
}
