<?php

namespace App\Http\Controllers;

use App\Enums\RequestStatus;
use App\Http\Requests\StoreServiceRequest;
use App\Http\Requests\UpdateServiceRequest;
use App\Models\Category;
use App\Models\Location;
use App\Models\RequestActivity;
use App\Models\ServiceRequest;
use App\Services\RequestCancellationService;
use App\Services\RequestSubmissionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ServiceRequestController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', ServiceRequest::class);

        $filters = $request->validate([
            'status' => ['nullable', Rule::enum(RequestStatus::class)],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $requests = ServiceRequest::query()
            ->visibleTo($request->user())
            ->with(['category:id,name', 'department:id,name', 'handler:id,name'])
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['q'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('ticket_no', 'like', "%{$search}%")
                        ->orWhere('title', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('requests/Index', [
            'requests' => $requests,
            'filters' => $filters,
            'statuses' => array_map(
                static fn (RequestStatus $status): array => ['value' => $status->value, 'label' => str($status->value)->replace('_', ' ')->title()->toString()],
                RequestStatus::cases(),
            ),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', ServiceRequest::class);

        return Inertia::render('requests/Create', [
            'categories' => Category::query()
                ->where('is_active', true)
                ->with('department:id,name')
                ->orderBy('name')
                ->get(['id', 'name', 'department_id', 'type']),
            'locations' => Location::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'parent_id']),
        ]);
    }

    public function store(StoreServiceRequest $request, RequestSubmissionService $submission): RedirectResponse
    {
        $this->authorize('create', ServiceRequest::class);

        $data = $request->validated();
        $serviceRequest = $submission->create(
            $request->user(),
            $data,
            $request->file('attachments', []),
        );

        return to_route('requests.show', $serviceRequest)->with('status', 'Request submitted.');
    }

    public function show(Request $request, ServiceRequest $serviceRequest): Response
    {
        $this->authorize('view', $serviceRequest);

        $serviceRequest->load([
            'category:id,name',
            'department:id,name',
            'location:id,name',
            'handler:id,name',
            'attachments:id,request_id,original_name,size_kb',
        ]);

        $viewer = $request->user();
        $canViewInternalNotes = $viewer->can('viewInternalNotes', $serviceRequest);
        $comments = $serviceRequest->comments()
            ->when(! $canViewInternalNotes, fn ($query) => $query->where('is_internal', false))
            ->with('user:id,name')
            ->oldest()
            ->get();
        /** @var Collection<int, RequestActivity> $activities */
        $activities = $serviceRequest->activities()
            ->when(! $canViewInternalNotes, fn ($query) => $query->where('is_internal', false))
            ->with('user:id,name')
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        return Inertia::render('requests/Show', [
            'request' => [
                'id' => $serviceRequest->id,
                'ticket_no' => $serviceRequest->ticket_no,
                'type' => $serviceRequest->type->value,
                'title' => $serviceRequest->title,
                'description' => $serviceRequest->description,
                'status' => $serviceRequest->status->value,
                'priority' => $serviceRequest->priority->value,
                'due_at' => $serviceRequest->due_at?->toIso8601String(),
                'created_at' => $serviceRequest->created_at->toIso8601String(),
                'resolved_at' => $serviceRequest->resolved_at?->toIso8601String(),
                'closed_at' => $serviceRequest->closed_at?->toIso8601String(),
                'category' => $serviceRequest->category->only(['id', 'name']),
                'department' => $serviceRequest->department->only(['id', 'name']),
                'location' => $serviceRequest->location?->only(['id', 'name']),
                'location_detail' => $serviceRequest->location_detail,
                'handler' => $serviceRequest->handler?->only(['id', 'name']),
                'can_edit' => $viewer->can('update', $serviceRequest),
                'can_cancel' => $viewer->can('cancel', $serviceRequest),
                'can_comment' => $viewer->can('comment', [$serviceRequest, false]),
                'can_internal_note' => $viewer->can('comment', [$serviceRequest, true]),
                'comments' => $comments->map(fn ($comment): array => [
                    'id' => $comment->id,
                    'body' => $comment->body,
                    'is_internal' => $comment->is_internal,
                    'created_at' => $comment->created_at->toIso8601String(),
                    'user' => $comment->user->only(['id', 'name']),
                ])->values(),
                'attachments' => $serviceRequest->attachments->map(fn ($attachment): array => [
                    'id' => $attachment->id,
                    'original_name' => $attachment->original_name,
                    'size_kb' => $attachment->size_kb,
                    'download_url' => route('attachments.download', $attachment),
                ])->values(),
                'activities' => $activities->map(fn (RequestActivity $activity): array => [
                    'id' => $activity->id,
                    'action' => $activity->action->value,
                    'from_value' => $activity->from_value,
                    'to_value' => $activity->to_value,
                    'note' => $activity->note,
                    'created_at' => $activity->created_at->toIso8601String(),
                    'user' => $activity->user?->only(['id', 'name']),
                ])->values(),
            ],
            'locations' => Location::query()
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name', 'parent_id']),
            'status' => $request->session()->get('status'),
        ]);
    }

    public function cancel(
        Request $request,
        ServiceRequest $serviceRequest,
        RequestCancellationService $cancellation,
    ): RedirectResponse {
        $this->authorize('cancel', $serviceRequest);
        $cancellation->cancel($request->user(), $serviceRequest);

        return to_route('requests.show', $serviceRequest)->with('status', 'Request cancelled.');
    }

    public function update(UpdateServiceRequest $request, ServiceRequest $serviceRequest): RedirectResponse
    {
        $this->authorize('update', $serviceRequest);
        $serviceRequest->update($request->validated());

        return to_route('requests.show', $serviceRequest)->with('status', 'Request updated.');
    }
}
