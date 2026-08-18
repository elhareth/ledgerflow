<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * Controller: CategoryController
 *
 * Purpose: Exposes CRUD endpoints for product categories.
 */
class CategoryController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Category::class);
        $query = Category::query();

        return CategoryResource::collection($query->paginate($request->get('per_page', 15)));
    }

    public function store(Request $request)
    {
        Gate::authorize('create', Category::class);
        $validated = $request->validate([
            'name' => 'required|string|max:255', 'is_active' => 'boolean',
        ]);
        $category = Category::create($validated);

        return new CategoryResource($category);
    }

    public function show(Category $category)
    {
        Gate::authorize('view', $category);

        return new CategoryResource($category);
    }

    public function update(Request $request, Category $category)
    {
        Gate::authorize('update', $category);
        $id = $category->id;
        $validated = $request->validate([
            'name' => 'required|string|max:255', 'is_active' => 'boolean',
        ]);
        $category->update($validated);

        return new CategoryResource($category);
    }

    public function destroy(Category $category)
    {
        Gate::authorize('delete', $category);
        $category->delete();

        return response()->noContent();
    }
}
