<?php

namespace Database\Factories;

use App\Models\Client;
use App\Models\Contact;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Contact>
 */
class ContactFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'client_id' => fn (array $attributes): int => Client::factory()->create(['tenant_id' => $attributes['tenant_id']])->getKey(),
            'name' => fake()->name(),
            'job_title' => fake()->jobTitle(),
            'email' => fake()->safeEmail(),
            'phone' => fake()->numerify('+62 21 #### ####'),
            'mobile' => fake()->numerify('+62 8## #### ####'),
            'is_primary' => false,
            'is_active' => true,
        ];
    }

    public function primary(): static
    {
        return $this->state(['is_primary' => true]);
    }
}
