<?php

namespace App\Http\Controllers\Tenant\Back\Json;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Inputs\InventoryInput;
use App\Http\Interfaces\Tenant\Back\Json\InventoryInterface;
use App\Http\Requests\Tenant\Back\Json\InventoryRequest;
use App\Http\Services\Tenant\Back\Json\InventoryService;
use App\Http\Traits\UtalityTraits;
use App\Support\PerformanceProfiler;
use Exception;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Class InventoryJson
 *
 * Handles CRUD operations for tenant-scoped inventory data.
 * All operations are restricted to ADMIN permission level.
 */
class InventoryJson extends Controller
{
    use UtalityTraits;

    private InventoryService $inventoryService;

    private InventoryInterface $inventoryInterface;

    /**
     * InventoryJson constructor.
     */
    public function __construct(InventoryService $inventoryService, InventoryInterface $inventoryInterface)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->inventoryService = $inventoryService;
        $this->inventoryInterface = $inventoryInterface;
    }

    /**
     * Display a listing of inventory resources.
     *
     * @return JsonResponse
     */
    public function index(InventoryRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = InventoryInput::fromRequest($requests);
        //
        $data = $this->inventoryService->index($input);

        return $this->inventoryInterface->index($requests, $data);
    }

    /**
     * Store a newly created inventory record.
     *
     * @return JsonResponse
     */
    public function store(InventoryRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = InventoryInput::fromRequest($requests);
        //
        $data = $this->inventoryService->store($input);

        return $this->inventoryInterface->store($requests, $data);
    }

    /**
     * Display the specified inventory record.
     *
     * @return JsonResponse
     */
    public function show(InventoryRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = InventoryInput::fromRequest($requests);
        //
        $data = $this->inventoryService->show($input, $tenant_name, $id);

        return $this->inventoryInterface->show($requests, $id, $data);
    }

    /**
     * Update the specified inventory record.
     *
     * @return JsonResponse
     */
    public function update(InventoryRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = InventoryInput::fromRequest($requests);
        //
        $data = $this->inventoryService->update($input, $tenant_name, $id);

        return $this->inventoryInterface->update($requests, $id, $data);
    }

    /**
     * Remove the specified inventory record.
     *
     * @return JsonResponse
     */
    public function destroy(InventoryRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = InventoryInput::fromRequest($requests);
        //
        $data = $this->inventoryService->destroy($input, $tenant_name, $id);

        return $this->inventoryInterface->destroy($requests, $id, $data);
    }
}
