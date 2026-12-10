<?php

use App\Enums\CategoryType;
use App\Enums\LocationType;
use App\Enums\Priority;
use App\Enums\Role;
use App\Models\Category;
use App\Models\Department;
use App\Models\Location;
use App\Models\User;

function masterDataAdmin(): User
{
    return User::factory()->create([
        'role' => Role::Admin,
        'requester_type' => null,
        'university_id' => null,
        'department_id' => null,
    ]);
}

it('restricts department, category, and location management to administrators', function () {
    $requester = User::factory()->create();

    $this->actingAs($requester)
        ->get(route('admin.departments.index'))
        ->assertForbidden();
    $this->get(route('admin.categories.index'))->assertForbidden();
    $this->get(route('admin.locations.index'))->assertForbidden();

    $this->post(route('admin.departments.store'), [
        'name' => 'Unauthorized department',
        'code' => 'NOAUTH',
    ])->assertForbidden();
    $this->assertDatabaseMissing('departments', ['code' => 'NOAUTH']);
});

it('lets administrators create and update departments', function () {
    $admin = masterDataAdmin();

    $this->actingAs($admin)->post(route('admin.departments.store'), [
        'name' => 'Facilities',
        'code' => 'fac',
        'email' => 'facilities@example.edu',
        'description' => 'Campus building and equipment maintenance.',
    ])->assertRedirect(route('admin.departments.index'));

    $department = Department::query()->where('code', 'FAC')->firstOrFail();
    $this->assertDatabaseHas('departments', ['id' => $department->id, 'name' => 'Facilities']);

    $this->from(route('admin.departments.index'))->post(route('admin.departments.store'), [
        'name' => 'Facilities',
        'code' => 'fac',
    ])->assertSessionHasErrors(['name', 'code']);

    $this->put(route('admin.departments.update', $department), [
        'name' => 'Facilities Services',
        'code' => 'FAC',
        'email' => 'service@example.edu',
        'description' => 'Updated department description.',
    ])->assertRedirect(route('admin.departments.index'));

    expect($department->refresh()->name)->toBe('Facilities Services');

    $this->get(route('admin.departments.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('admin/MasterData')->where('resource', 'departments'));
});

it('lets administrators create categories only for active departments', function () {
    $admin = masterDataAdmin();
    $department = Department::factory()->create();
    $inactiveDepartment = Department::factory()->create(['is_active' => false]);

    $this->actingAs($admin)->post(route('admin.categories.store'), [
        'department_id' => $department->id,
        'name' => 'Electrical fault',
        'type' => CategoryType::Issue->value,
        'default_priority' => Priority::High->value,
        'sla_hours' => 24,
    ])->assertRedirect(route('admin.categories.index'));

    $category = Category::query()->where('name', 'Electrical fault')->firstOrFail();
    expect($category->type)->toBe(CategoryType::Issue)
        ->and($category->default_priority)->toBe(Priority::High)
        ->and($category->sla_hours)->toBe(24);

    $this->from(route('admin.categories.index'))->post(route('admin.categories.store'), [
        'department_id' => $department->id,
        'name' => 'Electrical fault',
        'type' => CategoryType::Issue->value,
        'default_priority' => Priority::High->value,
        'sla_hours' => 0,
    ])->assertSessionHasErrors(['name', 'sla_hours']);

    $this->from(route('admin.categories.index'))->post(route('admin.categories.store'), [
        'department_id' => $inactiveDepartment->id,
        'name' => 'Old department category',
        'type' => CategoryType::Both->value,
        'default_priority' => Priority::Medium->value,
        'sla_hours' => 48,
    ])->assertSessionHasErrors('department_id');

    $this->get(route('admin.categories.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('admin/MasterData')->where('resource', 'categories'));
});

it('lets administrators update category routing and SLA settings', function () {
    $admin = masterDataAdmin();
    $department = Department::factory()->create();
    $newDepartment = Department::factory()->create();
    $category = Category::factory()->create(['department_id' => $department->id]);

    $this->actingAs($admin)->put(route('admin.categories.update', $category), [
        'department_id' => $newDepartment->id,
        'name' => $category->name,
        'type' => CategoryType::Service->value,
        'default_priority' => Priority::Urgent->value,
        'sla_hours' => 12,
    ])->assertRedirect(route('admin.categories.index'));

    expect($category->refresh()->department_id)->toBe($newDepartment->id)
        ->and($category->type)->toBe(CategoryType::Service)
        ->and($category->default_priority)->toBe(Priority::Urgent)
        ->and($category->sla_hours)->toBe(12);
});

it('prevents deactivating a department while it has active categories', function () {
    $admin = masterDataAdmin();
    $department = Department::factory()->create();
    $category = Category::factory()->create(['department_id' => $department->id]);

    $this->actingAs($admin)
        ->post(route('admin.departments.toggle-active', $department))
        ->assertSessionHasErrors('master_data');
    expect($department->refresh()->is_active)->toBeTrue();

    $this->post(route('admin.categories.toggle-active', $category))->assertRedirect(route('admin.categories.index'));
    $this->post(route('admin.departments.toggle-active', $department))->assertRedirect(route('admin.departments.index'));
    $this->post(route('admin.categories.toggle-active', $category))->assertSessionHasErrors('master_data');

    expect($department->refresh()->is_active)->toBeFalse()
        ->and($category->refresh()->is_active)->toBeFalse();
});

it('prevents location cycles and requires active child locations to be deactivated first', function () {
    $admin = masterDataAdmin();
    $building = Location::factory()->create(['type' => LocationType::Building, 'parent_id' => null]);

    $this->actingAs($admin)->post(route('admin.locations.store'), [
        'name' => 'Room 304',
        'type' => LocationType::Other->value,
        'parent_id' => $building->id,
    ])->assertRedirect(route('admin.locations.index'));

    $room = Location::query()->where('name', 'Room 304')->firstOrFail();

    $this->from(route('admin.locations.index'))
        ->put(route('admin.locations.update', $building), [
            'name' => $building->name,
            'type' => $building->type->value,
            'parent_id' => $room->id,
        ])
        ->assertSessionHasErrors('parent_id');

    $this->get(route('admin.locations.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('admin/MasterData')->where('resource', 'locations'));

    $this->post(route('admin.locations.toggle-active', $building))->assertSessionHasErrors('master_data');

    $this->post(route('admin.locations.toggle-active', $room))->assertRedirect(route('admin.locations.index'));
    $this->post(route('admin.locations.toggle-active', $building))->assertRedirect(route('admin.locations.index'));

    expect($building->refresh()->is_active)->toBeFalse()
        ->and($room->refresh()->is_active)->toBeFalse();

    $this->post(route('admin.locations.toggle-active', $room))->assertSessionHasErrors('master_data');
    $this->post(route('admin.locations.toggle-active', $building))->assertRedirect(route('admin.locations.index'));
    $this->post(route('admin.locations.toggle-active', $room))->assertRedirect(route('admin.locations.index'));
    expect($room->refresh()->is_active)->toBeTrue();
});
