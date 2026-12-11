<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 *
 * One entry in an event's approval history. Rows are written only by the
 * event state classes and are never updated.
 */

namespace App\Models;

use Database\Factories\EventApprovalFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['reviewer_id', 'action', 'from_status', 'to_status', 'remarks'])]
class EventApproval extends Model
{
    /** @use HasFactory<EventApprovalFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    public const ACTION_SUBMITTED = 'submitted';

    public const ACTION_APPROVED = 'approved';

    public const ACTION_REJECTED = 'rejected';

    public const ACTION_PUBLISHED = 'published';

    public const ACTION_CANCELLED = 'cancelled';

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    /**
     * The user who performed the action: the organiser for submissions,
     * an administrator for approval decisions.
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }
}
