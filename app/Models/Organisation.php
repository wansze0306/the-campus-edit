<?php

/**
 * Module: Event Management (Module 1)
 * Author: Lee Wan Sze
 */

namespace App\Models;

use Database\Factories\OrganisationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'type', 'contact_email', 'website', 'description', 'is_active'])]
class Organisation extends Model
{
    /** @use HasFactory<OrganisationFactory> */
    use HasFactory;

    public const TYPE_CLUB = 'club';

    public const TYPE_EXTERNAL = 'external';

    /**
     * Organisation types and their display labels.
     *
     * @return array<string, string>
     */
    public static function types(): array
    {
        return [
            self::TYPE_CLUB => 'Club / Society',
            self::TYPE_EXTERNAL => 'External Organisation',
        ];
    }

    /**
     * The organisation type a user of the given role may belong to.
     *
     * @return array<string, string>
     */
    public static function memberRoles(): array
    {
        return [
            Role::CLUB_REPRESENTATIVE => self::TYPE_CLUB,
            Role::EXTERNAL_ORGANISATION => self::TYPE_EXTERNAL,
        ];
    }

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function members(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function events(): HasMany
    {
        return $this->hasMany(Event::class);
    }

    public function typeLabel(): string
    {
        return self::types()[$this->type] ?? $this->type;
    }

    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
