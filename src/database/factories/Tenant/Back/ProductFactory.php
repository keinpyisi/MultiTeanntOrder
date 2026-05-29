<?php

namespace Database\Factories\Tenant\Back;

use App\Models\Tenant\Back\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition()
    {
        return [
            'product_name' => $this->faker->words(3, true),
            'product_cd' => 'P'.$this->faker->unique()->numberBetween(1000, 9999),
            'chirashi_id' => null,
            'chirashi_thumbnail' => null,
            'supplier_supplier_id' => null, // Set in tests
            'inventory' => $this->faker->numberBetween(0, 100),
            'safety_inventory' => $this->faker->numberBetween(5, 20),
            'shipping_days' => $this->faker->numberBetween(1, 7),
            'lots' => $this->faker->numberBetween(1, 10),
            'material' => $this->faker->optional()->word,
            'product_status_product_status_id' => null, // Set in tests
            'del_flag' => false,
            'description' => $this->faker->optional()->sentence,
        ];
    }
}
