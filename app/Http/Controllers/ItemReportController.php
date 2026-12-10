<?php

namespace App\Http\Controllers;

use App\Enums\ItemCategory;
use App\Enums\ItemClaimStatus;
use App\Enums\ItemReportStatus;
use App\Enums\ItemReportType;
use App\Enums\Role;
use App\Http\Requests\MarkItemReturnedRequest;
use App\Http\Requests\SaveItemReportRequest;
use App\Http\Requests\StoreItemClaimRequest;
use App\Models\ItemClaim;
use App\Models\ItemReport;
use App\Services\ItemReportService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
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
            ->whereNull('moderated_at')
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
        $viewer = $request->user();
        $isFinder = $itemReport->reporter_id === $viewer->getKey();
        $itemReport->load('reporter:id,name,email,phone');

        /** @var Collection<int, ItemClaim> $visibleClaims */
        $visibleClaims = ItemClaim::query()
            ->where('item_report_id', $itemReport->getKey())
            ->when(! $isFinder, fn ($query) => $query->where('claimant_id', $viewer->getKey()))
            ->with('claimant:id,name,email,phone')
            ->latest()
            ->get();
        $myClaim = $isFinder ? null : $visibleClaims->first();

        $activities = $itemReport->activities()
            ->when(! $isFinder, fn ($query) => $query->where(function ($query) use ($viewer): void {
                $query->where('action', '!=', 'claim_submitted')
                    ->orWhere('user_id', $viewer->getKey());
            }))
            ->with('user:id,name')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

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
                'is_moderated' => $itemReport->moderated_at !== null,
                'moderation_reason' => $itemReport->reporter_id === $viewer->getKey() || $viewer->role === Role::Admin
                    ? $itemReport->moderation_reason
                    : null,
                'photo_url' => $itemReport->photo_path === null ? null : route('lost-found.photo', $itemReport),
                'reporter' => $itemReport->reporter->only(['id', 'name', 'email', 'phone']),
                'activities' => $activities->map(fn ($activity): array => [
                    'action' => $activity->action,
                    'created_at' => $activity->created_at?->toIso8601String(),
                    'user_name' => $activity->user?->name,
                ])->values(),
                'can_claim' => $viewer->can('claim', $itemReport),
                'can_manage_claims' => $isFinder && $itemReport->type === ItemReportType::Found,
                'can_mark_returned' => $viewer->can('markReturned', $itemReport)
                    && $visibleClaims->contains(fn (ItemClaim $claim): bool => $claim->status === ItemClaimStatus::Pending),
                'my_claim' => $myClaim === null ? null : $this->claimPayload($myClaim),
                'claims' => $isFinder ? $visibleClaims->map(fn (ItemClaim $claim): array => $this->claimPayload($claim))->values() : [],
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

    public function storeClaim(
        StoreItemClaimRequest $request,
        ItemReport $itemReport,
        ItemReportService $service,
    ): RedirectResponse {
        $this->authorize('claim', $itemReport);
        $service->submitClaim($request->user(), $itemReport, $request->validated('message'));

        return to_route('lost-found.show', $itemReport)->with('status', 'Claim submitted. Meet the finder in person to prove ownership.');
    }

    public function markReturned(
        MarkItemReturnedRequest $request,
        ItemReport $itemReport,
        ItemReportService $service,
    ): RedirectResponse {
        $this->authorize('markReturned', $itemReport);
        $service->markReturned($request->user(), $itemReport, (int) $request->validated('claim_id'));

        return to_route('lost-found.show', $itemReport)->with('status', 'Item marked as returned.');
    }

    /**
     * @return array<string, mixed>
     */
    private function claimPayload(ItemClaim $claim): array
    {
        return [
            'id' => $claim->id,
            'message' => $claim->message,
            'status' => $claim->status->value,
            'created_at' => $claim->created_at->toIso8601String(),
            'claimant' => $claim->claimant->only(['id', 'name', 'email', 'phone']),
        ];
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
