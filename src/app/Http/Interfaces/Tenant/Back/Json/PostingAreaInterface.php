<?php

namespace App\Http\Interfaces\Tenant\Back\Json;

use App\Http\Requests\Tenant\Back\Json\PostingAreaRequest;
use Illuminate\Http\JsonResponse;

interface PostingAreaInterface
{
    /**
     * Display a listing of posting area records.
     *
     * @param  PostingAreaRequest  $requests  The request providing validation or context.
     * @param  mixed  $data  The data to be returned.
     * @return JsonResponse
     */
    public function index(PostingAreaRequest $requests, $data);

    /**
     * Store a newly created posting area.
     *
     * @param  PostingAreaRequest  $requests  The request containing input data.
     * @param  mixed  $data  The result of the creation or an Exception instance.
     * @return JsonResponse
     */
    public function store(PostingAreaRequest $requests, $data);

    /**
     * Display a specific posting area by ID.
     *
     * @param  PostingAreaRequest  $requests  The request instance.
     * @param  string  $id  The posting area ID.
     * @param  mixed  $data  The retrieved data or Exception.
     * @return JsonResponse
     */
    public function show(PostingAreaRequest $requests, string $id, $data);

    /**
     * Update a specific posting area by ID.
     *
     * @param  PostingAreaRequest  $requests  The request with updated data.
     * @param  string  $id  The posting area ID.
     * @param  mixed  $data  The result of the update or Exception.
     * @return JsonResponse
     */
    public function update(PostingAreaRequest $requests, string $id, $data);

    /**
     * Remove a specific posting area by ID.
     *
     * @param  PostingAreaRequest  $requests  The request instance.
     * @param  string  $id  The posting area ID.
     * @param  mixed  $data  The result of the deletion or Exception.
     * @return JsonResponse
     */
    public function destroy(PostingAreaRequest $requests, string $id, $data);

    /**
     * Import posting area data in bulk.
     *
     * @param  PostingAreaRequest  $requests  The request containing import parameters.
     * @param  mixed  $data  The result of the import or Exception.
     * @return JsonResponse
     */
    public function import_posting(PostingAreaRequest $requests, $data);
}
