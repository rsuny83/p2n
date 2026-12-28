<?php

namespace App\Http\Middleware;

use App\Enums\ProfileStatus;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureProfileIsApproved
{
    /**
     * Only approved members meet others. With "once", a change that waits for review does not cut off running contacts.
     */
    public function handle(Request $request, Closure $next, string $since = 'now'): Response
    {
        $profile = $request->user()->profile;
        $mayPass = $since === 'once' ? $profile?->wasApproved() : $profile?->status === ProfileStatus::Approved;

        return $mayPass
            ? $next($request)
            : to_route('dashboard')->with('status', 'This opens as soon as our team has approved your profile.');
    }
}
