<?php

namespace App\Http\Requests\Admin;

use App\Enums\PaymentRejectionReason;
use App\Models\Admin;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RejectTransactionPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin') instanceof Admin;
    }

    protected function prepareForValidation(): void
    {
        $reasonCode = PaymentRejectionReason::tryFrom((string) $this->input('reason_code'));
        $reason = $this->input('reason');

        if ($reasonCode instanceof PaymentRejectionReason && $reasonCode !== PaymentRejectionReason::Other) {
            $this->merge([
                'reason' => $reasonCode->label(),
            ]);

            return;
        }

        if (is_string($reason)) {
            $this->merge([
                'reason' => trim($reason),
            ]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reason_code' => ['required', Rule::enum(PaymentRejectionReason::class)],
            'reason' => [
                'required_if:reason_code,'.PaymentRejectionReason::Other->value,
                'nullable',
                'string',
                'max:500',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'reason_code.required' => 'Alasan penolakan wajib dipilih.',
            'reason_code.enum' => 'Alasan penolakan tidak valid.',
            'reason.required' => 'Alasan penolakan wajib diisi.',
            'reason.required_if' => 'Alasan penolakan wajib diisi.',
            'reason.max' => 'Alasan penolakan paling panjang 500 karakter.',
        ];
    }
}
