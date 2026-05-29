<?php

namespace App\Http\Controllers\Tenant\Back\Json;

use App\Enums\DISK;
use App\Enums\Permission;
use App\Http\Controllers\Controller;
use App\Http\Inputs\DynamicFormInput;
use App\Http\Interfaces\Tenant\Back\Json\DynamicFormInterface;
use App\Http\Requests\Tenant\Back\Json\DynamicFormRequest;
use App\Http\Services\Tenant\Back\Json\DynamicFormService;
use App\Http\Traits\UtalityTraits;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response as Code;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DynamicFormJson extends Controller
{
    use UtalityTraits;

    protected DynamicFormService $service;

    protected DynamicFormInterface $interface;

    /**
     * Constructor for dependency injection.
     *
     * @param  DynamicFormService  $service  The service handling business logic.
     * @param  DynamicFormInterface  $interface  The converter interface for consistent API responses.
     */
    public function __construct(DynamicFormService $service, DynamicFormInterface $interface)
    {
        $this->service = $service;
        $this->interface = $interface;
    }

    /**
     * GET /dynamic_form
     *
     * @return JsonResponse
     */
    public function index(DynamicFormRequest $request)
    {
        $permissions = array_merge(Permission::defaultViewPermissions(), [Permission::VIEW_PROMO_REQUEST_SETTINGS]);

        if (! has_any_permission($permissions)) {
            return $this->error_send(Code::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = DynamicFormInput::fromRequest($request);
        $data = $this->service->index($input);

        return $this->interface->index($request, $data);
    }

    /**
     * POST /dynamic_form
     *
     * @return JsonResponse
     */
    public function store(DynamicFormRequest $request)
    {
        $permissions = array_merge(Permission::defaultViewPermissions(), [
            Permission::VIEW_PROMO_REQUEST_SETTINGS,
            Permission::CREATE_PROMO_REQUEST_FORM,
        ]);

        if (! has_any_permission($permissions)) {
            return $this->error_send(Code::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = DynamicFormInput::fromRequest($request);
        $data = $this->service->store($input);

        return $this->interface->store($request, $data);
    }

    /**
     * GET /dynamic_form/{id}
     *
     * @return JsonResponse
     */
    public function show(DynamicFormRequest $request, string $tenant_name, int $id)
    {
        $permissions = array_merge(Permission::defaultViewPermissions(), [
            Permission::VIEW_PROMO_REQUEST_SETTINGS,
            Permission::CREATE_PROMO_REQUEST_FORM,
        ]);

        if (! has_any_permission($permissions)) {
            return $this->error_send(Code::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = DynamicFormInput::fromArray($request->validated());
        $data = $this->service->show($id, $input);

        return $this->interface->show($request, (string) $id, $data);
    }

    /**
     * PUT /dynamic_form/{id}
     *
     * @return JsonResponse
     */
    public function update(DynamicFormRequest $request, string $tenant_name, int $id)
    {
        $permissions = array_merge(Permission::defaultViewPermissions(), [
            Permission::VIEW_PROMO_REQUEST_SETTINGS,
            Permission::CREATE_PROMO_REQUEST_FORM,
        ]);

        if (! has_any_permission($permissions)) {
            return $this->error_send(Code::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = DynamicFormInput::fromRequest($request);
        $data = $this->service->update($id, $input);

        return $this->interface->update($request, (string) $id, $data);
    }

    /**
     * DELETE /dynamic_form/{id}
     *
     * @return JsonResponse
     */
    public function destroy(DynamicFormRequest $request, string $tenant_name, int $id)
    {
        $permissions = array_merge(Permission::defaultViewPermissions(), [
            Permission::VIEW_PROMO_REQUEST_SETTINGS,
            Permission::CREATE_PROMO_REQUEST_FORM,
        ]);

        if (! has_any_permission($permissions)) {
            return $this->error_send(Code::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $data = $this->service->destroy($id);

        return $this->interface->destroy($request, (string) $id, $data);
    }

    /**
     * POST /dynamic_form/{id}/duplicate
     *
     * @return JsonResponse
     */
    public function duplicate(DynamicFormRequest $request, string $tenant_name, int $id)
    {
        $permissions = array_merge(Permission::defaultViewPermissions(), [
            Permission::VIEW_PROMO_REQUEST_SETTINGS,
            Permission::CREATE_PROMO_REQUEST_FORM,
        ]);

        if (! has_any_permission($permissions)) {
            return $this->error_send(Code::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $data = $this->service->duplicate($id);

        return $this->interface->duplicate($request, (string) $id, $data);
    }

    /**
     * POST /dynamic_form/{id}/publish
     *
     * @return JsonResponse
     */
    public function publish(DynamicFormRequest $request, string $tenant_name, int $id)
    {
        $permissions = array_merge(Permission::defaultViewPermissions(), [
            Permission::VIEW_PROMO_REQUEST_SETTINGS,
            Permission::CREATE_PROMO_REQUEST_FORM,
        ]);

        if (! has_any_permission($permissions)) {
            return $this->error_send(Code::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $data = $this->service->publish($id);

        return $this->interface->publish($request, (string) $id, $data);
    }

    /**
     * POST /dynamic_form/{id}/unpublish
     *
     * @return JsonResponse
     */
    public function unpublish(DynamicFormRequest $request, string $tenant_name, int $id)
    {
        $permissions = array_merge(Permission::defaultViewPermissions(), [
            Permission::VIEW_PROMO_REQUEST_SETTINGS,
            Permission::CREATE_PROMO_REQUEST_FORM,
        ]);

        if (! has_any_permission($permissions)) {
            return $this->error_send(Code::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $data = $this->service->unpublish($id);

        return $this->interface->unpublish($request, (string) $id, $data);
    }

    public function fragment(DynamicFormRequest $request, string $tenant, int $id)
    {
        $permissions = array_merge(Permission::defaultViewPermissions(), [
            Permission::VIEW_PROMO_REQUEST_SETTINGS,
            Permission::CREATE_PROMO_REQUEST_FORM,
            Permission::VIEW_PROMO_HISTORY,
            Permission::CREATE_PROMO_REQUEST,
        ]);

        if (! has_any_permission($permissions)) {
            return $this->error_send(Code::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = DynamicFormInput::fromArray($request->validated());
        $data = $this->service->fragment($input, $tenant, $id);

        // Return raw HTML (simplest)
        return $this->interface->fragment($request, $id, $data);
    }

    /**
     * POST /dynamic_form_request
     *
     * @return JsonResponse
     */
    public function form_store(DynamicFormRequest $request, $tenant_name)
    {
        $permissions = array_merge(Permission::defaultViewPermissions(), [
            Permission::VIEW_PROMO_HISTORY,
            Permission::CREATE_PROMO_REQUEST,
        ]);

        if (! has_any_permission($permissions)) {
            return $this->error_send(Code::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = DynamicFormInput::fromRequest($request);
        $data = $this->service->form_store($input, $request);

        return $this->interface->form_store($request, $data);
    }

    /**
     * GET /dynamic_form_request
     *
     * @return JsonResponse
     */
    public function form_index(DynamicFormRequest $request)
    {
        $permissions = array_merge(Permission::defaultViewPermissions(), [Permission::VIEW_PROMO_HISTORY]);

        if (! has_any_permission($permissions)) {
            return $this->error_send(Code::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = DynamicFormInput::fromRequest($request);
        $data = $this->service->form_index($input);

        return $this->interface->form_index($request, $data);
    }

    /**
     * GET /dynamic_form_request/{id}
     *
     * @return JsonResponse
     */
    public function form_show(DynamicFormRequest $request, string $tenant_name, int $id)
    {
        $permissions = array_merge(Permission::defaultViewPermissions(), [Permission::VIEW_PROMO_HISTORY]);

        if (! has_any_permission($permissions)) {
            return $this->error_send(Code::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = DynamicFormInput::fromRequest($request);
        $data = $this->service->form_show($input, $id);

        return $this->interface->form_show($request, $data);
    }

    /**
     * POST /dynamic_form_request
     *
     * @return JsonResponse
     */
    public function form_update(DynamicFormRequest $request, $tenant_name, $id)
    {
        $permissions = array_merge(Permission::defaultViewPermissions(), []);

        if (! has_any_permission($permissions)) {
            return $this->error_send(Code::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = DynamicFormInput::fromRequest($request);
        $data = $this->service->form_update($input, $request, $id);

        return $this->interface->form_update($request, $data);
    }

    public function manualDownload(DynamicFormRequest $request, string $tenant_name, int $id)
    {
        $permissions = array_merge(Permission::defaultViewPermissions(), [Permission::VIEW_PROMO_HISTORY]);

        if (! has_any_permission($permissions)) {
            return $this->error_send(Code::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $path = $request->query('path');
        $filename = $request->query('filename') ?? basename((string) $path);
        if (! $path) {
            abort(404, 'Missing file path');
        }

        $disk = DISK::BACKEND->value; // tenant or backend

        if (! Storage::disk($disk)->exists($path)) {
            abort(404, 'File not found');
        }

        // Real full path
        $real = Storage::disk($disk)->path($path);

        // Determine mime type
        $mime = Storage::disk($disk)->mimeType($path) ?? 'application/octet-stream';

        return Response::download($real, $filename, [
            'Content-Type' => $mime,
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ])->deleteFileAfterSend(false);
    }

    /**
     * Export filtered user data as a Excel file.
     *
     * This method fetches all matching users,
     * and streams a CSV response including related data such as roles, permissions, stores, and supplier.
     *
     * Excel format:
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
    public function exportExcel(DynamicFormRequest $requests, string $tenant_name, int $id)
    {
        set_time_limit(180);
        if (! has_any_permission([Permission::DL_STANDARD_ORDER_DATA])) {
            return $this->error_send(Code::HTTP_FORBIDDEN, new Exception('権限がありません。'));
        }
        $input = DynamicFormInput::fromRequest($requests);
        $data = $this->service->export_form_excel($input);

        // Log::error($data);
        // log_message($data);
        return $data;
    }

    public function approve_reject(DynamicFormRequest $requests, string $tenant_name, $dynamic_form_main_id)
    {
        $input = DynamicFormInput::fromRequest($requests);
        $data = $this->service->approve_reject($input, $dynamic_form_main_id);

        return $this->interface->approve_reject($requests, $data);
    }

    public function rejected_confirmed(DynamicFormRequest $requests, string $tenant_name, string $order_id)
    {
        $input = DynamicFormInput::fromRequest($requests);
        $data = $this->service->rejected_confirmed($input, $tenant_name, $order_id);

        //
        return $this->interface->rejected_confirmed($requests, $order_id, $data);
    }
}
