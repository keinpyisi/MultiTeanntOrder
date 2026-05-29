<?php

namespace App\Http\Inputs;

use App\Http\Inputs\System\BaseInput;

class InvoiceInput extends BaseInput
{
    public ?int $delivery_id = null;

    public ?string $invoice_cd = null;

    public ?int $del_flag = null;

    public ?int $delivery_delivery_id = null;

    public static function fromArray(array $data): static
    {
        /** @var static $input */
        $input = parent::fromArray($data);
        // If delivery_delivery_id is needed, declare it above as well.
        $input->delivery_id = $data['delivery_id'] ?? null;
        $input->invoice_cd = $data['invoice_cd'] ?? null;
        $input->del_flag = $data['del_flag'] ?? null;

        return $input;
    }
}
