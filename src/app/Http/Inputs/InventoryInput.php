<?php

namespace App\Http\Inputs;

use App\Http\Inputs\System\BaseInput;

class InventoryInput extends BaseInput
{
    public ?int $product_id = null;

    public ?string $product_cd = null;

    public ?string $size = null;

    public ?string $created_user = null;

    public ?string $updated_user = null;

    public ?int $del_flag = null;

    public static function fromArray(array $data): static
    {
        /** @var static $input */
        $input = parent::fromArray($data);
        $input->product_id = $data['product_id'] ?? null;
        $input->product_cd = $data['product_cd'] ?? null;
        $input->size = $data['size'] ?? null;
        $input->created_user = $data['created_user'] ?? null;
        $input->updated_user = $data['updated_user'] ?? null;
        $input->del_flag = $data['del_flag'] ?? null;

        return $input;
    }
}
