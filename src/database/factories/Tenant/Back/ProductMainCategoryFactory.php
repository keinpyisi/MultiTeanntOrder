<?php

namespace Database\Factories\Tenant\Back;

use App\Models\Tenant\Back\ProductMainCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductMainCategoryFactory extends Factory
{
    protected $model = ProductMainCategory::class;

    public function definition()
    {
        return [
            'name' => $this->faker->unique()->word,
            'code' => $this->faker->unique()->slug,
            'description' => $this->faker->sentence,
            'is_active' => true,
        ];
    }
}
