<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SubmitWorkOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'completed_on' => ['required', 'date', 'before_or_equal:today'],
            'completed_hours' => ['nullable', 'numeric', 'min:0', 'max:999999'],
            'completion_evidence' => ['required', 'string', 'max:2000'],
        ];
    }
}
