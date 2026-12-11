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

class ClubRepresentativeAccount implements AccountType
{
    public function roleName(): string
    {
        return Role::CLUB_REPRESENTATIVE;
    }

    public function rules(): array
    {
        return [];
    }

    public function prepare(User $user, array $data): void
    {
        // Created by an administrator, so the email address is trusted.
        $user->email_verified_at = now();
    }

    public function homeRoute(): string
    {
        return 'home';
    }
}
