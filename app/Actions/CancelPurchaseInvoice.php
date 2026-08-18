<?php

namespace App\Actions;

use App\Models\PurchaseInvoice;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Action: CancelPurchaseInvoice
 *
 * Purpose: Safely rolls back a confirmed purchase invoice.
 * It strictly creates compensating outbound stock movements rather than deleting
 * the original inbound movements, ensuring full audit traceability.
 */
class CancelPurchaseInvoice
{
    public function execute(PurchaseInvoice $invoice, $user = null): PurchaseInvoice
    {
        if ($invoice->status === PurchaseInvoice::STATUS_CANCELLED) {
            throw new InvalidArgumentException(__('Invoice is already cancelled.'));
        }

        return DB::transaction(function () use ($invoice, $user) {
            $lockedInvoice = PurchaseInvoice::where('id', $invoice->id)->lockForUpdate()->first();

            if ($lockedInvoice->status === PurchaseInvoice::STATUS_CANCELLED) {
                throw new InvalidArgumentException(__('Invoice is already cancelled.'));
            }

            $userId = $user ? $user->id : auth()->id();

            // If it was already confirmed, we must reverse the stock movements
            if ($lockedInvoice->status === PurchaseInvoice::STATUS_CONFIRMED) {
                foreach ($lockedInvoice->items as $item) {
                    if (! $item->product_id) {
                        continue;
                    }

                    StockMovement::create([
                        'product_id' => $item->product_id,
                        // Reverse the quantity (negative movement effectively, or we store positive and deduct later?
                        // Wait, spec doesn't say if qty is negative or positive, but usually out movements are positive and we deduct.
                        // I will store positive quantity and treat it as 'out'.
                        'quantity' => $item->quantity,
                        'type' => StockMovement::TYPE_PURCHASE_RETURN_OUT, // Reversing a purchase in
                        'unit_cost' => $item->unit_price_snapshot,
                        'reference_type' => PurchaseInvoice::class,
                        'reference_id' => $lockedInvoice->id,
                        'reason' => __('Purchase Invoice Cancellation'),
                        'created_by' => $userId,
                    ]);
                }
            }

            // Update invoice status
            $lockedInvoice->update([
                'status' => PurchaseInvoice::STATUS_CANCELLED,
                'cancelled_at' => now(),
            ]);

            return $lockedInvoice;
        });
    }
}
