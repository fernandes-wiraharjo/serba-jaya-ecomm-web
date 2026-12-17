<?php

namespace App\Models;

use Database\Factories\GfProductSalePriceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['gf_product_id', 'level', 'gf_unit_id', 'unit', 'per', 'currency', 'amount'])]
class GfProductSalePrice extends Model
{
    /** @use HasFactory<GfProductSalePriceFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'unit' => '',
        'per' => 1,
        'currency' => 1,
        'amount' => 0,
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
            'gf_unit_id' => 'integer',
            'per' => 'integer',
            'currency' => 'integer',
            'amount' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<GfProduct, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(GfProduct::class, 'gf_product_id');
    }
}
