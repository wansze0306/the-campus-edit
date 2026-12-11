<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 *
 * Adds the visitor's registration action for every card on the All Events
 * directory (Module 1 page) with one query for the whole page, so the
 * Module 1 controller does not need to know about registrations.
 */

namespace App\View\Composers;

use App\Models\Event;
use App\Support\RegistrationAction;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\View\View;

class EventDirectoryActionsComposer
{
    public function compose(View $view): void
    {
        $events = $view->getData()['events'] ?? null;
        $user = auth()->user();
        $actions = [];

        if ($events !== null) {
            $list = collect($events instanceof Paginator ? $events->items() : $events);
            $latest = RegistrationAction::latestRegistrations($user, $list->pluck('id')->all());

            $actions = $list->mapWithKeys(fn (Event $event) => [
                $event->id => RegistrationAction::for($event, $user, $latest[$event->id] ?? null),
            ])->all();
        }

        $view->with('registrationActions', $actions);
    }
}
