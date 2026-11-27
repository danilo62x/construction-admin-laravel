<?php

namespace App\Filament\Resources\ClientResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class ProjectsRelationManager extends RelationManager
{
    protected static string $relationship = 'projects';
    protected static ?string $title = 'Obras';
    protected static ?string $recordTitleAttribute = 'name';
    protected static ?string $icon = 'heroicon-o-building-office-2';

    protected const STATUSES = [
        'planejamento' => 'Planejamento',
        'em_andamento' => 'Em andamento',
        'concluida'    => 'Concluída',
        'pausada'      => 'Pausada',
    ];

    protected const STATUS_COLORS = [
        'planejamento' => 'gray',
        'em_andamento' => 'info',
        'concluida'    => 'success',
        'pausada'      => 'warning',
    ];

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')
                ->label('Nome da obra')
                ->required()
                ->maxLength(150)
                ->columnSpanFull(),
            Forms\Components\TextInput::make('address')
                ->label('Endereço')
                ->columnSpanFull(),
            Forms\Components\Grid::make(2)->schema([
                Forms\Components\TextInput::make('budget')
                    ->label('Orçamento')
                    ->numeric()
                    ->prefix('R$')
                    ->default(0),
                Forms\Components\Select::make('status')
                    ->label('Status')
                    ->options(self::STATUSES)
                    ->default('planejamento')
                    ->native(false)
                    ->required(),
                Forms\Components\DatePicker::make('started_at')
                    ->label('Início')
                    ->displayFormat('d/m/Y'),
                Forms\Components\DatePicker::make('due_at')
                    ->label('Previsão término')
                    ->displayFormat('d/m/Y'),
            ]),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Obra')
                    ->searchable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('budget')
                    ->label('Orçamento')
                    ->money('BRL'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => self::STATUS_COLORS[$state] ?? 'gray')
                    ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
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
                Tables\Columns\TextColumn::make('due_at')
                    ->label('Previsão')
                    ->date('d/m/Y'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }
}
