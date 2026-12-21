<?php

namespace App\Http\Requests\Admin;

use App\Models\GfProduct;
use App\Support\ProductDescription;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateGfProductRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $product = $this->route('product');

        return $product instanceof GfProduct
            && ($this->user('admin')?->can('update', $product) ?? false);
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        foreach (['description', 'weight'] as $field) {
            $value = $this->input($field);

            if (! is_string($value)) {
                continue;
            }

            if ($field === 'description') {
                $merge[$field] = ProductDescription::clean($value);

                continue;
            }

            $trimmed = trim($value);
            $merge[$field] = $trimmed === '' ? null : $trimmed;
        }

        $promos = $this->input('promos');

        if (is_array($promos)) {
            foreach ([1, 2] as $level) {
                if (! is_array($promos[$level] ?? null)) {
                    continue;
                }

                foreach (['amount', 'starts_on', 'ends_on'] as $field) {
                    $value = $promos[$level][$field] ?? null;
                    $promos[$level][$field] = is_string($value) && trim($value) === '' ? null : $value;
                }
            }

            $merge['promos'] = $promos;
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /**
     * A promo needs both dates or neither. Neither means it lasts until it is cleared.
     *
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                foreach ([1, 2] as $level) {
                    $amount = $this->input("promos.$level.amount");

                    if ($amount === null || $amount === '') {
                        continue;
                    }

                    $starts = $this->input("promos.$level.starts_on");
                    $ends = $this->input("promos.$level.ends_on");
                    $hasStart = is_string($starts) && $starts !== '';
                    $hasEnd = is_string($ends) && $ends !== '';

                    if ($hasStart xor $hasEnd) {
                        $validator->errors()->add(
                            "promos.$level.ends_on",
                            'Isi tanggal mulai dan selesai, atau kosongkan keduanya agar promo berlaku sampai dikembalikan.',
                        );
                    }

                    if ($hasStart && $hasEnd && $ends < $starts) {
                        $validator->errors()->add(
                            "promos.$level.ends_on",
                            'Tanggal selesai harus sama atau setelah tanggal mulai.',
                        );
                    }
                }
            },
        ];
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'description' => ['nullable', 'string', 'max:5000'],
            'weight' => ['nullable', 'string', 'max:50'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
            'remove_image' => ['sometimes', 'boolean'],
            'promos' => ['sometimes', 'array'],
            'promos.1.amount' => ['nullable', 'integer', 'min:0'],
            'promos.1.starts_on' => ['nullable', 'date'],
            'promos.1.ends_on' => ['nullable', 'date'],
            'promos.2.amount' => ['nullable', 'integer', 'min:0'],
            'promos.2.starts_on' => ['nullable', 'date'],
            'promos.2.ends_on' => ['nullable', 'date'],
        ];
    }
}
