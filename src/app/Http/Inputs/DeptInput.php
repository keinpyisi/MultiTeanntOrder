<?php

namespace App\Http\Inputs;

use App\Http\Inputs\System\BaseInput;

class DeptInput extends BaseInput
{
    public ?string $dept_cd = null;

    public ?string $dept_name = null;

    public ?string $del_flag = null;

    public static function fromArray(array $data): static
    {
        /** @var static $input */
        $input = parent::fromArray($data);
        $input->dept_cd = $data['dept_cd'] ?? null;
        $input->dept_name = $data['dept_name'] ?? null;
        $input->del_flag = $data['del_flag'] ?? null;

        return $input;
    }
}
