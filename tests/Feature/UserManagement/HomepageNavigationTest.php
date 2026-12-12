<?php

/**
 * Module: User Management (Module 4)
 * Author: Rafael Hon Zhong Hang
 */

namespace Tests\Feature\UserManagement;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class HomepageNavigationTest extends TestCase
{
    use RefreshDatabase;

    private function exploreCta(): string
    {
        return '<a href="'.route('events.index').'" class="nav-action">EXPLORE EVENTS';
    }

    /**
     * Only the header navigation markup, so links repeated in the hero or
     * footer do not affect the assertions.
     */
    private function navigationHtml(TestResponse $response): string
    {
        $response->assertOk();

        preg_match('/<nav class="navigation"[^>]*>(.*?)<\/nav>/s', $response->getContent(), $matches);

        $this->assertNotEmpty($matches, 'Header navigation not found.');

        return $matches[1];
    }

    private function assertSectionLinks(string $nav): void
    {
        $this->assertStringContainsString('<a href="#discover">Discover</a>', $nav);
        $this->assertStringContainsString('<a href="'.route('events.index').'">Events</a>', $nav);
        $this->assertStringContainsString('<a href="#timeline">Timeline</a>', $nav);
        $this->assertStringContainsString('<a href="#moments">Campus Life</a>', $nav);
    }

    public function test_guest_sees_sections_sign_in_and_explore_events(): void
    {
        $nav = $this->navigationHtml($this->get(route('home')));

        $this->assertSectionLinks($nav);
        $this->assertStringContainsString('<a href="'.route('login').'">Sign In</a>', $nav);
        $this->assertStringContainsString($this->exploreCta(), $nav);
        $this->assertStringNotContainsString('My Profile', $nav);
        $this->assertStringNotContainsString('Log Out', $nav);
        $this->assertStringNotContainsString('User Management', $nav);
        $this->assertStringNotContainsString('class="role-nav-identity"', $nav);
        $this->assertStringNotContainsString('class="role-badge', $nav);
    }

    public function test_sign_in_page_links_to_registration(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('href="'.route('register').'"', false);
    }

    public function test_student_sees_sections_profile_and_log_out_only(): void
    {
        $nav = $this->navigationHtml($this->actingAs(User::factory()->create())->get(route('home')));

        $this->assertSectionLinks($nav);
        $this->assertStringContainsString('href="'.route('profile.edit').'"', $nav);
        $this->assertStringContainsString('My Profile', $nav);
        $this->assertStringContainsString('Log Out', $nav);
        $this->assertStringContainsString('role-nav-identity', $nav);
        $this->assertStringContainsString('role-badge role-student', $nav);
        $this->assertStringContainsString('data-icon="graduation-cap"', $nav);
        $this->assertStringNotContainsString('Sign In', $nav);
        $this->assertStringNotContainsString($this->exploreCta(), $nav);
        $this->assertStringNotContainsString('User Management', $nav);
        $this->assertStringNotContainsString(route('admin.users.index'), $nav);
    }

    public function test_non_administrator_roles_never_see_user_management(): void
    {
        foreach (['clubRepresentative', 'externalOrganisation'] as $state) {
            $nav = $this->navigationHtml($this->actingAs(User::factory()->{$state}()->create())->get(route('home')));

            $this->assertStringContainsString('My Profile', $nav);
            $this->assertStringNotContainsString('User Management', $nav);
        }
    }

    public function test_administrator_sees_sections_user_management_profile_and_log_out(): void
    {
        $nav = $this->navigationHtml($this->actingAs(User::factory()->administrator()->create())->get(route('home')));

        $this->assertSectionLinks($nav);
        $this->assertStringContainsString('href="'.route('admin.users.index').'"', $nav);
        $this->assertStringContainsString('User Management', $nav);
        $this->assertStringContainsString('My Profile', $nav);
        $this->assertStringContainsString('Log Out', $nav);
        $this->assertStringNotContainsString('Sign In', $nav);
        $this->assertStringNotContainsString($this->exploreCta(), $nav);
    }

    public function test_hero_explore_events_button_remains_for_signed_in_users(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('home'))
            ->assertSee('class="hero-primary"', false);
    }

    public function test_logout_form_uses_post_with_csrf_token(): void
    {
        $nav = $this->navigationHtml($this->actingAs(User::factory()->create())->get(route('home')));

        $this->assertMatchesRegularExpression(
            '/<form method="POST" action="'.preg_quote(route('logout'), '/').'"[^>]*>\s*<input type="hidden" name="_token"/',
            $nav
        );
    }

    public function test_administrator_can_access_admin_users_and_student_gets_403(): void
    {
        $this->actingAs(User::factory()->administrator()->create())
            ->get('/admin/users')
            ->assertOk();

        $this->actingAs(User::factory()->create())
            ->get('/admin/users')
            ->assertForbidden();
    }

    public function test_logout_invalidates_the_session(): void
    {
        $user = User::factory()->create(['password' => 'campus2026']);

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'campus2026']);
        $this->assertAuthenticatedAs($user);

        $sessionIdBeforeLogout = session()->getId();
        $tokenBeforeLogout = session()->token();

        $this->post(route('logout'))->assertRedirect(route('home'));

        $this->assertGuest();
        $this->assertNotSame($sessionIdBeforeLogout, session()->getId());
        $this->assertNotSame($tokenBeforeLogout, session()->token());

        $this->get(route('profile.edit'))->assertRedirect(route('login'));

        $nav = $this->navigationHtml($this->get(route('home')));
        $this->assertStringContainsString('Sign In', $nav);
        $this->assertStringNotContainsString('Log Out', $nav);
    }
}
