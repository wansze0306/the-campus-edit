<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * One check-in of a registration. The event is reached through the
 * registration (no event_id column). A check-in is never deleted: an
 * authorised correction voids it (active_marker NULL, voided_at/by and a
 * reason), which keeps the audit trail and allows a new check-in.
 * Records are written by AttendanceWriter, never by mass assignment.
 */

namespace App\Models;

use Database\Factories\AttendanceFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    /** @use HasFactory<AttendanceFactory> */
    use HasFactory;

    public const METHOD_MANUAL = 'manual';

    public const METHOD_QR = 'qr';

    public const METHODS = [self::METHOD_MANUAL, self::METHOD_QR];

    protected function casts(): array
    {
        return [
            'active_marker' => 'boolean',
            'checked_in_at' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function checkedInBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'checked_in_by');
    }

    public function voidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function qrToken(): BelongsTo
    {
        return $this->belongsTo(AttendanceQrToken::class, 'qr_token_id');
    }

    /**
     * The event, through the registration.
     */
    public function event(): ?Event
    {
        return $this->registration?->event;
    }

    public function scopeCurrent(Builder $query): void
    {
        $query->where('active_marker', true);
    }

    public function isCurrent(): bool
    {
        return $this->active_marker === true;
    }

    public function methodLabel(): string
    {
        return $this->method === self::METHOD_QR ? 'QR code' : 'Manual';
    }
}
