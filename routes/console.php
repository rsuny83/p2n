<?php

use App\Enums\MembershipPlan;
use App\Models\Subscription;
use App\Models\User;
use App\Notifications\MembershipNews;
use Illuminate\Foundation\Inspiring;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('app:make-super-admin {email}', function (string $email) {
    $user = User::where('email', $email)->first();

    if (! $user) {
        $this->error('No user has this email address. Register the account first.');

        return 1;
    }

    $user->assignRole('super-admin');
    $this->info("{$user->name} is now a super admin.");
})->purpose('Give a registered user the super admin role');

Artisan::command('app:send-renewal-reminders', function () {
    // A monthly membership renews too often for a reminder.
    Subscription::with('user')
        ->where('stripe_status', 'active')
        ->whereNull('ends_at')
        ->whereIn('plan', [MembershipPlan::HalfYearly, MembershipPlan::Yearly])
        ->whereBetween('renews_at', [today()->addDays(7), today()->addDays(7)->endOfDay()])
        ->each(fn (Subscription $subscription) => $subscription->user?->notifyLater(MembershipNews::renewsSoon($subscription)));
})->purpose('Tell members a week before a long membership renews');

Schedule::command('app:send-renewal-reminders')->dailyAt('09:00');
Schedule::call(fn () => DatabaseNotification::where('created_at', '<', now()->subDays(90))->delete())->name('delete old notices')->daily();
