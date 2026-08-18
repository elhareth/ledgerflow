<?php

namespace App\Filament\Widgets;

use App\Models\SalesInvoice;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class RecentSalesInvoices extends BaseWidget
{
    protected static ?int $sort = 2;

    public static function canView(): bool
    {
        return auth()->user()->hasRole(['Administrator', 'Sales User']);
    }


    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('Recent Sales Invoices'))
            ->query(SalesInvoice::query()->latest()->limit(5))
            ->columns([
                TextColumn::make('invoice_number')->label(__('Invoice Number')),
                TextColumn::make('date')->date()->label(__('Date')),
                TextColumn::make('customer.name')->label(__('Customers')),
                TextColumn::make('total')->money()->label(__('Total')),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'draft' => 'gray',
                        'confirmed' => 'success',
                        'cancelled' => 'danger',
                        default => 'primary',
                    })
                    ->formatStateUsing(fn (string $state): string => __(ucfirst($state)))
                    ->label(__('Status')),
            ])
            ->paginated(false);
    }
}
