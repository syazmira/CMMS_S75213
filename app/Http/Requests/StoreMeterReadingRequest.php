<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMeterReadingRequest extends FormRequest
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
            'asset_id' => ['required', 'integer', 'exists:assets,id'],
            'reading_hours' => ['required', 'numeric', 'min:0', 'max:999999'],
            'recorded_at' => ['required', 'date', 'before_or_equal:now'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }
}
