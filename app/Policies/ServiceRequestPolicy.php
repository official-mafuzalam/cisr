<?php

namespace App\Policies;

use App\Enums\RequestStatus;
use App\Enums\Role;
use App\Models\ServiceRequest;
use App\Models\User;

class ServiceRequestPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, ServiceRequest $serviceRequest): bool
    {
        return ServiceRequest::visibleTo($user)->whereKey($serviceRequest->getKey())->exists();
    }

    public function create(User $user): bool
    {
        return $user->is_active;
    }

    public function update(User $user, ServiceRequest $serviceRequest): bool
    {
        return $user->role === Role::Requester
            && $serviceRequest->requester_id === $user->id
            && $serviceRequest->status === RequestStatus::Pending;
    }

    public function cancel(User $user, ServiceRequest $serviceRequest): bool
    {
        return $user->is_active
            && \in_array(RequestStatus::Cancelled, $serviceRequest->status->allowedNext(), true)
            && ($user->role === Role::Admin
                || ($user->role === Role::Requester && $serviceRequest->requester_id === $user->id));
    }

    public function assign(User $user, ServiceRequest $serviceRequest): bool
    {
        if (! $user->is_active) {
            return false;
        }

        return match ($user->role) {
            Role::Supervisor => $user->department_id === $serviceRequest->department_id,
            Role::Admin => true,
            default => false,
        };
    }

    public function transition(User $user, ServiceRequest $serviceRequest, ?RequestStatus $toStatus = null): bool
    {
        if (! $user->is_active || $user->role !== Role::Handler || $serviceRequest->assigned_to !== $user->id) {
            return false;
        }

        $workStatuses = [RequestStatus::InProgress, RequestStatus::OnHold, RequestStatus::Resolved];

        $allowedNext = $serviceRequest->status->allowedNext();

        if ($toStatus === null) {
            foreach ($workStatuses as $status) {
                if (\in_array($status, $allowedNext, true)) {
                    return true;
                }
            }

            return false;
        }

        return \in_array($toStatus, $workStatuses, true)
            && \in_array($toStatus, $allowedNext, true);
    }

    public function reject(User $user, ServiceRequest $serviceRequest): bool
    {
        if (! $user->is_active) {
            return false;
        }

        return match ($user->role) {
            Role::Supervisor => $user->department_id === $serviceRequest->department_id,
            Role::Admin => true,
            default => false,
        };
    }

    public function close(User $user, ServiceRequest $serviceRequest): bool
    {
        return $user->is_active
            && $user->role === Role::Requester
            && $serviceRequest->requester_id === $user->id;
    }

    public function reopen(User $user, ServiceRequest $serviceRequest): bool
    {
        return $user->is_active
            && $user->role === Role::Requester
            && $serviceRequest->requester_id === $user->id;
    }

    public function feedback(User $user, ServiceRequest $serviceRequest): bool
    {
        return $user->is_active
            && $user->role === Role::Requester
            && $serviceRequest->requester_id === $user->id;
    }

    public function comment(User $user, ServiceRequest $serviceRequest, bool $isInternal = false): bool
    {
        if (! $user->is_active || ($isInternal && $user->role === Role::Requester)) {
            return false;
        }

        return match ($user->role) {
            Role::Requester => ! $isInternal && $serviceRequest->requester_id === $user->id,
            Role::Handler => $serviceRequest->assigned_to === $user->id,
            Role::Supervisor => $serviceRequest->department_id === $user->department_id,
            Role::Admin => true,
        };
    }

    public function viewInternalNotes(User $user, ServiceRequest $serviceRequest): bool
    {
        if (! $user->is_active) {
            return false;
        }

        return match ($user->role) {
            Role::Handler => $serviceRequest->assigned_to === $user->id,
            Role::Supervisor => $serviceRequest->department_id === $user->department_id,
            Role::Admin => true,
            Role::Requester => false,
        };
    }

    public function delete(User $user, ServiceRequest $serviceRequest): bool
    {
        return false;
    }
}
