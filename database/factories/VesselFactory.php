<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Tenant;
use App\Models\Vessel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Vessel>
 */
class VesselFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'client_id' => fn (array $attributes): int => Client::factory()->create(['tenant_id' => $attributes['tenant_id']])->getKey(),
            'name' => 'MV '.fake()->unique()->lastName(),
            'imo_number' => (string) fake()->unique()->numberBetween(1000000, 9999999),
            'type' => fake()->randomElement(['Tug Boat', 'Bulk Carrier', 'Tanker', 'Barge', 'Container Ship']),
            'flag' => 'Indonesia',
            'year_built' => fake()->numberBetween(1990, 2024),
            'length_overall' => fake()->randomFloat(2, 30, 300),
            'breadth' => fake()->randomFloat(2, 8, 50),
            'is_active' => true,
        ];
    }
}
