<?php

namespace App\Http\Controllers;

use App\Enums\ItemCategory;
use App\Enums\ItemReportStatus;
use App\Enums\ItemReportType;
use App\Http\Requests\SaveItemReportRequest;
use App\Models\ItemReport;
use App\Services\ItemReportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ItemReportController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', ItemReport::class);

        $filters = $request->validate([
            'type' => ['nullable', Rule::enum(ItemReportType::class)],
            'category' => ['nullable', Rule::enum(ItemCategory::class)],
            'status' => ['nullable', Rule::enum(ItemReportStatus::class)],
            'q' => ['nullable', 'string', 'max:100'],
        ]);
        $status = $filters['status'] ?? ItemReportStatus::Open->value;

        $reports = ItemReport::query()
            ->where('status', $status)
            ->with('reporter:id,name,email,phone')
            ->when($filters['type'] ?? null, fn (Builder $query, string $type) => $query->where('type', $type))
            ->when($filters['category'] ?? null, fn (Builder $query, string $category) => $query->where('category', $category))
            ->when($filters['q'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhere('location', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return Inertia::render('lost-found/Index', [
            'reports' => $reports,
            'filters' => [...$filters, 'status' => $status],
            'types' => $this->options(ItemReportType::cases()),
            'categories' => $this->options(ItemCategory::cases()),
            'statuses' => $this->options(ItemReportStatus::cases()),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', ItemReport::class);

        return Inertia::render('lost-found/Create', [
            'report' => null,
            'types' => $this->options(ItemReportType::cases()),
            'categories' => $this->options(ItemCategory::cases()),
        ]);
    }

    public function store(SaveItemReportRequest $request, ItemReportService $service): RedirectResponse
    {
        $this->authorize('create', ItemReport::class);
        $data = $request->safe()->except('photo');
        $itemReport = $service->create($request->user(), $data, $request->file('photo'));

        return to_route('lost-found.show', $itemReport)->with('status', 'Item report published.');
    }

    public function show(Request $request, ItemReport $itemReport): Response
    {
        $this->authorize('view', $itemReport);
        $itemReport->load(['reporter:id,name,email,phone', 'activities.user:id,name']);

        return Inertia::render('lost-found/Show', [
            'report' => [
                'id' => $itemReport->id,
                'type' => $itemReport->type->value,
                'title' => $itemReport->title,
                'description' => $itemReport->description,
                'category' => $itemReport->category,
                'occurred_on' => $itemReport->occurred_on->toDateString(),
                'location' => $itemReport->location,
                'status' => $itemReport->status->value,
                'photo_url' => $itemReport->photo_path === null ? null : route('lost-found.photo', $itemReport),
                'reporter' => $itemReport->reporter->only(['id', 'name', 'email', 'phone']),
                'activities' => $itemReport->activities->map(fn ($activity): array => [
                    'action' => $activity->action,
                    'created_at' => $activity->created_at?->toIso8601String(),
                    'user_name' => $activity->user?->name,
                ])->values(),
                'can_edit' => $request->user()->can('update', $itemReport),
                'can_close' => $request->user()->can('close', $itemReport)
                    && $itemReport->type === ItemReportType::Lost,
            ],
            'statusMessage' => session('status'),
        ]);
    }

    public function edit(ItemReport $itemReport): Response
    {
        $this->authorize('update', $itemReport);

        return Inertia::render('lost-found/Create', [
            'report' => [
                'id' => $itemReport->id,
                'type' => $itemReport->type->value,
                'title' => $itemReport->title,
                'description' => $itemReport->description,
                'category' => $itemReport->category,
                'occurred_on' => $itemReport->occurred_on->toDateString(),
                'location' => $itemReport->location,
            ],
            'types' => $this->options(ItemReportType::cases()),
            'categories' => $this->options(ItemCategory::cases()),
        ]);
    }

    public function update(SaveItemReportRequest $request, ItemReport $itemReport, ItemReportService $service): RedirectResponse
    {
        $this->authorize('update', $itemReport);
        $data = $request->safe()->except('photo');
        unset($data['type']);
        $itemReport = $service->update($request->user(), $itemReport, $data, $request->file('photo'));

        return to_route('lost-found.show', $itemReport)->with('status', 'Item report updated.');
    }

    public function close(Request $request, ItemReport $itemReport, ItemReportService $service): RedirectResponse
    {
        $this->authorize('close', $itemReport);
        $service->closeLost($request->user(), $itemReport);

        return to_route('lost-found.show', $itemReport)->with('status', 'Lost-item report closed.');
    }

    /**
     * @param  array<\BackedEnum>  $values
     * @return list<array{value: string, label: string}>
     */
    private function options(array $values): array
    {
        return array_map(static fn (\BackedEnum $value): array => [
            'value' => $value->value,
            'label' => $value instanceof ItemCategory ? $value->label() : str($value->value)->replace('_', ' ')->title()->toString(),
        ], $values);
    }
}
