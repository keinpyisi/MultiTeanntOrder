<?php

namespace App\Http\Interfaces\Tenant\Back\Json;

use App\Http\Requests\Tenant\Back\Json\DeptRequest;
use Illuminate\Http\JsonResponse;

interface DeptInterface
{
    /**
     * Display a listing of categories.
     *
     * @param  DeptRequest  $requests  The request instance for validation or user context.
     * @param  mixed  $data  The data to be returned (typically a collection of categories).
     * @return JsonResponse Standardized API response with category list.
     */
    public function index(DeptRequest $requests, $data);

    /**
     * Store a newly created category.
     *
     * @param  DeptRequest  $requests  The request containing validation and input data.
     * @param  mixed  $data  The created category data or an Exception instance.
     * @return JsonResponse Standardized API response with result or error.
     */
    public function store(DeptRequest $requests, $data);

    /**
     * Display the specified category by ID.
     *
     * @param  DeptRequest  $requests  The request instance.
     * @param  string  $id  The identifier of the category to retrieve.
     * @param  mixed  $data  The retrieved category data or an Exception instance.
     * @return JsonResponse Standardized API response with result or error.
     */
    public function show(DeptRequest $requests, string $id, $data);

    /**
     * Update the specified category by ID.
     *
     * @param  DeptRequest  $requests  The request instance containing updated data.
     * @param  string  $id  The identifier of the category to update.
     * @param  mixed  $data  The updated category data or an Exception instance.
     * @return JsonResponse Standardized API response with result or error.
     */
    public function update(DeptRequest $requests, string $id, $data);

    /**
     * Remove the specified category by ID.
     *
     * @param  DeptRequest  $requests  The request instance.
     * @param  string  $id  The identifier of the category to delete.
     * @param  mixed  $data  The deletion result or an Exception instance.
     * @return JsonResponse Standardized API response with result or error.
     */
    public function destroy(DeptRequest $requests, string $id, $data);

    /**
     * Import categories from an external source.
     *
     * @param  DeptRequest  $requests  The request instance containing import parameters.
     * @param  mixed  $data  The result of the import operation or an Exception instance.
     * @return JsonResponse Standardized API response with import result or error.
     */
    public function import_dept(DeptRequest $requests, $data);
}
