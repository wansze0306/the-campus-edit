<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 *
 * Renders the registration QR code as an inline SVG on the server
 * (bacon/bacon-qr-code, no external service). The QR only encodes the
 * public confirmation URL, which contains the random registration code
 * and no personal data. It is not an attendance credential.
 */

namespace App\Services\EventRegistration;

use App\Models\Registration;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;

class RegistrationQrCode
{
    public function svg(Registration $registration, int $size = 220): string
    {
        $writer = new Writer(new ImageRenderer(new RendererStyle($size, 1), new SvgImageBackEnd));
        $svg = $writer->writeString($registration->confirmationUrl());

        // Drop the XML declaration so the SVG can be placed inline in HTML.
        return trim((string) preg_replace('/^<\?xml[^>]*\?>/', '', $svg));
    }
}
