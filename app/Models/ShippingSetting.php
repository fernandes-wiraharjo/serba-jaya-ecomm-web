<?php

namespace App\Models;

use Database\Factories\ShippingSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'delivery_starts_at',
    'delivery_ends_at',
    'slot_capacity',
])]
class ShippingSetting extends Model
{
    /** @use HasFactory<ShippingSettingFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'delivery_starts_at' => '08:00:00',
        'delivery_ends_at' => '21:00:00',
        'slot_capacity' => 5,
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'slot_capacity' => 'integer',
        ];
    }

    public static function current(): ?self
    {
        return static::query()->orderBy('id')->first();
    }

    public static function capacity(): int
    {
        return max(1, (int) (static::current()?->slot_capacity ?? 5));
    }

    public static function deliveryStartsAt(): string
    {
        return static::clock(static::current()?->delivery_starts_at, '08:00');
    }

    public static function deliveryEndsAt(): string
    {
        return static::clock(static::current()?->delivery_ends_at, '21:00');
    }

    public static function clock(mixed $time, string $fallback): string
    {
        $value = substr((string) $time, 0, 5);

        return preg_match('/^\d{2}:\d{2}$/', $value) === 1 ? $value : $fallback;
    }
}
