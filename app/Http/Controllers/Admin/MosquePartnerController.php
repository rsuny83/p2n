<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ProfileStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SaveMosquePartnerRequest;
use App\Models\MosquePartner;
use App\Models\User;
use App\Settings\MembershipSettings;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class MosquePartnerController extends Controller
{
    public function index(MembershipSettings $settings): Response
    {
        return Inertia::render('Admin/Mosques/Index', [
            'mosques' => MosquePartner::withCount([
                'members',
                'members as approved_members_count' => fn (Builder $members) => $members
                    ->whereRelation('profile', 'status', ProfileStatus::Approved),
                'members as paid_members_count' => fn (Builder $members) => $members
                    ->whereHas('subscriptions', fn (Builder $subscriptions) => $subscriptions->started()),
            ])
                ->orderByDesc('is_active')->orderBy('name')
                ->paginate(12)
                ->through(fn (MosquePartner $mosque): array => [
                    ...$mosque->only('id', 'name', 'city', 'contact_name', 'contact_email', 'is_active'),
                    'joinUrl' => $mosque->joinUrl(),
                    'joined' => $mosque->members_count,
                    'approved' => $mosque->approved_members_count,
                    'paid' => $mosque->paid_members_count,
                ]),
            'discount' => $settings->is_required ? $settings->mosque_discount : 0,
            'totals' => [
                'active' => MosquePartner::where('is_active', true)->count(),
                'joined' => User::whereNotNull('mosque_partner_id')->count(),
            ],
            'status' => session('status'),
        ]);
    }

    public function store(SaveMosquePartnerRequest $request): RedirectResponse
    {
        $mosque = MosquePartner::create($request->validated());

        return to_route('admin.mosques.index')->with('status', "{$mosque->name} is added. Its link and QR code are ready.");
    }

    public function update(SaveMosquePartnerRequest $request, MosquePartner $mosque): RedirectResponse
    {
        $mosque->update($request->validated());

        return back()->with('status', "{$mosque->name} is saved.");
    }

    public function destroy(MosquePartner $mosque): RedirectResponse
    {
        $mosque->delete();

        return to_route('admin.mosques.index')->with('status', "{$mosque->name} is deleted.");
    }
}
