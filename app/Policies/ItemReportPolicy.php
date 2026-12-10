<?php

namespace App\Policies;

use App\Enums\ItemReportStatus;
use App\Enums\ItemReportType;
use App\Enums\Role;
use App\Models\ItemReport;
use App\Models\User;

class ItemReportPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->is_active;
    }

    public function view(User $user, ItemReport $itemReport): bool
    {
        return $user->is_active && $itemReport->exists;
    }

    public function create(User $user): bool
    {
        return $user->is_active;
    }

    public function update(User $user, ItemReport $itemReport): bool
    {
        return $user->is_active
            && $itemReport->reporter_id === $user->getKey()
            && $itemReport->status === ItemReportStatus::Open;
    }

    public function close(User $user, ItemReport $itemReport): bool
    {
        if (
            ! $user->is_active
            || $itemReport->status !== ItemReportStatus::Open
            || $itemReport->type !== ItemReportType::Lost
        ) {
            return false;
        }

        return $user->role === Role::Admin
            || $itemReport->reporter_id === $user->getKey();
    }
}
