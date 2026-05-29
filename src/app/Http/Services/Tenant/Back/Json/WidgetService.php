<?php

namespace App\Http\Services\Tenant\Back\Json;

use App\Http\Controllers\Controller;
use App\Http\Inputs\WidgetInput;
use App\Http\Repositories\Tenant\Back\Json\WidgetRepository;
use App\Support\PerformanceProfiler;

class WidgetService extends Controller
{
    protected $repository;

    public function __construct(WidgetRepository $repository)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->repository = $repository;
    }

    public function index(WidgetInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->index($inputs);
    }

    public function store(WidgetInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->store($inputs);
    }

    public function show(WidgetInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->show($inputs, $tenant_name, $id);
    }

    public function update(WidgetInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->update($inputs);
    }

    public function destroy(WidgetInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->destroy($inputs);
    }

    public function get_selected(WidgetInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->get_selected($inputs);
    }

    public function activity_index(WidgetInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->activity_index($inputs);
    }

    /**
     * Handle dashboard metric requests with optional duration.
     */
    public function getMetrics(WidgetInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->getMetrics($inputs);
    }

    /**
     * Return all Metrics capable to calculate
     */
    public function getMetricsList()
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->getMetricsList();
    }

    /**
     * Proxy for cart modal main category usage endpoint.
     */
    public function mainCategoryUsage(WidgetInput $inputs): array
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->mainCategoryUsage($inputs);
    }
}
