<?php

namespace App\Actions;

use App\Models\Product;
use App\Models\SalesInvoice;
use App\Models\SalesInvoiceItem;
use App\Models\Setting;
use App\Models\StockMovement;
use Exception;
use Illuminate\Support\Facades\DB;

/**
 * Action: ConfirmSalesInvoice
 *
 * Purpose: Transforms a draft sales invoice into a confirmed invoice, guaranteeing stock deductions
 * are made safely and idempotently within a database transaction.
 *
 * Rules enforced:
 * - Invoices can only be confirmed once.
 * - Negative stock is blocked unless explicitly permitted by settings.
 * - Modifies the stock movement ledger directly, preserving the strict append-only history.
 */
class ConfirmSalesInvoice
{
    /**
     * Executes the confirmation process.
     *
     * @param  SalesInvoice  $invoice  The invoice to confirm
     * @return SalesInvoice The updated invoice
     *
     * @throws Exception If stock is insufficient
     */
    public function execute(SalesInvoice $invoice): SalesInvoice
    {
        return DB::transaction(function () use ($invoice) {
            // Lock the invoice row defensively to prevent race conditions (e.g., double clicks)
            $invoice = SalesInvoice::where('id', $invoice->id)->lockForUpdate()->first();

            // Idempotency check: Ignore requests if the invoice is already confirmed or cancelled
            if ($invoice->status !== 'draft') {
                return $invoice;
            }

            // Determine if the business permits selling items we don't physically have in stock
            $allowNegativeStockSetting = Setting::where('key', 'allow_negative_stock')->first();
            $allowNegativeStock = $allowNegativeStockSetting ? filter_var($allowNegativeStockSetting->value, FILTER_VALIDATE_BOOLEAN) : false;

            /** @var SalesInvoiceItem $item */
            foreach ($invoice->items as $item) {
                // Acquire a pessimistic lock on the Product row to prevent concurrent transactions
                // from over-selling the same item simultaneously.
                Product::where('id', $item->product_id)->lockForUpdate()->first();

                // Calculate the real-time physical stock for this item
                $currentStock = StockMovement::where('product_id', $item->product_id)->sum('quantity');

                // Enforce the negative stock policy
                if (! $allowNegativeStock && $currentStock < $item->quantity) {
                    throw new Exception(__('Insufficient stock for product: :product', ['product' => $item->product->name]));
                }

                // Append an outbound movement to the ledger. This relies on the StockMovement model
                // being the absolute single source of truth for all inventory levels.
                $invoice->stockMovements()->create([
                    'product_id' => $item->product_id,
                    'quantity' => -$item->quantity, // Negative value signifies outgoing stock
                    'type' => 'sale_out',
                    'reason' => 'Sales Invoice '.$invoice->invoice_number,
                    'created_by' => auth()->id(),
                ]);
            }

            // Finalize the invoice status
            $invoice->update(['status' => 'confirmed']);

            return $invoice;
        });
    }
}
