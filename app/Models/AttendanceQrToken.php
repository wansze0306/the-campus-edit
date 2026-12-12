<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Server-side record of one attendance QR nonce. Only the SHA-256 hash of
 * the nonce is stored. Tokens are issued, consumed and revoked by
 * AttendanceQrTokenService and AttendanceWriter, never by mass assignment.
 */

namespace App\Models;

use Carbon\CarbonInterface;
use Database\Factories\AttendanceQrTokenFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class AttendanceQrToken extends Model
{
    /** @use HasFactory<AttendanceQrTokenFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'consumed_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(Registration::class);
    }

    public function consumedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'consumed_by');
    }

    public function attendance(): HasOne
    {
        return $this->hasOne(Attendance::class, 'qr_token_id');
    }

    /**
     * Not used, not revoked and not expired at the given moment.
     */
    public function isUsable(?CarbonInterface $at = null): bool
    {
        $at ??= now('UTC');

        return $this->consumed_at === null
            && $this->revoked_at === null
            && $this->expires_at->greaterThan($at);
    }

    public static function hashNonce(string $nonce): string
    {
        return hash('sha256', $nonce);
    }
}
