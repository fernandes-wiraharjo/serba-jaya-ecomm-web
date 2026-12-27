<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use App\Support\ShippingSchedule;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

#[Group('Cart')]
class ShippingSlotController extends ApiController
{
    public function __construct(private ShippingSchedule $schedule) {}

    /**
     * List scheduled delivery days and hour slots.
     *
     * Requires the Sanctum bearer token and the API signature headers.
     * Days are today, tomorrow, and the day after in Jakarta time. A full slot, a slot that has already started, and every slot on a closed day stay in the list with `available` false. A closed day also returns `closed` true.
     */
    public function index(Request $request): JsonResponse
    {
        $buyer = $request->user();

        if (! $buyer instanceof User) {
            abort(401);
        }

        $cart = $buyer->cart;
        $days = [];

        foreach ($this->schedule->dates() as $date) {
            $slots = [];

            foreach ($this->schedule->slotsFor($date, $cart) as $slot) {
                $slots[] = [
                    /**
                     * @example "08:00"
                     */
                    'starts_at' => $slot['starts_at'],
                    /**
                     * @example "09:00"
                     */
                    'ends_at' => $slot['ends_at'],
                    /**
                     * @example "08.00–09.00"
                     */
                    'label' => $slot['label'],
                    /**
                     * @example 5
                     */
                    'capacity' => $slot['capacity'],
                    /**
                     * @example 5
                     */
                    'booked' => $slot['booked'],
                    /**
                     * @example 0
                     */
                    'remaining' => $slot['remaining'],
                    /**
                     * @example false
                     */
                    'available' => $slot['available'],
                ];
            }

            $closed = $this->schedule->isClosed($date);

            $days[] = [
                /**
                 * @example 2026-12-27
                 */
                'date' => $date,
                /**
                 * @example true
                 */
                'available' => ! $closed,
                /**
                 * @example false
                 */
                'closed' => $closed,
                /**
                 * @example null
                 */
                'closed_reason' => $this->schedule->closedReason($date),
                'slots' => $slots,
            ];
        }

        return $this->success(
            data: [
                /**
                 * @example 5
                 */
                'slot_capacity' => $this->schedule->capacity(),
                'days' => $days,
            ],
            message: 'Shipping slots retrieved.',
        );
    }
}
