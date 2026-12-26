<?php

namespace Database\Factories;

use App\Models\StoreBankAccount;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StoreBankAccount>
 */
class StoreBankAccountFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'bank_name' => 'BCA',
            'account_number' => fake()->unique()->numerify('##########'),
            'account_name' => 'Serba Jaya',
            'logo_disk' => null,
            'logo_path' => null,
            'sort_order' => 1,
        ];
    }
}
