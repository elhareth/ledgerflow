<?php

namespace App\Filament\Resources\StockMovements\Tables;

use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class StockMovementsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('product.name')->searchable(),
                TextColumn::make('quantity')->numeric(4),
                TextColumn::make('type')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __(ucwords(str_replace('_', ' ', $state))))
                    ->color(fn (string $state): string => match ($state) {
                        'opening_balance' => 'gray',
                        'purchase_in' => 'success',
                        'sale_out' => 'danger',
                        'sale_return_in' => 'success',
                        'purchase_return_out' => 'danger',
                        'adjustment_in' => 'success',
                        'adjustment_out' => 'danger',
                        default => 'primary',
                    })
                    ->label(__('Type')),
                TextColumn::make('reference_type')->label(__('Reference type')),
                TextColumn::make('reference_id')->label(__('Reference id')),
                TextColumn::make('reason'),
                TextColumn::make('creator.name')->label(__('Created by')),
                TextColumn::make('created_at')->dateTime()->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('product_id')
                    ->relationship('product', 'name')
                    ->label(__('Products')),
                SelectFilter::make('type')
                    ->options([
                        'opening_balance' => __('Opening Balance'),
                        'purchase_in' => __('Purchase In'),
                        'sale_out' => __('Sale Out'),
                        'sale_return_in' => __('Sale Return In'),
                        'purchase_return_out' => __('Purchase Return Out'),
                        'adjustment_in' => __('Adjustment In'),
                        'adjustment_out' => __('Adjustment Out'),
                    ])
                    ->label(__('Type')),
                Filter::make('created_at')
                    ->form([
                        DatePicker::make('date_from'),
                        DatePicker::make('date_to'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['date_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '>=', $date),
                            )
                            ->when(
                                $data['date_to'],
                                fn (Builder $query, $date): Builder => $query->whereDate('created_at', '<=', $date),
                            );
                    }),
            ])
            ->actions([
                // Immutable ledger
            ])
            ->bulkActions([
                // Immutable ledger
            ]);
    }
}
