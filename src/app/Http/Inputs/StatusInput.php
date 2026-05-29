<?php

namespace App\Http\Inputs;

use App\Http\Inputs\System\BaseInput;

class StatusInput extends BaseInput
{
    public ?string $status = null;

    public ?string $status_type = null;

    public ?int $del_flag = null;

    public mixed $status_id = null;

    public ?array $status_ids = [];

    public static function fromArray(array $data): static
    {
        /** @var static $input */
        $input = parent::fromArray($data);
        $input->status = $data['status'] ?? null;
        $input->status_type = $data['status_type'] ?? null;
        $input->del_flag = $data['del_flag'] ?? null;
        $input->status_id = $data['status_id'] ?? ($data['status_ids'] ?? null);
        $input->status_ids = $data['status_ids'] ?? [];

        return $input;
    }
}
