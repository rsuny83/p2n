<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MosquePartner;
use App\Settings\MembershipSettings;
use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;

/**
 * What a mosque hangs up or shares.
 */
class MosqueMaterialController extends Controller
{
    public function poster(MosquePartner $mosque, MembershipSettings $membership): View
    {
        return view('pages.mosque-poster', ['mosque' => $mosque, 'discount' => $membership->is_required ? $membership->mosque_discount : 0]);
    }

    /**
     * SVG is shown on the page and stays sharp in print. PNG is for downloading, because every program opens it.
     */
    public function qrCode(MosquePartner $mosque, string $format): Response
    {
        $renderer = $format === 'svg'
            ? new ImageRenderer(new RendererStyle(600, 2), new SvgImageBackEnd)
            : new GDLibRenderer(1200, 2);

        // Quartile still scans when part of a poster is dirty or damaged.
        $image = (new Writer($renderer))->writeString($mosque->joinUrl(), ecLevel: ErrorCorrectionLevel::Q());

        return response($image, headers: [
            'Content-Type' => $format === 'svg' ? 'image/svg+xml' : 'image/png',
            'Content-Disposition' => ($format === 'svg' ? 'inline' : 'attachment')."; filename=\"qr-{$mosque->code}.{$format}\"",
        ]);
    }
}
