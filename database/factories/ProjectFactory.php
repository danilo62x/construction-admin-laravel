<?php

namespace Database\Factories;

use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Project>
 */
class ProjectFactory extends Factory
{
    protected $model = Project::class;

    protected static array $projectNames = [
        'Residência Família Silva',
        'Reforma Apartamento Centro',
        'Construção Galpão Industrial',
        'Ampliação Loja Comercial',
        'Obra Escola Municipal',
        'Reforma Escritório Corporativo',
        'Construção Condomínio Residencial',
        'Reforma Hospital Infantil',
        'Ampliação Fábrica de Calçados',
        'Construção Posto de Saúde',
        'Reforma Mercado Municipal',
        'Construção Academia de Esportes',
        'Obra Sede da Empresa',
        'Reforma Restaurante Panorâmico',
        'Construção Creche Comunitária',
    ];

    protected static array $statuses = [
        'planejamento',
        'em_andamento',
        'em_andamento',
        'em_andamento',
        'concluida',
        'pausada',
    ];

    protected static array $ufs = ['SP', 'RJ', 'MG', 'PR', 'RS', 'SC', 'BA', 'GO'];

    public function definition(): array
    {
        $status   = $this->faker->randomElement(self::$statuses);
        $progress = match ($status) {
            'planejamento' => $this->faker->numberBetween(0, 10),
            'em_andamento' => $this->faker->numberBetween(15, 85),
            'concluida'    => 100,
            'pausada'      => $this->faker->numberBetween(10, 60),
            default        => 0,
        };

        $startedAt = match ($status) {
            'planejamento' => null,
            default        => $this->faker->dateTimeBetween('-12 months', '-1 month')->format('Y-m-d'),
        };

        $seed = Str::random(8);

        return [
            'name'        => $this->faker->randomElement(self::$projectNames) . ' ' . $this->faker->year(),
            'address'     => $this->faker->streetAddress(),
            'city'        => $this->faker->city(),
            'state'       => $this->faker->randomElement(self::$ufs),
            'budget'      => $this->faker->randomFloat(2, 50000, 2000000),
            'status'      => $status,
            'progress'    => $progress,
            'started_at'  => $startedAt,
            'due_at'      => $this->faker->dateTimeBetween('+1 month', '+18 months')->format('Y-m-d'),
            'description' => '<p>' . $this->faker->paragraph() . '</p>',
            'image'       => 'https://picsum.photos/seed/' . $seed . '/800/400',
        ];
    }
}
