<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Who may manage attendance. Administrators manage every event; club
 * representatives and external organisation users only manage events of
 * their own active organisation (the same ownership rule as Event
 * Management). Everyone else receives 404, so changing an event or
 * attendance ID in a URL reveals nothing (IDOR prevention). Students never
 * pass these checks, so they cannot check themselves in.
 */

namespace App\Policies;

use App\Models\Attendance;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class AttendancePolicy
{
    public function manage(User $user, Event $event): Response
    {
        return $this->managesEvent($user, $event) ? Response::allow() : Response::denyAsNotFound();
    }

    /**
     * Students may open only their own attendance QR page (IDOR: others get 404).
     */
    public function viewQr(User $user, Registration $registration): Response
    {
        return (int) $registration->user_id === (int) $user->id
            ? Response::allow()
            : Response::denyAsNotFound();
    }

    public function correct(User $user, Attendance $attendance): Response
    {
        $event = $attendance->registration?->event;

        return $event !== null && $this->managesEvent($user, $event) ? Response::allow() : Response::denyAsNotFound();
    }

    private function managesEvent(User $user, Event $event): bool
    {
        if ($user->isAdministrator()) {
            return true;
        }

        return $user->isOrganiser()
            && $user->organisation_id !== null
            && $user->organisation?->is_active === true
            && $event->organisation_id !== null
            && (int) $event->organisation_id === (int) $user->organisation_id;
    }
}
