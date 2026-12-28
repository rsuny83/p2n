<?php

namespace Database\Factories;

use App\Models\Profile;
use App\Models\Report;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Report>
 */
class ReportFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'reporter_id' => fn (): int => Profile::factory()->approved()->create()->user_id,
            'reported_id' => fn (): int => Profile::factory()->approved()->create()->user_id,
            'reason' => fake()->randomElement(array_keys(config('profile.report_reasons'))),
            'details' => fake()->sentence(),
        ];
    }
}
