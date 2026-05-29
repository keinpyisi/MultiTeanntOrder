<?php

namespace App\Http\Interfaces\Tenant\Back\Json;

use App\Http\Requests\Tenant\Back\Json\InventoryRequest;
use Illuminate\Http\JsonResponse;

interface InventoryInterface
{
    /**
     * Display a listing of inventory items.
     *
     * @param  InventoryRequest  $requests  The request providing context or validation.
     * @param  mixed  $data  The inventory data to return.
     * @return JsonResponse API response with inventory list.
     */
    public function index(InventoryRequest $requests, $data);

    /**
     * Store a newly created inventory item.
     *
     * @param  InventoryRequest  $requests  The request containing data to store.
     * @param  mixed  $data  The stored data or Exception.
     * @return JsonResponse API response with creation result or error.
     */
    public function store(InventoryRequest $requests, $data);

    /**
     * Display a specific inventory item by ID.
     *
     * @param  InventoryRequest  $requests  The request instance.
     * @param  string  $id  The inventory ID to retrieve.
     * @param  mixed  $data  The retrieved data or Exception.
     * @return JsonResponse API response with item data or error.
     */
    public function show(InventoryRequest $requests, string $id, $data);

    /**
     * Update an inventory item by ID.
     *
     * @param  InventoryRequest  $requests  The request containing update data.
     * @param  string  $id  The inventory ID to update.
     * @param  mixed  $data  The updated data or Exception.
     * @return JsonResponse API response with update result or error.
     */
    public function update(InventoryRequest $requests, string $id, $data);

    /**
     * Remove a specific inventory item by ID.
     *
     * @param  InventoryRequest  $requests  The request instance.
     * @param  string  $id  The inventory ID to delete.
     * @param  mixed  $data  The result or Exception.
     * @return JsonResponse API response with deletion result or error.
     */
    public function destroy(InventoryRequest $requests, string $id, $data);
}
