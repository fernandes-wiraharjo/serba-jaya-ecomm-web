<?php

namespace App\Http\Requests\Api;

use App\Models\Wilayah;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class IndexWilayahRequest extends FormRequest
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
            /**
             * Province, city, or district kode. Omit to list provinces.
             *
             * @example "61.71"
             */
            'parent' => ['nullable', 'string', 'regex:/^\d{2}(?:\.\d{2}(?:\.\d{2})?)?$/'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'parent.regex' => 'The parent wilayah is invalid.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $parent = $this->input('parent');

            if (! is_string($parent) || $parent === '') {
                return;
            }

            if (! Wilayah::query()->whereKey($parent)->exists()) {
                $validator->errors()->add('parent', 'The parent wilayah is invalid.');
            }
        });
    }
}
