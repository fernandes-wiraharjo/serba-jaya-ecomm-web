<?php

namespace App\Http\Requests\Admin;

use App\Models\ShippingClosedDate;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreShippingClosedDateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can('create', ShippingClosedDate::class) ?? false;
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['closed_on', 'closed_until'])) {
                    return;
                }

                $dates = $this->closedOnDates();

                if (count($dates) > 31) {
                    $validator->errors()->add('closed_until', 'Rentang hari tutup maksimal 31 hari.');

                    return;
                }

                $taken = ShippingClosedDate::query()
                    ->whereIn('closed_on', $dates)
                    ->exists();

                if ($taken) {
                    $validator->errors()->add('closed_on', 'Salah satu tanggal di rentang ini sudah ditutup.');
                }
            },
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'closed_on' => ['required', 'date_format:Y-m-d'],
            'closed_until' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:closed_on'],
            'reason' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'closed_on.required' => 'Tanggal mulai wajib diisi.',
            'closed_on.date_format' => 'Tanggal mulai harus berformat YYYY-MM-DD.',
            'closed_until.date_format' => 'Tanggal selesai harus berformat YYYY-MM-DD.',
            'closed_until.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai.',
            'reason.max' => 'Keterangan maksimal 100 karakter.',
        ];
    }

    /**
     * @return list<string>
     */
    public function closedOnDates(): array
    {
        $start = CarbonImmutable::parse($this->string('closed_on')->toString())->startOfDay();
        $until = $this->string('closed_until')->trim()->toString();
        $end = $until === '' ? $start : CarbonImmutable::parse($until)->startOfDay();
        $dates = [];

        for ($day = $start; $day->lessThanOrEqualTo($end); $day = $day->addDay()) {
            $dates[] = $day->toDateString();
        }

        return $dates;
    }

    public function reason(): ?string
    {
        $reason = $this->string('reason')->trim()->toString();

        return $reason === '' ? null : $reason;
    }
}
