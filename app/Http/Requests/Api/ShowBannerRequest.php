<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class ShowBannerRequest extends FormRequest
{
    /**
     * The API signature already authorized the app. A user token is not required.
     */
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
            'id' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id.required' => 'The banner is required.',
            'id.integer' => 'The banner is invalid.',
            'id.min' => 'The banner is invalid.',
        ];
    }
}
