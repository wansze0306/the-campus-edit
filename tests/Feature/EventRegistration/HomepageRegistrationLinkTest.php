<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 *
 * The homepage header shows a plain "My Registrations" link to students only.
 */

namespace Tests\Feature\EventRegistration;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class HomepageRegistrationLinkTest extends TestCase
{
    use RefreshDatabase;

    private function navigationHtml(TestResponse $response): string
    {
        $response->assertOk();
        preg_match('/<nav class="navigation"[^>]*>(.*?)<\/nav>/s', $response->getContent(), $matches);
        $this->assertNotEmpty($matches, 'Header navigation not found.');

        return $matches[1];
    }

    public function test_student_sees_my_registrations_link_before_profile(): void
    {
        $nav = $this->navigationHtml($this->actingAs(User::factory()->create())->get(route('home')));

        $link = '<a href="'.route('registrations.index').'" aria-label="My Registrations"><span class="label-full">My Registrations</span><span class="label-short">Registrations</span></a>';
        $this->assertStringContainsString($link, $nav);
        $this->assertLessThan(strpos($nav, 'My Profile'), strpos($nav, 'My Registrations'));
    }

    public function test_guests_and_non_students_do_not_see_the_link(): void
    {
        $this->assertStringNotContainsString('My Registrations', $this->navigationHtml($this->get(route('home'))));

        foreach (['clubRepresentative', 'externalOrganisation', 'administrator'] as $state) {
            $nav = $this->navigationHtml($this->actingAs(User::factory()->{$state}()->create())->get(route('home')));

            $this->assertStringNotContainsString('My Registrations', $nav, "{$state} must not see My Registrations.");
            $this->assertStringContainsString('My Profile', $nav);
        }
    }
}
