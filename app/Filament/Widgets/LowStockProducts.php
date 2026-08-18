<?php

namespace App\Filament\Widgets;

use App\Models\Product;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;
use Illuminate\Database\Eloquent\Builder;

class LowStockProducts extends BaseWidget
{
    protected static ?int $sort = 3;

    public static function canView(): bool
    {
        return auth()->user()->hasRole(['Administrator', 'Inventory User']);
    }


    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('Low Stock Products'))
            ->query(
                Product::query()
                    ->where('is_active', true)
                    ->where(function (Builder $query) {
                        $query->whereRaw('COALESCE((SELECT SUM(quantity) FROM stock_movements WHERE product_id = products.id), 0) < products.min_stock_level');
                    })
            )
            ->columns([
                TextColumn::make('sku')->label(__('SKU')),
                TextColumn::make('name')->label(__('Name')),
                TextColumn::make('min_stock_level')->label(__('Min Stock Level')),
                TextColumn::make('current_stock')
                    ->label(__('Quantity'))
                    ->getStateUsing(fn (Product $record) => $record->stockMovements()->sum('quantity'))
                    ->color('danger'),
            ])
            ->paginated([5, 10, 25, 50])
            ->defaultPaginationPageOption(5);
    }
}
