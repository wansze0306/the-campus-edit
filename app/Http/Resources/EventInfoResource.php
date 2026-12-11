<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 */

namespace App\Http\Resources;

use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Event information exposed to other modules through the Event Information API.
 *
 * Dates are UTC in ISO 8601 with a "Z" suffix (for example 2026-12-18T02:00:00Z).
 *
 * @mixin Event
 */
class EventInfoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'eventID' => $this->id,
            'title' => $this->title,
            'description' => $this->description,
            'status' => $this->status,
            'statusLabel' => $this->state()->label(),
            'isOpenForRegistration' => $this->isOpenForRegistration(),
            'category' => [
                'categoryID' => $this->category->id,
                'name' => $this->category->name,
                'slug' => $this->category->slug,
            ],
            'venue' => [
                'venueID' => $this->venue->id,
                'name' => $this->venue->name,
                'location' => $this->venue->location,
                'capacity' => $this->venue->capacity,
            ],
            'organisation' => $this->organisation === null ? null : [
                'organisationID' => $this->organisation->id,
                'name' => $this->organisation->name,
                'type' => $this->organisation->type,
            ],
            'organiserName' => $this->organiserName(),
            'createdByUserID' => $this->created_by,
            'capacity' => $this->capacity,
            'startAt' => $this->start_at->toIso8601ZuluString(),
            'endAt' => $this->end_at->toIso8601ZuluString(),
            'registrationDeadline' => $this->registration_deadline?->toIso8601ZuluString(),
            'bannerUrl' => $this->bannerUrl(),
            'publishedAt' => $this->published_at?->toIso8601ZuluString(),
            'cancelledAt' => $this->cancelled_at?->toIso8601ZuluString(),
            'updatedAt' => $this->updated_at?->toIso8601ZuluString(),
        ];
    }
}
