<?php

use App\Enums\ActivityAction;
use App\Enums\RequestStatus;
use App\Enums\Role;
use App\Models\Department;
use App\Models\RequestActivity;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Notifications\ServiceRequestActivityNotification;
use App\Observers\RequestActivityObserver;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Notification;

it('never sends notifications for internal request activities', function () {
    Notification::fake();

    $request = ServiceRequest::factory()->create();
    $activity = RequestActivity::factory()->create([
        'request_id' => $request->id,
        'action' => ActivityAction::Commented,
        'is_internal' => true,
        'to_value' => 'internal',
        'note' => 'Confidential staff-only note.',
    ]);

    app(RequestActivityObserver::class)->created($activity);

    Notification::assertNothingSent();
});

it('sends one notification for assignment rather than duplicating the assigned status event', function () {
    Notification::fake();

    $department = Department::factory()->create();
    $requester = User::factory()->create();
    $handler = User::factory()->create([
        'role' => Role::Handler,
        'department_id' => $department->id,
    ]);
    $supervisor = User::factory()->create([
        'role' => Role::Supervisor,
        'requester_type' => null,
        'university_id' => null,
        'department_id' => $department->id,
    ]);
    $serviceRequest = ServiceRequest::factory()->create([
        'requester_id' => $requester->id,
        'department_id' => $department->id,
        'assigned_to' => $handler->id,
        'status' => RequestStatus::Assigned,
    ]);
    $assignment = RequestActivity::factory()->create([
        'request_id' => $serviceRequest->id,
        'user_id' => $supervisor->id,
        'action' => ActivityAction::Assigned,
    ]);
    $statusChange = RequestActivity::factory()->create([
        'request_id' => $serviceRequest->id,
        'user_id' => $supervisor->id,
        'action' => ActivityAction::StatusChanged,
        'from_value' => RequestStatus::Pending->value,
        'to_value' => RequestStatus::Assigned->value,
    ]);

    $observer = app(RequestActivityObserver::class);
    $observer->created($assignment);
    $observer->created($statusChange);

    Notification::assertSentToTimes($requester, ServiceRequestActivityNotification::class, 2);
    Notification::assertSentToTimes($handler, ServiceRequestActivityNotification::class, 2);
});

it('notifies only request participants and the request department supervisors with safe content', function () {
    Notification::fake();

    $department = Department::factory()->create();
    $otherDepartment = Department::factory()->create();
    $requester = User::factory()->create();
    $handler = User::factory()->create([
        'role' => Role::Handler,
        'department_id' => $department->id,
    ]);
    $supervisor = User::factory()->create([
        'role' => Role::Supervisor,
        'requester_type' => null,
        'university_id' => null,
        'department_id' => $department->id,
    ]);
    $unrelatedSupervisor = User::factory()->create([
        'role' => Role::Supervisor,
        'requester_type' => null,
        'university_id' => null,
        'department_id' => $otherDepartment->id,
    ]);
    $request = ServiceRequest::factory()->create([
        'requester_id' => $requester->id,
        'department_id' => $department->id,
        'assigned_to' => $handler->id,
        'title' => 'Broken classroom projector',
        'description' => 'Private request description.',
    ]);
    $activity = RequestActivity::factory()->create([
        'request_id' => $request->id,
        'user_id' => $requester->id,
        'action' => ActivityAction::Created,
        'to_value' => RequestStatus::Pending->value,
        'note' => 'Private activity note.',
    ]);

    app(RequestActivityObserver::class)->created($activity);

    Notification::assertSentTo([$requester, $handler, $supervisor], ServiceRequestActivityNotification::class);
    Notification::assertNotSentTo($unrelatedSupervisor, ServiceRequestActivityNotification::class);

    $notification = Notification::sent($requester, ServiceRequestActivityNotification::class)->first();
    $databasePayload = json_encode($notification->toDatabase($requester));
    $mailContent = implode("\n", $notification->toMail($requester)->introLines);

    expect($notification->via($requester))->toBe(['database', 'mail'])
        ->and($notification->afterCommit)->toBeTrue()
        ->and($databasePayload)->not->toContain('Private request description')
        ->and($databasePayload)->not->toContain('Private activity note')
        ->and($databasePayload)->not->toContain('url')
        ->and($mailContent)->not->toContain('Private request description')
        ->and($mailContent)->not->toContain('Private activity note')
        ->and($mailContent)->not->toContain('requests/');

    $comment = RequestActivity::factory()->create([
        'request_id' => $request->id,
        'user_id' => $handler->id,
        'action' => ActivityAction::Commented,
        'to_value' => 'public',
        'note' => 'This note is not the public comment body.',
    ]);
    app(RequestActivityObserver::class)->created($comment);

    Notification::assertSentToTimes($requester, ServiceRequestActivityNotification::class, 4);
    Notification::assertSentToTimes($handler, ServiceRequestActivityNotification::class, 2);
    expect(Notification::sent($supervisor, ServiceRequestActivityNotification::class))->toHaveCount(2);
});

it('escalates overdue active requests at the configured threshold only once', function () {
    $now = Carbon::parse('2026-12-10 12:00:00');
    $this->travelTo($now);
    config(['cisrs.sla.escalation_after_hours' => [24, 72]]);

    $dueNow = ServiceRequest::factory()->create([
        'status' => RequestStatus::InProgress,
        'due_at' => $now->copy()->subHours(23),
    ]);
    $overdue = ServiceRequest::factory()->create([
        'status' => RequestStatus::Pending,
        'due_at' => $now->copy()->subHours(24),
    ]);
    $terminal = ServiceRequest::factory()->create([
        'status' => RequestStatus::Closed,
        'due_at' => $now->copy()->subDays(10),
    ]);

    $this->artisan('cisrs:escalate-overdue')->assertSuccessful();

    expect($dueNow->refresh()->escalation_level)->toBe(0)
        ->and($overdue->refresh()->escalation_level)->toBe(1)
        ->and($terminal->refresh()->escalation_level)->toBe(0)
        ->and(RequestActivity::query()->where('request_id', $overdue->id)->where('action', ActivityAction::Escalated)->count())->toBe(1);

    $this->artisan('cisrs:escalate-overdue')->assertSuccessful();

    expect($overdue->refresh()->escalation_level)->toBe(1)
        ->and(RequestActivity::query()->where('request_id', $overdue->id)->where('action', ActivityAction::Escalated)->count())->toBe(1);
});

it('auto-closes resolved requests after 72 hours once and leaves terminal requests unchanged', function () {
    $now = Carbon::parse('2026-12-10 12:00:00');
    $this->travelTo($now);
    config(['cisrs.sla.resolved_auto_close_hours' => 72]);

    $notYetReady = ServiceRequest::factory()->create([
        'status' => RequestStatus::Resolved,
        'resolved_at' => $now->copy()->subHours(71)->subMinutes(59),
    ]);
    $ready = ServiceRequest::factory()->create([
        'status' => RequestStatus::Resolved,
        'resolved_at' => $now->copy()->subHours(72),
    ]);
    $terminal = ServiceRequest::factory()->create([
        'status' => RequestStatus::Cancelled,
        'resolved_at' => $now->copy()->subDays(10),
    ]);

    $this->artisan('cisrs:auto-close-resolved')->assertSuccessful();

    expect($notYetReady->refresh()->status)->toBe(RequestStatus::Resolved)
        ->and($ready->refresh()->status)->toBe(RequestStatus::Closed)
        ->and($ready->closed_at)->toEqual($now)
        ->and($terminal->refresh()->status)->toBe(RequestStatus::Cancelled)
        ->and(RequestActivity::query()->where('request_id', $ready->id)->where('action', ActivityAction::AutoClosed)->count())->toBe(1);

    $this->artisan('cisrs:auto-close-resolved')->assertSuccessful();

    expect($ready->refresh()->status)->toBe(RequestStatus::Closed)
        ->and(RequestActivity::query()->where('request_id', $ready->id)->where('action', ActivityAction::AutoClosed)->count())->toBe(1);
});
