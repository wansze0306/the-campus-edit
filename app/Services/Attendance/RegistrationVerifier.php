<?php

/**
 * Module: Attendance Management (Module 3)
 * Author: Lee Wen Bin
 *
 * Verifies a participant through the Registration Information API of
 * Event Registration (Module 2), over real HTTP via RegistrationServiceClient.
 * It must be called before any database transaction starts, so no row
 * lock is ever held while waiting for a web service. The result is a
 * pre-check only: AttendanceWriter rechecks the locked registration row.
 */

namespace App\Services\Attendance;

use App\Models\Event;
use App\Models\Registration;
use App\Patterns\AttendanceStrategy\AttendanceResult;
use App\Services\Api\RegistrationServiceClient;

final class RegistrationVerifier
{
    public const PER_PAGE = 100;

    public function __construct(private readonly RegistrationServiceClient $registrations) {}

    /**
     * Null when the registration exists for this event and is active;
     * otherwise the failure to report.
     */
    public function check(Event $event, int $registrationId): ?AttendanceResult
    {
        $page = 1;

        do {
            $result = $this->registrations->getEventRegistrations($event->id, ['perPage' => self::PER_PAGE, 'page' => $page]);

            if ($result->isFail() && $result->httpStatus === 404) {
                return AttendanceResult::failure(AttendanceResult::EVENT_NOT_ELIGIBLE, 'Check-in is only available for published events.');
            }

            if (! $result->isSuccess() || ! is_array($result->data['registrations'] ?? null)) {
                return AttendanceResult::failure(
                    AttendanceResult::SERVICE_UNAVAILABLE,
                    'The registration service is temporarily unavailable. Please try again in a moment.'
                );
            }

            foreach ($result->data['registrations'] as $registration) {
                if ((int) ($registration['registrationID'] ?? 0) !== $registrationId) {
                    continue;
                }

                return ($registration['status'] ?? null) === Registration::STATUS_REGISTERED
                    ? null
                    : AttendanceResult::failure(AttendanceResult::REGISTRATION_CANCELLED, 'This registration has been cancelled, so the participant cannot check in.');
            }

            $lastPage = (int) ($result->data['pagination']['lastPage'] ?? 1);
            $page++;
        } while ($page <= $lastPage);

        return AttendanceResult::failure(AttendanceResult::NOT_REGISTERED, 'This person is not registered for this event.');
    }
}
