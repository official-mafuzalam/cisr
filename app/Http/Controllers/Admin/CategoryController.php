<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryRequest;
use App\Models\Category;
use App\Models\Department;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CategoryController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Category::class);

        return Inertia::render('admin/MasterData', [
            'resource' => 'categories',
            'records' => Category::query()
                ->with(['department:id,name'])
                ->withCount('requests')
                ->orderBy('name')
                ->paginate(30),
            'options' => [
                'departments' => Department::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
                'locations' => [],
            ],
            'status' => $request->session()->get('status'),
            'warning' => $request->session()->get('warning'),
        ]);
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $this->authorize('create', Category::class);
        Category::create($request->validated());

        return to_route('admin.categories.index')->with('status', 'Category created.');
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $this->authorize('update', $category);
        $category->update($request->validated());

        return to_route('admin.categories.index')->with('status', 'Category updated.');
    }

    public function toggleActive(Category $category): RedirectResponse
    {
        $this->authorize('update', $category);

        if (! $category->is_active && ! $category->department()->where('is_active', true)->exists()) {
            return back()->withErrors(['master_data' => 'Activate the category’s department before activating this category.']);
        }

        $category->update(['is_active' => ! $category->is_active]);

        return to_route('admin.categories.index')->with('status', 'Category status updated.');
    }
}
