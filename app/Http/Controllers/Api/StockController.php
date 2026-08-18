<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Controller: StockController
 *
 * Purpose: Provides a strictly read-only API over the StockMovement ledger.
 * Demonstrates the principle that stock should never be directly modified via
 * an API endpoint, but only mutated indirectly via Domain Actions (Invoices, Adjustments).
 */
class StockController extends Controller
{
    use AuthorizesRequests;

    /**
     * Calculates the real-time 'Current Stock' for all products by aggregating the ledger.
     */
    public function summary(Request $request)
    {
        $this->authorize('viewAny', StockMovement::class);

        $query = StockMovement::select('product_id', DB::raw('SUM(quantity) as current_stock'))
            ->groupBy('product_id')
            ->with('product');

        return response()->json([
            'data' => $query->paginate($request->input('per_page', 20)),
        ]);
    }

    /**
     * Lists the raw audit trail of stock movements, filterable by product or type.
     */
    public function movements(Request $request)
    {
        $this->authorize('viewAny', StockMovement::class);

        $query = StockMovement::with(['product', 'reference', 'creator']);

        if ($request->has('product_id')) {
            $query->where('product_id', $request->product_id);
        }

        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        return response()->json([
            'data' => $query->latest()->paginate($request->input('per_page', 50)),
        ]);
    }

    /**
     * Retrieves the single integer/decimal representing the exact available inventory for one product.
     */
    public function productStock(Request $request, Product $product)
    {
        $this->authorize('viewAny', StockMovement::class);

        $currentStock = StockMovement::where('product_id', $product->id)->sum('quantity');

        return response()->json([
            'data' => [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'current_stock' => (float) $currentStock,
            ],
        ]);
    }
}
