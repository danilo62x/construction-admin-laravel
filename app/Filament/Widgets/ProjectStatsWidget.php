<?php

namespace App\Filament\Widgets;

use App\Models\Expense;
use App\Models\Project;
use App\Models\Task;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ProjectStatsWidget extends BaseWidget
{
    protected static ?int $sort = 0;

    protected static bool $isLazy = false;

    protected function getStats(): array
    {
        $totalBudget = (float) Project::query()->sum('budget');
        $totalSpent  = (float) Expense::query()->sum('amount');
        $avgProgress = (float) Project::query()->where('status', 'em_andamento')->avg('progress');
        $doneTasks   = Task::query()->where('status', 'concluida')->count();

        return [
            Stat::make('Orçamento total', 'R$ ' . number_format($totalBudget, 2, ',', '.'))
                ->description('Soma de todos os orçamentos')
                ->descriptionIcon('heroicon-m-chart-bar')
                ->color('primary'),
            Stat::make('Total gasto', 'R$ ' . number_format($totalSpent, 2, ',', '.'))
                ->description('Soma de todas as despesas')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('danger'),
            Stat::make('Progresso médio', number_format($avgProgress, 1) . '%')
                ->description('Obras em andamento')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('info'),
            Stat::make('Etapas concluídas', (string) $doneTasks)
                ->description('Total de etapas finalizadas')
                ->descriptionIcon('heroicon-m-check-circle')
                ->color('success'),
        ];
    }
}
