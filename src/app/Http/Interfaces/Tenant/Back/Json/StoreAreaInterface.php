<?php

namespace App\Http\Interfaces\Tenant\Back\Json;

use App\Http\Requests\Tenant\Back\Json\StoreAreaRequest;
use Illuminate\Http\JsonResponse;

interface StoreAreaInterface
{
    /**
     * Display a listing of store area records.
     *
     * @param  StoreAreaRequest  $requests  The request providing context or validation.
     * @param  mixed  $data  The data to return.
     * @return JsonResponse
     */
    public function index(StoreAreaRequest $requests, $data);

    /**
     * Store a newly created store area record.
     *
     * @param  StoreAreaRequest  $requests  The request containing data to store.
     * @param  mixed  $data  The result or Exception.
     * @return JsonResponse
     */
    public function store(StoreAreaRequest $requests, $data);

    /**
     * Display a specific store area by ID.
     *
     * @param  StoreAreaRequest  $requests  The request instance.
     * @param  string  $id  The store area ID.
     * @param  mixed  $data  The retrieved data or Exception.
     * @return JsonResponse
     */
    public function show(StoreAreaRequest $requests, string $id, $data);

    /**
     * Update a specific store area by ID.
     *
     * @param  StoreAreaRequest  $requests  The request containing updated data.
     * @param  string  $id  The store area ID.
     * @param  mixed  $data  The updated data or Exception.
     * @return JsonResponse
     */
    public function update(StoreAreaRequest $requests, string $id, $data);

    /**
     * Delete a specific store area by ID.
     *
     * @param  StoreAreaRequest  $requests  The request instance.
     * @param  string  $id  The store area ID.
     * @param  mixed  $data  The deletion result or Exception.
     * @return JsonResponse
     */
    public function destroy(StoreAreaRequest $requests, string $id, $data);

    /**
     * Import store area records in bulk.
     *
     * @param  StoreAreaRequest  $requests  The request instance with import parameters.
     * @param  mixed  $data  The result of the import or Exception.
     * @return JsonResponse
     */
    public function import_area(StoreAreaRequest $requests, $data);
}
