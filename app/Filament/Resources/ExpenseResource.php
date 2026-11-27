<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ExpenseResource\Pages;
use App\Models\Expense;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ExpenseResource extends Resource
{
    protected static ?string $model = Expense::class;
    protected static ?string $recordTitleAttribute = 'description';
    protected static ?string $navigationIcon = 'heroicon-o-receipt-percent';
    protected static ?string $navigationGroup = 'Obras';
    protected static ?string $navigationLabel = 'Despesas';
    protected static ?string $modelLabel = 'Despesa';
    protected static ?string $pluralModelLabel = 'Despesas';
    protected static ?int $navigationSort = 3;

    protected const CATEGORIES = [
        'Material'       => 'Material',
        'Mão de obra'    => 'Mão de obra',
        'Equipamentos'   => 'Equipamentos',
        'Serviços'       => 'Serviços',
        'Administrativo' => 'Administrativo',
    ];

    protected const CATEGORY_COLORS = [
        'Material'       => 'warning',
        'Mão de obra'    => 'info',
        'Equipamentos'   => 'gray',
        'Serviços'       => 'primary',
        'Administrativo' => 'danger',
    ];

    public static function getGloballySearchableAttributes(): array
    {
        return ['description', 'category', 'project.name'];
    }

    public static function getGlobalSearchResultDetails($record): array
    {
        return [
            'Obra'      => $record->project?->name ?? '—',
            'Categoria' => $record->category,
            'Valor'     => 'R$ ' . number_format((float) $record->amount, 2, ',', '.'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        $total = (float) Expense::query()->sum('amount');
        if ($total >= 1_000_000) {
            return 'R$ ' . number_format($total / 1_000_000, 1, ',', '.') . 'M';
        }
        if ($total >= 1_000) {
            return 'R$ ' . number_format($total / 1_000, 1, ',', '.') . 'k';
        }
        return 'R$ ' . number_format($total, 0, ',', '.');
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Despesa')
                    ->description('Registre um custo vinculado a uma obra.')
                    ->icon('heroicon-o-banknotes')
                    ->schema([
                        Forms\Components\Select::make('project_id')
                            ->label('Obra')
                            ->relationship('project', 'name')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->columnSpanFull(),
                        Forms\Components\Select::make('category')
                            ->label('Categoria')
                            ->options(self::CATEGORIES)
                            ->native(false)
                            ->required(),
                        Forms\Components\DatePicker::make('expense_date')
                            ->label('Data')
                            ->default(now())
                            ->displayFormat('d/m/Y')
                            ->required(),
                        Forms\Components\TextInput::make('description')
                            ->label('Descrição')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Forms\Components\TextInput::make('amount')
                            ->label('Valor')
                            ->numeric()
                            ->prefix('R$')
                            ->required()
                            ->default(0)
                            ->minValue(0),
                        Forms\Components\FileUpload::make('receipt')
                            ->label('Comprovante / NF')
                            ->image()
                            ->directory('receipts')
                            ->maxSize(4096),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Observações')
                    ->icon('heroicon-o-pencil-square')
                    ->collapsed()
                    ->schema([
                        Forms\Components\Textarea::make('notes')
                            ->label('Notas')
                            ->rows(3)
                            ->columnSpanFull(),
                    ]),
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
                    ->limit(25),
                Tables\Columns\TextColumn::make('category')
                    ->label('Categoria')
                    ->badge()
                    ->color(fn (string $state): string => self::CATEGORY_COLORS[$state] ?? 'gray')
                    ->sortable(),
                Tables\Columns\TextColumn::make('description')
                    ->label('Descrição')
                    ->searchable()
                    ->limit(40),
                Tables\Columns\TextColumn::make('amount')
                    ->label('Valor')
                    ->money('BRL')
                    ->sortable()
                    ->summarize(Sum::make()->label('Total')->money('BRL')),
                Tables\Columns\TextColumn::make('expense_date')
                    ->label('Data')
                    ->date('d/m/Y')
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Registrado')
                    ->dateTime('d/m/Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('category')
                    ->label('Categoria')
                    ->options(self::CATEGORIES)
                    ->multiple(),
                Tables\Filters\SelectFilter::make('project')
                    ->label('Obra')
                    ->relationship('project', 'name')
                    ->searchable()
                    ->preload(),
                Tables\Filters\Filter::make('expense_date')
                    ->form([
                        Forms\Components\DatePicker::make('from')->label('De'),
                        Forms\Components\DatePicker::make('until')->label('Até'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'], fn (Builder $q, $v): Builder => $q->whereDate('expense_date', '>=', $v))
                            ->when($data['until'], fn (Builder $q, $v): Builder => $q->whereDate('expense_date', '<=', $v));
                    })
                    ->indicateUsing(function (array $data): array {
                        $indicators = [];
                        if ($data['from'] ?? null) {
                            $indicators[] = 'De ' . $data['from'];
                        }
                        if ($data['until'] ?? null) {
                            $indicators[] = 'Até ' . $data['until'];
                        }
                        return $indicators;
                    }),
                Tables\Filters\Filter::make('amount')
                    ->form([
                        Forms\Components\TextInput::make('amount_from')->label('Valor de')->numeric()->prefix('R$'),
                        Forms\Components\TextInput::make('amount_to')->label('Valor até')->numeric()->prefix('R$'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['amount_from'], fn (Builder $q, $v): Builder => $q->where('amount', '>=', $v))
                            ->when($data['amount_to'], fn (Builder $q, $v): Builder => $q->where('amount', '<=', $v));
                    }),
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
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
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('expense_date', 'desc')
            ->striped();
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Despesa')
                    ->schema([
                        Infolists\Components\TextEntry::make('project.name')->label('Obra')->weight('bold'),
                        Infolists\Components\TextEntry::make('category')
                            ->label('Categoria')
                            ->badge()
                            ->color(fn (string $state): string => self::CATEGORY_COLORS[$state] ?? 'gray'),
                        Infolists\Components\TextEntry::make('description')->label('Descrição'),
                        Infolists\Components\TextEntry::make('amount')->label('Valor')->money('BRL')->size('lg')->weight('bold')->color('danger'),
                        Infolists\Components\TextEntry::make('expense_date')->label('Data')->date('d/m/Y'),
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
            'index'  => Pages\ListExpenses::route('/'),
            'create' => Pages\CreateExpense::route('/create'),
            'view'   => Pages\ViewExpense::route('/{record}'),
            'edit'   => Pages\EditExpense::route('/{record}/edit'),
        ];
    }
}
