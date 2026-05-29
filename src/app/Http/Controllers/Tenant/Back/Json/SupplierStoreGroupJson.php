<?php

namespace App\Http\Controllers\Tenant\Back\Json;

use App\Enums\DISK;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Inputs\SupplierStoreGroupInput;
use App\Http\Services\Tenant\Back\Json\SupplierStoreGroupService;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\SupplierStoreGroup;
use App\Support\PerformanceProfiler;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SupplierStoreGroupJson extends Controller
{
    use UtalityTraits;

    private SupplierStoreGroupService $service;

    public function __construct(SupplierStoreGroupService $service)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->service = $service;
    }

    /**
     * Display a listing of supplier store groups.
     *
     * @return JsonResponse
     */
    public function index(Request $request)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $input = SupplierStoreGroupInput::fromRequest($request);
        $data = $this->service->index($input);

        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * Store a newly created supplier store group in storage.
     *
     * @return JsonResponse
     */
    public function store(Request $request)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        if (! has_any_permission([Permission::EDIT_SUPPLIER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $input = SupplierStoreGroupInput::fromRequest($request);
        $data = $this->service->store($input);

        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_CREATED, $data);
    }

    /**
     * Display the specified supplier store group.
     *
     * @param  string  $id  SupplierStoreGroup ID
     * @return JsonResponse
     */
    public function show(Request $request, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $input = SupplierStoreGroupInput::fromRequest($request);
        $data = $this->service->show($input, $tenant_name, $id);

        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * Update the specified supplier store group in storage.
     *
     * @param  string  $id  SupplierStoreGroup ID
     * @return JsonResponse
     */
    public function update(Request $request, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        if (! has_any_permission([Permission::EDIT_SUPPLIER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $input = SupplierStoreGroupInput::fromRequest($request);
        $data = $this->service->update($input, $tenant_name, $id);

        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_CREATED, $data);
    }

    /**
     * Remove the specified supplier store group from storage.
     *
     * @param  string  $id  SupplierStoreGroup ID
     * @return JsonResponse
     */
    public function destroy(Request $request, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        if (! has_any_permission([Permission::EDIT_SUPPLIER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $input = SupplierStoreGroupInput::fromRequest($request);
        $data = $this->service->destroy($input, $tenant_name, $id);

        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_CREATED, $data);
    }

    /**
     * Import supplier store group data from a CSV file.
     *
     * @return JsonResponse
     */
    public function import_supplier_store_group(Request $request, string $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        if (! has_any_permission([Permission::EDIT_SUPPLIER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $path = [];

        // Single file upload
        if (! is_array($request->file('import_supplier_store_group'))) {
            $file = $request->file('import_supplier_store_group');
            $uploaded_json = $this->upload($file, 'imports/supplier_store_groups', disk: DISK::BACKEND->value, bypassSqlite: true);

            if (
                is_array($uploaded_json) &&
                isset($uploaded_json['path']) &&
                is_string($uploaded_json['path']) &&
                ! empty($uploaded_json['path'])
            ) {
                $path[] = $uploaded_json['path'];
            }
        }

        $allData = [];

        foreach ($path as $csv_file) {
            $csv = $this->parseCsv($csv_file, SupplierStoreGroup::class);

            if ($csv) {
                $allData = array_merge($allData, $csv);
            } else {
                return $this->error_send(422, new Exception('CSVファイルの解析に失敗しました。'));
            }
        }

        $preview = $request->input('preview', false);
        $data = $this->service->bulk_import($allData, $preview);

        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        if ($preview) {
            return $this->send_api(Response::HTTP_OK, $data);
        }

        return $this->send_api(Response::HTTP_CREATED, $data);
    }

    /**
     * Export supplier store groups as CSV.
     *
     * @return StreamedResponse | JsonResponse
     */
    public function exportCsv(Request $request)
    {
        set_time_limit(180);
        $profiler = PerformanceProfiler::trace(__METHOD__);

        if (! has_any_permission([Permission::VIEW_SUPPLIER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $input = SupplierStoreGroupInput::fromRequest($request);

        return $this->service->exportCsv($input);
    }
}
