<?php

namespace App\Enums;

enum ActivityAction: string
{
    case Created = 'created';
    case Assigned = 'assigned';
    case StatusChanged = 'status_changed';
    case PriorityChanged = 'priority_changed';
    case Commented = 'commented';
    case Escalated = 'escalated';
    case Reopened = 'reopened';
    case AutoClosed = 'auto_closed';
    case FeedbackGiven = 'feedback_given';
}
