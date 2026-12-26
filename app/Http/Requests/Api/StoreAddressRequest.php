<?php

namespace App\Http\Requests\Api;

use App\Models\Wilayah;
use App\Support\IndonesianPhone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreAddressRequest extends FormRequest
{
    /**
     * The route requires a Sanctum token. The API signature already authorized the app.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];
        $phone = $this->input('phone');

        if (is_string($phone)) {
            $merge['phone'] = IndonesianPhone::normalize($phone);
        }

        foreach (['label', 'recipient_name', 'address_line', 'postal_code', 'province_kode', 'city_kode', 'district_kode', 'village_kode'] as $field) {
            $value = $this->input($field);

            if (is_string($value)) {
                $merge[$field] = trim($value);
            }
        }

        if ($this->input('courier_note') === '') {
            $merge['courier_note'] = null;
        } elseif (is_string($this->input('courier_note'))) {
            $merge['courier_note'] = trim((string) $this->input('courier_note'));
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'label' => ['required', 'string', 'max:50'],
            'recipient_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^628\d{8,12}$/'],
            'province_kode' => ['required', 'string', 'max:13'],
            'city_kode' => ['required', 'string', 'max:13'],
            'district_kode' => ['required', 'string', 'max:13'],
            'village_kode' => ['required', 'string', 'max:13'],
            'postal_code' => ['required', 'string', 'regex:/^\d{5}$/'],
            'address_line' => ['required', 'string', 'max:255'],
            'courier_note' => ['nullable', 'string', 'max:255'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'is_default' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'label.required' => 'The address label is required.',
            'recipient_name.required' => 'The recipient name is required.',
            'phone.required' => 'The phone number is required.',
            'phone.regex' => 'The phone number must be an Indonesian mobile number.',
            'province_kode.required' => 'The province is required.',
            'city_kode.required' => 'The city is required.',
            'district_kode.required' => 'The district is required.',
            'village_kode.required' => 'The village is required.',
            'postal_code.required' => 'The postal code is required.',
            'postal_code.regex' => 'The postal code must be 5 digits.',
            'address_line.required' => 'The street address is required.',
            'latitude.required_with' => 'The latitude is required when a longitude is sent.',
            'longitude.required_with' => 'The longitude is required when a latitude is sent.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $this->assertWilayahChain($validator);
        });
    }

    /**
     * @return array{label: string, recipient_name: string, phone: string, province_kode: string, city_kode: string, district_kode: string, village_kode: string, postal_code: string, address_line: string, courier_note: string|null, latitude: float|null, longitude: float|null, is_default: bool}
     */
    public function addressData(): array
    {
        return [
            'label' => (string) $this->validated('label'),
            'recipient_name' => (string) $this->validated('recipient_name'),
            'phone' => (string) $this->validated('phone'),
            'province_kode' => (string) $this->validated('province_kode'),
            'city_kode' => (string) $this->validated('city_kode'),
            'district_kode' => (string) $this->validated('district_kode'),
            'village_kode' => (string) $this->validated('village_kode'),
            'postal_code' => (string) $this->validated('postal_code'),
            'address_line' => (string) $this->validated('address_line'),
            'courier_note' => $this->validated('courier_note'),
            'latitude' => $this->validated('latitude') !== null ? (float) $this->validated('latitude') : null,
            'longitude' => $this->validated('longitude') !== null ? (float) $this->validated('longitude') : null,
            'is_default' => $this->boolean('is_default'),
        ];
    }

    protected function assertWilayahChain(Validator $validator): void
    {
        $province = Wilayah::query()->find($this->validated('province_kode'));
        $city = Wilayah::query()->find($this->validated('city_kode'));
        $district = Wilayah::query()->find($this->validated('district_kode'));
        $village = Wilayah::query()->find($this->validated('village_kode'));

        if (! $province instanceof Wilayah || $province->level !== 1) {
            $validator->errors()->add('province_kode', 'The selected province is invalid.');
        }

        if (! $city instanceof Wilayah || $city->level !== 2 || $city->parent_kode !== $province?->kode) {
            $validator->errors()->add('city_kode', 'The selected city is invalid.');
        }

        if (! $district instanceof Wilayah || $district->level !== 3 || $district->parent_kode !== $city?->kode) {
            $validator->errors()->add('district_kode', 'The selected district is invalid.');
        }

        if (! $village instanceof Wilayah || $village->level !== 4 || $village->parent_kode !== $district?->kode) {
            $validator->errors()->add('village_kode', 'The selected village is invalid.');

            return;
        }

        if (! $village->is_active) {
            $validator->errors()->add('village_kode', 'This village is outside the delivery area.');
        }
    }
}
