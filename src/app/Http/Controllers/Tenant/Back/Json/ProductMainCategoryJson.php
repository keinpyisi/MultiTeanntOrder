<?php

namespace App\Http\Controllers\Tenant\Back\Json;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Inputs\ProductMainCategoryInput;
use App\Http\Interfaces\Tenant\Back\Json\ProductMainCategoryInterface;
use App\Http\Requests\Tenant\Back\Json\ProductMainCategoryRequest;
use App\Http\Services\Tenant\Back\Json\ProductMainCategoryService;
use App\Http\Traits\UtalityTraits;
use App\Models\Tenant\Back\ProductMainCategory;
use App\Support\PerformanceProfiler;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Class ProductMainCategoryJson
 *
 * Handles CRUD operations for product main categories
 * under a multi-tenant architecture.
 *
 * 権限:
 *  - 一覧・詳細: defaultViewPermissions()
 *  - 登録・更新・削除: EDIT_OTHER_MASTER
 */
class ProductMainCategoryJson extends Controller
{
    use UtalityTraits;

    private ProductMainCategoryService $service;

    private ProductMainCategoryInterface $interface;

    /**
     * ProductMainCategoryJson constructor.
     */
    public function __construct(ProductMainCategoryService $service, ProductMainCategoryInterface $interface)
    {
        $this->service = $service;
        $this->interface = $interface;
    }

    /**
     * Display a listing of product main categories.
     *
     * Route name: tenant.api.product_main_category.index
     *
     * @return JsonResponse
     */
    public function index(ProductMainCategoryRequest $requests)
    {
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $input = ProductMainCategoryInput::fromRequest($requests);
        $data = $this->service->index($input);

        return $this->interface->index($requests, $data);
    }

    /**
     * Store a newly created product main category.
     *
     * Route name: tenant.api.product_main_category.store
     *
     * @return JsonResponse
     */
    public function store(ProductMainCategoryRequest $requests)
    {
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $input = ProductMainCategoryInput::fromRequest($requests);
        $data = $this->service->store($input);

        return $this->interface->store($requests, $data);
    }

    /**
     * Display the specified product main category.
     *
     * Route name: tenant.api.product_main_category.show
     *
     * @return JsonResponse
     */
    public function show(ProductMainCategoryRequest $requests, $tenant_name, string $id)
    {
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $input = ProductMainCategoryInput::fromRequest($requests);
        $data = $this->service->show($id);

        return $this->interface->show($requests, $id, $data);
    }

    /**
     * Update the specified product main category.
     *
     * Route name: tenant.api.product_main_category.update
     *
     * @return JsonResponse
     */
    public function update(ProductMainCategoryRequest $requests, $tenant_name, string $id)
    {
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $input = ProductMainCategoryInput::fromRequest($requests);
        $data = $this->service->update($input, $id);

        return $this->interface->update($requests, $id, $data);
    }

    /**
     * Remove the specified product main category.
     *
     * Route name: tenant.api.product_main_category.destroy
     *
     * @return JsonResponse
     */
    public function destroy(ProductMainCategoryRequest $requests, $tenant_name, string $id)
    {
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $input = ProductMainCategoryInput::fromRequest($requests);
        $data = $this->service->destroy($id);

        return $this->interface->destroy($requests, $id, $data);
    }

    /**
     * Dropdown list retrieval
     */
    public function form_list(ProductMainCategoryRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);

        $input = ProductMainCategoryInput::fromRequest($requests);
        $data = $this->service->form_list($input);

        return $this->send_api(Response::HTTP_OK, $data);
    }

    public function version(ProductMainCategoryRequest $requests)
    {
        $latestUpdatedAt = ProductMainCategory::max('updated_at');
        // convert to timestamp (int) if exists, else fallback 1
        $version = $latestUpdatedAt ? Carbon::parse($latestUpdatedAt)->timestamp : 1;
        $data['version'] = $version;

        return $this->send_api(Response::HTTP_OK, $data);
    }
}
