<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 *
 * The homepage Event Gallery and Campus Timeline read published events
 * while keeping the original markup, and fall back to the original
 * editorial content when nothing is published.
 */

namespace Tests\Feature\EventManagement;

use App\Models\Event;
use App\Models\EventCategory;
use App\Models\Organisation;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomepageEventsTest extends TestCase
{
    use RefreshDatabase;

    public function test_published_upcoming_events_appear_in_gallery_and_timeline(): void
    {
        $category = EventCategory::factory()->create(['name' => 'Workshop']);
        $venue = Venue::factory()->create(['name' => 'Innovation Hub']);
        // 2:30 PM Malaysia Time is stored as 6:30 AM UTC.
        $start = now('Asia/Kuala_Lumpur')->addDays(9)->setTime(14, 30);
        Event::factory()->published()->create([
            'title' => 'Robotics Bootcamp',
            'event_category_id' => $category->id,
            'venue_id' => $venue->id,
            'start_at' => $start->copy()->utc(),
            'end_at' => $start->copy()->addHours(2)->utc(),
        ]);

        $html = $this->get(route('home'))->assertOk()->getContent();

        $this->assertStringContainsString('data-title="Robotics Bootcamp"', $html);
        $this->assertStringContainsString('>Robotics Bootcamp</a></h4>', $html);
        $this->assertStringContainsString('01 / WORKSHOP', $html);
        $this->assertStringContainsString('<h3>Robotics Bootcamp</h3><p>2:30 PM - Innovation Hub</p>', $html);
        $this->assertStringContainsString('data-category="workshop"', $html);
        $this->assertStringContainsString('data-filter="workshop">WORKSHOP</button>', $html);
        // The static gallery card and timeline item are replaced.
        $this->assertStringNotContainsString('<span>28 NOV</span>', $html);
        $this->assertStringNotContainsString('28<small>NOV</small>', $html);
    }

    public function test_unpublished_past_and_cancelled_events_are_not_shown(): void
    {
        Event::factory()->create(['title' => 'Secret Draft']);
        Event::factory()->pendingApproval()->create(['title' => 'Waiting Event']);
        Event::factory()->rejected()->create(['title' => 'Rejected Event']);
        Event::factory()->cancelled()->create(['title' => 'Cancelled Event']);
        Event::factory()->published()->create(['title' => 'Past Event', 'start_at' => now()->subDays(3), 'end_at' => now()->subDays(3)->addHour()]);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Secret Draft')
            ->assertDontSee('Waiting Event')
            ->assertDontSee('Rejected Event')
            ->assertDontSee('Cancelled Event')
            ->assertDontSee('Past Event');
    }

    public function test_original_editorial_content_is_kept_when_nothing_is_published(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<span>28 NOV</span>', false)
            ->assertSee('28<small>NOV</small>', false)
            ->assertSee('data-filter="festival"', false)
            ->assertSee('id="event-gallery"', false)
            ->assertSee('class="timeline-list"', false);
    }

    public function test_homepage_design_features_are_preserved_with_database_events(): void
    {
        $events = Event::factory()->count(3)->published()->create();

        $html = $this->get(route('home'))
            ->assertOk()
            ->assertSee('id="poster-wall"', false)
            ->assertSee('poster-trigger', false)
            ->assertSee('id="nav-toggle"', false)
            ->assertSee('id="mobile-nav"', false)
            ->assertSee('id="spotlight-modal"', false)
            ->assertSee('event-preview-trigger', false)
            ->assertSee('id="gallery-prev"', false)
            ->assertSee('class="timeline-filters"', false)
            ->assertSee('id="moments"', false)
            ->assertSee('class="editorial-strip"', false)
            ->assertSee('class="closing-section"', false)
            ->getContent();

        // Published posters are native anchors (no JS-only data-url navigation).
        $this->assertStringNotContainsString('data-url=', $html);
        foreach ($events as $event) {
            $this->assertStringContainsString(
                'href="'.route('events.show', $event).'"',
                $html
            );
        }
    }

    public function test_student_homepage_shows_my_attendance_navigation(): void
    {
        $student = User::factory()->create();

        $this->actingAs($student)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('My Attendance')
            ->assertSee('href="'.route('attendance.mine').'"', false);

        $this->actingAs(User::factory()->administrator()->create())
            ->get(route('home'))
            ->assertOk()
            ->assertDontSee('>My Attendance</a>', false);
    }

    public function test_manage_events_link_is_shown_only_to_organisers_and_administrators(): void
    {
        $link = 'href="'.route('manage.dashboard').'"';
        $rep = User::factory()->clubRepresentative()->create(['organisation_id' => Organisation::factory()->create()->id]);

        $this->get(route('home'))->assertDontSee($link, false);
        $this->actingAs(User::factory()->create())->get(route('home'))->assertDontSee($link, false);
        $this->actingAs($rep)->get(route('home'))->assertSee($link, false)->assertSee('Manage Events');
        $this->actingAs(User::factory()->externalOrganisation()->create())->get(route('home'))->assertSee($link, false);
        $this->actingAs(User::factory()->administrator()->create())->get(route('home'))->assertSee($link, false);
    }
}
