<?php

namespace App\Http\Interfaces\Tenant\Back\Json;

use App\Http\Requests\Tenant\Back\Json\InvoiceRequest;
use Illuminate\Http\JsonResponse;

interface InvoiceInterface
{
    /**
     * Display a listing of invoice records.
     *
     * @param  InvoiceRequest  $requests  The request providing validation or context.
     * @param  mixed  $data  The invoice data to be returned.
     * @return JsonResponse API response containing invoice list.
     */
    public function index(InvoiceRequest $requests, $data);

    /**
     * Store a newly created invoice record.
     *
     * @param  InvoiceRequest  $requests  The request containing data to be stored.
     * @param  mixed  $data  The result of the operation or Exception instance.
     * @return JsonResponse API response with creation result or error.
     */
    public function store(InvoiceRequest $requests, $data);

    /**
     * Display a specific invoice record by ID.
     *
     * @param  InvoiceRequest  $requests  The request instance.
     * @param  string  $id  The identifier of the invoice to retrieve.
     * @param  mixed  $data  The retrieved invoice data or Exception instance.
     * @return JsonResponse API response with invoice details or error.
     */
    public function show(InvoiceRequest $requests, string $id, $data);

    /**
     * Update a specific invoice record by ID.
     *
     * @param  InvoiceRequest  $requests  The request containing updated data.
     * @param  string  $id  The identifier of the invoice to update.
     * @param  mixed  $data  The updated invoice data or Exception instance.
     * @return JsonResponse API response with update result or error.
     */
    public function update(InvoiceRequest $requests, string $id, $data);

    /**
     * Remove a specific invoice record by ID.
     *
     * @param  InvoiceRequest  $requests  The request instance.
     * @param  string  $id  The identifier of the invoice to delete.
     * @param  mixed  $data  The result of the deletion or Exception instance.
     * @return JsonResponse API response with deletion result or error.
     */
    public function destroy(InvoiceRequest $requests, string $id, $data);
}
