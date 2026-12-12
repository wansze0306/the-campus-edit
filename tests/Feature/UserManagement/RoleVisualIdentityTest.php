<?php

/**
 * Module: User Management (Module 4)
 * Author: Rafael Hon Zhong Hang
 */

namespace Tests\Feature\UserManagement;

use App\Models\Organisation;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RoleVisualIdentityTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_shows_informational_role_cards_without_selection_controls(): void
    {
        $html = $this->get(route('login'))
            ->assertOk()
            ->assertSee('Four roles on campus.')
            ->assertSee('informational only', false)
            ->assertSee('Student')
            ->assertSee('Club Representative')
            ->assertSee('External Organisation')
            ->assertSee('Administrator')
            ->assertSee('data-icon="graduation-cap"', false)
            ->assertSee('data-icon="users-round"', false)
            ->assertSee('data-icon="building-2"', false)
            ->assertSee('data-icon="shield-check"', false)
            ->getContent();

        $this->assertStringContainsString('auth-role-guide', $html);
        $this->assertStringContainsString('Browse events, register to attend', $html);
        $this->assertStringNotContainsString('name="role"', $html);
        $this->assertStringNotContainsString('name="role_id"', $html);
        $this->assertDoesNotMatchRegularExpression('/<select[^>]*name=["\']role/', $html);
        $this->assertStringNotContainsString('role-nav-identity', $html);
    }

    public function test_guest_home_and_public_pages_never_show_authenticated_role_identity(): void
    {
        $home = $this->get(route('home'))->assertOk()->getContent();
        $events = $this->get(route('events.index'))->assertOk()->getContent();

        foreach ([$home, $events] as $html) {
            $this->assertStringNotContainsString('class="role-nav-identity"', $html);
            $this->assertStringNotContainsString('class="role-badge', $html);
            $this->assertStringNotContainsString('Signed in as', $html);
            $this->assertStringNotContainsString('Welcome Back, Student.', $html);
            $this->assertStringNotContainsString('Welcome to the Administration Centre.', $html);
        }
    }

    public function test_each_authenticated_role_sees_matching_icon_label_and_welcome_header(): void
    {
        $cases = [
            [
                'factory' => fn () => User::factory()->create(['name' => 'Student Identity']),
                'label' => 'Student',
                'icon' => 'graduation-cap',
                'welcome' => 'Welcome Back, Student.',
                'dashboard' => fn (User $user) => $this->actingAs($user)->get(route('registrations.index')),
            ],
            [
                'factory' => fn () => User::factory()->clubRepresentative()->create([
                    'name' => 'Club Identity',
                    'organisation_id' => Organisation::factory()->create(['name' => 'Computing Club'])->id,
                ]),
                'label' => 'Club Representative',
                'icon' => 'users-round',
                'welcome' => 'Welcome to Your Organiser Dashboard.',
                'dashboard' => fn (User $user) => $this->actingAs($user)->get(route('manage.dashboard')),
            ],
            [
                'factory' => fn () => User::factory()->externalOrganisation()->create([
                    'name' => 'Partner Identity',
                    'organisation_id' => Organisation::factory()->external()->create(['name' => 'Partner Co'])->id,
                ]),
                'label' => 'External Organisation',
                'icon' => 'building-2',
                'welcome' => 'Welcome to Your Partner Portal.',
                'dashboard' => fn (User $user) => $this->actingAs($user)->get(route('manage.dashboard')),
            ],
            [
                'factory' => fn () => User::factory()->administrator()->create(['name' => 'Admin Identity']),
                'label' => 'Administrator',
                'icon' => 'shield-check',
                'welcome' => 'Welcome to the Administration Centre.',
                'dashboard' => fn (User $user) => $this->actingAs($user)->get(route('admin.users.index')),
            ],
        ];

        foreach ($cases as $case) {
            /** @var User $user */
            $user = $case['factory']();

            $home = $this->actingAs($user)->get(route('home'))->assertOk()->getContent();
            $this->assertStringContainsString('role-nav-identity', $home);
            $this->assertStringContainsString($user->name, $home);
            $this->assertStringContainsString('role-badge role-'.$user->assignedRole->name, $home);
            $this->assertStringContainsString($case['label'], $home);
            $this->assertStringContainsString('data-icon="'.$case['icon'].'"', $home);

            $dashboard = $case['dashboard']($user)->assertOk();
            $dashboard->assertSee($case['welcome'], false);
            $dashboard->assertSee($case['label']);
            $this->assertStringContainsString('data-icon="'.$case['icon'].'"', $dashboard->getContent());
        }
    }

    public function test_profile_shows_role_identity_and_rejects_self_role_change(): void
    {
        Http::fake(['campus-api.test/api/v1/users/*/registrations*' => Http::response([
            'status' => 'S',
            'timestamp' => now()->toIso8601String(),
            'requestID' => 'T',
            'message' => 'This user has no registrations.',
            'data' => ['userID' => 1, 'registrations' => []],
        ])]);

        $organisation = Organisation::factory()->create(['name' => 'Drama Society']);
        $rep = User::factory()->clubRepresentative()->create([
            'name' => 'Profile Rep',
            'email' => 'rep.profile@example.test',
            'organisation_id' => $organisation->id,
        ]);

        $this->actingAs($rep)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Role identity')
            ->assertSee('Profile Rep')
            ->assertSee('rep.profile@example.test')
            ->assertSee('Club Representative')
            ->assertSee('Drama Society')
            ->assertSee('data-icon="users-round"', false)
            ->assertSee('cannot be changed here', false)
            ->assertDontSee('name="role"', false)
            ->assertDontSee('name="role_id"', false);

        $this->actingAs($rep)->patch(route('profile.update'), [
            'name' => 'Profile Rep',
            'email' => 'rep.profile@example.test',
            'role' => Role::ADMINISTRATOR,
            'role_id' => Role::where('name', Role::ADMINISTRATOR)->value('id'),
        ]);

        $this->assertSame(Role::CLUB_REPRESENTATIVE, $rep->fresh()->assignedRole->name);
    }

    public function test_role_presentation_uses_eloquent_role_identifiers_not_hardcoded_ids(): void
    {
        foreach (Role::guideCatalogue() as $item) {
            $this->assertContains($item['name'], array_keys(Role::defaults()));
            $this->assertSame(Role::defaults()[$item['name']], $item['label']);
            $this->assertNotEmpty($item['icon']);
            $this->assertNotEmpty($item['description']);
        }

        $student = Role::query()->where('name', Role::STUDENT)->firstOrFail();
        $this->assertSame('graduation-cap', $student->icon());
        $this->assertSame('Welcome Back, Student.', $student->welcomeHeading());
    }
}
