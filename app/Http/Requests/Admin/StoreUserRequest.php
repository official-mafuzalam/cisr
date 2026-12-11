<?php

namespace App\Http\Requests\Admin;

use App\Enums\RequesterType;
use App\Enums\Role;
use App\Models\User;
use App\Rules\UniversityEmail;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class StoreUserRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user()?->can('create', User::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:150',
                Rule::unique(User::class),
                Rule::when($this->input('role') === Role::Requester->value, [new UniversityEmail]),
            ],
            'role' => ['required', Rule::enum(Role::class)],
            'requester_type' => [
                Rule::requiredIf($this->input('role') === Role::Requester->value),
                'nullable',
                Rule::enum(RequesterType::class),
            ],
            'university_id' => [
                Rule::requiredIf($this->input('role') === Role::Requester->value),
                'nullable',
                'string',
                'max:30',
                Rule::unique(User::class),
            ],
            'password' => ['nullable', 'string', 'confirmed', Password::defaults()],
            'phone' => ['nullable', 'string', 'max:20'],
            'department_id' => [
                Rule::requiredIf(in_array($this->input('role'), [Role::Handler->value, Role::Supervisor->value], true)),
                'nullable',
                Rule::exists('departments', 'id')->where(fn ($query) => $query->where('is_active', true)),
            ],
        ];
    }
}
