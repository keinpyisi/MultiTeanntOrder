<?php

namespace App\Http\Inputs;

use App\Http\Inputs\System\BaseInput;

class PrefectureInput extends BaseInput
{
    public ?string $prefecture_name = null;

    public ?int $del_flag = null;

    public static function fromArray(array $data): static
    {
        /** @var static $input */
        $input = parent::fromArray($data);
        $input->prefecture_name = $data['prefecture_name'] ?? null;
        $input->del_flag = $data['del_flag'] ?? null;

        return $input;
    }
}
