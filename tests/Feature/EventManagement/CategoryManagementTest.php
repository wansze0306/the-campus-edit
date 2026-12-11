<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 */

namespace Tests\Feature\EventManagement;

use App\Models\Event;
use App\Models\EventCategory;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_administrator_can_list_create_update_and_delete_categories(): void
    {
        $admin = User::factory()->administrator()->create();

        $this->actingAs($admin)->get(route('admin.categories.index'))->assertOk()->assertSee('Event categories');

        $this->actingAs($admin)->post(route('admin.categories.store'), [
            'name' => '  Career   Fair ',
            'description' => 'Meet employers.',
            'is_active' => '1',
        ])->assertRedirect(route('admin.categories.index'));

        $category = EventCategory::firstWhere('name', 'Career Fair');
        $this->assertNotNull($category);
        $this->assertSame('career-fair', $category->slug);
        $this->assertTrue($category->is_active);

        $this->actingAs($admin)->put(route('admin.categories.update', $category), [
            'name' => 'Career Fairs',
            'is_active' => '0',
        ])->assertRedirect(route('admin.categories.index'));

        $category->refresh();
        $this->assertSame('career-fairs', $category->slug);
        $this->assertFalse($category->is_active);

        $this->actingAs($admin)->delete(route('admin.categories.destroy', $category))
            ->assertRedirect(route('admin.categories.index'));
        $this->assertModelMissing($category);
    }

    public function test_category_names_must_be_unique_and_valid(): void
    {
        $admin = User::factory()->administrator()->create();
        EventCategory::factory()->create(['name' => 'Workshop']);

        $this->actingAs($admin)->post(route('admin.categories.store'), ['name' => 'Workshop'])
            ->assertSessionHasErrors('name');

        // Case variants produce the same slug, so they are rejected on any database collation.
        $this->actingAs($admin)->post(route('admin.categories.store'), ['name' => 'workshop'])
            ->assertSessionHasErrors('slug');

        $this->actingAs($admin)->post(route('admin.categories.store'), ['name' => 'Workshop!'])
            ->assertSessionHasErrors('slug');

        $this->actingAs($admin)->post(route('admin.categories.store'), ['name' => 'ab'])
            ->assertSessionHasErrors('name');

        $this->actingAs($admin)->post(route('admin.categories.store'), ['name' => 'Valid Name', 'description' => str_repeat('a', 256)])
            ->assertSessionHasErrors('description');

        $this->assertSame(1, EventCategory::count());
    }

    public function test_category_used_by_events_cannot_be_deleted(): void
    {
        $admin = User::factory()->administrator()->create();
        $category = EventCategory::factory()->create();
        Event::factory()->create(['event_category_id' => $category->id]);

        $this->actingAs($admin)->delete(route('admin.categories.destroy', $category))->assertForbidden();

        $this->assertModelExists($category);
    }

    public function test_non_administrators_cannot_manage_categories(): void
    {
        $category = EventCategory::factory()->create();

        foreach ([User::factory()->create(), User::factory()->clubRepresentative()->create(), User::factory()->externalOrganisation()->create()] as $user) {
            $this->actingAs($user)->get(route('admin.categories.index'))->assertForbidden();
            $this->actingAs($user)->post(route('admin.categories.store'), ['name' => 'Hacked'])->assertForbidden();
            $this->actingAs($user)->put(route('admin.categories.update', $category), ['name' => 'Hacked'])->assertForbidden();
            $this->actingAs($user)->delete(route('admin.categories.destroy', $category))->assertForbidden();
        }

        $this->assertDatabaseMissing('event_categories', ['name' => 'Hacked']);
        $this->assertModelExists($category);
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get(route('admin.categories.index'))->assertRedirect(route('login'));
    }
}
