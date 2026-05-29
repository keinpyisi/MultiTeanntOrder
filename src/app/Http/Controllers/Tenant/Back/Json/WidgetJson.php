<?php

namespace App\Http\Controllers\Tenant\Back\Json;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Inputs\StatusInput;
use App\Http\Inputs\WidgetInput;
use App\Http\Interfaces\Tenant\Back\Json\WidgetInterface;
use App\Http\Requests\Tenant\Back\Json\WidgetRequest;
use App\Http\Services\Tenant\Back\Json\StatusService;
use App\Http\Services\Tenant\Back\Json\WidgetService;
use App\Http\Traits\UtalityTraits;
use Exception;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class WidgetJson extends Controller
{
    use UtalityTraits;

    private WidgetService $service;

    private WidgetInterface $interface;

    private StatusService $statusService;

    public function __construct(WidgetService $service, WidgetInterface $interface, StatusService $statusService)
    {
        $this->service = $service;
        $this->interface = $interface;
        $this->statusService = $statusService;
    }

    /**
     * Display a listing of tax records.
     *
     * @return JsonResponse
     */
    public function index(WidgetRequest $requests)
    {
        $permission = array_merge(
            Permission::defaultViewPermissions(),
            Permission::defaultChartViewPermissions(),
            Permission::defaultStatViewPermissions(),
            $this->dynamicStatusPermissions(), // ← add dynamic ST-*
        );
        if (! has_any_permission($permission)) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $inputs = WidgetInput::fromRequest($requests);
        //
        $data = $this->service->index($inputs);

        return $this->interface->index($requests, $data);
    }

    /**
     * Store a newly created tax record.
     *
     * @return JsonResponse
     */
    public function store(WidgetRequest $requests)
    {
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $inputs = WidgetInput::fromRequest($requests);
        //
        $data = $this->service->store($inputs);

        return $this->interface->store($requests, $data);
    }

    /**
     * Build dynamic ST-* permissions from StatusService.
     */
    private function dynamicStatusPermissions(): array
    {
        try {
            $statusInput = StatusInput::fromArray(['sort_order' => 'asc', 'per_page' => 'all']);
            $res = $this->statusService->index($statusInput);
            $rows = $res; // supports your payload shape
            $keys = [];

            foreach ($rows as $row) {
                $key = $row['status_key'] ?? null; // e.g., "ST-0000016"
                if (is_string($key) && $key !== '') {
                    // normalize like Permission::makeStatusPermission() would
                    $key = strtoupper($key);
                    if (! str_starts_with($key, 'ST-')) {
                        $key = 'ST-'.ltrim($key, '-_');
                    }
                    $keys[] = $key;
                }
            }

            return array_values(array_unique($keys));
        } catch (\Throwable $e) {
            // Fail-safe: if statuses can’t be fetched, just return empty so base checks still run
            return [];
        }
    }

    /**
     * Display the specified tax record.
     *
     * @param  string  $id  Tax ID
     * @return JsonResponse
     */
    public function show(WidgetRequest $requests, string $tenant_name, string $id)
    {
        $permission = array_merge(
            Permission::defaultViewPermissions(),
            Permission::defaultChartViewPermissions(),
            Permission::defaultStatViewPermissions(),
            $this->dynamicStatusPermissions(), // ← add dynamic ST-*
        );

        if (! has_any_permission($permission)) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }

        $inputs = WidgetInput::fromRequest($requests);
        $data = $this->service->show($inputs, $tenant_name, $id);

        return $this->interface->show($requests, $id, $data);
    }

    /**
     * Update the specified tax record.
     *
     * @param  string  $id  Tax ID
     * @return JsonResponse
     */
    public function update(WidgetRequest $requests, string $tenant_name, string $id)
    {
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $inputs = WidgetInput::fromRequest($requests);
        //
        $data = $this->service->update($inputs, $tenant_name, $id);

        return $this->interface->update($requests, $id, $data);
    }

    /**
     * Remove the specified tax record.
     *
     * @param  string  $id  Tax ID
     * @return JsonResponse
     */
    public function destroy(WidgetRequest $requests, string $tenant_name, string $id)
    {
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        //
        $inputs = WidgetInput::fromRequest($requests);
        $data = $this->service->destroy($inputs, $tenant_name, $id);

        return $this->interface->destroy($requests, $id, $data);
    }

    /**
     * get widget record by type.
     *
     * @param  WidgetRequest  $requests  The request instance.
     * @return JsonResponse
     */
    public function get_selected(WidgetRequest $requests, string $tenant_name)
    {
        //
        $inputs = WidgetInput::fromRequest($requests);
        $data = $this->service->get_selected($inputs);

        return $this->interface->get_selected($requests, $data);
    }

    /**
     * get widget record by type.
     *
     * @param  WidgetRequest  $requests  The request instance.
     * @return JsonResponse
     */
    public function activity_index(WidgetRequest $requests, string $tenant_name)
    {
        //
        $inputs = WidgetInput::fromRequest($requests);
        $data = $this->service->activity_index($inputs);

        return $this->interface->activity_index($requests, $data);
    }

    /**
     * Handle dashboard metric requests with optional duration.
     *
     * @param  WidgetInput  $inputs
     */
    public function getMetrics(WidgetRequest $requests, string $tenant_name)
    {
        $inputs = WidgetInput::fromRequest($requests);
        $data = $this->service->getMetrics($inputs);

        return $this->interface->getMetrics($requests, $data);
    }

    /**
     * Cart modal専用: メインカテゴリ別の今月発注金額と予算/残予算を返す。
     *
     * Query / body params:
     *  - main_category_id (required)
     *  - store_id (optional, 単一店舗で絞り込みたい場合)
     */
    public function mainCategoryUsage(WidgetRequest $requests, string $tenant_name)
    {
        $inputs = WidgetInput::fromRequest($requests);
        $data = $this->service->mainCategoryUsage($inputs);

        // シンプルな API なので直接 JSON を返す
        return $this->send_api(Response::HTTP_OK, $data);
    }
}
