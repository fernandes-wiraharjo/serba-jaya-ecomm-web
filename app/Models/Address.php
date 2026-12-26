<?php

namespace App\Models;

use Database\Factories\AddressFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id',
    'label',
    'recipient_name',
    'phone',
    'province_kode',
    'city_kode',
    'district_kode',
    'village_kode',
    'postal_code',
    'address_line',
    'courier_note',
    'latitude',
    'longitude',
    'is_default',
])]
class Address extends Model
{
    /** @use HasFactory<AddressFactory> */
    use HasFactory, HasUlids;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_default' => false,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'is_default' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<Wilayah, $this>
     */
    public function province(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'province_kode', 'kode');
    }

    /**
     * @return BelongsTo<Wilayah, $this>
     */
    public function city(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'city_kode', 'kode');
    }

    /**
     * @return BelongsTo<Wilayah, $this>
     */
    public function district(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'district_kode', 'kode');
    }

    /**
     * @return BelongsTo<Wilayah, $this>
     */
    public function village(): BelongsTo
    {
        return $this->belongsTo(Wilayah::class, 'village_kode', 'kode');
    }
}
