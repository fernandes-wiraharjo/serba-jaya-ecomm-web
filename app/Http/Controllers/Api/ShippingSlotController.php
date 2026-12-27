<?php

namespace App\Http\Controllers\Api;

use App\Models\Cart;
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
     * Get the delivery schedule, including priority availability.
     *
     * Requires the Sanctum bearer token and the API signature headers.
     * `priority_available` is false when today is a closed day in Jakarta time. Pick `priority_id` or a slot `id` and send that value as `shipping_slot_id`. Days are today, tomorrow, and the day after. Hour slots are generated from the admin start and stop times. A full slot, a slot that has already started, and every slot on a closed day stay in the list with `available` false. A closed day also returns `closed` true.
     */
    public function index(Request $request): JsonResponse
    {
        $buyer = $request->user();

        if (! $buyer instanceof User) {
            abort(401);
        }

        return $this->success(
            data: $this->payload($buyer->cart),
            message: 'Delivery schedule retrieved.',
        );
    }

    /**
     * @return array{priority_id: string, priority_available: bool, delivery_starts_at: string, delivery_ends_at: string, slot_capacity: int, days: list<array{date: string, available: bool, closed: bool, closed_reason: string|null, slots: list<array{id: string, starts_at: string, ends_at: string, label: string, capacity: int, booked: int, remaining: int, available: bool}>}>}
     */
    private function payload(?Cart $cart): array
    {
        $days = [];

        foreach ($this->schedule->dates() as $date) {
            $days[] = $this->dayPayload($date, $cart);
        }

        return [
            /**
             * @example "priority"
             */
            'priority_id' => ShippingSchedule::PRIORITY_SLOT_ID,
            /**
             * @example true
             */
            'priority_available' => $this->schedule->priorityAvailable(),
            /**
             * @example "08:00"
             */
            'delivery_starts_at' => $this->schedule->deliveryStartsAt(),
            /**
             * @example "21:00"
             */
            'delivery_ends_at' => $this->schedule->deliveryEndsAt(),
            /**
             * @example 5
             */
            'slot_capacity' => $this->schedule->capacity(),
            'days' => $days,
        ];
    }

    /**
     * @return array{date: string, available: bool, closed: bool, closed_reason: string|null, slots: list<array{id: string, starts_at: string, ends_at: string, label: string, capacity: int, booked: int, remaining: int, available: bool}>}
     */
    private function dayPayload(string $date, ?Cart $cart): array
    {
        $closed = $this->schedule->isClosed($date);
        $slots = [];

        foreach ($this->schedule->slotsFor($date, $cart) as $slot) {
            $slots[] = $this->slotPayload($date, $slot);
        }

        return [
            /**
             * @example "2026-12-27"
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

    /**
     * @param  array{starts_at: string, ends_at: string, label: string, capacity: int, booked: int, remaining: int, available: bool}  $slot
     * @return array{id: string, starts_at: string, ends_at: string, label: string, capacity: int, booked: int, remaining: int, available: bool}
     */
    private function slotPayload(string $date, array $slot): array
    {
        return [
            /**
             * @example "scheduled_2612270800"
             */
            'id' => $this->schedule->scheduledSlotId($date, $slot['starts_at']),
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
            'capacity' => (int) $slot['capacity'],
            /**
             * @example 0
             */
            'booked' => (int) $slot['booked'],
            /**
             * @example 5
             */
            'remaining' => (int) $slot['remaining'],
            /**
             * @example true
             */
            'available' => (bool) $slot['available'],
        ];
    }
}
