<?php

namespace Tests\Feature\Admin;

use App\Models\Page;
use App\Models\SuccessStory;
use App\Models\User;
use App\Settings\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_members_cannot_change_the_site(): void
    {
        $story = SuccessStory::factory()->create();
        $this->actingAs(User::factory()->create()->assignRole('member'));

        $this->get(route('admin.content.index'))->assertForbidden();
        $this->put(route('admin.content.update', 'terms'), ['body' => 'Mine'])->assertForbidden();
        $this->post(route('admin.stories.store'), $this->story())->assertForbidden();
        $this->delete(route('admin.stories.destroy', $story))->assertForbidden();
    }

    public function test_a_legal_text_goes_online_without_any_html(): void
    {
        app(SiteSettings::class)->fill(['allow_search_engines' => true])->save();
        $this->get(route('terms'))->assertSee('This page is being prepared.')->assertSee('noindex');
        $this->actingAsAdmin();

        $this->put(route('admin.content.update', 'terms'), ['body' => "## Your rights\n\nYou may **leave**.\n\n<script>alert(1)</script>\n\n[bad](javascript:alert(1))"])->assertRedirect(route('admin.content.index'));

        $this->get(route('terms'))->assertSee('<h2>Your rights</h2>', false)->assertSee('<strong>leave</strong>', false)
            ->assertDontSee('alert(1)')->assertDontSee('noindex')->assertDontSee('being prepared');
        $this->get(route('privacy'))->assertSee('This page is being prepared.');

        $this->put(route('admin.content.update', 'terms'), ['body' => ' '])->assertSessionHasNoErrors();
        $this->assertSame(0, Page::count());
        $this->get('/admin/content/about')->assertNotFound();
    }

    public function test_a_story_needs_the_permission_of_the_couple_before_it_is_shown(): void
    {
        $this->actingAsAdmin();

        $this->post(route('admin.stories.store'), $this->story(['has_permission' => false]))->assertSessionHasErrors('has_permission');
        $this->post(route('admin.stories.store'), $this->story(['is_published' => false, 'has_permission' => false]))->assertSessionHasNoErrors();
        $this->get(route('success-stories'))->assertDontSee('Aisha and Yusuf')->assertSee('The first stories are still being written');

        $this->post(route('admin.stories.update', SuccessStory::sole()), $this->story())->assertSessionHasNoErrors();
        $this->get(route('success-stories'))->assertSee('Aisha and Yusuf')->assertDontSee('The first stories are still being written');
    }

    public function test_a_story_photo_is_replaced_and_deleted_with_the_story(): void
    {
        $uploads = Storage::fake('uploads');
        $this->actingAsAdmin();

        $this->post(route('admin.stories.store'), $this->story(['photo' => UploadedFile::fake()->image('couple.png', 2000, 2000)]))->assertSessionHasNoErrors();
        $first = SuccessStory::sole()->photo;
        $this->assertSame([1000, 1000], array_slice(getimagesize($uploads->path($first)), 0, 2));

        $this->post(route('admin.stories.update', SuccessStory::sole()), $this->story(['photo' => UploadedFile::fake()->image('new.jpg', 500, 600)]));
        $uploads->assertMissing($first);
        $uploads->assertExists($second = SuccessStory::sole()->photo);

        $this->delete(route('admin.stories.destroy', SuccessStory::sole()));
        $uploads->assertMissing($second);
        $this->assertDatabaseEmpty('success_stories');
    }

    private function actingAsAdmin(): void
    {
        $this->actingAs(User::factory()->create()->assignRole('admin'));
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function story(array $changes = []): array
    {
        return ['couple' => 'Aisha and Yusuf', 'city' => 'Newcastle', 'story' => 'We met here in spring, and our families met soon after. Alhamdulillah.', 'is_published' => true, 'has_permission' => true, ...$changes];
    }
}
