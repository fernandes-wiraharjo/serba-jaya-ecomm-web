<?php

namespace App\Http\Requests\Admin;

use App\Enums\CartFulfillment;
use App\Models\Admin;
use App\Models\Transaction;
use App\Support\IndonesianPhone;
use Illuminate\Foundation\Http\FormRequest;

class ShipTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin') instanceof Admin;
    }

    protected function prepareForValidation(): void
    {
        $phone = $this->input('courier_phone');

        if (is_string($phone) && $phone !== '') {
            $this->merge([
                'courier_phone' => IndonesianPhone::normalize($phone),
            ]);
        }

        $name = $this->input('courier_name');

        if (is_string($name)) {
            $this->merge([
                'courier_name' => trim($name),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        if (! $this->isDelivery()) {
            return [];
        }

        return [
            'courier_name' => ['required', 'string', 'max:100'],
            'courier_phone' => ['required', 'string', 'regex:/^628\d{8,12}$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'courier_name.required' => 'Nama kurir wajib diisi.',
            'courier_phone.required' => 'Nomor HP kurir wajib diisi.',
            'courier_phone.regex' => 'Nomor HP kurir harus nomor seluler Indonesia.',
        ];
    }

    private function isDelivery(): bool
    {
        $transaction = Transaction::query()
            ->where('order_number', (string) $this->route('transaction'))
            ->first();

        return ! $transaction instanceof Transaction
            || $transaction->fulfillment === CartFulfillment::Delivery;
    }
}
