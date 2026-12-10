<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\CheckReferralCodeRequest;
use App\Models\ReferralCode;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReferralCodeController extends ApiController
{
    /**
     * Return the signed-in user's share code, creating one when they do not have one yet.
     */
    public function show(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return $this->success(
            data: [
                /**
                 * @example K7MQ2P9
                 */
                'referral_code' => ReferralCode::issueFor($user)->code,
            ],
            message: 'Referral code retrieved.',
        );
    }

    /**
     * Check if a referral code can be used by user.
     */
    public function check(CheckReferralCodeRequest $request): JsonResponse
    {
        $code = ReferralCode::query()->where('code', $request->validated('code'))->first();
        $valid = $code !== null && $code->user_id !== $request->user()?->id;

        return $this->success(
            data: [
                /**
                 * @example true
                 */
                'valid' => $valid,
            ],
            message: $valid ? 'Referral code is valid.' : 'Referral code is invalid.',
        );
    }
}
