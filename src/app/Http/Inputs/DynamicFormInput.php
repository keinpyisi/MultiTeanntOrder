<?php

namespace App\Http\Inputs;

use App\Enums\TenantContextKey;
use App\Http\Facades\TenantContext;
use App\Http\Inputs\System\BaseInput;

/**
 * DynamicFormInput
 *
 * Handles sanitized input data for dynamic form CRUD/service operations.
 */
class DynamicFormInput extends BaseInput
{
    // === Core form properties ===
    public ?string $name = null;

    public ?string $slug = null;

    public ?string $description = null;

    public ?string $status = null; // draft | published | archived

    public ?array $meta = null;

    public ?int $version = null;

    // === Nested field definitions ===
    /** @var array<int, array<string, mixed>>|null */
    public ?array $fields = null;

    // === Filtering & utility ===
    public ?bool $preview = false;

    public mixed $data = null;

    public ?string $subtitle = null;

    public ?string $title = null;

    public ?int $formId = null;

    public ?int $dynamic_form_main_id = null;

    public mixed $filters = null;

    public ?int $request_status_id = null;

    public ?string $comment = null;

    public mixed $dynamic_form_main_categories_id = null;

    //
    public mixed $store_manager_confirmed = null;

    public mixed $hq_confirmed = null;

    public mixed $deliver_confirmed = null;

    public mixed $supplier_confirmed = null;

    public mixed $remarks = null;

    public mixed $status_name = null;

    public mixed $workflow_steps_id = null;

    public mixed $process_type = null;

    public ?int $supplier_id = null;

    public mixed $real_delivery_date = null;

    /**
     * Construct input instance from validated array.
     */
    public static function fromArray(array $data): static
    {
        /** @var static $input */
        $input = parent::fromArray($data);

        // Basic form attributes
        $input->id = $data['id'] ?? null;
        $input->name = $data['name'] ?? null;
        $input->slug = $data['slug'] ?? null;
        $input->description = $data['description'] ?? null;
        $input->status = $data['status'] ?? null;
        $input->meta = $data['meta'] ?? null;
        $input->version = $data['version'] ?? null;

        // Field schema
        $input->fields = $data['fields'] ?? null;

        $input->data = $data['data'] ?? null;
        $input->formId = $data['formId'] ?? null;
        $input->subtitle = $data['subtitle'] ?? null;
        $input->title = $data['title'] ?? null;
        $input->process_type = $data['process_type'] ?? null;

        // Filters
        $input->keyword = $data['keyword'] ?? null;
        $input->request_status_id = $data['request_status_id'] ?? null;
        $input->comment = $data['comment'] ?? null;
        $input->sort_by = $data['sort_by'] ?? 'updated_at';
        $input->sort_order = $data['sort_order'] ?? 'desc';
        $input->per_page = $data['per_page'] ?? (TenantContext::get(TenantContextKey::SETTINGS->value)['per_page'] ?? 10);
        $input->preview = $data['preview'] ?? false;
        $input->filters = $data['filters'] ?? [];
        $input->dynamic_form_main_id = $data['dynamic_form_main_id'] ?? null;
        $input->dynamic_form_main_categories_id = $data['dynamic_form_main_categories_id'] ?? null;
        $input->store_manager_confirmed = $data['store_manager_confirmed'] ?? null;
        $input->hq_confirmed = $data['hq_confirmed'] ?? null;
        $input->deliver_confirmed = $data['deliver_confirmed'] ?? null;
        $input->supplier_confirmed = $data['supplier_confirmed'] ?? null;
        $input->remarks = $data['remarks'] ?? null;
        $input->status_name = $data['status_name'] ?? null;
        $input->workflow_steps_id = $data['workflow_steps_id'] ?? null;
        $input->supplier_id = $data['supplier_id'] ?? null;
        $input->real_delivery_date = $data['real_delivery_date'] ?? null;

        return $input;
    }
}
