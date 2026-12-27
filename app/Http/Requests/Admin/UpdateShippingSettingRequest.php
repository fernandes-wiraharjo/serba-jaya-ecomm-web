<?php

namespace App\Http\Requests\Admin;

use App\Models\ShippingSetting;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateShippingSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can('update', ShippingSetting::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'delivery_starts_at' => $this->clockInput('delivery_starts_at'),
            'delivery_ends_at' => $this->clockInput('delivery_ends_at'),
        ]);
    }

    private function clockInput(string $key): mixed
    {
        $value = $this->input($key);

        if (! is_string($value)) {
            return $value;
        }

        return substr($value, 0, 5);
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['delivery_starts_at', 'delivery_ends_at'])) {
                    return;
                }

                $startsAt = $this->string('delivery_starts_at')->toString();
                $endsAt = $this->string('delivery_ends_at')->toString();

                if ($endsAt <= $startsAt) {
                    $validator->errors()->add('delivery_ends_at', 'Jam selesai harus lebih besar dari jam mulai.');

                    return;
                }

                $start = strtotime('2000-01-01 '.$startsAt);
                $end = strtotime('2000-01-01 '.$endsAt);

                if ($start === false || $end === false || ($end - $start) < 3600) {
                    $validator->errors()->add('delivery_ends_at', 'Jam pengiriman harus mencakup minimal satu slot satu jam.');
                }
            },
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'delivery_starts_at' => ['required', 'date_format:H:i'],
            'delivery_ends_at' => ['required', 'date_format:H:i'],
            'slot_capacity' => ['required', 'integer', 'min:1', 'max:999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'delivery_starts_at.required' => 'Jam mulai pengiriman wajib diisi.',
            'delivery_starts_at.date_format' => 'Jam mulai pengiriman harus berformat HH:MM.',
            'delivery_ends_at.required' => 'Jam selesai pengiriman wajib diisi.',
            'delivery_ends_at.date_format' => 'Jam selesai pengiriman harus berformat HH:MM.',
            'slot_capacity.required' => 'Kapasitas per slot wajib diisi.',
            'slot_capacity.integer' => 'Kapasitas per slot harus berupa angka bulat.',
            'slot_capacity.min' => 'Kapasitas per slot minimal 1.',
        ];
    }

    /**
     * @return array{delivery_starts_at: string, delivery_ends_at: string, slot_capacity: int}
     */
    public function settingData(): array
    {
        return [
            'delivery_starts_at' => $this->string('delivery_starts_at')->toString().':00',
            'delivery_ends_at' => $this->string('delivery_ends_at')->toString().':00',
            'slot_capacity' => $this->integer('slot_capacity'),
        ];
    }
}
