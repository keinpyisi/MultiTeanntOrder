<?php

namespace App\Http\Converters\Tenant\Back\Json;

use App\Http\Interfaces\Tenant\Back\Json\ProductMainCategoryInterface;
use App\Http\Requests\Tenant\Back\Json\ProductMainCategoryRequest;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\ProductMainCategory;
use App\Support\PerformanceProfiler;
use Carbon\Carbon;
use Exception;
use Symfony\Component\HttpFoundation\Response;

class ProductMainCategoryConverter implements ProductMainCategoryInterface
{
    use UtalityTraits;

    private ProductMainCategoryRequest $requests;

    /**
     * Constructor for the ProductMainCategoryConverter.
     *
     * @param  ProductMainCategoryRequest  $requests  The request instance for category operations.
     */
    public function __construct(ProductMainCategoryRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->requests = $requests;
    }

    /**
     * {@inheritdoc}
     */
    public function index(ProductMainCategoryRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $latestUpdatedAt = ProductMainCategory::max('updated_at');
        $version = $latestUpdatedAt ? Carbon::parse($latestUpdatedAt)->timestamp : 1;
        $data['version'] = $version;

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function store(ProductMainCategoryRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_CREATED, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function show(ProductMainCategoryRequest $requests, string $id, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        // No need to fetch version for single record queries - saves 1 DB query
        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function update(ProductMainCategoryRequest $requests, string $id, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        // Invoice と同じく 201 を返却（パターン踏襲）
        return $this->send_api(Response::HTTP_CREATED, $data);
    }

    /**
     * {@inheritdoc}
     */
    public function destroy(ProductMainCategoryRequest $requests, string $id, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        // ここも Invoice と同じく 201 を使用
        return $this->send_api(Response::HTTP_CREATED, $data);
    }
}
