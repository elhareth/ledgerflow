<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProductResource;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Controller: ProductController
 *
 * Purpose: Exposes CRUD endpoints for the product catalog.
 * Note: Retrieving actual stock balances is handled via the separate StockController.
 */
class ProductController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Product::class);
        $query = Product::query()->with(['category', 'unit']);

        return ProductResource::collection($query->paginate($request->get('per_page', 15)));
    }

    public function store(Request $request)
    {
        Gate::authorize('create', Product::class);
        $validated = $request->validate([
            'name' => 'required|string|max:255', 'category_id' => 'required|exists:categories,id', 'unit_id' => 'required|exists:units,id', 'sku' => 'nullable|string|max:100', 'barcode' => 'nullable|string|max:100', 'description' => 'nullable|string', 'default_purchase_price' => 'nullable|numeric|min:0', 'default_sale_price' => 'nullable|numeric|min:0', 'is_active' => 'boolean',
        ]);
        $product = Product::create($validated);

        return new ProductResource($product);
    }

    public function show(Product $product)
    {
        Gate::authorize('view', $product);
        $product->load(['category', 'unit']);

        return new ProductResource($product);
    }

    public function update(Request $request, Product $product)
    {
        Gate::authorize('update', $product);
        $id = $product->id;
        $validated = $request->validate([
            'name' => 'required|string|max:255', 'category_id' => 'required|exists:categories,id', 'unit_id' => 'required|exists:units,id', 'sku' => 'nullable|string|max:100', 'barcode' => 'nullable|string|max:100', 'description' => 'nullable|string', 'default_purchase_price' => 'nullable|numeric|min:0', 'default_sale_price' => 'nullable|numeric|min:0', 'is_active' => 'boolean',
        ]);
        $product->update($validated);

        return new ProductResource($product);
    }

    public function destroy(Product $product)
    {
        Gate::authorize('delete', $product);
        $product->delete();

        return response()->noContent();
    }
}
