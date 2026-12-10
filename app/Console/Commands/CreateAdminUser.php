<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

class CreateAdminUser extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cisrs:create-admin {email?} {--name=}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create the first CISRS administrator without a default password';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        if (! Schema::hasColumn('users', 'role') || ! Schema::hasColumn('users', 'is_active')) {
            $this->error('CISRS migrations are pending. Run `php artisan migrate` before creating an administrator.');

            return self::FAILURE;
        }

        $email = strtolower((string) ($this->argument('email') ?: $this->ask('Administrator email')));
        $name = (string) ($this->option('name') ?: $this->ask('Administrator name'));

        if (User::query()->where('email', $email)->exists()) {
            $this->error('A user with that email address already exists.');

            return self::FAILURE;
        }

        $password = $this->secret('Password (minimum 8 characters, including a letter and number)');
        $passwordConfirmation = $this->secret('Confirm password');

        $validator = Validator::make(
            compact('name', 'email', 'password', 'passwordConfirmation'),
            [
                'name' => ['required', 'string', 'max:100'],
                'email' => ['required', 'email', 'max:150', 'unique:users,email'],
                'password' => ['required', 'same:passwordConfirmation', Password::min(8)->letters()->numbers()],
            ],
        );

        if ($validator->fails()) {
            $this->error($validator->errors()->first());

            return self::FAILURE;
        }

        User::create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'role' => Role::Admin,
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $this->info('Administrator created. Sign in using the supplied credentials.');

        return self::SUCCESS;
    }
}
