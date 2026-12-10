<?php

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;

test('registration screen can be rendered', function () {
    $response = $this->get('/register');

    $response->assertStatus(200);
});

test('new users can register', function () {
    Notification::fake();
    config(['cisrs.university_email_domains' => ['example.com']]);

    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'university_id' => 'STU-10001',
        'requester_type' => 'student',
        'phone' => '555-0101',
        'password' => 'password1',
        'password_confirmation' => 'password1',
        'role' => 'admin',
        'department_id' => 999,
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('dashboard', absolute: false));
    $this->assertDatabaseHas('users', [
        'email' => 'test@example.com',
        'university_id' => 'STU-10001',
        'role' => 'requester',
        'department_id' => null,
        'is_active' => true,
    ]);

    $user = User::query()->where('email', 'test@example.com')->firstOrFail();
    expect($user->hasVerifiedEmail())->toBeFalse();
    Notification::assertSentTo($user, VerifyEmail::class);

    $this->get(route('dashboard'))->assertRedirect(route('verification.notice'));
});

test('registration rejects email addresses outside configured university domains', function () {
    config(['cisrs.university_email_domains' => ['university.edu']]);

    $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'university_id' => 'STU-10002',
        'requester_type' => 'student',
        'password' => 'password1',
        'password_confirmation' => 'password1',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('registration accepts subdomains of configured university email domains', function () {
    Notification::fake();
    config(['cisrs.university_email_domains' => ['bubt.edu.bd']]);

    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@cse.bubt.edu.bd',
        'university_id' => 'STU-10004',
        'requester_type' => 'student',
        'password' => 'password1',
        'password_confirmation' => 'password1',
    ]);

    $response->assertRedirect(route('dashboard', absolute: false));
    $this->assertDatabaseHas('users', ['email' => 'test@cse.bubt.edu.bd']);
});

test('registration rejects email domains that only resemble a configured domain', function () {
    config(['cisrs.university_email_domains' => ['bubt.edu.bd']]);

    $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@notbubt.edu.bd',
        'university_id' => 'STU-10005',
        'requester_type' => 'student',
        'password' => 'password1',
        'password_confirmation' => 'password1',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('registration is unavailable until university email domains are configured', function () {
    config(['cisrs.university_email_domains' => []]);

    $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'university_id' => 'STU-10003',
        'requester_type' => 'student',
        'password' => 'password1',
        'password_confirmation' => 'password1',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});
