<?php

namespace App\Http\Inputs;

use App\Http\Inputs\System\BaseInput;

class TaxInput extends BaseInput
{
    public ?string $tax_name = null;

    public ?float $tax_percentage = null;

    public ?string $tax_type = null; // exclusive | inclusive

    public ?string $rounding_mode = null; // round | ceil | floor | bankers

    public ?int $rounding_unit = null; // 1 | 10 | 100 | 1000

    public ?string $apply_scope = null; // line | total

    public ?int $del_flag = null;

    public static function fromArray(array $data): static
    {
        /** @var static $input */
        $input = parent::fromArray($data);

        $input->tax_name = $data['tax_name'] ?? null;
        $input->tax_percentage = isset($data['tax_percentage']) ? (float) $data['tax_percentage'] : null;

        $input->tax_type = $data['tax_type'] ?? null;
        $input->rounding_mode = $data['rounding_mode'] ?? null;
        $input->rounding_unit = isset($data['rounding_unit']) ? (int) $data['rounding_unit'] : null;
        $input->apply_scope = $data['apply_scope'] ?? null;

        $input->del_flag = isset($data['del_flag']) ? (int) $data['del_flag'] : null;

        return $input;
    }
}
