<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Settings\BrandSettings;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BrandSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_super_admin_can_open_and_change_brand_settings(): void
    {
        $this->get(route('admin.brand-settings.edit'))->assertRedirect(route('login'));

        foreach (['member', 'admin'] as $role) {
            $user = User::factory()->create()->assignRole($role);

            $this->actingAs($user)->get(route('admin.brand-settings.edit'))->assertForbidden();
            $this->actingAs($user)->post(route('admin.brand-settings.update'), $this->validSettings())->assertForbidden();
        }

        $this->actingAs($this->superAdmin())->get(route('admin.brand-settings.edit'))->assertOk();
    }

    public function test_saved_colours_fonts_and_name_appear_on_public_and_app_pages(): void
    {
        $this->actingAs($this->superAdmin())->post(route('admin.brand-settings.update'), $this->validSettings([
            'site_name' => 'New Name',
            'color_primary' => '#123456',
            'font_heading' => 'Lora',
        ]))->assertSessionHasNoErrors();

        foreach (['home', 'dashboard'] as $page) {
            $this->get(route($page))
                ->assertOk()
                ->assertSee('--color-primary:#123456', false)
                ->assertSee('--font-display:\'Lora\'', false)
                ->assertSee('assets/lora-', false)
                ->assertDontSee('assets/poppins-', false)
                ->assertSee('New Name');
        }
    }

    public function test_emails_use_the_brand_colours(): void
    {
        $this->actingAs($this->superAdmin())->post(route('admin.brand-settings.update'), $this->validSettings(['color_primary' => '#123456']))->assertSessionHasNoErrors();

        $this->assertStringContainsString('background-color: #123456', (string) (new VerifyEmail)->toMail(User::factory()->create())->render());
    }

    public function test_footer_details_and_numbers_are_shown_once_saved(): void
    {
        $this->get(route('home'))->assertSee('Levels of photo privacy')->assertDontSee('tel:', false);

        $this->actingAs($this->superAdmin())->post(route('admin.brand-settings.update'), $this->validSettings([
            'phone' => '+44 (0)20 7946 0000',
            'address' => '1 Example Street',
            'top_bar_text' => 'Welcome to our new site',
            'instagram_url' => 'https://instagram.com/example',
            'stats' => [['icon' => 'users', 'value' => '120', 'label' => 'Members'], ['icon' => 'heart', 'value' => '', 'label' => '']],
        ]))->assertSessionHasNoErrors();

        $this->assertCount(1, app(BrandSettings::class)->refresh()->stats);

        $this->get(route('home'))
            ->assertSee('tel:+4402079460000', false)
            ->assertSee('1 Example Street')
            ->assertSee('Welcome to our new site')
            ->assertSee('https://instagram.com/example', false)
            ->assertSeeInOrder(['Members', '120'])
            ->assertDontSee('Levels of photo privacy');
    }

    public function test_clearing_every_number_hides_the_bar(): void
    {
        $this->actingAs($this->superAdmin())->post(route('admin.brand-settings.update'), $this->validSettings([
            'stats' => array_fill(0, 4, ['value' => '', 'label' => '']),
        ]))->assertSessionHasNoErrors();

        $this->get(route('home'))->assertOk()->assertDontSee('in numbers');
    }

    public function test_banner_photos_can_be_added_removed_and_switched_off(): void
    {
        $disk = Storage::fake('uploads');
        $photo = fn (string $name): UploadedFile => UploadedFile::fake()->image($name, 1600, 1000);
        $save = fn (array $changes) => $this->actingAs($this->superAdmin())->post(route('admin.brand-settings.update'), $this->validSettings($changes));

        $this->get(route('home'))->assertSee('images/banner/couple.webp');

        $save(['new_banner_photos' => [$photo('one.jpg'), $photo('two.jpg')]])->assertSessionHasNoErrors();
        [$first, $second] = app(BrandSettings::class)->refresh()->banner_photos;
        $this->get(route('home'))->assertSee($first)->assertSee($second)->assertDontSee('images/banner');

        $save(['new_banner_photos' => array_fill(0, 5, $photo('more.jpg'))])->assertSessionHasErrors('new_banner_photos');

        $save(['removed_banner_photos' => [$first, '../logo.png']])->assertSessionHasNoErrors();
        $this->assertSame([$second], app(BrandSettings::class)->refresh()->banner_photos);
        $disk->assertMissing($first);
        $disk->assertExists($second);

        $save(['show_banner_photos' => '0'])->assertSessionHasNoErrors();
        $this->get(route('home'))->assertOk()->assertDontSee('data-banner', false);
    }

    public function test_logo_can_be_replaced_and_reset(): void
    {
        $disk = Storage::fake('uploads');
        $superAdmin = $this->superAdmin();

        $this->actingAs($superAdmin)->post(route('admin.brand-settings.update'), $this->validSettings(['logo' => $this->pngUpload('logo.png')]))->assertSessionHasNoErrors();

        $logo = app(BrandSettings::class)->refresh()->logo;
        $disk->assertExists($logo);

        $this->actingAs($superAdmin)->post(route('admin.brand-settings.update'), $this->validSettings(['remove' => ['logo']]))->assertSessionHasNoErrors();

        $disk->assertMissing($logo);
        $this->assertNull(app(BrandSettings::class)->refresh()->logo);
    }

    /**
     * @param  array<string, mixed>  $input
     */
    #[DataProvider('unsafeInput')]
    public function test_unsafe_or_unreadable_values_are_rejected(array $input, string $field): void
    {
        $this->actingAs($this->superAdmin())
            ->post(route('admin.brand-settings.update'), $this->validSettings($input))
            ->assertSessionHasErrors($field);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function unsafeInput(): array
    {
        return [
            'css injection' => [['color_primary' => '#fff}</style><script>'], 'color_primary'],
            'text too pale for the background' => [['color_ink' => '#f0f0f0'], 'color_ink'],
            'accent lost on the primary colour' => [['color_accent' => '#1a5a3a'], 'color_accent'],
            'font outside the list' => [['font_body' => 'Evil'], 'font_body'],
            'script link' => [['facebook_url' => 'javascript:alert(1)'], 'facebook_url'],
            'script in phone' => [['phone' => '<script>'], 'phone'],
            'number without a label' => [['stats' => [['icon' => 'heart', 'value' => '5', 'label' => '']]], 'stats.0.label'],
            'icon outside the list' => [['stats' => [['icon' => '../evil', 'value' => '5', 'label' => 'Five']]], 'stats.0.icon'],
            'svg logo' => [['logo' => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>')], 'logo'],
            'php file named as an image' => [['logo' => UploadedFile::fake()->createWithContent('logo.png', '<?php echo 1;')], 'logo'],
        ];
    }

    private function superAdmin(): User
    {
        return User::factory()->create()->assignRole('super-admin');
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function validSettings(array $overrides = []): array
    {
        return [...config('brand.defaults'), ...config('brand.starting_extra_colors'), ...$overrides];
    }

    private function pngUpload(string $name): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, file_get_contents(public_path('images/favicon.png')));
    }
}
