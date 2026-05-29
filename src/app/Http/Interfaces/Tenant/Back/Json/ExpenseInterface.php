<?php

namespace App\Http\Interfaces\Tenant\Back\Json;

use App\Http\Requests\Tenant\Back\Json\ExpenseRequest;
use Illuminate\Http\JsonResponse;

interface ExpenseInterface
{
    /**
     * Display a listing of categories.
     *
     * @param  ExpenseRequest  $requests  The request instance for validation or user context.
     * @param  mixed  $data  The data to be returned (typically a collection of categories).
     * @return JsonResponse Standardized API response with category list.
     */
    public function third_index(ExpenseRequest $requests, $data);

    /**
     * Store a newly created category.
     *
     * @param  ExpenseRequest  $requests  The request containing validation and input data.
     * @param  mixed  $data  The created category data or an Exception instance.
     * @return JsonResponse Standardized API response with result or error.
     */
    // public function store(ExpenseRequest $requests, $data);

    /**
     * Display the specified category by ID.
     *
     * @param  ExpenseRequest  $requests  The request instance.
     * @param  string  $id  The identifier of the category to retrieve.
     * @param  mixed  $data  The retrieved category data or an Exception instance.
     * @return JsonResponse Standardized API response with result or error.
     */
    public function third_show(ExpenseRequest $requests, string $data, $id);

    // /**
    //  * Update the specified category by ID.
    //  *
    //  * @param ExpenseRequest $requests The request instance containing updated data.
    //  * @param string $id The identifier of the category to update.
    //  * @param mixed $data The updated category data or an Exception instance.
    //  * @return \Illuminate\Http\JsonResponse Standardized API response with result or error.
    //  */
    // public function update(ExpenseRequest $requests, string $id, $data);

    /**
     * Remove the specified category by ID.
     *
     * @param  ExpenseRequest  $requests  The request instance.
     * @param  string  $id  The identifier of the category to delete.
     * @param  mixed  $data  The deletion result or an Exception instance.
     * @return JsonResponse Standardized API response with result or error.
     */
    public function third_destroy(ExpenseRequest $requests, string $id, $data);

    /**
     * Import categories from an external source.
     *
     * @param  ExpenseRequest  $requests  The request instance containing import parameters.
     * @param  mixed  $data  The result of the import operation or an Exception instance.
     * @return JsonResponse Standardized API response with import result or error.
     */
    public function third_bulk_import(ExpenseRequest $requests, $data);

    /**
     * Import categories from an external source.
     *
     * @param  ExpenseRequest  $requests  The request instance containing import parameters.
     * @param  mixed  $data  The result of the import operation or an Exception instance.
     * @return JsonResponse Standardized API response with import result or error.
     */
    public function exportThirdExcel(ExpenseRequest $requests, $data);

    public function calculate_product_expenses_by_invoice_months(ExpenseRequest $requests, $data);

    public function calculate_product_expenses_monthly_trend_products_by_invoice_months(ExpenseRequest $requests, $data);
}
