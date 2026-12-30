<?php

namespace App\Services;

use App\Models\Profile;
use App\Settings\SiteSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/**
 * Scores how well two members fit. Every factor gives a share between 0 and 1,
 * and the super admin decides how much each factor counts.
 */
class Matchmaker
{
    private const array EducationLevels = [
        'gcse' => 1, 'a_level' => 2, 'vocational' => 2, 'bachelors' => 3, 'islamic' => 3, 'masters' => 4, 'doctorate' => 5,
    ];

    private const array PracticeLevels = ['learning' => 1, 'practising' => 2, 'very_practising' => 3];

    private const array Answers = [
        'city', 'marital_status', 'children', 'ethnicity', 'education', 'religious_practice', 'relocate',
    ];

    /**
     * Town => the number of its region.
     *
     * @var array<string, int>
     */
    private array $regions = [];

    public function __construct(private SiteSettings $settings) {}

    /**
     * Profile id => match in percent, best first. Reads plain rows, because every candidate is compared.
     *
     * @param  Builder<Profile>  $candidates
     * @return Collection<int, int>
     */
    public function rank(Profile $viewer, Builder $candidates): Collection
    {
        $seeker = $this->facts($viewer->getAttributes());

        return $candidates->toBase()
            ->orderByDesc('id')
            ->get(['id', 'date_of_birth', 'preferences', ...self::Answers, ...Profile::marriageQuestions()])
            ->mapWithKeys(fn (object $row): array => [$row->id => $this->percent($seeker, $this->facts((array) $row))])
            ->sortDesc();
    }

    /**
     * The profiles behind some of the ranked ids, in the same order and ready to show.
     *
     * @param  Collection<int, int>  $scores
     * @return EloquentCollection<int, Profile>
     */
    public function members(Collection $scores): EloquentCollection
    {
        return Profile::with(['user', 'media'])
            ->findMany($scores->keys())
            ->each(fn (Profile $member) => $member->setAttribute('match_score', $scores[$member->id]))
            ->sortBy(fn (Profile $member): int => $scores->keys()->search($member->id))
            ->values();
    }

    /**
     * The match in percent. Both people count: what each looks for, compared with the other.
     */
    public function score(Profile $viewer, Profile $other): int
    {
        return $this->percent($this->facts($viewer->getAttributes()), $this->facts($other->getAttributes()));
    }

    /**
     * How well the other person fits what the seeker looks for, or null when nothing can be compared.
     */
    public function fit(Profile $seeker, Profile $other): ?float
    {
        return $this->compare($this->facts($seeker->getAttributes()), $this->facts($other->getAttributes()));
    }

    /**
     * What the comparison needs from a database row.
     *
     * @param  array<string, mixed>  $row
     * @return array<string, mixed>
     */
    private function facts(array $row): array
    {
        $bornOn = (int) str_replace('-', '', substr($row['date_of_birth'], 0, 10));
        $facts = [
            'age' => intdiv((int) today()->format('Ymd') - $bornOn, 10000),
            'preferences' => json_decode($row['preferences'] ?? '[]', true) ?? [],
        ];

        foreach ([...self::Answers, ...Profile::marriageQuestions()] as $answer) {
            $facts[$answer] = $row[$answer] ?? null;
        }

        return $facts;
    }

    /**
     * @param  array<string, mixed>  $one
     * @param  array<string, mixed>  $two
     */
    private function percent(array $one, array $two): int
    {
        $sides = array_filter(
            [$this->compare($one, $two), $this->compare($two, $one)],
            fn (?float $fit): bool => $fit !== null,
        );

        return $sides === [] ? 0 : (int) round(array_sum($sides) / count($sides) * 100);
    }

    /**
     * @param  array<string, mixed>  $seeker
     * @param  array<string, mixed>  $other
     */
    private function compare(array $seeker, array $other): ?float
    {
        $points = 0;
        $possible = 0;

        foreach ($this->settings->match_weights as $factor => $weight) {
            $share = $weight > 0 ? $this->share($factor, $seeker, $other) : null;

            if ($share !== null) {
                $points += $weight * $share;
                $possible += $weight;
            }
        }

        return $possible > 0 ? $points / $possible : null;
    }

    /**
     * The factors behind the score as the seeker sees them, strongest first.
     *
     * @return list<array{factor: string, label: string, answer: string, percent: int}>
     */
    public function reasons(Profile $seeker, Profile $other): array
    {
        return collect(config('profile.match_factors'))
            ->filter(fn (string $label, string $factor): bool => ($this->settings->match_weights[$factor] ?? 0) > 0)
            ->map(fn (string $label, string $factor): array => [
                'factor' => $factor,
                'label' => $label,
                'answer' => match ($factor) {
                    'age' => "{$other->date_of_birth->age} years",
                    'location' => $other->city,
                    'marriage_plans' => $this->plansInWords($seeker, $other),
                    default => config("profile.options.{$factor}.{$other->{$factor}}", ''),
                },
                'share' => $this->share($factor, $this->facts($seeker->getAttributes()), $this->facts($other->getAttributes())),
            ])
            ->reject(fn (array $reason): bool => $reason['share'] === null)
            ->sortByDesc('share')
            ->map(fn (array $reason): array => [
                'factor' => $reason['factor'],
                'label' => $reason['label'],
                'answer' => $reason['answer'],
                'percent' => (int) round($reason['share'] * 100),
            ])
            ->values()
            ->all();
    }

    /**
     * The marriage questions the other person answered, beside the answers of the viewer.
     *
     * @return list<array{question: string, theirs: string, yours: string|null, percent: int|null}>
     */
    public function marriageAnswers(Profile $viewer, Profile $other): array
    {
        $shares = $this->planShares($viewer->getAttributes(), $other->getAttributes());

        return collect(Profile::marriageQuestions())
            ->filter(fn (string $question): bool => filled($other->{$question}))
            ->map(fn (string $question): array => [
                'question' => config("profile.questions.{$question}"),
                'theirs' => config("profile.options.{$question}.{$other->{$question}}"),
                'yours' => filled($viewer->{$question}) ? config("profile.options.{$question}.{$viewer->{$question}}") : null,
                'percent' => isset($shares[$question]) ? (int) round($shares[$question] * 100) : null,
            ])
            ->values()
            ->all();
    }

    /**
     * The marriage questions in full, for the chat. Those where the two do not agree yet come first.
     *
     * @return list<string>
     */
    public function questionsToAsk(Profile $viewer, Profile $other): array
    {
        $shares = $this->planShares($viewer->getAttributes(), $other->getAttributes());

        return collect(config('profile.marriage_questions'))
            ->sortBy(fn (string $text, string $question): float => $shares[$question] ?? 0)
            ->values()
            ->all();
    }

    private function plansInWords(Profile $one, Profile $two): string
    {
        $shares = $this->planShares($one->getAttributes(), $two->getAttributes());

        return count(array_filter($shares)).' of '.count($shares).' answers fit';
    }

    /**
     * How well the marriage questions fit that both people answered. Somebody who is open fits with every answer.
     *
     * @param  array<string, mixed>  $one
     * @param  array<string, mixed>  $two
     * @return array<string, float>
     */
    private function planShares(array $one, array $two): array
    {
        $shares = [];

        foreach (Profile::marriageQuestions() as $question) {
            $answers = [$one[$question] ?? null, $two[$question] ?? null];

            if (! in_array(null, $answers, true)) {
                $shares[$question] = match (true) {
                    $answers[0] === $answers[1] => 1.0,
                    in_array('open', $answers, true) => 0.75,
                    default => 0.0,
                };
            }
        }

        return $shares;
    }

    /**
     * A wish of the seeker decides. Without one, the two profiles are compared with each other.
     *
     * @param  array<string, mixed>  $seeker
     * @param  array<string, mixed>  $other
     */
    private function share(string $factor, array $seeker, array $other): ?float
    {
        $wish = $seeker['preferences'][$factor] ?? null;

        if (is_array($wish)) {
            return in_array($other[$factor], $wish, true) ? 1 : 0;
        }

        return match ($factor) {
            'age' => $this->ageShare($seeker, $other),
            'location' => $this->locationShare($wish ?? $seeker['city'], $other),
            'marital_status' => match (true) {
                $seeker['marital_status'] === $other['marital_status'] => 1,
                $seeker['marital_status'] !== 'never_married' && $other['marital_status'] !== 'never_married' => 0.8,
                default => 0.4,
            },
            'children' => ($seeker['children'] === 'none') === ($other['children'] === 'none') ? 1 : 0.4,
            'education' => $this->levelShare(self::EducationLevels, $seeker['education'], $other['education'], 0.25),
            'religious_practice' => $this->levelShare(self::PracticeLevels, $seeker['religious_practice'], $other['religious_practice'], 0.4),
            'relocate' => $this->relocationShare($seeker, $other),
            'marriage_plans' => collect($this->planShares($seeker, $other))->avg(),
            // Background counts only for members who say that it matters to them.
            default => null,
        };
    }

    private function ageShare(array $seeker, array $other): float
    {
        $age = $other['age'];
        $from = $seeker['preferences']['age_from'] ?? null;
        $to = $seeker['preferences']['age_to'] ?? null;

        if ($from !== null || $to !== null) {
            return match (true) {
                $age >= ($from ?? $age) && $age <= ($to ?? $age) => 1,
                $age >= ($from ?? $age) - 2 && $age <= ($to ?? $age) + 2 => 0.5,
                default => 0,
            };
        }

        $gap = abs($seeker['age'] - $age);

        return match (true) {
            $gap <= 3 => 1,
            $gap <= 6 => 0.7,
            $gap <= 10 => 0.4,
            default => 0.1,
        };
    }

    private function locationShare(string $city, array $other): float
    {
        return match (true) {
            $city === $other['city'] => 1,
            $this->isNear($city, $other['city']) => 0.8,
            $other['relocate'] !== 'no' => 0.4,
            default => 0,
        };
    }

    /**
     * Whether they could live in one place: they already do, or somebody can move.
     */
    private function relocationShare(array $seeker, array $other): float
    {
        $canMove = count(array_filter([$seeker['relocate'] !== 'no', $other['relocate'] !== 'no']));

        return match (true) {
            $this->isNear($seeker['city'], $other['city']), $canMove === 2 => 1,
            $canMove === 1 => 0.7,
            default => 0,
        };
    }

    private function isNear(string $one, string $two): bool
    {
        if ($this->regions === []) {
            foreach (array_values(config('profile.regions')) as $number => $towns) {
                $this->regions += array_fill_keys($towns, $number);
            }
        }

        return $one === $two || (isset($this->regions[$one], $this->regions[$two]) && $this->regions[$one] === $this->regions[$two]);
    }

    /**
     * @param  array<string, int>  $levels
     */
    private function levelShare(array $levels, ?string $one, ?string $two, float $lossPerLevel): ?float
    {
        return isset($levels[$one], $levels[$two])
            ? max(0, 1 - abs($levels[$one] - $levels[$two]) * $lossPerLevel)
            : null;
    }
}
