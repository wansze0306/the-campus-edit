<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Design Pattern: Strategy - Concrete strategy (QR check-in).
 *
 * The organiser scans the student's attendance QR. The payload's HMAC
 * signature and expiry are verified first, then the one-time nonce is
 * looked up, the registration is verified through the Registration
 * Information API (outside any transaction) and AttendanceWriter consumes
 * the nonce and records the check-in in one locked transaction.
 */

namespace App\Patterns\AttendanceStrategy;

use App\Models\Attendance;
use App\Services\Attendance\AttendanceQrTokenService;
use App\Services\Attendance\AttendanceWriter;
use App\Services\Attendance\RegistrationVerifier;
use InvalidArgumentException;

final class QrAttendanceStrategy implements AttendanceStrategy
{
    public function __construct(
        private readonly AttendanceQrTokenService $tokens,
        private readonly RegistrationVerifier $verifier,
        private readonly AttendanceWriter $writer,
    ) {}

    public function method(): string
    {
        return Attendance::METHOD_QR;
    }

    public function record(AttendanceRequest $request): AttendanceResult
    {
        $payload = $request->qrPayload
            ?? throw new InvalidArgumentException('A QR check-in needs the scanned payload.');

        $token = $this->tokens->resolve($payload, $request->event);

        if ($token instanceof AttendanceResult) {
            return $token;
        }

        if ($failure = $this->verifier->check($request->event, $token->registration_id)) {
            return $failure;
        }

        return $this->writer->record($request->event, $token->registration_id, $this->method(), $request->actor, $token);
    }
}
