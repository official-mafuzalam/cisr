<?php

namespace App\Services;

use App\Enums\ActivityAction;
use App\Models\RequestActivity;
use App\Models\RequestComment;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class RequestCommentService
{
    public function create(ServiceRequest $serviceRequest, User $author, string $body, bool $isInternal): RequestComment
    {
        return DB::transaction(function () use ($serviceRequest, $author, $body, $isInternal): RequestComment {
            $comment = $serviceRequest->comments()->create([
                'user_id' => $author->id,
                'body' => $body,
                'is_internal' => $isInternal,
            ]);

            RequestActivity::create([
                'request_id' => $serviceRequest->id,
                'user_id' => $author->id,
                'action' => ActivityAction::Commented,
                'to_value' => $isInternal ? 'internal' : 'public',
                'is_internal' => $isInternal,
            ]);

            return $comment->load('user:id,name');
        });
    }
}
