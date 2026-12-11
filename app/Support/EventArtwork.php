<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 *
 * Editorial photography from the original homepage design, used for
 * events that do not have their own banner image yet.
 */

namespace App\Support;

use App\Models\Event;

final class EventArtwork
{
    /** @var list<array{0: string, 1: string}> image URL and tagline */
    private const PIECES = [
        ['https://images.unsplash.com/photo-1523580494863-6f3031224c94', 'Ideas in motion.'],
        ['https://images.unsplash.com/photo-1517486808906-6ca8b3f04846', 'Create. Connect.'],
        ['https://images.unsplash.com/photo-1511578314322-379afb476865', 'Together we grow.'],
        ['https://images.unsplash.com/photo-1540575467063-178a50c2df87', 'Think beyond.'],
    ];

    /**
     * @return array{0: string, 1: string} base image URL and tagline
     */
    public static function piece(int $index): array
    {
        return self::PIECES[$index % count(self::PIECES)];
    }

    /**
     * The event's own banner, or a stable fallback image for that event.
     */
    public static function imageFor(Event $event, int $width = 1200): string
    {
        return $event->bannerUrl() ?? self::piece(max(0, $event->id - 1))[0].'?w='.$width;
    }
}
