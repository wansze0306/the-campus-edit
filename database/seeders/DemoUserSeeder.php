<?php

/**
 * Module: User Management (Module 4)
 * Author: Rafael Hon Zhong Hang
 *
 * Creates one demo account per role through the Factory Method creators.
 * Existing accounts with the same email are left unchanged.
 */

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use App\Patterns\UserAccount\Creators\UserAccountCreator;
use Illuminate\Database\Seeder;

class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            Role::ADMINISTRATOR => ['Campus Administrator', 'admin@campusedit.test', 'Admin@Campus2026'],
            Role::CLUB_REPRESENTATIVE => ['Computing Club Representative', 'clubrep@campusedit.test', 'Campus2026'],
            Role::EXTERNAL_ORGANISATION => ['Partner University Liaison', 'partner@campusedit.test', 'Campus2026'],
            Role::STUDENT => ['Demo Student', 'student@campusedit.test', 'Campus2026'],
        ];

        foreach ($accounts as $roleName => [$name, $email, $password]) {
            if (User::where('email', $email)->exists()) {
                continue;
            }

            /** @var UserAccountCreator $creator */
            $creator = app(config("accounts.creators.{$roleName}"));

            $creator->register([
                'name' => $name,
                'email' => $email,
                'password' => $password,
                'password_confirmation' => $password,
            ]);
        }
    }
}
