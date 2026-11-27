<?php

namespace App\Filament\Resources;

use App\Filament\Resources\TaskResource\Pages;
use App\Models\Task;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class TaskResource extends Resource
{
    protected static ?string $model = Task::class;
    protected static ?string $recordTitleAttribute = 'name';
    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';
    protected static ?string $navigationGroup = 'Obras';
    protected static ?string $navigationLabel = 'Etapas';
    protected static ?string $modelLabel = 'Etapa';
    protected static ?string $pluralModelLabel = 'Etapas';
    protected static ?int $navigationSort = 2;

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

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'project.name'];
    }

    public static function getGlobalSearchResultDetails($record): array
    {
        return [
            'Obra'     => $record->project?->name ?? '—',
            'Status'   => self::STATUSES[$record->status] ?? $record->status,
            'Progresso' => $record->progress . '%',
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::where('status', 'em_andamento')->count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'info';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Etapa')
                    ->description('Identifique a etapa e vincule à obra.')
                    ->icon('heroicon-o-clipboard-document-list')
                    ->schema([
                        Forms\Components\Select::make('project_id')
                            ->label('Obra')
                            ->relationship('project', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('name')
                            ->label('Nome da etapa')
                            ->required()
                            ->maxLength(150)
                            ->columnSpanFull(),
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
                            ->label('Ordem de exibição')
                            ->numeric()
                            ->default(0),
                        Forms\Components\Textarea::make('notes')
                            ->label('Observações')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('project.name')
                    ->label('Obra')
                    ->searchable()
                    ->sortable()
                    ->limit(30),
                Tables\Columns\TextColumn::make('name')
                    ->label('Etapa')
                    ->searchable()
                    ->sortable()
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
                        $state >= 20   => 'warning',
                        default        => 'gray',
                    })
                    ->sortable(),
                Tables\Columns\TextColumn::make('due_at')
                    ->label('Prazo')
                    ->date('d/m/Y')
                    ->sortable()
                    ->placeholder('—'),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Criado')
                    ->dateTime('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(self::STATUSES)
                    ->multiple(),
                Tables\Filters\SelectFilter::make('project')
                    ->label('Obra')
                    ->relationship('project', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\Filter::make('overdue')
                    ->label('Atrasadas')
                    ->query(fn (Builder $query): Builder => $query->where('due_at', '<', now())->whereNotIn('status', ['concluida']))
                    ->toggle(),
                Tables\Filters\Filter::make('due_at')
                    ->form([
                        Forms\Components\DatePicker::make('from')->label('Prazo de'),
                        Forms\Components\DatePicker::make('until')->label('Prazo até'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'], fn (Builder $q, $v): Builder => $q->whereDate('due_at', '>=', $v))
                            ->when($data['until'], fn (Builder $q, $v): Builder => $q->whereDate('due_at', '<=', $v));
                    }),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\Action::make('complete')
                    ->label('Concluir')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Task $record): bool => $record->status !== 'concluida')
                    ->action(function (Task $record): void {
                        $record->update(['status' => 'concluida', 'progress' => 100]);
                        Notification::make()->title('Etapa concluída')->success()->send();
                    }),
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make(),
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\DeleteAction::make(),
                    Tables\Actions\RestoreAction::make(),
                    Tables\Actions\ForceDeleteAction::make(),
                ]),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('markInProgress')
                        ->label('Iniciar etapas')
                        ->icon('heroicon-o-play')
                        ->color('info')
                        ->action(fn ($records) => $records->each->update(['status' => 'em_andamento']))
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\BulkAction::make('markDone')
                        ->label('Concluir etapas')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(fn ($records) => $records->each->update(['status' => 'concluida', 'progress' => 100]))
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('due_at', 'asc');
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Etapa')
                    ->schema([
                        Infolists\Components\TextEntry::make('project.name')->label('Obra')->weight('bold'),
                        Infolists\Components\TextEntry::make('name')->label('Etapa')->size('lg')->weight('bold'),
                        Infolists\Components\TextEntry::make('status')
                            ->label('Status')
                            ->badge()
                            ->color(fn (string $state): string => self::STATUS_COLORS[$state] ?? 'gray')
                            ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
                        Infolists\Components\TextEntry::make('progress')->label('Progresso')->suffix('%')->badge()->color('info'),
                        Infolists\Components\TextEntry::make('due_at')->label('Prazo')->date('d/m/Y')->placeholder('—'),
                        Infolists\Components\TextEntry::make('notes')->label('Observações')->placeholder('—')->columnSpanFull(),
                    ])
                    ->columns(3),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListTasks::route('/'),
            'create' => Pages\CreateTask::route('/create'),
            'view'   => Pages\ViewTask::route('/{record}'),
            'edit'   => Pages\EditTask::route('/{record}/edit'),
        ];
    }
}
