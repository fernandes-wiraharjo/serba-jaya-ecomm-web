<?php

namespace App\Http\Requests\Admin;

use App\Models\Banner;
use App\Support\ProductDescription;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreBannerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can('create', Banner::class) ?? false;
    }

    protected function prepareForValidation(): void
    {
        $merge = [];

        $title = $this->input('title');
        if (is_string($title)) {
            $merge['title'] = trim($title);
        }

        $description = $this->input('description');
        if (is_string($description)) {
            $merge['description'] = ProductDescription::clean($description);
        }

        foreach (['starts_on', 'ends_on'] as $field) {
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
            },
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:10000'],
            'image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'],
            'starts_on' => ['nullable', 'date'],
            'ends_on' => ['nullable', 'date'],
        ];
    }
}
