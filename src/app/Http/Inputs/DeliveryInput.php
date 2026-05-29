<?php

namespace App\Http\Inputs;

use App\Http\Inputs\System\BaseInput;

class DeliveryInput extends BaseInput
{
    public ?string $service_name = null;

    public ?string $description = null;

    public ?string $api = null;

    public ?string $request_key = null;

    public ?string $method = null;

    public mixed $param = null;

    public ?int $del_flag = null;

    public ?int $delivery_id = null;

    public ?string $delivery_time = null;

    public ?int $delivery_time_cost = null;

    public mixed $per_page = null;

    public static function fromArray(array $data): static
    {
        /** @var static $input */
        $input = parent::fromArray($data);
        $input->service_name = $data['service_name'] ?? null;
        $input->description = $data['description'] ?? null;
        $input->api = $data['api'] ?? null;
        $input->request_key = $data['request_key'] ?? null;
        $input->param = $data['param'] ?? null;
        $input->del_flag = $data['del_flag'] ?? null;
        $input->delivery_id = $data['delivery_id'] ?? null;
        $input->delivery_time = $data['delivery_time'] ?? null;
        $input->delivery_time_cost = $data['delivery_time_cost'] ?? null;
        $input->method = $data['method'] ?? 'GET';
        $input->per_page = $data['per_page'] ?? null;

        return $input;
    }
}
