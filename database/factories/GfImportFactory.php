<?php

namespace Database\Factories;

use App\Models\Admin;
use App\Models\GfImport;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GfImport>
 */
class GfImportFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'admin_id' => Admin::factory(),
            'admin_name' => 'Agent Test',
            'filename' => 'master-barang.xml',
        ];
    }
}
