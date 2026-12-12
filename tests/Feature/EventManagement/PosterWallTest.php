<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 *
 * The homepage 3D Poster Wall reads published upcoming events into its
 * seven original poster designs, and its Spotlight leads to /events.
 * The clock is frozen at 11 Dec 2026 10:00 UTC (6:00 PM in Malaysia).
 */

namespace Tests\Feature\EventManagement;

use App\Http\Controllers\HomeController;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PosterWallTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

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

    /** The original poster set, without the JavaScript duplicate. */
    private function posterSet(): string
    {
        $html = $this->get(route('home'))->assertOk()->getContent();
        $start = strpos($html, 'id="poster-set"');
        $end = strpos($html, 'JavaScript creates the identical second set');

        $this->assertNotFalse($start);
        $this->assertNotFalse($end);

        return substr($html, $start, $end - $start);
    }

    public function test_poster_wall_shows_only_published_upcoming_events(): void
    {
        $this->published(['title' => 'Robotics Bootcamp']);
        Event::factory()->create(['title' => 'Secret Draft']);
        Event::factory()->pendingApproval()->create(['title' => 'Waiting Event']);
        Event::factory()->rejected()->create(['title' => 'Rejected Event']);
        Event::factory()->cancelled()->create(['title' => 'Cancelled Event']);
        $this->published(['title' => 'Finished Event', 'start_at' => now()->subDays(3), 'end_at' => now()->subDays(3)->addHour()]);

        $wall = $this->posterSet();

        $this->assertStringContainsString('data-title="Robotics Bootcamp"', $wall);
        foreach (['Secret Draft', 'Waiting Event', 'Rejected Event', 'Cancelled Event', 'Finished Event'] as $hidden) {
            $this->assertStringNotContainsString($hidden, $wall);
        }
    }

    public function test_hardcoded_prototype_events_are_no_longer_on_the_wall(): void
    {
        $this->published(['title' => 'Robotics Bootcamp']);

        $wall = $this->posterSet();

        foreach (['Ideas Lab', 'Campus Culture Night', 'Student Experience Day', 'Career Development Workshop', '28 Nov 2026'] as $prototype) {
            $this->assertStringNotContainsString($prototype, $wall);
        }
    }

    public function test_few_published_events_repeat_to_fill_all_seven_posters(): void
    {
        $this->published(['title' => 'Alpha Talk']);
        $this->published(['title' => 'Beta Fair', 'start_at' => Carbon::parse('2027-01-12 02:00', 'UTC'), 'end_at' => Carbon::parse('2027-01-12 04:00', 'UTC')]);

        $wall = $this->posterSet();

        $this->assertSame(HomeController::POSTER_SLOTS, substr_count($wall, 'class="poster-card'));
        $this->assertSame(HomeController::POSTER_SLOTS, substr_count($wall, 'poster-trigger'));
        $this->assertSame(4, substr_count($wall, 'data-title="Alpha Talk"'));
        $this->assertSame(3, substr_count($wall, 'data-title="Beta Fair"'));
    }

    public function test_many_published_events_keep_the_seven_poster_layout(): void
    {
        foreach (range(1, 10) as $day) {
            $start = Carbon::parse('2027-01-01 02:00', 'UTC')->addDays($day);
            $this->published(['title' => "Event Number {$day}", 'start_at' => $start, 'end_at' => $start->copy()->addHour()]);
        }

        $wall = $this->posterSet();

        $this->assertSame(HomeController::POSTER_SLOTS, substr_count($wall, 'class="poster-card'));
        $this->assertStringContainsString('data-title="Event Number 1"', $wall);
        $this->assertStringContainsString('data-title="Event Number 7"', $wall);
        $this->assertStringNotContainsString('data-title="Event Number 8"', $wall);
    }

    public function test_poster_dates_and_times_are_in_malaysia_time(): void
    {
        $category = EventCategory::factory()->create(['name' => 'Workshop']);
        $venue = Venue::factory()->create(['name' => 'Innovation Hub']);
        // 17:00 UTC on 9 Mar is 1:00 AM on 10 Mar in Malaysia.
        $this->published([
            'title' => 'Midnight Hackathon',
            'event_category_id' => $category->id,
            'venue_id' => $venue->id,
            'start_at' => Carbon::parse('2027-03-09 17:00', 'UTC'),
            'end_at' => Carbon::parse('2027-03-09 20:00', 'UTC'),
        ]);

        $wall = $this->posterSet();

        // Published posters are native anchors; Malaysia Time appears in visible labels.
        $this->assertStringContainsString('href="'.route('events.show', Event::query()->first()).'"', $wall);
        $this->assertStringContainsString('aria-label="Open Midnight Hackathon"', $wall);
        $this->assertStringContainsString('WORKSHOP / 10 MAR', $wall);
        $this->assertStringContainsString('10 MAR 2027 / 1:00 AM', $wall);
        $this->assertStringNotContainsString('09 Mar 2027', $wall);
        $this->assertStringNotContainsString('data-url=', $wall);
        $this->assertStringNotContainsString('data-date=', $wall);
    }

    public function test_event_banner_is_used_and_original_artwork_is_the_fallback(): void
    {
        Storage::fake('public');
        $event = $this->published(['title' => 'Banner Event', 'banner_path' => 'event-banners/banner.jpg']);

        $wall = $this->posterSet();

        $banner = Storage::disk('public')->url('event-banners/banner.jpg');
        $this->assertStringContainsString('<img src="'.$banner.'"', $wall);
        $this->assertStringContainsString('href="'.route('events.show', $event).'"', $wall);
        $this->assertStringNotContainsString('poster-graphic', $wall);

        Event::query()->update(['banner_path' => null]);
        $wall = $this->posterSet();

        $this->assertStringContainsString('photo-1523580494863-6f3031224c94?w=700', $wall);
        $this->assertStringContainsString('poster-graphic poster-lavender poster-trigger', $wall);
        $this->assertStringContainsString('poster-yellow', $wall);
        $this->assertStringNotContainsString('data-image=', $wall);
        $this->assertStringNotContainsString('data-style=', $wall);
    }

    public function test_wall_is_decorative_when_nothing_is_published(): void
    {
        Event::factory()->pendingApproval()->create(['title' => 'Waiting Event']);

        $wall = $this->posterSet();

        $this->assertSame(HomeController::POSTER_SLOTS, substr_count($wall, 'class="poster-card'));
        $this->assertStringNotContainsString('poster-trigger', $wall);
        $this->assertStringNotContainsString('data-title=', $wall);
        $this->assertStringNotContainsString('Waiting Event', $wall);
        $this->assertStringContainsString('DISCOVER YOUR WORLD', $wall);
        $this->assertStringContainsString('New<br>Ideas<br>Only.', $wall);
    }

    public function test_poster_wall_design_and_motion_hooks_are_preserved(): void
    {
        $this->published();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('id="poster-wall"', false)
            ->assertSee('id="poster-track"', false)
            ->assertSee('class="poster-set" id="poster-set"', false)
            ->assertSee('animation: posterInfinite 48s linear infinite', false)
            ->assertSee('.poster-card:hover { z-index: 30 !important;', false)
            ->assertSee('.poster-wall-window:hover .poster-track { animation-play-state: paused; }', false)
            ->assertSee("posterWall.addEventListener('pointermove'", false)
            ->assertSee('originalPosterSet.cloneNode(true)', false);
    }

    public function test_spotlight_explore_button_opens_the_event_directory(): void
    {
        $this->published();

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('<a href="'.route('events.index').'" class="spotlight-primary" id="spotlight-explore">EXPLORE MORE EVENTS', false)
            ->assertDontSee('href="#events" class="spotlight-primary"', false);
    }
}
