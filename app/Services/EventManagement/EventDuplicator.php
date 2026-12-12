<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 *
 * Creates a new Draft event from an existing one using an explicit
 * attribute allowlist. Approval history, registrations, attendance and
 * QR tokens are never copied. Status always comes from the Event model's
 * Draft default (State Pattern) — never assigned from the source.
 */

namespace App\Services\EventManagement;

use App\Models\Event;
use App\Models\User;
use Illuminate\Support\Str;

final class EventDuplicator
{
    public const TITLE_PREFIX = 'Copy of ';

    public const TITLE_MAX = 150;

    /**
     * Fillable event fields that may be copied into a new draft.
     *
     * @var list<string>
     */
    private const FILLABLE_ALLOWLIST = [
        'description',
        'event_category_id',
        'venue_id',
        'start_at',
        'end_at',
        'registration_deadline',
        'capacity',
    ];

    public function duplicate(Event $source, User $actor): Event
    {
        $attributes = ['title' => $this->copyTitle((string) $source->title)];

        foreach (self::FILLABLE_ALLOWLIST as $field) {
            $attributes[$field] = $source->getAttribute($field);
        }

        $copy = new Event($attributes);
        // Non-fillable ownership / banner reuse — still an explicit allowlist, not a full clone.
        $copy->organisation_id = $source->organisation_id;
        $copy->banner_path = $source->banner_path;
        $copy->creator()->associate($actor);
        // status / submitted_at / published_at / cancelled_at stay at model defaults (Draft).
        $copy->save();

        return $copy->fresh(['category', 'venue', 'organisation']) ?? $copy;
    }

    public function copyTitle(string $title): string
    {
        $title = trim($title);

        if (Str::startsWith($title, self::TITLE_PREFIX)) {
            $base = $title;
        } else {
            $base = self::TITLE_PREFIX.$title;
        }

        return Str::limit($base, self::TITLE_MAX, '');
    }
}
