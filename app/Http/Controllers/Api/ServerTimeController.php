<?php

namespace App\Http\Controllers\Api;

use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;

#[Group('Miscellaneous')]
class ServerTimeController extends ApiController
{
    /**
     * Get current server time.
     */
    public function show(): JsonResponse
    {
        $timezone = (string) config('app.timezone');
        $now = now()->timezone($timezone);

        return $this->success(
            data: [
                /**
                 * @example 2026-11-10T07:00:00+07:00
                 */
                'iso8601' => $now->toIso8601String(),
                /**
                 * @example Asia/Jakarta
                 */
                'timezone' => $timezone,
                /**
                 * @example +07:00
                 */
                'offset' => $now->format('P'),
                /**
                 * @example 1794268800
                 */
                'timestamp' => (int) $now->getTimestamp(),
            ],
            message: 'Server time retrieved.',
        );
    }
}
