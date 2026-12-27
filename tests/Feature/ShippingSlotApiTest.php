<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Cart;
use App\Models\ShippingClosedDate;
use App\Models\ShippingRate;
use App\Models\ShippingSetting;
use App\Models\StoreSetting;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ShippingSlotApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_shipping_slots_return_401_when_the_buyer_is_not_signed_in(): void
    {
        $this->signedApi('GET', route('api.user.cart.shipping.slots'))
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Unauthenticated.');
    }

    public function test_buyer_sees_three_days_of_hourly_slots(): void
    {
        $this->travelTo('2026-12-26 03:00:00');
        ShippingSetting::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->signedApi('GET', route('api.user.cart.shipping.slots'))
            ->assertOk()
            ->assertJsonPath('message', 'Delivery schedule retrieved.')
            ->assertJsonPath('data.priority_id', 'priority')
            ->assertJsonPath('data.priority_available', true)
            ->assertJsonPath('data.delivery_starts_at', '08:00')
            ->assertJsonPath('data.delivery_ends_at', '21:00')
            ->assertJsonPath('data.slot_capacity', 5)
            ->assertJsonCount(3, 'data.days')
            ->assertJsonPath('data.days.0.date', '2026-12-26')
            ->assertJsonPath('data.days.1.date', '2026-12-27')
            ->assertJsonPath('data.days.1.closed', false)
            ->assertJsonPath('data.days.1.available', true)
            ->assertJsonPath('data.days.2.date', '2026-12-28')
            ->assertJsonCount(13, 'data.days.1.slots')
            ->assertJsonPath('data.days.1.slots.0.id', 'scheduled_2612270800')
            ->assertJsonPath('data.days.1.slots.0.starts_at', '08:00')
            ->assertJsonPath('data.days.1.slots.0.ends_at', '09:00')
            ->assertJsonPath('data.days.1.slots.0.label', '08.00–09.00')
            ->assertJsonPath('data.days.1.slots.0.available', true)
            ->assertJsonPath('data.days.1.slots.12.starts_at', '20:00')
            ->assertJsonPath('data.days.1.slots.12.id', 'scheduled_2612272000');
    }

    public function test_delivery_schedule_marks_priority_unavailable_when_today_is_closed(): void
    {
        $this->travelTo('2026-12-26 03:00:00');
        ShippingSetting::factory()->create();
        ShippingClosedDate::factory()->create([
            'closed_on' => '2026-12-26',
            'reason' => 'Toko tutup',
        ]);
        Sanctum::actingAs(User::factory()->create());

        $this->signedApi('GET', route('api.user.cart.shipping.slots'))
            ->assertOk()
            ->assertJsonPath('data.priority_available', false)
            ->assertJsonPath('data.days.0.date', '2026-12-26')
            ->assertJsonPath('data.days.0.closed', true)
            ->assertJsonPath('data.days.0.closed_reason', 'Toko tutup')
            ->assertJsonPath('data.days.0.available', false);
    }

    public function test_slots_follow_the_configured_delivery_window(): void
    {
        $this->travelTo('2026-12-26 03:00:00');
        ShippingSetting::factory()->create([
            'delivery_starts_at' => '09:00:00',
            'delivery_ends_at' => '12:00:00',
        ]);
        Sanctum::actingAs(User::factory()->create());

        $this->signedApi('GET', route('api.user.cart.shipping.slots'))
            ->assertOk()
            ->assertJsonCount(3, 'data.days.1.slots')
            ->assertJsonPath('data.days.1.slots.0.starts_at', '09:00')
            ->assertJsonPath('data.days.1.slots.0.ends_at', '10:00')
            ->assertJsonPath('data.days.1.slots.2.starts_at', '11:00')
            ->assertJsonPath('data.days.1.slots.2.ends_at', '12:00');
    }

    public function test_a_full_slot_stays_listed_with_available_false(): void
    {
        $this->travelTo('2026-12-26 03:00:00');
        ShippingSetting::factory()->create(['slot_capacity' => 1]);
        Cart::factory()->create([
            'scheduled_on' => '2026-12-27',
            'shipping_slot_starts_at' => '10:00:00',
        ]);
        Sanctum::actingAs(User::factory()->create());

        $this->signedApi('GET', route('api.user.cart.shipping.slots'))
            ->assertOk()
            ->assertJsonPath('data.days.1.slots.2.starts_at', '10:00')
            ->assertJsonPath('data.days.1.slots.2.booked', 1)
            ->assertJsonPath('data.days.1.slots.2.remaining', 0)
            ->assertJsonPath('data.days.1.slots.2.available', false);
    }

    public function test_a_shipped_order_still_occupies_its_delivery_slot(): void
    {
        $this->travelTo('2026-12-26 03:00:00');
        ShippingSetting::factory()->create(['slot_capacity' => 1]);
        Transaction::factory()->shipped()->create([
            'scheduled_on' => '2026-12-27',
            'shipping_slot_starts_at' => '10:00:00',
            'shipping_method' => 'scheduled',
        ]);
        Sanctum::actingAs(User::factory()->create());

        $this->signedApi('GET', route('api.user.cart.shipping.slots'))
            ->assertOk()
            ->assertJsonPath('data.days.1.slots.2.starts_at', '10:00')
            ->assertJsonPath('data.days.1.slots.2.booked', 1)
            ->assertJsonPath('data.days.1.slots.2.remaining', 0)
            ->assertJsonPath('data.days.1.slots.2.available', false);
    }

    public function test_a_started_slot_today_stays_listed_with_available_false(): void
    {
        $this->travelTo('2026-12-26 03:30:00');
        ShippingSetting::factory()->create();
        Sanctum::actingAs(User::factory()->create());

        $this->signedApi('GET', route('api.user.cart.shipping.slots'))
            ->assertOk()
            ->assertJsonPath('data.days.0.slots.2.starts_at', '10:00')
            ->assertJsonPath('data.days.0.slots.2.available', false)
            ->assertJsonPath('data.days.0.slots.3.starts_at', '11:00')
            ->assertJsonPath('data.days.0.slots.3.available', true);
    }

    public function test_scheduled_delivery_returns_422_when_the_slot_is_full(): void
    {
        $this->travelTo('2026-12-26 03:00:00');
        $buyer = User::factory()->create();
        StoreSetting::factory()->create();
        ShippingRate::factory()->create();
        ShippingSetting::factory()->create(['slot_capacity' => 1]);
        Address::factory()->preferred()->create([
            'user_id' => $buyer->id,
        ]);
        Cart::factory()->create([
            'scheduled_on' => '2026-12-27',
            'shipping_slot_starts_at' => '10:00:00',
        ]);
        Sanctum::actingAs($buyer);

        $this->signedApi('POST', route('api.user.cart.shipping'), [
            'fulfillment' => 'delivery',
            'shipping_slot_id' => 'scheduled_2612271000',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.shipping_slot_id.0', 'This shipping slot is full.');
    }

    public function test_scheduled_delivery_returns_422_when_the_slot_is_missing(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->signedApi('POST', route('api.user.cart.shipping'), [
            'fulfillment' => 'delivery',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.shipping_slot_id.0', 'The shipping slot is required.');
    }
}
