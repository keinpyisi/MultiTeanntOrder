<?php

namespace App\Http\Controllers\Tenant\Back\Json;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Inputs\WorkflowInput;
use App\Http\Interfaces\Tenant\Back\Json\WorkflowInterface;
use App\Http\Requests\Tenant\Back\Json\WorkflowRequest;
use App\Http\Services\Tenant\Back\Json\WorkflowService;
use App\Http\Traits\UtalityTraits;
use App\Support\PerformanceProfiler;
use Exception;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

class WorkFlowJson extends Controller
{
    use UtalityTraits;

    private WorkflowInterface $workflowInterface;

    private WorkflowService $workflowService;

    public function __construct(WorkflowInterface $workflowInterface, WorkflowService $workflowService)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->workflowInterface = $workflowInterface;
        $this->workflowService = $workflowService;
    }

    /**
     * Display a listing of tax records.
     *
     * @return JsonResponse
     */
    public function index(WorkflowRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $inputs = WorkflowInput::fromRequest($requests);
        //
        $data = $this->workflowService->index($inputs);

        return $this->workflowInterface->index($requests, $data);
    }

    /**
     * Store a newly created tax record.
     *
     * @return JsonResponse
     */
    public function store(WorkflowRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $inputs = WorkflowInput::fromRequest($requests);
        //
        $data = $this->workflowService->store($inputs);

        return $this->workflowInterface->store($requests, $data);
    }

    /**
     * Display the specified tax record.
     *
     * @param  string  $id  Workflow ID
     * @return JsonResponse
     */
    public function show(WorkflowRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $inputs = WorkflowInput::fromRequest($requests);
        //
        $data = $this->workflowService->show($inputs, $tenant_name, $id);

        return $this->workflowInterface->show($requests, $id, $data);
    }

    /**
     * Update the specified tax record.
     *
     * @param  string  $id  Tax ID
     * @return JsonResponse
     */
    public function update(WorkflowRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $inputs = WorkflowInput::fromRequest($requests);
        //
        $data = $this->workflowService->update($inputs, $tenant_name, $id);

        return $this->workflowInterface->update($requests, $id, $data);
    }

    /**
     * Remove the specified tax record.
     *
     * @param  string  $id  Tax ID
     * @return JsonResponse
     */
    public function destroy(WorkflowRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        //
        $inputs = WorkflowInput::fromRequest($requests);
        $data = $this->workflowService->destroy($inputs, $tenant_name, $id);

        return $this->workflowInterface->destroy($requests, $id, $data);
    }
}
