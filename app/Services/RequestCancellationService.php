<?php

namespace App\Services;

use App\Enums\ActivityAction;
use App\Enums\RequestStatus;
use App\Models\RequestActivity;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RequestCancellationService
{
    public function cancel(User $actor, ServiceRequest $serviceRequest): void
    {
        DB::transaction(function () use ($actor, $serviceRequest): void {
            $lockedRequest = ServiceRequest::query()->lockForUpdate()->findOrFail($serviceRequest->id);

            if (! \in_array(RequestStatus::Cancelled, $lockedRequest->status->allowedNext(), true)) {
                throw ValidationException::withMessages([
                    'status' => 'Only pending or assigned requests can be cancelled.',
                ]);
            }

            $previousStatus = $lockedRequest->status->value;
            $lockedRequest->update(['status' => RequestStatus::Cancelled]);

            RequestActivity::create([
                'request_id' => $lockedRequest->id,
                'user_id' => $actor->id,
                'action' => ActivityAction::StatusChanged,
                'from_value' => $previousStatus,
                'to_value' => RequestStatus::Cancelled->value,
                'note' => 'Request cancelled.',
            ]);
        });
    }
}
