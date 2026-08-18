<?php

namespace App\Actions;

use App\Models\SalesInvoice;
use App\Models\SalesInvoiceItem;
use Illuminate\Support\Facades\DB;

/**
 * Action: CancelSalesInvoice
 *
 * Purpose: Transitions a confirmed sales invoice into a 'cancelled' state and reverses its
 * financial and physical stock impact.
 *
 * Flow:
 * 1. Confirms the invoice is currently in a state that can be cancelled.
 * 2. Generates inverse StockMovements (sale_return_in) to restock the inventory.
 * 3. Locks the invoice status to cancelled.
 */
class CancelSalesInvoice
{
    public function execute(SalesInvoice $invoice): SalesInvoice
    {
        return DB::transaction(function () use ($invoice) {
            $invoice = SalesInvoice::where('id', $invoice->id)->lockForUpdate()->first();

            if ($invoice->status === 'cancelled') {
                return $invoice;
            }

            if ($invoice->status === 'confirmed') {
                /** @var SalesInvoiceItem $item */
                foreach ($invoice->items as $item) {
                    $invoice->stockMovements()->create([
                        'product_id' => $item->product_id,
                        'quantity' => $item->quantity, // Positive to return to stock
                        'type' => 'sale_return_in',
                        'reason' => __('Cancelled Sales Invoice :invoice', ['invoice' => $invoice->invoice_number]),
                        'created_by' => auth()->id(),
                    ]);
                }
            }

            $invoice->update(['status' => 'cancelled']);

            return $invoice;
        });
    }
}
