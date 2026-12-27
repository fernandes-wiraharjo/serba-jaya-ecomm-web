<?php

namespace Database\Factories;

use App\Models\GfProduct;
use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<TransactionItem>
 */
class TransactionItemFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'transaction_id' => Transaction::factory(),
            'gf_product_id' => GfProduct::factory(),
            'code' => 'SMB0001',
            'name' => 'BERAS PULEN 5 KG',
            'image_url' => null,
            'unit' => 'PCS',
            'quantity' => 1,
            'unit_price' => 74400,
            'unit_promo_price' => null,
            'line_total' => 74400,
            'note' => null,
        ];
    }
}
