<?php

namespace App\Filament\Resources\PurchaseInvoices\Tables;

use App\Actions\CancelPurchaseInvoice;
use App\Actions\ConfirmPurchaseInvoice;
use App\Models\Product;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PurchaseInvoicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('invoice_number')->searchable(),
                TextColumn::make('supplier.name')->searchable(),
                TextColumn::make('date')->date(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => __(ucfirst($state)))
                    ->label(__('Status')),
                TextColumn::make('total')->money(),
            ])
            ->filters([
                Filter::make('date')
                    ->form([
                        DatePicker::make('date_from'),
                        DatePicker::make('date_to'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when(
                                $data['date_from'],
                                fn (Builder $query, $date): Builder => $query->whereDate('date', '>=', $date),
                            )
                            ->when(
                                $data['date_to'],
                                fn (Builder $query, $date): Builder => $query->whereDate('date', '<=', $date),
                            );
                    }),
                SelectFilter::make('supplier_id')
                    ->relationship('supplier', 'name')
                    ->label(__('Suppliers')),
                Filter::make('product')
                    ->form([
                        Select::make('product_id')
                            ->options(fn () => Product::pluck('name', 'id')->toArray()),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query->when(
                            $data['product_id'],
                            fn (Builder $query, $product_id): Builder => $query->whereHas('items', fn ($q) => $q->where('product_id', $product_id))
                        );
                    }),
            ])
            ->actions([
                EditAction::make(),
                Action::make('confirm')
                    ->label(__('Confirm'))
                    ->requiresConfirmation()
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn ($record) => $record->status === 'draft')
                    ->action(function ($record) {
                        try {
                            app(ConfirmPurchaseInvoice::class)->execute($record);
                            \Filament\Notifications\Notification::make()->title(__('Invoice confirmed'))->success()->send();
                        } catch (\Exception $e) {
                            \Filament\Notifications\Notification::make()->title(__('Confirmation failed'))->body($e->getMessage())->danger()->send();
                        }
                    }),
                Action::make('cancel')
                    ->label(__('Cancel'))
                    ->requiresConfirmation()
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->visible(fn ($record) => in_array($record->status, ['draft', 'confirmed']))
                    ->action(function ($record) {
                        app(CancelPurchaseInvoice::class)->execute($record);
                        \Filament\Notifications\Notification::make()->title(__('Invoice cancelled'))->success()->send();
                    }),
            ]);
    }
}
