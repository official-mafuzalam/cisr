<?php

namespace App\Http\Controllers;

use App\Enums\RequestStatus;
use App\Enums\Role;
use App\Models\Department;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * @var list<RequestStatus>
     */
    private const OPEN_STATUSES = [
        RequestStatus::Pending,
        RequestStatus::Assigned,
        RequestStatus::InProgress,
        RequestStatus::OnHold,
    ];

    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->is_active, 403);

        $dashboard = match ($user->role) {
            Role::Requester => $this->requesterDashboard($user),
            Role::Handler => $this->handlerDashboard($user),
            Role::Supervisor => $this->supervisorDashboard($user),
            Role::Admin => $this->adminDashboard($user),
        };

        return Inertia::render('Dashboard', ['dashboard' => $dashboard]);
    }

    /**
     * @return array<string, mixed>
     */
    private function requesterDashboard(User $user): array
    {
        $requests = ServiceRequest::query()->visibleTo($user);
        $byStatus = $this->statusCounts($requests);

        return [
            'role' => Role::Requester->value,
            'open' => array_sum(array_intersect_key($byStatus, array_flip(array_map(
                static fn (RequestStatus $status): string => $status->value,
                self::OPEN_STATUSES,
            )))),
            'resolved' => $byStatus[RequestStatus::Resolved->value],
            'closed' => $byStatus[RequestStatus::Closed->value],
            'byStatus' => $byStatus,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function handlerDashboard(User $user): array
    {
        $requests = ServiceRequest::query()->visibleTo($user)->where('assigned_to', $user->id);
        $byStatus = $this->statusCounts($requests);

        return [
            'role' => Role::Handler->value,
            'assigned' => array_sum($byStatus),
            'byStatus' => $byStatus,
            'overdue' => (clone $requests)
                ->whereIn('status', $this->statusValues(self::OPEN_STATUSES))
                ->where('due_at', '<', now())
                ->count(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function supervisorDashboard(User $user): array
    {
        $requests = ServiceRequest::query()->visibleTo($user)->where('department_id', $user->department_id);
        $byStatus = $this->statusCounts($requests);
        $handlerWorkload = $this->handlerWorkload($requests, $user->department_id);

        return [
            'role' => Role::Supervisor->value,
            'queueByStatus' => $byStatus,
            'queueTotal' => array_sum(array_intersect_key(
                $byStatus,
                array_flip($this->statusValues(self::OPEN_STATUSES)),
            )),
            'overdue' => (clone $requests)
                ->whereIn('status', $this->statusValues(self::OPEN_STATUSES))
                ->where('due_at', '<', now())
                ->count(),
            'handlerWorkload' => $handlerWorkload,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function adminDashboard(User $user): array
    {
        $byStatus = $this->statusCounts(ServiceRequest::query()->visibleTo($user));
        $departmentStatusCounts = ServiceRequest::query()
            ->visibleTo($user)
            ->selectRaw('department_id, status AS aggregate_status, COUNT(*) AS aggregate')
            ->groupBy('department_id', 'status')
            ->get()
            ->groupBy('department_id');

        $byDepartment = Department::query()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(function (Department $department) use ($departmentStatusCounts): array {
                $counts = array_fill_keys($this->statusValues(RequestStatus::cases()), 0);

                foreach ($departmentStatusCounts->get($department->id, collect()) as $row) {
                    $status = $row->aggregate_status instanceof RequestStatus
                        ? $row->aggregate_status->value
                        : (string) $row->aggregate_status;
                    $counts[$status] = (int) $row->aggregate;
                }

                return [
                    'id' => $department->id,
                    'name' => $department->name,
                    'total' => array_sum($counts),
                    'byStatus' => $counts,
                ];
            })
            ->values()
            ->all();

        return [
            'role' => Role::Admin->value,
            'campusTotal' => array_sum($byStatus),
            'byStatus' => $byStatus,
            'byDepartment' => $byDepartment,
        ];
    }

    /**
     * @param  Builder<ServiceRequest>  $requests
     * @return array<string, int>
     */
    private function statusCounts(Builder $requests): array
    {
        $counts = array_fill_keys($this->statusValues(RequestStatus::cases()), 0);

        foreach ((clone $requests)
            ->selectRaw('status AS aggregate_status, COUNT(*) AS aggregate')
            ->groupBy('status')
            ->get() as $row) {
            $status = $row->aggregate_status instanceof RequestStatus
                ? $row->aggregate_status->value
                : (string) $row->aggregate_status;
            $counts[$status] = (int) $row->aggregate;
        }

        return $counts;
    }

    /**
     * @param  Builder<ServiceRequest>  $requests
     * @return list<array<string, int|string>>
     */
    private function handlerWorkload(Builder $requests, ?int $departmentId): array
    {
        $activeStatuses = $this->statusValues(self::OPEN_STATUSES);
        $completedStatuses = $this->statusValues([RequestStatus::Resolved, RequestStatus::Closed]);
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
                'SUM(CASE WHEN status IN (?, ?) AND resolved_at IS NOT NULL THEN 1 ELSE 0 END) AS resolved',
                $completedStatuses,
            )
            ->groupBy('assigned_to')
            ->get()
            ->keyBy('assigned_to');

        return User::query()
            ->where('role', Role::Handler->value)
            ->when($departmentId, fn (Builder $query) => $query->where('department_id', $departmentId))
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (User $handler): array => [
                'id' => $handler->id,
                'name' => $handler->name,
                'assigned' => (int) ($aggregates->get($handler->id)->assigned ?? 0),
                'open' => (int) ($aggregates->get($handler->id)->open ?? 0),
                'overdue' => (int) ($aggregates->get($handler->id)->overdue ?? 0),
                'resolved' => (int) ($aggregates->get($handler->id)->resolved ?? 0),
            ])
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
}
