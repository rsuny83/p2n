<?php

namespace Database\Seeders;

use App\Enums\IdentityKind;
use App\Enums\ProfileStatus;
use App\Models\IdentityCheck;
use App\Models\MatchSuggestion;
use App\Models\MosquePartner;
use App\Models\Profile;
use App\Models\Report;
use App\Models\User;
use App\Services\Connections;
use App\Services\Conversations;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;

/**
 * Twenty invented members, at least one for everything that can happen to a profile. For a developer's computer only.
 * The email is the first name, such as aisha@example.com, and every password is "password".
 */
class DemoMembersSeeder extends Seeder
{
    /**
     * First name => gender, what is special about the profile, and the review status of each photo.
     */
    private const array Members = [
        'Bride' => ['female', ['photo_privacy' => 'members', ...self::SameAnswers], ['approved']],
        'Groom' => ['male', ['photo_privacy' => 'members', ...self::SameAnswers], ['approved']],
        'Aisha' => ['female', ['photo_privacy' => 'members'], ['approved', 'approved']],
        'Maryam' => ['female', ['photo_privacy' => 'accepted'], ['approved']],
        'Fatima' => ['female', ['photo_privacy' => 'nobody'], ['approved']],
        'Zainab' => ['female', [], []],
        'Layla' => ['female', ['photo_privacy' => 'members'], ['approved']],
        'Khadija' => ['female', ['is_visible' => false], ['approved']],
        'Hafsa' => ['female', ['photo_privacy' => 'members'], ['approved', 'pending']],
        'Sumayyah' => ['female', ['preferences' => ['age_from' => 25, 'age_to' => 35, 'religious_practice' => ['practising', 'very_practising']]], []],
        'Noor' => ['female', ['status' => ProfileStatus::Pending], ['pending']],
        'Iman' => ['female', ['status' => ProfileStatus::Rejected, 'rejection_reason' => 'Please write a little more about yourself.'], ['rejected']],
        'Safiya' => ['female', ['status' => ProfileStatus::Draft], []],
        'Yusuf' => ['male', ['photo_privacy' => 'members'], ['approved']],
        'Ibrahim' => ['male', ['photo_privacy' => 'accepted'], ['approved']],
        'Bilal' => ['male', [], []],
        'Zayd' => ['male', ['is_visible' => false], []],
        'Idris' => ['male', ['preferences' => ['age_from' => 22, 'age_to' => 32, 'marital_status' => ['never_married']]], ['approved']],
        'Hamza' => ['male', ['status' => ProfileStatus::Pending], ['pending', 'pending']],
        'Omar' => ['male', ['status' => ProfileStatus::Draft], []],
    ];

    /**
     * Two people with the same answers, for a high score.
     */
    private const array SameAnswers = [
        'city' => 'Leeds', 'marital_status' => 'never_married', 'children' => 'none', 'religious_practice' => 'practising',
        'education' => 'bachelors', 'relocate' => 'within_uk',
        'marriage_timing' => 'one_year', 'future_home' => 'near_family', 'future_children' => 'yes', 'faith_at_home' => 'centre',
    ];

    private const array Jobs = ['Teacher', 'Pharmacist', 'Accountant', 'Software engineer', 'Nurse', 'Solicitor', 'Graphic designer', 'Civil engineer', 'Optometrist', 'Business owner'];

    private const array About = [
        'I am close to my family and enjoy long walks, good books and cooking for guests. Faith gives my days their shape.',
        'Friends call me calm and reliable. I volunteer at the local mosque at weekends and love discovering new places.',
        'I work hard during the week and keep my evenings for family. I like honest talk, tea and a tidy home.',
    ];

    private const array LookingFor = [
        'Someone kind who takes prayer seriously and wants to build a peaceful home together.',
        'A patient person with good manners, a sense of humour and respect for both families.',
        'Someone who is ready for marriage, talks openly and wants to keep learning about the deen.',
    ];

    public function run(): void
    {
        if (! app()->isLocal()) {
            $this->command?->error('Demo members are for a local computer only.');

            return;
        }

        foreach (self::Members as $name => [$gender, $answers, $photos]) {
            $email = strtolower($name).'@example.com';

            if (User::where('email', $email)->exists()) {
                continue;
            }

            $user = User::factory()->create(['name' => "{$name} Demo", 'email' => $email])->assignRole('member');
            $profile = $this->profile($user, $gender, $answers);

            foreach ($photos as $status) {
                $profile->addMediaFromString($this->drawing($gender))
                    ->usingName('Profile photo')
                    ->usingFileName('photo.jpg')
                    ->withCustomProperties(['status' => $status])
                    ->toMediaCollection(Profile::Photos);
            }
        }

        $this->contacts();
        $this->mosques();
        $this->suggestions();
        $this->identityChecks();
    }

    /**
     * Noor sent a selfie, Hamza did not yet, and two members were checked before.
     */
    private function identityChecks(): void
    {
        if (IdentityCheck::exists()) {
            return;
        }

        $profile = fn (string $name): ?Profile => User::firstWhere('email', "{$name}@example.com")?->profile;

        foreach (['noor', 'hamza'] as $name) {
            Profile::whereKey($profile($name)?->id)->where('status', ProfileStatus::Pending)->update(['approved_at' => null]);
        }

        foreach (['aisha', 'groom'] as $name) {
            IdentityCheck::factory()->accepted()->create(['profile_id' => $profile($name)->id]);
        }

        if ($profile('noor')?->status === ProfileStatus::Pending) {
            IdentityCheck::send($profile('noor'), IdentityKind::Selfie, UploadedFile::fake()->createWithContent('selfie.jpg', $this->drawing('female')));
        }
    }

    /**
     * The team introduces two people to each other.
     */
    private function suggestions(): void
    {
        $profile = fn (string $name): Profile => User::firstWhere('email', "{$name}@example.com")->profile;
        [$groom, $sumayyah] = [$profile('groom'), $profile('sumayyah')];

        if ($groom->suggestions()->doesntExist()) {
            MatchSuggestion::introduce($groom, $sumayyah, User::role('admin')->firstOrFail(), 'You both want to settle close to family.');
        }
    }

    /**
     * One mosque that invites, one whose link is off, and members who came through the first.
     */
    private function mosques(): void
    {
        if (MosquePartner::exists()) {
            return;
        }

        $inviting = MosquePartner::factory()->create(['name' => 'Demo Mosque Blackburn', 'city' => 'Blackburn']);
        MosquePartner::factory()->switchedOff()->create(['name' => 'Demo Mosque Leeds', 'city' => 'Leeds']);

        User::whereIn('email', ['aisha@example.com', 'yusuf@example.com', 'noor@example.com'])
            ->update(['mosque_partner_id' => $inviting->id]);
    }

    /**
     * Interests in every state, a conversation, saved members, a block and a report.
     */
    private function contacts(): void
    {
        $user = fn (string $name): User => User::with('profile')->firstWhere('email', "{$name}@example.com");
        [$groom, $bride] = [$user('groom'), $user('bride')];

        if ($groom->findFriendships()->exists()) {
            return;
        }

        foreach (['aisha', 'layla'] as $name) {
            $user($name)->befriend($groom);
        }

        foreach (['yusuf', 'idris'] as $name) {
            $user($name)->befriend($bride);
        }

        $groom->befriend($user('fatima'));
        $groom->befriend($user('maryam'));
        $user('maryam')->acceptFriendRequest($groom);
        $groom->befriend($user('hafsa'));
        $user('hafsa')->denyFriendRequest($groom);
        $groom->befriend($bride);
        $bride->acceptFriendRequest($groom);
        $groom->favorite([$bride, $user('zainab')]);
        $user('bilal')->blockFriend($user('zainab'));

        foreach ([
            [$groom, 'Assalamu alaikum, thank you for accepting my interest.'],
            [$bride, 'Wa alaikum assalam! I liked what you wrote about your family.'],
            [$groom, 'JazakAllah khair. Would your parents like to speak with mine?'],
            [$bride, 'Yes, insha’Allah. My father is free at the weekend.'],
        ] as [$from, $text]) {
            $to = $from->is($groom) ? $bride : $groom;
            (new Conversations($from, new Connections($from)))->send($to->profile, $text);
        }

        Report::factory()->create(['reporter_id' => $user('fatima')->id, 'reported_id' => $user('yusuf')->id, 'reason' => 'fake', 'details' => 'I have seen these photos on another website.']);
    }

    /**
     * @param  array<string, mixed>  $answers
     */
    private function profile(User $user, string $gender, array $answers): Profile
    {
        if (($answers['status'] ?? null) === ProfileStatus::Draft) {
            return Profile::factory()->draft()->for($user)->create(['gender' => $gender]);
        }

        $profile = Profile::factory()->approved()->withMarriageAnswers()->for($user)->make([
            'gender' => $gender,
            'email_interests' => false,
            'email_messages' => false,
            'date_of_birth' => now()->subYears(fake()->numberBetween(23, 38))->subDays(fake()->numberBetween(1, 300))->startOfDay(),
            'height_cm' => fake()->randomElement($gender === 'female' ? [157, 163, 168] : [173, 178, 183]),
            'hijab_or_beard' => fake()->randomElement(array_keys(config("profile.options.hijab_or_beard.{$gender}"))),
            'occupation' => fake()->randomElement(self::Jobs),
            'about_me' => fake()->randomElement(self::About),
            'looking_for' => fake()->randomElement(self::LookingFor),
        ]);

        return tap($profile->forceFill($answers))->save();
    }

    /**
     * A simple faceless picture in random colours, so that no real person appears as a member.
     */
    private function drawing(string $gender): string
    {
        $image = imagecreatetruecolor(900, 1170);
        $color = fn (int $from, int $to): int => imagecolorallocate($image, random_int($from, $to), random_int($from, $to), random_int($from, $to));
        [$wall, $clothes, $skin] = [$color(170, 235), $color(30, 130), imagecolorallocate($image, 222, 184, 150)];

        imagefill($image, 0, 0, $wall);
        imagefilledellipse($image, 450, 1170, 820, 760, $clothes);

        if ($gender === 'female') {
            imagefilledellipse($image, 450, 520, 500, 640, $clothes);
            imagefilledellipse($image, 450, 500, 300, 390, $skin);
        } else {
            imagefilledellipse($image, 450, 420, 370, 380, $color(20, 60));
            imagefilledrectangle($image, 390, 650, 510, 830, $skin);
            imagefilledellipse($image, 450, 520, 320, 430, $skin);
        }

        ob_start();
        imagejpeg($image, null, 85);

        return ob_get_clean();
    }
}
