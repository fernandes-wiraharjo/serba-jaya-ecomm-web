<?php

namespace App\Models;

use App\Enums\CartFulfillment;
use App\Enums\ShippingMethod;
use App\Enums\TransactionStatus;
use Database\Factories\TransactionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'user_id',
    'order_number',
    'status',
    'fulfillment',
    'shipping_method',
    'scheduled_on',
    'shipping_slot_starts_at',
    'recipient_name',
    'recipient_phone',
    'shipping_address',
    'courier_note',
    'latitude',
    'longitude',
    'pickup_address',
    'distance_km',
    'merchandise_total',
    'shipping_cost',
    'coupon_code',
    'discount_amount',
    'discount_applied_to',
    'reward_points_used',
    'reward_discount',
    'payable_amount',
    'payment_deadline_at',
    'payment_proof_disk',
    'payment_proof_path',
])]
class Transaction extends Model
{
    /** @use HasFactory<TransactionFactory> */
    use HasFactory;

    /**
     * Buyer-facing URLs use the order number, not the internal id.
     */
    public function getRouteKeyName(): string
    {
        return 'order_number';
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => TransactionStatus::class,
            'fulfillment' => CartFulfillment::class,
            'shipping_method' => ShippingMethod::class,
            'scheduled_on' => 'date:Y-m-d',
            'latitude' => 'float',
            'longitude' => 'float',
            'distance_km' => 'float',
            'merchandise_total' => 'integer',
            'shipping_cost' => 'integer',
            'discount_amount' => 'integer',
            'reward_points_used' => 'integer',
            'reward_discount' => 'integer',
            'payable_amount' => 'integer',
            'payment_deadline_at' => 'datetime',
        ];
    }

    /**
     * @return Attribute<string|null, never>
     */
    protected function paymentProofUrl(): Attribute
    {
        return Attribute::get(function (): ?string {
            $disk = $this->payment_proof_disk;
            $path = $this->payment_proof_path;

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
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return HasMany<TransactionItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(TransactionItem::class)->orderBy('id');
    }
}
