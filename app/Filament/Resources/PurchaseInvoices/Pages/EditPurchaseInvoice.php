<?php

namespace App\Filament\Resources\PurchaseInvoices\Pages;

use App\Filament\Resources\PurchaseInvoices\PurchaseInvoiceResource;
use App\Models\PurchaseInvoice;
use App\Services\InvoiceCalculationService;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

/**
 * Filament Page: EditPurchaseInvoice
 *
 * Purpose: Manages the editing interface and lifecycle actions (Confirm, Cancel) for a Purchase Invoice.
 * Integrates directly with our Domain Actions (ConfirmPurchaseInvoice, CancelPurchaseInvoice) so that
 * the Filament UI and the REST API share the exact same business logic.
 */
class EditPurchaseInvoice extends EditRecord
{
    protected static string $resource = PurchaseInvoiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }

    protected function afterSave(): void
    {
        /** @var PurchaseInvoice $invoice */
        $invoice = $this->record;
        app(InvoiceCalculationService::class)->calculatePurchaseInvoice($invoice);
    }
}
