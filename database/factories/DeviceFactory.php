<?php

namespace Database\Factories;

use App\Models\Device;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Device>
 */
class DeviceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $serial = fake()->unique()->bothify('TEST-SN-########');
        $startedAt = now()->subMonths(3)->startOfDay();

        return [
            'product_variant_id' => ProductVariant::factory(),
            'user_id' => User::factory(),
            'customer_phone' => '0900000000',
            'serial_number' => $serial,
            'imei' => null,
            'warranty_started_at' => $startedAt,
            'warranty_months_snapshot' => 12,
            'warranty_expires_at' => $startedAt->copy()->addMonths(12),
        ];
    }
}
