<?php

namespace App\Http\Converters\Tenant\Back\Json;

use App\Http\Interfaces\Tenant\Back\Json\InvoiceInterface;
use App\Http\Requests\Tenant\Back\Json\InvoiceRequest;
use App\Http\Traits\UtalityTraits;
use App\Support\PerformanceProfiler;
use Exception;
use Symfony\Component\HttpFoundation\Response;

class InvoiceConverter implements InvoiceInterface
{
    use UtalityTraits;

    private InvoiceRequest $requests;

    /**
     * Constructor for the InvoiceConverter.
     *
     * @param  InvoiceRequest  $requests  The request instance for invoice operations.
     */
    public function __construct(InvoiceRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->requests = $requests;
        //
    }

    /**
     * {@inheritdoc}
     */
    public function index(InvoiceRequest $requests, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->send_api(Response::HTTP_OK, $data);
        //
    }

    /**
     * {@inheritdoc}
     */
    public function store(InvoiceRequest $requests, $data)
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
    public function show(InvoiceRequest $requests, string $id, $data)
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
    public function update(InvoiceRequest $requests, string $id, $data)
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
    public function destroy(InvoiceRequest $requests, string $id, $data)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_CREATED, $data);
    }
}
