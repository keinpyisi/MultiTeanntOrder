<?php

namespace App\Http\Controllers\Tenant\Back\Json;

use App\Http\Controllers\Controller;
use App\Http\Inputs\ImageInput;
use App\Http\Interfaces\Tenant\Back\Json\ImageInterface;
use App\Http\Requests\Tenant\Back\Json\ImageRequest;
use App\Http\Services\Tenant\Back\Json\ImageService;
use App\Http\Traits\UtalityTraits;

class ImageJson extends Controller
{
    use UtalityTraits;

    private ImageService $imageService;

    private ImageInterface $imageInterface;

    public function __construct(ImageService $imageService, ImageInterface $imageInterface)
    {
        $this->imageService = $imageService;
        $this->imageInterface = $imageInterface;
    }

    public function index(ImageRequest $requests, $tenant_name)
    {
        $inputs = ImageInput::fromRequest($requests);
        $data = $this->imageService->index($inputs);

        return $this->imageInterface->index($requests, $data);
    }

    public function store(ImageRequest $requests, $tenant_name)
    {
        $inputs = ImageInput::fromRequest($requests);
        $data = $this->imageService->store($inputs);

        return $this->imageInterface->store($requests, $data);
    }

    public function show(ImageRequest $requests, $tenant_name, $id)
    {
        $inputs = ImageInput::fromRequest($requests);
        $inputs->image_id = (int) $id;
        $data = $this->imageService->show($inputs);

        return $this->imageInterface->show($requests, $id, $data);
    }

    public function update(ImageRequest $requests, $tenant_name, $id)
    {
        $inputs = ImageInput::fromRequest($requests);
        $inputs->image_id = (int) $id;
        $data = $this->imageService->update($inputs);

        return $this->imageInterface->update($requests, $id, $data);
    }

    public function destroy(ImageRequest $requests, $tenant_name, $id)
    {
        $inputs = ImageInput::fromRequest($requests);
        $inputs->image_id = (int) $id;
        $data = $this->imageService->destroy($inputs);

        return $this->imageInterface->destroy($requests, $id, $data);
    }
}
