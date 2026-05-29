<?php

namespace App\Http\Interfaces\Tenant\Back\Json;

use App\Http\Requests\Tenant\Back\Json\TaxRequest;
use Illuminate\Http\JsonResponse;

interface TaxInterface
{
    /**
     * Display a listing of tax records.
     *
     * @param  TaxRequest  $requests  The request providing context or validation.
     * @param  mixed  $data  The tax data to return.
     * @return JsonResponse
     */
    public function index(TaxRequest $requests, $data);

    /**
     * Store a newly created tax record.
     *
     * @param  TaxRequest  $requests  The request instance containing data to store.
     * @param  mixed  $data  The result or Exception.
     * @return JsonResponse
     */
    public function store(TaxRequest $requests, $data);

    /**
     * Display a specific tax record by ID.
     *
     * @param  TaxRequest  $requests  The request instance.
     * @param  string  $id  The tax record ID.
     * @param  mixed  $data  The tax data or Exception.
     * @return JsonResponse
     */
    public function show(TaxRequest $requests, string $id, $data);

    /**
     * Update a specific tax record by ID.
     *
     * @param  TaxRequest  $requests  The request instance with updated data.
     * @param  string  $id  The tax record ID.
     * @param  mixed  $data  The result or Exception.
     * @return JsonResponse
     */
    public function update(TaxRequest $requests, string $id, $data);

    /**
     * Delete a specific tax record by ID.
     *
     * @param  TaxRequest  $requests  The request instance.
     * @param  string  $id  The tax record ID.
     * @param  mixed  $data  The result of the deletion or Exception.
     * @return JsonResponse
     */
    public function destroy(TaxRequest $requests, string $id, $data);

    /**
     * Import tax records in bulk.
     *
     * @param  TaxRequest  $requests  The request instance with import parameters.
     * @param  mixed  $data  The result of the import or Exception.
     * @return JsonResponse
     */
    public function import_tax(TaxRequest $requests, $data);
}
