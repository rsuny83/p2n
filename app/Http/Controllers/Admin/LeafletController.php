<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LeafletFormat;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateLeafletSettingsRequest;
use App\Models\MosquePartner;
use App\Services\QrCode;
use App\Settings\LeafletSettings;
use App\Settings\MembershipSettings;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Leaflets, posters and pictures to share, for everybody or for one mosque.
 */
class LeafletController extends Controller
{
    public function index(Request $request, LeafletSettings $settings): Response
    {
        $mosques = MosquePartner::orderBy('name')->get(['id', 'name', 'city', 'is_active']);

        return Inertia::render('Admin/Leaflets', [
            'mosques' => $mosques,
            'chosen' => $mosques->firstWhere('id', $request->integer('mosque'))?->id,
            'formats' => array_map(fn (LeafletFormat $format): array => [
                'name' => $format->value,
                'label' => $format->label(),
                'purpose' => $format->purpose(),
                'isForPrint' => $format->isForPrint(),
            ], LeafletFormat::cases()),
            'settings' => $request->user()->can('manage settings') ? $settings->toArray() : null,
            'status' => session('status'),
        ]);
    }

    public function show(Request $request, LeafletSettings $settings, MembershipSettings $membership, LeafletFormat $format, ?MosquePartner $mosque = null): View
    {
        $url = $mosque?->joinUrl() ?? route('register');

        return view('pages.leaflet', [
            'format' => $format,
            'mosque' => $mosque,
            'settings' => $settings,
            'qrCode' => QrCode::inlineSvg($url),
            'address' => $mosque === null ? $settings->web_address : Str::after($url, '://'),
            'discount' => $mosque === null ? 0 : $membership->mosque_discount,
            'isPreview' => $request->boolean('preview'),
            // A code made on a test address leads nowhere for other people.
            'isTestAddress' => app()->isLocal(),
        ]);
    }

    public function update(UpdateLeafletSettingsRequest $request, LeafletSettings $settings): RedirectResponse
    {
        $settings->fill([...$request->validated(), 'for_parents' => $request->validated('for_parents')])->save();

        return back()->with('status', 'Saved. New prints and pictures use this. What is already printed stays as it is.');
    }

    /**
     * The code of one mosque on its own.
     */
    public function qrCode(MosquePartner $mosque, string $format): HttpResponse
    {
        return response($format === 'svg' ? QrCode::svg($mosque->joinUrl()) : QrCode::png($mosque->joinUrl()), headers: [
            'Content-Type' => $format === 'svg' ? 'image/svg+xml' : 'image/png',
            'Content-Disposition' => ($format === 'svg' ? 'inline' : 'attachment')."; filename=\"qr-{$mosque->code}.{$format}\"",
        ]);
    }
}
