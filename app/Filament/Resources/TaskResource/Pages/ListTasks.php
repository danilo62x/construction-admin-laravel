<?php

namespace App\Filament\Resources\TaskResource\Pages;

use App\Filament\Resources\TaskResource;
use App\Models\Task;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListTasks extends ListRecords
{
    protected static string $resource = TaskResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }

    public function getTabs(): array
    {
        $countFor = fn (?string $status): int => $status
            ? Task::where('status', $status)->count()
            : Task::count();

        return [
            'all'          => Tab::make('Todas')->badge($countFor(null)),
            'pendente'     => Tab::make('Pendentes')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'pendente'))
                ->badge($countFor('pendente'))
                ->badgeColor('gray'),
            'em_andamento' => Tab::make('Em andamento')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'em_andamento'))
                ->badge($countFor('em_andamento'))
                ->badgeColor('info'),
            'bloqueada'    => Tab::make('Bloqueadas')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'bloqueada'))
                ->badge($countFor('bloqueada'))
                ->badgeColor('danger'),
            'concluida'    => Tab::make('Concluídas')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'concluida'))
                ->badge($countFor('concluida'))
                ->badgeColor('success'),
        ];
    }
}
