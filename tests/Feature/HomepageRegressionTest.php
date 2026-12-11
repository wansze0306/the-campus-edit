<?php

/**
 * Shared regression test protecting the existing homepage.
 * Author: Rafael Hon Zhong Hang
 */

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomepageRegressionTest extends TestCase
{
    // The homepage reads published events since Phase 2 (Module 1).
    use RefreshDatabase;

    public function test_homepage_keeps_all_editorial_sections(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('THE CAMPUS EDIT', false)
            ->assertSee('id="discover"', false)
            ->assertSee('id="events"', false)
            ->assertSee('id="timeline"', false)
            ->assertSee('id="moments"', false)
            ->assertSee('id="spotlight-modal"', false)
            ->assertSee('poster-wall-window', false);
    }

    public function test_events_route_is_the_public_event_directory(): void
    {
        $this->get('/events')->assertOk()->assertSee('All Events');
    }
}
