<?php

namespace App\Http\Controllers\Tenant\Back\Json;

use App\Enums\DISK;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Inputs\CityInput;
use App\Http\Interfaces\Tenant\Back\Json\CityInterface;
use App\Http\Requests\Tenant\Back\Json\CityRequest;
use App\Http\Services\Tenant\Back\Json\CityService;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\City;
use App\Support\PerformanceProfiler;
use Exception;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Class CityJson
 *
 * Handles JSON-based CRUD and CSV import operations for tenant-specific city data.
 */
class CityJson extends Controller
{
    use UtalityTraits;

    private CityService $cityService;

    private CityInterface $cityInterface;

    /**
     * CityJson constructor.
     */
    public function __construct(CityService $cityService, CityInterface $cityInterface)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->cityService = $cityService;
        $this->cityInterface = $cityInterface;
    }

    /**
     * Display a listing of cities.
     *
     * @return JsonResponse|\Illuminate\Http\Response
     */
    public function index(CityRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = CityInput::fromRequest($requests);
        //
        $data = $this->cityService->index($input);

        return $this->cityInterface->index($requests, $data);
    }

    /**
     * Store a new city record.
     *
     * @return JsonResponse|\Illuminate\Http\Response
     */
    public function store(CityRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = CityInput::fromRequest($requests);
        $data = $this->cityService->store($input);

        //
        return $this->cityInterface->store($requests, $data);
    }

    /**
     * Display a specific city record.
     *
     * @return JsonResponse|\Illuminate\Http\Response
     */
    public function show(CityRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = CityInput::fromRequest($requests);
        $data = $this->cityService->show($input, $tenant_name, $id);

        //
        return $this->cityInterface->show($requests, $id, $data);
    }

    /**
     * Update an existing city record.
     *
     * @return JsonResponse|\Illuminate\Http\Response
     */
    public function update(CityRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        // if (!has_any_permission([Permission::EDIT_OTHER_MASTER])) {
        //   return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        // }
        $input = CityInput::fromRequest($requests);
        $data = $this->cityService->update($input, $tenant_name, $id);

        //
        return $this->cityInterface->update($requests, $id, $data);
    }

    /**
     * Delete a city record.
     *
     * @return JsonResponse|\Illuminate\Http\Response
     */
    public function destroy(CityRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = CityInput::fromRequest($requests);
        $data = $this->cityService->destroy($input, $tenant_name, $id);

        //
        return $this->cityInterface->destroy($requests, $id, $data);
    }

    /**
     * Import cities from a CSV file.
     *
     * Parses and validates uploaded CSV, then performs bulk insert of city data.
     *
     * @return JsonResponse|\Illuminate\Http\Response
     */
    public function import_city(CityRequest $requests, string $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $path = [];
        // Single file upload
        if (! is_array($requests->file('import'))) {
            $file = $requests->file('import');
            $uploaded_json = $this->upload($file, 'imports/cities', disk: DISK::BACKEND->value, bypassSqlite: true);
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
            $csv = $this->parseCsv($csv_file, City::class);
            $rules = $this->getCsvRules(City::class);
            $errors = [];
            $rowNumber = 2; // Assuming header is row 1
            if ($csv) {
                foreach ($csv as $record) {
                    $validator = validator($record, $rules);

                    if ($validator->fails()) {
                        $errors[$rowNumber] = $validator->errors()->toArray();
                    } else {
                        $inputs[] = CityInput::fromArray($record);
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
        $imported = $this->cityService->bulk_import($inputs);

        return $this->cityInterface->import_city($requests, $imported);
    }
}
