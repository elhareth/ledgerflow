<?php

namespace App\Filament\Resources\SalesInvoices\Schemas;

use App\Models\Product;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class SalesInvoiceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Invoice Details'))->schema([
                    TextInput::make('invoice_number')
                        ->required()
                        ->unique(ignoreRecord: true)
                        ->default(fn () => 'SINV-' . str_pad((string) (\App\Models\SalesInvoice::max('id') + 1), 5, '0', STR_PAD_LEFT)),
                    Select::make('customer_id')
                        ->relationship('customer', 'name')
                        ->searchable()
                        ->preload(),
                    TextInput::make('cash_customer_name')
                        ->label(__('Name'))
                        ->maxLength(255),
                    DatePicker::make('date')
                        ->required()
                        ->default(now()),
                    Select::make('status')
                        ->label(__('Status'))
                        ->options([
                            'draft' => __('Draft'),
                            'confirmed' => __('Confirmed'),
                            'cancelled' => __('Cancelled'),
                            'returned' => __('Returned'),
                        ])
                        ->default('draft')
                        ->disabled(), // Status changes via actions
                ])->columns(2),

                Section::make(__('Items'))->schema([
                    Repeater::make('items')
                        ->relationship()
                        ->schema([
                            Select::make('product_id')
                                ->relationship('product', 'name')
                                ->searchable()
                                ->preload()
                                ->required()
                                ->afterStateUpdated(fn ($state, callable $set) => $set('unit_price_snapshot', Product::where('id', $state)->first()?->default_sale_price ?: 0)),
                            TextInput::make('quantity')
                                ->numeric()
                                ->required()
                                ->default(1),
                            TextInput::make('unit_price_snapshot')
                                ->numeric()
                                ->required(),
                            TextInput::make('line_discount')
                                ->numeric()
                                ->default(0),
                            TextInput::make('tax')
                                ->numeric()
                                ->default(0),
                        ])
                        ->columns(2),
                ]),
            ]);
    }
}
