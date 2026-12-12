<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 *
 * Timezone strategy: users type and read Malaysia Time (UTC+8), the
 * database stores UTC, and the API returns ISO 8601 UTC ("Z").
 * The clock is frozen at 11 Dec 2026 10:00 UTC (6:00 PM in Malaysia).
 */

namespace Tests\Feature\EventManagement;

use App\Models\Event;
use App\Models\EventApproval;
use App\Models\Organisation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use ReflectionClassConstant;
use Tests\Feature\EventManagement\Concerns\BuildsEvents;
use Tests\TestCase;

class TimezoneTest extends TestCase
{
    use BuildsEvents, RefreshDatabase;

    private Organisation $club;

    private User $rep;

    protected function setUp(): void
    {
        parent::setUp();

        $this->stubAttendanceInformationApi();
        $this->travelTo(Carbon::parse('2026-12-11 10:00:00', 'UTC'));
        $this->fakeUserInformationApi();
        $this->club = Organisation::factory()->create(['type' => Organisation::TYPE_CLUB, 'is_active' => true]);
        $this->rep = $this->organiserOf($this->club);
    }

    private function utc(string $value): Carbon
    {
        return Carbon::parse($value, 'UTC');
    }

    private function eventAt(string $startUtc, string $endUtc, ?string $deadlineUtc = null): Event
    {
        return Event::factory()->forOrganisation($this->club)->create([
            'start_at' => $this->utc($startUtc),
            'end_at' => $this->utc($endUtc),
            'registration_deadline' => $deadlineUtc ? $this->utc($deadlineUtc) : null,
        ]);
    }

    public function test_malaysia_local_input_is_stored_as_utc(): void
    {
        $this->actingAs($this->rep)->post(route('manage.events.store'), $this->validEventPayload([
            'start_at' => '2027-03-10T10:00',
            'end_at' => '2027-03-10T13:00',
            'registration_deadline' => '2027-03-09T18:00',
        ]))->assertSessionHasNoErrors();

        $row = DB::table('events')->first();

        $this->assertSame('2027-03-10 02:00:00', $row->start_at);
        $this->assertSame('2027-03-10 05:00:00', $row->end_at);
        $this->assertSame('2027-03-09 10:00:00', $row->registration_deadline);
    }

    public function test_editing_keeps_utc_storage_and_prefills_malaysia_time(): void
    {
        $event = $this->eventAt('2027-03-10 02:00:00', '2027-03-10 05:00:00', '2027-03-09 10:00:00');

        $this->actingAs($this->rep)->get(route('manage.events.edit', $event))
            ->assertOk()
            ->assertSee('value="2027-03-10T10:00"', false)
            ->assertSee('value="2027-03-10T13:00"', false)
            ->assertSee('value="2027-03-09T18:00"', false)
            ->assertSee('Malaysia Time (MYT, UTC+8)');

        $this->actingAs($this->rep)->put(route('manage.events.update', $event), $this->validEventPayload([
            'start_at' => '2027-03-10T10:00',
            'end_at' => '2027-03-10T14:30',
            'registration_deadline' => '2027-03-09T18:00',
        ]))->assertSessionHasNoErrors();

        $this->assertSame('2027-03-10 02:00:00', DB::table('events')->value('start_at'), 'Saving the form again must not shift the time.');
        $this->assertSame('2027-03-10 06:30:00', DB::table('events')->value('end_at'));
    }

    public function test_start_and_end_times_display_in_malaysia_time(): void
    {
        $event = $this->eventAt('2027-03-10 02:00:00', '2027-03-10 05:00:00');

        $this->actingAs($this->rep)->get(route('manage.events.show', $event))
            ->assertOk()
            ->assertSee('Wednesday, 10 Mar 2027')
            ->assertSee('10:00 AM – 1:00 PM')
            ->assertDontSee('2:00 AM');

        $this->actingAs($this->rep)->get(route('manage.events.index'))
            ->assertSee('10 Mar 2027')
            ->assertSee('10:00 AM');
    }

    public function test_dates_follow_the_malaysia_calendar_day_across_midnight(): void
    {
        // 5:00 PM UTC on 9 March is 1:00 AM on 10 March in Malaysia.
        $event = $this->eventAt('2027-03-09 17:00:00', '2027-03-09 19:00:00');

        $this->actingAs($this->rep)->get(route('manage.events.show', $event))
            ->assertSee('Wednesday, 10 Mar 2027')
            ->assertSee('1:00 AM – 3:00 AM');
    }

    public function test_registration_closing_time_displays_in_malaysia_time(): void
    {
        $event = $this->eventAt('2027-03-10 02:00:00', '2027-03-10 05:00:00', '2027-03-09 10:00:00');

        $this->actingAs($this->rep)->get(route('manage.events.show', $event))
            ->assertSee('Registration closes (MYT)')
            ->assertSee('09 Mar 2027, 6:00 PM');
    }

    public function test_created_and_updated_timestamps_display_in_malaysia_time(): void
    {
        $event = $this->eventAt('2027-03-10 02:00:00', '2027-03-10 05:00:00');
        DB::table('events')->where('id', $event->id)->update(['updated_at' => '2026-12-11 16:45:00']);

        $this->actingAs($this->rep)->get(route('manage.events.show', $event))
            ->assertSee('12 Dec 2026, 12:45 AM');

        $this->rep->forceFill(['created_at' => $this->utc('2026-11-30 20:00:00')])->save();
        $this->actingAs($this->rep)->get(route('profile.edit'))
            ->assertSee('Member since 01 Dec 2026');
    }

    public function test_approval_history_displays_in_malaysia_time(): void
    {
        $event = $this->eventAt('2027-03-10 02:00:00', '2027-03-10 05:00:00');
        $admin = User::factory()->administrator()->create();

        $this->travelTo($this->utc('2026-12-11 23:30:00'));
        $this->actingAs($this->rep)->post(route('manage.events.submit', $event))->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('manage.events.approve', $event), ['remarks' => 'Approved.']);

        $this->assertSame('2026-12-11 23:30:00', DB::table('event_approvals')->value('created_at'), 'History is stored in UTC.');

        $this->actingAs($this->rep)->get(route('manage.events.show', $event))
            ->assertSee('12 Dec 2026, 7:30 AM')
            ->assertDontSee('11 Dec 2026, 11:30 PM');

        $this->actingAs($admin)->get(route('admin.approvals.index'))
            ->assertSee('12 Dec 2026, 7:30 AM');
    }

    public function test_past_malaysia_time_is_rejected_even_if_it_is_still_future_in_utc(): void
    {
        // Now is 6:00 PM in Malaysia: 5:00 PM today has passed, 7:00 PM has not.
        $this->actingAs($this->rep)->post(route('manage.events.store'), $this->validEventPayload([
            'start_at' => '2026-12-11T17:00',
            'end_at' => '2026-12-11T20:00',
            'registration_deadline' => null,
        ]))->assertSessionHasErrors(['start_at' => 'The event must start in the future.']);

        $this->actingAs($this->rep)->post(route('manage.events.store'), $this->validEventPayload([
            'start_at' => '2026-12-11T19:00',
            'end_at' => '2026-12-11T21:00',
            'registration_deadline' => null,
        ]))->assertSessionHasNoErrors();

        $this->assertSame('2026-12-11 11:00:00', DB::table('events')->value('start_at'));
    }

    public function test_api_timestamps_are_iso_8601_utc_with_z(): void
    {
        config(['services.campus_api.key' => 'test-key']);
        $event = Event::factory()->forOrganisation($this->club)->published()->create([
            'start_at' => $this->utc('2027-03-10 02:00:00'),
            'end_at' => $this->utc('2027-03-10 05:00:00'),
            'registration_deadline' => $this->utc('2027-03-09 10:00:00'),
        ]);

        $data = $this->withHeaders(['X-API-KEY' => 'test-key'])
            ->getJson("/api/v1/events/{$event->id}?requestID=TZ-1")
            ->assertOk()
            ->json('data');

        $this->assertSame('2027-03-10T02:00:00Z', $data['startAt']);
        $this->assertSame('2027-03-10T05:00:00Z', $data['endAt']);
        $this->assertSame('2027-03-09T10:00:00Z', $data['registrationDeadline']);
        $this->assertStringEndsWith('Z', $data['publishedAt']);
        $this->assertStringEndsWith('Z', $data['updatedAt']);
    }

    public function test_homepage_shows_malaysia_dates_and_times(): void
    {
        Event::factory()->published()->create([
            'title' => 'Midnight Hackathon',
            'start_at' => $this->utc('2027-03-09 17:00:00'),
            'end_at' => $this->utc('2027-03-09 23:00:00'),
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee(' / 10 MAR', false)
            ->assertSee('10 MAR 2027 / 1:00 AM', false)
            ->assertSee('10<small>MAR</small>', false)
            ->assertSee('aria-label="Open Midnight Hackathon"', false);
    }

    public function test_legacy_conversion_shifts_only_the_recorded_events_and_is_reversible(): void
    {
        $migration = require database_path('migrations/2026_12_11_210000_convert_legacy_event_schedules_to_utc.php');
        $originals = (new ReflectionClassConstant($migration, 'ORIGINAL_VALUES'))->getValue();

        foreach ($originals as $id => [$start, $end, $deadline]) {
            Event::factory()->create(['id' => $id]);
            DB::table('events')->where('id', $id)->update([
                'start_at' => $start, 'end_at' => $end, 'registration_deadline' => $deadline,
                'created_at' => '2026-12-11 09:39:17', 'updated_at' => '2026-12-11 09:39:17',
            ]);
        }
        EventApproval::factory()->create(['event_id' => 1, 'created_at' => '2026-12-11 09:39:17']);
        $later = Event::factory()->create(['id' => 10, 'start_at' => $this->utc('2027-05-01 02:00:00'), 'end_at' => $this->utc('2027-05-01 04:00:00')]);
        $laterBefore = (array) DB::table('events')->find($later->id);
        $displayBefore = Event::orderBy('id')->get()->map(fn (Event $e) => $e->start_at->campus()->format('Y-m-d H:i'))->all();

        $migration->up();

        $this->assertSame('2026-12-18 02:00:00', DB::table('events')->where('id', 1)->value('start_at'));
        $this->assertSame('2026-12-16 02:00:00', DB::table('events')->where('id', 1)->value('registration_deadline'));
        $this->assertSame('2026-12-11 10:35:00', DB::table('events')->where('id', 9)->value('start_at'));
        $this->assertNull(DB::table('events')->where('id', 9)->value('registration_deadline'));
        $this->assertSame($laterBefore, (array) DB::table('events')->find($later->id), 'Events created later are never shifted.');
        $this->assertSame(['2026-12-11 09:39:17'], DB::table('events')->where('id', '<=', 9)->distinct()->pluck('created_at')->all());
        $this->assertSame(['2026-12-11 09:39:17'], DB::table('events')->where('id', '<=', 9)->distinct()->pluck('updated_at')->all());
        $this->assertSame('2026-12-11 09:39:17', DB::table('event_approvals')->value('created_at'));

        // Every event, old and new, now shows the time that was originally intended in Malaysia.
        $displayAfter = Event::orderBy('id')->get()->map(fn (Event $e) => $e->start_at->campus()->format('Y-m-d H:i'))->all();
        $this->assertSame('2026-12-18 10:00', $displayAfter[0]);
        $this->assertSame('2026-12-11 18:35', $displayAfter[8]);
        $this->assertSame($displayBefore[9], $displayAfter[9]);

        $migration->up();
        $this->assertSame('2026-12-18 02:00:00', DB::table('events')->where('id', 1)->value('start_at'), 'Running twice must not shift twice.');

        // An event edited after the conversion is left alone by down().
        DB::table('events')->where('id', 2)->update(['start_at' => '2026-12-22 07:00:00']);
        $migration->down();

        $this->assertSame('2026-12-18 10:00:00', DB::table('events')->where('id', 1)->value('start_at'));
        $this->assertSame('2026-12-11 18:35:00', DB::table('events')->where('id', 9)->value('start_at'));
        $this->assertSame('2026-12-22 07:00:00', DB::table('events')->where('id', 2)->value('start_at'));
        $this->assertSame($laterBefore, (array) DB::table('events')->find($later->id));
    }
}
