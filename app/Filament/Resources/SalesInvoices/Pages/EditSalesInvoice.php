<?php

namespace App\Filament\Resources\SalesInvoices\Pages;

use App\Filament\Resources\SalesInvoices\SalesInvoiceResource;
use App\Models\SalesInvoice;
use App\Services\InvoiceCalculationService;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;

/**
 * Filament Page: EditSalesInvoice
 *
 * Purpose: Manages the editing interface and lifecycle actions (Confirm, Cancel) for a Sales Invoice.
 * Integrates directly with our Domain Actions (ConfirmSalesInvoice, CancelSalesInvoice) so that
 * the Filament UI and the REST API share the exact same business logic.
 */
class EditSalesInvoice extends EditRecord
{
    protected static string $resource = SalesInvoiceResource::class;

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
        /** @var SalesInvoice $invoice */
        $invoice = $this->record;
        app(InvoiceCalculationService::class)->calculateSalesInvoice($invoice);
    }
}
