<?php

namespace App\Http\Requests\Admin;

use App\Models\GfProduct;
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

        foreach (['description', 'category', 'kind', 'weight', 'member_price'] as $field) {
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

        $prices = $this->input('quantity_prices');

        if (is_array($prices)) {
            $merge['quantity_prices'] = array_map(function (mixed $row): mixed {
                if (! is_array($row)) {
                    return $row;
                }

                foreach (['min_quantity', 'max_quantity', 'amount'] as $field) {
                    if (($row[$field] ?? null) === '') {
                        $row[$field] = null;
                    }
                }

                return $row;
            }, $prices);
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
            'member_price' => ['nullable', 'integer', 'min:0'],
            'reward_points' => ['required', 'integer', 'min:0', 'max:100000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
            'remove_image' => ['sometimes', 'boolean'],
            'quantity_prices' => ['nullable', 'array', 'max:5'],
            'quantity_prices.*.min_quantity' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'quantity_prices.*.max_quantity' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'quantity_prices.*.amount' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('quantity_prices')) {
                    return;
                }

                $this->validateQuantityPrices($validator);
            },
        ];
    }

    /**
     * Quantity ranges that the shop should store, with blank rows removed.
     *
     * @return list<array{min_quantity: int, max_quantity: int|null, amount: int}>
     */
    public function quantityPrices(): array
    {
        $rows = [];

        foreach ($this->validated('quantity_prices') ?? [] as $row) {
            if (! is_array($row) || $this->quantityRowIsBlank($row)) {
                continue;
            }

            $max = $row['max_quantity'] ?? null;

            $rows[] = [
                'min_quantity' => (int) $row['min_quantity'],
                'max_quantity' => $max === null ? null : (int) $max,
                'amount' => (int) $row['amount'],
            ];
        }

        return $rows;
    }

    /**
     * Require a minimum and a price on any started row, and reject overlapping ranges.
     */
    private function validateQuantityPrices(Validator $validator): void
    {
        $prices = $this->input('quantity_prices');

        if (! is_array($prices)) {
            return;
        }

        /** @var list<array{index: int, min: int, max: int|null}> $ranges */
        $ranges = [];

        foreach ($prices as $index => $row) {
            if (! is_array($row) || $this->quantityRowIsBlank($row)) {
                continue;
            }

            $min = $row['min_quantity'] ?? null;
            $max = $row['max_quantity'] ?? null;
            $amount = $row['amount'] ?? null;

            if ($min === null) {
                $validator->errors()->add(
                    'quantity_prices.'.$index.'.min_quantity',
                    'Enter the minimum quantity for this price.',
                );
            }

            if ($amount === null) {
                $validator->errors()->add(
                    'quantity_prices.'.$index.'.amount',
                    'Enter the price for this quantity range.',
                );
            }

            if ($min !== null && $max !== null && (int) $max < (int) $min) {
                $validator->errors()->add(
                    'quantity_prices.'.$index.'.max_quantity',
                    'The maximum quantity must be at least the minimum.',
                );
            }

            if ($min !== null && $amount !== null && ($max === null || (int) $max >= (int) $min)) {
                $ranges[] = [
                    'index' => (int) $index,
                    'min' => (int) $min,
                    'max' => $max === null ? null : (int) $max,
                ];
            }
        }

        usort($ranges, fn (array $left, array $right): int => $left['min'] <=> $right['min']);

        $previous = null;

        foreach ($ranges as $range) {
            if ($previous !== null && ($previous['max'] === null || $range['min'] <= $previous['max'])) {
                $validator->errors()->add(
                    'quantity_prices.'.$range['index'].'.min_quantity',
                    'Quantity ranges cannot overlap.',
                );
            }

            $previous = $range;
        }
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function quantityRowIsBlank(array $row): bool
    {
        return ($row['min_quantity'] ?? null) === null
            && ($row['max_quantity'] ?? null) === null
            && ($row['amount'] ?? null) === null;
    }
}
