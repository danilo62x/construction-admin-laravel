<?php

namespace Database\Factories;

use App\Models\Client;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Client>
 */
class ClientFactory extends Factory
{
    protected $model = Client::class;

    public function definition(): array
    {
        $name = $this->faker->name();
        $states = ['SP', 'RJ', 'MG', 'PR', 'RS', 'SC', 'BA', 'GO'];

        return [
            'name'    => $name,
            'email'   => $this->faker->unique()->safeEmail(),
            'phone'   => $this->faker->phoneNumber(),
            'company' => $this->faker->optional(0.7)->company(),
            'document' => $this->faker->optional(0.6)->numerify('###.###.###-##'),
            'city'    => $this->faker->city(),
            'state'   => $this->faker->randomElement($states),
            'address' => $this->faker->streetAddress(),
            'avatar'  => 'https://ui-avatars.com/api/?background=f97316&color=fff&name=' . urlencode($name),
            'notes'   => $this->faker->optional(0.4)->sentence(),
            'status'  => $this->faker->randomElement(['active', 'active', 'active', 'inactive']),
        ];
    }
}
