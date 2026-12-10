<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\DepartmentRequest;
use App\Models\Department;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DepartmentController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Department::class);

        return Inertia::render('admin/MasterData', [
            'resource' => 'departments',
            'records' => Department::query()
                ->withCount(['categories', 'users', 'requests'])
                ->orderBy('name')
                ->paginate(30),
            'options' => ['departments' => [], 'locations' => []],
            'status' => $request->session()->get('status'),
            'warning' => $request->session()->get('warning'),
        ]);
    }

    public function store(DepartmentRequest $request): RedirectResponse
    {
        $this->authorize('create', Department::class);
        Department::create($request->validated());

        return to_route('admin.departments.index')->with('status', 'Department created.');
    }

    public function update(DepartmentRequest $request, Department $department): RedirectResponse
    {
        $this->authorize('update', $department);
        $department->update($request->validated());

        return to_route('admin.departments.index')->with('status', 'Department updated.');
    }

    public function toggleActive(Department $department): RedirectResponse
    {
        $this->authorize('update', $department);

        if ($department->is_active && $department->categories()->where('is_active', true)->exists()) {
            return back()->withErrors(['master_data' => "Deactivate this department's active categories before deactivating the department."]);
        }

        $department->update(['is_active' => ! $department->is_active]);

        return to_route('admin.departments.index')->with('status', 'Department status updated.');
    }
}
