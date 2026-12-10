<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Models\ServiceRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $serviceRequest = $this->route('serviceRequest');

        return $serviceRequest instanceof ServiceRequest
            && ($this->user()?->can('assign', $serviceRequest) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $serviceRequest = $this->route('serviceRequest');

        return [
            'assigned_to' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(fn ($query) => $query
                    ->where('role', Role::Handler->value)
                    ->where('is_active', true)
                    ->where('department_id', $serviceRequest instanceof ServiceRequest ? $serviceRequest->department_id : null)),
            ],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
