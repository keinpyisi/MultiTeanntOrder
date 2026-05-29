<?php

namespace App\Http\Interfaces\Tenant\Back\Json;

use App\Http\Requests\Tenant\Back\Json\StoreGroupRequest;
use App\Http\Requests\Tenant\Back\Json\StoreRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

interface StoreInterface
{
    /**
     * Display a listing of store records.
     *
     * @param  StoreRequests  $requests  The request instance.
     * @param  mixed  $data  The list of stores to return.
     * @return JsonResponse
     */
    public function index(StoreRequests $requests, $data);

    /**
     * Store a newly created store.
     *
     * @param  StoreRequests  $requests  The request instance.
     * @param  mixed  $data  The new store data or an Exception.
     * @return JsonResponse
     */
    public function store(StoreRequests $requests, $data);

    /**
     * Display a specific store by ID.
     *
     * @param  StoreRequests  $requests  The request instance.
     * @param  string  $id  The store ID.
     * @param  mixed  $data  The store data or an Exception.
     * @return JsonResponse
     */
    public function show(StoreRequests $requests, string $id, $data);

    /**
     * Update a specific store by ID.
     *
     * @param  StoreRequests  $requests  The request instance.
     * @param  string  $id  The store ID.
     * @param  mixed  $data  The updated data or an Exception.
     * @return JsonResponse
     */
    public function update(StoreRequests $requests, string $id, $data);

    /**
     * Delete a specific store by ID.
     *
     * @param  StoreRequests  $requests  The request instance.
     * @param  string  $id  The store ID.
     * @param  mixed  $data  The deletion result or an Exception.
     * @return JsonResponse
     */
    public function destroy(StoreRequests $requests, string $id, $data);

    /**
     * Display tenant-defined store records.
     *
     * @param  StoreRequests  $requests  The request instance.
     * @param  string  $tenant_name  The tenant name.
     * @param  string  $id  The related ID.
     * @param  mixed  $data  The list or Exception.
     * @return JsonResponse
     */
    public function tenent_defined_index(StoreRequests $requests, string $tenant_name, string $id, $data);

    /**
     * Store a tenant-defined store record.
     *
     * @param  StoreRequests  $requests  The request instance.
     * @param  string  $tenant_name  The tenant name.
     * @param  string  $id  The related ID.
     * @param  mixed  $data  The result or Exception.
     * @return JsonResponse
     */
    public function tenent_defined_store(StoreRequests $requests, string $tenant_name, string $id, $data);

    /**
     * Delete a tenant-defined store record.
     *
     * @param  StoreRequests  $requests  The request instance.
     * @param  string  $tenant_name  The tenant name.
     * @param  string  $id  The related ID.
     * @param  mixed  $data  The result or Exception.
     * @return JsonResponse
     */
    public function tenent_defined_destroy(StoreRequests $requests, string $tenant_name, string $id, $data);

    /**
     * Store user-specific store data.
     *
     * @param  StoreRequests  $requests  The request instance.
     * @param  string  $tenant_name  The tenant name.
     * @param  string  $id  The related ID.
     * @param  mixed  $data  The result or Exception.
     * @return JsonResponse
     */
    public function user_store(StoreRequests $requests, string $tenant_name, string $id, $data);

    /**
     * Delete user-specific store data.
     *
     * @param  StoreRequests  $requests  The request instance.
     * @param  string  $tenant_name  The tenant name.
     * @param  string  $id  The related ID.
     * @param  mixed  $data  The result or Exception.
     * @return JsonResponse
     */
    public function user_destroy(StoreRequests $requests, string $tenant_name, string $id, $data);

    /**
     * Store approval for a user.
     *
     * @param  StoreRequests  $requests  The request instance.
     * @param  string  $tenant_name  The tenant name.
     * @param  string  $id  The related ID.
     * @param  mixed  $data  The result or Exception.
     * @return JsonResponse
     */
    public function approve_user_store(StoreRequests $requests, string $tenant_name, string $id, $data);

    /**
     * Remove user approval.
     *
     * @param  StoreRequests  $requests  The request instance.
     * @param  string  $tenant_name  The tenant name.
     * @param  string  $id  The related ID.
     * @param  mixed  $data  The result or Exception.
     * @return JsonResponse
     */
    public function approve_user_destroy(StoreRequests $requests, string $tenant_name, string $id, $data);

    /**
     * Store posting area info.
     *
     * @param  StoreRequests  $requests  The request instance.
     * @param  string  $tenant_name  The tenant name.
     * @param  string  $id  The related ID.
     * @param  mixed  $data  The result or Exception.
     * @return JsonResponse
     */
    public function posting_store(StoreRequests $requests, string $tenant_name, string $id, $data);

    /**
     * Delete posting area info.
     *
     * @param  StoreRequests  $requests  The request instance.
     * @param  string  $tenant_name  The tenant name.
     * @param  string  $id  The related ID.
     * @param  mixed  $data  The result or Exception.
     * @return JsonResponse
     */
    public function posting_destroy(StoreRequests $requests, string $tenant_name, string $id, $data);

    /**
     * Display a listing of store groups.
     *
     * @param  StoreGroupRequest  $requests  The request instance.
     * @param  mixed  $data  The list or Exception.
     * @return JsonResponse
     */
    public function group_index(StoreGroupRequest $requests, $data);

    /**
     * Display a specific store group by ID.
     *
     * @param  StoreGroupRequest  $requests  The request instance.
     * @param  string  $id  The store ID.
     * @param  mixed  $data  The store data or an Exception.
     * @return JsonResponse
     */
    public function group_show(StoreGroupRequest $requests, string $tenant_name, $data);

    /**
     * Store a new store group.
     *
     * @param  StoreGroupRequest  $requests  The request instance.
     * @param  mixed  $data  The result or Exception.
     * @return JsonResponse
     */
    public function group_store(StoreGroupRequest $requests, $data);

    /**
     * Update an existing store group.
     *
     * @param  StoreGroupRequest  $requests  The request instance.
     * @param  string  $id  The group ID.
     * @param  mixed  $data  The updated data or Exception.
     * @return JsonResponse
     */
    public function group_update(StoreGroupRequest $requests, string $id, $data);

    /**
     * Delete a store group by ID.
     *
     * @param  StoreGroupRequest  $requests  The request instance.
     * @param  string  $id  The group ID.
     * @param  mixed  $data  The deletion result or Exception.
     * @return JsonResponse
     */
    public function group_destroy(StoreGroupRequest $requests, string $id, $data);

    /**
     * Import store group records in bulk.
     *
     * @param  StoreGroupRequest  $requests  The request instance with import data.
     * @param  mixed  $data  The result of the import or Exception.
     * @return JsonResponse
     */
    public function import_group(StoreGroupRequest $requests, $data);
}
