<?php

namespace App\Http\Interfaces\Tenant\Back\Json;

use App\Http\Requests\Tenant\Back\Json\CityRequest;
use Illuminate\Http\JsonResponse;

interface CityInterface
{
    /**
     * Display a listing of cities.
     *
     * @param  CityRequest  $requests  The request instance providing validation or context.
     * @param  mixed  $data  The list of city records to be returned.
     * @return JsonResponse API response containing the list of cities.
     */
    public function index(CityRequest $requests, $data);

    /**
     * Store a newly created city in storage.
     *
     * @param  CityRequest  $requests  The request containing input data and validation.
     * @param  mixed  $data  The stored city data or an Exception instance in case of error.
     * @return JsonResponse API response with creation result or error.
     */
    public function store(CityRequest $requests, $data);

    /**
     * Display a specific city by its ID.
     *
     * @param  CityRequest  $requests  The request instance.
     * @param  string  $id  The identifier of the city to be retrieved.
     * @param  mixed  $data  The city data or an Exception instance in case of failure.
     * @return JsonResponse API response containing the city data or error.
     */
    public function show(CityRequest $requests, string $id, $data);

    /**
     * Update a specific city in storage.
     *
     * @param  CityRequest  $requests  The request containing updated data.
     * @param  string  $id  The identifier of the city to be updated.
     * @param  mixed  $data  The updated city data or an Exception instance on failure.
     * @return JsonResponse API response with the update result or error.
     */
    public function update(CityRequest $requests, string $id, $data);

    /**
     * Remove a specific city from storage.
     *
     * @param  CityRequest  $requests  The request instance.
     * @param  string  $id  The identifier of the city to be deleted.
     * @param  mixed  $data  The deletion result or an Exception instance.
     * @return JsonResponse API response indicating deletion success or failure.
     */
    public function destroy(CityRequest $requests, string $id, $data);

    /**
     * Import cities from an external source or file.
     *
     * @param  CityRequest  $requests  The request containing import parameters.
     * @param  mixed  $data  The result of the import or an Exception instance on failure.
     * @return JsonResponse API response indicating import status or error.
     */
    public function import_city(CityRequest $requests, $data);
}
