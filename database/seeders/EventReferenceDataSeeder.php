<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 *
 * Event categories, venues and organisations. Safe to re-run: existing
 * rows are kept and demo organisers are only linked if they have no
 * organisation yet.
 */

namespace Database\Seeders;

use App\Models\EventCategory;
use App\Models\Organisation;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Database\Seeder;

class EventReferenceDataSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            'Seminar' => 'Talks and forums by academics and industry speakers.',
            'Workshop' => 'Hands-on sessions to build practical skills.',
            'Career Fair' => 'Meet employers and explore internships and careers.',
            'University Activity' => 'Official TAR UMT activities and ceremonies.',
            'Sports' => 'Tournaments, sports days and fitness activities.',
            'Competition' => 'Hackathons, challenges and contests.',
            'Club and Society' => 'Activities organised by student clubs and societies.',
            'Festival' => 'Cultural and creative celebrations on campus.',
        ];

        foreach ($categories as $name => $description) {
            EventCategory::firstOrCreate(['name' => $name], ['description' => $description]);
        }

        $venues = [
            ['Main Hall', 'Main Campus, Setapak', 800],
            ['Student Centre', 'Student Centre, Level 2', 250],
            ['University Hall', 'Main Campus, Block A', 600],
            ['Lecture Theatre 1', 'Block D, Ground Floor', 300],
            ['Innovation Hub', 'Block K, Level 3', 120],
            ['Sports Complex', 'Sports Complex, Main Campus', 500],
        ];

        foreach ($venues as [$name, $location, $capacity]) {
            Venue::firstOrCreate(['name' => $name], ['location' => $location, 'capacity' => $capacity]);
        }

        $club = Organisation::firstOrCreate(['name' => 'Computing Club'], [
            'type' => Organisation::TYPE_CLUB,
            'contact_email' => 'computing.club@campusedit.test',
            'description' => 'Student club for programming, technology and innovation activities.',
        ]);

        $external = Organisation::firstOrCreate(['name' => 'Partner University Career Network'], [
            'type' => Organisation::TYPE_EXTERNAL,
            'contact_email' => 'careers@partner-university.test',
            'website' => 'https://partner-university.test',
            'description' => 'Approved external university partner organising career and industry events.',
        ]);

        $this->linkMember('clubrep@campusedit.test', $club);
        $this->linkMember('partner@campusedit.test', $external);
    }

    private function linkMember(string $email, Organisation $organisation): void
    {
        $user = User::where('email', $email)->first();

        if ($user !== null && $user->organisation_id === null) {
            $user->organisation()->associate($organisation)->save();
        }
    }
}
