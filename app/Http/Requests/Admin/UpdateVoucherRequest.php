<?php

namespace App\Http\Requests\Admin;

use App\Models\Voucher;

class UpdateVoucherRequest extends StoreVoucherRequest
{
    public function authorize(): bool
    {
        $voucher = $this->route('voucher');

        return $voucher instanceof Voucher
            && ($this->user('admin')?->can('update', $voucher) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = parent::rules();
        unset($rules['code']);

        return $rules;
    }
}
