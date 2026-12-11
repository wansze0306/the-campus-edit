<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 *
 * One-off data correction. Events created before the timezone strategy
 * stored their schedule as Malaysia wall-clock time; the application now
 * stores UTC. This converts only the nine events recorded below
 * (subtracting 8 hours) so they keep showing the same Malaysia time.
 *
 * Safety:
 * - Only start_at, end_at and registration_deadline are changed.
 *   created_at, updated_at, approval history and users are untouched.
 * - A row is converted only if it still holds exactly the recorded
 *   original values, so events created later (or edited since) are never
 *   shifted, and running the migration twice cannot shift a row twice.
 * - down() restores only these rows, and only while they still hold
 *   exactly the converted values.
 * Backup taken first: storage/app/private/backups/pre-timezone-20261211_185339.sql
 */

use Carbon\CarbonImmutable;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const OFFSET_HOURS = 8;

    private const COLUMNS = ['start_at', 'end_at', 'registration_deadline'];

    /**
     * Original Malaysia wall-clock values: id => [start_at, end_at, registration_deadline].
     */
    private const ORIGINAL_VALUES = [
        1 => ['2026-12-18 10:00:00', '2026-12-18 13:00:00', '2026-12-16 10:00:00'],
        2 => ['2026-12-22 14:00:00', '2026-12-22 18:00:00', '2026-12-20 14:00:00'],
        3 => ['2027-01-09 09:00:00', '2027-01-09 17:00:00', '2027-01-07 09:00:00'],
        4 => ['2027-01-14 11:00:00', '2027-01-14 14:00:00', '2027-01-12 11:00:00'],
        5 => ['2027-01-20 13:00:00', '2027-01-20 18:00:00', '2027-01-18 13:00:00'],
        6 => ['2027-02-03 08:00:00', '2027-02-03 17:00:00', '2027-02-01 08:00:00'],
        7 => ['2027-01-28 18:30:00', '2027-01-28 21:30:00', '2027-01-26 18:30:00'],
        8 => ['2026-12-12 10:00:00', '2026-12-12 12:00:00', '2026-12-12 08:30:00'],
        9 => ['2026-12-11 18:35:00', '2026-12-11 20:35:00', null],
    ];

    public function up(): void
    {
        $this->convert(
            from: fn (array $original) => $original,
            to: fn (array $original) => $this->shift($original, -self::OFFSET_HOURS),
        );
    }

    public function down(): void
    {
        $this->convert(
            from: fn (array $original) => $this->shift($original, -self::OFFSET_HOURS),
            to: fn (array $original) => $original,
        );
    }

    /**
     * @param  callable(array): array  $from  values a row must currently hold
     * @param  callable(array): array  $to  values to write
     */
    private function convert(callable $from, callable $to): void
    {
        DB::transaction(function () use ($from, $to) {
            foreach (self::ORIGINAL_VALUES as $id => $original) {
                $expected = array_combine(self::COLUMNS, $from($original));

                $updated = DB::table('events')
                    ->where('id', $id)
                    ->where(function ($query) use ($expected) {
                        foreach ($expected as $column => $value) {
                            $value === null ? $query->whereNull($column) : $query->where($column, $value);
                        }
                    })
                    ->update(array_combine(self::COLUMNS, $to($original)));

                if ($updated === 0 && ! app()->runningUnitTests()) {
                    echo "  Event {$id} skipped (missing or no longer holds the expected values).\n";
                }
            }
        });
    }

    /**
     * @param  array<int, string|null>  $values
     * @return array<int, string|null>
     */
    private function shift(array $values, int $hours): array
    {
        return array_map(
            fn (?string $value) => $value === null
                ? null
                : CarbonImmutable::parse($value, 'UTC')->addHours($hours)->format('Y-m-d H:i:s'),
            $values,
        );
    }
};
