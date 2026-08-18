<?php

namespace App\Filament\Resources\PurchaseInvoices;

use App\Filament\Resources\PurchaseInvoices\Pages\CreatePurchaseInvoice;
use App\Filament\Resources\PurchaseInvoices\Pages\EditPurchaseInvoice;
use App\Filament\Resources\PurchaseInvoices\Pages\ListPurchaseInvoices;
use App\Filament\Resources\PurchaseInvoices\Schemas\PurchaseInvoiceForm;
use App\Filament\Resources\PurchaseInvoices\Tables\PurchaseInvoicesTable;
use App\Models\PurchaseInvoice;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

/**
 * Filament Resource: PurchaseInvoiceResource
 *
 * Purpose: Provides the back-office GUI for Purchase Invoices.
 *
 * Architecture Note:
 * Notice that we delegate the definition of the Form and Table out to dedicated classes
 * (`PurchaseInvoiceForm` and `PurchaseInvoicesTable`) rather than bloating this single file.
 * The actual business logic (e.g., adding stock when confirmed) is strictly handled
 * by the Domain Actions called inside the page classes (like `EditPurchaseInvoice`), never here.
 */
class PurchaseInvoiceResource extends Resource
{
    protected static ?string $model = PurchaseInvoice::class;

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-shopping-cart';

    protected static ?string $recordTitleAttribute = 'invoice_number';

    
    public static function getModelLabel(): string
    {
        return __('Purchase invoice');
    }

    public static function getPluralModelLabel(): string
    {
        return __('Purchase Invoices');
    }

    public static function getNavigationLabel(): string
    {
        return __('Purchase Invoices');
    }

    public static function getNavigationGroup(): ?string
    {
        return __('Purchases');
    }

    public static function form(Schema $schema): Schema
    {
        return PurchaseInvoiceForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PurchaseInvoicesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPurchaseInvoices::route('/'),
            'create' => CreatePurchaseInvoice::route('/create'),
            'edit' => EditPurchaseInvoice::route('/{record}/edit'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
