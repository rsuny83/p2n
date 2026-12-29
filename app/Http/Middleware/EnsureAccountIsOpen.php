<?php

namespace App\Http\Middleware;

use App\Enums\ProfileStatus;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsOpen
{
    /**
     * A suspended member is logged out on the next click, and right after every new login.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->profile?->status !== ProfileStatus::Suspended) {
            return $next($request);
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login')->with('status', 'Your account is suspended, so you cannot log in at the moment. If you think this is a mistake, please write to us through the contact page.');
    }
}
