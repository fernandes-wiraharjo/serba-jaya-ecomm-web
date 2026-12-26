<?php

namespace Database\Factories;

use App\Models\Address;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Address>
 */
class AddressFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'label' => 'Rumah',
            'recipient_name' => 'Nadia Putri',
            'phone' => '6281234567890',
            'province_kode' => '61',
            'city_kode' => '61.71',
            'district_kode' => '61.71.01',
            'village_kode' => '61.71.01.1002',
            'postal_code' => '78121',
            'address_line' => 'Jl. Melati No. 12',
            'courier_note' => 'Pagar putih, dekat pos satpam.',
            'latitude' => -0.0263300,
            'longitude' => 109.3425000,
            'is_default' => false,
        ];
    }

    public function preferred(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_default' => true,
        ]);
    }
}
