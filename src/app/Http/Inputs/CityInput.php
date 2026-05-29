<?php

namespace App\Http\Inputs;

use App\Http\Inputs\System\BaseInput;

class CityInput extends BaseInput
{
    public ?string $city_name = null;

    public ?int $prefecture_id = null;

    public ?int $del_flag = null;

    public static function fromArray(array $data): static
    {
        /** @var static $input */
        $input = parent::fromArray($data);
        $input->city_name = $data['city_name'] ?? null;
        $input->prefecture_id = $data['prefecture_id'] ?? null;
        $input->del_flag = $data['del_flag'] ?? null;

        return $input;
    }
}
