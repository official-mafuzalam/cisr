<?php

use App\Enums\ActivityAction;
use App\Enums\RequestStatus;
use App\Enums\Role;
use App\Models\Category;
use App\Models\Department;
use App\Models\RequestActivity;
use App\Models\ServiceRequest;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

function reportingRequest(Department $department, User $requester, array $attributes = []): ServiceRequest
{
    $category = Category::factory()->create(['department_id' => $department->id]);

    return ServiceRequest::factory()->create(array_merge([
        'department_id' => $department->id,
        'category_id' => $category->id,
        'requester_id' => $requester->id,
    ], $attributes));
}

test('dashboard aggregates are scoped to each role', function () {
    $department = Department::factory()->create();
    $otherDepartment = Department::factory()->create();
    $requester = User::factory()->create(['role' => Role::Requester]);
    $otherRequester = User::factory()->create(['role' => Role::Requester]);
    $handler = User::factory()->create(['role' => Role::Handler, 'department_id' => $department->id]);
    $otherHandler = User::factory()->create(['role' => Role::Handler, 'department_id' => $otherDepartment->id]);
    $supervisor = User::factory()->create(['role' => Role::Supervisor, 'department_id' => $department->id]);
    $admin = User::factory()->create(['role' => Role::Admin]);

    reportingRequest($department, $requester, ['status' => RequestStatus::Pending]);
    reportingRequest($department, $requester, ['status' => RequestStatus::Resolved]);
    reportingRequest($department, $requester, ['status' => RequestStatus::Closed]);
    reportingRequest($department, $otherRequester, [
        'status' => RequestStatus::InProgress,
        'assigned_to' => $handler->id,
        'due_at' => now()->subHour(),
    ]);
    reportingRequest($department, $otherRequester, [
        'status' => RequestStatus::Assigned,
        'assigned_to' => $otherHandler->id,
    ]);
    reportingRequest($otherDepartment, $otherRequester, ['status' => RequestStatus::Pending]);

    $this->actingAs($requester)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('dashboard.role', Role::Requester->value)
            ->where('dashboard.open', 1)
            ->where('dashboard.resolved', 1)
            ->where('dashboard.closed', 1));

    $this->actingAs($handler)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('dashboard.role', Role::Handler->value)
            ->where('dashboard.assigned', 1)
            ->where('dashboard.overdue', 1));

    $this->actingAs($supervisor)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('dashboard.role', Role::Supervisor->value)
            ->where('dashboard.queueTotal', 3)
            ->where('dashboard.overdue', 1)
            ->where('dashboard.handlerWorkload.0.name', $handler->name)
            ->where('dashboard.handlerWorkload.0.assigned', 1));

    $this->actingAs($admin)->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('dashboard.role', Role::Admin->value)
            ->where('dashboard.campusTotal', 6)
            ->where('dashboard.byDepartment', fn ($departments) => collect($departments)
                ->firstWhere('id', $department->id)['total'] === 5));
});

test('reports apply validated filters and calculate SLA and handler metrics', function () {
    $department = Department::factory()->create();
    $otherDepartment = Department::factory()->create();
    $requester = User::factory()->create(['role' => Role::Requester]);
    $handler = User::factory()->create(['role' => Role::Handler, 'department_id' => $department->id]);
    $supervisor = User::factory()->create(['role' => Role::Supervisor, 'department_id' => $department->id]);

    $compliant = reportingRequest($department, $requester, [
        'status' => RequestStatus::Resolved,
        'assigned_to' => $handler->id,
        'due_at' => now()->subDay(),
        'resolved_at' => now()->subDays(2),
        'created_at' => now()->subDays(3),
    ]);
    reportingRequest($department, $requester, [
        'status' => RequestStatus::Closed,
        'assigned_to' => $handler->id,
        'due_at' => now()->subDays(2),
        'resolved_at' => now()->subDay(),
        'created_at' => now()->subDays(2),
    ]);
    reportingRequest($department, $requester, [
        'status' => RequestStatus::InProgress,
        'assigned_to' => $handler->id,
        'due_at' => now()->subHour(),
        'created_at' => now()->subDay(),
    ]);

    foreach (range(1, 21) as $index) {
        reportingRequest($department, $requester, [
            'title' => "Matching request {$index}",
            'created_at' => now()->subHours($index),
        ]);
    }

    reportingRequest($otherDepartment, $requester, [
        'status' => RequestStatus::Resolved,
        'resolved_at' => now(),
        'created_at' => now(),
    ]);

    foreach (range(1, 21) as $index) {
        RequestActivity::factory()->create([
            'request_id' => $compliant->id,
            'user_id' => $supervisor->id,
            'action' => ActivityAction::Commented,
            'note' => "Audit note {$index}",
            'created_at' => now()->subMinutes($index),
        ]);
    }

    $this->actingAs($supervisor)
        ->get(route('admin.reports.index', [
            'from' => now()->subDays(5)->toDateString(),
            'to' => now()->toDateString(),
            'department_id' => $otherDepartment->id,
        ]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('summary.total', 0)
            ->has('requests.data', 0));

    $this->actingAs($supervisor)
        ->get(route('admin.reports.index', [
            'from' => now()->subDays(5)->toDateString(),
            'to' => now()->toDateString(),
            'department_id' => $department->id,
        ]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('summary.total', 24)
            ->where('summary.overdue', 1)
            ->where('summary.sla.eligible', 2)
            ->where('summary.sla.met', 1)
            ->where('summary.sla.compliancePercent', 50)
            ->where('handlers.0.id', $handler->id)
            ->where('handlers.0.assigned', 3)
            ->where('handlers.0.slaCompliancePercent', 50)
            ->where('requests.total', 24)
            ->where('requests.last_page', 2)
            ->where('activities.total', 21)
            ->where('activities.last_page', 2));
});

test('reports reject invalid date and pagination filters', function () {
    $department = Department::factory()->create();
    $supervisor = User::factory()->create(['role' => Role::Supervisor, 'department_id' => $department->id]);

    $this->actingAs($supervisor)
        ->get(route('admin.reports.index', ['from' => '2026-12-10', 'to' => '2026-12-01']))
        ->assertSessionHasErrors('to');

    $this->actingAs($supervisor)
        ->get(route('admin.reports.index', ['requests_page' => '1 or 1=1']))
        ->assertSessionHasErrors('requests_page');
});

test('report audit browsing does not leak other departments or requester-inaccessible notes', function () {
    $department = Department::factory()->create();
    $otherDepartment = Department::factory()->create();
    $requester = User::factory()->create(['role' => Role::Requester]);
    $supervisor = User::factory()->create(['role' => Role::Supervisor, 'department_id' => $department->id]);
    $ownRequest = reportingRequest($department, $requester);
    $otherRequest = reportingRequest($otherDepartment, $requester);

    RequestActivity::factory()->create([
        'request_id' => $ownRequest->id,
        'user_id' => $supervisor->id,
        'is_internal' => true,
        'note' => 'Department confidential note',
    ]);
    RequestActivity::factory()->create([
        'request_id' => $otherRequest->id,
        'user_id' => $supervisor->id,
        'is_internal' => true,
        'note' => 'Outside department confidential note',
    ]);

    $this->actingAs($requester)->get(route('admin.reports.index'))->assertForbidden();

    $this->actingAs($supervisor)
        ->get(route('admin.reports.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('activities.data', 1)
            ->where('activities.data.0.note', 'Department confidential note')
            ->where('activities.data.0.is_internal', true)
            ->missing('activities.data.1'));
});

test('CSV export requires reporting authorization and reuses department and date filters', function () {
    $department = Department::factory()->create();
    $otherDepartment = Department::factory()->create();
    $requester = User::factory()->create(['role' => Role::Requester]);
    $admin = User::factory()->create(['role' => Role::Admin]);
    $selected = reportingRequest($department, $requester, ['title' => 'Selected row']);
    reportingRequest($otherDepartment, $requester, ['title' => 'Excluded row']);
    reportingRequest($department, $requester, [
        'title' => 'Outside date',
        'created_at' => now()->subYears(2),
    ]);

    $query = [
        'from' => now()->subDay()->toDateString(),
        'to' => now()->addDay()->toDateString(),
        'department_id' => $department->id,
    ];

    $this->actingAs($requester)->get(route('admin.reports.export', $query))->assertForbidden();

    $response = $this->actingAs($admin)->get(route('admin.reports.export', $query));
    $response->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
    $csv = $response->streamedContent();
    expect($csv)->toContain($selected->ticket_no)->toContain('Selected row');
    expect($csv)->not->toContain('Excluded row');
    expect($csv)->not->toContain('Outside date');
});
