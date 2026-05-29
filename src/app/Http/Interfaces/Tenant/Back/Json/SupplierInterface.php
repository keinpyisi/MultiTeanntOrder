<?php

namespace App\Http\Interfaces\Tenant\Back\Json;

use App\Http\Requests\Tenant\Back\Json\SupplierRequest;
use Illuminate\Http\JsonResponse;

interface SupplierInterface
{
    /**
     * Display a listing of supplier records.
     *
     * @param  SupplierRequest  $requests  The request providing context or validation.
     * @param  mixed  $data  The data to return.
     * @return JsonResponse
     */
    public function index(SupplierRequest $requests, $data);

    /**
     * Store a newly created supplier record.
     *
     * @param  SupplierRequest  $requests  The request instance containing data to store.
     * @param  mixed  $data  The result of the operation or an Exception.
     * @return JsonResponse
     */
    public function store(SupplierRequest $requests, $data);

    /**
     * Display a specific supplier by ID.
     *
     * @param  SupplierRequest  $requests  The request instance.
     * @param  string  $id  The supplier ID.
     * @param  mixed  $data  The retrieved data or Exception.
     * @return JsonResponse
     */
    public function show(SupplierRequest $requests, string $id, $data);

    /**
     * Update a specific supplier by ID.
     *
     * @param  SupplierRequest  $requests  The request containing updated data.
     * @param  string  $id  The supplier ID.
     * @param  mixed  $data  The result of the update or Exception.
     * @return JsonResponse
     */
    public function update(SupplierRequest $requests, string $id, $data);

    /**
     * Delete a specific supplier by ID.
     *
     * @param  SupplierRequest  $requests  The request instance.
     * @param  string  $id  The supplier ID.
     * @param  mixed  $data  The result of the deletion or Exception.
     * @return JsonResponse
     */
    public function destroy(SupplierRequest $requests, string $id, $data);

    /**
     * Import supplier records in bulk.
     *
     * @param  SupplierRequest  $requests  The request instance containing import data.
     * @param  mixed  $data  The result of the import or Exception.
     * @return JsonResponse
     */
    public function import_supplier(SupplierRequest $requests, $data);
}
