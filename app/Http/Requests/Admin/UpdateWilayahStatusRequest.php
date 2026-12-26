<?php

namespace App\Http\Requests\Admin;

use App\Models\Wilayah;
use Illuminate\Foundation\Http\FormRequest;

class UpdateWilayahStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can('viewAny', Wilayah::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'kode' => ['required', 'string', 'regex:/^\d{2}(?:\.\d{2}(?:\.\d{2}(?:\.\d{4})?)?)?$/', 'exists:wilayah,kode'],
            'is_active' => ['required', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'kode.required' => 'Wilayah wajib dipilih.',
            'kode.regex' => 'Kode wilayah tidak valid.',
            'kode.exists' => 'Wilayah tidak ditemukan.',
            'is_active.required' => 'Status wilayah wajib diisi.',
            'is_active.boolean' => 'Status wilayah tidak valid.',
        ];
    }
}
