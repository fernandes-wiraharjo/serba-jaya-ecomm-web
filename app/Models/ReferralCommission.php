<?php

namespace App\Models;

use Database\Factories\ReferralCommissionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['user_id', 'balance', 'total_earned', 'total_payouts'])]
class ReferralCommission extends Model
{
    /** @use HasFactory<ReferralCommissionFactory> */
    use HasFactory;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'balance' => 0,
        'total_earned' => 0,
        'total_payouts' => 0,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'balance' => 'integer',
            'total_earned' => 'integer',
            'total_payouts' => 'integer',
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
     * @return HasMany<ReferralCommissionHistory, $this>
     */
    public function histories(): HasMany
    {
        return $this->hasMany(ReferralCommissionHistory::class);
    }

    /**
     * @return HasMany<ReferralPayoutHistory, $this>
     */
    public function payoutHistories(): HasMany
    {
        return $this->hasMany(ReferralPayoutHistory::class);
    }
}
