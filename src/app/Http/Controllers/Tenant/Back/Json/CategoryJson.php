<?php

namespace App\Http\Controllers\Tenant\Back\Json;

use App\Enums\DISK;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Inputs\CategoryInput;
use App\Http\Interfaces\Tenant\Back\Json\CategoryInterface;
use App\Http\Requests\Tenant\Back\Json\CategoryRequest;
use App\Http\Services\Tenant\Back\Json\CategoryService;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\Category;
use App\Support\PerformanceProfiler;
use Exception;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Class CategoryJson
 *
 * Handles JSON-based CRUD operations and CSV import for tenant-specific categories.
 */
class CategoryJson extends Controller
{
    use UtalityTraits;

    private CategoryService $categoryService;

    private CategoryInterface $categoryInterface;

    /**
     * Inject dependencies for category service and interface.
     */
    public function __construct(CategoryService $categoryService, CategoryInterface $categoryInterface)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->categoryService = $categoryService;
        $this->categoryInterface = $categoryInterface;
    }

    /**
     * Get a list of categories.
     *
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\Response
     */
    public function index(CategoryRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $input = CategoryInput::fromRequest($requests);
        //
        $data = $this->categoryService->index($input);

        return $this->categoryInterface->index($requests, $data);
    }

    /**
     * Store a new category.
     *
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\Response
     */
    public function store(CategoryRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = CategoryInput::fromRequest($requests);
        $data = $this->categoryService->store($input);

        //
        return $this->categoryInterface->store($requests, $data);
    }

    /**
     * Show a specific category.
     *
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\Response
     */
    public function show(CategoryRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = CategoryInput::fromRequest($requests);
        $data = $this->categoryService->show($input, $tenant_name, $id);

        //
        return $this->categoryInterface->show($requests, $id, $data);
    }

    /**
     * Update an existing category.
     *
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\Response
     */
    public function update(CategoryRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = CategoryInput::fromRequest($requests);
        $data = $this->categoryService->update($input, $tenant_name, $id);

        //
        return $this->categoryInterface->update($requests, $id, $data);
    }

    /**
     * Delete a specific category.
     *
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\Response
     */
    public function destroy(CategoryRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = CategoryInput::fromRequest($requests);
        $data = $this->categoryService->destroy($input, $tenant_name, $id);

        //
        return $this->categoryInterface->destroy($requests, $id, $data);
    }

    /**
     * Import categories from a CSV file.
     *
     * Validates and parses the uploaded CSV, then performs bulk insertion.
     *
     * @return \Illuminate\Http\JsonResponse|\Illuminate\Http\Response
     */
    public function import_category(CategoryRequest $requests, string $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $path = [];
        // Single file upload
        if (! is_array($requests->file('import'))) {
            $file = $requests->file('import');
            $uploaded_json = $this->upload($file, 'imports/categories', disk: DISK::BACKEND->value, bypassSqlite: true);
            if (
                is_array($uploaded_json) &&
                isset($uploaded_json['path']) &&
                is_string($uploaded_json['path']) &&
                ! empty($uploaded_json['path'])
            ) {
                $path[] = $uploaded_json['path'];
            }
        }
        $catData = [];
        foreach ($path as $csv_file) {
            $csv = $this->parseCsv($csv_file, Category::class);
            $rules = $this->getCsvRules(Category::class);

            $errors = [];
            $rowNumber = 2; // Assuming header is row 1
            if ($csv) {
                foreach ($csv as $record) {
                    $validator = validator($record, $rules);

                    if ($validator->fails()) {
                        $errors[$rowNumber] = $validator->errors()->toArray();
                    } else {
                        $catData[] = CategoryInput::fromArray($record);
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
        $preview = filter_var($requests->boolean('preview'), FILTER_VALIDATE_BOOL);

        $imported = $this->categoryService->bulk_import($catData, $preview);

        return $this->categoryInterface->import_category($requests, $imported, $preview);
    }

    /**
     * Export filtered category data as a CSV file.
     *
     * This method fetches all matching categories,
     * and streams a CSV response including category data.
     *
     * CSV format:
     * - Columns: [specify actual category columns]
     * - Rows: All filtered categories (no pagination)
     *
     * This endpoint is designed to be used by frontend apps (e.g., Alpine.js) via Axios/fetch
     * with responseType: 'blob' for automatic download.
     *
     * @return StreamedResponse|JsonResponse
     *
     * @throws \Throwable If the export fails
     */
    public function exportCsv(CategoryRequest $requests)
    {
        set_time_limit(180);
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $inputs = CategoryInput::fromRequest($requests);

        return $this->categoryService->exportCsv($inputs);
    }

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
    public function tree(CategoryRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $input = CategoryInput::fromRequest($requests);
        //
        $data = $this->categoryService->tree($input);

        return $this->categoryInterface->tree($requests, $data);
    }
}
