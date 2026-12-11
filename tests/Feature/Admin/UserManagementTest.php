<?php

use App\Enums\Role;
use App\Models\Department;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;

it('restricts user management to administrators', function () {
    $requester = User::factory()->create();

    $this->actingAs($requester)->get(route('admin.users.index'))->assertForbidden();
});

it('allows administrators to create staff accounts and sends password setup email', function () {
    Notification::fake();

    $admin = User::factory()->create([
        'role' => Role::Admin,
        'requester_type' => null,
        'university_id' => null,
        'department_id' => null,
    ]);
    $department = Department::factory()->create();

    $response = $this->actingAs($admin)->post(route('admin.users.store'), [
        'name' => 'Campus Handler',
        'email' => 'handler@example.test',
        'role' => Role::Handler->value,
        'requester_type' => 'student',
        'university_id' => '',
        'department_id' => $department->id,
    ]);

    $response->assertRedirect(route('admin.users.index'))
        ->assertSessionHas('status', 'Account created; password setup and email verification links sent.');

    $user = User::query()->where('email', 'handler@example.test')->firstOrFail();
    expect($user->role)->toBe(Role::Handler)
        ->and($user->department_id)->toBe($department->id)
        ->and($user->requester_type)->toBeNull()
        ->and($user->university_id)->toBeNull()
        ->and($user->is_active)->toBeTrue();

    Notification::assertSentTo($user, ResetPassword::class);
    Notification::assertSentTo($user, VerifyEmail::class);

    $this->get(route('admin.users.index'))
        ->assertOk()
        ->assertInertia(fn ($page) => $page->component('admin/Users')->has('users.data', 2));
});

it('warns administrators when account emails are only written to the log', function () {
    Notification::fake();
    config(['mail.default' => 'log']);

    $admin = User::factory()->create([
        'role' => Role::Admin,
        'requester_type' => null,
        'university_id' => null,
        'department_id' => null,
    ]);

    $response = $this->actingAs($admin)->post(route('admin.users.store'), [
        'name' => 'Campus Handler',
        'email' => 'handler@example.test',
        'role' => Role::Handler->value,
        'requester_type' => 'student',
        'university_id' => '',
        'department_id' => Department::factory()->create()->id,
    ]);

    $response->assertRedirect(route('admin.users.index'))
        ->assertSessionHas('warning', 'Account created, but emails were written to the Laravel log instead of being delivered. Configure SMTP in .env, then run php artisan config:clear.')
        ->assertSessionMissing('status');

    $user = User::query()->where('email', 'handler@example.test')->firstOrFail();
    Notification::assertSentTo($user, ResetPassword::class);
    Notification::assertSentTo($user, VerifyEmail::class);
});

it('requires university identity details and a configured university email for managed requesters', function () {
    config(['cisrs.university_email_domains' => ['campus.example.edu']]);

    $admin = User::factory()->create([
        'role' => Role::Admin,
        'requester_type' => null,
        'university_id' => null,
        'department_id' => null,
    ]);

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'name' => 'Student User',
        'email' => 'student@outside.example',
        'role' => Role::Requester->value,
        'requester_type' => 'student',
        'university_id' => 'STU-1001',
    ])->assertSessionHasErrors('email');

    $this->assertDatabaseCount('users', 1);
});

it('allows administrators to change roles and department assignments', function () {
    $admin = User::factory()->create([
        'role' => Role::Admin,
        'requester_type' => null,
        'university_id' => null,
        'department_id' => null,
    ]);
    $requester = User::factory()->create();
    $department = Department::factory()->create();

    $this->actingAs($admin)->put(route('admin.users.update', $requester), [
        'name' => $requester->name,
        'email' => $requester->email,
        'role' => Role::Supervisor->value,
        'department_id' => $department->id,
        'requester_type' => null,
        'university_id' => null,
        'phone' => $requester->phone,
    ])->assertRedirect(route('admin.users.index'));

    expect($requester->refresh()->role)->toBe(Role::Supervisor)
        ->and($requester->department_id)->toBe($department->id)
        ->and($requester->requester_type)->toBeNull();
});

it('prevents deactivating or demoting the last active administrator', function () {
    $admin = User::factory()->create([
        'role' => Role::Admin,
        'requester_type' => null,
        'university_id' => null,
        'department_id' => null,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.users.toggle-active', $admin))
        ->assertSessionHasErrors('account');

    expect($admin->refresh()->is_active)->toBeTrue();
});

it('lets administrators set a password so the account can log in immediately without emails', function () {
    Notification::fake();

    $admin = User::factory()->create(['role' => Role::Admin, 'requester_type' => null, 'university_id' => null, 'department_id' => null]);
    $department = Department::factory()->create();

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'name' => 'Direct Handler',
        'email' => 'direct.handler@example.test',
        'role' => Role::Handler->value,
        'department_id' => $department->id,
        'password' => 'Secret-pass-123',
        'password_confirmation' => 'Secret-pass-123',
    ])->assertRedirect(route('admin.users.index'))->assertSessionHasNoErrors();

    $user = User::query()->where('email', 'direct.handler@example.test')->firstOrFail();
    expect($user->hasVerifiedEmail())->toBeTrue();
    Notification::assertNothingSent();

    auth()->logout();
    $this->post(route('login'), ['email' => 'direct.handler@example.test', 'password' => 'Secret-pass-123']);
    $this->assertAuthenticatedAs($user);
});

it('rejects a mismatched admin-set password', function () {
    $admin = User::factory()->create(['role' => Role::Admin, 'requester_type' => null, 'university_id' => null, 'department_id' => null]);

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'name' => 'Bad Password',
        'email' => 'bad.password@example.test',
        'role' => Role::Handler->value,
        'department_id' => Department::factory()->create()->id,
        'password' => 'Secret-pass-123',
        'password_confirmation' => 'different',
    ])->assertSessionHasErrors('password');
});
