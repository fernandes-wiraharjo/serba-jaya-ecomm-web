<?php

namespace App\Http\Requests\Admin;

use App\Models\Banner;

class UpdateBannerRequest extends StoreBannerRequest
{
    public function authorize(): bool
    {
        $banner = $this->route('banner');

        return $banner instanceof Banner
            && ($this->user('admin')?->can('update', $banner) ?? false);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $rules = parent::rules();
        $rules['image'] = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:5120'];

        return $rules;
    }
}
