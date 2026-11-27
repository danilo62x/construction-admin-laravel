<?php

namespace Database\Factories;

use App\Models\Worker;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Worker>
 */
class WorkerFactory extends Factory
{
    protected $model = Worker::class;

    protected static array $roles = [
        'Pedreiro',
        'Eletricista',
        'Encanador',
        'Mestre de obras',
        'Pintor',
        'Carpinteiro',
        'Azulejista',
        'Gesseiro',
        'Serralheiro',
        'Engenheiro civil',
    ];

    public function definition(): array
    {
        $name = $this->faker->name('male');
        $rate = $this->faker->randomFloat(2, 150, 800);

        return [
            'name'       => $name,
            'role'       => $this->faker->randomElement(self::$roles),
            'phone'      => $this->faker->phoneNumber(),
            'email'      => $this->faker->boolean(60) ? $this->faker->unique()->safeEmail() : null,
            'daily_rate' => $rate,
            'document'   => $this->faker->optional(0.7)->numerify('###.###.###-##'),
            'avatar'     => 'https://ui-avatars.com/api/?background=0284c7&color=fff&name=' . urlencode($name),
            'status'     => $this->faker->randomElement(['ativo', 'ativo', 'ativo', 'inativo']),
            'notes'      => $this->faker->optional(0.3)->sentence(),
        ];
    }
}
