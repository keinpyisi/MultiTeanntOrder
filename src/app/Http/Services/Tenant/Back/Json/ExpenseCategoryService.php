<?php

namespace App\Http\Services\Tenant\Back\Json;

use App\Http\Controllers\Controller;
use App\Http\Inputs\ExpenseCategoryInput;
use App\Http\Repositories\Tenant\Back\Json\ExpenseCategoryRepository;
use App\Support\PerformanceProfiler;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExpenseCategoryService extends Controller
{
    protected $repository;

    public function __construct(ExpenseCategoryRepository $repository)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->repository = $repository;
    }

    public function index(ExpenseCategoryInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->index($inputs);
    }

    public function store(ExpenseCategoryInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->store($inputs);
    }

    public function show(ExpenseCategoryInput $inputs, $tenant_name, $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->show($inputs, $tenant_name, $id);
    }

    public function update(ExpenseCategoryInput $inputs, $tenant_name, $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->update($inputs, $tenant_name, $id);
    }

    public function destroy(ExpenseCategoryInput $inputs, $tenant_name, $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->destroy($inputs, $tenant_name, $id);
    }

    public function bulk_import(array $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->bulk_import($data);
    }

    /**
     * Export categories with parent/child names as CSV.
     */
    public function exportCsv(ExpenseCategoryInput $inputs): StreamedResponse
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->exportCsv($inputs);
    }

    public function getMonthlyCostByCategory(ExpenseCategoryInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->getMonthlyCostByCategory($inputs);
    }

    public function getMonthlyCostByProductMainCategoryId(ExpenseCategoryInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->getMonthlyCostByProductMainCategoryId($inputs);
    }

    public function summarize(ExpenseCategoryInput $input, string $type = 'category'): array
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        // リポジトリ側で buildBaseQuery / tax / cache まで全部やる
        return $this->repository->summarizeWithCache($input, $type);
    }
}
