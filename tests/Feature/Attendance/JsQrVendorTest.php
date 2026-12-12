<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Vendored jsQR 1.4.0 asset: local path, Apache-2.0 licence files, and
 * scanner page loading without a CDN.
 */

namespace Tests\Feature\Attendance;

use App\Models\Event;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JsQrVendorTest extends TestCase
{
    use RefreshDatabase;

    public function test_jsqr_is_vendored_locally_with_apache_licence_files(): void
    {
        $script = public_path('js/vendor/jsQR-1.4.0.js');
        $licence = base_path('docs/licenses/jsqr-1.4.0/LICENSE');
        $attribution = base_path('docs/licenses/jsqr-1.4.0/ATTRIBUTION.md');
        $noticeStatus = base_path('docs/licenses/jsqr-1.4.0/NOTICE-STATUS.txt');

        $this->assertFileExists($script);
        $this->assertFileExists($licence);
        $this->assertFileExists($attribution);
        $this->assertFileExists($noticeStatus);
        $this->assertFileDoesNotExist(public_path('js/vendor/jsQR.min.js'));

        $this->assertStringContainsString('Apache License', file_get_contents($licence));
        $this->assertStringContainsString('Version 2.0', file_get_contents($licence));
        $attributionText = file_get_contents($attribution);
        $this->assertStringContainsString('Apache-2.0', $attributionText);
        $this->assertStringContainsString('| Licence | Apache License 2.0 |', $attributionText);
        $this->assertStringContainsString('1.4.0', $attributionText);
        $this->assertStringContainsString('public/js/vendor/jsQR-1.4.0.js', $attributionText);
        $this->assertStringContainsString('not** MIT-licensed', $attributionText);
        $this->assertDoesNotMatchRegularExpression('/\| Licence \| MIT/i', $attributionText);
        $this->assertStringContainsString('does not ship a separate NOTICE', file_get_contents($noticeStatus));

        $source = file_get_contents($script);
        $this->assertGreaterThan(100000, strlen($source));
        $this->assertStringContainsString('webpackUniversalModuleDefinition', $source);
    }

    public function test_scanner_page_loads_the_local_jsqr_asset_without_a_cdn(): void
    {
        $organisation = Organisation::factory()->create();
        $event = Event::factory()->published()->forOrganisation($organisation)->create([
            'start_at' => now('UTC')->addMinutes(30),
            'end_at' => now('UTC')->addHours(2),
        ]);
        $organiser = User::factory()->clubRepresentative()->create(['organisation_id' => $organisation->id]);

        $html = $this->actingAs($organiser)->get(route('manage.events.attendance.scan', $event))
            ->assertOk()
            ->assertSee('js/vendor/jsQR-1.4.0.js', false)
            ->assertSee('js/attendance-scan.js', false)
            ->assertSee('START SCANNING')
            ->assertSee('HTTPS')
            ->assertSee('localhost')
            ->assertSee('PREVIEW PARTICIPANT')
            ->getContent();

        $this->assertStringNotContainsString('cdn.jsdelivr', $html);
        $this->assertStringNotContainsString('unpkg.com', $html);
        $this->assertStringNotContainsString('jsQR.min.js', $html);
        $this->assertFileExists(public_path('js/attendance-scan.js'));
        $scanJs = file_get_contents(public_path('js/attendance-scan.js'));
        $this->assertStringContainsString('getUserMedia', $scanJs);
        $this->assertStringContainsString('stopCamera', $scanJs);
        $this->assertStringContainsString('TCEA1', $scanJs);
        $this->assertStringContainsString('previewUrl', $scanJs);
        $this->assertStringContainsString('confirm', $scanJs);
    }
}
