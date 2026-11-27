<?php

namespace App\Filament\Widgets;

use App\Models\Expense;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;

class ExpensesChartWidget extends ChartWidget
{
    protected static ?int $sort = 2;

    protected static ?string $heading = 'Gastos por mês';

    protected function getData(): array
    {
        $labels   = [];
        $totals   = [];
        $material = [];
        $labor    = [];

        $months = [
            1 => 'Jan', 2 => 'Fev', 3 => 'Mar', 4 => 'Abr', 5 => 'Mai', 6 => 'Jun',
            7 => 'Jul', 8 => 'Ago', 9 => 'Set', 10 => 'Out', 11 => 'Nov', 12 => 'Dez',
        ];

        for ($i = 5; $i >= 0; $i--) {
            $date = Carbon::now()->startOfMonth()->subMonths($i);

            $labels[] = $months[(int) $date->format('n')] . '/' . $date->format('y');

            $totals[] = (float) Expense::query()
                ->whereYear('expense_date', $date->year)
                ->whereMonth('expense_date', $date->month)
                ->sum('amount');

            $material[] = (float) Expense::query()
                ->whereYear('expense_date', $date->year)
                ->whereMonth('expense_date', $date->month)
                ->where('category', 'Material')
                ->sum('amount');

            $labor[] = (float) Expense::query()
                ->whereYear('expense_date', $date->year)
                ->whereMonth('expense_date', $date->month)
                ->where('category', 'Mão de obra')
                ->sum('amount');
        }

        if (array_sum($totals) === 0.0) {
            $totals   = [48000, 72000, 95000, 63000, 110000, 88000];
            $material = [22000, 35000, 44000, 28000, 55000, 41000];
            $labor    = [18000, 25000, 38000, 24000, 42000, 32000];
        }

        return [
            'datasets' => [
                [
                    'label'           => 'Total de gastos (R$)',
                    'data'            => $totals,
                    'borderColor'     => '#dc2626',
                    'backgroundColor' => 'rgba(220, 38, 38, 0.12)',
                    'fill'            => true,
                ],
                [
                    'label'           => 'Material',
                    'data'            => $material,
                    'borderColor'     => '#f97316',
                    'backgroundColor' => 'rgba(249, 115, 22, 0.10)',
                    'fill'            => false,
                ],
                [
                    'label'           => 'Mão de obra',
                    'data'            => $labor,
                    'borderColor'     => '#0284c7',
                    'backgroundColor' => 'rgba(2, 132, 199, 0.10)',
                    'fill'            => false,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
