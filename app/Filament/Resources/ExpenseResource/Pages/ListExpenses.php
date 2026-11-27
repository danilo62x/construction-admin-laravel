<?php

namespace App\Filament\Resources\ExpenseResource\Pages;

use App\Filament\Resources\ExpenseResource;
use App\Models\Expense;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListExpenses extends ListRecords
{
    protected static string $resource = ExpenseResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }

    public function getTabs(): array
    {
        $categories = ['Material', 'Mão de obra', 'Equipamentos', 'Serviços', 'Administrativo'];

        $tabs = ['all' => Tab::make('Todas')->badge(Expense::count())];

        foreach ($categories as $cat) {
            $key       = strtolower(preg_replace('/[^a-zA-Z0-9]/', '_', $cat));
            $tabs[$key] = Tab::make($cat)
                ->modifyQueryUsing(fn (Builder $query) => $query->where('category', $cat))
                ->badge(Expense::where('category', $cat)->count());
        }

        return $tabs;
    }
}
