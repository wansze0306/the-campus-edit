<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 *
 * A student's registration for a published event. The registration code
 * is random (not the sequential ID) and only identifies the public
 * confirmation page; it is never a credential. Status, code and owner are
 * set by RegistrationService, never by mass assignment.
 */

namespace App\Models;

use Database\Factories\RegistrationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['cancellation_reason'])]
class Registration extends Model
{
    /** @use HasFactory<RegistrationFactory> */
    use HasFactory;

    public const STATUS_REGISTERED = 'registered';

    public const STATUS_CANCELLED = 'cancelled';

    /** 32 unambiguous characters (no I, O, 0 or 1): 5 bits each. */
    public const CODE_ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';

    /** Route and validation pattern of a registration code, e.g. TCE-7KQ2-M9XA-3PLD. */
    public const CODE_PATTERN = 'TCE-[A-HJ-NP-Z2-9]{4}-[A-HJ-NP-Z2-9]{4}-[A-HJ-NP-Z2-9]{4}';

    protected $attributes = [
        'status' => self::STATUS_REGISTERED,
    ];

    protected function casts(): array
    {
        return [
            'active_marker' => 'boolean',
            'registered_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    // Attendance relations - added by Module 3 (Attendance Management, Lee Wen Bin).

    public function currentAttendance(): HasOne
    {
        return $this->hasOne(Attendance::class)->where('active_marker', true);
    }

    public function attendanceHistory(): HasMany
    {
        return $this->hasMany(Attendance::class)->orderBy('checked_in_at')->orderBy('id');
    }

    public function qrTokens(): HasMany
    {
        return $this->hasMany(AttendanceQrToken::class);
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('status', self::STATUS_REGISTERED);
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_REGISTERED;
    }

    public function confirmationUrl(): string
    {
        return route('registrations.verify', $this->registration_code);
    }

    /**
     * Initials only (for example "L. W. S."), for public pages.
     */
    public function participantInitials(): string
    {
        $words = preg_split('/\s+/', trim((string) $this->user?->name), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return $words === []
            ? 'Participant'
            : implode(' ', array_map(fn (string $word) => mb_strtoupper(mb_substr($word, 0, 1)).'.', $words));
    }

    /**
     * A new random code (about 60 bits) that is not used yet.
     */
    public static function generateCode(): string
    {
        do {
            $groups = [];
            for ($group = 0; $group < 3; $group++) {
                $chars = '';
                for ($i = 0; $i < 4; $i++) {
                    $chars .= self::CODE_ALPHABET[random_int(0, strlen(self::CODE_ALPHABET) - 1)];
                }
                $groups[] = $chars;
            }
            $code = 'TCE-'.implode('-', $groups);
        } while (static::query()->where('registration_code', $code)->exists());

        return $code;
    }
}
