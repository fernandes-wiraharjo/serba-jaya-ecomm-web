<?php

namespace App\Http\Requests\Api;

use App\Enums\CartFulfillment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCartShippingRequest extends FormRequest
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
            'fulfillment' => ['required', Rule::enum(CartFulfillment::class)],
            'address_id' => ['nullable', 'ulid'],
            'shipping_slot_id' => [
                Rule::requiredIf(fn (): bool => $this->input('fulfillment') === CartFulfillment::Delivery->value),
                'nullable',
                'string',
                'regex:/^(priority|scheduled_\d{10})$/',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'fulfillment.required' => 'The fulfillment is required.',
            'fulfillment.enum' => 'The selected fulfillment is invalid.',
            'address_id.ulid' => 'The address is invalid.',
            'shipping_slot_id.required' => 'The shipping slot is required.',
            'shipping_slot_id.regex' => 'The selected shipping slot is invalid.',
        ];
    }
}
