<?php

namespace App\Http\Controllers\Api;

use App\Enums\UserRole;
use App\Http\Requests\Api\CheckReferralCodeRequest;
use App\Models\ReferralCode;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

#[Group('Referral')]
class ReferralCodeController extends ApiController
{
    /**
     * Return the signed-in marketing user's share code.
     *
     * The code is created when an admin upgrades the user. This endpoint does not create one.
     */
    public function show(Request $request): JsonResponse
    {
        $code = ReferralCode::query()
            ->where('user_id', $request->user()?->id)
            ->first();

        if ($code === null) {
            return $this->error('A referral code has not been issued.', 404);
        }

        return $this->success(
            data: [
                /**
                 * @example K7MQ2P9
                 */
                'referral_code' => $code->code,
            ],
            message: 'Referral code retrieved.',
        );
    }

    /**
     * Check if a referral code can be used by user.
     */
    public function check(CheckReferralCodeRequest $request): JsonResponse
    {
        $code = ReferralCode::query()->with('user')->where('code', $request->validated('code'))->first();
        $valid = $code !== null
            && $code->user?->role === UserRole::Marketing
            && $code->user_id !== $request->user()?->id;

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
