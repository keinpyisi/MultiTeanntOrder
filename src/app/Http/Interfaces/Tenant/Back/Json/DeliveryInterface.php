<?php

namespace App\Http\Interfaces\Tenant\Back\Json;

use App\Http\Requests\Tenant\Back\Json\DeliveryRequest;
use Illuminate\Http\JsonResponse;

interface DeliveryInterface
{
    /**
     * Display a listing of delivery records.
     *
     * @param  DeliveryRequest  $requests  The request instance for context or validation.
     * @param  mixed  $data  The list of delivery data to be returned.
     * @return JsonResponse API response with the delivery list.
     */
    public function index(DeliveryRequest $requests, $data);

    /**
     * Store a newly created delivery record.
     *
     * @param  DeliveryRequest  $requests  The request containing input data and validation.
     * @param  mixed  $data  The created delivery record or an Exception instance.
     * @return JsonResponse API response with the creation result or error.
     */
    public function store(DeliveryRequest $requests, $data);

    /**
     * Display a specific delivery record by ID.
     *
     * @param  DeliveryRequest  $requests  The request instance.
     * @param  string  $id  The identifier of the delivery to retrieve.
     * @param  mixed  $data  The delivery data or an Exception instance.
     * @return JsonResponse API response with the delivery data or error.
     */
    public function show(DeliveryRequest $requests, string $id, $data);

    /**
     * Update an existing delivery record by ID.
     *
     * @param  DeliveryRequest  $requests  The request containing updated data.
     * @param  string  $id  The identifier of the delivery to update.
     * @param  mixed  $data  The updated delivery data or an Exception instance.
     * @return JsonResponse API response with the update result or error.
     */
    public function update(DeliveryRequest $requests, string $id, $data);

    /**
     * Delete a delivery record by ID.
     *
     * @param  DeliveryRequest  $requests  The request instance.
     * @param  string  $id  The identifier of the delivery to delete.
     * @param  mixed  $data  The result of the deletion or an Exception instance.
     * @return JsonResponse API response with the deletion result or error.
     */
    public function destroy(DeliveryRequest $requests, string $id, $data);

    /**
     * Get a list of delivery times for a specific delivery service.
     *
     * @param  string  $tenant_name
     * @param  string  $delivery_id
     * @return JsonResponse
     */
    public function delivery_time_index(DeliveryRequest $requests, $data);

    /**
     * Show details of a specific delivery service.
     *
     * @return JsonResponse
     */
    public function delivery_time_show(DeliveryRequest $requests, string $tenant_name, string $id);

    /**
     * Store delivery time details for a specific delivery.
     *
     * @param  DeliveryRequest  $requests  The request instance with time data.
     * @param  string  $id  The delivery ID.
     * @param  mixed  $data  The stored delivery time or an Exception instance.
     * @return JsonResponse API response with result or error.
     */
    public function delivery_time_store(DeliveryRequest $requests, string $id, $data);

    /**
     * Update delivery time details for a specific delivery.
     *
     * @param  DeliveryRequest  $requests  The request instance with updated time data.
     * @param  string  $id  The delivery ID.
     * @param  mixed  $data  The updated time data or an Exception instance.
     * @return JsonResponse API response with result or error.
     */
    public function delivery_time_update(DeliveryRequest $requests, string $id, $data);

    /**
     * Delete delivery time entry for a specific delivery.
     *
     * @param  DeliveryRequest  $requests  The request instance.
     * @param  string  $id  The delivery ID.
     * @param  mixed  $data  The result of the deletion or an Exception instance.
     * @return JsonResponse API response with result or error.
     */
    public function delivery_time_delete(DeliveryRequest $requests, string $id, $data);

    /**
     * Import delivery records in bulk.
     *
     * @param  DeliveryRequest  $requests  The request containing import parameters.
     * @param  mixed  $data  The result of the import or an Exception instance.
     * @return JsonResponse API response indicating import status or error.
     */
    public function import_delivery(DeliveryRequest $requests, $data);

    /**
     * Import delivery time records in bulk.
     *
     * @param  DeliveryRequest  $requests  The request containing import parameters.
     * @param  mixed  $data  The result of the import or an Exception instance.
     * @return JsonResponse API response indicating import status or error.
     */
    public function import_delivery_time(DeliveryRequest $requests, $data);
}
