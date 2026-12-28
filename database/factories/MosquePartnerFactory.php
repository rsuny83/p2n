<?php

namespace Database\Factories;

use App\Models\MosquePartner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MosquePartner>
 */
class MosquePartnerFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => 'Masjid '.fake()->unique()->lastName(),
            'city' => fake()->randomElement(config('profile.cities')),
            'contact_name' => fake()->name(),
            'contact_email' => fake()->unique()->safeEmail(),
        ];
    }

    public function switchedOff(): static
    {
        return $this->state(['is_active' => false]);
    }
}
