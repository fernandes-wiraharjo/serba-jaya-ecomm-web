<?php

namespace App\Models;

use Database\Factories\ReferralPayoutHistoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['referral_commission_id', 'amount', 'paid_at'])]
class ReferralPayoutHistory extends Model
{
    /** @use HasFactory<ReferralPayoutHistoryFactory> */
    use HasFactory;

    protected $table = 'referral_payouts_history';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'paid_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ReferralCommission, $this>
     */
    public function referralCommission(): BelongsTo
    {
        return $this->belongsTo(ReferralCommission::class);
    }
}
