<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Read-only preview of a scanned attendance QR for the organiser. Verifies
 * format, HMAC signature, expiry, nonce, event match and the active
 * registration (Registration Information API over real HTTP). Never
 * consumes the token; only the confirmation step records attendance.
 */

namespace App\Services\Attendance;

use App\Models\Event;
use App\Patterns\AttendanceStrategy\AttendanceResult;

final class QrScanPreview
{
    public function __construct(
        private readonly AttendanceQrTokenService $tokens,
        private readonly RegistrationVerifier $verifier,
        private readonly ParticipantNames $names,
    ) {}

    public function preview(Event $event, string $payload): QrScanPreviewResult
    {
        $token = $this->tokens->resolve($payload, $event);

        if ($token instanceof AttendanceResult) {
            return QrScanPreviewResult::failure($token->reason, $token->message);
        }

        if ($failure = $this->verifier->check($event, $token->registration_id)) {
            return QrScanPreviewResult::failure($failure->reason, $failure->message);
        }

        $token->loadMissing('registration');

        if ($token->registration?->currentAttendance()->exists()) {
            return QrScanPreviewResult::failure(
                AttendanceResult::ALREADY_CHECKED_IN,
                'This participant has already checked in.'
            );
        }

        $registration = $token->registration;

        return QrScanPreviewResult::ready(
            registrationId: (int) $registration->id,
            registrationCode: (string) $registration->registration_code,
            participantName: $this->names->name((int) $registration->user_id) ?? ParticipantNames::UNAVAILABLE,
            tokenId: (int) $token->id,
            expiresAt: $token->expires_at,
        );
    }
}
