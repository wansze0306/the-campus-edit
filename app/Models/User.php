<?php

/**
 * Module: User Management (Module 4)
 * Author: Rafael Hon Zhong Hang
 */

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * The Role entity assigned to this user.
     *
     * Not named role() because the legacy users.role string column still
     * exists and Eloquent attributes take precedence over relationships.
     */
    public function assignedRole(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    /**
     * Organisation this user manages events for (club representatives and
     * external organisation users only). Added by Module 1 - Event Management.
     */
    public function organisation(): BelongsTo
    {
        return $this->belongsTo(Organisation::class);
    }

    /**
     * Events created by this user. Added by Module 1 - Event Management.
     */
    public function createdEvents(): HasMany
    {
        return $this->hasMany(Event::class, 'created_by');
    }

    /**
     * Event registrations of this user. Added by Module 2 - Event Registration (Gan Li Hui).
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function isStudent(): bool
    {
        return $this->hasRole(Role::STUDENT);
    }

    /**
     * Club representatives and external organisation users organise events.
     */
    public function isOrganiser(): bool
    {
        return $this->hasRole(...array_keys(Organisation::memberRoles()));
    }

    public function hasRole(string ...$roleNames): bool
    {
        return in_array($this->assignedRole?->name, $roleNames, true);
    }

    public function isAdministrator(): bool
    {
        return $this->hasRole(Role::ADMINISTRATOR);
    }

    /**
     * Assign a role, keeping the legacy users.role column in sync.
     */
    public function assignRole(Role $role): void
    {
        $this->role_id = $role->id;
        $this->role = $role->name;
        $this->setRelation('assignedRole', $role);
    }
}
