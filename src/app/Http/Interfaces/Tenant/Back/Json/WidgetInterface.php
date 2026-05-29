<?php

namespace App\Http\Interfaces\Tenant\Back\Json;

use App\Http\Requests\Tenant\Back\Json\WidgetRequest;
use Illuminate\Http\JsonResponse;

interface WidgetInterface
{
    /**
     * Display a listing of widget records.
     *
     * @param  WidgetRequest  $requests  The request providing context or validation.
     * @param  mixed  $data  The widget data to return.
     * @return JsonResponse
     */
    public function index(WidgetRequest $requests, $data);

    /**
     * Store a newly created widget record.
     *
     * @param  WidgetRequest  $requests  The request instance containing data to store.
     * @param  mixed  $data  The result or Exception.
     * @return JsonResponse
     */
    public function store(WidgetRequest $requests, $data);

    /**
     * Display a specific widget record by ID.
     *
     * @param  WidgetRequest  $requests  The request instance.
     * @param  string  $id  The widget record ID.
     * @param  mixed  $data  The widget data or Exception.
     * @return JsonResponse
     */
    public function show(WidgetRequest $requests, string $id, $data);

    /**
     * Update a specific widget record by ID.
     *
     * @param  WidgetRequest  $requests  The request instance with updated data.
     * @param  string  $id  The widget record ID.
     * @param  mixed  $data  The result or Exception.
     * @return JsonResponse
     */
    public function update(WidgetRequest $requests, string $id, $data);

    /**
     * Delete a specific widget record by ID.
     *
     * @param  WidgetRequest  $requests  The request instance.
     * @param  string  $id  The widget record ID.
     * @param  mixed  $data  The result of the deletion or Exception.
     * @return JsonResponse
     */
    public function destroy(WidgetRequest $requests, string $id, $data);

    /**
     * get widget record by type.
     *
     * @param  WidgetRequest  $requests  The request instance.
     * @param  mixed  $data  The result of the deletion or Exception.
     * @return JsonResponse
     */
    public function get_selected(WidgetRequest $requests, $data);

    /**
     * get last activity record by 10 months.
     *
     * @param  WidgetRequest  $requests  The request instance.
     * @param  mixed  $data  The result of the deletion or Exception.
     * @return JsonResponse
     */
    public function activity_index(WidgetRequest $requests, $data);

    /**
     * Handle dashboard metric requests with optional duration.
     */
    public function getMetrics(WidgetRequest $requests, $data);
}
