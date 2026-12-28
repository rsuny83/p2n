<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSiteSettingsRequest;
use App\Settings\SiteSettings;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class SiteSettingsController extends Controller
{
    public function edit(SiteSettings $site): Response
    {
        return Inertia::render('Admin/SiteSettings', [
            'settings' => $site->toArray(),
            'factors' => config('profile.match_factors'),
            'status' => session('status'),
        ]);
    }

    public function update(UpdateSiteSettingsRequest $request, SiteSettings $site): RedirectResponse
    {
        $site->fill($request->settings())->save();

        return back()->with('status', 'Site rules saved.');
    }
}
