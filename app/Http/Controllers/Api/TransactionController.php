<?php

namespace App\Http\Controllers\Api;

/**
 * Purchase recording is not implemented yet.
 *
 * When a transaction API is added, a completed purchase by a referred member
 * must insert a referral_commissions_history row for 1% of the sale and add
 * that amount to referral_commissions.balance and total_earned. Amounts are
 * whole rupiah. Create the balance row for the marketing user when it does
 * not exist. Store transaction_id on the history row so the same purchase is
 * not commissioned twice. The buyer must already be a member. A later payout
 * inserts a referral_payouts_history row, increases total_payouts, and
 * decreases balance. total_earned does not change on payout.
 */
class TransactionController extends ApiController {}
