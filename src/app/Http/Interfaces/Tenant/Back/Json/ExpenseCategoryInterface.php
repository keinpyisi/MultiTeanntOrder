<?php

namespace App\Http\Interfaces\Tenant\Back\Json;

use App\Http\Requests\Tenant\Back\Json\ExpenseCategoryRequest;
use Illuminate\Http\JsonResponse;

interface ExpenseCategoryInterface
{
    /**
     * Display a listing of expense categories.
     *
     * @param  ExpenseCategoryRequest  $requests  The request instance providing validation or context.
     * @param  mixed  $data  The list of expense categories to be returned.
     * @return JsonResponse API response containing the expense categories.
     */
    public function index(ExpenseCategoryRequest $requests, $data);

    /**
     * Store a newly created expense category.
     *
     * @param  ExpenseCategoryRequest  $requests  The request containing input data and validation.
     * @param  mixed  $data  The created expense category or an Exception instance.
     * @return JsonResponse API response with creation result or error.
     */
    public function store(ExpenseCategoryRequest $requests, $data);

    /**
     * Display a specific expense category by ID.
     *
     * @param  ExpenseCategoryRequest  $requests  The request instance.
     * @param  string  $id  The identifier of the expense category to retrieve.
     * @param  mixed  $data  The expense category data or an Exception instance.
     * @return JsonResponse API response with the data or error.
     */
    public function show(ExpenseCategoryRequest $requests, string $id, $data);

    /**
     * Update an existing expense category by ID.
     *
     * @param  ExpenseCategoryRequest  $requests  The request containing updated data.
     * @param  string  $id  The identifier of the expense category to update.
     * @param  mixed  $data  The updated data or an Exception instance.
     * @return JsonResponse API response with result or error.
     */
    public function update(ExpenseCategoryRequest $requests, string $id, $data);

    /**
     * Delete an expense category by ID.
     *
     * @param  ExpenseCategoryRequest  $requests  The request instance.
     * @param  string  $id  The identifier of the expense category to delete.
     * @param  mixed  $data  The result of the deletion or an Exception instance.
     * @return JsonResponse API response with result or error.
     */
    public function destroy(ExpenseCategoryRequest $requests, string $id, $data);

    /**
     * Import expense categories in bulk.
     *
     * @param  ExpenseCategoryRequest  $requests  The request containing import parameters.
     * @param  mixed  $data  The result of the import or an Exception instance.
     * @return JsonResponse API response indicating import status or error.
     */
    public function import_category(ExpenseCategoryRequest $requests, $data);

    /**
     * Build a "Monthly Trend by Category" dataset.
     *
     * Eloquent ORM only (no DB::table).
     *
     * Aggregation:
     *   - Group by MONTH (created_at)
     *   - Group by category name
     *   - SUM(price) as monthly_cost
     */
    public function getMonthlyCostByCategory(ExpenseCategoryRequest $requests, $data);

    /**
     * Build a "Monthly Trend by Main Category" dataset.
     *
     * Eloquent ORM only (no DB::table).
     *
     * Aggregation:
     *   - Group by MONTH (created_at)
     *   - Group by category name
     *   - SUM(price) as monthly_cost
     */
    public function getMonthlyCostByProductMainCategoryId(ExpenseCategoryRequest $requests, $data);

    /**
     * カテゴリ別金額集計（Eloquentのみ）
     *
     * return: Collection([
     *   ['category_id' => 1, 'category_name' => 'POP', 'total_amount' => 12000],
     *   ...
     * ])
     */
    public function summary(ExpenseCategoryRequest $requests, $data);
}
