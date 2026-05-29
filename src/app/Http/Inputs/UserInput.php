<?php

namespace App\Http\Inputs;

use App\Http\Inputs\System\BaseInput;

class UserInput extends BaseInput
{
    public ?string $login_id = null;

    public ?string $password = null;

    public ?string $current_password = null;

    public ?string $password_confirmation = null;

    public ?string $user_name = null;

    public ?int $tenant_id = null;

    public ?string $note = null;

    public ?int $del_flag = null;

    public mixed $supplier_id = null;

    public mixed $role = null;

    public mixed $permission = null;

    public mixed $store = null;

    public ?string $sort_by = null;

    public ?string $sort_order = null;

    public ?string $keyword = null;

    public ?string $email = null;

    public mixed $store_id = null;

    public mixed $store_group_id = null;

    public ?int $role_id = null;

    public ?string $tenant_name = null;

    public ?string $user_login_id = null;

    public ?string $supplier_name = null;

    public mixed $dept_id = null;

    public ?string $dept_name = null;

    // Added notification API fields
    public ?string $teams_guid = null;

    public ?string $teams_channel_id = null;

    public ?string $zooms_webhook_url = null;

    public ?string $zooms_token_code = null;

    public ?int $notification_pattern_id = null;

    public mixed $dynamic_form_main_category_id = null;

    public mixed $product_main_category_id = null;

    /** List filter: `product_main_categories.id` (from `parent_main_category_id` or `main_category_id` query params). */
    public ?int $parent_main_category_id = null;

    /** List filter: dynamic-form main category (`product_main_categories.type = dynamic_form`). */
    public ?int $main_form_id = null;

    public static function fromArray(array $data): static
    {
        /** @var static $input */
        $input = parent::fromArray($data);

        $input->login_id = $data['login_id'] ?? null;
        $input->password = $data['password'] ?? null;
        $input->password_confirmation = $data['password_confirmation'] ?? null;
        $input->current_password = $data['current_password'] ?? null;
        $input->user_name = $data['user_name'] ?? null;
        $input->tenant_id = $data['tenant_id'] ?? null;
        $input->note = $data['note'] ?? null;
        $input->del_flag = $data['del_flag'] ?? null;
        $input->supplier_id =
          isset($data['supplier_id']) && $data['supplier_id'] !== 'all'
            ? (is_numeric($data['supplier_id'])
              ? (int) $data['supplier_id']
              : null)
            : null;

        $input->role = isset($data['role']) ? (is_array($data['role']) ? $data['role'] : [$data['role']]) : null;
        $input->permission = isset($data['permission'])
          ? (is_array($data['permission'])
            ? $data['permission']
            : [$data['permission']])
          : null;
        $input->store = isset($data['store']) ? (is_array($data['store']) ? $data['store'] : [$data['store']]) : null;

        $input->email = $data['email'] ?? null;
        $input->store_id = $data['store_id'] ?? null;
        $input->store_group_id = $data['store_group_id'] ?? null;
        $input->role_id = $data['role_id'] ?? null;
        $input->supplier_name = $data['supplier_name'] ?? null;
        $input->user_login_id = $data['user_login_id'] ?? null;
        $input->dept_id = $data['dept_id'] ?? null;
        $input->dept_name = $data['dept_name'] ?? null;

        $input->dynamic_form_main_category_id = $data['dynamic_form_main_category_id'] ?? null;
        $input->product_main_category_id = $data['product_main_category_id'] ?? null;

        $pmcFilter = $data['parent_main_category_id'] ?? $data['main_category_id'] ?? null;
        $input->parent_main_category_id =
          isset($pmcFilter) && $pmcFilter !== '' && $pmcFilter !== 'all' && is_numeric($pmcFilter)
            ? (int) $pmcFilter
            : null;

        $mff = $data['main_form_id'] ?? null;
        $input->main_form_id =
          isset($mff) && $mff !== '' && $mff !== 'all' && is_numeric($mff)
            ? (int) $mff
            : null;

        // 🆕 Map new fields
        $input->teams_guid = $data['teams_guid'] ?? null;
        $input->teams_channel_id = $data['teams_channel_id'] ?? null;
        $input->zooms_webhook_url = $data['zooms_webhook_url'] ?? null;
        $input->zooms_token_code = $data['zooms_token_code'] ?? null;
        $input->notification_pattern_id = $data['notification_pattern_id'] ?? 0;

        return $input;
    }
}
