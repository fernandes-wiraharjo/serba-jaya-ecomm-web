<?php

namespace App\Models;

use Database\Factories\GfPromotionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['gf_product_id', 'starts_on', 'ends_on', 'gf_unit_id', 'note', 'discount_percent_1', 'discount_percent_2', 'discount_percent_3', 'discount_amount'])]
class GfPromotion extends Model
{
    /** @use HasFactory<GfPromotionFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'gf_unit_id' => 0,
        'discount_percent_1' => 0,
        'discount_percent_2' => 0,
        'discount_percent_3' => 0,
        'discount_amount' => 0,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'gf_unit_id' => 'integer',
            'discount_percent_1' => 'integer',
            'discount_percent_2' => 'integer',
            'discount_percent_3' => 'integer',
            'discount_amount' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<GfProduct, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(GfProduct::class, 'gf_product_id');
    }

    /**
     * @return HasMany<GfPromotionPrice, $this>
     */
    public function prices(): HasMany
    {
        return $this->hasMany(GfPromotionPrice::class)->orderBy('level');
    }
}
