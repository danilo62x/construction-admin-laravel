<?php

namespace Database\Factories;

use App\Models\Task;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Task>
 */
class TaskFactory extends Factory
{
    protected $model = Task::class;

    protected static array $taskNames = [
        'Fundação e Alicerce',
        'Estrutura em Concreto',
        'Alvenaria e Vedação',
        'Instalação Elétrica',
        'Instalação Hidráulica',
        'Cobertura e Telhado',
        'Reboco e Massa Corrida',
        'Revestimento Cerâmico',
        'Pintura Interna',
        'Pintura Externa',
        'Esquadrias e Portas',
        'Piso e Acabamentos',
        'Instalação de Gás',
        'Paisagismo',
        'Limpeza Final e Entrega',
    ];

    protected static array $statuses = [
        'pendente',
        'em_andamento',
        'concluida',
        'bloqueada',
    ];

    public function definition(): array
    {
        $status   = $this->faker->randomElement(self::$statuses);
        $progress = match ($status) {
            'pendente'     => 0,
            'em_andamento' => $this->faker->numberBetween(10, 80),
            'concluida'    => 100,
            'bloqueada'    => $this->faker->numberBetween(0, 40),
            default        => 0,
        };

        return [
            'name'       => $this->faker->randomElement(self::$taskNames),
            'status'     => $status,
            'progress'   => $progress,
            'due_at'     => $this->faker->optional(0.7)->dateTimeBetween('now', '+6 months')?->format('Y-m-d'),
            'notes'      => $this->faker->optional(0.4)->sentence(),
            'sort_order' => $this->faker->numberBetween(1, 15),
        ];
    }
}
