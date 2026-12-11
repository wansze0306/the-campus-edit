<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 *
 * Supplies the registration panel on the public event page: live
 * availability (OPEN / FULL / CLOSED / PAST), seats left and the action for
 * the visitor (register, view registration, fully booked, closed, ...).
 */

namespace App\View\Composers;

use App\Models\Event;
use App\Support\RegistrationAction;
use Illuminate\View\View;

class EventRegistrationPanelComposer
{
    public function compose(View $view): void
    {
        /** @var Event $event */
        $event = $view->getData()['event'];
        $user = auth()->user();
        $latest = RegistrationAction::latestRegistrations($user, [$event->id])[$event->id] ?? null;

        $view->with('action', RegistrationAction::for($event, $user, $latest));
    }
}
