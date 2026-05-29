<?php

namespace App\Http\Controllers\Tenant\Back\Json;

use App\Enums\DISK;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Inputs\PostingAreaInput;
use App\Http\Interfaces\Tenant\Back\Json\PostingAreaInterface;
use App\Http\Requests\Tenant\Back\Json\PostingAreaRequest;
use App\Http\Services\Tenant\Back\Json\PostingAreaService;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\PostingArea;
use App\Support\PerformanceProfiler;
use Exception;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PostingAreaJson extends Controller
{
    use UtalityTraits;

    private PostingAreaService $postingAreaService;

    private PostingAreaInterface $postingAreaInterface;

    public function __construct(PostingAreaService $postingAreaService, PostingAreaInterface $postingAreaInterface)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->postingAreaService = $postingAreaService;
        $this->postingAreaInterface = $postingAreaInterface;
    }

    /**
     * Display a listing of the posting area resources.
     *
     * @return JsonResponse
     */
    public function index(PostingAreaRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = PostingAreaInput::fromRequest($requests);
        $data = $this->postingAreaService->index($input);

        //
        return $this->postingAreaInterface->index($requests, $data);
    }

    /**
     * Store a newly created posting area resource in storage.
     *
     * @return JsonResponse
     */
    public function store(PostingAreaRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = PostingAreaInput::fromRequest($requests);
        $data = $this->postingAreaService->store($input);

        //
        return $this->postingAreaInterface->store($requests, $data);
    }

    /**
     * Display the specified posting area resource.
     *
     * @return JsonResponse
     */
    public function show(PostingAreaRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = PostingAreaInput::fromRequest($requests);
        $data = $this->postingAreaService->show($input, $tenant_name, $id);

        //
        return $this->postingAreaInterface->show($requests, $id, $data);
    }

    /**
     * Update the specified posting area resource in storage.
     *
     * @return JsonResponse
     */
    public function update(PostingAreaRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = PostingAreaInput::fromRequest($requests);
        $data = $this->postingAreaService->update($input, $tenant_name, $id);

        //
        return $this->postingAreaInterface->update($requests, $id, $data);
    }

    /**
     * Remove the specified posting area resource from storage.
     *
     * @return JsonResponse
     */
    public function destroy(PostingAreaRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = PostingAreaInput::fromRequest($requests);
        $data = $this->postingAreaService->destroy($input, $tenant_name, $id);

        //
        return $this->postingAreaInterface->destroy($requests, $id, $data);
    }

    /**
     * Import posting areas from a CSV file.
     *
     * Validates each row and returns any validation errors. If valid, performs bulk import.
     *
     * @return JsonResponse
     */
    public function import_posting(PostingAreaRequest $requests, string $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $path = [];
        // Single file upload
        if (! is_array($requests->file('import'))) {
            $file = $requests->file('import');
            $uploaded_json = $this->upload($file, 'imports/posting_areas', disk: DISK::BACKEND->value, bypassSqlite: true);
            if (
                is_array($uploaded_json) &&
                isset($uploaded_json['path']) &&
                is_string($uploaded_json['path']) &&
                ! empty($uploaded_json['path'])
            ) {
                $path[] = $uploaded_json['path'];
            }
        }
        $validatedInputs = [];
        foreach ($path as $csv_file) {
            $csv = $this->parseCsv($csv_file, PostingArea::class);
            $rules = $this->getCsvRules(PostingArea::class);
            $errors = [];
            $rowNumber = 2; // Assuming header is row 1
            if ($csv) {
                $rules = $this->getCsvRules(PostingArea::class);
                foreach ($csv as $record) {
                    $validator = validator($record, $rules);
                    if ($validator->fails()) {
                        $errors[$rowNumber] = $validator->errors()->toArray();
                    } else {
                        $validatedInputs[] = PostingAreaInput::fromArray($record);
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
        // Convert PostingAreaInput objects to array for service-level import
        $normalizedData = array_map(fn ($input) => $input->toArray(), $validatedInputs);
        $imported = $this->postingAreaService->bulk_import($normalizedData);

        return $this->postingAreaInterface->import_posting($requests, $imported);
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
    public function exportCsv(PostingAreaRequest $requests)
    {
        set_time_limit(180);
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $inputs = PostingAreaInput::fromRequest($requests);

        return $this->postingAreaService->exportCsv($inputs);
    }
}
