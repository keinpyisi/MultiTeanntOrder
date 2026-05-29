<?php

namespace App\Http\Interfaces\Tenant\Back\Json;

use App\Http\Requests\Tenant\Back\Json\CategoryRequest;
use Illuminate\Http\JsonResponse;

interface CategoryInterface
{
    /**
     * Display a listing of categories.
     *
     * @param  CategoryRequest  $requests  The request instance for validation or user context.
     * @param  mixed  $data  The data to be returned (typically a collection of categories).
     * @return JsonResponse Standardized API response with category list.
     */
    public function index(CategoryRequest $requests, $data);

    /**
     * Store a newly created category.
     *
     * @param  CategoryRequest  $requests  The request containing validation and input data.
     * @param  mixed  $data  The created category data or an Exception instance.
     * @return JsonResponse Standardized API response with result or error.
     */
    public function store(CategoryRequest $requests, $data);

    /**
     * Display the specified category by ID.
     *
     * @param  CategoryRequest  $requests  The request instance.
     * @param  string  $id  The identifier of the category to retrieve.
     * @param  mixed  $data  The retrieved category data or an Exception instance.
     * @return JsonResponse Standardized API response with result or error.
     */
    public function show(CategoryRequest $requests, string $id, $data);

    /**
     * Update the specified category by ID.
     *
     * @param  CategoryRequest  $requests  The request instance containing updated data.
     * @param  string  $id  The identifier of the category to update.
     * @param  mixed  $data  The updated category data or an Exception instance.
     * @return JsonResponse Standardized API response with result or error.
     */
    public function update(CategoryRequest $requests, string $id, $data);

    /**
     * Remove the specified category by ID.
     *
     * @param  CategoryRequest  $requests  The request instance.
     * @param  string  $id  The identifier of the category to delete.
     * @param  mixed  $data  The deletion result or an Exception instance.
     * @return JsonResponse Standardized API response with result or error.
     */
    public function destroy(CategoryRequest $requests, string $id, $data);

    /**
     * Import categories from an external source.
     *
     * @param  CategoryRequest  $requests  The request instance containing import parameters.
     * @param  mixed  $data  The result of the import operation or an Exception instance.
     * @return JsonResponse Standardized API response with import result or error.
     */
    public function import_category(CategoryRequest $requests, $data, $preview);

    /**
     * Tree API:
     * - main category
     *   - parent categories (top-level)
     *     - child categories
     *
     * Notes:
     * - Parent = category that has no parent_category_id (or no relation row)
     * - Child = category that has parent_category_id = parent.category_id
     * - Works per product_main_category_id
     */
    public function tree(CategoryRequest $requests, $data);
}
