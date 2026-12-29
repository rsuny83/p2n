<?php

namespace Database\Factories;

use App\Enums\IdentityKind;
use App\Enums\IdentityStatus;
use App\Models\IdentityCheck;
use App\Models\Profile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<IdentityCheck>
 */
class IdentityCheckFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return ['profile_id' => Profile::factory(), 'kind' => IdentityKind::PhotoId, 'status' => IdentityStatus::Waiting];
    }

    public function accepted(): static
    {
        return $this->state(['status' => IdentityStatus::Accepted, 'decided_at' => now()]);
    }
}
