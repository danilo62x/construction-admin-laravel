<?php

namespace App\Filament\Widgets;

use App\Models\Client;
use App\Models\Expense;
use App\Models\Project;
use App\Models\Task;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ConstructionStatsOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $totalCost       = (float) Expense::query()->sum('amount');
        $activeProjects  = Project::query()->where('status', 'em_andamento')->count();
        $pendingTasks    = Task::query()->whereIn('status', ['pendente', 'em_andamento'])->count();
        $totalClients    = Client::query()->count();

        return [
            Stat::make('Obras em andamento', (string) $activeProjects)
                ->description('Projetos ativos no momento')
                ->descriptionIcon('heroicon-m-building-office')
                ->color('info'),
            Stat::make('Custo total', 'R$ ' . number_format($totalCost, 2, ',', '.'))
                ->description('Soma de todas as despesas')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('danger'),
            Stat::make('Etapas abertas', (string) $pendingTasks)
                ->description('Pendentes + em andamento')
                ->descriptionIcon('heroicon-m-clipboard-document-list')
                ->color('warning'),
            Stat::make('Clientes', (string) $totalClients)
                ->description('Total de clientes cadastrados')
                ->descriptionIcon('heroicon-m-building-office-2')
                ->color('success'),
        ];
    }
}
