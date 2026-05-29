<?php

namespace App\Http\Services\Tenant\Back\Json;

use App\Http\Inputs\SupplierStoreGroupInput;
use App\Http\Repositories\Tenant\Back\Json\SupplierStoreGroupRepository;
use App\Models\Tenant\Back\SupplierStoreGroup;
use App\Support\PerformanceProfiler;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SupplierStoreGroupService
{
    protected $repository;

    public function __construct(SupplierStoreGroupRepository $repository)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->repository = $repository;
    }

    /**
     * Retrieve a paginated listing of supplier store groups with optional search and sort.
     *
     * @return LengthAwarePaginator|Exception
     */
    public function index(SupplierStoreGroupInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->index($inputs);
    }

    /**
     * Create a new supplier store group with optional store assignments.
     *
     * @return array|Exception
     */
    public function store(SupplierStoreGroupInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->store($inputs);
    }

    /**
     * Retrieve a specific supplier store group by ID.
     *
     * @return SupplierStoreGroup|Exception
     */
    public function show(SupplierStoreGroupInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->show($inputs, $tenant_name, $id);
    }

    /**
     * Update an existing supplier store group by ID.
     *
     * @return array|Exception
     */
    public function update(SupplierStoreGroupInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->update($inputs, $tenant_name, $id);
    }

    /**
     * Soft delete a supplier store group by setting its delete flag.
     *
     * @return array|Exception
     */
    public function destroy(SupplierStoreGroupInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->destroy($inputs, $tenant_name, $id);
    }

    /**
     * Bulk import supplier store groups with duplicate check.
     *
     * @return array|Exception
     */
    public function bulk_import(array $data, bool $preview = false)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->bulk_import($data, $preview);
    }

    /**
     * Export filtered supplier store groups as a CSV file.
     *
     *
     * @throws \Throwable If the export fails
     */
    public function exportCsv(SupplierStoreGroupInput $inputs): StreamedResponse
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->exportCsv($inputs);
    }
}
