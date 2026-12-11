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

class StudentAccount implements AccountType
{
    public function roleName(): string
    {
        return Role::STUDENT;
    }

    public function rules(): array
    {
        return [];
    }

    public function prepare(User $user, array $data): void
    {
        // Self-registered students start with an unverified email address.
        $user->email_verified_at = null;
    }

    public function homeRoute(): string
    {
        return 'home';
    }
}
