<?php

namespace App\Http\Controllers\Admin;

use App\Enums\RequestStatus;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\ReportFiltersRequest;
use App\Models\Department;
use App\Models\RequestActivity;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    private const PAGE_SIZE = 20;

    private const MAX_EXPORT_ROWS = 5000;

    /**
     * @var list<RequestStatus>
     */
    private const OPEN_STATUSES = [
        RequestStatus::Pending,
        RequestStatus::Assigned,
        RequestStatus::InProgress,
        RequestStatus::OnHold,
    ];

    /**
     * @var list<RequestStatus>
     */
    private const COMPLETED_STATUSES = [
        RequestStatus::Resolved,
        RequestStatus::Closed,
    ];

    public function index(ReportFiltersRequest $request): Response
    {
        $user = $request->user();
        $this->authorizeReporting($user);
        $filters = $request->validated();
        $query = $this->filteredRequests($user, $filters);
        $summary = $this->summary(clone $query);

        $requests = (clone $query)
            ->with(['department:id,name', 'handler:id,name'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(
                self::PAGE_SIZE,
                ['id', 'ticket_no', 'title', 'department_id', 'assigned_to', 'status', 'priority', 'created_at', 'due_at', 'resolved_at'],
                'requests_page',
                (int) ($filters['requests_page'] ?? 1),
            )
            ->appends($this->filterValues($filters))
            ->through(fn (ServiceRequest $serviceRequest): array => [
                'id' => $serviceRequest->id,
                'ticket_no' => $serviceRequest->ticket_no,
                'title' => $serviceRequest->title,
                'status' => $serviceRequest->status->value,
                'priority' => $serviceRequest->priority->value,
                'created_at' => $serviceRequest->created_at->toIso8601String(),
                'due_at' => $serviceRequest->due_at?->toIso8601String(),
                'resolved_at' => $serviceRequest->resolved_at?->toIso8601String(),
                'department' => $serviceRequest->department?->name,
                'handler' => $serviceRequest->handler?->name,
            ]);

        $activities = RequestActivity::query()
            ->whereHas('request', fn (Builder $requestQuery) => $this->applyFilters(
                $requestQuery->visibleTo($user),
                $user,
                $filters,
            ))
            ->with([
                'request:id,ticket_no,title,department_id',
                'user:id,name',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(
                self::PAGE_SIZE,
                ['id', 'request_id', 'user_id', 'action', 'from_value', 'to_value', 'note', 'is_internal', 'created_at'],
                'activities_page',
                (int) ($filters['activities_page'] ?? 1),
            )
            ->appends($this->filterValues($filters))
            ->through(function (RequestActivity $activity) use ($user): array {
                $canViewInternal = $user->can('viewInternalNotes', $activity->request);

                return [
                    'id' => $activity->id,
                    'ticket_no' => $activity->request->ticket_no,
                    'request_title' => $activity->request->title,
                    'action' => $activity->action->value,
                    'from_value' => $activity->from_value,
                    'to_value' => $activity->to_value,
                    'note' => $canViewInternal ? $activity->note : null,
                    'is_internal' => $canViewInternal && $activity->is_internal,
                    'created_at' => $activity->created_at?->toIso8601String(),
                    'user' => $activity->user?->name,
                ];
            });

        $departments = Department::query()
            ->when(
                $user->role === Role::Supervisor,
                fn (Builder $departmentQuery) => $departmentQuery->whereKey($user->department_id),
                fn (Builder $departmentQuery) => $departmentQuery->where('is_active', true),
            )
            ->orderBy('name')
            ->get(['id', 'name']);

        return Inertia::render('admin/Reports', [
            'summary' => $summary,
            'handlers' => $this->handlerMetrics(clone $query, $user, $filters),
            'requests' => $requests,
            'activities' => $activities,
            'departments' => $departments,
            'filters' => $this->filterValues($filters),
            'canExport' => true,
        ]);
    }

    public function export(ReportFiltersRequest $request): StreamedResponse|HttpResponse
    {
        $user = $request->user();
        $this->authorizeReporting($user);
        $filters = $request->validated();
        $rows = $this->filteredRequests($user, $filters)
            ->with(['department:id,name', 'handler:id,name'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(self::MAX_EXPORT_ROWS + 1)
            ->get([
                'id',
                'ticket_no',
                'title',
                'department_id',
                'assigned_to',
                'status',
                'priority',
                'created_at',
                'due_at',
                'resolved_at',
            ]);

        abort_if(
            $rows->count() > self::MAX_EXPORT_ROWS,
            422,
            'The filtered export exceeds the 5,000 request limit. Narrow the date range or department.',
        );

        return response()->streamDownload(function () use ($rows): void {
            $output = fopen('php://output', 'wb');

            if (! \is_resource($output)) {
                throw new RuntimeException('Unable to open the report output stream.');
            }

            fputcsv($output, ['Ticket', 'Title', 'Department', 'Handler', 'Status', 'Priority', 'Submitted at', 'Due at', 'Resolved at']);

            foreach ($rows as $serviceRequest) {
                fputcsv($output, [
                    $this->spreadsheetSafe($serviceRequest->ticket_no),
                    $this->spreadsheetSafe($serviceRequest->title),
                    $this->spreadsheetSafe($serviceRequest->department?->name),
                    $this->spreadsheetSafe($serviceRequest->handler?->name),
                    $serviceRequest->status->value,
                    $serviceRequest->priority->value,
                    $serviceRequest->created_at?->toIso8601String(),
                    $serviceRequest->due_at?->toIso8601String(),
                    $serviceRequest->resolved_at?->toIso8601String(),
                ]);
            }

            fclose($output);
        }, 'cisrs-report-'.now()->format('Ymd').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<ServiceRequest>
     */
    private function filteredRequests(User $user, array $filters): Builder
    {
        return $this->applyFilters(ServiceRequest::query()->visibleTo($user), $user, $filters);
    }

    /**
     * @param  Builder<ServiceRequest>  $query
     * @param  array<string, mixed>  $filters
     * @return Builder<ServiceRequest>
     */
    private function applyFilters(Builder $query, User $user, array $filters): Builder
    {
        return $query
            ->when(
                $user->role === Role::Supervisor,
                fn (Builder $requestQuery) => $requestQuery->where('department_id', $user->department_id),
            )
            ->when(
                $filters['department_id'] ?? null,
                fn (Builder $requestQuery, int|string $departmentId) => $requestQuery->where('department_id', $departmentId),
            )
            ->when(
                $filters['from'] ?? null,
                fn (Builder $requestQuery, string $date) => $requestQuery->whereDate('created_at', '>=', $date),
            )
            ->when(
                $filters['to'] ?? null,
                fn (Builder $requestQuery, string $date) => $requestQuery->whereDate('created_at', '<=', $date),
            );
    }

    /**
     * @param  Builder<ServiceRequest>  $requests
     * @return array<string, mixed>
     */
    private function summary(Builder $requests): array
    {
        $byStatus = array_fill_keys($this->statusValues(RequestStatus::cases()), 0);
        foreach ((clone $requests)
            ->selectRaw('status AS aggregate_status, COUNT(*) AS aggregate')
            ->groupBy('status')
            ->get() as $row) {
            $status = $row->aggregate_status instanceof RequestStatus
                ? $row->aggregate_status->value
                : (string) $row->aggregate_status;
            $byStatus[$status] = (int) $row->aggregate;
        }

        $completed = (clone $requests)
            ->whereIn('status', $this->statusValues(self::COMPLETED_STATUSES))
            ->whereNotNull('resolved_at');
        $slaEligible = (clone $completed)->count();
        $slaMet = (clone $completed)->whereColumn('resolved_at', '<=', 'due_at')->count();
        $overdue = (clone $requests)
            ->whereIn('status', $this->statusValues(self::OPEN_STATUSES))
            ->where('due_at', '<', now())
            ->count();

        return [
            'total' => array_sum($byStatus),
            'byStatus' => $byStatus,
            'overdue' => $overdue,
            'sla' => [
                'eligible' => $slaEligible,
                'met' => $slaMet,
                'compliancePercent' => $slaEligible === 0 ? 0 : round(($slaMet / $slaEligible) * 100, 1),
            ],
        ];
    }

    /**
     * @param  Builder<ServiceRequest>  $requests
     * @param  array<string, mixed>  $filters
     * @return list<array<string, int|string>>
     */
    private function handlerMetrics(Builder $requests, User $user, array $filters): array
    {
        $activeStatuses = $this->statusValues(self::OPEN_STATUSES);
        $completedStatuses = $this->statusValues(self::COMPLETED_STATUSES);
        $aggregates = (clone $requests)
            ->whereNotNull('assigned_to')
            ->selectRaw('assigned_to, COUNT(*) AS assigned')
            ->selectRaw(
                'SUM(CASE WHEN status IN (?, ?, ?, ?) THEN 1 ELSE 0 END) AS open',
                $activeStatuses,
            )
            ->selectRaw(
                'SUM(CASE WHEN status IN (?, ?, ?, ?) AND due_at < ? THEN 1 ELSE 0 END) AS overdue',
                [...$activeStatuses, now()],
            )
            ->selectRaw(
                'SUM(CASE WHEN status IN (?, ?) AND resolved_at IS NOT NULL THEN 1 ELSE 0 END) AS sla_eligible',
                $completedStatuses,
            )
            ->selectRaw(
                'SUM(CASE WHEN status IN (?, ?) AND resolved_at IS NOT NULL AND resolved_at <= due_at THEN 1 ELSE 0 END) AS sla_met',
                $completedStatuses,
            )
            ->groupBy('assigned_to')
            ->get()
            ->keyBy('assigned_to');

        return User::query()
            ->where('role', Role::Handler->value)
            ->when(
                $user->role === Role::Supervisor,
                fn (Builder $handlerQuery) => $handlerQuery->where('department_id', $user->department_id),
                fn (Builder $handlerQuery) => $handlerQuery->when(
                    $filters['department_id'] ?? null,
                    fn (Builder $filteredQuery, int|string $departmentId) => $filteredQuery->where('department_id', $departmentId),
                ),
            )
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(function (User $handler) use ($aggregates): array {
                $metrics = $aggregates->get($handler->id);
                $eligible = (int) ($metrics->sla_eligible ?? 0);
                $met = (int) ($metrics->sla_met ?? 0);

                return [
                    'id' => $handler->id,
                    'name' => $handler->name,
                    'assigned' => (int) ($metrics->assigned ?? 0),
                    'open' => (int) ($metrics->open ?? 0),
                    'overdue' => (int) ($metrics->overdue ?? 0),
                    'slaEligible' => $eligible,
                    'slaMet' => $met,
                    'slaCompliancePercent' => $eligible === 0 ? 0 : round(($met / $eligible) * 100, 1),
                ];
            })
            ->all();
    }

    /**
     * @param  list<RequestStatus>  $statuses
     * @return list<string>
     */
    private function statusValues(array $statuses): array
    {
        return \array_map(static fn (RequestStatus $status): string => $status->value, $statuses);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array<string, int|string|null>
     */
    private function filterValues(array $filters): array
    {
        return [
            'from' => $filters['from'] ?? null,
            'to' => $filters['to'] ?? null,
            'department_id' => isset($filters['department_id']) ? (int) $filters['department_id'] : null,
        ];
    }

    private function spreadsheetSafe(?string $value): string
    {
        $value ??= '';

        return preg_match('/^[\t\r\n ]*[=+\-@]/', $value) === 1 ? "'".$value : $value;
    }

    private function authorizeReporting(?User $user): void
    {
        abort_unless(
            $user instanceof User
                && $user->is_active
                && \in_array($user->role, [Role::Supervisor, Role::Admin], true),
            403,
        );
    }
}
