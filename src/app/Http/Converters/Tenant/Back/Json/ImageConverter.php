<?php

namespace App\Http\Converters\Tenant\Back\Json;

use App\Http\Interfaces\Tenant\Back\Json\ImageInterface;
use App\Http\Requests\Tenant\Back\Json\ImageRequest;
use App\Http\Traits\UtalityTraits;
use Exception;
use Symfony\Component\HttpFoundation\Response;

class ImageConverter implements ImageInterface
{
    use UtalityTraits;

    private ImageRequest $requests;

    public function __construct(ImageRequest $requests)
    {
        $this->requests = $requests;
    }

    public function index(ImageRequest $requests, $data)
    {
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    public function store(ImageRequest $requests, $data)
    {
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_CREATED, $data);
    }

    public function show(ImageRequest $requests, string $id, $data)
    {
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    public function update(ImageRequest $requests, string $id, $data)
    {
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }

    public function destroy(ImageRequest $requests, string $id, $data)
    {
        if ($data instanceof Exception) {
            return $this->error_send(Response::HTTP_INTERNAL_SERVER_ERROR, $data);
        }

        return $this->send_api(Response::HTTP_OK, $data);
    }
}
