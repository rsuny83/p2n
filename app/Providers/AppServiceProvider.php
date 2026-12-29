<?php

namespace App\Providers;

use App\Models\Subscription;
use App\Models\User;
use App\Settings\MailSettings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use Laravel\Cashier\Cashier;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Read the mail account from the settings only when something is sent.
        $this->app->resolving('mail.manager', fn () => $this->app->make(MailSettings::class)->apply());

        // Our own webhook route refuses everything until the signing secret is saved.
        Cashier::ignoreRoutes();
        Cashier::useSubscriptionModel(Subscription::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Vite::prefetch(concurrency: 3);

        Model::preventLazyLoading(! $this->app->isProduction());

        Password::defaults(fn (): Password => $this->app->isProduction()
            ? Password::min(10)->letters()->numbers()->uncompromised()
            : Password::min(8));

        // The super admin may do everything.
        Gate::before(fn (User $user): ?bool => $user->hasRole('super-admin') ? true : null);
    }
}
