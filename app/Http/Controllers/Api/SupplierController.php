<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SupplierResource;
use App\Models\Supplier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Controller: SupplierController
 *
 * Purpose: Exposes CRUD endpoints for managing supplier profiles.
 */
class SupplierController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Supplier::class);
        $query = Supplier::query();

        return SupplierResource::collection($query->paginate($request->get('per_page', 15)));
    }

    public function store(Request $request)
    {
        Gate::authorize('create', Supplier::class);
        $validated = $request->validate([
            'name' => 'required|string|max:255', 'contact_person' => 'nullable|string|max:255', 'email' => 'nullable|email|max:255', 'phone' => 'nullable|string|max:50', 'address' => 'nullable|string', 'tax_number' => 'nullable|string|max:100', 'is_active' => 'boolean',
        ]);
        $supplier = Supplier::create($validated);

        return new SupplierResource($supplier);
    }

    public function show(Supplier $supplier)
    {
        Gate::authorize('view', $supplier);

        return new SupplierResource($supplier);
    }

    public function update(Request $request, Supplier $supplier)
    {
        Gate::authorize('update', $supplier);
        $id = $supplier->id;
        $validated = $request->validate([
            'name' => 'required|string|max:255', 'contact_person' => 'nullable|string|max:255', 'email' => 'nullable|email|max:255', 'phone' => 'nullable|string|max:50', 'address' => 'nullable|string', 'tax_number' => 'nullable|string|max:100', 'is_active' => 'boolean',
        ]);
        $supplier->update($validated);

        return new SupplierResource($supplier);
    }

    public function destroy(Supplier $supplier)
    {
        Gate::authorize('delete', $supplier);
        $supplier->delete();

        return response()->noContent();
    }
}
