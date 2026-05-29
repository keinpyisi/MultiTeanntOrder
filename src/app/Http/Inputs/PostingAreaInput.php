<?php

namespace App\Http\Inputs;

use App\Http\Inputs\System\BaseInput;

class PostingAreaInput extends BaseInput
{
    public ?string $area_name = null;

    public ?int $city_id = null;

    public ?int $household_count = null;

    public ?float $latitude = null;

    public ?float $longitude = null;

    public ?int $posting_unit_price = null;

    public ?int $del_flag = null;

    public ?string $city_name = null;

    public ?string $prefecture_name = null;

    public ?int $prefecture_id = null;

    public static function fromArray(array $data): static
    {
        /** @var static $input */
        $input = parent::fromArray($data);
        $input->area_name = $data['area_name'] ?? null;
        $input->city_id = $data['city_id'] ?? null;
        $input->household_count = $data['household_count'] ?? null;
        $input->latitude = $data['latitude'] ?? null;
        $input->longitude = $data['longitude'] ?? null;
        $input->posting_unit_price = $data['posting_unit_price'] ?? null;
        $input->del_flag = $data['del_flag'] ?? null;
        $input->city_name = $data['city_name'] ?? null;
        $input->prefecture_name = $data['prefecture_name'] ?? null;
        $input->prefecture_id = $data['prefecture_id'] ?? null;

        return $input;
    }
}
