<?php

namespace App\Filament\Resources\WorkerResource\Pages;

use App\Filament\Resources\WorkerResource;
use App\Models\Worker;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListWorkers extends ListRecords
{
    protected static string $resource = WorkerResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }

    public function getTabs(): array
    {
        return [
            'all'     => Tab::make('Todos')->badge(Worker::count()),
            'ativo'   => Tab::make('Ativos')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'ativo'))
                ->badge(Worker::where('status', 'ativo')->count())
                ->badgeColor('success'),
            'férias'  => Tab::make('Férias')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'férias'))
                ->badge(Worker::where('status', 'férias')->count())
                ->badgeColor('warning'),
            'inativo' => Tab::make('Inativos')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', 'inativo'))
                ->badge(Worker::where('status', 'inativo')->count())
                ->badgeColor('danger'),
        ];
    }
}
