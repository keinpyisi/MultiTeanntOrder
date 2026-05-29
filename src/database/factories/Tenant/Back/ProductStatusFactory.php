<?php

namespace Database\Factories\Tenant\Back;

use App\Models\Tenant\Back\ProductStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductStatusFactory extends Factory
{
    protected $model = ProductStatus::class;

    public function definition()
    {
        return [
            'product_status' => $this->faker->randomElement(['Active', 'Inactive', 'Pending', 'Discontinued']),
            'type' => $this->faker->randomElement(['active', 'inactive']),
            'del_flag' => false,
        ];
    }
}
