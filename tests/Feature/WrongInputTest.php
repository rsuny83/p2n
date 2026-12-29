<?php

namespace Tests\Feature;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Lists and other odd values where a page expects a word. They are refused or ignored, and never end in an error page.
 */
class WrongInputTest extends TestCase
{
    use RefreshDatabase;

    public function test_lists_in_the_address_of_a_page_are_ignored(): void
    {
        $this->actingAs(User::factory()->create()->assignRole('super-admin'));

        foreach (['admin.members.index', 'admin.reviews.index', 'admin.suggestions.index', 'admin.reports.index'] as $page) {
            $this->get(route($page, ['search' => ['a'], 'show' => ['b']]))->assertOk();
        }

        $this->actingAs(Profile::factory()->approved()->create()->user);
        $this->get(route('interests.index', ['show' => ['sent']]))->assertOk();
        $this->get(route('membership.show', ['code' => ['a'], 'paid' => ['b']]))->assertOk();
    }

    public function test_the_team_forms_refuse_odd_values(): void
    {
        $this->actingAs(User::factory()->create()->assignRole('super-admin'));

        $this->postJson(route('admin.discount-codes.store'), ['code' => ['a']])->assertJsonValidationErrorFor('code');
        $this->postJson(route('admin.paper-registrations.store'), ['email' => ['a']])->assertJsonValidationErrorFor('email');
        $this->putJson(route('admin.reviews.update', Profile::factory()->create()), ['version' => 1.0E+20])->assertJsonValidationErrorFor('version');
    }
}
