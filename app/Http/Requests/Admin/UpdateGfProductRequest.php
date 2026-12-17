<?php

namespace App\Http\Requests\Admin;

use App\Models\GfProduct;
use Illuminate\Foundation\Http\FormRequest;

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

        foreach (['description', 'category', 'kind', 'weight'] as $field) {
            $value = $this->input($field);

            if (! is_string($value)) {
                continue;
            }

            $trimmed = trim($value);
            $merge[$field] = $trimmed === '' ? null : $trimmed;
        }

        if ($this->input('reward_points') === '' || $this->input('reward_points') === null) {
            $merge['reward_points'] = 0;
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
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
            'category' => ['nullable', 'string', 'max:100'],
            'kind' => ['nullable', 'string', 'max:100'],
            'weight' => ['nullable', 'string', 'max:50'],
            'reward_points' => ['required', 'integer', 'min:0', 'max:100000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
            'remove_image' => ['sometimes', 'boolean'],
        ];
    }
}
