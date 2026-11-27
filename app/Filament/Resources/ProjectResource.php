<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProjectResource\Pages;
use App\Filament\Resources\ProjectResource\RelationManagers;
use App\Models\Client;
use App\Models\Project;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\Summarizers\Average;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ProjectResource extends Resource
{
    protected static ?string $model = Project::class;
    protected static ?string $recordTitleAttribute = 'name';
    protected static ?string $navigationIcon = 'heroicon-o-building-office';
    protected static ?string $navigationGroup = 'Obras';
    protected static ?string $navigationLabel = 'Obras';
    protected static ?string $modelLabel = 'Obra';
    protected static ?string $pluralModelLabel = 'Obras';
    protected static ?int $navigationSort = 1;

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

    protected const STATES = [
        'AC' => 'AC', 'AL' => 'AL', 'AP' => 'AP', 'AM' => 'AM', 'BA' => 'BA',
        'CE' => 'CE', 'DF' => 'DF', 'ES' => 'ES', 'GO' => 'GO', 'MA' => 'MA',
        'MT' => 'MT', 'MS' => 'MS', 'MG' => 'MG', 'PA' => 'PA', 'PB' => 'PB',
        'PR' => 'PR', 'PE' => 'PE', 'PI' => 'PI', 'RJ' => 'RJ', 'RN' => 'RN',
        'RS' => 'RS', 'RO' => 'RO', 'RR' => 'RR', 'SC' => 'SC', 'SP' => 'SP',
        'SE' => 'SE', 'TO' => 'TO',
    ];

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'address', 'city', 'client.name'];
    }

    public static function getGlobalSearchResultDetails($record): array
    {
        return [
            'Cliente' => $record->client?->name ?? '—',
            'Status'  => self::STATUSES[$record->status] ?? $record->status,
            'Cidade'  => ($record->city ? $record->city . '/' . $record->state : '—'),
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
                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('Dados da obra')
                            ->description('Identificação, localização e cliente.')
                            ->icon('heroicon-o-building-office')
                            ->schema([
                                Forms\Components\TextInput::make('name')
                                    ->label('Nome da obra')
                                    ->required()
                                    ->maxLength(150)
                                    ->columnSpanFull(),
                                Forms\Components\Select::make('client_id')
                                    ->label('Cliente')
                                    ->relationship('client', 'name')
                                    ->searchable()
                                    ->preload()
                                    ->createOptionForm([
                                        Forms\Components\TextInput::make('name')->label('Nome')->required(),
                                        Forms\Components\TextInput::make('email')->label('Email')->email()->unique('clients', 'email'),
                                        Forms\Components\TextInput::make('phone')->label('Telefone'),
                                    ])
                                    ->columnSpanFull(),
                                Forms\Components\TextInput::make('address')
                                    ->label('Endereço')
                                    ->columnSpanFull(),
                                Forms\Components\TextInput::make('city')
                                    ->label('Cidade'),
                                Forms\Components\Select::make('state')
                                    ->label('UF')
                                    ->options(self::STATES)
                                    ->native(false)
                                    ->searchable(),
                            ])
                            ->columns(2),

                        Forms\Components\Section::make('Descrição')
                            ->icon('heroicon-o-document-text')
                            ->schema([
                                Forms\Components\RichEditor::make('description')
                                    ->label('Descrição / Escopo')
                                    ->toolbarButtons(['bold', 'italic', 'bulletList', 'orderedList', 'link', 'h2', 'h3', 'blockquote'])
                                    ->columnSpanFull(),
                            ]),

                        Forms\Components\Section::make('Foto da obra')
                            ->icon('heroicon-o-photo')
                            ->schema([
                                Forms\Components\FileUpload::make('image')
                                    ->label('Imagem')
                                    ->image()
                                    ->imageEditor()
                                    ->directory('projects')
                                    ->maxSize(4096)
                                    ->helperText('Foto ou planta da obra (PNG ou JPG até 4 MB).'),
                            ]),
                    ])
                    ->columnSpan(['lg' => 2]),

                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('Orçamento & Progresso')
                            ->icon('heroicon-o-chart-bar')
                            ->schema([
                                Forms\Components\TextInput::make('budget')
                                    ->label('Orçamento')
                                    ->numeric()
                                    ->prefix('R$')
                                    ->required()
                                    ->default(0)
                                    ->minValue(0),
                                Forms\Components\TextInput::make('progress')
                                    ->label('Progresso (%)')
                                    ->numeric()
                                    ->default(0)
                                    ->minValue(0)
                                    ->maxValue(100)
                                    ->suffix('%'),
                            ]),
                        Forms\Components\Section::make('Status & Datas')
                            ->icon('heroicon-o-calendar-days')
                            ->schema([
                                Forms\Components\Select::make('status')
                                    ->label('Status')
                                    ->options(self::STATUSES)
                                    ->default('planejamento')
                                    ->native(false)
                                    ->required(),
                                Forms\Components\DatePicker::make('started_at')
                                    ->label('Data de início')
                                    ->displayFormat('d/m/Y'),
                                Forms\Components\DatePicker::make('due_at')
                                    ->label('Previsão de término')
                                    ->displayFormat('d/m/Y'),
                            ]),
                    ])
                    ->columnSpan(['lg' => 1]),
            ])
            ->columns(3);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('image')
                    ->label('')
                    ->square()
                    ->size(48)
                    ->defaultImageUrl(fn (Project $record): string => 'https://ui-avatars.com/api/?background=1e3a5f&color=fff&name=' . urlencode($record->name)),
                Tables\Columns\TextColumn::make('name')
                    ->label('Obra')
                    ->description(fn (Project $record): string => $record->client?->name ?? '')
                    ->searchable(['name', 'address', 'city'])
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('client.name')
                    ->label('Cliente')
                    ->searchable()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('budget')
                    ->label('Orçamento')
                    ->money('BRL')
                    ->sortable()
                    ->summarize(Sum::make()->label('Total')->money('BRL')),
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
                    ->sortable()
                    ->summarize(Average::make()->label('Média')->suffix('%')),
                Tables\Columns\TextColumn::make('city')
                    ->label('Cidade')
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('due_at')
                    ->label('Prazo')
                    ->date('d/m/Y')
                    ->sortable()
                    ->color(fn (Project $record): string => ($record->due_at && $record->due_at->isPast() && $record->status !== 'concluida') ? 'danger' : 'gray'),
                Tables\Columns\TextColumn::make('tasks_count')
                    ->label('Etapas')
                    ->counts('tasks')
                    ->badge()
                    ->color('gray')
                    ->toggleable(),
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
                Tables\Filters\SelectFilter::make('client')
                    ->label('Cliente')
                    ->relationship('client', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\SelectFilter::make('state')
                    ->label('Estado')
                    ->options(self::STATES)
                    ->multiple(),
                Tables\Filters\Filter::make('overdue')
                    ->label('Atrasadas')
                    ->query(fn (Builder $query): Builder => $query->where('due_at', '<', now())->whereNotIn('status', ['concluida']))
                    ->toggle(),
                Tables\Filters\Filter::make('budget')
                    ->form([
                        Forms\Components\TextInput::make('budget_from')->label('Orçamento de')->numeric()->prefix('R$'),
                        Forms\Components\TextInput::make('budget_to')->label('Orçamento até')->numeric()->prefix('R$'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['budget_from'], fn (Builder $q, $v): Builder => $q->where('budget', '>=', $v))
                            ->when($data['budget_to'], fn (Builder $q, $v): Builder => $q->where('budget', '<=', $v));
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['budget_from'] ?? null) {
                            $indicators[] = 'Orçamento a partir de R$ ' . $data['budget_from'];
                        }
                        if ($data['budget_to'] ?? null) {
                            $indicators[] = 'Orçamento até R$ ' . $data['budget_to'];
                        }
                        return $indicators;
                    }),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\Action::make('markInProgress')
                    ->label('Iniciar obra')
                    ->icon('heroicon-o-play')
                    ->color('info')
                    ->requiresConfirmation()
                    ->visible(fn (Project $record): bool => $record->status === 'planejamento')
                    ->action(function (Project $record): void {
                        $record->update(['status' => 'em_andamento', 'started_at' => now()]);
                        Notification::make()->title('Obra iniciada')->success()->send();
                    }),
                Tables\Actions\Action::make('markCompleted')
                    ->label('Concluir')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Project $record): bool => $record->status === 'em_andamento')
                    ->action(function (Project $record): void {
                        $record->update(['status' => 'concluida', 'progress' => 100]);
                        Notification::make()->title('Obra concluída')->success()->send();
                    }),
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make(),
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\ReplicateAction::make()
                        ->excludeAttributes(['started_at', 'progress'])
                        ->beforeReplicaSaved(function (Project $replica): void {
                            $replica->name    = $replica->name . ' (cópia)';
                            $replica->status  = 'planejamento';
                            $replica->progress = 0;
                        }),
                    Tables\Actions\DeleteAction::make(),
                    Tables\Actions\RestoreAction::make(),
                    Tables\Actions\ForceDeleteAction::make(),
                ]),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('pause')
                        ->label('Pausar obras')
                        ->icon('heroicon-o-pause-circle')
                        ->color('warning')
                        ->action(fn ($records) => $records->each->update(['status' => 'pausada']))
                        ->deselectRecordsAfterCompletion()
                        ->requiresConfirmation(),
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc')
            ->striped();
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Split::make([
                    Infolists\Components\Section::make('Obra')
                        ->schema([
                            Infolists\Components\TextEntry::make('name')->label('Nome')->size('lg')->weight('bold'),
                            Infolists\Components\TextEntry::make('client.name')->label('Cliente')->placeholder('—'),
                            Infolists\Components\TextEntry::make('status')
                                ->label('Status')
                                ->badge()
                                ->color(fn (string $state): string => self::STATUS_COLORS[$state] ?? 'gray')
                                ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
                            Infolists\Components\TextEntry::make('progress')->label('Progresso')->suffix('%')->badge()->color('info'),
                            Infolists\Components\TextEntry::make('started_at')->label('Início')->date('d/m/Y')->placeholder('—'),
                            Infolists\Components\TextEntry::make('due_at')->label('Prazo')->date('d/m/Y')->placeholder('—'),
                        ])
                        ->columns(2),
                    Infolists\Components\Section::make('Financeiro')
                        ->schema([
                            Infolists\Components\TextEntry::make('budget')->label('Orçamento')->money('BRL')->weight('bold'),
                            Infolists\Components\TextEntry::make('total_expenses')
                                ->label('Gasto até agora')
                                ->state(fn (Project $record): string => 'R$ ' . number_format($record->totalExpenses(), 2, ',', '.'))
                                ->color('danger'),
                            Infolists\Components\TextEntry::make('budget_remaining')
                                ->label('Saldo restante')
                                ->state(fn (Project $record): string => 'R$ ' . number_format(max(0, (float) $record->budget - $record->totalExpenses()), 2, ',', '.'))
                                ->color('success'),
                        ])
                        ->grow(false),
                ])->from('md'),
                Infolists\Components\Section::make('Localização')
                    ->schema([
                        Infolists\Components\TextEntry::make('address')->label('Endereço')->placeholder('—'),
                        Infolists\Components\TextEntry::make('city')->label('Cidade')->placeholder('—'),
                        Infolists\Components\TextEntry::make('state')->label('UF')->badge()->color('gray')->placeholder('—'),
                    ])
                    ->columns(3),
                Infolists\Components\Section::make('Descrição')
                    ->schema([
                        Infolists\Components\TextEntry::make('description')->label('')->html()->placeholder('—'),
                    ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\TasksRelationManager::class,
            RelationManagers\ExpensesRelationManager::class,
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListProjects::route('/'),
            'create' => Pages\CreateProject::route('/create'),
            'view'   => Pages\ViewProject::route('/{record}'),
            'edit'   => Pages\EditProject::route('/{record}/edit'),
        ];
    }
}
