<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * When check-in is allowed: from attendance.early_checkin_minutes before
 * the event starts until the event ends (opening inclusive, end
 * exclusive). All comparisons use the stored UTC values; messages show
 * Malaysia Time.
 */

namespace App\Services\Attendance;

use App\Models\Event;
use App\Support\CampusTime;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

final class CheckInWindow
{
    public function opensAt(Event $event): CarbonImmutable
    {
        return CarbonImmutable::instance($event->start_at)->subMinutes((int) config('attendance.early_checkin_minutes', 60));
    }

    public function closesAt(Event $event): CarbonImmutable
    {
        return CarbonImmutable::instance($event->end_at);
    }

    public function isOpen(Event $event, ?CarbonInterface $at = null): bool
    {
        $at ??= now('UTC');

        return $at->greaterThanOrEqualTo($this->opensAt($event)) && $at->lessThan($this->closesAt($event));
    }

    public function hasEnded(Event $event, ?CarbonInterface $at = null): bool
    {
        return ($at ?? now('UTC'))->greaterThanOrEqualTo($this->closesAt($event));
    }

    /**
     * Why check-in is not possible right now (English, Malaysia Time).
     */
    public function closedMessage(Event $event, ?CarbonInterface $at = null): string
    {
        return $this->hasEnded($event, $at)
            ? 'Check-in has closed because the event has ended.'
            : 'Check-in opens at '.CampusTime::format($this->opensAt($event), 'd M Y, g:i A').' ('.CampusTime::LABEL.').';
    }
}
