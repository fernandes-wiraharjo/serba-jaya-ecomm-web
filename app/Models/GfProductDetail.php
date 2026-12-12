<?php

namespace App\Models;

use Database\Factories\GfProductDetailFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'gf_product_id',
    'description',
    'category',
    'kind',
    'weight',
    'member_price',
    'reward_points',
    'image_disk',
    'image_path',
])]
class GfProductDetail extends Model
{
    /** @use HasFactory<GfProductDetailFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'reward_points' => 0,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'member_price' => 'integer',
            'reward_points' => 'integer',
        ];
    }

    /**
     * Build the public URL for the stored product image.
     *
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
     * @return BelongsTo<GfProduct, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(GfProduct::class, 'gf_product_id');
    }
}
