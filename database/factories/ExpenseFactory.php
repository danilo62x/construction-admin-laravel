<?php

namespace Database\Factories;

use App\Models\Expense;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Expense>
 */
class ExpenseFactory extends Factory
{
    protected $model = Expense::class;

    protected static array $categories = [
        'Material'      => [
            'Cimento e argamassa',
            'Areia e brita',
            'Tijolos e blocos',
            'Aço e vergalhões',
            'Madeira e compensado',
            'Tintas e vernizes',
            'Cerâmica e porcelanato',
            'Tubos e conexões',
            'Fios elétricos',
            'Telhas e rufos',
        ],
        'Mão de obra'   => [
            'Diária pedreiro',
            'Diária eletricista',
            'Diária encanador',
            'Empreitada pintura',
            'Hora técnica engenheiro',
        ],
        'Equipamentos'  => [
            'Aluguel de andaime',
            'Aluguel de betoneira',
            'Aluguel de compressor',
            'Locação de grua',
        ],
        'Serviços'      => [
            'Transporte de entulho',
            'Limpeza de obra',
            'Vistoria técnica',
            'Aprovação projeto prefeitura',
        ],
        'Administrativo' => [
            'ART/RRT engenheiro',
            'Licença de obra',
            'Seguro de obra',
            'Material de escritório',
        ],
    ];

    public function definition(): array
    {
        $category    = $this->faker->randomElement(array_keys(self::$categories));
        $description = $this->faker->randomElement(self::$categories[$category]);

        return [
            'category'     => $category,
            'description'  => $description,
            'amount'       => $this->faker->randomFloat(2, 200, 80000),
            'expense_date' => $this->faker->dateTimeBetween('-12 months', 'now')->format('Y-m-d'),
            'receipt'      => null,
            'notes'        => $this->faker->optional(0.3)->sentence(),
        ];
    }
}
