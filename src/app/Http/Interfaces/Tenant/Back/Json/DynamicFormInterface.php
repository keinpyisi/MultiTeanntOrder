<?php

namespace App\Http\Interfaces\Tenant\Back\Json;

use App\Http\Requests\Tenant\Back\Json\DynamicFormRequest;
use Illuminate\Http\JsonResponse;

/**
 * Interface DynamicFormInterface
 *
 * Defines the contract for handling all JSON-based API interactions
 * related to dynamic forms, including CRUD, duplication, and publication actions.
 */
interface DynamicFormInterface
{
    /**
     * Display a listing of dynamic forms.
     *
     * @param  DynamicFormRequest  $requests  The validated request instance containing filter parameters.
     * @param  mixed  $data  The collection of forms or an Exception instance.
     * @return JsonResponse Standardized API response with form list or error.
     */
    public function index(DynamicFormRequest $requests, $data);

    /**
     * Store a newly created dynamic form.
     *
     * @param  DynamicFormRequest  $requests  The request containing validation and input data.
     * @param  mixed  $data  The created form data or an Exception instance.
     * @return JsonResponse Standardized API response with result or error.
     */
    public function store(DynamicFormRequest $requests, $data);

    /**
     * Display the specified dynamic form by ID.
     *
     * @param  DynamicFormRequest  $requests  The request instance for authorization or validation context.
     * @param  string  $id  The identifier of the form to retrieve.
     * @param  mixed  $data  The retrieved form data or an Exception instance.
     * @return JsonResponse Standardized API response with result or error.
     */
    public function show(DynamicFormRequest $requests, string $id, $data);

    /**
     * Update the specified dynamic form by ID.
     *
     * @param  DynamicFormRequest  $requests  The request instance containing updated data.
     * @param  string  $id  The identifier of the form to update.
     * @param  mixed  $data  The updated form data or an Exception instance.
     * @return JsonResponse Standardized API response with result or error.
     */
    public function update(DynamicFormRequest $requests, string $id, $data);

    /**
     * Remove the specified dynamic form by ID.
     *
     * @param  DynamicFormRequest  $requests  The request instance.
     * @param  string  $id  The identifier of the form to delete.
     * @param  mixed  $data  The deletion result or an Exception instance.
     * @return JsonResponse Standardized API response with result or error.
     */
    public function destroy(DynamicFormRequest $requests, string $id, $data);

    /**
     * Duplicate the specified dynamic form by ID.
     *
     * @param  DynamicFormRequest  $requests  The request instance.
     * @param  string  $id  The identifier of the form to duplicate.
     * @param  mixed  $data  The duplicated form data or an Exception instance.
     * @return JsonResponse Standardized API response with duplication result or error.
     */
    public function duplicate(DynamicFormRequest $requests, string $id, $data);

    /**
     * Publish the specified dynamic form by ID.
     *
     * @param  DynamicFormRequest  $requests  The request instance.
     * @param  string  $id  The identifier of the form to publish.
     * @param  mixed  $data  The publication result or an Exception instance.
     * @return JsonResponse Standardized API response with publication status or error.
     */
    public function publish(DynamicFormRequest $requests, string $id, $data);

    /**
     * Unpublish the specified dynamic form by ID.
     *
     * @param  DynamicFormRequest  $requests  The request instance.
     * @param  string  $id  The identifier of the form to unpublish.
     * @param  mixed  $data  The unpublication result or an Exception instance.
     * @return JsonResponse Standardized API response with unpublication status or error.
     */
    public function unpublish(DynamicFormRequest $requests, string $id, $data);

    /**
     * Get the specified dynamic form by ID.
     *
     * @param  DynamicFormRequest  $requests  The request instance.
     * @param  string  $id  The identifier of the form to unpublish.
     * @param  mixed  $data  The unpublication result or an Exception instance.
     */
    public function fragment(DynamicFormRequest $requests, string $id, $data);

    /**
     * Store a dynamic form data.
     *
     * @param  DynamicFormRequest  $requests  The request containing validation and input data.
     * @param  mixed  $data  The created form data or an Exception instance.
     * @return JsonResponse Standardized API response with result or error.
     */
    public function form_store(DynamicFormRequest $requests, $data);

    /**
     * Display a listing of dynamic forms data.
     *
     * @param  DynamicFormRequest  $requests  The validated request instance containing filter parameters.
     * @param  mixed  $data  The collection of forms or an Exception instance.
     * @return JsonResponse Standardized API response with form list or error.
     */
    public function form_index(DynamicFormRequest $requests, $data);

    /**
     *  Show a single DynamicFormMain with form, fields, data, and status history.
     *
     * @param  DynamicFormRequest  $requests  The request containing validation and input data.
     * @param  mixed  $data  The created form data or an Exception instance.
     * @return JsonResponse Standardized API response with result or error.
     */
    public function form_show(DynamicFormRequest $requests, $data);

    /**
     *  Update a single DynamicFormMain with form, fields, data, and status history.
     *
     * @param  DynamicFormRequest  $requests  The request containing validation and input data.
     * @param  mixed  $data  The created form data or an Exception instance.
     * @return JsonResponse Standardized API response with result or error.
     */
    public function form_update(DynamicFormRequest $requests, $data);

    /**
     * Approve Supplier into an order.
     *
     * @param  DynamicFormRequest  $requests  The request instance.
     * @param  mixed  $data  The result or Exception.
     * @return JsonResponse
     */
    public function approve_reject(DynamicFormRequest $requests, $data);

    /**
     * Confrim the Rejected Order Products by User.
     *
     * @param  DynamicFormRequest  $requests  The request instance.
     * @param  string  $id  The order ID.
     * @param  mixed  $data  The result or Exception.
     * @return JsonResponse
     */
    public function rejected_confirmed(DynamicFormRequest $requests, string $order_id, $data);
}
