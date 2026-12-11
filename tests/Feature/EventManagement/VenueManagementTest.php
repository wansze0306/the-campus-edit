<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 */

namespace Tests\Feature\EventManagement;

use App\Models\Event;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VenueManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_can_list_create_update_and_delete_venues(): void
    {
        $admin = User::factory()->administrator()->create();

        $this->actingAs($admin)->get(route('admin.venues.index'))->assertOk();

        $this->actingAs($admin)->post(route('admin.venues.store'), [
            'name' => 'Main Hall',
            'location' => 'Main Campus',
            'capacity' => 800,
            'is_active' => '1',
        ])->assertRedirect(route('admin.venues.index'));

        $venue = Venue::firstWhere('name', 'Main Hall');
        $this->assertSame(800, $venue->capacity);

        $this->actingAs($admin)->put(route('admin.venues.update', $venue), [
            'name' => 'Main Hall',
            'location' => 'Main Campus, Ground Floor',
            'capacity' => 750,
            'is_active' => '1',
        ])->assertRedirect(route('admin.venues.index'));
        $this->assertSame(750, $venue->fresh()->capacity);

        $this->actingAs($admin)->delete(route('admin.venues.destroy', $venue))->assertRedirect(route('admin.venues.index'));
        $this->assertModelMissing($venue);
    }

    public function test_invalid_venue_input_is_rejected(): void
    {
        $admin = User::factory()->administrator()->create();
        Venue::factory()->create(['name' => 'Student Centre']);

        $this->actingAs($admin)->post(route('admin.venues.store'), [
            'name' => 'Student Centre',
            'location' => '',
            'capacity' => 0,
        ])->assertSessionHasErrors(['name', 'location', 'capacity']);

        $this->actingAs($admin)->post(route('admin.venues.store'), [
            'name' => 'Big Arena', 'location' => 'Campus', 'capacity' => 'many',
        ])->assertSessionHasErrors('capacity');

        $this->assertSame(1, Venue::count());
    }

    public function test_capacity_cannot_drop_below_an_upcoming_event(): void
    {
        $admin = User::factory()->administrator()->create();
        $venue = Venue::factory()->create(['capacity' => 500]);
        Event::factory()->create(['venue_id' => $venue->id, 'capacity' => 400]);

        $this->actingAs($admin)->put(route('admin.venues.update', $venue), [
            'name' => $venue->name, 'location' => $venue->location, 'capacity' => 300, 'is_active' => '1',
        ])->assertSessionHasErrors('capacity');

        $this->assertSame(500, $venue->fresh()->capacity);
    }

    public function test_venue_used_by_events_cannot_be_deleted(): void
    {
        $admin = User::factory()->administrator()->create();
        $venue = Venue::factory()->create();
        Event::factory()->create(['venue_id' => $venue->id]);

        $this->actingAs($admin)->delete(route('admin.venues.destroy', $venue))->assertForbidden();
        $this->assertModelExists($venue);
    }

    public function test_non_administrators_cannot_manage_venues(): void
    {
        $venue = Venue::factory()->create();
        $organiser = User::factory()->clubRepresentative()->create();

        $this->actingAs($organiser)->get(route('admin.venues.index'))->assertForbidden();
        $this->actingAs($organiser)->post(route('admin.venues.store'), ['name' => 'X Hall', 'location' => 'Y', 'capacity' => 10])->assertForbidden();
        $this->actingAs($organiser)->delete(route('admin.venues.destroy', $venue))->assertForbidden();

        $this->assertModelExists($venue);
        $this->assertDatabaseMissing('venues', ['name' => 'X Hall']);
    }
}
