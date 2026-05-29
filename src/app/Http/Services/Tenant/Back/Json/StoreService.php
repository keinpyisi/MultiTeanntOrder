<?php

namespace App\Http\Services\Tenant\Back\Json;

use App\Http\Inputs\StoreInput;
use App\Http\Repositories\Tenant\Back\Json\StoreGroupRepository;
use App\Http\Repositories\Tenant\Back\Json\StoreRepository;
use App\Support\PerformanceProfiler;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StoreService
{
    protected $repository;

    protected $groupRepository;

    public function __construct(StoreRepository $repository, StoreGroupRepository $groupRepository)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->repository = $repository;
        $this->groupRepository = $groupRepository;
    }

    public function index(StoreInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->index($inputs);
    }

    public function store(StoreInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->store($inputs);
    }

    public function show(StoreInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->show($inputs, $tenant_name, $id);
    }

    public function update(StoreInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->update($inputs, $tenant_name, $id);
    }

    public function destroy(StoreInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->destroy($inputs, $tenant_name, $id);
    }

    public function tenent_defined_index(StoreInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->tenent_defined_index($inputs, $tenant_name, $id);
    }

    public function tenent_defined_store(StoreInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->tenent_defined_store($inputs, $tenant_name, $id);
    }

    public function tenent_defined_destroy(StoreInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->tenent_defined_destroy($inputs, $tenant_name, $id);
    }

    public function user_store(StoreInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->user_store($inputs, $tenant_name, $id);
    }

    public function user_destroy(StoreInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->user_destroy($inputs, $tenant_name, $id);
    }

    public function approve_user_store(StoreInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->approve_user_store($inputs, $tenant_name, $id);
    }

    public function approve_user_destroy(StoreInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->approve_user_destroy($inputs, $tenant_name, $id);
    }

    public function posting_store(StoreInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->posting_store($inputs, $tenant_name, $id);
    }

    public function posting_destroy(StoreInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->posting_destroy($inputs, $tenant_name, $id);
    }

    public function group_index(StoreInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->groupRepository->index($inputs);
    }

    public function group_show(StoreInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->groupRepository->show($inputs, $tenant_name, $id);
    }

    public function group_store(StoreInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->groupRepository->store($inputs);
    }

    public function group_update(StoreInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->groupRepository->update($inputs, $tenant_name, $id);
    }

    public function group_destroy(StoreInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->groupRepository->destroy($inputs, $tenant_name, $id);
    }

    public function bulk_import(array $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->groupRepository->bulk_import($data);
    }

    public function bulk_import_store(array $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->bulk_import_store($data);
    }

    public function importStoreMainCategoryBudgetExcel(string $filePath)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->importStoreMainCategoryBudgetExcel($filePath);
    }

    /**
     * Export categories with parent/child names as CSV.
     */
    public function exportCsv(StoreInput $data): StreamedResponse
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->exportCsv($data);
    }

    public function exportCsvStore(StoreInput $data): StreamedResponse
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->exportCsvStore($data);
    }
}
