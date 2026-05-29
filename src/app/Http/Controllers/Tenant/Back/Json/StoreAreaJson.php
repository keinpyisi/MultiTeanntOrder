<?php

namespace App\Http\Controllers\Tenant\Back\Json;

use App\Enums\DISK;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Inputs\StoreAreaInput;
use App\Http\Interfaces\Tenant\Back\Json\StoreAreaInterface;
use App\Http\Requests\Tenant\Back\Json\StoreAreaRequest;
use App\Http\Services\Tenant\Back\Json\StoreAreaService;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\StoreArea;
use App\Support\PerformanceProfiler;
use Exception;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StoreAreaJson extends Controller
{
    use UtalityTraits;

    private StoreAreaService $storeAreaService;

    private StoreAreaInterface $storeAreaInterface;

    /**
     * Constructor.
     */
    public function __construct(StoreAreaService $storeAreaService, StoreAreaInterface $storeAreaInterface)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->storeAreaService = $storeAreaService;
        $this->storeAreaInterface = $storeAreaInterface;
    }

    /**
     * Display a listing of store areas.
     *
     * @return JsonResponse
     */
    public function index(StoreAreaRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $inputs = StoreAreaInput::fromRequest($requests);
        $data = $this->storeAreaService->index($inputs);

        //
        return $this->storeAreaInterface->index($requests, $data);
    }

    /**
     * Store a newly created store area.
     *
     * @return JsonResponse
     */
    public function store(StoreAreaRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_STORE_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $inputs = StoreAreaInput::fromRequest($requests);
        $data = $this->storeAreaService->store($inputs);

        //
        return $this->storeAreaInterface->store($requests, $data);
    }

    /**
     * Display a specific store area.
     *
     * @return JsonResponse
     */
    public function show(StoreAreaRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $inputs = StoreAreaInput::fromRequest($requests);
        $data = $this->storeAreaService->show($inputs, $tenant_name, $id);

        //
        return $this->storeAreaInterface->show($requests, $id, $data);
    }

    /**
     * Update a specific store area.
     *
     * @return JsonResponse
     */
    public function update(StoreAreaRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_STORE_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $inputs = StoreAreaInput::fromRequest($requests);
        $data = $this->storeAreaService->update($inputs, $tenant_name, $id);

        //
        return $this->storeAreaInterface->update($requests, $id, $data);
    }

    /**
     * Remove a specific store area.
     *
     * @return JsonResponse
     */
    public function destroy(StoreAreaRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_STORE_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $inputs = StoreAreaInput::fromRequest($requests);
        $data = $this->storeAreaService->destroy($inputs, $tenant_name, $id);

        //
        return $this->storeAreaInterface->destroy($requests, $id, $data);
    }

    /**
     * Import store areas from a CSV file.
     *
     * @return JsonResponse
     */
    public function import_area(StoreAreaRequest $requests, string $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_STORE_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $path = [];
        // Single file upload
        if (! is_array($requests->file('import'))) {
            $file = $requests->file('import');
            $uploaded_json = $this->upload($file, 'imports/store_areas', disk: DISK::BACKEND->value, bypassSqlite: true);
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
            $csv = $this->parseCsv($csv_file, StoreArea::class);
            $rules = $this->getCsvRules(StoreArea::class);
            $errors = [];
            $rowNumber = 2; // Assuming header is row 1
            if ($csv) {
                $rules = $this->getCsvRules(StoreArea::class);
                foreach ($csv as $record) {
                    $validator = validator($record, $rules);

                    if ($validator->fails()) {
                        $errors[$rowNumber] = $validator->errors()->toArray();
                    } else {
                        $input = StoreAreaInput::fromArray(array_merge($record));
                        if (! $input instanceof StoreAreaInput) {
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
        $imported = $this->storeAreaService->bulk_import($catData);

        return $this->storeAreaInterface->import_area($requests, $imported);
    }

    /**
     * Export filtered store area data as a CSV file.
     *
     * This method fetches all matching store area,
     * and streams a CSV response including related data such as roles, permissions, stores, and supplier.
     * This endpoint is designed to be used by frontend apps (e.g., Alpine.js) via Axios/fetch
     * with responseType: 'blob' for automatic download.
     *
     * @return StreamedResponse|JsonResponse
     *
     * @throws \Throwable If the export fails
     */
    public function exportCsv(StoreAreaRequest $requests)
    {
        set_time_limit(180);
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::VIEW_STORE_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = StoreAreaInput::fromRequest($requests);

        return $this->storeAreaService->exportCsv($input);
    }
}
