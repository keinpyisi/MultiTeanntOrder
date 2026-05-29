<?php

namespace App\Http\Services\Tenant\Back\Json;

use App\Http\Controllers\Controller;
use App\Http\Inputs\StatusInput;
use App\Http\Repositories\Tenant\Back\Json\StatusRepository;
use App\Support\PerformanceProfiler;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StatusService extends Controller
{
    protected $repository;

    public function __construct(StatusRepository $repository)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->repository = $repository;
    }

    public function index(StatusInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->index($inputs);
    }

    public function store(StatusInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->store($inputs);
    }

    public function show(StatusInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->show($inputs, $tenant_name, $id);
    }

    public function update(StatusInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->update($inputs, $tenant_name, $id);
    }

    public function destroy(StatusInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->destroy($inputs, $tenant_name, $id);
    }

    /**
     * Bulk import categories with duplicate check.
     *
     * @return array|Exception
     */
    public function bulk_import(array $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->bulk_import($data);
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
    public function exportCsv(StatusInput $inputs): StreamedResponse
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->exportCsv($inputs);
    }
}
