<?php

namespace App\Models;

use App\Enums\VoucherApplyTo;
use App\Enums\VoucherValueType;
use Database\Factories\VoucherFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Table(key: 'code', keyType: 'string', incrementing: false)]
#[Fillable([
    'code',
    'description',
    'image_disk',
    'image_path',
    'apply_to',
    'value_type',
    'value',
    'max_amount',
    'min_purchase',
    'min_shipping_cost',
    'starts_on',
    'ends_on',
    'usage_limit',
    'used_count',
])]
class Voucher extends Model
{
    /** @use HasFactory<VoucherFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'used_count' => 0,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'apply_to' => VoucherApplyTo::class,
            'value_type' => VoucherValueType::class,
            'value' => 'integer',
            'max_amount' => 'integer',
            'min_purchase' => 'integer',
            'min_shipping_cost' => 'integer',
            'starts_on' => 'date',
            'ends_on' => 'date',
            'usage_limit' => 'integer',
            'used_count' => 'integer',
        ];
    }

    /**
     * @return Attribute<string|null, never>
     */
    protected function imageUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            $disk = $this->image_disk;
            $path = $this->image_path;

            if (! is_string($disk) || $disk === '' || ! is_string($path) || $path === '') {
                return null;
            }

            if (! is_array(config('filesystems.disks.'.$disk))) {
                return null;
            }

            return Storage::disk($disk)->url($path);
        });
    }

    /**
     * @return BelongsToMany<GfProduct, $this>
     */
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(
            GfProduct::class,
            'voucher_products',
            'voucher_code',
            'gf_product_id',
            'code',
            'id',
        )->withTimestamps();
    }

    /**
     * @return HasMany<VoucherCategory, $this>
     */
    public function categories(): HasMany
    {
        return $this->hasMany(VoucherCategory::class, 'voucher_code', 'code');
    }
}
