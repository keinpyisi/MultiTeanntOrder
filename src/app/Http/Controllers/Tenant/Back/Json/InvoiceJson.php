<?php

namespace App\Http\Controllers\Tenant\Back\Json;

use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Inputs\InvoiceInput;
use App\Http\Interfaces\Tenant\Back\Json\InvoiceInterface;
use App\Http\Requests\Tenant\Back\Json\InvoiceRequest;
use App\Http\Services\Tenant\Back\Json\InvoiceService;
use App\Http\Traits\UtalityTraits;
use App\Support\PerformanceProfiler;
use Exception;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Class InvoiceJson
 *
 * Handles CRUD operations for invoices under a multi-tenant architecture.
 * Access is restricted to ADMIN permission level.
 */
class InvoiceJson extends Controller
{
    use UtalityTraits;

    private InvoiceService $invoiceService;

    private InvoiceInterface $invoiceInterface;

    /**
     * InvoiceJson constructor.
     */
    public function __construct(InvoiceService $invoiceService, InvoiceInterface $invoiceInterface)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $this->invoiceService = $invoiceService;
        $this->invoiceInterface = $invoiceInterface;
    }

    /**
     * Display a listing of invoices.
     *
     * @return JsonResponse
     */
    public function index(InvoiceRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = InvoiceInput::fromRequest($requests);
        //
        $data = $this->invoiceService->index($input);

        return $this->invoiceInterface->index($requests, $data);
    }

    /**
     * Store a newly created invoice.
     *
     * @return JsonResponse
     */
    public function store(InvoiceRequest $requests)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = InvoiceInput::fromRequest($requests);
        $data = $this->invoiceService->store($input);

        //
        return $this->invoiceInterface->store($requests, $data);
    }

    /**
     * Display a specific invoice by ID.
     *
     * @return JsonResponse
     */
    public function show(InvoiceRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission(Permission::defaultViewPermissions())) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = InvoiceInput::fromRequest($requests);
        $data = $this->invoiceService->show($input, $tenant_name, $id);

        //
        return $this->invoiceInterface->show($requests, $id, $data);
    }

    /**
     * Update an existing invoice by ID.
     *
     * @return JsonResponse
     */
    public function update(InvoiceRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = InvoiceInput::fromRequest($requests);
        $data = $this->invoiceService->update($input, $tenant_name, $id);

        //
        return $this->invoiceInterface->update($requests, $id, $data);
    }

    /**
     * Delete an invoice by ID.
     *
     * @return JsonResponse
     */
    public function destroy(InvoiceRequest $requests, string $tenant_name, string $id)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        if (! has_any_permission([Permission::EDIT_OTHER_MASTER])) {
            return $this->error_send(Response::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = InvoiceInput::fromRequest($requests);
        $data = $this->invoiceService->destroy($input, $tenant_name, $id);

        //
        return $this->invoiceInterface->destroy($requests, $id, $data);
    }

    public function verify_invoice(InvoiceRequest $request, $tenant_name)
    {
        $profiler = PerformanceProfiler::trace(__METHOD__);
        $code = (string) $request->input('code', '');
        $token = $request->input('token'); // optional

        $data = $this->invoiceService->verify_invoice($code, $token);

        // 4) Done
        return $this->invoiceInterface->store($request, $data);
    }
}
