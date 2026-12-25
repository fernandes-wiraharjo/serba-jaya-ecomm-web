<?php

namespace App\Http\Requests\Admin;

use App\Enums\VoucherApplyTo;
use App\Enums\VoucherValueType;
use App\Models\GfProduct;
use App\Models\Voucher;
use App\Support\ProductDescription;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreVoucherRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can('create', Voucher::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        $code = $this->input('code');
        if (is_string($code)) {
            $merge['code'] = strtoupper(trim($code));
        }

        $description = $this->input('description');
        if (is_string($description)) {
            $merge['description'] = ProductDescription::clean($description);
        }

        foreach (['max_amount', 'min_purchase', 'min_shipping_cost', 'usage_limit', 'starts_on', 'ends_on'] as $field) {
            $value = $this->input($field);
            if (is_string($value) && trim($value) === '') {
                $merge[$field] = null;
            }
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $starts = $this->input('starts_on');
                $ends = $this->input('ends_on');

                if (is_string($starts) && $starts !== '' && is_string($ends) && $ends !== '' && $ends < $starts) {
                    $validator->errors()->add('ends_on', 'Tanggal selesai harus sama atau setelah tanggal mulai.');
                }

                if ($this->input('apply_to') === VoucherApplyTo::Categories->value) {
                    $groupIds = $this->input('group_ids', []);

                    if (! is_array($groupIds) || $groupIds === []) {
                        return;
                    }

                    $known = GfProduct::query()
                        ->whereIn('group_id', $groupIds)
                        ->where('group_name', '!=', '')
                        ->distinct()
                        ->pluck('group_id')
                        ->all();

                    foreach ($groupIds as $index => $groupId) {
                        if (! in_array((int) $groupId, array_map('intval', $known), true)) {
                            $validator->errors()->add('group_ids.'.$index, 'Kategori yang dipilih tidak valid.');
                        }
                    }
                }
            },
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $percentage = $this->input('value_type') === VoucherValueType::Percentage->value;

        return [
            'code' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:vouchers,code'],
            'description' => ['nullable', 'string', 'max:5000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
            'remove_image' => ['sometimes', 'boolean'],
            'apply_to' => ['required', Rule::enum(VoucherApplyTo::class)],
            'value_type' => ['required', Rule::enum(VoucherValueType::class)],
            'value' => $percentage
                ? ['required', 'integer', 'min:1', 'max:100']
                : ['required', 'integer', 'min:1'],
            'max_amount' => $percentage
                ? ['required', 'integer', 'min:1']
                : ['nullable', 'integer', 'min:1'],
            'min_purchase' => ['nullable', 'integer', 'min:0'],
            'min_shipping_cost' => ['nullable', 'integer', 'min:0'],
            'starts_on' => ['nullable', 'date'],
            'ends_on' => ['nullable', 'date'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'product_ids' => [
                Rule::excludeUnless($this->input('apply_to') === VoucherApplyTo::Items->value),
                'required',
                'array',
                'min:1',
            ],
            'product_ids.*' => ['integer', 'exists:gf_products,id'],
            'group_ids' => [
                Rule::excludeUnless($this->input('apply_to') === VoucherApplyTo::Categories->value),
                'required',
                'array',
                'min:1',
            ],
            'group_ids.*' => ['integer'],
        ];
    }
}
