<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRequestCommentRequest;
use App\Models\ServiceRequest;
use App\Services\RequestCommentService;
use Illuminate\Http\RedirectResponse;

class RequestCommentController extends Controller
{
    public function store(
        StoreRequestCommentRequest $request,
        ServiceRequest $serviceRequest,
        RequestCommentService $comments,
    ): RedirectResponse {
        $data = $request->validated();
        $isInternal = $request->boolean('is_internal');
        $this->authorize('comment', [$serviceRequest, $isInternal]);

        $comments->create($serviceRequest, $request->user(), $data['body'], $isInternal);

        return back()->with('status', 'Comment added.');
    }
}
