<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\LocationRequest;
use App\Models\Location;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LocationController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Location::class);

        return Inertia::render('admin/MasterData', [
            'resource' => 'locations',
            'records' => Location::query()
                ->with(['parent:id,name'])
                ->withCount('requests')
                ->orderBy('name')
                ->paginate(30),
            'options' => [
                'departments' => [],
                'locations' => Location::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            ],
            'status' => $request->session()->get('status'),
            'warning' => $request->session()->get('warning'),
        ]);
    }

    public function store(LocationRequest $request): RedirectResponse
    {
        $this->authorize('create', Location::class);
        Location::create($request->validated());

        return to_route('admin.locations.index')->with('status', 'Location created.');
    }

    public function update(LocationRequest $request, Location $location): RedirectResponse
    {
        $this->authorize('update', $location);
        $location->update($request->validated());

        return to_route('admin.locations.index')->with('status', 'Location updated.');
    }

    public function toggleActive(Location $location): RedirectResponse
    {
        $this->authorize('update', $location);

        if (! $location->is_active && $location->parent_id !== null && ! $location->parent()->where('is_active', true)->exists()) {
            return back()->withErrors(['master_data' => 'Activate the parent location before activating this location.']);
        }

        if ($location->is_active && $location->children()->where('is_active', true)->exists()) {
            return back()->withErrors(['master_data' => "Deactivate this location's active child locations first."]);
        }

        $location->update(['is_active' => ! $location->is_active]);

        return to_route('admin.locations.index')->with('status', 'Location status updated.');
    }
}
