<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Controller: CustomerController
 *
 * Purpose: Exposes CRUD endpoints for managing customer profiles.
 */
class CustomerController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Customer::class);
        $query = Customer::query();

        return CustomerResource::collection($query->paginate($request->get('per_page', 15)));
    }

    public function store(Request $request)
    {
        Gate::authorize('create', Customer::class);
        $validated = $request->validate([
            'name' => 'required|string|max:255', 'email' => 'nullable|email|max:255', 'phone' => 'nullable|string|max:50', 'address' => 'nullable|string', 'tax_number' => 'nullable|string|max:100', 'is_active' => 'boolean',
        ]);
        $customer = Customer::create($validated);

        return new CustomerResource($customer);
    }

    public function show(Customer $customer)
    {
        Gate::authorize('view', $customer);

        return new CustomerResource($customer);
    }

    public function update(Request $request, Customer $customer)
    {
        Gate::authorize('update', $customer);
        $id = $customer->id;
        $validated = $request->validate([
            'name' => 'required|string|max:255', 'email' => 'nullable|email|max:255', 'phone' => 'nullable|string|max:50', 'address' => 'nullable|string', 'tax_number' => 'nullable|string|max:100', 'is_active' => 'boolean',
        ]);
        $customer->update($validated);

        return new CustomerResource($customer);
    }

    public function destroy(Customer $customer)
    {
        Gate::authorize('delete', $customer);
        $customer->delete();

        return response()->noContent();
    }
}
