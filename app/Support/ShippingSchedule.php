<?php

namespace App\Support;

use App\Enums\ShippingMethod;
use App\Enums\TransactionStatus;
use App\Models\Cart;
use App\Models\ShippingClosedDate;
use App\Models\ShippingSetting;
use App\Models\Transaction;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Schema;
use Throwable;

class ShippingSchedule
{
    public const int DAY_COUNT = 3;

    public const string PRIORITY_SLOT_ID = 'priority';

    public function shopNow(): CarbonImmutable
    {
        return CarbonImmutable::now('Asia/Jakarta');
    }

    /**
     * @return list<string>
     */
    public function dates(): array
    {
        $today = $this->shopNow()->startOfDay();

        return [
            $today->toDateString(),
            $today->addDay()->toDateString(),
            $today->addDays(2)->toDateString(),
        ];
    }

    public function capacity(): int
    {
        if (! Schema::hasTable('shipping_settings')) {
            return 5;
        }

        return ShippingSetting::capacity();
    }

    public function deliveryStartsAt(): string
    {
        if (! Schema::hasTable('shipping_settings')) {
            return '08:00';
        }

        return ShippingSetting::deliveryStartsAt();
    }

    public function deliveryEndsAt(): string
    {
        if (! Schema::hasTable('shipping_settings')) {
            return '21:00';
        }

        return ShippingSetting::deliveryEndsAt();
    }

    public function today(): string
    {
        return $this->shopNow()->toDateString();
    }

    public function isClosed(string $date): bool
    {
        return $this->closedDate($date) instanceof ShippingClosedDate;
    }

    public function closedReason(string $date): ?string
    {
        $closedDate = $this->closedDate($date);

        if (! $closedDate instanceof ShippingClosedDate) {
            return null;
        }

        $reason = $closedDate->reason;

        return is_string($reason) && $reason !== '' ? $reason : null;
    }

    public function priorityAvailable(): bool
    {
        return ! $this->isClosed($this->today());
    }

    public function scheduledSlotId(string $date, string $startsAt): string
    {
        return 'scheduled_'.CarbonImmutable::parse($date.' '.substr($startsAt, 0, 5), 'Asia/Jakarta')->format('ymdHi');
    }

    /**
     * @return array{shipping_method: string, scheduled_on: string|null, shipping_slot_starts_at: string|null}|null
     */
    public function parseSlotId(string $slotId): ?array
    {
        if ($slotId === self::PRIORITY_SLOT_ID) {
            return [
                'shipping_method' => ShippingMethod::Priority->value,
                'scheduled_on' => null,
                'shipping_slot_starts_at' => null,
            ];
        }

        if (preg_match('/^scheduled_(\d{10})$/', $slotId, $matches) !== 1) {
            return null;
        }

        try {
            $parsed = CarbonImmutable::createFromFormat('!ymdHi', $matches[1], 'Asia/Jakarta');
        } catch (Throwable) {
            return null;
        }

        if (! $parsed instanceof CarbonImmutable || $parsed->format('ymdHi') !== $matches[1]) {
            return null;
        }

        return [
            'shipping_method' => ShippingMethod::Scheduled->value,
            'scheduled_on' => $parsed->toDateString(),
            'shipping_slot_starts_at' => $parsed->format('H:i'),
        ];
    }

    /**
     * Hourly slots generated from the delivery start and stop times.
     *
     * @return list<array{starts_at: string, ends_at: string, label: string}>
     */
    public function generatedSlots(): array
    {
        $cursor = CarbonImmutable::parse('2000-01-01 '.$this->deliveryStartsAt());
        $end = CarbonImmutable::parse('2000-01-01 '.$this->deliveryEndsAt());
        $slots = [];

        while ($cursor->addHour()->lessThanOrEqualTo($end)) {
            $next = $cursor->addHour();
            $startsAt = $cursor->format('H:i');
            $endsAt = $next->format('H:i');

            $slots[] = [
                'starts_at' => $startsAt,
                'ends_at' => $endsAt,
                'label' => $this->label($startsAt, $endsAt),
            ];

            $cursor = $next;
        }

        return $slots;
    }

    /**
     * @return array{starts_at: string, ends_at: string, label: string}|null
     */
    public function slot(string $startsAt): ?array
    {
        $startsAt = substr($startsAt, 0, 5);

        foreach ($this->generatedSlots() as $slot) {
            if ($slot['starts_at'] === $startsAt) {
                return $slot;
            }
        }

        return null;
    }

    /**
     * Slots for one delivery date. Full, started, and closed-day slots stay in the list with available false.
     *
     * @return list<array{starts_at: string, ends_at: string, label: string, capacity: int, booked: int, remaining: int, available: bool}>
     */
    public function slotsFor(string $date, ?Cart $cart = null): array
    {
        $capacity = $this->capacity();
        $booked = $this->bookedCounts($date, $cart);
        $closed = $this->isClosed($date);
        $slots = [];

        foreach ($this->generatedSlots() as $slot) {
            $taken = $booked[$slot['starts_at']] ?? 0;
            $remaining = max(0, $capacity - $taken);

            $slots[] = [
                'starts_at' => $slot['starts_at'],
                'ends_at' => $slot['ends_at'],
                'label' => $slot['label'],
                'capacity' => $capacity,
                'booked' => $taken,
                'remaining' => $remaining,
                'available' => ! $closed && ! $this->hasStarted($slot['starts_at'], $date) && $remaining > 0,
            ];
        }

        return $slots;
    }

    public function hasStarted(string $startsAt, string $date): bool
    {
        return $this->shopNow()->greaterThanOrEqualTo(
            CarbonImmutable::parse($date.' '.substr($startsAt, 0, 5), 'Asia/Jakarta'),
        );
    }

    public function rejection(?Cart $cart, string $startsAt, string $date): ?string
    {
        if ($this->slot($startsAt) === null) {
            return 'slot_inactive';
        }

        if (! in_array($date, $this->dates(), true)) {
            return 'schedule_date_invalid';
        }

        if ($this->isClosed($date)) {
            return 'store_closed';
        }

        if ($this->hasStarted($startsAt, $date)) {
            return 'slot_started';
        }

        $taken = $this->bookedCounts($date, $cart)[substr($startsAt, 0, 5)] ?? 0;

        if ($taken >= $this->capacity()) {
            return 'slot_full';
        }

        return null;
    }

    public function label(string $startsAt, string $endsAt): string
    {
        return str_replace(':', '.', substr($startsAt, 0, 5)).'–'.str_replace(':', '.', substr($endsAt, 0, 5));
    }

    /**
     * @var array<string, ShippingClosedDate|null>
     */
    private array $closedDates = [];

    private function closedDate(string $date): ?ShippingClosedDate
    {
        if (array_key_exists($date, $this->closedDates)) {
            return $this->closedDates[$date];
        }

        if (! Schema::hasTable('shipping_closed_dates')) {
            return $this->closedDates[$date] = null;
        }

        $closedDate = ShippingClosedDate::query()
            ->whereDate('closed_on', $date)
            ->first();

        return $this->closedDates[$date] = $closedDate;
    }

    /**
     * @return array<string, int>
     */
    private function bookedCounts(string $date, ?Cart $cart): array
    {
        if (! Schema::hasColumn('carts', 'shipping_slot_starts_at') || ! Schema::hasColumn('carts', 'scheduled_on')) {
            return [];
        }

        $counts = [];

        Cart::query()
            ->whereDate('scheduled_on', $date)
            ->whereNotNull('shipping_slot_starts_at')
            ->when($cart instanceof Cart, fn ($query) => $query->whereKeyNot($cart->id))
            ->get(['shipping_slot_starts_at'])
            ->each(function (Cart $held) use (&$counts): void {
                $startsAt = substr((string) $held->shipping_slot_starts_at, 0, 5);
                $counts[$startsAt] = ($counts[$startsAt] ?? 0) + 1;
            });

        if (Schema::hasTable('transactions')) {
            Transaction::query()
                ->whereDate('scheduled_on', $date)
                ->whereNotNull('shipping_slot_starts_at')
                ->whereIn('status', [
                    TransactionStatus::PendingPayment,
                    TransactionStatus::PendingConfirmation,
                    TransactionStatus::PaymentRejected,
                    TransactionStatus::PaymentConfirmed,
                    TransactionStatus::Shipped,
                    TransactionStatus::ReadyForPickup,
                    TransactionStatus::Finished,
                ])
                ->get(['shipping_slot_starts_at'])
                ->each(function (Transaction $held) use (&$counts): void {
                    $startsAt = substr((string) $held->shipping_slot_starts_at, 0, 5);
                    $counts[$startsAt] = ($counts[$startsAt] ?? 0) + 1;
                });
        }

        return $counts;
    }

    public function paymentDeadline(?string $scheduledOn, ?string $startsAt): CarbonImmutable
    {
        $oneHour = $this->shopNow()->addHour();

        if (! is_string($scheduledOn) || $scheduledOn === '' || ! is_string($startsAt) || $startsAt === '') {
            return $oneHour;
        }

        $slotStart = CarbonImmutable::parse($scheduledOn.' '.substr($startsAt, 0, 5), 'Asia/Jakarta');

        return $slotStart->lessThan($oneHour) ? $slotStart : $oneHour;
    }
}
