<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 *
 * Public event directory (/events) and public event pages (/events/{id}):
 * open to guests and every role, published events only.
 * The clock is frozen at 11 Dec 2026 10:00 UTC (6:00 PM in Malaysia).
 */

namespace Tests\Feature\EventManagement;

use App\Models\Event;
use App\Models\EventApproval;
use App\Models\EventCategory;
use App\Models\Organisation;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PublicEventsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->stubAttendanceInformationApi();
        $this->travelTo(Carbon::parse('2026-12-11 10:00:00', 'UTC'));
    }

    private function published(array $attributes = []): Event
    {
        $start = Carbon::parse('2027-01-10 02:00:00', 'UTC');

        return Event::factory()->published()->create(array_merge([
            'start_at' => $start,
            'end_at' => $start->copy()->addHours(3),
        ], $attributes));
    }

    /**
     * @return array<string, Event>
     */
    private function unpublishedEvents(): array
    {
        return [
            'draft' => Event::factory()->create(['title' => 'Hidden Draft Event']),
            'pending' => Event::factory()->pendingApproval()->create(['title' => 'Hidden Pending Event']),
            'rejected' => Event::factory()->rejected()->create(['title' => 'Hidden Rejected Event']),
            'cancelled' => Event::factory()->cancelled()->create(['title' => 'Hidden Cancelled Event']),
        ];
    }

    public function test_guest_can_access_all_events(): void
    {
        $this->published(['title' => 'Open Day Showcase']);

        $this->get(route('events.index'))
            ->assertOk()
            ->assertSee('Every event,')
            ->assertSee('Open Day Showcase')
            ->assertSee('Sign In');
    }

    public function test_student_and_every_other_role_can_access_all_events(): void
    {
        $this->published(['title' => 'Open Day Showcase']);

        foreach ([User::factory()->create(), User::factory()->clubRepresentative()->create(), User::factory()->administrator()->create()] as $user) {
            $this->actingAs($user)->get(route('events.index'))
                ->assertOk()
                ->assertSee('Open Day Showcase')
                ->assertSee('LOG OUT')
                ->assertDontSee('Sign In');
        }
    }

    public function test_guest_can_view_published_event_details(): void
    {
        $club = Organisation::factory()->create(['name' => 'Computing Club', 'contact_email' => 'private.contact@club.test']);
        $venue = Venue::factory()->create(['name' => 'Main Hall', 'location' => 'Block A, Level 2']);
        $event = $this->published([
            'title' => 'Robotics Showcase',
            'description' => "Build robots together.\nBring a friend.",
            'organisation_id' => $club->id,
            'venue_id' => $venue->id,
        ]);

        $this->get(route('events.show', $event))
            ->assertOk()
            ->assertSee('Robotics Showcase')
            ->assertSee('Build robots together.<br />', false)
            ->assertSee('class="event-public-about"', false)
            ->assertSee('class="event-public-info"', false)
            ->assertSee('ABOUT THIS EVENT')
            ->assertSee('EVENT INFORMATION')
            ->assertSee('Main Hall')
            ->assertSee('Block A, Level 2')
            ->assertSee('Computing Club')
            ->assertSee($event->category->name)
            ->assertDontSee('private.contact@club.test');
    }

    public function test_student_can_view_published_event_details(): void
    {
        $event = $this->published(['title' => 'Robotics Showcase']);

        $this->actingAs(User::factory()->create())
            ->get(route('events.show', $event))
            ->assertOk()
            ->assertSee('Robotics Showcase');
    }

    public function test_draft_pending_rejected_and_cancelled_events_are_not_publicly_listed(): void
    {
        $this->published(['title' => 'Visible Published Event']);
        $hidden = $this->unpublishedEvents();

        foreach (['upcoming', 'all'] as $when) {
            $response = $this->get(route('events.index', ['when' => $when]))->assertOk()->assertSee('Visible Published Event');

            foreach ($hidden as $event) {
                $response->assertDontSee($event->title);
            }
        }
    }

    public function test_unpublished_event_details_return_404(): void
    {
        $student = User::factory()->create();

        foreach ($this->unpublishedEvents() as $state => $event) {
            $this->get(route('events.show', $event))->assertNotFound();
            $this->actingAs($student)->get(route('events.show', $event))->assertNotFound();
        }

        $this->get('/events/99999')->assertNotFound();
        $this->get('/events/abc')->assertNotFound();
    }

    public function test_search_matches_event_names(): void
    {
        $this->published(['title' => 'Machine Learning Bootcamp']);
        $this->published(['title' => 'Charity Fun Run']);

        $this->get(route('events.index', ['search' => 'learning']))
            ->assertOk()
            ->assertSee('Machine Learning Bootcamp')
            ->assertDontSee('Charity Fun Run');

        $this->get(route('events.index', ['search' => 'quantum']))
            ->assertOk()
            ->assertSee('No events match your search.')
            ->assertSee('“quantum”', false);
    }

    public function test_category_filter_shows_only_that_category(): void
    {
        $workshop = EventCategory::factory()->create(['name' => 'Workshop', 'is_active' => true]);
        $sports = EventCategory::factory()->create(['name' => 'Sports', 'is_active' => true]);
        $this->published(['title' => 'Design Workshop', 'event_category_id' => $workshop->id]);
        $this->published(['title' => 'Futsal League', 'event_category_id' => $sports->id]);

        $this->get(route('events.index', ['category' => 'workshop']))
            ->assertOk()
            ->assertSee('Design Workshop')
            ->assertDontSee('Futsal League')
            ->assertSee('<option value="workshop" selected>Workshop</option>', false);
    }

    public function test_upcoming_is_the_default_and_all_includes_past_events(): void
    {
        $this->published(['title' => 'Later Event', 'start_at' => Carbon::parse('2027-02-01 02:00', 'UTC'), 'end_at' => Carbon::parse('2027-02-01 04:00', 'UTC')]);
        $this->published(['title' => 'Sooner Event', 'start_at' => Carbon::parse('2026-12-20 02:00', 'UTC'), 'end_at' => Carbon::parse('2026-12-20 04:00', 'UTC')]);
        $this->published(['title' => 'Finished Event', 'start_at' => Carbon::parse('2026-11-01 02:00', 'UTC'), 'end_at' => Carbon::parse('2026-11-01 04:00', 'UTC')]);

        $this->get(route('events.index'))
            ->assertOk()
            ->assertSeeInOrder(['Sooner Event', 'Later Event'])
            ->assertDontSee('Finished Event');

        $this->get(route('events.index', ['when' => 'all']))
            ->assertOk()
            ->assertSeeInOrder(['Sooner Event', 'Later Event', 'Finished Event'])
            ->assertSee('<span class="directory-card-flag is-past">PAST</span>', false);
    }

    public function test_pagination_works_and_keeps_filters(): void
    {
        $category = EventCategory::factory()->create(['name' => 'Seminar', 'is_active' => true]);
        foreach (range(1, 11) as $i) {
            $this->published([
                'title' => sprintf('Tech Seminar %02d', $i),
                'event_category_id' => $category->id,
                'start_at' => Carbon::parse('2027-01-01 02:00', 'UTC')->addDays($i),
                'end_at' => Carbon::parse('2027-01-01 04:00', 'UTC')->addDays($i),
            ]);
        }

        $page1 = $this->get(route('events.index', ['search' => 'Tech', 'category' => 'seminar']))->assertOk();
        $page1->assertSee('Tech Seminar 01')->assertSee('Tech Seminar 09')->assertDontSee('Tech Seminar 10');
        $page1->assertSee('Showing 1–9 of 11');
        $this->assertMatchesRegularExpression('/href="[^"]*\/events\?[^"]*search=Tech[^"]*category=seminar[^"]*page=2"[^>]*rel="next"/', html_entity_decode($page1->getContent()));

        $this->get(route('events.index', ['search' => 'Tech', 'category' => 'seminar', 'page' => 2]))
            ->assertOk()
            ->assertSee('Tech Seminar 10')
            ->assertSee('Tech Seminar 11')
            ->assertDontSee('Tech Seminar 09')
            ->assertSee('Showing 10–11 of 11');
    }

    public function test_event_times_display_in_malaysia_time(): void
    {
        // 02:00 UTC is 10:00 AM in Malaysia; 17:00 UTC on 9 Mar is 1:00 AM on 10 Mar.
        $event = $this->published([
            'title' => 'Morning Talk',
            'start_at' => Carbon::parse('2027-03-10 02:00:00', 'UTC'),
            'end_at' => Carbon::parse('2027-03-10 05:00:00', 'UTC'),
            'registration_deadline' => Carbon::parse('2027-03-09 10:00:00', 'UTC'),
        ]);
        $late = $this->published([
            'title' => 'Midnight Hackathon',
            'start_at' => Carbon::parse('2027-03-09 17:00:00', 'UTC'),
            'end_at' => Carbon::parse('2027-03-09 23:00:00', 'UTC'),
        ]);

        $this->get(route('events.index'))
            ->assertSee('Wed, 10 Mar 2027 · 10:00 AM – 1:00 PM')
            ->assertSee('Wed, 10 Mar 2027 · 1:00 AM – 7:00 AM');

        $this->get(route('events.show', $event))
            ->assertSee('Wednesday, 10 Mar 2027<br><strong>10:00 AM</strong>', false)
            ->assertSee('Wednesday, 10 Mar 2027<br><strong>1:00 PM</strong>', false)
            ->assertSee('09 Mar 2027, 6:00 PM')
            ->assertSee('Malaysia Time (MYT, UTC+8)')
            ->assertDontSee('2:00 AM');

        $this->get(route('events.show', $late))->assertSee('Wednesday, 10 Mar 2027<br><strong>1:00 AM</strong>', false);
    }

    public function test_invalid_filters_show_an_error_state(): void
    {
        $this->published(['title' => 'Visible Published Event']);

        $this->get(route('events.index', ['category' => 'does-not-exist']))
            ->assertStatus(422)
            ->assertSee('We could not apply those filters.')
            ->assertSee('The selected category does not exist.')
            ->assertDontSee('Visible Published Event');

        $this->get(route('events.index', ['when' => 'drafts']))->assertStatus(422)->assertSee('Please choose upcoming or all published events.');
        $this->get('/events?search[]=x')->assertStatus(422)->assertSee('The search must be plain text.');
        $this->get(route('events.index', ['search' => str_repeat('a', 101)]))->assertStatus(422);
        $this->get(route('events.index', ['page' => 'abc']))->assertStatus(422);
    }

    public function test_empty_directory_shows_an_empty_state(): void
    {
        $this->unpublishedEvents();

        $this->get(route('events.index'))
            ->assertOk()
            ->assertSee('No upcoming events yet.')
            ->assertSee('VIEW ALL PUBLISHED EVENTS');
    }

    public function test_user_content_is_escaped_and_private_workflow_data_is_never_shown(): void
    {
        $event = $this->published([
            'title' => '<script>alert("title")</script> Night',
            'description' => '<img src=x onerror=alert(1)> A safe description for everyone.',
        ]);
        EventApproval::factory()->create(['event_id' => $event->id, 'remarks' => 'Internal reviewer remark']);

        foreach ([route('events.index'), route('events.show', $event)] as $url) {
            $html = $this->get($url)->assertOk()->getContent();
            $this->assertStringNotContainsString('<script>alert("title")</script>', $html);
            $this->assertStringNotContainsString('<img src=x onerror', $html);
            $this->assertStringContainsString('&lt;script&gt;', $html);
            $this->assertStringNotContainsString('Internal reviewer remark', $html);
            $this->assertStringNotContainsString($event->creator->email, $html);
        }
    }

    public function test_listing_eager_loads_relations_without_n_plus_one_queries(): void
    {
        $this->published();
        DB::enableQueryLog();
        $this->get(route('events.index'))->assertOk();
        $fewEvents = count(DB::getQueryLog());

        foreach (range(1, 8) as $i) {
            $this->published(['organisation_id' => Organisation::factory()->create()->id]);
        }
        DB::flushQueryLog();
        $this->get(route('events.index'))->assertOk();

        $this->assertSame($fewEvents, count(DB::getQueryLog()), 'Query count must not grow with the number of events.');
    }

    public function test_management_routes_stay_protected(): void
    {
        $event = $this->published();

        $this->get(route('manage.events.show', $event))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get(route('manage.events.show', $event))->assertForbidden();
    }

    public function test_event_details_page_shows_no_registration_availability_badge(): void
    {
        $event = $this->published([
            'title' => 'Deadline Forum',
            'registration_deadline' => Carbon::parse('2027-01-09 02:00:00', 'UTC'),
        ]);

        $this->get(route('events.show', $event))
            ->assertOk()
            ->assertDontSee('Open for registration')
            ->assertDontSee('Registration closed')
            ->assertDontSee('tag is-open', false)
            ->assertSee('Upcoming')
            ->assertSee('<dt>Registration closes</dt><dd>09 Jan 2027, 10:00 AM</dd>', false);
    }

    public function test_directory_shows_live_availability_and_homepage_timeline_stays_neutral(): void
    {
        $this->published(['title' => 'Deadline Forum']);

        // Availability is calculated from real registrations (Phase 3).
        $this->get(route('events.index'))
            ->assertOk()
            ->assertSee('Deadline Forum')
            ->assertSee('<span class="directory-card-flag is-open">OPEN</span>', false);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<span class="timeline-status">UPCOMING</span>', false)
            ->assertDontSee('<span class="timeline-status">OPEN</span>', false)
            ->assertDontSee('<span class="timeline-status">CLOSED</span>', false);
    }

    public function test_homepage_explore_events_links_go_to_the_directory(): void
    {
        $event = $this->published(['title' => 'Featured Forum']);
        $url = route('events.index');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<a href="'.$url.'" class="nav-action">EXPLORE EVENTS', false)
            ->assertSee('<a href="'.$url.'" class="hero-primary">EXPLORE EVENTS', false)
            ->assertSee('<a href="'.$url.'">Events</a>', false)
            ->assertSee('<div class="gallery-view-all"><a href="'.$url.'" class="hero-primary">VIEW ALL EVENTS', false)
            ->assertSee('<a href="'.route('events.show', $event).'" class="event-link">VIEW EVENT', false);
    }
}
