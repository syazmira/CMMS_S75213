<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StockCorrectionRequest extends FormRequest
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
            'quantity' => ['required', 'numeric', 'min:0', 'max:999999'],
            'reason' => ['required', 'string', 'min:5', 'max:255'],
        ];
    }
}
