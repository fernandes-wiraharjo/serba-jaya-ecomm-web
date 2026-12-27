<?php

namespace App\Models;

use Database\Factories\ShippingRateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'min_km',
    'max_km',
    'priority_price',
    'scheduled_price',
])]
class ShippingRate extends Model
{
    /** @use HasFactory<ShippingRateFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'min_km' => 'decimal:2',
            'max_km' => 'decimal:2',
            'priority_price' => 'integer',
            'scheduled_price' => 'integer',
        ];
    }

    /**
     * @param  Builder<ShippingRate>  $query
     * @return Builder<ShippingRate>
     */
    #[Scope]
    protected function ordered(Builder $query): Builder
    {
        return $query->orderBy('min_km')->orderBy('id');
    }
}
