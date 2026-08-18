<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\UnitResource;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class UnitController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Unit::class);
        $query = Unit::query();

        return UnitResource::collection($query->paginate($request->get('per_page', 15)));
    }

    public function store(Request $request)
    {
        Gate::authorize('create', Unit::class);
        $validated = $request->validate([
            'name' => 'required|string|max:255', 'abbreviation' => 'required|string|max:50', 'is_active' => 'boolean',
        ]);
        $unit = Unit::create($validated);

        return new UnitResource($unit);
    }

    public function show(Unit $unit)
    {
        Gate::authorize('view', $unit);

        return new UnitResource($unit);
    }

    public function update(Request $request, Unit $unit)
    {
        Gate::authorize('update', $unit);
        $id = $unit->id;
        $validated = $request->validate([
            'name' => 'required|string|max:255', 'abbreviation' => 'required|string|max:50', 'is_active' => 'boolean',
        ]);
        $unit->update($validated);

        return new UnitResource($unit);
    }

    public function destroy(Unit $unit)
    {
        Gate::authorize('delete', $unit);
        $unit->delete();

        return response()->noContent();
    }
}
