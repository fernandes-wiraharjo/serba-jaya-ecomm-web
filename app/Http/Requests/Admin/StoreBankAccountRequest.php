<?php

namespace App\Http\Requests\Admin;

use App\Models\StoreBankAccount;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBankAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can('create', StoreBankAccount::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        foreach (['bank_name', 'account_number', 'account_name'] as $field) {
            $value = $this->input($field);
            if (is_string($value)) {
                $merge[$field] = trim($value);
            }
        }

        if (isset($merge['account_number'])) {
            $merge['account_number'] = preg_replace('/\s+/', '', $merge['account_number']) ?? '';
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
            'bank_name' => ['required', 'string', 'max:100'],
            'account_number' => ['required', 'string', 'max:50', 'regex:/^\d+$/', Rule::unique('store_bank_accounts', 'account_number')],
            'account_name' => ['required', 'string', 'max:255'],
            'logo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'bank_name.required' => 'Nama bank wajib diisi.',
            'account_number.required' => 'Nomor rekening wajib diisi.',
            'account_number.regex' => 'Nomor rekening hanya boleh berisi angka.',
            'account_number.unique' => 'Nomor rekening ini sudah tersimpan.',
            'account_name.required' => 'Nama pemilik rekening wajib diisi.',
            'logo.required' => 'Logo bank wajib diunggah.',
            'logo.image' => 'Logo bank harus berupa gambar.',
            'logo.mimes' => 'Logo bank harus berformat JPG, PNG, WEBP, atau GIF.',
            'logo.max' => 'Logo bank paling besar 5 MB.',
        ];
    }
}
