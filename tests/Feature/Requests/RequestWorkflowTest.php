<?php

use App\Enums\ActivityAction;
use App\Enums\RequestStatus;
use App\Enums\Role;
use App\Models\Category;
use App\Models\Department;
use App\Models\RequestActivity;
use App\Models\RequestFeedback;
use App\Models\ServiceRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;

function workflowRequest(
    User $requester,
    Department $department,
    RequestStatus $status = RequestStatus::Pending,
    ?User $handler = null,
    array $overrides = [],
): ServiceRequest {
    $category = Category::factory()->create(['department_id' => $department->id]);

    return ServiceRequest::factory()->create([
        'requester_id' => $requester->id,
        'department_id' => $department->id,
        'category_id' => $category->id,
        'assigned_to' => $handler?->id,
        'status' => $status,
        ...$overrides,
    ]);
}

function workflowStaff(Role $role, Department $department): User
{
    return User::factory()->create([
        'role' => $role,
        'requester_type' => null,
        'university_id' => null,
        'department_id' => $department->id,
    ]);
}

it('scopes assignment to request departments and records assignment with status changes', function () {
    $department = Department::factory()->create();
    $otherDepartment = Department::factory()->create();
    $supervisor = workflowStaff(Role::Supervisor, $department);
    $handler = workflowStaff(Role::Handler, $department);
    $foreignHandler = workflowStaff(Role::Handler, $otherDepartment);
    $inactiveHandler = workflowStaff(Role::Handler, $department);
    $inactiveHandler->update(['is_active' => false]);
    $serviceRequest = workflowRequest(User::factory()->create(), $department);

    $this->actingAs($supervisor)
        ->put(route('requests.assignment.update', $serviceRequest), ['assigned_to' => $foreignHandler->id])
        ->assertSessionHasErrors('assigned_to');
    $this->put(route('requests.assignment.update', $serviceRequest), ['assigned_to' => $inactiveHandler->id])
        ->assertSessionHasErrors('assigned_to');

    expect($serviceRequest->refresh()->status)->toBe(RequestStatus::Pending)
        ->and(RequestActivity::query()->count())->toBe(0);

    $this->put(route('requests.assignment.update', $serviceRequest), [
        'assigned_to' => $handler->id,
        'note' => 'Assigned to the department handler.',
    ])->assertRedirect(route('requests.show', $serviceRequest));

    expect($serviceRequest->refresh()->status)->toBe(RequestStatus::Assigned)
        ->and($serviceRequest->assigned_to)->toBe($handler->id)
        ->and(RequestActivity::query()->where('action', ActivityAction::Assigned)->firstOrFail()->to_value)->toBe((string) $handler->id)
        ->and(RequestActivity::query()->where('action', ActivityAction::StatusChanged)->firstOrFail()->from_value)->toBe(RequestStatus::Pending->value)
        ->and(RequestActivity::query()->where('action', ActivityAction::StatusChanged)->firstOrFail()->to_value)->toBe(RequestStatus::Assigned->value);

    $replacementHandler = workflowStaff(Role::Handler, $department);
    $this->put(route('requests.assignment.update', $serviceRequest), ['assigned_to' => $replacementHandler->id])
        ->assertRedirect();

    expect($serviceRequest->refresh()->assigned_to)->toBe($replacementHandler->id)
        ->and(RequestActivity::query()->where('action', ActivityAction::Assigned)->count())->toBe(2)
        ->and(RequestActivity::query()->where('action', ActivityAction::StatusChanged)->count())->toBe(1);
});

it('denies assignment and work transitions to actors outside their authority', function () {
    $department = Department::factory()->create();
    $otherDepartment = Department::factory()->create();
    $requester = User::factory()->create();
    $handler = workflowStaff(Role::Handler, $department);
    $otherHandler = workflowStaff(Role::Handler, $department);
    $supervisor = workflowStaff(Role::Supervisor, $otherDepartment);
    $serviceRequest = workflowRequest($requester, $department, RequestStatus::Assigned, $handler);

    $this->actingAs($requester)
        ->put(route('requests.assignment.update', $serviceRequest), ['assigned_to' => $handler->id])
        ->assertForbidden();

    $this->actingAs($otherHandler)
        ->patch(route('requests.status.update', $serviceRequest), ['status' => RequestStatus::InProgress->value])
        ->assertForbidden();

    $this->actingAs($supervisor)
        ->post(route('requests.reject', $serviceRequest), ['reason' => 'This request is not in my department.'])
        ->assertForbidden();

    expect($serviceRequest->refresh()->status)->toBe(RequestStatus::Assigned)
        ->and(RequestActivity::query()->count())->toBe(0);
});

it('exposes scoped workflow capabilities and current assignment choices on request detail', function () {
    $department = Department::factory()->create();
    $otherDepartment = Department::factory()->create();
    $supervisor = workflowStaff(Role::Supervisor, $department);
    $handler = workflowStaff(Role::Handler, $department);
    workflowStaff(Role::Handler, $otherDepartment);
    $serviceRequest = workflowRequest(User::factory()->create(), $department);

    $this->actingAs($supervisor)
        ->get(route('requests.show', $serviceRequest))
        ->assertOk()
        ->assertInertia(fn ($page) => $page
            ->where('request.status', RequestStatus::Pending->value)
            ->where('request.assigned_to', null)
            ->where('request.can_assign', true)
            ->where('request.can_reject', true)
            ->where('request.can_transition', false)
            ->has('request.assignment_candidates', 1)
            ->where('request.assignment_candidates.0.id', $handler->id));
});

it('validates work transitions and records resolution notes and timestamps', function () {
    $department = Department::factory()->create();
    $handler = workflowStaff(Role::Handler, $department);
    $serviceRequest = workflowRequest(
        User::factory()->create(),
        $department,
        RequestStatus::Assigned,
        $handler,
    );

    $this->actingAs($handler)
        ->patch(route('requests.status.update', $serviceRequest), ['status' => RequestStatus::InProgress->value])
        ->assertRedirect();

    $this->patch(route('requests.status.update', $serviceRequest), ['status' => RequestStatus::Resolved->value])
        ->assertSessionHasErrors('note');

    $this->patch(route('requests.status.update', $serviceRequest), [
        'status' => RequestStatus::Closed->value,
    ])->assertSessionHasErrors('status');

    expect($serviceRequest->refresh()->status)->toBe(RequestStatus::InProgress)
        ->and(RequestActivity::query()->where('action', ActivityAction::StatusChanged)->count())->toBe(1);

    $this->patch(route('requests.status.update', $serviceRequest), [
        'status' => RequestStatus::Resolved->value,
        'note' => 'Replaced the faulty ceiling fan.',
    ])->assertRedirect();

    $activity = RequestActivity::query()->where('to_value', RequestStatus::Resolved->value)->firstOrFail();
    expect($serviceRequest->refresh()->status)->toBe(RequestStatus::Resolved)
        ->and($serviceRequest->resolved_at)->not->toBeNull()
        ->and($serviceRequest->closed_at)->toBeNull()
        ->and($serviceRequest->resolution_note)->toBe('Replaced the faulty ceiling fan.')
        ->and($activity->note)->toBe('Replaced the faulty ceiling fan.');
});

it('allows requester close and reopen only when transitions are allowed and maintains timestamps', function () {
    $department = Department::factory()->create();
    $requester = User::factory()->create();
    $handler = workflowStaff(Role::Handler, $department);
    $serviceRequest = workflowRequest($requester, $department, RequestStatus::Resolved, $handler, [
        'resolved_at' => now()->subHour(),
        'resolution_note' => 'Initial repair completed.',
    ]);

    $this->actingAs($requester)->post(route('requests.close', $serviceRequest))->assertRedirect();
    expect($serviceRequest->refresh()->status)->toBe(RequestStatus::Closed)
        ->and($serviceRequest->resolved_at)->not->toBeNull()
        ->and($serviceRequest->closed_at)->not->toBeNull();

    $this->post(route('requests.reopen', $serviceRequest), [
        'note' => 'The repair has failed again.',
    ])->assertSessionHasErrors('status');

    $reopenable = workflowRequest($requester, $department, RequestStatus::Resolved, $handler, [
        'resolved_at' => now()->subHour(),
        'resolution_note' => 'Initial repair completed.',
    ]);
    $this->post(route('requests.reopen', $reopenable))
        ->assertSessionHasErrors('note');
    $this->post(route('requests.reopen', $reopenable), [
        'note' => 'The repair has failed again.',
    ])->assertRedirect();

    expect($reopenable->refresh()->status)->toBe(RequestStatus::InProgress)
        ->and($reopenable->resolved_at)->toBeNull()
        ->and($reopenable->closed_at)->toBeNull()
        ->and($reopenable->resolution_note)->toBeNull()
        ->and($reopenable->activities()->firstOrFail()->action)->toBe(ActivityAction::Reopened);
});

it('rejects requests only within supervisor scope and records the reason', function () {
    $department = Department::factory()->create();
    $otherDepartment = Department::factory()->create();
    $supervisor = workflowStaff(Role::Supervisor, $department);
    $serviceRequest = workflowRequest(User::factory()->create(), $department);
    $assigned = workflowRequest(User::factory()->create(), $department, RequestStatus::Assigned);

    $this->actingAs($supervisor)->post(route('requests.reject', $serviceRequest), [
        'reason' => 'The reported service is unavailable.',
    ])->assertRedirect();

    $activity = $serviceRequest->activities()->firstOrFail();
    expect($serviceRequest->refresh()->status)->toBe(RequestStatus::Rejected)
        ->and($serviceRequest->rejection_reason)->toBe('The reported service is unavailable.')
        ->and($activity->note)->toBe('The reported service is unavailable.');

    $foreignSupervisor = workflowStaff(Role::Supervisor, $otherDepartment);
    $this->actingAs($foreignSupervisor)->post(route('requests.reject', $assigned), [
        'reason' => 'This should not be allowed.',
    ])->assertForbidden();

    expect($assigned->refresh()->status)->toBe(RequestStatus::Assigned);
});

it('rolls back request changes when activity logging fails', function () {
    $department = Department::factory()->create();
    $handler = workflowStaff(Role::Handler, $department);
    $serviceRequest = workflowRequest(User::factory()->create(), $department, RequestStatus::Assigned, $handler);

    RequestActivity::creating(function (RequestActivity $activity): void {
        throw new RuntimeException('Activity storage failed.');
    });

    try {
        $this->withoutExceptionHandling();
        expect(fn () => $this->actingAs($handler)->patch(route('requests.status.update', $serviceRequest), [
            'status' => RequestStatus::InProgress->value,
        ]))->toThrow(RuntimeException::class);
    } finally {
        RequestActivity::flushEventListeners();
    }

    expect($serviceRequest->refresh()->status)->toBe(RequestStatus::Assigned)
        ->and(RequestActivity::query()->count())->toBe(0);
});

it('accepts one 1-to-5 requester rating for a closed request and logs feedback', function () {
    $department = Department::factory()->create();
    $requester = User::factory()->create();
    $serviceRequest = workflowRequest($requester, $department, RequestStatus::Closed, null, [
        'resolved_at' => now()->subDays(2),
        'closed_at' => now()->subDay(),
    ]);
    $otherRequester = User::factory()->create();
    $openRequest = workflowRequest($requester, $department, RequestStatus::InProgress);

    $this->actingAs($otherRequester)->post(route('requests.feedback.store', $serviceRequest), [
        'rating' => 5,
    ])->assertForbidden();

    $this->actingAs($requester)->post(route('requests.feedback.store', $serviceRequest), [
        'rating' => 6,
    ])->assertSessionHasErrors('rating');
    $this->post(route('requests.feedback.store', $openRequest), ['rating' => 5])
        ->assertSessionHasErrors('status');

    $this->post(route('requests.feedback.store', $serviceRequest), [
        'rating' => 5,
        'comment' => 'The repair was completed quickly.',
    ])->assertRedirect();

    $feedback = RequestFeedback::query()->firstOrFail();
    $activity = $serviceRequest->activities()->firstOrFail();
    expect($feedback->request_id)->toBe($serviceRequest->id)
        ->and($feedback->user_id)->toBe($requester->id)
        ->and($feedback->rating)->toBe(5)
        ->and($activity->action)->toBe(ActivityAction::FeedbackGiven)
        ->and($activity->to_value)->toBe('5')
        ->and($activity->note)->toBe('The repair was completed quickly.');

    $this->post(route('requests.feedback.store', $serviceRequest), ['rating' => 4])
        ->assertSessionHasErrors('rating');

    expect(RequestFeedback::query()->count())->toBe(1)
        ->and($serviceRequest->activities()->count())->toBe(1);
});

it('stores in-app notifications immediately even when mail is queued without a worker', function () {
    config(['queue.default' => 'database']);
    $department = Department::factory()->create();
    $supervisor = workflowStaff(Role::Supervisor, $department);
    $handler = workflowStaff(Role::Handler, $department);
    $serviceRequest = workflowRequest(User::factory()->create(), $department);

    $this->actingAs($supervisor)
        ->put(route('requests.assignment.update', $serviceRequest), ['assigned_to' => $handler->id])
        ->assertRedirect(route('requests.show', $serviceRequest));

    expect($handler->fresh()->notifications()->count())->toBeGreaterThan(0)
        ->and(DB::table('jobs')->count())->toBeGreaterThan(0);
});

it('returns a status error when assigning a request that is no longer assignable', function () {
    $department = Department::factory()->create();
    $supervisor = workflowStaff(Role::Supervisor, $department);
    $handler = workflowStaff(Role::Handler, $department);
    $serviceRequest = workflowRequest(User::factory()->create(), $department, RequestStatus::Resolved, $handler);

    $this->actingAs($supervisor)
        ->put(route('requests.assignment.update', $serviceRequest), ['assigned_to' => workflowStaff(Role::Handler, $department)->id])
        ->assertSessionHasErrors('status');
});
