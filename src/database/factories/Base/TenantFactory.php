<?php

namespace Database\Factories\Base;

use App\Models\Base\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

class TenantFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Tenant::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'tenent_unique_key' => $this->faker->unique()->uuid,
            'client_name' => $this->faker->company,
            'account_name' => $this->faker->userName,
            'domain' => $this->faker->unique()->domainName,
            'database' => $this->faker->unique()->word,
            'kana' => $this->faker->optional()->name,
            'genre' => $this->faker->optional()->word,
            'person_in_charge' => $this->faker->optional()->name,
            'tel' => $this->faker->optional()->phoneNumber,
            'address' => $this->faker->optional()->address,
            'post_code' => $this->faker->optional()->postcode,
            'fax_number' => $this->faker->optional()->phoneNumber,
            'e_mail' => $this->faker->optional()->email,
            'homepage' => $this->faker->optional()->url,
            'support_mail' => $this->faker->optional()->email,
            'note' => $this->faker->optional()->sentence,
            'del_flag' => false,
        ];
    }
}
