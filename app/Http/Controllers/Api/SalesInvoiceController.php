<?php

namespace App\Http\Controllers\Api;

use App\Actions\CancelSalesInvoice;
use App\Actions\ConfirmSalesInvoice;
use App\Http\Controllers\Controller;
use App\Models\SalesInvoice;
use App\Services\InvoiceCalculationService;
use Exception;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;

/**
 * Controller: SalesInvoiceController
 *
 * Purpose: Exposes RESTful endpoints for managing the sales lifecycle (Draft -> Confirmed -> Cancelled/Returned).
 * Ensures API consumers interact with the exact same business invariants as the UI by injecting
 * the `InvoiceCalculationService` and the confirmation/cancellation domain actions.
 */
class SalesInvoiceController extends Controller
{
    use AuthorizesRequests;

    /**
     * Lists all sales invoices with optional status filtering and pagination.
     */
    public function index(Request $request)
    {
        $this->authorize('viewAny', SalesInvoice::class);

        $query = SalesInvoice::with(['customer']);

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        return \App\Http\Resources\SalesInvoiceResource::collection($query->paginate($request->input('per_page', 20)));
    }

    /**
     * Creates a new draft sales invoice from the provided payload.
     * Invokes the calculation service immediately to ensure correct totals are returned.
     */
    public function store(Request $request, InvoiceCalculationService $calculator)
    {
        $this->authorize('create', SalesInvoice::class);

        $validated = $request->validate([
            'invoice_number' => 'nullable|string|unique:sales_invoices',
            'customer_id' => 'nullable|exists:customers,id',
            'cash_customer_name' => 'nullable|string|max:255',
            'date' => 'required|date',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|min:0.0001',
            'items.*.unit_price_snapshot' => 'required|numeric|min:0',
            'items.*.line_discount' => 'nullable|numeric|min:0',
            'items.*.tax' => 'nullable|numeric|min:0',
        ]);

        $invoice_number = $validated['invoice_number'] ?? 'SINV-' . str_pad((string) (SalesInvoice::max('id') + 1), 5, '0', STR_PAD_LEFT);

        $invoice = SalesInvoice::create([
            'invoice_number' => $invoice_number,
            'customer_id' => $validated['customer_id'] ?? null,
            'cash_customer_name' => $validated['cash_customer_name'] ?? null,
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

        $calculator->calculateSalesInvoice($invoice);

        return new \App\Http\Resources\SalesInvoiceResource($invoice->load('items'));
    }

    public function show(SalesInvoice $sales_invoice)
    {
        $this->authorize('view', $sales_invoice);

        return new \App\Http\Resources\SalesInvoiceResource($sales_invoice->load(['items.product', 'customer']));
    }

    /**
     * Replaces the draft invoice and its items completely (for simplicity in MVP).
     * Re-runs the calculation service.
     */
    public function update(Request $request, SalesInvoice $sales_invoice, InvoiceCalculationService $calculator)
    {
        $this->authorize('update', $sales_invoice);

        if ($sales_invoice->status !== 'draft') {
            abort(400, 'Only draft invoices can be updated.');
        }

        $validated = $request->validate([
            'customer_id' => 'nullable|exists:customers,id',
            'cash_customer_name' => 'nullable|string|max:255',
            'date' => 'nullable|date',
            'items' => 'nullable|array',
            'items.*.product_id' => 'required_with:items|exists:products,id',
            'items.*.quantity' => 'required_with:items|numeric|min:0.0001',
            'items.*.unit_price_snapshot' => 'required_with:items|numeric|min:0',
        ]);

        $sales_invoice = \Illuminate\Support\Facades\DB::transaction(function () use ($request, $sales_invoice, $validated, $calculator) {
            // Lock the invoice row for safety
            $sales_invoice = SalesInvoice::where('id', $sales_invoice->id)->lockForUpdate()->first();

            $sales_invoice->update($request->only(['customer_id', 'cash_customer_name', 'date']));

            if ($request->has('items')) {
                $sales_invoice->items()->delete(); // Replace all items for simplicity in MVP
                foreach ($validated['items'] as $item) {
                    $sales_invoice->items()->create([
                        'product_id' => $item['product_id'],
                        'quantity' => $item['quantity'],
                        'unit_price_snapshot' => $item['unit_price_snapshot'],
                        'line_discount' => $item['line_discount'] ?? 0,
                        'tax' => $item['tax'] ?? 0,
                    ]);
                }
            }

            return $calculator->calculateSalesInvoice($sales_invoice);
        });

        return new \App\Http\Resources\SalesInvoiceResource($sales_invoice->load('items'));
    }

    /**
     * Executes the confirmation domain action via the API.
     * Maps underlying domain exceptions (e.g., negative stock constraint) to 409 Conflict.
     */
    public function confirm(SalesInvoice $sales_invoice, ConfirmSalesInvoice $action)
    {
        $this->authorize('confirm', $sales_invoice);

        try {
            $sales_invoice = $action->execute($sales_invoice);
        } catch (Exception $e) {
            abort(409, $e->getMessage());
        }

        return new \App\Http\Resources\SalesInvoiceResource($sales_invoice);
    }

    public function cancel(SalesInvoice $sales_invoice, CancelSalesInvoice $action)
    {
        $this->authorize('cancel', $sales_invoice);

        $sales_invoice = $action->execute($sales_invoice);

        return new \App\Http\Resources\SalesInvoiceResource($sales_invoice);
    }

    public function returns(SalesInvoice $sales_invoice, CancelSalesInvoice $action)
    {
        // For MVP, full return is identical to cancellation.
        return $this->cancel($sales_invoice, $action);
    }
}
