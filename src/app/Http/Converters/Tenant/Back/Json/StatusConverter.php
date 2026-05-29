<?php

namespace App\Http\Converters\Tenant\Back\Json;

use App\Http\Interfaces\Tenant\Back\Json\StatusInterface;
use App\Http\Requests\Tenant\Back\Json\StatusRequest;
use App\Http\Traits\UtalityTraits;
use App\Support\PerformanceProfiler;
use Exception;
use Symfony\Component\HttpFoundation\Response;

class StatusConverter implements StatusInterface
{
    use UtalityTraits;

    private StatusRequest $requests;

    /**
     * Constructor for the StatusConverter.
     *
     * @param  StatusRequest  $requests  The request instance for status operations.
     */
    public function __construct(StatusRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->requests = $requests;
        //
    }

    /**
     * {@inheritdoc}
     */
    public function index(StatusRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->send_api(Response::HTTP_OK, $data);
        //
    }

    /**
     * {@inheritdoc}
     */
    public function store(StatusRequest $requests, $data)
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
    public function show(StatusRequest $requests, string $id, $data)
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
    public function update(StatusRequest $requests, string $id, $data)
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
    public function destroy(StatusRequest $requests, string $id, $data)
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
    public function import_status(StatusRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_CREATED, $data);
    }
}
