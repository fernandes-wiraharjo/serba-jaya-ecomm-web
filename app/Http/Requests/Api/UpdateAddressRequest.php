<?php

namespace App\Http\Requests\Api;

class UpdateAddressRequest extends StoreAddressRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'id' => ['required', 'ulid'],
            ...parent::rules(),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'id.required' => 'The address is required.',
            'id.ulid' => 'The address is invalid.',
            ...parent::messages(),
        ];
    }
}
