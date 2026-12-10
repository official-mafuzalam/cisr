<?php

namespace App\Http\Requests\Admin;

use App\Enums\LocationType;
use App\Models\Location;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LocationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $location = $this->route('location');

        return $location
            ? $this->user()?->can('update', $location) ?? false
            : $this->user()?->can('create', Location::class) ?? false;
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
            'type' => ['required', Rule::enum(LocationType::class)],
            'parent_id' => [
                'nullable',
                Rule::exists(Location::class, 'id')->where(fn ($query) => $query->where('is_active', true)),
                function (string $attribute, mixed $value, Closure $fail): void {
                    $current = $this->route('location');
                    $candidate = Location::query()->find($value);

                    while ($current && $candidate) {
                        if ($candidate->is($current)) {
                            $fail('A location cannot be nested under itself or one of its descendants.');

                            return;
                        }

                        $candidate = $candidate->parent;
                    }
                },
            ],
        ];
    }
}
