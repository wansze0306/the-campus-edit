<?php

/**
 * Module: Event Registration (Module 2)
 * Author: Gan Li Hui
 *
 * Registration exposed to other modules. Dates are UTC in ISO 8601 with a
 * "Z" suffix. Personal data (name, email) is never included: consumers use
 * the userID with the User Information API when they need it.
 *
 * @mixin \App\Models\Registration
 */

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RegistrationInfoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'registrationID' => $this->id,
            'registrationCode' => $this->registration_code,
            'eventID' => $this->event_id,
            'userID' => $this->user_id,
            'status' => $this->status,
            'registeredAt' => $this->registered_at->toIso8601ZuluString(),
            'cancelledAt' => $this->cancelled_at?->toIso8601ZuluString(),
            'event' => $this->whenLoaded('event', fn () => [
                'eventID' => $this->event->id,
                'title' => $this->event->title,
                'status' => $this->event->status,
                'startAt' => $this->event->start_at->toIso8601ZuluString(),
                'endAt' => $this->event->end_at->toIso8601ZuluString(),
                'venueName' => $this->event->venue?->name,
            ]),
        ];
    }
}
