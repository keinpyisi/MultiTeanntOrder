<?php

namespace App\Http\Interfaces\Tenant\Back\Json;

use App\Http\Requests\Tenant\Back\Json\ProductMainCategoryRequest;
use Illuminate\Http\JsonResponse;

interface ProductMainCategoryInterface
{
    /**
     * Display a listing of product main categories.
     *
     * @param  ProductMainCategoryRequest  $requests  The request providing validation or context.
     * @param  mixed  $data  The category data to be returned.
     * @return JsonResponse API response containing category list.
     */
    public function index(ProductMainCategoryRequest $requests, $data);

    /**
     * Store a newly created product main category.
     *
     * @param  ProductMainCategoryRequest  $requests  The request containing data to be stored.
     * @param  mixed  $data  The result of the operation or Exception instance.
     * @return JsonResponse API response with creation result or error.
     */
    public function store(ProductMainCategoryRequest $requests, $data);

    /**
     * Display a specific product main category by ID.
     *
     * @param  ProductMainCategoryRequest  $requests  The request instance.
     * @param  string  $id  The identifier of the category to retrieve.
     * @param  mixed  $data  The retrieved category data or Exception instance.
     * @return JsonResponse API response with category details or error.
     */
    public function show(ProductMainCategoryRequest $requests, string $id, $data);

    /**
     * Update a specific product main category by ID.
     *
     * @param  ProductMainCategoryRequest  $requests  The request containing updated data.
     * @param  string  $id  The identifier of the category to update.
     * @param  mixed  $data  The updated category data or Exception instance.
     * @return JsonResponse API response with update result or error.
     */
    public function update(ProductMainCategoryRequest $requests, string $id, $data);

    /**
     * Remove a specific product main category by ID.
     *
     * @param  ProductMainCategoryRequest  $requests  The request instance.
     * @param  string  $id  The identifier of the category to delete.
     * @param  mixed  $data  The result of the deletion or Exception instance.
     * @return JsonResponse API response with deletion result or error.
     */
    public function destroy(ProductMainCategoryRequest $requests, string $id, $data);
}
