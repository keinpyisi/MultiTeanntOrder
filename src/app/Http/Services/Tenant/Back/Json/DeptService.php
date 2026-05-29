<?php

namespace App\Http\Services\Tenant\Back\Json;

use App\Http\Inputs\DeptInput;
use App\Http\Repositories\Tenant\Back\Json\DeptRepository;
use App\Models\Tenant\Back\Dept;
use App\Support\PerformanceProfiler;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DeptService
{
    protected $repository;

    public function __construct(DeptRepository $repository)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->repository = $repository;
    }

    /**
     * Retrieve a paginated listing of categories with optional search and sort.
     *
     * Repository
     *
     * @return LengthAwarePaginator|Exception
     */
    public function index(DeptInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->index($inputs);
    }

    /**
     * Create a new category with optional relationship.
     *
     * Repository
     *
     * @return array|Exception
     */
    public function store(DeptInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->store($inputs);
    }

    /**
     * Retrieve a specific dept by ID.
     *
     * Repository
     *
     * @return Dept|Exception
     */
    public function show(DeptInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->show($inputs, $tenant_name, $id);
    }

    /**
     * Update an existing dept by ID.
     *
     * Repository
     *
     * @return array|Exception
     */
    public function update(DeptInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->update($inputs, $tenant_name, $id);
    }

    /**
     * Soft delete a category by setting its delete flag.
     *
     * Repository
     *
     * @return array|Exception
     */
    public function destroy(DeptInput $inputs, string $tenant_name, string $id)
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
    public function exportCsv(DeptInput $inputs): StreamedResponse
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->exportCsv($inputs);
    }
}
