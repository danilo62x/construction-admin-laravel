<?php

namespace App\Filament\Widgets;

use App\Models\Project;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class LatestProjectsWidget extends BaseWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Obras recentes';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Project::query()->with('client')->latest()->limit(6)
            )
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Obra')
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('client.name')
                    ->label('Cliente')
                    ->default('—'),
                Tables\Columns\TextColumn::make('budget')
                    ->label('Orçamento')
                    ->money('BRL'),
                Tables\Columns\TextColumn::make('progress')
                    ->label('Progresso')
                    ->suffix('%')
                    ->badge()
                    ->color(fn (int $state): string => match (true) {
                        $state === 100 => 'success',
                        $state >= 50   => 'info',
                        $state >= 20   => 'warning',
                        default        => 'gray',
                    }),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'planejamento' => 'gray',
                        'em_andamento' => 'info',
                        'concluida'    => 'success',
                        'pausada'      => 'warning',
                        default        => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'planejamento' => 'Planejamento',
                        'em_andamento' => 'Em andamento',
                        'concluida'    => 'Concluída',
                        'pausada'      => 'Pausada',
                        default        => $state,
                    }),
                Tables\Columns\TextColumn::make('due_at')
                    ->label('Prazo')
                    ->date('d/m/Y')
                    ->placeholder('—'),
            ])
            ->paginated(false);
    }
}
