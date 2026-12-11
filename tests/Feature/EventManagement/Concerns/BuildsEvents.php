<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 */

namespace Tests\Feature\EventManagement\Concerns;

use App\Models\EventCategory;
use App\Models\Organisation;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Support\Facades\Http;

trait BuildsEvents
{
    protected function organiserOf(Organisation $organisation): User
    {
        $factory = User::factory();

        $factory = $organisation->type === Organisation::TYPE_EXTERNAL
            ? $factory->externalOrganisation()
            : $factory->clubRepresentative();

        return $factory->create(['organisation_id' => $organisation->id]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    protected function validEventPayload(array $overrides = []): array
    {
        $start = now()->addDays(14)->setTime(10, 0);

        return array_merge([
            'title' => 'Cloud Computing Workshop',
            'description' => 'A hands-on introduction to cloud computing for all students.',
            'event_category_id' => EventCategory::factory()->create()->id,
            'venue_id' => Venue::factory()->create(['capacity' => 200])->id,
            'start_at' => $start->format('Y-m-d\TH:i'),
            'end_at' => $start->copy()->addHours(3)->format('Y-m-d\TH:i'),
            'registration_deadline' => $start->copy()->subDay()->format('Y-m-d\TH:i'),
            'capacity' => 150,
        ], $overrides);
    }

    /**
     * Point the service client at a fake host and answer every User
     * Information API call with the user's real role.
     */
    protected function fakeUserInformationApi(?string $forceRole = null): void
    {
        config([
            'services.campus_api.base_url' => 'http://campus-api.test',
            'services.campus_api.key' => 'test-key',
        ]);

        Http::preventStrayRequests();
        Http::fake([
            'campus-api.test/api/v1/users/*' => function ($request) use ($forceRole) {
                $id = (int) last(explode('/', parse_url($request->url(), PHP_URL_PATH)));
                $user = User::with('assignedRole')->find($id);

                return $user === null
                    ? Http::response(['status' => 'F', 'timestamp' => now()->toIso8601String(), 'requestID' => 'T', 'message' => 'Not found.', 'data' => null], 404)
                    : Http::response(['status' => 'S', 'timestamp' => now()->toIso8601String(), 'requestID' => 'T', 'message' => 'OK', 'data' => [
                        'userID' => $user->id, 'name' => $user->name, 'email' => $user->email,
                        'role' => $forceRole ?? $user->assignedRole->name, 'roleLabel' => $user->assignedRole->label,
                        'emailVerified' => true,
                    ]]);
            },
        ]);
    }
}
