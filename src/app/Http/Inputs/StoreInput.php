<?php

namespace App\Http\Inputs;

use App\Http\Inputs\System\BaseInput;
use App\Models\Tenant\Back\StoreTenantDefine;

class StoreInput extends BaseInput
{
    public ?int $city_city_id = null;

    public ?int $store_area_store_area_id = null;

    public ?int $prefecture_prefecture_id = null;

    public ?int $store_area_id = null;

    public ?int $city_id = null;

    public ?int $prefecture_id = null;

    public ?string $store_cd = null;

    public ?int $store_id = null;

    public ?string $store_name = null;

    public ?string $store_official_name = null;

    public ?string $store_hours = null;

    /** @var array<int, array{product_main_category_id: int, year_month?: string, price: int, used_monthly_price?: int}>|null */
    public ?array $store_main_category_prices = null;

    public ?string $postal_code = null;

    public ?string $address = null;

    public mixed $latitude = null;

    public mixed $longitude = null;

    public ?string $phone_no = null;

    public ?int $store_delivery_price = null;

    public ?int $del_flag = null;

    public ?int $param_user_id = null;

    public mixed $user_id = null;

    public ?int $posting_area_id = null;

    public ?string $group_name = null;

    public ?string $note = null;

    public ?array $pricing_rules = null;

    public ?string $city_name = null;

    public ?string $prefecture_name = null;

    public ?string $store_area_name = null;

    public ?int $store_group_id = null;

    public ?string $store_group_name = null;

    public ?array $user_id_array = null;

    public ?array $posting_area_array = null;

    public ?array $store_user_array = null; // For store user management

    public mixed $rental_delivery_day = null;

    public static function fromArray(array $data): static
    {
        /** @var static $input */
        $input = parent::fromArray($data);

        $input->city_city_id = $data['city_city_id'] ?? null;
        $input->store_area_store_area_id = $data['store_area_store_area_id'] ?? null;
        $input->prefecture_prefecture_id = $data['prefecture_prefecture_id'] ?? null;
        $input->store_area_id = $data['store_area_id'] ?? null;
        $input->city_id = $data['city_id'] ?? null;
        $input->prefecture_id = $data['prefecture_id'] ?? null;
        $input->store_cd = $data['store_cd'] ?? null;
        $input->store_name = $data['store_name'] ?? null;
        $input->store_official_name = $data['store_official_name'] ?? null;
        $input->store_hours = $data['store_hours'] ?? null;
        $input->store_main_category_prices = $data['store_main_category_prices'] ?? null;
        $input->postal_code = $data['postal_code'] ?? null;
        $input->address = $data['address'] ?? null;
        $input->latitude = $data['latitude'] ?? null;
        $input->longitude = $data['longitude'] ?? null;
        $input->phone_no = $data['phone_no'] ?? null;
        $input->store_delivery_price = $data['store_delivery_price'] ?? null;
        $input->del_flag = $data['del_flag'] ?? null;
        $input->store_id = $data['store_id'] ?? null;
        $input->param_user_id = $data['param_user_id'] ?? null;
        $input->user_id = $data['user_id'] ?? null;
        $input->posting_area_id = $data['posting_area_id'] ?? null;
        $input->group_name = $data['group_name'] ?? null;
        $input->note = $data['note'] ?? null;
        $input->pricing_rules = $data['pricing_rules'] ?? null;
        $input->city_name = $data['city_name'] ?? null;
        $input->prefecture_name = $data['prefecture_name'] ?? null;
        $input->store_area_name = $data['store_area_name'] ?? null;

        $input->store_group_id = $data['store_group_id'] ?? null;
        $input->store_group_name = $data['store_group_name'] ?? null;
        $input->user_id_array = $data['user_id_array'] ?? null;
        $input->posting_area_array = $data['posting_area_array'] ?? null;
        $input->store_user_array = $data['store_user_array'] ?? null;

        // rental_delivery_day can be an array (from checkboxes) or a string
        $input->rental_delivery_day = $data['rental_delivery_day'] ?? null;

        // Dynamic tenant-defined fields (item_1 ~ item_N)
        for ($i = 1; $i <= StoreTenantDefine::total_items; $i++) {
            $itemKey = "item_{$i}";
            if (array_key_exists($itemKey, $data)) {
                $input->$itemKey = $data[$itemKey];
            }
        }

        return $input;
    }
}
