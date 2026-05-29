<?php

namespace App\Http\Services\Tenant\Back\Json;

use App\Http\Inputs\CategoryInput;
use App\Http\Repositories\Tenant\Back\Json\CategoryRepository;
use App\Models\Tenant\Back\Category;
use App\Support\PerformanceProfiler;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CategoryService
{
    protected $repository;

    public function __construct(CategoryRepository $repository)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->repository = $repository;
    }

    /**
     * Retrieve a paginated listing of categories with optional search and sort.
     *
     * Repository
     *
     * @return LengthAwarePaginator|Exception
     */
    public function index(CategoryInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->index($inputs);
    }

    /**
     * Create a new category with optional relationship.
     *
     * Repository
     *
     * @return array|Exception
     */
    public function store(CategoryInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->store($inputs);
    }

    /**
     * Retrieve a specific category by ID.
     *
     * Repository
     *
     * @return Category|Exception
     */
    public function show(CategoryInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->show($inputs, $tenant_name, $id);
    }

    /**
     * Update an existing category by ID.
     *
     * Repository
     *
     * @return array|Exception
     */
    public function update(CategoryInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->update($inputs, $tenant_name, $id);
    }

    /**
     * Soft delete a category by setting its delete flag.
     *
     * Repository
     *
     * @return array|Exception
     */
    public function destroy(CategoryInput $inputs, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->destroy($inputs, $tenant_name, $id);
    }

    /**
     * Bulk import categories with duplicate check.
     *
     * @return array|Exception
     */
    public function bulk_import(array $data, bool $preview = false)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->bulk_import($data, $preview);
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
     *
     * @throws \Throwable If the export fails
     */
    public function exportCsv(CategoryInput $inputs): StreamedResponse
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->exportCsv($inputs);
    }

    /**
     * Retrieve a specific category by Column Defined From CategoryInput and Data given.
     *
     * Repository
     *
     * @return Category|Exception
     */
    public function get_by_column(CategoryInput $inputs, string $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->get_by_column($inputs, $tenant_name);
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
    public function tree(CategoryInput $inputs)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->tree($inputs);
    }

    /**
     * Get the first category by product_main_category_id.
     * Used to determine which template to use for request forms/invoices.
     */
    public function getFirstCategoryByMainCategoryId(int $productMainCategoryId): ?array
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        return $this->repository->getFirstCategoryByMainCategoryId($productMainCategoryId);
    }
}
