<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Report;
use App\Notifications\AccountNotice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function index(Request $request): Response
    {
        $showsHandled = $request->query('show') === 'handled';

        return Inertia::render('Admin/Reports/Index', [
            'show' => $showsHandled ? 'handled' : 'open',
            'totals' => ['open' => Report::whereNull('handled_at')->count(), 'handled' => Report::whereNotNull('handled_at')->count()],
            'reports' => Report::with(['reporter', 'reported.profile'])
                ->withCount('aboutSameMember')
                ->whereNull('handled_at', not: $showsHandled)
                ->orderBy('id', $showsHandled ? 'desc' : 'asc')
                ->paginate(20)->withQueryString()
                ->through(fn (Report $report): array => [
                    'id' => $report->id,
                    'reason' => config("profile.report_reasons.{$report->reason}", $report->reason),
                    'details' => $report->details,
                    'reporter' => $report->reporter->name,
                    'member' => ['name' => $report->reported->name, 'email' => $report->reported->email, 'profileId' => $report->reported->profile?->id],
                    'aboutMember' => $report->about_same_member_count,
                    'sentAt' => $report->created_at->diffForHumans(),
                    'teamNote' => $report->team_note,
                ]),
            'status' => session('status'),
        ]);
    }

    /**
     * Close a report, with a note for the team only.
     */
    public function update(Request $request, Report $report): RedirectResponse
    {
        $note = $request->validate(['team_note' => ['nullable', 'string', 'max:1000']])['team_note'] ?? null;

        $isFirstAnswer = $report->handled_at === null;
        $report->forceFill(['team_note' => $note, 'handled_by' => $request->user()->id, 'handled_at' => now()])->save();

        if ($isFirstAnswer) {
            $report->reporter->notifyLater(AccountNotice::reportHandled());
        }

        return back()->with('status', 'The report is closed.');
    }
}
