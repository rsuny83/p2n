<?php

namespace Tests\Feature;

use App\Enums\PhotoStatus;
use App\Enums\ProfileStatus;
use App\Models\Profile;
use App\Models\User;
use App\Settings\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Tests\TestCase;

class ProfilePhotoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('photos');
    }

    public function test_member_uploads_a_photo_that_waits_for_moderation(): void
    {
        $profile = Profile::factory()->create();

        $this->actingAs($profile->user)
            ->post(route('photos.store'), ['photo' => UploadedFile::fake()->image('me.jpg', 800, 1000)])
            ->assertSessionHasNoErrors();

        $photo = $profile->photos()->sole();
        $this->assertSame('photos', $photo->disk);
        $this->assertSame(PhotoStatus::Pending->value, $photo->getCustomProperty('status'));
        $this->get(route('photos.show', [$photo->uuid, 'card']))->assertOk()->assertHeader('Content-Type', 'image/jpeg');
    }

    #[DataProvider('refusedFiles')]
    public function test_unsuitable_files_are_refused(UploadedFile $file): void
    {
        $profile = Profile::factory()->create();

        $this->actingAs($profile->user)->post(route('photos.store'), ['photo' => $file])->assertSessionHasErrors('photo');

        $this->assertDatabaseEmpty('media');
    }

    /**
     * @return array<string, array{UploadedFile}>
     */
    public static function refusedFiles(): array
    {
        return [
            'script named as a photo' => [UploadedFile::fake()->createWithContent('me.jpg', '<?php echo 1;')],
            'svg' => [UploadedFile::fake()->createWithContent('me.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>')],
            'too small' => [UploadedFile::fake()->image('me.jpg', 200, 200)],
        ];
    }

    public function test_a_photo_that_cannot_be_processed_leaves_nothing_behind(): void
    {
        $profile = Profile::factory()->create();

        // A PNG that announces 800 x 1000 pixels but has no picture in it.
        $header = 'IHDR'.pack('NNC5', 800, 1000, 8, 2, 0, 0, 0);
        $damaged = "\x89PNG\r\n\x1a\n".pack('N', 13).$header.pack('N', crc32($header));

        $this->actingAs($profile->user)
            ->post(route('photos.store'), ['photo' => UploadedFile::fake()->createWithContent('me.png', $damaged)])
            ->assertSessionHasErrors(['photo' => 'We could not process this photo. Please try another one.']);

        $this->assertDatabaseEmpty('media');
        $this->assertSame([], Storage::disk('photos')->allFiles());
    }

    public function test_the_photo_limit_is_enforced(): void
    {
        app(SiteSettings::class)->fill(['maximum_photos' => 1])->save();
        $profile = Profile::factory()->create();
        $this->addPhoto($profile);

        $this->actingAs($profile->user)
            ->post(route('photos.store'), ['photo' => UploadedFile::fake()->image('me.jpg', 800, 1000)])
            ->assertSessionHasErrors('photo');
    }

    #[DataProvider('visibility')]
    public function test_photo_visibility_for_other_members(string $privacy, ProfileStatus $profileStatus, PhotoStatus $photoStatus, int $clear, int $blurred): void
    {
        $profile = Profile::factory()->create(['status' => $profileStatus, 'photo_privacy' => $privacy]);
        $photo = $this->addPhoto($profile, $photoStatus);
        $this->actingAs(Profile::factory()->create(['status' => ProfileStatus::Approved])->user);

        $this->get(route('photos.show', [$photo->uuid, 'card']))->assertStatus($clear);
        $this->get(route('photos.show', [$photo->uuid, 'large']))->assertStatus($clear);
        $this->get(route('photos.show', [$photo->uuid, 'blurred']))->assertStatus($blurred);
    }

    /**
     * @return array<string, array{string, ProfileStatus, PhotoStatus, int, int}>
     */
    public static function visibility(): array
    {
        return [
            'all members' => ['members', ProfileStatus::Approved, PhotoStatus::Approved, 200, 200],
            'accepted people only' => ['accepted', ProfileStatus::Approved, PhotoStatus::Approved, 404, 200],
            'nobody' => ['nobody', ProfileStatus::Approved, PhotoStatus::Approved, 404, 200],
            'photo not approved' => ['members', ProfileStatus::Approved, PhotoStatus::Pending, 404, 404],
            'profile not approved' => ['members', ProfileStatus::Pending, PhotoStatus::Approved, 404, 404],
        ];
    }

    public function test_guests_and_unapproved_members_see_nothing_while_moderators_see_everything(): void
    {
        $profile = Profile::factory()->create(['status' => ProfileStatus::Approved, 'photo_privacy' => 'members']);
        $url = route('photos.show', [$this->addPhoto($profile, PhotoStatus::Approved)->uuid, 'blurred']);

        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs(Profile::factory()->create()->user)->get($url)->assertNotFound();
        $this->actingAs(User::factory()->create()->assignRole('admin'))->get($url)->assertOk();
    }

    public function test_member_chooses_a_main_photo(): void
    {
        $profile = Profile::factory()->create();
        [$first, $second] = [$this->addPhoto($profile), $this->addPhoto($profile)];

        $this->actingAs($profile->user)->patch(route('photos.main', $second->uuid));

        $this->assertSame([$second->id, $first->id], $profile->photos()->orderBy('order_column')->pluck('id')->all());
    }

    public function test_members_cannot_change_photos_of_others(): void
    {
        $photo = $this->addPhoto(Profile::factory()->create());
        $this->actingAs(Profile::factory()->create()->user);

        $this->delete(route('photos.destroy', $photo->uuid))->assertNotFound();
        $this->patch(route('photos.main', $photo->uuid))->assertNotFound();
        $this->assertModelExists($photo);
    }

    public function test_photo_files_disappear_with_the_photo_and_with_the_account(): void
    {
        $profile = Profile::factory()->create();
        [$first] = [$this->addPhoto($profile), $this->addPhoto($profile)];

        $this->actingAs($profile->user)->delete(route('photos.destroy', $first->uuid));
        $this->assertDatabaseCount('media', 1);

        $this->delete(route('profile.destroy'), ['password' => 'password']);
        $this->assertDatabaseEmpty('media');
        $this->assertSame([], Storage::disk('photos')->allFiles());
    }

    private function addPhoto(Profile $profile, PhotoStatus $status = PhotoStatus::Pending): Media
    {
        return $profile->addMedia(UploadedFile::fake()->image('me.jpg', 800, 1000))
            ->withCustomProperties(['status' => $status->value])
            ->toMediaCollection(Profile::Photos);
    }
}
