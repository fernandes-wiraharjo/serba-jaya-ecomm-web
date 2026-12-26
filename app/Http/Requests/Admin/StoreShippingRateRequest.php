<?php

namespace App\Http\Requests\Admin;

use App\Models\ShippingRate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreShippingRateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can('create', ShippingRate::class) ?? false;
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['min_km', 'max_km'])) {
                    return;
                }

                $minKm = (float) $this->input('min_km');
                $maxKm = (float) $this->input('max_km');

                if ($maxKm <= $minKm) {
                    $validator->errors()->add('max_km', 'Jarak sampai harus lebih besar dari jarak mulai.');

                    return;
                }

                $overlap = ShippingRate::query()
                    ->where('min_km', '<', $maxKm)
                    ->where('max_km', '>', $minKm)
                    ->when(
                        $this->route('shipping_rate') instanceof ShippingRate,
                        fn ($query) => $query->whereKeyNot($this->route('shipping_rate')->id),
                    )
                    ->exists();

                if ($overlap) {
                    $validator->errors()->add('min_km', 'Rentang jarak tidak boleh tumpang tindih dengan tarif lain.');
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
            'min_km' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'max_km' => ['required', 'numeric', 'min:0', 'decimal:0,2'],
            'priority_price' => ['required', 'integer', 'min:0'],
            'scheduled_price' => ['required', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'min_km.required' => 'Jarak mulai wajib diisi.',
            'max_km.required' => 'Jarak sampai wajib diisi.',
            'priority_price.required' => 'Harga prioritas wajib diisi.',
            'scheduled_price.required' => 'Harga terjadwal wajib diisi.',
            'priority_price.integer' => 'Harga prioritas harus berupa rupiah bulat.',
            'scheduled_price.integer' => 'Harga terjadwal harus berupa rupiah bulat.',
        ];
    }
}
