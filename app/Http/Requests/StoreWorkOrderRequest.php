<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWorkOrderRequest extends FormRequest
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
            'maintenance_plan_id' => [
                'required',
                'integer',
                Rule::exists('maintenance_plans', 'id')->where('is_active', true),
            ],
            'assigned_to_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id')->whereIn('role', ['technician', 'chief_engineer']),
            ],
        ];
    }
}
