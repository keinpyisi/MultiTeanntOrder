<?php

namespace App\Http\Controllers\Tenant\Back\Json;

use App\Enums\DISK;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Inputs\DeptInput;
use App\Http\Interfaces\Tenant\Back\Json\DeptInterface;
use App\Http\Requests\Tenant\Back\Json\DeptRequest;
use App\Http\Services\Tenant\Back\Json\DeptService;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\Dept;
use Exception;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Class DeptJson
 *
 * Handles JSON-based CRUD operations and CSV import for tenant-specific departments.
 */
class DeptJson extends Controller
{
    use UtalityTraits;

    private DeptService $service;

    private DeptInterface $interface;

    /**
     * Inject dependencies for department service and interface.
     */
    public function __construct(DeptService $service, DeptInterface $interface)
    {
        $this->service = $service;
        $this->interface = $interface;
    }

    /**
     * Get a list of departments.
     *
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\Response
     */
    public function index(DeptRequest $requests)
    {
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = DeptInput::fromRequest($requests);
        //
        $data = $this->service->index($input);

        return $this->interface->index($requests, $data);
    }

    /**
     * Store a new department.
     *
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\Response
     */
    public function store(DeptRequest $requests)
    {
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = DeptInput::fromRequest($requests);
        $data = $this->service->store($input);

        //
        return $this->interface->store($requests, $data);
    }

    /**
     * Show a specific department.
     *
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\Response
     */
    public function show(DeptRequest $requests, string $tenant_name, string $id)
    {
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = DeptInput::fromRequest($requests);
        $data = $this->service->show($input, $tenant_name, $id);

        //
        return $this->interface->show($requests, $id, $data);
    }

    /**
     * Update an existing department.
     *
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\Response
     */
    public function update(DeptRequest $requests, string $tenant_name, string $id)
    {
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = DeptInput::fromRequest($requests);
        $data = $this->service->update($input, $tenant_name, $id);

        //
        return $this->interface->update($requests, $id, $data);
    }

    /**
     * Delete a specific department.
     *
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\Response
     */
    public function destroy(DeptRequest $requests, string $tenant_name, string $id)
    {
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = DeptInput::fromRequest($requests);
        $data = $this->service->destroy($input, $tenant_name, $id);

        //
        return $this->interface->destroy($requests, $id, $data);
    }

    /**
     * Import departments  from a CSV file.
     *
     * Validates and parses the uploaded CSV, then performs bulk insertion.
     *
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\Response
     */
    public function import_dept(DeptRequest $requests, string $tenant_name)
    {
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $path = [];
        // Single file upload
        if (! is_array($requests->file('import'))) {
            $file = $requests->file('import');
            $uploaded_json = $this->upload($file, 'imports/departments', disk: DISK::BACKEND->value, bypassSqlite: true);
            if (
                is_array($uploaded_json) &&
                isset($uploaded_json['path']) &&
                is_string($uploaded_json['path']) &&
                ! empty($uploaded_json['path'])
            ) {
                $path[] = $uploaded_json['path'];
            }
        }
        $catData = [];
        foreach ($path as $csv_file) {
            $csv = $this->parseCsv($csv_file, Dept::class);
            $rules = $this->getCsvRules(Dept::class);
            $errors = [];
            $rowNumber = 2; // Assuming header is row 1
            if ($csv) {
                $rules = $this->getCsvRules(Dept::class);
                foreach ($csv as $record) {
                    $validator = validator($record, $rules);

                    if ($validator->fails()) {
                        $errors[$rowNumber] = $validator->errors()->toArray();
                    } else {
                        $catData[] = DeptInput::fromArray($record);
                    }
                    $rowNumber++;
                }
            } else {
                return $this->error_send(422, new Exception('CSVファイルの解析に失敗しました。'));
            }
            if (! empty($errors)) {
                return $this->error_send(422, [
                    'message' => 'Validation errors in CSV file',
                    'errors' => $errors,
                ]);
            }
        }
        $imported = $this->service->bulk_import($catData);

        return $this->interface->import_dept($requests, $imported);
    }

    /**
     * Export filtered department data as a CSV file.
     *
     * This method fetches all matching departments and streams a CSV response.
     *
     * CSV format:
     * - Columns: [Specify actual department columns]
     * - Rows: All filtered departments (no pagination)
     *
     * This endpoint is designed to be used by frontend apps (e.g., Alpine.js) via Axios/fetch
     * with responseType: 'blob' for automatic download.
     *
     * @return StreamedResponse|JsonResponse
     *
     * @throws \Throwable If the export fails
     */
    public function exportCsv(DeptRequest $requests)
    {
        set_time_limit(180);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $inputs = DeptInput::fromRequest($requests);

        return $this->service->exportCsv($inputs);
    }
}
