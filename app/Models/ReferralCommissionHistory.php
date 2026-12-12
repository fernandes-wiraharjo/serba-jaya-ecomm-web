<?php

namespace App\Models;

use Database\Factories\ReferralCommissionHistoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['referral_commission_id', 'referral_id', 'referred_user_id', 'transaction_id', 'sale_amount', 'commission_amount'])]
class ReferralCommissionHistory extends Model
{
    /** @use HasFactory<ReferralCommissionHistoryFactory> */
    use HasFactory;

    protected $table = 'referral_commissions_history';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sale_amount' => 'integer',
            'commission_amount' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<ReferralCommission, $this>
     */
    public function referralCommission(): BelongsTo
    {
        return $this->belongsTo(ReferralCommission::class);
    }

    /**
     * @return BelongsTo<Referral, $this>
     */
    public function referral(): BelongsTo
    {
        return $this->belongsTo(Referral::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function referred(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_user_id');
    }
}
