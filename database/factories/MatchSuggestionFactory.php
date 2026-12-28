<?php

namespace Database\Factories;

use App\Models\MatchSuggestion;
use App\Models\Profile;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<MatchSuggestion>
 */
class MatchSuggestionFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'profile_id' => Profile::factory()->approved()->state(['gender' => 'male']),
            'suggested_profile_id' => Profile::factory()->approved()->state(['gender' => 'female']),
        ];
    }
}
