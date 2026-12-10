<?php

use App\Enums\ActivityAction;
use App\Enums\RequestStatus;
use App\Enums\Role;
use App\Models\Department;
use App\Models\RequestActivity;
use App\Models\RequestComment;
use App\Models\ServiceRequest;
use App\Models\User;

it('allows owners to cancel pending and assigned requests and records each status change', function () {
    $requester = User::factory()->create();
    $pending = ServiceRequest::factory()->create([
        'requester_id' => $requester->id,
        'status' => RequestStatus::Pending,
    ]);
    $assigned = ServiceRequest::factory()->create([
        'requester_id' => $requester->id,
        'status' => RequestStatus::Assigned,
    ]);

    $this->actingAs($requester)->post(route('requests.cancel', $pending))
        ->assertRedirect(route('requests.show', $pending));
    $this->post(route('requests.cancel', $assigned))
        ->assertRedirect(route('requests.show', $assigned));

    expect($pending->refresh()->status)->toBe(RequestStatus::Cancelled)
        ->and($assigned->refresh()->status)->toBe(RequestStatus::Cancelled);

    expect(RequestActivity::query()->where('action', ActivityAction::StatusChanged)->count())->toBe(2)
        ->and(RequestActivity::query()->where('request_id', $pending->id)->firstOrFail()->from_value)->toBe(RequestStatus::Pending->value)
        ->and(RequestActivity::query()->where('request_id', $assigned->id)->firstOrFail()->to_value)->toBe(RequestStatus::Cancelled->value);
});

it('denies cancellation by other requesters and for statuses that cannot be cancelled', function () {
    $owner = User::factory()->create();
    $otherRequester = User::factory()->create();
    $ownedInProgress = ServiceRequest::factory()->create([
        'requester_id' => $owner->id,
        'status' => RequestStatus::InProgress,
    ]);
    $otherPending = ServiceRequest::factory()->create([
        'requester_id' => $owner->id,
        'status' => RequestStatus::Pending,
    ]);

    $this->actingAs($otherRequester)->post(route('requests.cancel', $otherPending))->assertForbidden();
    $this->actingAs($owner)->post(route('requests.cancel', $ownedInProgress))->assertForbidden();

    expect($otherPending->refresh()->status)->toBe(RequestStatus::Pending)
        ->and($ownedInProgress->refresh()->status)->toBe(RequestStatus::InProgress)
        ->and(RequestActivity::query()->count())->toBe(0);
});

it('allows requesters to post public comments but rejects internal notes', function () {
    $requester = User::factory()->create();
    $serviceRequest = ServiceRequest::factory()->create(['requester_id' => $requester->id]);

    $this->actingAs($requester)->post(route('requests.comments.store', $serviceRequest), [
        'body' => 'The issue is still happening.',
    ])->assertRedirect();

    $this->post(route('requests.comments.store', $serviceRequest), [
        'body' => 'This internal note must be rejected.',
        'is_internal' => true,
    ])->assertForbidden();

    $comment = RequestComment::query()->firstOrFail();
    expect($comment->body)->toBe('The issue is still happening.')
        ->and($comment->is_internal)->toBeFalse()
        ->and(RequestActivity::query()->where('action', ActivityAction::Commented)->count())->toBe(1);
});

it('allows assigned staff to add internal notes and hides those notes from requesters', function () {
    $department = Department::factory()->create();
    $requester = User::factory()->create();
    $handler = User::factory()->create([
        'role' => Role::Handler,
        'requester_type' => null,
        'university_id' => null,
        'department_id' => $department->id,
    ]);
    $serviceRequest = ServiceRequest::factory()->create([
        'requester_id' => $requester->id,
        'department_id' => $department->id,
        'assigned_to' => $handler->id,
    ]);

    $this->actingAs($handler)->post(route('requests.comments.store', $serviceRequest), [
        'body' => 'Waiting for a replacement part.',
        'is_internal' => true,
    ])->assertRedirect();

    $comment = RequestComment::query()->firstOrFail();
    $activity = RequestActivity::query()->where('action', ActivityAction::Commented)->firstOrFail();
    expect($comment->is_internal)->toBeTrue()
        ->and($activity->is_internal)->toBeTrue();

    $this->get(route('requests.show', $serviceRequest))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('request.comments', 1)
            ->where('request.comments.0.is_internal', true)
            ->has('request.activities', 1));

    $this->actingAs($requester)->get(route('requests.show', $serviceRequest))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('request.comments', 0)
            ->has('request.activities', 0));

    $handlerOwner = User::factory()->create([
        'role' => Role::Handler,
        'requester_type' => null,
        'university_id' => null,
        'department_id' => $department->id,
    ]);
    $handlerOwnedRequest = ServiceRequest::factory()->create([
        'requester_id' => $handlerOwner->id,
        'department_id' => $department->id,
        'assigned_to' => $handler->id,
    ]);
    $this->actingAs($handler)->post(route('requests.comments.store', $handlerOwnedRequest), [
        'body' => 'Internal note on another staff member’s own request.',
        'is_internal' => true,
    ])->assertRedirect();

    $this->actingAs($handlerOwner)->get(route('requests.show', $handlerOwnedRequest))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->has('request.comments', 0)
            ->has('request.activities', 0));
});

it('denies comments by users outside the request visibility scope', function () {
    $owner = User::factory()->create();
    $outsider = User::factory()->create();
    $serviceRequest = ServiceRequest::factory()->create(['requester_id' => $owner->id]);

    $this->actingAs($outsider)->post(route('requests.comments.store', $serviceRequest), [
        'body' => 'I should not be able to comment.',
    ])->assertForbidden();

    expect(RequestComment::query()->count())->toBe(0);
});
