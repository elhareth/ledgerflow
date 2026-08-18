<?php

namespace App\Filament\Resources\SalesInvoices\Pages;

use App\Filament\Resources\SalesInvoices\SalesInvoiceResource;
use App\Models\SalesInvoice;
use App\Services\InvoiceCalculationService;
use Filament\Resources\Pages\CreateRecord;

/**
 * Filament Page: CreateSalesInvoice
 *
 * Purpose: Handles the UI creation of a new Sales Invoice.
 * Important: When created here, the invoice is always in 'draft' status.
 */
class CreateSalesInvoice extends CreateRecord
{
    protected static string $resource = SalesInvoiceResource::class;

    protected function afterCreate(): void
    {
        /** @var SalesInvoice $invoice */
        $invoice = $this->record;
        app(InvoiceCalculationService::class)->calculateSalesInvoice($invoice);
    }
}
