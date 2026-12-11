<?php

/**
 * Module: User Management (Module 4)
 * Author: Rafael Hon Zhong Hang
 *
 * Inserts the four predefined roles and backfills users.role_id from the
 * legacy users.role string column. The legacy column is kept unchanged.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Predefined roles. Kept inline so this migration does not depend on
     * application classes that may change later.
     */
    private const ROLES = [
        'student' => 'Student',
        'club_representative' => 'Club Representative',
        'administrator' => 'Administrator',
        'external_organisation' => 'External Organisation',
    ];

    public function up(): void
    {
        $now = now();

        DB::table('roles')->insertOrIgnore(
            collect(self::ROLES)
                ->map(fn (string $label, string $name) => [
                    'name' => $name,
                    'label' => $label,
                    'created_at' => $now,
                    'updated_at' => $now,
                ])
                ->values()
                ->all()
        );

        $unknownRoles = DB::table('users')
            ->whereNotIn('role', array_keys(self::ROLES))
            ->distinct()
            ->pluck('role');

        if ($unknownRoles->isNotEmpty()) {
            throw new RuntimeException(
                'Backfill stopped: unknown values in users.role: '.$unknownRoles->implode(', ')
            );
        }

        DB::transaction(function () {
            $roleIds = DB::table('roles')->pluck('id', 'name');

            foreach ($roleIds as $name => $id) {
                DB::table('users')
                    ->where('role', $name)
                    ->whereNull('role_id')
                    ->update(['role_id' => $id]);
            }
        });
    }

    public function down(): void
    {
        DB::table('users')->update(['role_id' => null]);
    }
};
