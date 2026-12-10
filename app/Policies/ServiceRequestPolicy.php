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

    public function delete(User $user, ServiceRequest $serviceRequest): bool
    {
        return false;
    }
}
