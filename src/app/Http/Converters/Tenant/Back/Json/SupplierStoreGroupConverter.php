<?php

namespace App\Http\Converters\Tenant\Back\Json;

use App\Http\Traits\UtalityTraits;
use App\Support\PerformanceProfiler;
use Exception;
use Symfony\Component\HttpFoundation\Response;

class SupplierStoreGroupConverter
{
    use UtalityTraits;

    /**
     * Convert index response.
     */
    public function index($data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * Convert store response.
     */
    public function store($data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_CREATED, $data);
    }

    /**
     * Convert show response.
     */
    public function show(string $id, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    /**
     * Convert update response.
     */
    public function update(string $id, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_CREATED, $data);
    }

    /**
     * Convert destroy response.
     */
    public function destroy(string $id, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_CREATED, $data);
    }

    /**
     * Convert bulk import response.
     */
    public function bulk_import($data, bool $preview = false)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        if ($preview) {
            return $this->send_api(Response::HTTP_OK, $data);
        }

        return $this->send_api(Response::HTTP_CREATED, $data);
    }
}
