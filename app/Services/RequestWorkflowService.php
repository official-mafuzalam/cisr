<?php

namespace App\Services;

use App\Enums\ActivityAction;
use App\Enums\RequestStatus;
use App\Models\RequestActivity;
use App\Models\RequestFeedback;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class RequestWorkflowService
{
    public function assign(User $actor, ServiceRequest $serviceRequest, int $handlerId, ?string $note = null): void
    {
        DB::transaction(function () use ($actor, $serviceRequest, $handlerId, $note): void {
            $lockedRequest = $this->lockRequest($serviceRequest);
            $actor = $this->freshActor($actor);
            Gate::forUser($actor)->authorize('assign', $lockedRequest);

            if (! \in_array($lockedRequest->status, [RequestStatus::Pending, RequestStatus::Assigned], true)) {
                $this->invalid('status', 'Only pending or assigned requests can be assigned.');
            }

            $handler = User::query()
                ->whereKey($handlerId)
                ->where('role', 'handler')
                ->where('is_active', true)
                ->where('department_id', $lockedRequest->department_id)
                ->lockForUpdate()
                ->first();

            if ($handler === null) {
                $this->invalid('assigned_to', 'Select an active handler in this request’s department.');
            }

            $previousStatus = $lockedRequest->status;
            $previousHandler = $lockedRequest->assigned_to;
            if ($previousHandler !== null && (int) $previousHandler === (int) $handler->id) {
                $this->invalid('assigned_to', 'This handler is already assigned to the request.');
            }

            $lockedRequest->update([
                'assigned_to' => $handler->id,
                'status' => RequestStatus::Assigned,
            ]);

            $this->record($lockedRequest, $actor, ActivityAction::Assigned, $previousHandler, $handler->id, $note);

            if ($previousStatus !== RequestStatus::Assigned) {
                $this->record(
                    $lockedRequest,
                    $actor,
                    ActivityAction::StatusChanged,
                    $previousStatus->value,
                    RequestStatus::Assigned->value,
                    $note,
                );
            }
        });
    }

    public function transition(
        User $actor,
        ServiceRequest $serviceRequest,
        RequestStatus $toStatus,
        ?string $note = null,
    ): void {
        DB::transaction(function () use ($actor, $serviceRequest, $toStatus, $note): void {
            $lockedRequest = $this->lockRequest($serviceRequest);
            $actor = $this->freshActor($actor);
            Gate::forUser($actor)->authorize('transition', [$lockedRequest, $toStatus]);

            if (! \in_array($toStatus, [RequestStatus::InProgress, RequestStatus::OnHold, RequestStatus::Resolved], true)
                || ! \in_array($toStatus, $lockedRequest->status->allowedNext(), true)) {
                $this->invalid('status', 'This status transition is not allowed.');
            }

            $reopening = $toStatus === RequestStatus::InProgress
                && $lockedRequest->status === RequestStatus::Resolved;
            if ($toStatus === RequestStatus::Resolved || $reopening) {
                $this->requireActionableNote($note, 'note');
            }

            $previousStatus = $lockedRequest->status;
            $changes = ['status' => $toStatus];

            if ($toStatus === RequestStatus::Resolved) {
                $changes['resolved_at'] = now();
                $changes['closed_at'] = null;
                $changes['resolution_note'] = $note;
                $changes['rejection_reason'] = null;
            } elseif ($reopening) {
                $changes['resolved_at'] = null;
                $changes['closed_at'] = null;
                $changes['resolution_note'] = null;
                $changes['rejection_reason'] = null;
            }

            $lockedRequest->update($changes);
            $this->record(
                $lockedRequest,
                $actor,
                $reopening ? ActivityAction::Reopened : ActivityAction::StatusChanged,
                $previousStatus->value,
                $toStatus->value,
                $note,
            );
        });
    }

    public function reject(User $actor, ServiceRequest $serviceRequest, string $reason): void
    {
        DB::transaction(function () use ($actor, $serviceRequest, $reason): void {
            $lockedRequest = $this->lockRequest($serviceRequest);
            $actor = $this->freshActor($actor);
            Gate::forUser($actor)->authorize('reject', $lockedRequest);
            $this->requireActionableNote($reason, 'reason');

            if (! \in_array(RequestStatus::Rejected, $lockedRequest->status->allowedNext(), true)) {
                $this->invalid('status', 'This request can no longer be rejected.');
            }

            $previousStatus = $lockedRequest->status;
            $lockedRequest->update([
                'status' => RequestStatus::Rejected,
                'rejection_reason' => $reason,
                'resolution_note' => null,
                'resolved_at' => null,
                'closed_at' => null,
            ]);

            $this->record(
                $lockedRequest,
                $actor,
                ActivityAction::StatusChanged,
                $previousStatus->value,
                RequestStatus::Rejected->value,
                $reason,
            );
        });
    }

    public function close(User $actor, ServiceRequest $serviceRequest): void
    {
        DB::transaction(function () use ($actor, $serviceRequest): void {
            $lockedRequest = $this->lockRequest($serviceRequest);
            $actor = $this->freshActor($actor);
            Gate::forUser($actor)->authorize('close', $lockedRequest);

            if (! \in_array(RequestStatus::Closed, $lockedRequest->status->allowedNext(), true)) {
                $this->invalid('status', 'Only resolved requests can be closed.');
            }

            $previousStatus = $lockedRequest->status;
            $lockedRequest->update([
                'status' => RequestStatus::Closed,
                'closed_at' => now(),
            ]);

            $this->record(
                $lockedRequest,
                $actor,
                ActivityAction::StatusChanged,
                $previousStatus->value,
                RequestStatus::Closed->value,
            );
        });
    }

    public function reopen(User $actor, ServiceRequest $serviceRequest, string $note): void
    {
        DB::transaction(function () use ($actor, $serviceRequest, $note): void {
            $lockedRequest = $this->lockRequest($serviceRequest);
            $actor = $this->freshActor($actor);
            Gate::forUser($actor)->authorize('reopen', $lockedRequest);
            $this->requireActionableNote($note, 'note');

            if (! \in_array(RequestStatus::InProgress, $lockedRequest->status->allowedNext(), true)) {
                $this->invalid('status', 'Only resolved requests can be reopened.');
            }

            $previousStatus = $lockedRequest->status;
            $lockedRequest->update([
                'status' => RequestStatus::InProgress,
                'resolved_at' => null,
                'closed_at' => null,
                'resolution_note' => null,
                'rejection_reason' => null,
            ]);

            $this->record(
                $lockedRequest,
                $actor,
                ActivityAction::Reopened,
                $previousStatus->value,
                RequestStatus::InProgress->value,
                $note,
            );
        });
    }

    public function provideFeedback(
        User $actor,
        ServiceRequest $serviceRequest,
        int $rating,
        ?string $comment = null,
    ): RequestFeedback {
        return DB::transaction(function () use ($actor, $serviceRequest, $rating, $comment): RequestFeedback {
            $lockedRequest = $this->lockRequest($serviceRequest);
            $actor = $this->freshActor($actor);
            Gate::forUser($actor)->authorize('feedback', $lockedRequest);

            if ($lockedRequest->status !== RequestStatus::Closed) {
                $this->invalid('status', 'Feedback can only be submitted for a closed request.');
            }

            if ($lockedRequest->feedback()->exists()) {
                $this->invalid('rating', 'Feedback has already been submitted for this request.');
            }

            if ($rating < 1 || $rating > 5) {
                $this->invalid('rating', 'The rating must be between 1 and 5.');
            }

            $feedback = $lockedRequest->feedback()->create([
                'user_id' => $actor->id,
                'rating' => $rating,
                'comment' => $comment,
            ]);

            $this->record(
                $lockedRequest,
                $actor,
                ActivityAction::FeedbackGiven,
                null,
                (string) $rating,
                $comment,
            );

            return $feedback;
        });
    }

    private function lockRequest(ServiceRequest $serviceRequest): ServiceRequest
    {
        return ServiceRequest::query()->lockForUpdate()->findOrFail($serviceRequest->id);
    }

    private function freshActor(User $actor): User
    {
        return User::query()->findOrFail($actor->id);
    }

    private function record(
        ServiceRequest $serviceRequest,
        User $actor,
        ActivityAction $action,
        int|string|null $fromValue = null,
        int|string|null $toValue = null,
        ?string $note = null,
    ): RequestActivity {
        return $serviceRequest->activities()->create([
            'user_id' => $actor->id,
            'action' => $action,
            'from_value' => $fromValue === null ? null : (string) $fromValue,
            'to_value' => $toValue === null ? null : (string) $toValue,
            'note' => $note,
            'is_internal' => false,
        ]);
    }

    private function requireActionableNote(?string $note, string $field): void
    {
        if ($note === null || mb_strlen(trim($note)) < 10) {
            $this->invalid($field, 'Please provide an actionable note of at least 10 characters.');
        }
    }

    private function invalid(string $field, string $message): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
