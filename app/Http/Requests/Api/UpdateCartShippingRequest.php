<?php

namespace App\Http\Requests\Api;

use App\Enums\CartFulfillment;
use App\Enums\ShippingMethod;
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
            'shipping_method' => [
                Rule::requiredIf(fn (): bool => $this->input('fulfillment') === CartFulfillment::Delivery->value),
                'nullable',
                Rule::enum(ShippingMethod::class),
            ],
            'scheduled_on' => [
                Rule::requiredIf(fn (): bool => $this->input('shipping_method') === ShippingMethod::Scheduled->value),
                'nullable',
                'date_format:Y-m-d',
            ],
            'shipping_slot_starts_at' => [
                Rule::requiredIf(fn (): bool => $this->input('shipping_method') === ShippingMethod::Scheduled->value),
                'nullable',
                'date_format:H:i',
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
            'shipping_method.required' => 'The shipping method is required.',
            'shipping_method.enum' => 'The selected shipping method is invalid.',
            'scheduled_on.required' => 'The delivery date is required.',
            'scheduled_on.date_format' => 'The delivery date is invalid.',
            'shipping_slot_starts_at.required' => 'The shipping slot is required.',
            'shipping_slot_starts_at.date_format' => 'The shipping slot is invalid.',
        ];
    }
}
