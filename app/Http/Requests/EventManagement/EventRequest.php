<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 *
 * Validation for creating and editing events. The organisation is never
 * taken from the request for organisers (it is forced to their own
 * organisation in the controller), and status cannot be set at all:
 * status only changes through the State pattern.
 */

namespace App\Http\Requests\EventManagement;

use App\Models\Event;
use App\Models\Venue;
use App\Patterns\EventState\PendingApprovalState;
use App\Patterns\EventState\PublishedState;
use App\Support\CampusTime;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class EventRequest extends FormRequest
{
    public const BANNER_MAX_KB = 2048;

    /**
     * Returns the policy response so "not found" denials stay 404.
     */
    public function authorize(): Response
    {
        $event = $this->route('event');

        return $event instanceof Event
            ? Gate::inspect('update', $event)
            : Gate::inspect('create', Event::class);
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'title' => Str::squish((string) $this->input('title')),
            'description' => trim((string) $this->input('description')),
            'organisation_id' => $this->filled('organisation_id') ? $this->input('organisation_id') : null,
            'registration_deadline' => $this->filled('registration_deadline') ? $this->input('registration_deadline') : null,
            'remove_banner' => $this->boolean('remove_banner'),
        ]);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:5', 'max:150'],
            'description' => ['required', 'string', 'min:20', 'max:5000'],
            'event_category_id' => ['required', 'integer', Rule::exists('event_categories', 'id')->where('is_active', true)],
            'venue_id' => ['required', 'integer', Rule::exists('venues', 'id')->where('is_active', true)],
            'organisation_id' => $this->user()->isAdministrator()
                ? ['nullable', 'integer', Rule::exists('organisations', 'id')->where('is_active', true)]
                : ['prohibited'],
            // Inputs are Malaysia wall-clock values, so "now" is compared in Malaysia Time too.
            'start_at' => ['required', 'date', 'after:'.CampusTime::nowAsInput()],
            'end_at' => ['required', 'date', 'after:start_at'],
            'registration_deadline' => ['nullable', 'date', 'after:'.CampusTime::nowAsInput(), 'before_or_equal:start_at'],
            'capacity' => ['required', 'integer', 'min:1', 'max:20000'],
            // Raster images only: SVG can carry scripts, so it is not accepted.
            'banner' => [
                'nullable',
                'file',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'mimetypes:image/jpeg,image/png,image/webp',
                'max:'.self::BANNER_MAX_KB,
                'dimensions:min_width=600,min_height=300,max_width=6000,max_height=6000',
            ],
            'remove_banner' => ['boolean'],
        ];
    }

    public function after(): array
    {
        return [
            fn (Validator $validator) => $this->validateVenueCapacity($validator),
            fn (Validator $validator) => $this->validateVenueAvailability($validator),
        ];
    }

    public function messages(): array
    {
        return [
            'event_category_id.exists' => 'Please choose an active event category.',
            'venue_id.exists' => 'Please choose an active venue.',
            'organisation_id.exists' => 'Please choose an active organisation.',
            'organisation_id.prohibited' => 'Events are always created for your own organisation.',
            'start_at.after' => 'The event must start in the future.',
            'end_at.after' => 'The end time must be after the start time.',
            'registration_deadline.before_or_equal' => 'Registration must close before the event starts.',
            'registration_deadline.after' => 'The registration deadline must be in the future.',
            'banner.image' => 'The banner must be a JPG, PNG or WebP image.',
            'banner.mimes' => 'The banner must be a JPG, PNG or WebP image.',
            'banner.mimetypes' => 'The banner file content is not a valid JPG, PNG or WebP image.',
            'banner.max' => 'The banner may not be larger than 2 MB.',
            'banner.dimensions' => 'The banner must be at least 600 x 300 pixels and at most 6000 x 6000 pixels.',
        ];
    }

    public function attributes(): array
    {
        return [
            'event_category_id' => 'category',
            'venue_id' => 'venue',
            'organisation_id' => 'organisation',
            'start_at' => 'start time',
            'end_at' => 'end time',
        ];
    }

    /**
     * Validated data with the Malaysia Time inputs converted to UTC for storage.
     *
     * @return array<string, mixed>
     */
    public function eventData(): array
    {
        $data = $this->safe()->only([
            'title', 'description', 'event_category_id', 'venue_id',
            'start_at', 'end_at', 'registration_deadline', 'capacity',
        ]);

        foreach (['start_at', 'end_at', 'registration_deadline'] as $field) {
            $data[$field] = CampusTime::fromInput($data[$field] ?? null);
        }

        return $data;
    }

    private function validateVenueCapacity(Validator $validator): void
    {
        if ($validator->errors()->hasAny(['venue_id', 'capacity'])) {
            return;
        }

        $venue = Venue::find($this->integer('venue_id'));

        if ($venue && $this->integer('capacity') > $venue->capacity) {
            $validator->errors()->add('capacity', "{$venue->name} holds at most {$venue->capacity} participants.");
        }
    }

    /**
     * A venue cannot host two pending or published events at the same time.
     */
    private function validateVenueAvailability(Validator $validator): void
    {
        if ($validator->errors()->hasAny(['venue_id', 'start_at', 'end_at'])) {
            return;
        }

        $clash = Event::query()
            ->where('venue_id', $this->integer('venue_id'))
            ->whereIn('status', [PendingApprovalState::NAME, PublishedState::NAME])
            ->where('start_at', '<', CampusTime::fromInput($this->input('end_at')))
            ->where('end_at', '>', CampusTime::fromInput($this->input('start_at')))
            ->when($this->route('event'), fn ($query, Event $event) => $query->whereKeyNot($event->id))
            ->first(['id', 'title', 'start_at', 'end_at']);

        if ($clash) {
            $validator->errors()->add('venue_id', sprintf(
                'The venue is already booked for "%s" (%s to %s).',
                $clash->title,
                CampusTime::format($clash->start_at, 'd M Y, g:i A'),
                CampusTime::format($clash->end_at, 'g:i A'),
            ));
        }
    }
}
