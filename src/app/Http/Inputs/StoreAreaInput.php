<?php

namespace App\Http\Inputs;

use App\Http\Inputs\System\BaseInput;

class StoreAreaInput extends BaseInput
{
    public ?string $store_area_name = null;

    public ?int $del_flag = null;

    public static function fromArray(array $data): static
    {
        /** @var static $input */
        $input = parent::fromArray($data);
        $input->store_area_name = $data['store_area_name'] ?? null;
        $input->del_flag = $data['del_flag'] ?? null;

        return $input;
    }
}
