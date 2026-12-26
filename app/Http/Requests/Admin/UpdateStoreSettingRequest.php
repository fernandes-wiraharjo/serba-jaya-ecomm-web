<?php

namespace App\Http\Requests\Admin;

use App\Models\StoreSetting;
use Illuminate\Foundation\Http\FormRequest;

class UpdateStoreSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can('update', StoreSetting::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        foreach (['address', 'bank_name', 'bank_account_number', 'bank_account_name'] as $field) {
            $value = $this->input($field);
            if (is_string($value)) {
                $merge[$field] = trim($value);
            }
        }

        if (isset($merge['bank_account_number'])) {
            $merge['bank_account_number'] = preg_replace('/\s+/', '', $merge['bank_account_number']) ?? '';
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
            'address' => ['required', 'string', 'max:255'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'bank_name' => ['required', 'string', 'max:100'],
            'bank_account_number' => ['required', 'string', 'max:50', 'regex:/^\d+$/'],
            'bank_account_name' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'address.required' => 'Alamat toko wajib diisi.',
            'latitude.required' => 'Latitude wajib diisi.',
            'latitude.between' => 'Latitude harus antara -90 dan 90.',
            'longitude.required' => 'Longitude wajib diisi.',
            'longitude.between' => 'Longitude harus antara -180 dan 180.',
            'bank_name.required' => 'Nama bank wajib diisi.',
            'bank_account_number.required' => 'Nomor rekening wajib diisi.',
            'bank_account_number.regex' => 'Nomor rekening hanya boleh berisi angka.',
            'bank_account_name.required' => 'Nama pemilik rekening wajib diisi.',
        ];
    }
}
