<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SettingResource;
use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class SettingController extends Controller
{
    public function index(Request $request)
    {
        Gate::authorize('viewAny', Setting::class);
        $query = Setting::query();

        return SettingResource::collection($query->paginate($request->get('per_page', 15)));
    }

    public function store(Request $request)
    {
        Gate::authorize('create', Setting::class);
        $validated = $request->validate([
            'key' => 'required|string|max:255|unique:settings,key', 'value' => 'nullable|string', 'group' => 'nullable|string|max:255', 'type' => 'required|string|max:50', 'is_public' => 'boolean',
        ]);
        $setting = Setting::create($validated);

        return new SettingResource($setting);
    }

    public function show(Setting $setting)
    {
        Gate::authorize('view', $setting);

        return new SettingResource($setting);
    }

    public function update(Request $request, Setting $setting)
    {
        Gate::authorize('update', $setting);
        $id = $setting->id;
        $validated = $request->validate([
            'key' => 'required|string|max:255|unique:settings,key,'.$id, 'value' => 'nullable|string', 'group' => 'nullable|string|max:255', 'type' => 'required|string|max:50', 'is_public' => 'boolean',
        ]);
        $setting->update($validated);

        return new SettingResource($setting);
    }

    public function destroy(Setting $setting)
    {
        Gate::authorize('delete', $setting);
        $setting->delete();

        return response()->noContent();
    }
}
