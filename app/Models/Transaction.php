<?php

namespace App\Models;

use App\Enums\CartFulfillment;
use App\Enums\PaymentConfirmationDecision;
use App\Enums\ShippingMethod;
use App\Enums\TransactionStatus;
use Carbon\CarbonImmutable;
use Database\Factories\TransactionFactory;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Schema;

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
    'courier_name',
    'courier_phone',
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
     * Keep the stored deadline when MySQL would otherwise rewrite the timestamp on update.
     */
    protected static function booted(): void
    {
        static::updating(function (Transaction $transaction): void {
            if ($transaction->isDirty('payment_deadline_at') || $transaction->payment_deadline_at === null) {
                return;
            }

            $transaction->payment_deadline_at = $transaction->getRawOriginal('payment_deadline_at');
        });
    }

    public function createdAtInJakarta(): ?CarbonImmutable
    {
        return $this->jakartaTime($this->created_at);
    }

    public function paymentDeadlineInJakarta(): ?CarbonImmutable
    {
        return $this->jakartaTime($this->payment_deadline_at);
    }

    private function jakartaTime(mixed $time): ?CarbonImmutable
    {
        if (! $time instanceof DateTimeInterface) {
            return null;
        }

        return CarbonImmutable::parse($time)->timezone('Asia/Jakarta');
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
            if (! Schema::hasTable('transaction_payment_confirmations')) {
                return null;
            }

            $confirmation = $this->relationLoaded('latestPaymentConfirmation')
                ? $this->latestPaymentConfirmation
                : ($this->relationLoaded('paymentConfirmations')
                    ? $this->paymentConfirmations->first()
                    : $this->latestPaymentConfirmation()->first());

            return $confirmation?->payment_proof_url;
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

    /**
     * @return HasMany<TransactionPaymentConfirmation, $this>
     */
    public function paymentConfirmations(): HasMany
    {
        return $this->hasMany(TransactionPaymentConfirmation::class)->orderByDesc('id');
    }

    /**
     * @return HasOne<TransactionPaymentConfirmation, $this>
     */
    public function latestPaymentConfirmation(): HasOne
    {
        return $this->hasOne(TransactionPaymentConfirmation::class)->latestOfMany();
    }

    public function paymentRejectionReason(): ?string
    {
        if ($this->status !== TransactionStatus::PaymentRejected) {
            return null;
        }

        if (! Schema::hasTable('transaction_payment_confirmations')) {
            return null;
        }

        $confirmation = $this->relationLoaded('paymentConfirmations')
            ? $this->paymentConfirmations->first(
                fn (TransactionPaymentConfirmation $confirmation): bool => $confirmation->decision === PaymentConfirmationDecision::Rejected,
            )
            : $this->paymentConfirmations()
                ->where('decision', PaymentConfirmationDecision::Rejected)
                ->first();

        return $confirmation?->reason;
    }
}
