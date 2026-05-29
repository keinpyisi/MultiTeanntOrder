<?php

namespace App\Http\Controllers\Tenant\Back\Json;

use App\Enums\DISK;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Inputs\StatusInput;
use App\Http\Interfaces\Tenant\Back\Json\StatusInterface;
use App\Http\Requests\Tenant\Back\Json\StatusRequest;
use App\Http\Services\Tenant\Back\Json\StatusService;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\Status;
use App\Support\PerformanceProfiler;
use Exception;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StatusJson extends Controller
{
    use UtalityTraits;

    private StatusService $statusService;

    private StatusInterface $statusInterface;

    /**
     * Constructor to bind service and interface.
     */
    public function __construct(StatusService $statusService, StatusInterface $statusInterface)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->statusService = $statusService;
        $this->statusInterface = $statusInterface;
    }

    /**
     * Display a listing of the status resources.
     *
     * @return JsonResponse
     */
    public function index(StatusRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $input = StatusInput::fromRequest($requests);
        $data = $this->statusService->index($input);

        //
        return $this->statusInterface->index($requests, $data);
    }

    /**
     * Store a newly created status resource.
     *
     * @return JsonResponse
     */
    public function store(StatusRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = StatusInput::fromRequest($requests);
        $data = $this->statusService->store($input);

        //
        return $this->statusInterface->store($requests, $data);
    }

    /**
     * Display the specified status resource.
     *
     * @return JsonResponse
     */
    public function show(StatusRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = StatusInput::fromRequest($requests);
        $data = $this->statusService->show($input, $tenant_name, $id);

        //
        return $this->statusInterface->show($requests, $id, $data);
    }

    /**
     * Update the specified status resource.
     *
     * @return JsonResponse
     */
    public function update(StatusRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = StatusInput::fromRequest($requests);
        $data = $this->statusService->update($input, $tenant_name, $id);

        //
        return $this->statusInterface->update($requests, $tenant_name, $data);
    }

    /**
     * Remove the specified status resource from storage.
     *
     * @return JsonResponse
     */
    public function destroy(StatusRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = StatusInput::fromRequest($requests);
        $data = $this->statusService->destroy($input, $tenant_name, $id);

        //
        return $this->statusInterface->destroy($requests, $id, $data);
    }

    /**
     * Import categories from a CSV file.
     *
     * Validates and parses the uploaded CSV, then performs bulk insertion.
     *
     * @return JsonResponse|\Illuminate\Http\Response
     */
    public function import_status(StatusRequest $requests, string $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $path = [];
        // Single file upload
        if (! is_array($requests->file('import'))) {
            $file = $requests->file('import');
            $uploaded_json = $this->upload($file, 'imports/statuses', disk: DISK::BACKEND->value, bypassSqlite: true);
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
            $csv = $this->parseCsv($csv_file, Status::class);
            $rules = $this->getCsvRules(Status::class);
            $errors = [];
            $rowNumber = 2; // Assuming header is row 1
            if ($csv) {
                $rules = $this->getCsvRules(Status::class);
                foreach ($csv as $record) {
                    $validator = validator($record, $rules);

                    if ($validator->fails()) {
                        $errors[$rowNumber] = $validator->errors()->toArray();
                    } else {
                        $catData[] = StatusInput::fromArray($record);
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
        $imported = $this->statusService->bulk_import($catData);

        return $this->statusInterface->import_status($requests, $imported);
    }

    /**
     * Export filtered user data as a CSV file.
     *
     * This method fetches all matching users,
     * and streams a CSV response including related data such as roles, permissions, stores, and supplier.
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
    public function exportCsv(StatusRequest $requests)
    {
        set_time_limit(180);
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $inputs = StatusInput::fromRequest($requests);

        return $this->statusService->exportCsv($inputs);
    }
}
