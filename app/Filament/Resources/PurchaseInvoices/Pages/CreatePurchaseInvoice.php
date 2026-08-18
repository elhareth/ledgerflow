<?php

namespace App\Filament\Resources\PurchaseInvoices\Pages;

use App\Filament\Resources\PurchaseInvoices\PurchaseInvoiceResource;
use App\Models\PurchaseInvoice;
use App\Services\InvoiceCalculationService;
use Filament\Resources\Pages\CreateRecord;

/**
 * Filament Page: CreatePurchaseInvoice
 *
 * Purpose: Handles the UI creation of a new Purchase Invoice.
 * Important: When created here, the invoice is always in 'draft' status.
 */
class CreatePurchaseInvoice extends CreateRecord
{
    protected static string $resource = PurchaseInvoiceResource::class;

    protected function afterCreate(): void
    {
        /** @var PurchaseInvoice $invoice */
        $invoice = $this->record;
        app(InvoiceCalculationService::class)->calculatePurchaseInvoice($invoice);
    }
}
