<?php

namespace App\Http\Inputs;

use App\Http\Inputs\System\BaseInput;

/**
 * 経費サマリー検索条件 Input
 *
 * Blade UI parameters:
 * - from (date)
 * - to (date)
 * - category
 * - store
 *
 * Supports:
 * - 子カテゴリ展開
 * - 複数カテゴリ
 * - 複数店舗
 * - キーワード検索（任意）
 */
class ExpenseCategoryInput extends BaseInput
{
    // ===== Base filters =====
    public ?string $from = null; // "2024-01-01"

    public ?string $to = null; // "2024-12-31"

    // ===== Category =====
    public array|string|null $category_id = null; // single category

    public array|string|null $category_ids = null; // multi

    public ?int $depth = 1; // category depth

    public bool $include_descendants = true; // expand category tree

    // ===== Store =====
    public array|string|null $store_id = null; // single store

    public array|string|null $store_ids = null; // multi

    // ===== Keyword (optional) =====
    public ?string $keyword = null;

    public ?string $type = null;

    // ===== Flags =====
    public ?int $del_flag = null;

    public mixed $category_name = null;

    public mixed $expenses_category_name = null;

    public ?string $mode = null;

    public mixed $store_group_id = null;

    public mixed $accounting_target_month = null;

    /** Same shape as OrderInput (third_index): areaIds, storeIds, groupIds */
    public array $filters = [];

    public mixed $supplier_ids = null;

    public mixed $area_id = null;

    public mixed $area_ids = null;

    public mixed $use_invoice_month = null;

    public static function fromArray(array $data): static
    {
        /** @var static $input */
        $input = parent::fromArray($data);

        // ===== Dates =====
        $input->from = $data['from'] ?? null;
        $input->to = $data['to'] ?? null;

        // ===== Category =====
        $input->category_id = $data['category_id'] ?? null;
        $input->category_ids = $data['category_ids'] ?? null;
        $input->mode = $data['mode'] ?? null;
        $input->store_group_id = $data['store_group_id'] ?? null;
        // normalize category_ids → always array
        if (! empty($input->category_id) && empty($input->category_ids)) {
            $input->category_ids = [$input->category_id];
        }
        $input->accounting_target_month = $data['accounting_target_month'] ?? null;
        $input->filters = isset($data['filters']) && is_array($data['filters']) ? $data['filters'] : [];
        $input->supplier_ids = $data['supplier_ids'] ?? null;
        $input->area_id = $data['area_id'] ?? null;
        $input->area_ids = $data['area_ids'] ?? null;
        $input->use_invoice_month = $data['use_invoice_month'] ?? null;
        $input->depth = isset($data['depth']) ? (int) $data['depth'] : 1;
        $input->include_descendants = $data['include_descendants'] ?? true;

        // ===== Store =====
        $input->store_id = $data['store_id'] ?? null;
        $input->store_ids = $data['store_ids'] ?? null;

        $input->category_name = $data['category_name'] ?? null;
        $input->expenses_category_name = $data['expenses_category_name'] ?? null;
        // normalize store_ids → always array
        if (! empty($input->store_id) && empty($input->store_ids)) {
            $input->store_ids = [$input->store_id];
        }

        // ===== Keyword =====
        $input->keyword = $data['keyword'] ?? null;
        $input->type = $data['type'] ?? null;

        // ===== Flags =====
        $input->del_flag = $data['del_flag'] ?? null;

        return $input;
    }
}
