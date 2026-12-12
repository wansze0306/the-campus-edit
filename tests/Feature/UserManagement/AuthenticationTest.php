<?php

/**
 * Module: User Management (Module 4)
 * Author: Rafael Hon Zhong Hang
 */

namespace Tests\Feature\UserManagement;

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_register_pages_render(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('Welcome back')
            ->assertSee('Four roles on campus.')
            ->assertSee('Remember me');
        $this->get(route('register'))->assertOk()->assertSee('CREATE MY ACCOUNT');
    }

    public function test_student_can_register_with_hashed_password_and_student_role(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Aisha Tan',
            'email' => 'Aisha.Tan@Student.TARUMT.edu.my',
            'password' => 'campus2026',
            'password_confirmation' => 'campus2026',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticated();

        $user = User::where('email', 'aisha.tan@student.tarumt.edu.my')->firstOrFail();

        $this->assertSame(Role::STUDENT, $user->assignedRole->name);
        $this->assertSame(Role::STUDENT, $user->role);
        $this->assertNotSame('campus2026', $user->password);
        $this->assertTrue(Hash::check('campus2026', $user->password));
    }

    public function test_public_registration_ignores_submitted_role_fields(): void
    {
        $adminRoleId = Role::where('name', Role::ADMINISTRATOR)->value('id');

        $this->post(route('register.store'), [
            'name' => 'Mallory',
            'email' => 'mallory@example.com',
            'password' => 'campus2026',
            'password_confirmation' => 'campus2026',
            'role' => Role::ADMINISTRATOR,
            'role_id' => $adminRoleId,
        ]);

        $user = User::where('email', 'mallory@example.com')->firstOrFail();

        $this->assertSame(Role::STUDENT, $user->assignedRole->name);
        $this->assertFalse($user->isAdministrator());
    }

    public function test_registration_rejects_weak_password_and_duplicate_email(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->from(route('register'))->post(route('register.store'), [
            'name' => 'Weak',
            'email' => 'TAKEN@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect(route('register'))
            ->assertSessionHasErrors(['email', 'password']);

        $this->assertGuest();
    }

    public function test_user_can_login_and_logout(): void
    {
        $user = User::factory()->create(['password' => 'campus2026']);

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'campus2026',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($user);

        $this->post(route('logout'))->assertRedirect(route('home'));

        $this->assertGuest();
    }

    public function test_remember_me_sets_a_remember_token(): void
    {
        $user = User::factory()->create(['password' => 'campus2026', 'remember_token' => null]);

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'campus2026',
            'remember' => '1',
        ]);

        $this->assertNotNull($user->fresh()->remember_token);
        $response->assertCookie(auth()->guard()->getRecallerName());
    }

    public function test_login_fails_with_wrong_password(): void
    {
        $user = User::factory()->create(['password' => 'campus2026']);

        $this->from(route('login'))->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ])->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_is_rate_limited_after_too_many_failed_attempts(): void
    {
        $this->freezeTime();

        $user = User::factory()->create(['password' => 'campus2026']);

        for ($i = 0; $i < AuthenticatedSessionController::MAX_ATTEMPTS; $i++) {
            $this->post(route('login.store'), ['email' => $user->email, 'password' => 'wrong-password']);
        }

        // Even the correct password is refused while the account is locked out.
        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'campus2026',
        ])->assertSessionHasErrors(['email' => 'Too many login attempts. Please try again in 60 seconds.']);

        $this->assertGuest();
    }

    public function test_session_id_is_regenerated_on_login(): void
    {
        $user = User::factory()->create(['password' => 'campus2026']);

        $this->startSession();
        $before = session()->getId();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'campus2026']);

        $this->assertNotSame($before, session()->getId());
    }

    public function test_authenticated_users_cannot_open_guest_pages(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('login'))
            ->assertRedirect();
    }
}
