<?php

namespace App\Filament\Resources\ProjectResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class TasksRelationManager extends RelationManager
{
    protected static string $relationship = 'tasks';
    protected static ?string $title = 'Etapas';
    protected static ?string $recordTitleAttribute = 'name';
    protected static ?string $icon = 'heroicon-o-clipboard-document-list';

    protected const STATUSES = [
        'pendente'     => 'Pendente',
        'em_andamento' => 'Em andamento',
        'concluida'    => 'Concluída',
        'bloqueada'    => 'Bloqueada',
    ];

    protected const STATUS_COLORS = [
        'pendente'     => 'gray',
        'em_andamento' => 'info',
        'concluida'    => 'success',
        'bloqueada'    => 'danger',
    ];

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')
                ->label('Nome da etapa')
                ->required()
                ->maxLength(150)
                ->columnSpanFull(),
            Forms\Components\Grid::make(2)->schema([
                Forms\Components\Select::make('status')
                    ->label('Status')
                    ->options(self::STATUSES)
                    ->default('pendente')
                    ->native(false)
                    ->required(),
                Forms\Components\TextInput::make('progress')
                    ->label('Progresso (%)')
                    ->numeric()
                    ->default(0)
                    ->minValue(0)
                    ->maxValue(100)
                    ->suffix('%'),
                Forms\Components\DatePicker::make('due_at')
                    ->label('Prazo')
                    ->displayFormat('d/m/Y'),
                Forms\Components\TextInput::make('sort_order')
                    ->label('Ordem')
                    ->numeric()
                    ->default(0),
            ]),
            Forms\Components\Textarea::make('notes')
                ->label('Observações')
                ->rows(2)
                ->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->defaultSort('sort_order', 'asc')
            ->columns([
                Tables\Columns\TextColumn::make('name')
                    ->label('Etapa')
                    ->searchable()
                    ->weight('medium'),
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
                        default        => 'gray',
                    }),
                Tables\Columns\TextColumn::make('due_at')
                    ->label('Prazo')
                    ->date('d/m/Y')
                    ->placeholder('—'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make(),
            ])
            ->actions([
                Tables\Actions\Action::make('complete')
                    ->label('Concluir')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn ($record): bool => $record->status !== 'concluida')
                    ->action(function ($record): void {
                        $record->update(['status' => 'concluida', 'progress' => 100]);
                        Notification::make()->title('Etapa concluída')->success()->send();
                    }),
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
