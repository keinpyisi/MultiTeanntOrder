<?php

namespace App\Http\Inputs;

use App\Http\Inputs\System\BaseInput;

class SupplierInput extends BaseInput
{
    public ?string $supplier_name = null;

    public ?string $note = null;

    public ?string $supplier_key = null;

    public ?int $del_flag = null;

    public ?string $product_cd = null;

    public ?array $supplier_keys = [];

    // === NEW (billing) ===
    public mixed $billing_closing_day = null; // 1-31 / 99(月末) / null

    public array|string|null $billing_rule = null; // JSON string or array or null

    /** @var array<int, string>|null */
    public ?array $category_types = null;

    /** @var array<int, int>|null */
    public ?array $linked_honbu_supplier_ids = null;

    public static function fromArray(array $data): static
    {
        /** @var static $input */
        $input = parent::fromArray($data);
        $input->supplier_name = $data['supplier_name'] ?? null;
        $input->note = $data['note'] ?? null;
        $input->supplier_key = $data['supplier_key'] ?? null;
        $input->del_flag = $data['del_flag'] ?? null;
        $input->product_cd = $data['product_cd'] ?? null;
        $input->supplier_keys = $data['supplier_keys'] ?? [];
        // === NEW (billing) ===
        $input->billing_closing_day =
          isset($data['billing_closing_day']) && $data['billing_closing_day'] !== ''
            ? (int) $data['billing_closing_day']
            : null;

        // Accept either:
        // - array (already decoded)
        // - JSON string (decode safely)
        // - null/empty string => null
        $rawRule = $data['billing_rule'] ?? null;
        if ($rawRule === '' || $rawRule === null) {
            $input->billing_rule = null;
        } elseif (is_array($rawRule)) {
            $input->billing_rule = $rawRule;
        } elseif (is_string($rawRule)) {
            try {
                $decoded = json_decode($rawRule, true, 512, JSON_THROW_ON_ERROR);
                $input->billing_rule = is_array($decoded) ? $decoded : null;
            } catch (\Throwable $e) {
                $input->billing_rule = null;
            }
        } else {
            $input->billing_rule = null;
        }

        $rawTypes = $data['category_types'] ?? null;
        if ($rawTypes === '' || $rawTypes === null) {
            $input->category_types = null;
        } elseif (is_array($rawTypes)) {
            $input->category_types = $rawTypes;
        } elseif (is_string($rawTypes)) {
            try {
                $decoded = json_decode($rawTypes, true, 512, JSON_THROW_ON_ERROR);
                $input->category_types = is_array($decoded) ? $decoded : null;
            } catch (\Throwable) {
                $input->category_types = null;
            }
        }

        $rawLinked = $data['linked_honbu_supplier_ids'] ?? null;
        if ($rawLinked === '' || $rawLinked === null) {
            $input->linked_honbu_supplier_ids = null;
        } elseif (is_array($rawLinked)) {
            $input->linked_honbu_supplier_ids = array_values(
                array_filter(array_map(static fn ($v) => (int) $v, $rawLinked), static fn ($v) => $v > 0),
            );
        } elseif (is_string($rawLinked)) {
            try {
                $decoded = json_decode($rawLinked, true, 512, JSON_THROW_ON_ERROR);
                $input->linked_honbu_supplier_ids = is_array($decoded)
                    ? array_values(array_filter(array_map(static fn ($v) => (int) $v, $decoded), static fn ($v) => $v > 0))
                    : null;
            } catch (\Throwable) {
                $input->linked_honbu_supplier_ids = null;
            }
        }

        return $input;
    }
}
