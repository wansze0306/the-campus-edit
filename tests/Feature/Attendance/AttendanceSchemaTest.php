<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Database constraints and Eloquent relations of the attendance entities
 * (they must match the Attendance Entity Class Diagram).
 */

namespace Tests\Feature\Attendance;

use App\Models\Attendance;
use App\Models\AttendanceQrToken;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Support\CampusTime;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class AttendanceSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_tables_have_the_designed_columns_and_no_event_id(): void
    {
        $this->assertTrue(Schema::hasColumns('attendances', [
            'id', 'registration_id', 'active_marker', 'method', 'qr_token_id', 'checked_in_at',
            'checked_in_by', 'voided_at', 'voided_by', 'void_reason', 'created_at', 'updated_at',
        ]));
        $this->assertFalse(Schema::hasColumn('attendances', 'event_id'));

        $this->assertTrue(Schema::hasColumns('attendance_qr_tokens', [
            'id', 'registration_id', 'nonce_hash', 'expires_at', 'consumed_at', 'consumed_by',
            'revoked_at', 'created_at', 'updated_at',
        ]));
    }

    public function test_only_one_current_attendance_per_registration(): void
    {
        $registration = Registration::factory()->create();
        Attendance::factory()->forRegistration($registration)->create();

        $this->expectException(UniqueConstraintViolationException::class);
        Attendance::factory()->forRegistration($registration)->create();
    }

    public function test_voided_attendances_are_kept_beside_the_current_one(): void
    {
        $registration = Registration::factory()->create();
        Attendance::factory()->forRegistration($registration)->voided()->create();
        Attendance::factory()->forRegistration($registration)->voided()->create();
        $current = Attendance::factory()->forRegistration($registration)->create();

        $this->assertSame(3, $registration->attendanceHistory()->count());
        $this->assertTrue($registration->currentAttendance->is($current));
    }

    public function test_one_qr_token_can_back_only_one_attendance(): void
    {
        $token = AttendanceQrToken::factory()->create();
        Attendance::factory()->qr()->forRegistration($token->registration)->create(['qr_token_id' => $token->id]);

        $this->expectException(UniqueConstraintViolationException::class);
        Attendance::factory()->qr()->create(['qr_token_id' => $token->id]);
    }

    public function test_nonce_hashes_are_unique(): void
    {
        $token = AttendanceQrToken::factory()->create();

        $this->expectException(UniqueConstraintViolationException::class);
        AttendanceQrToken::factory()->create(['nonce_hash' => $token->nonce_hash]);
    }

    public function test_foreign_keys_are_enforced(): void
    {
        $this->expectException(QueryException::class);

        DB::table('attendances')->insert([
            'registration_id' => 999999,
            'active_marker' => true,
            'method' => Attendance::METHOD_MANUAL,
            'checked_in_at' => now(),
            'checked_in_by' => User::factory()->administrator()->create()->id,
        ]);
    }

    public function test_attended_registrations_cannot_be_deleted(): void
    {
        $attendance = Attendance::factory()->create();

        $this->expectException(QueryException::class);
        $attendance->registration->delete();
    }

    public function test_relations_match_the_entity_class_diagram(): void
    {
        $event = Event::factory()->published()->create();
        $registration = Registration::factory()->forEvent($event)->create();
        $organiser = User::factory()->clubRepresentative()->create();
        $token = AttendanceQrToken::factory()->forRegistration($registration)->create(['consumed_at' => now(), 'consumed_by' => $organiser->id]);
        $attendance = Attendance::factory()->qr()->forRegistration($registration)->create([
            'qr_token_id' => $token->id,
            'checked_in_by' => $organiser->id,
        ]);

        $this->assertTrue($attendance->registration->is($registration));
        $this->assertTrue($attendance->checkedInBy->is($organiser));
        $this->assertTrue($attendance->qrToken->is($token));
        $this->assertTrue($attendance->event()->is($event));
        $this->assertTrue($token->registration->is($registration));
        $this->assertTrue($token->consumedBy->is($organiser));
        $this->assertTrue($token->attendance->is($attendance));
        $this->assertTrue($registration->qrTokens->first()->is($token));
        $this->assertTrue($event->attendances->first()->is($attendance));
    }

    public function test_times_are_stored_in_utc_and_shown_in_malaysia_time(): void
    {
        $this->travelTo('2026-12-18 02:05:00 UTC');
        $attendance = Attendance::factory()->create(['checked_in_at' => now('UTC')]);

        $this->assertSame('2026-12-18 02:05:00', DB::table('attendances')->where('id', $attendance->id)->value('checked_in_at'));
        $this->assertSame('18 Dec 2026, 10:05 AM', CampusTime::format($attendance->fresh()->checked_in_at, 'd M Y, g:i A'));
    }

    public function test_token_usability_follows_consumption_revocation_and_expiry(): void
    {
        $this->travelTo('2026-12-18 02:00:00 UTC');
        $token = AttendanceQrToken::factory()->create(['expires_at' => now()->addSeconds(120)]);

        $this->assertTrue($token->isUsable());
        $this->assertFalse($token->isUsable(now()->addSeconds(120)));
        $this->assertFalse(AttendanceQrToken::factory()->expired()->create()->isUsable());
        $this->assertFalse(AttendanceQrToken::factory()->create(['consumed_at' => now()])->isUsable());
        $this->assertFalse(AttendanceQrToken::factory()->create(['revoked_at' => now()])->isUsable());
    }
}
