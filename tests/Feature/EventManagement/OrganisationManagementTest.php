<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 *
 * Organisation CRUD and membership. Adding a member consumes the User
 * Information API, faked here so no real network call is made.
 */

namespace Tests\Feature\EventManagement;

use App\Models\Event;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OrganisationManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.campus_api.base_url' => 'http://campus-api.test',
            'services.campus_api.key' => 'test-key',
        ]);
        Http::preventStrayRequests();
    }

    private function fakeUserApi(User $user, ?string $role = null): void
    {
        Http::fake([
            "campus-api.test/api/v1/users/{$user->id}*" => Http::response([
                'status' => 'S', 'timestamp' => now()->toIso8601String(), 'requestID' => 'X', 'message' => 'OK',
                'data' => ['userID' => $user->id, 'name' => $user->name, 'email' => $user->email, 'role' => $role ?? $user->assignedRole->name],
            ]),
        ]);
    }

    public function test_administrator_can_create_update_and_delete_an_organisation(): void
    {
        $admin = User::factory()->administrator()->create();

        $response = $this->actingAs($admin)->post(route('admin.organisations.store'), [
            'name' => 'Robotics Club',
            'type' => 'club',
            'contact_email' => 'ROBOTICS@Campus.test',
            'website' => 'https://robotics.test',
            'is_active' => '1',
        ]);

        $organisation = Organisation::firstWhere('name', 'Robotics Club');
        $response->assertRedirect(route('admin.organisations.show', $organisation));
        $this->assertSame('robotics@campus.test', $organisation->contact_email);

        $this->actingAs($admin)->get(route('admin.organisations.show', $organisation))->assertOk()->assertSee('Robotics Club');

        $this->actingAs($admin)->put(route('admin.organisations.update', $organisation), [
            'name' => 'Robotics and AI Club', 'type' => 'club', 'is_active' => '0',
        ])->assertRedirect(route('admin.organisations.show', $organisation));
        $this->assertFalse($organisation->fresh()->is_active);

        $this->actingAs($admin)->delete(route('admin.organisations.destroy', $organisation))->assertRedirect(route('admin.organisations.index'));
        $this->assertModelMissing($organisation);
    }

    public function test_invalid_organisation_input_is_rejected(): void
    {
        $admin = User::factory()->administrator()->create();

        $this->actingAs($admin)->post(route('admin.organisations.store'), [
            'name' => '',
            'type' => 'company',
            'contact_email' => 'not-an-email',
            'website' => 'javascript:alert(1)',
        ])->assertSessionHasErrors(['name', 'type', 'contact_email', 'website']);

        $this->assertSame(0, Organisation::count());
    }

    public function test_organisation_with_events_cannot_be_deleted(): void
    {
        $admin = User::factory()->administrator()->create();
        $organisation = Organisation::factory()->create();
        Event::factory()->forOrganisation($organisation)->create();

        $this->actingAs($admin)->delete(route('admin.organisations.destroy', $organisation))->assertForbidden();
        $this->assertModelExists($organisation);
    }

    public function test_member_is_added_after_the_user_information_api_confirms_the_role(): void
    {
        $admin = User::factory()->administrator()->create();
        $club = Organisation::factory()->create();
        $rep = User::factory()->clubRepresentative()->create();
        $this->fakeUserApi($rep);

        $this->actingAs($admin)->post(route('admin.organisations.members.store', $club), ['user_id' => $rep->id])
            ->assertSessionHasNoErrors();

        $this->assertSame($club->id, $rep->fresh()->organisation_id);
        Http::assertSent(fn (Request $request) => str_contains($request->url(), "/api/v1/users/{$rep->id}")
            && $request->hasHeader('X-API-KEY', 'test-key'));
    }

    public function test_member_is_not_added_when_the_api_reports_a_different_role(): void
    {
        $admin = User::factory()->administrator()->create();
        $club = Organisation::factory()->create();
        $rep = User::factory()->clubRepresentative()->create();
        $this->fakeUserApi($rep, 'student');

        $this->actingAs($admin)->post(route('admin.organisations.members.store', $club), ['user_id' => $rep->id])
            ->assertSessionHasErrors('user_id');

        $this->assertNull($rep->fresh()->organisation_id);
    }

    public function test_member_is_not_added_when_the_user_service_is_unavailable(): void
    {
        $admin = User::factory()->administrator()->create();
        $club = Organisation::factory()->create();
        $rep = User::factory()->clubRepresentative()->create();
        Http::fake(['campus-api.test/*' => Http::failedConnection()]);

        $this->actingAs($admin)->post(route('admin.organisations.members.store', $club), ['user_id' => $rep->id])
            ->assertSessionHasErrors(['user_id' => 'The User Information service is currently unavailable, so the user could not be verified. Please try again later.']);

        $this->assertNull($rep->fresh()->organisation_id);
    }

    public function test_only_matching_roles_can_join_an_organisation(): void
    {
        $admin = User::factory()->administrator()->create();
        $club = Organisation::factory()->create();
        $external = Organisation::factory()->external()->create();
        $student = User::factory()->create();
        $partner = User::factory()->externalOrganisation()->create();
        $alreadyLinked = User::factory()->clubRepresentative()->create(['organisation_id' => Organisation::factory()->create()->id]);

        $this->actingAs($admin)->post(route('admin.organisations.members.store', $club), ['user_id' => $student->id])->assertSessionHasErrors('user_id');
        $this->actingAs($admin)->post(route('admin.organisations.members.store', $club), ['user_id' => $partner->id])->assertSessionHasErrors('user_id');
        $this->actingAs($admin)->post(route('admin.organisations.members.store', $club), ['user_id' => $alreadyLinked->id])->assertSessionHasErrors('user_id');

        $this->fakeUserApi($partner);
        $this->actingAs($admin)->post(route('admin.organisations.members.store', $external), ['user_id' => $partner->id])->assertSessionHasNoErrors();
        $this->assertSame($external->id, $partner->fresh()->organisation_id);
        $this->assertNull($student->fresh()->organisation_id);
    }

    public function test_administrator_can_remove_a_member_but_not_through_another_organisation(): void
    {
        $admin = User::factory()->administrator()->create();
        $club = Organisation::factory()->create();
        $other = Organisation::factory()->create();
        $rep = User::factory()->clubRepresentative()->create(['organisation_id' => $club->id]);

        $this->actingAs($admin)->delete(route('admin.organisations.members.destroy', [$other, $rep]))->assertNotFound();
        $this->assertSame($club->id, $rep->fresh()->organisation_id);

        $this->actingAs($admin)->delete(route('admin.organisations.members.destroy', [$club, $rep]))->assertRedirect();
        $this->assertNull($rep->fresh()->organisation_id);
    }

    public function test_type_cannot_change_while_members_are_linked(): void
    {
        $admin = User::factory()->administrator()->create();
        $club = Organisation::factory()->create();
        User::factory()->clubRepresentative()->create(['organisation_id' => $club->id]);

        $this->actingAs($admin)->put(route('admin.organisations.update', $club), [
            'name' => $club->name, 'type' => 'external', 'is_active' => '1',
        ])->assertSessionHasErrors('type');

        $this->assertSame('club', $club->fresh()->type);
    }

    public function test_non_administrators_cannot_manage_organisations(): void
    {
        $club = Organisation::factory()->create();
        $rep = User::factory()->clubRepresentative()->create(['organisation_id' => $club->id]);
        $outsider = User::factory()->clubRepresentative()->create();

        $this->actingAs($rep)->get(route('admin.organisations.index'))->assertForbidden();
        $this->actingAs($rep)->get(route('admin.organisations.show', $club))->assertForbidden();
        $this->actingAs($rep)->post(route('admin.organisations.members.store', $club), ['user_id' => $outsider->id])->assertForbidden();
        $this->actingAs($rep)->put(route('admin.organisations.update', $club), ['name' => 'Hacked', 'type' => 'club'])->assertForbidden();

        $this->assertNull($outsider->fresh()->organisation_id);
        $this->assertNotSame('Hacked', $club->fresh()->name);
    }
}
