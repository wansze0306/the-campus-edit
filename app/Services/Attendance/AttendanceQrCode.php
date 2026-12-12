<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Renders an attendance QR payload as an inline SVG (bacon/bacon-qr-code,
 * already used by Module 2). The QR encodes only the signed attendance
 * token (TCEA1...), never a name, email, registration ID or user ID.
 */

namespace App\Services\Attendance;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

final class AttendanceQrCode
{
    public function svg(string $payload, int $size = 240): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle($size, 1), new SvgImageBackEnd));
        $svg = $writer->writeString($payload);

        return trim((string) preg_replace('/^<\?xml[^>]*\?>/', '', $svg));
    }
}
