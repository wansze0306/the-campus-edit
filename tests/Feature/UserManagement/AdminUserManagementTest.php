<?php

/**
 * Module: User Management (Module 4)
 * Author: Rafael Hon Zhong Hang
 */

namespace Tests\Feature\UserManagement;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function roleId(string $name): int
    {
        return Role::where('name', $name)->value('id');
    }

    public function test_non_administrators_cannot_access_user_management(): void
    {
        foreach (['create', 'clubRepresentative', 'externalOrganisation'] as $state) {
            $user = $state === 'create'
                ? User::factory()->create()
                : User::factory()->{$state}()->create();

            $this->actingAs($user)->get(route('admin.users.index'))->assertForbidden();
            $this->actingAs($user)->post(route('admin.users.store'), [])->assertForbidden();
        }
    }

    public function test_administrator_can_list_and_filter_users(): void
    {
        $admin = User::factory()->administrator()->create();
        User::factory()->create(['name' => 'Student Sam']);
        User::factory()->clubRepresentative()->create(['name' => 'Club Chloe']);

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertOk()
            ->assertSee('Student Sam')
            ->assertSee('Club Chloe');

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['role' => Role::CLUB_REPRESENTATIVE]))
            ->assertOk()
            ->assertSee('Club Chloe')
            ->assertDontSee('Student Sam');

        $this->actingAs($admin)
            ->get(route('admin.users.index', ['search' => 'Sam']))
            ->assertSee('Student Sam')
            ->assertDontSee('Club Chloe');
    }

    public function test_administrator_can_change_another_users_role(): void
    {
        $admin = User::factory()->administrator()->create();
        $student = User::factory()->create();

        $this->actingAs($admin)
            ->patch(route('admin.users.role.update', $student), [
                'role_id' => $this->roleId(Role::CLUB_REPRESENTATIVE),
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $student->refresh();

        $this->assertSame(Role::CLUB_REPRESENTATIVE, $student->assignedRole->name);
        $this->assertSame(Role::CLUB_REPRESENTATIVE, $student->role);
    }

    public function test_administrator_cannot_change_own_role(): void
    {
        $admin = User::factory()->administrator()->create();

        $this->actingAs($admin)
            ->patch(route('admin.users.role.update', $admin), [
                'role_id' => $this->roleId(Role::STUDENT),
            ])
            ->assertForbidden();

        $this->assertTrue($admin->fresh()->isAdministrator());
    }

    public function test_role_update_rejects_unknown_role(): void
    {
        $admin = User::factory()->administrator()->create();
        $student = User::factory()->create();

        $this->actingAs($admin)
            ->patch(route('admin.users.role.update', $student), ['role_id' => 9999])
            ->assertSessionHasErrors('role_id');
    }

    public function test_administrator_can_create_each_account_type(): void
    {
        $admin = User::factory()->administrator()->create();

        $accounts = [
            Role::STUDENT => 'campus2026',
            Role::CLUB_REPRESENTATIVE => 'campus2026',
            Role::EXTERNAL_ORGANISATION => 'campus2026',
            Role::ADMINISTRATOR => 'Str0ng!Admin#2026',
        ];

        foreach ($accounts as $roleName => $password) {
            $this->actingAs($admin)
                ->post(route('admin.users.store'), [
                    'role' => $roleName,
                    'name' => "New {$roleName}",
                    'email' => "{$roleName}@example.com",
                    'password' => $password,
                    'password_confirmation' => $password,
                ])
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('admin.users.index'));

            $created = User::where('email', "{$roleName}@example.com")->firstOrFail();
            $this->assertSame($roleName, $created->assignedRole->name);
        }
    }

    public function test_administrator_accounts_require_a_strong_password(): void
    {
        $admin = User::factory()->administrator()->create();

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'role' => Role::ADMINISTRATOR,
                'name' => 'Weak Admin',
                'email' => 'weak.admin@example.com',
                'password' => 'campus2026',
                'password_confirmation' => 'campus2026',
            ])
            ->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'weak.admin@example.com']);
    }

    public function test_create_account_rejects_unknown_account_type(): void
    {
        $admin = User::factory()->administrator()->create();

        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'role' => 'super_admin',
                'name' => 'X',
                'email' => 'x@example.com',
                'password' => 'campus2026',
                'password_confirmation' => 'campus2026',
            ])
            ->assertSessionHasErrors('role');
    }
}
