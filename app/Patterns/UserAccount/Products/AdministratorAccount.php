<?php

/**
 * Module: User Management (Module 4)
 * Author: Rafael Hon Zhong Hang
 *
 * Design Pattern: Factory Method - Concrete Product.
 */

namespace App\Patterns\UserAccount\Products;

use App\Models\Role;
use App\Models\User;
use Illuminate\Validation\Rules\Password;

class AdministratorAccount implements AccountType
{
    public function roleName(): string
    {
        return Role::ADMINISTRATOR;
    }

    /**
     * Administrators hold the highest privileges, so they require a
     * stronger password than other account types.
     */
    public function rules(): array
    {
        return [
            'password' => ['required', 'string', 'confirmed', self::passwordRule()],
        ];
    }

    public static function passwordRule(): Password
    {
        return Password::min(12)->letters()->mixedCase()->numbers()->symbols();
    }

    public function prepare(User $user, array $data): void
    {
        $user->email_verified_at = now();
    }

    public function homeRoute(): string
    {
        return 'admin.users.index';
    }
}
