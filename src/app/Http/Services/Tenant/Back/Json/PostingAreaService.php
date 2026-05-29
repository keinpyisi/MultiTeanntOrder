<?php

namespace App\Http\Services\Tenant\Back\Json;

use App\Http\Controllers\Controller;
use App\Http\Inputs\PostingAreaInput;
use App\Http\Repositories\Tenant\Back\Json\PostingAreaRepository;
use App\Support\PerformanceProfiler;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PostingAreaService extends Controller
{
    protected $repository;

    public function __construct(PostingAreaRepository $repository)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->repository = $repository;
    }

    public function index(PostingAreaInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->index($inputs);
    }

    public function store(PostingAreaInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->store($inputs);
    }

    public function show(PostingAreaInput $inputs, $tenant_name, $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->show($inputs, $tenant_name, $id);
    }

    public function update(PostingAreaInput $inputs, $tenant_name, $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->update($inputs, $tenant_name, $id);
    }

    public function destroy(PostingAreaInput $inputs, $tenant_name, $id)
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
     * Export PostingArea records (with Prefecture and City names) as CSV.
     */
    public function exportCsv(PostingAreaInput $inputs): StreamedResponse
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->exportCsv($inputs);
    }
}
