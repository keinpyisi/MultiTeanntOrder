<?php

namespace App\Http\Interfaces\Tenant\Back\Json;

use App\Http\Requests\Tenant\Back\Json\ImageRequest;
use Illuminate\Http\JsonResponse;

interface ImageInterface
{
    /**
     * Display a listing of image records.
     *
     * @param  ImageRequest  $requests  The request providing validation or context.
     * @param  mixed  $data  The image data to return.
     * @return JsonResponse
     */
    public function index(ImageRequest $requests, $data);

    /**
     * Store a newly created image.
     *
     * @param  ImageRequest  $requests  The request instance.
     * @param  mixed  $data  The result of the operation or Exception.
     * @return JsonResponse
     */
    public function store(ImageRequest $requests, $data);

    /**
     * Display a specific image by ID.
     *
     * @param  ImageRequest  $requests  The request instance.
     * @param  string  $id  The image ID.
     * @param  mixed  $data  The retrieved data or Exception.
     * @return JsonResponse
     */
    public function show(ImageRequest $requests, string $id, $data);

    /**
     * Update a specific image by ID.
     *
     * @param  ImageRequest  $requests  The request containing updated data.
     * @param  string  $id  The image ID.
     * @param  mixed  $data  The updated image data or Exception.
     * @return JsonResponse
     */
    public function update(ImageRequest $requests, string $id, $data);

    /**
     * Delete a specific image by ID.
     *
     * @param  ImageRequest  $requests  The request instance.
     * @param  string  $id  The image ID.
     * @param  mixed  $data  The result or Exception.
     * @return JsonResponse
     */
    public function destroy(ImageRequest $requests, string $id, $data);
}
