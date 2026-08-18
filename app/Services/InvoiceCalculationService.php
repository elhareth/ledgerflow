<?php

namespace App\Services;

use App\Models\PurchaseInvoice;
use App\Models\SalesInvoice;

/**
 * Service: InvoiceCalculationService
 *
 * Purpose: Centralizes the financial arithmetic for both Sales and Purchase invoices.
 * By keeping this logic in a service, we ensure that both the Filament UI and the API
 * endpoints generate identically accurate totals and due amounts.
 */
class InvoiceCalculationService
{
    /**
     * Recalculates the line items and overall totals for a purchase invoice.
     */
    public function calculatePurchaseInvoice(PurchaseInvoice $invoice): PurchaseInvoice
    {
        $subtotal = '0.00';

        // Compute each item's total using bcmath for precise financial arithmetic
        foreach ($invoice->items as $item) {
            $base_price = bcmul((string) $item->quantity, (string) $item->unit_price_snapshot, 4);
            $after_discount = bcsub($base_price, (string) $item->line_discount, 4);
            $line_total = bcadd($after_discount, (string) $item->tax, 2);

            $item->line_total = $line_total;
            $item->save();

            $subtotal = bcadd($subtotal, $line_total, 2);
        }

        // Roll up line totals into the master invoice record
        $invoice->subtotal = $subtotal;
        
        $after_invoice_discount = bcsub($subtotal, (string) $invoice->discount, 2);
        $invoice->total = bcadd($after_invoice_discount, (string) $invoice->tax, 2);

        // Dynamically compute the outstanding balance
        $invoice->due_amount = bcsub($invoice->total, (string) $invoice->paid_amount, 2);
        $invoice->save();

        return $invoice;
    }

    /**
     * Recalculates the line items and overall totals for a sales invoice.
     */
    public function calculateSalesInvoice(SalesInvoice $invoice): SalesInvoice
    {
        $subtotal = '0.00';

        // Compute each item's total using bcmath for precise financial arithmetic
        foreach ($invoice->items as $item) {
            $base_price = bcmul((string) $item->quantity, (string) $item->unit_price_snapshot, 4);
            $after_discount = bcsub($base_price, (string) $item->line_discount, 4);
            $line_total = bcadd($after_discount, (string) $item->tax, 2);

            $item->line_total = $line_total;
            $item->save();

            $subtotal = bcadd($subtotal, $line_total, 2);
        }

        // Roll up line totals into the master invoice record
        $invoice->subtotal = $subtotal;
        
        $after_invoice_discount = bcsub($subtotal, (string) $invoice->discount, 2);
        $invoice->total = bcadd($after_invoice_discount, (string) $invoice->tax, 2);

        // Dynamically compute the outstanding balance
        $invoice->due_amount = bcsub($invoice->total, (string) $invoice->paid_amount, 2);
        $invoice->save();

        return $invoice;
    }
}
