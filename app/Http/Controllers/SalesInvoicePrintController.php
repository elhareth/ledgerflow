<?php

namespace App\Http\Controllers;

use App\Models\SalesInvoice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SalesInvoicePrintController extends Controller
{
    public function __invoke(Request $request, $id)
    {
        $invoice = SalesInvoice::with(['items.product', 'customer'])->findOrFail($id);

        Gate::authorize('view', $invoice);

        return view('print.sales-invoice', compact('invoice'));
    }
}
