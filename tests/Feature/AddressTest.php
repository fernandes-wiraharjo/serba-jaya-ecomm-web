<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\User;
use App\Models\Wilayah;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AddressTest extends TestCase
{
    use RefreshDatabase;

    public function test_addresses_return_401_when_the_buyer_is_not_signed_in(): void
    {
        $this->signedApi('GET', route('api.user.addresses'))
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Unauthenticated.');

        $this->signedApi('POST', route('api.user.addresses.store'), [])
            ->assertUnauthorized();

        $this->signedApi('POST', route('api.user.addresses.update'), ['id' => '01ARZ3NDEKTSV4RRFFQ69G5FAV'])
            ->assertUnauthorized();

        $this->signedApi('POST', route('api.user.addresses.default'), ['id' => '01ARZ3NDEKTSV4RRFFQ69G5FAV'])
            ->assertUnauthorized();

        $this->signedApi('POST', route('api.user.addresses.delete'), ['id' => '01ARZ3NDEKTSV4RRFFQ69G5FAV'])
            ->assertUnauthorized();

        $this->signedApi('GET', route('api.user.wilayah'))
            ->assertUnauthorized();
    }

    public function test_store_returns_422_when_required_address_fields_are_missing(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->signedApi('POST', route('api.user.addresses.store'), [])
            ->assertUnprocessable()
            ->assertJsonPath('errors.label.0', 'The address label is required.')
            ->assertJsonPath('errors.recipient_name.0', 'The recipient name is required.')
            ->assertJsonPath('errors.phone.0', 'The phone number is required.')
            ->assertJsonPath('errors.province_kode.0', 'The province is required.')
            ->assertJsonPath('errors.city_kode.0', 'The city is required.')
            ->assertJsonPath('errors.district_kode.0', 'The district is required.')
            ->assertJsonPath('errors.village_kode.0', 'The village is required.')
            ->assertJsonPath('errors.postal_code.0', 'The postal code is required.')
            ->assertJsonPath('errors.address_line.0', 'The street address is required.');
    }

    public function test_first_address_is_the_default_and_the_phone_is_normalized(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->pontianak(activeVillage: true);

        $response = $this->signedApi('POST', route('api.user.addresses.store'), $this->payload([
            'phone' => '+62 812-3456-7890',
            'is_default' => false,
        ]));

        $response->assertOk()
            ->assertJsonPath('message', 'Address saved.')
            ->assertJsonPath('data.label', 'Rumah')
            ->assertJsonPath('data.recipient_name', 'Nadia Putri')
            ->assertJsonPath('data.phone', '6281234567890')
            ->assertJsonPath('data.province.kode', '61')
            ->assertJsonPath('data.province.nama', 'Kalimantan Barat')
            ->assertJsonPath('data.city.nama', 'Kota Pontianak')
            ->assertJsonPath('data.district.nama', 'Pontianak Selatan')
            ->assertJsonPath('data.village.nama', 'Benuamelayu Laut')
            ->assertJsonPath('data.postal_code', '78121')
            ->assertJsonPath('data.is_default', true)
            ->assertJsonPath('data.full_address', 'Jl. Melati No. 12, Kel. Benuamelayu Laut, Kec. Pontianak Selatan, Kota Pontianak, Kalimantan Barat 78121');

        $this->assertDatabaseHas('addresses', [
            'phone' => '6281234567890',
            'is_default' => true,
        ]);
    }

    public function test_a_later_address_stays_secondary_until_it_is_chosen_as_default(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $this->pontianak(activeVillage: true);
        $first = Address::factory()->preferred()->for($user)->create([
            'label' => 'Rumah',
        ]);

        $created = $this->signedApi('POST', route('api.user.addresses.store'), $this->payload([
            'label' => 'Kantor',
        ]));

        $created->assertOk()
            ->assertJsonPath('data.label', 'Kantor')
            ->assertJsonPath('data.is_default', false);

        $this->assertDatabaseHas('addresses', ['id' => $first->id, 'is_default' => true]);

        $secondId = $created->json('data.id');

        $this->signedApi('POST', route('api.user.addresses.default'), ['id' => $secondId])
            ->assertOk()
            ->assertJsonPath('message', 'Default address updated.')
            ->assertJsonPath('data.id', $secondId)
            ->assertJsonPath('data.is_default', true);

        $this->assertDatabaseHas('addresses', ['id' => $first->id, 'is_default' => false]);
        $this->assertDatabaseHas('addresses', ['id' => $secondId, 'is_default' => true]);

        $this->signedApi('GET', route('api.user.addresses'))
            ->assertOk()
            ->assertJsonPath('message', 'Addresses retrieved.')
            ->assertJsonPath('data.addresses.0.id', $secondId)
            ->assertJsonPath('data.addresses.1.id', $first->id);
    }

    public function test_store_returns_422_when_the_village_is_outside_the_delivery_area(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->pontianak(activeVillage: false);

        $this->signedApi('POST', route('api.user.addresses.store'), $this->payload())
            ->assertUnprocessable()
            ->assertJsonPath('errors.village_kode.0', 'This village is outside the delivery area.');

        $this->assertDatabaseCount('addresses', 0);
    }

    public function test_store_returns_422_when_the_wilayah_codes_are_not_a_chain(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->pontianak(activeVillage: true);

        $this->signedApi('POST', route('api.user.addresses.store'), $this->payload([
            'city_kode' => '61.72',
        ]))->assertUnprocessable()
            ->assertJsonPath('errors.district_kode.0', 'The selected district is invalid.');
    }

    public function test_update_changes_the_owned_address_and_hides_another_buyers_address(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $this->pontianak(activeVillage: true);
        $address = Address::factory()->preferred()->for($owner)->create();
        $foreign = Address::factory()->preferred()->for($other)->create(['label' => 'Kantor']);
        Sanctum::actingAs($owner);

        $this->signedApi('POST', route('api.user.addresses.update'), $this->payload([
            'id' => $address->id,
            'label' => 'Kantor',
            'courier_note' => '',
        ]))->assertOk()
            ->assertJsonPath('message', 'Address updated.')
            ->assertJsonPath('data.label', 'Kantor')
            ->assertJsonPath('data.courier_note', null)
            ->assertJsonPath('data.is_default', true);

        $this->signedApi('POST', route('api.user.addresses.update'), $this->payload([
            'id' => $foreign->id,
            'label' => 'Diambil',
        ]))->assertNotFound();

        $this->assertDatabaseHas('addresses', ['id' => $foreign->id, 'label' => 'Kantor']);
    }

    public function test_updating_the_only_address_keeps_it_as_the_default(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $this->pontianak(activeVillage: true);
        $address = Address::factory()->for($user)->create([
            'label' => 'Rumah',
            'is_default' => false,
        ]);

        $this->signedApi('POST', route('api.user.addresses.update'), $this->payload([
            'id' => $address->id,
            'label' => 'Kantor',
            'is_default' => false,
        ]))->assertOk()
            ->assertJsonPath('data.id', $address->id)
            ->assertJsonPath('data.label', 'Kantor')
            ->assertJsonPath('data.is_default', true);

        $this->assertDatabaseHas('addresses', [
            'id' => $address->id,
            'is_default' => true,
        ]);
        $this->assertDatabaseCount('addresses', 1);
    }

    public function test_delete_removes_the_address_and_promotes_the_oldest_remaining_default(): void
    {
        $user = User::factory()->create();
        Sanctum::actingAs($user);
        $this->pontianak(activeVillage: true);
        $older = Address::factory()->for($user)->create(['label' => 'Kantor']);
        $preferred = Address::factory()->preferred()->for($user)->create(['label' => 'Rumah']);

        $this->signedApi('POST', route('api.user.addresses.delete'), ['id' => $preferred->id])
            ->assertOk()
            ->assertJsonPath('message', 'Address deleted.')
            ->assertJsonPath('data.addresses.0.id', $older->id)
            ->assertJsonPath('data.addresses.0.is_default', true);

        $this->assertDatabaseMissing('addresses', ['id' => $preferred->id]);
        $this->assertDatabaseHas('addresses', ['id' => $older->id, 'is_default' => true]);
    }

    public function test_wilayah_lists_only_areas_that_can_receive_delivery(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->pontianak(activeVillage: true);

        $this->signedApi('GET', route('api.user.wilayah'))
            ->assertOk()
            ->assertJsonPath('message', 'Wilayah retrieved.')
            ->assertJsonCount(1, 'data.wilayah')
            ->assertJsonPath('data.wilayah.0.kode', '61')
            ->assertJsonPath('data.wilayah.0.nama', 'Kalimantan Barat')
            ->assertJsonPath('data.wilayah.0.has_children', true);

        $this->signedApi('GET', route('api.user.wilayah'), ['parent' => '61'])
            ->assertOk()
            ->assertJsonCount(1, 'data.wilayah')
            ->assertJsonPath('data.wilayah.0.kode', '61.71');

        $this->signedApi('GET', route('api.user.wilayah'), ['parent' => '61.72'])
            ->assertOk()
            ->assertJsonCount(0, 'data.wilayah');

        $this->signedApi('GET', route('api.user.wilayah'), ['parent' => '99'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.parent.0', 'The parent wilayah is invalid.');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'label' => 'Rumah',
            'recipient_name' => 'Nadia Putri',
            'phone' => '081234567890',
            'province_kode' => '61',
            'city_kode' => '61.71',
            'district_kode' => '61.71.01',
            'village_kode' => '61.71.01.1002',
            'postal_code' => '78121',
            'address_line' => 'Jl. Melati No. 12',
            'courier_note' => 'Pagar putih, dekat pos satpam.',
            ...$overrides,
        ];
    }

    private function pontianak(bool $activeVillage): void
    {
        Wilayah::factory()->create([
            'kode' => '61',
            'nama' => 'Kalimantan Barat',
            'parent_kode' => null,
            'level' => 1,
        ]);
        Wilayah::factory()->create([
            'kode' => '61.72',
            'nama' => 'Kota Singkawang',
            'parent_kode' => '61',
            'level' => 2,
        ]);
        Wilayah::factory()->create([
            'kode' => '61.71',
            'nama' => 'Kota Pontianak',
            'parent_kode' => '61',
            'level' => 2,
        ]);
        Wilayah::factory()->create([
            'kode' => '61.71.01',
            'nama' => 'Pontianak Selatan',
            'parent_kode' => '61.71',
            'level' => 3,
        ]);
        Wilayah::factory()->create([
            'kode' => '61.71.01.1002',
            'nama' => 'Benuamelayu Laut',
            'parent_kode' => '61.71.01',
            'level' => 4,
            'is_active' => $activeVillage,
        ]);
    }
}
