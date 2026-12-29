<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\FindsMembers;
use App\Models\Report;
use App\Notifications\TeamAlert;
use App\Services\Connections;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ReportController extends Controller
{
    use FindsMembers;

    /**
     * Tell the team about somebody. A second report before the answer replaces the first.
     */
    public function store(Request $request, int $profile): RedirectResponse
    {
        $report = $request->validate([
            'reason' => ['required', Rule::in(array_keys(config('profile.report_reasons')))],
            'details' => ['nullable', 'required_if:reason,other', 'string', 'max:1000'],
        ], ['details.required_if' => 'Please tell us what happened.']);
        $member = $this->knownMember($request, $profile, new Connections($request->user()));

        $saved = Report::updateOrCreate(
            ['reporter_id' => $request->user()->id, 'reported_id' => $member->user_id, 'handled_at' => null],
            ['details' => null, ...$report],
        );

        if ($saved->wasRecentlyCreated) {
            TeamAlert::reportReceived($saved)->send();
        }

        return back()->with('status', "Thank you. Our team looks into it. {$member->user->firstName()} does not hear that it was you.");
    }
}
