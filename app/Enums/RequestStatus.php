<?php

namespace App\Enums;

enum RequestStatus: string
{
    case Pending = 'pending';
    case Assigned = 'assigned';
    case InProgress = 'in_progress';
    case OnHold = 'on_hold';
    case Resolved = 'resolved';
    case Closed = 'closed';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';

    /**
     * @return list<self>
     */
    public function allowedNext(): array
    {
        return match ($this) {
            self::Pending => [self::Assigned, self::Rejected, self::Cancelled],
            self::Assigned => [self::InProgress, self::OnHold, self::Rejected, self::Cancelled],
            self::InProgress => [self::OnHold, self::Resolved],
            self::OnHold => [self::InProgress],
            self::Resolved => [self::Closed, self::InProgress],
            default => [],
        };
    }
}
