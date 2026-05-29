<?php

namespace App\Http\Services\Tenant\Back\Json;

use App\Http\Inputs\ImageInput;
use App\Http\Repositories\Tenant\Back\Json\ImageRepository;
use App\Http\Traits\PatternTraits;
use App\Http\Traits\UtalityTraits;

class ImageService
{
    use PatternTraits;
    use UtalityTraits;

    protected $repository;

    public function __construct(ImageRepository $repository)
    {
        $this->repository = $repository;
    }

    public function index(ImageInput $inputs)
    {
        return $this->repository->index($inputs);
    }

    public function store(ImageInput $inputs)
    {
        return $this->repository->store($inputs);
    }

    public function show(ImageInput $inputs)
    {
        return $this->repository->show($inputs);
    }

    public function update(ImageInput $inputs)
    {
        return $this->repository->update($inputs);
    }

    public function destroy(ImageInput $inputs)
    {
        return $this->repository->destroy($inputs);
    }
}
