<?php

namespace App\Http\Controllers\Tenant\Back\Json;

use App\Enums\DISK;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Inputs\PaperInput;
use App\Http\Interfaces\Tenant\Back\Json\PaperInterface;
use App\Http\Requests\Tenant\Back\Json\PaperRequest;
use App\Http\Services\Tenant\Back\Json\PaperService;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\Paper;
use App\Support\PerformanceProfiler;
use Exception;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PaperJson extends Controller
{
    use UtalityTraits;

    private PaperService $paperService;

    private PaperInterface $paperInterface;

    public function __construct(PaperService $paperService, PaperInterface $paperInterface)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->paperService = $paperService;
        $this->paperInterface = $paperInterface;
    }

    /**
     * Display a listing of paper resources.
     *
     * @return JsonResponse
     */
    public function index(PaperRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = PaperInput::fromRequest($requests);
        $data = $this->paperService->index($input);

        //
        return $this->paperInterface->index($requests, $data);
    }

    /**
     * Store a newly created paper resource in storage.
     *
     * @return JsonResponse
     */
    public function store(PaperRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = PaperInput::fromRequest($requests);
        $data = $this->paperService->store($input);

        //
        return $this->paperInterface->store($requests, $data);
    }

    /**
     * Display the specified paper resource.
     *
     * @return JsonResponse
     */
    public function show(PaperRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = PaperInput::fromRequest($requests);
        $data = $this->paperService->show($input, $tenant_name, $id);

        //
        return $this->paperInterface->show($requests, $id, $data);
    }

    /**
     * Update the specified paper resource in storage.
     *
     * @return JsonResponse
     */
    public function update(PaperRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = PaperInput::fromRequest($requests);
        $data = $this->paperService->update($input, $tenant_name, $id);

        //
        return $this->paperInterface->update($requests, $tenant_name, $data);
    }

    /**
     * Remove the specified paper resource from storage.
     *
     * @return JsonResponse
     */
    public function destroy(PaperRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = PaperInput::fromRequest($requests);
        $data = $this->paperService->destroy($input, $tenant_name, $id);

        //
        return $this->paperInterface->destroy($requests, $id, $data);
    }

    /**
     * Import multiple paper records from a CSV file.
     *
     * Validates each row and returns errors if found, otherwise bulk inserts.
     *
     * @return JsonResponse
     */
    public function import_paper(PaperRequest $requests, string $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $path = [];
        // Single file upload
        if (! is_array($requests->file('import'))) {
            $file = $requests->file('import');
            $uploaded_json = $this->upload($file, 'imports/papers', disk: DISK::BACKEND->value, bypassSqlite: true);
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
            $csv = $this->parseCsv($csv_file, Paper::class);
            $rules = $this->getCsvRules(Paper::class);
            $errors = [];
            $rowNumber = 2; // Assuming header is row 1
            if ($csv) {
                $rules = $this->getCsvRules(Paper::class);
                foreach ($csv as $record) {
                    $validator = validator($record, $rules);

                    if ($validator->fails()) {
                        $errors[$rowNumber] = $validator->errors()->toArray();
                    } else {
                        $input = PaperInput::fromArray(array_merge($record));
                        if (! $input instanceof PaperInput) {
                            throw new \RuntimeException('Invalid input type');
                        }
                        $catData[] = $input;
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
        $imported = $this->paperService->bulk_import($catData);

        return $this->paperInterface->import_paper($requests, $imported);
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
    public function exportCsv(PaperRequest $requests)
    {
        set_time_limit(180);
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $inputs = PaperInput::fromRequest($requests);

        return $this->paperService->exportCsv($inputs);
    }
}
