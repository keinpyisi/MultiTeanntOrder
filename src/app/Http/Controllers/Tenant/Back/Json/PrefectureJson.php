<?php

namespace App\Http\Controllers\Tenant\Back\Json;

use App\Enums\DISK;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Inputs\PrefectureInput;
use App\Http\Interfaces\Tenant\Back\Json\PrefectureInterface;
use App\Http\Requests\Tenant\Back\Json\PrefectureRequests;
use App\Http\Services\Tenant\Back\Json\PrefectureService;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\Prefecture;
use App\Support\PerformanceProfiler;
use Exception;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class PrefectureJson extends Controller
{
    use UtalityTraits;

    private PrefectureService $prefectureService;

    private PrefectureInterface $prefectureInterface;

    public function __construct(PrefectureService $prefectureService, PrefectureInterface $prefectureInterface)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->prefectureService = $prefectureService;
        $this->prefectureInterface = $prefectureInterface;
    }

    /**
     * Display a listing of the prefecture resources.
     *
     * @return JsonResponse
     */
    public function index(PrefectureRequests $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = PrefectureInput::fromRequest($requests);
        $data = $this->prefectureService->index($input);

        //
        return $this->prefectureInterface->index($requests, $data);
    }

    /**
     * Store a newly created prefecture resource in storage.
     *
     * @return JsonResponse
     */
    public function store(PrefectureRequests $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = PrefectureInput::fromRequest($requests);
        $data = $this->prefectureService->store($input);

        //
        return $this->prefectureInterface->store($requests, $data);
    }

    /**
     * Display the specified prefecture resource.
     *
     * @param  string  $tenant_name  The tenant schema name
     * @param  string  $id  The ID of the prefecture record
     * @return JsonResponse
     */
    public function show(PrefectureRequests $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = PrefectureInput::fromRequest($requests);
        $data = $this->prefectureService->show($input, $tenant_name, $id);

        //
        return $this->prefectureInterface->show($requests, $id, $data);
    }

    /**
     * Update the specified prefecture resource in storage.
     *
     * @param  string  $tenant_name  The tenant schema name
     * @param  string  $id  The ID of the prefecture record
     * @return JsonResponse
     */
    public function update(PrefectureRequests $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        // if (!has_any_permission([Permission::EDIT_OTHER_MASTER])) {
        //   return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        // }
        $input = PrefectureInput::fromRequest($requests);
        $data = $this->prefectureService->update($input, $tenant_name, $id);

        //
        return $this->prefectureInterface->update($requests, $id, $data);
    }

    /**
     * Remove the specified prefecture resource from storage.
     *
     * @param  string  $tenant_name  The tenant schema name
     * @param  string  $id  The ID of the prefecture record
     * @return JsonResponse
     */
    public function destroy(PrefectureRequests $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = PrefectureInput::fromRequest($requests);
        $data = $this->prefectureService->destroy($input, $tenant_name, $id);

        //
        return $this->prefectureInterface->destroy($requests, $id, $data);
    }

    /**
     * Import prefecture data from a CSV file and store them in bulk.
     *
     * Validates each row and returns any validation errors.
     * If valid, performs bulk import to the tenant's database.
     *
     * @param  string  $tenant_name  The tenant schema name
     * @return JsonResponse
     */
    public function import_prefecture(PrefectureRequests $requests, string $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $path = [];
        // Single file upload
        if (! is_array($requests->file('import'))) {
            $file = $requests->file('import');
            $uploaded_json = $this->upload($file, 'imports/prefectures', disk: DISK::BACKEND->value, bypassSqlite: true);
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
            $csv = $this->parseCsv($csv_file, Prefecture::class);
            $rules = $this->getCsvRules(Prefecture::class);
            $errors = [];
            $rowNumber = 2; // Assuming header is row 1
            if ($csv) {
                $rules = $this->getCsvRules(Prefecture::class);
                foreach ($csv as $record) {
                    $validator = validator($record, $rules);

                    if ($validator->fails()) {
                        $errors[$rowNumber] = $validator->errors()->toArray();
                    } else {
                        $input = PrefectureInput::fromArray(array_merge($record));
                        if (! $input instanceof PrefectureInput) {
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
        $imported = $this->prefectureService->bulk_import($catData);

        return $this->prefectureInterface->import_prefecture($requests, $imported);
    }
}
