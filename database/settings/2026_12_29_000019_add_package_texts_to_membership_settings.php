<?php

use Spatie\LaravelSettings\Migrations\SettingsMigration;

return new class extends SettingsMigration
{
    public function up(): void
    {
        $features = [
            'Write first once your interest is mutual',
            'Unlimited conversations with your mutual matches',
            'All your matches, scored on what you both look for',
            'Every search filter, with the best matches first',
        ];

        $this->migrator->add('membership.plans', [
            'monthly' => ['name' => 'Monthly', 'tagline' => 'Take a first look, month by month.', 'badge' => '', 'features' => $features, 'is_shown' => true],
            'half_yearly' => ['name' => 'Six months', 'tagline' => 'Time to get to know somebody well.', 'badge' => '', 'features' => $features, 'is_shown' => true],
            'yearly' => ['name' => 'Yearly', 'tagline' => 'A whole year for a calm search, at the lowest monthly cost.', 'badge' => 'Best value', 'features' => $features, 'is_shown' => true],
        ]);
        $this->migrator->add('membership.highlighted_plan', 'yearly');
        $this->migrator->add('membership.page_title', 'One membership, everything included');
        $this->migrator->add('membership.page_intro', 'The same features and the same price for everyone.');
        $this->migrator->add('membership.page_note', 'Memberships renew by themselves until you cancel. You can cancel at any time in your account, and keep everything until the last day you paid for. Fees are generally not refunded, except where UK consumer law gives you the right to a refund, or in exceptional circumstances.');
        $this->migrator->add('membership.guest_button', 'Join for free first');
        $this->migrator->add('membership.free_features', [
            'Your own profile, with photos you control',
            'Browse members and filter by age and town',
            'Send and receive interests, and see who said yes',
            'Answer when somebody writes to you',
            'Block and report in one step',
        ]);
        $this->migrator->add('membership.full_features', [
            'Start a private conversation once interest is mutual',
            'Unlimited conversations with your mutual matches',
            'All your matches, scored on what you both look for',
            'Best matches first in the search',
            'Filter by practice, education, family, background and more',
        ]);
    }
};
