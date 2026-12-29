<?php

namespace App\Services;

use BaconQrCode\Common\ErrorCorrectionLevel;
use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class QrCode
{
    /**
     * Stays sharp at every size.
     */
    public static function svg(string $url): string
    {
        return self::write(new ImageRenderer(new RendererStyle(600, 2), new SvgImageBackEnd), $url);
    }

    /**
     * For inside a page, where the XML declaration of a separate file is not allowed.
     */
    public static function inlineSvg(string $url): string
    {
        return preg_replace('/^\s*<\?xml.*?\?>\s*/', '', self::svg($url));
    }

    /**
     * For downloading, because every program opens it.
     */
    public static function png(string $url): string
    {
        return self::write(new GDLibRenderer(1200, 2), $url);
    }

    /**
     * Quartile still scans when a part of the print is dirty or damaged.
     */
    private static function write(ImageRenderer|GDLibRenderer $renderer, string $url): string
    {
        return (new Writer($renderer))->writeString($url, ecLevel: ErrorCorrectionLevel::Q());
    }
}
