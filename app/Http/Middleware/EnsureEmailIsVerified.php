<?php

namespace App\Http\Middleware;

use App\Settings\SiteSettings;
use Closure;
use Illuminate\Auth\Middleware\EnsureEmailIsVerified as Middleware;

class EnsureEmailIsVerified extends Middleware
{
    /**
     * Ask for a confirmed email address, unless the super admin has switched that off.
     */
    public function handle($request, Closure $next, $redirectToRoute = null)
    {
        return app(SiteSettings::class)->require_email_verification
            ? parent::handle($request, $next, $redirectToRoute)
            : $next($request);
    }
}
