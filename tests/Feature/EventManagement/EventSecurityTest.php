<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 *
 * Stored XSS, CSRF and secure image upload.
 */

namespace Tests\Feature\EventManagement;

use App\Models\Event;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\Feature\EventManagement\Concerns\BuildsEvents;
use Tests\TestCase;

class EventSecurityTest extends TestCase
{
    use BuildsEvents, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->stubAttendanceInformationApi();
        // Creating an event verifies the organiser through the User Information API.
        $this->fakeUserInformationApi();
    }

    private const PAYLOAD = '<script>alert("xss")</script>';

    public function test_stored_script_in_event_fields_is_escaped_everywhere(): void
    {
        $club = Organisation::factory()->create();
        $rep = $this->organiserOf($club);
        $admin = User::factory()->administrator()->create();

        $this->actingAs($rep)->post(route('manage.events.store'), $this->validEventPayload([
            'title' => 'Workshop '.self::PAYLOAD,
            'description' => "Line one\n".self::PAYLOAD.'<img src=x onerror=alert(1)>',
        ]))->assertRedirect();

        $event = Event::firstOrFail();
        $this->assertStringContainsString('<script>', $event->title, 'Input is stored as typed and escaped on output.');

        foreach ([
            [$rep, route('manage.events.show', $event)],
            [$rep, route('manage.events.index')],
            [$rep, route('manage.events.edit', $event)],
        ] as [$user, $url]) {
            $html = $this->actingAs($user)->get($url)->assertOk()->getContent();

            $this->assertStringNotContainsString(self::PAYLOAD, $html, "Unescaped script on {$url}");
            $this->assertStringNotContainsString('<img src=x', $html, "Unescaped tag on {$url}");
        }

        $this->actingAs($rep)->get(route('manage.events.show', $event))
            ->assertSee('&lt;script&gt;', false)
            ->assertSee('Line one<br />', false);

        $event->forceFill(['status' => 'pending_approval'])->save();
        $this->actingAs($admin)->get(route('admin.approvals.index'))
            ->assertDontSee(self::PAYLOAD, false)
            ->assertSee('&lt;script&gt;', false);

        $event->forceFill(['status' => 'published'])->save();
        $this->get(route('home'))->assertOk()->assertDontSee(self::PAYLOAD, false);
    }

    public function test_rejection_remarks_are_escaped(): void
    {
        $club = Organisation::factory()->create();
        $rep = $this->organiserOf($club);
        $admin = User::factory()->administrator()->create();
        $event = Event::factory()->forOrganisation($club)->pendingApproval()->create();

        $this->actingAs($admin)->post(route('manage.events.reject', $event), ['remarks' => self::PAYLOAD]);

        $this->actingAs($rep)->get(route('manage.events.show', $event))
            ->assertDontSee(self::PAYLOAD, false)
            ->assertSee('&lt;script&gt;', false);
    }

    public function test_all_state_changing_forms_include_a_csrf_token(): void
    {
        $club = Organisation::factory()->create();
        $rep = $this->organiserOf($club);
        $admin = User::factory()->administrator()->create();
        $draft = Event::factory()->forOrganisation($club)->create();
        $pending = Event::factory()->forOrganisation($club)->pendingApproval()->create();

        $pages = [
            [$rep, route('manage.events.create')],
            [$rep, route('manage.events.show', $draft)],
            [$admin, route('manage.events.show', $pending)],
            [$admin, route('admin.approvals.index')],
            [$admin, route('admin.categories.create')],
            [$admin, route('admin.venues.create')],
            [$admin, route('admin.organisations.show', $club)],
        ];

        foreach ($pages as [$user, $url]) {
            $html = $this->actingAs($user)->get($url)->assertOk()->getContent();

            $forms = substr_count(strtolower($html), 'method="post"');
            $tokens = substr_count($html, 'name="_token"');

            $this->assertGreaterThan(0, $forms, "No POST form found on {$url}");
            $this->assertSame($forms, $tokens, "Every POST form on {$url} must contain a CSRF token.");
        }
    }

    public function test_event_routes_are_protected_by_csrf_middleware(): void
    {
        foreach (['manage.events.store', 'manage.events.submit', 'manage.events.approve', 'manage.events.reject', 'manage.events.cancel', 'manage.events.destroy', 'admin.categories.store'] as $name) {
            $this->assertContains('web', Route::getRoutes()->getByName($name)->gatherMiddleware(), "{$name} is not in the web group.");
        }

        // Laravel skips CSRF checks while running tests, so run the real
        // middleware with that bypass switched off.
        $middleware = new class(app(), app('encrypter')) extends ValidateCsrfToken
        {
            protected function runningUnitTests()
            {
                return false;
            }
        };

        $session = app('session')->driver();
        $session->start();

        $forged = Request::create('/manage/events', 'POST', ['title' => 'Forged']);
        $forged->setLaravelSession($session);

        try {
            $middleware->handle($forged, fn () => response('passed'));
            $this->fail('A POST request without a CSRF token was accepted.');
        } catch (TokenMismatchException) {
            $this->assertTrue(true);
        }

        $genuine = Request::create('/manage/events', 'POST', ['_token' => $session->token()]);
        $genuine->setLaravelSession($session);

        $this->assertSame('passed', $middleware->handle($genuine, fn () => response('passed'))->getContent());
    }

    public function test_valid_banner_is_stored_with_a_random_name(): void
    {
        Storage::fake('public');
        $rep = $this->organiserOf(Organisation::factory()->create());

        $this->actingAs($rep)->post(route('manage.events.store'), $this->validEventPayload([
            'banner' => UploadedFile::fake()->image('../../my banner.jpg', 1200, 600),
        ]))->assertSessionHasNoErrors();

        $event = Event::firstOrFail();
        $this->assertStringStartsWith('events/', $event->banner_path);
        $this->assertStringNotContainsString('my banner', $event->banner_path);
        $this->assertStringNotContainsString('..', $event->banner_path);
        Storage::disk('public')->assertExists($event->banner_path);
    }

    public function test_dangerous_or_invalid_uploads_are_rejected(): void
    {
        Storage::fake('public');
        $rep = $this->organiserOf(Organisation::factory()->create());

        $svg = UploadedFile::fake()->createWithContent('banner.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $phpDisguisedAsJpg = UploadedFile::fake()->createWithContent('banner.jpg', '<?php system($_GET["cmd"]); ?>');
        $pdf = UploadedFile::fake()->create('banner.pdf', 100, 'application/pdf');
        $tooLarge = UploadedFile::fake()->image('banner.jpg', 1200, 600)->size(3000);
        $tooSmall = UploadedFile::fake()->image('banner.png', 200, 100);

        foreach ([$svg, $phpDisguisedAsJpg, $pdf, $tooLarge, $tooSmall] as $file) {
            $this->actingAs($rep)->post(route('manage.events.store'), $this->validEventPayload(['banner' => $file]))
                ->assertSessionHasErrors('banner');
        }

        $this->assertSame(0, Event::count());
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_replacing_and_removing_a_banner_deletes_the_old_file(): void
    {
        Storage::fake('public');
        $club = Organisation::factory()->create();
        $rep = $this->organiserOf($club);

        $this->actingAs($rep)->post(route('manage.events.store'), $this->validEventPayload([
            'banner' => UploadedFile::fake()->image('a.jpg', 1200, 600),
        ]));
        $event = Event::firstOrFail();
        $first = $event->banner_path;

        $this->actingAs($rep)->put(route('manage.events.update', $event), $this->validEventPayload([
            'banner' => UploadedFile::fake()->image('b.png', 1200, 600),
        ]))->assertSessionHasNoErrors();
        $second = $event->fresh()->banner_path;
        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);

        $this->actingAs($rep)->put(route('manage.events.update', $event), $this->validEventPayload(['remove_banner' => '1']))
            ->assertSessionHasNoErrors();
        $this->assertNull($event->fresh()->banner_path);
        Storage::disk('public')->assertMissing($second);
    }
}
