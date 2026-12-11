<?php

/**
 * Module: User Management (Module 4)
 * Author: Rafael Hon Zhong Hang
 */

namespace Tests\Feature\UserManagement;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('profile.edit'))->assertRedirect(route('login'));
    }

    public function test_student_can_view_profile(): void
    {
        $user = User::factory()->create(['name' => 'Aisha Tan']);
        // Registration history panel (added by Module 2) calls the Registration History API.
        Http::fake(['campus-api.test/api/v1/users/*/registrations*' => Http::response([
            'status' => 'S', 'timestamp' => now()->toIso8601String(), 'requestID' => 'T',
            'message' => 'This user has no registrations.', 'data' => ['userID' => $user->id, 'registrations' => []],
        ])]);

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('Aisha Tan')
            ->assertSee('Student');
    }

    public function test_student_can_update_name_and_email(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Updated Name',
                'email' => 'New.Email@Example.com',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status');

        $user->refresh();

        $this->assertSame('Updated Name', $user->name);
        $this->assertSame('new.email@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_profile_update_cannot_change_role(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->patch(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'role' => Role::ADMINISTRATOR,
            'role_id' => Role::where('name', Role::ADMINISTRATOR)->value('id'),
        ]);

        $this->assertSame(Role::STUDENT, $user->fresh()->assignedRole->name);
    }

    public function test_email_must_be_unique(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch(route('profile.update'), ['name' => 'X', 'email' => 'taken@example.com'])
            ->assertSessionHasErrors('email');
    }

    public function test_password_can_be_changed_with_correct_current_password(): void
    {
        $user = User::factory()->create(['password' => 'campus2026']);

        $this->actingAs($user)
            ->put(route('profile.password.update'), [
                'current_password' => 'campus2026',
                'password' => 'newcampus2027',
                'password_confirmation' => 'newcampus2027',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.edit'));

        $this->assertTrue(Hash::check('newcampus2027', $user->fresh()->password));
    }

    public function test_administrators_must_keep_a_strong_password(): void
    {
        $admin = User::factory()->administrator()->create(['password' => 'Str0ng!Admin#2026']);

        $this->actingAs($admin)
            ->put(route('profile.password.update'), [
                'current_password' => 'Str0ng!Admin#2026',
                'password' => 'campus2027',
                'password_confirmation' => 'campus2027',
            ])
            ->assertSessionHasErrorsIn('updatePassword', 'password');

        $this->assertTrue(Hash::check('Str0ng!Admin#2026', $admin->fresh()->password));
    }

    public function test_password_change_requires_correct_current_password(): void
    {
        $user = User::factory()->create(['password' => 'campus2026']);

        $this->actingAs($user)
            ->put(route('profile.password.update'), [
                'current_password' => 'wrong-password',
                'password' => 'newcampus2027',
                'password_confirmation' => 'newcampus2027',
            ])
            ->assertSessionHasErrorsIn('updatePassword', 'current_password');

        $this->assertTrue(Hash::check('campus2026', $user->fresh()->password));
    }
}
