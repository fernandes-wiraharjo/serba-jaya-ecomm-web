<?php

namespace App\Http\Requests\Admin;

use App\Models\ShippingClosedDate;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateShippingClosedDateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $closedDate = $this->route('shipping_closed_date');

        return $closedDate instanceof ShippingClosedDate
            && ($this->user('admin')?->can('update', $closedDate) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'closed_on' => [
                'required',
                'date_format:Y-m-d',
                Rule::unique('shipping_closed_dates', 'closed_on')->ignore($this->route('shipping_closed_date')),
            ],
            'reason' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'closed_on.required' => 'Tanggal wajib diisi.',
            'closed_on.date_format' => 'Tanggal harus berformat YYYY-MM-DD.',
            'closed_on.unique' => 'Tanggal ini sudah ditutup.',
            'reason.max' => 'Keterangan maksimal 100 karakter.',
        ];
    }

    /**
     * @return array{closed_on: string, reason: string|null}
     */
    public function closedDateData(): array
    {
        $reason = $this->string('reason')->trim()->toString();

        return [
            'closed_on' => $this->string('closed_on')->toString(),
            'reason' => $reason === '' ? null : $reason,
        ];
    }
}
