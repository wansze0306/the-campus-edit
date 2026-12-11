<?php

/**
 * Module: User Management (Module 4)
 * Author: Rafael Hon Zhong Hang
 */

namespace App\Console\Commands;

use App\Models\Role;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

#[Signature('roles:verify')]
#[Description('Read-only check that every user has a role_id matching the legacy users.role value')]
class VerifyRoleMappings extends Command
{
    public function handle(): int
    {
        $missingRoles = array_diff(
            array_keys(Role::defaults()),
            Role::query()->pluck('name')->all()
        );

        $totalUsers = DB::table('users')->count();

        $nullRoleIds = DB::table('users')->whereNull('role_id')->count();

        $mismatches = DB::table('users')
            ->join('roles', 'roles.id', '=', 'users.role_id')
            ->whereColumn('roles.name', '!=', 'users.role')
            ->select('users.id', 'users.email', 'users.role', 'roles.name as mapped_role')
            ->get();

        $this->table(['Check', 'Result'], [
            ['Predefined roles present', $missingRoles === [] ? 'Yes' : 'Missing: '.implode(', ', $missingRoles)],
            ['Total users', $totalUsers],
            ['Users without role_id', $nullRoleIds],
            ['Users with mismatched role', $mismatches->count()],
        ]);

        foreach ($mismatches as $row) {
            $this->line("  User #{$row->id} ({$row->email}): role={$row->role}, role_id maps to {$row->mapped_role}");
        }

        if ($missingRoles !== [] || $nullRoleIds > 0 || $mismatches->isNotEmpty()) {
            $this->error('FAIL: role mappings are not consistent.');

            return self::FAILURE;
        }

        $this->info('PASS: all role mappings are consistent.');

        return self::SUCCESS;
    }
}
