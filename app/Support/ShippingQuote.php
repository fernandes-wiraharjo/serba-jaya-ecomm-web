<?php

namespace App\Support;

use App\Enums\CartFulfillment;
use App\Enums\ShippingMethod;
use App\Models\Address;
use App\Models\Cart;
use App\Models\ShippingRate;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

class ShippingQuote
{
    public function __construct(private ShippingSchedule $schedule) {}

    /**
     * Straight-line ongkir for the cart, or a free store pickup.
     *
     * @return array{fulfillment: string|null, address_id: string|null, shipping_method: string|null, shipping_slot: array{id: string, date: string, starts_at: string, ends_at: string, label: string}|null, distance_km: float|null, shipping_cost: int, shipping_ready: bool, shipping_quotes: array{priority: int|null, scheduled: int|null}, shipping_unavailable_reason: string|null, pickup: array{address: string|null, latitude: float|null, longitude: float|null}, priority_available: bool}
     */
    public function forCart(?Cart $cart, User $user): array
    {
        $store = $this->store();
        $pickup = $this->pickup($store);
        $emptyQuotes = ['priority' => null, 'scheduled' => null];
        $priorityAvailable = $this->schedule->priorityAvailable();

        if (! $this->cartsHaveShippingColumns()) {
            return $this->result(null, null, null, null, null, 0, false, $emptyQuotes, null, $pickup, $priorityAvailable);
        }

        $fulfillment = $cart?->fulfillment;
        $method = $cart?->shipping_method;
        $address = $this->addressFor($cart, $user);
        $addressId = $address?->id;

        $quotes = $emptyQuotes;
        $distanceKm = null;
        $reason = null;

        if (! $this->storeHasCoordinates($store)) {
            $reason = 'store_location_missing';
        } elseif ($fulfillment !== CartFulfillment::Pickup && ! $address instanceof Address) {
            $reason = 'address_required';
        } elseif ($fulfillment !== CartFulfillment::Pickup && ($address->latitude === null || $address->longitude === null)) {
            $reason = 'address_coordinates_missing';
        } elseif ($address instanceof Address && $address->latitude !== null && $address->longitude !== null && $this->storeHasCoordinates($store)) {
            $distanceKm = round($this->kilometers(
                (float) $store->latitude,
                (float) $store->longitude,
                (float) $address->latitude,
                (float) $address->longitude,
            ), 2);
            $rate = $this->rateFor($distanceKm);

            if (! $rate instanceof ShippingRate) {
                if ($fulfillment !== CartFulfillment::Pickup) {
                    $reason = 'out_of_range';
                }
            } else {
                $quotes = [
                    'priority' => $rate->priority_price,
                    'scheduled' => $rate->scheduled_price,
                ];
            }
        }

        if ($fulfillment === CartFulfillment::Pickup) {
            $ready = is_string($pickup['address']) && $pickup['address'] !== '';

            return $this->result(
                $fulfillment->value,
                $addressId,
                null,
                null,
                $distanceKm,
                0,
                $ready,
                $quotes,
                $ready ? null : 'store_location_missing',
                $pickup,
                $priorityAvailable,
            );
        }

        $scheduledOn = $this->cartsHaveScheduleColumns() ? $cart?->scheduled_on?->toDateString() : null;
        $rawStartsAt = $this->cartsHaveScheduleColumns() ? $cart?->shipping_slot_starts_at : null;
        $slotStartsAt = $rawStartsAt !== null && $rawStartsAt !== ''
            ? substr((string) $rawStartsAt, 0, 5)
            : null;
        $slot = is_string($slotStartsAt) ? $this->schedule->slot($slotStartsAt) : null;
        $slotPayload = null;

        if ($fulfillment !== CartFulfillment::Delivery) {
            $reason ??= 'fulfillment_required';
        } elseif ($reason === null && ! $method instanceof ShippingMethod) {
            $reason = 'shipping_method_required';
        } elseif ($reason === null && $method === ShippingMethod::Priority && ! $priorityAvailable) {
            $reason = 'priority_closed';
        } elseif ($reason === null && $method === ShippingMethod::Scheduled) {
            $reason = $this->scheduleReason($cart, $slotStartsAt, $scheduledOn);

            if (is_array($slot) && is_string($scheduledOn) && $scheduledOn !== '') {
                $slotPayload = [
                    'id' => $this->schedule->scheduledSlotId($scheduledOn, $slot['starts_at']),
                    'date' => $scheduledOn,
                    'starts_at' => $slot['starts_at'],
                    'ends_at' => $slot['ends_at'],
                    'label' => $slot['label'],
                ];
            }
        }

        $shippingCost = 0;

        if ($fulfillment === CartFulfillment::Delivery && $reason === null && $method instanceof ShippingMethod) {
            $shippingCost = $method === ShippingMethod::Priority
                ? (int) $quotes['priority']
                : (int) $quotes['scheduled'];
        }

        return $this->result(
            $fulfillment?->value,
            $addressId,
            $method?->value,
            $method === ShippingMethod::Scheduled ? $slotPayload : null,
            $distanceKm,
            $shippingCost,
            $fulfillment === CartFulfillment::Delivery && $reason === null,
            $quotes,
            $reason,
            $pickup,
            $priorityAvailable,
        );
    }

    private function scheduleReason(?Cart $cart, ?string $startsAt, ?string $date): ?string
    {
        if (! is_string($date) || $date === '' || ! is_string($startsAt) || $startsAt === '') {
            return 'schedule_required';
        }

        return $this->schedule->rejection($cart, $startsAt, $date);
    }

    public function kilometers(float $fromLatitude, float $fromLongitude, float $toLatitude, float $toLongitude): float
    {
        $earthKm = 6371.0;
        $latitudeFrom = deg2rad($fromLatitude);
        $latitudeTo = deg2rad($toLatitude);
        $latitudeDelta = deg2rad($toLatitude - $fromLatitude);
        $longitudeDelta = deg2rad($toLongitude - $fromLongitude);

        $haversine = sin($latitudeDelta / 2) ** 2
            + cos($latitudeFrom) * cos($latitudeTo) * sin($longitudeDelta / 2) ** 2;

        return $earthKm * 2 * atan2(sqrt($haversine), sqrt(1 - $haversine));
    }

    public function cartsHaveShippingColumns(): bool
    {
        return Schema::hasColumn('carts', 'fulfillment')
            && Schema::hasColumn('carts', 'address_id')
            && Schema::hasColumn('carts', 'shipping_method');
    }

    public function cartsHaveScheduleColumns(): bool
    {
        return Schema::hasColumn('carts', 'scheduled_on')
            && Schema::hasColumn('carts', 'shipping_slot_starts_at');
    }

    private function store(): ?StoreSetting
    {
        if (! Schema::hasTable('store_settings')) {
            return null;
        }

        return StoreSetting::current();
    }

    private function storeHasCoordinates(?StoreSetting $store): bool
    {
        return $store instanceof StoreSetting
            && $store->latitude !== null
            && $store->longitude !== null;
    }

    /**
     * @return array{address: string|null, latitude: float|null, longitude: float|null}
     */
    private function pickup(?StoreSetting $store): array
    {
        return [
            'address' => $store?->address,
            'latitude' => $store?->latitude === null ? null : (float) $store->latitude,
            'longitude' => $store?->longitude === null ? null : (float) $store->longitude,
        ];
    }

    private function addressFor(?Cart $cart, User $user): ?Address
    {
        if ($cart instanceof Cart && is_string($cart->address_id) && $cart->address_id !== '') {
            $selected = Address::query()
                ->where('user_id', $user->id)
                ->whereKey($cart->address_id)
                ->first();

            if ($selected instanceof Address) {
                return $selected;
            }
        }

        return Address::query()
            ->where('user_id', $user->id)
            ->where('is_default', true)
            ->first();
    }

    private function rateFor(float $kilometers): ?ShippingRate
    {
        if (! Schema::hasTable('shipping_rates')) {
            return null;
        }

        return ShippingRate::query()
            ->ordered()
            ->where('min_km', '<=', $kilometers)
            ->where('max_km', '>=', $kilometers)
            ->first();
    }

    /**
     * @param  array{id: string, date: string, starts_at: string, ends_at: string, label: string}|null  $shippingSlot
     * @param  array{priority: int|null, scheduled: int|null}  $quotes
     * @param  array{address: string|null, latitude: float|null, longitude: float|null}  $pickup
     * @return array{fulfillment: string|null, address_id: string|null, shipping_method: string|null, shipping_slot: array{id: string, date: string, starts_at: string, ends_at: string, label: string}|null, distance_km: float|null, shipping_cost: int, shipping_ready: bool, shipping_quotes: array{priority: int|null, scheduled: int|null}, shipping_unavailable_reason: string|null, pickup: array{address: string|null, latitude: float|null, longitude: float|null}, priority_available: bool}
     */
    private function result(
        ?string $fulfillment,
        ?string $addressId,
        ?string $shippingMethod,
        ?array $shippingSlot,
        ?float $distanceKm,
        int $shippingCost,
        bool $shippingReady,
        array $quotes,
        ?string $reason,
        array $pickup,
        bool $priorityAvailable,
    ): array {
        return [
            'fulfillment' => $fulfillment,
            'address_id' => $addressId,
            'shipping_method' => $shippingMethod,
            'shipping_slot' => $shippingSlot,
            'distance_km' => $distanceKm,
            'shipping_cost' => $shippingCost,
            'shipping_ready' => $shippingReady,
            'shipping_quotes' => $quotes,
            'shipping_unavailable_reason' => $reason,
            'pickup' => $pickup,
            'priority_available' => $priorityAvailable,
        ];
    }
}
