<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 *
 * Registers the demo student for two published upcoming demo events.
 * Safe to re-run: an existing active registration is left unchanged.
 */

namespace Database\Seeders;

use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Database\Seeder;

class DemoRegistrationSeeder extends Seeder
{
    public function run(): void
    {
        $student = User::where('email', 'student@campusedit.test')->first();

        if ($student === null) {
            $this->command?->warn('The demo student is missing; demo registrations were not seeded.');

            return;
        }

        $events = Event::query()
            ->published()
            ->upcoming()
            ->whereIn('title', ['Career Development Workshop', 'Innovation and Technology Forum'])
            ->get();

        foreach ($events as $event) {
            $exists = Registration::query()
                ->where('event_id', $event->id)
                ->where('user_id', $student->id)
                ->active()
                ->exists();

            if ($exists) {
                continue;
            }

            $registration = new Registration;
            $registration->registration_code = Registration::generateCode();
            $registration->event()->associate($event);
            $registration->user()->associate($student);
            $registration->status = Registration::STATUS_REGISTERED;
            $registration->active_marker = true;
            $registration->registered_at = now();
            $registration->save();
        }
    }
}
