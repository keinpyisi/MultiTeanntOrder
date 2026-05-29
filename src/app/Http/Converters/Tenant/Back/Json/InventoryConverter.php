<?php

namespace App\Http\Converters\Tenant\Back\Json;

use App\Http\Interfaces\Tenant\Back\Json\InventoryInterface;
use App\Http\Requests\Tenant\Back\Json\InventoryRequest;
use App\Http\Traits\UtalityTraits;
use App\Support\PerformanceProfiler;
use Exception;
use Symfony\Component\HttpFoundation\Response;

class InventoryConverter implements InventoryInterface
{
    use UtalityTraits;

    private InventoryRequest $requests;

    /**
     * Constructor for the InventoryConverter.
     *
     * @param  InventoryRequest  $requests  The request instance for inventory operations.
     */
    public function __construct(InventoryRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->requests = $requests;
    }

    /**
     * {@inheritdoc}
     */
    public function index(InventoryRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->send_api(Response::HTTP_OK, $data);
        //
    }

    /**
     * {@inheritdoc}
     */
    public function store(InventoryRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_CREATED, $data);
        //
    }

    /**
     * {@inheritdoc}
     */
    public function show(InventoryRequest $requests, string $id, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
        //
    }

    /**
     * {@inheritdoc}
     */
    public function update(InventoryRequest $requests, string $id, $data)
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
    public function destroy(InventoryRequest $requests, string $id, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_CREATED, $data);
    }
}
