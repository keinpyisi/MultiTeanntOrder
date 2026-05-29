<?php

namespace Database\Factories\Tenant\Back;

use App\Models\Tenant\Back\Supplier;
use Illuminate\Database\Eloquent\Factories\Factory;

class SupplierFactory extends Factory
{
    protected $model = Supplier::class;

    public function definition()
    {
        return [
            'supplier_name' => $this->faker->company,
            'supplier_key' => 'S_'.str_pad($this->faker->unique()->numberBetween(1, 9999), 7, '0', STR_PAD_LEFT),
            'note' => $this->faker->optional()->sentence,
            'del_flag' => false,
        ];
    }
}
