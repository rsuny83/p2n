<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_new_member_starts_with_a_draft_profile_and_continues_to_the_next_step(): void
    {
        $this->post('/register', $this->answers())->assertRedirect(route('profile-builder.edit'));

        $this->assertAuthenticated();
        $this->assertTrue(auth()->user()->hasRole('member'));
        $this->assertDatabaseHas('profiles', ['user_id' => auth()->id(), 'gender' => 'female', 'city' => 'Leeds', 'status' => 'draft']);
    }

    /**
     * @param  array<string, mixed>  $answers
     */
    #[DataProvider('refusedAnswers')]
    public function test_registration_is_refused(array $answers, string $field): void
    {
        $this->post('/register', $this->answers($answers))->assertSessionHasErrors($field);

        $this->assertGuest();
        $this->assertDatabaseEmpty('users');
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function refusedAnswers(): array
    {
        return [
            'one day under 18' => [['date_of_birth' => now()->subYears(18)->addDay()->toDateString()], 'date_of_birth'],
            'impossible date' => [['date_of_birth' => '1995-02-30'], 'date_of_birth'],
            'unknown gender' => [['gender' => 'other'], 'gender'],
            'markup as a city' => [['city' => '<b>Leeds</b>'], 'city'],
            'no consent' => [['consent' => false], 'consent'],
        ];
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function answers(array $overrides = []): array
    {
        return [
            'gender' => 'female',
            'date_of_birth' => now()->subYears(18)->toDateString(),
            'city' => 'Leeds',
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            'consent' => true,
            ...$overrides,
        ];
    }
}
