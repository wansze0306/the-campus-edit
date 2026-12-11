<?php

/**
 * Module: User Management (Module 4)
 * Author: Rafael Hon Zhong Hang
 */

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Safe to run repeatedly: existing roles are left unchanged.
     */
    public function run(): void
    {
        foreach (Role::defaults() as $name => $label) {
            Role::firstOrCreate(['name' => $name], ['label' => $label]);
        }
    }
}
