<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\ShippingClosedDate;
use App\Models\ShippingRate;
use App\Models\ShippingSetting;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ShippingClosedDateApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_closed_day_stays_listed_with_slots_available_false(): void
    {
        $this->travelTo('2026-12-26 03:00:00');
        ShippingSetting::factory()->create();
        ShippingClosedDate::factory()->create([
            'closed_on' => '2026-12-27',
            'reason' => 'Natal',
        ]);
        Sanctum::actingAs(User::factory()->create());

        $this->signedApi('GET', route('api.user.cart.shipping.slots'))
            ->assertOk()
            ->assertJsonPath('data.days.1.date', '2026-12-27')
            ->assertJsonPath('data.days.1.available', false)
            ->assertJsonPath('data.days.1.closed', true)
            ->assertJsonPath('data.days.1.closed_reason', 'Natal')
            ->assertJsonPath('data.days.1.slots.0.starts_at', '08:00')
            ->assertJsonPath('data.days.1.slots.0.available', false)
            ->assertJsonPath('data.days.0.closed', false)
            ->assertJsonPath('data.days.2.date', '2026-12-28')
            ->assertJsonPath('data.days.2.closed', false)
            ->assertJsonPath('data.days.2.slots.0.available', true);
    }

    public function test_scheduled_delivery_returns_422_when_the_date_is_closed(): void
    {
        $this->travelTo('2026-12-26 03:00:00');
        $buyer = User::factory()->create();
        StoreSetting::factory()->create();
        ShippingRate::factory()->create();
        ShippingSetting::factory()->create();
        ShippingClosedDate::factory()->create([
            'closed_on' => '2026-12-27',
        ]);
        Address::factory()->preferred()->create([
            'user_id' => $buyer->id,
        ]);
        Sanctum::actingAs($buyer);

        $this->signedApi('POST', route('api.user.cart.shipping'), [
            'fulfillment' => 'delivery',
            'shipping_method' => 'scheduled',
            'scheduled_on' => '2026-12-27',
            'shipping_slot_starts_at' => '10:00',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.scheduled_on.0', 'The store is closed on the selected delivery date.');
    }

    public function test_priority_delivery_returns_422_when_today_is_closed(): void
    {
        $this->travelTo('2026-12-26 03:00:00');
        $buyer = User::factory()->create();
        StoreSetting::factory()->create();
        ShippingRate::factory()->create();
        ShippingClosedDate::factory()->create([
            'closed_on' => '2026-12-26',
            'reason' => 'Toko tutup',
        ]);
        Address::factory()->preferred()->create([
            'user_id' => $buyer->id,
        ]);
        Sanctum::actingAs($buyer);

        $this->signedApi('POST', route('api.user.cart.shipping'), [
            'fulfillment' => 'delivery',
            'shipping_method' => 'priority',
        ])
            ->assertUnprocessable()
            ->assertJsonPath('errors.shipping_method.0', 'Priority delivery is unavailable because the store is closed today.');
    }

    public function test_cart_marks_priority_unavailable_when_today_is_closed(): void
    {
        $this->travelTo('2026-12-26 03:00:00');
        ShippingClosedDate::factory()->create([
            'closed_on' => '2026-12-26',
        ]);
        Sanctum::actingAs(User::factory()->create());

        $this->signedApi('GET', route('api.user.cart'))
            ->assertOk()
            ->assertJsonPath('data.priority_available', false);
    }

    public function test_priority_delivery_stays_available_when_only_tomorrow_is_closed(): void
    {
        $this->travelTo('2026-12-26 03:00:00');
        $buyer = User::factory()->create();
        StoreSetting::factory()->create();
        ShippingRate::factory()->create();
        ShippingClosedDate::factory()->create([
            'closed_on' => '2026-12-27',
        ]);
        Address::factory()->preferred()->create([
            'user_id' => $buyer->id,
        ]);
        Sanctum::actingAs($buyer);

        $this->signedApi('POST', route('api.user.cart.shipping'), [
            'fulfillment' => 'delivery',
            'shipping_method' => 'priority',
        ])
            ->assertOk()
            ->assertJsonPath('data.shipping_method', 'priority')
            ->assertJsonPath('data.priority_available', true)
            ->assertJsonPath('data.shipping_ready', true);
    }
}
