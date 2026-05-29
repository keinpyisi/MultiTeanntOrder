<?php

namespace App\Http\Interfaces\Tenant\Back\Json;

use App\Http\Requests\Tenant\Back\Json\PrefectureRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

interface PrefectureInterface
{
    /**
     * Display a listing of prefecture records.
     *
     * @param  PrefectureRequests  $requests  The request providing validation or context.
     * @param  mixed  $data  The data to be returned.
     * @return JsonResponse
     */
    public function index(PrefectureRequests $requests, $data);

    /**
     * Store a newly created prefecture record.
     *
     * @param  PrefectureRequests  $requests  The request instance containing data to store.
     * @param  mixed  $data  The result of the creation or an Exception instance.
     * @return JsonResponse
     */
    public function store(PrefectureRequests $requests, $data);

    /**
     * Display a specific prefecture by ID.
     *
     * @param  PrefectureRequests  $requests  The request instance.
     * @param  string  $id  The prefecture ID.
     * @param  mixed  $data  The retrieved data or Exception.
     * @return JsonResponse
     */
    public function show(PrefectureRequests $requests, string $id, $data);

    /**
     * Update a specific prefecture by ID.
     *
     * @param  PrefectureRequests  $requests  The request with updated data.
     * @param  string  $id  The prefecture ID.
     * @param  mixed  $data  The result of the update or Exception.
     * @return JsonResponse
     */
    public function update(PrefectureRequests $requests, string $id, $data);

    /**
     * Remove a specific prefecture by ID.
     *
     * @param  PrefectureRequests  $requests  The request instance.
     * @param  string  $id  The prefecture ID.
     * @param  mixed  $data  The result of the deletion or Exception.
     * @return JsonResponse
     */
    public function destroy(PrefectureRequests $requests, string $id, $data);

    /**
     * Import prefecture records in bulk.
     *
     * @param  PrefectureRequests  $requests  The request containing import parameters.
     * @param  mixed  $data  The result of the import or Exception.
     * @return JsonResponse
     */
    public function import_prefecture(PrefectureRequests $requests, $data);
}
