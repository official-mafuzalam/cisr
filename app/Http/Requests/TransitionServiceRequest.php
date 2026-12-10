<?php

namespace App\Http\Requests;

use App\Enums\RequestStatus;
use App\Models\ServiceRequest;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransitionServiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        $serviceRequest = $this->route('serviceRequest');

        return $serviceRequest instanceof ServiceRequest
            && ($this->user()?->can('transition', $serviceRequest) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $serviceRequest = $this->route('serviceRequest');

        return [
            'status' => [
                'required',
                Rule::in([
                    RequestStatus::InProgress->value,
                    RequestStatus::OnHold->value,
                    RequestStatus::Resolved->value,
                ]),
            ],
            'note' => [
                Rule::requiredIf(fn (): bool => $this->input('status') === RequestStatus::Resolved->value
                    || ($this->input('status') === RequestStatus::InProgress->value
                        && $serviceRequest instanceof ServiceRequest
                        && $serviceRequest->status === RequestStatus::Resolved)),
                'nullable',
                'string',
                'min:10',
                'max:2000',
            ],
        ];
    }
}
