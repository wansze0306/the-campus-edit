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

    /**
     * Lucide-style outline icon name for this role (presentation only).
     */
    public function icon(): string
    {
        return match ($this->name) {
            self::STUDENT => 'graduation-cap',
            self::CLUB_REPRESENTATIVE => 'users-round',
            self::EXTERNAL_ORGANISATION => 'building-2',
            self::ADMINISTRATOR => 'shield-check',
            default => 'user',
        };
    }

    /**
     * Role-aware welcome heading for authenticated dashboards.
     */
    public function welcomeHeading(): string
    {
        return match ($this->name) {
            self::STUDENT => 'Welcome Back, Student.',
            self::CLUB_REPRESENTATIVE => 'Welcome to Your Organiser Dashboard.',
            self::EXTERNAL_ORGANISATION => 'Welcome to Your Partner Portal.',
            self::ADMINISTRATOR => 'Welcome to the Administration Centre.',
            default => 'Welcome.',
        };
    }

    /**
     * Short description of the account type for the public login guide.
     * Does not reveal any authenticated user's role.
     */
    public function guideDescription(): string
    {
        return match ($this->name) {
            self::STUDENT => 'Browse events, register to attend, and track your campus check-ins.',
            self::CLUB_REPRESENTATIVE => 'Create and manage club events, participants, and attendance.',
            self::EXTERNAL_ORGANISATION => 'Publish partner events and collaborate with the campus community.',
            self::ADMINISTRATOR => 'Approve events, manage users, and oversee the campus platform.',
            default => '',
        };
    }

    /**
     * Ordered catalogue of predefined roles for informational UI only.
     *
     * @return list<array{name: string, label: string, icon: string, description: string}>
     */
    public static function guideCatalogue(): array
    {
        $items = [];

        foreach (self::defaults() as $name => $label) {
            $role = new self(['name' => $name, 'label' => $label]);

            $items[] = [
                'name' => $name,
                'label' => $label,
                'icon' => $role->icon(),
                'description' => $role->guideDescription(),
            ];
        }

        return $items;
    }
}
