<?php

use App\Enums\Role;
use Illuminate\Support\Facades\Schema;

it('explains that migrations must run before creating an administrator', function () {
    Schema::shouldReceive('hasColumn')->once()->with('users', 'role')->andReturn(false);

    $this->artisan('cisrs:create-admin', [
        'email' => 'admin@example.com',
        '--name' => 'Campus Admin',
    ])
        ->expectsOutputToContain('CISRS migrations are pending. Run `php artisan migrate`')
        ->assertExitCode(1);
});

it('creates an administrator through the interactive artisan command', function () {
    $this->artisan('cisrs:create-admin', [
        'email' => 'admin@example.com',
        '--name' => 'Campus Admin',
    ])
        ->expectsQuestion('Password (minimum 8 characters, including a letter and number)', 'securepass1')
        ->expectsQuestion('Confirm password', 'securepass1')
        ->assertExitCode(0);

    $this->assertDatabaseHas('users', [
        'email' => 'admin@example.com',
        'role' => Role::Admin->value,
        'is_active' => true,
    ]);
});
