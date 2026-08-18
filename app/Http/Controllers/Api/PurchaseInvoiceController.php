<?php

namespace App\Http\Controllers\Api;

use App\Actions\CancelPurchaseInvoice;
use App\Actions\ConfirmPurchaseInvoice;
use App\Http\Controllers\Controller;
use App\Models\PurchaseInvoice;
use App\Services\InvoiceCalculationService;
use Exception;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

/**
 * Controller: PurchaseInvoiceController
 *
 * Purpose: Exposes RESTful endpoints for managing the purchase lifecycle (Draft -> Confirmed -> Cancelled/Returned).
 * Ensures API consumers interact with the exact same business invariants as the UI by injecting
 * the `InvoiceCalculationService` and the confirmation/cancellation domain actions.
 */
class PurchaseInvoiceController extends Controller
{
    use AuthorizesRequests;

    /**
     * Lists all purchase invoices with optional status filtering and pagination.
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', PurchaseInvoice::class);

        $query = PurchaseInvoice::with(['supplier']);

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        return \App\Http\Resources\PurchaseInvoiceResource::collection($query->paginate($request->input('per_page', 20)));
    }

    /**
     * Creates a new draft purchase invoice from the provided payload.
     * Invokes the calculation service immediately to ensure correct totals are returned.
     */
    public function store(Request $request, InvoiceCalculationService $calculator)
    {
        $this->authorize('create', PurchaseInvoice::class);

        $validated = $request->validate([
            'invoice_number' => 'nullable|string|unique:purchase_invoices',
            'supplier_id' => 'required|exists:suppliers,id',
            'date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.0001',
            'items.*.unit_price_snapshot' => 'required|numeric|min:0',
            'items.*.line_discount' => 'nullable|numeric|min:0',
            'items.*.tax' => 'nullable|numeric|min:0',
        ]);

        $invoice_number = $validated['invoice_number'] ?? 'PINV-' . str_pad((string) (PurchaseInvoice::max('id') + 1), 5, '0', STR_PAD_LEFT);

        $invoice = PurchaseInvoice::create([
            'invoice_number' => $invoice_number,
            'supplier_id' => $validated['supplier_id'],
            'date' => $validated['date'],
            'status' => 'draft',
            'created_by' => $request->user()->id,
        ]);

        foreach ($validated['items'] as $item) {
            $invoice->items()->create([
                'product_id' => $item['product_id'],
                'quantity' => $item['quantity'],
                'unit_price_snapshot' => $item['unit_price_snapshot'],
                'line_discount' => $item['line_discount'] ?? 0,
                'tax' => $item['tax'] ?? 0,
            ]);
        }

        $calculator->calculatePurchaseInvoice($invoice);

        return new \App\Http\Resources\PurchaseInvoiceResource($invoice->load('items'));
    }

    public function show(PurchaseInvoice $purchase_invoice)
    {
        $this->authorize('view', $purchase_invoice);

        return new \App\Http\Resources\PurchaseInvoiceResource($purchase_invoice->load(['items.product', 'supplier']));
    }

    /**
     * Replaces the draft invoice and its items completely.
     * Re-runs the calculation service.
     */
    public function update(Request $request, PurchaseInvoice $purchase_invoice, InvoiceCalculationService $calculator)
    {
        $this->authorize('update', $purchase_invoice);

        if ($purchase_invoice->status !== 'draft') {
            abort(400, 'Only draft invoices can be updated.');
        }

        $validated = $request->validate([
            'supplier_id' => 'nullable|exists:suppliers,id',
            'date' => 'nullable|date',
            'items' => 'nullable|array',
            'items.*.product_id' => 'required_with:items|exists:products,id',
            'items.*.quantity' => 'required_with:items|numeric|min:0.0001',
            'items.*.unit_price_snapshot' => 'required_with:items|numeric|min:0',
        ]);

        $purchase_invoice = \Illuminate\Support\Facades\DB::transaction(function () use ($request, $purchase_invoice, $validated, $calculator) {
            // Lock the invoice row for safety
            $purchase_invoice = PurchaseInvoice::where('id', $purchase_invoice->id)->lockForUpdate()->first();

            $purchase_invoice->update($request->only(['supplier_id', 'date']));

            if ($request->has('items')) {
                $purchase_invoice->items()->delete();
                foreach ($validated['items'] as $item) {
                    $purchase_invoice->items()->create([
                        'product_id' => $item['product_id'],
                        'quantity' => $item['quantity'],
                        'unit_price_snapshot' => $item['unit_price_snapshot'],
                        'line_discount' => $item['line_discount'] ?? 0,
                        'tax' => $item['tax'] ?? 0,
                    ]);
                }
            }

            return $calculator->calculatePurchaseInvoice($purchase_invoice);
        });

        return new \App\Http\Resources\PurchaseInvoiceResource($purchase_invoice->load('items'));
    }

    /**
     * Executes the confirmation domain action via the API.
     * Generates inbound stock movements and transitions invoice to Confirmed.
     */
    public function confirm(PurchaseInvoice $purchase_invoice, ConfirmPurchaseInvoice $action)
    {
        $this->authorize('confirm', $purchase_invoice);

        try {
            $purchase_invoice = $action->execute($purchase_invoice);
        } catch (Exception $e) {
            abort(409, $e->getMessage());
        }

        return new \App\Http\Resources\PurchaseInvoiceResource($purchase_invoice);
    }

    public function cancel(PurchaseInvoice $purchase_invoice, CancelPurchaseInvoice $action)
    {
        $this->authorize('cancel', $purchase_invoice);

        $purchase_invoice = $action->execute($purchase_invoice);

        return new \App\Http\Resources\PurchaseInvoiceResource($purchase_invoice);
    }

    public function returns(PurchaseInvoice $purchase_invoice, CancelPurchaseInvoice $action)
    {
        return $this->cancel($purchase_invoice, $action);
    }
}
