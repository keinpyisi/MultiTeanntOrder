<?php

namespace App\Http\Interfaces\Tenant\Back\Json;

use App\Http\Requests\Tenant\Back\Json\StatusRequest;
use Illuminate\Http\JsonResponse;

interface StatusInterface
{
    /**
     * Display a listing of status records.
     *
     * @param  StatusRequest  $requests  The request providing validation or context.
     * @param  mixed  $data  The data to return.
     * @return JsonResponse
     */
    public function index(StatusRequest $requests, $data);

    /**
     * Store a newly created status record.
     *
     * @param  StatusRequest  $requests  The request containing input data.
     * @param  mixed  $data  The result of the creation or an Exception.
     * @return JsonResponse
     */
    public function store(StatusRequest $requests, $data);

    /**
     * Display a specific status record by ID.
     *
     * @param  StatusRequest  $requests  The request instance.
     * @param  string  $id  The status ID.
     * @param  mixed  $data  The retrieved data or Exception.
     * @return JsonResponse
     */
    public function show(StatusRequest $requests, string $id, $data);

    /**
     * Update a specific status record by ID.
     *
     * @param  StatusRequest  $requests  The request containing updated data.
     * @param  string  $id  The status ID.
     * @param  mixed  $data  The updated data or Exception.
     * @return JsonResponse
     */
    public function update(StatusRequest $requests, string $id, $data);

    /**
     * Delete a specific status record by ID.
     *
     * @param  StatusRequest  $requests  The request instance.
     * @param  string  $id  The status ID.
     * @param  mixed  $data  The result of deletion or Exception.
     * @return JsonResponse
     */
    public function destroy(StatusRequest $requests, string $id, $data);

    /**
     * Import categories from an external source.
     *
     * @param  StatusRequest  $requests  The request instance containing import parameters.
     * @param  mixed  $data  The result of the import operation or an Exception instance.
     * @return JsonResponse Standardized API response with import result or error.
     */
    public function import_status(StatusRequest $requests, $data);
}
