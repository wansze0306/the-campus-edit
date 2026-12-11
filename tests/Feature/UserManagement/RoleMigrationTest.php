<?php

/**
 * Module: User Management (Module 4)
 * Author: Rafael Hon Zhong Hang
 */

namespace Tests\Feature\UserManagement;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RoleMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_four_predefined_roles_are_seeded_by_migration(): void
    {
        $this->assertEqualsCanonicalizing(
            array_keys(Role::defaults()),
            Role::query()->pluck('name')->all()
        );
    }

    public function test_user_belongs_to_assigned_role_and_legacy_column_stays_in_sync(): void
    {
        $user = User::factory()->administrator()->create();

        $this->assertSame(Role::ADMINISTRATOR, $user->assignedRole->name);
        $this->assertSame(Role::ADMINISTRATOR, $user->fresh()->role);
        $this->assertTrue($user->isAdministrator());
        $this->assertTrue(Role::where('name', Role::ADMINISTRATOR)->first()->users->contains($user));
    }

    public function test_roles_verify_command_passes_for_consistent_data(): void
    {
        User::factory()->count(2)->create();
        User::factory()->clubRepresentative()->create();

        $this->artisan('roles:verify')
            ->expectsOutputToContain('PASS')
            ->assertSuccessful();
    }

    public function test_roles_verify_command_fails_when_role_mapping_mismatches(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => Role::ADMINISTRATOR])->saveQuietly();

        $this->artisan('roles:verify')
            ->expectsOutputToContain('FAIL')
            ->assertFailed();
    }

    public function test_role_middleware_blocks_users_without_the_required_role(): void
    {
        Route::middleware(['web', 'auth', 'role:administrator'])
            ->get('/_test/admin-only', fn () => 'ok');

        $this->actingAs(User::factory()->create())
            ->get('/_test/admin-only')
            ->assertForbidden();

        $this->actingAs(User::factory()->administrator()->create())
            ->get('/_test/admin-only')
            ->assertOk();
    }

    public function test_role_middleware_redirects_guests_to_login(): void
    {
        Route::middleware(['web', 'role:administrator'])
            ->get('/_test/admin-only-guest', fn () => 'ok');

        $this->get('/_test/admin-only-guest')->assertRedirect(route('login'));
    }
}
