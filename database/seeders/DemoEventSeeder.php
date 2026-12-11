<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 *
 * Demo events in every lifecycle state. Each event is created as a draft
 * and moved through the State pattern, so the approval history is real.
 * Events whose title already exists are skipped.
 */

namespace Database\Seeders;

use App\Models\Event;
use App\Models\EventCategory;
use App\Models\Organisation;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Database\Seeder;
use App\Support\CampusTime;

class DemoEventSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@campusedit.test')->first();
        $clubRep = User::where('email', 'clubrep@campusedit.test')->first();
        $partner = User::where('email', 'partner@campusedit.test')->first();
        $club = Organisation::where('name', 'Computing Club')->first();
        $external = Organisation::where('name', 'Partner University Career Network')->first();

        if (! $admin || ! $clubRep || ! $partner || ! $club || ! $external) {
            $this->command?->warn('Demo users or organisations are missing; demo events were not seeded.');

            return;
        }

        $events = [
            ['Career Development Workshop', 'Workshop', 'Main Hall', $club, $clubRep, '2026-12-18 10:00', 3, 200,
                'Explore career pathways, build professional confidence and discover practical ways to prepare for your future.',
                fn (Event $e) => [$e->submit($clubRep), $e->approve($admin, 'Approved. Great topic for final-year students.')]],
            ['The Creative Week', 'Festival', 'Student Centre', null, $admin, '2026-12-22 14:00', 4, 200,
                'A celebration of creativity, imagination and student expression through interactive campus experiences.',
                fn (Event $e) => $e->publish($admin)],
            ['Campus Creative Festival', 'Festival', 'University Hall', null, $admin, '2027-01-09 09:00', 8, 500,
                'Discover student creativity, connect with the campus community and enjoy a day of shared experiences.',
                fn (Event $e) => $e->publish($admin)],
            ['Innovation and Technology Forum', 'Seminar', 'Lecture Theatre 1', $external, $partner, '2027-01-14 11:00', 3, 250,
                'Explore new perspectives on technology, innovation and the ideas shaping tomorrow.',
                fn (Event $e) => [$e->submit($partner), $e->approve($admin)]],
            ['Ideas Lab: Creative Challenge', 'Competition', 'Innovation Hub', $club, $clubRep, '2027-01-20 13:00', 5, 100,
                'Put your ideas into action, challenge your creativity and explore new possibilities.',
                fn (Event $e) => $e->submit($clubRep)],
            ['Inter-Faculty Futsal Cup', 'Sports', 'Sports Complex', $club, $clubRep, '2027-02-03 08:00', 9, 300,
                'A friendly futsal tournament between faculty teams. Draft details are still being confirmed.',
                fn (Event $e) => null],
            ['Industry Networking Night', 'Career Fair', 'Main Hall', $external, $partner, '2027-01-28 18:30', 3, 400,
                'Meet industry professionals and alumni over an evening of networking.',
                fn (Event $e) => [$e->submit($partner), $e->reject($admin, 'Please confirm the list of participating companies and add a registration deadline.')]],
        ];

        foreach ($events as [$title, $category, $venue, $organisation, $creator, $start, $hours, $capacity, $description, $lifecycle]) {
            if (Event::where('title', $title)->exists()) {
                continue;
            }

            $startAt = CampusTime::fromInput($start);

            $event = new Event([
                'title' => $title,
                'description' => $description,
                'event_category_id' => EventCategory::where('name', $category)->value('id'),
                'venue_id' => Venue::where('name', $venue)->value('id'),
                'start_at' => $startAt,
                'end_at' => $startAt->copy()->addHours($hours),
                'registration_deadline' => $startAt->copy()->subDays(2),
                'capacity' => $capacity,
            ]);
            $event->organisation()->associate($organisation);
            $event->creator()->associate($creator);
            $event->save();

            $lifecycle($event);
        }
    }
}
