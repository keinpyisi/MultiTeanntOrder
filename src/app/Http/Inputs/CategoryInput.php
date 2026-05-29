<?php

namespace App\Http\Inputs;

use App\Http\Inputs\System\BaseInput;

class CategoryInput extends BaseInput
{
    public ?string $category_cd = null;

    public ?string $category_name = null;

    public ?int $del_flag = null;

    public ?int $parent_cat_id = null;

    public ?int $child_cat_id = null;

    // Add these two new dynamic filter properties
    public ?string $column = null;

    public ?array $data = null;

    public ?string $parent_category_name = null;

    public ?string $child_category_name = null;

    public ?string $category_type = null;

    public ?bool $preview = false;

    public ?bool $only_standalone = false;

    public ?int $product_main_category_id = null;

    public mixed $visibility = null;

    public mixed $main_category_name = null;

    public ?int $display_order = null;

    /** When true, tree is restricted to current user's product main categories (for expense etc.). */
    public mixed $filter_by_user_main_categories = null;

    public static function fromArray(array $data): static
    {
        /** @var static $input */
        $input = parent::fromArray($data);
        $input->category_cd = $data['category_cd'] ?? null;
        $input->category_name = $data['category_name'] ?? null;
        $input->del_flag = $data['del_flag'] ?? null;
        $input->parent_cat_id = $data['parent_cat_id'] ?? null;
        $input->child_cat_id = $data['child_cat_id'] ?? null;
        // Handle dynamic filtering
        $input->column = $data['column'] ?? null;
        $input->data = $data['data'] ?? null;
        $input->preview = $data['preview'] ?? null;
        $input->only_standalone = $data['only_standalone'] ?? null;

        $input->parent_category_name = $data['parent_category_name'] ?? null;
        $input->child_category_name = $data['child_category_name'] ?? null;
        $input->category_type = $data['category_type'] ?? null;
        $input->product_main_category_id = $data['product_main_category_id'] ?? null;
        $input->visibility_flag = $data['visibility_flag'] ?? null;
        $input->main_category_name = $data['main_category_name'] ?? null;
        $input->display_order = $data['display_order'] ?? null;
        $input->filter_by_user_main_categories = $data['filter_by_user_main_categories'] ?? null;

        return $input;
    }
}
