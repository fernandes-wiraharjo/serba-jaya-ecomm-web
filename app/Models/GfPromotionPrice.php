<?php

namespace App\Models;

use Database\Factories\GfPromotionPriceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['gf_promotion_id', 'level', 'special_price', 'discount_percent_1', 'discount_percent_2', 'discount_percent_3'])]
class GfPromotionPrice extends Model
{
    /** @use HasFactory<GfPromotionPriceFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'special_price' => 0,
        'discount_percent_1' => 0,
        'discount_percent_2' => 0,
        'discount_percent_3' => 0,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'level' => 'integer',
            'special_price' => 'integer',
            'discount_percent_1' => 'integer',
            'discount_percent_2' => 'integer',
            'discount_percent_3' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<GfPromotion, $this>
     */
    public function promotion(): BelongsTo
    {
        return $this->belongsTo(GfPromotion::class, 'gf_promotion_id');
    }
}
