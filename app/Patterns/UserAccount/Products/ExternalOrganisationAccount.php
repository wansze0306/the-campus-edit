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

class ExternalOrganisationAccount implements AccountType
{
    public function roleName(): string
    {
        return Role::EXTERNAL_ORGANISATION;
    }

    public function rules(): array
    {
        return [];
    }

    public function prepare(User $user, array $data): void
    {
        // Created by an administrator after the organisation was vetted.
        $user->email_verified_at = now();
    }

    public function homeRoute(): string
    {
        return 'home';
    }
}
