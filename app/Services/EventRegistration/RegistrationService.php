<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 *
 * Registers students for events and cancels registrations.
 *
 * Secure coding (race conditions): both web service calls (User and Event
 * Information APIs) finish before the transaction starts, so no row lock
 * is held while waiting on the network. Inside DB::transaction() the
 * event row is locked with lockForUpdate(), which serialises every
 * registration and cancellation for that event; the Chain of
 * Responsibility then decides on the locked row, and the unique key
 * registrations_one_active_per_user is the final safeguard.
 */

namespace App\Services\EventRegistration;

use App\Models\AttendanceQrToken;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use App\Patterns\RegistrationChain\RegistrationChainBuilder;
use App\Patterns\RegistrationChain\RegistrationDecision;
use App\Patterns\RegistrationChain\RegistrationRequest;
use App\Services\Api\EventServiceClient;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class RegistrationService
{
    /** Attempts for a transaction that hits a deadlock. */
    private const TRANSACTION_ATTEMPTS = 3;

    public function __construct(
        private readonly StudentVerifier $students,
        private readonly EventServiceClient $events,
        private readonly RegistrationChainBuilder $chain,
    ) {}

    public function register(User $user, int $eventId): RegistrationOutcome
    {
        if (($problem = $this->students->verify($user->id)) !== null) {
            return RegistrationOutcome::failure(RegistrationOutcome::USER_NOT_VERIFIED, $problem);
        }

        $result = $this->events->getEvent($eventId);

        if ($result->isError()) {
            return RegistrationOutcome::failure(
                RegistrationOutcome::SERVICE_UNAVAILABLE,
                'The Event Information service is currently unavailable. Please try again later.'
            );
        }

        $snapshot = $result->isSuccess() && is_array($result->data) ? EventSnapshot::fromApi($result->data) : null;

        if ($snapshot === null) {
            return RegistrationOutcome::failure(RegistrationOutcome::EVENT_NOT_FOUND, 'This event is not open for registration.');
        }

        try {
            return DB::transaction(function () use ($user, $eventId, $snapshot) {
                $event = Event::query()->whereKey($eventId)->lockForUpdate()->first();

                if ($event === null) {
                    return RegistrationOutcome::failure(RegistrationOutcome::EVENT_NOT_FOUND, 'This event is not open for registration.');
                }

                $now = now('UTC');
                $decision = $this->chain->build()->handle(new RegistrationRequest($user, $event, $now, $snapshot));

                if (! $decision->passed) {
                    return RegistrationOutcome::failure($decision->reason, $decision->message);
                }

                $registration = new Registration;
                $registration->registration_code = Registration::generateCode();
                $registration->event()->associate($event);
                $registration->user()->associate($user);
                $registration->status = Registration::STATUS_REGISTERED;
                $registration->active_marker = true;
                $registration->registered_at = $now;
                $registration->save();

                return RegistrationOutcome::success($registration);
            }, self::TRANSACTION_ATTEMPTS);
        } catch (UniqueConstraintViolationException $e) {
            $active = Registration::query()->where('event_id', $eventId)->where('user_id', $user->id)->active()->exists();

            if (! $active) {
                throw $e;
            }

            return RegistrationOutcome::failure(RegistrationDecision::DUPLICATE, 'You are already registered for this event.');
        }
    }

    /**
     * Cancel an active registration before the event starts. Cancelled rows
     * are not counted as taken seats, so the seat is released immediately.
     */
    public function cancel(Registration $registration, User $actor, ?string $reason = null): RegistrationOutcome
    {
        return DB::transaction(function () use ($registration, $actor, $reason) {
            $event = Event::query()->whereKey($registration->event_id)->lockForUpdate()->firstOrFail();
            $locked = Registration::query()->whereKey($registration->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isActive()) {
                return RegistrationOutcome::failure(RegistrationOutcome::NOT_ACTIVE, 'This registration has already been cancelled.');
            }

            $now = now('UTC');

            if ($now->greaterThanOrEqualTo($event->start_at)) {
                return RegistrationOutcome::failure(
                    RegistrationDecision::EVENT_STARTED,
                    'This registration can no longer be cancelled because the event has already started.'
                );
            }

            // Module 3 - Attendance Management (added by Module 3): refuse cancel after check-in; revoke unused attendance QR tokens.
            if ($locked->currentAttendance()->exists()) {
                return RegistrationOutcome::failure(
                    RegistrationOutcome::ALREADY_CHECKED_IN,
                    'This registration cannot be cancelled because you have already checked in.'
                );
            }

            $locked->status = Registration::STATUS_CANCELLED;
            $locked->active_marker = null;
            $locked->cancelled_at = $now;
            $locked->cancellation_reason = $reason !== null && trim($reason) !== '' ? trim($reason) : null;
            $locked->cancelledBy()->associate($actor);
            $locked->save();

            AttendanceQrToken::query()
                ->where('registration_id', $locked->id)
                ->whereNull('consumed_at')
                ->whereNull('revoked_at')
                ->update(['revoked_at' => $now, 'updated_at' => $now]);

            return RegistrationOutcome::success($locked);
        }, self::TRANSACTION_ATTEMPTS);
    }
}
