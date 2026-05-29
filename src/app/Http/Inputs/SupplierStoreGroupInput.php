<?php

namespace App\Http\Inputs;

use App\Http\Inputs\System\BaseInput;

class SupplierStoreGroupInput extends BaseInput
{
    public ?int $supplier_id = null;

    public ?string $group_name = null;

    public ?string $supplier_name = null;

    public ?array $store_ids_array = null;

    public ?string $store_names = null;

    public ?bool $preview = false;

    public ?array $data = null;

    public static function fromArray(array $data): static
    {
        /** @var static $input */
        $input = parent::fromArray($data);
        $input->supplier_id = isset($data['supplier_id']) ? (int) $data['supplier_id'] : null;
        $input->group_name = $data['group_name'] ?? null;
        $input->supplier_name = $data['supplier_name'] ?? null;
        $input->store_ids_array = $data['store_ids_array'] ?? null;
        $input->store_names = $data['store_names'] ?? null;
        $input->preview = $data['preview'] ?? false;
        $input->data = $data['data'] ?? null;

        return $input;
    }
}
