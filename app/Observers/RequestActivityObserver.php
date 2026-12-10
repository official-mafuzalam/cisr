<?php

namespace App\Observers;

use App\Enums\ActivityAction;
use App\Enums\Role;
use App\Models\RequestActivity;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Notifications\ServiceRequestActivityNotification;
use Illuminate\Contracts\Events\ShouldHandleEventsAfterCommit;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

class RequestActivityObserver implements ShouldHandleEventsAfterCommit
{
    public function created(RequestActivity $activity): void
    {
        if ($activity->is_internal || ($activity->action === ActivityAction::Commented && $activity->to_value === 'internal')) {
            return;
        }

        if ($activity->action === ActivityAction::StatusChanged && $activity->to_value === 'assigned') {
            return;
        }

        if (! in_array($activity->action, [
            ActivityAction::Created,
            ActivityAction::Assigned,
            ActivityAction::StatusChanged,
            ActivityAction::PriorityChanged,
            ActivityAction::Commented,
            ActivityAction::Escalated,
            ActivityAction::Reopened,
            ActivityAction::AutoClosed,
        ], true)) {
            return;
        }

        $request = ServiceRequest::withTrashed()
            ->with(['requester', 'handler'])
            ->find($activity->request_id);

        if (! $request) {
            return;
        }

        $recipients = $this->recipients($activity, $request);

        if ($recipients->isEmpty()) {
            return;
        }

        Notification::send($recipients, new ServiceRequestActivityNotification(
            requestId: $request->id,
            ticketNumber: $request->ticket_no,
            title: $request->title,
            action: $activity->action,
            fromValue: $activity->action === ActivityAction::StatusChanged ? $activity->from_value : null,
            toValue: $activity->action === ActivityAction::StatusChanged ? $activity->to_value : null,
        ));
    }

    /**
     * @return Collection<int, User>
     */
    private function recipients(RequestActivity $activity, ServiceRequest $request): Collection
    {
        $participants = collect([$request->requester, $request->handler])
            ->filter(fn (?User $user): bool => $user !== null && $user->is_active)
            ->when(
                $activity->action !== ActivityAction::Created && $activity->user_id !== null,
                fn (Collection $users): Collection => $users->reject(
                    fn (User $user): bool => $user->id === $activity->user_id,
                ),
            );

        $supervisors = in_array($activity->action, [ActivityAction::Created, ActivityAction::Escalated], true)
            ? User::query()
                ->where('role', Role::Supervisor->value)
                ->where('department_id', $request->department_id)
                ->where('is_active', true)
                ->get()
            : collect();

        return $participants
            ->merge($supervisors)
            ->unique('id')
            ->values();
    }
}
