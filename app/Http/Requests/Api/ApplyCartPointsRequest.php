<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class ApplyCartPointsRequest extends FormRequest
{
    /**
     * The route requires a Sanctum token. The API signature already authorized the app.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'points' => ['required', 'integer', 'min:1', 'max:42949672'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'points.required' => 'The reward points are required.',
            'points.integer' => 'The reward points must be an integer.',
            'points.min' => 'The reward points must be at least 1.',
            'points.max' => 'The reward points may not be greater than 42949672.',
        ];
    }
}
