<?php

namespace App\Http\Requests;

use App\Enums\ItemClaimStatus;
use App\Models\ItemReport;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MarkItemReturnedRequest extends FormRequest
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
        $report = $this->route('itemReport');
        $reportId = $report instanceof ItemReport ? $report->getKey() : null;

        return [
            'claim_id' => [
                'required',
                'integer',
                Rule::exists('item_claims', 'id')->where(
                    fn ($query) => $query
                        ->where('item_report_id', $reportId)
                        ->where('status', ItemClaimStatus::Pending->value),
                ),
            ],
        ];
    }
}
