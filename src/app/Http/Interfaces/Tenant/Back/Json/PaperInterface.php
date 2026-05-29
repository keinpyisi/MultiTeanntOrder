<?php

namespace App\Http\Interfaces\Tenant\Back\Json;

use App\Http\Requests\Tenant\Back\Json\PaperRequest;
use Illuminate\Http\JsonResponse;

interface PaperInterface
{
    /**
     * Display a listing of paper resources.
     *
     * @param  PaperRequest  $requests  The request providing context or validation.
     * @param  mixed  $data  The paper data to return.
     * @return JsonResponse
     */
    public function index(PaperRequest $requests, $data);

    /**
     * Store a newly created paper resource.
     *
     * @param  PaperRequest  $requests  The request instance containing data to store.
     * @param  mixed  $data  The created paper data or an Exception.
     * @return JsonResponse
     */
    public function store(PaperRequest $requests, $data);

    /**
     * Display a specific paper resource by ID.
     *
     * @param  PaperRequest  $requests  The request instance.
     * @param  string  $id  The paper resource ID.
     * @param  mixed  $data  The result or Exception.
     * @return JsonResponse
     */
    public function show(PaperRequest $requests, string $id, $data);

    /**
     * Update a specific paper resource by ID.
     *
     * @param  PaperRequest  $requests  The request containing updated data.
     * @param  string  $id  The paper resource ID.
     * @param  mixed  $data  The updated data or Exception.
     * @return JsonResponse
     */
    public function update(PaperRequest $requests, string $id, $data);

    /**
     * Remove a specific paper resource by ID.
     *
     * @param  PaperRequest  $requests  The request instance.
     * @param  string  $id  The paper resource ID.
     * @param  mixed  $data  The result of deletion or Exception.
     * @return JsonResponse
     */
    public function destroy(PaperRequest $requests, string $id, $data);

    /**
     * Import paper records in bulk.
     *
     * @param  PaperRequest  $requests  The request instance with import parameters.
     * @param  mixed  $data  The result of the import or Exception.
     * @return JsonResponse
     */
    public function import_paper(PaperRequest $requests, $data);
}
