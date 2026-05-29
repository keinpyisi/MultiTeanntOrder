<?php

namespace App\Http\Controllers\Tenant\Back\Json;

use App\Enums\DISK;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Inputs\ExpenseCategoryInput;
use App\Http\Interfaces\Tenant\Back\Json\ExpenseCategoryInterface;
use App\Http\Requests\Tenant\Back\Json\ExpenseCategoryRequest;
use App\Http\Services\Tenant\Back\Json\ExpenseCategoryService;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\ExpenseCategory;
use Exception;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Class ExpenseCategoryJson
 *
 * Handles JSON-based CRUD operations and CSV import for tenant-specific expense categories.
 */
class ExpenseCategoryJson extends Controller
{
    use UtalityTraits;

    private ExpenseCategoryService $expenseService;

    private ExpenseCategoryInterface $expenseInterface;

    /**
     * Constructor to inject service and interface dependencies.
     */
    public function __construct(ExpenseCategoryService $expenseService, ExpenseCategoryInterface $expenseInterface)
    {
        $this->expenseService = $expenseService;
        $this->expenseInterface = $expenseInterface;
    }

    /**
     * Display a listing of expense categories.
     *
     * @return JsonResponse
     */
    public function index(ExpenseCategoryRequest $requests)
    {
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = ExpenseCategoryInput::fromRequest($requests);
        //
        $data = $this->expenseService->index($input);

        return $this->expenseInterface->index($requests, $data);
    }

    /**
     * Store a newly created expense category.
     *
     * @return JsonResponse
     */
    public function store(ExpenseCategoryRequest $requests)
    {
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = ExpenseCategoryInput::fromRequest($requests);
        $data = $this->expenseService->store($input);

        //
        return $this->expenseInterface->store($requests, $data);
    }

    /**
     * Show a specific expense category.
     *
     * @return JsonResponse
     */
    public function show(ExpenseCategoryRequest $requests, string $tenant_name, string $id)
    {
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = ExpenseCategoryInput::fromRequest($requests);
        $data = $this->expenseService->show($input, $tenant_name, $id);

        //
        return $this->expenseInterface->show($requests, $id, $data);
    }

    /**
     * Update a specific expense category.
     *
     * @return JsonResponse
     */
    public function update(ExpenseCategoryRequest $requests, string $tenant_name, string $id)
    {
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = ExpenseCategoryInput::fromRequest($requests);
        $data = $this->expenseService->update($input, $tenant_name, $id);

        //
        return $this->expenseInterface->update($requests, $id, $data);
    }

    /**
     * Delete a specific expense category.
     *
     * @return JsonResponse
     */
    public function destroy(ExpenseCategoryRequest $requests, string $tenant_name, string $id)
    {
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = ExpenseCategoryInput::fromRequest($requests);
        $data = $this->expenseService->destroy($input, $tenant_name, $id);

        //
        return $this->expenseInterface->destroy($requests, $id, $data);
    }

    /**
     * Import expense categories from a CSV file.
     *
     * Validates and processes uploaded CSV data, then bulk inserts valid records.
     *
     * @return JsonResponse
     */
    public function import_category(ExpenseCategoryRequest $requests, string $tenant_name)
    {
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $path = [];
        // Single file upload
        if (! is_array($requests->file('import'))) {
            $file = $requests->file('import');
            $uploaded_json = $this->upload($file, 'imports/expense_categories', disk: DISK::BACKEND->value, bypassSqlite: true);
            if (
                is_array($uploaded_json) &&
                isset($uploaded_json['path']) &&
                is_string($uploaded_json['path']) &&
                ! empty($uploaded_json['path'])
            ) {
                $path[] = $uploaded_json['path'];
            }
        }
        $inputs = [];
        foreach ($path as $csv_file) {
            $csv = $this->parseCsv($csv_file, ExpenseCategory::class);
            $rules = $this->getCsvRules(ExpenseCategory::class);
            $errors = [];
            $rowNumber = 2; // Assuming header is row 1
            if ($csv) {
                $rules = $this->getCsvRules(ExpenseCategory::class);
                foreach ($csv as $record) {
                    $validator = validator($record, $rules);

                    if ($validator->fails()) {
                        $errors[$rowNumber] = $validator->errors()->toArray();
                    } else {
                        $inputs[] = ExpenseCategoryInput::fromArray($record);
                    }
                    $rowNumber++;
                }
            } else {
                return $this->error_send(422, new Exception('CSVファイルの解析に失敗しました。'));
            }
            if (! empty($errors)) {
                return $this->error_send(422, $errors);
            }
        }
        $imported = $this->expenseService->bulk_import($inputs);

        return $this->expenseInterface->import_category($requests, $imported);
    }

    /**
     * Export filtered user data as a CSV file.
     *
     * This method fetches all matching users,
     * and streams a CSV response including related data such as roles, permissions, stores, and supplier.
     *
     * CSV format:
     * - Columns: ID, Login ID, Name, Email, Roles, Permissions, Stores, Supplier, Note, Created At, Updated At
     * - Rows: All filtered users (no pagination)
     *
     * This endpoint is designed to be used by frontend apps (e.g., Alpine.js) via Axios/fetch
     * with responseType: 'blob' for automatic download.
     *
     * @return StreamedResponse|JsonResponse
     *
     * @throws \Throwable If the export fails
     */
    public function exportCsv(ExpenseCategoryRequest $requests)
    {
        set_time_limit(180);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $inputs = ExpenseCategoryInput::fromRequest($requests);

        return $this->expenseService->exportCsv($inputs);
    }

    /**
     * Get monthly total_cost trend grouped by category.
     *
     * Uses:
     * - ExpenseCategoryRequest for validation
     * - ExpenseCategoryInput for typed DTO
     * - Eloquent-based ExpenseCategoryService for aggregation
     */
    public function monthlyTrend(ExpenseCategoryRequest $request, $tenant_name): JsonResponse
    {
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        if (blank($request->mode)) {
            $request->mode = 'root';
        }
        $inputs = ExpenseCategoryInput::fromRequest($request);
        $result = $this->expenseService->getMonthlyCostByCategory($inputs);

        return $this->expenseInterface->getMonthlyCostByCategory($request, $result);
    }

    /**
     * Get monthly total_cost trend grouped by main category.
     *
     * Uses:
     * - ExpenseCategoryRequest for validation
     * - ExpenseCategoryInput for typed DTO
     * - Eloquent-based ExpenseCategoryService for aggregation
     */
    public function monthlyMainTrend(ExpenseCategoryRequest $request, $tenant_name): JsonResponse
    {
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        // HOTFIX: Temporarily return empty payload while monthly trend source is under maintenance.
        // return $this->expenseInterface->getMonthlyCostByProductMainCategoryId($request, []);

        $inputs = ExpenseCategoryInput::fromRequest($request);
        $result = $this->expenseService->getMonthlyCostByProductMainCategoryId($inputs);

        return $this->expenseInterface->getMonthlyCostByProductMainCategoryId($request, $result);
    }

    public function summary(ExpenseCategoryRequest $request, $tenant_name)
    {
        // HOTFIX: Temporarily return empty summary while aggregation source is under maintenance.
        // return $this->expenseInterface->summary($request, [
        //     'categorySummary' => [],
        //     'drilldown' => [
        //         'mode' => 'root',
        //         'token' => null,
        //     ],
        // ]);

        $inputs = ExpenseCategoryInput::fromRequest($request);
        $inputs->type = $request->type;
        $result = $this->expenseService->summarize($inputs, $request->type);

        return $this->expenseInterface->summary($request, $result);
    }
}
