<?php

namespace App\Http\Requests\Admin;

use App\Models\GfProduct;
use Illuminate\Foundation\Http\FormRequest;

class ImportGfCatalogRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user('admin')?->can('create', GfProduct::class) ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'extensions:xml,xlsx', 'max:20480'],
        ];
    }
}
