<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * ManualAttendanceStrategy on its own: Registration API verification,
 * locked rechecks, check-in window boundaries and duplicate prevention.
 */

namespace Tests\Feature\Attendance;

use App\Models\Attendance;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Patterns\AttendanceStrategy\AttendanceRequest;
use App\Patterns\AttendanceStrategy\AttendanceResult;
use App\Patterns\AttendanceStrategy\ManualAttendanceStrategy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Tests\Feature\Attendance\Concerns\FakesRegistrationApi;
use Tests\TestCase;

class ManualAttendanceStrategyTest extends TestCase
{
    use FakesRegistrationApi;
    use RefreshDatabase;

    private Event $event;

    private Registration $registration;

    private User $organiser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-12-18 01:30:00 UTC');
        $this->event = Event::factory()->published()->create([
            'start_at' => '2026-12-18 02:00:00',
            'end_at' => '2026-12-18 05:00:00',
        ]);
        $this->registration = Registration::factory()->forEvent($this->event)->create();
        $this->organiser = User::factory()->clubRepresentative()->create();
        $this->fakeRegistrationApi();
    }

    public function test_records_a_manual_check_in(): void
    {
        $result = $this->checkIn();

        $this->assertTrue($result->successful, (string) $result->message);
        $attendance = Attendance::sole();
        $this->assertSame(Attendance::METHOD_MANUAL, $attendance->method);
        $this->assertSame($this->registration->id, $attendance->registration_id);
        $this->assertSame($this->organiser->id, $attendance->checked_in_by);
        $this->assertNull($attendance->qr_token_id);
        $this->assertTrue($attendance->isCurrent());
        $this->assertSame('2026-12-18 01:30:00', DB::table('attendances')->value('checked_in_at'));
        $this->assertStringContainsString('/api/v1/events/'.$this->event->id.'/registrations', $this->registrationApiCalls[0]['url']);
        $this->assertNoApiCallInsideTransaction();
    }

    public function test_unregistered_participant_is_rejected(): void
    {
        $otherEventRegistration = Registration::factory()->forEvent(Event::factory()->published()->create())->create();

        $result = $this->checkIn($otherEventRegistration->id);

        $this->assertSame(AttendanceResult::NOT_REGISTERED, $result->reason);
        $this->assertSame(0, Attendance::count());
    }

    public function test_cancelled_registration_is_rejected(): void
    {
        $this->registration->forceFill(['status' => Registration::STATUS_CANCELLED, 'active_marker' => null, 'cancelled_at' => now()])->save();

        $this->assertSame(AttendanceResult::REGISTRATION_CANCELLED, $this->checkIn()->reason);
        $this->assertSame(0, Attendance::count());
    }

    public function test_cancellation_after_the_api_check_is_caught_on_the_locked_row(): void
    {
        $this->afterRegistrationApiCall = fn () => Registration::query()->whereKey($this->registration->id)
            ->update(['status' => Registration::STATUS_CANCELLED, 'active_marker' => null, 'cancelled_at' => now()]);

        $this->assertSame(AttendanceResult::REGISTRATION_CANCELLED, $this->checkIn()->reason);
        $this->assertSame(0, Attendance::count());
    }

    public function test_duplicate_check_in_is_rejected(): void
    {
        $this->assertTrue($this->checkIn()->successful);

        $second = $this->checkIn();

        $this->assertSame(AttendanceResult::ALREADY_CHECKED_IN, $second->reason);
        $this->assertSame('This participant has already checked in.', $second->message);
        $this->assertSame(1, Attendance::count());
    }

    public function test_a_voided_check_in_allows_a_new_one(): void
    {
        Attendance::factory()->forRegistration($this->registration)->voided()->create();

        $this->assertTrue($this->checkIn()->successful);
        $this->assertSame(2, $this->registration->attendanceHistory()->count());
    }

    public function test_check_in_window_opens_exactly_sixty_minutes_before_the_start(): void
    {
        $this->travelTo('2026-12-18 00:59:59 UTC');
        $early = $this->checkIn();
        $this->assertSame(AttendanceResult::OUTSIDE_WINDOW, $early->reason);
        $this->assertSame('Check-in opens at 18 Dec 2026, 9:00 AM (Malaysia Time (MYT, UTC+8)).', $early->message);

        $this->travelTo('2026-12-18 01:00:00 UTC');
        $this->assertTrue($this->checkIn()->successful);
    }

    public function test_check_in_window_closes_exactly_when_the_event_ends(): void
    {
        $this->travelTo('2026-12-18 05:00:00 UTC');
        $late = $this->checkIn();
        $this->assertSame(AttendanceResult::OUTSIDE_WINDOW, $late->reason);
        $this->assertSame('Check-in has closed because the event has ended.', $late->message);

        $this->travelTo('2026-12-18 04:59:59 UTC');
        $this->assertTrue($this->checkIn()->successful);
    }

    public function test_early_window_is_configurable(): void
    {
        config(['attendance.early_checkin_minutes' => 15]);
        $this->travelTo('2026-12-18 01:44:59 UTC');

        $this->assertSame(AttendanceResult::OUTSIDE_WINDOW, $this->checkIn()->reason);

        $this->travelTo('2026-12-18 01:45:00 UTC');
        $this->assertTrue($this->checkIn()->successful);
    }

    public function test_unpublished_event_is_not_eligible(): void
    {
        $draft = Event::factory()->create(['start_at' => '2026-12-18 02:00:00', 'end_at' => '2026-12-18 05:00:00']);
        $registration = Registration::factory()->forEvent($draft)->create();

        $result = app(ManualAttendanceStrategy::class)->record(AttendanceRequest::manual($draft, $this->organiser, $registration->id));

        $this->assertSame(AttendanceResult::EVENT_NOT_ELIGIBLE, $result->reason);
        $this->assertSame(0, Attendance::count());
    }

    public function test_registration_service_outage_is_handled_safely(): void
    {
        $this->registrationApiDown = true;

        $result = $this->checkIn();

        $this->assertSame(AttendanceResult::SERVICE_UNAVAILABLE, $result->reason);
        $this->assertSame(0, Attendance::count());
    }

    public function test_locks_event_before_registration(): void
    {
        $tables = [];
        DB::listen(function ($query) use (&$tables) {
            if (DB::transactionLevel() > $this->baselineTransactionLevel && preg_match('/^select .* from "(events|registrations)" where "\1"."id" = \?/i', $query->sql, $match) === 1) {
                $tables[] = $match[1];
            }
        });

        $this->assertTrue($this->checkIn()->successful);
        $this->assertSame(['events', 'registrations'], array_slice($tables, 0, 2));
    }

    public function test_a_manual_request_needs_a_registration_id(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(ManualAttendanceStrategy::class)->record(AttendanceRequest::qr($this->event, $this->organiser, 'x'));
    }

    private function checkIn(?int $registrationId = null): AttendanceResult
    {
        return app(ManualAttendanceStrategy::class)->record(
            AttendanceRequest::manual($this->event, $this->organiser, $registrationId ?? $this->registration->id)
        );
    }
}
