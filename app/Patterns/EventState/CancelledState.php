<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 *
 * Design Pattern: State - Concrete State "Cancelled".
 *
 * Final state. Kept (not deleted) so registrations and attendance records
 * in other modules still point to a real event; other modules can still
 * read it through the Event Information API to learn it was cancelled.
 */

namespace App\Patterns\EventState;

class CancelledState extends AbstractEventState
{
    public const NAME = 'cancelled';

    public function name(): string
    {
        return self::NAME;
    }

    public function label(): string
    {
        return 'Cancelled';
    }

    public function isVisibleToServices(): bool
    {
        return true;
    }
}
