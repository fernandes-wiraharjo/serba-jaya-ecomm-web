<?php

namespace App\Http\Requests\Admin;

use App\Models\StoreBankAccount;
use Illuminate\Validation\Rule;

class UpdateStoreBankAccountRequest extends StoreBankAccountRequest
{
    public function authorize(): bool
    {
        $account = $this->route('store_bank_account');

        return $account instanceof StoreBankAccount
            && ($this->user('admin')?->can('update', $account) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $account = $this->route('store_bank_account');
        $rules = parent::rules();
        $rules['account_number'] = [
            'required',
            'string',
            'max:50',
            'regex:/^\d+$/',
            Rule::unique('store_bank_accounts', 'account_number')->ignore($account instanceof StoreBankAccount ? $account->id : null),
        ];
        $rules['logo'] = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'];

        return $rules;
    }
}
