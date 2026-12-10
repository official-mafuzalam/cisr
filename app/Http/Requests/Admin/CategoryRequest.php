<?php

namespace App\Http\Requests\Admin;

use App\Enums\CategoryType;
use App\Enums\Priority;
use App\Models\Category;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CategoryRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $category = $this->route('category');

        return $category
            ? $this->user()?->can('update', $category) ?? false
            : $this->user()?->can('create', Category::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'department_id' => [
                'required',
                Rule::exists('departments', 'id')->where(fn ($query) => $query->where('is_active', true)),
            ],
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique(Category::class, 'name')
                    ->where(fn ($query) => $query->where('department_id', $this->input('department_id')))
                    ->ignore($this->route('category')),
            ],
            'type' => ['required', Rule::enum(CategoryType::class)],
            'default_priority' => ['required', Rule::enum(Priority::class)],
            'sla_hours' => ['required', 'integer', 'between:1,65535'],
        ];
    }
}
