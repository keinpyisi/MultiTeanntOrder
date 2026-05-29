<?php

namespace App\Http\Controllers\Tenant\Back\Json;

use App\Enums\DISK;
use App\Enums\Permission;
use App\Enums\TenantContextKey;
use App\Http\Controllers\Controller;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\SupplierInput;
use App\Http\Interfaces\Tenant\Back\Json\SupplierInterface;
use App\Http\Jobs\SupplierInsertJob;
use App\Http\Requests\Tenant\Back\Json\SupplierRequest;
use App\Http\Services\Tenant\Back\Json\SupplierService;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\Supplier;
use App\Support\PerformanceProfiler;
use Exception;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SupplierJson extends Controller
{
    use UtalityTraits;

    private SupplierService $supplierService;

    private SupplierInterface $supplierInterface;

    public function __construct(SupplierService $supplierService, SupplierInterface $supplierInterface)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->supplierService = $supplierService;
        $this->supplierInterface = $supplierInterface;
    }

    /**
     * Display a listing of suppliers.
     *
     * @return JsonResponse
     */
    public function index(SupplierRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = SupplierInput::fromRequest($requests);
        $permissions = current_user()->getAllPermissions();

        $supplierKeys = $permissions
            ->pluck('name')
            ->filter(fn ($name) => str_starts_with($name, Supplier::$prefix)) // Only those starting with Supplier::$prefix
            ->unique()
            ->values();
        if ($supplierKeys->isNotEmpty()) {
            $input->supplier_keys = $supplierKeys->toArray();
        }
        $data = $this->supplierService->index($input);

        return $this->supplierInterface->index($requests, $data);
    }

    /**
     * 本部のみのサプライヤー一覧（営業部の紐付けマルチセレクト用）。
     */
    public function honbuParents(SupplierRequest $requests, string $tenant_name): JsonResponse
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $validated = $requests->validated();
        $excludeId = isset($validated['exclude_id']) ? (int) $validated['exclude_id'] : null;
        $rows = $this->supplierService->honbuParentOptions($excludeId ?: null);

        return $this->send_api(Response::HTTP_OK, $rows);
    }

    /**
     * Store a newly created supplier in storage.
     *
     * @return JsonResponse
     */
    public function store(SupplierRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_SUPPLIER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = SupplierInput::fromRequest($requests);
        $data = $this->supplierService->store($input);

        //
        return $this->supplierInterface->store($requests, $data);
    }

    /**
     * Display the specified supplier.
     *
     * @param  string  $id  Supplier ID
     * @return JsonResponse
     */
    public function show(SupplierRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = SupplierInput::fromRequest($requests);
        $data = $this->supplierService->show($input, $tenant_name, $id);

        //
        return $this->supplierInterface->show($requests, $id, $data);
    }

    /**
     * Update the specified supplier in storage.
     *
     * @param  string  $id  Supplier ID
     * @return JsonResponse
     */
    public function update(SupplierRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_SUPPLIER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = SupplierInput::fromRequest($requests);
        $data = $this->supplierService->update($input, $tenant_name, $id);

        //
        return $this->supplierInterface->update($requests, $id, $data);
    }

    /**
     * Remove the specified supplier from storage.
     *
     * @param  string  $id  Supplier ID
     * @return JsonResponse
     */
    public function destroy(SupplierRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_SUPPLIER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = SupplierInput::fromRequest($requests);
        $data = $this->supplierService->destroy($input, $tenant_name, $id);

        //
        return $this->supplierInterface->destroy($requests, $id, $data);
    }

    /**
     * Import supplier data from a CSV file.
     *
     * - Skips existing suppliers based on name.
     * - Dispatches a background job to insert new suppliers.
     *
     * @return JsonResponse
     */
    public function import_supplier(SupplierRequest $requests, string $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_SUPPLIER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $path = [];
        // Single file upload
        if (! is_array($requests->file('import_supplier'))) {
            $file = $requests->file('import_supplier');
            $uploaded_json = $this->upload($file, 'imports/suppliers', disk: DISK::BACKEND->value, bypassSqlite: true);
            if (
                is_array($uploaded_json) &&
                isset($uploaded_json['path']) &&
                is_string($uploaded_json['path']) &&
                ! empty($uploaded_json['path'])
            ) {
                $path[] = $uploaded_json['path'];
            }
        }
        $skipped_suppliers = [];
        $new_suppliers = [];
        foreach ($path as $csv_file) {
            $csv = $this->parseCsv($csv_file, Supplier::class);
            $rules = $this->getCsvRules(Supplier::class);
            $errors = [];
            $rowNumber = 2; // Assuming header is row 1
            if ($csv) {
                // Get all supplier names from CSV
                $supplier_names = array_column($csv, 'supplier_name');

                // Check existing suppliers
                $existing_suppliers = Supplier::whereIn('supplier_name', $supplier_names)->pluck('supplier_name')->toArray();

                $rules = $this->getCsvRules(Supplier::class);
                foreach ($csv as $record) {
                    $validator = validator($record, $rules);

                    if ($validator->fails()) {
                        $errors[$rowNumber] = $validator->errors()->toArray();
                    } else {
                        $supplier_name = $record['supplier_name'] ?? '';

                        // Check if supplier already exists
                        if (in_array($supplier_name, $existing_suppliers)) {
                            $skipped_suppliers[] = [
                                'row' => $rowNumber,
                                'supplier_name' => $supplier_name,
                                'reason' => '業者既に存在しています。',
                            ];
                        } else {
                            $input = SupplierInput::fromArray(
                                array_merge($record, [
                                    'created_at' => now(),
                                    'updated_at' => now(),
                                ]),
                            );
                            if (! $input instanceof SupplierInput) {
                                throw new \RuntimeException('Invalid input type');
                            }
                            $new_suppliers[] = $input;
                        }
                    }
                    $rowNumber++;
                }
            } else {
                return $this->error_send(422, new Exception('CSVファイルの解析に失敗しました。'));
            }
            if (! empty($errors)) {
                return $this->error_send(422, $errors);
            }
            // Dispatch job only if there are new suppliers
            if (! empty($new_suppliers)) {
                $user_id = TenantContext::get(TenantContextKey::USER_ID->value);
                SupplierInsertJob::dispatch($user_id, $new_suppliers);
            }
        }
        $return_data = [
            'status' => 'queued',
            'summary' => [
                'total' => count($new_suppliers) + count($skipped_suppliers),
                'to_be_inserted' => count($new_suppliers),
                'skipped' => count($skipped_suppliers),
            ],
            'skipped_details' => $skipped_suppliers,
        ];

        return $this->supplierInterface->import_supplier($requests, $return_data);
    }

    /**
     * Export categories with parent/child names as CSV.
     *
     * @return StreamedResponse | JsonResponse
     */
    public function exportCsv(SupplierRequest $requests)
    {
        set_time_limit(180);
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::VIEW_SUPPLIER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = SupplierInput::fromRequest($requests);

        return $this->supplierService->exportCsv($input);
    }
}
