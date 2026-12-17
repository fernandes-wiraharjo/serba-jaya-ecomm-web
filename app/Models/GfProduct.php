<?php

namespace App\Models;

use Database\Factories\GfProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['code', 'name', 'group_id', 'group_name', 'base_unit', 'stock', 'status'])]
class GfProduct extends Model
{
    /** @use HasFactory<GfProductFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'group_id' => 0,
        'group_name' => '',
        'base_unit' => '',
        'stock' => 0,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'group_id' => 'integer',
            'stock' => 'integer',
        ];
    }

    /**
     * @return HasMany<GfProductUnit, $this>
     */
    public function units(): HasMany
    {
        return $this->hasMany(GfProductUnit::class)->orderBy('position');
    }

    /**
     * @return HasMany<GfProductPurchasePrice, $this>
     */
    public function purchasePrices(): HasMany
    {
        return $this->hasMany(GfProductPurchasePrice::class);
    }

    /**
     * @return HasMany<GfProductSalePrice, $this>
     */
    public function salePrices(): HasMany
    {
        return $this->hasMany(GfProductSalePrice::class)->orderBy('level');
    }

    /**
     * @return HasMany<GfPromotion, $this>
     */
    public function promotions(): HasMany
    {
        return $this->hasMany(GfPromotion::class);
    }

    /**
     * Shop content that GF does not export.
     *
     * @return HasOne<GfProductDetail, $this>
     */
    public function detail(): HasOne
    {
        return $this->hasOne(GfProductDetail::class);
    }

    /**
     * Shop volume prices, separate from the GF unit price levels.
     *
     * @return HasMany<GfProductQuantityPrice, $this>
     */
    public function quantityPrices(): HasMany
    {
        return $this->hasMany(GfProductQuantityPrice::class)->orderBy('min_quantity');
    }

    /**
     * Shop promo prices for GF sale levels. Level 1 is the unit price and level 2 is bulk.
     *
     * @return HasMany<GfProductPromoPrice, $this>
     */
    public function promoPrices(): HasMany
    {
        return $this->hasMany(GfProductPromoPrice::class)->orderBy('level');
    }
}
