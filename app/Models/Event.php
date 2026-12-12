<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 *
 * Design Pattern: State - Context.
 *
 * The event keeps its current state in events.status and delegates every
 * lifecycle action to the matching EventState object.
 */

namespace App\Models;

use App\Patterns\EventState\CancelledState;
use App\Patterns\EventState\DraftState;
use App\Patterns\EventState\EventState;
use App\Patterns\EventState\PendingApprovalState;
use App\Patterns\EventState\PublishedState;
use App\Patterns\EventState\RejectedState;
use Database\Factories\EventFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Facades\Storage;
use UnexpectedValueException;

#[Fillable(['title', 'description', 'event_category_id', 'venue_id', 'start_at', 'end_at', 'registration_deadline', 'capacity'])]
class Event extends Model
{
    /** @use HasFactory<EventFactory> */
    use HasFactory;

    /**
     * Status value => concrete state class.
     *
     * @var array<string, class-string<EventState>>
     */
    public const STATES = [
        DraftState::NAME => DraftState::class,
        PendingApprovalState::NAME => PendingApprovalState::class,
        PublishedState::NAME => PublishedState::class,
        RejectedState::NAME => RejectedState::class,
        CancelledState::NAME => CancelledState::class,
    ];

    protected $attributes = [
        'status' => DraftState::NAME,
    ];

    private ?EventState $stateObject = null;

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'end_at' => 'datetime',
            'registration_deadline' => 'datetime',
            'submitted_at' => 'datetime',
            'published_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'capacity' => 'integer',
        ];
    }

    // ---------------------------------------------------------------
    // Relationships
    // ---------------------------------------------------------------

    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(EventCategory::class, 'event_category_id');
    }

    public function venue(): BelongsTo
    {
        return $this->belongsTo(Venue::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(EventApproval::class)->latest('created_at')->latest('id');
    }

    /**
     * Registrations for this event. Added by Module 2 - Event Registration (Gan Li Hui).
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    /**
     * Active (not cancelled) registrations. Added by Module 2 - Event Registration.
     */
    public function activeRegistrations(): HasMany
    {
        return $this->registrations()->where('status', Registration::STATUS_REGISTERED);
    }

    /**
     * Attendance records reached through registrations - added by Module 3 (Attendance Management).
     */
    public function attendances(): HasManyThrough
    {
        return $this->hasManyThrough(Attendance::class, Registration::class);
    }

    /**
     * Seats left: capacity minus active registrations. Added by Module 2 - Event Registration.
     */
    public function remainingSeats(): int
    {
        $taken = $this->active_registrations_count ?? $this->activeRegistrations()->count();

        return max(0, $this->capacity - (int) $taken);
    }

    // ---------------------------------------------------------------
    // State pattern
    // ---------------------------------------------------------------

    public function state(): EventState
    {
        if ($this->stateObject?->name() !== $this->status) {
            $class = self::STATES[$this->status]
                ?? throw new UnexpectedValueException("Unknown event status [{$this->status}].");

            $this->stateObject = new $class;
        }

        return $this->stateObject;
    }

    public function allows(string $action): bool
    {
        return in_array($action, $this->state()->allowedActions(), true);
    }

    public function submit(User $actor): void
    {
        $this->state()->submit($this, $actor);
    }

    public function approve(User $reviewer, ?string $remarks = null): void
    {
        $this->state()->approve($this, $reviewer, $remarks);
    }

    public function reject(User $reviewer, string $remarks): void
    {
        $this->state()->reject($this, $reviewer, $remarks);
    }

    public function publish(User $actor): void
    {
        $this->state()->publish($this, $actor);
    }

    public function cancel(User $actor, string $reason): void
    {
        $this->state()->cancel($this, $actor, $reason);
    }

    // ---------------------------------------------------------------
    // Helpers and scopes
    // ---------------------------------------------------------------

    public function isInternal(): bool
    {
        return $this->organisation_id === null;
    }

    public function organiserName(): string
    {
        return $this->organisation?->name ?? 'TAR UMT';
    }

    /**
     * Open for registration: published, not started and the deadline (if any) not passed.
     */
    public function isOpenForRegistration(): bool
    {
        return $this->state()->acceptsRegistrations()
            && $this->start_at->isFuture()
            && ($this->registration_deadline === null || $this->registration_deadline->isFuture());
    }

    public function bannerUrl(): ?string
    {
        return $this->banner_path ? Storage::disk('public')->url($this->banner_path) : null;
    }

    public function latestRejection(): ?EventApproval
    {
        return $this->approvals()->where('action', EventApproval::ACTION_REJECTED)->first();
    }

    public function scopeWithStatus(Builder $query, string $status): void
    {
        $query->where('status', $status);
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('status', PublishedState::NAME);
    }

    public function scopeUpcoming(Builder $query): void
    {
        $query->where('start_at', '>=', now());
    }

    /**
     * Events the user may manage: all for administrators, otherwise only
     * those of the user's own organisation.
     */
    public function scopeManageableBy(Builder $query, User $user): void
    {
        if ($user->isAdministrator()) {
            return;
        }

        if ($user->organisation_id === null || ! $user->isOrganiser()) {
            $query->whereRaw('1 = 0');

            return;
        }

        $query->where('organisation_id', $user->organisation_id);
    }
}
