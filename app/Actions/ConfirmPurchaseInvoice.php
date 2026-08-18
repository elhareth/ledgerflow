<?php

namespace App\Actions;

use App\Models\PurchaseInvoice;
use App\Models\PurchaseInvoiceItem;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Action: ConfirmPurchaseInvoice
 *
 * Purpose: Finalizes a draft purchase invoice by recording the inbound stock movements
 * and locking the invoice from further modification.
 *
 * Rules enforced:
 * - Only draft invoices can be confirmed.
 * - Prevents double-confirmation using database-level row locking.
 * - Records the user responsible for the confirmation.
 */
class ConfirmPurchaseInvoice
{
    /**
     * Executes the confirmation process.
     *
     * @param  PurchaseInvoice  $invoice  The draft invoice to confirm
     * @param  mixed  $user  Optional user context (defaults to current authenticated user)
     * @return PurchaseInvoice The confirmed invoice
     *
     * @throws InvalidArgumentException If the invoice is not in a draft state
     */
    public function execute(PurchaseInvoice $invoice, $user = null): PurchaseInvoice
    {
        if ($invoice->status !== PurchaseInvoice::STATUS_DRAFT) {
            throw new InvalidArgumentException('Only draft invoices can be confirmed.');
        }

        return DB::transaction(function () use ($invoice, $user) {
            // Re-fetch with an exclusive lock to prevent race conditions (e.g. rapid double-clicks)
            $lockedInvoice = PurchaseInvoice::where('id', $invoice->id)->lockForUpdate()->first();

            if ($lockedInvoice->status !== PurchaseInvoice::STATUS_DRAFT) {
                throw new InvalidArgumentException('Invoice is already confirmed or cancelled.');
            }

            $userId = $user ? $user->id : auth()->id();

            // Iterate over all purchased items and generate corresponding inbound stock movements
            /** @var PurchaseInvoiceItem $item */
            foreach ($lockedInvoice->items as $item) {
                if (! $item->product_id) {
                    continue;
                }

                // Add inventory stock using the StockMovement ledger as the single source of truth
                StockMovement::create([
                    'product_id' => $item->product_id,
                    'quantity' => $item->quantity, // Positive value signifies incoming stock
                    'type' => StockMovement::TYPE_PURCHASE_IN,
                    'unit_cost' => $item->unit_price_snapshot,
                    'reference_type' => PurchaseInvoice::class,
                    'reference_id' => $lockedInvoice->id,
                    'reason' => 'Purchase Invoice Confirmation',
                    'created_by' => $userId,
                ]);
            }

            // Lock the invoice state to confirmed
            $lockedInvoice->update([
                'status' => PurchaseInvoice::STATUS_CONFIRMED,
                'confirmed_at' => now(),
                'confirmed_by' => $userId,
            ]);

            return $lockedInvoice;
        });
    }
}
