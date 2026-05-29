<?php

namespace App\Http\Services\Tenant\Back\Json;

use App\Http\Controllers\Controller;
use App\Http\Inputs\InventoryInput;
use App\Http\Repositories\Tenant\Back\Json\InventoryRepository;
use App\Support\PerformanceProfiler;

class InventoryService extends Controller
{
    protected $repository;

    public function __construct(InventoryRepository $repository)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->repository = $repository;
    }

    public function index(InventoryInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->index($inputs);
    }

    public function store(InventoryInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->store($inputs);
    }

    public function show(InventoryInput $inputs, $tenant_name, $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->show($inputs, $tenant_name, $id);
    }

    public function update(InventoryInput $inputs, $tenant_name, $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->update($inputs, $tenant_name, $id);
    }

    public function destroy(InventoryInput $inputs, $tenant_name, $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->destroy($inputs, $tenant_name, $id);
    }

    // // If you want, you can add other methods like bulkImport here too
    // public function bulkImport(array $data)
    // {
    //   return $this->repository->bulk_import($data);
    // }
}
