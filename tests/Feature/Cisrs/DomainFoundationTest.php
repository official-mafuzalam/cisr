<?php

use App\Enums\Priority;
use App\Enums\RequestStatus;
use App\Enums\Role;
use App\Models\Category;
use App\Models\Department;
use App\Models\Location;
use App\Models\ServiceRequest;
use App\Models\User;
use Database\Seeders\CisrsMasterDataSeeder;

it('creates requests with the expected domain relationships and enum casts', function () {
    $department = Department::factory()->create();
    $category = Category::factory()->create(['department_id' => $department->id]);
    $requester = User::factory()->create();
    $request = ServiceRequest::factory()->create([
        'category_id' => $category->id,
        'department_id' => $department->id,
        'requester_id' => $requester->id,
    ]);

    $request->refresh();

    expect($request->getTable())->toBe('requests')
        ->and($request->requester->is($requester))->toBeTrue()
        ->and($request->category->is($category))->toBeTrue()
        ->and($request->department->is($department))->toBeTrue()
        ->and($request->priority)->toBeInstanceOf(Priority::class)
        ->and($request->status)->toBe(RequestStatus::Pending);
});

it('scopes requests by requester, handler, supervisor, and admin role', function () {
    $department = Department::factory()->create();
    $otherDepartment = Department::factory()->create();
    $requester = User::factory()->create(['role' => Role::Requester]);
    $otherRequester = User::factory()->create(['role' => Role::Requester]);
    $handler = User::factory()->create(['role' => Role::Handler, 'department_id' => $department->id]);
    $supervisor = User::factory()->create(['role' => Role::Supervisor, 'department_id' => $department->id]);
    $admin = User::factory()->create(['role' => Role::Admin]);

    $createRequest = function (Department $department, User $owner, ?User $assigned = null): ServiceRequest {
        $category = Category::factory()->create(['department_id' => $department->id]);

        return ServiceRequest::factory()->create([
            'department_id' => $department->id,
            'category_id' => $category->id,
            'requester_id' => $owner->id,
            'assigned_to' => $assigned?->id,
        ]);
    };

    $own = $createRequest($department, $requester);
    $assigned = $createRequest($department, $otherRequester, $handler);
    $departmentRequest = $createRequest($department, $otherRequester);
    $foreignDepartment = $createRequest($otherDepartment, $otherRequester);

    expect(ServiceRequest::visibleTo($requester)->pluck('id')->all())
        ->toEqualCanonicalizing([$own->id])
        ->and(ServiceRequest::visibleTo($handler)->pluck('id')->all())
        ->toEqualCanonicalizing([$assigned->id])
        ->and(ServiceRequest::visibleTo($supervisor)->pluck('id')->all())
        ->toEqualCanonicalizing([$own->id, $assigned->id, $departmentRequest->id])
        ->and(ServiceRequest::visibleTo($admin)->pluck('id')->all())
        ->toEqualCanonicalizing([$own->id, $assigned->id, $departmentRequest->id, $foreignDepartment->id]);
});

it('seeds master data idempotently', function () {
    $this->seed(CisrsMasterDataSeeder::class);

    $counts = [
        Department::count(),
        Category::count(),
        Location::count(),
    ];

    $this->seed(CisrsMasterDataSeeder::class);

    expect([
        Department::count(),
        Category::count(),
        Location::count(),
    ])->toBe($counts)
        ->and(Category::query()->where('name', 'Safety concern')->firstOrFail()->default_priority)
        ->toBe(Priority::Urgent);
});
