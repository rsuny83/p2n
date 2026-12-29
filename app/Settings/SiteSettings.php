<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

/**
 * Rules of the site that the super admin can change.
 */
class SiteSettings extends Settings
{
    public bool $require_email_verification;

    /**
     * Whether Google and others may list the site.
     */
    public bool $allow_search_engines;

    /**
     * Whether the team must see a photo ID or a selfie before it can approve a new member.
     */
    public bool $require_identity_check;

    public int $maximum_photos;

    /**
     * How much each factor counts in a match score, from 0 to 10.
     *
     * @var array<string, int>
     */
    public array $match_weights;

    /**
     * Members below this score are not suggested on the dashboard.
     */
    public int $minimum_match_score;

    /**
     * How many new people a member may show interest in on one day.
     */
    public int $interests_per_day;

    /**
     * Whether the site sends these emails at all. Members can switch them off for themselves.
     */
    public bool $email_interests;

    public bool $email_messages;

    /**
     * Whether the team also gets an email about new profiles, reports and memberships. The bell shows them always.
     */
    public bool $email_team;

    public static function group(): string
    {
        return 'site';
    }
}
