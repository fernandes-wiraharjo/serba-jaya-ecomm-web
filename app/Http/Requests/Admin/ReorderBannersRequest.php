<?php

namespace App\Http\Requests\Admin;

use App\Models\Banner;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ReorderBannersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin')?->can('viewAny', Banner::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'distinct', 'exists:banners,id'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $ids = array_map('intval', $this->input('ids', []));
                $known = Banner::query()->orderBy('id')->pluck('id')->map(fn (mixed $id): int => (int) $id)->all();
                sort($ids);
                sort($known);

                if ($ids !== $known) {
                    $validator->errors()->add('ids', 'Urutan banner tidak lengkap.');
                }
            },
        ];
    }
}
