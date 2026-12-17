<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\Api\EmailRegistrationRequest;
use App\Models\User;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Group('SocialAuth')]
class EmailRegistrationController extends ApiController
{
    /**
     * Register or sign in with an email and name.
     *
     * The app reads the email and name itself and sends them here instead of a Google identity token. A new email creates an account. The same email returns a token for that account and leaves the saved name unchanged. Phone, birth date, and gender are saved afterward with [Update profile](/docs/api#/operations/user.profile.update).
     */
    public function store(EmailRegistrationRequest $request): JsonResponse
    {
        $email = $request->validated('email');
        $name = $request->validated('name');
        $deviceName = $request->validated('device_name');
        $user = $this->findOrCreateUser($email, $name);
        $tokenName = is_string($deviceName) && $deviceName !== '' ? $deviceName : 'mobile';

        return $this->success(
            data: [
                /**
                 * @example 1|s3rbaJayaExampleToken
                 */
                'token' => $user->createToken($tokenName)->plainTextToken,
                'user' => [
                    /**
                     * @example 770001
                     */
                    'id' => $user->id,
                    /**
                     * @example Buyer
                     */
                    'name' => $user->name,
                    /**
                     * @example buyer@example.com
                     */
                    'email' => $user->email,
                ],
            ],
            message: 'Signed in.',
        );
    }

    private function findOrCreateUser(string $email, string $name): User
    {
        try {
            return DB::transaction(function () use ($email, $name): User {
                $user = User::query()
                    ->whereRaw('lower(email) = ?', [$email])
                    ->lockForUpdate()
                    ->first();

                if ($user !== null) {
                    return $user;
                }

                return User::query()->create([
                    'name' => $name,
                    'email' => $email,
                    'password' => Str::password(),
                ]);
            });
        } catch (UniqueConstraintViolationException $exception) {
            $user = User::query()->whereRaw('lower(email) = ?', [$email])->first();

            if ($user instanceof User) {
                return $user;
            }

            throw $exception;
        }
    }
}
