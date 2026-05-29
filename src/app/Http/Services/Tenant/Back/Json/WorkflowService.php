<?php

namespace App\Http\Services\Tenant\Back\Json;

use App\Http\Controllers\Controller;
use App\Http\Inputs\WorkflowInput;
use App\Http\Repositories\Tenant\Back\Json\WorkflowRepository;
use App\Support\PerformanceProfiler;

class WorkflowService extends Controller
{
    protected $repository;

    public function __construct(WorkflowRepository $repository)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->repository = $repository;
    }

    public function index(WorkflowInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->index($inputs);
    }

    public function store(WorkflowInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->store($inputs);
    }

    public function show(WorkflowInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->show($id);
    }

    public function update(WorkflowInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->update($inputs, $id);
    }

    public function destroy(WorkflowInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->destroy($id);
    }

    public function getRejectedStatusIds(): array
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->getRejectedStatusIds();
    }
}
