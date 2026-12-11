<?php

/**
 * Shared regression test protecting the existing homepage.
 * Author: Rafael Hon Zhong Hang
 */

namespace Tests\Feature;

use Tests\TestCase;

class HomepageRegressionTest extends TestCase
{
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

    public function test_events_route_still_redirects_to_homepage_events_section(): void
    {
        $this->get('/events')->assertRedirect('/#events');
    }
}
