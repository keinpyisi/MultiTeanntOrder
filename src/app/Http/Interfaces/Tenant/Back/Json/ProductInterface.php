<?php

namespace App\Http\Interfaces\Tenant\Back\Json;

use App\Http\Requests\Tenant\Back\Json\ProductRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

interface ProductInterface
{
    /**
     * Display a listing of product records.
     *
     * @param  ProductRequest  $requests  The request providing validation or context.
     * @param  mixed  $data  The product data to return.
     * @return JsonResponse
     */
    public function index(ProductRequest $requests, $data);

    /**
     * Store a newly created product.
     *
     * @param  ProductRequest  $requests  The request instance containing data to store.
     * @param  mixed  $data  The result of the operation or an Exception instance.
     * @return JsonResponse
     */
    public function store(ProductRequest $requests, $data);

    /**
     * Display a specific product by ID.
     *
     * @param  ProductRequest  $requests  The request instance.
     * @param  string  $id  The product ID.
     * @param  mixed  $data  The retrieved data or Exception.
     * @return JsonResponse
     */
    public function show(ProductRequest $requests, string $id, $data);

    /**
     * Update a specific product by ID.
     *
     * @param  ProductRequest  $requests  The request containing updated data.
     * @param  string  $id  The product ID.
     * @param  mixed  $data  The updated product data or Exception.
     * @return JsonResponse
     */
    public function update(ProductRequest $requests, string $id, $data);

    /**
     * Delete a specific product by ID.
     *
     * @param  ProductRequest  $requests  The request instance.
     * @param  string  $id  The product ID.
     * @param  mixed  $data  The result or Exception.
     * @return JsonResponse
     */
    public function destroy(ProductRequest $requests, string $id, $data);

    /**
     * Display a listing of product statuses.
     *
     * @param  ProductRequest  $requests  The request instance.
     * @param  mixed  $data  The status data to return.
     * @return JsonResponse
     */
    public function status_index(ProductRequest $requests, $data);

    /**
     * Display a specific product by ID.
     *
     * @param  ProductRequest  $requests  The request instance.
     * @param  string  $id  The product ID.
     * @param  mixed  $data  The retrieved data or Exception.
     * @return JsonResponse
     */
    public function status_show(ProductRequest $requests, string $id, $data);

    /**
     * Store a newly created product status.
     *
     * @param  ProductRequest  $requests  The request instance.
     * @param  mixed  $data  The result of the creation or Exception.
     * @return JsonResponse
     */
    public function status_store(ProductRequest $requests, $data);

    /**
     * Update a specific product status.
     *
     * @param  ProductRequest  $requests  The request containing updated data.
     * @param  string  $id  The status ID.
     * @param  mixed  $data  The updated data or Exception.
     * @return JsonResponse
     */
    public function status_update(ProductRequest $requests, string $id, $data);

    /**
     * Delete a specific product status.
     *
     * @param  ProductRequest  $requests  The request instance.
     * @param  string  $id  The status ID.
     * @param  mixed  $data  The deletion result or Exception.
     * @return JsonResponse
     */
    public function status_destroy(ProductRequest $requests, string $id, $data);

    /**
     * Import product records in bulk.
     *
     * @param  ProductRequest  $requests  The request containing import parameters.
     * @param  mixed  $data  The result of the import or Exception.
     * @return JsonResponse
     */
    public function import_product(ProductRequest $requests, $data);

    /**
     * Change the display order of product images.
     *
     * @param  ProductRequest  $requests  The request instance containing the image order data.
     * @param  mixed  $data  The result or Exception.
     * @return JsonResponse
     */
    public function changeImageOrder(ProductRequest $requests, $data);

    /**
     * Import categories from a CSV file.
     *
     * Validates and parses the uploaded CSV, then performs bulk insertion.
     *
     * @param  string  $tenant_name
     * @return JsonResponse|Response
     */
    public function import_product_status(ProductRequest $requests, $data);

    /**
     * Product Status Change
     *
     * Validates and parses the uploaded CSV, then performs bulk insertion.
     *
     * @param  string  $tenant_name
     * @return JsonResponse|Response
     */
    public function productStatusChange(ProductRequest $requests, $data);
}
