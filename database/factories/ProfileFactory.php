<?php

namespace Database\Factories;

use App\Enums\ProfileStatus;
use App\Models\Profile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Profile>
 */
class ProfileFactory extends Factory
{
    /**
     * A finished profile that waits for review.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $gender = fake()->randomElement(['female', 'male']);
        $answer = fn (string $question): string => fake()->randomElement(array_keys(config("profile.options.{$question}")));

        return [
            'user_id' => User::factory(),
            'status' => ProfileStatus::Pending,
            'gender' => $gender,
            'date_of_birth' => fake()->dateTimeBetween('-55 years', '-19 years')->format('Y-m-d'),
            'city' => fake()->randomElement(config('profile.cities')),
            'marital_status' => $answer('marital_status'),
            'children' => $answer('children'),
            'ethnicity' => $answer('ethnicity'),
            'height_cm' => fake()->randomElement(array_keys(Profile::heightOptions())),
            'education' => $answer('education'),
            'occupation' => fake()->jobTitle(),
            'residency' => $answer('residency'),
            'religious_practice' => $answer('religious_practice'),
            'prayer' => $answer('prayer'),
            'maslak' => $answer('maslak'),
            'hijab_or_beard' => $answer("hijab_or_beard.{$gender}"),
            'smoking' => $answer('smoking'),
            'relocate' => $answer('relocate'),
            'photo_privacy' => 'accepted',
            'about_me' => fake()->paragraph(4),
            'looking_for' => fake()->paragraph(4),
            'consented_at' => now(),
            'submitted_at' => now(),
        ];
    }

    public function approved(): static
    {
        return $this->state(['status' => ProfileStatus::Approved, 'reviewed_at' => now(), 'approved_at' => now()]);
    }

    public function withMarriageAnswers(): static
    {
        return $this->state(fn (): array => collect(Profile::marriageQuestions())
            ->mapWithKeys(fn (string $question): array => [$question => fake()->randomElement(array_keys(config("profile.options.{$question}")))])
            ->all());
    }

    /**
     * Just registered: only the answers from the sign-up form.
     */
    public function draft(): static
    {
        return $this->state(fn (): array => [
            ...array_fill_keys(array_merge(...array_values(Profile::Steps)), null),
            'residency' => null,
            'maslak' => null,
            'status' => ProfileStatus::Draft,
            'submitted_at' => null,
        ]);
    }
}
