<?php

namespace App\Http\Requests\Api;

use Illuminate\Foundation\Http\FormRequest;

class RemoveCartItemRequest extends FormRequest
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
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'ulid', 'distinct'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ids.required' => 'The cart items are required.',
            'ids.array' => 'The cart items must be an array.',
            'ids.min' => 'The cart items are required.',
            'ids.*.required' => 'The cart item is required.',
            'ids.*.ulid' => 'The cart item is invalid.',
            'ids.*.distinct' => 'The cart items must be unique.',
        ];
    }
}
