<?php

namespace App\Http\Controllers\Api;

use App\Enums\Gender;
use App\Enums\UserRole;
use App\Http\Requests\Api\UpdateProfileRequest;
use App\Models\Referral;
use App\Models\ReferralCode;
use App\Models\User;
use App\Support\ProfilePhoto;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

#[Group('Users')]
class ProfileController extends ApiController
{
    /**
     * Return the signed-in user's profile.
     *
     * Requires the Sanctum bearer token and the API signature headers.
     * birth_date is a date, Y-m-d. role is reguler, membership, or marketing.
     */
    public function show(Request $request): JsonResponse
    {
        return $this->success($request->user());
    }

    /**
     * Update the signed-in user's profile.
     *
     * Requires the Sanctum bearer token and the API signature headers.
     * **`profile_photo` is not part of the signature.** Exclude the file from the signed payload. Sign only the text fields. Optional referral_code is another member's code.
     * The response referral_code is this account's share code when an admin has issued one.
     */
    public function update(UpdateProfileRequest $request, ProfilePhoto $profilePhoto): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $photo = $request->hasFile('profile_photo')
            ? $profilePhoto->store($request->file('profile_photo'), $user)
            : null;

        try {
            DB::transaction(function () use ($request, $user, $photo): void {
                $user->fill([
                    'name' => $request->validated('name'),
                    'phone' => $request->validated('phone'),
                    'birth_date' => $request->validated('birth_date'),
                    'gender' => $request->validated('gender'),
                ]);

                if ($photo !== null) {
                    $user->profile_photo_disk = $photo['disk'];
                    $user->profile_photo_path = $photo['path'];
                }

                $user->save();

                $this->applyReferral($user, $request->validated('referral_code'));
            });
        } catch (UniqueConstraintViolationException) {
            return $this->error('The phone number has already been taken.', 422, [
                'phone' => ['The phone number has already been taken.'],
            ]);
        }

        $user->refresh();
        $user->load('referralCode');

        return $this->success(
            data: $this->profile($user),
            message: 'Profile updated.',
        );
    }

    private function applyReferral(User $user, mixed $code): void
    {
        if (! is_string($code) || $code === '') {
            return;
        }

        $referralCode = ReferralCode::query()->with('user')->where('code', $code)->first();

        if (
            $referralCode === null
            || $referralCode->user_id === $user->id
            || $referralCode->user?->role !== UserRole::Marketing
        ) {
            return;
        }

        Referral::query()->firstOrCreate(
            ['referred_user_id' => $user->id],
            [
                'referral_code_id' => $referralCode->id,
                'referrer_user_id' => $referralCode->user_id,
            ],
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function profile(User $user): array
    {
        $gender = $user->gender;

        return [
            /**
             * @example 770001
             */
            'id' => (int) $user->id,
            /**
             * @example Buyer
             */
            'name' => $user->name,
            /**
             * @example buyer@example.com
             */
            'email' => $user->email,
            /**
             * @example 6281234567890
             */
            'phone' => $user->phone,
            /**
             * @example 1994-08-17
             */
            'birth_date' => $user->birth_date?->toDateString(),
            /**
             * @example female
             */
            'gender' => $gender instanceof Gender ? $gender->value : null,
            /**
             * @example http://localhost/storage/images/profile-picture/770001/photo.webp
             */
            'profile_photo_url' => $user->profile_photo_url,
            /**
             * @example K7MQ2P9
             */
            'referral_code' => $user->referralCode?->code,
        ];
    }
}
