<?php

namespace App\Http\Requests;

use App\Enums\ItemCategory;
use App\Enums\ItemReportType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveItemReportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(ItemReportType::class)],
            'title' => ['required', 'string', 'min:3', 'max:120'],
            'description' => ['required', 'string', 'min:10', 'max:3000'],
            'category' => ['required', Rule::enum(ItemCategory::class)],
            'occurred_on' => ['required', 'date', 'before_or_equal:today'],
            'location' => ['required', 'string', 'min:2', 'max:150'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
        ];
    }
}
