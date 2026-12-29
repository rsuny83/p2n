<?php

namespace Database\Factories;

use App\Models\SuccessStory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SuccessStory>
 */
class SuccessStoryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'couple' => fake()->firstNameFemale().' and '.fake()->firstNameMale(),
            'city' => fake()->randomElement(config('profile.cities')),
            'story' => fake()->paragraph(5),
            'is_published' => true,
        ];
    }
}
