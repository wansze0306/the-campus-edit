<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 *
 * Timezone strategy: the database stores UTC, users see and type
 * Malaysia Time (Asia/Kuala_Lumpur). Every conversion between the two
 * goes through this class so UTC and local values are never mixed.
 */

namespace App\Support;

use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

final class CampusTime
{
    /** Format used by <input type="datetime-local">. */
    public const INPUT_FORMAT = 'Y-m-d\TH:i';

    public const LABEL = 'Malaysia Time (MYT, UTC+8)';

    public static function zone(): string
    {
        return config('app.display_timezone', 'Asia/Kuala_Lumpur');
    }

    /**
     * A stored (UTC) value expressed in Malaysia Time, for display.
     */
    public static function local(?CarbonInterface $value): ?CarbonImmutable
    {
        return $value === null ? null : CarbonImmutable::instance($value)->setTimezone(self::zone());
    }

    public static function format(?CarbonInterface $value, string $format, string $fallback = ''): string
    {
        return self::local($value)?->format($format) ?? $fallback;
    }

    /**
     * A stored (UTC) value as a Malaysia wall-clock datetime-local value.
     */
    public static function toInput(?CarbonInterface $value): ?string
    {
        return self::local($value)?->format(self::INPUT_FORMAT);
    }

    /**
     * A Malaysia wall-clock value typed by a user, converted to UTC for storage.
     */
    public static function fromInput(?string $value): ?Carbon
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return Carbon::parse($value, self::zone())->utc();
    }

    /**
     * "Now" as a Malaysia wall-clock string, so date rules can compare it
     * with the user's (local) input without mixing timezones.
     */
    public static function nowAsInput(): string
    {
        return now(self::zone())->format('Y-m-d H:i:s');
    }
}
