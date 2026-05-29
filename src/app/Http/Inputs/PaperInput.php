<?php

namespace App\Http\Inputs;

use App\Http\Inputs\System\BaseInput;

class PaperInput extends BaseInput
{
    public ?string $paper_name = null;

    public ?string $paper_type = null;

    public ?string $paper_size = null;

    public ?string $printing_color_front = null;

    public ?string $printing_color_back = null;

    public ?string $printing_machine = null;

    public mixed $printing_unit_price = null;

    public ?int $del_flag = null;

    public static function fromArray(array $data): static
    {
        /** @var static $input */
        $input = parent::fromArray($data);
        $input->paper_name = $data['paper_name'] ?? null;
        $input->paper_type = $data['paper_type'] ?? null;
        $input->paper_size = $data['paper_size'] ?? null;
        $input->printing_color_front = $data['printing_color_front'] ?? null;
        $input->printing_color_back = $data['printing_color_back'] ?? null;
        $input->printing_machine = $data['printing_machine'] ?? null;
        $input->printing_unit_price = $data['printing_unit_price'] ?? null;
        $input->del_flag = $data['del_flag'] ?? null;

        return $input;
    }
}
