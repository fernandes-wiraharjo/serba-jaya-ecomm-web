<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class UploadTransactionPaymentProofRequest extends FormRequest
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
            'id' => ['required', 'string', 'regex:/^SJ-\d{8}-\d{4}$/'],
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id.required' => 'The transaction is required.',
            'id.string' => 'The transaction is invalid.',
            'id.regex' => 'The transaction is invalid.',
            'image.required' => 'The payment proof is required.',
            'image.image' => 'The payment proof must be an image.',
            'image.mimes' => 'The payment proof must be a JPG, PNG, or WebP image.',
            'image.max' => 'The payment proof must not be larger than 5 MB.',
        ];
    }
}
