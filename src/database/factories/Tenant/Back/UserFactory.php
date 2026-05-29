<?php

namespace Database\Factories\Tenant\Back;

use App\Models\Tenant\Back\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class UserFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = User::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'login_id' => $this->faker->unique()->userName,
            'user_name' => $this->faker->name,
            'password' => bcrypt('password'),
            'remember_token' => Str::random(10),
        ];
    }
}
