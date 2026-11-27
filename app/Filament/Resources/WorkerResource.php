<?php

namespace App\Filament\Resources;

use App\Filament\Resources\WorkerResource\Pages;
use App\Models\Worker;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\Summarizers\Average;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class WorkerResource extends Resource
{
    protected static ?string $model = Worker::class;
    protected static ?string $recordTitleAttribute = 'name';
    protected static ?string $navigationIcon = 'heroicon-o-wrench-screwdriver';
    protected static ?string $navigationGroup = 'Cadastros';
    protected static ?string $navigationLabel = 'Equipe';
    protected static ?string $modelLabel = 'Trabalhador';
    protected static ?string $pluralModelLabel = 'Equipe';
    protected static ?int $navigationSort = 2;

    protected const ROLES = [
        'Pedreiro'       => 'Pedreiro',
        'Eletricista'    => 'Eletricista',
        'Encanador'      => 'Encanador',
        'Mestre de obras' => 'Mestre de obras',
        'Pintor'         => 'Pintor',
        'Carpinteiro'    => 'Carpinteiro',
        'Azulejista'     => 'Azulejista',
        'Gesseiro'       => 'Gesseiro',
        'Serralheiro'    => 'Serralheiro',
        'Engenheiro civil' => 'Engenheiro civil',
        'Arquiteto'      => 'Arquiteto',
        'Outro'          => 'Outro',
    ];

    protected const STATUSES = [
        'ativo'   => 'Ativo',
        'inativo' => 'Inativo',
        'férias'  => 'Férias',
    ];

    public static function getGloballySearchableAttributes(): array
    {
        return ['name', 'role', 'phone', 'document'];
    }

    public static function getGlobalSearchResultDetails($record): array
    {
        return [
            'Função'    => $record->role ?: '—',
            'Diária'    => 'R$ ' . number_format((float) $record->daily_rate, 2, ',', '.'),
            'Contato'   => $record->phone ?: '—',
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::where('status', 'ativo')->count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('Dados do trabalhador')
                            ->description('Identificação e função na equipe.')
                            ->icon('heroicon-o-user')
                            ->schema([
                                Forms\Components\TextInput::make('name')
                                    ->label('Nome completo')
                                    ->required()
                                    ->maxLength(120)
                                    ->columnSpanFull(),
                                Forms\Components\Select::make('role')
                                    ->label('Função')
                                    ->options(self::ROLES)
                                    ->searchable()
                                    ->native(false),
                                Forms\Components\TextInput::make('document')
                                    ->label('CPF')
                                    ->maxLength(20),
                                Forms\Components\TextInput::make('phone')
                                    ->label('Telefone')
                                    ->tel()
                                    ->maxLength(30)
                                    ->prefixIcon('heroicon-o-phone'),
                                Forms\Components\TextInput::make('email')
                                    ->label('Email')
                                    ->email()
                                    ->unique(ignoreRecord: true)
                                    ->prefixIcon('heroicon-o-envelope'),
                            ])
                            ->columns(2),

                        Forms\Components\Section::make('Foto')
                            ->icon('heroicon-o-camera')
                            ->schema([
                                Forms\Components\FileUpload::make('avatar')
                                    ->label('Foto do trabalhador')
                                    ->avatar()
                                    ->image()
                                    ->imageEditor()
                                    ->directory('workers')
                                    ->maxSize(2048),
                            ]),
                    ])
                    ->columnSpan(['lg' => 2]),

                Forms\Components\Group::make()
                    ->schema([
                        Forms\Components\Section::make('Remuneração')
                            ->icon('heroicon-o-banknotes')
                            ->schema([
                                Forms\Components\TextInput::make('daily_rate')
                                    ->label('Diária')
                                    ->numeric()
                                    ->prefix('R$')
                                    ->required()
                                    ->default(0)
                                    ->minValue(0),
                            ]),
                        Forms\Components\Section::make('Situação')
                            ->icon('heroicon-o-check-badge')
                            ->schema([
                                Forms\Components\Select::make('status')
                                    ->label('Status')
                                    ->options(self::STATUSES)
                                    ->default('ativo')
                                    ->native(false)
                                    ->required(),
                                Forms\Components\Textarea::make('notes')
                                    ->label('Observações')
                                    ->rows(3),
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
                Tables\Columns\ImageColumn::make('avatar')
                    ->label('')
                    ->circular()
                    ->defaultImageUrl(fn (Worker $record): string => 'https://ui-avatars.com/api/?background=0284c7&color=fff&name=' . urlencode($record->name)),
                Tables\Columns\TextColumn::make('name')
                    ->label('Trabalhador')
                    ->description(fn (Worker $record): string => $record->role ?? '')
                    ->searchable(['name', 'role'])
                    ->sortable()
                    ->weight('medium'),
                Tables\Columns\TextColumn::make('role')
                    ->label('Função')
                    ->badge()
                    ->color('gray')
                    ->sortable()
                    ->searchable(),
                Tables\Columns\TextColumn::make('phone')
                    ->label('Telefone')
                    ->toggleable(),
                Tables\Columns\TextColumn::make('daily_rate')
                    ->label('Diária')
                    ->money('BRL')
                    ->sortable()
                    ->summarize(Average::make()->label('Média')->money('BRL')),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'ativo'   => 'success',
                        'inativo' => 'danger',
                        'férias'  => 'warning',
                        default   => 'gray',
                    })
                    ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Cadastrado')
                    ->dateTime('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options(self::STATUSES),
                Tables\Filters\SelectFilter::make('role')
                    ->label('Função')
                    ->options(self::ROLES)
                    ->multiple(),
                Tables\Filters\Filter::make('daily_rate')
                    ->form([
                        Forms\Components\TextInput::make('rate_from')->label('Diária de')->numeric()->prefix('R$'),
                        Forms\Components\TextInput::make('rate_to')->label('Diária até')->numeric()->prefix('R$'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['rate_from'], fn (Builder $q, $v): Builder => $q->where('daily_rate', '>=', $v))
                            ->when($data['rate_to'], fn (Builder $q, $v): Builder => $q->where('daily_rate', '<=', $v));
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['rate_from'] ?? null) {
                            $indicators[] = 'Diária a partir de R$ ' . $data['rate_from'];
                        }
                        if ($data['rate_to'] ?? null) {
                            $indicators[] = 'Diária até R$ ' . $data['rate_to'];
                        }
                        return $indicators;
                    }),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ActionGroup::make([
                    Tables\Actions\ViewAction::make(),
                    Tables\Actions\EditAction::make(),
                    Tables\Actions\Action::make('setVacation')
                        ->label('Marcar em férias')
                        ->icon('heroicon-o-sun')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->visible(fn (Worker $record): bool => $record->status === 'ativo')
                        ->action(function (Worker $record): void {
                            $record->update(['status' => 'férias']);
                            Notification::make()->title('Trabalhador marcado em férias')->warning()->send();
                        }),
                    Tables\Actions\Action::make('setActive')
                        ->label('Reativar')
                        ->icon('heroicon-o-arrow-path')
                        ->color('success')
                        ->visible(fn (Worker $record): bool => in_array($record->status, ['inativo', 'férias']))
                        ->action(function (Worker $record): void {
                            $record->update(['status' => 'ativo']);
                            Notification::make()->title('Trabalhador reativado')->success()->send();
                        }),
                    Tables\Actions\DeleteAction::make(),
                    Tables\Actions\RestoreAction::make(),
                    Tables\Actions\ForceDeleteAction::make(),
                ]),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\BulkAction::make('activate')
                        ->label('Ativar')
                        ->icon('heroicon-o-check-circle')
                        ->color('success')
                        ->action(fn ($records) => $records->each->update(['status' => 'ativo']))
                        ->deselectRecordsAfterCompletion()
                        ->after(fn () => Notification::make()->title('Trabalhadores ativados')->success()->send()),
                    Tables\Actions\BulkAction::make('deactivate')
                        ->label('Desativar')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->action(fn ($records) => $records->each->update(['status' => 'inativo']))
                        ->deselectRecordsAfterCompletion(),
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('name', 'asc')
            ->striped();
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Split::make([
                    Infolists\Components\Section::make()
                        ->schema([
                            Infolists\Components\TextEntry::make('name')->label('Nome')->size('lg')->weight('bold'),
                            Infolists\Components\TextEntry::make('role')->label('Função')->badge()->color('gray')->placeholder('—'),
                            Infolists\Components\TextEntry::make('status')
                                ->label('Status')
                                ->badge()
                                ->color(fn (string $state): string => match ($state) {
                                    'ativo'   => 'success',
                                    'inativo' => 'danger',
                                    'férias'  => 'warning',
                                    default   => 'gray',
                                })
                                ->formatStateUsing(fn (string $state): string => self::STATUSES[$state] ?? $state),
                            Infolists\Components\TextEntry::make('daily_rate')->label('Diária')->money('BRL')->weight('bold')->color('success'),
                            Infolists\Components\TextEntry::make('phone')->label('Telefone')->icon('heroicon-o-phone')->placeholder('—'),
                            Infolists\Components\TextEntry::make('email')->label('Email')->icon('heroicon-o-envelope')->copyable()->placeholder('—'),
                            Infolists\Components\TextEntry::make('document')->label('CPF')->placeholder('—'),
                        ])
                        ->columns(2),
                    Infolists\Components\ImageEntry::make('avatar')
                        ->label('')
                        ->circular()
                        ->height(140)
                        ->defaultImageUrl(fn (Worker $record): string => 'https://ui-avatars.com/api/?background=0284c7&color=fff&size=200&name=' . urlencode($record->name))
                        ->grow(false),
                ])->from('md'),
                Infolists\Components\Section::make('Observações')
                    ->schema([
                        Infolists\Components\TextEntry::make('notes')->label('')->placeholder('Sem observações.'),
                    ]),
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
            'index'  => Pages\ListWorkers::route('/'),
            'create' => Pages\CreateWorker::route('/create'),
            'view'   => Pages\ViewWorker::route('/{record}'),
            'edit'   => Pages\EditWorker::route('/{record}/edit'),
        ];
    }
}
