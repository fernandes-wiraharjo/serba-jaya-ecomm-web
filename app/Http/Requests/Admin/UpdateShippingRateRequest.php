<?php

namespace App\Http\Requests\Admin;

use App\Models\ShippingRate;

class UpdateShippingRateRequest extends StoreShippingRateRequest
{
    public function authorize(): bool
    {
        $shippingRate = $this->route('shipping_rate');

        return $shippingRate instanceof ShippingRate
            && ($this->user('admin')?->can('update', $shippingRate) ?? false);
    }
}
