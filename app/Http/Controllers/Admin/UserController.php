<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', User::class);

        $users = User::query()
            ->with('department:id,name')
            ->when($request->string('q')->trim()->value(), function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('university_id', 'like', "%{$search}%");
                });
            })
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('admin/Users', [
            'users' => $users,
            'departments' => Department::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'filters' => ['q' => $request->string('q')->value()],
            'status' => $request->session()->get('status'),
            'warning' => $request->session()->get('warning'),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $data = $this->normalizeRoleData($request->validated());
        $password = $data['password'] ?? null;
        unset($data['password'], $data['password_confirmation']);

        $user = User::create([
            ...$data,
            'password' => $password ?? Str::random(64),
            'is_active' => true,
        ]);

        if ($password !== null) {
            // The admin set the password directly, so the account is usable immediately without email round-trips.
            $user->markEmailAsVerified();

            return to_route('admin.users.index')->with('status', 'Account created with the password you set. The user can log in now.');
        }

        $resetStatus = Password::sendResetLink(['email' => $user->email]);

        if ($resetStatus !== Password::RESET_LINK_SENT) {
            return to_route('admin.users.index')
                ->with('warning', 'Account created, but its password setup email could not be sent. Resend it from the login page.');
        }

        $user->sendEmailVerificationNotification();

        if (config('mail.default') === 'log') {
            return to_route('admin.users.index')
                ->with('warning', 'Account created, but emails were written to the Laravel log instead of being delivered. Configure SMTP in .env, then run php artisan config:clear.');
        }

        return to_route('admin.users.index')->with('status', 'Account created; password setup and email verification links sent.');
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $data = $this->normalizeRoleData($request->validated());
        $newRole = Role::from($data['role']);

        if ($user->role === Role::Admin && $user->is_active && $newRole !== Role::Admin && $this->isLastActiveAdmin()) {
            return back()->withErrors(['role' => 'The last active administrator cannot be demoted.']);
        }

        $emailChanged = $user->email !== $data['email'];

        if ($emailChanged) {
            $user->email_verified_at = null;
        }

        $user->update($data);

        if ($emailChanged) {
            $user->sendEmailVerificationNotification();
        }

        return to_route('admin.users.index')->with('status', 'User updated.');
    }

    public function toggleActive(User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        if ($user->is_active && $user->role === Role::Admin && $this->isLastActiveAdmin()) {
            return back()->withErrors(['account' => 'The last active administrator cannot be deactivated.']);
        }

        $user->update(['is_active' => ! $user->is_active]);

        return to_route('admin.users.index')->with('status', 'User account status updated.');
    }

    private function isLastActiveAdmin(): bool
    {
        return User::query()
            ->where('role', Role::Admin->value)
            ->where('is_active', true)
            ->count() === 1;
    }

    /**
     * Clear fields that do not apply to the selected role, including stale values submitted by the form.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function normalizeRoleData(array $data): array
    {
        $role = Role::from($data['role']);

        if ($role !== Role::Requester) {
            $data['requester_type'] = null;
            $data['university_id'] = null;
        }

        if (! in_array($role, [Role::Handler, Role::Supervisor], true)) {
            $data['department_id'] = null;
        }

        return $data;
    }
}
