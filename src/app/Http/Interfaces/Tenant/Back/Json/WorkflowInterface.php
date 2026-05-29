<?php

namespace App\Http\Interfaces\Tenant\Back\Json;

use App\Http\Requests\Tenant\Back\Json\WorkflowRequest;

/**
 * Interface WorkflowInterface
 *
 * Defines the JSON API responses for managing order approval workflows
 * (ワークフロー設定) in the tenant back-end.
 *
 * Each method receives:
 *  - a validated {@see WorkflowRequest} instance (for route context and errors), and
 *  - a $data payload (typically a Service result, DTO, or Exception)
 * and must return a JSON response formatted for the front-end (Alpine.js tabs).
 */
interface WorkflowInterface
{
    /**
     * Return a JSON list of workflow definitions.
     *
     * Typical usage:
     *  - GET /api/backend/{tenant}/workflows
     *  - Supports search, pagination, and sorting via WorkflowRequest::getIndexRules()
     *
     * @param  WorkflowRequest  $requests  Validated request (index rules).
     * @param  mixed  $data  List data (collection, paginator, or Exception).
     */
    public function index(WorkflowRequest $requests, $data);

    /**
     * Store a newly created workflow definition.
     *
     * Typical usage:
     *  - POST /api/backend/{tenant}/workflows
     *  - Payload must follow WorkflowRequest::getStoreRules()
     *    (name, initial_status_id, steps[*], approve/reject rules, etc.)
     *
     * @param  WorkflowRequest  $requests  Validated request containing workflow payload.
     * @param  mixed  $data  Created workflow data or Exception.
     */
    public function store(WorkflowRequest $requests, $data);

    /**
     * Display a specific workflow definition by ID.
     *
     * Typical usage:
     *  - GET /api/backend/{tenant}/workflows/{id}
     *
     * @param  WorkflowRequest  $requests  Request instance (for route / auth context).
     * @param  string  $id  Workflow ID (primary key).
     * @param  mixed  $data  Workflow data or Exception.
     */
    public function show(WorkflowRequest $requests, string $id, $data);

    /**
     * Update an existing workflow definition by ID.
     *
     * Typical usage:
     *  - PUT /api/backend/{tenant}/workflows/{id}
     *  - Payload must follow WorkflowRequest::getUpdateRules()
     *    (partial update of name, initial_status_id, steps[*], etc.)
     *
     * @param  WorkflowRequest  $requests  Validated request with updated workflow data.
     * @param  string  $id  Workflow ID (primary key).
     * @param  mixed  $data  Updated workflow data or Exception.
     */
    public function update(WorkflowRequest $requests, string $id, $data);

    /**
     * Delete a workflow definition by ID.
     *
     * Typical usage:
     *  - DELETE /api/backend/{tenant}/workflows/{id}
     *
     * @param  WorkflowRequest  $requests  Request instance (for route / auth context).
     * @param  string  $id  Workflow ID (primary key) to delete.
     * @param  mixed  $data  Deletion result (bool, DTO) or Exception.
     */
    public function destroy(WorkflowRequest $requests, string $id, $data);
}
