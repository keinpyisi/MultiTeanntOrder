<?php

namespace App\Http\Services\Tenant\Back\Json;

use App\Http\Controllers\Controller;
use App\Http\Inputs\SupplierInput;
use App\Http\Repositories\Tenant\Back\Json\SupplierRepository;
use App\Support\PerformanceProfiler;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SupplierService extends Controller
{
    protected $repository;

    public function __construct(SupplierRepository $repository)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->repository = $repository;
    }

    public function index(SupplierInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->index($inputs);
    }

    public function store(SupplierInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->store($inputs);
    }

    public function show(SupplierInput $inputs, $tenant_name, $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->show($inputs, $tenant_name, $id);
    }

    public function update(SupplierInput $inputs, $tenant_name, $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->update($inputs, $tenant_name, $id);
    }

    public function destroy(SupplierInput $inputs, $tenant_name, $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->destroy($inputs, $tenant_name, $id);
    }

    // public function bulk_import(array $data)
    // {
    //   return $this->repository->bulk_import($data);
    // }
    /**
     * Export categories with parent/child names as CSV.
     */
    public function exportCsv(SupplierInput $data): StreamedResponse
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->exportCsv($data);
    }

    /**
     * Get suppliers by an array of supplier keys.
     *
     * @return Collection
     */
    public function getBySupplierKeys(SupplierInput $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->getBySupplierKeys($data);
    }

    // Get All Supplier Permissions
    public function getAllSupplierPermissions()
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->getAllSupplierPermissions();
    }

    /**
     * @return array<int, array{supplier_id: int, supplier_name: string}>
     */
    public function honbuParentOptions(?int $excludeSupplierId = null): array
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->honbuParentOptions($excludeSupplierId);
    }
}
