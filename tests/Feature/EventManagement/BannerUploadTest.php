<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 *
 * The drag-and-drop banner component and its server-side validation.
 * The component is a progressive enhancement of the real file input,
 * so every rule here is enforced by Laravel, not only by JavaScript.
 */

namespace Tests\Feature\EventManagement;

use App\Models\Event;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\EventManagement\Concerns\BuildsEvents;
use Tests\TestCase;

class BannerUploadTest extends TestCase
{
    use BuildsEvents, RefreshDatabase;

    private User $rep;

    protected function setUp(): void
    {
        parent::setUp();

        $this->stubAttendanceInformationApi();
        Storage::fake('public');
        $this->fakeUserInformationApi();
        $this->rep = $this->organiserOf(Organisation::factory()->create(['type' => Organisation::TYPE_CLUB, 'is_active' => true]));
    }

    private function store(UploadedFile $banner)
    {
        return $this->actingAs($this->rep)->post(route('manage.events.store'), $this->validEventPayload(['banner' => $banner]));
    }

    public function test_create_form_renders_the_accessible_drag_and_drop_component(): void
    {
        $html = $this->actingAs($this->rep)->get(route('manage.events.create'))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<form method="POST" enctype="multipart\/form-data"/', $html);
        $this->assertMatchesRegularExpression('/<input type="hidden" name="_token" value="[^"]+"/', $html);
        $this->assertStringContainsString('data-dropzone data-max-kb="2048" data-min-width="600" data-min-height="300"', $html);
        $this->assertMatchesRegularExpression('/<input type="file" id="banner" name="banner" class="dropzone-input"\s+accept="\.jpg,\.jpeg,\.png,\.webp,image\/jpeg,image\/png,image\/webp"\s+aria-describedby="banner-hint banner-feedback"/', $html);
        $this->assertStringContainsString('<label for="banner" class="dropzone-area" data-dropzone-area>', $html);
        $this->assertStringContainsString('Drag and drop an image here', $html);
        $this->assertStringContainsString('browse your files', $html);
        $this->assertStringContainsString('data-dropzone-image', $html);
        $this->assertStringContainsString('data-dropzone-name', $html);
        $this->assertStringContainsString('data-dropzone-size', $html);
        $this->assertStringContainsString('data-dropzone-replace>REPLACE</button>', $html);
        $this->assertStringContainsString('data-dropzone-remove>REMOVE</button>', $html);
        $this->assertStringContainsString('role="alert" data-dropzone-feedback', $html);
        $this->assertStringContainsString('JPG, JPEG, PNG or WebP, up to 2 MB, at least 600 x 300 pixels.', $html);
    }

    public function test_edit_form_shows_the_current_banner_and_offers_replacement(): void
    {
        $this->store(UploadedFile::fake()->image('cover.jpg', 1200, 600))->assertSessionHasNoErrors();
        $event = Event::firstOrFail();

        $this->actingAs($this->rep)->get(route('manage.events.edit', $event))
            ->assertOk()
            ->assertSee('src="'.$event->bannerUrl().'"', false)
            ->assertSee('Remove the current image')
            ->assertSee('Drop a new image to replace the banner');
    }

    public function test_every_accepted_format_is_stored_and_served_from_public_storage(): void
    {
        $files = ['photo.jpg', 'photo.jpeg', 'photo.png'];
        if (function_exists('imagewebp')) {
            $files[] = 'photo.webp';
        }

        foreach ($files as $name) {
            $this->store(UploadedFile::fake()->image($name, 1200, 600))->assertSessionHasNoErrors();
        }

        $events = Event::all();
        $this->assertCount(count($files), $events);

        foreach ($events as $event) {
            Storage::disk('public')->assertExists($event->banner_path);
            $this->assertStringContainsString('/storage/events/', $event->bannerUrl());
            $this->actingAs($this->rep)->get(route('manage.events.show', $event))->assertSee($event->bannerUrl(), false);
        }
    }

    public function test_unsupported_formats_are_rejected_with_an_english_message(): void
    {
        foreach ([UploadedFile::fake()->image('banner.gif', 1200, 600), UploadedFile::fake()->image('banner.bmp', 1200, 600)] as $file) {
            $this->store($file)->assertSessionHasErrors(['banner' => 'The banner must be a JPG, PNG or WebP image.']);
        }

        $this->assertSame(0, Event::count());
    }

    public function test_the_2_mb_limit_is_enforced_on_the_server(): void
    {
        $this->store(UploadedFile::fake()->image('limit.jpg', 1200, 600)->size(2048))->assertSessionHasNoErrors();

        $this->store(UploadedFile::fake()->image('over.jpg', 1200, 600)->size(2049))
            ->assertSessionHasErrors(['banner' => 'The banner may not be larger than 2 MB.']);

        $this->assertSame(1, Event::count());
    }

    public function test_images_below_600_by_300_pixels_are_rejected(): void
    {
        $this->store(UploadedFile::fake()->image('exact.png', 600, 300))->assertSessionHasNoErrors();

        foreach ([[599, 300], [600, 299]] as [$width, $height]) {
            $this->store(UploadedFile::fake()->image('small.png', $width, $height))
                ->assertSessionHasErrors(['banner' => 'The banner must be at least 600 x 300 pixels and at most 6000 x 6000 pixels.']);
        }

        $this->assertSame(1, Event::count());
    }

    public function test_replacing_the_banner_stores_the_new_image_and_deletes_the_old_one(): void
    {
        $this->store(UploadedFile::fake()->image('first.jpg', 1200, 600));
        $event = Event::firstOrFail();
        $first = $event->banner_path;

        $this->actingAs($this->rep)->put(route('manage.events.update', $event), $this->validEventPayload([
            'banner' => UploadedFile::fake()->image('second.webp', 1600, 900),
        ]))->assertSessionHasNoErrors();

        $second = $event->fresh()->banner_path;
        $this->assertNotSame($first, $second);
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);
    }
}
