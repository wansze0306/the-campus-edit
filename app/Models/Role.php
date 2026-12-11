<?php

/**
 * Module: User Management (Module 4)
 * Author: Rafael Hon Zhong Hang
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'label'])]
class Role extends Model
{
    public const STUDENT = 'student';

    public const CLUB_REPRESENTATIVE = 'club_representative';

    public const ADMINISTRATOR = 'administrator';

    public const EXTERNAL_ORGANISATION = 'external_organisation';

    /**
     * Predefined roles and their display labels.
     *
     * @return array<string, string>
     */
    public static function defaults(): array
    {
        return [
            self::STUDENT => 'Student',
            self::CLUB_REPRESENTATIVE => 'Club Representative',
            self::ADMINISTRATOR => 'Administrator',
            self::EXTERNAL_ORGANISATION => 'External Organisation',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
