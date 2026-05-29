<?php

namespace App\Http\Services\Tenant\Back\Json;

use App\Http\Inputs\CityInput;
use App\Http\Repositories\Tenant\Back\Json\CityRepository;
use App\Models\Tenant\Back\City;
use App\Support\PerformanceProfiler;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class CityService
{
    protected $repository;

    public function __construct(CityRepository $repository)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->repository = $repository;
    }

    /**
     * Retrieve a paginated list of cities with optional search and sorting.
     *
     * Repository
     *
     * @return LengthAwarePaginator|Exception
     */
    public function index(CityInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->index($inputs);
    }

    /**
     * Store a newly created city.
     *
     * Repository
     *
     * @return array|Exception
     */
    public function store(CityInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->store($inputs);
    }

    /**
     * Display the specified city along with its prefecture.
     *
     * Repository
     *
     * @return City|Exception
     */
    public function show(CityInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->show($inputs, $tenant_name, $id);
    }

    /**
     * Update the specified city.
     *
     * Repository
     *
     * @return array|Exception
     */
    public function update(CityInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->update($inputs, $tenant_name, $id);
    }

    /**
     * Soft delete the specified city.
     *
     * Repository
     *
     * @return array|Exception
     */
    public function destroy(CityInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->destroy($inputs, $tenant_name, $id);
    }

    /**
     * Bulk import city records with automatic prefecture creation if missing.
     *
     * Repository
     *
     * @return array|Exception
     */
    public function bulk_import(array $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->bulk_import($data);
    }
}
