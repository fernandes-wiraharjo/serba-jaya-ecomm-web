<?php

namespace App\Models;

use Database\Factories\GfProductPromoPriceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['gf_product_id', 'level', 'amount', 'starts_on', 'ends_on'])]
class GfProductPromoPrice extends Model
{
    /** @use HasFactory<GfProductPromoPriceFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'level' => 'integer',
            'amount' => 'integer',
            'starts_on' => 'date',
            'ends_on' => 'date',
        ];
    }

    /**
     * Shop calendar date. Promo windows follow Jakarta, not the UTC app timezone.
     */
    public static function shopToday(): string
    {
        return now('Asia/Jakarta')->toDateString();
    }

    /**
     * A promo with no dates runs until it is removed. A dated promo runs on both endpoints.
     */
    public function isActive(): bool
    {
        $today = self::shopToday();
        $starts = $this->starts_on?->toDateString();
        $ends = $this->ends_on?->toDateString();

        return ($starts === null || $starts <= $today)
            && ($ends === null || $ends >= $today);
    }

    /**
     * Limit the query to promos that apply on the shop's current date.
     *
     * @param  Builder<GfProductPromoPrice>  $query
     * @return Builder<GfProductPromoPrice>
     */
    #[Scope]
    protected function inEffect(Builder $query): Builder
    {
        $today = self::shopToday();

        return $query
            ->where(fn (Builder $query) => $query->whereNull('starts_on')->orWhere('starts_on', '<=', $today))
            ->where(fn (Builder $query) => $query->whereNull('ends_on')->orWhere('ends_on', '>=', $today));
    }

    /**
     * @return BelongsTo<GfProduct, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(GfProduct::class, 'gf_product_id');
    }
}
