<?php

namespace App\Filament\Resources\ProjectResource\Pages;

use App\Filament\Resources\ProjectResource;
use App\Filament\Widgets\ProjectStatsWidget;
use App\Models\Project;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListProjects extends ListRecords
{
    protected static string $resource = ProjectResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            ProjectStatsWidget::class,
        ];
    }

    public function getTabs(): array
    {
        $countFor = fn (?string $status): int => $status
            ? Project::where('status', $status)->count()
            : Project::count();

        return [
            'all'          => Tab::make('Todas')->badge($countFor(null)),
            'planejamento' => Tab::make('Planejamento')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'planejamento'))
                ->badge($countFor('planejamento'))
                ->badgeColor('gray'),
            'em_andamento' => Tab::make('Em andamento')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'em_andamento'))
                ->badge($countFor('em_andamento'))
                ->badgeColor('info'),
            'pausada'      => Tab::make('Pausadas')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'pausada'))
                ->badge($countFor('pausada'))
                ->badgeColor('warning'),
            'concluida'    => Tab::make('Concluídas')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'concluida'))
                ->badge($countFor('concluida'))
                ->badgeColor('success'),
        ];
    }
}
