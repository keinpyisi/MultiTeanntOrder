<?php

namespace App\Http\Services\Tenant\Back\Json;

use App\Http\Controllers\Controller;
use App\Http\Inputs\DeliveryInput;
use App\Http\Repositories\Tenant\Back\Json\DeliveryRepository;
use App\Support\PerformanceProfiler;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DeliveryService extends Controller
{
    protected $repository;

    public function __construct(DeliveryRepository $repository)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->repository = $repository;
    }

    public function index(DeliveryInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->index($inputs);
    }

    public function store(DeliveryInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->store($inputs);
    }

    public function show(DeliveryInput $inputs, $tenant_name, $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->show($inputs, $tenant_name, $id);
    }

    public function update(DeliveryInput $inputs, $tenant_name, $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->update($inputs, $tenant_name, $id);
    }

    public function destroy(DeliveryInput $inputs, $tenant_name, $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->destroy($inputs, $tenant_name, $id);
    }

    public function delivery_time_store(DeliveryInput $inputs, $tenant_name, $delivery_id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->delivery_time_store($inputs, $tenant_name, $delivery_id);
    }

    /**
     * Display a listing of the deliveries.
     *
     * @return LengthAwarePaginator|Exception
     */
    public function delivery_time_index(DeliveryInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->delivery_time_index($inputs);
    }

    public function delivery_time_show(DeliveryInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->delivery_time_show($inputs, $tenant_name, $id);
    }

    public function delivery_time_update(DeliveryInput $inputs, $tenant_name, $time_id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->delivery_time_update($inputs, $tenant_name, $time_id);
    }

    public function delivery_time_delete(DeliveryInput $inputs, $tenant_name, $time_id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->delivery_time_delete($inputs, $tenant_name, $time_id);
    }

    public function bulk_import(array $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->bulk_import($data);
    }

    public function bulk_import_time(array $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->bulk_import_time($data);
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
     *
     * @throws \Throwable If the export fails
     */
    public function exportCsv(DeliveryInput $inputs): StreamedResponse
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->exportCsv($inputs);
    }

    /**
     * Export categories with parent/child names as CSV.
     */
    public function exportCsvTime(DeliveryInput $inputs): StreamedResponse
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->exportCsvTime($inputs);
    }
}
